<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    Box,
    ChatLineRound,
    CircleCheckFilled,
    Close,
    CollectionTag,
    CoffeeCup,
    Connection,
    Document,
    Filter,
    Location,
    PriceTag,
    Plus,
    Refresh,
    Search,
    Shop,
    Trophy,
    TrendCharts,
    Van,
    View,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    offers: { type: Object, default: () => ({ data: [], total: 0, from: 0, to: 0 }) },
    recommendedOffers: { type: Array, default: () => [] },
    marketInsights: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({ count: 0, arabica: 0, robusta: 0, origins: 0, available: 0 }) },
});

const searchOpen = ref(false);
const filterOpen = ref(false);
const search = ref('');
const typeFilter = ref('');
const selectedOfferId = ref(null);

const offers = computed(() => {
    const rows = props.offers?.data ?? [];
    const term = search.value.trim().toLowerCase();
    return rows.filter((offer) => {
        const matchesTerm = !term || [offer.reference, offer.coffee, offer.origin, offer.buyer, offer.seller]
            .some((value) => String(value).toLowerCase().includes(term));
        return matchesTerm && (!typeFilter.value || offer.type === typeFilter.value);
    });
});
const selectedOffer = computed(() => offers.value.find((offer) => offer.id === selectedOfferId.value) ?? offers.value[0] ?? null);
const marketInsightIcons = {
    new: Document,
    prices: PriceTag,
    expiry: Van,
    matching: Connection,
    origins: Location,
    quantity: Box,
};

const tabs = [
    { label: 'Market', route: 'exchange.index', icon: Shop },
    { label: 'Offers', route: 'offers.index', icon: Connection },
    { label: 'My Offers', route: 'offers.mine', icon: CollectionTag },
    { label: 'Enquiries', route: 'offers.enquiries', icon: ChatLineRound },
    { label: 'Samples', route: 'sample-requests.index', icon: Document },
    { label: 'Auctions', route: 'auction.index', icon: Trophy },
    { label: 'My Trades', route: 'exchange.trades', icon: Refresh },
];

const activities = computed(() => offers.value.slice(0, 3));

function selectOffer(offer) {
    selectedOfferId.value = offer.id;
}

function formatQuantity(value, unit = 'kg') {
    if (value === null || value === undefined) return 'Mixed units';
    return `${Number(value).toLocaleString()} ${unit}`;
}

