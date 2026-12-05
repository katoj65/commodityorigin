<script setup>
import { ref, computed, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ElMessage } from 'element-plus';
import {
    Refresh, Position, User, Plus, UploadFilled,
    CircleCheckFilled, Warning, OfficeBuilding, Location,
    Phone, MapLocation, ArrowRight, DocumentChecked,
    Close, Check, Document, ArrowLeft,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    cooperatives: { type: Array, default: () => [] },
    farmersCount: { type: Number, default: null },
});

const isRefreshing = ref(false);
const cooperativesPage = ref(1);
const cooperativesPageSize = 10;

const totalMemberFarmers = computed(() => {
    if (props.farmersCount != null) return props.farmersCount;
    return (props.cooperatives || []).reduce(
        (acc, coop) => acc + Number(coop.farmers_count ?? coop.members_count ?? coop.farmers?.length ?? 0),
        0
    );
});

const totalMappedPlots = computed(() =>
    (props.cooperatives || []).reduce(
        (acc, coop) => acc + Number(coop.farms_count ?? coop.plots_count ?? 0),
        0
    )
);

const totalPages = computed(() =>
    Math.max(1, Math.ceil((props.cooperatives?.length || 0) / cooperativesPageSize))
);

const pagedCooperatives = computed(() => {
    const start = (cooperativesPage.value - 1) * cooperativesPageSize;
    return (props.cooperatives || []).slice(start, start + cooperativesPageSize);
});

const paginationRange = computed(() => {
    const total = props.cooperatives?.length || 0;
    if (!total) return { start: 0, end: 0, total: 0 };
    const start = (cooperativesPage.value - 1) * cooperativesPageSize + 1;
    const end = Math.min(cooperativesPage.value * cooperativesPageSize, total);
    return { start, end, total };
});

const visiblePages = computed(() => {
    const total = totalPages.value;
    const current = cooperativesPage.value;
    if (total <= 7) {
        return Array.from({ length: total }, (_, i) => i + 1);
    }
    if (current <= 4) {
        return [1, 2, 3, 4, 5, '...', total];
    }
    if (current >= total - 3) {
        return [1, '...', total - 4, total - 3, total - 2, total - 1, total];
    }
    return [1, '...', current - 1, current, current + 1, '...', total];
});

function goToPage(page) {
    if (typeof page !== 'number') return;
    if (page < 1 || page > totalPages.value) return;
    cooperativesPage.value = page;
}

watch(() => props.cooperatives.length, () => {
    cooperativesPage.value = 1;
});

/* ── Built-in New Cooperative Dialog ───────────────────────────────── */
const createDialogVisible = ref(false);

const createForm = useForm({
    name: '',
    registration_number: '',
    chairperson_name: '',
    phone: '',
    primary_variety: '',
    region: '',
    district: '',
    sub_county: '',
    status: 'active',
    verification_status: 'pending',
});

const ugandaRegions = ['Central', 'Eastern', 'Western', 'Northern'];
const varietyOptions = [
    'Robusta',
    'Bugisu Arabica',
    'Rwenzori Arabica',
    'Arabica & Robusta',
];

function openCreateDialog() {
    createForm.reset();
    createForm.clearErrors();
    createDialogVisible.value = true;
}

function submitCreateCooperative() {
    createForm.post(route('cooperatives.store'), {
        preserveScroll: true,
        onSuccess: () => {
            createDialogVisible.value = false;
            createForm.reset();
            ElMessage.success('Cooperative registered.');
            router.reload({ only: ['cooperatives'] });
        },
        onError: () => {
            ElMessage.error('Please review the highlighted fields.');
        },
    });
}

/* ── Built-in Upload File Dialog ───────────────────────────────────── */
const uploadDialogVisible = ref(false);
const uploadInputRef = ref(null);

const uploadForm = useForm({
    file: null,
});

function openUploadDialog() {
    uploadForm.reset();
    uploadForm.clearErrors();
    if (uploadInputRef.value) {
        uploadInputRef.value.value = '';
    }
    uploadDialogVisible.value = true;
}

function triggerFilePicker() {
    uploadInputRef.value?.click();
}

function handleFileChange(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    uploadForm.file = file;
}

function clearSelectedFile() {
    uploadForm.file = null;
    if (uploadInputRef.value) {
        uploadInputRef.value.value = '';
    }
}

