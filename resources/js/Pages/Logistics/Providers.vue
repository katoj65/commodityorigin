<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import RequestQuoteModal from '@/Components/Logistics/RequestQuoteModal.vue';
import QuoteRequestDetailsModal from '@/Components/Logistics/QuoteRequestDetailsModal.vue';

/* ── Structural/visual port of the uploaded "Find Logistics Provider"
   mockup (code.html + DESIGN.md), restyled with this app's own --dp-*
   theme tokens and Bootstrap Icons. Real data: originRegions/ports feed
   the reused RequestQuoteModal's selects, and quoteRequests is the
   authenticated user's own real quote-request ledger (the bottom "My
   Active Logistics Quote Requests" table + the header badge count). The
   provider directory, the route-search prefill, the filter sidebar, and
   the comparison matrix have no backing model in this app yet, so they
   stay illustrative — same convention as the Marketplace tab on the
   main Logistics page. The mockup's own standalone RFQ modal is not
   reimplemented here: "Request Formal Quote" instead opens the real,
   independent RequestQuoteModal component already built for this. ──── */
const props = defineProps({
    originRegions: { type: Array, default: () => [] },
    ports: { type: Array, default: () => [] },
    quoteRequests: { type: Array, default: () => [] },
});

const searchPanel = ref(null);
const ledger = ref(null);
const scrollTo = (el) => el?.scrollIntoView({ behavior: 'smooth' });

const prefillCleared = ref(false);

const transportModeOptions = [
    { key: 'multimodal', label: 'Multimodal (Road+Rail+Sea)', count: 8, checked: true },
    { key: 'ocean', label: 'Pure Ocean Freight', count: 5, checked: true },
    { key: 'air', label: 'Air Express Cargo', count: 3, checked: true },
    { key: 'road', label: 'Cross-Border Road Fleet', count: 6, checked: false },
];
const transportModeChecks = ref(Object.fromEntries(transportModeOptions.map((o) => [o.key, o.checked])));

const serviceTermOptions = [
    { key: 'door-port', label: 'Door-to-Port (Kampala → Jebel Ali)' },
    { key: 'port-port', label: 'Port-to-Port (Mombasa → Jebel Ali)' },
    { key: 'door-door', label: 'Door-to-Door (Full Customs Delivery)' },
];
const serviceTerm = ref('door-port');

const specializedRequirements = [
    { key: 'telemetry', label: 'Live IoT Telemetry (Temp & Moisture)', checked: true },
    { key: 'eudr', label: 'EUDR Geolocation & Phyto Filing', checked: true },
    { key: 'rects', label: 'RECTS Electronic Cargo Tracking Seal', checked: true },
    { key: 'ebl', label: 'Instant Digital Bill of Lading (eBL)', checked: false },
];
const specializedChecks = ref(Object.fromEntries(specializedRequirements.map((o) => [o.key, o.checked])));

const transitHorizon = ref(24);
const costTargetMin = ref(0.15);
const costTargetMax = ref(0.25);

const sortOptions = [
    { key: 'recommended', label: 'Recommended' },
    { key: 'lowest-rate', label: 'Lowest Rate' },
    { key: 'fastest-transit', label: 'Fastest Transit' },
];
const sortBy = ref('recommended');
const viewMode = ref('grid');

const transportModeDisplay = ref('multimodal');

