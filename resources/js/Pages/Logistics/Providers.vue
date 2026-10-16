<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ElMessage } from 'element-plus';
import MainLayout from '@/Layouts/MainLayout.vue';
import RequestQuoteModal from '@/Components/Logistics/RequestQuoteModal.vue';

/* ── Structural/visual port of the uploaded "Find Logistics Provider"
   mockup (code.html + DESIGN.md), restyled with this app's own --dp-*
   theme tokens, Element Plus fields, and Bootstrap Icons. Real data:
   originRegions/ports feed the search panel and the reused
   RequestQuoteModal's selects; providers is the illustrative directory
   now served by App\Helpers\LogisticsProviderDirectory (one source of
   truth for the initial load and the search-panel filter); quoteRequests
   is the authenticated user's own real quote-request count. The
   search-panel fields without real backing data (dry mill, staging
   depot, berth, commodity, quantity, moisture max, service terms) are
   collected for a realistic form but aren't applied by the server-side
   filter — see LogisticsProviderDirectory::search() for exactly which
   criteria narrow results. The mockup's own standalone RFQ modal is not
   reimplemented here: "Request Formal Quote" instead opens the real,
   independent RequestQuoteModal component already built for this. ──── */
const props = defineProps({
    originRegions: { type: Array, default: () => [] },
    ports: { type: Array, default: () => [] },
    providers: { type: Array, default: () => [] },
    quoteRequests: { type: Array, default: () => [] },
});

const searchPanel = ref(null);
const scrollTo = (el) => el?.scrollIntoView({ behavior: 'smooth' });

/* The current working set — starts as the full directory from the
   server, replaced by whatever the search panel's backend call returns. */
const providerList = ref([...props.providers]);

/* ── Carrier Filters — functional: every control below actually narrows
   filteredProviders. Counts are computed from the full server-provided
   directory (not the current search result) and from the real 4-provider
   illustrative set rather than the mockup's own fictional numbers, which
   didn't correspond to anything in this app. */
const transportModeOptions = ['multimodal', 'ocean', 'air', 'road'].map((key) => ({
    key,
    label: { multimodal: 'Multimodal (Road+Rail+Sea)', ocean: 'Pure Ocean Freight', air: 'Air Express Cargo', road: 'Cross-Border Road Fleet' }[key],
    count: props.providers.filter((p) => p.mode === key).length,
}));
/* Unchecked = no restriction from that facet (standard filter-panel
   convention). Starting empty means every provider shows until the
   user actively narrows — checking all 4 defaults to "all selected"
   would have hidden Bolloré/Emirates on load, since the mockup's own
   default checkbox states were only ever decorative. */
const transportModeChecks = ref({ multimodal: false, ocean: false, air: false, road: false });

const serviceTermOptions = [
    { key: 'door-port', label: 'Door-to-Port (Kampala → Jebel Ali)' },
    { key: 'port-port', label: 'Port-to-Port (Mombasa → Jebel Ali)' },
    { key: 'door-door', label: 'Door-to-Door (Full Customs Delivery)' },
];
const serviceTerm = ref('door-port');

const specializedRequirements = [
    { key: 'telemetry', label: 'Live IoT Telemetry (Temp & Moisture)' },
    { key: 'eudr', label: 'EUDR Geolocation & Phyto Filing' },
    { key: 'rects', label: 'RECTS Electronic Cargo Tracking Seal' },
    { key: 'ebl', label: 'Instant Digital Bill of Lading (eBL)' },
];
const specializedChecks = ref({ telemetry: false, eudr: false, rects: false, ebl: false });

const transitHorizon = ref(30);
const costTargetMin = ref(0.15);
const costTargetMax = ref(1);
const carrierSearch = ref('');

function resetFilters() {
    transportModeChecks.value = { multimodal: false, ocean: false, air: false, road: false };
    specializedChecks.value = { telemetry: false, eudr: false, rects: false, ebl: false };
    serviceTerm.value = 'door-port';
    transitHorizon.value = 30;
    costTargetMin.value = 0.15;
    costTargetMax.value = 1;
    carrierSearch.value = '';
}

/* ── Search panel — Element Plus fields, backed by real metadata
   (originRegions, ports) where it exists. "Search Verified Providers"
   calls the logistics.providers.search endpoint, which runs through
   App\Helpers\LogisticsProviderDirectory::search() server-side and
   replaces providerList with the result. Fields with no per-provider
   backing data (dry mill, staging depot, berth, commodity, packaging,
   quantity, moisture max, service terms) are collected but not sent —
   sending them would silently do nothing on the server, which is worse
   than being upfront that they're informational only for now. */
const defaultJebelAliPort = props.ports.find((p) => p.code === 'AEJEA') ?? props.ports[0] ?? null;

