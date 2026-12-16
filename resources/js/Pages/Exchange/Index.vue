<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Connection, Refresh, Shop, Trophy, Search, Filter, Close, TrendCharts, CoffeeCup, InfoFilled, Location, Box, PriceTag, Van, Document, View, ShoppingCart, Medal } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import SelectedLotInspection from '@/Components/Exchange/SelectedLotInspection.vue';

const props = defineProps({
  lots: {
    type: Object,
    default: () => ({ data: [], current_page: 1, last_page: 1, total: 0, from: 0, to: 0 }),
  },
  listingStats: {
    type: Object,
    default: () => ({ available_listings: 0, auction_listings: 0, quality_listings: 0 }),
  },
  openOffersCount: { type: Number, default: 0 },
  physicalBenchmarks: { type: Array, default: () => [] },
  exchangeActivities: { type: Array, default: () => [] },
  filterOptions: { type: Object, default: () => ({ types: [], origins: [], processes: [] }) },
  filters: { type: Object, default: () => ({}) },
});

const selectedListingId = ref(null);
const searchOpen = ref(false);
const filterOpen = ref(false);
const searchDraft = ref(props.filters.search ?? '');
const localFilters = ref({
  origin: props.filters.origin ?? '',
  type: props.filters.type ?? '',
  process: props.filters.process ?? '',
});

watch(() => props.filters, (filters) => {
  searchDraft.value = filters.search ?? '';
  localFilters.value = {
    origin: filters.origin ?? '',
    type: filters.type ?? '',
    process: filters.process ?? '',
  };
}, { deep: true });

const listings = computed(() => props.lots?.data ?? []);
const currentPage = computed(() => Number(props.lots?.current_page ?? 1));
const lastPage = computed(() => Number(props.lots?.last_page ?? 1));
const totalListings = computed(() => Number(props.lots?.total ?? listings.value.length));
const listingStats = computed(() => props.listingStats);
const openOffersCount = computed(() => Number(props.openOffersCount ?? 0));
const selectedListing = computed(() =>
  listings.value.find((listing) => listing.id === selectedListingId.value) ?? listings.value[0] ?? null,
);

const tabs = computed(() => [
  { label: 'Market', route: 'exchange.index', icon: Shop, count: totalListings.value ? String(totalListings.value) : null },
  { label: 'Offers', route: 'exchange.offers', icon: Connection, count: props.openOffersCount ? String(props.openOffersCount) : null },
  { label: 'Auctions', route: 'auction.index', icon: Trophy, count: null },
  { label: 'My Trades', route: 'exchange.trades', icon: Refresh, count: null },
]);

function formatQuantity(quantity, unit) {
  if (quantity === null || quantity === undefined || quantity === '') return '—';
  return `${Number(quantity).toLocaleString(undefined, { maximumFractionDigits: 2 })} ${unit || ''}`.trim();
}

function formatAmount(amount, currency = 'USD') {
  if (amount === null || amount === undefined || amount === '') return '—';
  return `${currency} ${Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function listingName(listing) {
  return listing.name || `Coffee listing #${listing.id}`;
}

function listingCode(listing) {
  return listing.lot_code || `Listing #${listing.id}`;
}

function selectListing(listing) {
  selectedListingId.value = listing.id;
}

function openListing(listing, intent = 'inspect') {
  const destination = intent === 'buy'
    ? route('buy.listing', listing.id)
    : route('inspection.listing', listing.id);
  router.visit(destination);
}

function goToPage(page) {
  if (page < 1 || page > lastPage.value || page === currentPage.value) return;
  router.get(route('exchange.index'), { ...props.filters, page }, { preserveScroll: true, preserveState: true });
}

function applyListingFilters() {
  const query = Object.fromEntries(Object.entries({ search: searchDraft.value.trim(), ...localFilters.value }).filter(([, value]) => value));
  router.get(route('exchange.index'), query, { preserveScroll: true, preserveState: true, replace: true });
}

function clearListingFilters() {
  searchDraft.value = '';
  localFilters.value = { origin: '', type: '', process: '' };
  router.get(route('exchange.index'), {}, { preserveScroll: true, preserveState: true, replace: true });
}