const providers = [
    {
        key: 'agl', code: 'AGL', name: 'AGL East Africa (Africa Global Logistics)',
        badge: 'Top Match: Best Moisture Control', badgeTone: 'fp-badge--primary',
        sealIcon: 'shield-fill', sealLabel: 'UCDA Grade-A Carrier Seal',
        metaLine: 'Direct MSC Vessel Booking Slot', reliability: '99.2% On-Time Reliability',
        priceLabel: 'Indicative Multimodal Rate', price: '$3,850', perKgLabel: '$0.2005 / kg · Spot Valid 7 Days', priceTone: 'fp-tone-primary',
        perKgValue: 0.2005, transitDays: 21,
        route: [
            { title: 'Kampala Bonded ICD', note: 'Road Pick-up & Customs Seal', state: 'done', connector: 'truck' },
            { title: 'Naivasha SGR Terminal', note: 'Rail Transfer to Kilindini', state: 'pending', connector: 'train-front' },
            { title: 'Mombasa Kilindini Port', note: 'MSC Altair Feeder Vessel', state: 'pending', connector: 'water' },
            { title: 'Jebel Ali Port (Berth 14)', note: 'Discharge & DMCC Gate-in', state: 'final' },
        ],
        features: [
            { icon: 'clock', label: '21 Days (Gate-to-Discharge)' },
            { icon: 'broadcast', label: 'RECTS GPS Telemetry' },
            { icon: 'patch-check-fill', label: 'EUDR Polygon Compliant' },
            { label: 'Hermetic Dry-Van Desiccant Pack' },
        ],
    },
    {
        key: 'maersk', code: 'MAERSK', name: 'Maersk Line Eastern Africa',
        badge: 'Global Carrier', badgeTone: 'fp-badge--fixed',
        sealIcon: 'broadcast', sealLabel: 'Captain Peter Live IoT Included',
        metaLine: 'Guaranteed Container Allocation', reliability: 'Fastest Sea Loop',
        priceLabel: 'Guaranteed Spot Price', price: '$4,120', perKgLabel: '$0.2145 / kg · Spot Rate Lock Available', priceTone: '',
        perKgValue: 0.2145, transitDays: 19,
        corridor: 'Masaka Mill → Kampala ICD → Mombasa Berth 16 → Salalah Transshipment → Jebel Ali',
        corridorNote: 'Vessel Departure: Weekly (Every Tuesday)',
        features: [
            { icon: 'droplet-half', label: 'Relative Humidity Monitoring (≤62%)' },
            { icon: 'credit-card', label: 'Escrow Cargo Release Ready' },
            { label: 'Direct Phyto Inspection Desk' },
        ],
    },
    {
        key: 'bollore', code: 'BOLLORÉ', name: 'Bolloré Transport & Logistics / CMA CGM Desk',
        badge: 'Lowest Rate', badgeTone: 'fp-badge--secondary',
        sealIcon: 'building', sealLabel: 'Bonded Storage at Mombasa Kilindini',
        metaLine: 'UCDA Export Phyto Expeditor Desk', reliability: null,
        priceLabel: 'Economy Forwarder Rate', price: '$3,690', perKgLabel: '$0.1921 / kg · Standard Ocean Slot', priceTone: 'fp-tone-primary',
        perKgValue: 0.1921, transitDays: 24,
        corridor: 'Kampala Nakawa Hub → Malaba OSBP Border → Mombasa → Jebel Ali',
        corridorNote: 'Includes 7 Days Free Dwell at Kilindini',
        features: [
            { icon: 'shield-check', label: 'Customs Bonded Escort Included' },
            { label: 'All-Risk Cargo Insurance Options' },
        ],
    },
    {
        key: 'emirates', code: 'EMIRATES', name: 'Emirates SkyCargo Express (Air Freight)',
        badge: 'Micro-Lot Priority', badgeTone: 'fp-badge--error',
        sealIcon: 'airplane-fill', sealLabel: "Direct Entebbe (EBB) → Dubai (DWC)",
        metaLine: 'Climate-Controlled Cargo Hold (18°C Stable)', reliability: null,
        priceLabel: 'Priority Air Tariff', price: '$18,240', perKgLabel: '$0.9500 / kg · 2.5 Days Arrival', priceTone: 'fp-tone-error',
        perKgValue: 0.95, transitDays: 2.5,
        corridor: "Entebbe Int'l Airport (EBB) → Direct Cargo Freighter EK9231 → Dubai World Central (DWC)",
        corridorNote: 'Rapid 4h Customs Clearance',
        features: [
            { icon: 'thermometer-half', label: 'Zero Moisture Risk' },
            { label: 'Q-Grader Cupping Lot Recommended' },
        ],
        compareDefault: false,
    },
];

const sortedProviders = computed(() => {
    const list = [...providers];
    if (sortBy.value === 'lowest-rate') return list.sort((a, b) => a.perKgValue - b.perKgValue);
    if (sortBy.value === 'fastest-transit') return list.sort((a, b) => a.transitDays - b.transitDays);
    return list;
});

const compareSet = ref(new Set(providers.filter((p) => p.compareDefault !== false).map((p) => p.key)));
const compareCount = computed(() => compareSet.value.size);
function toggleCompare(key) {
    const next = new Set(compareSet.value);
    next.has(key) ? next.delete(key) : next.add(key);
    compareSet.value = next;
}

const savedSet = ref(new Set());
function toggleSaved(key) {
    const next = new Set(savedSet.value);
    next.has(key) ? next.delete(key) : next.add(key);
    savedSet.value = next;
}

const comparisonFeatures = [
    { label: 'Total Indicative Cost', agl: '$3,850 USD', maersk: '$4,120 USD', bollore: '$3,690 USD (Lowest)' },
    { label: 'Unit Freight Rate ($/kg)', agl: '$0.2005 / kg', maersk: '$0.2145 / kg', bollore: '$0.1921 / kg' },
    { label: 'Estimated Transit Window', agl: '21 Days (Road + SGR + Sea)', maersk: '19 Days (Express Ocean)', bollore: '24 Days (Standard Corridor)' },
    { label: 'Live IoT Telemetry', agl: { text: 'GPS + Geofence E-Seal', icon: 'check-circle-fill', tone: 'fp-tone-primary' }, maersk: { text: 'Captain Peter Temp/RH Sensors', icon: 'check-circle-fill', tone: 'fp-tone-primary' }, bollore: { text: 'Checkpoint Scanning Only', icon: 'dash-circle', tone: 'fp-muted' } },
    { label: 'Customs Pre-Clearance', agl: 'Automated Single-Window Uganda/Kenya', maersk: 'Digital eBL & Phyto Expedited', bollore: 'Manual Bond Brokerage at Malaba' },
    { label: 'Smart Escrow Integration', agl: { text: 'Native Bean Origin Smart Contract Release', tone: 'fp-tone-primary' }, maersk: { text: 'Native Bean Origin Smart Contract Release', tone: 'fp-tone-primary' }, bollore: { text: 'Requires Buyer Paperwork Endorsement', tone: 'fp-muted' } },
    { label: 'Insurance Coverage', agl: 'Marine Cargo All-Risk (ICC Class A)', maersk: 'Maersk Cargo Protect (Included)', bollore: 'Standard Carrier Liability + $180 Optional' },
];
const comparisonCell = (cell) => (typeof cell === 'string' ? { text: cell } : cell);

