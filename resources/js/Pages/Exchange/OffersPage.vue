<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Box, ChatDotRound, CircleCheck, Clock, Close, CoffeeCup, Connection, Files, Histogram, Refresh, Search, Shop, Trophy } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import OfferModal from '@/Components/Modals/OfferModal.vue';

const props = defineProps({
    originOptions: { type: Array, default: () => [] },
    coffeeTypeOptions: { type: Array, default: () => [] },
    fobOptions: { type: Array, default: () => [] },
    offers: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    offerStats: { type: Object, default: () => ({}) },
});

const searchQuery = ref(props.filters.search ?? '');
const originFilter = ref(props.filters.origin ?? 'all');
const typeFilter = ref(props.filters.coffee_type ?? 'all');
const activeStatus = ref(props.filters.status ?? 'all');
const offerModalOpen = ref(false);
const selectedOffer = ref(null);

watch(() => props.filters, (filters) => {
    searchQuery.value = filters.search ?? '';
    originFilter.value = filters.origin ?? 'all';
    typeFilter.value = filters.coffee_type ?? 'all';
    activeStatus.value = filters.status ?? 'all';
}, { deep: true });

const navigation = [
    { label: 'Market', route: 'exchange.index', icon: Shop },
    { label: 'Offers', route: 'exchange.offers', icon: Connection },
    { label: 'Auctions', route: 'auction.index', icon: Trophy },
    { label: 'My Trades', route: 'exchange.trades', icon: Refresh },
];

const statusTabs = [
    { label: 'All offers', value: 'all', icon: Files },
    { label: 'Open', value: 'open', icon: Clock },
    { label: 'Pending', value: 'pending', icon: ChatDotRound },
    { label: 'Confirmed', value: 'confirmed', icon: CircleCheck },
    { label: 'Processing', value: 'processing', icon: Refresh },
    { label: 'Shipped', value: 'shipped', icon: Box },
    { label: 'Delivered', value: 'delivered', icon: CircleCheck },
    { label: 'Cancelled', value: 'cancelled', icon: Close },
    { label: 'Bought', value: 'bought', icon: CoffeeCup },
];

const kpis = computed(() => [
    { icon: CoffeeCup, label: 'Open offers', value: Number(props.offerStats.openOffers ?? 0).toLocaleString(), note: 'Available for a buyer response' },
    { icon: ChatDotRound, label: 'Pending', value: Number(props.offerStats.pendingOffers ?? 0).toLocaleString(), note: 'Awaiting a decision' },
    { icon: CircleCheck, label: 'Confirmed', value: Number(props.offerStats.confirmedOffers ?? 0).toLocaleString(), note: 'Accepted offer records' },
    { icon: Histogram, label: 'All offers', value: Number(props.offerStats.totalOffers ?? 0).toLocaleString(), note: 'Across every recorded status' },
]);

const offers = computed(() => props.offers);
const originOptions = computed(() => [
    { value: 'all', label: 'All origins' },
    ...props.originOptions.map((name) => ({ value: name, label: name })),
]);
const typeOptions = computed(() => [
    { value: 'all', label: 'All coffee types' },
    ...props.coffeeTypeOptions.map((name) => ({ value: name, label: name })),
]);

