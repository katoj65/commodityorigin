<script setup>
import { computed, ref, watch } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import { Link } from '@inertiajs/vue3';
import ImportLotsModal from '@/Components/Modals/ImportLotsModal.vue';
import AddLotModal from '@/Components/Modals/AddLotModal.vue';

const props = defineProps({
    lots: { type: Object, default: () => ({ data: [], meta: { total: 0 } }) },
    workspaceLinks: { type: Array, default: () => [] },
    lotImportResult: { type: Object, default: null },
    myListings: { type: Array, default: () => [] },
    receivedOffers: { type: Array, default: () => [] },
    processOptions: { type: Array, default: () => [] },
    coffeeGradeOptions: { type: Array, default: () => [] },
    packagingTypeOptions: { type: Array, default: () => [] },
    varietyOptions: { type: Array, default: () => [] },
    originOptions: { type: Array, default: () => [] },
    currencyOptions: { type: Array, default: () => [] },
    currencyCountries: { type: Object, default: () => ({}) },
    flavorOptions: { type: Array, default: () => [] },
    bodyOptions: { type: Array, default: () => [] },
    acidityOptions: { type: Array, default: () => [] },
    aftertasteOptions: { type: Array, default: () => [] },
    aromaOptions: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const activeTab = ref('all');
const currentPage = ref(1);
const pageSize = 10;
const myListingPage = ref(1);
const myListingPageSize = 5;
const addLotOpen = ref(false);
const importLotsOpen = ref(false);

const corridor = ref({
    greeting: 'My Lots',
    subtitle: 'Review coffee lots, recorded quantities, and marketplace listing status.',
});

const normalizedLots = computed(() => props.lots.data.map((lot) => {
    const market = lot.market ?? null;
    const kilograms = Number(lot.net_weight_kg ?? 0);
    const availableKg = market?.status === 'live' ? Number(market.available_quantity ?? 0) : kilograms;
    const price = market?.price_per_unit ?? lot.price;
    const priceValue = price === null || price === undefined ? null : Number(price);
    const status = market?.status === 'live'
        ? 'Listed'
        : (market?.status?.replaceAll('_', ' ') || lot.status || '—');
    const details = [lot.region, lot.altitude ? `${Number(lot.altitude).toLocaleString()} m` : null].filter(Boolean).join(' · ');

    return {
        id: lot.id,
        isLive: market?.status === 'live',
        code: lot.lot_number,
        lotName: lot.lot_name || 'Unnamed lot',
        coffeeDetails: [lot.variety, lot.grade, lot.process, lot.origin, details].filter(Boolean).join(' · ') || 'Coffee details not recorded',
        recordedQuantity: `${kilograms.toLocaleString()} kg recorded`,
        availableQuantity: market?.status === 'live' ? `${availableKg.toLocaleString()} kg available` : null,
        pricePerKg: priceValue === null ? '—' : `${lot.market?.currency ?? lot.currency ?? 'USD'} ${priceValue.toFixed(2)}`,
        qualityNote: [lot.moisture !== null ? `Moisture ${lot.moisture}%` : null, lot.screen ? `Screen ${lot.screen}` : null]
            .filter(Boolean).join(' · ') || lot.grade || 'No quality details recorded',
        status,
    };
}).sort((first, second) => Number(second.isLive) - Number(first.isLive)));

const exportLots = normalizedLots;
const visibleLots = computed(() => {
    if (activeTab.value === 'listed') return exportLots.value.filter((lot) => lot.isLive);
    if (activeTab.value === 'needs_attention') return exportLots.value.filter((lot) => lot.status.toLowerCase() === 'draft');
    return exportLots.value;
});
const paginatedLots = computed(() => {
    const start = (currentPage.value - 1) * pageSize;
    return visibleLots.value.slice(start, start + pageSize);
});
const paginatedMyListings = computed(() => {
    const start = (myListingPage.value - 1) * myListingPageSize;
    return props.myListings.slice(start, start + myListingPageSize);
});

watch(activeTab, () => {
    currentPage.value = 1;
});
watch(() => props.myListings.length, (count) => {
    myListingPage.value = Math.min(myListingPage.value, Math.max(1, Math.ceil(count / myListingPageSize)));
});

const tabSummaryStats = computed(() => {
    const lots = props.lots.data;
    return [
        { label: 'Total lots', value: props.lots.meta?.total ?? lots.length, detail: 'Your lot records', icon: 'bi-archive' },
        { label: 'Recorded quantity', value: `${lots.reduce((sum, lot) => sum + Number(lot.net_weight_kg ?? 0), 0).toLocaleString()} kg`, detail: 'Net weight across lots', icon: 'bi-box-seam' },
        { label: 'Live listings', value: lots.filter((lot) => lot.market?.status === 'live').length, detail: 'Published on the market', icon: 'bi-shop' },
        { label: 'Draft lots', value: lots.filter((lot) => lot.status === 'draft').length, detail: 'Not yet market ready', icon: 'bi-pencil-square' },
    ];
});

</script>

<template>
    <MainLayout title="Lots">
        <div class="inv-page">
            <header class="inv-hero">
                <div class="inv-hero__top">
                    <div class="inv-hero__text">
                        <p class="inv-eyebrow">
                            Bean Origin <span>/</span> Inventory <span>/</span> Lots
                        </p>
                        <div class="inv-title-row">
                            <h1 class="dp-display-md inv-title">{{ corridor.greeting }}</h1>
                        </div>
                        <p class="dp-body-md inv-subtitle">{{ corridor.subtitle }}</p>
                    </div>

                </div>
            </header>

            <nav class="inv-category-nav" aria-label="Exchange sections and omni command">
                <div class="inv-category-tabs" role="group">
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'all' }"
                        @click="activeTab = 'all'"
                    >
                        <i class="bi bi-archive" aria-hidden="true"></i>
                        <span>All Lots</span>
                        <span class="inv-tab-count">{{ exportLots.length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'listed' }"
                        @click="activeTab = 'listed'"
                    >
                        <i class="bi bi-shop" aria-hidden="true"></i>
                        <span>Listed</span>
                        <span class="inv-tab-count">{{ exportLots.filter((lot) => lot.isLive).length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'needs_attention' }"
                        @click="activeTab = 'needs_attention'"
                    >
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        <span>Drafts</span>
                        <span class="inv-tab-count">{{ exportLots.filter((lot) => lot.status.toLowerCase() === 'draft').length }}</span>
                    </button>
                </div>

                <div class="inv-category-actions">
                    <el-button class="inv-action-button inv-action-button--primary" @click="addLotOpen = true">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Create Lot</span>
                    </el-button>
                </div>
            </nav>

            <section class="inv-tab-summary" aria-label="Lot summary">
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
                <section class="inv-card inv-arbitrage-panel inv-records" aria-label="My lots">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>My Lots</h2>
                        </div>
                        <div class="inv-category-actions">
                            <span class="inv-chip inv-chip--fixed">{{ visibleLots.length }} lots</span>
                            <el-button class="inv-action-button" @click="importLotsOpen = true">
                                <i class="bi bi-upload" aria-hidden="true"></i><span>Upload file</span>
                            </el-button>
                        </div>
                    </div>

                    <div class="inv-table-frame inv-lots-table-frame">
                        <table class="inv-lots-table" aria-label="My lots">
                            <thead>
                                <tr>
                                    <th><i class="bi bi-upc-scan" aria-hidden="true"></i>Lot</th>
                                    <th><i class="bi bi-cup-hot" aria-hidden="true"></i>Coffee and origin</th>
                                    <th><i class="bi bi-box-seam" aria-hidden="true"></i>Quantity</th>
                                    <th><i class="bi bi-shop" aria-hidden="true"></i>Listing</th>
                                    <th class="inv-lots-table__action">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!visibleLots.length">
                                    <td colspan="5" class="inv-lots-table__empty">No lots in this view.</td>
                                </tr>
                                <tr v-for="lot in paginatedLots" :key="lot.id">
                                    <td>
                                        <strong class="inv-mono inv-tone-text">{{ lot.code || `LOT-${lot.id}` }}</strong>
                                        <small>{{ lot.lotName }}</small>
                                    </td>
                                    <td>
                                        <strong>{{ lot.coffeeDetails }}</strong>
                                        <small>{{ lot.qualityNote }}</small>
                                    </td>
                                    <td>
                                        <strong class="inv-mono">{{ lot.recordedQuantity.replace(' recorded', '') }}</strong>
                                        <small v-if="lot.availableQuantity">{{ lot.availableQuantity }}</small>
                                    </td>
                                    <td>
                                        <span class="inv-chip" :class="lot.isLive ? 'inv-chip--fixed' : 'inv-chip--tone'">{{ lot.status }}</span>
                                        <small v-if="lot.pricePerKg !== '—'">{{ lot.pricePerKg }} per kg</small>
                                    </td>
                                    <td class="inv-lots-table__action"><Link :href="route('lot.show', lot.id)" class="inv-link">View</Link></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="inv-mobile-records">
                        <article v-for="lot in paginatedLots" :key="`mobile-${lot.id}`" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <div><strong>{{ lot.code || `LOT-${lot.id}` }}</strong><small>{{ lot.lotName }} · {{ [lot.variety, lot.grade, lot.process].filter(Boolean).join(' · ') }}</small></div>
                                <span class="inv-chip" :class="lot.isLive ? 'inv-chip--fixed' : 'inv-chip--tone'">{{ lot.status }}</span>
                            </div>
                            <div class="inv-mobile-record__grid">
                                <div><small>Coffee</small><strong>{{ lot.coffeeDetails }}</strong></div>
                                <div><small>Quantity</small><strong>{{ lot.recordedQuantity }}</strong></div>
                                <div><small>Available</small><strong>{{ lot.availableQuantity || '—' }}</strong></div>
                                <div><small>Price</small><strong>{{ lot.pricePerKg }}</strong></div>
                            </div>
                            <Link :href="route('lot.show', lot.id)" class="inv-link">View lot</Link>
                        </article>
                        <div v-if="!visibleLots.length" class="inv-empty-state">
                            <i class="bi bi-inbox" aria-hidden="true"></i>
                            <strong>No lots in this view</strong>
                            <span>Create a lot or choose another tab.</span>
                        </div>
                    </div>

                    <div v-if="visibleLots.length > pageSize" class="inv-table-pagination">
                        <span class="inv-table-result-count">
                            Showing {{ (currentPage - 1) * pageSize + 1 }}–{{ Math.min(currentPage * pageSize, visibleLots.length) }} of {{ visibleLots.length }} lots
                        </span>
                        <el-pagination
                            v-model:current-page="currentPage"
                            :page-size="pageSize"
                            :total="visibleLots.length"
                            layout="prev, pager, next"
                            background
                            aria-label="My lots pages"
                        />
                    </div>
                </section>

                <section class="inv-card inv-port-panel" aria-label="Coffee workflow links">
                    <div class="inv-card__head">
                        <div class="inv-card__head-label">
                            <i class="bi bi-diagram-3 inv-tone-text" aria-hidden="true"></i>
                            <span>Coffee workflow</span>
                        </div>
                    </div>
                    <div class="inv-workflow-links">
                        <Link v-for="item in workspaceLinks" :key="item.label" :href="item.href" class="inv-workflow-link">
                            <span class="inv-workflow-link__icon"><i class="bi" :class="item.icon" aria-hidden="true"></i></span>
                            <span class="inv-workflow-link__copy">
                                <strong>{{ item.label }}</strong>
                                <small>{{ item.detail }}</small>
                            </span>
                            <span class="inv-workflow-link__count">{{ item.count }}</span>
                            <i class="bi bi-chevron-right inv-workflow-link__arrow" aria-hidden="true"></i>
                        </Link>
                    </div>
                </section>
            </div>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__left inv-offers-received" aria-label="Offers received for my listings">
                    <div class="inv-card__head">
                        <div class="inv-card__head-label"><i class="bi bi-chat-left-text inv-tone-text" aria-hidden="true"></i><span>Offers received</span></div>
                        <span class="inv-chip inv-chip--fixed"><i class="bi bi-inbox" aria-hidden="true"></i>{{ receivedOffers.length }} offers</span>
                    </div>

                    <div v-if="receivedOffers.length" class="inv-offer-list">
                        <Link v-for="offer in receivedOffers" :key="offer.id" :href="route('offers.show', offer.id)" class="inv-offer-list__item">
                            <span class="inv-offer-list__icon"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
                            <span class="inv-offer-list__main">
                                <span class="inv-offer-list__top"><strong>{{ offer.reference }}</strong><span class="inv-offer-status" :class="`is-${offer.status.toLowerCase()}`"><i class="bi" :class="['Confirmed', 'Delivered'].includes(offer.status) ? 'bi-check-circle-fill' : offer.status === 'Cancelled' ? 'bi-x-circle-fill' : 'bi-clock-fill'" aria-hidden="true"></i>{{ offer.status }}</span></span>
                                <small>{{ offer.buyer }} · {{ offer.listing }}</small>
                                <span class="inv-offer-list__terms">{{ Number(offer.quantity).toLocaleString() }} kg · {{ offer.currency }} {{ Number(offer.unit_price).toLocaleString() }} / kg · Total {{ offer.currency }} {{ Number(offer.total_amount).toLocaleString() }}</span>
                            </span>
                            <i class="bi bi-chevron-right inv-offer-list__arrow" aria-hidden="true"></i>
                        </Link>
                    </div>
                    <div v-else class="inv-empty-state inv-offer-list__empty">
                        <i class="bi bi-inbox" aria-hidden="true"></i>
                        <strong>No offers received yet</strong>
                    </div>
                </section>

                <section class="inv-card inv-split-grid__right inv-records" aria-label="My market listings">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>My Market Listings</h2>
                        </div>
                        <span class="inv-chip inv-chip--fixed">{{ myListings.length }} listings</span>
                    </div>

                    <div class="inv-table-frame inv-offers-table-frame">
                        <table class="inv-offers-table" aria-label="My market listings and status">
                            <thead><tr><th><i class="bi bi-card-list" aria-hidden="true"></i>Listing</th><th><i class="bi bi-box-seam" aria-hidden="true"></i>Quantity</th><th><i class="bi bi-chat-dots" aria-hidden="true"></i>Responses</th><th><i class="bi bi-activity" aria-hidden="true"></i>Status</th></tr></thead>
                            <tbody>
                                <tr v-if="!myListings.length"><td colspan="4" class="inv-lots-table__empty">You have no market listings yet.</td></tr>
                                <tr v-for="offer in paginatedMyListings" :key="offer.id">
                                    <td><strong>{{ offer.reference }}</strong><small>{{ offer.title }} · {{ offer.coffee }}</small><Link :href="route('market-offers.show', offer.id)" class="inv-link">View listing</Link></td>
                                    <td><strong class="inv-mono">{{ Number(offer.quantity).toLocaleString() }} {{ offer.unit }}</strong><small>{{ offer.price === null ? 'Price on request' : `${offer.currency} ${Number(offer.price).toLocaleString()} / ${offer.unit}` }}</small></td>
                                    <td><strong class="inv-mono">{{ offer.offers_count }}</strong><small>buyer responses</small></td>
                                    <td>
                                        <span class="inv-offer-status" :class="`is-${offer.status.toLowerCase().replaceAll(' ', '-')}`">
                                            <i class="bi" :class="offer.status === 'Published' ? 'bi-check-circle-fill' : offer.status === 'Unavailable' || offer.status === 'Expired' ? 'bi-exclamation-circle-fill' : 'bi-clock-fill'" aria-hidden="true"></i>
                                            {{ offer.status }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="inv-mobile-records inv-offers-mobile">
                        <article v-for="offer in paginatedMyListings" :key="`listing-${offer.id}`" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <div><strong>{{ offer.reference }}</strong><small>{{ offer.title }} · {{ offer.coffee }}</small></div>
                                <span class="inv-offer-status" :class="`is-${offer.status.toLowerCase().replaceAll(' ', '-')}`"><i class="bi" :class="offer.status === 'Published' ? 'bi-check-circle-fill' : offer.status === 'Unavailable' || offer.status === 'Expired' ? 'bi-exclamation-circle-fill' : 'bi-clock-fill'" aria-hidden="true"></i>{{ offer.status }}</span>
                            </div>
                            <div class="inv-mobile-record__grid">
                                <div><small>Quantity</small><strong>{{ Number(offer.quantity).toLocaleString() }} {{ offer.unit }}</strong></div>
                                <div><small>Responses</small><strong>{{ offer.offers_count }}</strong></div>
                                <div><small>Available</small><strong>{{ Number(offer.available_quantity).toLocaleString() }} {{ offer.unit }}</strong></div>
                                <div><small>Price</small><strong>{{ offer.price === null ? 'On request' : `${offer.currency} ${offer.price} / ${offer.unit}` }}</strong></div>
                            </div>
                            <Link :href="route('market-offers.show', offer.id)" class="inv-link">View listing</Link>
                        </article>
                        <div v-if="!myListings.length" class="inv-empty-state">
                            <i class="bi bi-tag" aria-hidden="true"></i>
                            <strong>No market listings yet</strong>
                        </div>
                    </div>
                    <div v-if="myListings.length > myListingPageSize" class="inv-table-pagination">
                        <span class="inv-table-result-count">
                            Showing {{ (myListingPage - 1) * myListingPageSize + 1 }}–{{ Math.min(myListingPage * myListingPageSize, myListings.length) }} of {{ myListings.length }} listings
                        </span>
                        <el-pagination
                            v-model:current-page="myListingPage"
                            :page-size="myListingPageSize"
                            :total="myListings.length"
                            layout="prev, pager, next"
                            background
                            aria-label="My market listing pages"
                        />
                    </div>
                </section>
            </div>

            <ImportLotsModal v-model="importLotsOpen" :lot-import-result="lotImportResult" />
            <AddLotModal
                v-model="addLotOpen"
                return-to-index
                :process-options="processOptions"
                :coffee-grade-options="coffeeGradeOptions"
                :packaging-type-options="packagingTypeOptions"
                :variety-options="varietyOptions"
                :origin-options="originOptions"
                :currency-options="currencyOptions"
                :currency-countries="currencyCountries"
                :flavor-options="flavorOptions"
                :body-options="bodyOptions"
                :acidity-options="acidityOptions"
                :aftertaste-options="aftertasteOptions"
                :aroma-options="aromaOptions"
            />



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
.inv-tab-summary__item { display: flex; min-width: 0; min-height: 58px; align-items: center; gap: 9px; padding: 8px 10px; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); }
.inv-tab-summary__icon { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border: 1px solid var(--card-border); border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 13px; }
.inv-tab-summary__copy { display: grid; min-width: 0; flex: 1; grid-template-columns: minmax(0, 1fr) auto; align-items: baseline; gap: 2px 8px; }
.inv-tab-summary__label { overflow: hidden; color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 650; line-height: 1.2; text-overflow: ellipsis; white-space: nowrap; }
.inv-tab-summary__copy strong { grid-column: 2; grid-row: 1; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1rem; line-height: 1.1; font-weight: 800; white-space: nowrap; }
.inv-tab-summary__copy small { grid-column: 1 / -1; color: var(--dp-on-surface-variant); font-size: .625rem; line-height: 1.2; }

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
.inv-arbitrage-panel { grid-column: span 8; }
.inv-port-panel { grid-column: span 4; }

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

.inv-workflow-links { display: flex; flex-direction: column; }
.inv-workflow-link { display: flex; min-width: 0; align-items: center; gap: 9px; padding: 9px 0; border-bottom: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface); text-decoration: none; }
.inv-workflow-link:last-child { border-bottom: 0; }
.inv-workflow-link:hover .inv-workflow-link__copy strong { color: var(--dp-primary); }
.inv-workflow-link__icon { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border: 1px solid var(--card-border); border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 13px; }
.inv-workflow-link__copy { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 2px; }
.inv-workflow-link__copy strong { font-size: .75rem; line-height: 1.2; }
.inv-workflow-link__copy small { color: var(--dp-on-surface-variant); font-size: .625rem; }
.inv-workflow-link__count { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .8125rem; font-weight: 750; }
.inv-workflow-link__arrow { color: var(--dp-on-surface-variant); font-size: .6875rem; }

.inv-table-frame { width: 100%; overflow: hidden; background: var(--dp-surface-container-lowest); }
.inv-lots-table { width: 100%; border-collapse: collapse; table-layout: fixed; text-align: left; }
.inv-lots-table th { padding: 10px 8px; border-bottom: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 750; text-transform: uppercase; }
.inv-lots-table th i { margin-right: 5px; color: var(--dp-primary); }
.inv-lots-table th:first-child { width: 18%; }
.inv-lots-table th:nth-child(2) { width: 31%; }
.inv-lots-table th:nth-child(3) { width: 17%; }
.inv-lots-table th:nth-child(4) { width: 22%; }
.inv-lots-table th:last-child { width: 12%; }
.inv-lots-table td { padding: 9px 8px; border-bottom: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface); font-size: .75rem; vertical-align: middle; overflow-wrap: anywhere; }
.inv-lots-table td strong { display: block; line-height: 1.35; }
.inv-lots-table td small { display: block; margin-top: 3px; color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.35; }
.inv-lots-table tbody tr:hover { background: var(--dp-surface-container-low); }
.inv-lots-table__action { text-align: right; white-space: nowrap; }
.inv-lots-table__empty { padding: 28px !important; color: var(--dp-on-surface-variant) !important; text-align: center; }
.inv-offers-table { width: 100%; border-collapse: collapse; table-layout: fixed; text-align: left; }
.inv-offers-table th { padding: 9px 7px; border-bottom: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: .625rem; font-weight: 750; text-transform: uppercase; }
.inv-offers-table th i { margin-right: 4px; color: var(--dp-primary); }
.inv-offers-table th:first-child { width: 39%; }
.inv-offers-table th:nth-child(2) { width: 25%; }
.inv-offers-table th:nth-child(3) { width: 15%; }
.inv-offers-table th:last-child { width: 21%; }
.inv-offers-table td { padding: 8px 7px; border-bottom: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface); font-size: .6875rem; vertical-align: middle; overflow-wrap: anywhere; }
.inv-offers-table td strong { display: block; line-height: 1.35; }
.inv-offers-table td small { display: block; margin-top: 3px; color: var(--dp-on-surface-variant); font-size: .625rem; line-height: 1.3; }
.inv-offers-table tbody tr:hover { background: var(--dp-surface-container-low); }
.inv-offer-status { display: inline-flex; align-items: center; gap: 5px; padding: 4px 7px; border: 1px solid transparent; border-radius: 999px; font-size: .625rem; font-weight: 750; line-height: 1.2; white-space: nowrap; }
.inv-offer-status.is-published { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-offer-status.is-unavailable,.inv-offer-status.is-expired { border-color: var(--dp-error); background: var(--dp-error-container); color: var(--dp-on-error-container); }
.inv-offer-status.is-draft,.inv-offer-status.is-pending { border-color: var(--dp-outline-variant); background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); }
.inv-offer-list { display: flex; min-height: 0; flex-direction: column; }
.inv-offer-list__item { display: flex; min-width: 0; align-items: center; gap: 9px; padding: 10px 12px; border-bottom: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface); text-decoration: none; }
.inv-offer-list__item:last-child { border-bottom: 0; }
.inv-offer-list__item:hover { background: var(--dp-surface-container-low); }
.inv-offer-list__icon { display: grid; width: 29px; height: 29px; flex: 0 0 29px; place-items: center; border: 1px solid var(--dp-outline-variant); border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); }
.inv-offer-list__main { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 3px; }
.inv-offer-list__top { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 7px; }
.inv-offer-list__top > strong { overflow: hidden; font-family: var(--dp-font-mono); font-size: .6875rem; text-overflow: ellipsis; white-space: nowrap; }
.inv-offer-list__main > small { overflow: hidden; color: var(--dp-on-surface-variant); font-size: .625rem; text-overflow: ellipsis; white-space: nowrap; }
.inv-offer-list__terms { color: var(--dp-on-surface); font-size: .625rem; line-height: 1.35; }
.inv-offer-list__arrow { flex: 0 0 auto; color: var(--dp-on-surface-variant); font-size: .6875rem; }
.inv-offer-status.is-open,.inv-offer-status.is-confirmed,.inv-offer-status.is-delivered { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-offer-status.is-pending,.inv-offer-status.is-processing,.inv-offer-status.is-shipped { border-color: var(--dp-outline-variant); background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); }
.inv-offer-status.is-cancelled { border-color: var(--dp-error); background: var(--dp-error-container); color: var(--dp-on-error-container); }
.inv-offer-list__empty { min-height: 150px; }
.inv-row-primary { color: var(--dp-on-surface); font-weight: 700; }
.inv-row-secondary { display: block; margin-top: 2px; color: var(--dp-on-surface-variant); font-size: .75rem; }
:deep(.inv-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .875rem; }
:deep(.inv-el-table td.el-table__cell) { height: 58px; }
:deep(.inv-el-table .cell) { white-space: normal; overflow-wrap: anywhere; line-height: 1.35; }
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
.inv-empty-state { display: flex; min-height: 150px; align-items: center; justify-content: center; flex-direction: column; gap: 6px; color: var(--dp-on-surface-variant); text-align: center; }
.inv-empty-state i { color: var(--dp-primary); font-size: 22px; }
.inv-empty-state strong { color: var(--dp-on-surface); font-size: .875rem; }
.inv-empty-state span { font-size: .75rem; }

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
    .inv-arbitrage-panel, .inv-port-panel { grid-column: span 12; }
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