/* ── Request Formal Quote — opens the real, independent RequestQuoteModal
   (same component used on the main Logistics page), not the mockup's
   own static RFQ modal. */
const quoteModalOpen = ref(false);

/* ── My Active Logistics Quote Requests — real data. */
const statusMeta = (status) => ({
    pending: { tag: 'fp-tag--neutral', label: 'Pending Tender' },
    quoted: { tag: 'fp-tag--fixed', label: 'Quote Received' },
    accepted: { tag: 'fp-tag--primary', label: 'Accepted' },
    declined: { tag: 'fp-tag--error', label: 'Declined' },
}[status] ?? { tag: 'fp-tag--neutral', label: status ?? 'Unknown' });

const corridorFor = (q) => {
    const from = q.export_port?.name ?? q.origin_detail ?? '—';
    const to = q.destination_port?.name ?? '—';
    return `${from} → ${to}`;
};
const quoteAmountFor = (q) => (q.quoted_amount != null ? `${q.quoted_currency ?? 'USD'} ${Number(q.quoted_amount).toLocaleString()}` : 'Awaiting Quote');

const selectedQuoteRequest = ref(null);
const quoteDetailsOpen = ref(false);
function openQuoteRequestDetails(request) {
    selectedQuoteRequest.value = request;
    quoteDetailsOpen.value = true;
}
</script>

