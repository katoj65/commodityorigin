<script setup>
import { computed, reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { Box, Calendar, CircleCheck, Clock, Finished, Search, Timer, Trophy } from '@element-plus/icons-vue';
import PageTabs from '@/Components/PageTabs.vue';
import FilterForm from '@/Components/Marketplace/FilterForm.vue';

const props = defineProps({
    auctions: { type: Object, default: () => ({ data: [], links: [], meta: {} }) },
    counts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({ search: '', status: '' }) },
    statuses: { type: Array, default: () => [] },
});

const form = reactive({ search: props.filters.search || '', status: props.filters.status || '' });

function applyFilters() {
    const destination = form.status
        ? statusUrl(form.status)
        : route('auction.index');
    router.get(destination, { search: form.search || undefined }, { preserveState: true, replace: true });
}

function statusUrl(status, query = {}) {
    if (status === 'live') return route('auction.live', query);
    return route('auction.view', { view: status.replaceAll('_', '-'), ...query });
}

function clearFilters() {
    form.search = '';
    form.status = '';
    router.get(route('auction.index'), {}, { preserveState: true, replace: true });
}

function formatDate(value) {
    return value ? new Date(value).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' }) : '—';
}

function money(value, currency) {
    return value === null || value === undefined ? 'No bids' : `${currency} ${Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function label(status) {
    return String(status || '').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
}

const views = [
    { label: 'All auctions', status: '', icon: Box },
    { label: 'Pending verification', status: 'pending_verification', count: 'pending_verification', icon: CircleCheck },
    { label: 'Scheduled', status: 'scheduled', count: 'scheduled', icon: Calendar },
    { label: 'Live', status: 'live', icon: Trophy },
    { label: 'Closing', status: 'closing', icon: Timer },
    { label: 'Pending award', status: 'pending_award', count: 'pending_award', icon: Finished },
];

function viewUrl(status) {
    const query = form.search ? { search: form.search } : {};
    return status
        ? statusUrl(status, query)
        : route('auction.index', query);
}

const pageTabs = computed(() => views.map((view) => ({
    id: view.status || 'all',
    label: view.label,
    href: viewUrl(view.status),
    icon: view.icon,
    ...(view.count ? { count: counts.value[view.count] || 0 } : {}),
})));
const counts = computed(() => props.counts || {});
const pageActions = computed(() => [{
    id: 'set-auction',
    label: 'Set an auction',
    href: route('auction.manage.create'),
    icon: Trophy,
    variant: 'primary',
}]);
</script>

<template>
    <MainLayout title="Auction">
        <main class="auction-management">
            <header class="auction-management__header"><div><span class="auction-eyebrow">Coffee Exchange</span><h1>Auction</h1><p>Organise auctions from physical inventory and manage bidding through award.</p></div></header>

            <PageTabs :tabs="pageTabs" :actions="pageActions" :active="filters.status || 'all'" label="Auction views" actions-label="Auction actions" />

            <section class="auction-counts">
                <article><span class="count-icon"><el-icon><Trophy /></el-icon></span><div><span>Live / closing</span><strong>{{ counts.live || 0 }}</strong></div></article>
                <article><span class="count-icon"><el-icon><Clock /></el-icon></span><div><span>Pending verification</span><strong>{{ counts.pending_verification || 0 }}</strong></div></article>
                <article><span class="count-icon"><el-icon><Box /></el-icon></span><div><span>Scheduled</span><strong>{{ counts.scheduled || 0 }}</strong></div></article>
                <article><span class="count-icon"><el-icon><Trophy /></el-icon></span><div><span>Pending award</span><strong>{{ counts.pending_award || 0 }}</strong></div></article>
            </section>

            <section class="auction-list-card">
                <div class="auction-list-header"><div><h2>Auctions</h2><p>{{ auctions.meta?.total || 0 }} records</p></div></div>
                <FilterForm class="auction-filters" variant="table" apply-label="Search" clear-label="Clear filters" @submit="applyFilters" @clear="clearFilters">
                    <label class="market-filter-search">Search auctions
                        <el-input v-model="form.search" placeholder="Auction, lot or seller" clearable><template #prefix><el-icon><Search /></el-icon></template></el-input>
                    </label>
                    <label>Status
                        <el-select v-model="form.status" placeholder="All statuses" clearable>
                            <el-option v-for="status in statuses" :key="status" :label="label(status)" :value="status" />
                        </el-select>
                    </label>
                </FilterForm>
                <div v-if="auctions.data?.length" class="auction-table-wrap">
                    <table class="auction-table">
                        <thead><tr><th>Auction / lot</th><th>Coffee / grade</th><th>Seller</th><th>Quantity</th><th>Start / highest bid</th><th>Bidders</th><th>Schedule</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            <tr v-for="auction in auctions.data" :key="auction.id">
                                <td><strong>{{ auction.reference }}</strong><small>{{ auction.lot_reference }}</small></td>
                                <td><strong>{{ auction.coffee || 'Coffee' }}</strong><small>{{ [auction.grade, auction.origin].filter(Boolean).join(' · ') || '—' }}</small></td>
                                <td>{{ auction.seller || '—' }}</td>
                                <td>{{ Number(auction.quantity).toLocaleString() }} {{ auction.unit }}</td>
                                <td>{{ money(auction.starting_price, auction.currency) }}<small>High: {{ money(auction.highest_bid, auction.currency) }}</small></td>
                                <td>{{ auction.bidders_count }}</td>
                                <td><span>Opens {{ formatDate(auction.opens_at) }}</span><small>Closes {{ formatDate(auction.closes_at) }}</small></td>
                                <td><el-tag size="small" effect="plain">{{ label(auction.status) }}</el-tag><small v-if="auction.verification_status === 'pending'">Authorization pending</small></td>
                                <td><Link :href="auction.url" class="auction-link">Manage</Link></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="auction-empty"><el-icon><Trophy /></el-icon><div><strong>No auction records</strong><span>Create an auction from an eligible physical lot to begin.</span></div></div>
                <nav v-if="auctions.links?.length > 3" class="auction-pagination" aria-label="Auction pages"><Link v-for="link in auctions.links" :key="link.label" :href="link.url || '#'" class="auction-page-link" :class="{ 'is-current': link.active, 'is-disabled': !link.url }" v-html="link.label"/></nav>
            </section>
        </main>
    </MainLayout>
</template>

<style scoped>
.auction-management { display:flex; flex-direction:column; gap:14px; color:var(--dp-on-surface); font-family:var(--dp-font-sans); }
.auction-management__header { display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:12px; }
.auction-eyebrow { color:var(--dp-on-surface-variant); font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; }
.auction-management h1 { margin:3px 0 0; font-size:1.45rem; font-weight:750; text-transform:capitalize; }
.auction-management__header p,.auction-list-header p { margin:4px 0 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.auction-counts { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:9px; }
.auction-counts article { display:flex; align-items:center; gap:10px; padding:11px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.count-icon { display:grid; place-items:center; width:30px; height:30px; border-radius:7px; background:var(--dp-surface-container); color:var(--dp-primary); }
.auction-counts article div { display:flex; flex-direction:column; gap:2px; }
.auction-counts article span:not(.count-icon) { color:var(--dp-on-surface-variant); font-size:11px; font-weight:600; }
.auction-counts article strong { font-size:1rem; }
.auction-list-card { overflow:hidden; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.auction-list-header { padding:13px 15px 10px; }
.auction-list-header h2 { margin:0; font-size:1rem; font-weight:700; }
.auction-list-card :deep(.auction-filters) { grid-template-columns:minmax(220px,1.2fr) minmax(180px,.8fr) max-content max-content; padding:12px 15px; }
.auction-table-wrap { width:100%; overflow-x:auto; }
.auction-table { width:100%; border-collapse:collapse; font-size:var(--dp-content-font-size); }
.auction-table th,.auction-table td { padding:9px 11px; border-top:1px solid var(--dp-outline-variant); text-align:left; vertical-align:middle; }
.auction-table th { color:var(--dp-on-surface-variant); font-size:11px; font-weight:700; white-space:nowrap; background:var(--dp-surface-container-low); }
.auction-table td strong,.auction-table td small { display:block; }
.auction-table td strong { font-weight:650; }
.auction-table td small { margin-top:3px; color:var(--dp-on-surface-variant); font-size:11px; }
.auction-link { color:var(--dp-primary); font-weight:650; text-decoration:none; white-space:nowrap; }
.auction-empty { display:flex; align-items:center; gap:10px; padding:22px 15px; color:var(--dp-on-surface-variant); }
.auction-empty > .el-icon { color:var(--dp-primary); font-size:19px; }
.auction-empty div { display:flex; flex-direction:column; gap:3px; }
.auction-empty strong { color:var(--dp-on-surface); }
.auction-empty span { font-size:var(--dp-content-font-size); }
.auction-pagination { display:flex; justify-content:flex-end; gap:5px; padding:10px 15px; }
.auction-page-link { padding:5px 8px; border:1px solid var(--dp-outline-variant); border-radius:6px; color:var(--dp-on-surface); font-size:12px; text-decoration:none; }
.auction-page-link.is-current { background:var(--dp-primary); color:var(--dp-on-primary); }
.auction-page-link.is-disabled { opacity:.45; pointer-events:none; }
@media (max-width:750px) { .auction-counts { grid-template-columns:repeat(2,minmax(0,1fr)); } .auction-list-card :deep(.auction-filters) { grid-template-columns:repeat(2,minmax(0,1fr)); } .auction-list-card :deep(.auction-filters .market-filter-search) { grid-column:1/-1; } }
</style>
