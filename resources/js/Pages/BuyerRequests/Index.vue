<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowDown, ArrowRight, Calendar, CircleCheck, Coin, DataAnalysis, Files, Filter,
    Location, Search, ShoppingCart, Tickets,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import BuyerRequestDialog from '@/Components/Modals/BuyerRequestDialog.vue';

const props = defineProps({
    requests: { type: Object, default: () => ({ data: [], links: [], meta: {} }) },
    filters: { type: Object, default: () => ({}) },
    coffeeTypes: { type: Array, default: () => [] },
    grades: { type: Array, default: () => [] },
    processingMethods: { type: Array, default: () => [] },
    origins: { type: Array, default: () => [] },
    destinations: { type: Array, default: () => [] },
    currencies: { type: Array, default: () => [] },
});

const showCreate = ref(false);
const showFilters = ref(false);
const filters = ref({ ...props.filters });
const rows = computed(() => props.requests?.data || []);
const activeFilterCount = computed(() => Object.values(filters.value).filter((value) => value !== '' && value !== null && value !== undefined).length);
const totalRequests = computed(() => props.requests?.meta?.total ?? rows.value.length);
const publishedRequests = computed(() => rows.value.filter((request) => ['published', 'pending'].includes(request.status)).length);
const quoteCount = computed(() => rows.value.reduce((total, request) => total + Number(request.quote_count || 0), 0));
const requestsWithOffers = computed(() => rows.value.filter((request) => Number(request.quote_count || 0) > 0).length);
const dialogOptions = computed(() => ({
    coffeeTypes: props.coffeeTypes,
    grades: props.grades,
    processingMethods: props.processingMethods,
    origins: props.origins,
    destinations: props.destinations,
    currencies: props.currencies,
}));

const metrics = computed(() => [
    { label: 'Requests found', value: totalRequests.value, unit: 'requests', icon: Tickets, note: 'Matching current filters' },
    { label: 'Open on this page', value: publishedRequests.value, unit: 'open', icon: DataAnalysis, note: 'Accepting seller offers' },
    { label: 'Seller responses', value: quoteCount.value, unit: 'offers', icon: Files, note: 'For requests on this page' },
    { label: 'Requests with offers', value: requestsWithOffers.value, unit: 'requests', icon: ShoppingCart, note: 'At least one seller offer recorded' },
]);

function applyFilters() {
    const query = Object.fromEntries(Object.entries(filters.value).filter(([, value]) => value !== '' && value != null));
    router.get(route('buyer-requests.index'), query, { preserveState: true, preserveScroll: true, replace: true });
}

function clearFilters() {
    filters.value = {};
    applyFilters();
}

function visitPage(url) {
    if (url) router.visit(url, { preserveScroll: true });
}

function formatQuantity(quantity, unit) {
    const value = Number(quantity || 0).toLocaleString(undefined, { maximumFractionDigits: 3 });
    return `${value} ${unit || 'kg'}`;
}

function formatDate(date) {
    if (!date) return 'Date unavailable';
    return new Date(date).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
}

function displayVariety(request) {
    const variety = String(request.variety || '').trim();
    const grade = String(request.grade || '').trim();
    return variety && variety.toLocaleLowerCase() !== grade.toLocaleLowerCase() ? variety : 'Coffee requirement';
}

function statusTone(status) {
    if (['published', 'pending', 'accepted'].includes(status)) return 'mkt-tag-mini--secondary';
    if (['cancelled', 'rejected', 'declined'].includes(status)) return 'mkt-tag-mini--error';
    return 'mkt-tag-mini--neutral';
}

function statusLabel(status) {
    const labels = {
        agreement_preparation: 'Agreement prep',
        pending_signatures: 'Signatures pending',
        pending_due_diligence: 'Due diligence',
        awaiting_information: 'Awaiting info',
        due_diligence_approved: 'Review approved',
        fully_signed: 'Fully signed',
    };

    return labels[status] || String(status || 'Unknown').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
}
</script>