<template>
    <MainLayout title="Find Logistics Provider">
        <div class="fp-page">
            <!-- ── Header ──────────────────────────────────────────────────── -->
            <section class="fp-header">
                <div class="fp-header__text">
                    <div class="fp-title-row">
                        <h1 class="fp-title">Find Logistics Provider</h1>
                        <span class="fp-pill">Northern Corridor Live</span>
                    </div>
                    <p class="fp-subtitle">Discover vetted commodity freight handlers, benchmark dry-chain corridors, and negotiate bonded origin-to-destination transit terms.</p>
                </div>
                <div class="fp-header__actions">
                    <button type="button" class="fp-btn fp-btn--muted">
                        <span class="bi bi-bookmark"></span> Saved Providers <span class="fp-count">3</span>
                    </button>
                    <button type="button" class="fp-btn fp-btn--muted" @click="scrollTo(ledger)">
                        <span class="bi bi-receipt"></span> My Quote Requests <span class="fp-count fp-count--primary">{{ quoteRequests.length }}</span>
                    </button>
                    <button type="button" class="fp-btn fp-btn--primary" @click="scrollTo(searchPanel)">
                        <span class="bi bi-search"></span> Find a Provider
                    </button>
                </div>
            </section>

            <!-- ── Search panel ───────────────────────────────────────────── -->
            <section ref="searchPanel" class="fp-card fp-search">
                <div v-if="!prefillCleared" class="fp-prefill">
                    <div class="fp-prefill__text">
                        <span class="bi bi-box2"></span>
                        <span>Prefilled from Lot: <strong>LOT-UG-RB-00482</strong> (Ugandan Robusta Screen 18 · Grade 1 Export)</span>
                    </div>
                    <div class="fp-prefill__actions">
                        <span class="fp-muted fp-tiny">UCDA Quality Certificate: #Q-2026-9941</span>
                        <button type="button" class="fp-link-btn" @click="prefillCleared = true">Clear Prefill</button>
                    </div>
                </div>

                <div class="fp-search-grid">
                    <div class="fp-search-col">
                        <div class="fp-search-col__head fp-tone-primary"><span class="bi bi-send-fill"></span> Origin Hub</div>
                        <div class="fp-field">
                            <label class="fp-field__label">Country & Sub-Region</label>
                            <div class="fp-field__static">Uganda (Central / Buganda) <span class="bi bi-chevron-down"></span></div>
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">Dry Mill / Collection Point</label>
                            <input type="text" value="Masaka Union Dry Mill, Plot 14" />
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">Staging Depot / ICD</label>
                            <input type="text" value="Kampala Bonded ICD (Nakawa)" />
                        </div>
                    </div>
                    <div class="fp-search-col">
                        <div class="fp-search-col__head fp-tone-secondary"><span class="bi bi-pin-map-fill"></span> Destination Port</div>
                        <div class="fp-field">
                            <label class="fp-field__label">Destination Country</label>
                            <div class="fp-field__static">United Arab Emirates (UAE) <span class="bi bi-chevron-down"></span></div>
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">City / Receiving Port</label>
                            <input type="text" value="Dubai / Jebel Ali Port (AEJEA)" />
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">Berth / Bonded Warehouse</label>
                            <input type="text" value="Jebel Ali FZE Berth 14 - DMCC Coffee Centre" />
                        </div>
                    </div>
                    <div class="fp-search-col">
                        <div class="fp-search-col__head"><span class="bi bi-moisture"></span> Cargo Specifications</div>
                        <div class="fp-field-row">
                            <div class="fp-field">
                                <label class="fp-field__label">Commodity</label>
                                <div class="fp-field__static fp-field__static--sm">Robusta FAQ Sc.18</div>
                            </div>
                            <div class="fp-field">
                                <label class="fp-field__label">Packaging</label>
                                <div class="fp-field__static fp-field__static--sm">GrainPro 60kg</div>
                            </div>
                        </div>
                        <div class="fp-field-row">
                            <div class="fp-field">
                                <label class="fp-field__label">Quantity</label>
                                <input type="text" value="320 Bags (1x 20' FCL)" />
                            </div>
                            <div class="fp-field">
                                <label class="fp-field__label">Net Weight</label>
                                <input type="text" value="19,200 KG (19.2 MT)" />
                            </div>
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">Moisture Max</label>
                            <div class="fp-field__static fp-field__static--between">
                                <span>12.5% Target Dry-Chain</span>
                                <span class="fp-tone-primary fp-strong">Standard OK</span>
                            </div>
                        </div>
                    </div>
                    <div class="fp-search-col fp-search-col--actions">
                        <div>
                            <div class="fp-search-col__head" style="color: var(--dp-secondary);"><span class="bi bi-sliders"></span> Corridor Preferences</div>
                            <div class="fp-field">
                                <label class="fp-field__label">Transport Mode</label>
                                <el-select v-model="transportModeDisplay" size="small" class="fp-el-select" disabled>
                                    <el-option label="Multimodal: Road + SGR + Ocean via Mombasa" value="multimodal" />
                                </el-select>
                            </div>
                            <div class="fp-field-row">
                                <div class="fp-field">
                                    <label class="fp-field__label">Terms</label>
                                    <div class="fp-field__static fp-field__static--sm">Door-to-Port</div>
                                </div>
                                <div class="fp-field">
                                    <label class="fp-field__label">Target Departure</label>
                                    <div class="fp-field__static fp-field__static--sm">Oct 18, 2026</div>
                                </div>
                            </div>
                        </div>
                        <div class="fp-search-actions">
                            <button type="button" class="fp-btn fp-btn--primary fp-btn--block">
                                <span class="bi bi-search"></span> Search Verified Providers
                            </button>
                            <button type="button" class="fp-icon-btn" title="Reset Filters"><span class="bi bi-arrow-clockwise"></span></button>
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

            <!-- ── AI Logistics Provider Advisor ──────────────────────────── -->
            <section class="fp-ai">
                <div class="fp-ai__icon"><span class="bi bi-robot"></span></div>
                <div class="fp-ai__body">
                    <div class="fp-ai__eyebrow">
                        <span>Copilot Logistics Intelligence</span>
                        <span class="fp-ai__badge">Live Corridor Advisory</span>
                    </div>
                    <p>
                        For <strong>19.2 MT of Robusta Screen 18</strong> departing mid-October via Mombasa, <strong>AGL East Africa</strong> provides the optimum dry-van integrity against high monsoon relative humidity in the Indian Ocean transit segment at <strong>$0.2005 / kg</strong>. If your buyer at DMCC Coffee Centre requires certified real-time moisture telematics to release irrevocable L/C funds, select <strong>Maersk Line</strong> equipped with Captain Peter sensors.
                    </p>
                </div>
                <div class="fp-ai__actions">
                    <button type="button" class="fp-chip"><span class="bi bi-clock"></span> Compare Port Dwell (Mombasa)</button>
                    <button type="button" class="fp-chip"><span class="bi bi-shield-check"></span> EUDR & Phyto Expedited Desks</button>
                    <button type="button" class="fp-chip fp-chip--secondary"><span class="bi bi-file-earmark-text"></span> Draft Multi-Carrier RFQ</button>
                </div>
            </section>

            <!-- ── Split view: filters + results ──────────────────────────── -->
            <div class="fp-split">
                <!-- Filter sidebar -->
                <aside class="fp-card fp-filters">
                    <div class="fp-filters__head">
                        <h2 class="fp-card__title">Carrier Filters</h2>
                        <button type="button" class="fp-link-btn">Reset All</button>
                    </div>

                    <div class="fp-field">
                        <label class="fp-field__label">Carrier Search</label>
                        <div class="fp-search-input">
                            <span class="bi bi-search"></span>
                            <input type="text" placeholder="e.g. Bollore, MSC, AGL..." />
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
                            <div class="fp-compare-indicator"><span class="bi bi-arrow-left-right"></span> <strong>{{ compareCount }}</strong> Selected for Comparison</div>
                            <div class="fp-view-toggle">
                                <button type="button" class="fp-view-toggle__btn" :class="{ 'fp-view-toggle__btn--active': viewMode === 'grid' }" title="Card View" @click="viewMode = 'grid'"><span class="bi bi-grid-3x3-gap"></span></button>
                                <button type="button" class="fp-view-toggle__btn" :class="{ 'fp-view-toggle__btn--active': viewMode === 'table' }" title="Table View" @click="viewMode = 'table'"><span class="bi bi-table"></span></button>
                            </div>
                        </div>
                    </div>

                    <div v-for="p in sortedProviders" :key="p.key" class="fp-card fp-provider">
                        <span v-if="p.badge" class="fp-provider__ribbon" :class="p.badgeTone">{{ p.badge }}</span>
                        <div class="fp-provider__top">
                            <div class="fp-provider__identity">
                                <div class="fp-provider__logo">{{ p.code }}</div>
                                <div>
                                    <div class="fp-provider__name-row">
                                        <h3 class="fp-provider__name">{{ p.name }}</h3>
                                        <span class="bi bi-patch-check-fill fp-tone-primary" title="UCDA Verified Carrier"></span>
                                    </div>
                                    <div class="fp-provider__meta">
                                        <span><span class="bi" :class="`bi-${p.sealIcon}`"></span> {{ p.sealLabel }}</span>
                                        <span>·</span>
                                        <span>{{ p.metaLine }}</span>
                                        <template v-if="p.reliability">
                                            <span>·</span>
                                            <span class="fp-tone-primary fp-strong">{{ p.reliability }}</span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div class="fp-provider__price">
                                <span class="fp-field__label">{{ p.priceLabel }}</span>
                                <div class="fp-provider__price-value" :class="p.priceTone">{{ p.price }} <span class="fp-muted fp-tiny">total</span></div>
                                <span class="fp-tone-secondary fp-small fp-strong">{{ p.perKgLabel }}</span>
                            </div>
                        </div>

                        <div v-if="p.route" class="fp-route-visualizer">
                            <template v-for="(step, i) in p.route" :key="step.title">
                                <div class="fp-route-visualizer__step">
                                    <span class="fp-route-visualizer__marker" :class="{ 'fp-route-visualizer__marker--active': step.state === 'done', 'fp-route-visualizer__marker--final': step.state === 'final' }">{{ i + 1 }}</span>
                                    <div>
                                        <div class="fp-strong fp-small">{{ step.title }}</div>
                                        <div class="fp-muted fp-tiny">{{ step.note }}</div>
                                    </div>
                                </div>
                                <div v-if="i < p.route.length - 1" class="fp-route-visualizer__connector">
                                    <span v-if="step.connector" class="bi" :class="`bi-${step.connector}`"></span>
                                </div>
                            </template>
                        </div>
                        <div v-else class="fp-corridor-strip">
                            <div><span class="fp-strong">Corridor:</span> <span class="fp-muted">{{ p.corridor }}</span></div>
                            <div class="fp-corridor-strip__right">
                                <span class="fp-tone-primary fp-strong">{{ p.transitDays }} Days Total</span>
                                <span class="fp-muted">·</span>
                                <span class="fp-muted">{{ p.corridorNote }}</span>
                            </div>
                        </div>

                        <div class="fp-provider__bottom">
                            <div class="fp-provider__features">
                                <span v-for="f in p.features" :key="f.label" class="fp-feature-tag">
                                    <span v-if="f.icon" class="bi fp-tone-primary" :class="`bi-${f.icon}`"></span> {{ f.label }}
                                </span>
                            </div>
                            <div class="fp-provider__actions">
                                <label class="fp-compare-check">
                                    <input type="checkbox" :checked="compareSet.has(p.key)" @change="toggleCompare(p.key)" /> Compare
                                </label>
                                <button type="button" class="fp-icon-btn" title="Save Provider" @click="toggleSaved(p.key)">
                                    <span class="bi" :class="savedSet.has(p.key) ? 'bi-bookmark-fill fp-tone-primary' : 'bi-bookmark'"></span>
                                </button>
                                <button type="button" class="fp-btn fp-btn--muted fp-btn--sm" @click="quoteModalOpen = true">Request Formal Quote</button>
                                <button type="button" class="fp-btn fp-btn--primary fp-btn--sm">Book Shipment</button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- ── Carrier Comparison Matrix ──────────────────────────────── -->
            <section class="fp-card">
                <div class="fp-card__head">
                    <div>
                        <div class="fp-card__title-row">
                            <h2 class="fp-card__title">Carrier Comparison Matrix</h2>
                            <span class="fp-pill">{{ compareCount }} Providers Selected</span>
                        </div>
                        <p class="fp-card__subtitle">Benchmark metrics for Lot: LOT-UG-RB-00482 (19,200 kg Robusta Screen 18)</p>
                    </div>
                    <div class="fp-card__head-actions">
                        <button type="button" class="fp-btn fp-btn--muted"><span class="bi bi-download"></span> Export PDF Sheet</button>
                        <button type="button" class="fp-btn fp-btn--primary">Request Joint RFQ</button>
                    </div>
                </div>

                <div class="fp-table-wrap">
                    <table class="fp-table">
                        <colgroup>
                            <col style="width: 25%" /><col style="width: 25%" /><col style="width: 25%" /><col style="width: 25%" />
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Feature & Metric</th>
                                <th class="fp-tone-primary">AGL East Africa (Recommended)</th>
                                <th class="fp-tone-text-tertiary">Maersk Line Eastern Africa</th>
                                <th class="fp-tone-secondary">Bolloré Logistics / CMA</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in comparisonFeatures" :key="row.label">
                                <td class="fp-strong">{{ row.label }}</td>
                                <td>
                                    <span :class="comparisonCell(row.agl).tone ?? 'fp-tone-primary'" class="fp-strong">
                                        <span v-if="comparisonCell(row.agl).icon" class="bi" :class="`bi-${comparisonCell(row.agl).icon}`"></span>
                                        {{ comparisonCell(row.agl).text }}
                                    </span>
                                </td>
                                <td>
                                    <span :class="comparisonCell(row.maersk).tone ?? ''">
                                        <span v-if="comparisonCell(row.maersk).icon" class="bi" :class="`bi-${comparisonCell(row.maersk).icon}`"></span>
                                        {{ comparisonCell(row.maersk).text }}
                                    </span>
                                </td>
                                <td>
                                    <span :class="comparisonCell(row.bollore).tone ?? ''">
                                        <span v-if="comparisonCell(row.bollore).icon" class="bi" :class="`bi-${comparisonCell(row.bollore).icon}`"></span>
                                        {{ comparisonCell(row.bollore).text }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- ── My Active Logistics Quote Requests (real data) ─────────── -->
            <section ref="ledger" class="fp-card">
                <div class="fp-card__head">
                    <div>
                        <h2 class="fp-card__title">My Active Logistics Quote Requests (RFQs)</h2>
                        <p class="fp-card__subtitle">Live carrier quotes, validity countdowns, and booking actions.</p>
                    </div>
                    <Link :href="route('logistics.index')" class="fp-link">View All Requests <span class="bi bi-arrow-right"></span></Link>
                </div>

                <div v-if="quoteRequests.length" class="fp-table-wrap">
                    <table class="fp-table">
                        <thead>
                            <tr>
                                <th>RFQ Identifier</th>
                                <th>Carrier / Desk</th>
                                <th>Cargo Spec</th>
                                <th>Route Corridor</th>
                                <th>Indicative Quote</th>
                                <th>Status</th>
                                <th class="fp-table__end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="q in quoteRequests" :key="q.id">
                                <td class="fp-strong fp-mono fp-small">{{ q.reference }}</td>
                                <td>{{ q.quoted_by?.name ?? 'Pending Assignment' }}</td>
                                <td class="fp-muted fp-small">{{ q.cargo_description }}</td>
                                <td class="fp-muted fp-small">{{ corridorFor(q) }}</td>
                                <td class="fp-strong fp-tone-primary fp-small">{{ quoteAmountFor(q) }}</td>
                                <td><span class="fp-tag" :class="statusMeta(q.status).tag">{{ statusMeta(q.status).label }}</span></td>
                                <td class="fp-table__end">
                                    <button type="button" class="fp-mini-btn" @click="openQuoteRequestDetails(q)">View Details</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="fp-empty">
                    <span class="bi bi-receipt" style="font-size: 20px;"></span>
                    <span>No quote requests yet. Use "Request Formal Quote" on a provider above to submit one.</span>
                </div>
            </section>
        </div>

        <RequestQuoteModal v-model="quoteModalOpen" :origin-regions="originRegions" :ports="ports" />
        <QuoteRequestDetailsModal v-model="quoteDetailsOpen" :request="selectedQuoteRequest" />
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
.fp-tone-text-tertiary { color: var(--dp-tertiary, var(--dp-on-secondary-container)); }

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
.fp-icon-btn { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: none; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); cursor: pointer; flex-shrink: 0; }
.fp-icon-btn:hover { color: var(--dp-primary); }
.fp-link-btn { border: none; background: none; color: var(--dp-primary); font-size: 11px; font-weight: 700; cursor: pointer; padding: 0; }
.fp-link-btn:hover { text-decoration: underline; }
.fp-link { display: inline-flex; align-items: center; gap: 4px; font-size: var(--dp-content-font-size); font-weight: 700; color: var(--dp-primary); text-decoration: none; }
.fp-mini-btn { display: inline-flex; align-items: center; padding: 6px 10px; border-radius: 6px; border: none; background: var(--dp-surface-container-high); color: var(--dp-on-surface); font-size: 10.5px; font-weight: 700; cursor: pointer; font-family: var(--dp-font-sans); }
.fp-mini-btn:hover { background: var(--dp-surface-container-highest); }

