<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { DataAnalysis, Location, Search, ShoppingCart, Shop, Sell, TrendCharts, Trophy, Files, List, Medal } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import FilterForm from '@/Components/Marketplace/FilterForm.vue';
import BuyerRequestDialog from '@/Components/Modals/BuyerRequestDialog.vue';
import {
    clearMarketplaceDiscoveryContext,
    loadMarketplaceDiscoveryContext,
} from '@/Components/Chat/discoveryResults.js';

const props = defineProps({
    markets: { type: Array, default: () => [] },
    featuredLots: { type: Array, default: () => [] },
    analysis: { type: Object, default: () => ({}) },
    canCreateBuyerRequest: { type: Boolean, default: false },
    buyerRequestOptions: { type: Object, default: () => ({}) },
});

const requestDialogOpen = ref(false);
const page = usePage();
const userId = page.props.auth?.user?.id;
const sessionStorageForDiscovery = (() => {
    try { return globalThis.sessionStorage; } catch { return null; }
})();
const discoveryContext = ref(loadMarketplaceDiscoveryContext(sessionStorageForDiscovery, userId));
const searchDraft = ref('');
const typeDraft = ref('');
const originDraft = ref('');
const search = ref('');
const selectedType = ref('');
const selectedOrigin = ref('');
const currentPage = ref(1);
const pageSize = 10;

const discoveryCriteriaSummary = computed(() => {
    const criteria = discoveryContext.value?.criteria || {};
    const labels = [
        ['coffee_type', 'Coffee'], ['grade', 'Grade'], ['origin_country', 'Origin'],
        ['region', 'Region'], ['processing_method', 'Processing'], ['variety', 'Variety'],
        ['farm_name', 'Farm'], ['seller_name', 'Seller'], ['incoterm', 'Incoterm'],
        ['delivery_destination', 'Delivery'], ['pricing_basis', 'Price basis'], ['query', 'Search'],
    ];
    const parts = labels.filter(([key]) => criteria[key]).map(([key, label]) => `${label}: ${criteria[key]}`);
    if (criteria.minimum_quantity !== undefined) {
        parts.push(`Quantity: ${criteria.minimum_quantity} ${criteria.quantity_unit || 'unit'}`);
    }
    if (criteria.maximum_price !== undefined) {
        parts.push(`Budget: ${criteria.currency || 'currency not specified'} ${criteria.maximum_price}${criteria.price_unit ? `/${criteria.price_unit}` : ''}`);
    }
    return parts.join(' · ');
});

const typeOptions = computed(() => [...new Set(props.markets.map((item) => item.type).filter(Boolean))].sort());
const originOptions = computed(() => [...new Set(props.markets.map((item) => item.origin).filter(Boolean))].sort());
const featuredIds = computed(() => new Set(props.featuredLots.map((item) => Number(item.id))));
const stats = computed(() => {
    const listings = props.markets;
    const liveCount = listings.length;
    const availableCount = listings.filter((item) => Number(item.available_quantity ?? 0) > 0).length;
    const arabicaCount = listings.filter((item) => String(item.type || '').toLowerCase() === 'arabica').length;
    const robustaCount = listings.filter((item) => String(item.type || '').toLowerCase() === 'robusta').length;
    const originsCount = new Set(listings.map((item) => String(item.origin || '').trim().toLowerCase()).filter(Boolean)).size;
    const qualityCount = listings.filter((item) => Number(item.quality_score || 0) > 0).length;
    return [
        { label: 'Live listings', value: liveCount.toLocaleString(), detail: 'Currently published', icon: 'bi-shop-window' },
        { label: 'Available lots', value: availableCount.toLocaleString(), detail: 'With listed quantity available', icon: 'bi-box-seam' },
        { label: 'Arabica listings', value: arabicaCount.toLocaleString(), detail: 'Arabica coffee on the market', icon: 'bi-flower1' },
        { label: 'Robusta listings', value: robustaCount.toLocaleString(), detail: 'Robusta coffee on the market', icon: 'bi-flower2' },
        { label: 'Origins', value: originsCount.toLocaleString(), detail: 'Distinct recorded origins', icon: 'bi-geo-alt' },
        { label: 'Quality assessed', value: qualityCount.toLocaleString(), detail: 'Listings with a recorded score', icon: 'bi-patch-check' },
    ];
});

