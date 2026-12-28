<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import BuyerRequestDialog from '@/Components/Modals/BuyerRequestDialog.vue';

const props = defineProps({
    requests: { type: Object, default: () => ({ data: [], links: [], meta: {} }) },
    myActivityRequests: { type: Object, default: () => ({ data: [] }) },
    requestStats: { type: Object, default: () => ({ open: 0, responses: 0, negotiating: 0, fulfilled: 0 }) },
    filters: { type: Object, default: () => ({}) },
    coffeeTypes: { type: Array, default: () => [] },
    grades: { type: Array, default: () => [] },
    processingMethods: { type: Array, default: () => [] },
    origins: { type: Array, default: () => [] },
    destinations: { type: Array, default: () => [] },
    currencies: { type: Array, default: () => [] },
});

const showCreate = ref(false);
const myActivityRequests = computed(() => props.myActivityRequests?.data || []);
const dialogOptions = computed(() => ({
    coffeeTypes: props.coffeeTypes, grades: props.grades, processingMethods: props.processingMethods,
    origins: props.origins, destinations: props.destinations, currencies: props.currencies,
}));
const totalRequests = computed(() => props.requests?.meta?.total ?? props.requests?.data?.length ?? 0);
const requestSummaryStats = computed(() => [
    { label: 'Open requests', value: props.requestStats.open, detail: 'Across the platform', icon: 'bi-broadcast' },
    { label: 'Responses received', value: props.requestStats.responses, detail: 'Active seller responses', icon: 'bi-chat-square-text' },
    { label: 'Under negotiation', value: props.requestStats.negotiating, detail: 'Across the platform', icon: 'bi-arrow-left-right' },
    { label: 'Fulfilled', value: props.requestStats.fulfilled, detail: 'Across the platform', icon: 'bi-check2-circle' },
]);

const requestTabs = [
    { key: 'all', label: 'All Requests', icon: 'bi-collection' },
    { key: 'mine', label: 'My Requests', icon: 'bi-person-check' },
    { key: 'open', label: 'Open Requests', icon: 'bi-broadcast' },
    { key: 'responses', label: 'My Responses', icon: 'bi-chat-square-text' },
    { key: 'closed', label: 'Closed', icon: 'bi-archive' },
];

const activeTab = ref(props.filters?.view || 'all');

const corridor = ref({
    greeting: 'Buyer Requests',
    subtitle: 'Publish coffee requirements, review seller quotations and track each sourcing request.',
});

const requestPreview = computed(() => (props.requests?.data || []).slice(0, 5).map((request) => ({
    id: request.id,
    code: request.request_number || `REQ-${request.id}`,
    grade: [request.crop_type, request.variety, request.grade].filter(Boolean).join(' · ') || 'Coffee requirement',
    volume: `${Number(request.quantity || 0).toLocaleString()} ${request.unit || 'kg'}`,
    status: request.status || 'unknown',
})));

const tabSummaryStats = requestSummaryStats;

function selectRequestTab(view) {
    activeTab.value = view;
    const query = { view };
    router.get(route('buyer-requests.index'), query, { preserveState: true, preserveScroll: true, replace: true });
}

function requestStatusType(status) {
    if (['published', 'pending', 'negotiating'].includes(status)) return 'success';
    if (['cancelled', 'rejected'].includes(status)) return 'danger';
    return 'info';
}

</script>