/* Card shell */
.fp-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; gap: 14px; }
.fp-card__head { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 12px; }
.fp-card__title-row { display: flex; align-items: center; gap: 8px; }
.fp-card__title { font-size: .875rem; font-weight: 800; color: var(--dp-on-surface); margin: 0; }
.fp-card__subtitle { font-size: 11px; color: var(--dp-on-surface-variant); margin: 2px 0 0; }
.fp-card__head-actions { display: flex; align-items: center; gap: 8px; }

/* Search panel */
.fp-prefill { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 14px; background: var(--dp-surface-container-low); border-radius: 8px; font-size: 11.5px; }
.fp-prefill__text { display: flex; align-items: center; gap: 8px; color: var(--dp-primary); font-weight: 600; }
.fp-prefill__actions { display: flex; align-items: center; gap: 12px; }
.fp-search-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
.fp-search-col { display: flex; flex-direction: column; gap: 10px; }
.fp-search-col--actions { justify-content: space-between; }
.fp-search-col__head { display: flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface); }
.fp-field { display: flex; flex-direction: column; gap: 4px; }
.fp-field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.fp-field__label { font-size: 9.5px; font-weight: 700; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.fp-field__static { padding: 8px 10px; background: var(--dp-surface-container-low); border-radius: 8px; font-size: var(--dp-content-font-size); font-weight: 600; color: var(--dp-on-surface); display: flex; align-items: center; justify-content: space-between; }
.fp-field__static--sm { font-size: 11px; display: block; }
.fp-field__static--between { justify-content: space-between; font-size: 11px; }
.fp-field input[type="text"] { width: 100%; padding: 8px 10px; background: var(--dp-surface-container-low); border: none; border-radius: 8px; font-size: var(--dp-content-font-size); font-weight: 600; color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.fp-field input[type="text"]:focus { outline: 2px solid var(--dp-primary); outline-offset: -1px; }
.fp-el-select { width: 100%; }
.fp-el-select :deep(.el-select__wrapper) { background: var(--dp-surface-container-low); box-shadow: none !important; border-radius: 8px; min-height: 34px !important; padding: 0 10px !important; }
.fp-el-select :deep(.el-select__selected-item) { font-size: var(--dp-content-font-size) !important; font-weight: 600; }
.fp-search-actions { display: flex; align-items: center; gap: 8px; }
@media (max-width: 1100px) { .fp-search-grid { grid-template-columns: 1fr 1fr; } }
@media (max-width: 640px) { .fp-search-grid { grid-template-columns: 1fr; } }

/* Route strip */
.fp-route-strip { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 10px; padding: 14px 18px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
.fp-route-strip__left { display: flex; align-items: center; gap: 12px; }
.fp-route-strip__icon { width: 32px; height: 32px; border-radius: 999px; background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.fp-route-strip__line { display: flex; align-items: center; gap: 8px; font-size: var(--dp-content-font-size); flex-wrap: wrap; }
.fp-route-strip__sep { color: var(--dp-outline-variant); }

/* AI advisor */
.fp-ai { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 14px; background: var(--dp-surface-container-low); border-radius: 12px; padding: 18px 20px; }
.fp-ai__icon { width: 36px; height: 36px; border-radius: 10px; background: var(--dp-primary); color: var(--dp-on-primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.fp-ai__body { flex: 1; min-width: 240px; }
.fp-ai__eyebrow { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; }
.fp-ai__eyebrow span:first-child { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-primary); }
.fp-ai__badge { font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 4px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface-variant); }
.fp-ai__body p { font-size: var(--dp-content-font-size); color: var(--dp-on-surface); line-height: 1.6; margin: 0; }
.fp-ai__actions { display: flex; flex-wrap: wrap; gap: 6px; flex-shrink: 0; }
.fp-chip { display: inline-flex; align-items: center; gap: 6px; padding: 6px 11px; border-radius: 6px; border: none; background: var(--dp-surface-container-lowest); color: var(--dp-primary); font-size: 11px; font-weight: 600; cursor: pointer; font-family: var(--dp-font-sans); }
.fp-chip:hover { background: var(--dp-surface-container-high); }
.fp-chip--secondary { color: var(--dp-on-secondary-container); }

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
.fp-compare-indicator { display: flex; align-items: center; gap: 6px; font-size: 11.5px; font-weight: 600; color: var(--dp-primary); }
.fp-view-toggle { display: flex; align-items: center; background: var(--dp-surface-container-low); border-radius: 8px; padding: 2px; gap: 2px; }
.fp-view-toggle__btn { display: flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 6px; border: none; background: transparent; color: var(--dp-on-surface-variant); cursor: pointer; }
.fp-view-toggle__btn--active { background: var(--dp-surface-container-lowest); color: var(--dp-primary); }

/* Provider card */
.fp-provider { position: relative; gap: 16px; }
.fp-provider__ribbon { position: absolute; top: 0; right: 0; padding: 5px 12px; border-radius: 0 10px 0 10px; font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.fp-badge--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.fp-badge--fixed { background: var(--dp-tertiary-fixed, var(--dp-secondary-fixed)); color: var(--dp-on-tertiary-fixed, var(--dp-on-secondary-fixed)); }
.fp-badge--secondary { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.fp-badge--error { background: var(--dp-error-container); color: var(--dp-on-error-container); }
.fp-provider__top { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 14px; }
.fp-provider__identity { display: flex; align-items: flex-start; gap: 14px; }
.fp-provider__logo { width: 52px; height: 52px; border-radius: 10px; background: var(--dp-surface-container-low); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: .9rem; color: var(--dp-primary); text-align: center; padding: 4px; flex-shrink: 0; }
.fp-provider__name-row { display: flex; align-items: center; gap: 6px; }
.fp-provider__name { font-size: .9375rem; font-weight: 800; color: var(--dp-on-surface); margin: 0; }
.fp-provider__meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 11px; color: var(--dp-on-surface-variant); margin-top: 3px; }
.fp-provider__meta .bi { color: var(--dp-on-secondary-container); font-size: 12px; }
.fp-provider__price { text-align: right; }
.fp-provider__price-value { font-size: 1.25rem; font-weight: 800; color: var(--dp-on-surface); }

/* Route visualizer */
.fp-route-visualizer { display: flex; align-items: center; background: var(--dp-surface-container-low); border-radius: 10px; padding: 14px; flex-wrap: wrap; gap: 8px; }
.fp-route-visualizer__step { display: flex; align-items: center; gap: 8px; flex: 1; min-width: 150px; }
.fp-route-visualizer__marker { width: 24px; height: 24px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface); font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.fp-route-visualizer__marker--active { background: var(--dp-primary); color: var(--dp-on-primary); }
.fp-route-visualizer__marker--final { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.fp-route-visualizer__connector { flex: 0.6; height: 1px; background: var(--dp-outline-variant); position: relative; min-width: 24px; display: flex; align-items: center; justify-content: center; }
.fp-route-visualizer__connector .bi { background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: 13px; padding: 0 4px; }

.fp-corridor-strip { background: var(--dp-surface-container-low); border-radius: 10px; padding: 12px 14px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; font-size: var(--dp-content-font-size); }
.fp-corridor-strip__right { display: flex; align-items: center; gap: 8px; font-size: 11px; }

.fp-provider__bottom { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
.fp-provider__features { display: flex; flex-wrap: wrap; gap: 6px; }
.fp-feature-tag { display: inline-flex; align-items: center; gap: 5px; padding: 5px 9px; border-radius: 6px; background: var(--dp-surface-container-high); font-size: 11px; font-weight: 600; color: var(--dp-on-surface); }
.fp-provider__actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.fp-compare-check { display: flex; align-items: center; gap: 6px; font-size: 11.5px; font-weight: 600; color: var(--dp-on-surface); cursor: pointer; margin-right: 4px; }
.fp-compare-check input { accent-color: var(--dp-primary); }

/* Comparison / ledger tables */
.fp-table-wrap { overflow-x: auto; }
.fp-table { width: 100%; table-layout: fixed; border-collapse: collapse; text-align: left; font-size: var(--dp-content-font-size); }
.fp-table thead tr { background: var(--dp-surface-container-low); }
.fp-table th { padding: 10px 12px; font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant); overflow-wrap: break-word; }
.fp-table th:first-child { border-radius: 8px 0 0 8px; }
.fp-table th:last-child { border-radius: 0 8px 8px 0; }
.fp-table td { padding: 12px; vertical-align: middle; border-bottom: 1px solid var(--dp-outline-variant); overflow-wrap: break-word; }
.fp-table tbody tr:last-child td { border-bottom: none; }
.fp-table tbody tr:hover { background: color-mix(in srgb, var(--dp-surface-container-low) 60%, transparent); }
.fp-table__end { text-align: right; }

.fp-tag { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px; font-size: 10px; font-weight: 800; white-space: nowrap; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }
.fp-tag--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.fp-tag--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.fp-tag--neutral { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.fp-tag--error { background: var(--dp-error); color: #fff; }

.fp-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; padding: 32px 20px; text-align: center; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.5; background: var(--dp-surface-container-low); border-radius: 10px; }

@media (max-width: 640px) {
    .fp-header__actions { width: 100%; }
    .fp-header__actions .fp-btn { flex: 1; justify-content: center; }
}
</style>
