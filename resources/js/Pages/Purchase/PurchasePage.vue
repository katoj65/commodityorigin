<script setup>
/* Ported from the uploaded "Purchases" mockup (code.html + DESIGN.md)
   — a pure static dossier view, same convention used for LotProfile.vue
   originally: literal dummy content, no backend wiring. The mockup's
   own sidebar/topbar are skipped since MainLayout already supplies
   that chrome; only the page content below it is ported. Built with
   this app's own scoped-CSS + var(--dp-*) token convention (same as
   Store/Lots.vue, Market/ProductProfile.vue) rather than the mockup's
   own Tailwind utility classes, so the page is visually consistent
   with the rest of the app, not just color-matched to it. */
import { Head } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import ActionRequiredBanner from '@/Components/Purchase/ActionRequiredBanner.vue';

defineProps({
    purchases: { type: Array, default: () => [] },
});

/* ActionRequiredBanner only renders when `action` is non-null — nothing
   on this page currently needs action, so it stays hidden. Set this to
   a { contractId, amount, currency, containerNumber, vesselName, port }
   object whenever a purchase has a real outstanding payment tranche. */
const pendingAction = null;

const statusTabs = [
    { label: 'All Purchases', count: 18, active: true },
    { label: 'Pending', count: 1 },
    { label: 'Confirmed', count: 2 },
    { label: 'Processing', count: 1 },
    { label: 'Shipped / In Transit', count: 2, highlight: true },
    { label: 'Delivered', count: 11 },
    { label: 'Completed', count: 11 },
    { label: 'Cancelled', count: 0, dim: true },
];

const purchaseRows = [
    {
        id: 'PUR-2026-00124', date: '03 Oct 2026', active: true,
        coffee: 'Ugandan Robusta Screen 18', grade: 'Wet Mill Clean • CQI 83.25',
        lot: 'LOT-UG-RB-00482',
        supplier: 'Uganda Coffee Exporters Ltd', supplierTag: 'Tier-1 Verified', supplierVerified: true,
        origin: 'Uganda', region: 'Masaka',
        quantity: '20 MT', price: '$4.10 / kg', total: '$82,000',
        payment: 'Partially Paid ($50k)', paymentTone: 'pending',
        fulfilIcon: 'directions_boat', fulfil: 'MSC ALTAIR (#26-048E)', fulfilNote: 'Red Sea • Optimal telemetry',
        eta: '18 Oct 2026',
        status: 'In Transit', statusTone: 'good', pulse: true,
        actionStrong: true,
    },
    {
        id: 'PUR-2026-00119', date: '24 Sep 2026',
        coffee: 'Bugisu Washed Arabica AA', grade: 'Grade AA • CQI 87.50',
        lot: 'LOT-UG-AR-00192',
        supplier: 'Mt. Elgon Farmers Co-op', supplierTag: 'Cooperative Tier-2', supplierVerified: false,
        origin: 'Uganda', region: 'Mbale',
        quantity: '18 MT', price: '$5.40 / kg', total: '$97,200',
        payment: 'Paid (Escrow Released)', paymentTone: 'good',
        fulfilIcon: 'warehouse', fulfil: 'Hamburg Port Hub', fulfilNote: 'Unloaded • Inspected Oct 2',
        eta: '02 Oct 2026',
        status: 'Completed', statusTone: 'neutral',
        actionStrong: false,
    },
    {
        id: 'PUR-2026-00115', date: '15 Sep 2026',
        coffee: 'Rwenzori Natural Arabica Grade 1', grade: 'Sun-dried on African Beds',
        lot: 'LOT-UG-AR-00178',
        supplier: 'Great Lakes Coffee Co.', supplierTag: 'Verified Exporter', supplierVerified: true,
        origin: 'Uganda', region: 'Kasese',
        quantity: '25 MT', price: '$5.15 / kg', total: '$128,750',
        payment: 'Paid (Escrow Released)', paymentTone: 'good',
        fulfilIcon: 'warehouse', fulfil: 'Antwerp Silo Hub', fulfilNote: 'Delivered • Silo Transfer',
        eta: '28 Sep 2026',
        status: 'Completed', statusTone: 'neutral',
        actionStrong: false,
    },
    {
        id: 'PUR-2026-00128', date: '05 Oct 2026',
        coffee: 'Uganda Fine Robusta Screen 18', grade: 'Screen 18 • Defect 0 • CQI 84.10',
        lot: 'LOT-UG-RB-00501',
        supplier: 'Mubende Highlands Union', supplierTag: 'Producer Union', supplierVerified: false,
        origin: 'Uganda', region: 'Mubende',
        quantity: '20 MT', price: '$4.08 / kg', total: '$81,600',
        payment: 'Unpaid (Advance Pending)', paymentTone: 'pending',
        fulfilIcon: 'precision_manufacturing', fulfil: 'Dry Mill Processing', fulfilNote: 'Gravity grading & bagging',
        eta: '30 Oct 2026',
        status: 'Confirmed', statusTone: 'pending',
        actionStrong: false,
    },
];

const lifecycleSteps = [
    { n: 1, icon: 'check_circle', label: 'Agreed', value: '03 Oct 2026', note: 'Offer verified', state: 'done' },
    { n: 2, icon: 'check_circle', label: 'Confirmed', value: '03 Oct 2026', note: 'Contract signed', state: 'done' },
    { n: 3, icon: 'check_circle', label: 'Escrow Adv.', value: '$50,000 Settled', note: 'Locked in escrow', state: 'done' },
    { n: 4, icon: 'check_circle', label: 'Dry Milled', value: 'Inspected CQI', note: 'Masaka Mill pass', state: 'done' },
    { n: 5, icon: 'navigation', label: 'In Transit', value: 'MSC ALTAIR', note: 'Dep. Mombasa 08 Oct', state: 'active' },
    { n: 6, icon: 'schedule', label: 'Customs', value: 'ETA 18 Oct 2026', note: 'Jebel Ali Port UAE', state: 'upcoming' },
    { n: 7, icon: 'lock_clock', label: 'Escrow Clear', value: 'Final Release', note: 'Post weight verification', state: 'upcoming' },
];

