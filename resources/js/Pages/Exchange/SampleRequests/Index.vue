<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Box, Calendar, ChatLineRound, CoffeeCup, Search, Tickets } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import FilterForm from '@/Components/Marketplace/FilterForm.vue';

const props = defineProps({
  requests: { type: Object, default: () => ({ data: [], links: [], meta: {} }) },
  filters: { type: Object, default: () => ({}) },
  stats: { type: Object, default: () => ({ total: 0, awaiting_action: 0, in_fulfilment: 0 }) },
});

const form = ref({ search: props.filters.search || '', status: props.filters.status || '', date_from: props.filters.date_from || '', date_to: props.filters.date_to || '' });
const page = usePage();
const loading = ref(false);
const errors = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean));
const removeStartListener = router.on('start', () => { loading.value = true; });
const removeFinishListener = router.on('finish', () => { loading.value = false; });
onUnmounted(() => { removeStartListener(); removeFinishListener(); });
watch(() => props.filters, (filters) => { form.value = { search: filters.search || '', status: filters.status || '', date_from: filters.date_from || '', date_to: filters.date_to || '' }; }, { deep: true });

const statuses = ['pending', 'clarification_requested', 'accepted', 'rejected', 'preparing', 'dispatched', 'delivered', 'cancelled'];
function filterRequests() {
  const query = Object.fromEntries(Object.entries(form.value).filter(([, value]) => value !== '' && value != null));
  router.get(route('sample-requests.index'), query, { preserveState: true, preserveScroll: true, replace: true });
}
function clearFilters() { form.value = { search: '', status: '', date_from: '', date_to: '' }; filterRequests(); }
function visitPage(url) { if (url) router.visit(url, { preserveScroll: true }); }
function statusLabel(status) { return String(status || 'unknown').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()); }
function purposeLabel(purpose) { return ({ quality_evaluation: 'Quality evaluation', laboratory_testing: 'Laboratory testing', roasting_trial: 'Roasting trial', commercial_evaluation: 'Commercial evaluation', other: 'Other' })[purpose] || statusLabel(purpose); }
</script>

<template>
  <MainLayout title="Sample Requests">
    <Head title="Sample Requests" />
    <main class="sr-page">
      <header class="sr-header">
        <div><h1 class="dp-display-md">Sample Requests</h1><p class="dp-body-md sr-muted">Review sample requests and follow fulfilment from seller response through delivery.</p></div>
        <Link :href="route('exchange.index')" class="sr-button sr-button--secondary"><el-icon><CoffeeCup /></el-icon>Explore Coffee Exchange</Link>
      </header>

      <section class="sr-stats" aria-label="Sample request summary">
        <article><span><el-icon><Tickets /></el-icon>All requests</span><strong>{{ stats.total }}</strong></article>
        <article><span><el-icon><ChatLineRound /></el-icon>Awaiting action</span><strong>{{ stats.awaiting_action }}</strong></article>
        <article><span><el-icon><Box /></el-icon>In fulfilment</span><strong>{{ stats.in_fulfilment }}</strong></article>
      </section>

      <section class="sr-panel">
        <div v-if="errors.length" class="sr-errors" role="alert"><p v-for="error in errors" :key="error">{{ error }}</p></div>
        <FilterForm class="sr-filters" @submit="filterRequests" @clear="clearFilters">
          <label class="sr-search"><span class="sr-sr-only">Search sample requests</span><el-icon><Search /></el-icon><input v-model="form.search" type="search" placeholder="Search reference, coffee or participant" /></label>
          <label><span class="sr-sr-only">Filter by status</span><select v-model="form.status"><option value="">All statuses</option><option v-for="status in statuses" :key="status" :value="status">{{ statusLabel(status) }}</option></select></label>
          <label><span class="sr-sr-only">From date</span><input v-model="form.date_from" type="date" aria-label="From date" /></label>
          <label><span class="sr-sr-only">To date</span><input v-model="form.date_to" type="date" aria-label="To date" /></label>
        </FilterForm>
        <div v-if="loading" class="sr-loading" role="status">Updating sample requests…</div>

        <div v-if="requests.data?.length" class="sr-table-wrap">
          <table class="sr-table">
            <thead><tr><th>Request / coffee</th><th>Counterparty</th><th>Sample</th><th>Destination</th><th>Status</th><th>Date</th><th><span class="sr-sr-only">Actions</span></th></tr></thead>
            <tbody>
              <tr v-for="item in requests.data" :key="item.id">
                <td><Link :href="route('sample-requests.show', item.id)" class="sr-coffee"><strong>{{ item.reference }}</strong><span>{{ item.coffee_name }}</span><small>{{ item.listing_reference }}<template v-if="item.lot_reference"> · Lot {{ item.lot_reference }}</template></small></Link></td>
                <td><span class="sr-party">{{ item.counterparty_name }}</span><small>{{ item.is_requester ? 'Seller' : 'Buyer' }}</small></td>
                <td><strong>{{ Number(item.quantity).toLocaleString() }} {{ item.unit }}</strong><small>{{ purposeLabel(item.purpose) }}</small></td>
                <td>{{ item.destination || 'Not recorded' }}</td>
                <td><span class="sr-status" :class="`sr-status--${item.status}`">{{ statusLabel(item.status) }}</span><small v-if="item.seller_response" class="sr-response">{{ item.seller_response }}</small></td>
                <td>{{ item.created_at ? new Date(item.created_at).toLocaleDateString() : '—' }}</td>
                <td><Link :href="route('sample-requests.show', item.id)" class="sr-open">Open</Link></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="sr-empty"><el-icon><Box /></el-icon><strong>No sample requests found</strong><p>Sample requests you submit or receive for your listings will appear here.</p><Link :href="route('exchange.index')" class="sr-button sr-button--primary">Browse Coffee Exchange</Link></div>

        <nav v-if="requests.links?.length > 3" class="sr-pagination" aria-label="Sample request pages">
          <button v-for="link in requests.links" :key="link.label" type="button" :disabled="!link.url" :class="{ 'is-active': link.active }" @click="visitPage(link.url)" v-html="link.label"></button>
        </nav>
      </section>
    </main>
  </MainLayout>
