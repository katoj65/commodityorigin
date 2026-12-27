<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import FilterForm from '@/Components/Marketplace/FilterForm.vue';
import PageTabs from '@/Components/PageTabs.vue';

const props = defineProps({
    requests: { type: Object, default: () => ({ data: [], links: [], meta: {} }) },
    filters: { type: Object, default: () => ({}) },
    stats: { type: Object, default: () => ({ total: 0, awaiting_action: 0, in_fulfilment: 0, delivered: 0 }) },
});

const myRequests = computed(() => props.requests?.data || []);
const activeView = computed(() => props.filters.view || 'all');

const corridor = ref({
    greeting: 'Sample Requests',
});

const arbitrageRows = ref([
    {
        id: 1,
        grade: 'Uganda Robusta Screen 18',
        basin: 'Central / Masaka Basin',
        farmgateUsd: '$2.80 /kg',
        farmgateLocal: '10,400 UGX',
        fobUsd: '$4.15 /kg',
        fobPort: 'FOB Mombasa',
        spread: '+$1.35 /kg',
        spreadPct: '(+48.2%)',
        marginGrade: 'High Margin',
        trend: 'up',
    },
    {
        id: 2,
        grade: 'Uganda Bugisu Arabica AA',
        basin: 'Mount Elgon Washed',
        farmgateUsd: '$3.60 /kg',
        farmgateLocal: '13,380 UGX',
        fobUsd: '$5.10 /kg',
        fobPort: 'FOB Mombasa',
        spread: '+$1.50 /kg',
        spreadPct: '(+41.7%)',
        marginGrade: 'Premium Spread',
        trend: 'up',
    },
    {
        id: 3,
        grade: 'Vietnam Robusta Gr. 2',
        basin: 'Wet Polished 5% Black',
        farmgateUsd: '$2.40 /kg',
        farmgateLocal: 'Central Highlands',
        fobUsd: '$3.85 /kg',
        fobPort: 'FOB Ho Chi Minh',
        spread: '+$1.45 /kg',
        spreadPct: '(+60.4%)',
        marginGrade: 'Wide Window',
        trend: 'flat',
    },
    {
        id: 4,
        grade: 'Brazil Santos NY 2/3',
        basin: 'Strictly Soft Fine Cup',
        farmgateUsd: '$3.10 /kg',
        farmgateLocal: 'Minas Gerais Farmgate',
        fobUsd: '$4.60 /kg',
        fobPort: 'FOB Santos',
        spread: '+$1.50 /kg',
        spreadPct: '(+48.4%)',
        marginGrade: 'Benchmark Par',
        trend: 'up',
    },
]);

const tabSummaryStats = computed(() => [
    { label: 'Sample requests', value: props.stats.total, detail: 'Accessible requests', icon: 'bi-inbox' },
    { label: 'Awaiting action', value: props.stats.awaiting_action, detail: 'Pending or clarification', icon: 'bi-hourglass-split' },
    { label: 'In fulfilment', value: props.stats.in_fulfilment, detail: 'Accepted through dispatch', icon: 'bi-box-seam' },
    { label: 'Delivered', value: props.stats.delivered, detail: 'Delivery confirmed', icon: 'bi-check2-circle' },
]);

const requestTabs = computed(() => [
    { id: 'all', label: 'All Requests', count: props.stats.tabs?.all ?? props.stats.total },
    { id: 'my_requests', label: 'My Requests', count: props.stats.tabs?.my_requests ?? 0 },
    { id: 'received_requests', label: 'Received Requests', count: props.stats.tabs?.received_requests ?? 0 },
    { id: 'pending', label: 'Pending', count: props.stats.tabs?.pending ?? 0 },
    { id: 'in_fulfilment', label: 'In Fulfilment', count: props.stats.tabs?.in_fulfilment ?? 0 },
    { id: 'closed', label: 'Closed', count: props.stats.tabs?.closed ?? 0 },
].map((tab) => ({ ...tab, href: route('sample-requests.index', { view: tab.id }) })));