const coffeeSpecs = [
    { label: 'Product & Grade', value: 'Uganda Robusta Screen 18' },
    { label: 'Processing / Crop', value: 'Washed • Crop Year 2026' },
    { label: 'Physical Properties', value: 'Moisture 12.1% • 0.58 aw' },
    { label: 'Region & Terroir', value: 'Masaka (1,350m ASL)' },
];

const commercialTerms = [
    { label: 'Linked Trade Agreement:', value: 'TRD-2026-00421' },
    { label: 'Incoterm:', value: 'CIF Dubai (Jebel Ali Free Zone)', accent: true },
    { label: 'Contracted Volume:', value: '20 MT (333 x 60kg GrainPro)' },
    { label: 'Unit Base Price:', value: '$4.10 / kg USD ($4,100/MT)' },
];

const financialLedger = [
    { label: 'Coffee FOB Masaka Value:', value: '$78,000.00' },
    { label: 'Ocean Freight (MSC Mediterranean):', value: '$3,500.00' },
    { label: "Lloyd's Marine Cargo Insurance:", value: '$600.00' },
];

const maritimeStops = [
    { label: 'Vessel / Ocean Carrier', value: 'MSC ALTAIR (Voy. #26-048E)', note: 'MSC Mediterranean Shipping', tone: 'neutral' },
    { label: 'Port of Loading (POL)', value: 'Mombasa Port, Kenya', note: 'Departed 08 Oct 2026', tone: 'accent' },
    { label: 'Port of Discharge (POD)', value: 'Jebel Ali Port, Dubai (UAE)', note: 'ETA 18 Oct 2026 • 14:00 GST', tone: 'plain' },
];

const traceabilityNodes = [
    { icon: 'agriculture', label: '32 Masaka Smallholders', tone: 'plain' },
    { icon: 'hub', label: 'Collection (COL-00281)', tone: 'plain' },
    { icon: 'factory', label: 'Batch Mill (BAT-00482)', tone: 'plain' },
    { icon: 'verified', label: 'Verified Lot (LOT-UG-RB-00482)', tone: 'accent' },
    { icon: null, label: 'PUR-2026-00124', tone: 'good' },
    { icon: 'sailing', label: 'In Transit to Dubai', tone: 'highlight' },
];

const documents = [
    { name: 'Commercial Invoice (INV-UG-2026-084)', meta: 'Issued by Uganda Coffee Exporters Ltd', status: 'Verified Document', icon: 'check_circle', date: '03 Oct 2026' },
    { name: 'UCDA Official Certificate of Origin', meta: 'Uganda Coffee Development Authority Certified', status: 'Verified Sovereign', icon: 'check_circle', date: '04 Oct 2026' },
    { name: 'Digital Coffee Lot Certificate (CERT-UG-LOT-000184)', meta: 'Q-Grader CQI 83.25 Score Card Attached', status: 'Verified CQI 83.25', icon: 'verified', date: '03 Oct 2026' },
    { name: 'Verified Packing List & Tare Weight Slips', meta: '333 Bags • Gross 20,120 kg • Net 20,000 kg', status: 'Approved', icon: 'check_circle', date: '05 Oct 2026' },
    { name: 'Clean On-Board Ocean Bill of Lading (MEDUMSA984210)', meta: 'Shipped on Board MSC ALTAIR at Kilindini Harbour', status: 'Carrier Certified', icon: 'verified', date: '08 Oct 2026' },
    { name: 'Phytosanitary Certificate (MAAIF Uganda)', meta: 'Ministry of Agriculture, Animal Industry & Fisheries', status: 'State Approved', icon: 'check_circle', date: '06 Oct 2026' },
];

const quickPrompts = [
    'Summarize my outstanding payments',
    'Calculate landed cost per kg with tariffs',
    'Show purchases arriving this month',
    'Find similar Robusta Screen 18 lots',
];
</script>

