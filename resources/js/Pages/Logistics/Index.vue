<script setup>
import { computed, ref } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';

/* ── Structural/visual port of the uploaded "Logistics Intelligence &
   Shipping Management" mockup (code.html + DESIGN.md), restyled with this
   app's own --dp-* theme tokens and Bootstrap Icons instead of the
   mockup's Tailwind palette and Material Symbols. This pass is a pure
   static mockup — everything below is illustrative dummy data, matching
   the pattern used by PurchasePage.vue before it was wired to real
   records. The controller still renders ports/originRegions/summary, so
   the props are kept to avoid a prop-shape mismatch, but the template
   does not bind to them in this pass. ───────────────────────────────── */
defineProps({
    ports: { type: Array, default: () => [] },
    originRegions: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
});

const activeTab = ref('shipments');
const drawerOpen = ref(false);

const kpis = [
    { label: 'Active Shipments', value: '14', note: 'Consignments in motion', dot: true, trend: '+3 vs previous cycle', trendIcon: 'graph-up-arrow' },
    { label: 'Awaiting Booking', value: '3', note: 'Allocations pending B/L', badge: 'STAGE 1', foot: '60 MT green Robusta' },
    { label: 'In Transit', value: '8', note: 'FCL sea & road freight', icon: 'water', footRow: [{ label: 'MOMBASA', value: '5' }, { label: 'DWC', value: '3' }] },
    { label: 'Delayed / At Risk', value: '2', note: 'Flagged corridor alerts', tone: 'error', icon: 'exclamation-triangle-fill', foot: 'Malaba & Bab-el-Mandeb' },
    { label: 'Expected (7D)', value: '4', note: 'Dest: Jebel Ali & RTM', icon: 'clock', foot: '100% on EDI schedule' },
];

const routeOrigins = ['Masaka', 'Mbale', 'Mubende', 'Kasese', 'Kapchorwa'];
const routeExitPorts = ['Mombasa (Kilindini)', 'Dar es Salaam', 'Entebbe (Air)'];
const routeDestPorts = ['Jebel Ali, UAE', 'Rotterdam, Netherlands', 'Hamburg, Germany', 'Genoa, Italy'];
const routeOriginSelected = ref(routeOrigins[0]);
const routeExitSelected = ref(routeExitPorts[0]);
const routeDestSelected = ref(routeDestPorts[0]);

const routeComparisons = [
    { corridor: 'Masaka → Mombasa → Jebel Ali', mode: 'Rail + Ocean', leadTime: '22 Days', cost: '$3,850', risk: 'Low Risk', riskTone: 'primary', recommended: true },
    { corridor: 'Masaka → Dar es Salaam → Jebel Ali', mode: 'Road + Ocean', leadTime: '27 Days', cost: '$4,120', risk: 'Moderate Risk', riskTone: 'secondary' },
    { corridor: 'Entebbe → Jebel Ali (Direct Air)', mode: 'Direct Air Cargo', leadTime: '2 Days', cost: '$9,400', risk: 'Low Risk', riskTone: 'primary' },
];

/* ── Freight Cost Calculator — live client-side math over editable
   inputs, same convention as the uploaded mockup's own drawer quote
   breakdown; not a claim of live carrier rates. */
const calcWeight = ref(20);
const calcCargoValue = ref(76000);
const calcFreightRate = ref(0.0825);
const calcInsuranceRate = ref(0.3);
const calcInlandHaulage = ref(1420);
const calcThcDocs = ref(540);

const calcWeightKg = computed(() => calcWeight.value * 1000);
const calcOceanFreight = computed(() => calcWeightKg.value * calcFreightRate.value);
const calcInsurance = computed(() => calcCargoValue.value * (calcInsuranceRate.value / 100));
const calcTotalFreight = computed(() => calcInlandHaulage.value + calcOceanFreight.value + calcThcDocs.value + calcInsurance.value);
const calcLandedCost = computed(() => calcCargoValue.value + calcTotalFreight.value);
const calcPerKg = computed(() => (calcWeightKg.value > 0 ? calcTotalFreight.value / calcWeightKg.value : 0));

