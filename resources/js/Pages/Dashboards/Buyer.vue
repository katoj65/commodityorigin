<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    myLots: { type: Array, default: () => [] },
    recommendedOffers: { type: Array, default: () => [] },
    inventoryActive: { type: Boolean, default: false },
    dataRefreshedAt: { type: String, default: null },
    coffeeDiscovery: {
        type: Object,
        default: () => ({ data: [], current_page: 1, per_page: 10, total: 0, last_page: 1 }),
    },
    summaryStats: {
        type: Object,
        default: () => ({
            sourcingRequests: 0,
            quotationsReceived: 0,
            activePurchases: 0,
            marketCoffeeLots: 0,
        }),
    },
});

const corridor = ref({
    badge: 'Uganda → Mombasa',
    greeting: 'Buyer Workspace',
    subtitle: 'Discover coffee, review seller quotations, manage purchase requests, and track your active trades in one place.',
});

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

const exportLots = computed(() => props.coffeeDiscovery?.data ?? []);
const lotPage = computed(() => Number(props.coffeeDiscovery?.current_page ?? 1));
const lotPageSize = computed(() => Number(props.coffeeDiscovery?.per_page ?? 10));
const lotTotal = computed(() => Number(props.coffeeDiscovery?.total ?? exportLots.value.length));
const visibleExportLots = computed(() => exportLots.value);

function changeCoffeeDiscoveryPage(page) {
    if (page < 1 || page > Number(props.coffeeDiscovery?.last_page ?? 1) || page === lotPage.value) return;

    router.get(route('dashboard'), { page }, { preserveScroll: true, preserveState: true });
}

function formatListingPrice(listing) {
    const amount = listing.pricing_type === 'auction' && listing.highest_bid !== null
        ? listing.highest_bid
        : listing.price_per_unit;

    return formatPrice(amount, listing.currency || 'USD', listing.unit || 'kg');
}

function formatListingQuantity(listing) {
    return `${Number(listing.quantity || 0).toLocaleString(undefined, { maximumFractionDigits: 2 })} ${listing.unit || 'kg'}`;
}

const buyerCoffeeLots = computed(() => props.myLots ?? []);
const buyerCoffeeSummary = computed(() => ({
    total: buyerCoffeeLots.value.length,
    listingReady: buyerCoffeeLots.value.filter((lot) => lot.status === 'listing_ready').length,
    otherStatuses: buyerCoffeeLots.value.filter((lot) => lot.status !== 'listing_ready').length,
}));

function lotStatusLabel(status) {
    if (!status) return 'Status not recorded';
    if (status === 'listing_ready') return 'Listing ready';
    return String(status).replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function lotQuantity(lot) {
    if (lot.net_weight_kg !== null && lot.net_weight_kg !== undefined) {
        return `${Number(lot.net_weight_kg).toLocaleString(undefined, { maximumFractionDigits: 2 })} kg`;
    }
    if (lot.quantity_bags !== null && lot.quantity_bags !== undefined) {
        return `${Number(lot.quantity_bags).toLocaleString()} bags`;
    }
    return 'Not recorded';
}

const shipmentTracking = ref([
    { id: 1, reference: 'SHIP-2026-0089', coffee: '20 MT Fine Robusta Screen 18', route: 'Mukono → Mombasa', status: 'In transit', tone: 'info', checkpoint: 'Nairobi transit hub', updated: '2 hours ago', eta: '24 Dec', progress: 68 },
    { id: 2, reference: 'SHIP-2026-0084', coffee: '15 MT Bugisu Arabica AA', route: 'Mbale → Mombasa', status: 'At port', tone: 'warning', checkpoint: 'Customs clearance', updated: 'Yesterday', eta: '23 Dec', progress: 86 },
    { id: 3, reference: 'SHIP-2026-0078', coffee: '12 MT Nyamasheke Arabica A', route: 'Kigali → Kampala', status: 'Ready to collect', tone: 'success', checkpoint: 'Kampala warehouse', updated: '18 Dec', eta: 'Ready now', progress: 100 },
]);
const shipmentSummary = computed(() => ({
    total: shipmentTracking.value.length,
    moving: shipmentTracking.value.filter((shipment) => shipment.progress < 100).length,
    ready: shipmentTracking.value.filter((shipment) => shipment.progress >= 100).length,
}));

const paymentUpdates = ref([
    { id: 1, purchaseRef: 'PUR-2026-0089', coffee: 'Fine Robusta Screen 18 · 20 MT', amount: 'USD 25,200', status: 'Action needed', tone: 'warning', detail: 'Deposit due 22 Dec', nextStep: 'Submit the deposit to keep the purchase on schedule.' },
    { id: 2, purchaseRef: 'PUR-2026-0084', coffee: 'Bugisu Arabica AA · 15 MT', amount: 'USD 76,500', status: 'Pending', tone: 'info', detail: 'Transfer submitted · confirmation pending', nextStep: 'Wait for confirmation; check again if it is delayed.' },
    { id: 3, purchaseRef: 'PUR-2026-0071', coffee: 'Robusta Screen 15 · 10 MT', amount: 'USD 42,000', status: 'Complete', tone: 'success', detail: 'Payment recorded 18 Dec', nextStep: 'Payment is complete. Receipt is available.' },
]);
const marketIntelligence = {
    availableListings: 86,
    priceBenchmarks: [
        { type: 'Robusta', currency: 'USD', unit: 'kg', average: 4.2, low: 3.95, high: 4.5, listings: 42 },
        { type: 'Arabica', currency: 'USD', unit: 'kg', average: 5.1, low: 4.8, high: 5.45, listings: 18 },
    ],
    weather: {
        region: 'Central Uganda',
        period: 'Next 7 days · sample outlook',
        outlook: 'Intermittent rainfall',
        temperature: '24–29°C',
    },
    news: [
        { id: 1, category: 'Supply', title: 'Sample: Regional coffee availability update', excerpt: 'Review origin, grade and delivery timelines when comparing new offers.', source: 'Illustrative market desk', publishedAt: '2026-12-19T09:00:00+03:00' },
        { id: 2, category: 'Logistics', title: 'Sample: Export corridor planning note', excerpt: 'Allow time to confirm dispatch windows and destination requirements.', source: 'Illustrative market desk', publishedAt: '2026-12-18T14:30:00+03:00' },
    ],
};

const activityNotifications = ref([
    { title: '3 quotations received', detail: '40 MT Bugisu Arabica request', reference: 'BRQ-2026-0042', time: 'Due today', state: 'Review', tone: 'warning', icon: 'bi-chat-square-text' },
    { title: 'Confirm delivery date', detail: '20 MT Robusta to Mombasa', reference: 'CEX-2026-0089', time: '2 hours ago', state: 'Action needed', tone: 'danger', icon: 'bi-truck' },
    { title: 'Agreement awaiting seller', detail: 'Your signature is complete', reference: 'BRQ-2026-0038', time: 'Yesterday', state: 'In progress', tone: 'info', icon: 'bi-file-earmark-check' },
    { title: 'Shipment in transit', detail: '15 MT Arabica · export clearance', reference: 'CEX-2026-0084', time: '4 hours ago', state: 'In progress', tone: 'info', icon: 'bi-box-seam' },
    { title: 'Purchase request published', detail: '25 MT Robusta · open for offers', reference: 'BRQ-2026-0035', time: '18 Dec', state: 'Done', tone: 'success', icon: 'bi-megaphone' },
    { title: 'Coffee delivery received', detail: '10 MT order delivered', reference: 'CEX-2026-0078', time: '16 Dec', state: 'Done', tone: 'success', icon: 'bi-check2-circle' },
]);

const attentionNotificationCount = computed(() => activityNotifications.value.filter((item) => item.tone === 'warning' || item.tone === 'danger').length);

const tabSummaryStats = computed(() => [
    { label: 'Sourcing requests', value: props.summaryStats.sourcingRequests, detail: 'Purchase requests you created', icon: 'bi-clipboard-check' },
    { label: 'Quotations received', value: props.summaryStats.quotationsReceived, detail: 'Active seller quotations', icon: 'bi-inbox' },
    { label: 'Active purchases', value: props.summaryStats.activePurchases, detail: 'Purchases in progress', icon: 'bi-bag-check' },
    { label: 'Live coffee listings', value: props.summaryStats.marketCoffeeLots, detail: 'Public listings from the Markets table', icon: 'bi-cup-hot' },
]);

function tagType(tone) {
    if (tone === 'success' || tone === 'primary') return 'success';
    if (tone === 'warning' || tone === 'secondary') return 'warning';
    if (tone === 'danger') return 'danger';
    return 'info';
}

function formatPrice(value, currency, unit) {
    const amount = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value));
    return `${currency} ${amount}/${unit}`;
}