<template>
    <MainLayout title="Purchases">
        <Head title="Purchases">
            <link rel="preconnect" href="https://fonts.googleapis.com" />
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous" />
            <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
        </Head>

        <div class="pur-page">
            <!-- ── Top context bar ──────────────────────────────────────── -->
            <div class="pur-topbar">
                <div>
                    <h1 class="pur-topbar__title">Purchases</h1>
                    <p class="pur-topbar__subtitle">Manage coffee you have purchased and track every purchase from agreement to delivery.</p>
                </div>
                <div class="pur-topbar__actions">
                    <button type="button" class="pur-btn pur-btn--ghost">
                        <span class="material-symbols-outlined">file_download</span>
                        <span>Export Manifest</span>
                    </button>
                    <button type="button" class="pur-btn pur-btn--ghost pur-btn--accent">
                        <span class="material-symbols-outlined">request_quote</span>
                        <span>Create RFQ</span>
                    </button>
                    <button type="button" class="pur-btn pur-btn--primary">
                        <span class="material-symbols-outlined">add_shopping_cart</span>
                        <span>Buy Coffee</span>
                    </button>
                </div>
            </div>

            <ActionRequiredBanner :action="pendingAction" />

            <!-- ── Status tabs ───────────────────────────────────────────── -->
            <div class="pur-tabs">
                <button
                    v-for="tab in statusTabs"
                    :key="tab.label"
                    type="button"
                    class="pur-tab"
                    :class="{ 'pur-tab--active': tab.active, 'pur-tab--dim': tab.dim }"
                >
                    <span>{{ tab.label }}</span>
                    <span class="pur-tab__count" :class="{ 'pur-tab__count--active': tab.active, 'pur-tab__count--highlight': tab.highlight }">{{ tab.count }}</span>
                </button>
            </div>

            <!-- ── Contract Registers table ──────────────────────────────── -->
            <div class="pur-table-card">
                <div class="pur-table-card__head">
                    <div class="pur-table-card__title-row">
                        <span class="pur-table-card__title">Contract Registers</span>
                        <span class="pur-muted">(Showing {{ purchaseRows.length }} of 18 records)</span>
                    </div>
                    <div class="pur-table-card__sort">
                        <span class="pur-muted">Default view:</span>
                        <span class="pur-sort-chip">Sorted by recency</span>
                    </div>
                </div>
                <div class="pur-table-wrap">
                    <table class="pur-table">
                        <thead>
                            <tr>
                                <th>Purchase ID &amp; Date</th>
                                <th>Coffee &amp; Grade</th>
                                <th>Lot ID</th>
                                <th>Supplier</th>
                                <th>Origin</th>
                                <th class="pur-ta-right">Quantity</th>
                                <th class="pur-ta-right">Price</th>
                                <th class="pur-ta-right">Total Value</th>
                                <th>Payment</th>
                                <th>Fulfilment Progress</th>
                                <th>ETA</th>
                                <th>Status</th>
                                <th class="pur-ta-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in purchaseRows" :key="row.id" class="pur-table__row" :class="{ 'pur-table__row--active': row.active }">
                                <td>
                                    <div class="pur-cell-strong" :class="{ 'pur-cell-strong--accent': row.active }">{{ row.id }}</div>
                                    <div class="pur-cell-sub">{{ row.date }}</div>
                                </td>
                                <td>
                                    <div class="pur-cell-strong">{{ row.coffee }}</div>
                                    <div class="pur-cell-sub">{{ row.grade }}</div>
                                </td>
                                <td><span class="pur-lot-chip">{{ row.lot }}</span></td>
                                <td>
                                    <div class="pur-cell-strong">{{ row.supplier }}</div>
                                    <div class="pur-cell-sub pur-cell-sub--verified" :class="{ 'pur-cell-sub--verified-on': row.supplierVerified }">
                                        <span v-if="row.supplierVerified" class="material-symbols-outlined">verified</span>
                                        {{ row.supplierTag }}
                                    </div>
                                </td>
                                <td>
                                    <span class="pur-cell-strong">{{ row.origin }}</span>
                                    <span class="pur-cell-sub">/ {{ row.region }}</span>
                                </td>
                                <td class="pur-ta-right pur-cell-strong">{{ row.quantity }}</td>
                                <td class="pur-ta-right">{{ row.price }}</td>
                                <td class="pur-ta-right pur-cell-strong">{{ row.total }}</td>
                                <td>
                                    <span class="pur-pill" :class="`pur-pill--${row.paymentTone}`">
                                        <span class="pur-pill__dot"></span>
                                        {{ row.payment }}
                                    </span>
                                </td>
                                <td>
                                    <div class="pur-cell-fulfil">
                                        <span class="material-symbols-outlined" :class="{ 'pur-icon--accent': row.active }">{{ row.fulfilIcon }}</span>
                                        <span>{{ row.fulfil }}</span>
                                    </div>
                                    <div class="pur-cell-sub">{{ row.fulfilNote }}</div>
                                </td>
                                <td class="pur-cell-strong">{{ row.eta }}</td>
                                <td>
                                    <span class="pur-pill pur-pill--rounded" :class="`pur-pill--${row.statusTone}`">
                                        <span v-if="row.pulse" class="pur-pill__dot pur-pill__dot--pulse"></span>
                                        {{ row.status }}
                                    </span>
                                </td>
                                <td class="pur-ta-right">
                                    <button type="button" class="pur-link-btn" :class="{ 'pur-link-btn--strong': row.actionStrong }">View Dossier</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="pur-table-card__foot">
                    <span class="pur-muted">Displaying page 1 of 1 • {{ purchaseRows.length }} of 18 records loaded</span>
                    <div class="pur-pagination">
                        <button type="button" class="pur-page-btn" disabled>Previous</button>
                        <button type="button" class="pur-page-btn pur-page-btn--active">1</button>
                        <button type="button" class="pur-page-btn">2</button>
                        <button type="button" class="pur-page-btn">Next</button>
                    </div>
                </div>
            </div>

            <!-- ── Selected Purchase Detail Dossier ──────────────────────── -->
            <div class="pur-dossier">
                <div class="pur-dossier__head">
                    <div>
                        <div class="pur-dossier__crumbs">
                            <span class="pur-dossier__eyebrow">Active Shipment Dossier</span>
                            <span class="pur-topbar__crumb-dot"></span>
                            <span class="pur-mono pur-muted pur-strong">INCOTERM: CIF DUBAI</span>
                        </div>
                        <div class="pur-dossier__title-row">
                            <h2 class="pur-dossier__title">Purchase Dossier: PUR-2026-00124</h2>
                            <span class="pur-pill pur-pill--rounded pur-pill--good">
                                <span class="pur-pill__dot pur-pill__dot--pulse"></span>
                                In Transit (Vessel MSC ALTAIR • Container #MSCU-8849201)
                            </span>
                        </div>
                    </div>
                    <div class="pur-dossier__actions">
                        <button type="button" class="pur-btn pur-btn--ghost pur-btn--sm">
                            <span class="material-symbols-outlined">download</span>
                            <span>Download Manifest (ZIP)</span>
                        </button>
                        <button type="button" class="pur-btn pur-btn--primary pur-btn--sm">
                            <span class="material-symbols-outlined">support_agent</span>
                            <span>Contact Supplier</span>
                        </button>
                    </div>
                </div>

                <div class="pur-quicklinks">
                    <a href="#" class="pur-quicklink"><span class="material-symbols-outlined">sync_alt</span>View Trade: TRD-2026-00421</a>
                    <a href="#" class="pur-quicklink"><span class="material-symbols-outlined">receipt_long</span>View Order: ORD-2026-00124</a>
                    <a href="#" class="pur-quicklink"><span class="material-symbols-outlined pur-icon--accent">inventory</span>View Lot: LOT-UG-RB-00482</a>
                    <a href="#" class="pur-quicklink"><span class="material-symbols-outlined">verified</span>Certificate: CERT-UG-LOT-000184</a>
                    <a href="#" class="pur-quicklink"><span class="material-symbols-outlined pur-icon--accent">radar</span>Live Telemetry</a>
                </div>

                <!-- Lifecycle stepper -->
                <div class="pur-card">
                    <div class="pur-stepper__head">
                        <span class="pur-stepper__title">Purchase Execution Flow</span>
                        <span class="pur-muted">Step 5 of 7 Completed / In-Motion</span>
                    </div>
                    <div class="pur-stepper__grid">
                        <div v-for="step in lifecycleSteps" :key="step.n" class="pur-step" :class="{ 'pur-step--active': step.state === 'active', 'pur-step--upcoming': step.state === 'upcoming' }">
                            <div class="pur-step__label">
                                <span class="material-symbols-outlined">{{ step.icon }}</span>
                                <span>{{ step.n }}. {{ step.label }}</span>
                            </div>
                            <span class="pur-step__value">{{ step.value }}</span>
                            <span class="pur-step__note">{{ step.note }}</span>
                        </div>
                    </div>
                </div>

                <!-- Modular dossier grid -->
                <div class="pur-dossier-grid">
                    <!-- Left column -->
                    <div class="pur-dossier-grid__main">
                        <!-- Coffee & lot specs -->
                        <div class="pur-card">
                            <div class="pur-card__head">
                                <div class="pur-card__title-row">
                                    <span class="material-symbols-outlined pur-icon--accent">coffee</span>
                                    <h3 class="pur-card__title">Purchased Coffee &amp; Technical Lot Specifications</h3>
                                </div>
                                <span class="pur-tag">CQI 83.25 PTS</span>
                            </div>
                            <div class="pur-specs-grid">
                                <div v-for="spec in coffeeSpecs" :key="spec.label" class="pur-spec">
                                    <span class="pur-muted">{{ spec.label }}</span>
                                    <strong>{{ spec.value }}</strong>
                                </div>
                            </div>
                            <div class="pur-callout">
                                <span class="material-symbols-outlined pur-icon--accent">verified_user</span>
                                <div class="pur-callout__text">
                                    <strong>EUDR Zero Deforestation Compliant:</strong>
                                    <span class="pur-muted">0.00% forest canopy disturbance verified via Sentinel-2 polygon spatial audit.</span>
                                </div>
                                <button type="button" class="pur-link-btn pur-link-btn--strong pur-shrink-0">Inspect Polygon →</button>
                            </div>
                            <div class="pur-card__footrow">
                                <p class="pur-muted"><strong class="pur-strong-surface">Sensory Descriptor:</strong> Clean body, intense dark cacao, roasted hazelnut, sweet cedar spice finish.</p>
                                <div class="pur-card__footrow-actions">
                                    <button type="button" class="pur-btn pur-btn--ghost pur-btn--sm">View Physical Lot</button>
                                    <button type="button" class="pur-btn pur-btn--highlight pur-btn--sm">View Verified Certificate</button>
                                </div>
                            </div>
                        </div>

                        <!-- Commercial terms + financial ledger -->
                        <div class="pur-split-2">
                            <div class="pur-card">
                                <div class="pur-card__title-row">
                                    <span class="material-symbols-outlined">contract</span>
                                    <h3 class="pur-card__title">Commercial Terms</h3>
                                </div>
                                <div class="pur-terms-list">
                                    <div v-for="term in commercialTerms" :key="term.label" class="pur-terms-row">
                                        <span class="pur-muted">{{ term.label }}</span>
                                        <strong :class="{ 'pur-strong-accent': term.accent }">{{ term.value }}</strong>
                                    </div>
                                    <p class="pur-terms-note"><strong class="pur-strong-surface">Payment Breakdown:</strong> 30% Advance ($24,600) + 30% on Bill of Lading ($25,400) + 40% CAD against final port delivery ($32,000).</p>
                                </div>
                            </div>

                            <div class="pur-card">
                                <div class="pur-card__head">
                                    <div class="pur-card__title-row">
                                        <span class="material-symbols-outlined pur-icon--accent">account_balance</span>
                                        <h3 class="pur-card__title">Financial Ledger</h3>
                                    </div>
                                    <span class="pur-tag">Escrow Secured</span>
                                </div>
                                <div class="pur-ledger-list">
                                    <div v-for="item in financialLedger" :key="item.label" class="pur-ledger-row">
                                        <span class="pur-muted">{{ item.label }}</span>
                                        <span class="pur-strong-surface">{{ item.value }}</span>
                                    </div>
                                    <div class="pur-ledger-row pur-ledger-row--total">
                                        <span class="pur-strong-surface">Total Purchase CIF Value:</span>
                                        <span class="pur-ledger-total">$86,100.00</span>
                                    </div>
                                    <div class="pur-ledger-row">
                                        <span class="pur-strong-accent">Settled to Sovereign Escrow:</span>
                                        <span class="pur-strong-accent">$50,000.00</span>
                                    </div>
                                    <div class="pur-ledger-row pur-ledger-row--pending">
                                        <span>Outstanding Document Tranche:</span>
                                        <span>$36,100.00</span>
                                    </div>
                                </div>
                                <button type="button" class="pur-btn pur-btn--primary pur-btn--block">
                                    <span class="material-symbols-outlined">lock_open</span>
                                    <span>Make Payment via Secure Escrow</span>
                                </button>
                            </div>
                        </div>

                        <!-- Maritime telemetry -->
                        <div class="pur-card">
                            <div class="pur-maritime__head">
                                <div class="pur-card__title-row">
                                    <span class="material-symbols-outlined pur-icon--accent">sailing</span>
                                    <h3 class="pur-card__title">Maritime Telemetry &amp; Fulfilment Route</h3>
                                </div>
                                <div class="pur-maritime__bol">
                                    <span class="pur-muted">Bill of Lading:</span>
                                    <span class="pur-mono pur-strong-surface">MEDUMSA984210</span>
                                </div>
                            </div>
                            <div class="pur-maritime-grid">
                                <div v-for="stop in maritimeStops" :key="stop.label" class="pur-spec">
                                    <span class="pur-muted">{{ stop.label }}</span>
                                    <strong>{{ stop.value }}</strong>
                                    <span
                                        class="pur-maritime-note"
                                        :class="{ 'pur-maritime-note--accent': stop.tone === 'accent', 'pur-maritime-note--plain': stop.tone === 'plain' }"
                                    >{{ stop.note }}</span>
                                </div>
                            </div>
                            <div class="pur-iot-strip">
                                <div class="pur-iot-strip__main">
                                    <span class="material-symbols-outlined">sensors</span>
                                    <div>
                                        <div class="pur-strong-surface">Container MSCU-8849201 • Smart IoT Seal Active</div>
                                        <div class="pur-cell-sub">Sensors pinging every 15 min via satellite link</div>
                                    </div>
                                </div>
                                <div class="pur-iot-strip__stats">
                                    <span><span class="pur-muted">Internal Temp:</span> <strong class="pur-strong-accent">22°C (Optimal)</strong></span>
                                    <span><span class="pur-muted">Rel. Humidity:</span> <strong class="pur-strong-accent">64% RH (No condensation)</strong></span>
                                </div>
                            </div>
                        </div>

                        <!-- Traceability chain -->
                        <div class="pur-card">
                            <div class="pur-card__head">
                                <div class="pur-card__title-row">
                                    <span class="material-symbols-outlined">account_tree</span>
                                    <h3 class="pur-card__title">Origin Traceability Chain (Farm to Cup Sovereign Audit)</h3>
                                </div>
                                <button type="button" class="pur-link-btn pur-link-btn--strong">Inspect Full Sovereign Traceability →</button>
                            </div>
                            <div class="pur-trace-strip">
                                <template v-for="(node, idx) in traceabilityNodes" :key="node.label">
                                    <div class="pur-trace-node" :class="`pur-trace-node--${node.tone}`">
                                        <span v-if="node.icon" class="material-symbols-outlined">{{ node.icon }}</span>
                                        <span>{{ node.label }}</span>
                                    </div>
                                    <span v-if="idx < traceabilityNodes.length - 1" class="pur-trace-arrow">→</span>
                                </template>
                            </div>
                        </div>

                        <!-- Documents -->
                        <div class="pur-card">
                            <div class="pur-card__head">
                                <div class="pur-card__title-row">
                                    <span class="material-symbols-outlined pur-icon--accent">description</span>
                                    <h3 class="pur-card__title">Supporting Official Documents &amp; Compliance Manifest</h3>
                                </div>
                                <span class="pur-strong-accent pur-small">{{ documents.length }} of {{ documents.length }} Verified Documents</span>
                            </div>
                            <div class="pur-table-wrap">
                                <table class="pur-table pur-table--docs">
                                    <thead>
                                        <tr>
                                            <th>Document Name &amp; Reference</th>
                                            <th>Verification Status</th>
                                            <th>Date Endorsed</th>
                                            <th class="pur-ta-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="doc in documents" :key="doc.name" class="pur-table__row">
                                            <td>
                                                <div class="pur-cell-strong">{{ doc.name }}</div>
                                                <div class="pur-cell-sub">{{ doc.meta }}</div>
                                            </td>
                                            <td>
                                                <span class="pur-doc-status">
                                                    <span class="material-symbols-outlined">{{ doc.icon }}</span>
                                                    {{ doc.status }}
                                                </span>
                                            </td>
                                            <td class="pur-muted">{{ doc.date }}</td>
                                            <td class="pur-ta-right">
                                                <button type="button" class="pur-link-btn pur-link-btn--strong">View</button>
                                                <button type="button" class="pur-link-btn">Download</button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Right sidebar -->
                    <div class="pur-dossier-grid__side">
                        <!-- Supplier profile -->
                        <div class="pur-card">
                            <div class="pur-card__title-row pur-card__title-row--between">
                                <span class="pur-eyebrow">Contract Counterparty</span>
                                <span class="material-symbols-outlined pur-icon--accent">verified</span>
                            </div>
                            <div class="pur-supplier">
                                <div class="pur-supplier__avatar">UCE</div>
                                <div>
                                    <h4 class="pur-supplier__name">Uganda Coffee Exporters Ltd</h4>
                                    <div class="pur-muted">Tier-1 Institutional Exporter</div>
                                    <div class="pur-cell-sub">14 Jinja Road, Kampala, Uganda</div>
                                </div>
                            </div>
                            <div class="pur-supplier-meta">
                                <div class="pur-supplier-meta__row"><span class="pur-muted">Account Lead:</span><strong>Grace Nabakooza</strong></div>
                                <div class="pur-supplier-meta__row"><span class="pur-muted">Title:</span><span>Chief Trade Operations Officer</span></div>
                                <div class="pur-supplier-meta__row"><span class="pur-muted">Direct Contact:</span><span class="pur-mono">+256 701 ••••42</span></div>
                                <div class="pur-supplier-meta__row"><span class="pur-muted">Fulfillment Score:</span><strong class="pur-strong-accent">100% On-Time (42 Trades)</strong></div>
                            </div>
                            <div class="pur-split-2">
                                <button type="button" class="pur-btn pur-btn--ghost pur-btn--sm pur-btn--block"><span class="material-symbols-outlined">chat</span><span>Message</span></button>
                                <button type="button" class="pur-btn pur-btn--ghost pur-btn--sm pur-btn--block pur-btn--accent"><span class="material-symbols-outlined">corporate_fare</span><span>Profile</span></button>
                            </div>
                        </div>

                        <!-- AI copilot -->
                        <div class="pur-card pur-card--sunken">
                            <div class="pur-copilot__head">
                                <div class="pur-card__title-row">
                                    <span class="material-symbols-outlined pur-icon--accent">neurology</span>
                                    <span class="pur-copilot__title">Trade Copilot</span>
                                </div>
                                <span class="pur-tag pur-tag--solid">Live Advisory</span>
                            </div>
                            <div class="pur-copilot__insight">
                                <div class="pur-copilot__insight-head"><span class="material-symbols-outlined">insights</span>Telemetry &amp; Clearance Analysis</div>
                                <p class="pur-muted">Your shipment for <strong class="pur-strong-surface">PUR-2026-00124</strong> is on schedule aboard <strong class="pur-strong-surface">MSC ALTAIR</strong>. Container sensor telemetry indicates optimal <strong class="pur-strong-surface">22°C</strong> and <strong class="pur-strong-surface">64% RH</strong> with zero condensation risk through the Bab-el-Mandeb strait.</p>
                                <p class="pur-copilot__recommend">Recommend authorizing the $36,100 document tranche by Oct 10 to clear customs at Jebel Ali without incurring demurrage fees.</p>
                            </div>
                            <div class="pur-copilot__prompts">
                                <span class="pur-eyebrow">Quick Inquiry Prompts</span>
                                <button v-for="prompt in quickPrompts" :key="prompt" type="button" class="pur-copilot-prompt">
                                    <span>{{ prompt }}</span>
                                    <span class="material-symbols-outlined">file_download</span>
                                </button>
                            </div>
                            <div class="pur-copilot__input">
                                <input type="text" placeholder="Ask Trade Copilot about this purchase...">
                                <button type="button"><span class="material-symbols-outlined">send</span></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </MainLayout>
</template>

<style scoped>
.pur-page { font-family: var(--dp-font-sans); color: var(--dp-on-surface); display: flex; flex-direction: column; gap: 20px; }
.pur-page .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; line-height: 1; font-size: 16px; }