function benchmarkWidth(benchmark) {
  const max = Math.max(...props.physicalBenchmarks.map((item) => Number(item.average) || 0), 1);
  return `${Math.max(8, (Number(benchmark.average) / max) * 100)}%`;
}
</script>

<template>
  <MainLayout title="Coffee Exchange">
    <Head title="Coffee Exchange" />

    <main class="ex-page">
      <section class="ex-page__intro">
        <div>
          <div class="ex-eyebrow">Coffee Exchange</div>
          <h1 class="dp-display-md">Available coffee</h1>
          <p class="dp-body-md">Browse active market listings and inspect their available quantity, price, origin, and delivery details.</p>
        </div>
      </section>

      <div class="ex-exchange-nav">
        <nav class="ex-tabs" aria-label="Coffee Exchange sections">
          <Link
            v-for="tab in tabs"
            :key="tab.route"
            :href="route(tab.route)"
            class="ex-tab"
            :class="{ 'ex-tab--active': route().current(tab.route) }"
            :aria-current="route().current(tab.route) ? 'page' : undefined"
          >
            <el-icon class="ex-tab__icon"><component :is="tab.icon" /></el-icon>
            <span>{{ tab.label }}</span>
            <span v-if="tab.count" class="ex-tab__count">{{ tab.count }}</span>
          </Link>
        </nav>
        <div class="ex-page__actions" aria-label="Exchange actions">
          <button type="button" class="ex-button ex-button--quiet" :aria-expanded="searchOpen" @click="searchOpen = !searchOpen"><el-icon><Search /></el-icon>Search</button>
          <button type="button" class="ex-button ex-button--quiet" :aria-expanded="filterOpen" @click="filterOpen = !filterOpen"><el-icon><Filter /></el-icon>Filter</button>
          <Link :href="route('buyer-requests.index')" class="ex-button ex-button--primary">Request coffee</Link>
          <Link :href="route('exchange.offers')" class="ex-button ex-button--quiet">View offers</Link>
          <Link :href="route('exchange.trades')" class="ex-button ex-button--quiet">My trades</Link>
          <Link :href="route('market.index')" class="ex-button ex-button--quiet">Browse market</Link>
        </div>
      </div>

      <section class="ex-summary" aria-label="Market listing summary">
        <article class="ex-summary-card">
          <span class="ex-summary-card__label"><el-icon><CoffeeCup /></el-icon>Available listings</span>
          <strong>{{ listingStats.available_listings.toLocaleString() }}</strong>
          <span class="ex-summary-card__note">Public listings with available stock</span>
        </article>
        <article class="ex-summary-card">
          <span class="ex-summary-card__label"><el-icon><Trophy /></el-icon>Auction listings</span>
          <strong>{{ listingStats.auction_listings.toLocaleString() }}</strong>
          <span class="ex-summary-card__note">Available listings with auction pricing</span>
        </article>
        <article class="ex-summary-card">
          <span class="ex-summary-card__label"><el-icon><Medal /></el-icon>Quality scores</span>
          <strong>{{ listingStats.quality_listings.toLocaleString() }}</strong>
          <span class="ex-summary-card__note">Listings with a recorded quality score</span>
        </article>
        <article class="ex-summary-card">
          <span class="ex-summary-card__label"><el-icon><Connection /></el-icon>Open offers</span>
          <strong>{{ openOffersCount.toLocaleString() }}</strong>
          <span class="ex-summary-card__note">Offers in the current exchange pipeline</span>
        </article>
      </section>

      <section class="ex-layout">
        <article class="ex-card ex-listings">
          <header class="ex-card__header">
            <div>
              <h2>Market listings</h2>
              <p>Showing {{ props.lots?.from ?? 0 }}–{{ props.lots?.to ?? 0 }} of {{ totalListings }} listings</p>
            </div>
          </header>

          <form v-if="searchOpen" class="ex-filter-row ex-search-row" @submit.prevent="applyListingFilters">
            <el-input v-model="searchDraft" clearable placeholder="Search coffee, lot code, origin, or type" aria-label="Search Exchange listings">
              <template #prefix><el-icon><Search /></el-icon></template>
            </el-input>
            <button type="submit" class="ex-button ex-button--primary">Search listings</button>
            <button type="button" class="ex-icon-button" aria-label="Close search" @click="searchOpen = false"><el-icon><Close /></el-icon></button>
          </form>
          <form v-if="filterOpen" class="ex-filter-row" @submit.prevent="applyListingFilters">
            <el-select v-model="localFilters.origin" clearable placeholder="Any origin" aria-label="Filter by origin">
              <el-option v-for="item in filterOptions.origins" :key="item" :label="item" :value="item" />
            </el-select>
            <el-select v-model="localFilters.type" clearable placeholder="Any coffee type" aria-label="Filter by coffee type">
              <el-option v-for="item in filterOptions.types" :key="item" :label="item" :value="item" />
            </el-select>
            <el-select v-model="localFilters.process" clearable placeholder="Any process" aria-label="Filter by process">
              <el-option v-for="item in filterOptions.processes" :key="item" :label="item" :value="item" />
            </el-select>
            <button type="submit" class="ex-button ex-button--primary">Apply filters</button>
            <button type="button" class="ex-button ex-button--quiet" @click="clearListingFilters">Clear</button>
          </form>

          <div v-if="listings.length" class="ex-table-wrap">
            <el-table
              :data="listings"
              class="ex-table"
              table-layout="fixed"
              :row-class-name="({ row }) => row.id === selectedListing?.id ? 'ex-table__row--selected' : ''"
              @row-click="selectListing"
            >
              <el-table-column label="Coffee / lot / origin" width="190">
                <template #default="{ row }">
                  <div class="ex-primary-cell">
                    <strong>{{ listingName(row) }}</strong>
                    <span>{{ listingCode(row) }}</span>
                    <span>{{ [row.origin, row.region].filter(Boolean).join(' · ') || 'Origin not provided' }}</span>
                    <span>{{ [row.type, row.process].filter(Boolean).join(' · ') || 'Coffee details not provided' }}</span>
                  </div>
                </template>
              </el-table-column>

              <el-table-column label="Quality" width="120">
                <template #default="{ row }">
                  <div class="ex-primary-cell">
                    <strong>{{ row.quality_score === null || row.quality_score === undefined ? 'Not scored' : Number(row.quality_score).toFixed(1) }}</strong>
                    <span>{{ [row.grade, row.screen].filter(Boolean).join(' · ') || 'Grade not provided' }}</span>
                  </div>
                </template>
              </el-table-column>

              <el-table-column label="Available / price" width="140">
                <template #default="{ row }">
                  <div class="ex-primary-cell">
                    <strong>{{ formatQuantity(row.quantity, row.unit) }}</strong>
                    <span>{{ formatAmount(row.pricing_type === 'auction' && row.highest_bid !== null ? row.highest_bid : row.price_per_unit, row.currency) }} / {{ row.unit || 'unit' }}</span>
                    <span>{{ row.pricing_type ? row.pricing_type.replaceAll('_', ' ') : 'Listing price' }}</span>
                  </div>
                </template>
              </el-table-column>

              <el-table-column label="Seller / delivery" width="125">
                <template #default="{ row }">
                  <div class="ex-primary-cell">
                    <strong>{{ row.seller_name || 'Seller not provided' }}</strong>
                    <span>{{ row.delivery_location || 'Delivery not specified' }}</span>
                  </div>
                </template>
              </el-table-column>

              <el-table-column label="Actions" width="120">
                <template #default="{ row }">
                  <div class="ex-row-actions ex-row-actions--table" @click.stop>
                    <button type="button" class="ex-action ex-action--inspect" @click="openListing(row, 'inspect')"><el-icon><View /></el-icon><span>Inspect</span></button>
                    <button type="button" class="ex-action ex-action--buy" @click="openListing(row, 'buy')"><el-icon><ShoppingCart /></el-icon><span>Buy Now</span></button>
                  </div>
                </template>
              </el-table-column>
            </el-table>
          </div>

          <div v-if="listings.length" class="ex-listing-cards">
            <article v-for="row in listings" :key="row.id" class="ex-listing-card" @click="selectListing(row)">
              <div class="ex-listing-card__heading"><div class="ex-primary-cell"><strong>{{ listingName(row) }}</strong><span>{{ listingCode(row) }} · {{ row.origin || 'Origin not provided' }}</span><span>{{ [row.type, row.region, row.process].filter(Boolean).join(' · ') || 'Coffee details not provided' }}</span><span>{{ [row.grade, row.screen].filter(Boolean).join(' · ') || 'Grade not provided' }}</span></div><span class="ex-listing-card__score">{{ row.quality_score ?? '—' }}</span></div>
              <div class="ex-listing-card__facts">
                <div><span>Available</span><strong>{{ formatQuantity(row.quantity, row.unit) }}</strong></div>
                <div><span>Price / {{ row.unit || 'unit' }}</span><strong>{{ formatAmount(row.pricing_type === 'auction' && row.highest_bid !== null ? row.highest_bid : row.price_per_unit, row.currency) }}</strong></div>
                <div><span>Seller</span><strong>{{ row.seller_name || 'Not provided' }}</strong></div>
                <div><span>Delivery</span><strong>{{ row.delivery_location || 'Not specified' }}</strong></div>
              </div>
              <div class="ex-row-actions ex-row-actions--card" @click.stop>
                <button type="button" class="ex-action ex-action--inspect" @click="openListing(row, 'inspect')"><el-icon><View /></el-icon><span>Inspect</span></button>
                <button type="button" class="ex-action ex-action--buy" @click="openListing(row, 'buy')"><el-icon><ShoppingCart /></el-icon><span>Buy Now</span></button>
              </div>
            </article>
          </div>

          <div v-else class="ex-empty">
            <strong>No matching market listings</strong>
            <span>Try changing or clearing your search and filters.</span>
          </div>

          <footer v-if="totalListings" class="ex-pagination">
            <span>Page {{ currentPage }} of {{ lastPage }}</span>
            <div class="ex-pagination__actions">
              <button type="button" class="ex-button ex-button--quiet" :disabled="currentPage <= 1" @click="goToPage(currentPage - 1)">Previous</button>
              <button type="button" class="ex-button ex-button--quiet" :disabled="currentPage >= lastPage" @click="goToPage(currentPage + 1)">Next</button>
            </div>
          </footer>

          <SelectedLotInspection v-if="selectedListing" :listing="selectedListing" />
        </article>

        <aside class="ex-side">
          <article class="ex-card ex-benchmarks">
            <header class="ex-benchmark-heading">
              <div><el-icon class="ex-sidebar-icon"><TrendCharts /></el-icon><h2>Live Physical Benchmarks</h2></div>
              <span class="ex-live-badge"><i></i> LIVE FEED</span>
            </header>
            <p class="ex-benchmark-caption">Current asking prices across eligible Exchange listings.</p>
            <div v-if="physicalBenchmarks.length" class="ex-benchmark-list">
              <div v-for="benchmark in physicalBenchmarks" :key="benchmark.type" class="ex-benchmark-item">
                <div class="ex-benchmark-topline"><strong>{{ benchmark.type }}</strong><span>{{ benchmark.listings }} listings</span></div>
                <div class="ex-benchmark-value">{{ formatAmount(benchmark.average, benchmark.currency) }}<small>/{{ benchmark.unit }}</small></div>
                <div class="ex-benchmark-track"><span :style="{ width: benchmarkWidth(benchmark) }"></span></div>
                <div class="ex-benchmark-range"><span>Low {{ formatAmount(benchmark.low, benchmark.currency) }}</span><span>High {{ formatAmount(benchmark.high, benchmark.currency) }}</span></div>
              </div>
            </div>
            <div v-else class="ex-benchmark-empty">No priced physical listings are available for benchmarks.</div>
            <span class="ex-benchmark-source">Source: current public physical listings</span>
          </article>

          <article class="ex-card ex-activity">
            <header class="ex-activity__header">
              <div><el-icon class="ex-sidebar-icon"><Connection /></el-icon><h2>Exchange activity</h2></div>
              <span class="ex-activity__scope">PUBLIC LISTINGS</span>
            </header>
            <div v-if="exchangeActivities.length" class="ex-activity__list">
              <Link
                v-for="activity in exchangeActivities"
                :key="activity.id"
                :href="route('inspection.listing', activity.id)"
                class="ex-activity__item"
              >
                <span class="ex-activity__icon" :class="{ 'ex-activity__icon--auction': activity.type === 'auction' }">
                  <el-icon><component :is="activity.type === 'auction' ? Trophy : CoffeeCup" /></el-icon>
                </span>
                <span class="ex-activity__copy">
                  <strong>{{ activity.type === 'auction' ? 'Auction lot listed' : 'Physical lot listed' }}</strong>
                  <span>{{ activity.name }}</span>
                  <small>{{ [activity.origin, formatQuantity(activity.quantity, activity.unit)].filter(Boolean).join(' · ') }}</small>
                </span>
                <time v-if="activity.occurred_at" class="ex-activity__time" :datetime="activity.occurred_at">{{ activity.time_ago }}</time>
              </Link>
            </div>
            <p v-else class="ex-activity__empty">New public physical listings will appear here.</p>
          </article>

          <article v-if="selectedListing" class="ex-card ex-selected">
            <header class="ex-card__header ex-card__header--compact">
              <div class="ex-sidebar-title">
                <el-icon class="ex-sidebar-icon"><CoffeeCup /></el-icon>
                <div>
                <span class="ex-eyebrow">Selected listing</span>
                <h2>{{ listingName(selectedListing) }}</h2>
                </div>
              </div>
            </header>
            <dl class="ex-details">
              <div><dt><el-icon><Document /></el-icon>Lot code</dt><dd>{{ listingCode(selectedListing) }}</dd></div>
              <div><dt><el-icon><Location /></el-icon>Origin</dt><dd>{{ selectedListing.origin || 'Not provided' }}</dd></div>
              <div><dt><el-icon><Box /></el-icon>Available</dt><dd>{{ formatQuantity(selectedListing.quantity, selectedListing.unit) }}</dd></div>
              <div><dt><el-icon><PriceTag /></el-icon>Price</dt><dd>{{ formatAmount(selectedListing.price_per_unit, selectedListing.currency) }}</dd></div>
              <div><dt><el-icon><Van /></el-icon>Delivery</dt><dd>{{ selectedListing.delivery_location || 'Not specified' }}</dd></div>
            </dl>
            <button type="button" class="ex-button ex-button--primary ex-button--full" @click="openListing(selectedListing, 'inspect')">Inspect listing</button>
          </article>

          <article class="ex-card ex-guidance">
            <span class="ex-guidance__title"><el-icon class="ex-sidebar-icon"><InfoFilled /></el-icon><span class="ex-eyebrow">Coffee Exchange</span></span>
            <h2>Review a listing before you enquire</h2>
            <p>Open a listing to review its full details and available purchase options. Listing information comes from the market record and its linked coffee lot.</p>
            <Link :href="route('exchange.trades')" class="ex-text-link">View my trades</Link>
          </article>
        </aside>
      </section>
    </main>
  </MainLayout>
