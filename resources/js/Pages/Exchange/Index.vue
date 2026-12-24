<script setup>
import { computed, ref } from 'vue';
import { Chart as ChartJS, CategoryScale, LinearScale, BarElement, Tooltip } from 'chart.js';
import { Bar } from 'vue-chartjs';
import MainLayout from '@/Layouts/MainLayout.vue';

ChartJS.register(CategoryScale, LinearScale, BarElement, Tooltip);

const props = defineProps({
    dashboardCharts: { type: Object, default: () => ({}) },
});

const activeTab = ref('market-overview');

const corridor = ref({
    badge: 'East Africa Coffee Market',
    snapshot: 'Daily market snapshot',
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

const benchmarkChartData = computed(() => ({
    labels: props.dashboardCharts.price_benchmarks?.labels ?? [],
    datasets: [{
        label: 'Average asking price',
        data: props.dashboardCharts.price_benchmarks?.values ?? [],
        backgroundColor: '#0d5946',
        borderRadius: 3,
        barThickness: 9,
    }],
}));

const benchmarkChartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    animation: false,
    indexAxis: 'y',
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                afterLabel: (context) => {
                    const range = props.dashboardCharts.price_benchmarks?.ranges?.[context.dataIndex];
                    const basis = props.dashboardCharts.price_benchmarks?.basis ?? '';
                    return range ? `${basis} · range ${range.low}–${range.high} across ${range.listings} listings` : basis;
                },
            },
        },
    },
    scales: {
        x: {
            min: 0,
            ticks: { color: '#697271', maxTicksLimit: 3, font: { size: 8 } },
            grid: { color: 'rgba(105, 114, 113, 0.12)' },
            border: { display: false },
        },
        y: {
            grid: { display: false },
            ticks: { color: '#697271', font: { size: 9 } },
            border: { display: false },
        },
    },
}));

const supplyDemandChartData = computed(() => ({
    labels: props.dashboardCharts.supply_demand?.labels ?? [],
    datasets: [
        { label: 'Supply', data: props.dashboardCharts.supply_demand?.supply ?? [], backgroundColor: '#0d5946', borderRadius: 3, barThickness: 7 },
        { label: 'Demand', data: props.dashboardCharts.supply_demand?.demand ?? [], backgroundColor: '#9a6d48', borderRadius: 3, barThickness: 7 },
    ],
}));

const supplyDemandChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    animation: false,
    indexAxis: 'y',
    plugins: { legend: { display: false } },
    scales: {
        x: {
            min: 0,
            ticks: { color: '#697271', maxTicksLimit: 3, font: { size: 8 }, callback: (value) => `${Number(value).toLocaleString()} MT` },
            grid: { color: 'rgba(105, 114, 113, 0.12)' },
            border: { display: false },
        },
        y: {
            grid: { display: false },
            ticks: { color: '#697271', font: { size: 9 } },
            border: { display: false },
        },
    },
};

const tradingVolumeChartData = computed(() => ({
    labels: props.dashboardCharts.order_volumes?.labels ?? [],
    datasets: [
        { label: 'Buy orders', data: props.dashboardCharts.order_volumes?.buy ?? [], backgroundColor: '#0d5946', borderRadius: 3, barThickness: 7 },
        { label: 'Sell offers', data: props.dashboardCharts.order_volumes?.sell ?? [], backgroundColor: '#9a6d48', borderRadius: 3, barThickness: 7 },
    ],
}));

const tradingVolumeChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    animation: false,
    plugins: { legend: { display: false } },
    scales: {
        x: {
            grid: { display: false },
            ticks: { color: '#697271', maxRotation: 0, autoSkip: true, maxTicksLimit: 4, font: { size: 8 } },
            border: { display: false },
        },
        y: {
            min: 0,
            ticks: { color: '#697271', maxTicksLimit: 3, font: { size: 8 }, callback: (value) => `${Number(value)} MT` },
            grid: { color: 'rgba(105, 114, 113, 0.12)' },
            border: { display: false },
        },
    },
};

const hasTradingVolume = computed(() => tradingVolumeChartData.value.datasets
    .some((dataset) => dataset.data.some((value) => Number(value) > 0)));

const originDistributionChartData = computed(() => ({
    labels: props.dashboardCharts.origin_distribution?.labels ?? [],
    datasets: [{ label: 'Available volume', data: props.dashboardCharts.origin_distribution?.volumes ?? [], backgroundColor: '#0d5946', borderRadius: 3, barThickness: 7 }],
}));

const originDistributionChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    animation: false,
    indexAxis: 'y',
    plugins: { legend: { display: false } },
    scales: {
        x: {
            min: 0,
            ticks: { color: '#697271', maxTicksLimit: 3, font: { size: 8 }, callback: (value) => `${Number(value)} MT` },
            grid: { color: 'rgba(105, 114, 113, 0.12)' },
            border: { display: false },
        },
        y: {
            grid: { display: false },
            ticks: { color: '#697271', font: { size: 8 } },
            border: { display: false },
        },
    },
};

