<script setup>
import { computed, ref } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import FilterForm from '@/Components/Marketplace/FilterForm.vue';

const activeTab = ref('arbitrage');
const aiQuery = ref('');
const aiResponse = ref(null);

const corridor = ref({
    badge: 'East Africa Corridor Active',
    sessionId: 'STAN-UG-9982',
    greeting: 'Good morning, Moses',
    subtitle: 'Here is what is happening across your physical coffee corridors, inventory, and trades today.',
});

const quickActions = ref([
    {
        id: 'buy',
        title: 'Buy Coffee',
        badge: 'Direct Escrow',
        icon: 'bi-bag-check',
        tone: 'primary',
        description: 'Browse verified export-ready lots with automated bank-grade custody & escrow.',
        cta: 'Find Coffee Lots',
        ctaIcon: 'bi-arrow-right',
    },
    {
        id: 'sell',
        title: 'Sell Coffee',
        badge: 'On-Chain RWA',
        icon: 'bi-shop',
        tone: 'secondary',
        description: 'List warehouse batches, mint digital ownership tokens, and connect with global roasters.',
        cta: 'List New Batch',
        ctaIcon: 'bi-plus-circle',
    },
    {
        id: 'source',
        title: 'Source Coffee',
        badge: 'RFQ Network',
        icon: 'bi-broadcast',
        tone: 'tertiary',
        description: 'Broadcast institutional sourcing RFQs directly to certified dry mills and co-ops.',
        cta: 'Create RFQ',
        ctaIcon: 'bi-send',
    },
    {
        id: 'exchange',
        title: 'Live Exchange',
        badge: 'Order Book',
        icon: 'bi-graph-up-arrow',
        tone: 'primary',
        description: 'Access real-time bid ladders, depth charts, and physical spot desks at Kampala & Mombasa.',
        cta: 'Open Exchange Desk',
        ctaIcon: 'bi-box-arrow-up-right',
    },
]);

const kpis = ref([
    {
        label: 'Coffee Available',
        delta: '+8.4%',
        deltaTone: 'success',
        value: '1,284',
        unit: 'MT',
        meta: 'Physical corridor liquidity',
        icon: 'bi-speedometer2',
        highlight: false,
    },
    {
        label: 'Active Lots',
        delta: '12 newly listed',
        deltaTone: 'warning',
        value: '86',
        unit: 'Lots',
        meta: 'UCDA & CQI laboratory certified',
        icon: 'bi-archive',
        highlight: true,
    },
    {
        label: 'Open Offers',
        delta: '7 action req.',
        deltaTone: 'danger',
        value: '24',
        unit: 'Offers',
        meta: 'Valued at $1.84M gross settlement',
        icon: 'bi-tag',
        highlight: false,
    },
    {
        label: 'Active RFQs',
        delta: '5 matched',
        deltaTone: 'info',
        value: '18',
        unit: 'RFQs',
        meta: 'Active institutional demand',
        icon: 'bi-file-earmark-text',
        highlight: false,
    },
]);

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

const portDwell = ref([
    {
        port: 'Port of Mombasa (KE)',
        status: '2.4d dwell · Normal',
        tone: 'primary',
        width: '35%',
        leftMeta: 'Berth turnaround: 28 hrs',
        rightMeta: 'Reefer availability: 94%',
    },
    {
        port: 'Port of Dar es Salaam (TZ)',
        status: '1.1d dwell · Optimal',
        tone: 'primary',
        width: '18%',
        leftMeta: 'SGR Rail connection fluid',
        rightMeta: 'Congestion index: Low',
    },
    {
        port: 'Jebel Ali Gateway (AE)',
        status: '2.0d dwell · Stable',
        tone: 'secondary',
        width: '40%',
        leftMeta: 'Middle East Transit desk',
        rightMeta: 'Direct feeder route',
    },
    {
        port: 'Rotterdam Hub (NL)',
        status: '4.8d dwell · Moderate',
        tone: 'secondary',
        width: '72%',
        leftMeta: 'EUDR Customs checks',
        rightMeta: 'Warehousing at 88%',
    },
]);