<template>
    <MainLayout title="Buyer Requests">
        <div class="inv-page">
            <header class="inv-hero">
                <div class="inv-hero__top">
                    <div class="inv-hero__text">
                        <p class="inv-eyebrow">
                            Bean Origin <span>/</span> Commodity Exchange <span>/</span> Buyer Requests
                        </p>
                        <div class="inv-title-row">
                            <h1 class="dp-display-md inv-title">{{ corridor.greeting }}</h1>
                        </div>
                        <p class="dp-body-md inv-subtitle">{{ corridor.subtitle }}</p>
                    </div>

                </div>
            </header>

            <nav class="inv-category-nav" aria-label="Buyer request views">
                <div class="inv-category-tabs" role="tablist">
                    <button v-for="tab in requestTabs" :key="tab.key" type="button" role="tab"
                        class="inv-category-tab" :aria-selected="activeTab === tab.key"
                        :class="{ 'is-active': activeTab === tab.key }" @click="selectRequestTab(tab.key)">
                        <i class="bi" :class="tab.icon" aria-hidden="true"></i>
                        <span>{{ tab.label }}</span>
                    </button>
                </div>
                <div class="inv-category-actions">
                    <el-button type="primary" class="inv-action-button inv-action-button--primary" @click="showCreate = true">
                        <i class="bi bi-plus-circle" aria-hidden="true"></i> New request
                    </el-button>
                </div>
            </nav>

            <section class="inv-tab-summary" aria-label="Exchange activity summary">
                <article v-for="stat in tabSummaryStats" :key="stat.label" class="inv-tab-summary__item">
                    <span class="inv-tab-summary__icon"><i class="bi" :class="stat.icon" aria-hidden="true"></i></span>
                    <div class="inv-tab-summary__copy">
                        <span class="inv-tab-summary__label">{{ stat.label }}</span>
                        <strong>{{ stat.value }}</strong>
                        <small>{{ stat.detail }}</small>
                    </div>
                </article>
            </section>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__left inv-records buyer-my-requests-panel" aria-label="My Requests">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading"><h2>My Requests</h2></div>
                        <span class="inv-chip inv-chip--fixed">{{ myActivityRequests.length }} recent</span>
                    </div>
                    <div v-if="myActivityRequests.length" class="inv-table-frame buyer-my-requests-table-frame">
                        <el-table :data="myActivityRequests" row-key="id" stripe class="inv-el-table buyer-my-requests-table" table-layout="fixed" style="width: 100%; min-width: 100%">
                            <el-table-column label="Request details" width="48%">
                                <template #default="{ row }">
                                    <Link :href="route('buyer-requests.show', row.id)" class="app-table-code inv-link">{{ row.request_number || `REQ-${row.id}` }}</Link>
                                    <strong class="buyer-my-request-detail">{{ [row.crop_type, row.grade].filter(Boolean).join(' · ') || 'Coffee request' }}</strong>
                                    <small class="buyer-my-request-route">{{ [row.origin, row.destination].filter(Boolean).join(' → ') || 'Route not specified' }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Quantity" width="20%">
                                <template #default="{ row }"><span class="inv-mono">{{ Number(row.quantity || 0).toLocaleString() }} {{ row.unit || 'kg' }}</span></template>
                            </el-table-column>
                            <el-table-column label="Status & activity" width="32%">
                                <template #default="{ row }">
                                    <div class="buyer-my-request-status">
                                        <el-tag :type="requestStatusType(row.status)" effect="plain" size="small">{{ row.status.replaceAll('_', ' ') }}</el-tag>
                                        <span class="buyer-request-activity"><i class="bi" :class="row.is_my_request ? 'bi-person-check' : 'bi-chat-square-text'" aria-hidden="true"></i>{{ row.is_my_request ? (row.has_my_response ? 'Submitted & responded' : 'Submitted') : 'Responded' }}</span>
                                    </div>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>
                    <div v-if="myActivityRequests.length" class="buyer-my-requests-mobile">
                        <article v-for="row in myActivityRequests" :key="row.id" class="buyer-request-mobile-card">
                            <div class="buyer-request-mobile-card__top">
                                <Link :href="route('buyer-requests.show', row.id)" class="app-table-code buyer-request-preview__link">{{ row.request_number || `REQ-${row.id}` }}</Link>
                                <el-tag :type="requestStatusType(row.status)" effect="plain" size="small">{{ row.status.replaceAll('_', ' ') }}</el-tag>
                            </div>
                            <strong class="buyer-my-request-detail">{{ [row.crop_type, row.grade].filter(Boolean).join(' · ') || 'Coffee request' }}</strong>
                            <small class="buyer-my-request-route">{{ [row.origin, row.destination].filter(Boolean).join(' → ') || 'Route not specified' }}</small>
                            <div class="buyer-request-mobile-card__bottom">
                                <span class="buyer-request-mobile-card__quantity"><i class="bi bi-box-seam" aria-hidden="true"></i>{{ Number(row.quantity || 0).toLocaleString() }} {{ row.unit || 'kg' }}</span>
                                <span class="buyer-request-activity"><i class="bi" :class="row.is_my_request ? 'bi-person-check' : 'bi-chat-square-text'" aria-hidden="true"></i>{{ row.is_my_request ? (row.has_my_response ? 'Submitted & responded' : 'Submitted') : 'Responded' }}</span>
                            </div>
                        </article>
                    </div>
                    <div v-else class="buyer-request-preview-empty">You have not submitted a request or response yet.</div>
                </section>

                <section class="inv-card inv-split-grid__right buyer-port-panel buyer-requests-panel" aria-label="Requests">
                    <div class="inv-card__head buyer-requests-panel__head">
                        <div class="inv-card__head-label">
                            <i class="bi bi-file-earmark-text inv-tone-text" aria-hidden="true"></i>
                            <span>Requests</span>
                        </div>
                        <div class="inv-category-actions">
                            <span class="inv-chip inv-chip--fixed">{{ totalRequests }} total</span>
                        </div>
                    </div>
                    <div v-if="requestPreview.length" class="buyer-request-preview-wrap">
                        <el-table :data="requestPreview" class="buyer-request-preview" size="small" table-layout="fixed" style="width: 100%">
                            <el-table-column min-width="145">
                                <template #header><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Request</template>
                                <template #default="{ row }">
                                    <Link :href="route('buyer-requests.show', row.id)" class="app-table-code buyer-request-preview__link">{{ row.code }}</Link>
                                    <span class="buyer-request-preview__detail">{{ row.grade }}</span>
                                </template>
                            </el-table-column>
                            <el-table-column prop="volume" width="105">
                                <template #header><i class="bi bi-box-seam" aria-hidden="true"></i> Quantity</template>
                            </el-table-column>
                            <el-table-column width="105">
                                <template #header><i class="bi bi-circle-half" aria-hidden="true"></i> Status</template>
                                <template #default="{ row }">
                                    <el-tag :type="requestStatusType(row.status)" effect="plain" size="small">{{ row.status.replaceAll('_', ' ') }}</el-tag>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>
                    <div v-if="requestPreview.length" class="buyer-request-preview-mobile">
                        <article v-for="row in requestPreview" :key="row.id" class="buyer-request-mobile-card">
                            <div class="buyer-request-mobile-card__top">
                                <Link :href="route('buyer-requests.show', row.id)" class="app-table-code buyer-request-preview__link">{{ row.code }}</Link>
                                <el-tag :type="requestStatusType(row.status)" effect="plain" size="small">{{ row.status.replaceAll('_', ' ') }}</el-tag>
                            </div>
                            <strong class="buyer-my-request-detail">{{ row.grade }}</strong>
                            <div class="buyer-request-mobile-card__bottom">
                                <span class="buyer-request-mobile-card__quantity"><i class="bi bi-box-seam" aria-hidden="true"></i>{{ row.volume }}</span>
                                <span class="buyer-request-mobile-card__open">Open request <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                            </div>
                        </article>
                    </div>
                    <div v-else class="buyer-request-preview-empty">No requests to display.</div>
                </section>
            </div>

        </div>
        <BuyerRequestDialog v-model="showCreate" :options="dialogOptions" />
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }

.inv-page { font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 14px; color: var(--dp-on-surface); }
.inv-mono { font-family: var(--dp-font-mono); }
.inv-muted { color: var(--dp-on-surface-variant); }
.inv-strong { font-weight: 700; color: var(--dp-on-surface); }
.inv-small { font-size: 11px; }
.inv-block { display: block; }
.inv-tone-text { color: var(--dp-primary); }
.inv-tone-text--secondary { color: var(--dp-on-secondary-container); }
.inv-link { font-size: 12px; font-weight: 700; color: var(--dp-primary); text-decoration: none; }
.inv-link:hover { text-decoration: underline; }

.inv-hero { background: transparent; padding: 0; }
.inv-hero__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
.inv-hero__text { min-width: 0; }
.inv-eyebrow { margin: 0; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; }
.inv-eyebrow span { padding: 0 5px; color: var(--dp-outline); }
.inv-eyebrow-sm { color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
.inv-title-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 4px 0; }
.inv-title { margin: 0; font-size: 1.75rem; line-height: 1.2; font-weight: 800; letter-spacing: -.025em; color: var(--dp-on-surface); }
.inv-subtitle { font-size: .8125rem; line-height: 1.5; color: var(--dp-on-surface-variant); margin: 0; }

.inv-tab-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.inv-tab-summary__item { display: flex; min-width: 0; align-items: center; gap: 11px; padding: 11px 13px; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); }
.inv-tab-summary__icon { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 16px; }
.inv-tab-summary__copy { display: grid; min-width: 0; grid-template-columns: 1fr auto; align-items: baseline; gap: 2px 10px; }
.inv-tab-summary__label { color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 650; }
.inv-tab-summary__copy strong { grid-column: 2; grid-row: 1 / span 2; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.2rem; line-height: 1; font-weight: 800; }
.inv-tab-summary__copy small { color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.35; }