function formatAmount(value, currency = 'USD') {
    if (value === null || value === undefined || value === '') return 'Not provided';
    return `${currency} ${Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString() : 'Date not recorded';
}

function displayStatus(status) {
    return status === 'pending' ? 'Active' : status;
}

function clearFilters() {
    search.value = '';
    typeFilter.value = '';
}
</script>

<template>
    <MainLayout title="Offers">
        <Head title="Offers" />
        <main class="ex-page">
            <section class="ex-page__intro">
                <div>
                    <div class="ex-eyebrow">Marketplace</div>
                    <h1 class="dp-display-md">Offers</h1>
                    <p class="dp-body-md">Review coffee offers, compare commercial terms and follow recent activity.</p>
                </div>
            </section>

            <div class="ex-exchange-nav">
                <nav class="ex-tabs" aria-label="Coffee Exchange sections">
                    <Link v-for="tab in tabs" :key="tab.route" :href="route(tab.route)" class="ex-tab"
                        :class="{ 'ex-tab--active': tab.route === 'offers.index' }" :aria-current="tab.route === 'offers.index' ? 'page' : undefined">
                        <el-icon class="ex-tab__icon"><component :is="tab.icon" /></el-icon>
                        <span>{{ tab.label }}</span>
                        <span v-if="tab.route === 'offers.index'" class="ex-tab__count">{{ stats.count }}</span>
                    </Link>
                </nav>
                <div class="ex-page__actions" aria-label="Offer actions">
                    <button type="button" class="ex-button ex-button--quiet" :aria-expanded="searchOpen" @click="searchOpen = !searchOpen"><el-icon><Search /></el-icon>Search</button>
                    <button type="button" class="ex-button ex-button--quiet" :aria-expanded="filterOpen" @click="filterOpen = !filterOpen"><el-icon><Filter /></el-icon>Filter</button>
                    <Link :href="route('lot.create')" class="ex-button ex-button--primary"><el-icon><Plus /></el-icon>Publish coffee</Link>
                </div>
            </div>

            <section class="ex-summary" aria-label="Offer summary">
                <article class="ex-summary-card">
                    <span class="ex-summary-card__icon"><el-icon><CoffeeCup /></el-icon></span>
                    <span class="ex-summary-card__label">Arabica offers</span>
                    <strong>{{ stats.arabica.toLocaleString() }}</strong>
                    <span class="ex-summary-card__note">Buyer proposals for Arabica</span>
                </article>
                <article class="ex-summary-card">
                    <span class="ex-summary-card__icon"><el-icon><Box /></el-icon></span>
                    <span class="ex-summary-card__label">Robusta offers</span>
                    <strong>{{ stats.robusta.toLocaleString() }}</strong>
                    <span class="ex-summary-card__note">Buyer proposals for Robusta</span>
                </article>
                <article class="ex-summary-card">
                    <span class="ex-summary-card__icon"><el-icon><Location /></el-icon></span>
                    <span class="ex-summary-card__label">Origins</span>
                    <strong>{{ stats.origins.toLocaleString() }}</strong>
                    <span class="ex-summary-card__note">Distinct recorded origins</span>
                </article>
                <article class="ex-summary-card">
                    <span class="ex-summary-card__icon"><el-icon><CircleCheckFilled /></el-icon></span>
                    <span class="ex-summary-card__label">Available offers</span>
                    <strong>{{ stats.available.toLocaleString() }}</strong>
                    <span class="ex-summary-card__note">Offers currently in progress</span>
                </article>
            </section>

            <section class="ex-layout">
                <div class="ex-main-column">
                <article class="ex-card ex-listings">
                    <header class="ex-card__header">
                        <div><h2>Offers for review</h2><p>Showing {{ props.offers.from ?? 0 }}–{{ props.offers.to ?? 0 }} of {{ props.offers.total ?? 0 }} offers</p></div>
                    </header>
                    <form v-if="searchOpen" class="ex-filter-row ex-search-row" @submit.prevent>
                        <el-input v-model="search" clearable placeholder="Search offer, coffee, origin or participant" aria-label="Search offers"><template #prefix><el-icon><Search /></el-icon></template></el-input>
                        <button type="submit" class="ex-button ex-button--primary">Search offers</button>
                        <button type="button" class="ex-icon-button" aria-label="Close search" @click="searchOpen = false"><el-icon><Close /></el-icon></button>
                    </form>
                    <form v-if="filterOpen" class="ex-filter-row" @submit.prevent>
                        <el-select v-model="typeFilter" clearable placeholder="Any coffee type" aria-label="Filter by coffee type">
                            <el-option label="Arabica" value="Arabica" /><el-option label="Robusta" value="Robusta" />
                        </el-select>
                        <button type="button" class="ex-button ex-button--quiet" @click="clearFilters">Clear</button>
                    </form>

                    <div v-if="offers.length" class="ex-table-wrap">
                        <el-table :data="offers" class="ex-table" table-layout="fixed"
                            :row-class-name="({ row }) => row.id === selectedOffer?.id ? 'ex-table__row--selected' : ''"
                            @row-click="selectOffer">
                            <el-table-column min-width="145">
                                <template #header><span class="ex-table__heading"><el-icon><CoffeeCup /></el-icon><span>Coffee / offer</span></span></template>
                                <template #default="{ row }"><div class="ex-primary-cell"><Link :href="route('offers.show', row.id)" class="ex-table__coffee-link" @click.stop>{{ row.coffee }}</Link><span class="app-table-code">{{ row.reference }}</span><span>{{ row.origin || 'Origin not recorded' }} · {{ row.grade || 'Grade not recorded' }}</span></div></template>
                            </el-table-column>
                            <el-table-column min-width="110">
                                <template #header><span class="ex-table__heading"><el-icon><Connection /></el-icon><span>Buyer / seller</span></span></template>
                                <template #default="{ row }"><div class="ex-primary-cell"><strong>{{ row.buyer }}</strong><span>Seller · {{ row.seller }}</span></div></template>
                            </el-table-column>
                            <el-table-column min-width="78">
                                <template #header><span class="ex-table__heading"><el-icon><Box /></el-icon><span>Quantity</span></span></template>
                                <template #default="{ row }"><div class="ex-primary-cell"><strong class="ex-table__value">{{ Number(row.quantity).toLocaleString() }}</strong><span>{{ row.unit }}</span></div></template>
                            </el-table-column>
                            <el-table-column min-width="105">
                                <template #header><span class="ex-table__heading"><el-icon><PriceTag /></el-icon><span>Price</span></span></template>
                                <template #default="{ row }"><div class="ex-primary-cell"><strong>{{ formatAmount(row.unit_price, row.currency) }}</strong><span>per {{ row.unit }}</span></div></template>
                            </el-table-column>
                            <el-table-column min-width="82">
                                <template #header><span class="ex-table__heading"><el-icon><Van /></el-icon><span>Terms</span></span></template>
                                <template #default="{ row }"><div class="ex-primary-cell"><strong>{{ row.incoterm || '—' }}</strong><span class="ex-table__status">{{ displayStatus(row.status) }}</span></div></template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div v-if="offers.length" class="ex-listing-cards">
                        <article v-for="offer in offers" :key="offer.id" class="ex-listing-card" @click="selectOffer(offer)">
                            <div class="ex-listing-card__heading"><div class="ex-primary-cell"><strong>{{ offer.coffee }}</strong><span>{{ offer.reference }} · {{ offer.market }}</span><span>{{ offer.origin || 'Origin not recorded' }} · {{ offer.grade || 'Grade not recorded' }}</span></div><span class="ex-listing-card__score">{{ displayStatus(offer.status) }}</span></div>
                            <div class="ex-listing-card__facts">
                                <div><span>Buyer</span><strong>{{ offer.buyer }}</strong></div><div><span>Seller</span><strong>{{ offer.seller }}</strong></div>
                                <div><span>Quantity</span><strong>{{ formatQuantity(offer.quantity, offer.unit) }}</strong></div><div><span>Price / {{ offer.unit }}</span><strong>{{ formatAmount(offer.unit_price, offer.currency) }}</strong></div>
                            </div>
                            <Link :href="route('offers.show', offer.id)" class="ex-action ex-action--inspect" @click.stop><el-icon><View /></el-icon><span>Review offer</span></Link>
                        </article>
                    </div>
                    <div v-else class="ex-empty"><strong>No matching offers</strong><span>Try changing or clearing your search and filters.</span></div>
                </article>

                    <section class="ex-card ex-recommendations" aria-labelledby="recommended-offers-title">
                        <header class="ex-card__header ex-recommendations__header">
                            <div>
                                <h2 id="recommended-offers-title">Recommended offers</h2>
                                <p>Other active offers to compare</p>
                            </div>
                        </header>
                        <div v-if="props.recommendedOffers.length" class="ex-recommendations__grid">
                            <article v-for="offer in props.recommendedOffers" :key="offer.id" class="ex-recommendation">
                                <div class="ex-recommendation__top">
                                    <div class="ex-recommendation__identity">
                                        <Link :href="route('offers.show', offer.id)" class="ex-recommendation__name">{{ offer.coffee }}</Link>
                                        <span>{{ offer.reference }} · {{ offer.grade || 'Grade not recorded' }}</span>
                                    </div>
                                    <span class="ex-recommendation__status"><el-icon><CircleCheckFilled /></el-icon>{{ displayStatus(offer.status) }}</span>
                                </div>
                                <div class="ex-recommendation__facts">
                                    <span><el-icon><Location /></el-icon>{{ offer.origin || 'Origin not recorded' }}</span>
                                    <span><el-icon><Box /></el-icon>{{ formatQuantity(offer.quantity, offer.unit) }}</span>
                                </div>
                                <div class="ex-recommendation__footer">
                                    <div><small>Price / {{ offer.unit }}</small><strong>{{ formatAmount(offer.unit_price, offer.currency) }}</strong></div>
                                    <Link :href="route('offers.show', offer.id)" class="ex-recommendation__link">View details</Link>
                                </div>
                            </article>
                        </div>
                        <p v-else class="ex-recommendations__empty">More active offers will appear here when available.</p>
                    </section>
                </div>

                <aside class="ex-side">
                    <article class="ex-card ex-insights">
                        <header class="ex-card__header ex-insights__header">
                            <div class="ex-insights__title"><el-icon class="ex-sidebar-icon"><TrendCharts /></el-icon><div><h2>Market opportunity insights</h2><p>Signals from active offers and saved buyer preferences</p></div></div>
                        </header>
                        <div v-if="marketInsights.length" class="ex-insights__list">
                            <div v-for="insight in marketInsights" :key="insight.key" class="ex-insight">
                                <span class="ex-insight__icon"><el-icon><component :is="marketInsightIcons[insight.key]" /></el-icon></span>
                                <span class="ex-insight__copy"><strong>{{ insight.label }}</strong><small>{{ insight.detail }}</small></span>
                                <strong class="ex-insight__value">{{ insight.value }}</strong>
                            </div>
                        </div>
                        <p v-else class="ex-insights__empty">Market insights will appear as offer data becomes available.</p>
                    </article>

                    <article class="ex-card ex-activity">
                        <header class="ex-activity__header"><div><el-icon class="ex-sidebar-icon"><Connection /></el-icon><h2>Recent offers</h2></div><span class="ex-activity__scope">LATEST</span></header>
                        <div v-if="activities.length" class="ex-activity__list">
                            <button v-for="activity in activities" :key="activity.id" type="button" class="ex-activity__item" @click="selectOffer(activity)">
                                <span class="ex-activity__icon"><el-icon><Document /></el-icon></span>
                                <span class="ex-activity__copy"><strong>{{ activity.reference }}</strong><span>{{ activity.coffee }}</span><small>{{ activity.buyer || 'Buyer not recorded' }} · {{ formatDate(activity.submitted_at) }}</small></span>
                            </button>
                        </div>
                        <p v-else class="ex-activity__empty">Active offers will appear here.</p>
                    </article>

                </aside>
            </section>

        </main>
    </MainLayout>
</template>

<style scoped>
.ex-page { width: 100%; min-width: 0; display: flex; flex-direction: column; gap: 18px; color: var(--dp-on-surface); }
.ex-page__intro { display: flex; align-items: flex-start; justify-content: space-between; flex-direction: column; gap: 12px; }
.ex-page__intro h1 { margin: 4px 0; }
.ex-page__intro p { margin: 0; color: var(--dp-on-surface-variant); }
.ex-eyebrow { color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; }
.ex-exchange-nav { display: flex; flex-direction: column; align-items: stretch; gap: 5px; width: 100%; min-width: 0; padding: 4px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--dp-surface-container-low); }
.ex-tabs { display: flex; flex: 0 0 auto; align-self: stretch; width: 100%; min-width: 0; max-width: 100%; gap: 3px; overflow-x: auto; padding: 1px 1px 3px; scrollbar-width: none; scroll-snap-type: x proximity; }
.ex-tabs::-webkit-scrollbar { display: none; }
.ex-tab { display: inline-flex; flex: 0 0 auto; min-width: 82px; align-items: center; justify-content: center; gap: 6px; padding: 8px 10px; border: 1px solid transparent; border-radius: 7px; color: var(--dp-on-surface-variant); font-size: .78125rem; font-weight: 700; text-decoration: none; white-space: nowrap; scroll-snap-align: start; transition: background-color .15s ease, color .15s ease, border-color .15s ease; }
.ex-tab:hover:not(.ex-tab--active) { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.ex-tab:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: 2px; }
.ex-tab--active { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.ex-tab__icon { font-size: 15px; }
.ex-tab__count { min-width: 20px; padding: 2px 6px; border-radius: 999px; background: var(--dp-surface-container); color: var(--dp-on-surface-variant); font-size: .65625rem; font-variant-numeric: tabular-nums; text-align: center; }
.ex-tab--active .ex-tab__count { background: rgb(255 255 255 / 16%); color: var(--dp-on-primary); }
.ex-page__actions { display: grid; width: 100%; grid-template-columns: repeat(3, minmax(0, 1fr)); align-items: center; gap: 5px; }
.ex-button { display: inline-flex; min-height: 38px; align-items: center; justify-content: center; gap: 6px; padding: 7px 11px; border: 1px solid transparent; border-radius: var(--radius-control); font: inherit; font-size: .8125rem; font-weight: 700; line-height: 1.2; text-decoration: none; white-space: nowrap; cursor: pointer; transition: background-color .15s ease, border-color .15s ease; }
.ex-button--quiet { border-color: var(--card-border); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.ex-button--quiet:hover { background: var(--dp-surface-container-low); }
.ex-button--primary { border-color: #000; background: #000; color: #fff; }
.ex-summary { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.ex-summary-card,.ex-card { min-width: 0; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); box-shadow: none; }
.ex-summary-card { display: grid; min-height: 88px; grid-template-columns: minmax(0, 1fr) 28px; grid-template-rows: auto auto auto; align-content: center; column-gap: 8px; row-gap: 4px; padding: 10px 12px; }
.ex-summary-card__icon { display: inline-flex; width: 28px; height: 28px; grid-column: 2; grid-row: 1; align-items: center; justify-content: center; border-radius: 8px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 14px; }
.ex-summary-card__label { min-width: 0; align-self: center; overflow: hidden; color: var(--dp-on-surface-variant); font-size: .78125rem; font-weight: 700; line-height: 1.2; text-overflow: ellipsis; white-space: nowrap; }
.ex-summary-card strong { min-width: 0; grid-column: 1 / -1; overflow: hidden; color: var(--dp-on-surface); font-size: 1.375rem; font-weight: 750; line-height: 1.1; font-variant-numeric: tabular-nums; text-overflow: ellipsis; white-space: nowrap; }
.ex-summary-card__note { min-width: 0; grid-column: 1 / -1; overflow: hidden; color: var(--dp-on-surface-variant); font-size: .71875rem; line-height: 1.2; text-overflow: ellipsis; white-space: nowrap; }
.ex-summary-card strong.ex-summary-card__value--long { font-size: .875rem; }
.ex-layout { display: grid; grid-template-columns: minmax(0, 1fr); align-items: start; gap: 12px; container-type: inline-size; }
.ex-card { padding: 11px; }
.ex-card__header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 12px; }
.ex-card__header h2 { margin: 0; color: var(--dp-on-surface); font-size: 1rem; font-weight: 750; }
.ex-card__header p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; }
.ex-card__header--compact { align-items: flex-start; }
.ex-filter-row { display: flex; flex-direction: column; align-items: stretch; gap: 8px; margin: 0 0 12px; padding: 10px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-low); }
.ex-filter-row :deep(.el-select),.ex-filter-row :deep(.el-input) { width: 100%; min-width: 0; }
.ex-icon-button { display: inline-flex; width: 32px; height: 32px; align-items: center; justify-content: center; border: 1px solid var(--card-border); border-radius: var(--radius-control); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); cursor: pointer; }
.ex-table-wrap { display: none; width: 100%; min-width: 0; overflow: hidden; }
.ex-table { width: 100%; --el-table-border-color: var(--card-border); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); --el-table-header-text-color: var(--dp-on-surface-variant); font-size: .875rem; }
.ex-table :deep(th.el-table__cell) { padding: 8px 0; font-size: .6875rem; font-weight: 750; text-transform: uppercase; letter-spacing: .025em; }
.ex-table :deep(td.el-table__cell) { padding: 8px 0; }
.ex-table :deep(.cell) { padding-right: 6px; padding-left: 6px; line-height: 1.3; white-space: normal; overflow-wrap: anywhere; }
.ex-table__heading { display: inline-flex; align-items: center; gap: 5px; }
.ex-table__heading :deep(.el-icon) { flex: 0 0 auto; color: var(--dp-on-surface-variant); font-size: 12px; }
.ex-table :deep(.ex-table__row--selected td.el-table__cell) { background: var(--dp-surface-container-low); }
.ex-primary-cell { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.ex-primary-cell strong { color: var(--dp-on-surface); font-size: .8125rem; font-weight: 700; overflow-wrap: anywhere; }
.ex-primary-cell span { color: var(--dp-on-surface-variant); font-size: .71875rem; overflow-wrap: anywhere; }
.ex-table__value { color: var(--dp-on-surface); font-size: .875rem; font-weight: 700; white-space: nowrap; }
.ex-table__coffee-link { color: var(--dp-on-surface); font-size: .8125rem; font-weight: 700; line-height: 1.3; overflow-wrap: anywhere; text-decoration: none; }
.ex-table__coffee-link:hover { text-decoration: underline; text-underline-offset: 2px; }
.ex-table__status { width: fit-content; padding: 2px 5px; border-radius: 999px; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: .625rem !important; font-weight: 700; text-transform: capitalize; }
.ex-action { display: inline-flex; width: 100%; min-width: 0; min-height: 34px; align-items: center; justify-content: center; gap: 5px; padding: 5px 7px; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font: inherit; font-size: .75rem; font-weight: 700; cursor: pointer; }
.ex-action:hover { background: var(--dp-surface-container-low); }
.ex-action :deep(.el-icon) { font-size: 13px; }
.ex-listing-cards { display: grid; gap: 9px; }
.ex-listing-card { display: grid; gap: 10px; padding: 11px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-lowest); cursor: pointer; }
.ex-listing-card__heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.ex-listing-card__score { display: inline-flex; min-width: 30px; height: 26px; flex: 0 0 auto; align-items: center; justify-content: center; border: 1px solid var(--card-border); border-radius: 6px; font-size: .6875rem; font-weight: 750; }
.ex-listing-card__facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.ex-listing-card__facts div { display: grid; gap: 2px; min-width: 0; }
.ex-listing-card__facts span { color: var(--dp-on-surface-variant); font-size: .75rem; }
.ex-listing-card__facts strong { overflow-wrap: anywhere; font-size: .8125rem; }
.ex-side { display: flex; flex-direction: column; gap: 12px; }
.ex-sidebar-icon { flex: 0 0 auto; color: var(--dp-on-surface); font-size: 17px; }
.ex-insights__header { padding-bottom: 8px; }
.ex-insights__title { display: flex; min-width: 0; align-items: flex-start; gap: 8px; }
.ex-insights__title h2 { margin: 0; color: var(--dp-on-surface); font-size: .9375rem; font-weight: 750; line-height: 1.25; }
.ex-insights__title p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.3; }
.ex-insights__list { display: grid; }
.ex-insight { display: grid; min-width: 0; grid-template-columns: 26px minmax(0, 1fr) auto; align-items: center; gap: 7px; padding: 8px 0; border-top: 1px solid var(--card-border); }
.ex-insight__icon { display: inline-flex; width: 25px; height: 25px; align-items: center; justify-content: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: 13px; }
.ex-insight__copy { display: grid; min-width: 0; gap: 2px; }
.ex-insight__copy strong { color: var(--dp-on-surface); font-size: .71875rem; line-height: 1.25; }
.ex-insight__copy small { color: var(--dp-on-surface-variant); font-size: .625rem; line-height: 1.3; }
.ex-insight__value { max-width: 86px; color: var(--dp-on-surface); font-size: .6875rem; font-weight: 750; line-height: 1.25; text-align: right; overflow-wrap: anywhere; }
.ex-insights__empty { margin: 0; padding: 8px 0 0; color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.4; }
.ex-activity__header,.ex-activity__header > div { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.ex-activity__header > div { justify-content: flex-start; }
.ex-activity__header h2 { margin: 0; font-size: .9375rem; font-weight: 750; }
.ex-activity__scope { color: var(--dp-on-surface-variant); font-size: .625rem; font-weight: 800; letter-spacing: .04em; white-space: nowrap; }
.ex-activity__list { display: grid; margin-top: 8px; }
.ex-activity__item { display: grid; width: 100%; grid-template-columns: 26px minmax(0, 1fr); align-items: start; gap: 8px; padding: 9px 0; border: 0; border-top: 1px solid var(--card-border); background: transparent; color: inherit; text-align: left; cursor: pointer; }
.ex-activity__icon { display: inline-flex; width: 25px; height: 25px; align-items: center; justify-content: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: 13px; }
.ex-activity__copy { display: grid; min-width: 0; gap: 2px; }
.ex-activity__copy strong { color: var(--dp-on-surface); font-size: .8125rem; }
.ex-activity__copy > span { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: .8125rem; }
.ex-activity__copy small { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.ex-main-column { display: flex; min-width: 0; flex-direction: column; gap: 12px; }
.ex-recommendations { min-width: 0; }
.ex-recommendations__header { align-items: center; padding-bottom: 10px; }
.ex-recommendations__grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 9px; }
.ex-recommendation { display: grid; min-width: 0; gap: 10px; padding: 11px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.ex-recommendation__top,.ex-recommendation__footer { display: flex; align-items: flex-start; justify-content: space-between; gap: 9px; }
.ex-recommendation__identity { display: grid; min-width: 0; gap: 3px; }
.ex-recommendation__name { color: var(--dp-on-surface); font-size: .875rem; font-weight: 750; line-height: 1.3; overflow-wrap: anywhere; text-decoration: none; }
.ex-recommendation__name:hover,.ex-recommendation__link:hover { text-decoration: underline; text-underline-offset: 2px; }
.ex-recommendation__identity > span,.ex-recommendation__facts { color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.35; }
.ex-recommendation__status { display: inline-flex; flex: 0 0 auto; align-items: center; gap: 4px; color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 700; }
.ex-recommendation__status :deep(.el-icon) { color: #16804a; font-size: 12px; }
.ex-recommendation__facts { display: flex; flex-wrap: wrap; gap: 6px 12px; }
.ex-recommendation__facts > span { display: inline-flex; min-width: 0; align-items: center; gap: 4px; overflow-wrap: anywhere; }
.ex-recommendation__facts :deep(.el-icon) { flex: 0 0 auto; font-size: 12px; }
.ex-recommendation__footer { align-items: end; padding-top: 8px; border-top: 1px solid var(--card-border); }
.ex-recommendation__footer > div { display: grid; gap: 2px; }
.ex-recommendation__footer small { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.ex-recommendation__footer strong { color: var(--dp-on-surface); font-size: .9375rem; }
.ex-recommendation__link { color: var(--dp-on-surface); font-size: .75rem; font-weight: 700; text-decoration: none; }
.ex-recommendations__empty { margin: 0; padding: 14px 0 2px; color: var(--dp-on-surface-variant); font-size: .8125rem; }
.ex-empty { display: grid; justify-items: center; gap: 5px; padding: 32px 12px; color: var(--dp-on-surface-variant); text-align: center; }
.ex-empty strong { color: var(--dp-on-surface); font-size: .875rem; }
.ex-empty span { font-size: .75rem; }
@media (min-width: 420px) { .ex-summary-card { padding: 10px 12px; } }
@media (min-width: 700px) {
    .ex-tabs { flex: 1 1 auto; }
    .ex-tab { flex: 1 1 0; }
    .ex-summary { gap: 10px; }
    .ex-summary-card { min-height: 88px; padding: 10px 14px; }
    .ex-layout { gap: 14px; }
    .ex-side { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ex-card { padding: 14px; }
    .ex-recommendations__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ex-table-wrap { width: calc(100% + 28px); margin: 0 -14px -14px; border-top: 1px solid var(--card-border); border-bottom: 1px solid var(--card-border); }
    .ex-filter-row { flex-direction: row; align-items: center; }
    .ex-filter-row :deep(.el-select) { width: auto; min-width: 130px; flex: 1 1 150px; }
    .ex-filter-row :deep(.el-input) { width: auto; flex: 1 1 280px; }
}
@media (min-width: 700px) { .ex-page__intro { flex-direction: row; justify-content: space-between; gap: 18px; } }
@media (min-width: 900px) { .ex-summary { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
@media (min-width: 1100px) { .ex-exchange-nav { flex-direction: row; align-items: center; gap: 8px; } .ex-page__actions { width: auto; display: flex; flex: 0 0 auto; flex-wrap: wrap; justify-content: flex-end; } .ex-layout { grid-template-columns: minmax(0, 1fr) 270px; } .ex-side { display: flex; flex-direction: column; } }
@media (min-width: 811px) { .ex-table-wrap { display: block; } .ex-listing-cards { display: none; } }
@media (max-width: 1099px) { .ex-page__actions .ex-button { width: 100%; min-height: 40px; } }
@media (max-width: 699px) {
    .ex-tabs { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 5px; overflow: visible; padding: 0; }
    .ex-tab { min-width: 0; justify-content: flex-start; padding: 9px 8px; white-space: normal; line-height: 1.2; }
    .ex-tab__icon { flex: 0 0 auto; }
    .ex-page__actions { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ex-page__actions .ex-button:last-child { grid-column: 1 / -1; }
}
@media (max-width: 699px) { .ex-card__header { align-items: flex-start; flex-direction: column; } }
@media (max-width: 360px) { .ex-summary { grid-template-columns: minmax(0, 1fr); } }
@container (max-width: 810px) { .ex-table-wrap { display: none; } .ex-listing-cards { display: grid; } }
@container (min-width: 811px) { .ex-table-wrap { display: block; } .ex-listing-cards { display: none; } }
</style>