const exportLots = ref([
    {
        id: 1,
        code: 'LOT-UG-8821',
        grade: 'Uganda Fine Robusta Screen 18',
        producer: 'Mukono Farmers Co-op',
        originMeta: 'Central Region, 1,180m ASL',
        volume: '120 MT',
        fcl: '(6 × 20ft FCL)',
        pricePerKg: '$4.20',
        totalValue: '$504,000 Total',
        badges: ['UCDA Verified', 'EUDR Deforestation-Free'],
        qualityNote: 'Moisture 11.8% · Max 1% Defect',
        term: 'FOB Mombasa',
        dispatchNote: 'Dispatched in 7 days',
        dot: 'primary',
    },
    {
        id: 2,
        code: 'LOT-UG-9042',
        grade: 'Bugisu Arabica AA Washed',
        producer: 'Mt. Elgon Organic Estate',
        originMeta: 'Mbale District, 1,850m ASL',
        volume: '45 MT',
        fcl: '(2.2 × 20ft FCL)',
        pricePerKg: '$5.10',
        totalValue: '$229,500 Total',
        badges: ['CQI Score 86.5', 'Organic Certified'],
        qualityNote: 'Jasmine, Bergamot, Black Tea',
        term: 'FOB Mombasa',
        dispatchNote: 'Immediate loading',
        dot: 'primary',
    },
    {
        id: 3,
        code: 'LOT-RW-3021',
        grade: 'Rwenzori Natural Drugar',
        producer: 'Kasese Highlands Union',
        originMeta: 'Mountains of the Moon, 1,600m',
        volume: '60 MT',
        fcl: '(3 × 20ft FCL)',
        pricePerKg: '$4.65',
        totalValue: '$279,000 Total',
        badges: ['Sun-dried African Beds', 'EUDR GPS Tagged'],
        qualityNote: 'Wild berry, dark cocoa finish',
        term: 'FOB Mombasa',
        dispatchNote: 'Dry mill inspected',
        dot: 'secondary',
    },
]);

const lifecycleSteps = ref([
    { step: '01', title: 'Farm Collection', volume: '85 MT', meta: '24 primary buying centres · Central Uganda', icon: 'bi-check2-all', tone: 'primary' },
    { step: '02', title: 'Processing Batch', volume: '80 MT', meta: '12 active dry mill batches · Namanve Industrial', icon: 'bi-arrow-repeat', tone: 'primary' },
    { step: '03', title: 'Master Lots', volume: '72 MT', meta: '8 export-graded certified warehouse lots', icon: 'bi-patch-check', tone: 'primary' },
    { step: '04', title: 'Tokenised RWA', volume: '25 MT', meta: '3 lots on exchange order books (Stanbic Custody)', icon: 'bi-layers', tone: 'secondary' },
]);

const activeTrades = ref([
    {
        id: 1,
        code: 'TRD-2026-089',
        custody: 'Stanbic Escrow',
        grade: 'Uganda Robusta 18',
        side: 'BUY',
        volume: '20 MT',
        grossValue: '$84,000',
        milestone: 'Funds Deposited',
        milestoneSub: 'Buyer awaiting release',
        icon: 'bi-lock',
        tone: 'primary',
    },
    {
        id: 2,
        code: 'TRD-2026-084',
        custody: 'HSBC Export L/C',
        grade: 'Bugisu Arabica AA',
        side: 'SELL',
        volume: '15 MT',
        grossValue: '$76,500',
        milestone: 'Customs Clearance',
        milestoneSub: 'Malaba border post transit',
        icon: 'bi-file-text',
        tone: 'secondary',
    },
    {
        id: 3,
        code: 'TRD-2026-078',
        custody: 'Smart Contract Escrow',
        grade: 'Rwenzori Natural',
        side: 'BUY',
        volume: '25 MT',
        grossValue: '$116,250',
        milestone: 'Vessel Stuffing',
        milestoneSub: 'Mombasa Berth 5',
        icon: 'bi-truck',
        tone: 'neutral',
    },
]);

const actionItems = ref([
    {
        id: 1,
        priority: 'High',
        tone: 'danger',
        title: 'Confirm escrow release for Order #TRD-2026-089',
        detail: 'Buyer (Zurich Coffee GmbH) deposited $84,000 USD into Stanbic Custody. Warehouse receipt verified.',
        cta: 'Review & Confirm',
        primary: true,
    },
    {
        id: 2,
        priority: 'Medium',
        tone: 'warning',
        title: 'Review 3 new seller quotations for RFQ #RFQ-2026-0042',
        detail: 'Dubai Roaster Tender: 40 MT Bugisu AA. Quotations start at $5.05/kg FOB Mombasa.',
        cta: 'Open RFQ',
        primary: false,
    },
    {
        id: 3,
        priority: 'Normal',
        tone: 'info',
        title: 'Upload EUDR Satellite Geolocation Polygons',
        detail: 'Mukono Lot #LOT-000124 missing GPS boundary shapefile for 8 contributing smallholder plots.',
        cta: 'Upload Polygon',
        primary: false,
    },
]);

