<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import {
    Refresh, Position, User, UploadFilled,
    CircleCheckFilled, Warning, OfficeBuilding, Location,
    Phone, MapLocation, ArrowRight, DocumentChecked,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import RegisterFarmerDialog from '@/Components/Modals/RegisterFarmerDialog.vue';
import ImportFarmersDialog from '@/Components/Modals/ImportFarmersDialog.vue';

const props = defineProps({
    cooperatives: { type: Array, default: () => [] },
    farmers: { type: Array, default: () => [] },
    farmerPagination: { type: Object, default: () => ({ current_page: 1, per_page: 10, total: 0 }) },
    importResult: { type: Object, default: null },
});

const newFarmerDialog = ref(false);
const importFarmersDialog = ref(false);
const isRefreshing = ref(false);

const pagedFarmers = computed(() => props.farmers || []);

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

        <div class="fd-stack">
            <!-- 1. BORDERLESS HERO HEADER -->
            <section class="mkt-hero">
                <div class="mkt-hero__top">
                    <div>
                        <div class="mkt-title-row">
                            <h1 class="fd-hero-title">Farmers</h1>
                            <span class="mkt-tag-mini mkt-tag-mini--primary">
                                <el-icon :size="11"><DocumentChecked /></el-icon>
                                EUDR Registry
                            </span>
                        </div>
                        <p class="fd-hero-sub mkt-muted">
                            Producer directory, cooperative membership, farm polygon readiness, and KYC verification.
                        </p>
                    </div>

                    <div class="mkt-hero__actions">
                        <button
                            type="button"
                            class="mkt-btn mkt-btn--muted"
                            @click="openImportFarmersDialog"
                        >
                            <el-icon :size="15"><UploadFilled /></el-icon>
                            <span>Upload Farmers</span>
                        </button>
                        <button
                            type="button"
                            class="mkt-btn mkt-btn--primary"
                            @click="openNewFarmerDialog"
                        >
                            <el-icon :size="15"><User /></el-icon>
                            <span>New Farmer</span>
                        </button>
                    </div>
                </div>

                <!-- Status Ribbon -->
                <div class="mkt-status-line">
                    <div class="mkt-status-line__left">
                        <span class="mkt-flex-icon mkt-strong mkt-icon--primary">
                            <el-icon :size="15"><Position /></el-icon>
                            Registry Active
                        </span>
                        <span class="fd-divider" />
                        <span class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><User /></el-icon>
                            Total Registered: <strong class="mkt-on">{{ props.farmerPagination.total }}</strong>
                        </span>
                        <span class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><OfficeBuilding /></el-icon>
                            Cooperatives: <strong class="mkt-on">{{ props.cooperatives.length }}</strong>
                        </span>
                        <span class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><MapLocation /></el-icon>
                            Compliance: <strong class="mkt-on">EUDR Geo-Traceability</strong>
                        </span>
                    </div>
                    <div class="mkt-status-line__right">
                        <span class="mkt-tag-mini">Live Directory</span>
                        <button
                            type="button"
                            class="mkt-icon-btn"
                            title="Refresh Farmers"
                            :disabled="isRefreshing"
                            @click="refreshFarmers"
                        >
                            <el-icon :size="15" :class="{ 'is-loading': isRefreshing }"><Refresh /></el-icon>
                        </button>
                    </div>
                </div>
            </section>

            <!-- 2. FARMER DIRECTORY CARD -->
            <section class="mkt-card">
                <div class="fd-card-head">
                    <div class="fd-header-with-icon">
                        <span class="fd-header-icon">
                            <el-icon :size="16"><User /></el-icon>
                        </span>
                        <div>
                            <h2 class="fd-section-title mkt-strong">Producer Directory</h2>
                            <p class="dp-caption mkt-muted">
                                {{ props.farmerPagination.total }} registered farmers · Click any row to inspect origin passport
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mkt-table-wrap">
                    <table class="mkt-table">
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
        </div>
    </MainLayout>
</template>

<style scoped>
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
