<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import {
    Refresh, User, UploadFilled, Plus,
    CircleCheckFilled, Warning, OfficeBuilding, Location,
    Phone, MapLocation, ArrowRight, House, Connection, Collection,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import RegisterFarmerDialog from '@/Components/Modals/RegisterFarmerDialog.vue';
import ImportFarmersDialog from '@/Components/Modals/ImportFarmersDialog.vue';

const props = defineProps({
    cooperatives: { type: Array, default: () => [] },
    farmers: { type: Array, default: () => [] },
    farmerPagination: { type: Object, default: () => ({ current_page: 1, per_page: 10, total: 0 }) },
    myFarms: { type: Object, default: () => ({ data: [], meta: { total: 0 } }) },
    farmKpis: { type: Object, default: () => ({}) },
    pipeline: { type: Object, default: () => ({ nodes: [] }) },
    importResult: { type: Object, default: null },
});

const newFarmerDialog = ref(false);
const importFarmersDialog = ref(false);
const isRefreshing = ref(false);
const activeSection = ref('producers');

const pagedFarmers = computed(() => props.farmers || []);
const farmRows = computed(() => props.myFarms?.data || []);
const summaryStats = computed(() => [
    { label: 'Registered producers', value: props.farmerPagination.total ?? 0, note: 'Producer directory', icon: User },
    { label: 'Cooperatives', value: props.cooperatives.length, note: 'Available associations', icon: OfficeBuilding },
    { label: 'Managed farms', value: props.myFarms?.meta?.total ?? 0, note: 'Farms in your workspace', icon: House },
    { label: 'Pending farm records', value: props.farmKpis?.pending_farm_count ?? 0, note: 'Farm status marked pending', icon: Warning },
    { label: 'Available collections', value: props.farmKpis?.available_collection_count ?? 0, note: 'Awaiting batch assignment', icon: Collection },
    { label: 'Available coffee', value: `${formatWeight(props.farmKpis?.available_quantity_kg)} kg`, note: 'Across available collections', icon: MapLocation },
]);
const sections = computed(() => [
    { id: 'producers', label: 'Producers', count: props.farmerPagination.total ?? 0, icon: User },
    { id: 'farms', label: 'My Farms', count: props.myFarms?.meta?.total ?? 0, icon: House },
    { id: 'traceability', label: 'Traceability', icon: Connection },
]);
function formatWeight(value) {
    return new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 }).format(Number(value || 0));
}

function openFarm(farm) {
    router.visit(route('farm.show', farm.id));
}

function openSection(section) {
    activeSection.value = section;
}

function farmerPageQuery(page) {
    const currentQuery = Object.fromEntries(new URLSearchParams(window.location.search));

    return { ...currentQuery, farmers_page: page, farmers_per_page: 10 };
}