</template>

<style scoped>
.ex-page { width: 100%; min-width: 0; display: flex; flex-direction: column; gap: 18px; color: var(--dp-on-surface); }
.ex-page__intro { display: flex; align-items: flex-start; justify-content: space-between; flex-direction: column; gap: 12px; }
.ex-exchange-nav { display: flex; flex-direction: column; align-items: stretch; gap: 5px; width: 100%; min-width: 0; padding: 4px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--dp-surface-container-low); }
.ex-page__actions { display: grid; width: 100%; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: center; gap: 5px; }
.ex-page__intro h1 { margin: 4px 0; }
.ex-page__intro p { margin: 0; color: var(--dp-on-surface-variant); }
.ex-eyebrow { color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; }
.ex-tabs { display: flex; flex: 0 0 auto; align-self: stretch; width: 100%; min-width: 0; max-width: 100%; gap: 3px; overflow-x: auto; padding: 0; scrollbar-width: none; }
.ex-tabs::-webkit-scrollbar { display: none; }
.ex-tab { display: inline-flex; flex: 0 0 auto; min-width: 82px; align-items: center; justify-content: center; gap: 7px; padding: 8px 10px; border: 1px solid transparent; border-radius: 7px; color: var(--dp-on-surface-variant); font-size: .78125rem; font-weight: 700; text-decoration: none; white-space: nowrap; transition: background-color .15s ease, color .15s ease, border-color .15s ease; }
.ex-tab:hover:not(.ex-tab--active) { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.ex-tab:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: 2px; }
.ex-tab--active { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.ex-tab__icon { font-size: 15px; }
.ex-tab__count { min-width: 20px; padding: 2px 6px; border-radius: 999px; background: var(--dp-surface-container); color: var(--dp-on-surface-variant); font-size: .65625rem; font-variant-numeric: tabular-nums; text-align: center; }
.ex-tab--active .ex-tab__count { background: rgb(255 255 255 / 16%); color: var(--dp-on-primary); }
.ex-summary { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.ex-summary-card,.ex-card { border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); box-shadow: none; }
.ex-summary-card { display: grid; min-width: 0; gap: 4px; padding: 10px; }
.ex-summary-card__label,.ex-summary-card__note { color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.35; }
.ex-summary-card__label { display: flex; align-items: center; gap: 6px; }
.ex-summary-card__label :deep(.el-icon) { color: var(--dp-primary); font-size: 16px; }
.ex-summary-card strong { color: var(--dp-on-surface); font-size: 1.5rem; line-height: 1.2; }
.ex-layout { display: grid; grid-template-columns: minmax(0, 1fr); align-items: start; gap: 12px; container-type: inline-size; }
.ex-card { min-width: 0; padding: 11px; }
.ex-card__header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 12px; }
.ex-card__header h2 { margin: 0; color: var(--dp-on-surface); font-size: 1rem; font-weight: 750; }
.ex-card__header p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; }
.ex-card__header--compact { align-items: flex-start; }
.ex-filter-row { display: flex; flex-direction: column; align-items: stretch; gap: 8px; margin: 0 0 12px; padding: 10px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-low); }
.ex-filter-row :deep(.el-select) { width: 100%; min-width: 0; }
.ex-filter-row :deep(.el-input) { width: 100%; min-width: 0; }
.ex-icon-button { display: inline-flex; width: 32px; height: 32px; align-items: center; justify-content: center; border: 1px solid var(--card-border); border-radius: var(--radius-control); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); cursor: pointer; }
.ex-table-wrap { display: none; width: 100%; min-width: 0; overflow: hidden; }
.ex-table { width: 100%; --el-table-border-color: var(--card-border); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); --el-table-header-text-color: var(--dp-on-surface-variant); font-size: .875rem; }
.ex-table :deep(th.el-table__cell) { padding: 10px 0; font-size: .75rem; font-weight: 750; text-transform: uppercase; letter-spacing: .035em; }
.ex-table :deep(td.el-table__cell) { padding: 10px 0; }
.ex-table :deep(.cell) { line-height: 1.4; white-space: normal; overflow-wrap: anywhere; }
.ex-table :deep(.ex-table__row--selected td.el-table__cell) { background: var(--dp-surface-container-low); }
.ex-primary-cell { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.ex-primary-cell strong { color: var(--dp-on-surface); font-size: .875rem; font-weight: 700; overflow-wrap: anywhere; }
.ex-primary-cell span,.ex-table__seller { color: var(--dp-on-surface-variant); font-size: .8125rem; overflow-wrap: anywhere; }
.ex-table__value { color: var(--dp-on-surface); font-size: .875rem; font-weight: 700; white-space: nowrap; }
.ex-row-actions,.ex-pagination__actions { display: flex; align-items: center; gap: 6px; }
.ex-row-actions--table { align-items: stretch; flex-direction: column; gap: 5px; }
.ex-row-actions--table .ex-action { min-height: 32px; gap: 4px; padding: 5px 6px; font-size: .6875rem; }
.ex-row-actions--table .ex-action :deep(.el-icon) { font-size: 12px; }
.ex-row-actions--card { display: grid; grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr); gap: 8px; }
.ex-row-actions--card .ex-action { min-height: 40px; }
.ex-action { display: inline-flex; width: 100%; min-width: 0; min-height: 38px; align-items: center; justify-content: center; gap: 6px; padding: 6px 8px; border: 1px solid transparent; border-radius: 8px; font: inherit; font-size: .75rem; font-weight: 750; line-height: 1.2; text-align: center; cursor: pointer; transition: background-color .15s ease, border-color .15s ease, transform .15s ease; }
.ex-action:hover { transform: translateY(-1px); }
.ex-action:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: 2px; }
.ex-action :deep(.el-icon) { flex: 0 0 auto; font-size: 14px; }
.ex-action span { min-width: 0; overflow-wrap: anywhere; }
.ex-action--inspect { border-color: var(--card-border); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.ex-action--inspect:hover { background: var(--dp-surface-container-low); }
.ex-action--buy { border-color: #000; background: #000; color: #fff; }
.ex-action--buy:hover { border-color: #262626; background: #262626; }
.ex-button { display: inline-flex; min-height: 38px; align-items: center; justify-content: center; padding: 7px 11px; border: 1px solid transparent; border-radius: var(--radius-control); font: inherit; font-size: .8125rem; font-weight: 700; line-height: 1.2; text-decoration: none; white-space: nowrap; cursor: pointer; transition: background-color .15s ease, border-color .15s ease; }
.ex-button:disabled { cursor: not-allowed; opacity: .45; }
.ex-button--quiet { border-color: var(--card-border); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.ex-button--quiet:hover:not(:disabled) { background: var(--dp-surface-container-low); }
.ex-button--primary { border-color: #000; background: #000; color: #fff; }
.ex-button--primary:hover:not(:disabled) { background: #262626; border-color: #262626; }
.ex-button--full { width: 100%; }
.ex-pagination { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-top: 12px; color: var(--dp-on-surface-variant); font-size: .75rem; }
.ex-side { display: flex; flex-direction: column; gap: 12px; }
.ex-benchmark-heading,.ex-benchmark-heading > div { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.ex-benchmark-heading h2 { margin: 0; font-size: .9375rem; font-weight: 750; }
.ex-benchmark-heading > div { justify-content: flex-start; }
.ex-sidebar-icon { flex: 0 0 auto; color: var(--dp-on-surface); font-size: 17px; }
.ex-sidebar-title,.ex-guidance__title { display: flex; align-items: center; gap: 8px; }
.ex-sidebar-title h2 { margin-top: 3px; }
.ex-live-badge { display: inline-flex; align-items: center; gap: 5px; color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 800; letter-spacing: .04em; white-space: nowrap; }
.ex-live-badge i { width: 6px; height: 6px; border-radius: 50%; background: #18864b; }
.ex-activity__header,.ex-activity__header > div { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.ex-activity__header > div { justify-content: flex-start; }
.ex-activity__header h2 { margin: 0; font-size: .9375rem; font-weight: 750; }
.ex-activity__scope { color: var(--dp-on-surface-variant); font-size: .625rem; font-weight: 800; letter-spacing: .04em; white-space: nowrap; }
.ex-activity__list { display: grid; margin-top: 8px; }
.ex-activity__item { display: grid; grid-template-columns: 26px minmax(0, 1fr); align-items: start; gap: 8px; padding: 9px 0; border-top: 1px solid var(--card-border); color: inherit; text-decoration: none; }
.ex-activity__item:hover .ex-activity__copy strong { text-decoration: underline; }
.ex-activity__icon { display: inline-flex; width: 25px; height: 25px; align-items: center; justify-content: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: 13px; }
.ex-activity__icon--auction { background: var(--dp-surface-container); }
.ex-activity__copy { display: grid; min-width: 0; gap: 2px; }
.ex-activity__copy strong { color: var(--dp-on-surface); font-size: .8125rem; }
.ex-activity__copy > span { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: .8125rem; }
.ex-activity__copy small { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.ex-activity__time { grid-column: 2; color: var(--dp-on-surface-variant); font-size: .6875rem; }
.ex-activity__empty { margin: 10px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; }
.ex-benchmark-caption { margin: 8px 0 10px; color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.4; }
.ex-benchmark-list { display: grid; gap: 10px; }
.ex-benchmark-item { padding: 9px; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-low); }
.ex-benchmark-topline,.ex-benchmark-range { display: flex; align-items: center; justify-content: space-between; gap: 6px; }
.ex-benchmark-topline strong { font-size: .8125rem; }
.ex-benchmark-topline span,.ex-benchmark-range { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.ex-benchmark-value { margin-top: 4px; font-size: 1.125rem; font-weight: 800; font-variant-numeric: tabular-nums; }
.ex-benchmark-value small { margin-left: 3px; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 500; }
.ex-benchmark-track { height: 4px; margin: 7px 0 5px; overflow: hidden; border-radius: 3px; background: var(--dp-surface-container); }
.ex-benchmark-track span { display: block; height: 100%; border-radius: inherit; background: #1b6e4b; }
.ex-benchmark-empty,.ex-benchmark-source { color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.4; }
.ex-benchmark-source { display: block; margin-top: 9px; }
.ex-listing-cards { display: grid; gap: 9px; }
.ex-selected { display: flex; flex-direction: column; gap: 12px; }
.ex-details { display: grid; gap: 0; margin: 0; }
.ex-details div { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-top: 1px solid var(--card-border); }
.ex-details dt,.ex-details dd { margin: 0; font-size: .8125rem; }
.ex-details dt { display: inline-flex; align-items: center; gap: 6px; }
.ex-details dt :deep(.el-icon) { font-size: 13px; }
.ex-details dt { color: var(--dp-on-surface-variant); }
.ex-details dd { color: var(--dp-on-surface); font-weight: 700; text-align: right; }
.ex-guidance h2 { margin: 5px 0 6px; color: var(--dp-on-surface); font-size: 1rem; }
.ex-guidance p { margin: 0 0 10px; color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.5; }
.ex-text-link { color: #000; font-size: .8125rem; font-weight: 700; text-decoration: none; }
.ex-empty { display: grid; justify-items: center; gap: 5px; padding: 32px 12px; color: var(--dp-on-surface-variant); text-align: center; }
.ex-empty strong { color: var(--dp-on-surface); font-size: .875rem; }
.ex-empty span { font-size: .75rem; }
@media (min-width: 420px) { .ex-summary-card { padding: 12px; } }
@media (min-width: 700px) {
  .ex-tabs { flex: 1 1 auto; }
  .ex-tab { flex: 1 1 0; }
  .ex-summary { gap: 10px; }
  .ex-summary-card { padding: 12px 14px; }
  .ex-layout { gap: 14px; }
  .ex-side { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .ex-card { padding: 14px; }
  .ex-filter-row { flex-direction: row; align-items: center; }
  .ex-filter-row :deep(.el-select) { width: auto; min-width: 130px; flex: 1 1 150px; }
  .ex-filter-row :deep(.el-input) { width: auto; flex: 1 1 280px; }
}
@media (min-width: 700px) { .ex-page__intro { flex-direction: row; justify-content: space-between; gap: 18px; } }
@media (min-width: 1100px) { .ex-exchange-nav { flex-direction: row; align-items: center; gap: 8px; } .ex-page__actions { width: auto; display: flex; flex: 0 0 auto; flex-wrap: wrap; justify-content: flex-end; } }
@media (min-width: 811px) { .ex-table-wrap { display: block; } .ex-listing-cards { display: none; } }
@media (min-width: 900px) { .ex-summary { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
@media (min-width: 1100px) { .ex-layout { grid-template-columns: minmax(0, 1fr) 270px; } .ex-side { display: flex; flex-direction: column; } }
@media (max-width: 1099px) { .ex-page__actions .ex-button { width: 100%; min-height: 40px; } }
@media (max-width: 699px) { .ex-card__header { align-items: flex-start; flex-direction: column; } .ex-pagination { align-items: flex-start; flex-direction: column; } }
@media (max-width: 360px) { .ex-summary { grid-template-columns: minmax(0, 1fr); } }
@container (max-width: 810px) { .ex-table-wrap { display: none; } .ex-listing-cards { display: grid; } }
@container (min-width: 811px) { .ex-table-wrap { display: block; } .ex-listing-cards { display: none; } }
.ex-listing-card { display: grid; gap: 10px; padding: 11px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.ex-listing-card__heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.ex-listing-card__score { display: inline-flex; min-width: 30px; height: 26px; flex: 0 0 auto; align-items: center; justify-content: center; border: 1px solid var(--card-border); border-radius: 6px; font-size: .6875rem; font-weight: 750; }
.ex-listing-card__facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.ex-listing-card__facts div { display: grid; gap: 2px; min-width: 0; }
.ex-listing-card__facts span { color: var(--dp-on-surface-variant); font-size: .75rem; }
.ex-listing-card__facts strong { overflow-wrap: anywhere; font-size: .8125rem; }
</style>