</template>

<style scoped>
.sr-page { display:grid; gap:16px; width:100%; color:var(--dp-on-surface); font-family:var(--dp-font-sans); }
.sr-header { display:flex; align-items:center; justify-content:space-between; gap:16px; }
.sr-header h1 { margin:0 0 5px; }
.sr-header p { margin:0; }
.sr-muted { color:var(--dp-on-surface-variant); }
.sr-button { display:inline-flex; min-height:36px; align-items:center; justify-content:center; gap:7px; padding:7px 11px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); font:600 12px var(--dp-font-sans); text-decoration:none; cursor:pointer; white-space:nowrap; }
.sr-button--primary { border-color:var(--dp-primary); background:var(--dp-primary); color:var(--dp-on-primary); }
.sr-button--secondary { background:var(--dp-surface-container-lowest); color:var(--dp-on-surface); }
.sr-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; }
.sr-stats article { display:grid; grid-template-columns:1fr auto; align-items:center; gap:7px; padding:12px 14px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.sr-stats article span { display:flex; align-items:center; gap:6px; color:var(--dp-on-surface-variant); font-size:12px; }
.sr-stats article .el-icon { color:var(--dp-primary); }
.sr-stats article strong { font-size:20px; }
.sr-panel { min-width:0; overflow:hidden; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.sr-filters { display:grid; grid-template-columns:minmax(220px,1.6fr) minmax(145px,.8fr) minmax(135px,.7fr) minmax(135px,.7fr) auto auto; gap:8px; padding:12px; border-bottom:1px solid var(--dp-outline-variant); background:var(--dp-surface-container-low); }
.sr-filters label { min-width:0; }
.sr-filters :deep(.filter-form__apply),.sr-filters :deep(.filter-form__clear) { min-height:36px; }
.sr-filters input,.sr-filters select { width:100%; height:36px; box-sizing:border-box; padding:7px 9px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); color:var(--dp-on-surface); font:12px var(--dp-font-sans); }
.sr-search { position:relative; }
.sr-search .el-icon { position:absolute; z-index:1; top:11px; left:10px; color:var(--dp-on-surface-variant); }
.sr-search input { padding-left:31px; }
.sr-table-wrap { width:100%; overflow-x:auto; }
.sr-table { width:100%; border-collapse:collapse; text-align:left; }
.sr-table th { padding:10px 12px; background:var(--dp-surface-container-low); color:var(--dp-on-surface-variant); font-size:10px; font-weight:750; letter-spacing:.04em; text-transform:uppercase; white-space:nowrap; }
.sr-table td { padding:11px 12px; border-top:1px solid var(--dp-outline-variant); color:var(--dp-on-surface); font-size:12px; vertical-align:top; }
.sr-table td small { display:block; margin-top:3px; color:var(--dp-on-surface-variant); font-size:10px; }
.sr-coffee { display:grid; gap:2px; min-width:145px; color:inherit; text-decoration:none; }
.sr-coffee strong { color:var(--dp-primary); font-size:11px; }
.sr-coffee span { max-width:220px; font-weight:650; }
.sr-coffee small { margin:0 !important; }
.sr-party { font-weight:650; }
.sr-response { max-width:190px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.sr-status { display:inline-flex; padding:4px 7px; border-radius:5px; background:var(--dp-surface-container-high); color:var(--dp-on-surface-variant); font-size:10px; font-weight:700; white-space:nowrap; }
.sr-status--pending,.sr-status--accepted,.sr-status--preparing { background:var(--dp-secondary-fixed); color:var(--dp-on-secondary-fixed); }
.sr-status--rejected,.sr-status--cancelled { background:var(--dp-error-container); color:var(--dp-on-error-container); }
.sr-status--dispatched,.sr-status--delivered { background:var(--dp-primary-container); color:var(--dp-on-primary-container); }
.sr-open { color:var(--dp-primary); font-size:11px; font-weight:700; text-decoration:none; }
.sr-open:hover,.sr-coffee:hover { text-decoration:underline; }
.sr-empty { display:grid; justify-items:center; gap:7px; padding:38px 18px; color:var(--dp-on-surface-variant); text-align:center; }
.sr-errors { display:grid; gap:3px; margin:10px 12px 0; padding:9px 11px; border-radius:7px; background:var(--dp-error-container); color:var(--dp-on-error-container); font-size:11px; }
.sr-errors p { margin:0; }
.sr-loading { padding:8px 12px; border-bottom:1px solid var(--dp-outline-variant); color:var(--dp-on-surface-variant); font-size:11px; }
.sr-empty > .el-icon { font-size:24px; }
.sr-empty strong { color:var(--dp-on-surface); font-size:14px; }
.sr-empty p { margin:0 0 5px; font-size:12px; }
.sr-pagination { display:flex; justify-content:center; flex-wrap:wrap; gap:4px; padding:12px; border-top:1px solid var(--dp-outline-variant); }
.sr-pagination button { min-width:30px; height:30px; border:1px solid var(--dp-outline-variant); border-radius:5px; background:var(--dp-surface-container-lowest); color:var(--dp-on-surface); cursor:pointer; }
.sr-pagination button:disabled { cursor:default; opacity:.45; }
.sr-pagination button.is-active { border-color:var(--dp-primary); background:var(--dp-primary); color:var(--dp-on-primary); }
.sr-sr-only { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
@media(max-width:1050px) { .sr-filters { grid-template-columns:repeat(3,minmax(0,1fr)); } .sr-search { grid-column:span 2; } }
@media(max-width:760px) { .sr-header { align-items:flex-start; flex-direction:column; } .sr-stats { grid-template-columns:repeat(3,minmax(0,1fr)); } .sr-table thead { display:none; } .sr-table,.sr-table tbody,.sr-table tr,.sr-table td { display:block; width:100%; box-sizing:border-box; } .sr-table tr { display:grid; grid-template-columns:1fr auto; gap:6px 10px; padding:12px; border-top:1px solid var(--dp-outline-variant); } .sr-table td { padding:0; border:0; } .sr-table td:nth-child(2),.sr-table td:nth-child(3),.sr-table td:nth-child(4),.sr-table td:nth-child(5),.sr-table td:nth-child(6) { grid-column:1/-1; } .sr-table td:last-child { grid-column:2; grid-row:1; justify-self:end; } .sr-coffee { min-width:0; } }
@media(max-width:520px) { .sr-stats { gap:6px; } .sr-stats article { grid-template-columns:1fr; gap:4px; padding:9px; } .sr-stats article span { font-size:10px; } .sr-stats article strong { font-size:17px; } .sr-filters { grid-template-columns:1fr 1fr; } .sr-search { grid-column:1/-1; } }
</style>
