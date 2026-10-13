<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import RequestQuoteModal from '@/Components/Logistics/RequestQuoteModal.vue';
import FreightCostCalculatorDrawer from '@/Components/Logistics/FreightCostCalculatorDrawer.vue';
import QuoteRequestDetailsModal from '@/Components/Logistics/QuoteRequestDetailsModal.vue';

/* ── Structural/visual port of the uploaded "Logistics Intelligence &
   Shipping Management" mockup (code.html + DESIGN.md), restyled with this
   app's own --dp-* theme tokens and Bootstrap Icons instead of the
   mockup's Tailwind palette and Material Symbols. The consignment
   register, route engine, and marketplace content below are illustrative
   dummy data, matching the pattern used by PurchasePage.vue. ports/
   originRegions feed the real Request Quote modal's selects, and
   quoteRequests is the authenticated user's own real quote-request
   history (My Requests for Quote, below the register table). ─────────── */
const props = defineProps({
    ports: { type: Array, default: () => [] },
    originRegions: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    quoteRequests: { type: Array, default: () => [] },
});

/* ── My Requests for Quote — real data, the authenticated user's own
   LogisticsQuoteRequest rows (LogisticsController::index() via
   LogisticsQuoteRequestService::forUser()). */
const quoteStatusTag = (status) => ({ pending: 'log-tag--neutral', quoted: 'log-tag--secondary', accepted: 'log-tag--fixed', declined: 'log-tag--error' }[status] ?? 'log-tag--neutral');
const quoteStatusLabel = (status) => (status ? status.charAt(0).toUpperCase() + status.slice(1) : 'Unknown');

const selectedQuoteRequest = ref(null);
const quoteDetailsOpen = ref(false);
function openQuoteRequestDetails(request) {
    selectedQuoteRequest.value = request;
    quoteDetailsOpen.value = true;
}

const drawerOpen = ref(false);
const quoteModalOpen = ref(false);
const freightCalcOpen = ref(false);

/* ── My Quote Requests KPI — real, derived from the quoteRequests prop
   (not dummy like the rest of this strip). */
const quoteRequestCounts = computed(() => props.quoteRequests.reduce((counts, q) => {
    counts[q.status] = (counts[q.status] ?? 0) + 1;
    return counts;
}, {}));