const filteredMarkets = computed(() => {
    const query = search.value.trim().toLowerCase();
    const discoveryIds = discoveryContext.value?.listingIds?.length
        ? new Set(discoveryContext.value.listingIds)
        : null;
    return props.markets.filter((item) => {
        if (discoveryIds && !discoveryIds.has(Number(item.id))) return false;
        if (selectedType.value && item.type !== selectedType.value) return false;
        if (selectedOrigin.value && item.origin !== selectedOrigin.value) return false;
        if (!query) return true;
        return [item.lot_code, item.name, item.type, item.origin, item.process].filter(Boolean).join(' ').toLowerCase().includes(query);
    });
});

const pageMarkets = computed(() => {
    const start = (currentPage.value - 1) * pageSize;
    return filteredMarkets.value.slice(start, start + pageSize);
});

const typeSummary = computed(() => props.analysis.types || []);
const originSummary = computed(() => props.analysis.origins || []);
const largestOriginVolume = computed(() => Math.max(0, ...originSummary.value.map((item) => Number(item.total_volume_kg) || 0)));

watch([search, selectedType, selectedOrigin], () => { currentPage.value = 1; });

function applyFilters() {
    search.value = searchDraft.value.trim();
    selectedType.value = typeDraft.value;
    selectedOrigin.value = originDraft.value;
}

function clearFilters() {
    clearMarketplaceDiscoveryContext(sessionStorageForDiscovery, userId);
    discoveryContext.value = null;
    searchDraft.value = '';
    typeDraft.value = '';
    originDraft.value = '';
    search.value = '';
    selectedType.value = '';
    selectedOrigin.value = '';
}

function inspectListing(id) {
    router.visit(route('inspection.listing', id));
}

function buyListing(id) {
    router.visit(route('buy.listing', id));
}

function formatQuantity(value) {
    const quantity = Number(value);
    return Number.isFinite(quantity) ? quantity.toLocaleString(undefined, { maximumFractionDigits: 2 }) : '—';
}

function priceLabel(item) {
    if (item.price_per_kg == null || Number(item.price_per_kg) <= 0) return 'Price on request';
    return `${item.currency || 'USD'} ${Number(item.price_per_kg).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} / kg`;
}

function shareWidth(share) {
    return `${Math.min(Math.max(Number(share) || 0, 0), 100)}%`;
}

function originVolumeWidth(value) {
    return shareWidth(largestOriginVolume.value > 0 ? (Number(value || 0) / largestOriginVolume.value) * 100 : 0);
}

</script>