.inv-category-nav { display: flex; width: 100%; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; padding: 4px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--dp-surface-container-low); flex-wrap: wrap; }
.inv-category-tabs { display: flex; flex: 0 1 auto; min-width: 0; gap: 3px; overflow-x: auto; scrollbar-width: none; }
.inv-category-tabs::-webkit-scrollbar { display: none; }
.inv-category-tab { display: inline-flex; min-height: 38px; align-items: center; gap: 7px; padding: 7px 10px; border: 1px solid transparent; border-radius: 7px; background: transparent; color: var(--dp-on-surface-variant); font: 700 .78125rem/1.2 var(--dp-font-sans); cursor: pointer; white-space: nowrap; }
.inv-category-tab:hover:not(.is-active) { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.inv-category-tab.is-active { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-tab-count { display: inline-flex; min-width: 20px; padding: 2px 6px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font: 700 .65625rem/1 var(--dp-font-mono); }
.inv-category-tab.is-active .inv-tab-count { background: rgb(255 255 255 / 16%); color: var(--dp-on-primary); }

.inv-category-actions { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.inv-action-button.el-button { min-height: 34px; height: 34px; margin: 0; padding: 0 10px; border-color: var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 700; }
.inv-action-button.el-button:hover { border-color: var(--dp-primary); background: var(--dp-surface-container-low); color: var(--dp-primary); }
.inv-action-button.el-button i { margin-right: 4px; font-size: 13px; }
.inv-action-button--primary.el-button, .inv-action-button--primary.el-button:hover { border-color: #000; background: #000; color: #fff; }
.inv-btn--block { width: 100%; }

.inv-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 14px; display: flex; flex-direction: column; gap: 12px; }
.inv-card__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.inv-card__head-label { display: flex; align-items: center; gap: 8px; font-size: .75rem; font-weight: 800; text-transform: uppercase; color: var(--dp-on-surface); }
.inv-card__title-plain { font-size: .875rem; font-weight: 750; color: var(--dp-on-surface); }

.inv-stat__icon { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 14px; }
.inv-bar { width: 100%; height: 6px; border-radius: 999px; background: var(--dp-surface-container-high); overflow: hidden; margin: 6px 0; }
.inv-bar__fill { height: 100%; border-radius: 999px; background: var(--dp-primary); }
.inv-bar__fill.is-secondary { background: var(--dp-secondary); }

.inv-split-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; }
.inv-split-grid__left { grid-column: span 5; }
.inv-split-grid__right { grid-column: span 7; }
.buyer-port-panel { order: 1; }
.buyer-my-requests-panel { order: 2; }
.buyer-requests-panel { padding: 0; gap: 0; overflow: hidden; }
.buyer-requests-panel__head { padding: 14px; border-bottom: 1px solid var(--dp-outline-variant); }
.buyer-request-preview-wrap { min-width: 0; width: 100%; }
.buyer-request-preview { display: block; width: 100% !important; min-width: 100%; }
.buyer-request-preview__link { display: block; overflow: hidden; color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: .75rem; font-weight: 700; text-decoration: none; text-overflow: ellipsis; white-space: nowrap; }
.buyer-request-preview__detail { display: block; overflow: hidden; margin-top: 2px; color: var(--dp-on-surface-variant); font-size: .6875rem; text-overflow: ellipsis; white-space: nowrap; }
.buyer-request-preview-empty { padding: 16px 10px; color: var(--dp-on-surface-variant); font-size: .8125rem; text-align: center; }
.buyer-request-activity { display: inline-flex; align-items: center; gap: 5px; color: var(--dp-on-surface); font-size: .75rem; font-weight: 650; }
.buyer-my-requests-table-frame { width: 100%; min-width: 0; overflow: hidden; }
.buyer-my-requests-table { width: 100% !important; min-width: 100%; }
:deep(.buyer-my-requests-table .el-table__inner-wrapper),
:deep(.buyer-my-requests-table .el-table__header-wrapper),
:deep(.buyer-my-requests-table .el-table__body-wrapper),
:deep(.buyer-my-requests-table table) { width: 100% !important; min-width: 100%; }
.buyer-my-request-detail { display: block; overflow-wrap: anywhere; margin-top: 3px; color: var(--dp-on-surface); font-size: .75rem; line-height: 1.35; }
.buyer-my-request-route { display: block; overflow-wrap: anywhere; margin-top: 3px; color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.35; }
.buyer-my-request-status { display: flex; min-width: 0; flex-direction: column; align-items: flex-start; gap: 5px; }
.buyer-my-requests-mobile, .buyer-request-preview-mobile { display: none; }
:deep(.buyer-my-requests-table .cell) { padding-right: 6px; padding-left: 6px; white-space: normal; }
:deep(.buyer-my-requests-table .el-table__header-wrapper .cell) { overflow-wrap: anywhere; line-height: 1.25; }
:deep(.buyer-request-preview .el-table__cell) { padding: 7px 0; }
:deep(.buyer-request-preview .cell) { padding-right: 8px; padding-left: 8px; }
:deep(.buyer-request-preview .el-table__inner-wrapper),
:deep(.buyer-request-preview .el-table__header-wrapper),
:deep(.buyer-request-preview .el-table__body-wrapper),
:deep(.buyer-request-preview table) { width: 100% !important; min-width: 100%; }
:deep(.buyer-request-preview th .cell i) { margin-right: 4px; color: var(--dp-primary); }

.inv-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; border-radius: 4px; font-size: .6875rem; font-family: var(--dp-font-mono); font-weight: 700; background: var(--dp-surface-container); color: var(--dp-on-surface); white-space: nowrap; }
.inv-chip--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }

.inv-records { padding: 0; gap: 0; overflow: hidden; }
.inv-record-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 12px; border-bottom: 1px solid var(--dp-outline-variant); flex-wrap: wrap; }
.inv-record-heading h2 { margin: 0; font-size: 1rem; font-weight: 750; color: var(--dp-on-surface); }
.inv-table-frame { width: 100%; overflow-x: auto; background: var(--dp-surface-container-lowest); }
.inv-row-primary { color: var(--dp-on-surface); font-weight: 700; }
.inv-row-secondary { display: block; margin-top: 2px; color: var(--dp-on-surface-variant); font-size: .75rem; }
:deep(.inv-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .875rem; }
:deep(.inv-el-table td.el-table__cell) { height: 58px; }
:deep(.inv-el-table .el-button.is-link) { color: var(--dp-primary); font-weight: 700; }

@media (max-width: 1100px) {
    .inv-tab-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 960px) {
    .inv-split-grid__left, .inv-split-grid__right { grid-column: span 12; }
}
@media (max-width: 640px) {
    .inv-page { gap: 12px; }
    .inv-hero__top { gap: 8px; }
    .inv-title { font-size: 1.5rem; }
    .inv-category-nav { align-items: stretch; padding: 6px; }
    .inv-category-tabs { width: 100%; flex-basis: 100%; padding-bottom: 2px; }
    .inv-category-tab { min-height: 40px; padding: 7px 9px; }
    .inv-category-actions { justify-content: flex-end; width: 100%; }
    .inv-tab-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 7px; }
    .inv-tab-summary__item { gap: 7px; padding: 9px; }
    .inv-tab-summary__icon { width: 29px; height: 29px; flex-basis: 29px; font-size: 14px; }
    .inv-tab-summary__copy { grid-template-columns: minmax(0, 1fr); gap: 3px; }
    .inv-tab-summary__copy strong { grid-column: 1; grid-row: auto; font-size: 1rem; }
    .inv-tab-summary__copy small { font-size: .625rem; }
    .inv-split-grid { gap: 10px; }
    .inv-card { padding: 11px; gap: 10px; }
    .inv-record-toolbar { padding: 10px; }
    .buyer-my-requests-table-frame, .buyer-request-preview-wrap { display: none; }
    .buyer-my-requests-mobile, .buyer-request-preview-mobile { display: grid; gap: 8px; width: 100%; }
    .buyer-request-mobile-card { display: flex; min-width: 0; flex-direction: column; gap: 5px; padding: 10px; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-lowest); }
    .buyer-request-mobile-card__top, .buyer-request-mobile-card__bottom { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; }
    .buyer-request-mobile-card__bottom { flex-wrap: wrap; padding-top: 6px; border-top: 1px solid var(--dp-outline-variant); }
    .buyer-request-mobile-card__quantity, .buyer-request-mobile-card__open { display: inline-flex; align-items: center; gap: 5px; color: var(--dp-on-surface-variant); font-size: .6875rem; }
    .buyer-request-mobile-card__quantity { font-family: var(--dp-font-mono); }
    .buyer-request-mobile-card__open { color: var(--dp-primary); font-weight: 700; }
}
</style>