function changeFarmersPage(page) {
    router.get(route('farmer.index'), farmerPageQuery(page), {
        only: ['farmers', 'farmerPagination'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function openNewFarmerDialog() {
    newFarmerDialog.value = true;
}

function openImportFarmersDialog() {
    importFarmersDialog.value = true;
}

function handleNewFarmerSaved() {
    newFarmerDialog.value = false;
    router.get(route('farmer.index'), farmerPageQuery(1), {
        only: ['farmers', 'farmerPagination'],
        preserveState: true,
        preserveScroll: true,
    });
}

function handleImportFarmersSaved() {
    importFarmersDialog.value = false;
    router.get(route('farmer.index'), farmerPageQuery(1), {
        only: ['farmers', 'farmerPagination'],
        preserveState: true,
        preserveScroll: true,
    });
}

function refreshFarmers() {
    isRefreshing.value = true;
    router.reload({
        only: ['farmers', 'farmerPagination'],
        onSuccess: () => ElNotification({ title: 'Registry refreshed', message: 'The farmer list is up to date.', type: 'success' }),
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
}

function viewFarmer(farmer) {
    router.visit(route('farmer.show', farmer.id));
}

function getFarmerAvatar(farmer) {
    return farmer.avatar_url ?? farmer.photo_url ?? farmer.profile_photo_url ?? '';
}

function getCooperativeName(farmer) {
    if (farmer.cooperative?.name) return farmer.cooperative.name;
    const match = props.cooperatives.find((c) => c.id === farmer.cooperative_id);
    return match?.name ?? 'Independent';
}
</script>

<template>
    <MainLayout title="Farmers">
        <Head title="Farmers · Producer Registry" />

        <!-- New Farmer registration modal -->
        <RegisterFarmerDialog
            v-model="newFarmerDialog"
            :cooperatives="cooperatives"
            @saved="handleNewFarmerSaved"
        />

        <!-- Bulk farmer upload modal -->
        <ImportFarmersDialog
            v-model="importFarmersDialog"
            :import-result="importResult"
            @saved="handleImportFarmersSaved"
        />

        <div class="fd-workspace">
            <section class="fd-workspace-hero">
                <div>
                    <div class="fd-eyebrow">FARM OPERATIONS</div>
                    <h1 class="fd-hero-title">Farmers</h1>
                    <p class="fd-hero-sub mkt-muted">Manage producer records, cooperative links, farm origins and recorded coffee collections.</p>
                </div>
            </section>

            <nav class="fd-workspace-tabs" aria-label="Farmer workspace sections">
                <div class="fd-workspace-tabs__items">
                    <button
                        v-for="section in sections"
                        :key="section.id"
                        type="button"
                        class="fd-workspace-tab"
                        :class="{ 'is-active': activeSection === section.id }"
                        :aria-current="activeSection === section.id ? 'page' : undefined"
                        @click="openSection(section.id)"
                    >
                        <el-icon :size="15"><component :is="section.icon" /></el-icon>
                        <span>{{ section.label }}</span>
                        <span v-if="section.count !== undefined" class="fd-tab-count">{{ section.count }}</span>
                    </button>
                </div>
                <div class="fd-tab-actions">
                    <el-button class="fd-tab-action" size="small" @click="openImportFarmersDialog">
                        <el-icon><UploadFilled /></el-icon><span>Upload records</span>
                    </el-button>
                    <el-button class="fd-tab-action fd-tab-action--primary" size="small" @click="openNewFarmerDialog">
                        <el-icon><Plus /></el-icon><span>New farmer</span>
                    </el-button>
                    <el-button class="fd-tab-action" size="small" @click="router.visit(route('farm.mine'))">
                        <el-icon><House /></el-icon><span>New farm</span>
                    </el-button>
                    <el-button class="fd-tab-action" size="small" @click="router.visit(route('cooperative.index'))">
                        <el-icon><OfficeBuilding /></el-icon><span>Cooperatives</span>
                    </el-button>
                    <button type="button" class="mkt-icon-btn" title="Refresh farmer data" :disabled="isRefreshing" @click="refreshFarmers">
                        <el-icon :size="15" :class="{ 'is-loading': isRefreshing }"><Refresh /></el-icon>
                    </button>
                </div>
            </nav>

            <section class="fd-summary-grid" aria-label="Farmer and farm summary">
                <article v-for="stat in summaryStats" :key="stat.label" class="fd-summary-card">
                    <div class="fd-summary-card__top">
                        <span>{{ stat.label }}</span>
                        <span class="fd-summary-card__icon"><el-icon :size="15"><component :is="stat.icon" /></el-icon></span>
                    </div>
                    <strong>{{ stat.value }}</strong>
                    <small>{{ stat.note }}</small>
                </article>
            </section>

            <section v-if="activeSection === 'producers'" class="mkt-card fd-content-card fd-producer-directory-card">
                <div class="fd-card-head">
                    <div class="fd-header-with-icon">
                        <span class="fd-header-icon"><el-icon :size="16"><User /></el-icon></span>
                        <div>
                            <h2 class="fd-section-title mkt-strong">Producer directory</h2>
                            <p class="dp-caption mkt-muted">{{ props.farmerPagination.total }} registered producers · Select a row to open its profile</p>
                        </div>
                    </div>
                </div>
                <div class="mkt-table-wrap fd-producer-table-wrap">
                    <table class="mkt-table fd-producer-table">
                        <thead>
                            <tr>
                                <th>Producer & Contact</th>
                                <th>Cooperative & Origin</th>
                                <th>Farm Plots</th>
                                <th>Status & Verification</th>
                                <th class="mkt-right" aria-label="Open" />
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!pagedFarmers.length">
                                <td colspan="5" class="mkt-center">
                                    <div class="fd-empty-state">
                                        <span class="fd-empty-icon">
                                            <el-icon :size="20"><User /></el-icon>
                                        </span>
                                        <div class="mkt-strong">No farmers registered yet</div>
                                        <p class="dp-caption mkt-muted">
                                            Register a producer manually or upload a CSV/Excel batch to populate the directory.
                                        </p>
                                        <div class="fd-empty-actions">
                                            <button
                                                type="button"
                                                class="mkt-btn mkt-btn--primary mkt-btn--sm"
                                                @click="openNewFarmerDialog"
                                            >
                                                <el-icon :size="13"><User /></el-icon>
                                                <span>Register First Farmer</span>
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            <tr
                                v-for="farmer in pagedFarmers"
                                :key="farmer.id"
                                role="button"
                                tabindex="0"
                                class="fd-clickable-row"
                                @click="viewFarmer(farmer)"
                                @keydown.enter.prevent="viewFarmer(farmer)"
                            >
                                <td>
                                    <div class="mkt-farmer-cell">
                                        <el-avatar
                                            :size="36"
                                            :src="getFarmerAvatar(farmer)"
                                            class="mkt-farmer-avatar"
                                        >
                                            <el-icon :size="16"><User /></el-icon>
                                        </el-avatar>
                                        <div class="fd-cell-stack">
                                            <div class="fd-name-row">
                                                <span class="mkt-strong fd-farmer-name">{{ farmer.full_name }}</span>
                                                <span class="dp-caption mkt-muted fd-code-pill">
                                                    {{ farmer.farmer_number ?? farmer.code ?? `FRM-${farmer.id}` }}
                                                </span>
                                            </div>
                                            <div class="dp-caption mkt-muted mkt-flex-icon">
                                                <el-icon :size="12"><Phone /></el-icon>
                                                <span>{{ farmer.tel ?? '—' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <div class="fd-cell-stack">
                                        <div>
                                            <span class="mkt-tag-mini">
                                                <el-icon :size="10"><OfficeBuilding /></el-icon>
                                                {{ getCooperativeName(farmer) }}
                                            </span>
                                        </div>
                                        <div class="dp-caption mkt-muted mkt-flex-icon">
                                            <el-icon :size="12"><Location /></el-icon>
                                            <span>{{ [farmer.village, farmer.district, farmer.region].filter(Boolean).join(', ') || '—' }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <div class="fd-cell-stack">
                                        <span class="mkt-strong mkt-flex-icon">
                                            <el-icon :size="13" class="mkt-icon--primary"><MapLocation /></el-icon>
                                            {{ Number(farmer.farms_count ?? farmer.farms?.length ?? 0) }} Plots
                                        </span>
                                        <span v-if="farmer.total_acreage != null" class="dp-caption mkt-muted">
                                            {{ Number(farmer.total_acreage).toFixed(2) }} acres
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <div class="fd-badges-wrap">
                                        <span
                                            class="mkt-tag-mini"
                                            :class="`mkt-tag-mini--${(farmer.status ?? 'active') === 'active' ? 'primary' : 'secondary'}`"
                                        >
                                            <el-icon :size="10"><CircleCheckFilled /></el-icon>
                                            {{ farmer.status ?? 'active' }}
                                        </span>
                                        <span
                                            class="mkt-tag-mini"
                                            :class="`mkt-tag-mini--${farmer.verification_status === 'verified' ? 'primary' : 'secondary'}`"
                                        >
                                            <el-icon :size="10">
                                                <CircleCheckFilled v-if="farmer.verification_status === 'verified'" />
                                                <Warning v-else />
                                            </el-icon>
                                            {{ farmer.verification_status ?? 'pending' }}
                                        </span>
                                    </div>
                                </td>

                                <td class="mkt-right">
                                    <span class="fd-view-action">
                                        <span>Open</span>
                                        <el-icon :size="14" class="fd-row-arrow"><ArrowRight /></el-icon>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="props.farmerPagination.total" class="mkt-pagination">
                    <el-pagination
                        :current-page="props.farmerPagination.current_page"
                        :page-size="props.farmerPagination.per_page"
                        :total="props.farmerPagination.total"
                        layout="total, prev, pager, next"
                        background
                        @current-change="changeFarmersPage"
                    />
                </div>
            </section>

            <section v-else-if="activeSection === 'farms'" class="mkt-card fd-content-card">
                <div class="fd-card-head">
                    <div class="fd-header-with-icon">
                        <span class="fd-header-icon"><el-icon :size="16"><House /></el-icon></span>
                        <div>
                            <h2 class="fd-section-title mkt-strong">My farms</h2>
                            <p class="dp-caption mkt-muted">Farm records linked to your account, with recorded location and coffee area.</p>
                        </div>
                    </div>
                    <el-button class="fd-view-all" size="small" @click="router.visit(route('farm.index'))">Open farm directory <el-icon><ArrowRight /></el-icon></el-button>
                </div>
                <div v-if="farmRows.length" class="mkt-table-wrap">
                    <table class="mkt-table">
                        <thead><tr><th>Farm</th><th>Location</th><th>Coffee</th><th>Area</th><th>Status</th><th class="mkt-right">Profile</th></tr></thead>
                        <tbody>
                            <tr v-for="farm in farmRows" :key="farm.id" class="fd-clickable-row" tabindex="0" @click="openFarm(farm)" @keydown.enter.prevent="openFarm(farm)">
                                <td><span class="mkt-strong">{{ farm.name || farm.farm_code || `Farm ${farm.id}` }}</span><span class="fd-table-sub">{{ farm.farm_code || 'Farm reference not recorded' }}</span></td>
                                <td>{{ [farm.village, farm.district, farm.region, farm.country].filter(Boolean).join(', ') || 'Not recorded' }}</td>
                                <td>{{ farm.coffee_type || 'Not recorded' }}</td>
                                <td>{{ farm.coffee_area ?? farm.total_area ?? '—' }}{{ farm.coffee_area != null || farm.total_area != null ? ' ha' : '' }}</td>
                                <td><span class="mkt-tag-mini" :class="`mkt-tag-mini--${farm.status === 'active' ? 'primary' : 'secondary'}`">{{ farm.status || 'Status not recorded' }}</span></td>
                                <td class="mkt-right"><span class="fd-view-action">Open <el-icon :size="14"><ArrowRight /></el-icon></span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="fd-empty-state fd-section-empty">
                    <span class="fd-empty-icon"><el-icon :size="20"><House /></el-icon></span>
                    <strong class="mkt-strong">No farms are linked to your account</strong>
                    <p class="dp-caption mkt-muted">Open the farm directory to review available farm records.</p>
                    <el-button size="small" @click="router.visit(route('farm.index'))">Open farm directory</el-button>
                </div>
                <div class="fd-farm-summary">
                    <span><strong>{{ props.farmKpis?.cultivated_area_ha ?? 0 }} ha</strong> recorded coffee area</span>
                    <span><strong>{{ formatWeight(props.farmKpis?.available_quantity_kg) }} kg</strong> in available collections</span>
                </div>
            </section>

            <section v-else class="mkt-card fd-content-card">
                <div class="fd-card-head">
                    <div class="fd-header-with-icon">
                        <span class="fd-header-icon"><el-icon :size="16"><Connection /></el-icon></span>
                        <div>
                            <h2 class="fd-section-title mkt-strong">Coffee traceability</h2>
                            <p class="dp-caption mkt-muted">Recorded links from farms through collections, batches, lots and marketplace listings.</p>
                        </div>
                    </div>
                </div>
                <div v-if="pipeline?.nodes?.length" class="fd-trace-grid">
                    <article v-for="(node, index) in pipeline.nodes" :key="node.step" class="fd-trace-card">
                        <div class="fd-trace-card__top"><span class="fd-trace-number">{{ index + 1 }}</span><span>{{ node.step.replace(/^\d+\.\s*/, '') }}</span></div>
                        <strong>{{ typeof node.value === 'number' ? formatWeight(node.value) : node.value }}{{ node.value_unit ? ` ${node.value_unit}` : '' }}</strong>
                        <small>{{ node.sub }}</small>
                        <span v-if="node.tag" class="fd-trace-tag">{{ node.tag }}</span>
                    </article>
                </div>
                <div v-else class="fd-empty-state fd-section-empty">
                    <span class="fd-empty-icon"><el-icon :size="20"><Connection /></el-icon></span>
                    <strong class="mkt-strong">No linked traceability activity</strong>
                    <p class="dp-caption mkt-muted">Farm collections and downstream records will appear here when they are linked.</p>
                </div>
            </section>
        </div>
    </MainLayout>
</template>

<style scoped>
.fd-workspace { display: flex; flex-direction: column; gap: 14px; color: var(--dp-on-surface); }
.fd-workspace-hero { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.fd-eyebrow { margin-bottom: 4px; color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 800; letter-spacing: .07em; }
.fd-summary-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 7px; }
.fd-summary-card { display: flex; min-width: 0; flex-direction: column; gap: 4px; padding: 9px 10px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-lowest); }
.fd-summary-card__top { display: flex; min-height: 24px; align-items: center; justify-content: space-between; gap: 5px; color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 650; line-height: 1.2; }
.fd-summary-card__icon { display: inline-grid; width: 24px; height: 24px; place-items: center; flex: 0 0 24px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-primary); }
.fd-summary-card > strong { overflow-wrap: anywhere; font-family: var(--dp-font-mono); font-size: 18px; line-height: 1.15; color: var(--dp-on-surface); }
.fd-summary-card > small { color: var(--dp-on-surface-variant); font-size: 10px; line-height: 1.3; }
.fd-workspace-tabs { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; padding: 4px; border: 1px solid var(--dp-outline-variant); border-radius: 10px; background: var(--dp-surface-container-low); }
.fd-workspace-tabs__items, .fd-tab-actions { display: flex; align-items: center; gap: 5px; min-width: 0; }
.fd-tab-actions { flex-wrap: wrap; justify-content: flex-end; }
.fd-tab-action.el-button { min-height: 30px; height: 30px; margin: 0; padding: 0 8px; border-color: var(--dp-outline-variant); border-radius: 7px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: 11px; font-weight: 700; }
.fd-tab-action.el-button:hover { border-color: var(--dp-primary); color: var(--dp-primary); background: var(--dp-surface-container-lowest); }
.fd-tab-action.el-button .el-icon { margin-right: 4px; }
.fd-tab-action--primary.el-button, .fd-tab-action--primary.el-button:hover { border-color: #000; background: #000; color: #fff; }
.fd-workspace-tab { display: inline-flex; min-height: 36px; align-items: center; gap: 7px; padding: 7px 10px; border: 1px solid transparent; border-radius: 7px; background: transparent; color: var(--dp-on-surface-variant); font: 700 12px/1.2 var(--dp-font-sans); white-space: nowrap; cursor: pointer; }
.fd-workspace-tab:hover:not(.is-active) { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.fd-workspace-tab.is-active { background: #000; border-color: #000; color: #fff; }
.fd-tab-count { display: inline-grid; min-width: 20px; height: 20px; place-items: center; padding: 0 5px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font: 700 10px/1 var(--dp-font-mono); }
.fd-workspace-tab.is-active .fd-tab-count { background: rgb(255 255 255 / 18%); color: #fff; }
.fd-content-card { gap: 0; padding: 0; overflow: hidden; }
.fd-content-card > .fd-card-head { margin: 0; padding: 13px 15px; }
.fd-content-card > .mkt-table-wrap { padding: 0; }
.fd-content-card .mkt-table th:first-child, .fd-content-card .mkt-table td:first-child { padding-left: 15px; }
.fd-content-card .mkt-table th:last-child, .fd-content-card .mkt-table td:last-child { padding-right: 15px; }
.fd-producer-table-wrap { width: 100%; margin: 0; padding: 0; }
.fd-producer-table { width: calc(100% + 2px); min-width: 0; margin: 0 -1px; table-layout: fixed; }
.fd-producer-table th { padding-top: 11px; padding-bottom: 11px; border-bottom: 1px solid var(--dp-outline-variant); border-radius: 0; background: var(--dp-surface-container-low); }
.fd-producer-table th:first-child, .fd-producer-table th:last-child { border-radius: 0; }
.fd-producer-table td { padding-top: 11px; padding-bottom: 11px; }
.fd-producer-table .fd-farmer-name { font-size: 13px; }
.fd-producer-table .fd-clickable-row:hover { background: var(--dp-surface-container-low); }
.fd-producer-table .fd-clickable-row:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: -2px; }
.fd-producer-table .mkt-center { padding: 30px 16px; }
.fd-producer-table th:nth-child(1) { width: 27%; }
.fd-producer-table th:nth-child(2) { width: 28%; }
.fd-producer-table th:nth-child(3) { width: 14%; }
.fd-producer-table th:nth-child(4) { width: 22%; }
.fd-producer-table th:nth-child(5) { width: 9%; }
.fd-table-sub { display: block; margin-top: 3px; color: var(--dp-on-surface-variant); font-size: 11px; }
.fd-view-all.el-button { border-color: var(--dp-outline-variant); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-weight: 650; }
.fd-farm-summary { display: flex; align-items: center; gap: 18px; padding: 11px 15px; border-top: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: 11px; flex-wrap: wrap; }
.fd-farm-summary strong { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 12px; }
.fd-trace-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; padding: 14px; }
.fd-trace-card { display: flex; min-width: 0; flex-direction: column; align-items: flex-start; gap: 6px; padding: 11px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-low); }
.fd-trace-card__top { display: flex; align-items: center; gap: 7px; color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 750; text-transform: uppercase; }
.fd-trace-number { display: grid; width: 22px; height: 22px; place-items: center; border-radius: 50%; background: var(--dp-primary); color: var(--dp-on-primary); font-family: var(--dp-font-mono); font-size: 10px; }
.fd-trace-card > strong { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: 15px; }
.fd-trace-card > small { color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.4; }
.fd-trace-tag { display: inline-flex; max-width: 100%; padding: 3px 6px; border-radius: 4px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 650; overflow-wrap: anywhere; }
.fd-section-empty { padding: 26px 16px; }
.fd-content-card :deep(.el-pagination) { padding: 12px 15px; border-top: 1px solid var(--dp-outline-variant); }

.fd-stack {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.fd-hero-title {
    font-size: 23px;
    font-weight: 700;
    line-height: 1.25;
    letter-spacing: -0.02em;
    color: var(--dp-on-surface);
    margin: 0;
}

.fd-hero-sub {
    font-size: 13px;
    margin: 5px 0 0;
}

.fd-section-title {
    font-size: 16px;
    font-weight: 700;
    line-height: 1.3;
    letter-spacing: -0.015em;
    color: var(--dp-on-surface);
    margin: 0 0 2px;
}

.fd-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 14px;
    border-bottom: 1px solid var(--dp-outline-variant);
}

.fd-header-with-icon {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.fd-header-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: var(--dp-surface-container-low);
    border: 1px solid var(--dp-outline-variant);
    color: var(--dp-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.mkt-card {
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--dp-outline-variant);
    border-radius: var(--dp-card-radius);
    box-shadow: var(--dp-card-shadow);
    padding: 20px;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.mkt-card.fd-producer-directory-card { gap: 0; padding: 0; overflow: hidden; }
.mkt-muted { color: var(--dp-on-surface-variant); }
.mkt-strong { color: var(--dp-on-surface); font-weight: 700; }
.mkt-on { color: var(--dp-on-surface); }
.mkt-flex-icon { display: inline-flex; align-items: center; gap: 6px; }
.mkt-icon--primary { color: var(--dp-primary); }

.mkt-farmer-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}
.mkt-farmer-avatar {
    border-radius: 9px;
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.fd-cell-stack {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}
.fd-name-row {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.fd-code-pill {
    font-size: 11px;
    padding: 1px 6px;
    border-radius: 4px;
    background: var(--dp-surface-container-low);
    border: 1px solid var(--dp-outline-variant);
}
.fd-badges-wrap {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

/* Borderless Hero */
.mkt-hero {
    border: none;
    box-shadow: none;
    background: transparent;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.mkt-hero__top {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
@media (min-width: 1024px) {
    .mkt-hero__top {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
}
@media (max-width: 900px) {
    .fd-summary-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .fd-trace-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 700px) {
    .fd-workspace-tabs { align-items: stretch; }
    .fd-workspace-tabs__items { overflow-x: auto; scrollbar-width: none; }
    .fd-workspace-tabs__items::-webkit-scrollbar { display: none; }
    .fd-tab-actions { justify-content: flex-start; }
    .fd-workspace-tab { padding-inline: 8px; }
    .fd-trace-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 520px) {
    .fd-workspace { gap: 12px; }
    .fd-summary-grid { grid-template-columns: 1fr 1fr; }
    .fd-summary-card { padding: 9px; }
    .fd-summary-card__top { align-items: flex-start; font-size: 11px; }
    .fd-summary-card > strong { font-size: 18px; }
    .fd-tab-action.el-button { padding: 0 7px; }
    .fd-trace-grid { grid-template-columns: 1fr; }
    .fd-view-all.el-button { display: none; }
    .fd-content-card .mkt-table { min-width: 760px; }
}
.mkt-title-row {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.mkt-hero__actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.mkt-status-line {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 12px 16px;
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--dp-outline-variant);
    border-radius: 10px;
    font-size: 12px;
}
@media (min-width: 1024px) {
    .mkt-status-line {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
}
.mkt-status-line__left {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}
.fd-divider {
    width: 1px;
    height: 14px;
    background: var(--dp-outline-variant);
}
.mkt-status-line__right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
}

.mkt-tag-mini {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    padding: 3px 8px;
    border-radius: 6px;
    background: var(--dp-surface-container-high);
    color: var(--dp-on-surface-variant);
    white-space: nowrap;
}
.mkt-tag-mini--primary {
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
}
.mkt-tag-mini--secondary {
    background: var(--dp-secondary-fixed);
    color: var(--dp-on-secondary-fixed);
}

.mkt-icon-btn {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: 1px solid var(--dp-outline-variant);
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface-variant);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease;
    flex-shrink: 0;
}
.mkt-icon-btn:hover {
    background: var(--dp-surface-container-high);
    color: var(--dp-on-surface);
}
.mkt-icon-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.mkt-table-wrap {
    width: 100%;
    overflow-x: auto;
}
.mkt-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 12px;
}
.mkt-table thead tr {
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface-variant);
    text-transform: uppercase;
    font-size: 10px;
    letter-spacing: 0.04em;
    font-weight: 700;
}
.mkt-table th {
    padding: 10px 12px;
    white-space: nowrap;
}
.mkt-table th:first-child {
    border-radius: 6px 0 0 6px;
}
.mkt-table th:last-child {
    border-radius: 0 6px 6px 0;
}
.mkt-table tbody tr {
    border-bottom: 1px solid var(--dp-outline-variant);
    transition: background 0.15s ease;
}
.mkt-table tbody tr:last-child {
    border-bottom: none;
}
.mkt-table td {
    padding: 12px;
    vertical-align: middle;
}
.mkt-right {
    text-align: right;
}
.mkt-center {
    text-align: center;
    padding: 32px 16px;
}

.fd-clickable-row {
    cursor: pointer;
}
.fd-clickable-row:hover {
    background: var(--dp-surface-container-low);
}
.fd-clickable-row:hover .fd-farmer-name {
    color: var(--dp-primary);
}
.fd-clickable-row:focus-visible {
    outline: 2px solid var(--dp-primary);
    outline-offset: -2px;
}
.fd-view-action {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 700;
    color: var(--dp-primary);
}
.fd-row-arrow {
    transition: transform 0.15s ease;
}
.fd-clickable-row:hover .fd-row-arrow {
    transform: translateX(2px);
}

.fd-empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    max-width: 380px;
    margin: 0 auto;
}
.fd-empty-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: var(--dp-surface-container-low);
    border: 1px solid var(--dp-outline-variant);
    color: var(--dp-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 2px;
}
.fd-empty-actions {
    margin-top: 6px;
}

.mkt-pagination {
    padding-top: 12px;
    border-top: 1px solid var(--dp-outline-variant);
}
.mkt-pagination :deep(.el-pagination) {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    width: 100%;
    font-family: var(--dp-font-sans);
}
.mkt-pagination :deep(.el-pagination__total) {
    margin-right: auto;
    font-size: 12px;
    font-weight: 600;
    color: var(--dp-on-surface-variant);
}
.mkt-pagination :deep(.btn-prev),
.mkt-pagination :deep(.btn-next) {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--dp-outline-variant);
    color: var(--dp-on-surface-variant);
}
.mkt-pagination :deep(.btn-prev:disabled),
.mkt-pagination :deep(.btn-next:disabled) {
    opacity: 0.4;
}
.mkt-pagination :deep(.el-pager) {
    display: flex;
    align-items: center;
    gap: 4px;
}
.mkt-pagination :deep(.el-pager li) {
    min-width: 28px;
    height: 28px;
    border-radius: 6px;
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--dp-outline-variant);
    color: var(--dp-on-surface);
    font-size: 12px;
    font-weight: 700;
}
.mkt-pagination :deep(.el-pager li.is-active) {
    background: var(--dp-primary);
    border-color: var(--dp-primary);
    color: var(--dp-on-primary);
}

.mkt-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 9px 14px;
    border-radius: 8px;
    border: none;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease;
    font-family: var(--dp-font-sans);
    white-space: nowrap;
}
.mkt-btn--sm {
    padding: 6px 10px;
}
.mkt-btn--primary {
    background: var(--dp-primary);
    color: var(--dp-on-primary);
}
.mkt-btn--primary:hover {
    background: var(--dp-primary-container);
    color: var(--dp-on-primary-container);
}
.mkt-btn--muted {
    background: var(--dp-surface-container-high);
    color: var(--dp-on-surface);
}
.mkt-btn--muted:hover {
    background: var(--dp-surface-dim);
}
</style>
