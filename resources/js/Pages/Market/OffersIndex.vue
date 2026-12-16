<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight, Box, Calendar, ChatLineRound, CollectionTag, CoffeeCup, Document, Filter,
    Plus, Refresh, Search, ShoppingBag, User,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import FilterForm from '@/Components/Marketplace/FilterForm.vue';

const props = defineProps({
    offers: { type: Object, default: () => ({ data: [], current_page: 1, last_page: 1, total: 0 }) },
    myOffers: { type: Object, default: () => ({ data: [], current_page: 1, last_page: 1, total: 0 }) },
    enquiries: { type: Object, default: () => ({ data: [], current_page: 1, last_page: 1, total: 0 }) },
    stats: { type: Object, default: () => ({ active_offers: 0, my_offers: 0, open_enquiries: 0, awaiting_response: 0 }) },
    filters: { type: Object, default: () => ({}) },
    view: { type: String, default: 'discover' },
});

const form = reactive({
    search: props.filters.search || '',
    type: props.filters.type || '',
    origin: props.filters.origin || '',
    region: props.filters.region || '',
    grade: props.filters.grade || '',
    process: props.filters.process || '',
    seller: props.filters.seller || '',
    min_price: props.filters.min_price || '',
    max_price: props.filters.max_price || '',
    min_quantity: props.filters.min_quantity || '',
    max_quantity: props.filters.max_quantity || '',
    quality_min: props.filters.quality_min || '',
    sort: props.filters.sort || 'recent',
    status: props.filters.status || '',
    market_id: props.filters.market_id || '',
});

const filterKeys = computed(() => props.view === 'discover'
    ? ['search', 'type', 'origin', 'region', 'grade', 'process', 'seller', 'min_price', 'max_price', 'min_quantity', 'max_quantity', 'quality_min', 'sort']
    : ['search', 'status', ...(props.view === 'enquiries' ? ['market_id'] : [])]);
const activeFilterCount = computed(() => filterKeys.value
    .filter((key) => key !== 'sort' && String(form[key] ?? '').trim() !== '').length);
const advancedFilterCount = computed(() => ['region', 'process', 'seller', 'min_price', 'max_price', 'min_quantity', 'max_quantity', 'quality_min']
    .filter((key) => String(form[key] ?? '').trim() !== '').length);
const filterDialogVisible = ref(false);
const currentData = computed(() => props.view === 'mine' ? props.myOffers : props.view === 'enquiries' ? props.enquiries : props.offers);
const viewTitle = computed(() => ({ discover: 'Discover coffee', mine: 'My offers', enquiries: 'Enquiries & negotiations' }[props.view] || 'Discover coffee'));
const viewRoute = () => route(props.view === 'mine' ? 'offers.mine' : props.view === 'enquiries' ? 'offers.enquiries' : 'offers.index');

const parameters = (extra = {}) => {
    const values = {};
    filterKeys.value.forEach((key) => {
        const value = form[key];
        if (value !== '' && value !== null && value !== undefined) values[key] = value;
    });
    return { ...values, ...extra };
};
const applyFilters = () => router.get(viewRoute(), parameters(), {
    preserveScroll: true,
    preserveState: true,
    replace: true,
    onSuccess: () => { filterDialogVisible.value = false; },
});
const clearFilters = () => {
    Object.keys(form).forEach((key) => { form[key] = key === 'sort' ? 'recent' : ''; });
    router.get(viewRoute(), {}, {
        preserveScroll: true,
        replace: true,
        onSuccess: () => { filterDialogVisible.value = false; },
    });
};
const visitPage = (page) => {
    const pageKey = props.view === 'mine' ? 'mine_page' : props.view === 'enquiries' ? 'enquiries_page' : 'page';
    router.get(viewRoute(), parameters({ [pageKey]: page }), { preserveScroll: true, preserveState: true });
};
const number = (value) => Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 2 });
const price = (offer) => offer.price == null ? 'Price on request' : `${offer.currency || 'USD'} ${Number(offer.price).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} / ${offer.unit}`;
const requestPrice = (request) => request.proposed_price == null ? '—' : `${request.currency || 'USD'} ${Number(request.proposed_price).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} / ${request.unit}`;
const statusLabel = (status) => String(status || 'unknown').replaceAll('_', ' ');
const dateLabel = (value) => value ? new Date(value).toLocaleDateString() : '—';
const actionClass = (status) => ['published', 'live'].includes(status) ? 'is-live' : ['withdrawn', 'rejected', 'cancelled', 'expired'].includes(status) ? 'is-closed' : 'is-muted';
const withdraw = (offer) => {
    if (window.confirm(`Withdraw offer ${offer.reference}? Existing enquiries and agreements will remain available.`)) {
        router.post(route('offers.withdraw', offer.id), {}, { preserveScroll: true });
    }
};
</script>

