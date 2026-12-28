<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import StatIcon from '@/Components/StatIcon.vue';

const props = defineProps({ workspaceStats: { type: Object, default: () => ({}) } });


const corridor = ref({
    badge: 'Coffee Seller',
    sessionId: 'Orders & Inventory',
    greeting: 'Seller Workspace',
    subtitle: 'Here is what is happening across your physical coffee corridors, inventory, and trades today.',
});

const kpis = computed(() => ([
    {
        label: 'Farm Collections',
        href: route('farm-collection.index'),
        delta: 'Recorded',
        deltaTone: 'success',
        value: Number(props.workspaceStats.farm_collections || 0).toLocaleString(),
        unit: 'records',
        meta: 'Coffee recorded from your farms',
        icon: 'bi-speedometer2',
        highlight: false,
    },
    {
        label: 'Batches',
        href: route('batch.index'),
        delta: 'Processed',
        deltaTone: 'warning',
        value: Number(props.workspaceStats.batches || 0).toLocaleString(),
        unit: 'batches',
        meta: 'Coffee grouped for processing',
        icon: 'bi-archive',
        highlight: true,
    },
    {
        label: 'Lots',
        href: route('lot.index'),
        delta: 'Prepared',
        deltaTone: 'danger',
        value: Number(props.workspaceStats.lots || 0).toLocaleString(),
        unit: 'lots',
        meta: 'Commercial coffee inventory',
        icon: 'bi-tag',
        highlight: false,
    },
    {
        label: 'Offers',
        href: route('offers.mine'),
        delta: 'Published',
        deltaTone: 'info',
        value: Number(props.workspaceStats.offers || 0).toLocaleString(),
        unit: 'offers',
        meta: 'Your commercial listings',
        icon: 'bi-file-earmark-text',
        highlight: false,
    },
]));

const notificationItems = ref([
    { id: 1, icon: 'bi-chat-left-text', title: 'New buyer enquiry', detail: 'Kampala Roasters is asking about Fine Robusta, LOT-UG-8821.', time: '10 min ago', unread: true },
    { id: 2, icon: 'bi-check2-circle', title: 'Order confirmed', detail: 'Northstar Coffee confirmed 12 MT of Bugisu Arabica.', time: '1 hour ago', unread: true },
    { id: 3, icon: 'bi-truck', title: 'Dispatch update needed', detail: 'Add a shipment update for order ORD-2026-035.', time: '3 hours ago', unread: false },
]);