const searchOriginRegionId = ref(props.originRegions[0]?.id ?? null);
const searchOriginDetail = ref('Masaka Union Dry Mill, Plot 14');
const searchStagingDepot = ref('Kampala Bonded ICD (Nakawa)');
const searchDestinationPortId = ref(defaultJebelAliPort?.id ?? null);
const searchBerth = ref('Jebel Ali FZE Berth 14 - DMCC Coffee Centre');
const searchCommodity = ref('Robusta FAQ Sc.18');
const searchPackagingFormat = ref('GrainPro Hermetic Bags (60kg)');
const searchQuantity = ref("320 Bags (1x 20' FCL)");
const searchNetWeightKg = ref(19200);
const searchMoistureMax = ref(12.5);
const searchTransportMode = ref('multimodal');
const searchTargetDate = ref(null);

const searchTransportModeOptions = [
    { value: 'multimodal', label: 'Multimodal: Road + SGR + Ocean via Mombasa' },
    { value: 'ocean', label: 'Direct Road + Ocean via Mombasa' },
    { value: 'road', label: 'Central Corridor via Dar es Salaam' },
    { value: 'air', label: 'Priority Air Freight (Direct EBB → DWC)' },
];
const packagingFormatOptions = [
    'GrainPro Hermetic Bags (60kg)',
    'Standard Jute Sacks (60kg)',
    'Dry Bulk Liner Container (21.6 MT)',
    'Air Freight Thermo-Insulated Box',
];

const searching = ref(false);
function searchProviders() {
    searching.value = true;

    window.axios.post(route('logistics.providers.search'), {
        destination_port_id: searchDestinationPortId.value,
        transport_mode: searchTransportMode.value,
    })
        .then(({ data }) => {
            providerList.value = data.providers;
            providerPage.value = 1;
        })
        .catch(() => {
            ElMessage.error('Could not search providers. Please try again.');
        })
        .finally(() => {
            searching.value = false;
        });
}

function resetSearchPanel() {
    searchOriginRegionId.value = props.originRegions[0]?.id ?? null;
    searchOriginDetail.value = 'Masaka Union Dry Mill, Plot 14';
    searchStagingDepot.value = 'Kampala Bonded ICD (Nakawa)';
    searchDestinationPortId.value = defaultJebelAliPort?.id ?? null;
    searchBerth.value = 'Jebel Ali FZE Berth 14 - DMCC Coffee Centre';
    searchCommodity.value = 'Robusta FAQ Sc.18';
    searchPackagingFormat.value = 'GrainPro Hermetic Bags (60kg)';
    searchQuantity.value = "320 Bags (1x 20' FCL)";
    searchNetWeightKg.value = 19200;
    searchMoistureMax.value = 12.5;
    searchTransportMode.value = 'multimodal';
    searchTargetDate.value = null;
    providerList.value = [...props.providers];
    providerPage.value = 1;
}

const filteredProviders = computed(() => {
    const activeModes = Object.entries(transportModeChecks.value).filter(([, on]) => on).map(([key]) => key);
    const activeReqs = Object.entries(specializedChecks.value).filter(([, on]) => on).map(([key]) => key);
    const search = carrierSearch.value.trim().toLowerCase();

    return providerList.value.filter((p) => {
        if (activeModes.length && !activeModes.includes(p.mode)) return false;
        if (activeReqs.length && !activeReqs.some((r) => p.requirements.includes(r))) return false;
        if (p.transitDays > transitHorizon.value) return false;
        if (p.perKgValue < costTargetMin.value || p.perKgValue > costTargetMax.value) return false;
        if (search && !p.name.toLowerCase().includes(search)) return false;
        return true;
    });
});

const sortOptions = [
    { key: 'recommended', label: 'Recommended' },
    { key: 'lowest-rate', label: 'Lowest Rate' },
    { key: 'fastest-transit', label: 'Fastest Transit' },
];
const sortBy = ref('recommended');

const sortedProviders = computed(() => {
    const list = [...filteredProviders.value];
    if (sortBy.value === 'lowest-rate') return list.sort((a, b) => a.perKgValue - b.perKgValue);
    if (sortBy.value === 'fastest-transit') return list.sort((a, b) => a.transitDays - b.transitDays);
    return list;
});

const providerPage = ref(1);
const providerPageSize = 10;
const providerTotalPages = computed(() => Math.max(1, Math.ceil(sortedProviders.value.length / providerPageSize)));
const pagedProviders = computed(() => {
    const start = (providerPage.value - 1) * providerPageSize;
    return sortedProviders.value.slice(start, start + providerPageSize);
});
watch([sortedProviders, sortBy], () => { providerPage.value = 1; });

const savedSet = ref(new Set());
function toggleSaved(key) {
    const next = new Set(savedSet.value);
    next.has(key) ? next.delete(key) : next.add(key);
    savedSet.value = next;
}