<template>
    <MainLayout title="Offers">
        <Head title="Offers" />
        <main class="offers-workspace">
            <header class="workspace-header">
                <div>
                    <p class="workspace-kicker dp-label-md">Marketplace <span>/</span> Trading workspace</p>
                    <h1 class="dp-display-md">Offers</h1>
                    <p class="dp-body-md">Discover coffee, publish commercial offers and manage negotiations.</p>
                </div>
                <div class="workspace-create">
                    <Link :href="route('inventory.index')" class="ow-button ow-button--primary"><el-icon><Plus /></el-icon>Create an offer</Link>
                    <small>Publish an offer when creating a lot from a processing batch.</small>
                </div>
            </header>

            <section class="workspace-stats" aria-label="Offer workspace summary">
                <article><span class="stat-icon"><el-icon><Box /></el-icon></span><div><small>Active offers</small><strong>{{ number(stats.active_offers) }}</strong></div></article>
                <article><span class="stat-icon"><el-icon><CollectionTag /></el-icon></span><div><small>My offers</small><strong>{{ number(stats.my_offers) }}</strong></div></article>
                <article><span class="stat-icon"><el-icon><ChatLineRound /></el-icon></span><div><small>Open enquiries</small><strong>{{ number(stats.open_enquiries) }}</strong></div></article>
                <article><span class="stat-icon"><el-icon><Calendar /></el-icon></span><div><small>Awaiting my response</small><strong>{{ number(stats.awaiting_response) }}</strong></div></article>
            </section>

            <section class="workspace-navigation" aria-label="Marketplace navigation">
                <nav class="workspace-tabs" aria-label="Offer workspace views">
                    <Link v-for="tab in [
                        { id: 'discover', label: 'Discover', count: stats.active_offers, icon: Search, route: 'offers.index' },
                        { id: 'mine', label: 'My Offers', count: stats.my_offers, icon: CollectionTag, route: 'offers.mine' },
                        { id: 'enquiries', label: 'Enquiries', count: stats.open_enquiries, icon: ChatLineRound, route: 'offers.enquiries' },
                    ]" :key="tab.id" :href="route(tab.route)" class="workspace-tab" :class="{ 'is-active': view === tab.id }" :aria-current="view === tab.id ? 'page' : undefined">
                        <el-icon class="workspace-tab__icon"><component :is="tab.icon" /></el-icon>
                        <span class="workspace-tab__label">{{ tab.label }}</span>
                        <small>{{ number(tab.count) }}</small>
                    </Link>
                </nav>
                <nav class="workspace-shortcuts" aria-label="Related marketplace pages">
                    <Link :href="route('market.index')" class="workspace-shortcut"><el-icon><CoffeeCup /></el-icon><span>Browse coffee</span></Link>
                    <Link :href="route('sample-requests.index')" class="workspace-shortcut"><el-icon><Box /></el-icon><span>Samples</span></Link>
                    <Link :href="route('buyer-requests.index')" class="workspace-shortcut"><el-icon><Document /></el-icon><span>Purchase requests</span></Link>
                    <Link :href="route('exchange.trades')" class="workspace-shortcut"><el-icon><ShoppingBag /></el-icon><span>My trades</span></Link>
                </nav>
            </section>

            <el-dialog v-model="filterDialogVisible" class="offers-filter-dialog" width="680px" align-center append-to-body :close-on-click-modal="false">
                <template #header>
                    <div class="filter-dialog__header">
                        <span class="filter-dialog__icon"><el-icon><Filter /></el-icon></span>
                        <div><h2>{{ view === 'discover' ? 'More offer filters' : view === 'mine' ? 'Filter your offers' : 'Filter negotiations' }}</h2><p>{{ view === 'discover' ? 'Refine by region, seller, quality and commercial range.' : 'Find the records you need in this workspace.' }}</p></div>
                    </div>
                </template>

                <form class="filter-dialog-form" @submit.prevent="applyFilters">
                    <template v-if="view === 'discover'">
                        <section class="filter-dialog-section">
                            <div class="filter-dialog-section__heading"><h3>Additional criteria</h3><span>Quantity is shown in each offer’s listed unit</span></div>
                            <div class="filter-dialog-grid">
                                <label><span>Region</span><el-input v-model="form.region" size="small" placeholder="e.g. Central" clearable /></label>
                                <label><span>Processing</span><el-input v-model="form.process" size="small" placeholder="Washed, natural…" clearable /></label>
                                <label><span>Seller</span><el-input v-model="form.seller" size="small" placeholder="Seller name" clearable /></label>
                                <label><span>Minimum quantity</span><el-input v-model="form.min_quantity" size="small" type="number" min="0" placeholder="No minimum" /></label>
                                <label><span>Maximum quantity</span><el-input v-model="form.max_quantity" size="small" type="number" min="0" placeholder="No maximum" /></label>
                                <label><span>Minimum price</span><el-input v-model="form.min_price" size="small" type="number" min="0" placeholder="No minimum" /></label>
                                <label><span>Maximum price</span><el-input v-model="form.max_price" size="small" type="number" min="0" placeholder="No maximum" /></label>
                                <label><span>Minimum cup score</span><el-input v-model="form.quality_min" size="small" type="number" min="0" max="100" placeholder="Any recorded score" /></label>
                                <label><span>Sort by</span><el-select v-model="form.sort" size="small"><el-option label="Recently published" value="recent" /><el-option label="Price: low to high" value="price_asc" /><el-option label="Price: high to low" value="price_desc" /><el-option label="Most available" value="quantity_desc" /></el-select></label>
                            </div>
                        </section>
                    </template>
                    <template v-else>
                        <section class="filter-dialog-section">
                            <div class="filter-dialog-section__heading"><h3>Search</h3></div>
                            <el-input v-model="form.search" size="small" :placeholder="view === 'enquiries' ? 'Request reference, coffee or participant' : 'Coffee or physical lot reference'" clearable aria-label="Search workspace">
                                <template #prefix><el-icon><Search /></el-icon></template>
                            </el-input>
                        </section>
                        <section class="filter-dialog-section">
                            <div class="filter-dialog-section__heading"><h3>Refine results</h3></div>
                            <div class="filter-dialog-grid filter-dialog-grid--compact">
                                <label><span>Status</span><el-select v-model="form.status" size="small" clearable placeholder="All statuses"><el-option v-for="status in (view === 'mine' ? ['published', 'unavailable', 'expired', 'withdrawn', 'draft', 'closed'] : ['published', 'pending', 'negotiating', 'agreement_preparation', 'pending_signatures', 'pending_due_diligence', 'awaiting_information', 'due_diligence_approved', 'acknowledged', 'rejected', 'closed', 'cancelled'])" :key="status" :label="statusLabel(status)" :value="status" /></el-select></label>
                                <label v-if="view === 'enquiries'"><span>Offer / listing ID</span><el-input v-model="form.market_id" size="small" type="number" min="1" placeholder="Any offer" /></label>
                            </div>
                        </section>
                    </template>
                </form>

                <template #footer>
                    <div class="filter-dialog__footer">
                        <span>{{ activeFilterCount }} active {{ activeFilterCount === 1 ? 'filter' : 'filters' }}</span>
                        <div><el-button class="filter-dialog__reset" text @click="clearFilters"><el-icon><Refresh /></el-icon>Reset</el-button><el-button @click="filterDialogVisible = false">Cancel</el-button><el-button type="primary" @click="applyFilters">Apply filters</el-button></div>
                    </div>
                </template>
            </el-dialog>

            <section class="workspace-content">
                <div class="workspace-content__heading">
                    <div class="workspace-content__heading-copy">
                        <div><h2>{{ viewTitle }}</h2><p v-if="view === 'discover'">Compare published lots and current seller terms.</p><p v-else-if="view === 'mine'">Track your published lots and incoming buyer interest.</p><p v-else>Listing-specific commercial conversations you participate in.</p></div>
                    </div>
                    <span>{{ number(currentData.total) }} {{ view === 'enquiries' ? 'conversations' : view === 'mine' ? 'offers' : 'available offers' }}</span>
                </div>
                <FilterForm v-if="view === 'discover'" variant="table" @submit="applyFilters" @clear="clearFilters">
                    <label><span>Search coffee</span><el-input v-model="form.search" size="small" clearable placeholder="Coffee, lot reference or seller" aria-label="Search coffee offers"><template #prefix><el-icon><Search /></el-icon></template></el-input></label>
                    <label><span>Coffee type</span><el-select v-model="form.type" size="small" clearable placeholder="Any type" aria-label="Filter by coffee type"><el-option label="Arabica" value="Arabica" /><el-option label="Robusta" value="Robusta" /></el-select></label>
                    <label><span>Origin</span><el-input v-model="form.origin" size="small" clearable placeholder="Country" aria-label="Filter by origin" /></label>
                    <label><span>Grade</span><el-input v-model="form.grade" size="small" clearable placeholder="Any grade" aria-label="Filter by grade" /></label>
                    <template #actions>
                        <el-button class="offers-more-filters" native-type="button" @click="filterDialogVisible = true"><el-icon><Filter /></el-icon>More filters<span v-if="advancedFilterCount" class="workspace-filter-button__count">{{ advancedFilterCount }}</span></el-button>
                    </template>
                </FilterForm>

                <template v-if="view === 'discover' && offers.data?.length">
                    <div class="offers-table-wrap">
                        <table class="offers-table">
                            <thead><tr><th>Coffee / Offer</th><th>Origin</th><th>Quality</th><th>Available</th><th>Price</th><th>Minimum</th><th>Seller</th><th>Validity</th><th>Action</th></tr></thead>
                            <tbody><tr v-for="offer in offers.data" :key="offer.id">
                                <td><Link :href="route('offers.show', offer.id)" class="offer-name"><strong>{{ offer.title }}</strong><small>{{ offer.reference }} · {{ offer.type || 'Coffee' }}<template v-if="offer.grade"> · {{ offer.grade }}</template></small></Link></td>
                                <td>{{ [offer.origin, offer.region].filter(Boolean).join(' · ') || '—' }}<small class="cell-sub">{{ offer.process || 'Processing not recorded' }}</small></td>
                                <td>{{ offer.quality_score != null ? `${number(offer.quality_score)} cup` : 'Not recorded' }}</td>
                                <td><strong>{{ number(offer.available_quantity) }} {{ offer.unit }}</strong></td>
                                <td><strong>{{ price(offer) }}</strong><small class="cell-sub">{{ offer.pricing_type || 'Listing basis' }}</small></td>
                                <td>{{ offer.minimum_order_quantity > 0 ? `${number(offer.minimum_order_quantity)} ${offer.unit}` : '—' }}</td>
                                <td>{{ offer.seller }}</td>
                                <td>{{ offer.offer_expires_at ? dateLabel(offer.offer_expires_at) : 'Open' }}</td>
                                <td><div class="row-actions"><Link :href="route('offers.show', offer.id)" class="ow-button ow-button--primary">View</Link><Link :href="route('inspection.listing', offer.id)" class="ow-button ow-button--outline">Inspect</Link></div></td>
                            </tr></tbody>
                        </table>
                    </div>
                    <div class="mobile-record-list">
                        <article v-for="offer in offers.data" :key="offer.id" class="mobile-record">
                            <div class="mobile-record__top"><small>{{ offer.reference }}</small><span class="status-chip is-live">Available</span></div>
                            <Link :href="route('offers.show', offer.id)" class="mobile-record__title">{{ offer.title }}</Link>
                            <p>{{ [offer.type, offer.grade, offer.origin, offer.region].filter(Boolean).join(' · ') }}</p>
                            <div class="mobile-record__facts"><span><small>Available</small><strong>{{ number(offer.available_quantity) }} {{ offer.unit }}</strong></span><span><small>Price</small><strong>{{ price(offer) }}</strong></span><span><small>Seller</small><strong>{{ offer.seller }}</strong></span></div>
                            <div class="mobile-record__actions"><Link :href="route('offers.show', offer.id)" class="ow-button ow-button--primary">View offer</Link><Link :href="route('inspection.listing', offer.id)" class="ow-button ow-button--outline">Inspect</Link></div>
                        </article>
                    </div>
                </template>

                <template v-else-if="view === 'mine' && myOffers.data?.length">
                    <div class="offers-table-wrap">
                        <table class="offers-table">
                            <thead><tr><th>Offer / Lot</th><th>Published quantity</th><th>Available</th><th>Price</th><th>Enquiries</th><th>Validity</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody><tr v-for="offer in myOffers.data" :key="offer.id">
                                <td><Link :href="route('offers.show', offer.id)" class="offer-name"><strong>{{ offer.reference }}</strong><small>{{ offer.title }}<template v-if="offer.grade"> · {{ offer.grade }}</template></small></Link></td>
                                <td>{{ number(offer.quantity) }} {{ offer.unit }}</td><td><strong>{{ number(offer.available_quantity) }} {{ offer.unit }}</strong></td>
                                <td>{{ price(offer) }}</td><td>{{ number(offer.open_enquiries_count) }}</td><td>{{ offer.offer_expires_at ? dateLabel(offer.offer_expires_at) : 'Open' }}</td>
                                <td><span class="status-chip" :class="actionClass(offer.status)">{{ statusLabel(offer.status) }}</span></td>
                                <td><div class="row-actions"><Link :href="route('offers.show', offer.id)" class="ow-button ow-button--outline">View</Link><Link :href="route('offers.enquiries', { market_id: offer.id })" class="ow-button ow-button--outline">Enquiries</Link><button v-if="offer.can_withdraw" type="button" class="ow-button ow-button--quiet" @click="withdraw(offer)">Withdraw</button></div></td>
                            </tr></tbody>
                        </table>
                    </div>
                    <div class="mobile-record-list">
                        <article v-for="offer in myOffers.data" :key="offer.id" class="mobile-record">
                            <div class="mobile-record__top"><small>{{ offer.reference }}</small><span class="status-chip" :class="actionClass(offer.status)">{{ statusLabel(offer.status) }}</span></div>
                            <Link :href="route('offers.show', offer.id)" class="mobile-record__title">{{ offer.title }}</Link>
                            <div class="mobile-record__facts"><span><small>Available</small><strong>{{ number(offer.available_quantity) }} {{ offer.unit }}</strong></span><span><small>Price</small><strong>{{ price(offer) }}</strong></span><span><small>Open enquiries</small><strong>{{ number(offer.open_enquiries_count) }}</strong></span></div>
                            <div class="mobile-record__actions"><Link :href="route('offers.show', offer.id)" class="ow-button ow-button--outline">View</Link><Link :href="route('offers.enquiries', { market_id: offer.id })" class="ow-button ow-button--outline">Enquiries</Link><button v-if="offer.can_withdraw" type="button" class="ow-button ow-button--quiet" @click="withdraw(offer)">Withdraw</button></div>
                        </article>
                    </div>
                </template>

                <template v-else-if="view === 'enquiries' && enquiries.data?.length">
                    <div class="offers-table-wrap enquiries-table-wrap">
                        <table class="offers-table enquiries-table">
                            <thead><tr><th>Offer &amp; enquiry</th><th>Participant</th><th>Requested terms</th><th>Recent activity</th><th>Progress &amp; next step</th><th></th></tr></thead>
                            <tbody><tr v-for="item in enquiries.data" :key="item.id">
                                <td>
                                    <Link :href="route('buyer-requests.show', item.id)" class="enquiry-record-link">
                                        <span class="enquiry-reference"><el-icon><CollectionTag /></el-icon>{{ item.offer_reference }} <span>·</span> {{ item.reference }}</span>
                                        <strong>{{ item.coffee }}<template v-if="item.coffee_type"> <span>·</span> {{ item.coffee_type }}</template></strong>
                                    </Link>
                                </td>
                                <td><div class="enquiry-participant"><span class="enquiry-cell-icon"><el-icon><User /></el-icon></span><span><strong>{{ item.participant }}</strong><small>{{ item.is_buyer ? 'Listing seller' : 'Buyer' }}</small></span></div></td>
                                <td><div class="enquiry-terms"><strong>{{ number(item.quantity) }} {{ item.unit }}</strong><small>{{ requestPrice(item) === '—' ? 'Price not proposed' : requestPrice(item) }}</small></div></td>
                                <td><div class="enquiry-activity"><strong>{{ dateLabel(item.last_activity_at) }}</strong><small>{{ item.last_activity || 'Request submitted' }}</small></div></td>
                                <td><div class="enquiry-progress"><span class="status-chip" :class="actionClass(item.status)">{{ statusLabel(item.status) }}</span><span class="action-needed">{{ item.awaiting_action }}</span></div></td>
                                <td><Link :href="route('buyer-requests.show', item.id)" class="ow-button ow-button--primary">Open <el-icon><ArrowRight /></el-icon></Link></td>
                            </tr></tbody>
                        </table>
                    </div>
                    <div class="mobile-record-list">
                        <article v-for="item in enquiries.data" :key="item.id" class="mobile-record enquiry-mobile-record">
                            <div class="mobile-record__top"><span class="enquiry-reference"><el-icon><CollectionTag /></el-icon>{{ item.offer_reference }} · {{ item.reference }}</span><span class="status-chip" :class="actionClass(item.status)">{{ statusLabel(item.status) }}</span></div>
                            <Link :href="route('buyer-requests.show', item.id)" class="mobile-record__title">{{ item.coffee }}<template v-if="item.coffee_type"> · {{ item.coffee_type }}</template></Link>
                            <p class="enquiry-mobile-record__participant"><el-icon><User /></el-icon>{{ item.participant }} <span>·</span> {{ item.is_buyer ? 'Seller' : 'Buyer' }}</p>
                            <div class="mobile-record__facts"><span><small>Requested</small><strong>{{ number(item.quantity) }} {{ item.unit }}</strong></span><span><small>Proposed price</small><strong>{{ requestPrice(item) === '—' ? 'Not proposed' : requestPrice(item) }}</strong></span></div>
                            <div class="enquiry-mobile-record__next"><small>Next step</small><strong>{{ item.awaiting_action }}</strong><span>{{ item.last_activity || 'Request submitted' }} · {{ dateLabel(item.last_activity_at) }}</span></div>
                            <div class="mobile-record__actions"><Link :href="route('buyer-requests.show', item.id)" class="ow-button ow-button--primary">Open negotiation <el-icon><ArrowRight /></el-icon></Link></div>
                        </article>
                    </div>
                </template>

                <section v-else class="workspace-empty">
                    <span class="empty-icon"><el-icon><component :is="view === 'enquiries' ? ChatLineRound : view === 'mine' ? ShoppingBag : Box" /></el-icon></span>
                    <h3>{{ view === 'enquiries' ? 'No listing enquiries yet' : view === 'mine' ? 'No offers to show' : 'No available offers found' }}</h3>
                    <p v-if="view === 'enquiries'">Buyer enquiries and seller quotations for offers you participate in will appear here. General purchase requests remain in Purchase Requests.</p>
                    <p v-else-if="view === 'mine'">Publish a physical lot as an offer to manage its availability and buyer interest here.</p>
                    <p v-else>Try another search or adjust your filters to find available coffee.</p>
                    <Link v-if="view === 'mine'" :href="route('inventory.index')" class="ow-button ow-button--primary">Open Inventory</Link>
                    <button v-else-if="activeFilterCount" type="button" class="ow-button ow-button--outline" @click="clearFilters">Clear filters</button>
                </section>

                <nav v-if="currentData.last_page > 1" class="workspace-pagination" aria-label="Workspace pages">
                    <button type="button" :disabled="currentData.current_page <= 1" @click="visitPage(currentData.current_page - 1)">Previous</button>
                    <span>Page {{ currentData.current_page }} of {{ currentData.last_page }}</span>
                    <button type="button" :disabled="currentData.current_page >= currentData.last_page" @click="visitPage(currentData.current_page + 1)">Next</button>
                </nav>
            </section>

        </main>
    </MainLayout>