function submitUploadFile() {
    if (!uploadForm.file) {
        ElMessage.warning('Please choose a CSV or Excel file first.');
        return;
    }

    uploadForm.post(route('cooperatives.import'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            uploadDialogVisible.value = false;
            clearSelectedFile();
            ElMessage.success('Cooperatives file uploaded.');
            router.reload({ only: ['cooperatives'] });
        },
        onError: () => {
            ElMessage.error('Upload failed. Please check the file format and try again.');
        },
    });
}

function refreshCooperatives() {
    isRefreshing.value = true;
    router.reload({
        only: ['cooperatives'],
        onSuccess: () => ElMessage.success('Cooperatives registry refreshed.'),
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
}

function viewCooperative(coop) {
    router.visit(route('cooperatives.show', coop.id));
}

function getCooperativeLogo(coop) {
    return coop.logo_url ?? coop.avatar_url ?? coop.image_url ?? '';
}

function formatNumber(val) {
    return Number(val || 0).toLocaleString();
}
</script>

<template>
    <MainLayout title="Cooperatives">
        <Head title="Cooperatives · Producer Organizations" />

        <!-- INLINE NEW COOPERATIVE DIALOG -->
        <el-dialog
            v-model="createDialogVisible"
            width="640px"
            align-center
            destroy-on-close
            class="cd-create-dialog"
            style="--el-dialog-padding-primary: 0px;"
            :show-close="false"
        >
            <template #header="{ close }">
                <div class="cd-dlg-head">
                    <div class="cd-dlg-head__left">
                        <span class="cd-dlg-head__icon">
                            <el-icon :size="18"><OfficeBuilding /></el-icon>
                        </span>
                        <div>
                            <h3 class="cd-dlg-title">Register Farmer Cooperative</h3>
                            <p class="dp-caption mkt-muted">
                                Onboard a producer organization for member farmer aggregation and EUDR compliance.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="cd-dlg-close"
                        aria-label="Close dialog"
                        @click="close"
                    >
                        <el-icon :size="16"><Close /></el-icon>
                    </button>
                </div>
            </template>

            <el-form
                label-position="top"
                class="cd-dlg-form"
                @submit.prevent="submitCreateCooperative"
            >
                <div class="cd-form-grid">
                    <el-form-item
                        label="Cooperative Name"
                        :error="createForm.errors.name"
                        required
                        class="cd-col-span-2"
                    >
                        <el-input
                            v-model="createForm.name"
                            placeholder="e.g. Masaka Coffee Growers Cooperative Society"
                            :prefix-icon="OfficeBuilding"
                        />
                    </el-form-item>

                    <el-form-item label="Registration Number" :error="createForm.errors.registration_number">
                        <el-input
                            v-model="createForm.registration_number"
                            placeholder="e.g. REG-COOP-042"
                        />
                    </el-form-item>

                    <el-form-item label="Primary Coffee Variety" :error="createForm.errors.primary_variety">
                        <el-select
                            v-model="createForm.primary_variety"
                            placeholder="Select variety"
                            filterable
                            allow-create
                            clearable
                            style="width: 100%"
                        >
                            <el-option
                                v-for="variety in varietyOptions"
                                :key="variety"
                                :label="variety"
                                :value="variety"
                            />
                        </el-select>
                    </el-form-item>

                    <el-form-item label="Chairperson / Contact Person" :error="createForm.errors.chairperson_name">
                        <el-input
                            v-model="createForm.chairperson_name"
                            placeholder="e.g. Ssemakula Peter"
                            :prefix-icon="User"
                        />
                    </el-form-item>

                    <el-form-item label="Contact Phone" :error="createForm.errors.phone">
                        <el-input
                            v-model="createForm.phone"
                            placeholder="+256 7XX XXX XXX"
                            :prefix-icon="Phone"
                        />
                    </el-form-item>

                    <el-form-item label="Region" :error="createForm.errors.region">
                        <el-select
                            v-model="createForm.region"
                            placeholder="Select region"
                            clearable
                            style="width: 100%"
                        >
                            <el-option
                                v-for="reg in ugandaRegions"
                                :key="reg"
                                :label="reg"
                                :value="reg"
                            />
                        </el-select>
                    </el-form-item>

                    <el-form-item label="District" :error="createForm.errors.district">
                        <el-input v-model="createForm.district" placeholder="e.g. Masaka" />
                    </el-form-item>

                    <el-form-item label="Sub-County" :error="createForm.errors.sub_county">
                        <el-input v-model="createForm.sub_county" placeholder="e.g. Kabonera" />
                    </el-form-item>

                    <el-form-item label="Verification Status" :error="createForm.errors.verification_status">
                        <el-select v-model="createForm.verification_status" style="width: 100%">
                            <el-option label="Pending Review" value="pending" />
                            <el-option label="Verified" value="verified" />
                        </el-select>
                    </el-form-item>
                </div>
            </el-form>

            <template #footer>
                <div class="cd-dialog-footer">
                    <span class="dp-caption mkt-muted">
                        Saved directly to the EUDR cooperative registry
                    </span>
                    <div class="cd-dialog-footer__actions">
                        <button
                            type="button"
                            class="mkt-btn mkt-btn--muted"
                            :disabled="createForm.processing"
                            @click="createDialogVisible = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            class="mkt-btn mkt-btn--primary"
                            :disabled="createForm.processing"
                            @click="submitCreateCooperative"
                        >
                            <el-icon :size="14"><Check /></el-icon>
                            <span>{{ createForm.processing ? 'Saving...' : 'Save Cooperative' }}</span>
                        </button>
                    </div>
                </div>
            </template>
        </el-dialog>

        <!-- INLINE UPLOAD FILE DIALOG -->
        <el-dialog
            v-model="uploadDialogVisible"
            width="520px"
            align-center
            destroy-on-close
            class="cd-create-dialog"
            style="--el-dialog-padding-primary: 0px;"
            :show-close="false"
        >
            <template #header="{ close }">
                <div class="cd-dlg-head">
                    <div class="cd-dlg-head__left">
                        <span class="cd-dlg-head__icon">
                            <el-icon :size="18"><UploadFilled /></el-icon>
                        </span>
                        <div>
                            <h3 class="cd-dlg-title">Upload Cooperatives File</h3>
                            <p class="dp-caption mkt-muted">
                                Import farmer cooperative records from a CSV or Excel spreadsheet.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="cd-dlg-close"
                        aria-label="Close dialog"
                        @click="close"
                    >
                        <el-icon :size="16"><Close /></el-icon>
                    </button>
                </div>
            </template>

            <div class="cd-upload-body">
                <div
                    role="button"
                    tabindex="0"
                    class="cd-dropzone"
                    @click="triggerFilePicker"
                    @keydown.enter.prevent="triggerFilePicker"
                >
                    <span class="cd-dropzone__icon">
                        <el-icon :size="22"><UploadFilled /></el-icon>
                    </span>
                    <div class="mkt-strong">Click to select a file</div>
                    <p class="dp-caption mkt-muted">
                        Supported formats: .csv, .xlsx, .xls (max 5MB)
                    </p>
                    <input
                        ref="uploadInputRef"
                        type="file"
                        accept=".csv,.xlsx,.xls,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                        class="cd-hidden-input"
                        @change="handleFileChange"
                    />
                </div>

                <div v-if="uploadForm.file" class="cd-selected-file">
                    <div class="mkt-flex-icon">
                        <el-icon :size="16" class="mkt-icon--primary"><Document /></el-icon>
                        <span class="mkt-strong">{{ uploadForm.file.name }}</span>
                        <span class="dp-caption mkt-muted">
                            ({{ (uploadForm.file.size / 1024).toFixed(1) }} KB)
                        </span>
                    </div>
                    <button
                        type="button"
                        class="mkt-link"
                        @click="clearSelectedFile"
                    >
                        Remove
                    </button>
                </div>

                <p v-if="uploadForm.errors.file" class="dp-caption cd-error-text">
                    {{ uploadForm.errors.file }}
                </p>
            </div>

            <template #footer>
                <div class="cd-dialog-footer">
                    <span class="dp-caption mkt-muted">
                        Columns: name, registration_number, district, region
                    </span>
                    <div class="cd-dialog-footer__actions">
                        <button
                            type="button"
                            class="mkt-btn mkt-btn--muted"
                            :disabled="uploadForm.processing"
                            @click="uploadDialogVisible = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            class="mkt-btn mkt-btn--primary"
                            :disabled="uploadForm.processing || !uploadForm.file"
                            @click="submitUploadFile"
                        >
                            <el-icon :size="14"><UploadFilled /></el-icon>
                            <span>{{ uploadForm.processing ? 'Uploading...' : 'Upload File' }}</span>
                        </button>
                    </div>
                </div>
            </template>
        </el-dialog>

        <div class="cd-stack">
            <!-- 1. BORDERLESS HERO HEADER -->
            <section class="mkt-hero">
                <div class="mkt-hero__top">
                    <div>
                        <div class="mkt-title-row">
                            <h1 class="cd-hero-title">Cooperatives</h1>
                            <span class="mkt-tag-mini mkt-tag-mini--primary">
                                <el-icon :size="11"><DocumentChecked /></el-icon>
                                Producer Organizations
                            </span>
                        </div>
                        <p class="cd-hero-sub mkt-muted">
                            Registered farmer cooperative societies, member producer networks, and EUDR verification status.
                        </p>
                    </div>

                    <div class="mkt-hero__actions">
                        <button
                            type="button"
                            class="mkt-btn mkt-btn--primary"
                            @click="openCreateDialog"
                        >
                            <el-icon :size="15"><Plus /></el-icon>
                            <span>New Cooperative</span>
                        </button>
                        <button
                            type="button"
                            class="mkt-btn mkt-btn--muted"
                            @click="openUploadDialog"
                        >
                            <el-icon :size="15"><UploadFilled /></el-icon>
                            <span>Upload File</span>
                        </button>
                    </div>
                </div>

                <!-- Status Ribbon (Only Traceable Metrics) -->
                <div class="mkt-status-line">
                    <div class="mkt-status-line__left">
                        <span class="mkt-flex-icon mkt-strong mkt-icon--primary">
                            <el-icon :size="15"><Position /></el-icon>
                            Network Active
                        </span>
                        <span class="cd-divider" />
                        <span class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><OfficeBuilding /></el-icon>
                            Cooperatives: <strong class="mkt-on">{{ formatNumber(props.cooperatives.length) }}</strong>
                        </span>
                        <span class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><User /></el-icon>
                            Member Farmers: <strong class="mkt-on">{{ formatNumber(totalMemberFarmers) }}</strong>
                        </span>
                        <span v-if="totalMappedPlots > 0" class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><MapLocation /></el-icon>
                            Mapped Plots: <strong class="mkt-on">{{ formatNumber(totalMappedPlots) }}</strong>
                        </span>
                    </div>
                    <div class="mkt-status-line__right">
                        <span class="mkt-tag-mini">Live Registry</span>
                        <button
                            type="button"
                            class="mkt-icon-btn"
                            title="Refresh Cooperatives"
                            :disabled="isRefreshing"
                            @click="refreshCooperatives"
                        >
                            <el-icon :size="15" :class="{ 'is-loading': isRefreshing }"><Refresh /></el-icon>
                        </button>
                    </div>
                </div>
            </section>

            <!-- 2. COOPERATIVES DIRECTORY CARD -->
            <section class="mkt-card">
                <div class="cd-card-head">
                    <div class="cd-header-with-icon">
                        <span class="cd-header-icon">
                            <el-icon :size="16"><OfficeBuilding /></el-icon>
                        </span>
                        <div>
                            <h2 class="cd-section-title mkt-strong">Farmer Cooperatives Directory</h2>
                            <p class="dp-caption mkt-muted">
                                {{ props.cooperatives.length }} registered cooperatives · Click any row to inspect members & farm plots
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mkt-table-wrap">
                    <table class="mkt-table">
                        <thead>
                            <tr>
                                <th>Cooperative & Leadership</th>
                                <th>Location & Variety</th>
                                <th>Members & Plots</th>
                                <th>Status & Verification</th>
                                <th class="mkt-right" aria-label="Open" />
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!pagedCooperatives.length">
                                <td colspan="5" class="mkt-center">
                                    <div class="cd-empty-state">
                                        <span class="cd-empty-icon">
                                            <el-icon :size="20"><OfficeBuilding /></el-icon>
                                        </span>
                                        <div class="mkt-strong">No farmer cooperatives registered yet</div>
                                        <p class="dp-caption mkt-muted">
                                            Register a producer organization to link smallholder farmers and track EUDR compliance.
                                        </p>
                                        <div class="cd-empty-actions">
                                            <button
                                                type="button"
                                                class="mkt-btn mkt-btn--primary mkt-btn--sm"
                                                @click="openCreateDialog"
                                            >
                                                <el-icon :size="13"><Plus /></el-icon>
                                                <span>Register First Cooperative</span>
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            <tr
                                v-for="coop in pagedCooperatives"
                                :key="coop.id"
                                role="button"
                                tabindex="0"
                                class="cd-clickable-row"
                                @click="viewCooperative(coop)"
                                @keydown.enter.prevent="viewCooperative(coop)"
                            >
                                <td>
                                    <div class="mkt-coop-cell">
                                        <el-avatar
                                            :size="36"
                                            :src="getCooperativeLogo(coop)"
                                            class="mkt-coop-avatar"
                                        >
                                            <el-icon :size="16"><OfficeBuilding /></el-icon>
                                        </el-avatar>
                                        <div class="cd-cell-stack">
                                            <div class="cd-name-row">
                                                <span class="mkt-strong cd-coop-name">{{ coop.name }}</span>
                                                <span class="dp-caption mkt-muted cd-code-pill">
                                                    {{ coop.registration_number ?? coop.code ?? `COOP-${coop.id}` }}
                                                </span>
                                            </div>
                                            <div class="dp-caption mkt-muted mkt-flex-icon">
                                                <el-icon :size="12"><Phone /></el-icon>
                                                <span>
                                                    {{ coop.chairperson_name ?? coop.contact_person ?? '—' }}
                                                    <template v-if="coop.phone || coop.contact_phone">
                                                        · {{ coop.phone ?? coop.contact_phone }}
                                                    </template>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <div class="cd-cell-stack">
                                        <div class="dp-caption mkt-strong mkt-flex-icon">
                                            <el-icon :size="12" class="mkt-icon--primary"><Location /></el-icon>
                                            <span>{{ [coop.sub_county, coop.district, coop.region].filter(Boolean).join(', ') || '—' }}</span>
                                        </div>
                                        <div v-if="coop.primary_variety || coop.coffee_type">
                                            <span class="mkt-tag-mini">
                                                {{ coop.primary_variety ?? coop.coffee_type }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <div class="cd-cell-stack">
                                        <span class="mkt-strong mkt-flex-icon">
                                            <el-icon :size="13" class="mkt-icon--primary"><User /></el-icon>
                                            {{ formatNumber(coop.farmers_count ?? coop.members_count ?? coop.farmers?.length ?? 0) }} Farmers
                                        </span>
                                        <span
                                            v-if="(coop.farms_count ?? coop.plots_count) != null"
                                            class="dp-caption mkt-muted mkt-flex-icon"
                                        >
                                            <el-icon :size="12"><MapLocation /></el-icon>
                                            <span>
                                                {{ formatNumber(coop.farms_count ?? coop.plots_count) }} Plots
                                                <template v-if="coop.total_acreage != null">
                                                    ({{ Number(coop.total_acreage).toFixed(1) }} ac)
                                                </template>
                                            </span>
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <div class="cd-badges-wrap">
                                        <span
                                            class="mkt-tag-mini"
                                            :class="`mkt-tag-mini--${(coop.status ?? 'active') === 'active' ? 'primary' : 'secondary'}`"
                                        >
                                            <el-icon :size="10"><CircleCheckFilled /></el-icon>
                                            {{ coop.status ?? 'active' }}
                                        </span>
                                        <span
                                            class="mkt-tag-mini"
                                            :class="`mkt-tag-mini--${(coop.verification_status ?? coop.eudr_status) === 'verified' ? 'primary' : 'secondary'}`"
                                        >
                                            <el-icon :size="10">
                                                <CircleCheckFilled v-if="(coop.verification_status ?? coop.eudr_status) === 'verified'" />
                                                <Warning v-else />
                                            </el-icon>
                                            {{ coop.verification_status ?? coop.eudr_status ?? 'pending' }}
                                        </span>
                                    </div>
                                </td>

                                <td class="mkt-right">
                                    <span class="cd-view-action">
                                        <span>Open</span>
                                        <el-icon :size="14" class="cd-row-arrow"><ArrowRight /></el-icon>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- CLEAN CUSTOM PAGINATION (NO DROPDOWN) -->
                <div v-if="props.cooperatives.length" class="cd-pager-bar">
                    <span class="dp-caption mkt-muted">
                        Showing <strong class="mkt-on">{{ paginationRange.start }}–{{ paginationRange.end }}</strong>
                        of <strong class="mkt-on">{{ formatNumber(paginationRange.total) }}</strong> cooperatives
                    </span>

                    <nav v-if="totalPages > 1" class="cd-pager-nav" aria-label="Cooperatives pagination">
                        <button
                            type="button"
                            class="cd-pager-btn cd-pager-btn--nav"
                            :disabled="cooperativesPage === 1"
                            @click="goToPage(cooperativesPage - 1)"
                        >
                            <el-icon :size="13"><ArrowLeft /></el-icon>
                            <span>Prev</span>
                        </button>

                        <template v-for="(item, idx) in visiblePages" :key="`${item}-${idx}`">
                            <span v-if="item === '...'" class="cd-pager-ellipsis">…</span>
                            <button
                                v-else
                                type="button"
                                class="cd-pager-btn"
                                :class="{ 'cd-pager-btn--active': item === cooperativesPage }"
                                :aria-current="item === cooperativesPage ? 'page' : undefined"
                                @click="goToPage(item)"
                            >
                                {{ item }}
                            </button>
                        </template>

                        <button
                            type="button"
                            class="cd-pager-btn cd-pager-btn--nav"
                            :disabled="cooperativesPage === totalPages"
                            @click="goToPage(cooperativesPage + 1)"
                        >
                            <span>Next</span>
                            <el-icon :size="13"><ArrowRight /></el-icon>
                        </button>
                    </nav>
                </div>
            </section>
        </div>
    </MainLayout>
</template>

<style scoped>
.cd-stack {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.cd-hero-title {
    font-size: 23px;
    font-weight: 700;
    line-height: 1.25;
    letter-spacing: -0.02em;
    color: var(--dp-on-surface);
    margin: 0;
}

.cd-hero-sub {
    font-size: 13px;
    margin: 5px 0 0;
}

.cd-section-title {
    font-size: 16px;
    font-weight: 700;
    line-height: 1.3;
    letter-spacing: -0.015em;
    color: var(--dp-on-surface);
    margin: 0 0 2px;
}

.cd-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 14px;
    border-bottom: 1px solid var(--dp-outline-variant);
}

.cd-header-with-icon {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.cd-header-icon {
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

.mkt-coop-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}
.mkt-coop-avatar {
    border-radius: 9px;
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.cd-cell-stack {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
}
.cd-name-row {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.cd-code-pill {
    font-size: 11px;
    padding: 1px 6px;
    border-radius: 4px;
    background: var(--dp-surface-container-low);
    border: 1px solid var(--dp-outline-variant);
}
.cd-badges-wrap {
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
.cd-divider {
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

.cd-clickable-row {
    cursor: pointer;
}
.cd-clickable-row:hover {
    background: var(--dp-surface-container-low);
}
.cd-clickable-row:hover .cd-coop-name {
    color: var(--dp-primary);
}
.cd-clickable-row:focus-visible {
    outline: 2px solid var(--dp-primary);
    outline-offset: -2px;
}
.cd-view-action {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 700;
    color: var(--dp-primary);
}
.cd-row-arrow {
    transition: transform 0.15s ease;
}
.cd-clickable-row:hover .cd-row-arrow {
    transform: translateX(2px);
}

.cd-empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    max-width: 380px;
    margin: 0 auto;
}
.cd-empty-icon {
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
.cd-empty-actions {
    margin-top: 6px;
}

/* ── Dialog Styling (Flush Edge-to-Edge) ─────────────────────────── */
:deep(.cd-create-dialog) {
    --el-dialog-padding-primary: 0px;
    padding: 0 !important;
    border-radius: 14px;
    overflow: hidden;
    width: min(640px, calc(100vw - 24px)) !important;
    max-width: calc(100vw - 24px);
    box-sizing: border-box;
}
:deep(.cd-create-dialog .el-dialog__header) {
    padding: 18px 22px !important;
    margin: 0 !important;
    width: 100%;
    box-sizing: border-box;
    border-bottom: 1px solid var(--dp-outline-variant);
    background: var(--dp-surface-container-lowest);
}
:deep(.cd-create-dialog .el-dialog__body) {
    padding: 20px 22px !important;
    margin: 0 !important;
    width: 100%;
    box-sizing: border-box;
    max-height: 70vh;
    overflow-y: auto;
    background: var(--dp-surface-container-lowest);
}
:deep(.cd-create-dialog .el-dialog__footer) {
    padding: 14px 22px !important;
    margin: 0 !important;
    width: 100%;
    box-sizing: border-box;
    border-top: 1px solid var(--dp-outline-variant);
    background: var(--dp-surface-container-low);
}
.cd-dlg-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
}
.cd-dlg-head__left {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    flex: 1;
}
.cd-dlg-head__icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.cd-dlg-title {
    font-size: 16px;
    font-weight: 700;
    line-height: 1.3;
    color: var(--dp-on-surface);
    margin: 0 0 2px;
}
.cd-dlg-close {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: 1px solid var(--dp-outline-variant);
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface-variant);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    cursor: pointer;
}
.cd-dlg-close:hover {
    background: var(--dp-surface-container-high);
    color: var(--dp-on-surface);
}
.cd-form-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 0 14px;
}
@media (min-width: 640px) {
    .cd-form-grid {
        grid-template-columns: 1fr 1fr;
    }
    .cd-col-span-2 {
        grid-column: span 2;
    }
}
.cd-dlg-form :deep(.el-form-item) {
    margin-bottom: 14px;
}
.cd-dlg-form :deep(.el-form-item__label) {
    font-size: 12px;
    font-weight: 600;
    color: var(--dp-on-surface);
    padding-bottom: 4px;
}
.cd-dialog-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.cd-dialog-footer__actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

/* ── Upload Dropzone ─────────────────────────────────────────────── */
.cd-upload-body {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.cd-dropzone {
    border: 1.5px dashed var(--dp-outline-variant);
    border-radius: 10px;
    background: var(--dp-surface-container-low);
    padding: 28px 16px;
    text-align: center;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    transition: border-color 0.15s ease, background 0.15s ease;
}
.cd-dropzone:hover {
    border-color: var(--dp-primary);
    background: var(--dp-surface-container);
}
.cd-dropzone__icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 2px;
}
.cd-hidden-input {
    display: none;
}
.cd-selected-file {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 8px;
    background: var(--dp-surface-container-low);
    border: 1px solid var(--dp-outline-variant);
    font-size: 12px;
}
.cd-error-text {
    color: var(--el-color-danger, #dc2626);
    margin: 0;
}

.mkt-link {
    font-weight: 700;
    color: var(--dp-primary);
    text-decoration: none;
    background: none;
    border: none;
    cursor: pointer;
    font-size: 12px;
    font-family: var(--dp-font-sans);
}
.mkt-link:hover {
    text-decoration: underline;
}

/* ── Clean Custom Pagination (No Dropdown) ───────────────────────── */
.cd-pager-bar {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding-top: 14px;
    border-top: 1px solid var(--dp-outline-variant);
}
@media (min-width: 640px) {
    .cd-pager-bar {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
}
.cd-pager-nav {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    flex-wrap: wrap;
}
.cd-pager-btn {
    min-width: 30px;
    height: 30px;
    padding: 0 8px;
    border-radius: 7px;
    border: 1px solid var(--dp-outline-variant);
    background: var(--dp-surface-container-lowest);
    color: var(--dp-on-surface);
    font-size: 12px;
    font-weight: 700;
    font-family: var(--dp-font-sans);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.cd-pager-btn:hover:not(:disabled):not(.cd-pager-btn--active) {
    background: var(--dp-surface-container-low);
    border-color: var(--dp-primary);
    color: var(--dp-primary);
}
.cd-pager-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}
.cd-pager-btn--active {
    background: var(--dp-primary);
    border-color: var(--dp-primary);
    color: var(--dp-on-primary);
}
.cd-pager-btn--nav {
    padding: 0 10px;
}
.cd-pager-ellipsis {
    padding: 0 4px;
    font-size: 12px;
    font-weight: 700;
    color: var(--dp-on-surface-variant);
    user-select: none;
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