/* ── Shared text/utility helpers ───────────────────────────────────────── */
.pur-muted { color: var(--dp-on-surface-variant); font-size: .75rem; }
.pur-small { font-size: .75rem; }
.pur-mono { font-family: var(--dp-font-mono); }
.pur-strong { font-weight: 700; }
.pur-strong-surface { color: var(--dp-on-surface); font-weight: 700; }
.pur-strong-accent { color: var(--dp-primary); font-weight: 700; }
.pur-shrink-0 { flex-shrink: 0; }
.pur-ta-right { text-align: right; }
.pur-icon--accent { color: var(--dp-primary); }
.pur-split-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.pur-eyebrow { font-size: .6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--dp-on-surface-variant); }

/* ── Top bar ──────────────────────────────────────────────────────────── */
.pur-topbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
.pur-topbar__crumb-dot { width: 3px; height: 3px; border-radius: 999px; background: var(--dp-outline-variant); }
.pur-topbar__title { font-size: 1.75rem; font-weight: 800; letter-spacing: -.01em; color: var(--dp-on-surface); margin: 0 !important; }
.pur-topbar__subtitle { font-size: .8125rem; color: var(--dp-on-surface-variant); margin: 2px 0 0; }
.pur-topbar__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }

/* ── Buttons ──────────────────────────────────────────────────────────── */
.pur-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 36px; padding: 0 14px; border-radius: 8px; font-size: .75rem; font-weight: 700; font-family: inherit; border: none; cursor: pointer; transition: opacity .15s ease, background .15s ease; white-space: nowrap; }
.pur-btn .material-symbols-outlined { font-size: 16px; }
.pur-btn--sm { height: 32px; padding: 0 12px; }
.pur-btn--block { width: 100%; }
.pur-btn--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.pur-btn--primary:hover { background: var(--dp-primary-container); }
.pur-btn--ghost { background: var(--dp-surface-container-low); color: var(--dp-on-surface); }
.pur-btn--ghost:hover { background: var(--dp-surface-container-high); }
.pur-btn--ghost.pur-btn--accent { color: var(--dp-primary); }
.pur-btn--highlight { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.pur-btn--highlight:hover { background: var(--dp-surface-container-high); }

.pur-link-btn { background: none; border: none; cursor: pointer; font-family: inherit; font-size: .75rem; font-weight: 600; color: var(--dp-on-surface-variant); padding: 4px 8px; border-radius: 6px; transition: background .15s ease, color .15s ease; }
.pur-link-btn:hover { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.pur-link-btn--strong { color: var(--dp-primary); font-weight: 700; }
.pur-link-btn--strong:hover { background: var(--dp-primary-fixed); }

/* ── Status tabs ──────────────────────────────────────────────────────── */
.pur-tabs { display: flex; align-items: center; gap: 6px; overflow-x: auto; padding-bottom: 2px; }
.pur-tab { display: flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; border: none; background: none; cursor: pointer; font-family: inherit; font-size: .75rem; font-weight: 700; color: var(--dp-on-surface-variant); flex-shrink: 0; transition: background .15s ease; }
.pur-tab:hover:not(.pur-tab--active) { background: var(--dp-surface-container-low); }
.pur-tab--active { background: var(--dp-primary); color: var(--dp-on-primary); }
.pur-tab--dim { color: color-mix(in srgb, var(--dp-on-surface-variant) 50%, transparent); }
.pur-tab__count { font-size: .625rem; font-weight: 800; padding: 1px 6px; border-radius: 999px; background: var(--dp-surface-container-highest); color: var(--dp-on-surface); }
.pur-tab__count--active { background: rgba(255,255,255,.2); color: var(--dp-on-primary); }
.pur-tab__count--highlight { background: var(--dp-secondary-container); color: var(--dp-on-secondary-container); }

/* ── Table card (mirrors Store/Lots.vue .ltc-table-card convention) ────── */
.pur-table-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); overflow: hidden; }
.pur-table-card__head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; padding: 14px 18px; }
.pur-table-card__title-row { display: flex; align-items: center; gap: 10px; }
.pur-table-card__title { font-size: .875rem; font-weight: 800; color: var(--dp-on-surface); }
.pur-table-card__sort { display: flex; align-items: center; gap: 8px; }
.pur-sort-chip { font-size: .75rem; font-weight: 700; color: var(--dp-on-surface); background: var(--dp-surface-container-low); padding: 4px 8px; border-radius: 5px; }
.pur-table-wrap { overflow-x: auto; }
.pur-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px; white-space: nowrap; }
.pur-table thead tr { background: var(--dp-surface-container-low); }
.pur-table th { padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant); }
.pur-table td { padding: 12px 14px; border-top: 1px solid var(--dp-outline-variant); vertical-align: middle; }
.pur-table__row { transition: background .12s ease; }
.pur-table__row:hover { background: var(--dp-surface-container-low); }
.pur-table__row--active { background: color-mix(in srgb, var(--dp-primary) 5%, transparent); }
.pur-table__row--active:hover { background: color-mix(in srgb, var(--dp-primary) 9%, transparent); }
.pur-cell-strong { font-weight: 700; color: var(--dp-on-surface); }
.pur-cell-strong--accent { color: var(--dp-primary); }
.pur-cell-sub { font-size: 11px; color: var(--dp-on-surface-variant); margin-top: 1px; }
.pur-cell-sub--verified { display: flex; align-items: center; gap: 2px; }
.pur-cell-sub--verified .material-symbols-outlined { font-size: 12px; }
.pur-cell-sub--verified-on { color: var(--dp-primary); }
.pur-lot-chip { font-family: var(--dp-font-mono); font-size: 11.5px; font-weight: 600; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); padding: 2px 6px; border-radius: 4px; }
.pur-cell-fulfil { display: flex; align-items: center; gap: 6px; font-weight: 600; color: var(--dp-on-surface); }
.pur-cell-fulfil .material-symbols-outlined { font-size: 15px; color: var(--dp-on-surface-variant); }
.pur-cell-fulfil .pur-icon--accent { color: var(--dp-primary); }

