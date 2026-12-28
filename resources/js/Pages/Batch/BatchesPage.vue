<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import CreateLotFromBatchModal from '@/Components/Modals/CreateLotFromBatchModal.vue';
import AddBatchModal from '@/Components/Modals/AddBatchModal.vue';

const props = defineProps({
    batches: {
        type: Object,
        default: () => ({ data: [], meta: { total: 0, current_page: 1, last_page: 1, from: 0, to: 0 } }),
    },
    stats: {
        type: Object,
        default: () => ({ total_batches: 0, received_batches: 0, processing_batches: 0, pending_batches: 0, assigned_batches: 0, total_weight: 0 }),
    },
    filters: {
        type: Object,
        default: () => ({ search: '', status: null }),
    },
    processingMethods: { type: Array, default: () => [] },
    dryingMethodOptions: { type: Array, default: () => [] },
    millingOptions: { type: Array, default: () => [] },
    varietyOptions: { type: Array, default: () => [] },
    currencyOptions: { type: Array, default: () => [] },
    availableFarmCollections: { type: Array, default: () => [] },
});

const activeTab = ref(props.filters.status || 'all');
const searchQuery = ref(props.filters.search || '');
const createLotOpen = ref(false);
const selectedBatch = ref(null);
const createBatchOpen = ref(false);
let debounceId;

const tabs = computed(() => [
    { id: 'all', label: 'All batches', count: Number(props.stats.total_batches || 0) },
    { id: 'received', label: 'Received', count: Number(props.stats.received_batches || 0) },
    { id: 'processing', label: 'Processing', count: Number(props.stats.processing_batches || 0) },
    { id: 'pending', label: 'Pending', count: Number(props.stats.pending_batches || 0) },
    { id: 'assigned_to_lot', label: 'Assigned to lot', count: Number(props.stats.assigned_batches || 0) },
]);

const visiblePages = computed(() => {
    const current = Number(props.batches.meta?.current_page || 1);
    const last = Number(props.batches.meta?.last_page || 1);
    const pages = [];
    for (let page = Math.max(1, current - 1); page <= Math.min(last, current + 1); page += 1) pages.push(page);
    return pages;
});

const rangeSummary = computed(() => {
    const { from = 0, to = 0, total = 0 } = props.batches.meta || {};
    return total ? `Showing ${from}–${to} of ${total} batches` : 'No batches recorded';
});

const statsCards = computed(() => [
    { label: 'Total batches', value: Number(props.stats.total_batches || 0).toLocaleString(), note: 'All recorded batches', icon: 'bi-box-seam' },
    { label: 'Processing', value: Number(props.stats.processing_batches || 0).toLocaleString(), note: 'Being prepared', icon: 'bi-arrow-repeat' },
    { label: 'Received', value: Number(props.stats.received_batches || 0).toLocaleString(), note: 'At the warehouse', icon: 'bi-check2-circle' },
    { label: 'Total weight', value: `${Number(props.stats.total_weight || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} kg`, note: 'Across all batches', icon: 'bi-speedometer2' },
]);

const statusSummary = computed(() => tabs.value.slice(1));