function formatNewsDate(value) {
    if (!value) return 'Date unavailable';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Date unavailable' : new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }).format(date);
}

function formatDashboardRefreshTime(value) {
    if (!value) return 'Time unavailable';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Time unavailable';

    return `${new Intl.DateTimeFormat('en-GB', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Africa/Kampala',
    }).format(date)} EAT`;
}
</script>

<template>
    <MainLayout title="Buyer Workspace">
        <div class="inv-page">
            <header class="inv-hero">
                <div class="inv-hero__top">
                    <div class="inv-hero__text">
                        <p class="inv-eyebrow">Coffee Sourcing &amp; Transactions</p>
                        <div class="inv-title-row">
                            <h1 class="dp-display-md inv-title">{{ corridor.greeting }}</h1>
                            <el-tag type="success" effect="dark" round>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i> {{ corridor.badge }}
                            </el-tag>
                            <span class="inv-chip inv-chip--tone">Market data updated: {{ formatDashboardRefreshTime(props.dataRefreshedAt) }}</span>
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

            <nav class="inv-category-nav" aria-label="Buyer navigation">
                <div class="inv-category-tabs" role="group">
                    <a href="#needs-attention" class="inv-category-tab" :class="{ 'is-active': route().current('dashboard') }">
                        <i class="bi bi-bell" aria-hidden="true"></i><span>Notifications</span>
                        <span class="inv-tab-count">{{ attentionNotificationCount }}</span>
                    </a>
                    <Link :href="route('inventory.index')" class="inv-category-tab" :class="{ 'is-active': route().current('inventory.*') }">
                        <i class="bi bi-boxes" aria-hidden="true"></i><span>Inventory</span>
                    </Link>
                    <Link :href="route('seller.sell-coffee')" class="inv-category-tab" :class="{ 'is-active': route().current('seller.sell-coffee') }">
                        <i class="bi bi-shop" aria-hidden="true"></i><span>Sell</span>
                    </Link>
                    <Link :href="route('market.index')" class="inv-category-tab" :class="{ 'is-active': route().current('market.*') }">
                        <i class="bi bi-bag-check" aria-hidden="true"></i><span>Buy</span>
                    </Link>
                    <Link :href="route('buyer-requests.index')" class="inv-category-tab" :class="{ 'is-active': route().current('buyer-requests.*') }">
                        <i class="bi bi-clipboard-check" aria-hidden="true"></i><span>Requests</span>
                    </Link>
                    <Link :href="route('exchange.index')" class="inv-category-tab" :class="{ 'is-active': route().current('exchange.*') }">
                        <i class="bi bi-arrow-left-right" aria-hidden="true"></i><span>Exchange</span>
                    </Link>
                    <Link :href="route('auction.index')" class="inv-category-tab" :class="{ 'is-active': route().current('auction.*') }">
                        <i class="bi bi-hammer" aria-hidden="true"></i><span>Auction</span>
                    </Link>
                    <Link :href="route('logistics.consignment-tracker')" class="inv-category-tab" :class="{ 'is-active': route().current('logistics.consignment-tracker') }">
                        <i class="bi bi-truck" aria-hidden="true"></i><span>Track</span>
                    </Link>
                    <Link :href="route('market-intelligence.index')" class="inv-category-tab" :class="{ 'is-active': route().current('market-intelligence.index') }">
                        <i class="bi bi-lightbulb" aria-hidden="true"></i><span>Intel</span>
                    </Link>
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
                <section id="needs-attention" class="inv-card inv-activity-board" aria-label="Buyer activity notifications">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2><i class="bi bi-bell" aria-hidden="true"></i> Notifications</h2>
                        </div>
                        <div class="inv-notification-summary">
                            <span class="inv-notification-summary__count">
                                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ attentionNotificationCount }} pending
                            </span>
                            <el-tag type="info" effect="plain" round>Sample data</el-tag>
                        </div>
                    </div>

                    <div class="inv-notification-list">
                        <article
                            v-for="item in activityNotifications"
                            :key="item.reference"
                            class="inv-notification"
                            :class="{ 'is-action-needed': item.tone === 'warning' || item.tone === 'danger' }"
                        >
                            <span class="inv-notification__icon" :class="`is-${item.tone}`" aria-hidden="true">
                                <i class="bi" :class="item.icon"></i>
                            </span>
                            <div class="inv-notification__content">
                                <div class="inv-notification__title-row">
                                    <strong>{{ item.title }}</strong>
                                    <el-tag :type="tagType(item.tone)" size="small" effect="plain" round>{{ item.state }}</el-tag>
                                </div>
                                <p>{{ item.detail }}</p>
                                <div class="inv-notification__meta">
                                    <span class="inv-mono">{{ item.reference }}</span>
                                    <span><i class="bi bi-clock" aria-hidden="true"></i>{{ item.time }}</span>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                <section class="inv-card inv-split-grid__right inv-discovered-lots" aria-label="Coffee discovery">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2><i class="bi bi-box-seam" aria-hidden="true"></i> Coffee Discovery</h2>
                        </div>
                        <span class="inv-chip inv-chip--fixed">{{ lotTotal }} live listings</span>
                    </div>

                    <div v-if="visibleExportLots.length" class="inv-discovered-lots__table">
                        <el-table :data="visibleExportLots" row-key="id" class="inv-el-table inv-el-table--compact" fit table-layout="fixed">
                            <el-table-column label="Coffee &amp; grade" min-width="160" show-overflow-tooltip>
                                <template #header>
                                    <span class="inv-discovered-lots__column-label"><i class="bi bi-cup-hot" aria-hidden="true"></i>Coffee &amp; grade</span>
                                </template>
                                <template #default="{ row }">
                                    <Link :href="route('inspection.listing', row.id)" class="inv-discovered-lots__lot-link">
                                        <strong class="inv-mono inv-tone-text">{{ row.lot_code || row.name || `Listing #${row.id}` }}</strong>
                                        <small class="inv-row-secondary">{{ row.grade || row.type || 'Grade not listed' }}</small>
                                    </Link>
                                </template>
                            </el-table-column>
                            <el-table-column label="Origin" min-width="145" show-overflow-tooltip>
                                <template #header>
                                    <span class="inv-discovered-lots__column-label"><i class="bi bi-geo-alt" aria-hidden="true"></i>Origin</span>
                                </template>
                                <template #default="{ row }">
                                    <strong class="inv-row-primary">{{ row.origin || 'Origin not provided' }}</strong>
                                    <small class="inv-row-secondary">{{ row.region || 'Region not provided' }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Quantity" min-width="110" align="right">
                                <template #header>
                                    <span class="inv-discovered-lots__column-label"><i class="bi bi-box-seam" aria-hidden="true"></i>Quantity</span>
                                </template>
                                <template #default="{ row }"><span class="inv-mono inv-strong">{{ formatListingQuantity(row) }}</span></template>
                            </el-table-column>
                            <el-table-column label="Price" min-width="110" align="right">
                                <template #header>
                                    <span class="inv-discovered-lots__column-label"><i class="bi bi-currency-dollar" aria-hidden="true"></i>Price</span>
                                </template>
                                <template #default="{ row }"><strong class="inv-mono inv-tone-text">{{ formatListingPrice(row) }}</strong></template>
                            </el-table-column>
                            <el-table-column label="Actions" width="72" align="right">
                                <template #header>
                                    <span class="inv-discovered-lots__column-label"><i class="bi bi-three-dots" aria-hidden="true"></i>Actions</span>
                                </template>
                                <template #default="{ row }">
                                    <div class="inv-discovered-lots__actions">
                                        <Link v-if="row.can_buy" :href="route('buy.listing', row.id)" class="inv-discovered-lots__buy"><i class="bi bi-cart" aria-hidden="true"></i> Buy</Link>
                                        <span v-else class="inv-discovered-lots__unavailable" :title="row.unavailable_reason || 'This listing is unavailable for purchase.'">Unavailable</span>
                                    </div>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div v-if="visibleExportLots.length" class="inv-discovered-lots__mobile">
                        <article v-for="row in visibleExportLots" :key="row.id" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <Link :href="route('inspection.listing', row.id)" class="inv-discovered-lots__lot-link">
                                    <strong>{{ row.lot_code || row.name || `Listing #${row.id}` }}</strong>
                                    <small>{{ [row.grade, row.type, row.process].filter(Boolean).join(' · ') || 'Coffee details not provided' }}</small>
                                </Link>
                                <span class="inv-chip inv-chip--fixed">{{ formatListingPrice(row) }}</span>
                            </div>
                            <div class="inv-discovered-lots__mobile-meta">
                                <span><small>Quantity</small><strong>{{ formatListingQuantity(row) }}</strong></span>
                                <span><small>Origin</small><strong>{{ [row.origin, row.region].filter(Boolean).join(' · ') || 'Not provided' }}</strong></span>
                            </div>
                            <div class="inv-discovered-lots__actions">
                                <Link v-if="row.can_buy" :href="route('buy.listing', row.id)" class="inv-discovered-lots__buy"><i class="bi bi-cart" aria-hidden="true"></i> Buy</Link>
                                <span v-else class="inv-discovered-lots__unavailable" :title="row.unavailable_reason || 'This listing is unavailable for purchase.'">Unavailable</span>
                            </div>
                        </article>
                    </div>
                    <div v-else class="inv-discovered-lots__empty">
                        <i class="bi bi-cup-hot" aria-hidden="true"></i>
                        <span>No live coffee listings are currently available.</span>
                        <Link :href="route('market.index')">Browse the market</Link>
                    </div>

                    <div v-if="lotTotal" class="inv-discovered-lots__pagination">
                        <span>Showing {{ (lotPage - 1) * lotPageSize + 1 }}–{{ Math.min(lotPage * lotPageSize, lotTotal) }} of {{ lotTotal }} live listings</span>
                        <el-pagination
                            :current-page="lotPage"
                            :page-size="lotPageSize"
                            :total="lotTotal"
                            layout="prev, pager, next"
                            background
                            :hide-on-single-page="true"
                            @current-change="changeCoffeeDiscoveryPage"
                        />
                    </div>
                </section>
            </div>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__left inv-recommended-offers" aria-label="Recommended coffee offers">
                    <div class="inv-card__head">
                        <div class="inv-card__title-plain"><i class="bi bi-stars inv-tone-text" aria-hidden="true"></i> Recommended Coffee Offers</div>
                        <el-tag type="warning" size="small" effect="plain" round>{{ recommendedOffers.length }} pending</el-tag>
                    </div>
                    <div class="inv-recommended-offers__list">
                        <article v-for="offer in recommendedOffers" :key="offer.id" class="inv-recommended-offer">
                            <div class="inv-recommended-offer__top">
                                <div class="inv-recommended-offer__identity">
                                    <strong>{{ offer.grade }}</strong>
                                    <small>{{ offer.submitted_by }} · {{ offer.origin }}</small>
                                </div>
                                <el-tag type="warning" size="small" effect="plain" round>{{ offer.status }}</el-tag>
                            </div>
                            <div class="inv-recommended-offer__terms">
                                <span><small>Quantity</small><strong>{{ offer.quantity }}</strong></span>
                                <span><small>Offer price</small><strong class="inv-tone-text">{{ offer.price }}</strong></span>
                                <span><small>Delivery</small><strong>{{ offer.delivery }}</strong></span>
                            </div>
                            <div class="inv-recommended-offer__footer">
                                <small>{{ offer.reference }} · {{ formatNewsDate(offer.created_at) }}</small>
                                <Link :href="route('offers.show', offer.id)" class="inv-recommended-offer__view">View offer</Link>
                            </div>
                        </article>
                        <div v-if="!recommendedOffers.length" class="inv-recommended-offers__empty">
                            No pending coffee offers are available right now.
                        </div>
                    </div>

                    <Link :href="route('market.index')" class="inv-recommended-offers__browse">
                        <span>Browse coffee market</span><i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </Link>
                </section>

                <section class="inv-card inv-split-grid__right inv-records inv-purchased-coffee" aria-label="My coffee inventory">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2><i class="bi bi-cup-hot" aria-hidden="true"></i> My Coffee Inventory</h2>
                        </div>
                        <span class="inv-chip inv-chip--fixed">{{ buyerCoffeeSummary.total }} lots</span>
                    </div>

                    <div class="inv-purchased-coffee__summary" aria-label="Lot summary">
                        <div><i class="bi bi-box-seam" aria-hidden="true"></i><span><small>Total lots</small><strong>{{ buyerCoffeeSummary.total }}</strong></span></div>
                        <div><i class="bi bi-check2-circle" aria-hidden="true"></i><span><small>Listing ready</small><strong>{{ buyerCoffeeSummary.listingReady }}</strong></span></div>
                        <div><i class="bi bi-clock-history" aria-hidden="true"></i><span><small>Other statuses</small><strong>{{ buyerCoffeeSummary.otherStatuses }}</strong></span></div>
                    </div>

                    <div v-if="buyerCoffeeLots.length" class="inv-purchased-coffee__table">
                        <el-table :data="buyerCoffeeLots" row-key="id" stripe class="inv-el-table" fit table-layout="fixed">
                            <el-table-column label="Lot &amp; grade" min-width="180" show-overflow-tooltip>
                                <template #header><span class="inv-discovered-lots__column-label"><i class="bi bi-cup-hot" aria-hidden="true"></i>Lot &amp; grade</span></template>
                                <template #default="{ row }">
                                    <Link :href="route('lot.show', row.id)" class="inv-discovered-lots__lot-link">
                                        <strong class="inv-mono inv-tone-text">{{ row.lot_number || row.lot_name || `Lot #${row.id}` }}</strong>
                                        <small class="inv-row-secondary">{{ [row.grade, row.process].filter(Boolean).join(' · ') || 'Coffee details not recorded' }}</small>
                                    </Link>
                                </template>
                            </el-table-column>
                            <el-table-column label="Origin" min-width="130" show-overflow-tooltip>
                                <template #header><span class="inv-discovered-lots__column-label"><i class="bi bi-geo-alt" aria-hidden="true"></i>Origin</span></template>
                                <template #default="{ row }">
                                    <strong class="inv-row-primary">{{ row.origin || 'Origin not recorded' }}</strong>
                                    <small class="inv-row-secondary">{{ row.region || 'Region not recorded' }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Quantity" min-width="110" align="right">
                                <template #header><span class="inv-discovered-lots__column-label"><i class="bi bi-box-seam" aria-hidden="true"></i>Quantity</span></template>
                                <template #default="{ row }"><span class="inv-mono inv-strong">{{ lotQuantity(row) }}</span></template>
                            </el-table-column>
                            <el-table-column label="Status" min-width="115">
                                <template #header><span class="inv-discovered-lots__column-label"><i class="bi bi-clipboard-check" aria-hidden="true"></i>Status</span></template>
                                <template #default="{ row }"><el-tag :type="row.status === 'listing_ready' ? 'success' : 'info'" size="small" effect="plain" round>{{ lotStatusLabel(row.status) }}</el-tag></template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div v-else class="inv-coffee-inventory-empty">
                        <i class="bi" :class="props.inventoryActive ? 'bi-box-seam' : 'bi-box-arrow-in-right'" aria-hidden="true"></i>
                        <div>
                            <strong>{{ props.inventoryActive ? 'No lots recorded yet' : 'Activate your inventory to get started' }}</strong>
                            <p>{{ props.inventoryActive ? 'Your lots will appear here after you add them to Inventory.' : 'Open Inventory to start activation. Your activation code will be shown there.' }}</p>
                        </div>
                        <Link :href="route('inventory.index', props.inventoryActive ? { tab: 'lots' } : {})" class="inv-discovered-lots__buy">
                            {{ props.inventoryActive ? 'Add a lot' : 'Activate Inventory' }}
                        </Link>
                    </div>

                    <div v-if="buyerCoffeeLots.length" class="inv-purchased-coffee__mobile">
                        <article v-for="lot in buyerCoffeeLots" :key="lot.id" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <Link :href="route('lot.show', lot.id)" class="inv-discovered-lots__lot-link">
                                    <strong>{{ lot.lot_number || lot.lot_name || `Lot #${lot.id}` }}</strong>
                                    <small>{{ [lot.grade, lot.process].filter(Boolean).join(' · ') || 'Coffee details not recorded' }}</small>
                                </Link>
                                <el-tag :type="lot.status === 'listing_ready' ? 'success' : 'info'" size="small" effect="plain" round>{{ lotStatusLabel(lot.status) }}</el-tag>
                            </div>
                            <div class="inv-purchased-coffee__mobile-meta">
                                <span><small>Origin</small><strong>{{ [lot.origin, lot.region].filter(Boolean).join(' · ') || 'Not recorded' }}</strong></span>
                                <span><small>Quantity</small><strong>{{ lotQuantity(lot) }}</strong></span>
                            </div>
                        </article>
                    </div>

                </section>
            </div>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__right inv-shipment-tracking" aria-label="Shipment tracking">
                    <div class="inv-card__head">
                        <div class="inv-card__head-label">
                            <i class="bi bi-truck inv-tone-text" aria-hidden="true"></i>
                            <span>Shipment Tracking</span>
                        </div>
                        <el-tag type="info" effect="plain" round>Sample tracking</el-tag>
                    </div>
                    <div class="inv-shipment-list">
                        <div class="inv-shipment-overview" aria-label="Shipment summary">
                            <strong>{{ shipmentSummary.total }}</strong> sample shipments
                            <span>{{ shipmentSummary.moving }} moving</span>
                            <span>{{ shipmentSummary.ready }} ready</span>
                        </div>
                        <article v-for="shipment in shipmentTracking" :key="shipment.id" class="inv-shipment" :class="`is-${shipment.tone}`">
                            <div class="inv-shipment__top">
                                <div class="inv-shipment__identity">
                                    <span class="inv-shipment__reference"><i class="bi bi-upc-scan" aria-hidden="true"></i>{{ shipment.reference }}</span>
                                    <strong>{{ shipment.coffee }}</strong>
                                </div>
                                <el-tag :type="tagType(shipment.tone)" size="small" effect="plain" round>{{ shipment.status }}</el-tag>
                            </div>
                            <div class="inv-shipment__route">
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                <span>{{ shipment.route }}</span>
                                <span class="inv-shipment__checkpoint">{{ shipment.checkpoint }}</span>
                                <span class="inv-shipment__eta">{{ shipment.eta }}</span>
                            </div>
                            <div class="inv-shipment__progress-row">
                                <div class="inv-shipment__progress" role="progressbar" :aria-valuenow="shipment.progress" aria-valuemin="0" aria-valuemax="100" :aria-label="`${shipment.reference} route progress`">
                                    <span :style="{ width: `${shipment.progress}%` }"></span>
                                </div>
                                <strong>{{ shipment.progress }}%</strong>
                                <small>Updated {{ shipment.updated }}</small>
                            </div>
                        </article>
                    </div>
                </section>

                <section class="inv-card inv-split-grid__left inv-payment-updates" aria-label="Buyer payment updates">
                    <div class="inv-card__head">
                        <div class="inv-card__head-label">
                            <i class="bi bi-credit-card inv-tone-text" aria-hidden="true"></i>
                            <span>Payments</span>
                        </div>
                        <el-tag type="info" effect="plain" round>{{ paymentUpdates.length }} sample updates</el-tag>
                    </div>
                    <div class="inv-payment-list">
                        <article
                            v-for="payment in paymentUpdates"
                            :key="payment.id"
                            class="inv-payment"
                            :class="{ 'is-action-needed': payment.status === 'Action needed' }"
                        >
                            <div class="inv-payment__top">
                                <div class="inv-payment__identity">
                                    <strong>{{ payment.purchaseRef }}</strong>
                                    <small>{{ payment.coffee }}</small>
                                </div>
                                <el-tag :type="tagType(payment.tone)" size="small" effect="plain" round>{{ payment.status }}</el-tag>
                            </div>
                            <div class="inv-payment__amount-row">
                                <span>{{ payment.detail }}</span>
                                <strong>{{ payment.amount }}</strong>
                            </div>
                            <p><i class="bi" :class="payment.status === 'Complete' ? 'bi-check-circle' : payment.status === 'Pending' ? 'bi-clock' : 'bi-exclamation-circle'" aria-hidden="true"></i>{{ payment.nextStep }}</p>
                        </article>
                    </div>
                </section>
            </div>

            <section class="inv-card inv-market-intelligence" aria-labelledby="buyer-market-intelligence-title">
                <div class="inv-market-intelligence__head">
                    <div>
                        <h2 id="buyer-market-intelligence-title"><i class="bi bi-lightbulb" aria-hidden="true"></i> Market Intelligence</h2>
                        <p>Compare sample sourcing signals and use them to guide your checks before making a decision.</p>
                    </div>
                    <el-tag type="info" effect="plain" round>Illustrative sample</el-tag>
                </div>

                <div class="inv-intelligence-grid">
                    <article class="inv-intelligence-panel inv-intelligence-panel--prices">
                        <div class="inv-intelligence-panel__head">
                            <h3><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Prices &amp; availability</h3>
                            <span class="inv-intelligence-panel__count">{{ marketIntelligence.availableListings }} sample lots</span>
                        </div>
                        <div v-if="marketIntelligence.priceBenchmarks.length" class="inv-price-benchmark-list">
                            <div v-for="benchmark in marketIntelligence.priceBenchmarks" :key="`${benchmark.type}-${benchmark.currency}-${benchmark.unit}`" class="inv-price-benchmark">
                                <div class="inv-price-benchmark__top">
                                    <strong>{{ benchmark.type }}</strong>
                                    <strong class="inv-price-benchmark__average">{{ formatPrice(benchmark.average, benchmark.currency, benchmark.unit) }}</strong>
                                </div>
                                <div class="inv-price-benchmark__meta">
                                    <span>Asking range {{ formatPrice(benchmark.low, benchmark.currency, benchmark.unit) }}–{{ formatPrice(benchmark.high, benchmark.currency, benchmark.unit) }}</span>
                                    <span>{{ benchmark.listings }} listings</span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="inv-intelligence-empty">
                            <i class="bi bi-info-circle" aria-hidden="true"></i>
                            <span>Price comparisons will appear when eligible public coffee listings are available.</span>
                        </div>
                        <p class="inv-intelligence-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Sample asking prices only, not completed trade prices. Confirm live offers, quality, origin and terms before deciding.</p>
                        <Link :href="route('exchange.index')" class="inv-intelligence-link">Review available lots <i class="bi bi-arrow-right" aria-hidden="true"></i></Link>
                    </article>

                    <article class="inv-intelligence-panel inv-intelligence-panel--weather">
                        <div class="inv-intelligence-panel__head">
                            <h3><i class="bi bi-cloud-sun" aria-hidden="true"></i> Weather outlook</h3>
                            <el-tag type="warning" size="small" effect="plain" round>Sample forecast</el-tag>
                        </div>
                        <div class="inv-weather-unavailable">
                            <span class="inv-weather-unavailable__icon"><i class="bi bi-cloud-rain" aria-hidden="true"></i></span>
                            <div>
                                <strong>{{ marketIntelligence.weather.region }} · {{ marketIntelligence.weather.outlook }}</strong>
                                <p>{{ marketIntelligence.weather.period }} · {{ marketIntelligence.weather.temperature }}. Illustrative only; this is not a live weather forecast.</p>
                            </div>
                        </div>
                        <div class="inv-weather-guidance"><i class="bi bi-compass" aria-hidden="true"></i><span>Use a verified local forecast before planning delivery or sourcing around weather.</span></div>
                    </article>

                    <article class="inv-intelligence-panel inv-intelligence-panel--news">
                        <div class="inv-intelligence-panel__head">
                            <h3><i class="bi bi-newspaper" aria-hidden="true"></i> Market news</h3>
                            <Link :href="route('market-intelligence.index')" class="inv-intelligence-link">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></Link>
                        </div>
                        <div v-if="marketIntelligence.news.length" class="inv-news-list">
                            <article v-for="article in marketIntelligence.news" :key="article.id" class="inv-news-item">
                                <div class="inv-news-item__meta">
                                    <span>{{ article.category || 'Market update' }}</span>
                                    <time :datetime="article.publishedAt || undefined">{{ formatNewsDate(article.publishedAt) }}</time>
                                </div>
                                <strong>{{ article.title }}</strong>
                                <p v-if="article.excerpt">{{ article.excerpt }}</p>
                                <small v-if="article.source">Source: {{ article.source }}</small>
                            </article>
                        </div>
                        <div v-else class="inv-intelligence-empty">
                            <i class="bi bi-newspaper" aria-hidden="true"></i>
                            <span>No published market updates are available yet.</span>
                        </div>
                    </article>
                </div>
            </section>

        </div>
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }

.inv-page { font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 16px; color: var(--dp-on-surface); }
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

.inv-tab-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
.inv-tab-summary__item { display: flex; min-width: 0; align-items: center; gap: 11px; padding: 11px 13px; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); }
.inv-tab-summary__icon { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 16px; }
.inv-tab-summary__copy { display: grid; min-width: 0; grid-template-columns: 1fr auto; align-items: baseline; gap: 2px 10px; }
.inv-tab-summary__label { color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 650; }
.inv-tab-summary__copy strong { grid-column: 2; grid-row: 1 / span 2; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.2rem; line-height: 1; font-weight: 800; }
.inv-tab-summary__copy small { color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.35; }