.pur-pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 5px; font-size: 11px; font-weight: 700; }
.pur-pill--rounded { border-radius: 999px; padding: 4px 10px; font-size: 10px; }
.pur-pill__dot { width: 6px; height: 6px; border-radius: 999px; background: currentColor; }
.pur-pill__dot--pulse { animation: pur-pulse 1.6s ease-in-out infinite; }
.pur-pill--good { background: var(--dp-secondary-container); color: var(--dp-on-secondary-container); }
.pur-pill--pending { background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }
.pur-pill--neutral { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
@keyframes pur-pulse { 0%, 100% { opacity: 1; } 50% { opacity: .35; } }

.pur-table-card__foot { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; padding: 12px 18px; background: var(--dp-surface-container-low); }
.pur-pagination { display: flex; align-items: center; gap: 4px; }
.pur-page-btn { min-width: 26px; height: 26px; padding: 0 8px; border-radius: 5px; border: none; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface-variant); font-size: 11px; font-family: inherit; font-weight: 700; cursor: pointer; }
.pur-page-btn:hover:not(:disabled) { background: var(--dp-surface-container-high); }
.pur-page-btn:disabled { opacity: .4; cursor: default; }
.pur-page-btn--active { background: var(--dp-primary); color: var(--dp-on-primary); }