function visitBatchIndex(page = 1) {
    router.get(route('batch.index'), {
        page,
        search: searchQuery.value.trim() || undefined,
        status: activeTab.value === 'all' ? undefined : activeTab.value,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

function selectTab(tabId) {
    activeTab.value = tabId;
    visitBatchIndex(1);
}

function openCreateLot(batch) {
    selectedBatch.value = batch;
    createLotOpen.value = true;
}

watch(searchQuery, () => {
    if (debounceId) window.clearTimeout(debounceId);
    debounceId = window.setTimeout(() => visitBatchIndex(1), 280);
});

onBeforeUnmount(() => {
    if (debounceId) window.clearTimeout(debounceId);
});

function formatWeight(value) {
    return Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatDate(value) {
    if (!value) return '—';
    return new Intl.DateTimeFormat('en-UG', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(value));
}

function statusLabel(value) {
    return String(value || 'pending').replaceAll('_', ' ');
}

function statusTone(value) {
    return ({ received: 'success', processing: 'warning', pending: 'info' })[value] || 'info';
}
</script>

<template>
    <MainLayout title="Batches">
        <div class="batch-page">
            <header class="batch-page__header">
                <div>
                    <p class="batch-eyebrow">Bean Origin <span>/</span> Inventory <span>/</span> Batches</p>
                    <h1 class="batch-title">Batches</h1>
                    <p class="batch-subtitle">View and manage coffee batches for processing and lot creation.</p>
                </div>
            </header>

            <nav class="batch-tabs" aria-label="Batch status filters" role="tablist">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    role="tab"
                    class="batch-tab"
                    :class="{ 'is-active': activeTab === tab.id }"
                    :aria-selected="activeTab === tab.id"
                    @click="selectTab(tab.id)"
                >
                    <span>{{ tab.label }}</span>
                    <span class="batch-tab__count">{{ tab.count }}</span>
                </button>
                <div class="batch-tabs__actions">
                    <button type="button" class="batch-button batch-button--primary" @click="createBatchOpen = true">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> Create batch
                    </button>
                </div>
            </nav>

            <section class="batch-stats" aria-label="Batch summary">
                <article v-for="stat in statsCards" :key="stat.label" class="batch-card batch-stat">
                    <div class="batch-stat__top">
                        <span class="batch-stat__label">{{ stat.label }}</span>
                        <span class="batch-stat__icon"><i class="bi" :class="stat.icon" aria-hidden="true"></i></span>
                    </div>
                    <strong class="batch-stat__value">{{ stat.value }}</strong>
                    <small class="batch-stat__note">{{ stat.note }}</small>
                </article>
            </section>

            <div class="batch-content-grid">
                <section class="batch-card batch-status-panel" aria-labelledby="batch-status-title">
                    <div class="batch-section-heading">
                        <h2 id="batch-status-title">Batch status</h2>
                    </div>
                    <div class="batch-status-list">
                        <button
                            v-for="item in statusSummary"
                            :key="item.id"
                            type="button"
                            class="batch-status-item"
                            @click="selectTab(item.id)"
                        >
                            <span class="batch-status-item__icon"><i class="bi" :class="item.id === 'received' ? 'bi-check2-circle' : item.id === 'processing' ? 'bi-arrow-repeat' : 'bi-hourglass-split'" aria-hidden="true"></i></span>
                            <span class="batch-status-item__label">{{ item.label }}</span>
                            <strong>{{ item.count }}</strong>
                            <i class="bi bi-chevron-right batch-status-item__arrow" aria-hidden="true"></i>
                        </button>
                    </div>
                </section>

                <section class="batch-card batch-table-section" aria-labelledby="my-batches-title">
                    <div class="batch-table-toolbar">
                        <div class="batch-section-heading">
                            <h2 id="my-batches-title">My batches</h2>
                            <p>{{ rangeSummary }}</p>
                        </div>
                        <label class="batch-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <span class="visually-hidden">Search batches</span>
                            <input v-model="searchQuery" type="search" placeholder="Search batch or warehouse" />
                        </label>
                    </div>

                    <div class="batch-table-wrap">
                        <el-table :data="batches.data || []" row-key="id" stripe class="batch-table" table-layout="fixed" style="width: 100%">
                            <el-table-column label="Batch" min-width="115">
                                <template #default="{ row }">
                                    <Link :href="row.show_url || route('batch.show', row.id)" class="app-table-code batch-code">{{ row.batch_number }}</Link>
                                    <small class="batch-table__secondary">{{ formatDate(row.created_at) }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Warehouse / coffee" min-width="130">
                                <template #default="{ row }">
                                    <strong class="batch-table__primary">{{ row.warehouse_location || 'Location not set' }}</strong>
                                    <small class="batch-table__secondary">{{ row.variety || 'Coffee variety not set' }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Quantity" min-width="112">
                                <template #default="{ row }">
                                    <strong>{{ formatWeight(row.net_weight_kg) }} kg</strong>
                                    <small class="batch-table__secondary">{{ Number(row.quantity_bags || 0).toLocaleString() }} bags</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Condition / status" min-width="125">
                                <template #default="{ row }">
                                    <strong class="batch-table__primary">{{ row.moisture_content ? `${Number(row.moisture_content).toFixed(1)}% moisture` : 'Moisture not set' }}</strong>
                                    <el-tag :type="statusTone(row.status)" effect="plain" size="small">{{ statusLabel(row.status) }}</el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column label="Actions" width="112">
                                <template #default="{ row }">
                                    <button
                                        v-if="row.can_manage && Number(row.available_for_lot_kg ?? row.net_weight_kg ?? 0) > 0"
                                        type="button"
                                        class="batch-row-action batch-row-action--primary"
                                        @click="openCreateLot(row)"
                                    >Create lot</button>
                                </template>
                            </el-table-column>
                            <template #empty>
                                <el-empty description="No batches in this view" :image-size="52" />
                            </template>
                        </el-table>
                    </div>

                    <div class="batch-mobile-list">
                        <article v-for="row in batches.data || []" :key="row.id" class="batch-mobile-card">
                            <div class="batch-mobile-card__top">
                                <Link :href="row.show_url || route('batch.show', row.id)" class="app-table-code batch-code">{{ row.batch_number }}</Link>
                                <el-tag :type="statusTone(row.status)" effect="plain" size="small">{{ statusLabel(row.status) }}</el-tag>
                            </div>
                            <strong>{{ row.warehouse_location || 'Location not set' }}</strong>
                            <small class="batch-table__secondary">{{ row.variety || 'Coffee variety not set' }} · {{ formatDate(row.created_at) }}</small>
                            <div class="batch-mobile-card__details">
                                <span><small>Bags</small><strong>{{ Number(row.quantity_bags || 0).toLocaleString() }}</strong></span>
                                <span><small>Weight</small><strong>{{ formatWeight(row.net_weight_kg) }} kg</strong></span>
                                <span><small>Moisture</small><strong>{{ row.moisture_content ? `${Number(row.moisture_content).toFixed(1)}%` : '—' }}</strong></span>
                            </div>
                            <div class="batch-row-actions">
                                <Link :href="row.show_url || route('batch.show', row.id)" class="batch-row-action">View batch</Link>
                                <button
                                    v-if="row.can_manage && Number(row.available_for_lot_kg ?? row.net_weight_kg ?? 0) > 0"
                                    type="button"
                                    class="batch-row-action batch-row-action--primary"
                                    @click="openCreateLot(row)"
                                >Create lot</button>
                            </div>
                        </article>
                        <el-empty v-if="!batches.data?.length" description="No batches in this view" :image-size="52" />
                    </div>

                    <div v-if="batches.meta?.last_page > 1" class="batch-pagination">
                        <span>{{ rangeSummary }}</span>
                        <div class="batch-pagination__controls">
                            <button type="button" :disabled="batches.meta.current_page <= 1" @click="visitBatchIndex(Math.max(1, batches.meta.current_page - 1))">Previous</button>
                            <button
                                v-for="page in visiblePages"
                                :key="page"
                                type="button"
                                :class="{ 'is-active': page === batches.meta.current_page }"
                                @click="visitBatchIndex(page)"
                            >{{ page }}</button>
                            <button type="button" :disabled="batches.meta.current_page >= batches.meta.last_page" @click="visitBatchIndex(Math.min(batches.meta.last_page, batches.meta.current_page + 1))">Next</button>
                        </div>
                    </div>
                </section>
            </div>
        </div>
        <CreateLotFromBatchModal
            v-if="selectedBatch"
            v-model="createLotOpen"
            :batch="selectedBatch"
            :processing-methods="processingMethods"
        />
        <AddBatchModal
            v-model="createBatchOpen"
            :process-options="processingMethods"
            :variety-options="varietyOptions"
            :drying-method-options="dryingMethodOptions"
            :currency-options="currencyOptions"
            :milling-options="millingOptions"
            :available-farm-collections="availableFarmCollections"
        />
    </MainLayout>
</template>

<style scoped>
.batch-page { display: flex; flex-direction: column; gap: 14px; color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.batch-page__header { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
.batch-eyebrow { margin: 0; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; }
.batch-eyebrow span { padding: 0 5px; color: var(--dp-outline); }
.batch-title { margin: 4px 0; color: var(--dp-on-surface); font-size: 1.75rem; font-weight: 800; letter-spacing: -.025em; line-height: 1.2; }
.batch-subtitle { margin: 0; color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.5; }
.batch-card { min-width: 0; overflow: hidden; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); }
.batch-tabs { display: flex; min-width: 0; align-items: center; gap: 4px; padding: 4px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--dp-surface-container-low); }
.batch-tab { display: inline-flex; min-height: 38px; align-items: center; gap: 7px; padding: 7px 10px; border: 1px solid transparent; border-radius: 7px; background: transparent; color: var(--dp-on-surface-variant); cursor: pointer; font: 700 .78125rem/1.2 var(--dp-font-sans); white-space: nowrap; }
.batch-tab:hover:not(.is-active) { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.batch-tab.is-active { border-color: #000; background: #000; color: #fff; }
.batch-tab__count { display: inline-flex; min-width: 20px; justify-content: center; padding: 2px 6px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font: 700 .65625rem/1 var(--dp-font-mono); }
.batch-tab.is-active .batch-tab__count { background: rgb(255 255 255 / 16%); color: #fff; }
.batch-tabs__actions { display: flex; justify-content: flex-end; flex: 1; margin-left: auto; }
.batch-button { display: inline-flex; min-height: 34px; align-items: center; justify-content: center; gap: 7px; padding: 0 12px; border: 1px solid var(--dp-outline-variant); border-radius: var(--radius-control); color: var(--dp-on-surface); background: var(--dp-surface-container-lowest); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 700; text-decoration: none; white-space: nowrap; cursor: pointer; }
.batch-button--primary { border-color: #000; background: #000; color: #fff; }
.batch-button--primary:hover { background: #252525; color: #fff; }
.batch-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px; }
.batch-stat { display: flex; min-height: 82px; flex-direction: column; justify-content: space-between; padding: 9px 11px; }
.batch-stat__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.batch-stat__label { color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 650; }
.batch-stat__icon { display: grid; width: 25px; height: 25px; flex: 0 0 25px; place-items: center; border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 12px; }
.batch-stat__value { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.15rem; font-weight: 800; line-height: 1.15; overflow-wrap: anywhere; }
.batch-stat__note { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.batch-content-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; }
.batch-status-panel { grid-column: span 4; order: 2; }
.batch-table-section { grid-column: span 8; order: 1; }
.batch-section-heading h2 { margin: 0; color: var(--dp-on-surface); font-size: 1rem; font-weight: 750; }
.batch-section-heading p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .75rem; }
.batch-status-panel .batch-section-heading { padding: 12px; border-bottom: 1px solid var(--dp-outline-variant); }
.batch-status-list { display: flex; flex-direction: column; }
.batch-status-item { display: flex; min-height: 58px; align-items: center; gap: 10px; padding: 10px 12px; border: 0; border-bottom: 1px solid var(--dp-outline-variant); background: transparent; color: var(--dp-on-surface); cursor: pointer; text-align: left; }
.batch-status-item:last-child { border-bottom: 0; }
.batch-status-item:hover { background: var(--dp-surface-container-low); }
.batch-status-item__icon { display: grid; width: 32px; height: 32px; flex: 0 0 32px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); }
.batch-status-item__label { flex: 1; font-size: .8125rem; font-weight: 650; }
.batch-status-item strong { font-family: var(--dp-font-mono); font-size: .875rem; }
.batch-status-item__arrow { color: var(--dp-on-surface-variant); font-size: .7rem; }
.batch-table-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px; border-bottom: 1px solid var(--dp-outline-variant); flex-wrap: wrap; }
.batch-search { display: flex; width: min(100%, 270px); min-height: 34px; align-items: center; gap: 7px; padding: 0 9px; border: 1px solid var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface-variant); }
.batch-search input { width: 100%; min-width: 0; border: 0; outline: 0; background: transparent; color: var(--dp-on-surface); font: 400 .75rem var(--dp-font-sans); }
.batch-table-wrap { width: 100%; overflow: hidden; }
.batch-table-wrap :deep(.el-table) { width: 100% !important; --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .8125rem; }
.batch-table-wrap :deep(.el-table th.el-table__cell) { color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 750; text-transform: uppercase; }
.batch-table-wrap :deep(.el-table td.el-table__cell) { height: 58px; }
.batch-table__primary { display: block; color: var(--dp-on-surface); font-size: .75rem; }
.batch-table__secondary { display: block; margin-top: 3px; color: var(--dp-on-surface-variant); font-size: .6875rem; }
.batch-code { display: block; color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: .75rem; font-weight: 750; letter-spacing: -.01em; text-decoration: none; overflow-wrap: anywhere; }
.batch-code:hover { color: var(--dp-on-surface); text-decoration: none; }
.batch-row-actions { display: flex; align-items: center; gap: 8px; }
.batch-row-action { color: var(--dp-primary); font-size: .6875rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
.batch-row-action:hover { color: var(--dp-on-surface); text-decoration: underline; }
.batch-row-action--primary { padding: 5px 7px; border: 0; border-radius: 5px; background: var(--dp-surface-container-low); cursor: pointer; font-family: var(--dp-font-sans); }
.batch-mobile-list { display: none; }
.batch-mobile-card { display: flex; flex-direction: column; gap: 5px; padding: 12px; border-bottom: 1px solid var(--dp-outline-variant); }
.batch-mobile-card__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
.batch-mobile-card__top .batch-code { flex: 1; }
.batch-mobile-card__details { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 7px; margin: 7px 0; }
.batch-mobile-card__details span { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.batch-mobile-card__details small { color: var(--dp-on-surface-variant); font-size: .625rem; text-transform: uppercase; }
.batch-mobile-card__details strong { font-size: .6875rem; overflow-wrap: anywhere; }
.batch-pagination { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; border-top: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface-variant); font-size: .6875rem; flex-wrap: wrap; }
.batch-pagination__controls { display: flex; gap: 5px; }
.batch-pagination__controls button { min-height: 30px; padding: 0 9px; border: 1px solid var(--dp-outline-variant); border-radius: 5px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); cursor: pointer; font-size: .6875rem; }
.batch-pagination__controls button.is-active { border-color: #000; background: #000; color: #fff; }
.batch-pagination__controls button:disabled { cursor: not-allowed; opacity: .45; }
@media (max-width: 1100px) { .batch-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 960px) { .batch-status-panel, .batch-table-section { grid-column: span 12; } }
@media (max-width: 760px) {
    .batch-tabs { flex-wrap: wrap; }
    .batch-tabs__actions { flex: 1 0 100%; justify-content: flex-start; padding: 2px; }
    .batch-table-wrap { display: none; }
    .batch-mobile-list { display: block; }
}
@media (max-width: 560px) {
    .batch-stats { grid-template-columns: 1fr 1fr; }
    .batch-title { font-size: 1.5rem; }
    .batch-search { width: 100%; }
    .batch-pagination { align-items: flex-start; }
    .batch-pagination__controls { width: 100%; justify-content: space-between; }
}
</style>