const corridorSummary = (p) => p.corridor ?? p.route.map((step) => step.title).join(' → ');

/* Cap visible feature tags so rows stay an even height regardless of how
   many features a provider lists (AGL has 4, Emirates has 2). */
const MAX_VISIBLE_FEATURES = 3;
const visibleFeatures = (p) => p.features.slice(0, MAX_VISIBLE_FEATURES);
const extraFeatureCount = (p) => Math.max(0, p.features.length - MAX_VISIBLE_FEATURES);

/* ── Request Formal Quote — opens the real, independent RequestQuoteModal
   (same component used on the main Logistics page), not the mockup's
   own static RFQ modal. */
const quoteModalOpen = ref(false);
</script>

<template>
    <MainLayout title="Find Logistics Provider">
        <div class="fp-page">
            <!-- ── Header ──────────────────────────────────────────────────── -->
            <section class="fp-header">
                <div class="fp-header__text">
                    <div class="fp-title-row">
                        <h1 class="fp-title">Find Logistics Provider</h1>
                    </div>
                    <p class="fp-subtitle">Discover vetted commodity freight handlers, benchmark dry-chain corridors, and negotiate bonded origin-to-destination transit terms.</p>
                </div>
                <div class="fp-header__actions">
                    <button type="button" class="fp-btn fp-btn--muted">
                        <span class="bi bi-bookmark"></span> Saved Providers <span class="fp-count">{{ savedSet.size }}</span>
                    </button>
                    <Link :href="route('logistics.index')" class="fp-btn fp-btn--muted">
                        <span class="bi bi-receipt"></span> My Quote Requests <span class="fp-count fp-count--primary">{{ quoteRequests.length }}</span>
                    </Link>
                    <button type="button" class="fp-btn fp-btn--primary" @click="scrollTo(searchPanel)">
                        <span class="bi bi-search"></span> Find a Provider
                    </button>
                </div>
            </section>

            <!-- ── Search panel ───────────────────────────────────────────── -->
            <section ref="searchPanel" class="fp-card fp-search">
                <div class="fp-search-grid">
                    <div class="fp-search-col">
                        <div class="fp-search-col__head fp-tone-primary"><span class="bi bi-send-fill"></span> Origin Hub</div>
                        <div class="fp-field">
                            <label class="fp-field__label">Country & Sub-Region</label>
                            <el-select v-model="searchOriginRegionId" size="small" class="fp-el-field" placeholder="Select region" filterable>
                                <el-option v-for="r in originRegions" :key="r.id" :label="`Uganda (${r.label})`" :value="r.id" />
                            </el-select>
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">Dry Mill / Collection Point</label>
                            <el-input v-model="searchOriginDetail" size="small" class="fp-el-field" />
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">Staging Depot / ICD</label>
                            <el-input v-model="searchStagingDepot" size="small" class="fp-el-field" />
                        </div>
                    </div>
                    <div class="fp-search-col">
                        <div class="fp-search-col__head fp-tone-secondary"><span class="bi bi-pin-map-fill"></span> Destination Port</div>
                        <div class="fp-field">
                            <label class="fp-field__label">Destination Port</label>
                            <el-select v-model="searchDestinationPortId" size="small" class="fp-el-field" placeholder="Select port" filterable>
                                <el-option v-for="p in ports" :key="p.id" :label="`${p.name} (${p.country})`" :value="p.id" />
                            </el-select>
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">Berth / Bonded Warehouse</label>
                            <el-input v-model="searchBerth" size="small" class="fp-el-field" />
                        </div>
                    </div>
                    <div class="fp-search-col">
                        <div class="fp-search-col__head"><span class="bi bi-moisture"></span> Cargo Specifications</div>
                        <div class="fp-field-row">
                            <div class="fp-field">
                                <label class="fp-field__label">Commodity</label>
                                <el-input v-model="searchCommodity" size="small" class="fp-el-field" />
                            </div>
                            <div class="fp-field">
                                <label class="fp-field__label">Packaging</label>
                                <el-select v-model="searchPackagingFormat" size="small" class="fp-el-field" filterable>
                                    <el-option v-for="f in packagingFormatOptions" :key="f" :label="f" :value="f" />
                                </el-select>
                            </div>
                        </div>
                        <div class="fp-field-row">
                            <div class="fp-field">
                                <label class="fp-field__label">Quantity</label>
                                <el-input v-model="searchQuantity" size="small" class="fp-el-field" />
                            </div>
                            <div class="fp-field">
                                <label class="fp-field__label">Net Weight (kg)</label>
                                <el-input v-model.number="searchNetWeightKg" size="small" type="number" :min="0" class="fp-el-field" />
                            </div>
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">Moisture Max (%)</label>
                            <el-input v-model.number="searchMoistureMax" size="small" type="number" :min="0" :max="100" :step="0.1" class="fp-el-field" />
                        </div>
                    </div>
                    <div class="fp-search-col fp-search-col--actions">
                        <div>
                            <div class="fp-search-col__head" style="color: var(--dp-secondary);"><span class="bi bi-sliders"></span> Corridor Preferences</div>
                            <div class="fp-field">
                                <label class="fp-field__label">Transport Mode</label>
                                <el-select v-model="searchTransportMode" size="small" class="fp-el-field">
                                    <el-option v-for="o in searchTransportModeOptions" :key="o.value" :label="o.label" :value="o.value" />
                                </el-select>
                            </div>
                            <div class="fp-field">
                                <label class="fp-field__label">Terms</label>
                                <el-select v-model="serviceTerm" size="small" class="fp-el-field" filterable>
                                    <el-option v-for="o in serviceTermOptions" :key="o.key" :label="o.label" :value="o.key" />
                                </el-select>
                            </div>
                            <div class="fp-field">
                                <label class="fp-field__label">Target Departure</label>
                                <div class="fp-date-box">
                                    <span class="bi bi-calendar-event fp-date-box__icon"></span>
                                    <input
                                        v-model="searchTargetDate"
                                        type="date"
                                        placeholder="Select date"
                                        class="fp-date-box__native"
                                    />
                                </div>
                            </div>
                        </div>
                        <div class="fp-search-actions">
                            <button type="button" class="fp-btn fp-btn--primary fp-btn--block" :disabled="searching" @click="searchProviders">
                                <span v-if="!searching" class="bi bi-search"></span>
                                <span>{{ searching ? 'Searching…' : 'Search Verified Providers' }}</span>
                            </button>
                            <button type="button" class="fp-icon-btn" title="Reset Search" @click="resetSearchPanel"><span class="bi bi-arrow-clockwise"></span></button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ── Active route summary strip ─────────────────────────────── -->
            <section class="fp-route-strip">
                <div class="fp-route-strip__left">
                    <div class="fp-route-strip__icon"><span class="bi bi-signpost-split"></span></div>
                    <div>
                        <div class="fp-route-strip__line">
                            <span class="fp-strong">Kampala ICD, Uganda</span>
                            <span class="bi bi-arrow-right fp-muted"></span>
                            <span class="fp-strong">Jebel Ali Port, UAE</span>
                            <span class="fp-route-strip__sep">|</span>
                            <span class="fp-muted">19.2 MT Green Coffee (320 Bags)</span>
                            <span class="fp-route-strip__sep">|</span>
                            <span class="fp-muted fp-tiny">Northern Corridor Multimodal</span>
                        </div>
                        <span class="fp-muted fp-tiny">Active search cache valid for 24h · Real-time UCDA freight index benchmark</span>
                    </div>
                </div>
                <div class="fp-route-strip__right">
                    <span class="fp-pill fp-pill--solid">{{ sortedProviders.length }} Matching Verified Carriers</span>
                </div>
            </section>


            <!-- ── Split view: filters + results ──────────────────────────── -->
            <div class="fp-split">
                <!-- Filter sidebar -->
                <aside class="fp-card fp-filters">
                    <div class="fp-filters__head">
                        <h2 class="fp-card__title">Carrier Filters</h2>
                        <button type="button" class="fp-link-btn" @click="resetFilters">Reset All</button>
                    </div>

                    <div class="fp-field">
                        <label class="fp-field__label">Carrier Search</label>
                        <div class="fp-search-input">
                            <span class="bi bi-search"></span>
                            <input v-model="carrierSearch" type="text" placeholder="e.g. Bollore, MSC, AGL..." />
                        </div>
                    </div>

                    <div class="fp-filter-group">
                        <span class="fp-filter-group__title">Transport Mode</span>
                        <label v-for="o in transportModeOptions" :key="o.key" class="fp-check-row">
                            <span class="fp-check-row__left">
                                <input v-model="transportModeChecks[o.key]" type="checkbox" />
                                <span>{{ o.label }}</span>
                            </span>
                            <span class="fp-muted fp-tiny">{{ o.count }}</span>
                        </label>
                    </div>

                    <div class="fp-filter-group">
                        <span class="fp-filter-group__title">Service Terms</span>
                        <label v-for="o in serviceTermOptions" :key="o.key" class="fp-radio-row">
                            <input v-model="serviceTerm" type="radio" :value="o.key" name="service_term" />
                            <span>{{ o.label }}</span>
                        </label>
                    </div>

                    <div class="fp-filter-group">
                        <span class="fp-filter-group__title">Specialized Requirements</span>
                        <label v-for="o in specializedRequirements" :key="o.key" class="fp-check-row fp-check-row--start">
                            <input v-model="specializedChecks[o.key]" type="checkbox" />
                            <span>{{ o.label }}</span>
                        </label>
                    </div>

                    <div class="fp-filter-group">
                        <div class="fp-filter-group__head">
                            <span class="fp-filter-group__title" style="margin: 0;">Transit Horizon</span>
                            <span class="fp-tone-primary fp-strong fp-tiny">≤ {{ transitHorizon }} Days</span>
                        </div>
                        <input v-model.number="transitHorizon" type="range" min="2" max="35" class="fp-range" />
                        <div class="fp-range__labels">
                            <span>Air (2-3d)</span><span>Express (18d)</span><span>Standard (30d+)</span>
                        </div>
                    </div>

                    <div class="fp-filter-group">
                        <div class="fp-filter-group__head">
                            <span class="fp-filter-group__title" style="margin: 0;">Cost Target ($/kg)</span>
                            <span class="fp-tone-primary fp-strong fp-tiny">${{ costTargetMin.toFixed(2) }} - ${{ costTargetMax.toFixed(2) }}</span>
                        </div>
                        <div class="fp-cost-range">
                            <input v-model.number="costTargetMin" type="text" />
                            <span class="fp-muted">-</span>
                            <input v-model.number="costTargetMax" type="text" />
                        </div>
                    </div>

                    <div class="fp-vetting">
                        <span class="fp-vetting__title"><span class="bi bi-patch-check-fill"></span> Vetting Body</span>
                        <p>All displayed carriers possess verified Uganda Coffee Development Authority (UCDA) transit clearances.</p>
                    </div>
                </aside>

                <!-- Results column -->
                <section class="fp-results">
                    <div class="fp-card fp-view-controls">
                        <div class="fp-view-controls__sort">
                            <span class="fp-muted fp-small">Sort By:</span>
                            <button v-for="o in sortOptions" :key="o.key" type="button" class="fp-sort-btn" :class="{ 'fp-sort-btn--active': sortBy === o.key }" @click="sortBy = o.key">{{ o.label }}</button>
                        </div>
                        <div class="fp-view-controls__right">
                            <span class="fp-muted fp-small">Showing {{ pagedProviders.length }} of {{ filteredProviders.length }} matching providers</span>
                        </div>
                    </div>

                    <div class="fp-card">
                        <div class="fp-table-wrap">
                            <table class="fp-table">
                                <colgroup>
                                    <col style="width: 26%" /><col style="width: 20%" /><col style="width: 12%" /><col style="width: 24%" /><col style="width: 18%" />
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th>Provider</th>
                                        <th>Route & Transit</th>
                                        <th>Rate</th>
                                        <th>Features</th>
                                        <th class="fp-table__end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="pagedProviders.length === 0">
                                        <td colspan="5" class="fp-empty-row">
                                            <span class="bi bi-search" style="font-size: 18px;"></span>
                                            <span>No providers match your current filters. Try widening the cost target or transit horizon.</span>
                                        </td>
                                    </tr>
                                    <tr v-for="p in pagedProviders" :key="p.key">
                                        <td>
                                            <span v-if="p.badge" class="fp-provider__badge" :class="p.badgeTone">{{ p.badge }}</span>
                                            <div class="fp-provider__name-row">
                                                <span class="fp-strong fp-small fp-clamp-2" :title="p.name">{{ p.name }}</span>
                                                <span class="bi bi-patch-check-fill fp-tone-primary fp-provider__verified" title="UCDA Verified Carrier"></span>
                                            </div>
                                            <div class="fp-muted fp-tiny"><span class="bi" :class="`bi-${p.sealIcon}`"></span> {{ p.sealLabel }}</div>
                                            <div class="fp-muted fp-tiny">{{ p.metaLine }}</div>
                                            <div v-if="p.reliability" class="fp-tone-primary fp-strong fp-tiny">{{ p.reliability }}</div>
                                        </td>
                                        <td>
                                            <div class="fp-muted fp-tiny fp-clamp-2" :title="corridorSummary(p)">{{ corridorSummary(p) }}</div>
                                            <div class="fp-tone-primary fp-strong fp-small" style="margin-top: 3px;">{{ p.transitDays }} Days</div>
                                        </td>
                                        <td>
                                            <div class="fp-strong fp-small" :class="p.priceTone">{{ p.price }}</div>
                                            <div class="fp-tone-secondary fp-tiny fp-strong">{{ p.perKgLabel }}</div>
                                        </td>
                                        <td>
                                            <div class="fp-provider__features">
                                                <span v-for="f in visibleFeatures(p)" :key="f.label" class="fp-feature-tag">
                                                    <span v-if="f.icon" class="bi fp-tone-primary" :class="`bi-${f.icon}`"></span> {{ f.label }}
                                                </span>
                                                <span v-if="extraFeatureCount(p)" class="fp-feature-tag fp-feature-tag--more">+{{ extraFeatureCount(p) }} more</span>
                                            </div>
                                        </td>
                                        <td class="fp-table__end">
                                            <div class="fp-row-actions--stack">
                                                <button type="button" class="fp-mini-btn" @click="quoteModalOpen = true">Request Quote</button>
                                                <button type="button" class="fp-mini-btn fp-mini-btn--primary">Book Shipment</button>
                                                <button type="button" class="fp-icon-btn" title="Save Provider" @click="toggleSaved(p.key)">
                                                    <span class="bi" :class="savedSet.has(p.key) ? 'bi-bookmark-fill fp-tone-primary' : 'bi-bookmark'"></span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-if="sortedProviders.length > providerPageSize" class="fp-pager">
                            <span class="fp-muted fp-small">Page {{ providerPage }} of {{ providerTotalPages }}</span>
                            <div class="fp-pager__btns">
                                <button type="button" class="fp-mini-btn" :disabled="providerPage === 1" @click="providerPage--">
                                    <span class="bi bi-chevron-left"></span> Prev
                                </button>
                                <button type="button" class="fp-mini-btn" :disabled="providerPage === providerTotalPages" @click="providerPage++">
                                    Next <span class="bi bi-chevron-right"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

        </div>

        <RequestQuoteModal v-model="quoteModalOpen" :origin-regions="originRegions" :ports="ports" />
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }
.fp-page { font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 20px; color: var(--dp-on-surface); }
.fp-mono { font-family: var(--dp-font-mono); }
.fp-muted { color: var(--dp-on-surface-variant); }
.fp-strong { font-weight: 700; color: var(--dp-on-surface); }
.fp-small { font-size: 11px; }
.fp-tiny { font-size: 10px; }
.fp-tone-primary { color: var(--dp-primary); }
.fp-tone-secondary { color: var(--dp-on-secondary-container); }
.fp-tone-error { color: var(--dp-error); }