const availableOrders = ref([
    { id: 1, reference: 'ORD-2026-041', coffee: 'Fine Robusta · LOT-UG-8821', buyer: 'Kampala Roasters', quantity: '20 MT', status: 'Pending', statusTone: 'warning' },
    { id: 2, reference: 'ORD-2026-038', coffee: 'Bugisu Arabica · LOT-UG-9042', buyer: 'Northstar Coffee', quantity: '12 MT', status: 'Confirmed', statusTone: 'success' },
    { id: 3, reference: 'ORD-2026-035', coffee: 'Rwenzori Drugar · LOT-RW-3021', buyer: 'Meridian Imports', quantity: '30 MT', status: 'Processing', statusTone: 'info' },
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

const coffeeTrends = ref([
    { id: 1, coffee: 'Robusta', origin: 'Central Uganda', signal: 'Demand rising', price: 'USD 4.15/kg', movement: '+3.2%', icon: 'bi-arrow-up-right', tone: 'success' },
    { id: 2, coffee: 'Arabica · Bugisu', origin: 'Mount Elgon', signal: 'Buyer interest steady', price: 'USD 5.10/kg', movement: '+1.6%', icon: 'bi-arrow-up-right', tone: 'success' },
    { id: 3, coffee: 'Natural · Rwenzori', origin: 'Western Uganda', signal: 'Supply limited', price: 'USD 4.65/kg', movement: 'Stable', icon: 'bi-dash-lg', tone: 'info' },
]);

const activeTrades = ref([
    {
        id: 1,
        code: 'TRD-2026-089',
        coffee: 'Fine Robusta · LOT-UG-8821',
        buyer: 'Northstar Coffee',
        volume: '20 MT',
        route: 'Mombasa → Jebel Ali',
        status: 'At sea',
        milestone: 'Vessel departed 21 Dec · ETA 8 Jan',
        statusTone: 'success',
    },
    {
        id: 2,
        code: 'TRD-2026-084',
        coffee: 'Bugisu Arabica AA · LOT-UG-9042',
        buyer: 'Meridian Imports',
        volume: '15 MT',
        route: 'Kampala → Mombasa',
        status: 'Road transit',
        milestone: 'Malaba border crossing · ETA 26 Dec',
        statusTone: 'warning',
    },
    {
        id: 3,
        code: 'TRD-2026-078',
        coffee: 'Rwenzori Natural · LOT-RW-3021',
        buyer: 'Harbor Roast Co.',
        volume: '25 MT',
        route: 'Mombasa → Hamburg',
        status: 'Port transfer',
        milestone: 'Loaded at Mombasa · ETA 15 Jan',
        statusTone: 'info',
    },
]);

const shippingLaneInsights = ref([
    { id: 1, route: 'Kampala → Mombasa', port: 'Malaba border', condition: 'Queue risk', impact: 'Possible +8 hours', recommendation: 'Allow extra time before dispatch.', icon: 'bi-signpost-2', tone: 'warning' },
    { id: 2, route: 'Mombasa → Jebel Ali', port: 'Port of Mombasa', condition: 'Slot pressure', impact: 'Possible +1 day', recommendation: 'Confirm vessel space before booking.', icon: 'bi-water', tone: 'warning' },
    { id: 3, route: 'Dar es Salaam → Jebel Ali', port: 'Port of Dar es Salaam', condition: 'Lower congestion', impact: 'Usual transit window', recommendation: 'Consider as an alternate route.', icon: 'bi-check2-circle', tone: 'success' },
]);

const tabSummaryStats = computed(() => [
    {
        label: 'Total Inventory',
        value: `${Number(props.workspaceStats.inventory_kg || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} kg`,
        detail: 'Across your lots',
        icon: 'bi-box-seam',
    },
    {
        label: 'Active Offers',
        value: Number(props.workspaceStats.active_offers || 0).toLocaleString(),
        detail: 'Live listings with stock',
        icon: 'bi-tag',
    },
    {
        label: 'Pending Orders',
        value: Number(props.workspaceStats.pending_sales || 0).toLocaleString(),
        detail: 'Awaiting seller action',
        icon: 'bi-hourglass-split',
    },
    {
        label: 'Completed Sales',
        value: Number(props.workspaceStats.completed_sales || 0).toLocaleString(),
        detail: 'Orders completed',
        icon: 'bi-check2-circle',
    },
]);

const weatherForecasts = ref([
    { id: 1, region: 'Mount Elgon · Mbale', condition: 'Light showers', temperature: '23° / 17°', rainfall: '8 mm', note: 'Drying may be delayed', icon: 'bi-cloud-rain' },
    { id: 2, region: 'Central · Masaka', condition: 'Partly cloudy', temperature: '28° / 20°', rainfall: '1 mm', note: 'Drying conditions favorable', icon: 'bi-cloud-sun' },
    { id: 3, region: 'Rwenzori · Kasese', condition: 'Cloudy', temperature: '24° / 18°', rainfall: '4 mm', note: 'Monitor local road conditions', icon: 'bi-cloud' },
]);

const lotPage = ref(1);
const lotPageSize = 10;

const filteredLots = computed(() => exportLots.value);

const pagedLots = computed(() => {
    const start = (lotPage.value - 1) * lotPageSize;
    return filteredLots.value.slice(start, start + lotPageSize);
});

function tagType(tone) {
    if (tone === 'success' || tone === 'primary') return 'success';
    if (tone === 'warning' || tone === 'secondary') return 'warning';
    if (tone === 'danger') return 'danger';
    return 'info';
}
</script>

<template>
    <MainLayout title="Seller Workspace">
        <div class="inv-page">
            <header class="inv-hero">
                <div class="inv-hero__top">
                    <div class="inv-hero__text">
                        <div class="inv-title-row">
                            <h1 class="dp-display-md inv-title">{{ corridor.greeting }}</h1>
                            <el-tag type="success" effect="dark" round>
                                <i class="bi bi-broadcast" aria-hidden="true"></i> {{ corridor.badge }}
                            </el-tag>
                            <span class="inv-chip inv-chip--tone">{{ corridor.sessionId }}</span>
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

            <nav class="inv-category-nav" aria-label="Seller workspace sections">
                <div class="inv-category-tabs">
                    <a class="inv-category-tab" href="/inventory">
                        <i class="bi bi-box-seam" aria-hidden="true"></i><span>My Inventory</span>
                    </a>
                    <a class="inv-category-tab" href="/offers/mine">
                        <i class="bi bi-tag" aria-hidden="true"></i><span>My Offers</span>
                    </a>
                    <a class="inv-category-tab" href="/buyer-requests">
                        <i class="bi bi-inbox" aria-hidden="true"></i><span>Buyer Requests</span>
                    </a>
                    <a class="inv-category-tab" href="/negotiation-conversations">
                        <i class="bi bi-chat-square-text" aria-hidden="true"></i><span>Negotiations</span>
                    </a>
                    <a class="inv-category-tab" href="/exchange/trades">
                        <i class="bi bi-currency-exchange" aria-hidden="true"></i><span>My Sales</span>
                    </a>
                    <a class="inv-category-tab" href="/orders">
                        <i class="bi bi-truck" aria-hidden="true"></i><span>Orders &amp; Shipments</span>
                    </a>
                </div>

                <div class="inv-category-actions">
                    <el-button class="inv-action-button">
                        <i class="bi bi-bar-chart-line" aria-hidden="true"></i><span>Explore Exchange</span>
                    </el-button>
                </div>
            </nav>

            <section class="inv-stats" aria-label="Core business KPIs">
                <article
                    v-for="kpi in kpis"
                    :key="kpi.label"
                    class="inv-card inv-stat"
                    :class="{ 'inv-stat--highlight': kpi.highlight }"
                >
                    <div class="inv-stat__top">
                        <Link :href="kpi.href" class="inv-stat__label inv-stat__link">{{ kpi.label }}</Link>
                        <StatIcon :icon="kpi.icon" />
                    </div>
                    <strong class="inv-stat__value">{{ kpi.value }} <small>{{ kpi.unit }}</small></strong>
                    <div class="inv-stat__meta">
                        <span>{{ kpi.meta }}</span>
                        <el-tag :type="tagType(kpi.deltaTone)" size="small" effect="plain" round>{{ kpi.delta }}</el-tag>
                    </div>
                </article>
            </section>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__left inv-records" aria-label="Notifications">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>Notifications</h2>
                        </div>
                        <span class="inv-chip inv-chip--fixed">{{ notificationItems.length }} recent</span>
                    </div>
                    <div class="inv-notification-list">
                        <article v-for="item in notificationItems" :key="item.id" class="inv-notification-row" :class="{ 'is-unread': item.unread }">
                            <span class="inv-notification-icon"><i class="bi" :class="item.icon" aria-hidden="true"></i></span>
                            <div class="inv-notification-copy">
                                <strong>{{ item.title }}</strong>
                                <small>{{ item.detail }}</small>
                            </div>
                            <time>{{ item.time }}</time>
                        </article>
                    </div>
                </section>

                <section class="inv-card inv-inventory-panel inv-split-grid__right" aria-label="Available orders">
                    <div class="inv-card__head inv-inventory-panel__header">
                        <div class="inv-card__head-label">
                            <i class="bi bi-receipt-cutoff inv-tone-text" aria-hidden="true"></i>
                            <span>Available Orders</span>
                        </div>
                        <span class="inv-chip inv-chip--fixed">Illustrative data</span>
                    </div>
                    <div class="inv-table-frame">
                        <el-table :data="availableOrders" row-key="id" stripe class="inv-el-table">
                            <el-table-column label="Order" min-width="155">
                                <template #header>
                                    <span class="inv-table-header"><i class="bi bi-receipt" aria-hidden="true"></i>Order</span>
                                </template>
                                <template #default="{ row }">
                                    <strong class="inv-row-primary">{{ row.reference }}</strong>
                                    <small class="inv-row-secondary">{{ row.coffee }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column prop="buyer" label="Buyer" min-width="110">
                                <template #header>
                                    <span class="inv-table-header"><i class="bi bi-building" aria-hidden="true"></i>Buyer</span>
                                </template>
                            </el-table-column>
                            <el-table-column prop="quantity" label="Quantity" min-width="82" align="right">
                                <template #header>
                                    <span class="inv-table-header"><i class="bi bi-box-seam" aria-hidden="true"></i>Quantity</span>
                                </template>
                            </el-table-column>
                            <el-table-column label="Status" min-width="82" align="center">
                                <template #header>
                                    <span class="inv-table-header"><i class="bi bi-activity" aria-hidden="true"></i>Status</span>
                                </template>
                                <template #default="{ row }">
                                    <el-tag :type="row.statusTone" effect="plain" size="small">{{ row.status }}</el-tag>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>
                    <div class="inv-inventory-mobile">
                        <article v-for="row in availableOrders" :key="row.id" class="inv-inventory-mobile__item">
                            <div class="inv-kv">
                                <strong class="inv-row-primary">{{ row.reference }}</strong>
                                <el-tag :type="row.statusTone" effect="plain" size="small">{{ row.status }}</el-tag>
                            </div>
                            <small class="inv-row-secondary">{{ row.coffee }}</small>
                            <div class="inv-inventory-mobile__quantities">
                                <span><small>Buyer</small><strong>{{ row.buyer }}</strong></span>
                                <span><small>Quantity</small><strong>{{ row.quantity }}</strong></span>
                            </div>
                        </article>
                    </div>
                </section>
            </div>

            <section class="inv-records inv-card" aria-label="Inventory">
                <div class="inv-record-toolbar">
                    <div class="inv-record-heading">
                        <h2>Inventory</h2>
                        <p>Direct physical inventory verified in licenced dry mills with lab certificates and polygon traceability</p>
                    </div>
                    <div class="inv-inventory-shortcuts" role="group" aria-label="Inventory sections">
                        <a class="inv-inventory-shortcut" href="/inventory/farm-collections">
                            <i class="bi bi-basket2" aria-hidden="true"></i><span>Collection</span>
                        </a>
                        <a class="inv-inventory-shortcut" href="/batch">
                            <i class="bi bi-boxes" aria-hidden="true"></i><span>Batches</span>
                        </a>
                        <a class="inv-inventory-shortcut" href="/lot">
                            <i class="bi bi-box-seam" aria-hidden="true"></i><span>Lots</span>
                        </a>
                    </div>
                </div>

                <div class="inv-table-frame">
                    <el-table :data="pagedLots" row-key="id" stripe class="inv-el-table">
                        <el-table-column label="Lot" min-width="145">
                            <template #header>
                                <span class="inv-table-header"><i class="bi bi-upc-scan" aria-hidden="true"></i>Lot</span>
                            </template>
                            <template #default="{ row }">
                                <strong class="inv-mono inv-tone-text">{{ row.code }}</strong>
                                <small class="inv-row-secondary">{{ row.grade }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Origin" min-width="150">
                            <template #header>
                                <span class="inv-table-header"><i class="bi bi-geo-alt" aria-hidden="true"></i>Origin</span>
                            </template>
                            <template #default="{ row }">
                                <strong class="inv-row-primary">{{ row.producer }}</strong>
                                <small class="inv-row-secondary">{{ row.originMeta }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Volume" min-width="90" align="right">
                            <template #header>
                                <span class="inv-table-header"><i class="bi bi-boxes" aria-hidden="true"></i>Volume</span>
                            </template>
                            <template #default="{ row }">
                                <span class="inv-mono inv-strong">{{ row.volume }}</span>
                                <small class="inv-row-secondary">{{ row.fcl }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Price" min-width="100" align="right">
                            <template #header>
                                <span class="inv-table-header"><i class="bi bi-currency-dollar" aria-hidden="true"></i>Price</span>
                            </template>
                            <template #default="{ row }">
                                <strong class="inv-mono inv-tone-text">{{ row.pricePerKg }} <small>/kg</small></strong>
                                <small class="inv-row-secondary">{{ row.totalValue }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Quality" min-width="180">
                            <template #header>
                                <span class="inv-table-header"><i class="bi bi-patch-check" aria-hidden="true"></i>Quality</span>
                            </template>
                            <template #default="{ row }">
                                <div class="inv-tag-row">
                                    <span v-for="b in row.badges" :key="b" class="inv-chip inv-chip--tone">{{ b }}</span>
                                </div>
                                <small class="inv-row-secondary">{{ row.qualityNote }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Delivery" min-width="120">
                            <template #header>
                                <span class="inv-table-header"><i class="bi bi-truck" aria-hidden="true"></i>Delivery</span>
                            </template>
                            <template #default="{ row }">
                                <strong class="inv-row-primary">{{ row.term }}</strong>
                                <small class="inv-row-secondary">{{ row.dispatchNote }}</small>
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
                <section class="inv-card inv-split-grid__left" aria-label="Coffee intelligence">
                    <div class="inv-card__head">
                        <div class="inv-card__title-plain"><i class="bi bi-graph-up-arrow inv-tone-text" aria-hidden="true"></i> Coffee Intelligence</div>
                        <span class="inv-chip inv-chip--fixed">Illustrative data</span>
                    </div>
                    <p class="inv-subtitle">Sample price and demand signals by coffee type and origin. These are not live market quotes.</p>

                    <div class="inv-audit-list inv-audit-list--flat">
                        <div v-for="trend in coffeeTrends" :key="trend.id" class="inv-audit-row">
                            <div class="inv-audit-row__left">
                                <span class="inv-stat__icon"><i class="bi bi-cup-hot" aria-hidden="true"></i></span>
                                <div>
                                    <strong class="inv-strong">{{ trend.coffee }}</strong>
                                    <small class="inv-row-secondary">{{ trend.origin }} · {{ trend.signal }}</small>
                                </div>
                            </div>
                            <div class="inv-audit-row__right">
                                <div class="inv-trend-value">
                                    <strong class="inv-mono">{{ trend.price }}</strong>
                                    <small :class="trend.tone === 'success' ? 'inv-tone-text' : 'inv-muted'"><i class="bi" :class="trend.icon" aria-hidden="true"></i> {{ trend.movement }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="inv-card inv-split-grid__right inv-records" aria-label="Active commercial trades">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>Active Commercial Trades</h2>
                            <p>Buyer orders currently moving through dispatch and shipping</p>
                        </div>
                        <span class="inv-chip inv-chip--fixed">{{ activeTrades.length }} in transit</span>
                    </div>

                    <div class="inv-table-frame">
                        <el-table :data="activeTrades" row-key="id" stripe class="inv-el-table">
                            <el-table-column label="Trade" min-width="155">
                                <template #header>
                                    <span class="inv-table-header"><i class="bi bi-receipt" aria-hidden="true"></i>Trade</span>
                                </template>
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-tone-text">{{ row.code }}</strong>
                                    <small class="inv-row-secondary">{{ row.coffee }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Buyer" min-width="125">
                                <template #header>
                                    <span class="inv-table-header"><i class="bi bi-building" aria-hidden="true"></i>Buyer</span>
                                </template>
                                <template #default="{ row }">
                                    <strong class="inv-row-primary">{{ row.buyer }}</strong>
                                    <small class="inv-row-secondary">{{ row.volume }} ordered</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Shipment" min-width="190">
                                <template #header>
                                    <span class="inv-table-header"><i class="bi bi-truck" aria-hidden="true"></i>Shipment</span>
                                </template>
                                <template #default="{ row }">
                                    <el-tag :type="row.statusTone" effect="plain" size="small">{{ row.status }}</el-tag>
                                    <small class="inv-row-secondary">{{ row.route }}</small>
                                    <small class="inv-row-secondary">{{ row.milestone }}</small>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div class="inv-trade-mobile">
                        <article v-for="trade in activeTrades" :key="trade.id" class="inv-trade-mobile__item">
                            <div class="inv-kv">
                                <strong class="inv-mono inv-tone-text">{{ trade.code }}</strong>
                                <el-tag :type="trade.statusTone" effect="plain" size="small">{{ trade.status }}</el-tag>
                            </div>
                            <small class="inv-row-secondary">{{ trade.coffee }}</small>
                            <div class="inv-trade-mobile__details">
                                <span><small>Buyer</small><strong>{{ trade.buyer }}</strong></span>
                                <span><small>Volume</small><strong>{{ trade.volume }}</strong></span>
                                <span><small>Route</small><strong>{{ trade.route }}</strong></span>
                                <span><small>Update</small><strong>{{ trade.milestone }}</strong></span>
                            </div>
                        </article>
                    </div>

                    <div class="inv-compliance-strip">
                        <span>Total volume moving: <strong class="inv-mono">60 MT</strong></span>
                    </div>
                </section>
            </div>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__right" aria-label="Shipping lane intelligence">
                    <div class="inv-card__head">
                        <div class="inv-card__head-label">
                            <i class="bi bi-signpost-split inv-tone-text" aria-hidden="true"></i>
                            <span>Shipping Lane Intelligence</span>
                        </div>
                        <el-tag type="info" effect="plain" round>Sample signals</el-tag>
                    </div>
                    <p class="inv-subtitle">Illustrative port and route conditions to help compare dispatch options; not live logistics data.</p>

                    <div class="inv-audit-list inv-audit-list--flat">
                        <div v-for="lane in shippingLaneInsights" :key="lane.id" class="inv-audit-row">
                            <div class="inv-audit-row__left">
                                <span class="inv-stat__icon"><i class="bi" :class="lane.icon" aria-hidden="true"></i></span>
                                <div>
                                    <strong class="inv-strong">{{ lane.route }}</strong>
                                    <small class="inv-row-secondary">{{ lane.port }} · {{ lane.condition }}</small>
                                </div>
                            </div>
                            <div class="inv-lane-decision">
                                <el-tag :type="lane.tone" effect="plain" size="small">{{ lane.impact }}</el-tag>
                                <small>{{ lane.recommendation }}</small>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="inv-card inv-split-grid__left" aria-label="Weather forecast">
                    <div class="inv-card__head">
                        <div class="inv-card__head-label">
                            <i class="bi bi-cloud-sun inv-tone-text--secondary" aria-hidden="true"></i>
                            <span>Weather Forecast</span>
                        </div>
                        <span class="inv-chip inv-chip--fixed">Sample forecast</span>
                    </div>
                    <p class="inv-subtitle">Illustrative conditions for coffee-growing regions; not a live forecast.</p>

                    <div class="inv-weather-list">
                        <article v-for="forecast in weatherForecasts" :key="forecast.id" class="inv-weather-row">
                            <span class="inv-weather-icon"><i class="bi" :class="forecast.icon" aria-hidden="true"></i></span>
                            <div class="inv-weather-location">
                                <strong>{{ forecast.region }}</strong>
                                <small>{{ forecast.condition }} · {{ forecast.note }}</small>
                            </div>
                            <div class="inv-weather-values">
                                <strong>{{ forecast.temperature }}</strong>
                                <small><i class="bi bi-droplet" aria-hidden="true"></i> {{ forecast.rainfall }}</small>
                            </div>
                        </article>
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
.inv-category-tab { display: inline-flex; min-height: 38px; align-items: center; gap: 7px; padding: 7px 10px; border: 1px solid transparent; border-radius: 7px; background: transparent; color: var(--dp-on-surface-variant); font: 700 .78125rem/1.2 var(--dp-font-sans); cursor: pointer; text-decoration: none; white-space: nowrap; }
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
.inv-inventory-panel { gap: 0; overflow: hidden; padding: 0; }
.inv-inventory-panel__header { padding: 14px; border-bottom: 1px solid var(--dp-outline-variant); }
.inv-card__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.inv-card__head-label { display: flex; align-items: center; gap: 8px; font-size: .75rem; font-weight: 800; text-transform: uppercase; color: var(--dp-on-surface); }
.inv-card__title-plain { font-size: .875rem; font-weight: 750; color: var(--dp-on-surface); }

.inv-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin: 0; }
.inv-stat { min-width: 0; padding: 10px 12px; gap: 0; }
.inv-stat__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.inv-stat__label { color: var(--dp-on-surface-variant); font-size: .8125rem; font-weight: 650; }
.inv-stat__link { text-decoration: none; }
.inv-stat__link:hover { color: var(--dp-primary); text-decoration: underline; }
.inv-stat__link:focus-visible { border-radius: 3px; outline: 2px solid var(--dp-primary); outline-offset: 2px; }
.inv-stat__value { display: block; margin-top: 5px; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.5rem; line-height: 1.1; font-weight: 800; letter-spacing: -.03em; }
.inv-stat__value small { color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 600; }
.inv-stat__meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 6px; color: var(--dp-on-surface-variant); font-size: .75rem; }
.inv-stat__icon { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 14px; }
.inv-split-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; }
.inv-split-grid__left { grid-column: span 5; }
.inv-split-grid__right { grid-column: span 7; }

.inv-kv { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: .8125rem; }
.inv-compliance-strip { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; border-top: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); font-size: .75rem; flex-wrap: wrap; }

.inv-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; border-radius: 4px; font-size: .6875rem; font-family: var(--dp-font-mono); font-weight: 700; background: var(--dp-surface-container); color: var(--dp-on-surface); white-space: nowrap; }
.inv-chip--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.inv-chip--tone { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.inv-chip--interactive { cursor: pointer; border: 1px solid var(--card-border); }
.inv-chip--interactive:hover { border-color: var(--dp-primary); color: var(--dp-primary); }
.inv-tag-row { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; }

.inv-records { padding: 0; gap: 0; overflow: hidden; }
.inv-record-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 12px; border-bottom: 1px solid var(--dp-outline-variant); flex-wrap: wrap; }
.inv-notification-list { display: flex; flex-direction: column; }
.inv-notification-row { display: flex; align-items: center; gap: 10px; min-width: 0; padding: 12px; border-bottom: 1px solid var(--dp-outline-variant); }
.inv-notification-row:last-child { border-bottom: 0; }
.inv-notification-row.is-unread { background: var(--dp-surface-container-low); }
.inv-notification-icon { display: grid; width: 32px; height: 32px; flex: 0 0 32px; place-items: center; border-radius: 7px; background: var(--dp-surface-container); color: var(--dp-primary); }
.inv-notification-copy { display: flex; flex: 1; flex-direction: column; gap: 3px; min-width: 0; }
.inv-notification-copy strong { color: var(--dp-on-surface); font-size: .8125rem; }
.inv-notification-copy small { color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.4; }
.inv-notification-row time { flex: 0 0 auto; color: var(--dp-on-surface-variant); font-size: .6875rem; white-space: nowrap; }
.inv-lane-decision { display: flex; max-width: 195px; flex-direction: column; align-items: flex-end; gap: 4px; }
.inv-lane-decision small { color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.35; text-align: right; }
.inv-inventory-shortcuts { display: inline-flex; align-items: center; gap: 6px; }
.inv-inventory-shortcut { display: inline-flex; min-height: 34px; align-items: center; justify-content: center; gap: 6px; padding: 0 10px; border: 1px solid var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-size: .75rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
.inv-inventory-shortcut:hover { border-color: var(--dp-primary); background: var(--dp-surface-container-low); color: var(--dp-primary); }
.inv-record-heading h2 { margin: 0; font-size: 1rem; font-weight: 750; color: var(--dp-on-surface); }
.inv-record-heading p { margin: 3px 0 0; font-size: .8125rem; color: var(--dp-on-surface-variant); }
.inv-record-heading-title { margin: 0; font-size: 1.05rem; font-weight: 800; color: var(--dp-on-surface); }
.inv-inventory-filter-form { grid-template-columns: minmax(0, 1fr) max-content max-content; }

.inv-table-frame { width: 100%; overflow: hidden; background: var(--dp-surface-container-lowest); }
.inv-table-header { display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }
.inv-table-header i { color: var(--dp-on-surface-variant); font-size: 12px; }
.inv-inventory-mobile { display: none; }
.inv-inventory-mobile__item { padding: 10px 12px; border-top: 1px solid var(--dp-outline-variant); }
.inv-inventory-mobile__quantities { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-top: 8px; }
.inv-inventory-mobile__quantities > span { display: flex; flex-direction: column; gap: 2px; }
.inv-inventory-mobile__quantities small { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.inv-inventory-mobile__quantities strong { color: var(--dp-on-surface); font-size: .75rem; }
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
.inv-trend-value { display: flex; flex-direction: column; align-items: flex-end; gap: 3px; }
.inv-trend-value strong { color: var(--dp-on-surface); font-size: .75rem; }
.inv-trend-value small { font-size: .6875rem; font-weight: 700; white-space: nowrap; }
.inv-custody-node__badge { display: grid; width: 30px; height: 30px; place-items: center; border-radius: 999px; background: var(--dp-primary); color: var(--dp-on-primary); font-size: 12px; font-weight: 800; flex: 0 0 30px; }
.inv-weather-list { display: flex; flex-direction: column; }
.inv-weather-row { display: flex; align-items: center; gap: 9px; padding: 9px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.inv-weather-row:last-child { border-bottom: 0; }
.inv-weather-icon { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); }
.inv-weather-location { display: flex; flex: 1; min-width: 0; flex-direction: column; gap: 2px; }
.inv-weather-location strong { color: var(--dp-on-surface); font-size: .75rem; }
.inv-weather-location small { color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.35; }
.inv-weather-values { display: flex; flex: 0 0 auto; flex-direction: column; align-items: flex-end; gap: 2px; }
.inv-weather-values strong { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .75rem; }
.inv-weather-values small { color: var(--dp-on-surface-variant); font-size: .6875rem; white-space: nowrap; }
.inv-weather-values i { color: var(--dp-primary); }

.inv-table-pagination { display: flex; align-items: center; justify-content: space-between; gap: 14px; min-height: 48px; padding: 9px 12px; border-top: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-lowest); }
.inv-table-result-count { color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 550; }

.inv-mobile-records { display: none; }
.inv-mobile-record { display: flex; flex-direction: column; gap: 9px; padding: 11px; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-lowest); }
.inv-mobile-record__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.inv-mobile-record__head strong { display: block; color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 12px; }
.inv-mobile-record__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
.inv-mobile-record__grid > div { display: flex; flex-direction: column; gap: 3px; padding: 8px; border: 1px solid var(--card-border); border-radius: 6px; }
.inv-mobile-record__grid small { color: var(--dp-on-surface-variant); font-size: .6875rem; text-transform: uppercase; }
.inv-trade-mobile { display: none; }
.inv-trade-mobile__item { display: flex; flex-direction: column; gap: 5px; padding: 11px 12px; border-bottom: 1px solid var(--dp-outline-variant); }
.inv-trade-mobile__item:last-child { border-bottom: 0; }
.inv-trade-mobile__details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 7px 10px; margin-top: 4px; }
.inv-trade-mobile__details > span { display: flex; min-width: 0; flex-direction: column; gap: 2px; }
.inv-trade-mobile__details small { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.inv-trade-mobile__details strong { color: var(--dp-on-surface); font-size: .75rem; }


@media (max-width: 1100px) {
    .inv-stats, .inv-tab-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 960px) {
    .inv-split-grid__left, .inv-split-grid__right { grid-column: span 12; }
}
@media (max-width: 900px) {
    .inv-table-frame { display: none; }
    .inv-inventory-mobile { display: block; }
    .inv-trade-mobile { display: flex; flex-direction: column; }
    .inv-mobile-records { display: grid; gap: 8px; padding: 10px; background: var(--dp-surface-container-low); }
}
@media (max-width: 640px) {
    .inv-stats, .inv-tab-summary { grid-template-columns: 1fr; }
}
</style>