<template>
    <MainLayout title="Coffee Market">
        <Head title="Coffee Market" />
        <div class="market-workspace">
            <header class="market-header">
                <div>
                    <div class="market-title-row">
                        <h1 class="dp-display-md">Coffee Market</h1>
                        <el-tag type="success" effect="plain" round><i class="bi bi-circle-fill market-live-dot" aria-hidden="true" /> Live listings</el-tag>
                    </div>
                    <p class="dp-body-md market-muted">Browse available coffee, compare market terms and continue to inspection or purchase.</p>
                </div>
                <div class="market-header__actions">
                    <el-button v-if="canCreateBuyerRequest" type="primary" @click="requestDialogOpen = true"><el-icon><ShoppingCart /></el-icon>New sourcing request</el-button>
                    <el-button @click="router.visit(route('inventory.index'))"><el-icon><Sell /></el-icon>Sell coffee</el-button>
                </div>
            </header>

            <nav class="market-tabs" aria-label="Market sections">
                <div class="market-tabs__links">
                    <Link :href="route('market.index')" class="market-tab" :class="{ 'is-active': route().current('market.index') }"><el-icon><List /></el-icon>Listings</Link>
                    <Link :href="route('market.request')" class="market-tab" :class="{ 'is-active': route().current('market.request') }"><el-icon><ShoppingCart /></el-icon>Requests</Link>
                    <Link :href="route('market.offer')" class="market-tab" :class="{ 'is-active': route().current('market.offer') }"><el-icon><Sell /></el-icon>Offers</Link>
                    <Link :href="route('auction.index')" class="market-tab" :class="{ 'is-active': route().current('auction.*') }"><el-icon><Trophy /></el-icon>Auctions</Link>
                    <Link :href="route('market.analysis')" class="market-tab" :class="{ 'is-active': route().current('market.analysis') }"><el-icon><DataAnalysis /></el-icon>Analysis</Link>
                    <Link :href="route('market.compare')" class="market-tab" :class="{ 'is-active': route().current('market.compare') }"><el-icon><TrendCharts /></el-icon>Compare</Link>
                </div>
                <span class="market-tabs__note"><el-icon><Files /></el-icon>Physical coffee market</span>
            </nav>

            <div v-if="discoveryContext" class="market-ai-search-context">
                <strong>Listings from your AI search</strong>
                <span v-if="discoveryCriteriaSummary">{{ discoveryCriteriaSummary }}</span>
                <span v-else>Showing the eligible listings returned in your chat search.</span>
            </div>

            <section class="market-stats" aria-label="Market summary">
                <article v-for="stat in stats" :key="stat.label" class="market-stat">
                    <div class="market-stat__top"><span class="market-stat__label">{{ stat.label }}</span><span class="market-stat__icon"><i class="bi" :class="stat.icon" aria-hidden="true"></i></span></div>
                    <strong class="market-stat__value">{{ stat.value }}</strong>
                    <div class="market-stat__meta"><span>{{ stat.detail }}</span></div>
                </article>
            </section>

            <section class="market-card market-listings" aria-label="Available coffee listings">
                <div class="market-card__heading">
                    <div>
                        <h2><el-icon><Shop /></el-icon>Available coffee</h2>
                        <p>Compare listing identity, origin, quality, available quantity and current asking price.</p>
                    </div>
                    <span class="market-count">{{ filteredMarkets.length }} listings</span>
                </div>

                <FilterForm variant="table" apply-label="Search" clear-label="Reset" @submit="applyFilters" @clear="clearFilters">
                    <label class="market-filter-search">
                        <span>Search coffee</span>
                        <el-input v-model="searchDraft" clearable placeholder="Lot, coffee, origin or process">
                            <template #prefix><el-icon><Search /></el-icon></template>
                        </el-input>
                    </label>
                    <label>
                        <span>Coffee type</span>
                        <el-select v-model="typeDraft" clearable placeholder="All types"><el-option v-for="item in typeOptions" :key="item" :label="item" :value="item" /></el-select>
                    </label>
                    <label>
                        <span>Origin</span>
                        <el-select v-model="originDraft" clearable placeholder="All origins"><el-option v-for="item in originOptions" :key="item" :label="item" :value="item" /></el-select>
                    </label>
                </FilterForm>

                <div class="market-table-wrap">
                    <table class="market-table" aria-label="Coffee market listings">
                        <thead>
                            <tr>
                                <th><span><i class="bi bi-cup-hot" aria-hidden="true"></i>Coffee / lot</span></th>
                                <th><span><i class="bi bi-geo-alt" aria-hidden="true"></i>Origin and process</span></th>
                                <th><span><i class="bi bi-award" aria-hidden="true"></i>Quality</span></th>
                                <th><span><i class="bi bi-box-seam" aria-hidden="true"></i>Available</span></th>
                                <th><span><i class="bi bi-currency-dollar" aria-hidden="true"></i>Asking price</span></th>
                                <th class="market-table__actions-head"><span><i class="bi bi-arrow-left-right" aria-hidden="true"></i>Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!pageMarkets.length"><td colspan="6" class="market-table__empty">No live listings match your search.</td></tr>
                            <tr v-for="item in pageMarkets" :key="item.id">
                                <td data-label="Coffee / lot">
                                    <div class="market-coffee-cell">
                                        <strong>{{ item.name || item.type || 'Coffee listing' }}</strong>
                                        <span><i class="bi bi-upc-scan" aria-hidden="true" />{{ item.lot_code || `Listing #${item.id}` }} <el-tag v-if="featuredIds.has(Number(item.id))" size="small" effect="plain">Featured</el-tag></span>
                                    </div>
                                </td>
                                <td data-label="Origin and process">
                                    <strong class="market-origin"><el-icon><Location /></el-icon>{{ item.origin || 'Origin not recorded' }}</strong>
                                    <small>{{ item.process || 'Processing not recorded' }}</small>
                                </td>
                                <td data-label="Quality">
                                    <span class="market-quality"><el-icon><Medal /></el-icon>{{ Number(item.quality_score) > 0 ? `${Number(item.quality_score).toFixed(1)} score` : 'Not recorded' }}</span>
                                    <small>{{ item.type || 'Coffee type not recorded' }}</small>
                                </td>
                                <td data-label="Available">
                                    <strong class="market-quantity">{{ formatQuantity(item.available_quantity ?? item.quantity) }} {{ item.unit || 'kg' }}</strong>
                                    <small>of {{ formatQuantity(item.quantity) }} {{ item.unit || 'kg' }} listed</small>
                                </td>
                                <td data-label="Asking price"><strong class="market-price">{{ priceLabel(item) }}</strong></td>
                                <td data-label="Actions" class="market-table__actions">
                                    <el-button size="small" @click="inspectListing(item.id)">Inspect</el-button>
                                    <el-button size="small" type="primary" @click="buyListing(item.id)"><el-icon><ShoppingCart /></el-icon>Buy now</el-button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="filteredMarkets.length" class="market-pagination">
                    <span>{{ filteredMarkets.length }} matching listings</span>
                    <el-pagination v-model:current-page="currentPage" :page-size="pageSize" :total="filteredMarkets.length" layout="prev, pager, next" background />
                </div>

                <div class="market-mobile-list">
                    <article v-for="item in pageMarkets" :key="`mobile-${item.id}`" class="market-mobile-item">
                        <div class="market-mobile-item__head">
                            <div><strong>{{ item.name || item.type || 'Coffee listing' }}</strong><small>{{ item.lot_code || `Listing #${item.id}` }}</small></div>
                            <el-tag v-if="featuredIds.has(Number(item.id))" size="small" effect="plain">Featured</el-tag>
                        </div>
                        <div class="market-mobile-item__facts">
                            <div><small>Origin</small><strong>{{ item.origin || 'Not recorded' }}</strong></div>
                            <div><small>Available</small><strong>{{ formatQuantity(item.available_quantity ?? item.quantity) }} {{ item.unit || 'kg' }}</strong></div>
                            <div><small>Quality</small><strong>{{ Number(item.quality_score) > 0 ? Number(item.quality_score).toFixed(1) : 'Not recorded' }}</strong></div>
                            <div><small>Price</small><strong>{{ priceLabel(item) }}</strong></div>
                        </div>
                        <div class="market-mobile-item__actions"><el-button size="small" @click="inspectListing(item.id)">Inspect</el-button><el-button type="primary" size="small" @click="buyListing(item.id)">Buy now</el-button></div>
                    </article>
                </div>
            </section>

            <section class="market-insights" aria-label="Market composition">
                <article class="market-card market-insight-card">
                    <div class="market-card__heading"><div><h2><el-icon><DataAnalysis /></el-icon>Coffee by type</h2><p>Published listing share by recorded type.</p></div></div>
                    <div v-if="typeSummary.length" class="market-breakdown">
                        <div v-for="(item, index) in typeSummary" :key="item.label" class="market-breakdown__row" :class="{ 'is-leading': index === 0 }">
                            <div class="market-breakdown__top">
                                <div class="market-breakdown__identity">
                                    <span class="market-breakdown__rank">{{ String(index + 1).padStart(2, '0') }}</span>
                                    <strong>{{ item.label }}</strong>
                                </div>
                                <strong class="market-breakdown__share">{{ Number(item.share || 0).toLocaleString(undefined, { maximumFractionDigits: 1 }) }}%</strong>
                            </div>
                            <div class="market-breakdown__track" role="img" :aria-label="`${item.label}: ${item.count} listings, ${item.share}% of the market`"><span :style="{ width: shareWidth(item.share) }" /></div>
                            <div class="market-breakdown__meta">
                                <span>{{ item.count }} {{ Number(item.count) === 1 ? 'listing' : 'listings' }}</span>
                                <span>Listed volume <strong>{{ formatQuantity(item.total_volume_kg) }} kg</strong></span>
                            </div>
                        </div>
                    </div>
                    <p v-else class="market-empty-copy">Market type insights will appear when listings are available.</p>
                </article>
                <article class="market-card market-insight-card">
                    <div class="market-card__heading"><div><h2><el-icon><Location /></el-icon>Leading origins</h2><p>Origins with the most listed coffee by volume.</p></div></div>
                    <div v-if="originSummary.length" class="market-origin-list">
                        <div v-for="(item, index) in originSummary" :key="item.label" class="market-origin-row">
                            <span class="market-origin-row__rank">{{ String(index + 1).padStart(2, '0') }}</span>
                            <div class="market-origin-row__main">
                                <div class="market-origin-row__identity"><strong>{{ item.label }}</strong><small>{{ item.count }} {{ Number(item.count) === 1 ? 'listing' : 'listings' }}</small></div>
                                <div class="market-origin-row__track" role="img" :aria-label="`${item.label}: ${formatQuantity(item.total_volume_kg)} kilograms listed`"><span :style="{ width: originVolumeWidth(item.total_volume_kg) }" /></div>
                            </div>
                            <div class="market-origin-row__volume"><small>Listed</small><strong>{{ formatQuantity(item.total_volume_kg) }} <span>kg</span></strong></div>
                        </div>
                    </div>
                    <p v-else class="market-empty-copy">Origin insights will appear when listings are available.</p>
                </article>
            </section>
        </div>

        <BuyerRequestDialog v-model="requestDialogOpen" :options="buyerRequestOptions" />
    </MainLayout>