const requestActions = computed(() => [
    { id: 'exchange', label: 'Explore exchange', href: route('exchange.index') },
]);

const filterMarginDraft = ref('');
const filterMargin = ref('');

const availableMargins = computed(() => [...new Set(arbitrageRows.value.map((r) => r.marginGrade))]);

const filteredArbitrageRows = computed(() => {
    if (!filterMargin.value) return arbitrageRows.value;
    return arbitrageRows.value.filter((row) => row.marginGrade === filterMargin.value);
});

function applyFilters() {
    filterMargin.value = filterMarginDraft.value;
}

function clearFilters() {
    filterMarginDraft.value = '';
    filterMargin.value = '';
}

function statusLabel(status) {
    return String(status || 'unknown').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function sampleStatusType(status) {
    if (['accepted', 'preparing', 'dispatched', 'delivered'].includes(status)) return 'success';
    if (['rejected', 'cancelled'].includes(status)) return 'danger';
    if (['pending', 'clarification_requested'].includes(status)) return 'warning';
    return 'info';
}

function visitPage(url) {
    if (url) router.visit(url, { preserveScroll: true });
}

</script>

<template>
    <MainLayout title="Sample Requests">
        <Head title="Sample Requests" />
        <div class="inv-page">
            <header class="inv-hero">
                <div class="inv-hero__top">
                    <div class="inv-hero__text">
                        <p class="inv-eyebrow">
                            Bean Origin <span>/</span> Commodity Exchange <span>/</span> Sample Requests
                        </p>
                        <div class="inv-title-row">
                            <h1 class="dp-display-md inv-title">{{ corridor.greeting }}</h1>
                        </div>
                    </div>

                </div>
            </header>

            <PageTabs :tabs="requestTabs" :actions="requestActions" :active="activeView" label="Sample request views" actions-label="Related pages" />

            <section class="inv-tab-summary" aria-label="Sample request summary">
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
                <section class="inv-card inv-split-grid__right inv-records sample-farmgate-panel" aria-label="Farmgate vs export price arbitrage">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>Farmgate vs. Export Price Arbitrage</h2>
                            <p>Tracking dry mill procurement arbitrage through Mombasa &amp; Santos corridors</p>
                        </div>
                        <span class="inv-chip inv-chip--fixed">Live Spot Spreads</span>
                    </div>

                    <FilterForm
                        class="inv-inventory-filter-form"
                        variant="table"
                        apply-label="Apply filters"
                        clear-label="Clear filters"
                        @submit="applyFilters"
                        @clear="clearFilters"
                    >
                        <label class="inv-filter-status">
                            <span>Margin Grade</span>
                            <el-select v-model="filterMarginDraft" clearable placeholder="All margins">
                                <el-option v-for="m in availableMargins" :key="m" :label="m" :value="m" />
                            </el-select>
                        </label>
                    </FilterForm>

                    <div class="inv-table-frame">
                        <el-table :data="filteredArbitrageRows" row-key="id" stripe class="inv-el-table">
                            <el-table-column label="Origin Grade" min-width="180">
                                <template #default="{ row }">
                                    <strong class="inv-row-primary">{{ row.grade }}</strong>
                                    <small class="inv-row-secondary">{{ row.basin }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Farmgate" min-width="125">
                                <template #default="{ row }">
                                    <span class="inv-mono inv-strong">{{ row.farmgateUsd }}</span>
                                    <small class="inv-row-secondary">{{ row.farmgateLocal }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="FOB Terminal" min-width="125">
                                <template #default="{ row }">
                                    <span class="inv-mono inv-strong">{{ row.fobUsd }}</span>
                                    <small class="inv-row-secondary">{{ row.fobPort }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Gross Spread" min-width="135">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-tone-text">{{ row.spread }}</strong>
                                    <small class="inv-row-secondary">{{ row.spreadPct }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Margin" min-width="125">
                                <template #default="{ row }">
                                    <el-tag type="success" effect="plain" round>{{ row.marginGrade }}</el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column label="Trend" width="75" align="right">
                                <template #default="{ row }">
                                    <i
                                        class="bi"
                                        :class="row.trend === 'up' ? 'bi-arrow-up-right inv-tone-text' : 'bi-dash-lg inv-muted'"
                                        aria-hidden="true"
                                    ></i>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div class="inv-mobile-records">
                        <article v-for="row in filteredArbitrageRows" :key="row.id" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <div>
                                    <strong>{{ row.grade }}</strong>
                                    <small>{{ row.basin }}</small>
                                </div>
                                <el-tag type="success" effect="plain" round>{{ row.marginGrade }}</el-tag>
                            </div>
                            <div class="inv-mobile-record__grid">
                                <div><small>Farmgate</small><strong>{{ row.farmgateUsd }}</strong></div>
                                <div><small>FOB Terminal</small><strong>{{ row.fobUsd }}</strong></div>
                                <div><small>Gross Spread</small><strong>{{ row.spread }}</strong></div>
                                <div><small>Port</small><strong>{{ row.fobPort }}</strong></div>
                            </div>
                        </article>
                    </div>

                    <div class="inv-compliance-strip">
                        <span><i class="bi bi-info-circle inv-tone-text" aria-hidden="true"></i> Export spreads account for inland trucking (Kampala → Mombasa: $85/MT) and terminal handling.</span>
                        <a class="inv-link" href="#">Full Commodity Model →</a>
                    </div>
                </section>

                <section id="my-requests-panel" class="inv-card inv-split-grid__right sample-my-requests-panel inv-records" aria-label="My Requests">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading"><h2>{{ requestTabs.find((tab) => tab.id === activeView)?.label || 'All Requests' }}</h2></div>
                        <span class="inv-chip inv-chip--fixed">{{ requests.meta?.total ?? myRequests.length }} total</span>
                    </div>

                    <div v-if="myRequests.length" class="inv-table-frame sample-my-requests-table-frame">
                        <el-table :data="myRequests" row-key="id" stripe class="inv-el-table sample-my-requests-table" table-layout="fixed" style="width: 100%">
                            <el-table-column label="Request / coffee" min-width="160">
                                <template #default="{ row }">
                                    <Link :href="route('sample-requests.show', row.id)" class="inv-mono inv-tone-text sample-request-link">{{ row.reference }}</Link>
                                    <small class="inv-row-secondary">{{ row.coffee_name }}</small>
                                    <small class="inv-row-secondary">{{ row.listing_reference }}<template v-if="row.lot_reference"> · Lot {{ row.lot_reference }}</template></small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Counterparty" min-width="125">
                                <template #default="{ row }">
                                    <strong class="inv-row-primary">{{ row.counterparty_name }}</strong>
                                    <small class="inv-row-secondary">{{ row.is_requester ? 'Seller' : 'Buyer' }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Sample" min-width="105">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-strong">{{ Number(row.quantity).toLocaleString() }} {{ row.unit }}</strong>
                                    <small class="inv-row-secondary">{{ row.purpose.replaceAll('_', ' ') }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Status / response" min-width="145">
                                <template #default="{ row }">
                                    <el-tag :type="sampleStatusType(row.status)" effect="plain" size="small">{{ statusLabel(row.status) }}</el-tag>
                                    <small class="inv-row-secondary">{{ row.seller_response || 'No response recorded' }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Updated" width="100">
                                <template #default="{ row }">{{ row.created_at ? new Date(row.created_at).toLocaleDateString() : '—' }}</template>
                            </el-table-column>
                            <el-table-column label="" width="75" align="right">
                                <template #default="{ row }"><Link :href="route('sample-requests.show', row.id)" class="inv-link">Open</Link></template>
                            </el-table-column>
                        </el-table>
                    </div>
                    <div v-if="myRequests.length" class="inv-mobile-records sample-my-requests-mobile">
                        <article v-for="row in myRequests" :key="row.id" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <div>
                                    <Link :href="route('sample-requests.show', row.id)" class="sample-request-link">{{ row.reference }}</Link>
                                    <small>{{ row.coffee_name }} · {{ row.counterparty_name }}</small>
                                </div>
                                <el-tag :type="sampleStatusType(row.status)" effect="plain" size="small">{{ statusLabel(row.status) }}</el-tag>
                            </div>
                            <div class="inv-mobile-record__grid">
                                <div><small>Sample</small><strong>{{ Number(row.quantity).toLocaleString() }} {{ row.unit }} · {{ row.purpose.replaceAll('_', ' ') }}</strong></div>
                                <div><small>Destination</small><strong>{{ row.destination || 'Not recorded' }}</strong></div>
                                <div><small>Response</small><strong>{{ row.seller_response || 'No response recorded' }}</strong></div>
                                <div><small>Updated</small><strong>{{ row.created_at ? new Date(row.created_at).toLocaleDateString() : '—' }}</strong></div>
                            </div>
                            <Link :href="route('sample-requests.show', row.id)" class="inv-link">Open request <i class="bi bi-arrow-right" aria-hidden="true"></i></Link>
                        </article>
                    </div>
                    <div v-if="!myRequests.length" class="sample-request-empty"><i class="bi bi-inbox" aria-hidden="true"></i><strong>No sample requests found</strong></div>

                    <div v-if="requests.links?.length > 3" class="inv-table-pagination sample-my-requests-pagination">
                        <span class="inv-table-result-count">{{ requests.meta?.total ?? 0 }} requests</span>
                        <nav class="sample-request-pagination" aria-label="My request pages">
                            <el-button v-for="(link, index) in requests.links" :key="index" :disabled="!link.url" :type="link.active ? 'primary' : 'default'" size="small" @click="visitPage(link.url)" v-html="link.label" />
                        </nav>
                    </div>
                </section>
            </div>

        </div>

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
.inv-title { margin: 0; font-size: 1.375rem; line-height: 1.25; font-weight: 750; letter-spacing: -.02em; color: var(--dp-on-surface); }
.inv-subtitle { font-size: .8125rem; line-height: 1.5; color: var(--dp-on-surface-variant); margin: 0; }

.inv-tab-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.inv-tab-summary__item { display: flex; min-width: 0; align-items: center; gap: 11px; padding: 11px 13px; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); }
.inv-tab-summary__icon { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 16px; }
.inv-tab-summary__copy { display: grid; min-width: 0; grid-template-columns: 1fr auto; align-items: baseline; gap: 2px 10px; }
.inv-tab-summary__label { color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 650; }
.inv-tab-summary__copy strong { grid-column: 2; grid-row: 1 / span 2; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.2rem; line-height: 1; font-weight: 800; }
.inv-tab-summary__copy small { color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.35; }

.inv-action-button.el-button { min-height: 34px; height: 34px; margin: 0; padding: 0 10px; border-color: var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 700; }
.inv-action-button.el-button:hover { border-color: var(--dp-primary); background: var(--dp-surface-container-low); color: var(--dp-primary); }
.inv-action-button.el-button i { margin-right: 4px; font-size: 13px; }
.inv-action-button--primary.el-button, .inv-action-button--primary.el-button:hover { border-color: #000; background: #000; color: #fff; }
.inv-action-link { display: inline-flex; align-items: center; text-decoration: none; }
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
.sample-my-requests-panel { order: 1; grid-column: span 7; }
.sample-farmgate-panel { order: 2; grid-column: span 5; }

.inv-compliance-strip { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; border-top: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); font-size: .75rem; flex-wrap: wrap; }

.inv-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; border-radius: 4px; font-size: .6875rem; font-family: var(--dp-font-mono); font-weight: 700; background: var(--dp-surface-container); color: var(--dp-on-surface); white-space: nowrap; }
.inv-chip--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.inv-chip--tone { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.inv-chip--interactive { cursor: pointer; border: 1px solid var(--card-border); }
.inv-chip--interactive:hover { border-color: var(--dp-primary); color: var(--dp-primary); }
.inv-tag-row { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; }

.inv-records { padding: 0; gap: 0; overflow: hidden; }
.inv-record-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 12px; border-bottom: 1px solid var(--dp-outline-variant); flex-wrap: wrap; }
.inv-record-heading h2 { margin: 0; font-size: 1rem; font-weight: 750; color: var(--dp-on-surface); }
.inv-record-heading p { margin: 3px 0 0; font-size: .8125rem; color: var(--dp-on-surface-variant); }
.inv-record-heading-title { margin: 0; font-size: 1.05rem; font-weight: 800; color: var(--dp-on-surface); }
.inv-inventory-filter-form { grid-template-columns: minmax(0, 1fr) max-content max-content; }

.inv-table-frame { width: 100%; overflow: hidden; background: var(--dp-surface-container-lowest); }
.sample-my-requests-table-frame { min-width: 0; }
.sample-request-link { display: block; color: var(--dp-primary); font-weight: 750; text-decoration: none; }
.sample-request-link:hover { text-decoration: underline; }
.sample-request-empty { display: grid; min-height: 110px; place-content: center; justify-items: center; gap: 7px; padding: 18px; color: var(--dp-on-surface-variant); text-align: center; }
.sample-request-empty .bi { color: var(--dp-primary); font-size: 21px; }
.sample-request-empty strong { color: var(--dp-on-surface); }
.inv-table-pagination { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 12px; border-top: 1px solid var(--dp-outline-variant); }
.inv-table-result-count { color: var(--dp-on-surface-variant); font-size: .75rem; }
.sample-request-pagination { display: flex; flex-wrap: wrap; gap: 4px; }
.inv-row-primary { color: var(--dp-on-surface); font-weight: 700; }
.inv-row-secondary { display: block; margin-top: 2px; color: var(--dp-on-surface-variant); font-size: .75rem; }
:deep(.inv-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .875rem; }
:deep(.inv-el-table td.el-table__cell) { height: 58px; }
:deep(.inv-el-table .el-button.is-link) { color: var(--dp-primary); font-weight: 700; }

.inv-mobile-records { display: none; }
.inv-mobile-record { display: flex; flex-direction: column; gap: 9px; padding: 11px; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-lowest); }
.inv-mobile-record__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.inv-mobile-record__head strong { display: block; color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 12px; }
.inv-mobile-record__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
.inv-mobile-record__grid > div { display: flex; flex-direction: column; gap: 3px; padding: 8px; border: 1px solid var(--card-border); border-radius: 6px; }
.inv-mobile-record__grid small { color: var(--dp-on-surface-variant); font-size: .6875rem; text-transform: uppercase; }
.sample-my-requests-mobile { padding: 0; background: transparent; }
.sample-my-requests-mobile .inv-mobile-record { min-width: 0; }
.sample-my-requests-mobile .inv-mobile-record__grid > div { min-width: 0; }
.sample-my-requests-mobile .inv-mobile-record__grid strong { overflow-wrap: anywhere; }


@media (max-width: 1100px) {
    .inv-tab-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 960px) {
    .inv-split-grid__left, .inv-split-grid__right { grid-column: span 12; }
}
@media (max-width: 900px) {
    .inv-table-frame { display: none; }
    .inv-mobile-records { display: grid; gap: 8px; padding: 10px; background: var(--dp-surface-container-low); }
}
@media (max-width: 640px) {
    .inv-title { font-size: 1.25rem; }
    .inv-tab-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .sample-request-tabs { min-width: 0; }
    .sample-request-tabs :deep(.page-tabs-list) { width: 100%; flex: 0 1 auto; }
    .sample-request-tabs :deep(.page-tab) { min-height: 38px; }
}
</style>