<template>
    <MainLayout title="Buyer Requests">
        <Head title="Buyer Requests" />
        <div class="br-page">
            <section class="br-hero">
                <div class="br-hero__top">
                    <div>
                        <h1 class="dp-display-md">Buyer Requests</h1>
                        <p class="dp-body-md mkt-muted">Publish coffee requirements, review seller quotations and track each transaction.</p>
                    </div>
                    <button type="button" class="br-button br-button--primary" @click="showCreate = true">
                        <el-icon><ShoppingCart /></el-icon> Buy Coffee
                    </button>
                </div>
                <div class="br-hero__status">
                    <span class="br-live dp-caption"><i></i> Purchase request workspace</span>
                    <span class="dp-caption">Published requirements</span>
                    <span class="dp-caption">Live request data</span>
                </div>
            </section>

            <section class="br-metrics" aria-label="Buyer request summary">
                <article v-for="metric in metrics" :key="metric.label" class="br-metric">
                    <div class="br-metric__top"><span class="dp-label-md mkt-muted">{{ metric.label }}</span><el-icon><component :is="metric.icon" /></el-icon></div>
                    <div class="br-metric__value dp-display-md">{{ metric.value }} <small class="dp-body-md mkt-muted">{{ metric.unit }}</small></div>
                    <p class="dp-caption mkt-muted">{{ metric.note }}</p>
                </article>
            </section>

            <section class="br-panel">
                <div class="br-panel__head">
                    <div>
                        <h2 class="dp-headline-md"><el-icon><Tickets /></el-icon> Buyer Requests</h2>
                        <p class="dp-caption mkt-muted">Filter published coffee requirements and open a request to review offers.</p>
                    </div>
                    <div class="br-panel__tools">
                        <span class="br-count">{{ totalRequests }} {{ totalRequests === 1 ? 'request' : 'requests' }}</span>
                        <button
                            type="button"
                            class="br-filter-toggle"
                            :aria-expanded="showFilters"
                            aria-controls="buyer-request-filters"
                            @click="showFilters = !showFilters"
                        >
                            <el-icon><Filter /></el-icon>
                            <span>{{ showFilters ? 'Hide filters' : 'Show filters' }}</span>
                            <span v-if="activeFilterCount" class="br-filter-count">{{ activeFilterCount }}</span>
                            <el-icon class="br-filter-chevron" :class="{ 'is-expanded': showFilters }"><ArrowDown /></el-icon>
                        </button>
                    </div>
                </div>

                <Transition name="br-filter-panel">
                <form v-if="showFilters" id="buyer-request-filters" class="br-filters" @submit.prevent="applyFilters">
                    <el-input v-model="filters.search" clearable placeholder="Search reference, type, variety or grade">
                        <template #prefix><el-icon><Search /></el-icon></template>
                    </el-input>
                    <el-select v-model="filters.coffee_type" clearable placeholder="Coffee type">
                        <el-option v-for="item in coffeeTypes" :key="item" :label="item" :value="item" />
                    </el-select>
                    <el-input v-model="filters.origin" clearable placeholder="Origin" />
                    <el-input v-model="filters.destination" clearable placeholder="Destination" />
                    <el-input v-model="filters.grade" clearable placeholder="Grade" />
                    <el-button native-type="submit" type="primary"><el-icon><Search /></el-icon> Search</el-button>
                    <el-button @click="clearFilters">Reset</el-button>
                    <details class="br-advanced">
                        <summary>More filters</summary>
                        <div class="br-advanced__fields">
                            <el-input v-model="filters.variety" clearable placeholder="Variety" />
                            <el-input v-model="filters.min_quantity" type="number" min="0" placeholder="Minimum quantity" />
                            <el-input v-model="filters.max_quantity" type="number" min="0" placeholder="Maximum quantity" />
                            <el-input v-model="filters.date_from" type="date" aria-label="Request date from" />
                            <el-input v-model="filters.date_to" type="date" aria-label="Request date to" />
                            <el-select v-model="filters.status" clearable placeholder="Status">
                                <el-option v-for="status in ['published','pending','negotiating','agreement_preparation','pending_signatures','pending_due_diligence','awaiting_information','due_diligence_approved','acknowledged','rejected','closed','cancelled']" :key="status" :label="statusLabel(status)" :value="status" />
                            </el-select>
                        </div>
                    </details>
                </form>
                </Transition>

                <div v-if="rows.length" class="br-request-list">
                    <article v-for="request in rows" :key="request.id" class="br-request">
                        <div class="br-request__identity">
                            <div class="br-request__top">
                                <span class="br-published dp-caption"><el-icon><Calendar /></el-icon> Published {{ formatDate(request.published_at) }}</span>
                                <span class="br-status mkt-tag-mini" :class="statusTone(request.status)">{{ statusLabel(request.status) }}</span>
                            </div>
                            <div class="br-coffee">
                                <span class="mkt-tag-mini" :class="request.crop_type?.toLowerCase() === 'arabica' ? 'mkt-tag-mini--secondary' : 'mkt-tag-mini--primary'">{{ request.crop_type }}</span>
                                <h3 class="dp-body-lg mkt-strong">{{ displayVariety(request) }}</h3>
                                <p class="dp-caption mkt-muted">{{ request.grade || 'Grade not specified' }}<template v-if="request.processing_method"> <span>·</span> {{ request.processing_method }}</template><template v-if="request.screen_size"> <span>·</span> Screen {{ request.screen_size }}</template></p>
                            </div>
                        </div>
                        <div class="br-quantity"><strong class="dp-display-md dp-mono">{{ formatQuantity(request.quantity, request.unit) }}</strong><span class="dp-caption mkt-muted">required volume</span></div>
                        <div v-if="request.origin || request.destination" class="br-route">
                            <span v-if="request.origin" class="br-route__point">
                                <el-icon><Location /></el-icon>
                                <span class="br-route__copy"><b>Origin</b><strong>{{ request.origin }}</strong></span>
                            </span>
                            <el-icon v-if="request.origin && request.destination" class="br-route__arrow"><ArrowRight /></el-icon>
                            <span v-if="request.destination" class="br-route__point">
                                <el-icon><Location /></el-icon>
                                <span class="br-route__copy"><b>Destination</b><strong>{{ request.destination }}</strong></span>
                            </span>
                        </div>
                        <div class="br-specs">
                            <span v-if="request.preferred_delivery_date" class="dp-caption"><el-icon><Calendar /></el-icon><b>Delivery</b>{{ formatDate(request.preferred_delivery_date) }}</span>
                            <span v-if="request.target_price" class="dp-caption"><el-icon><Coin /></el-icon><b>Target</b>{{ request.currency || 'USD' }} {{ request.target_price }}</span>
                        </div>
                        <footer class="br-request__foot">
                            <span class="br-responses dp-caption"><el-icon><CircleCheck /></el-icon><strong>{{ Number(request.quote_count || 0) }} Quotations</strong></span>
                            <Link :href="route('buyer-requests.show', request.id)" class="br-details dp-caption">View request <el-icon><ArrowRight /></el-icon></Link>
                        </footer>
                    </article>
                </div>
                <div v-else class="br-empty">
                    <el-icon><Search /></el-icon>
                    <h3>No buyer requests found</h3>
                    <p>Adjust your filters or create a coffee request to begin sourcing.</p>
                    <button type="button" class="br-button br-button--primary" @click="showCreate = true"><el-icon><ShoppingCart /></el-icon> Buy Coffee</button>
                </div>

                <nav v-if="requests?.links?.length > 3" class="br-pagination" aria-label="Buyer request pages">
                    <button v-for="(link, index) in requests.links" :key="index" type="button" :disabled="!link.url" :class="{ active: link.active }" @click="visitPage(link.url)" v-html="link.label" />
                </nav>
            </section>
        </div>
        <BuyerRequestDialog v-model="showCreate" :options="dialogOptions" />
    </MainLayout>