</template>

<style scoped>
.market-workspace { display: flex; flex-direction: column; gap: var(--dp-page-section-gap, 16px); color: var(--dp-on-surface); }
.market-ai-search-context { display: grid; gap: 3px; padding: 10px 12px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.market-ai-search-context strong { color: var(--dp-on-surface); font-size: 12px; }
.market-ai-search-context span { color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.45; overflow-wrap: anywhere; }
.market-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px; }
.market-header h1 { margin: 0; font-family: var(--dp-font-sans); font-size: clamp(1.7rem, 2vw, 2.1rem); font-weight: 750; line-height: 1.2; }
.market-title-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.market-title-row :deep(.el-tag) { display: inline-flex; align-items: center; gap: 6px; color: var(--dp-on-surface); border-color: var(--dp-outline-variant); font-size: 11px; font-weight: 700; }
.market-live-dot { color: var(--dp-primary); font-size: 7px; }
.market-header p { margin: 7px 0 0; color: var(--dp-on-surface-variant); line-height: 1.5; }
.market-muted { color: var(--dp-on-surface-variant); }
.market-header__actions { display: flex; flex-wrap: wrap; gap: 8px; }
.market-header__actions :deep(.el-button) { margin: 0; font-weight: 650; }
.market-tabs { display: flex; min-height: 48px; align-items: center; justify-content: space-between; gap: 12px; padding: 5px 10px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-low); }
.market-tabs__links { display: flex; min-width: 0; align-items: center; gap: 3px; overflow-x: auto; scrollbar-width: none; }
.market-tabs__links::-webkit-scrollbar { display: none; }
.market-tab { display: inline-flex; min-height: 36px; flex: none; align-items: center; gap: 7px; padding: 0 11px; border-radius: 7px; color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.market-tab :deep(.el-icon) { font-size: 14px; }
.market-tab:hover { color: var(--dp-primary); background: var(--dp-surface-container-low); }
.market-tab.is-active { color: var(--dp-on-primary); background: var(--dp-primary); }
.market-tabs__note { display: inline-flex; flex: none; align-items: center; gap: 6px; padding-left: 12px; border-left: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface-variant); font-size: 11px; }
.market-stats { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px; margin: 0; }
.market-stat { display: flex; min-width: 0; min-height: 112px; flex-direction: column; gap: 0; padding: 10px 12px; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); }
.market-stat__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.market-stat__label { color: var(--dp-on-surface-variant); font-size: .8125rem; font-weight: 650; }
.market-stat__value { display: block; margin-top: 5px; overflow: hidden; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.5rem; line-height: 1.1; font-weight: 800; letter-spacing: -.03em; text-overflow: ellipsis; white-space: nowrap; }
.market-stat__value--sm { font-size: 1.05rem; letter-spacing: -.01em; }
.market-stat__value small { color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 600; }
.market-stat__value--tone { color: var(--dp-primary); }
.market-stat__meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 5px; color: var(--dp-on-surface-variant); font-size: .75rem; }
.market-stat__meta strong { color: var(--dp-on-surface-variant); font-family: var(--dp-font-mono); font-size: .6875rem; font-weight: 700; }
.market-stat__icon { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 14px; }
.market-card { min-width: 0; overflow: hidden; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-lowest); }
.market-card__heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 15px 16px; }
.market-card__heading h2 { display: flex; align-items: center; gap: 8px; margin: 0; color: var(--dp-on-surface); font-size: 1.05rem; font-weight: 750; line-height: 1.3; }
.market-card__heading h2 :deep(.el-icon) { color: var(--dp-primary); }
.market-card__heading p { margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.45; }
.market-count { flex: none; color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 650; }
.market-listings > .market-card__heading { padding-bottom: 12px; }
.market-listings :deep(.market-filter-form--table) { grid-template-columns: minmax(0, 1.4fr) minmax(150px, .8fr) minmax(150px, .8fr) max-content max-content; }
.market-table-wrap { width: 100%; overflow: hidden; border-top: 1px solid var(--dp-outline-variant); }
.market-table { width: 100%; border-collapse: collapse; table-layout: fixed; text-align: left; }
.market-table thead { background: var(--dp-surface-container-low); }
.market-table th { padding: 10px 8px; color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 750; letter-spacing: .035em; text-transform: uppercase; }
.market-table th > span { display: flex; min-width: 0; align-items: center; gap: 5px; }
.market-table th > span > i { flex: 0 0 auto; color: var(--dp-primary); font-size: 12px; }
.market-table th:first-child { width: 20%; }
.market-table th:nth-child(2) { width: 18%; }
.market-table th:nth-child(3) { width: 12%; }
.market-table th:nth-child(4) { width: 14%; }
.market-table th:nth-child(5) { width: 17%; }
.market-table th:last-child { width: 19%; }
.market-table td { padding: 10px 8px; border-top: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface); vertical-align: middle; overflow-wrap: anywhere; }
.market-table tbody tr:hover { background: var(--dp-surface-container-low); }
.market-coffee-cell { display: flex; flex-direction: column; gap: 5px; }
.market-coffee-cell > strong { color: var(--dp-on-surface); font-size: 13px; line-height: 1.35; }
.market-coffee-cell > span { display: flex; align-items: center; gap: 5px; color: var(--dp-on-surface-variant); font-family: var(--dp-font-mono); font-size: 10px; }
.market-coffee-cell :deep(.el-tag) { height: 18px; margin-left: 2px; font-size: 9px; }
.market-origin,.market-quality { display: flex; align-items: center; gap: 5px; color: var(--dp-on-surface); font-size: 12px; font-weight: 700; }
.market-origin :deep(.el-icon),.market-quality :deep(.el-icon) { flex: none; color: var(--dp-primary); }
.market-table td small { display: block; margin-top: 4px; color: var(--dp-on-surface-variant); font-size: 10px; line-height: 1.35; }
.market-quantity,.market-price { color: var(--dp-on-surface); font-size: 12px; font-family: var(--dp-font-mono); font-weight: 700; }
.market-table__actions-head { text-align: right; }
.market-table__actions-head > span { justify-content: flex-end; }
.market-table__actions { text-align: right; white-space: nowrap; }
.market-table__actions :deep(.el-button) { min-height: 28px; height: 28px; margin: 0 0 0 3px; padding: 0 7px; font-size: 11px; font-weight: 650; }
.market-table__empty { padding: 30px !important; color: var(--dp-on-surface-variant) !important; text-align: center; }
.market-pagination { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 13px; border-top: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface-variant); font-size: 11px; }
.market-pagination :deep(.el-pagination) { margin-left: auto; }
.market-mobile-list { display: none; }
.market-insights { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: var(--dp-card-gap, 12px); }
.market-insight-card { padding-bottom: 12px; }
.market-breakdown,.market-origin-list { display: flex; flex-direction: column; padding: 0 16px 5px; }
.market-breakdown__row { display: flex; flex-direction: column; gap: 8px; padding: 10px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.market-breakdown__row:last-child { border-bottom: 0; }
.market-breakdown__top,.market-breakdown__identity,.market-breakdown__meta { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; }
.market-breakdown__identity { justify-content: flex-start; }
.market-breakdown__identity > strong { color: var(--dp-on-surface); font-size: 13px; font-weight: 750; }
.market-breakdown__rank { display: grid; width: 25px; height: 25px; flex: 0 0 25px; place-items: center; border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 9px; font-weight: 750; }
.market-breakdown__share { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 12px; font-weight: 750; }
.market-breakdown__track { height: 6px; overflow: hidden; border-radius: 99px; background: var(--dp-surface-container-high); }
.market-breakdown__track span { display: block; height: 100%; border-radius: inherit; background: var(--dp-primary); }
.market-breakdown__row.is-leading .market-breakdown__track span { background: var(--dp-secondary); }
.market-breakdown__meta { color: var(--dp-on-surface-variant); font-size: 10px; }
.market-breakdown__meta > span:last-child { text-align: right; }
.market-breakdown__meta strong { margin-left: 3px; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 10px; }
.market-origin-row { display: grid; grid-template-columns: 28px minmax(0, 1fr) max-content; align-items: center; gap: 10px; padding: 9px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.market-origin-row:last-child { border-bottom: 0; }
.market-origin-row__rank { display: grid; width: 26px; height: 26px; place-items: center; border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 10px; font-weight: 750; }
.market-origin-row__main { display: flex; min-width: 0; flex-direction: column; gap: 7px; }
.market-origin-row__identity { display: flex; min-width: 0; align-items: baseline; justify-content: space-between; gap: 8px; }
.market-origin-row__identity strong { overflow: hidden; color: var(--dp-on-surface); font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }
.market-origin-row__volume { display: flex; flex-direction: column; align-items: flex-end; gap: 3px; }
.market-origin-row__volume strong { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 11px; white-space: nowrap; }
.market-origin-row__volume strong span { color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: 10px; font-weight: 600; }
.market-origin-row small,.market-empty-copy { color: var(--dp-on-surface-variant); font-size: 11px; }
.market-origin-row__track { height: 5px; overflow: hidden; border-radius: 999px; background: var(--dp-surface-container-high); }
.market-origin-row__track span { display: block; height: 100%; border-radius: inherit; background: var(--dp-primary); }
.market-empty-copy { margin: 0; padding: 0 16px 10px; }
@media (max-width: 980px) {
    .market-tabs__note { display: none; }
    .market-listings :deep(.market-filter-form--table) { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .market-listings :deep(.market-filter-form--table) .market-filter-search { grid-column: span 3; }
    .market-table-wrap { display: none; }
    .market-mobile-list { display: grid; gap: 8px; padding: 10px; border-top: 1px solid var(--dp-outline-variant); }
    .market-mobile-item { display: flex; flex-direction: column; gap: 10px; padding: 11px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-lowest); }
    .market-mobile-item__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
    .market-mobile-item__head > div { display: flex; min-width: 0; flex-direction: column; gap: 4px; }
    .market-mobile-item__head strong { color: var(--dp-on-surface); font-size: 13px; }
    .market-mobile-item__head small { color: var(--dp-on-surface-variant); font-family: var(--dp-font-mono); font-size: 10px; }
    .market-mobile-item__facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .market-mobile-item__facts > div { display: flex; min-width: 0; flex-direction: column; gap: 4px; padding: 8px; border-radius: 6px; background: var(--dp-surface-container-low); }
    .market-mobile-item__facts small { color: var(--dp-on-surface-variant); font-size: 10px; }
    .market-mobile-item__facts strong { color: var(--dp-on-surface); font-size: 11px; overflow-wrap: anywhere; }
    .market-mobile-item__actions { display: flex; gap: 7px; }
    .market-mobile-item__actions :deep(.el-button) { flex: 1; margin: 0; }
}
@media (max-width: 700px) {
    .market-header { align-items: flex-start; flex-direction: column; }
    .market-header__actions { width: 100%; }
    .market-header__actions :deep(.el-button) { flex: 1; }
    .market-tabs { padding: 4px; }
    .market-tabs__links { width: 100%; }
    .market-tab { padding: 0 9px; }
    .market-insights { grid-template-columns: 1fr; }
}
@media (max-width: 480px) {
    .market-stats { gap: 8px; }
    .market-stat { min-height: 108px; padding: 10px; }
    .market-stat__top { align-items: flex-start; }
    .market-stat__label { font-size: .75rem; line-height: 1.25; }
    .market-stat__meta { line-height: 1.35; }
    .market-stat__value { font-size: 1.15rem; }
    .market-listings > .market-card__heading { align-items: flex-start; flex-direction: column; gap: 6px; }
    .market-listings :deep(.market-filter-form--table) { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .market-listings :deep(.market-filter-form--table) .market-filter-search { grid-column: 1 / -1; }
    .market-pagination { align-items: flex-start; flex-direction: column; }
    .market-pagination :deep(.el-pagination) { margin-left: 0; }
}
@media (max-width: 1280px) { .market-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 640px) { .market-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