function applyFilters(status = activeStatus.value) {
    activeStatus.value = status;
    router.get(route('exchange.offers'), {
        search: searchQuery.value.trim() || undefined,
        origin: originFilter.value !== 'all' ? originFilter.value : undefined,
        coffee_type: typeFilter.value !== 'all' ? typeFilter.value : undefined,
        status: status !== 'all' ? status : undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function clearFilters() {
    searchQuery.value = '';
    originFilter.value = 'all';
    typeFilter.value = 'all';
    applyFilters('all');
}

function openOfferModal(offer) {
    selectedOffer.value = offer;
    offerModalOpen.value = true;
}

function isOpenStatus(offer) {
    return (offer.status ?? '').toLowerCase() === 'open';
}
</script>

<template>
    <MainLayout title="Coffee Exchange Offers">
        <Head title="Coffee Exchange Offers" />

        <main class="offers-page">
            <header class="offers-heading">
                <div>
                    <span class="offers-eyebrow"><el-icon><Connection /></el-icon>Coffee Exchange</span>
                    <h1 class="dp-display-md">Offers</h1>
                    <p class="dp-body-md">Review coffee offers, compare terms, and continue negotiations with counterparties.</p>
                </div>
                <Link :href="route('exchange.index')" class="offers-button offers-button--quiet">
                    <el-icon><Histogram /></el-icon><span>Browse market</span>
                </Link>
            </header>

            <nav class="offers-nav" aria-label="Coffee Exchange sections">
                <Link
                    v-for="item in navigation"
                    :key="item.route"
                    :href="route(item.route)"
                    class="offers-nav__item"
                    :class="{ 'offers-nav__item--active': route().current(item.route) }"
                    :aria-current="route().current(item.route) ? 'page' : undefined"
                >
                    <el-icon><component :is="item.icon" /></el-icon>
                    <span>{{ item.label }}</span>
                </Link>
            </nav>

            <section class="offers-summary" aria-label="Offer pipeline summary">
                <article v-for="kpi in kpis" :key="kpi.label" class="offers-summary__card">
                    <div class="offers-summary__label"><el-icon><component :is="kpi.icon" /></el-icon><span>{{ kpi.label }}</span></div>
                    <strong>{{ kpi.value }}</strong>
                    <span class="offers-summary__note">{{ kpi.note }}</span>
                </article>
            </section>

            <section class="offers-panel">
                <header class="offers-panel__heading">
                    <div>
                        <h2>Offer activity</h2>
                        <p>{{ offers.length.toLocaleString() }} {{ offers.length === 1 ? 'offer' : 'offers' }} matching your view</p>
                    </div>
                </header>

                <form class="offers-filters" @submit.prevent="applyFilters()">
                    <label class="offers-field offers-field--search">
                        <span>Search offers</span>
                        <el-input v-model="searchQuery" clearable placeholder="Offer number, coffee, or counterparty" aria-label="Search offers">
                            <template #prefix><el-icon><Search /></el-icon></template>
                        </el-input>
                    </label>
                    <label class="offers-field">
                        <span>Origin</span>
                        <el-select v-model="originFilter" aria-label="Filter by origin">
                            <el-option v-for="option in originOptions" :key="option.value" :label="option.label" :value="option.value" />
                        </el-select>
                    </label>
                    <label class="offers-field">
                        <span>Coffee type</span>
                        <el-select v-model="typeFilter" aria-label="Filter by coffee type">
                            <el-option v-for="option in typeOptions" :key="option.value" :label="option.label" :value="option.value" />
                        </el-select>
                    </label>
                    <div class="offers-filter-actions">
                        <button type="submit" class="offers-button offers-button--primary"><el-icon><Search /></el-icon>Search</button>
                        <button type="button" class="offers-button offers-button--quiet" @click="clearFilters"><el-icon><Close /></el-icon>Clear</button>
                    </div>
                </form>

                <nav class="offers-status-tabs" aria-label="Filter offers by status">
                    <button
                        v-for="tab in statusTabs"
                        :key="tab.value"
                        type="button"
                        class="offers-status-tab"
                        :class="{ 'offers-status-tab--active': activeStatus === tab.value }"
                        :aria-pressed="activeStatus === tab.value"
                        @click="applyFilters(tab.value)"
                    >
                        <el-icon><component :is="tab.icon" /></el-icon>
                        <span>{{ tab.label }}</span>
                    </button>
                </nav>

                <div v-if="offers.length" class="offers-table-wrap">
                    <table class="offers-table">
                        <thead>
                            <tr>
                                <th>Coffee and lot</th>
                                <th>Counterparty</th>
                                <th>Quantity and price</th>
                                <th>Status and date</th>
                                <th class="offers-table__actions-heading">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="offer in offers" :key="offer.recordId">
                                <td>
                                    <div class="offers-primary-cell">
                                        <strong>{{ offer.name || 'Coffee offer' }}</strong>
                                        <span class="offers-mono">{{ offer.id }}</span>
                                        <span>{{ offer.origin || 'Origin not specified' }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="offers-primary-cell">
                                        <strong>{{ offer.counterparty }}</strong>
                                        <span>{{ offer.counterpartyNote || 'Counterparty' }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="offers-primary-cell">
                                        <strong class="offers-mono">{{ offer.qty }}</strong>
                                        <span class="offers-price">{{ offer.price }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="offers-primary-cell">
                                        <span class="offers-status" :class="`offers-status--${offer.statusTone}`">{{ offer.status }}</span>
                                        <span>{{ offer.validUntil }}</span>
                                    </div>
                                </td>
                                <td class="offers-table__actions">
                                    <button v-if="isOpenStatus(offer)" type="button" class="offers-button offers-button--primary offers-button--small" @click="openOfferModal(offer)">Make offer</button>
                                    <Link v-else :href="route('exchange.offers.show', offer.recordId)" class="offers-button offers-button--quiet offers-button--small">View offer</Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="offers.length" class="offers-mobile-list">
                    <article v-for="offer in offers" :key="offer.recordId" class="offers-mobile-card">
                        <header class="offers-mobile-card__heading">
                            <div class="offers-primary-cell"><strong>{{ offer.name || 'Coffee offer' }}</strong><span class="offers-mono">{{ offer.id }}</span></div>
                            <span class="offers-status" :class="`offers-status--${offer.statusTone}`">{{ offer.status }}</span>
                        </header>
                        <div class="offers-mobile-card__facts">
                            <div><span>Origin</span><strong>{{ offer.origin || 'Not specified' }}</strong></div>
                            <div><span>Counterparty</span><strong>{{ offer.counterparty }}</strong><small>{{ offer.counterpartyNote }}</small></div>
                            <div><span>Quantity</span><strong>{{ offer.qty }}</strong></div>
                            <div><span>Price</span><strong>{{ offer.price }}</strong></div>
                        </div>
                        <footer class="offers-mobile-card__footer">
                            <span>{{ offer.validUntil }}</span>
                            <button v-if="isOpenStatus(offer)" type="button" class="offers-button offers-button--primary offers-button--small" @click="openOfferModal(offer)">Make offer</button>
                            <Link v-else :href="route('exchange.offers.show', offer.recordId)" class="offers-button offers-button--quiet offers-button--small">View offer</Link>
                        </footer>
                    </article>
                </div>

                <div v-else class="offers-empty">
                    <span class="offers-empty__icon"><el-icon><Files /></el-icon></span>
                    <h3>No offers match these filters</h3>
                    <p>Try another status or clear your search to view available offers.</p>
                    <button type="button" class="offers-button offers-button--quiet" @click="clearFilters">Clear filters</button>
                </div>
            </section>
        </main>

        <OfferModal v-model="offerModalOpen" :offer="selectedOffer" :fob-options="fobOptions" />
    </MainLayout>
</template>

<style scoped>
.offers-page { display: flex; flex-direction: column; gap: 14px; min-width: 0; color: var(--dp-on-surface); }
.offers-heading { display: flex; align-items: flex-start; flex-direction: column; gap: 10px; }
.offers-heading h1 { margin: 4px 0 3px; }
.offers-heading p { margin: 0; color: var(--dp-on-surface-variant); }
.offers-eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--dp-primary); font-size: .6875rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
.offers-nav { display: flex; width: 100%; min-width: 0; align-items: stretch; gap: 4px; padding: 4px; overflow-x: auto; border: 1px solid var(--card-border, var(--dp-outline-variant)); border-radius: 10px; background: var(--dp-surface-container-low); scrollbar-width: thin; }
.offers-nav__item { display: inline-flex; min-height: 40px; flex: 0 0 auto; align-items: center; justify-content: center; gap: 7px; padding: 7px 12px; border: 1px solid transparent; border-radius: 7px; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
.offers-nav__item:hover { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.offers-nav__item--active { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.offers-nav__item--active:hover { background: var(--dp-primary); color: var(--dp-on-primary); }
.offers-summary { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.offers-summary__card,.offers-panel { min-width: 0; border: 1px solid var(--card-border, var(--dp-outline-variant)); border-radius: var(--radius-card, var(--dp-card-radius)); background: var(--dp-surface-container-lowest); box-shadow: none; }
.offers-summary__card { display: grid; min-width: 0; gap: 5px; padding: 10px; }
.offers-summary__label { display: flex; align-items: center; gap: 6px; color: var(--dp-on-surface-variant); font-size: .6875rem; }
.offers-summary__label :deep(.el-icon) { color: var(--dp-primary); font-size: 14px; }
.offers-summary__card > strong { font-size: 1.25rem; line-height: 1.2; font-variant-numeric: tabular-nums; }
.offers-summary__note { color: var(--dp-on-surface-variant); font-size: .625rem; }
.offers-panel { display: flex; min-width: 0; flex-direction: column; gap: 10px; padding: 11px; }
.offers-panel__heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.offers-panel__heading h2 { margin: 0; font-size: .9375rem; font-weight: 750; }
.offers-panel__heading p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .6875rem; }
.offers-filters { display: grid; grid-template-columns: minmax(0, 1fr); align-items: end; gap: 9px; padding: 9px; border: 1px solid var(--card-border, var(--dp-outline-variant)); border-radius: 8px; background: var(--dp-surface-container-low); }
.offers-field { display: grid; min-width: 0; gap: 5px; }
.offers-field > span { color: var(--dp-on-surface-variant); font-size: .625rem; font-weight: 750; letter-spacing: .04em; text-transform: uppercase; }
.offers-field :deep(.el-input__wrapper),.offers-field :deep(.el-select__wrapper) { min-height: 34px; border: 1px solid var(--card-border, var(--dp-outline-variant)); border-radius: 7px; background: var(--dp-surface-container-lowest); box-shadow: none; }
.offers-field :deep(.el-input__wrapper.is-focus),.offers-field :deep(.el-select__wrapper.is-focused) { border-color: var(--dp-primary); box-shadow: 0 0 0 1px var(--dp-primary); }
.offers-field :deep(.el-input__inner),.offers-field :deep(.el-select__selected-item) { color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .75rem; }
.offers-field :deep(.el-input__prefix) { color: var(--dp-on-surface-variant); }
.offers-field :deep(.el-select) { width: 100%; }
.offers-filter-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: center; gap: 6px; }
.offers-button { display: inline-flex; min-height: 34px; align-items: center; justify-content: center; gap: 6px; padding: 7px 10px; border: 1px solid transparent; border-radius: 7px; font-family: var(--dp-font-sans); font-size: .6875rem; font-weight: 750; line-height: 1.15; text-decoration: none; white-space: nowrap; cursor: pointer; transition: background-color .15s ease, border-color .15s ease; }
.offers-button:focus-visible,.offers-status-tab:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: 2px; }
.offers-button--primary { border-color: #000; background: #000; color: #fff; }
.offers-button--primary:hover { border-color: #282828; background: #282828; }
.offers-button--quiet { border-color: var(--card-border, var(--dp-outline-variant)); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.offers-button--quiet:hover { background: var(--dp-surface-container-low); }
.offers-button--small { min-height: 29px; padding: 5px 8px; font-size: .625rem; }
.offers-status-tabs { display: flex; align-items: center; gap: 5px; padding-bottom: 10px; overflow-x: auto; border-bottom: 1px solid var(--card-border, var(--dp-outline-variant)); scrollbar-width: thin; }
.offers-status-tab { display: inline-flex; min-height: 38px; flex: 0 0 auto; align-items: center; justify-content: center; gap: 6px; padding: 6px 9px; border: 1px solid transparent; border-radius: 7px; background: transparent; color: var(--dp-on-surface-variant); font: inherit; font-size: .6875rem; font-weight: 700; white-space: nowrap; cursor: pointer; }
.offers-status-tab:hover { background: var(--dp-surface-container-low); color: var(--dp-on-surface); }
.offers-status-tab--active { border-color: var(--card-border, var(--dp-outline-variant)); background: var(--dp-surface-container-low); color: var(--dp-on-surface); }
.offers-table-wrap { display: none; width: 100%; min-width: 0; overflow-x: auto; }
.offers-table { width: 100%; border-collapse: collapse; table-layout: fixed; text-align: left; font-size: .75rem; }
.offers-table thead { background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); }
.offers-table th { padding: 9px 10px; font-size: .625rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
.offers-table th:first-child { border-radius: 6px 0 0 6px; }
.offers-table th:last-child { border-radius: 0 6px 6px 0; }
.offers-table th:nth-child(1) { width: 26%; }
.offers-table th:nth-child(2) { width: 19%; }
.offers-table th:nth-child(3) { width: 17%; }
.offers-table th:nth-child(4) { width: 20%; }
.offers-table th:nth-child(5) { width: 18%; }
.offers-table tbody tr { border-bottom: 1px solid var(--card-border, var(--dp-outline-variant)); }
.offers-table tbody tr:last-child { border-bottom: 0; }
.offers-table tbody tr:hover { background: var(--dp-surface-container-low); }
.offers-table td { padding: 10px; vertical-align: middle; }
.offers-table__actions-heading,.offers-table__actions { text-align: right; }
.offers-primary-cell { display: grid; min-width: 0; gap: 3px; }
.offers-primary-cell strong { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: .75rem; font-weight: 700; }
.offers-primary-cell > span { overflow-wrap: anywhere; color: var(--dp-on-surface-variant); font-size: .65625rem; }
.offers-primary-cell .offers-price { color: var(--dp-primary); font-weight: 750; }
.offers-mono { font-family: var(--dp-font-mono); font-variant-numeric: tabular-nums; }
.offers-status { display: inline-flex; width: fit-content; align-items: center; padding: 3px 7px; border: 1px solid var(--card-border, var(--dp-outline-variant)); border-radius: 999px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: .59375rem; font-weight: 800; line-height: 1.2; text-transform: capitalize; }
.offers-status--primary,.offers-status--accepted { border-color: color-mix(in srgb, var(--dp-primary) 28%, transparent); background: color-mix(in srgb, var(--dp-primary) 10%, transparent); color: var(--dp-primary); }
.offers-status--secondary { border-color: color-mix(in srgb, var(--dp-secondary) 30%, transparent); background: color-mix(in srgb, var(--dp-secondary) 10%, transparent); color: var(--dp-on-surface); }
.offers-status--tertiary { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.offers-mobile-list { display: grid; gap: 8px; }
.offers-empty { display: grid; justify-items: center; gap: 7px; padding: 30px 12px; text-align: center; }
.offers-empty__icon { display: grid; width: 38px; height: 38px; place-items: center; border-radius: 10px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 18px; }
.offers-empty h3 { margin: 3px 0 0; font-size: .875rem; }
.offers-empty p { margin: 0 0 5px; color: var(--dp-on-surface-variant); font-size: .75rem; }
@media (min-width: 420px) { .offers-summary__card { padding: 12px; } }
@media (min-width: 640px) { .offers-page { gap: 14px; } .offers-heading { align-items: flex-end; flex-direction: row; justify-content: space-between; gap: 18px; } .offers-heading > .offers-button { align-self: auto; } .offers-panel { gap: 12px; padding: 14px; } .offers-mobile-card { padding: 12px; } }
@media (min-width: 761px) { .offers-table-wrap { display: block; } .offers-mobile-list { display: none; } }
@media (min-width: 800px) { .offers-filters { grid-template-columns: minmax(190px, 2fr) minmax(120px, 1fr) minmax(130px, 1fr) auto; } .offers-filter-actions { display: flex; justify-content: flex-end; } }
@media (min-width: 900px) { .offers-summary { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; } }
@media (min-width: 700px) { .offers-nav__item { flex: 1 0 0; } }
@media (max-width: 359px) { .offers-summary { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 760px) { .offers-mobile-card { display: grid; gap: 10px; padding: 10px; border: 1px solid var(--card-border, var(--dp-outline-variant)); border-radius: 8px; background: var(--dp-surface-container-lowest); } .offers-mobile-card__heading,.offers-mobile-card__footer { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; } .offers-mobile-card__facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; } .offers-mobile-card__facts > div { display: grid; min-width: 0; gap: 2px; } .offers-mobile-card__facts span,.offers-mobile-card__facts small { color: var(--dp-on-surface-variant); font-size: .625rem; } .offers-mobile-card__facts strong { overflow-wrap: anywhere; font-size: .6875rem; } .offers-mobile-card__footer { align-items: center; padding-top: 8px; border-top: 1px solid var(--card-border, var(--dp-outline-variant)); color: var(--dp-on-surface-variant); font-size: .625rem; } }
</style>