</template>

<style scoped>
.offers-workspace { width: 100%; min-width: 0; margin: -12px 0 0; padding: 0 0 24px; color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.workspace-header { display: flex; justify-content: space-between; align-items: center; gap: 18px; margin-bottom: 14px; }
.workspace-kicker { margin: 0 0 4px; color: var(--dp-on-surface-variant); text-transform: uppercase; }
.workspace-kicker span { padding: 0 5px; color: var(--dp-outline); }
.workspace-header h1 { margin: 4px 0; }
.workspace-header p:last-child { margin: 0; color: var(--dp-on-surface-variant); }
.workspace-create { display: grid; justify-items: end; gap: 4px; }
.workspace-create small { color: var(--dp-on-surface-variant); font-size: 10px; text-align: right; }
.ow-button { display: inline-flex; min-height: 33px; align-items: center; justify-content: center; gap: 5px; padding: 6px 9px; border: 1px solid var(--dp-outline-variant); border-radius: 5px; color: var(--dp-on-surface); background: var(--dp-surface-container-lowest); font-size: 11px; font-weight: 650; line-height: 1.25; text-decoration: none; white-space: nowrap; cursor: pointer; }
.ow-button--primary { border-color: var(--dp-primary); color: var(--dp-on-primary); background: var(--dp-primary); }
.ow-button--outline { border-color: var(--dp-outline); }
.ow-button--quiet { border-color: transparent; background: transparent; }
.workspace-stats { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 9px; margin-bottom: 14px; }
.workspace-stats article { display: flex; min-width: 0; align-items: center; gap: 9px; padding: 10px 12px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-lowest); }
.stat-icon { display: grid; width: 31px; height: 31px; flex: 0 0 31px; place-items: center; border-radius: 5px; color: var(--dp-primary); background: var(--dp-surface-container-low); }
.workspace-stats article div { display: grid; gap: 1px; min-width: 0; }
.workspace-stats small { overflow: hidden; color: var(--dp-on-surface-variant); font-size: 10px; text-overflow: ellipsis; white-space: nowrap; }
.workspace-stats strong { font-size: 18px; line-height: 1.1; }
.workspace-navigation { display: flex; min-width: 0; align-items: center; gap: 8px; margin-bottom: 12px; padding: 4px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-low); }
.workspace-tabs { display: flex; flex: 0 0 auto; min-width: 0; gap: 3px; }
.workspace-tab { display: inline-flex; flex: 0 0 auto; min-width: 0; align-items: center; justify-content: center; gap: 6px; padding: 8px 10px; border: 1px solid transparent; border-radius: 6px; color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 700; text-decoration: none; white-space: nowrap; transition: background-color .15s ease, border-color .15s ease, color .15s ease; }
.workspace-tab:hover:not(.is-active) { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.workspace-tab:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: 2px; }
.workspace-tab__icon { flex: 0 0 auto; font-size: 14px; }
.workspace-tab__label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.workspace-tab small { min-width: 22px; padding: 3px 6px; border-radius: 10px; color: var(--dp-on-surface-variant); background: var(--dp-surface-container); font-size: 10px; font-variant-numeric: tabular-nums; line-height: 1; text-align: center; }
.workspace-tab.is-active { border-color: var(--dp-outline-variant); color: var(--dp-primary); background: var(--dp-surface-container-lowest); }
.workspace-tab.is-active small { color: var(--dp-primary); background: var(--dp-surface-container-low); }
.workspace-shortcuts { display: flex; min-width: 0; align-items: center; justify-content: flex-end; gap: 3px; margin-left: auto; padding-left: 7px; border-left: 1px solid var(--dp-outline-variant); }
.workspace-shortcut { display: inline-flex; min-height: 32px; align-items: center; justify-content: center; gap: 5px; padding: 0 8px; border: 1px solid transparent; border-radius: 5px; color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 650; text-decoration: none; white-space: nowrap; transition: background-color .15s ease, color .15s ease, border-color .15s ease; }
.workspace-shortcut:hover { border-color: var(--dp-outline-variant); color: var(--dp-on-surface); background: var(--dp-surface-container-lowest); }
.workspace-shortcut .el-icon { color: var(--dp-primary); font-size: 13px; }
.workspace-shortcut:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: 2px; }
.workspace-content { border: 1px solid var(--dp-outline-variant); border-radius: 7px; background: var(--dp-surface-container-lowest); }
.filter-dialog__icon { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border: 1px solid var(--dp-outline-variant); border-radius: 6px; color: var(--dp-primary); background: var(--dp-surface-container-low); font-size: 15px; }
.workspace-filter-button,.workspace-filter-reset { margin: 0; font-family: var(--dp-font-sans); font-weight: 650; }
.workspace-filter-button { min-height: 32px; border-radius: 5px; }
.workspace-filter-button__count { display: inline-grid; min-width: 17px; height: 17px; place-items: center; margin-left: 2px; padding: 0 4px; border-radius: 9px; color: var(--dp-primary); background: var(--dp-surface-container-low); font-size: 10px; line-height: 1; }
.workspace-filter-reset { color: var(--dp-on-surface-variant); }
.filter-dialog__header { display: flex; align-items: center; gap: 11px; }
.filter-dialog__header > div { display: grid; gap: 3px; }
.filter-dialog__header h2 { margin: 0; color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: 16px; font-weight: 700; }
.filter-dialog__header p { margin: 0; color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: 11px; }
.filter-dialog-form { display: grid; max-height: min(65vh, 620px); gap: 11px; overflow-y: auto; padding: 2px 2px 4px; }
.filter-dialog-section { display: grid; gap: 9px; padding: 11px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-lowest); }
.filter-dialog-section__heading { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; }
.filter-dialog-section__heading h3 { margin: 0; color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: 11px; font-weight: 700; }
.filter-dialog-section__heading > span { color: var(--dp-on-surface-variant); font-size: 10px; text-align: right; }
.filter-dialog-grid { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 9px; }
.filter-dialog-grid--compact { grid-template-columns: repeat(2,minmax(0,1fr)); }
.filter-dialog-grid label { display: grid; min-width: 0; gap: 4px; }
.filter-dialog-grid label > span { color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 600; }
.filter-dialog-form :deep(.el-input__wrapper),.filter-dialog-form :deep(.el-select__wrapper) { min-height: 32px; padding: 0 8px; border-radius: 5px; box-shadow: 0 0 0 1px var(--dp-outline-variant) inset; }
.filter-dialog-form :deep(.el-input__wrapper.is-focus),.filter-dialog-form :deep(.el-select__wrapper.is-focused) { box-shadow: 0 0 0 1px var(--dp-primary) inset; }
.filter-dialog-form :deep(.el-input__inner),.filter-dialog-form :deep(.el-select__selected-item),.filter-dialog-form :deep(.el-select__placeholder) { color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: 11px; }
.filter-dialog__footer { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.filter-dialog__footer > span { color: var(--dp-on-surface-variant); font-size: 10px; }
.filter-dialog__footer > div { display: flex; align-items: center; gap: 6px; }
.filter-dialog__footer :deep(.el-button) { min-height: 31px; margin: 0; border-radius: 5px; font-family: var(--dp-font-sans); font-size: 11px; font-weight: 650; }
:deep(.offers-filter-dialog.el-dialog) { max-width: calc(100vw - 24px); border: 1px solid var(--dp-outline-variant); border-radius: 9px; background: var(--dp-surface-container-lowest); }
:deep(.offers-filter-dialog .el-dialog__header) { margin-right: 0; padding: 17px 18px 13px; border-bottom: 1px solid var(--dp-outline-variant); }
:deep(.offers-filter-dialog .el-dialog__body) { padding: 13px 18px; }
:deep(.offers-filter-dialog .el-dialog__footer) { padding: 11px 18px; border-top: 1px solid var(--dp-outline-variant); }
.workspace-content { overflow: hidden; }
.workspace-content__heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 12px 13px; border-bottom: 1px solid var(--dp-outline-variant); }
.workspace-content__heading-copy { display: grid; flex: 1 1 0; min-width: 0; justify-items: stretch; gap: 8px; }
.workspace-content__filter-actions { display: flex; align-items: center; gap: 6px; }
.workspace-content__heading h2 { margin: 0; font-size: 15px; }
.workspace-content__heading p { margin: 2px 0 0; color: var(--dp-on-surface-variant); font-size: 11px; }
.workspace-content__heading > span { color: var(--dp-on-surface-variant); font-size: 10px; }
.offers-table-wrap { width: 100%; overflow-x: auto; }
.offers-table { width: 100%; border-collapse: collapse; text-align: left; }
.offers-table th { padding: 9px 8px; color: var(--dp-on-surface-variant); background: var(--dp-surface-container-low); font-size: 9px; font-weight: 700; letter-spacing: .025em; text-transform: uppercase; white-space: nowrap; }
.offers-table td { padding: 9px 8px; border-top: 1px solid var(--dp-outline-variant); font-size: 10px; vertical-align: middle; }
.offers-table td strong { font-size: 10px; }
.offer-name { display: grid; gap: 2px; min-width: 125px; color: var(--dp-on-surface); text-decoration: none; }
.offer-name strong { font-size: 11px !important; }
.offer-name small,.cell-sub { color: var(--dp-on-surface-variant); font-size: 9px; line-height: 1.35; }
.cell-sub { display: block; max-width: 160px; margin-top: 3px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.row-actions { display: flex; flex-wrap: wrap; gap: 4px; }
.row-actions .ow-button { min-height: 27px; padding: 4px 6px; font-size: 9px; }
.status-chip { display: inline-flex; align-items: center; padding: 4px 7px; border: 1px solid var(--dp-outline-variant); border-radius: 4px; color: var(--dp-on-surface-variant); font-size: 9px; font-weight: 700; text-transform: capitalize; white-space: nowrap; }
.status-chip.is-live { border-color: color-mix(in srgb,var(--dp-primary) 24%,var(--dp-outline-variant)); color: var(--dp-primary); background: color-mix(in srgb,var(--dp-primary) 7%,var(--dp-surface-container-lowest)); }
.status-chip.is-closed { color: var(--dp-on-surface-variant); background: var(--dp-surface-container-low); }
.status-chip.is-muted { background: var(--dp-surface-container-low); }
.action-needed { color: var(--dp-primary); font-size: 10px; font-weight: 650; }
.enquiries-table-wrap { overflow-x: auto; }
.enquiries-table { min-width: 760px; table-layout: auto; }
.enquiries-table th { padding-top: 10px; padding-bottom: 10px; }
.enquiries-table td { padding-top: 11px; padding-bottom: 11px; }
.enquiries-table tbody tr { transition: background-color .16s ease; }
.enquiries-table tbody tr:hover { background: var(--dp-surface-container-lowest); }
.enquiry-record-link { display: grid; min-width: 155px; gap: 5px; color: var(--dp-on-surface); text-decoration: none; }
.enquiry-reference { display: inline-flex; align-items: center; gap: 4px; color: var(--dp-on-surface-variant); font-size: 9px; font-weight: 650; }
.enquiry-reference .el-icon { color: var(--dp-primary); }
.enquiry-record-link > strong { font-size: 11px; line-height: 1.35; }
.enquiry-record-link > strong span { color: var(--dp-on-surface-variant); font-weight: 500; }
.enquiry-participant { display: flex; align-items: center; gap: 7px; min-width: 115px; }
.enquiry-cell-icon { display: grid; width: 27px; height: 27px; flex: 0 0 27px; place-items: center; border: 1px solid var(--dp-outline-variant); border-radius: 50%; color: var(--dp-primary); background: var(--dp-surface-container-low); }
.enquiry-participant > span:last-child,.enquiry-terms,.enquiry-activity { display: grid; min-width: 0; gap: 3px; }
.enquiry-participant strong,.enquiry-terms strong,.enquiry-activity strong { color: var(--dp-on-surface); font-size: 10px; font-weight: 650; }
.enquiry-participant small,.enquiry-terms small,.enquiry-activity small { max-width: 175px; overflow: hidden; color: var(--dp-on-surface-variant); font-size: 9px; line-height: 1.35; text-overflow: ellipsis; white-space: nowrap; }
.enquiry-progress { display: grid; justify-items: start; gap: 5px; }
.enquiry-progress .action-needed { font-size: 9px; }
.enquiries-table .ow-button { min-height: 28px; padding: 5px 8px; white-space: nowrap; }
.enquiry-mobile-record { display: grid; gap: 0; }
.enquiry-mobile-record .mobile-record__top { align-items: flex-start; }
.enquiry-mobile-record .mobile-record__title { line-height: 1.35; }
.enquiry-mobile-record__participant { display: flex; align-items: center; gap: 4px; }
.enquiry-mobile-record__participant .el-icon { color: var(--dp-primary); }
.enquiry-mobile-record__next { display: grid; gap: 3px; margin-top: 8px; }
.enquiry-mobile-record__next small { color: var(--dp-on-surface-variant); font-size: 9px; }
.enquiry-mobile-record__next strong { color: var(--dp-primary); font-size: 10px; }
.enquiry-mobile-record__next > span { overflow: hidden; color: var(--dp-on-surface-variant); font-size: 9px; text-overflow: ellipsis; white-space: nowrap; }
.mobile-record-list { display: none; }
.workspace-empty { padding: 34px 16px; text-align: center; }
.empty-icon { display: inline-grid; width: 39px; height: 39px; place-items: center; border-radius: 50%; color: var(--dp-primary); background: var(--dp-surface-container-low); }
.workspace-empty h3 { margin: 9px 0 4px; font-size: 14px; }
.workspace-empty p { max-width: 470px; margin: 0 auto 12px; color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.5; }
.workspace-pagination { display: flex; align-items: center; justify-content: center; gap: 12px; padding: 12px; color: var(--dp-on-surface-variant); font-size: 10px; }
.workspace-pagination button { padding: 6px 9px; border: 1px solid var(--dp-outline-variant); border-radius: 4px; color: var(--dp-on-surface); background: var(--dp-surface-container-lowest); font-size: 10px; cursor: pointer; }
.workspace-pagination button:disabled { opacity: .45; cursor: default; }
@media (max-width: 1160px) { .offers-table th,.offers-table td { padding-right: 6px; padding-left: 6px; } }
@media (max-width: 760px) {
    .offers-workspace { margin-top: -8px; padding: 0 0 22px; }
    .workspace-header { align-items: flex-start; }
    .workspace-header p:last-child { max-width: 370px; font-size: 12px; }
    .workspace-create { min-width: max-content; }
    .workspace-create small { max-width: 145px; font-size: 9px; }
    .workspace-stats { grid-template-columns: repeat(2,minmax(0,1fr)); gap: 6px; }
    .workspace-stats article { padding: 8px; }
    .workspace-stats small { font-size: 9px; }
    .workspace-stats strong { font-size: 16px; }
    .workspace-navigation { align-items: stretch; flex-direction: column; gap: 3px; }
    .workspace-tabs { overflow-x: auto; scrollbar-width: none; }
    .workspace-tabs::-webkit-scrollbar { display: none; }
    .workspace-tab { flex: 0 0 auto; min-width: max-content; padding-right: 9px; padding-left: 9px; font-size: 11px; }
    .workspace-shortcuts { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); justify-content: stretch; gap: 4px; margin: 0; padding: 5px 0 0; border-top: 1px solid var(--dp-outline-variant); border-left: 0; }
    .workspace-shortcut { min-width: 0; min-height: 31px; flex-direction: column; gap: 2px; padding: 4px 2px; font-size: 9px; }
    .workspace-shortcut span { max-width: 100%; overflow: hidden; text-overflow: ellipsis; }
    .filter-dialog-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
    .offers-table-wrap { display: none; }
    .mobile-record-list { display: grid; gap: 7px; padding: 8px; }
    .mobile-record { min-width: 0; padding: 10px; border: 1px solid var(--dp-outline-variant); border-radius: 5px; }
    .mobile-record__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; color: var(--dp-on-surface-variant); font-size: 9px; }
    .mobile-record__title { display: block; margin-top: 7px; color: var(--dp-on-surface); font-size: 13px; font-weight: 700; text-decoration: none; }
    .mobile-record p { margin: 4px 0 8px; color: var(--dp-on-surface-variant); font-size: 10px; }
    .mobile-record__facts { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 8px; padding: 8px 0; border-top: 1px solid var(--dp-outline-variant); border-bottom: 1px solid var(--dp-outline-variant); }
    .mobile-record__facts span { display: grid; min-width: 0; gap: 2px; }
    .mobile-record__facts small { color: var(--dp-on-surface-variant); font-size: 9px; }
    .mobile-record__facts strong { overflow-wrap: anywhere; font-size: 10px; }
    .mobile-record__actions { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 8px; }
}
@media (max-width: 480px) { .workspace-filter-button { padding: 0 8px; } .filter-dialog-grid,.filter-dialog-grid--compact { grid-template-columns: 1fr; } .filter-dialog__footer { align-items: flex-start; flex-direction: column; } .filter-dialog__footer > div { width: 100%; justify-content: flex-end; } .filter-dialog-section__heading { align-items: flex-start; flex-direction: column; } }
@media (max-width: 420px) { .workspace-header { flex-direction: column; } .workspace-create { justify-items: start; } .workspace-create small { max-width: 250px; text-align: left; } .workspace-content__heading { align-items: flex-start; } }
</style>