/* ── Dossier ──────────────────────────────────────────────────────────── */
.pur-dossier { background: var(--dp-surface-container-low); border-radius: 16px; padding: 24px; display: flex; flex-direction: column; gap: 20px; }
.pur-dossier__head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
.pur-dossier__crumbs { display: flex; align-items: center; gap: 8px; }
.pur-dossier__eyebrow { font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: var(--dp-on-surface-variant); }
.pur-dossier__title-row { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-top: 6px; }
.pur-dossier__title { font-size: 1.25rem; font-weight: 800; color: var(--dp-on-surface); margin: 0 !important; }
.pur-dossier__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }

.pur-quicklinks { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.pur-quicklink { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); text-decoration: none; font-size: .75rem; font-weight: 600; transition: background .15s ease; }
.pur-quicklink:hover { background: var(--dp-surface-container-high); }
.pur-quicklink .material-symbols-outlined { font-size: 15px; color: var(--dp-on-surface-variant); }

/* ── Cards ────────────────────────────────────────────────────────────── */
.pur-card { background: var(--dp-surface-container-lowest); border-radius: var(--dp-card-radius); padding: 20px; display: flex; flex-direction: column; gap: 16px; }
.pur-card--sunken { background: var(--dp-surface-container-low); }
.pur-card__head { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
.pur-card__title-row { display: flex; align-items: center; gap: 8px; }
.pur-card__title-row--between { justify-content: space-between; }
.pur-card__title { font-size: .875rem; font-weight: 800; color: var(--dp-on-surface); margin: 0 !important; }
.pur-tag { font-family: var(--dp-font-mono); font-size: .6875rem; font-weight: 700; color: var(--dp-primary); background: var(--dp-primary-fixed); padding: 3px 9px; border-radius: 5px; }
.pur-tag--solid { font-family: var(--dp-font-sans); text-transform: uppercase; background: var(--dp-primary); color: var(--dp-on-primary); border-radius: 999px; }

.pur-specs-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
.pur-spec { display: flex; flex-direction: column; gap: 3px; padding: 10px 12px; border-radius: 8px; background: var(--dp-surface-container-low); font-size: .75rem; }
.pur-spec strong { color: var(--dp-on-surface); font-weight: 700; }

.pur-callout { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-radius: 10px; background: var(--dp-primary-fixed); font-size: .75rem; }
.pur-callout__text { flex: 1; }
.pur-callout__text strong { color: var(--dp-on-surface); }

.pur-card__footrow { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
.pur-card__footrow p { margin: 0; }
.pur-card__footrow-actions { display: flex; align-items: center; gap: 8px; }

.pur-terms-list { display: flex; flex-direction: column; gap: 6px; font-size: .75rem; }
.pur-terms-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid var(--dp-surface-container-low); }
.pur-terms-note { font-size: 11px; color: var(--dp-on-surface-variant); margin: 4px 0 0; line-height: 1.5; }

.pur-ledger-list { display: flex; flex-direction: column; gap: 5px; font-size: .75rem; }
.pur-ledger-row { display: flex; justify-content: space-between; }
.pur-ledger-row--total { padding-top: 6px; border-top: 1px solid var(--dp-surface-container-low); }
.pur-ledger-row--pending { font-weight: 700; color: var(--dp-on-surface-variant); }
.pur-ledger-total { font-size: .875rem; font-weight: 800; color: var(--dp-primary); }

.pur-maritime__head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
.pur-maritime__bol { display: flex; align-items: center; gap: 6px; font-size: .75rem; }
.pur-maritime-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
.pur-maritime-note { font-size: 11px; color: var(--dp-on-surface-variant); margin-top: 2px; }
.pur-maritime-note--accent { color: var(--dp-primary); font-weight: 600; }
.pur-maritime-note--plain { color: var(--dp-on-surface); font-weight: 600; }
.pur-iot-strip { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; border-radius: 10px; background: var(--dp-surface-container-low); font-size: .75rem; }
.pur-iot-strip__main { display: flex; align-items: center; gap: 10px; }
.pur-iot-strip__main .material-symbols-outlined { color: var(--dp-on-surface-variant); font-size: 20px; }
.pur-iot-strip__stats { display: flex; align-items: center; gap: 16px; }

.pur-trace-strip { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border-radius: 10px; background: var(--dp-surface-container-low); overflow-x: auto; }
.pur-trace-node { display: inline-flex; align-items: center; gap: 4px; padding: 5px 10px; border-radius: 6px; font-size: .75rem; font-weight: 600; white-space: nowrap; flex-shrink: 0; }
.pur-trace-node .material-symbols-outlined { font-size: 14px; }
.pur-trace-node--plain { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.pur-trace-node--plain .material-symbols-outlined { color: var(--dp-on-surface-variant); }
.pur-trace-node--accent { background: var(--dp-surface-container-lowest); color: var(--dp-primary); font-weight: 700; }
.pur-trace-node--good { background: var(--dp-secondary-container); color: var(--dp-on-secondary-container); font-weight: 700; }
.pur-trace-node--highlight { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); font-weight: 700; }
.pur-trace-arrow { color: var(--dp-on-surface-variant); font-weight: 700; flex-shrink: 0; }

.pur-table--docs th:last-child, .pur-table--docs td:last-child { text-align: right; }
.pur-doc-status { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700; color: var(--dp-primary); }
.pur-doc-status .material-symbols-outlined { font-size: 14px; }

.pur-supplier { display: flex; align-items: flex-start; gap: 12px; }
.pur-supplier__avatar { width: 44px; height: 44px; border-radius: 10px; background: var(--dp-surface-container-low); color: var(--dp-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: .8125rem; flex-shrink: 0; }
.pur-supplier__name { font-size: .875rem; font-weight: 800; color: var(--dp-on-surface); margin: 0 !important; }
.pur-supplier-meta { display: flex; flex-direction: column; gap: 6px; padding-top: 10px; border-top: 1px solid var(--dp-surface-container-low); font-size: .75rem; }
.pur-supplier-meta__row { display: flex; align-items: center; justify-content: space-between; }

.pur-copilot__head { display: flex; align-items: center; justify-content: space-between; }
.pur-copilot__title { font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-primary); }
.pur-copilot__insight { background: var(--dp-surface-container-lowest); border-radius: 10px; padding: 12px 14px; display: flex; flex-direction: column; gap: 6px; }
.pur-copilot__insight-head { display: flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; color: var(--dp-primary); }
.pur-copilot__insight p { margin: 0; font-size: 11px; line-height: 1.5; }
.pur-copilot__recommend { color: var(--dp-primary) !important; font-weight: 600; }
.pur-copilot__prompts { display: flex; flex-direction: column; gap: 6px; }
.pur-copilot-prompt { display: flex; align-items: center; justify-content: space-between; width: 100%; padding: 8px 10px; border-radius: 8px; border: none; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-family: inherit; font-size: 11px; font-weight: 600; text-align: left; cursor: pointer; transition: background .15s ease; }
.pur-copilot-prompt:hover { background: var(--dp-primary-fixed); }
.pur-copilot-prompt .material-symbols-outlined { font-size: 14px; color: var(--dp-on-surface-variant); }
.pur-copilot__input { position: relative; display: flex; align-items: center; }
.pur-copilot__input input { width: 100%; height: 36px; padding: 0 34px 0 12px; border-radius: 8px; border: none; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-size: .75rem; font-family: inherit; outline: none; }
.pur-copilot__input input::placeholder { color: var(--dp-on-surface-variant); }
.pur-copilot__input button { position: absolute; right: 8px; background: none; border: none; color: var(--dp-primary); cursor: pointer; display: flex; }

/* ── Lifecycle stepper (matches ProductProfile.vue's .mp-lifecycle-tile
   "current" treatment: a light --dp-primary-fixed highlight, not a bold
   fill, for consistency with that already-established pattern) ───────── */
.pur-stepper__head { display: flex; align-items: center; justify-content: space-between; }
.pur-stepper__title { font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-on-surface); }
.pur-stepper__grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 10px; }
.pur-step { display: flex; flex-direction: column; gap: 4px; padding: 10px; border-radius: 10px; background: var(--dp-surface-container-low); }
.pur-step--upcoming { opacity: .6; }
.pur-step--active { background: var(--dp-primary-fixed); }
.pur-step__label { display: flex; align-items: center; gap: 5px; font-size: .75rem; font-weight: 700; color: var(--dp-on-surface-variant); }
.pur-step__label .material-symbols-outlined { font-size: 16px; color: var(--dp-primary); }
.pur-step--active .pur-step__label { color: var(--dp-on-primary-fixed); }
.pur-step--active .pur-step__label .material-symbols-outlined { color: var(--dp-on-primary-fixed); }
.pur-step__value { font-size: 11px; font-weight: 700; color: var(--dp-on-surface); }
.pur-step--active .pur-step__value { color: var(--dp-on-primary-fixed); }
.pur-step__note { font-size: 10px; color: var(--dp-on-surface-variant); }
.pur-step--active .pur-step__note { color: var(--dp-on-primary-fixed); }

/* ── Dossier grid (8 / 4 split) ──────────────────────────────────────── */
.pur-dossier-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; align-items: start; }
.pur-dossier-grid__main { display: flex; flex-direction: column; gap: 20px; min-width: 0; }
.pur-dossier-grid__side { display: flex; flex-direction: column; gap: 20px; min-width: 0; }

@media (max-width: 1200px) {
    .pur-stepper__grid { grid-template-columns: repeat(4, 1fr); }
    .pur-maritime-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 1024px) {
    .pur-dossier-grid { grid-template-columns: 1fr; }
    .pur-split-2 { grid-template-columns: 1fr; }
}
@media (max-width: 640px) {
    .pur-stepper__grid { grid-template-columns: 1fr 1fr; }
    .pur-specs-grid { grid-template-columns: 1fr; }
    .pur-maritime-grid { grid-template-columns: 1fr; }
    .pur-topbar__actions { width: 100%; }
}
</style>