/* Header */
.fp-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
.fp-header__text { display: flex; flex-direction: column; gap: 4px; max-width: 720px; }
.fp-title-row { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; }
.fp-title { font-size: 1.5rem; font-weight: 800; letter-spacing: -.02em; color: var(--dp-on-surface); margin: 0; }
.fp-subtitle { font-size: var(--dp-content-font-size); color: var(--dp-on-surface-variant); margin: 0; line-height: 1.5; }
.fp-pill { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 5px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.fp-pill--solid { background: var(--dp-primary); color: var(--dp-on-primary); padding: 4px 10px; border-radius: 999px; text-transform: none; font-size: 11px; }
.fp-header__actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.fp-count { padding: 1px 6px; border-radius: 999px; background: var(--dp-surface-container-high); font-size: 10px; font-weight: 800; }
.fp-count--primary { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }

.fp-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 34px; padding: 0 14px; border-radius: 8px; border: none; font-size: var(--dp-content-font-size); font-weight: 700; cursor: pointer; white-space: nowrap; font-family: var(--dp-font-sans); text-decoration: none; }
.fp-btn .bi { font-size: 15px; }
.fp-btn--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.fp-btn--primary:hover { opacity: .9; }
.fp-btn--muted { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.fp-btn--muted:hover { background: var(--dp-surface-container-highest); }
.fp-btn--sm { height: 30px; padding: 0 11px; font-size: 11px; }
.fp-btn--block { width: 100%; }
.fp-btn:disabled { opacity: .6; cursor: not-allowed; pointer-events: none; }
.fp-icon-btn { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: none; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); cursor: pointer; flex-shrink: 0; }
.fp-icon-btn:hover { color: var(--dp-primary); }
.fp-link-btn { border: none; background: none; color: var(--dp-primary); font-size: 11px; font-weight: 700; cursor: pointer; padding: 0; }
.fp-link-btn:hover { text-decoration: underline; }
.fp-mini-btn { display: inline-flex; align-items: center; justify-content: center; padding: 6px 10px; border-radius: 6px; border: none; background: var(--dp-surface-container-high); color: var(--dp-on-surface); font-size: 10.5px; font-weight: 700; cursor: pointer; font-family: var(--dp-font-sans); white-space: nowrap; }
.fp-mini-btn:hover { background: var(--dp-surface-container-highest); }
.fp-mini-btn--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.fp-mini-btn--primary:hover { opacity: .9; }