const fmtUsd = (n) => `$${Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
const fmtUsd4 = (n) => `$${Number(n || 0).toFixed(4)}`;

const registerFilters = ['All (14)', 'Allocated (3)', 'In Transit (8)', 'Customs Issue (2)', 'Archived (22)'];

const shipments = [
    {
        ref: 'SHP-2026-0089', container: 'MSCU-9481029', lot: 'LOT-UG-RB-00482', cargo: '20 MT • Robusta Screen 18 (333 Bags)',
        carrier: 'AGL / MSC Altair', voyage: 'Voyage UG-9418', route: 'Masaka Dry Mill → Jebel Ali', via: 'Via Naivasha SGR & Kilindini',
        status: 'In Maritime Transit', statusTone: 'primary', note: 'Gulf of Aden Red Sea Alt', noteIcon: 'info-circle-fill',
        eta: 'Oct 12, 2026', etaNote: 'On Target (-4 hrs)', etaTone: 'primary', actions: ['Telemetry', 'Docs', 'More'],
    },
    {
        ref: 'SHP-2026-0084', container: 'MSK-8819034', lot: 'LOT-UG-AB-00189', cargo: '20 MT • Bugisu AA Organic (GrainPro)',
        carrier: 'Maersk Eastern / Aras', voyage: 'Voyage MSK-0491', route: 'Mbale Union → Port of Hamburg', via: 'Via Malaba OSBP & Mombasa',
        status: 'Customs Hold (Malaba)', statusTone: 'error', note: '+14h OSBP Dwell Delay', noteTone: 'error',
        eta: 'Oct 28, 2026', etaNote: 'Delayed (+2 Days)', etaTone: 'error', actions: ['Resolve Hold', 'Docs'], highlight: true,
    },
    {
        ref: 'SHP-2026-0091', container: 'SGN-TRK-4412', lot: 'LOT-UG-RB-00502', cargo: '40 MT • Fine Robusta (2x FCL 20ft)',
        carrier: 'Siginon Road Haulage', voyage: 'Fleet GPS #991', route: 'Mubende Estate → Kilindini Berth 16', via: 'Via Eldoret-Nakuru Highway',
        status: 'Road Transit (Nakuru)', statusTone: 'neutral', note: 'RECTS Seal #UG4492 Intact', noteTone: 'primary',
        eta: 'Oct 04, 2026', etaNote: 'On Schedule (Speed: 58 km/h)', etaTone: 'primary', actions: ['GPS Feed', 'More'],
    },
    {
        ref: 'SHP-2026-0078', container: 'EK-CARGO-2104', lot: 'LOT-UG-AB-00214', cargo: '1.5 MT • Q90+ Microlot Honey Anaerobic',
        carrier: 'Emirates SkyCargo', voyage: 'Flight EK-730 B777F', route: 'Entebbe (EBB) → Dubai DWC', via: 'Express Cold-Chain Palletized',
        status: 'Out for Final Delivery', statusTone: 'fixed', note: 'Roastery Bay 4 Unloading',
        eta: 'Today, 14:00', etaNote: 'Pre-Cleared DXB Customs', etaTone: 'primary', actions: ['Confirm Drop', 'QR'],
    },
];

const providers = [
    {
        code: 'AGL', badge: 'UCDA Certified', name: 'Africa Global Logistics (AGL)', tagline: 'Verified Multimodal Carrier • East Africa Division',
        desc: 'Direct corridor operations connecting Kampala Bonded ICD, Naivasha Inland Container Depot, and Port of Mombasa Berth 16. Integrated digital RECTS seals and phytosanitary processing.',
        stats: [{ label: 'Coffee Handled (30d):', value: '140+ FCL (2,800 MT)' }, { label: 'Avg Lead (Masaka-DXB):', value: '21 Days' }, { label: 'Carrier Rating:', value: '4.9 / 5.0', star: true }],
        primaryAction: 'Book Consignment', secondaryAction: 'Request Instant Quote',
    },
    {
        code: 'MSK', badge: 'Captain Peter IoT', name: 'Maersk Line Eastern Africa', tagline: 'Global Maritime Ocean Carrier • Direct Loops',
        desc: 'Guaranteed ocean allocation from Kilindini Harbour Mombasa directly to Port of Jebel Ali, Rotterdam, and Hamburg. Live ambient telemetry and moisture reporting inside GrainPro liners.',
        stats: [{ label: 'Coffee Handled (30d):', value: '320+ FCL (6,400 MT)' }, { label: 'Avg Lead (MOM-RTM):', value: '26 Days (Cape Loop)' }, { label: 'Carrier Rating:', value: '4.8 / 5.0', star: true }],
        primaryAction: 'Instant Maritime Allocation', secondaryAction: 'View Schedule Loops',
    },
    {
        code: 'SGN', badge: 'RECTS Digital Seal', badgeTone: 'secondary', name: 'Siginon Global Logistics', tagline: 'Cross-Border Overland Haulage & Bonded Warehousing',
        desc: 'Specialized in dry mill direct collection: Masaka, Mbale, and Mubende straight to Mombasa bonded yards. Fleet fitted with geo-fenced e-seals to bypass common border queues.',
        stats: [{ label: 'Active Fleet Trucks:', value: '84 GPS-Tracked Heavy' }, { label: 'Lead (Mill to Port):', value: '4 Days Expedited' }, { label: 'Carrier Rating:', value: '4.7 / 5.0', star: true }],
        primaryAction: 'Book Overland Haulage', secondaryAction: 'Check Truck Availability',
    },
    {
        code: 'EK', badge: 'MicroLot Express', name: 'Emirates SkyCargo', tagline: 'Entebbe (EBB) → Dubai (DXB/DWC) Direct Air Corridor',
        desc: 'Premium fast-track dispatch for high-scoring Q-Grade specialty microlots, COE winners, and urgent roaster sample parcels. Temperature-controlled hold with guaranteed delivery within 36 hours.',
        stats: [{ label: 'Transit Duration:', value: '5h 25m Direct Flight' }, { label: 'Daily Cargo Capacity:', value: '18 MT Pallet Space' }, { label: 'Carrier Rating:', value: '5.0 / 5.0', star: true }],
        primaryAction: 'Book Air Freight', secondaryAction: 'Air Rate Calculator',
    },
];

const gauges = [
    { label: 'Internal Temp', value: '22.4°C', note: 'Normal range', icon: 'thermometer-half' },
    { label: 'Relative Humidity', value: '61.2%', note: 'GrainPro Target <65%', icon: 'droplet-half', tone: 'primary' },
    { label: 'Vessel Speed', value: '16.8 kn', note: 'Heading 032° NE', icon: 'speedometer2' },
    { label: 'E-Seal Integrity', value: 'INTACT', note: 'RECTS Verified', icon: 'lock-fill', tone: 'primary' },
];

const milestones = [
    { step: '1', date: 'Sep 24', title: 'Farmgate & Mill', place: 'Masaka Union Dry Mill', note: 'Loaded & Weighed', state: 'done' },
    { step: '2', date: 'Sep 25', title: 'Inspection & Phyto', place: 'Kampala Inland ICD', note: 'UCDA Quality Passed', state: 'done' },
    { step: '3', date: 'Sep 27', title: 'SGR Rail Intermodal', place: 'Naivasha Inland Depot', note: 'Transferred to Flatcar', state: 'done' },
    { step: '4', date: 'Sep 29', title: 'Port Berth Loading', place: 'Kilindini Berth 16', note: 'Stowed aboard MSC Altair', state: 'done' },
    { step: '5', date: 'LIVE NOW', title: 'Maritime Transit', place: 'Arabian Sea Corridor', note: 'ETA Jebel Ali: 4 Days', state: 'active' },
    { step: '6', date: 'Oct 12', title: 'Port Discharge', place: 'Jebel Ali Terminal 2', note: 'Pending Arrival', state: 'pending' },
    { step: '7', date: 'Oct 14', title: 'Destination Outturn', place: 'Roastery Warehouse Bay', note: 'Escrow Final Release', state: 'pending' },
];

const phytoChecks = [
    { label: 'UCDA Phyto Seal #0941:', value: 'Cleared' },
    { label: 'KRA Transit Bond Form T812:', value: 'Validated' },
    { label: 'EU Deforestation (EUDR) Polygon:', value: 'Cryptographically Attached' },
];

const quickActions = ['Compare Mombasa vs Dar es Salaam routes', 'Calculate CIF Landed Cost to Hamburg', 'Generate Multi-Carrier Freight RFQ', 'Check EUDR Transit Traceability Pack'];

const drawerSteps = ['1. Coffee Details', '2. Routing', '3. Carrier', '4. Quotation'];

const carrierOptions = [
    { name: 'AGL Multimodal + MSC Ocean', note: 'Lead time: 22 Days • Naivasha SGR Rail Link', price: '$3,850', selected: true },
    { name: 'Maersk Line Express Loop', note: 'Lead time: 19 Days • IoT Captain Peter included', price: '$4,120' },
];

const costBreakdown = [
    { label: 'Inland Haulage (Masaka to Mombasa):', value: '$1,420' },
    { label: 'Ocean Freight 20ft FCL:', value: '$1,650' },
    { label: 'Terminal Handling Charges (THC):', value: '$380' },
    { label: 'Marine All-Risk Cargo Insurance:', value: '$240' },
    { label: 'UCDA & RECTS Customs Documentation:', value: '$160' },
];
</script>

<template>
    <MainLayout title="Logistics Intelligence">
        <div class="log-page">
            <!-- ── Context header ─────────────────────────────────────────── -->
            <section class="log-header">
                <div class="log-header__text">
                    <h1 class="log-title">Logistics</h1>
                    <p class="log-subtitle">End-to-end East African coffee export corridor orchestration, multimodal container telemetry, and freight intelligence.</p>
                    <div class="log-badges">
                        <span class="log-badge log-badge--fixed"><span class="log-badge__dot"></span>Northern Corridor: Optimal</span>
                        <span class="log-badge"><span class="bi bi-reception-4"></span>Active Telemetry: 14 Nodes</span>
                        <span class="log-badge"><span class="bi bi-patch-check-fill"></span>Live Carrier Index: 98.4%</span>
                    </div>
                </div>
                <div class="log-header__actions">
                    <button type="button" class="log-btn log-btn--primary" @click="drawerOpen = true">
                        <span class="bi bi-plus-square"></span> Book a Shipment
                    </button>
                    <button type="button" class="log-btn log-btn--muted" @click="activeTab = 'marketplace'">
                        <span class="bi bi-truck"></span> Find Provider
                    </button>
                    <button type="button" class="log-btn log-btn--muted" @click="activeTab = 'shipments'">
                        <span class="bi bi-send"></span> Track Consignment
                    </button>
                    <button type="button" class="log-btn log-btn--muted">
                        <span class="bi bi-receipt"></span> Request Quote
                    </button>
                </div>
            </section>

            <!-- ── KPI strip ──────────────────────────────────────────────── -->
            <section class="log-kpi-grid">
                <div v-for="k in kpis" :key="k.label" class="log-kpi">
                    <div class="log-kpi__head">
                        <span class="log-kpi__label" :class="{ 'log-tone-error': k.tone === 'error' }">{{ k.label }}</span>
                        <span v-if="k.dot" class="log-dot"></span>
                        <span v-else-if="k.badge" class="log-tag">{{ k.badge }}</span>
                        <span v-else-if="k.icon" class="bi" :class="[`bi-${k.icon}`, k.tone === 'error' ? 'log-tone-error' : 'log-tone-text']"></span>
                    </div>
                    <div class="log-kpi__value" :class="{ 'log-tone-error': k.tone === 'error' }">{{ k.value }}</div>
                    <div class="log-kpi__note">{{ k.note }}</div>
                    <div v-if="k.trend" class="log-kpi__foot log-tone-text"><span class="bi" :class="`bi-${k.trendIcon}`"></span> {{ k.trend }}</div>
                    <div v-else-if="k.footRow" class="log-kpi__foot log-kpi__foot--row log-mono">
                        <span v-for="f in k.footRow" :key="f.label">{{ f.label }}: {{ f.value }}</span>
                    </div>
                    <div v-else-if="k.foot" class="log-kpi__foot" :class="[k.tone === 'error' ? 'log-tone-error' : '', k.mono ? 'log-mono' : '']">
                        <span v-if="k.tone === 'error'" class="bi bi-exclamation-triangle-fill"></span> {{ k.foot }}
                    </div>
                </div>
            </section>

            <!-- ── East Africa Coffee Route Engine ───────────────────────── -->
            <section class="log-card">
                <div class="log-card__head">
                    <div>
                        <h2 class="log-card__title">East Africa Coffee Route Engine</h2>
                        <p class="log-card__subtitle">Compare origin-to-destination corridors across cost, lead time, and congestion risk.</p>
                    </div>
                </div>
                <div class="log-route-form">
                    <div class="log-filter">
                        <label class="log-filter__label">Origin Coffee Region</label>
                        <el-select v-model="routeOriginSelected" size="small" class="log-el-select">
                            <el-option v-for="o in routeOrigins" :key="o" :label="o" :value="o" />
                        </el-select>
                    </div>
                    <div class="log-filter">
                        <label class="log-filter__label">Export Gateway</label>
                        <el-select v-model="routeExitSelected" size="small" class="log-el-select">
                            <el-option v-for="p in routeExitPorts" :key="p" :label="p" :value="p" />
                        </el-select>
                    </div>
                    <div class="log-filter">
                        <label class="log-filter__label">Destination Port</label>
                        <el-select v-model="routeDestSelected" size="small" class="log-el-select">
                            <el-option v-for="d in routeDestPorts" :key="d" :label="d" :value="d" />
                        </el-select>
                    </div>
                    <button type="button" class="log-btn log-btn--primary">
                        <span class="bi bi-signpost-split"></span> Compare Routes
                    </button>
                </div>
                <div class="log-route-grid">
                    <div v-for="r in routeComparisons" :key="r.corridor" class="log-route-card">
                        <div class="log-route-card__head">
                            <span v-if="r.recommended" class="log-tag log-tag--fixed">Recommended</span>
                            <span class="log-tag" :class="`log-tag--${r.riskTone}`">{{ r.risk }}</span>
                        </div>
                        <div class="log-strong log-small">{{ r.corridor }}</div>
                        <div class="log-muted log-tiny">{{ r.mode }}</div>
                        <div class="log-route-card__stats">
                            <div>
                                <span class="log-muted log-tiny">Lead Time</span>
                                <div class="log-strong log-small">{{ r.leadTime }}</div>
                            </div>
                            <div>
                                <span class="log-muted log-tiny">Est. Freight</span>
                                <div class="log-tone-text log-mono log-strong log-small">{{ r.cost }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ── Freight Cost Calculator ────────────────────────────────── -->
            <section class="log-card">
                <div class="log-card__head">
                    <div>
                        <h2 class="log-card__title">Freight Cost Calculator</h2>
                        <p class="log-card__subtitle">Estimate landed cost per shipment from net weight, freight rate, and insurance basis.</p>
                    </div>
                </div>
                <div class="log-calc-grid">
                    <div class="log-calc-inputs">
                        <div class="log-filter">
                            <label class="log-filter__label">Net Weight (MT)</label>
                            <input type="number" v-model.number="calcWeight" min="0" step="0.5" />
                        </div>
                        <div class="log-filter">
                            <label class="log-filter__label">Cargo Value, FOB (USD)</label>
                            <input type="number" v-model.number="calcCargoValue" min="0" step="100" />
                        </div>
                        <div class="log-filter">
                            <label class="log-filter__label">Ocean Freight Rate (USD / kg)</label>
                            <input type="number" v-model.number="calcFreightRate" min="0" step="0.001" />
                        </div>
                        <div class="log-filter">
                            <label class="log-filter__label">Insurance Rate (%)</label>
                            <input type="number" v-model.number="calcInsuranceRate" min="0" step="0.05" />
                        </div>
                        <div class="log-filter">
                            <label class="log-filter__label">Inland Haulage (USD)</label>
                            <input type="number" v-model.number="calcInlandHaulage" min="0" step="10" />
                        </div>
                        <div class="log-filter">
                            <label class="log-filter__label">THC & Customs Docs (USD)</label>
                            <input type="number" v-model.number="calcThcDocs" min="0" step="10" />
                        </div>
                    </div>
                    <div class="log-cost-box log-calc-result">
                        <div class="log-cost-row"><span class="log-muted">Inland Haulage:</span><span>{{ fmtUsd(calcInlandHaulage) }}</span></div>
                        <div class="log-cost-row"><span class="log-muted">Ocean Freight:</span><span>{{ fmtUsd(calcOceanFreight) }}</span></div>
                        <div class="log-cost-row"><span class="log-muted">Terminal Handling & Customs Docs:</span><span>{{ fmtUsd(calcThcDocs) }}</span></div>
                        <div class="log-cost-row"><span class="log-muted">Marine Insurance:</span><span>{{ fmtUsd(calcInsurance) }}</span></div>
                        <div class="log-cost-row log-cost-row--total">
                            <span class="log-strong">Total Freight & Insurance:</span>
                            <span class="log-tone-text log-mono log-strong">{{ fmtUsd(calcTotalFreight) }}</span>
                        </div>
                        <div class="log-cost-foot log-mono log-muted">{{ fmtUsd4(calcPerKg) }} per kg net green coffee</div>
                        <div class="log-calc-landed">
                            <span class="log-eyebrow-xs">Estimated Landed Cost (CIF)</span>
                            <div class="log-calc-landed__value log-mono">{{ fmtUsd(calcLandedCost) }}</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ── Workspace tabs ─────────────────────────────────────────── -->
            <div class="log-tabs">
                <button type="button" class="log-tab" :class="{ 'log-tab--active': activeTab === 'shipments' }" @click="activeTab = 'shipments'">
                    <span class="bi bi-box2"></span> Consignment Management (14)
                </button>
                <button type="button" class="log-tab" :class="{ 'log-tab--active': activeTab === 'marketplace' }" @click="activeTab = 'marketplace'">
                    <span class="bi bi-diagram-3"></span> Logistics Marketplace & Providers
                </button>
                <button type="button" class="log-tab" :class="{ 'log-tab--active': activeTab === 'telemetry' }" @click="activeTab = 'telemetry'">
                    <span class="bi bi-broadcast"></span> Corridor Telemetry & Live Journey
                </button>
            </div>

            <!-- ── TAB 1: Consignment Register ────────────────────────────── -->
            <div v-if="activeTab === 'shipments'" class="log-card">
                <div class="log-card__head">
                    <div>
                        <h2 class="log-card__title">Active Consignment Register</h2>
                        <p class="log-card__subtitle">Live telemetry, phytosanitary clearance states, and port-of-loading transitions.</p>
                    </div>
                    <div class="log-register-controls">
                        <div class="log-filter-pills">
                            <button v-for="(f, i) in registerFilters" :key="f" type="button" class="log-filter-pill" :class="{ 'log-filter-pill--active': i === 0, 'log-tone-error': f.startsWith('Customs') }">{{ f }}</button>
                        </div>
                        <button type="button" class="log-mini-btn"><span class="bi bi-sliders"></span> Filter</button>
                        <button type="button" class="log-mini-btn"><span class="bi bi-download"></span> Export Manifest</button>
                    </div>
                </div>

                <div class="log-table-wrap">
                    <table class="log-table">
                        <thead>
                            <tr>
                                <th>Shipment Ref</th>
                                <th>Coffee Cargo / Lot</th>
                                <th>Carrier & Vessel</th>
                                <th>Corridor Routing</th>
                                <th>Current Node & Risk Status</th>
                                <th>ETA Destination</th>
                                <th class="log-table__end">Action Controls</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="s in shipments" :key="s.ref" :class="{ 'log-row--highlight': s.highlight }">
                                <td>
                                    <div class="log-strong log-mono">{{ s.ref }}</div>
                                    <div class="log-muted log-tiny log-mono">{{ s.container }}</div>
                                </td>
                                <td>
                                    <div class="log-strong">{{ s.lot }}</div>
                                    <div class="log-muted log-small">{{ s.cargo }}</div>
                                </td>
                                <td>
                                    <div class="log-strong log-small">{{ s.carrier }}</div>
                                    <div class="log-muted log-tiny log-mono">{{ s.voyage }}</div>
                                </td>
                                <td>
                                    <div class="log-small">{{ s.route }}</div>
                                    <div class="log-muted log-tiny">{{ s.via }}</div>
                                </td>
                                <td>
                                    <span class="log-tag" :class="`log-tag--${s.statusTone}`">{{ s.status }}</span>
                                    <div v-if="s.note" class="log-small" :class="s.noteTone ? `log-tone-${s.noteTone}` : 'log-tone-secondary'" style="margin-top: 3px;">
                                        <span v-if="s.noteIcon" class="bi" :class="`bi-${s.noteIcon}`"></span> {{ s.note }}
                                    </div>
                                </td>
                                <td>
                                    <div class="log-strong">{{ s.eta }}</div>
                                    <div class="log-tiny" :class="`log-tone-${s.etaTone}`">{{ s.etaNote }}</div>
                                </td>
                                <td class="log-table__end">
                                    <div class="log-row-actions">
                                        <button type="button" class="log-mini-btn" :class="{ 'log-mini-btn--error': s.statusTone === 'error' }">{{ s.actions[0] }}</button>
                                        <button type="button" class="log-icon-btn"><span class="bi bi-file-earmark-text"></span></button>
                                        <button type="button" class="log-icon-btn"><span class="bi bi-three-dots-vertical"></span></button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ── TAB 2: Marketplace & Provider Discovery ───────────────── -->
            <div v-if="activeTab === 'marketplace'" class="log-tab-content">
                <div class="log-card">
                    <div class="log-filters-grid">
                        <div class="log-filter log-filter--wide">
                            <label class="log-filter__label">Search Carriers or Freight Forwarders</label>
                            <div class="log-search">
                                <span class="bi bi-search"></span>
                                <input type="text" placeholder="AGL, Maersk, Siginon, multimodal rail..." />
                            </div>
                        </div>
                        <div class="log-filter">
                            <label class="log-filter__label">Transit Corridor</label>
                            <select>
                                <option>Kampala → Mombasa → Global</option>
                                <option>Masaka → Dar es Salaam Port</option>
                                <option>Entebbe Express Airfreight</option>
                                <option>Inland ICD Naivasha SGR Link</option>
                            </select>
                        </div>
                        <div class="log-filter">
                            <label class="log-filter__label">Transport Modality</label>
                            <select>
                                <option>All Multimodal Combinations</option>
                                <option>Ocean Freight (FCL / LCL)</option>
                                <option>Overland GPS Fleet (RECTS)</option>
                                <option>Rail Intermodal (SGR Freight)</option>
                                <option>Cold-Chain Air Cargo</option>
                            </select>
                        </div>
                        <div class="log-filter">
                            <label class="log-filter__label">Packaging Capability</label>
                            <select>
                                <option>GrainPro Hermetic Liners</option>
                                <option>Standard 60kg Jute Bags</option>
                                <option>Dry Bulk Container Liners (21 MT)</option>
                                <option>Air Freight Thermo-Insulated Box</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="log-provider-grid">
                    <div v-for="p in providers" :key="p.code" class="log-provider-card">
                        <div>
                            <div class="log-provider-card__top">
                                <div class="log-provider-card__logo">{{ p.code }}</div>
                                <span class="log-tag" :class="p.badgeTone === 'secondary' ? 'log-tag--secondary' : 'log-tag--fixed'">
                                    <span v-if="p.badge === 'UCDA Certified'" class="bi bi-patch-check-fill"></span>{{ p.badge }}
                                </span>
                            </div>
                            <h3 class="log-provider-card__name">{{ p.name }}</h3>
                            <p class="log-provider-card__tagline">{{ p.tagline }}</p>
                            <p class="log-provider-card__desc">{{ p.desc }}</p>
                            <div class="log-provider-card__stats">
                                <div v-for="st in p.stats" :key="st.label" class="log-provider-card__stat">
                                    <span class="log-muted">{{ st.label }}</span>
                                    <span class="log-strong" :class="st.star ? 'log-tone-text' : ''"><span v-if="st.star" class="bi bi-star-fill"></span> {{ st.value }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="log-provider-card__actions">
                            <button type="button" class="log-btn log-btn--primary log-btn--block log-btn--sm" @click="drawerOpen = true">{{ p.primaryAction }}</button>
                            <button type="button" class="log-btn log-btn--muted log-btn--block log-btn--sm">{{ p.secondaryAction }}</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── TAB 3: Corridor Telemetry & Live Journey ──────────────── -->
            <div v-if="activeTab === 'telemetry'" class="log-tab-content">
                <div class="log-card">
                    <div class="log-telemetry-head">
                        <div>
                            <div class="log-badge log-badge--fixed log-badge--live"><span class="log-badge__dot"></span>ACTIVE CONTAINER LIVE TELEMETRY</div>
                            <h2 class="log-card__title" style="margin-top: 8px;">Consignment SHP-2026-0089: Masaka Union Dry Mill to Port of Jebel Ali</h2>
                            <p class="log-card__subtitle">Carrier: AGL / MSC Altair • Container: MSCU-9481029 • Seal: UCDA-RECTS-88912 • 333 GrainPro Bags (20.0 MT Net)</p>
                        </div>
                        <div class="log-gauge-strip">
                            <div v-for="g in gauges" :key="g.label" class="log-gauge">
                                <span class="log-eyebrow-xs">{{ g.label }}</span>
                                <div class="log-gauge__value log-mono" :class="g.tone === 'primary' ? 'log-tone-text' : ''"><span v-if="g.icon === 'lock-fill'" class="bi bi-lock-fill"></span> {{ g.value }}</div>
                                <span class="log-tiny" :class="g.tone === 'primary' ? 'log-tone-text' : 'log-muted'">{{ g.note }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Spatial journey milestones -->
                    <div class="log-milestones">
                        <div v-for="m in milestones" :key="m.step" class="log-milestone" :class="`log-milestone--${m.state}`">
                            <div class="log-milestone__top">
                                <span class="log-milestone__marker">{{ m.state === 'done' ? '✓' : (m.state === 'active' ? '●' : m.step) }}</span>
                                <span class="log-mono log-tiny" :class="m.state === 'active' ? 'log-tone-text log-strong' : 'log-muted'">{{ m.date }}</span>
                            </div>
                            <div class="log-strong log-small">{{ m.title }}</div>
                            <div class="log-muted log-tiny">{{ m.place }}</div>
                            <div class="log-tiny" :class="m.state === 'pending' ? 'log-muted' : 'log-tone-text log-strong'" style="margin-top: 4px;">{{ m.note }}</div>
                        </div>
                    </div>

                    <!-- Map + climate log -->
                    <div class="log-telemetry-grid">
                        <div class="log-map-card">
                            <div class="log-map-card__head">
                                <span><span class="bi bi-map"></span> Northern Corridor GIS Geotracking Route</span>
                                <span class="log-mono log-tiny log-muted">LAT: 11.8291° N &nbsp; LON: 51.2940° E</span>
                            </div>
                            <div class="log-map-card__body">
                                <div class="log-map-card__pin">
                                    <div class="log-tone-text log-strong log-small">MSC Altair (Voyage UG-9418)</div>
                                    <p class="log-muted log-tiny">Cruising steady in Gulf of Aden shipping fairway under international naval escort protocol.</p>
                                </div>
                            </div>
                        </div>
                        <div class="log-climate-card">
                            <h4 class="log-card__title" style="font-size: .75rem;">Container Climate Log (7 Days)</h4>
                            <p class="log-card__subtitle">GrainPro inner atmosphere integrity monitoring.</p>
                            <div class="log-sparkline">
                                <div class="log-sparkline__head">
                                    <span>Moisture Stability (% RH)</span>
                                    <span class="log-tone-text log-mono log-strong">61.2%</span>
                                </div>
                                <svg viewBox="0 0 200 60" class="log-sparkline__svg">
                                    <path d="M0,45 Q25,35 50,38 T100,32 T150,34 T200,28" fill="none" stroke="currentColor" stroke-width="2.5" />
                                    <path d="M0,45 Q25,35 50,38 T100,32 T150,34 T200,28 L200,60 L0,60 Z" fill="currentColor" fill-opacity="0.08" />
                                </svg>
                                <div class="log-sparkline__foot log-mono"><span>Sep 27 (Masaka)</span><span>Oct 01 (At Sea)</span></div>
                            </div>
                            <div class="log-phyto-list">
                                <div v-for="c in phytoChecks" :key="c.label" class="log-phyto-row">
                                    <span class="log-muted">{{ c.label }}</span>
                                    <span class="log-strong log-tone-text">{{ c.value }}</span>
                                </div>
                            </div>
                            <button type="button" class="log-btn log-btn--muted log-btn--block log-btn--sm">Download Sensor Certificate (PDF)</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── AI Corridor Copilot ────────────────────────────────────── -->
            <section class="log-ai">
                <div class="log-ai__main">
                    <div class="log-ai__eyebrow">
                        <span class="log-ai__icon"><span class="bi bi-robot"></span></span>
                        <span>AI Corridor Copilot • Proactive Route Dispatch</span>
                    </div>
                    <p class="log-ai__body">
                        <strong class="log-tone-error">Active Corridor Alert:</strong> Malaba One-Stop Border Post (Uganda-Kenya border) is currently experiencing a
                        <strong>14-hour customs backlog</strong> due to Kenya Revenue Authority manifest system latency. Bean Origin recommends diverting upcoming
                        consignments <em>(BTH-2026-0049 & LOT-UG-RB-00502)</em> onto the direct <strong>Naivasha SGR Rail Inland Depot</strong> route.
                    </p>
                    <div class="log-ai__actions">
                        <span class="log-eyebrow-xs" style="margin: 0;">Quick Action Scenarios:</span>
                        <button v-for="q in quickActions" :key="q" type="button" class="log-chip">{{ q }}</button>
                    </div>
                </div>
                <div class="log-ai__impact">
                    <span class="log-eyebrow-xs">Rerouting Impact</span>
                    <div class="log-ai__impact-value">Save 36 Hours</div>
                    <p class="log-muted log-small">Reduces dwell penalties by $320 per container and avoids quality moisture fluctuations.</p>
                    <button type="button" class="log-btn log-btn--primary log-btn--block log-btn--sm">Apply AI Reroute Plan</button>
                </div>
            </section>
        </div>

        <!-- ── Booking drawer ─────────────────────────────────────────────── -->
        <Teleport to="body">
            <div v-if="drawerOpen" class="log-drawer-overlay" @click="drawerOpen = false"></div>
            <div class="log-drawer" :class="{ 'log-drawer--open': drawerOpen }">
                <div class="log-drawer__head">
                    <div>
                        <span class="log-eyebrow-xs">New Coffee Consignment</span>
                        <h2 class="log-card__title" style="margin-top: 2px;">Book Multimodal Shipment</h2>
                    </div>
                    <button type="button" class="log-icon-btn" @click="drawerOpen = false"><span class="bi bi-x-lg"></span></button>
                </div>
                <div class="log-drawer__steps">
                    <span v-for="(s, i) in drawerSteps" :key="s" :class="i === 0 ? 'log-tone-text log-strong' : 'log-muted'">{{ s }}</span>
                </div>
                <div class="log-drawer__body">
                    <div>
                        <h3 class="log-drawer__step-title"><span class="log-drawer__step-num">1</span> Select Coffee Lot & Quantity</h3>
                        <div class="log-form-grid">
                            <div class="log-filter log-filter--wide">
                                <label class="log-filter__label">Coffee Lot Reference</label>
                                <select>
                                    <option>LOT-UG-RB-00482 (20 MT • Robusta Screen 18)</option>
                                    <option>LOT-UG-AB-00189 (20 MT • Bugisu AA Organic)</option>
                                    <option>LOT-UG-RB-00502 (40 MT • Fine Robusta Double Lot)</option>
                                </select>
                            </div>
                            <div class="log-filter">
                                <label class="log-filter__label">Packaging Format</label>
                                <select>
                                    <option>GrainPro Hermetic Bags (60kg)</option>
                                    <option>Standard Jute Sacks (60kg)</option>
                                    <option>Dry Bulk Liner Container (21.6 MT)</option>
                                </select>
                            </div>
                            <div class="log-filter">
                                <label class="log-filter__label">Bag Count</label>
                                <input type="number" value="333" />
                            </div>
                        </div>
                    </div>

                    <div>
                        <h3 class="log-drawer__step-title"><span class="log-drawer__step-num">2</span> Corridor Route & Warehousing</h3>
                        <div class="log-form-grid">
                            <div class="log-filter">
                                <label class="log-filter__label">Origin Dry Mill</label>
                                <input type="text" value="Masaka Union Dry Mill" readonly />
                            </div>
                            <div class="log-filter">
                                <label class="log-filter__label">Consolidation ICD</label>
                                <input type="text" value="Kampala Bonded ICD" readonly />
                            </div>
                            <div class="log-filter">
                                <label class="log-filter__label">Port of Loading</label>
                                <input type="text" value="Mombasa Kilindini Berth 16" readonly />
                            </div>
                            <div class="log-filter">
                                <label class="log-filter__label">Destination Port</label>
                                <select>
                                    <option>Port of Jebel Ali, UAE (DXB)</option>
                                    <option>Port of Rotterdam, Netherlands (RTM)</option>
                                    <option>Port of Hamburg, Germany (HAM)</option>
                                    <option>Port of Genoa, Italy (GOA)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h3 class="log-drawer__step-title"><span class="log-drawer__step-num">3</span> Carrier Selection</h3>
                        <div class="log-carrier-list">
                            <label v-for="c in carrierOptions" :key="c.name" class="log-carrier-option">
                                <div class="log-carrier-option__left">
                                    <input type="radio" name="carrier" :checked="c.selected" />
                                    <div>
                                        <div class="log-strong log-small">{{ c.name }}</div>
                                        <div class="log-muted log-tiny">{{ c.note }}</div>
                                    </div>
                                </div>
                                <span class="log-mono log-strong" :class="c.selected ? 'log-tone-text' : ''">{{ c.price }}</span>
                            </label>
                        </div>
                    </div>

                    <div class="log-cost-box">
                        <h3 class="log-drawer__step-title" style="margin-bottom: 8px;">Cost & Freight Breakdown (CIF Jebel Ali)</h3>
                        <div class="log-cost-row" v-for="c in costBreakdown" :key="c.label">
                            <span class="log-muted">{{ c.label }}</span><span>{{ c.value }}</span>
                        </div>
                        <div class="log-cost-row log-cost-row--total">
                            <span class="log-strong">Total Consolidated CIF Freight:</span>
                            <span class="log-tone-text log-mono log-strong">$3,850.00</span>
                        </div>
                        <div class="log-cost-foot log-mono log-muted">$0.1925 per kg net green coffee</div>
                    </div>
                </div>
                <div class="log-drawer__foot">
                    <button type="button" class="log-btn log-btn--muted" @click="drawerOpen = false">Cancel</button>
                    <button type="button" class="log-btn log-btn--primary" @click="drawerOpen = false">Confirm Booking & Issue B/L</button>
                </div>
            </div>
        </Teleport>
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }

.log-page { font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 24px; color: var(--dp-on-surface); }
.log-mono { font-family: var(--dp-font-mono); }
.log-muted { color: var(--dp-on-surface-variant); }
.log-strong { font-weight: 700; color: var(--dp-on-surface); }
.log-small { font-size: 11px; }
.log-tiny { font-size: 10px; }
.log-tone-text { color: var(--dp-primary); }
.log-tone-secondary { color: var(--dp-on-secondary-container); }
.log-tone-error { color: var(--dp-error); }
.log-eyebrow-xs { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-on-surface-variant); margin-bottom: 4px; }

/* Header */
.log-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 20px; }
.log-header__text { display: flex; flex-direction: column; gap: 6px; max-width: 760px; }
.log-title { font-size: 1.5rem; font-weight: 800; letter-spacing: -.02em; color: var(--dp-on-surface); margin: 2px 0 0; }
.log-subtitle { font-size: var(--dp-content-font-size); color: var(--dp-on-surface-variant); margin: 0; line-height: 1.5; }
.log-badges { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 2px; }
.log-badge { display: inline-flex; align-items: center; gap: 6px; padding: 3px 9px; border-radius: 5px; font-size: 10px; font-weight: 800; background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.log-badge--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.log-badge--live { font-size: 11px; padding: 4px 10px; border-radius: 6px; margin-bottom: 0; }
.log-badge__dot { width: 6px; height: 6px; border-radius: 999px; background: currentColor; }
.log-header__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }

.log-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 36px; padding: 0 16px; border-radius: 8px; border: none; font-size: var(--dp-content-font-size); font-weight: 700; cursor: pointer; white-space: nowrap; font-family: var(--dp-font-sans); text-decoration: none; transition: opacity .12s ease, background .12s ease; }
.log-btn .bi { font-size: 16px; }
.log-btn--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.log-btn--primary:hover { opacity: .9; }
.log-btn--muted { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.log-btn--muted:hover { background: var(--dp-surface-container-highest); }
.log-btn--sm { height: 32px; padding: 0 12px; font-size: 11px; }
.log-btn--block { width: 100%; }

/* KPI strip */
.log-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; }
.log-kpi { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 10px; padding: 14px; display: flex; flex-direction: column; gap: 2px; }
.log-kpi__head { display: flex; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 4px; }
.log-kpi__label { font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant); }
.log-kpi__value { font-size: 1.375rem; font-weight: 800; color: var(--dp-on-surface); line-height: 1; }
.log-kpi__note { font-size: 11px; color: var(--dp-on-surface-variant); margin-top: 2px; }
.log-kpi__foot { font-size: 10px; font-weight: 700; margin-top: 8px; padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); display: flex; align-items: center; gap: 4px; color: var(--dp-on-surface-variant); }
.log-kpi__foot--row { justify-content: space-between; }
.log-dot { width: 8px; height: 8px; border-radius: 999px; background: var(--dp-primary); flex-shrink: 0; }
.log-tag { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 4px; font-size: 9.5px; font-weight: 800; white-space: nowrap; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }
.log-tag--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.log-tag--secondary { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.log-tag--neutral { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.log-tag--error { background: var(--dp-error); color: #fff; }
.log-tag--primary { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }

.log-mini-btn { display: inline-flex; align-items: center; gap: 4px; padding: 6px 10px; border-radius: 6px; border: none; background: var(--dp-surface-container-high); color: var(--dp-on-surface); font-size: 10.5px; font-weight: 700; cursor: pointer; font-family: var(--dp-font-sans); white-space: nowrap; }
.log-mini-btn:hover { background: var(--dp-surface-container-highest); }
.log-mini-btn--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.log-mini-btn--primary:hover { opacity: .9; }
.log-mini-btn--error { background: var(--dp-error); color: #fff; }
.log-icon-btn { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 6px; border: none; background: transparent; color: var(--dp-on-surface-variant); cursor: pointer; }
.log-icon-btn:hover { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }

/* Route engine */
.log-route-form { display: grid; grid-template-columns: repeat(3, 1fr) auto; align-items: end; gap: 12px; }
.log-route-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; }
.log-route-card { background: var(--dp-surface-container-low); border: 1px solid var(--dp-outline-variant); border-radius: 8px; padding: 10px; display: flex; flex-direction: column; gap: 3px; }
.log-route-card__head { display: flex; align-items: center; gap: 6px; margin-bottom: 2px; }
.log-route-card__stats { display: flex; align-items: center; gap: 16px; margin-top: 8px; padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); }
@media (max-width: 720px) { .log-route-form { grid-template-columns: 1fr; } }

/* Element Plus size="small" override — resources/css/element-overrides.css
   forces every .el-select__wrapper to min-height:48px/14px !important
   globally, so this page's own !important wins on specificity to get the
   compact field height used by the rest of the app's filter bars. */
.log-el-select { width: 100%; }
.log-el-select :deep(.el-select__wrapper) { background: var(--dp-surface-container-low); box-shadow: none !important; border: 1px solid var(--dp-outline-variant); border-radius: 7px; font-family: var(--dp-font-sans); color: var(--dp-on-surface); min-height: 32px !important; height: 32px !important; padding: 0 10px !important; }
.log-el-select :deep(.el-select__wrapper.is-focused) { box-shadow: 0 0 0 1.5px var(--dp-primary) inset !important; border-color: transparent; }
.log-el-select :deep(.el-select__selected-item),
.log-el-select :deep(.el-select__placeholder) { font-size: var(--dp-content-font-size) !important; }

/* Freight cost calculator */
.log-calc-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
.log-calc-inputs { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; align-content: start; }
.log-calc-landed { margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--dp-outline-variant); }
.log-calc-landed__value { font-size: 1.25rem; font-weight: 800; color: var(--dp-on-surface); margin-top: 2px; }
@media (max-width: 1024px) { .log-calc-grid { grid-template-columns: 1fr; } }
@media (max-width: 640px) { .log-calc-inputs { grid-template-columns: 1fr; } }

/* Tabs */
.log-tabs { display: inline-flex; align-items: center; gap: 4px; background: var(--dp-surface-container-low); padding: 5px; border-radius: 10px; width: fit-content; }
.log-tab { display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 7px; border: none; background: transparent; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); font-weight: 700; cursor: pointer; font-family: var(--dp-font-sans); white-space: nowrap; }
.log-tab:hover { color: var(--dp-on-surface); }
.log-tab--active { background: var(--dp-primary); color: var(--dp-on-primary); }
.log-tab--active:hover { color: var(--dp-on-primary); }

/* Card shell */
.log-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; gap: 16px; }
.log-card__head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
.log-card__title { font-size: .875rem; font-weight: 800; color: var(--dp-on-surface); margin: 0; }
.log-card__subtitle { font-size: 11px; color: var(--dp-on-surface-variant); margin: 2px 0 0; }
.log-tab-content { display: flex; flex-direction: column; gap: 16px; }

.log-register-controls { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.log-filter-pills { display: inline-flex; background: var(--dp-surface-container-low); border-radius: 7px; padding: 3px; gap: 2px; }
.log-filter-pill { padding: 5px 10px; border-radius: 5px; border: none; background: transparent; color: var(--dp-on-surface-variant); font-size: 10.5px; font-weight: 700; cursor: pointer; font-family: var(--dp-font-sans); }
.log-filter-pill--active { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }

/* Register table */
.log-table-wrap { overflow-x: auto; }
.log-table { width: 100%; border-collapse: collapse; text-align: left; font-size: var(--dp-content-font-size); }
.log-table thead tr { background: var(--dp-surface-container-low); }
.log-table th { padding: 10px 12px; font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant); white-space: nowrap; }
.log-table th:first-child { border-radius: 8px 0 0 8px; }
.log-table th:last-child { border-radius: 0 8px 8px 0; }
.log-table td { padding: 12px; vertical-align: middle; border-bottom: 1px solid var(--dp-outline-variant); }
.log-table tbody tr:last-child td { border-bottom: none; }
.log-table tbody tr:hover { background: color-mix(in srgb, var(--dp-surface-container-low) 60%, transparent); }
.log-table__end { text-align: right; }
.log-row-actions { display: flex; align-items: center; justify-content: flex-end; gap: 6px; flex-wrap: wrap; }
.log-row--highlight { background: color-mix(in srgb, var(--dp-error-container) 25%, transparent); }

/* Marketplace filters */
.log-filters-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; }
.log-filter { display: flex; flex-direction: column; gap: 5px; }
.log-filter--wide { grid-column: span 2; }
.log-filter__label { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant); }
.log-filter select, .log-filter input[type="text"], .log-filter input[type="number"] { width: 100%; padding: 9px 11px; background: var(--dp-surface-container-low); border: 1px solid var(--dp-outline-variant); border-radius: 7px; font-size: var(--dp-content-font-size); color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.log-filter select:focus, .log-filter input:focus { outline: 2px solid var(--dp-primary); outline-offset: -1px; }
.log-filter input[readonly] { color: var(--dp-on-surface-variant); }
.log-search { position: relative; display: flex; align-items: center; }
.log-search .bi { position: absolute; left: 11px; color: var(--dp-on-surface-variant); font-size: 15px; }
.log-search input { width: 100%; padding: 9px 11px 9px 34px; background: var(--dp-surface-container-low); border: 1px solid var(--dp-outline-variant); border-radius: 7px; font-size: var(--dp-content-font-size); color: var(--dp-on-surface); font-family: var(--dp-font-sans); }

/* Provider cards */
.log-provider-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px; }
.log-provider-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 12px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between; gap: 14px; }
.log-provider-card__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
.log-provider-card__logo { width: 44px; height: 44px; border-radius: 8px; background: var(--dp-surface-container-low); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1rem; color: var(--dp-primary); }
.log-provider-card__name { font-size: .8125rem; font-weight: 800; color: var(--dp-on-surface); margin: 0; }
.log-provider-card__tagline { font-size: 10.5px; font-weight: 600; color: var(--dp-on-surface-variant); margin: 3px 0 10px; }
.log-provider-card__desc { font-size: 11.5px; color: var(--dp-on-surface-variant); line-height: 1.55; margin: 0 0 12px; }
.log-provider-card__stats { background: var(--dp-surface-container-low); border-radius: 8px; padding: 10px 12px; display: flex; flex-direction: column; gap: 6px; font-size: 11px; }
.log-provider-card__stat { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.log-provider-card__actions { display: flex; flex-direction: column; gap: 8px; }

/* Telemetry */
.log-telemetry-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
.log-gauge-strip { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; background: var(--dp-surface-container-low); border-radius: 10px; padding: 12px 16px; }
.log-gauge { display: flex; flex-direction: column; gap: 2px; }
.log-gauge__value { font-size: 1rem; font-weight: 800; color: var(--dp-on-surface); display: flex; align-items: center; gap: 4px; }

.log-milestones { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; padding: 8px 0; }
.log-milestone { background: var(--dp-surface-container-low); border-radius: 10px; padding: 12px; }
.log-milestone--pending { opacity: .6; }
.log-milestone--active { background: color-mix(in srgb, var(--dp-primary-fixed) 35%, transparent); }
.log-milestone__top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
.log-milestone__marker { width: 20px; height: 20px; border-radius: 999px; background: var(--dp-primary); color: var(--dp-on-primary); font-size: 10px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.log-milestone--pending .log-milestone__marker { background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }

.log-telemetry-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; }
@media (max-width: 1024px) { .log-telemetry-grid { grid-template-columns: 1fr; } .log-gauge-strip { grid-template-columns: repeat(2, 1fr); } }
.log-map-card { background: var(--dp-surface-container-low); border-radius: 10px; overflow: hidden; display: flex; flex-direction: column; }
.log-map-card__head { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; background: var(--dp-surface-container-high); font-size: 11px; font-weight: 700; }
.log-map-card__head .bi { color: var(--dp-primary); margin-right: 4px; }
.log-map-card__body { height: 260px; background: linear-gradient(135deg, color-mix(in srgb, var(--dp-primary) 18%, var(--dp-surface-container-low)), color-mix(in srgb, var(--dp-primary) 6%, var(--dp-surface-container-low))); display: flex; align-items: center; justify-content: center; padding: 16px; }
.log-map-card__pin { background: color-mix(in srgb, var(--dp-surface-container-lowest) 92%, transparent); border-radius: 10px; padding: 12px 16px; max-width: 280px; text-align: center; }
.log-climate-card { background: var(--dp-surface-container-low); border-radius: 10px; padding: 16px; display: flex; flex-direction: column; gap: 12px; }
.log-sparkline { background: var(--dp-surface-container-lowest); border-radius: 8px; padding: 12px; }
.log-sparkline__head { display: flex; align-items: center; justify-content: space-between; font-size: 10px; font-weight: 800; color: var(--dp-on-surface-variant); margin-bottom: 6px; }
.log-sparkline__svg { width: 100%; height: 60px; color: var(--dp-primary); }
.log-sparkline__foot { display: flex; align-items: center; justify-content: space-between; font-size: 9px; color: var(--dp-on-surface-variant); margin-top: 4px; }
.log-phyto-list { display: flex; flex-direction: column; gap: 7px; font-size: 11px; }
.log-phyto-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; }

/* AI Copilot */
.log-ai { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 12px; padding: 20px; display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 20px; }
.log-ai__main { display: flex; flex-direction: column; gap: 10px; max-width: 680px; }
.log-ai__eyebrow { display: flex; align-items: center; gap: 8px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-primary); }
.log-ai__icon { width: 24px; height: 24px; border-radius: 6px; background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); display: flex; align-items: center; justify-content: center; }
.log-ai__body { font-size: var(--dp-content-font-size); color: var(--dp-on-surface); line-height: 1.6; margin: 0; }
.log-ai__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.log-chip { padding: 5px 11px; border-radius: 6px; border: none; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: 11px; font-weight: 600; cursor: pointer; font-family: var(--dp-font-sans); }
.log-chip:hover { background: var(--dp-surface-container-high); }
.log-ai__impact { background: var(--dp-surface-container-low); border-radius: 10px; padding: 16px; width: 100%; max-width: 280px; display: flex; flex-direction: column; gap: 4px; }
.log-ai__impact-value { font-size: 1.125rem; font-weight: 800; color: var(--dp-primary); margin-bottom: 4px; }

/* Booking drawer */
.log-drawer-overlay { position: fixed; inset: 0; background: rgba(0, 0, 0, .35); z-index: 59; }
.log-drawer { position: fixed; top: 0; right: 0; bottom: 0; width: 100%; max-width: 480px; background: var(--dp-surface-container-lowest); box-shadow: -12px 0 32px rgba(0, 0, 0, .18); z-index: 60; display: flex; flex-direction: column; transform: translateX(100%); transition: transform .25s ease; }
.log-drawer--open { transform: translateX(0); }
.log-drawer__head { display: flex; align-items: flex-start; justify-content: space-between; padding: 20px; background: var(--dp-surface-container-low); }
.log-drawer__steps { display: grid; grid-template-columns: repeat(4, 1fr); text-align: center; background: var(--dp-surface-container-high); padding: 10px 0; font-size: 10px; font-weight: 800; }
.log-drawer__body { padding: 20px; overflow-y: auto; flex: 1; display: flex; flex-direction: column; gap: 22px; font-size: var(--dp-content-font-size); }
.log-drawer__step-title { display: flex; align-items: center; gap: 8px; font-size: var(--dp-content-font-size); font-weight: 800; color: var(--dp-on-surface); margin: 0 0 12px; }
.log-drawer__step-num { width: 18px; height: 18px; border-radius: 999px; background: var(--dp-primary); color: var(--dp-on-primary); font-size: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.log-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.log-carrier-list { background: var(--dp-surface-container-low); border-radius: 10px; padding: 10px; display: flex; flex-direction: column; gap: 10px; }
.log-carrier-option { display: flex; align-items: center; justify-content: space-between; gap: 10px; cursor: pointer; padding-top: 8px; }
.log-carrier-option:first-child { padding-top: 0; }
.log-carrier-option + .log-carrier-option { border-top: 1px solid var(--dp-outline-variant); }
.log-carrier-option__left { display: flex; align-items: center; gap: 10px; }
.log-carrier-option input[type="radio"] { accent-color: var(--dp-primary); }
.log-cost-box { background: var(--dp-surface-container-low); border-radius: 10px; padding: 16px; }
.log-cost-row { display: flex; align-items: center; justify-content: space-between; font-size: 11.5px; color: var(--dp-on-surface-variant); padding: 4px 0; }
.log-cost-row--total { border-top: 1px solid var(--dp-outline-variant); margin-top: 6px; padding-top: 10px; font-size: var(--dp-content-font-size); color: var(--dp-on-surface); }
.log-cost-foot { text-align: right; font-size: 10px; margin-top: 4px; }
.log-drawer__foot { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; background: var(--dp-surface-container-low); }

@media (max-width: 640px) {
    .log-header__actions { width: 100%; }
    .log-header__actions .log-btn { flex: 1; justify-content: center; }
    .log-form-grid { grid-template-columns: 1fr; }
    .log-filter--wide { grid-column: span 1; }
    .log-gauge-strip { grid-template-columns: 1fr 1fr; }
}
</style>