const tabSummaryStats = computed(() => [
    { label: 'Tracked corridors', value: portDwell.value.length, detail: 'Ports and shipping lanes', icon: 'bi-geo-alt' },
    { label: 'Active trades', value: activeTrades.value.length, detail: 'Transactions in progress', icon: 'bi-arrow-left-right' },
    { label: 'Action items', value: actionItems.value.length, detail: 'Records awaiting attention', icon: 'bi-list-check' },
    { label: 'Export-ready lots', value: exportLots.value.length, detail: 'Lots available to review', icon: 'bi-archive' },
]);

const calendarEvents = ref([
    { month: 'SEP', day: '18', tone: 'primary', title: 'UCDA Spot Floor Coffee Auction', meta: 'Kampala Coffee House Desk · 42 lots cataloged for bidding' },
    { month: 'SEP', day: '20', tone: 'secondary', title: 'RFQ Submission Deadline (Middle East)', meta: 'Jebel Ali Specialty Coffee consortium 100 MT Arabica tender' },
    { month: 'SEP', day: '23', tone: 'tertiary', title: 'Maersk Vessel Cut-Off (Mombasa → Jebel Ali)', meta: 'Final container gate-in at Kilindini Harbour for MV Safmarine' },
]);

const promptChips = ref([
    { label: 'Review 40 MT Arabica AA', icon: 'bi-cup-hot', query: 'Review a 40 MT Arabica AA washed offer ready for FOB Mombasa under $5.10/kg' },
    { label: 'Simulate Freight to Jebel Ali', icon: 'bi-calculator', query: 'Simulate ocean freight & insurance from Mombasa to Jebel Ali for 2x20ft containers' },
    { label: 'Check Farmgate Arbitrage', icon: 'bi-diagram-3', query: 'Check current farmgate arbitrage spread for Masaka Robusta Screen 18 vs FOB' },
    { label: 'EUDR Compliance Scan', icon: 'bi-geo-alt', query: 'Run EUDR compliance pre-validation scan on Mukono Farmers Co-op polygon shapefiles' },
]);

const filterMarginDraft = ref('');
const filterMargin = ref('');
const lotPage = ref(1);
const lotPageSize = 10;

const availableMargins = computed(() => [...new Set(arbitrageRows.value.map((r) => r.marginGrade))]);

const filteredArbitrageRows = computed(() => {
    if (!filterMargin.value) return arbitrageRows.value;
    return arbitrageRows.value.filter((row) => row.marginGrade === filterMargin.value);
});

const filteredLots = computed(() => exportLots.value);

const pagedLots = computed(() => {
    const start = (lotPage.value - 1) * lotPageSize;
    return filteredLots.value.slice(start, start + lotPageSize);
});

function applyFilters() {
    filterMargin.value = filterMarginDraft.value;
    lotPage.value = 1;
}

function clearFilters() {
    filterMarginDraft.value = '';
    filterMargin.value = '';
    lotPage.value = 1;
}

function runAiQuery(queryText) {
    const q = (queryText ?? aiQuery.value).trim();
    const resolved = q || 'Review current market arbitrage across Uganda corridors';
    aiQuery.value = resolved;
    aiResponse.value = {
        query: resolved,
        corridor: 'Kampala → Malaba Inland Transit → Mombasa Terminal 2.',
        clearance: '48 hours via Stanbic Digital Bill of Lading.',
        margin: '+$1.42/kg (+44.8% over current farmgate procurement).',
    };
}

function tagType(tone) {
    if (tone === 'success' || tone === 'primary') return 'success';
    if (tone === 'warning' || tone === 'secondary') return 'warning';
    if (tone === 'danger') return 'danger';
    return 'info';
}
</script>