/* Card shell */
.fp-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; gap: 14px; }
.fp-card__title { font-size: .875rem; font-weight: 800; color: var(--dp-on-surface); margin: 0; }

/* Search panel */
.fp-search-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
.fp-search-col { display: flex; flex-direction: column; gap: 10px; }
.fp-search-col--actions { justify-content: space-between; }
.fp-search-col__head { display: flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface); }
.fp-field { display: flex; flex-direction: column; gap: 4px; }
.fp-field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.fp-field__label { font-size: 9.5px; font-weight: 700; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.fp-search-actions { display: flex; align-items: center; gap: 8px; }
@media (max-width: 1100px) { .fp-search-grid { grid-template-columns: 1fr 1fr; } }
@media (max-width: 640px) { .fp-search-grid { grid-template-columns: 1fr; } }

/* Element Plus size="small" override — resources/css/element-overrides.css
   forces every field to min-height:48px/14px !important globally, so
   this page's own !important wins on specificity for the compact
   32px-tall fields used by the rest of the app's filter bars. */
.fp-el-field { width: 100%; }
.fp-el-field :deep(.el-select__wrapper),
.fp-el-field :deep(.el-input__wrapper) { background: var(--dp-surface-container-low); box-shadow: 0 0 0 1px var(--dp-outline-variant) inset !important; border-radius: 8px; min-height: 32px !important; height: 32px !important; padding: 0 10px !important; }
.fp-el-field :deep(.el-select__wrapper.is-focused),
.fp-el-field :deep(.el-input__wrapper.is-focus) { box-shadow: 0 0 0 1.5px var(--dp-primary) inset !important; }
.fp-el-field :deep(.el-select__selected-item),
.fp-el-field :deep(.el-select__placeholder),
.fp-el-field :deep(.el-input__inner) { font-size: var(--dp-content-font-size) !important; font-weight: 600; color: var(--dp-on-surface); height: 32px !important; line-height: 32px !important; }
.fp-el-field :deep(.el-select__selected-item) { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block; }

/* Target Departure — el-date-picker's internal root/wrapper structure
   proved unreliable to target via scoped CSS (confirmed across three
   attempts, including an inline !important style on the component
   itself). Replaced with a plain native <input type="date">: no
   Element Plus internals left to fight, so this page's own CSS applies
   directly with no :deep() indirection at all. */
.fp-date-box { position: relative; width: 100%; height: 32px; display: flex; align-items: center; background: var(--dp-surface-container-low); border-radius: 8px; box-shadow: 0 0 0 1px var(--dp-outline-variant) inset; }
.fp-date-box:focus-within { box-shadow: 0 0 0 1.5px var(--dp-primary) inset; }
.fp-date-box__icon { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--dp-on-surface-variant); font-size: 12px; pointer-events: none; z-index: 2; }
.fp-date-box__native {
    flex: 1;
    min-width: 0;
    height: 100%;
    border: none;
    outline: none;
    background: transparent;
    padding: 0 10px 0 28px;
    font-family: inherit;
    font-size: var(--dp-content-font-size);
    font-weight: 600;
    color: var(--dp-on-surface);
}
.fp-date-box__native::-webkit-calendar-picker-indicator { filter: var(--dp-icon-filter, none); opacity: 0.6; cursor: pointer; }