const kpis = computed(() => [
    { label: 'Active Shipments', value: '14', note: 'Consignments in motion', dot: true, trend: '+3 vs previous cycle', trendIcon: 'graph-up-arrow' },
    {
        label: 'My Quote Requests',
        value: String(props.quoteRequests.length),
        note: `${quoteRequestCounts.value.pending ?? 0} pending · ${quoteRequestCounts.value.quoted ?? 0} quoted`,
        icon: 'receipt',
        foot: quoteRequestCounts.value.accepted ? `${quoteRequestCounts.value.accepted} accepted` : 'Press Request Quote to submit one',
    },
    { label: 'In Transit', value: '8', note: 'FCL sea & road freight', icon: 'water', footRow: [{ label: 'MOMBASA', value: '5' }, { label: 'DWC', value: '3' }] },
    { label: 'Delayed / At Risk', value: '2', note: 'Flagged corridor alerts', tone: 'error', icon: 'exclamation-triangle-fill', foot: 'Malaba & Bab-el-Mandeb' },
    { label: 'Expected (7D)', value: '4', note: 'Dest: Jebel Ali & RTM', icon: 'clock', foot: '100% on EDI schedule' },
]);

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
                    <Link :href="route('logistics.providers')" class="log-btn log-btn--muted">
                        <span class="bi bi-truck"></span> Find Provider
                    </Link>
                    <button type="button" class="log-btn log-btn--muted">
                        <span class="bi bi-send"></span> Track Consignment
                    </button>
                    <button type="button" class="log-btn log-btn--muted" @click="quoteModalOpen = true">
                        <span class="bi bi-receipt"></span> Request Quote
                    </button>
                    <button type="button" class="log-btn log-btn--muted" @click="freightCalcOpen = true">
                        <span class="bi bi-calculator"></span> Freight Cost Calculator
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

            <!-- ── Active Consignment Register ─────────────────────────────── -->
            <div class="log-register-grid">
                <div class="log-register-grid__main log-card">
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
                        <table class="log-table log-table--register">
                            <colgroup>
                                <col style="width: 24%" />
                                <col style="width: 28%" />
                                <col style="width: 22%" />
                                <col style="width: 13%" />
                                <col style="width: 13%" />
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>Consignment</th>
                                    <th>Carrier & Route</th>
                                    <th>Status</th>
                                    <th>ETA</th>
                                    <th class="log-table__end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="s in shipments" :key="s.ref" :class="{ 'log-row--highlight': s.highlight }">
                                    <td>
                                        <div class="log-strong log-mono log-small">{{ s.ref }}</div>
                                        <div class="log-muted log-tiny">{{ s.lot }}</div>
                                        <div class="log-muted log-tiny">{{ s.cargo }}</div>
                                    </td>
                                    <td>
                                        <div class="log-strong log-small">{{ s.carrier }}</div>
                                        <div class="log-muted log-tiny">{{ s.route }}</div>
                                        <div class="log-muted log-tiny">{{ s.via }}</div>
                                    </td>
                                    <td>
                                        <span class="log-tag" :class="`log-tag--${s.statusTone}`">{{ s.status }}</span>
                                        <div v-if="s.note" class="log-tiny" :class="s.noteTone ? `log-tone-${s.noteTone}` : 'log-tone-secondary'" style="margin-top: 3px;">
                                            <span v-if="s.noteIcon" class="bi" :class="`bi-${s.noteIcon}`"></span> {{ s.note }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="log-strong log-small">{{ s.eta }}</div>
                                        <div class="log-tiny" :class="`log-tone-${s.etaTone}`">{{ s.etaNote }}</div>
                                    </td>
                                    <td class="log-table__end">
                                        <div class="log-row-actions log-row-actions--stack">
                                            <button type="button" class="log-mini-btn" :class="{ 'log-mini-btn--error': s.statusTone === 'error' }">{{ s.actions[0] }}</button>
                                            <button type="button" class="log-icon-btn" title="More actions"><span class="bi bi-three-dots-vertical"></span></button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="log-register-grid__side log-card">
                    <div class="log-card__head">
                        <div>
                            <h2 class="log-card__title">My Requests for Quote</h2>
                            <p class="log-card__subtitle">Freight quote requests you've submitted.</p>
                        </div>
                    </div>

                    <div v-if="quoteRequests.length" class="log-table-wrap">
                        <table class="log-table">
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="q in quoteRequests" :key="q.id" class="log-table__row--clickable" @click="openQuoteRequestDetails(q)">
                                    <td>
                                        <div class="log-strong log-mono log-small">{{ q.reference }}</div>
                                        <div class="log-muted log-tiny">{{ q.cargo_description }}</div>
                                        <div v-if="q.quoted_amount != null" class="log-tone-text log-mono log-tiny log-strong" style="margin-top: 2px;">{{ q.quoted_currency }} {{ q.quoted_amount.toLocaleString() }}</div>
                                    </td>
                                    <td>
                                        <span class="log-tag" :class="quoteStatusTag(q.status)">{{ quoteStatusLabel(q.status) }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="log-empty">
                        <span class="bi bi-receipt" style="font-size: 20px;"></span>
                        <span>No quote requests yet. Use the Request Quote button above to submit one.</span>
                    </div>
                </div>
            </div>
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

        <RequestQuoteModal v-model="quoteModalOpen" :origin-regions="originRegions" :ports="ports" />
        <FreightCostCalculatorDrawer v-model="freightCalcOpen" />
        <QuoteRequestDetailsModal v-model="quoteDetailsOpen" :request="selectedQuoteRequest" />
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

/* Card shell */
.log-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; gap: 16px; }
.log-card__head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
.log-card__title { font-size: .875rem; font-weight: 800; color: var(--dp-on-surface); margin: 0; }
.log-card__subtitle { font-size: 11px; color: var(--dp-on-surface-variant); margin: 2px 0 0; }

.log-register-controls { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.log-filter-pills { display: inline-flex; background: var(--dp-surface-container-low); border-radius: 7px; padding: 3px; gap: 2px; }
.log-filter-pill { padding: 5px 10px; border-radius: 5px; border: none; background: transparent; color: var(--dp-on-surface-variant); font-size: 10.5px; font-weight: 700; cursor: pointer; font-family: var(--dp-font-sans); }
.log-filter-pill--active { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }

/* Active Consignment Register two-column layout (col-md-8 / col-md-4) */
.log-register-grid { display: grid; grid-template-columns: minmax(0, 8fr) minmax(260px, 4fr); gap: 16px; align-items: start; }
.log-register-grid__main, .log-register-grid__side { min-width: 0; }
@media (max-width: 1024px) { .log-register-grid { grid-template-columns: 1fr; } }

.log-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; padding: 32px 20px; text-align: center; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.5; background: var(--dp-surface-container-low); border-radius: 10px; }

/* Register table */
.log-table-wrap { overflow-x: hidden; }
.log-register-grid__main .log-table-wrap { margin: 0 -20px; width: calc(100% + 40px); }
.log-register-grid__main .log-table th:first-child,
.log-register-grid__main .log-table th:last-child { border-radius: 0; }
.log-table { width: 100%; table-layout: fixed; border-collapse: collapse; text-align: left; font-size: var(--dp-content-font-size); }
.log-table thead tr { background: var(--dp-surface-container-low); }
.log-table th { padding: 10px 12px; font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant); overflow-wrap: break-word; }
.log-table th:first-child { border-radius: 8px 0 0 8px; }
.log-table th:last-child { border-radius: 0 8px 8px 0; }
.log-table td { padding: 12px; vertical-align: middle; border-bottom: 1px solid var(--dp-outline-variant); overflow-wrap: break-word; }
.log-table tbody tr:last-child td { border-bottom: none; }
.log-table tbody tr:hover { background: color-mix(in srgb, var(--dp-surface-container-low) 60%, transparent); }
.log-table__row--clickable { cursor: pointer; }
.log-table__end { text-align: right; }
.log-row-actions { display: flex; align-items: center; justify-content: flex-end; gap: 6px; flex-wrap: wrap; }
.log-row-actions--stack { flex-direction: column; align-items: stretch; gap: 4px; }
.log-row-actions--stack .log-mini-btn { white-space: normal; text-align: center; line-height: 1.3; }
.log-row-actions--stack .log-icon-btn { align-self: center; }
.log-row--highlight { background: color-mix(in srgb, var(--dp-error-container) 25%, transparent); }

.log-filter { display: flex; flex-direction: column; gap: 5px; }
.log-filter--wide { grid-column: span 2; }
.log-filter__label { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant); }
.log-filter select, .log-filter input[type="text"], .log-filter input[type="number"] { width: 100%; padding: 9px 11px; background: var(--dp-surface-container-low); border: 1px solid var(--dp-outline-variant); border-radius: 7px; font-size: var(--dp-content-font-size); color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.log-filter select:focus, .log-filter input:focus { outline: 2px solid var(--dp-primary); outline-offset: -1px; }
.log-filter input[readonly] { color: var(--dp-on-surface-variant); }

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
}
</style>