const physicalOffers = ref([
    {
        id: 1,
        coffee: 'Robusta',
        grade: 'Screen 18',
        origin: 'Central · Masaka',
        quantity: '120 MT',
        price: 'USD 4.20 / kg',
        delivery: 'FOB Mombasa',
    },
    {
        id: 2,
        coffee: 'Arabica',
        grade: 'Bugisu AA · Washed',
        origin: 'Mount Elgon',
        quantity: '45 MT',
        price: 'USD 5.10 / kg',
        delivery: 'FOB Mombasa',
    },
    {
        id: 3,
        coffee: 'Arabica',
        grade: 'Rwenzori Drugar · Natural',
        origin: 'Western Region',
        quantity: '60 MT',
        price: 'USD 4.65 / kg',
        delivery: 'FOB Mombasa',
    },
    {
        id: 4,
        coffee: 'Robusta',
        grade: 'Vietnam Grade 2',
        origin: 'Central Highlands',
        quantity: '80 MT',
        price: 'USD 3.85 / kg',
        delivery: 'FOB Ho Chi Minh',
    },
]);

const marketOverview = ref([
    {
        id: 1,
        coffee: 'Uganda Robusta Screen 18',
        origin: 'Central Region',
        activity: 'Buying interest steady',
        price: '$4.20 / kg',
        basis: 'FOB Mombasa',
        supply: '1,240 MT',
        demand: '980 MT',
        volume: '186 MT',
    },
    {
        id: 2,
        coffee: 'Bugisu Arabica AA Washed',
        origin: 'Mount Elgon',
        activity: 'Premium demand rising',
        price: '$5.10 / kg',
        basis: 'FOB Mombasa',
        supply: '420 MT',
        demand: '675 MT',
        volume: '94 MT',
    },
    {
        id: 3,
        coffee: 'Rwenzori Arabica Natural',
        origin: 'Western Region',
        activity: 'New origin activity',
        price: '$4.65 / kg',
        basis: 'FOB Mombasa',
        supply: '310 MT',
        demand: '285 MT',
        volume: '52 MT',
    },
    {
        id: 4,
        coffee: 'Brazil Santos NY 2/3',
        origin: 'Minas Gerais',
        activity: 'Trading volume active',
        price: '$4.60 / kg',
        basis: 'FOB Santos',
        supply: '2,150 MT',
        demand: '1,840 MT',
        volume: '328 MT',
    },
    {
        id: 5,
        coffee: 'Vietnam Robusta Grade 2',
        origin: 'Central Highlands',
        activity: 'Supply improving',
        price: '$3.85 / kg',
        basis: 'FOB Ho Chi Minh',
        supply: '1,780 MT',
        demand: '1,510 MT',
        volume: '246 MT',
    },
    {
        id: 6,
        coffee: 'Ethiopia Sidama Grade 1',
        origin: 'Sidama',
        activity: 'Specialty demand firm',
        price: '$6.35 / kg',
        basis: 'FOB Djibouti',
        supply: '265 MT',
        demand: '390 MT',
        volume: '71 MT',
    },
    {
        id: 7,
        coffee: 'Colombia Supremo',
        origin: 'Huila',
        activity: 'Activity balanced',
        price: '$5.75 / kg',
        basis: 'FOB Cartagena',
        supply: '940 MT',
        demand: '915 MT',
        volume: '138 MT',
    },
    {
        id: 8,
        coffee: 'Kenya AA Washed',
        origin: 'Nyeri',
        activity: 'Recent trades increased',
        price: '$6.10 / kg',
        basis: 'FOB Mombasa',
        supply: '380 MT',
        demand: '455 MT',
        volume: '83 MT',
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

const bidOfferRows = ref([
    { id: 1, reference: 'OFR-2026-0042', coffee: 'Fine Robusta Screen 18', lot: 'LOT-UG-8821', kind: 'Offer', participant: 'Mukono Farmers Co-op', quantity: '120 MT', price: 'USD 4.20 / kg', term: 'FOB Mombasa', status: 'Open', updated: 'Today, 09:40' },
    { id: 2, reference: 'BID-2026-0118', coffee: 'Fine Robusta Screen 18', lot: 'LOT-UG-8821', kind: 'Bid', participant: 'Eastgate Roasters', quantity: '40 MT', price: 'USD 4.05 / kg', term: 'FOB Mombasa', status: 'Awaiting seller', updated: 'Today, 09:12' },
    { id: 3, reference: 'OFR-2026-0038', coffee: 'Bugisu Arabica AA Washed', lot: 'LOT-UG-9042', kind: 'Offer', participant: 'Mt. Elgon Organic Estate', quantity: '45 MT', price: 'USD 5.10 / kg', term: 'FOB Mombasa', status: 'Open', updated: 'Yesterday, 16:20' },
    { id: 4, reference: 'BID-2026-0112', coffee: 'Bugisu Arabica AA Washed', lot: 'LOT-UG-9042', kind: 'Bid', participant: 'Northline Coffee Group', quantity: '15 MT', price: 'USD 4.95 / kg', term: 'CIF Jebel Ali', status: 'Under review', updated: 'Yesterday, 15:48' },
    { id: 5, reference: 'OFR-2026-0027', coffee: 'Rwenzori Natural Drugar', lot: 'LOT-RW-3021', kind: 'Offer', participant: 'Kasese Highlands Union', quantity: '60 MT', price: 'USD 4.65 / kg', term: 'FOB Mombasa', status: 'Open', updated: '22 Dec, 11:06' },
    { id: 6, reference: 'BID-2026-0106', coffee: 'Rwenzori Natural Drugar', lot: 'LOT-RW-3021', kind: 'Bid', participant: 'Harbour Coffee Trading', quantity: '25 MT', price: 'USD 4.50 / kg', term: 'FOT Kampala', status: 'Countered', updated: '22 Dec, 10:31' },
]);

const tradeActivity = ref([
    { id: 1, reference: 'TRD-2026-086', coffee: 'Robusta Screen 18', origin: 'Central Uganda', quantity: '20 MT', price: 'USD 4.20 / kg', activity: 'Spot purchase', date: '23 Dec 2026' },
    { id: 2, reference: 'TRD-2026-081', coffee: 'Bugisu Arabica AA', origin: 'Mount Elgon', quantity: '15 MT', price: 'USD 5.10 / kg', activity: 'Export sale', date: '22 Dec 2026' },
    { id: 3, reference: 'TRD-2026-076', coffee: 'Rwenzori Natural Drugar', origin: 'Western Uganda', quantity: '25 MT', price: 'USD 4.65 / kg', activity: 'Spot purchase', date: '20 Dec 2026' },
]);

const auctionRows = ref([
    {
        id: 1,
        reference: 'AUC-2026-023',
        coffee: 'Uganda Robusta Screen 18',
        lot: 'LOT-UG-8821',
        quantity: '120 MT',
        startingPrice: 'USD 4.00 / kg',
        highestBid: 'USD 4.25 / kg',
        bidders: 6,
        status: 'Live',
        closes: '24 Dec · 16:00',
    },
    {
        id: 2,
        reference: 'AUC-2026-021',
        coffee: 'Bugisu Arabica AA Washed',
        lot: 'LOT-UG-9042',
        quantity: '45 MT',
        startingPrice: 'USD 4.80 / kg',
        highestBid: 'USD 5.05 / kg',
        bidders: 4,
        status: 'Closing soon',
        closes: '24 Dec · 14:30',
    },
    {
        id: 3,
        reference: 'AUC-2026-019',
        coffee: 'Rwenzori Natural Drugar',
        lot: 'LOT-RW-3021',
        quantity: '60 MT',
        startingPrice: 'USD 4.35 / kg',
        highestBid: 'No bids yet',
        bidders: 0,
        status: 'Scheduled',
        closes: '26 Dec · 15:00',
    },
]);

const tabSummaryStats = computed(() => [
    { label: 'Markets tracked', value: marketOverview.value.length, detail: 'Origins and coffee grades', icon: 'bi-geo-alt' },
    { label: 'Auctions', value: auctionRows.value.length, detail: 'Live and scheduled auctions', icon: 'bi-hammer' },
    { label: 'Open bids', value: bidOfferRows.value.filter((row) => row.kind === 'Bid').length, detail: 'Buyer bids on current offers', icon: 'bi-cash-coin' },
    { label: 'Export-ready lots', value: exportLots.value.length, detail: 'Lots available to review', icon: 'bi-archive' },
]);

const boardPage = ref(1);
const boardPageSize = 5;
const boardKindFilter = ref('all');
const marketPage = ref(1);
const marketPageSize = 4;

const filteredBidOfferRows = computed(() => boardKindFilter.value === 'all'
    ? bidOfferRows.value
    : bidOfferRows.value.filter((row) => row.kind === boardKindFilter.value));

const pagedBidOfferRows = computed(() => {
    const start = (boardPage.value - 1) * boardPageSize;
    return filteredBidOfferRows.value.slice(start, start + boardPageSize);
});

const pagedMarketOverview = computed(() => {
    const start = (marketPage.value - 1) * marketPageSize;
    return marketOverview.value.slice(start, start + marketPageSize);
});

function tagType(tone) {
    if (tone === 'success' || tone === 'primary') return 'success';
    if (tone === 'warning' || tone === 'secondary') return 'warning';
    if (tone === 'danger') return 'danger';
    return 'info';
}

function selectWorkspaceTab(tab, targetId) {
    activeTab.value = tab;
    boardKindFilter.value = tab === 'buy-orders' ? 'Bid' : tab === 'sell-offers' ? 'Offer' : 'all';
    boardPage.value = 1;
    document.getElementById(targetId)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>

<template>
    <MainLayout title="Coffee Exchange">
        <div class="inv-page">
            <header class="inv-hero">
                <div class="inv-hero__top">
                    <div class="inv-hero__text">
                        <p class="inv-eyebrow">
                            Bean Origin <span>/</span> Commodity Exchange <span>/</span> Home
                        </p>
                        <div class="inv-title-row">
                            <h1 class="dp-display-md inv-title">Coffee Exchange</h1>
                            <el-tag type="success" effect="dark" round>
                                <i class="bi bi-broadcast" aria-hidden="true"></i> {{ corridor.badge }}
                            </el-tag>
                            <span class="inv-chip inv-chip--tone">{{ corridor.snapshot }}</span>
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

            <nav class="inv-category-nav" aria-label="Exchange sections">
                <div class="inv-category-tabs" role="group">
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'market-overview' }"
                        @click="selectWorkspaceTab('market-overview', 'market-overview-section')"
                    >
                        <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
                        <span>Market Overview</span>
                        <span class="inv-tab-count">{{ marketOverview.length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'trading-board' }"
                        @click="selectWorkspaceTab('trading-board', 'trading-board-section')"
                    >
                        <i class="bi bi-cup-hot" aria-hidden="true"></i>
                        <span>Trading Board</span>
                        <span class="inv-tab-count">{{ physicalOffers.length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'buy-orders' }"
                        @click="selectWorkspaceTab('buy-orders', 'bids-offers-section')"
                    >
                        <i class="bi bi-cart-check" aria-hidden="true"></i>
                        <span>Buy Orders</span>
                        <span class="inv-tab-count">{{ bidOfferRows.filter((row) => row.kind === 'Bid').length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'sell-offers' }"
                        @click="selectWorkspaceTab('sell-offers', 'bids-offers-section')"
                    >
                        <i class="bi bi-tag" aria-hidden="true"></i>
                        <span>Sell Offers</span>
                        <span class="inv-tab-count">{{ bidOfferRows.filter((row) => row.kind === 'Offer').length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'auctions' }"
                        @click="selectWorkspaceTab('auctions', 'auctions-section')"
                    >
                        <i class="bi bi-hammer" aria-hidden="true"></i>
                        <span>Auctions</span>
                        <span class="inv-tab-count">{{ auctionRows.length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'my-trades' }"
                        @click="selectWorkspaceTab('my-trades', 'trade-activity-section')"
                    >
                        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                        <span>My Trades</span>
                        <span class="inv-tab-count">{{ tradeActivity.length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'market-activity' }"
                        @click="selectWorkspaceTab('market-activity', 'market-overview-section')"
                    >
                        <i class="bi bi-activity" aria-hidden="true"></i>
                        <span>Market Activity</span>
                    </button>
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
                <article class="inv-card inv-stat inv-benchmark-stat" aria-label="Current asking price benchmarks from public listings">
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">Live Asking Price Benchmarks</span>
                        <span class="inv-stat__icon"><i class="bi bi-graph-up" aria-hidden="true"></i></span>
                    </div>
                    <div v-if="benchmarkChartData.labels.length" class="inv-benchmark-stat__chart">
                        <Bar :data="benchmarkChartData" :options="benchmarkChartOptions" aria-label="Average current asking prices by coffee type from eligible public listings" role="img" />
                    </div>
                    <div v-else class="inv-benchmark-stat__empty">No eligible public asking prices yet.</div>
                    <div class="inv-benchmark-stat__legend">
                        <span><i class="inv-benchmark-stat__swatch inv-benchmark-stat__swatch--arabica"></i>Average ask</span>
                        <small>{{ dashboardCharts.price_benchmarks?.basis || 'Basis varies' }}</small>
                    </div>
                </article>
                <article class="inv-card inv-stat inv-benchmark-stat" aria-label="Current listed supply and public buy order demand">
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">Coffee Supply &amp; Demand</span>
                        <span class="inv-stat__icon"><i class="bi bi-bar-chart-line" aria-hidden="true"></i></span>
                    </div>
                    <div v-if="supplyDemandChartData.labels.length" class="inv-benchmark-stat__chart">
                        <Bar :data="supplyDemandChartData" :options="supplyDemandChartOptions" aria-label="Eligible public listing supply and open buyer order demand by coffee type in metric tonnes" role="img" />
                    </div>
                    <div v-else class="inv-benchmark-stat__empty">No public supply or buy orders recorded.</div>
                    <div class="inv-benchmark-stat__legend">
                        <span><i class="inv-benchmark-stat__swatch inv-benchmark-stat__swatch--supply"></i>Supply</span>
                        <span><i class="inv-benchmark-stat__swatch inv-benchmark-stat__swatch--demand"></i>Demand</span>
                        <small>MT</small>
                    </div>
                </article>
                <article class="inv-card inv-stat inv-benchmark-stat" aria-label="Recent public buy and sell order volumes">
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">Public Order Volumes</span>
                        <span class="inv-stat__icon"><i class="bi bi-bar-chart" aria-hidden="true"></i></span>
                    </div>
                    <div v-if="hasTradingVolume" class="inv-benchmark-stat__chart">
                        <Bar :data="tradingVolumeChartData" :options="tradingVolumeChartOptions" aria-label="Public buy request and sell offer volumes by day for the last seven days in metric tonnes" role="img" />
                    </div>
                    <div v-else class="inv-benchmark-stat__empty">No public order activity in the last seven days.</div>
                    <div class="inv-benchmark-stat__legend">
                        <span><i class="inv-benchmark-stat__swatch inv-benchmark-stat__swatch--supply"></i>Buy requests</span>
                        <span><i class="inv-benchmark-stat__swatch inv-benchmark-stat__swatch--demand"></i>Sell offers</span>
                        <small>Last 7 days · MT</small>
                    </div>
                </article>
                <article class="inv-card inv-stat inv-benchmark-stat" aria-label="Available public coffee volume by recorded origin">
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">Origin Market Distribution</span>
                        <span class="inv-stat__icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                    </div>
                    <div v-if="originDistributionChartData.labels.length" class="inv-benchmark-stat__chart">
                        <Bar :data="originDistributionChartData" :options="originDistributionChartOptions" aria-label="Available quantity from eligible public listings by recorded origin in metric tonnes" role="img" />
                    </div>
                    <div v-else class="inv-benchmark-stat__empty">No public listings have a recorded origin.</div>
                    <div class="inv-benchmark-stat__legend">
                        <span><i class="inv-benchmark-stat__swatch inv-benchmark-stat__swatch--origin"></i>Available volume</span>
                        <small>MT</small>
                    </div>
                </article>
            </section>

            <div class="inv-split-grid">
                <section id="trading-board-section" class="inv-card inv-split-grid__left inv-records inv-workspace-anchor" aria-label="Available physical coffee offers">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>Live Trading Board</h2>
                        </div>
                        <span class="inv-chip inv-chip--fixed">Available offers</span>
                    </div>

                    <div class="inv-table-frame">
                        <el-table :data="physicalOffers" row-key="id" stripe class="inv-el-table" table-layout="fixed" style="width: 100%">
                            <el-table-column label="Coffee / grade / origin" min-width="140">
                                <template #default="{ row }">
                                    <strong class="inv-row-primary">{{ row.coffee }}</strong>
                                    <small class="inv-row-secondary">{{ row.grade }} · {{ row.origin }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column prop="quantity" label="Available quantity" min-width="85" align="right" />
                            <el-table-column label="Price / delivery" min-width="110" align="right">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-strong">{{ row.price }}</strong>
                                    <small class="inv-row-secondary">{{ row.delivery }}</small>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div class="inv-mobile-records">
                        <article v-for="row in physicalOffers" :key="row.id" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <div>
                                    <strong>{{ row.coffee }} · {{ row.grade }}</strong>
                                    <small>{{ row.origin }}</small>
                                </div>
                            </div>
                            <div class="inv-mobile-record__grid">
                                <div><small>Available quantity</small><strong>{{ row.quantity }}</strong></div>
                                <div><small>Price</small><strong>{{ row.price }}</strong></div>
                                <div><small>Delivery terms</small><strong>{{ row.delivery }}</strong></div>
                            </div>
                        </article>
                    </div>
                </section>

                <section id="market-overview-section" class="inv-card inv-records inv-split-grid__right inv-market-overview inv-workspace-anchor" aria-label="Market overview">
                <div class="inv-record-toolbar">
                    <div class="inv-record-heading">
                        <h2>Market Overview</h2>
                    </div>
                    <span class="inv-chip inv-chip--fixed">Market snapshot</span>
                </div>

                <div class="inv-table-frame inv-market-overview-table">
                        <el-table :data="pagedMarketOverview" row-key="id" stripe class="inv-el-table" table-layout="fixed" style="width: 100%">
                            <el-table-column label="Coffee market & activity" min-width="205">
                                <template #default="{ row }">
                                    <strong class="inv-row-primary inv-market-overview__coffee">{{ row.coffee }}</strong>
                                    <small class="inv-row-secondary">{{ row.origin }} · {{ row.activity }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Price" min-width="120" align="right">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-strong">{{ row.price }}</strong>
                                    <small class="inv-row-secondary">{{ row.basis }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Supply / demand" min-width="140" align="right">
                                <template #default="{ row }">
                                    <span class="inv-market-overview__quantity">{{ row.supply }}</span>
                                    <small class="inv-row-secondary">Demand {{ row.demand }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Trading volume" min-width="95" align="right">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-strong">{{ row.volume }}</strong>
                                </template>
                            </el-table-column>
                        </el-table>
                </div>

                <div class="inv-mobile-records inv-market-overview__mobile">
                        <article v-for="row in pagedMarketOverview" :key="row.id" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <div>
                                    <strong>{{ row.coffee }}</strong>
                                    <small>{{ row.origin }} · {{ row.activity }}</small>
                                </div>
                            </div>
                            <div class="inv-mobile-record__grid">
                                <div><small>Price</small><strong>{{ row.price }}</strong></div>
                                <div><small>Trading volume</small><strong>{{ row.volume }}</strong></div>
                                <div><small>Supply</small><strong>{{ row.supply }}</strong></div>
                                <div><small>Demand</small><strong>{{ row.demand }}</strong></div>
                            </div>
                        </article>
                </div>

                <div class="inv-table-pagination inv-market-overview__pagination">
                        <span class="inv-table-result-count">Showing {{ pagedMarketOverview.length }} of {{ marketOverview.length }} markets</span>
                        <el-pagination
                            :current-page="marketPage"
                            :page-size="marketPageSize"
                            :total="marketOverview.length"
                            layout="prev, pager, next"
                            background
                            @current-change="(page) => (marketPage = page)"
                        />
                </div>
                </section>
            </div>

            <section id="bids-offers-section" class="inv-records inv-card inv-workspace-anchor" aria-label="Bids and offers">
                <div class="inv-record-toolbar">
                    <div class="inv-record-heading">
                        <h2>Bids and Offers</h2>
                        <p>Current buyer bids and seller offers for physical coffee lots.</p>
                    </div>
                    <span class="inv-chip inv-chip--fixed">{{ filteredBidOfferRows.length }} records</span>
                </div>

                <div class="inv-table-frame">
                    <el-table :data="pagedBidOfferRows" row-key="id" stripe class="inv-el-table" table-layout="fixed" style="width: 100%">
                        <el-table-column min-width="160">
                            <template #header>
                                <span class="inv-bids-header-label"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Reference / coffee</span>
                            </template>
                            <template #default="{ row }">
                                <strong class="inv-mono inv-tone-text">{{ row.reference }}</strong>
                                <small class="inv-row-secondary">{{ row.coffee }} · {{ row.lot }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="140">
                            <template #header>
                                <span class="inv-bids-header-label"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Type / participant</span>
                            </template>
                            <template #default="{ row }">
                                <el-tag :type="row.kind === 'Offer' ? 'success' : 'warning'" effect="plain" size="small" round>
                                    <i class="bi" :class="row.kind === 'Offer' ? 'bi-tag' : 'bi-cart-check'" aria-hidden="true"></i>
                                    {{ row.kind }}
                                </el-tag>
                                <small class="inv-row-secondary">{{ row.participant }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="75" align="right">
                            <template #header>
                                <span class="inv-bids-header-label"><i class="bi bi-box-seam" aria-hidden="true"></i> Quantity</span>
                            </template>
                            <template #default="{ row }">
                                <span class="inv-cell-with-icon"><i class="bi bi-box-seam" aria-hidden="true"></i>{{ row.quantity }}</span>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="130" align="right">
                            <template #header>
                                <span class="inv-bids-header-label"><i class="bi bi-currency-dollar" aria-hidden="true"></i> Price / delivery</span>
                            </template>
                            <template #default="{ row }">
                                <strong class="inv-mono inv-strong inv-cell-with-icon"><i class="bi bi-currency-dollar" aria-hidden="true"></i>{{ row.price }}</strong>
                                <small class="inv-row-secondary inv-cell-with-icon"><i class="bi bi-truck" aria-hidden="true"></i>{{ row.term }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="115">
                            <template #header>
                                <span class="inv-bids-header-label"><i class="bi bi-clock-history" aria-hidden="true"></i> Status / updated</span>
                            </template>
                            <template #default="{ row }">
                                <el-tag :type="row.status === 'Open' ? 'success' : 'info'" effect="plain" size="small" round>
                                    <i class="bi" :class="row.status === 'Open' ? 'bi-check2-circle' : 'bi-hourglass-split'" aria-hidden="true"></i>
                                    {{ row.status }}
                                </el-tag>
                                <small class="inv-row-secondary inv-cell-with-icon"><i class="bi bi-clock-history" aria-hidden="true"></i>{{ row.updated }}</small>
                            </template>
                        </el-table-column>
                    </el-table>
                </div>

                <div class="inv-mobile-records">
                    <article v-for="row in pagedBidOfferRows" :key="row.id" class="inv-mobile-record">
                        <div class="inv-mobile-record__head">
                            <div>
                                <strong>{{ row.reference }} · {{ row.kind }}</strong>
                                <small>{{ row.coffee }} · {{ row.lot }}</small>
                            </div>
                            <el-tag :type="row.status === 'Open' ? 'success' : 'info'" effect="plain" size="small" round>{{ row.status }}</el-tag>
                        </div>
                        <div class="inv-mobile-record__grid">
                            <div><small>Participant</small><strong>{{ row.participant }}</strong></div>
                            <div><small>Quantity</small><strong>{{ row.quantity }}</strong></div>
                            <div><small>Price</small><strong>{{ row.price }}</strong></div>
                            <div><small>Delivery</small><strong>{{ row.term }}</strong></div>
                        </div>
                    </article>
                </div>

                <div class="inv-table-pagination">
                    <span class="inv-table-result-count">Showing {{ pagedBidOfferRows.length }} of {{ filteredBidOfferRows.length }} bids and offers</span>
                    <el-pagination
                        :current-page="boardPage"
                        :page-size="boardPageSize"
                        :total="filteredBidOfferRows.length"
                        layout="prev, pager, next"
                        background
                        :hide-on-single-page="true"
                        @current-change="(page) => (boardPage = page)"
                    />
                </div>
            </section>

            <div class="inv-split-grid">
                <section id="trade-activity-section" class="inv-card inv-records inv-split-grid__left inv-trade-activity inv-workspace-anchor" aria-label="Trade activity">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>Trade Activity</h2>
                        </div>
                        <span class="inv-chip inv-chip--fixed">{{ tradeActivity.length }} concluded</span>
                    </div>

                    <div class="inv-table-frame">
                        <el-table :data="tradeActivity" row-key="id" stripe class="inv-el-table" table-layout="fixed" style="width: 100%">
                            <el-table-column label="Trade / coffee" min-width="150">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-tone-text">{{ row.reference }}</strong>
                                    <small class="inv-row-secondary">{{ row.coffee }} · {{ row.origin }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Activity / date" min-width="100">
                                <template #default="{ row }">
                                    <strong class="inv-row-primary">{{ row.activity }}</strong>
                                    <small class="inv-row-secondary">{{ row.date }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Quantity / price" min-width="115" align="right">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-strong">{{ row.quantity }}</strong>
                                    <small class="inv-row-secondary">{{ row.price }}</small>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div class="inv-mobile-records">
                        <article v-for="trade in tradeActivity" :key="trade.id" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <div>
                                    <strong>{{ trade.reference }} · {{ trade.coffee }}</strong>
                                    <small>{{ trade.origin }} · {{ trade.activity }} · {{ trade.date }}</small>
                                </div>
                            </div>
                            <div class="inv-mobile-record__grid">
                                <div><small>Quantity</small><strong>{{ trade.quantity }}</strong></div>
                                <div><small>Transaction price</small><strong>{{ trade.price }}</strong></div>
                            </div>
                        </article>
                    </div>
                </section>

                <section id="auctions-section" class="inv-card inv-split-grid__right inv-records inv-workspace-anchor" aria-label="Auctions">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>Auctions</h2>
                            <p>Live and scheduled auctions for physical coffee lots.</p>
                        </div>
                        <span class="inv-chip inv-chip--fixed">{{ auctionRows.length }} auctions</span>
                    </div>

                    <div class="inv-table-frame">
                        <el-table :data="auctionRows" row-key="id" stripe class="inv-el-table" table-layout="fixed" style="width: 100%">
                            <el-table-column label="Auction / coffee" min-width="155">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-tone-text">{{ row.reference }}</strong>
                                    <small class="inv-row-secondary">{{ row.coffee }} · {{ row.lot }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Quantity / start" min-width="115" align="right">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-strong">{{ row.quantity }}</strong>
                                    <small class="inv-row-secondary">{{ row.startingPrice }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Highest bid" min-width="120" align="right">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-strong">{{ row.highestBid }}</strong>
                                    <small class="inv-row-secondary">{{ row.bidders }} bidders</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Status / closes" min-width="130">
                                <template #default="{ row }">
                                    <el-tag :type="row.status === 'Live' ? 'success' : 'info'" effect="plain" size="small" round>{{ row.status }}</el-tag>
                                    <small class="inv-row-secondary">{{ row.closes }}</small>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div class="inv-mobile-records">
                        <article v-for="auction in auctionRows" :key="auction.id" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <div>
                                    <strong>{{ auction.reference }}</strong>
                                    <small>{{ auction.coffee }} · {{ auction.lot }}</small>
                                </div>
                                <el-tag :type="auction.status === 'Live' ? 'success' : 'info'" effect="plain" size="small" round>{{ auction.status }}</el-tag>
                            </div>
                            <div class="inv-mobile-record__grid">
                                <div><small>Quantity</small><strong>{{ auction.quantity }}</strong></div>
                                <div><small>Starting price</small><strong>{{ auction.startingPrice }}</strong></div>
                                <div><small>Highest bid</small><strong>{{ auction.highestBid }}</strong></div>
                                <div><small>Closes</small><strong>{{ auction.closes }}</strong></div>
                            </div>
                        </article>
                    </div>

                    <div class="inv-compliance-strip">
                        <span>Bidder activity across <strong class="inv-mono">{{ auctionRows.length }} sample auctions</strong></span>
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
.inv-benchmark-stat { min-height: 150px; }
.inv-benchmark-stat .inv-stat__label { line-height: 1.2; }
.inv-benchmark-stat__chart { height: 78px; min-width: 0; margin-top: 2px; }
.inv-benchmark-stat__chart :deep(canvas) { max-width: 100%; }
.inv-benchmark-stat__empty { display: grid; min-height: 78px; place-items: center; color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.35; text-align: center; }
.inv-benchmark-stat__legend { display: flex; align-items: center; flex-wrap: wrap; gap: 5px 10px; color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.2; }
.inv-benchmark-stat__legend > span { display: inline-flex; align-items: center; gap: 4px; }
.inv-benchmark-stat__legend small { margin-left: auto; font-size: inherit; }
.inv-benchmark-stat__swatch { width: 7px; height: 7px; flex: 0 0 7px; border-radius: 50%; }
.inv-benchmark-stat__swatch--arabica, .inv-benchmark-stat__swatch--supply, .inv-benchmark-stat__swatch--origin { background: #0d5946; }
.inv-benchmark-stat__swatch--robusta, .inv-benchmark-stat__swatch--demand { background: #9a6d48; }
.inv-bar { width: 100%; height: 6px; border-radius: 999px; background: var(--dp-surface-container-high); overflow: hidden; margin: 6px 0; }
.inv-bar__fill { height: 100%; border-radius: 999px; background: var(--dp-primary); }
.inv-bar__fill.is-secondary { background: var(--dp-secondary); }

.inv-split-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; }
.inv-split-grid__left { grid-column: span 5; }
.inv-split-grid__right { grid-column: span 7; }
.inv-workspace-anchor { scroll-margin-top: 88px; }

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
.inv-inventory-filter-form { grid-template-columns: minmax(0, 1fr) max-content max-content; }

.inv-table-frame { width: 100%; overflow: hidden; background: var(--dp-surface-container-lowest); }
.inv-market-overview-table { max-width: 100%; overflow: hidden; }
.inv-market-overview-table :deep(.el-table), .inv-market-overview-table :deep(.el-table__inner-wrapper) { width: 100%; max-width: 100%; }
.inv-market-overview-table :deep(.el-table__header-wrapper th), .inv-market-overview-table :deep(.el-table__body-wrapper td) { white-space: normal; overflow-wrap: anywhere; }
.inv-market-overview__coffee, .inv-market-overview__quantity { overflow-wrap: anywhere; }
.inv-bids-header-label { display: inline-flex; align-items: center; gap: 5px; }
.inv-bids-header-label i { flex: 0 0 auto; color: var(--dp-primary); }
.inv-market-overview__pagination { flex-wrap: wrap; }
.inv-row-primary { color: var(--dp-on-surface); font-weight: 700; }
.inv-row-secondary { display: block; margin-top: 2px; color: var(--dp-on-surface-variant); font-size: .75rem; }
.inv-cell-with-icon { display: inline-flex; align-items: center; justify-content: flex-end; gap: 4px; }
.inv-cell-with-icon i { flex: 0 0 auto; color: var(--dp-on-surface-variant); font-size: .75rem; }
:deep(.inv-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .875rem; }
:deep(.inv-el-table td.el-table__cell) { height: 58px; }
:deep(.inv-el-table .el-button.is-link) { color: var(--dp-primary); font-weight: 700; }

.inv-trade-activity :deep(.inv-el-table td.el-table__cell) { height: 50px; }

.inv-table-pagination { display: flex; align-items: center; justify-content: space-between; gap: 14px; min-height: 48px; padding: 9px 12px; border-top: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-lowest); }
.inv-table-result-count { color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 550; }

.inv-mobile-records { display: none; }
.inv-mobile-record { display: flex; flex-direction: column; gap: 9px; padding: 11px; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-lowest); }
.inv-mobile-record__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.inv-mobile-record__head strong { display: block; color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 12px; }
.inv-mobile-record__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
.inv-mobile-record__grid > div { display: flex; flex-direction: column; gap: 3px; padding: 8px; border: 1px solid var(--card-border); border-radius: 6px; }
.inv-mobile-record__grid small { color: var(--dp-on-surface-variant); font-size: .6875rem; text-transform: uppercase; }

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
}
</style>