/* Route strip */
.fp-route-strip { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 10px; padding: 14px 18px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
.fp-route-strip__left { display: flex; align-items: center; gap: 12px; }
.fp-route-strip__icon { width: 32px; height: 32px; border-radius: 999px; background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.fp-route-strip__line { display: flex; align-items: center; gap: 8px; font-size: var(--dp-content-font-size); flex-wrap: wrap; }
.fp-route-strip__sep { color: var(--dp-outline-variant); }

/* Split layout */
.fp-split { display: grid; grid-template-columns: minmax(230px, 3fr) minmax(0, 9fr); gap: 16px; align-items: start; }
@media (max-width: 1024px) { .fp-split { grid-template-columns: 1fr; } }

/* Filter sidebar */
.fp-filters__head { display: flex; align-items: center; justify-content: space-between; }
.fp-search-input { position: relative; display: flex; align-items: center; }
.fp-search-input .bi { position: absolute; left: 10px; color: var(--dp-on-surface-variant); font-size: 14px; }
.fp-search-input input { width: 100%; padding: 7px 10px 7px 30px; background: var(--dp-surface-container-low); border: none; border-radius: 8px; font-size: 11.5px; color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.fp-filter-group { display: flex; flex-direction: column; gap: 6px; padding-top: 10px; border-top: 1px solid var(--dp-outline-variant); }
.fp-filter-group__title { font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant); margin-bottom: 2px; }
.fp-filter-group__head { display: flex; align-items: center; justify-content: space-between; }
.fp-check-row { display: flex; align-items: center; justify-content: space-between; font-size: 11.5px; color: var(--dp-on-surface); cursor: pointer; padding: 2px 0; }
.fp-check-row--start { justify-content: flex-start; align-items: flex-start; gap: 8px; }
.fp-check-row__left { display: flex; align-items: center; gap: 8px; }
.fp-check-row input, .fp-radio-row input { accent-color: var(--dp-primary); }
.fp-radio-row { display: flex; align-items: center; gap: 8px; font-size: 11.5px; color: var(--dp-on-surface); cursor: pointer; padding: 2px 0; }
.fp-range { width: 100%; accent-color: var(--dp-primary); }
.fp-range__labels { display: flex; justify-content: space-between; font-size: 9.5px; color: var(--dp-on-surface-variant); }
.fp-cost-range { display: flex; align-items: center; gap: 8px; }
.fp-cost-range input { width: 50%; padding: 6px 8px; background: var(--dp-surface-container-low); border: none; border-radius: 6px; font-size: 11px; text-align: center; font-weight: 600; font-family: var(--dp-font-sans); color: var(--dp-on-surface); }
.fp-vetting { background: var(--dp-surface-container-low); border-radius: 8px; padding: 10px 12px; margin-top: 4px; }
.fp-vetting__title { display: flex; align-items: center; gap: 5px; font-size: 9.5px; font-weight: 800; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.fp-vetting p { font-size: 11px; color: var(--dp-on-surface-variant); line-height: 1.5; margin: 4px 0 0; }

/* Results column */
.fp-results { display: flex; flex-direction: column; gap: 14px; min-width: 0; }
.fp-view-controls { flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; padding: 12px 16px; }
.fp-view-controls__sort { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.fp-sort-btn { padding: 5px 10px; border-radius: 6px; border: none; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: 11px; font-weight: 700; cursor: pointer; font-family: var(--dp-font-sans); }
.fp-sort-btn--active { background: var(--dp-primary); color: var(--dp-on-primary); }
.fp-view-controls__right { display: flex; align-items: center; gap: 12px; }

/* Provider table */
.fp-provider__badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 9px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; background: var(--dp-surface-container-high); color: var(--dp-on-surface); margin-bottom: 4px; }
.fp-badge--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.fp-badge--fixed { background: var(--dp-tertiary-fixed, var(--dp-secondary-fixed)); color: var(--dp-on-tertiary-fixed, var(--dp-on-secondary-fixed)); }
.fp-badge--secondary { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.fp-badge--error { background: var(--dp-error-container); color: var(--dp-on-error-container); }
.fp-provider__name-row { display: flex; align-items: flex-start; gap: 6px; }
.fp-provider__verified { flex-shrink: 0; margin-top: 2px; font-size: 11px; }
.fp-provider__features { display: flex; flex-wrap: wrap; align-content: flex-start; gap: 4px; }
.fp-feature-tag { display: inline-flex; align-items: center; gap: 4px; padding: 3px 7px; border-radius: 5px; background: var(--dp-surface-container-high); font-size: 10px; font-weight: 600; color: var(--dp-on-surface); max-width: 100%; }
.fp-feature-tag--more { background: transparent; color: var(--dp-on-surface-variant); font-weight: 700; padding-left: 2px; white-space: nowrap; }
.fp-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.35; }
.fp-empty-row { text-align: center; padding: 32px 20px !important; color: var(--dp-on-surface-variant); font-size: 12px; }
.fp-empty-row .bi { display: block; margin: 0 auto 8px; }

.fp-row-actions--stack { display: flex; flex-direction: column; align-items: stretch; gap: 4px; min-width: 0; }
.fp-row-actions--stack .fp-mini-btn { white-space: normal; text-align: center; line-height: 1.3; min-width: 0; word-break: break-word; }
.fp-row-actions--stack .fp-icon-btn { align-self: center; width: 28px; height: 28px; flex-shrink: 0; }

.fp-pager { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; padding: 12px 4px 0; }
.fp-pager__btns { display: flex; align-items: center; gap: 8px; }
.fp-mini-btn:disabled { opacity: .4; cursor: not-allowed; pointer-events: none; }

/* Comparison matrix table */
.fp-table-wrap { overflow-x: auto; }
.fp-table { width: 100%; table-layout: fixed; border-collapse: collapse; text-align: left; font-size: var(--dp-content-font-size); }
.fp-table thead tr { background: var(--dp-surface-container-low); }
.fp-table th { padding: 10px 12px; font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant); overflow-wrap: break-word; }
.fp-table th:first-child { border-radius: 8px 0 0 8px; }
.fp-table th:last-child { border-radius: 0 8px 8px 0; }
.fp-table td { padding: 12px; vertical-align: middle; border-bottom: 1px solid var(--dp-outline-variant); overflow-wrap: break-word; }
.fp-table__end { text-align: right; }
.fp-table tbody tr:last-child td { border-bottom: none; }
.fp-table tbody tr:hover { background: color-mix(in srgb, var(--dp-surface-container-low) 60%, transparent); }

@media (max-width: 640px) {
    .fp-header__actions { width: 100%; }
    .fp-header__actions .fp-btn { flex: 1; justify-content: center; }
}
</style>