<template>
    <MainLayout title="Commodity Exchange Home" :show-search="false">
        <div class="inv-page">
            <header class="inv-hero">
                <div class="inv-hero__top">
                    <div class="inv-hero__text">
                        <p class="inv-eyebrow">
                            Bean Origin <span>/</span> Commodity Exchange <span>/</span> Home
                        </p>
                        <div class="inv-title-row">
                            <h1 class="dp-display-md inv-title">{{ corridor.greeting }}</h1>
                            <el-tag type="success" effect="dark" round>
                                <i class="bi bi-broadcast" aria-hidden="true"></i> {{ corridor.badge }}
                            </el-tag>
                            <span class="inv-chip inv-chip--tone">Session: {{ corridor.sessionId }}</span>
                        </div>
                        <p class="dp-body-md inv-subtitle">{{ corridor.subtitle }}</p>
                    </div>

                </div>
            </header>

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

            <nav class="inv-category-nav" aria-label="Exchange sections and omni command">
                <div class="inv-category-tabs" role="group">
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'arbitrage' }"
                        @click="activeTab = 'arbitrage'"
                    >
                        <i class="bi bi-graph-up" aria-hidden="true"></i>
                        <span>Arbitrage &amp; Logistics</span>
                        <span class="inv-tab-count">{{ arbitrageRows.length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'lots' }"
                        @click="activeTab = 'lots'"
                    >
                        <i class="bi bi-archive" aria-hidden="true"></i>
                        <span>Export-Ready Lots</span>
                        <span class="inv-tab-count">{{ exportLots.length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'trades' }"
                        @click="activeTab = 'trades'"
                    >
                        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                        <span>Active Trades</span>
                        <span class="inv-tab-count">{{ activeTrades.length }}</span>
                    </button>
                </div>

                <div class="inv-category-actions">
                    <el-button type="primary" class="inv-action-button inv-action-button--primary" @click="runAiQuery()">
                        <i class="bi bi-robot" aria-hidden="true"></i><span>Ask Bean Origin AI</span>
                    </el-button>
                    <el-button class="inv-action-button">
                        <i class="bi bi-bar-chart-line" aria-hidden="true"></i><span>Explore Exchange</span>
                    </el-button>
                </div>
            </nav>

            <section class="inv-dispatch-grid" aria-label="Quick action dispatch hub">
                <article v-for="act in quickActions" :key="act.id" class="inv-card inv-dispatch-card">
                    <div>
                        <div class="inv-card__head">
                            <span class="inv-stat__icon"><i class="bi" :class="act.icon" aria-hidden="true"></i></span>
                            <span class="inv-chip" :class="act.tone === 'secondary' ? 'inv-chip--tone' : 'inv-chip--fixed'">
                                {{ act.badge }}
                            </span>
                        </div>
                        <h2 class="inv-dispatch-card__title">{{ act.title }}</h2>
                        <p class="inv-subtitle">{{ act.description }}</p>
                    </div>
                    <el-button class="inv-action-button inv-btn--block">
                        <span>{{ act.cta }}</span>
                        <i class="bi" :class="act.ctaIcon" aria-hidden="true"></i>
                    </el-button>
                </article>
            </section>

            <section class="inv-stats" aria-label="Core business KPIs">
                <article
                    v-for="kpi in kpis"
                    :key="kpi.label"
                    class="inv-card inv-stat"
                    :class="{ 'inv-stat--highlight': kpi.highlight }"
                >
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">{{ kpi.label }}</span>
                        <span class="inv-stat__icon"><i class="bi" :class="kpi.icon" aria-hidden="true"></i></span>
                    </div>
                    <strong class="inv-stat__value">{{ kpi.value }} <small>{{ kpi.unit }}</small></strong>
                    <div class="inv-stat__meta">
                        <span>{{ kpi.meta }}</span>
                        <el-tag :type="tagType(kpi.deltaTone)" size="small" effect="plain" round>{{ kpi.delta }}</el-tag>
                    </div>
                </article>
            </section>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__left inv-records" aria-label="Farmgate vs export price arbitrage">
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

                <section class="inv-card inv-split-grid__right" aria-label="Port logistics and dwell times">
                    <div class="inv-card__head">
                        <div class="inv-card__head-label">
                            <i class="bi bi-water inv-tone-text" aria-hidden="true"></i>
                            <span>Port Logistics &amp; Dwell</span>
                        </div>
                        <span class="inv-chip inv-chip--fixed">Telemetry Active</span>
                    </div>
                    <p class="inv-subtitle">Export gateway congestion and corridor transit times for containerized bagged green coffee.</p>

                    <div class="inv-dwell-list">
                        <div v-for="p in portDwell" :key="p.port" class="inv-dossier__panel">
                            <div class="inv-kv inv-kv--sm">
                                <strong class="inv-strong">{{ p.port }}</strong>
                                <span :class="p.tone === 'primary' ? 'inv-tone-text' : 'inv-tone-text--secondary'" class="inv-mono">{{ p.status }}</span>
                            </div>
                            <div class="inv-bar">
                                <div class="inv-bar__fill" :class="{ 'is-secondary': p.tone === 'secondary' }" :style="{ width: p.width }"></div>
                            </div>
                            <div class="inv-kv inv-kv--sm inv-muted">
                                <span>{{ p.leftMeta }}</span>
                                <span>{{ p.rightMeta }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="inv-dossier__panel">
                        <div class="inv-eyebrow-sm">Active Sea-Lanes</div>
                        <div class="inv-kv inv-kv--sm"><span class="inv-muted">Mombasa → Jebel Ali</span><strong class="inv-mono">14 – 18 Days</strong></div>
                        <div class="inv-kv inv-kv--sm"><span class="inv-muted">Mombasa → Hamburg</span><strong class="inv-mono">26 – 32 Days</strong></div>
                    </div>

                    <el-button class="inv-action-button inv-btn--block">
                        <span>Freight Corridor Tracker</span>
                        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                    </el-button>
                </section>
            </div>

            <section class="inv-records inv-card" aria-label="Export-ready lots discovered">
                <div class="inv-record-toolbar">
                    <div class="inv-record-heading">
                        <h2>Export-Ready Lots Discovered</h2>
                        <p>Direct physical inventory verified in licenced dry mills with lab certificates and polygon traceability</p>
                    </div>
                    <div class="inv-category-actions">
                        <span class="inv-chip inv-chip--fixed">Auto-Matched</span>
                        <el-button type="primary" class="inv-action-button inv-action-button--primary">View All 86 Lots</el-button>
                    </div>
                </div>

                <div class="inv-table-frame">
                    <el-table :data="pagedLots" row-key="id" stripe class="inv-el-table">
                        <el-table-column label="Lot ID & Grade" min-width="195">
                            <template #default="{ row }">
                                <strong class="inv-mono inv-tone-text">{{ row.code }}</strong>
                                <small class="inv-row-secondary">{{ row.grade }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Origin / Producer" min-width="175">
                            <template #default="{ row }">
                                <strong class="inv-row-primary">{{ row.producer }}</strong>
                                <small class="inv-row-secondary">{{ row.originMeta }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Volume" min-width="115" align="right">
                            <template #default="{ row }">
                                <span class="inv-mono inv-strong">{{ row.volume }}</span>
                                <small class="inv-row-secondary">{{ row.fcl }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Contract Price" min-width="125" align="right">
                            <template #default="{ row }">
                                <strong class="inv-mono inv-tone-text">{{ row.pricePerKg }} <small>/kg</small></strong>
                                <small class="inv-row-secondary">{{ row.totalValue }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Certifications & Quality" min-width="210">
                            <template #default="{ row }">
                                <div class="inv-tag-row">
                                    <span v-for="b in row.badges" :key="b" class="inv-chip inv-chip--tone">{{ b }}</span>
                                </div>
                                <small class="inv-row-secondary">{{ row.qualityNote }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Delivery Term" min-width="135">
                            <template #default="{ row }">
                                <strong class="inv-row-primary">{{ row.term }}</strong>
                                <small class="inv-row-secondary">{{ row.dispatchNote }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="" width="150" align="right" fixed="right">
                            <template #default>
                                <el-button link type="primary">View Lot</el-button>
                                <el-button type="primary" size="small">Bid / Buy</el-button>
                            </template>
                        </el-table-column>
                    </el-table>
                </div>

                <div class="inv-mobile-records">
                    <article v-for="row in pagedLots" :key="row.id" class="inv-mobile-record">
                        <div class="inv-mobile-record__head">
                            <div>
                                <strong>{{ row.code }}</strong>
                                <small>{{ row.grade }} · {{ row.producer }}</small>
                            </div>
                            <span class="inv-chip inv-chip--fixed">{{ row.pricePerKg }}/kg</span>
                        </div>
                        <div class="inv-mobile-record__grid">
                            <div><small>Volume</small><strong>{{ row.volume }} {{ row.fcl }}</strong></div>
                            <div><small>Total</small><strong>{{ row.totalValue }}</strong></div>
                            <div><small>Term</small><strong>{{ row.term }}</strong></div>
                            <div><small>Quality</small><strong>{{ row.qualityNote }}</strong></div>
                        </div>
                    </article>
                </div>

                <div class="inv-table-pagination">
                    <span class="inv-table-result-count">Showing {{ filteredLots.length }} export-ready lots</span>
                    <el-pagination
                        :current-page="lotPage"
                        :page-size="lotPageSize"
                        :total="filteredLots.length"
                        layout="prev, pager, next"
                        background
                        :hide-on-single-page="true"
                        @current-change="(p) => (lotPage = p)"
                    />
                </div>
            </section>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__left" aria-label="My coffee lifecycle">
                    <div class="inv-card__head">
                        <div class="inv-card__title-plain">My Coffee Lifecycle</div>
                        <span class="inv-chip inv-chip--fixed">262 MT Managed</span>
                    </div>
                    <p class="inv-subtitle">Real-time inventory transformation across your supply chain</p>

                    <div class="inv-audit-list inv-audit-list--flat">
                        <div v-for="step in lifecycleSteps" :key="step.step" class="inv-audit-row">
                            <div class="inv-audit-row__left">
                                <span class="inv-custody-node__badge">{{ step.step }}</span>
                                <div>
                                    <strong class="inv-strong">{{ step.title }}</strong>
                                    <small class="inv-row-secondary">{{ step.meta }}</small>
                                </div>
                            </div>
                            <div class="inv-audit-row__right">
                                <strong class="inv-mono inv-tone-text">{{ step.volume }}</strong>
                                <i class="bi" :class="step.icon" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>

                    <el-button class="inv-action-button inv-btn--block">
                        <i class="bi bi-archive" aria-hidden="true"></i><span>Manage My Coffee Operations</span>
                    </el-button>
                </section>

                <section class="inv-card inv-split-grid__right inv-records" aria-label="Active commercial trades">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>Active Commercial Trades</h2>
                            <p>Settlement escrow and customs status for current contract commitments</p>
                        </div>
                        <span class="inv-chip">3 Active Executions</span>
                    </div>

                    <div class="inv-table-frame">
                        <el-table :data="activeTrades" row-key="id" stripe class="inv-el-table">
                            <el-table-column label="Trade ID" min-width="135">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-tone-text">{{ row.code }}</strong>
                                    <small class="inv-row-secondary">{{ row.custody }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Grade & Position" min-width="150">
                                <template #default="{ row }">
                                    <strong class="inv-row-primary">{{ row.grade }}</strong>
                                    <span class="inv-chip" :class="row.side === 'BUY' ? 'inv-chip--fixed' : 'inv-chip--tone'">{{ row.side }}</span>
                                </template>
                            </el-table-column>
                            <el-table-column prop="volume" label="Volume" min-width="85" align="right" />
                            <el-table-column prop="grossValue" label="Gross Value" min-width="105" align="right" />
                            <el-table-column label="Escrow / Milestone" min-width="165">
                                <template #default="{ row }">
                                    <strong class="inv-row-primary"><i class="bi" :class="row.icon" aria-hidden="true"></i> {{ row.milestone }}</strong>
                                    <small class="inv-row-secondary">{{ row.milestoneSub }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="" width="110" align="right">
                                <template #default>
                                    <el-button link type="primary">View Trade</el-button>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div class="inv-compliance-strip">
                        <span>Total active physical trades volume: <strong class="inv-mono">60 MT ($276,750 USD)</strong></span>
                        <a class="inv-link" href="#">Complete Trade Ledger →</a>
                    </div>
                </section>
            </div>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__right" aria-label="Action required checklist">
                    <div class="inv-card__head">
                        <div class="inv-card__head-label">
                            <i class="bi bi-exclamation-triangle text-danger" aria-hidden="true"></i>
                            <span>Action Required</span>
                        </div>
                        <el-tag type="danger" effect="plain" round>3 Pending Compliance &amp; Approvals</el-tag>
                    </div>
                    <p class="inv-subtitle">Immediate operational tasks to clear corridor cargo holds and escrow releases</p>

                    <div class="inv-audit-list inv-audit-list--flat">
                        <div v-for="item in actionItems" :key="item.id" class="inv-audit-row">
                            <div class="inv-audit-row__left">
                                <el-tag :type="tagType(item.tone)" effect="dark" size="small">{{ item.priority }}</el-tag>
                                <div>
                                    <strong class="inv-strong">{{ item.title }}</strong>
                                    <small class="inv-row-secondary">{{ item.detail }}</small>
                                </div>
                            </div>
                            <el-button
                                :type="item.primary ? 'primary' : 'default'"
                                class="inv-action-button"
                                :class="{ 'inv-action-button--primary': item.primary }"
                            >
                                {{ item.cta }}
                            </el-button>
                        </div>
                    </div>
                </section>

                <section class="inv-card inv-split-grid__left" aria-label="Trading calendar">
                    <div class="inv-card__head">
                        <div class="inv-card__head-label">
                            <i class="bi bi-calendar-event inv-tone-text--secondary" aria-hidden="true"></i>
                            <span>Trading Calendar</span>
                        </div>
                        <a class="inv-link" href="#">Full Calendar</a>
                    </div>
                    <p class="inv-subtitle">Official floor auctions, shipping schedules, and tender deadlines</p>

                    <div class="inv-audit-list inv-audit-list--flat">
                        <div v-for="ev in calendarEvents" :key="ev.day + ev.title" class="inv-audit-row">
                            <div class="inv-calendar-date">
                                <small>{{ ev.month }}</small>
                                <strong>{{ ev.day }}</strong>
                            </div>
                            <div>
                                <strong class="inv-strong">{{ ev.title }}</strong>
                                <small class="inv-row-secondary">{{ ev.meta }}</small>
                            </div>
                        </div>
                    </div>

                    <div class="inv-compliance-strip">
                        <span>Sync to Outlook / Google Calendar</span>
                        <a class="inv-link" href="#">Subscribe Feed (.ics)</a>
                    </div>
                </section>
            </div>

            <section class="inv-card" aria-label="Bean Origin AI commerce advisory">
                <div class="inv-card__head">
                    <div class="inv-audit-row__left">
                        <span class="inv-stat__icon"><i class="bi bi-robot" aria-hidden="true"></i></span>
                        <div>
                            <div class="inv-title-row">
                                <h2 class="inv-record-heading-title">Bean Origin AI Commerce Advisory</h2>
                                <span class="inv-chip inv-chip--fixed">Llama-3 Commodity Model</span>
                            </div>
                            <p class="inv-subtitle">Synthesizing real-time farmgate pricing, freight rates, customs regulations, and tokenised custody</p>
                        </div>
                    </div>
                    <span class="inv-small inv-muted">Human-in-the-loop validation enforced for contract minting</span>
                </div>

                <div class="inv-tag-row">
                    <span class="inv-eyebrow-sm">Suggested Prompts:</span>
                    <button
                        v-for="chip in promptChips"
                        :key="chip.label"
                        type="button"
                        class="inv-chip inv-chip--interactive"
                        @click="runAiQuery(chip.query)"
                    >
                        <i class="bi" :class="chip.icon" aria-hidden="true"></i>
                        <span>{{ chip.label }}</span>
                    </button>
                </div>

                <div class="inv-ai-bar">
                    <el-input
                        v-model="aiQuery"
                        clearable
                        placeholder="Ask anything: 'What is the current FOB export parity for Bugisu AA?' or 'Draft an RFQ for 60 MT Robusta'..."
                        @keyup.enter="runAiQuery()"
                    >
                        <template #prefix><i class="bi bi-terminal" aria-hidden="true"></i></template>
                    </el-input>
                    <el-button type="primary" class="inv-action-button inv-action-button--primary" @click="runAiQuery()">
                        <span>Execute Query</span>
                        <i class="bi bi-send" aria-hidden="true"></i>
                    </el-button>
                </div>

                <div v-if="aiResponse" class="inv-ai-response">
                    <div class="inv-card__head">
                        <strong class="inv-tone-text"><i class="bi bi-cpu" aria-hidden="true"></i> Bean Origin AI Response</strong>
                        <el-button link size="small" @click="aiResponse = null">Dismiss</el-button>
                    </div>
                    <p class="inv-subtitle"><strong>Synthesizing query:</strong> "{{ aiResponse.query }}"</p>
                    <ul class="inv-ai-list">
                        <li><strong>Optimal Corridor:</strong> {{ aiResponse.corridor }}</li>
                        <li><strong>Estimated Clearance:</strong> {{ aiResponse.clearance }}</li>
                        <li><strong>Calculated Gross Margin:</strong> {{ aiResponse.margin }}</li>
                    </ul>
                </div>
            </section>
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

.inv-dispatch-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.inv-dispatch-card { justify-content: space-between; }
.inv-dispatch-card__title { margin: 8px 0 4px; font-size: .95rem; font-weight: 800; color: var(--dp-on-surface); }

.inv-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 14px; display: flex; flex-direction: column; gap: 12px; }
.inv-card__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.inv-card__head-label { display: flex; align-items: center; gap: 8px; font-size: .75rem; font-weight: 800; text-transform: uppercase; color: var(--dp-on-surface); }
.inv-card__title-plain { font-size: .875rem; font-weight: 750; color: var(--dp-on-surface); }

.inv-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin: 0; }
.inv-stat { min-width: 0; padding: 10px 12px; gap: 0; }
.inv-stat__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.inv-stat__label { color: var(--dp-on-surface-variant); font-size: .8125rem; font-weight: 650; }
.inv-stat__value { display: block; margin-top: 5px; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.5rem; line-height: 1.1; font-weight: 800; letter-spacing: -.03em; }
.inv-stat__value small { color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 600; }
.inv-stat__meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 6px; color: var(--dp-on-surface-variant); font-size: .75rem; }
.inv-stat__icon { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 14px; }
.inv-bar { width: 100%; height: 6px; border-radius: 999px; background: var(--dp-surface-container-high); overflow: hidden; margin: 6px 0; }
.inv-bar__fill { height: 100%; border-radius: 999px; background: var(--dp-primary); }
.inv-bar__fill.is-secondary { background: var(--dp-secondary); }

.inv-split-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; }
.inv-split-grid__left { grid-column: span 5; }
.inv-split-grid__right { grid-column: span 7; }

.inv-dossier__panel { background: var(--dp-surface-container-low); border: 1px solid var(--card-border); border-radius: 8px; padding: 10px 12px; display: flex; flex-direction: column; gap: 6px; }
.inv-dwell-list { display: flex; flex-direction: column; gap: 8px; }
.inv-kv { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: .8125rem; }
.inv-kv--sm { font-size: .75rem; }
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
.inv-row-primary { color: var(--dp-on-surface); font-weight: 700; }
.inv-row-secondary { display: block; margin-top: 2px; color: var(--dp-on-surface-variant); font-size: .75rem; }
:deep(.inv-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .875rem; }
:deep(.inv-el-table td.el-table__cell) { height: 58px; }
:deep(.inv-el-table .el-button.is-link) { color: var(--dp-primary); font-weight: 700; }

.inv-audit-list { display: flex; flex-direction: column; gap: 8px; }
.inv-audit-list--flat { padding: 0; }
.inv-audit-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 12px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-low); flex-wrap: wrap; }
.inv-audit-row__left { display: flex; align-items: flex-start; gap: 10px; }
.inv-audit-row__right { display: flex; align-items: center; gap: 10px; }
.inv-custody-node__badge { display: grid; width: 30px; height: 30px; place-items: center; border-radius: 999px; background: var(--dp-primary); color: var(--dp-on-primary); font-size: 12px; font-weight: 800; flex: 0 0 30px; }
.inv-calendar-date { display: flex; flex-direction: column; align-items: center; justify-content: center; min-width: 44px; padding: 6px 8px; border-radius: 6px; border: 1px solid var(--card-border); background: var(--dp-surface-container-lowest); }
.inv-calendar-date small { font-size: 10px; font-weight: 800; color: var(--dp-primary); }
.inv-calendar-date strong { font-family: var(--dp-font-mono); font-size: 15px; }

.inv-table-pagination { display: flex; align-items: center; justify-content: space-between; gap: 14px; min-height: 48px; padding: 9px 12px; border-top: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-lowest); }
.inv-table-result-count { color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 550; }

.inv-mobile-records { display: none; }
.inv-mobile-record { display: flex; flex-direction: column; gap: 9px; padding: 11px; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-lowest); }
.inv-mobile-record__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.inv-mobile-record__head strong { display: block; color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 12px; }
.inv-mobile-record__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
.inv-mobile-record__grid > div { display: flex; flex-direction: column; gap: 3px; padding: 8px; border: 1px solid var(--card-border); border-radius: 6px; }
.inv-mobile-record__grid small { color: var(--dp-on-surface-variant); font-size: .6875rem; text-transform: uppercase; }

.inv-ai-bar { display: flex; gap: 8px; align-items: center; }
.inv-ai-response { padding: 12px; border: 1px solid var(--dp-primary); border-radius: 8px; background: var(--dp-surface-container-low); display: flex; flex-direction: column; gap: 6px; }
.inv-ai-list { margin: 0; padding-left: 18px; font-size: .8125rem; color: var(--dp-on-surface); display: flex; flex-direction: column; gap: 4px; }

@media (max-width: 1100px) {
    .inv-dispatch-grid, .inv-stats, .inv-tab-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 960px) {
    .inv-split-grid__left, .inv-split-grid__right { grid-column: span 12; }
}
@media (max-width: 900px) {
    .inv-table-frame { display: none; }
    .inv-mobile-records { display: grid; gap: 8px; padding: 10px; background: var(--dp-surface-container-low); }
}
@media (max-width: 640px) {
    .inv-dispatch-grid, .inv-stats, .inv-tab-summary { grid-template-columns: 1fr; }
    .inv-ai-bar { flex-direction: column; align-items: stretch; }
}
</style>