</template>

<style scoped>
.br-page { --br-primary: var(--dp-primary); --br-ink: var(--dp-on-surface); --br-muted: var(--dp-on-surface-variant); display: flex; flex-direction: column; gap: 16px; width: 100%; max-width: none; margin: -24px 0 0; padding: 0; color: var(--br-ink); font-family: var(--dp-font-sans); }
.mkt-muted { color: var(--dp-on-surface-variant); }
.mkt-strong { color: var(--dp-on-surface); font-weight: 700; }
.mkt-icon--primary { color: var(--dp-primary); }
.mkt-icon--neutral { color: var(--dp-on-surface-variant); }
.br-hero { padding: 0 0 20px; border: 0; border-bottom: 1px solid var(--dp-outline-variant); border-radius: 0; background: transparent; }
.br-hero__top { display: flex; align-items: center; justify-content: space-between; gap: 20px; }
.br-eyebrow { display: inline-flex; align-items: center; gap: 7px; color: var(--dp-on-surface-variant); }
.br-hero h1 { margin: 0 0 6px; }
.br-hero p { margin: 0; }
.br-hero__status { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 16px; margin-top: 16px; padding: 10px 14px; border-radius: 8px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); }
.br-live { display: inline-flex; align-items: center; gap: 7px; color: var(--dp-on-surface); font-weight: 700; }
.br-live i { width: 7px; height: 7px; border-radius: 50%; background: var(--dp-secondary); }
.br-metrics { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 16px 24px; }
.br-metric { display: flex; min-width: 0; flex-direction: column; gap: 6px; padding: 14px; border-radius: 8px; background: var(--dp-surface-container-low); }
.br-metric__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.br-metric__top .el-icon { color: var(--dp-primary); font-size: 16px; }
.br-metric__value { display: flex; align-items: baseline; gap: 6px; margin: 0; }
.br-metric__value small { font-size: 12px; font-weight: 600; letter-spacing: 0; }
.br-metric p { margin: 0; }
.br-panel { display: flex; flex-direction: column; gap: 16px; padding: 20px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-lowest); box-shadow: var(--dp-card-shadow); }
.br-panel__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.br-panel__head h2 { display: flex; align-items: center; gap: 8px; margin: 0; }
.br-panel__head h2 .el-icon { color: var(--dp-primary); }
.br-panel__head p { margin: 4px 0 0; }
.br-count { padding: 5px 9px; border-radius: 6px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 700; white-space: nowrap; }
.br-panel__tools { display: flex; flex: 0 0 auto; align-items: center; gap: 8px; }
.br-filter-toggle { display: inline-flex; min-height: 32px; align-items: center; justify-content: center; gap: 6px; padding: 6px 10px; border: 0; border-radius: 8px; background: var(--dp-surface-container-high); color: var(--dp-on-surface); cursor: pointer; font-family: var(--dp-font-sans); font-size: 11px; font-weight: 700; white-space: nowrap; }
.br-filter-toggle:hover { background: var(--dp-surface-container-highest); }
.br-filter-count { display: inline-flex; min-width: 17px; height: 17px; align-items: center; justify-content: center; padding: 0 4px; border-radius: 9px; background: var(--dp-primary); color: var(--dp-on-primary); font-size: 10px; }
.br-filter-chevron { transition: transform .18s ease; }
.br-filter-chevron.is-expanded { transform: rotate(180deg); }
.br-filter-panel-enter-active,.br-filter-panel-leave-active { overflow: hidden; transition: opacity .16s ease,transform .16s ease; }
.br-filter-panel-enter-from,.br-filter-panel-leave-to { opacity: 0; transform: translateY(-6px); }
.br-filters { display: grid; grid-template-columns: minmax(150px,1.6fr) repeat(4,minmax(85px,1fr)) auto auto; gap: 6px; padding: 10px; border-radius: 8px; background: var(--dp-surface-container-low); }
.br-filters :deep(.el-input),.br-filters :deep(.el-select) { width: 100%; min-width: 0; }
.br-filters :deep(.el-input__wrapper),.br-filters :deep(.el-select__wrapper) { min-height: 32px; padding: 0 8px; box-shadow: none; }
.br-filters :deep(.el-input__inner),.br-filters :deep(.el-select__placeholder),.br-filters :deep(.el-select__selected-item) { font-size: 11px; }
.br-filters :deep(.el-button) { min-height: 32px; margin: 0; padding: 7px 10px; border-radius: 8px; font-family: var(--dp-font-sans); font-size: 11px; font-weight: 700; }
.br-filters :deep(.el-button--primary) { border: 0; background: var(--dp-primary); color: var(--dp-on-primary); }
.br-filters :deep(.el-button--primary:hover) { background: var(--dp-primary-container); color: var(--dp-on-primary-container); }
.br-advanced { grid-column: 1/-1; padding-top: 9px; border-top: 1px solid var(--dp-outline-variant); }
.br-advanced summary { color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 650; cursor: pointer; }
.br-advanced__fields { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 8px; margin-top: 10px; }
.br-request-list { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); align-items: start; gap: 12px; }
.br-request { display: flex; min-width: 0; align-self: start; flex-direction: column; gap: 10px; padding: 14px; border: 1px solid var(--dp-outline-variant); border-radius: 10px; background: var(--dp-surface-container-lowest); box-shadow: 0 2px 8px rgb(20 39 31 / 4%); transition: border-color .15s ease,box-shadow .15s ease,transform .15s ease; }
.br-request:hover { transform: translateY(-1px); border-color: var(--dp-outline); box-shadow: 0 5px 14px rgb(20 39 31 / 7%); }
.br-request__top,.br-published,.br-request__foot,.br-responses,.br-details { display: flex; align-items: center; }
.br-request__identity { display: grid; min-width: 0; gap: 9px; }
.br-request__top { justify-content: space-between; gap: 8px; }
.br-published { gap: 4px; color: var(--dp-on-surface-variant); font-weight: 500; }
.mkt-tag-mini { display: inline-flex; align-items: center; gap: 3px; padding: 3px 9px; border: 0; border-radius: 6px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; white-space: nowrap; }
.mkt-tag-mini--primary { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.mkt-tag-mini--secondary { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.mkt-tag-mini--neutral { background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }
.mkt-tag-mini--error { background: var(--dp-error-container); color: var(--dp-on-error-container); }
.br-coffee { min-width: 0; }
.br-coffee h3 { margin: 4px 0 1px; }
.br-coffee p { margin: 0; }
.br-quantity { display: grid; min-width: 0; gap: 2px; padding: 8px 10px; border-radius: 8px; background: var(--dp-surface-container-low); color: var(--dp-primary); }
.br-quantity strong { display: block; overflow-wrap: anywhere; font-size: clamp(20px,1.7vw,25px); line-height: 1.2; }
.br-quantity span { display: block; }
.br-route { display: grid; min-width: 0; grid-template-columns: minmax(0,1fr) auto minmax(0,1fr); align-items: center; gap: 8px; padding: 8px 10px; border-radius: 8px; background: var(--dp-surface-container-low); }
.br-route__point { display: grid; min-width: 0; grid-template-columns: auto minmax(0,1fr); align-items: start; gap: 6px; color: var(--dp-on-surface); }
.br-route__point > .el-icon { margin-top: 2px; color: var(--dp-on-surface-variant); }
.br-route__copy { display: grid; min-width: 0; gap: 1px; }
.br-route__copy b { color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; }
.br-route__copy strong { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: 12px; font-weight: 600; line-height: 1.35; }
.br-route__arrow { color: var(--dp-primary); }
.br-specs { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); align-content: start; gap: 7px 9px; }
.br-specs span { display: flex; min-width: 0; align-items: center; gap: 5px; overflow-wrap: anywhere; color: var(--dp-on-surface); }
.br-specs .el-icon { flex: 0 0 auto; color: var(--dp-on-surface-variant); }
.br-specs b { color: var(--dp-on-surface-variant); font-weight: 600; }
.br-request__foot { min-width: 0; justify-content: space-between; gap: 8px; padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); }
.br-responses { gap: 5px; color: var(--dp-on-surface-variant); }
.br-responses .el-icon { color: var(--dp-primary); }
.br-details { gap: 5px; color: var(--dp-primary); font-weight: 700; text-decoration: none; white-space: nowrap; }
.br-details:hover { text-decoration: underline; }
.br-button { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 9px 14px; border: 0; border-radius: 8px; font-family: var(--dp-font-sans); font-size: 12px; font-weight: 700; cursor: pointer; white-space: nowrap; transition: background .15s ease,color .15s ease; }
.br-button--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.br-button--primary:hover { background: var(--dp-primary-container); color: var(--dp-on-primary-container); }
.br-empty { padding: 44px 16px; color: var(--dp-on-surface-variant); text-align: center; }
.br-empty>.el-icon { color: var(--dp-on-surface-variant); font-size: 25px; }
.br-empty h3 { margin: 8px 0 4px; color: var(--dp-on-surface); }
.br-empty p { margin: 0 0 14px; }
.br-pagination { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; padding-top: 12px; border-top: 1px solid var(--dp-outline-variant); }
.br-pagination button { padding: 7px 10px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); cursor: pointer; font-family: var(--dp-font-sans); font-size: 12px; }
.br-pagination button.active { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.br-pagination button:disabled { opacity: .45; cursor: default; }
@media(max-width:1100px) { .br-request-list { grid-template-columns: repeat(2,minmax(0,1fr)); } }
@media(max-width:820px) { .br-filters { grid-template-columns: repeat(2,minmax(0,1fr)); } .br-filters>*:first-child { grid-column: 1/-1; } .br-metrics { grid-template-columns: repeat(2,minmax(0,1fr)); } }
@media(max-width:760px) { .br-page { gap: 16px; margin-top: -8px; } .br-hero__top { align-items: flex-start; flex-direction: column; } .br-panel { padding: 15px; } .br-request-list { grid-template-columns: minmax(0,1fr); } }
@media(max-width:520px) { .br-panel__head { flex-wrap: wrap; } .br-panel__tools { width: 100%; justify-content: space-between; } .br-filters { grid-template-columns: 1fr; } .br-filters>*:first-child,.br-advanced { grid-column: auto; } .br-advanced__fields { grid-template-columns: 1fr; } .br-metrics { gap: 8px; } .br-metric { padding: 11px; } .br-request { gap: 12px; padding: 13px; } .br-request__top { align-items: flex-start; flex-direction: column; } .br-specs { grid-template-columns: 1fr; } }
</style>