.inv-category-nav { display: flex; width: 100%; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; padding: 4px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--dp-surface-container-low); flex-wrap: wrap; }
.inv-category-tabs { display: flex; flex: 1 1 auto; min-width: 0; gap: 3px; overflow: visible; flex-wrap: wrap; }
.inv-category-tab { display: inline-flex; min-height: 38px; align-items: center; gap: 7px; padding: 7px 10px; border: 1px solid transparent; border-radius: 7px; background: transparent; color: var(--dp-on-surface-variant); font: 700 .78125rem/1.2 var(--dp-font-sans); cursor: pointer; white-space: nowrap; text-decoration: none; }
.inv-category-tab:hover:not(.is-active) { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.inv-category-tab.is-active { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-tab-count { display: inline-flex; min-width: 20px; padding: 2px 6px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font: 700 .65625rem/1 var(--dp-font-mono); }
.inv-category-tab.is-active .inv-tab-count { background: rgb(255 255 255 / 16%); color: var(--dp-on-primary); }

.inv-action-button.el-button { min-height: 34px; height: 34px; margin: 0; padding: 0 10px; border-color: var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 700; }
.inv-action-button.el-button:hover { border-color: var(--dp-primary); background: var(--dp-surface-container-low); color: var(--dp-primary); }
.inv-action-button.el-button i { margin-right: 4px; font-size: 13px; }
.inv-action-button--primary.el-button, .inv-action-button--primary.el-button:hover { border-color: #000; background: #000; color: #fff; }
.inv-btn--block { width: 100%; }

.inv-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 14px; display: flex; flex-direction: column; gap: 12px; }
.inv-card__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.inv-card__head-label { display: flex; align-items: center; gap: 8px; font-size: .75rem; font-weight: 800; text-transform: uppercase; color: var(--dp-on-surface); }
.inv-card__title-plain { font-size: .875rem; font-weight: 750; color: var(--dp-on-surface); }
.inv-recommended-offers { min-width: 0; gap: 10px; }
.inv-recommended-offers__list { display: flex; min-width: 0; flex-direction: column; gap: 9px; }
.inv-recommended-offer { min-width: 0; padding: 9px 10px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.inv-recommended-offer__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 7px; }
.inv-recommended-offer__identity { display: flex; min-width: 0; flex-direction: column; gap: 2px; }
.inv-recommended-offer__identity strong { color: var(--dp-on-surface); font-size: .78rem; line-height: 1.3; }
.inv-recommended-offer__identity small { overflow: hidden; color: var(--dp-on-surface-variant); font-size: .69rem; text-overflow: ellipsis; white-space: nowrap; }
.inv-recommended-offer__terms { display: grid; grid-template-columns: .8fr 1fr 1fr; gap: 7px; margin-top: 7px; padding-top: 7px; border-top: 1px solid var(--dp-outline-variant); }
.inv-recommended-offer__terms span { display: flex; min-width: 0; flex-direction: column; gap: 2px; }
.inv-recommended-offer__terms small { color: var(--dp-on-surface-variant); font-size: .64rem; }
.inv-recommended-offer__terms strong { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: .7rem; line-height: 1.25; }
.inv-recommended-offer__footer { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 7px; color: var(--dp-on-surface-variant); font-size: .66rem; }
.inv-recommended-offer__view { color: var(--dp-primary); font-size: .7rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
.inv-recommended-offer__view:hover { text-decoration: underline; text-underline-offset: 2px; }
.inv-recommended-offers__empty { padding: 12px; border: 1px dashed var(--dp-outline-variant); border-radius: 8px; color: var(--dp-on-surface-variant); font-size: .78rem; }
.inv-recommended-offers__browse { display: flex; align-items: center; justify-content: space-between; gap: 8px; align-self: flex-end; color: var(--dp-primary); font-size: .75rem; font-weight: 700; text-decoration: none; }
.inv-recommended-offers__browse:hover { text-decoration: underline; text-underline-offset: 2px; }

.inv-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin: 0; }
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

.inv-split-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 12px; }
.inv-split-grid__left { grid-column: span 5; }
.inv-split-grid__right { grid-column: span 7; }
.inv-activity-board { grid-column: span 4; }
.inv-activity-logistics { grid-column: span 8; }
.inv-activity-board { padding: 0; gap: 0; overflow: hidden; }
.inv-discovered-lots { grid-column: span 8; min-width: 0; padding: 0; gap: 0; overflow: hidden; }
.inv-discovered-lots__table { width: 100%; min-width: 0; overflow: hidden; }
.inv-discovered-lots__table :deep(.el-table) { width: 100%; }
.inv-discovered-lots__table :deep(.el-table th.el-table__cell) { padding: 7px 0; font-size: .68rem; }
.inv-discovered-lots__table :deep(.el-table td.el-table__cell) { height: 50px; padding: 5px 0; }
.inv-discovered-lots__table :deep(.el-table .cell) { padding-right: 5px; padding-left: 5px; line-height: 1.25; }
.inv-discovered-lots__table :deep(.inv-row-secondary) { font-size: .66rem; }
.inv-discovered-lots__table :deep(.inv-mono) { font-size: .7rem; }
.inv-discovered-lots__table :deep(.el-button) { margin-left: 0; font-size: .68rem; }
.inv-discovered-lots__lot-link { display: flex; min-width: 0; flex-direction: column; color: var(--dp-on-surface); text-decoration: none; }
.inv-discovered-lots__lot-link:hover strong { text-decoration: underline; text-underline-offset: 2px; }
.inv-discovered-lots__lot-link:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: 2px; border-radius: 3px; }
.inv-discovered-lots__column-label { display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
.inv-discovered-lots__column-label i { color: var(--dp-primary); font-size: .72rem; }
.inv-discovered-lots__table :deep(.el-table__inner-wrapper::before) { display: none; }
.inv-discovered-lots__actions { display: flex; flex-direction: row; align-items: center; justify-content: flex-end; gap: 5px; }
.inv-discovered-lots__actions :deep(.el-button + .el-button) { margin-left: 0; }
.inv-discovered-lots__actions :deep(.el-button) { display: inline-flex; align-items: center; gap: 4px; }
.inv-discovered-lots__buy { display: inline-flex; min-height: 27px; align-items: center; justify-content: center; gap: 4px; padding: 0 7px; border: 1px solid #000; border-radius: 5px; background: #000; color: #fff; font-size: .66rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
.inv-discovered-lots__buy:hover { background: #292929; color: #fff; }
.inv-discovered-lots__empty { display: flex; align-items: center; gap: 8px; padding: 15px 16px; border-top: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface-variant); font-size: .74rem; }
.inv-discovered-lots__empty i { color: var(--dp-primary); }
.inv-discovered-lots__empty a { margin-left: auto; color: var(--dp-on-surface); font-weight: 700; text-decoration: none; }
.inv-discovered-lots__empty a:hover { text-decoration: underline; }
.inv-discovered-lots__mobile { display: none; }
.inv-discovered-lots__pagination { display: flex; align-items: center; justify-content: space-between; gap: 8px; min-width: 0; padding: 8px 10px; border-top: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface-variant); font-size: .68rem; }
.inv-discovered-lots__pagination :deep(.el-pagination) { padding: 0; --el-pagination-font-size: 11px; }
.inv-discovered-lots__mobile-meta { display: grid; grid-template-columns: minmax(0, .7fr) minmax(0, 1.3fr); gap: 8px; }
.inv-discovered-lots__mobile-meta span { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.inv-discovered-lots__mobile-meta small { color: var(--dp-on-surface-variant); font-size: .68rem; }
.inv-discovered-lots__mobile-meta strong { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: .75rem; }
.inv-notification-summary { display: inline-flex; align-items: center; justify-content: flex-end; gap: 7px; }
.inv-notification-summary__count { display: inline-flex; align-items: center; gap: 3px; color: var(--dp-primary); font-size: .72rem; font-weight: 750; white-space: nowrap; }
.inv-notification-summary__count i { font-size: 18px; line-height: 1; }
.inv-notification-list { display: flex; flex-direction: column; gap: 0; padding: 0; }
.inv-notification { display: flex; width: 100%; box-sizing: border-box; align-items: flex-start; gap: 9px; min-width: 0; padding: 12px 14px; border: 0; border-bottom: 1px solid var(--dp-outline-variant); border-radius: 0; background: var(--dp-surface-container-lowest); transition: background-color .16s ease, border-color .16s ease; }
.inv-notification:last-child { border-bottom: 0; }
.inv-notification:hover { background: var(--dp-surface-container-low); }
.inv-notification.is-action-needed { border-left: 3px solid var(--dp-primary); background: var(--dp-surface-container-low); }
.inv-notification__icon { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border-radius: 8px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: 13px; }
.inv-notification__icon.is-warning, .inv-notification__icon.is-danger { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.inv-notification__icon.is-info { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.inv-notification__icon.is-success { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.inv-notification__content { min-width: 0; flex: 1; }
.inv-notification__title-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 6px; }
.inv-notification__title-row strong { min-width: 0; color: var(--dp-on-surface); font-size: .78rem; line-height: 1.3; }
.inv-notification__title-row :deep(.el-tag) { flex: 0 0 auto; height: 20px; padding: 0 6px; font-size: .63rem; }
.inv-notification__content p { margin: 2px 0 4px; color: var(--dp-on-surface-variant); font-size: .7rem; line-height: 1.3; }
.inv-notification__meta { display: flex; align-items: center; justify-content: space-between; gap: 6px; color: var(--dp-on-surface-variant); font-size: .66rem; }
.inv-notification__meta span { display: inline-flex; align-items: center; gap: 4px; }
.inv-notification__meta .inv-mono { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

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
.inv-page :deep(.el-tag.el-tag--info), .inv-page :deep(.el-tag.el-tag--primary), .inv-page :deep(.el-tag.el-tag--default) { border-color: #191919; background: #191919; color: #ffffff; }
.inv-page :deep(.el-tag.el-tag--success) { border-color: #c8e8cf; background: #dff2e3; color: #173b20; }
.inv-page :deep(.el-tag.el-tag--warning) { border-color: #ead7a7; background: #f6ebcf; color: #382a08; }
.inv-page :deep(.el-tag.el-tag--danger), .inv-page :deep(.el-tag.el-tag--error) { border-color: #edc7c4; background: #f8e1df; color: #451815; }
.inv-tag-row { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; }

.inv-records { padding: 0; gap: 0; overflow: hidden; }
.inv-purchased-coffee__table { width: 100%; min-width: 0; overflow: hidden; }
.inv-purchased-coffee__table :deep(.el-table) { width: 100%; }
.inv-purchased-coffee__table :deep(.el-table th.el-table__cell) { padding: 7px 0; font-size: .68rem; }
.inv-purchased-coffee__table :deep(.el-table td.el-table__cell) { height: 58px; padding: 6px 0; }
.inv-purchased-coffee__table :deep(.el-table .cell) { padding-right: 5px; padding-left: 5px; line-height: 1.25; }
.inv-purchased-coffee__table :deep(.inv-row-secondary) { font-size: .67rem; }
.inv-purchased-coffee__summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 7px; padding: 8px 10px; border-bottom: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); }
.inv-purchased-coffee__summary > div { display: flex; min-width: 0; align-items: center; gap: 7px; }
.inv-purchased-coffee__summary > div > i { display: grid; width: 27px; height: 27px; flex: 0 0 27px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-lowest); color: var(--dp-primary); font-size: .8rem; }
.inv-purchased-coffee__summary span { display: flex; min-width: 0; flex-direction: column; gap: 1px; }
.inv-purchased-coffee__summary small { color: var(--dp-on-surface-variant); font-size: .64rem; line-height: 1.2; }
.inv-purchased-coffee__summary strong { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: .75rem; line-height: 1.2; }
.inv-purchased-coffee__mobile { display: none; }
.inv-purchased-coffee__mobile-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 7px; }
.inv-purchased-coffee__mobile-meta span { display: flex; flex-direction: column; gap: 2px; min-width: 0; padding: 7px; border: 1px solid var(--card-border); border-radius: 6px; }
.inv-purchased-coffee__mobile-meta small { color: var(--dp-on-surface-variant); font-size: .66rem; }
.inv-purchased-coffee__mobile-meta strong { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: .74rem; }
.inv-coffee-inventory-empty { display: flex; min-width: 0; align-items: center; gap: 12px; padding: 16px; border-bottom: 1px solid var(--dp-outline-variant); }
.inv-coffee-inventory-empty > i { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border-radius: 8px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 17px; }
.inv-coffee-inventory-empty > div { min-width: 0; flex: 1; }
.inv-coffee-inventory-empty strong { color: var(--dp-on-surface); font-size: .82rem; }
.inv-coffee-inventory-empty p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .74rem; line-height: 1.4; }
.inv-record-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 14px 16px; border-bottom: 1px solid var(--dp-outline-variant); flex-wrap: wrap; }
.inv-record-heading h2 { margin: 0; font-size: 1rem; font-weight: 750; color: var(--dp-on-surface); }
.inv-record-heading p { margin: 3px 0 0; font-size: .8125rem; color: var(--dp-on-surface-variant); }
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
.inv-shipment-tracking, .inv-payment-updates { min-width: 0; padding: 0; gap: 0; overflow: hidden; border: 1px solid var(--card-border); border-right: 1px solid var(--dp-outline-variant, #E5E7EB); border-radius: var(--radius-card); box-shadow: none; }
.inv-shipment-tracking > .inv-card__head, .inv-payment-updates > .inv-card__head { padding: 14px 16px; border-bottom: 1px solid var(--dp-outline-variant); }
.inv-shipment-list, .inv-payment-list { display: flex; flex-direction: column; gap: 9px; padding: 12px 16px 16px; }
.inv-shipment-list { gap: 6px; padding: 9px 12px 12px; }
.inv-payment-list { gap: 0; padding: 0; }
.inv-shipment, .inv-payment { min-width: 0; padding: 11px 12px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.inv-payment { width: 100%; padding: 12px 16px; border: 0; border-top: 1px solid var(--dp-outline-variant); border-radius: 0; background: transparent; }
.inv-shipment-overview { display: flex; align-items: center; gap: 5px; padding: 0 1px 2px; color: var(--dp-on-surface-variant); font-size: .64rem; }
.inv-shipment-overview > strong { color: var(--dp-on-surface); }
.inv-shipment-overview span + span::before { margin-right: 5px; color: var(--dp-outline); content: '·'; }
.inv-shipment { position: relative; padding: 8px 10px 8px 12px; }
.inv-shipment::before { position: absolute; inset: 7px auto 7px 0; width: 2px; border-radius: 0 2px 2px 0; background: #191919; content: ''; }
.inv-shipment.is-warning::before { background: #9b6b12; }
.inv-shipment.is-success::before { background: #2f6b35; }
.inv-shipment__top, .inv-payment__top { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; }
.inv-shipment__identity, .inv-payment__identity { display: flex; min-width: 0; flex-direction: column; gap: 2px; }
.inv-shipment__identity strong, .inv-payment__identity strong { color: var(--dp-on-surface); font-size: .8rem; line-height: 1.35; }
.inv-shipment__identity small, .inv-payment__identity small { overflow: hidden; color: var(--dp-on-surface-variant); font-size: .68rem; line-height: 1.3; text-overflow: ellipsis; white-space: nowrap; }
.inv-shipment__reference { display: inline-flex; width: fit-content; align-items: center; gap: 4px; color: var(--dp-on-surface-variant); font-family: var(--dp-font-mono); font-size: .62rem; font-weight: 700; letter-spacing: .015em; }
.inv-shipment__reference i { color: var(--dp-primary); }
.inv-shipment__identity strong { font-size: .76rem; }
.inv-shipment__top :deep(.el-tag), .inv-payment__top :deep(.el-tag) { flex: 0 0 auto; height: 19px; padding: 0 6px; font-size: .61rem; }
.inv-shipment__route { display: flex; min-width: 0; align-items: center; gap: 5px; margin-top: 4px; color: var(--dp-on-surface-variant); font-size: .66rem; line-height: 1.25; }
.inv-shipment__route i { color: var(--dp-primary); font-size: .75rem; }
.inv-shipment__checkpoint { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.inv-shipment__checkpoint::before { margin: 0 5px 0 1px; color: var(--dp-outline); content: '·'; }
.inv-shipment__eta { flex: 0 0 auto; margin-left: auto; padding: 2px 6px; border-radius: 4px; background: #191919; color: #ffffff; font-size: .61rem; font-weight: 700; white-space: nowrap; }
.inv-shipment__progress-row { display: flex; align-items: center; gap: 6px; margin-top: 6px; }
.inv-shipment__progress-row > strong { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .59rem; }
.inv-shipment__progress-row > small { margin-left: auto; color: var(--dp-on-surface-variant); font-size: .59rem; white-space: nowrap; }
.inv-shipment__progress { height: 4px; flex: 1; margin: 0; overflow: hidden; border-radius: 999px; background: var(--dp-surface-container-high); }
.inv-shipment__progress span { display: block; height: 100%; border-radius: inherit; background: var(--dp-primary); }
.inv-payment.is-action-needed { background: var(--dp-surface-container-low); }
.inv-payment__amount-row { display: flex; min-width: 0; align-items: baseline; justify-content: space-between; gap: 8px; margin-top: 7px; padding-top: 6px; border-top: 1px solid var(--dp-outline-variant); }
.inv-payment__amount-row span { min-width: 0; color: var(--dp-on-surface-variant); font-size: .67rem; line-height: 1.3; }
.inv-payment__amount-row strong { flex: 0 0 auto; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .72rem; }
.inv-payment p { display: flex; align-items: flex-start; gap: 5px; margin: 6px 0 0; color: var(--dp-on-surface-variant); font-size: .67rem; line-height: 1.35; }
.inv-payment p i { flex: 0 0 auto; margin-top: 2px; color: var(--dp-primary); }
.inv-market-intelligence { min-width: 0; gap: 14px; }
.inv-market-intelligence__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding-bottom: 12px; border-bottom: 1px solid var(--dp-outline-variant); }
.inv-market-intelligence__head h2 { display: flex; align-items: center; gap: 8px; margin: 0; color: var(--dp-on-surface); font-size: 1rem; font-weight: 800; }
.inv-market-intelligence__head h2 i { color: var(--dp-primary); }
.inv-market-intelligence__head p { margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.4; }
.inv-intelligence-grid { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(220px, .85fr) minmax(0, 1fr); align-items: stretch; gap: 12px; }
.inv-intelligence-panel { display: flex; min-width: 0; flex-direction: column; gap: 10px; padding: 12px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.inv-intelligence-panel__head { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; }
.inv-intelligence-panel__head h3 { display: flex; min-width: 0; align-items: center; gap: 6px; margin: 0; color: var(--dp-on-surface); font-size: .78rem; font-weight: 800; }
.inv-intelligence-panel__head h3 i { flex: 0 0 auto; color: var(--dp-primary); }
.inv-intelligence-panel__count { flex: 0 0 auto; padding: 4px 7px; border-radius: 5px; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: .65rem; font-weight: 750; }
.inv-price-benchmark-list { display: flex; flex-direction: column; gap: 7px; }
.inv-price-benchmark { display: flex; min-width: 0; flex-direction: column; gap: 4px; padding: 8px 9px; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-low); }
.inv-price-benchmark__top, .inv-price-benchmark__meta { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; }
.inv-price-benchmark__top > strong:first-child { color: var(--dp-on-surface); font-size: .72rem; }
.inv-price-benchmark__average { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .72rem; white-space: nowrap; }
.inv-price-benchmark__meta { color: var(--dp-on-surface-variant); font-size: .64rem; line-height: 1.35; }
.inv-price-benchmark__meta span:first-child { min-width: 0; }
.inv-price-benchmark__meta span:last-child { flex: 0 0 auto; }
.inv-intelligence-note { display: flex; align-items: flex-start; gap: 6px; margin: 0; color: var(--dp-on-surface-variant); font-size: .66rem; line-height: 1.4; }
.inv-intelligence-note i { flex: 0 0 auto; margin-top: 2px; color: var(--dp-primary); }
.inv-intelligence-link { display: inline-flex; width: fit-content; align-items: center; gap: 5px; margin-top: auto; color: var(--dp-primary); font-size: .7rem; font-weight: 800; text-decoration: none; }
.inv-intelligence-link:hover { text-decoration: underline; text-underline-offset: 2px; }
.inv-weather-unavailable { display: flex; align-items: flex-start; gap: 9px; padding: 10px; border: 1px solid var(--dp-outline-variant); border-radius: 7px; background: var(--dp-surface-container-low); }
.inv-weather-unavailable__icon { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border-radius: 7px; background: #191919; color: #ffffff; }
.inv-weather-unavailable strong { display: block; color: var(--dp-on-surface); font-size: .72rem; }
.inv-weather-unavailable p { margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: .67rem; line-height: 1.4; }
.inv-weather-guidance { display: flex; align-items: flex-start; gap: 6px; color: var(--dp-on-surface-variant); font-size: .67rem; line-height: 1.4; }
.inv-weather-guidance i { flex: 0 0 auto; margin-top: 2px; color: var(--dp-primary); }
.inv-news-list { display: flex; flex-direction: column; }
.inv-news-item { display: flex; min-width: 0; flex-direction: column; gap: 4px; padding: 8px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.inv-news-item:first-child { padding-top: 0; }
.inv-news-item:last-child { padding-bottom: 0; border-bottom: 0; }
.inv-news-item__meta { display: flex; align-items: center; justify-content: space-between; gap: 7px; color: var(--dp-on-surface-variant); font-size: .62rem; }
.inv-news-item__meta span { overflow: hidden; font-weight: 750; text-overflow: ellipsis; white-space: nowrap; }
.inv-news-item__meta time { flex: 0 0 auto; }
.inv-news-item > strong { color: var(--dp-on-surface); font-size: .72rem; line-height: 1.35; }
.inv-news-item p { display: -webkit-box; overflow: hidden; margin: 0; color: var(--dp-on-surface-variant); font-size: .66rem; line-height: 1.4; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
.inv-news-item > small { color: var(--dp-on-surface-variant); font-size: .62rem; }
.inv-intelligence-empty { display: flex; min-height: 76px; align-items: center; gap: 8px; padding: 10px; border: 1px dashed var(--dp-outline-variant); border-radius: 7px; color: var(--dp-on-surface-variant); font-size: .7rem; line-height: 1.4; }
.inv-intelligence-empty i { flex: 0 0 auto; color: var(--dp-primary); }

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
    .inv-stats, .inv-tab-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 960px) {
    .inv-split-grid__left, .inv-split-grid__right { grid-column: span 12; }
    .inv-activity-board, .inv-activity-logistics, .inv-discovered-lots { grid-column: span 12; }
    .inv-intelligence-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .inv-intelligence-panel--prices { grid-column: 1 / -1; }
}
@media (max-width: 900px) {
    .inv-table-frame { display: none; }
    .inv-mobile-records { display: grid; gap: 8px; padding: 10px; background: var(--dp-surface-container-low); }
    .inv-purchased-coffee__table { display: none; }
    .inv-purchased-coffee__mobile { display: grid; gap: 8px; padding: 10px; background: var(--dp-surface-container-low); }
}
@media (max-width: 640px) {
    .inv-stats, .inv-tab-summary { grid-template-columns: 1fr; }
    .inv-notification { gap: 8px; }
    .inv-notification__meta { flex-wrap: wrap; }
    .inv-shipment-tracking > .inv-card__head { align-items: center; gap: 7px; padding: 10px 11px; }
    .inv-shipment-tracking > .inv-card__head :deep(.el-tag) { height: 19px; font-size: .59rem; }
    .inv-shipment-list { gap: 6px; padding: 8px 9px 10px; }
    .inv-shipment-overview { flex-wrap: wrap; column-gap: 4px; font-size: .61rem; }
    .inv-shipment { padding: 8px 8px 8px 10px; }
    .inv-shipment__top { align-items: flex-start; gap: 5px; }
    .inv-shipment__identity { flex: 1; }
    .inv-shipment__identity strong { overflow-wrap: anywhere; font-size: .72rem; }
    .inv-shipment__top :deep(.el-tag) { max-width: 100px; white-space: normal; text-align: center; }
    .inv-shipment__route { flex-wrap: wrap; row-gap: 3px; }
    .inv-shipment__route > span:nth-child(2) { flex: 1 1 calc(100% - 24px); }
    .inv-shipment__checkpoint { flex: 1 1 auto; }
    .inv-shipment__eta { margin-left: 0; }
    .inv-shipment__progress-row { flex-wrap: wrap; }
    .inv-shipment__progress { min-width: 32px; }
    .inv-shipment__progress-row > small { flex: 1 0 100%; margin-left: 0; text-align: right; }
    .inv-payment { padding: 10px 11px; }
    .inv-payment__amount-row { align-items: flex-start; flex-direction: column; gap: 2px; }
    .inv-intelligence-grid { grid-template-columns: minmax(0, 1fr); }
    .inv-intelligence-panel--prices { grid-column: auto; }
    .inv-coffee-inventory-empty { flex-wrap: wrap; padding: 12px; }
    .inv-coffee-inventory-empty > div { flex-basis: calc(100% - 52px); }
    .inv-coffee-inventory-empty > .inv-discovered-lots__buy { width: 100%; }
    .inv-market-intelligence__head { align-items: flex-start; flex-direction: column; }
    .inv-discovered-lots__table { display: none; }
    .inv-discovered-lots__mobile { display: grid; gap: 8px; padding: 10px; background: var(--dp-surface-container-low); }
    .inv-discovered-lots__mobile .inv-mobile-record { gap: 8px; }
    .inv-discovered-lots__mobile .inv-discovered-lots__actions { flex-direction: row; align-items: center; justify-content: flex-end; }
    .inv-discovered-lots__pagination { justify-content: center; }
    .inv-discovered-lots__pagination > span { display: none; }
}
</style>
