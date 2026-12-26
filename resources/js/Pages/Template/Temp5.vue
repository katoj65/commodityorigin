<script setup>
import { computed, ref } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const statusFlow = ['DRAFT', 'PENDING REVIEW', 'APPROVED', 'SHARED', 'ACCEPTED', 'EXPIRED'];
const activeStatus = ref('DRAFT');
const pricingMethod = ref('Reference Price + Differential');
const toastMessage = ref('');
const activeCopilotNote = ref(
    'Lot 00482 Screen 18 holds a competitive premium advantage (+13%) due to full EUDR traceability satellite compliance. Buyers in GCC & EU show immediate clearing interest above $4.30/kg FOB.'
);

const quantityKg = ref(20000);
const basePricePerKg = ref(3.85);
const oceanFreightTotal = ref(2000);
const marineInsuranceTotal = ref(400);
const escrowFeePct = ref(0.01);
const ucdaCessTotal = ref(120);
const sgsInspectionTotal = ref(250);

const ledgerRows = ref([
    { id: 'base', label: 'Base Coffee Price', desc: '', category: 'Reference Base', tone: 'neutral', rate: 3.85, locked: true },
    { id: 'quality', label: 'Quality Differential', desc: 'Screen 18 standard retention & moisture certified <12.5%', category: 'Grade Premium', tone: 'warm', rate: 0.15, locked: false },
    { id: 'origin', label: 'Origin & Terroir Differential', desc: 'Central Uganda Old-growth High Elevations (Masaka / Mubende)', category: 'Origin Premium', tone: 'neutral', rate: 0.05, locked: false },
    { id: 'milling', label: 'Milling & Dry Processing', desc: 'Destoning, Catador aspiration, Optical sorting & Gravity separation', category: 'Processing Cost', tone: 'neutral', rate: 0.08, locked: false },
    { id: 'eudr', label: 'EUDR & Geolocation Verification', desc: 'Polygon mapping, Deforestation satellite audit, Digital Trace Dossier', category: 'Compliance', tone: 'accent', rate: 0.02, locked: false },
    { id: 'freight', label: 'Inland Freight & Port Handling', desc: 'Bonded road transit Masaka depot to Kilindini Port, Mombasa + THC', category: 'Logistics Cost', tone: 'neutral', rate: 0.12, locked: false },
    { id: 'packaging', label: 'Marine Export Packaging', desc: 'Hermetic GrainPro Liners + Heavy-duty Jute Export Outer Bags (60kg)', category: 'Packaging Cost', tone: 'neutral', rate: 0.08, locked: false },
]);

const qualityBreakdown = [
    { title: 'Screen 18 Retention Premium', desc: 'Strict retention on 7.14mm round perforations (>92% count)', val: '+$0.100 / kg', tone: 'primary' },
    { title: 'Specialty Sensory Merit (CQI 83.25)', desc: 'Dark chocolate, molasses, cedar aroma; syrupy heavy body with clean cup finish', val: '+$0.050 / kg', tone: 'primary' },
    { title: 'Moisture & Defect Baseline', desc: 'Certified 12.1% moisture with Zero Primary Defects verified by ISO cupping lab', val: 'Standard Pass', tone: 'muted' },
];

const originBreakdown = [
    { title: 'Uganda Robusta Terminal Premium', desc: 'Historical structural premium over standard Vietnam/Indonesia Robusta Terminal', val: '+$0.050 / kg', tone: 'primary' },
    { title: 'EUDR Deforestation Sentinel-2 Verification', desc: '100% polygon audit matching EUDR cutoff Dec 31, 2020. 0.00% deforestation risk index', val: 'Passed (Zero Risk)', tone: 'primary' },
    { title: 'Old Strain Canopy Terroir', desc: 'Naturally shade-grown under banana canopy in mineral-rich volcanic red loam soils', val: 'Origin Attestation', tone: 'muted' },
];

const copilotPrompts = [
    {
        label: 'Explain this price build-up',
        icon: 'bi-graph-up',
        tone: 'primary',
        response: 'FOB $4.350/kg combines $3.850 ICE Robusta base with +$0.150 quality/terroir differentials and +$0.300 milling, EUDR, inland haulage, and GrainPro packaging.',
    },
    {
        label: 'Compare vs Vietnam Robusta Grade 1',
        icon: 'bi-arrow-left-right',
        tone: 'secondary',
        response: 'Vietnam Grade 1 FOB currently trades tighter on supply, while LOT-UG-RB-00482 delivers EU Annex II polygon clearance with lower Mombasa-to-GCC transit friction.',
    },
    {
        label: 'Simulate CIF Rotterdam pricing',
        icon: 'bi-ship',
        tone: 'primary',
        response: 'Adding ~$0.220/kg ocean freight and all-risk cargo cover yields an indicative CIF Rotterdam estimate around $4.570/kg.',
    },
    {
        label: 'Recalculate with 50 MT volume discount',
        icon: 'bi-percent',
        tone: 'primary',
        response: 'Scaling from 20 MT to 50 MT can compress inland haulage & milling by ~$0.035/kg, bringing indicative FOB near $4.315/kg.',
    },
];

const differentialRate = computed(() => ledgerRows.value.slice(1).reduce((sum, r) => sum + Number(r.rate || 0), 0));
const totalUnitPrice = computed(() => Number(basePricePerKg.value || 0) + differentialRate.value);
const differentialPct = computed(() => (((differentialRate.value) / (Number(basePricePerKg.value) || 1)) * 100).toFixed(2));
const totalContractValue = computed(() => totalUnitPrice.value * quantityKg.value);
const escrowFeeTotal = computed(() => totalContractValue.value * escrowFeePct.value);
const buyerMandatoryFobOutlay = computed(() => totalContractValue.value + escrowFeeTotal.value + sgsInspectionTotal.value);
const buyerCifDubaiEstimate = computed(() => buyerMandatoryFobOutlay.value + oceanFreightTotal.value + marineInsuranceTotal.value);
const sellerNetRemittance = computed(() => totalContractValue.value - ucdaCessTotal.value);
const sellerEffectivePerKg = computed(() => (sellerNetRemittance.value / (quantityKg.value || 1)).toFixed(3));

const ledgerDisplayRows = computed(() =>
    ledgerRows.value.map((row) => ({
        ...row,
        subtotal: row.rate * quantityKg.value,
    }))
);

function formatUsd(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function addComponent() {
    const idx = ledgerRows.value.length + 1;
    ledgerRows.value.push({
        id: `custom-${idx}`,
        label: `Custom Adjustment #${idx}`,
        desc: 'Manual commercial line item',
        category: 'Adjustment',
        tone: 'neutral',
        rate: 0.02,
        locked: false,
    });
    notify('Added custom pricing component to ledger.');
}

function editRate(row) {
    row.rate = Number((row.rate + 0.01).toFixed(3));
    notify(`Adjusted ${row.label} by +$0.010/kg.`);
}

function resetBaseline() {
    quantityKg.value = 20000;
    basePricePerKg.value = 3.85;
    ledgerRows.value = [
        { id: 'base', label: 'Base Coffee Price', desc: '', category: 'Reference Base', tone: 'neutral', rate: 3.85, locked: true },
        { id: 'quality', label: 'Quality Differential', desc: 'Screen 18 standard retention & moisture certified <12.5%', category: 'Grade Premium', tone: 'warm', rate: 0.15, locked: false },
        { id: 'origin', label: 'Origin & Terroir Differential', desc: 'Central Uganda Old-growth High Elevations (Masaka / Mubende)', category: 'Origin Premium', tone: 'neutral', rate: 0.05, locked: false },
        { id: 'milling', label: 'Milling & Dry Processing', desc: 'Destoning, Catador aspiration, Optical sorting & Gravity separation', category: 'Processing Cost', tone: 'neutral', rate: 0.08, locked: false },
        { id: 'eudr', label: 'EUDR & Geolocation Verification', desc: 'Polygon mapping, Deforestation satellite audit, Digital Trace Dossier', category: 'Compliance', tone: 'accent', rate: 0.02, locked: false },
        { id: 'freight', label: 'Inland Freight & Port Handling', desc: 'Bonded road transit Masaka depot to Kilindini Port, Mombasa + THC', category: 'Logistics Cost', tone: 'neutral', rate: 0.12, locked: false },
        { id: 'packaging', label: 'Marine Export Packaging', desc: 'Hermetic GrainPro Liners + Heavy-duty Jute Export Outer Bags (60kg)', category: 'Packaging Cost', tone: 'neutral', rate: 0.08, locked: false },
    ];
    notify('Pricing sheet baseline restored to $4.350/kg FOB.');
}

function notify(msg) {
    toastMessage.value = msg;
    setTimeout(() => {
        if (toastMessage.value === msg) toastMessage.value = '';
    }, 3200);
}

function catTagType(tone) {
    if (tone === 'warm') return 'warning';
    if (tone === 'accent') return 'success';
    return 'info';
}
</script>

<template>
    <MainLayout title="Complete Pricing Sheet">
        <div class="prs-page">
            <el-alert
                v-if="toastMessage"
                type="success"
                :title="toastMessage"
                show-icon
                closable
                @close="toastMessage = ''"
            />

            <header class="prs-hero">
                <div class="prs-hero__top">
                    <nav aria-label="breadcrumb" class="prs-breadcrumb">
                        <span>Exchange</span> / <span>Market</span> / <span>Lot LOT-UG-RB-00482</span> / <strong>Pricing Sheet</strong>
                    </nav>
                    <div class="prs-status-flow">
                        <button
                            v-for="st in statusFlow"
                            :key="st"
                            type="button"
                            class="prs-status-pill"
                            :class="{ 'is-active': activeStatus === st, 'is-disabled': st === 'EXPIRED' }"
                            :disabled="st === 'EXPIRED'"
                            @click="activeStatus = st"
                        >
                            {{ st }}
                        </button>
                    </div>
                </div>

                <div class="prs-hero__main">
                    <div>
                        <div class="prs-title-row">
                            <h1 class="prs-title">Complete Pricing Sheet</h1>
                            <span class="prs-code-badge">PRS-2026-00482</span>
                        </div>
                        <p class="prs-subtitle">
                            Build, analyze, and review the complete commercial price build-up for this coffee lot.
                            <span class="prs-mono-xs">Last Updated: October 4, 2026 · 09:42 EAT</span>
                        </p>
                    </div>
                    <div class="prs-actions">
                        <el-button class="prs-btn" @click="notify('Draft saved to Bean Origin registry.')">
                            <i class="bi bi-floppy" aria-hidden="true"></i><span>Save Draft</span>
                        </el-button>
                        <el-button class="prs-btn" @click="notify('Generating proforma PDF export...')">
                            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i><span>Download PDF</span>
                        </el-button>
                        <el-button class="prs-btn" @click="window.print()">
                            <i class="bi bi-printer" aria-hidden="true"></i><span>Print</span>
                        </el-button>
                        <el-button class="prs-btn" @click="notify('Shareable pricing sheet link copied.')">
                            <i class="bi bi-share" aria-hidden="true"></i><span>Share</span>
                        </el-button>
                        <el-button type="primary" class="prs-btn prs-btn--primary" @click="notify('Offer draft initialized from PRS-2026-00482.')">
                            <i class="bi bi-patch-check" aria-hidden="true"></i><span>Create Offer</span>
                        </el-button>
                    </div>
                </div>
            </header>

            <section class="prs-card">
                <div class="prs-lot-head">
                    <div class="prs-lot-identity">
                        <div class="prs-lot-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></div>
                        <div>
                            <div class="prs-lot-tags">
                                <span class="prs-mono-xs prs-text-primary">LOT-UG-RB-00482</span>
                                <el-tag type="success" size="small" effect="plain">EUDR Verified</el-tag>
                                <span class="prs-chip">Crop 2026</span>
                            </div>
                            <h2 class="prs-lot-title">Ugandan Robusta Screen 18 — High Altitude Natural</h2>
                            <p class="prs-muted-sm">
                                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                                Uganda · Central Region (Masaka &amp; Mubende Agro-Territory)
                            </p>
                        </div>
                    </div>
                    <div class="prs-actions">
                        <a href="#" class="prs-quick-link"><i class="bi bi-eye" aria-hidden="true"></i> View Lot</a>
                        <a href="#" class="prs-quick-link"><i class="bi bi-shield-check" aria-hidden="true"></i> CERT-UG-LOT-000184</a>
                        <a href="#" class="prs-quick-link"><i class="bi bi-diagram-3" aria-hidden="true"></i> Traceability Ledger</a>
                    </div>
                </div>

                <div class="prs-specs">
                    <div><small>Available Lot</small><strong>{{ quantityKg.toLocaleString() }} kg <span>({{ (quantityKg / 1000).toFixed(0) }} MT)</span></strong></div>
                    <div><small>Sieve Grade</small><strong>Screen 18</strong></div>
                    <div><small>Processing</small><strong>Natural / Sun-Dried</strong></div>
                    <div><small>Moisture Content</small><strong>12.1% <span class="prs-text-primary">(&lt;12.5% Pass)</span></strong></div>
                    <div><small>Primary Defects</small><strong>Zero Primary</strong></div>
                    <div><small>Sensory Score</small><strong>83.25 pts <span class="prs-muted-xs">CQI</span></strong></div>
                    <div><small>Standard Package</small><strong>{{ Math.round(quantityKg / 60) }} Bags × 60kg</strong></div>
                </div>
            </section>

            <section class="prs-kpis" aria-label="Pricing summary">
                <article class="prs-kpi">
                    <small>Base Benchmark</small>
                    <strong class="prs-mono">${{ basePricePerKg.toFixed(3) }} <span>/ kg</span></strong>
                    <div class="prs-kpi__foot"><span>ICE Robusta Prompt</span><span class="prs-mono">${{ formatUsd(basePricePerKg * 1000) }} / MT</span></div>
                </article>
                <article class="prs-kpi">
                    <small>Differentials &amp; Value-Add</small>
                    <strong class="prs-mono prs-text-primary">+${{ differentialRate.toFixed(3) }} <span>/ kg</span></strong>
                    <div class="prs-kpi__foot"><span>Quality + Logistics + Origin</span><span class="prs-mono prs-text-primary">+{{ differentialPct }}% over base</span></div>
                </article>
                <article class="prs-kpi is-featured">
                    <small>Final Commercial Unit Price</small>
                    <strong class="prs-mono">${{ totalUnitPrice.toFixed(3) }} <span>USD / kg</span></strong>
                    <div class="prs-kpi__foot"><span>FOB Mombasa Port</span><strong class="prs-mono">${{ formatUsd(totalUnitPrice * 1000) }} / MT</strong></div>
                </article>
                <article class="prs-kpi">
                    <small>Total Contract Value</small>
                    <strong class="prs-mono">${{ formatUsd(totalContractValue) }}</strong>
                    <div class="prs-kpi__foot"><span>Lot Size: {{ quantityKg.toLocaleString() }} kg</span><el-tag type="success" size="small" effect="plain">ESCROW SECURED</el-tag></div>
                </article>
            </section>

            <section class="prs-card">
                <div class="prs-card__head">
                    <div>
                        <h3>Pricing Basis &amp; Method Parameters</h3>
                        <p>Define underlying financial indexation, benchmark date, and calculation basis.</p>
                    </div>
                    <span class="prs-mono-badge">Formula: P = P_base + Σ(Diff_i)</span>
                </div>
                <div class="prs-basis-grid">
                    <div>
                        <label class="prs-label">Pricing Method</label>
                        <el-select v-model="pricingMethod" class="prs-full">
                            <el-option label="Reference Price + Differential" value="Reference Price + Differential" />
                            <el-option label="Fixed Price" value="Fixed Price" />
                            <el-option label="Cost Plus" value="Cost Plus" />
                            <el-option label="Negotiated Price" value="Negotiated Price" />
                            <el-option label="Auction Price" value="Auction Price" />
                            <el-option label="RFQ Price" value="RFQ Price" />
                        </el-select>
                    </div>
                    <div>
                        <label class="prs-label">Reference Benchmark Market</label>
                        <el-input model-value="Bean Origin Index / ICE Robusta Base" readonly />
                    </div>
                    <div>
                        <label class="prs-label">Base Index Price</label>
                        <el-input-number v-model="basePricePerKg" :min="1" :max="15" :step="0.05" :precision="3" class="prs-full" />
                    </div>
                    <div>
                        <label class="prs-label">Currency &amp; Denomination</label>
                        <el-input model-value="USD ($) — Per Kilogram (kg)" readonly />
                    </div>
                    <div>
                        <label class="prs-label">Lock Mechanism</label>
                        <div class="prs-lock-box"><span class="prs-dot is-primary"></span> Escrow Trigger Lock</div>
                    </div>
                </div>
                <div class="prs-callout">
                    <i class="bi bi-info-circle prs-text-primary" aria-hidden="true"></i>
                    <span><strong>Market Index Advisory:</strong> Reference prices fluctuate continuously in sync with global exchange tickers. Final settlement rate locks upon counter-signature or confirmed escrow deposit.</span>
                </div>
            </section>

            <section class="prs-card prs-records">
                <div class="prs-record-head">
                    <div>
                        <h3>Commercial Price Build-Up Ledger</h3>
                        <p>Step-by-step transparent calculation of base value, technical quality surcharges, certified logistics, and port delivery.</p>
                    </div>
                    <div class="prs-actions">
                        <el-button size="small" @click="addComponent"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add Pricing Component</el-button>
                        <el-button size="small" @click="resetBaseline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reset Baseline</el-button>
                    </div>
                </div>

                <div class="prs-table-frame">
                    <el-table :data="ledgerDisplayRows" row-key="id" stripe class="prs-el-table">
                        <el-table-column label="Component Description" min-width="250">
                            <template #default="{ row }">
                                <strong><i v-if="row.locked" class="bi bi-layers prs-text-primary" aria-hidden="true"></i> {{ row.label }}</strong>
                                <small v-if="row.desc" class="prs-sub">{{ row.desc }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Type / Category" min-width="150">
                            <template #default="{ row }">
                                <el-tag :type="catTagType(row.tone)" size="small" effect="plain">{{ row.category }}</el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column label="Unit" width="75">
                            <template #default><span class="prs-mono prs-muted-xs">kg</span></template>
                        </el-table-column>
                        <el-table-column label="Rate ($/kg)" width="120" align="right">
                            <template #default="{ row }">
                                <strong class="prs-mono" :class="{ 'prs-text-primary': !row.locked && row.id !== 'milling' && row.id !== 'eudr' && row.id !== 'freight' && row.id !== 'packaging' }">
                                    {{ row.locked ? '' : '+' }}${{ row.rate.toFixed(3) }}
                                </strong>
                            </template>
                        </el-table-column>
                        <el-table-column label="Quantity" width="120" align="right">
                            <template #default><span class="prs-mono prs-muted-xs">{{ quantityKg.toLocaleString() }} kg</span></template>
                        </el-table-column>
                        <el-table-column label="Subtotal (USD)" width="145" align="right">
                            <template #default="{ row }">
                                <strong class="prs-mono">{{ row.locked ? '' : '+' }}${{ formatUsd(row.subtotal) }}</strong>
                            </template>
                        </el-table-column>
                        <el-table-column label="Status" width="110" align="center">
                            <template #default><el-tag type="success" size="small" effect="plain">Included</el-tag></template>
                        </el-table-column>
                        <el-table-column label="Action" width="85" align="center">
                            <template #default="{ row }">
                                <i v-if="row.locked" class="bi bi-lock prs-muted-xs" aria-hidden="true"></i>
                                <el-button v-else link type="primary" @click="editRate(row)">
                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                </el-button>
                            </template>
                        </el-table-column>
                    </el-table>
                </div>

                <div class="prs-ledger-foot">
                    <div><strong>Total FOB Commercial Subtotal</strong></div>
                    <div class="prs-mono prs-text-primary">
                        ${{ totalUnitPrice.toFixed(3) }} &nbsp;|&nbsp; {{ quantityKg.toLocaleString() }} kg &nbsp;|&nbsp; <strong>${{ formatUsd(totalContractValue) }}</strong>
                    </div>
                    <span class="prs-muted-xs">Standard FOB Terms</span>
                </div>
            </section>

            <section class="prs-split-2">
                <article class="prs-card">
                    <div class="prs-card__head">
                        <h4><i class="bi bi-patch-check prs-text-primary" aria-hidden="true"></i> Quality &amp; Technical Differentials Breakdown</h4>
                        <span class="prs-mono prs-text-primary">+$0.150 / kg</span>
                    </div>
                    <div class="prs-stack-sm">
                        <div v-for="item in qualityBreakdown" :key="item.title" class="prs-panel prs-row-between">
                            <div><strong>{{ item.title }}</strong><small class="prs-sub">{{ item.desc }}</small></div>
                            <strong class="prs-mono" :class="`prs-text-${item.tone}`">{{ item.val }}</strong>
                        </div>
                    </div>
                    <div class="prs-row-between prs-muted-xs">
                        <span>Laboratory Protocol: <strong class="prs-mono">UCDA Lab Entebbe #L-26-901</strong></span>
                        <a href="#" class="prs-link">Download Lab Report</a>
                    </div>
                </article>

                <article class="prs-card">
                    <div class="prs-card__head">
                        <h4><i class="bi bi-globe2 prs-text-secondary" aria-hidden="true"></i> Origin &amp; Regional Differentials</h4>
                        <span class="prs-mono prs-text-primary">+$0.050 / kg</span>
                    </div>
                    <div class="prs-stack-sm">
                        <div v-for="item in originBreakdown" :key="item.title" class="prs-panel prs-row-between">
                            <div><strong>{{ item.title }}</strong><small class="prs-sub">{{ item.desc }}</small></div>
                            <strong class="prs-mono" :class="`prs-text-${item.tone}`">{{ item.val }}</strong>
                        </div>
                    </div>
                    <div class="prs-row-between prs-muted-xs">
                        <span>Satellite Reference: <strong class="prs-mono">ESA Sentinel-2 10m Multi-Spectral</strong></span>
                        <a href="#" class="prs-link">EUDR XML Dossier</a>
                    </div>
                </article>
            </section>

            <section class="prs-card">
                <div class="prs-card__head">
                    <div>
                        <h3>Commercial Structure &amp; Trade Terms</h3>
                        <p>Contract obligations, packaging tolerances, shipping boundaries, and payment releases.</p>
                    </div>
                </div>
                <div class="prs-terms-3">
                    <article class="prs-panel">
                        <div class="prs-row-between"><small>Delivery Term</small><el-tag type="success" size="small" effect="dark">FOB (Incoterms 2020)</el-tag></div>
                        <strong>Mombasa Port (Kilindini, Kenya)</strong>
                        <p class="prs-muted-sm"><strong>Seller:</strong> Inland transit, export documentation, phytosanitary, and terminal loading.</p>
                        <p class="prs-muted-sm"><strong>Buyer:</strong> Marine freight voyage, marine insurance, and destination clearance.</p>
                        <span class="prs-mono-xs">UN/LOCODE: KEMBA</span>
                    </article>
                    <article class="prs-panel">
                        <div class="prs-row-between"><small>Packaging Standard</small><strong class="prs-mono">{{ Math.round(quantityKg / 60) }} Bags × 60 kg</strong></div>
                        <strong>Hermetic Dual Barrier</strong>
                        <p class="prs-muted-sm"><strong>Inner Bag:</strong> GrainPro EVOH hermetic sealed liner. <strong>Outer Bag:</strong> Woven natural Jute.</p>
                        <p class="prs-muted-sm"><strong>Weight Tolerance:</strong> ±2% operational weight variance allowance.</p>
                        <span class="prs-mono-xs">Total Net Tare: {{ quantityKg.toLocaleString() }} kg</span>
                    </article>
                    <article class="prs-panel">
                        <div class="prs-row-between"><small>Settlement Terms</small><el-tag type="warning" size="small" effect="plain">Sovereign Escrow</el-tag></div>
                        <strong>Tranche Payment Protocol</strong>
                        <p class="prs-muted-sm"><strong class="prs-text-primary">30%</strong> escrow deposit upon bilateral trade confirmation.</p>
                        <p class="prs-muted-sm"><strong class="prs-text-primary">70%</strong> against Clean On-Board Bill of Lading &amp; SGS Certificate.</p>
                        <span class="prs-mono-xs">Channel: Stanbic Institutional Escrow</span>
                    </article>
                </div>
            </section>

            <section class="prs-card">
                <div class="prs-card__head">
                    <div>
                        <h3>Logistics, Platform Fees &amp; Statutory Duties Schedule</h3>
                        <p>Detailed attribution of institutional platform fees, third-party inspection, and estimated destination tariffs.</p>
                    </div>
                    <span class="prs-mono-xs">Jurisdiction: EAC / Destination Customs</span>
                </div>
                <div class="prs-terms-3">
                    <div class="prs-stack-sm">
                        <small class="prs-label">Freight &amp; Cargo Handling</small>
                        <div class="prs-panel"><div class="prs-row-between"><strong>Masaka Depot → Mombasa Port</strong><span class="prs-mono">$2,400.00</span></div><small class="prs-text-primary">$0.120/kg · Included in FOB</small></div>
                        <div class="prs-panel"><div class="prs-row-between"><strong>Ocean Freight (Mombasa → Jebel Ali)</strong><span class="prs-mono">${{ formatUsd(oceanFreightTotal) }}</span></div><small class="prs-muted-xs">$0.100/kg · Excluded (Buyer Option)</small></div>
                        <div class="prs-panel"><div class="prs-row-between"><strong>Marine Cargo Insurance (0.35%)</strong><span class="prs-mono">${{ formatUsd(marineInsuranceTotal) }}</span></div><small class="prs-muted-xs">Full Cover · Excluded (Buyer Option)</small></div>
                    </div>
                    <div class="prs-stack-sm">
                        <small class="prs-label">Platform Escrow &amp; Inspection Fees</small>
                        <div class="prs-panel"><div class="prs-row-between"><strong>Bean Origin Escrow Fee (1.0%)</strong><span class="prs-mono">${{ formatUsd(escrowFeeTotal) }}</span></div><small class="prs-text-secondary">Payable by Buyer</small></div>
                        <div class="prs-panel"><div class="prs-row-between"><strong>UCDA Statutory Export Cess</strong><span class="prs-mono">${{ formatUsd(ucdaCessTotal) }}</span></div><small class="prs-text-primary">Payable by Seller</small></div>
                        <div class="prs-panel"><div class="prs-row-between"><strong>Third-Party Inspection (SGS/BV)</strong><span class="prs-mono">${{ formatUsd(sgsInspectionTotal) }}</span></div><small class="prs-text-secondary">Payable by Buyer</small></div>
                    </div>
                    <div class="prs-panel prs-justify-between">
                        <div>
                            <small class="prs-label">Taxes &amp; Fiscal Regulations</small>
                            <p class="prs-muted-sm"><strong>Uganda Export Tax:</strong> Zero-rated (0.00%) under EAC export promotion framework.</p>
                            <p class="prs-muted-sm"><strong>Destination Tariffs:</strong> Consignee responsibility (GCC estimate ~5% CIF).</p>
                        </div>
                        <div class="prs-hs-box">
                            <small>Harmonized Tariff Code (HS Code)</small>
                            <strong class="prs-mono">HS 0901.11.00 — Coffee, not roasted</strong>
                        </div>
                    </div>
                </div>
            </section>

            <section class="prs-split-2">
                <article class="prs-card">
                    <div class="prs-card__head">
                        <h4>Buyer Landed Cost Simulation</h4>
                        <span class="prs-mono">USD ($)</span>
                    </div>
                    <div class="prs-stack-sm">
                        <div class="prs-panel prs-row-between"><span>Commercial FOB Lot Price ({{ quantityKg.toLocaleString() }} kg)</span><strong class="prs-mono">${{ formatUsd(totalContractValue) }}</strong></div>
                        <div class="prs-row-between prs-pad-x"><span>Platform Escrow Fee (1.0%)</span><span class="prs-mono">+${{ formatUsd(escrowFeeTotal) }}</span></div>
                        <div class="prs-row-between prs-pad-x"><span>SGS Pre-Shipment Inspection Certificate</span><span class="prs-mono">+${{ formatUsd(sgsInspectionTotal) }}</span></div>
                        <div class="prs-total-row"><span>Mandatory Landed FOB Outlay</span><strong class="prs-mono prs-text-primary">${{ formatUsd(buyerMandatoryFobOutlay) }}</strong></div>
                        <div class="prs-row-between prs-pad-x prs-muted-xs"><span>With Optional Ocean Transit &amp; Insurance (CIF Dubai)</span><strong class="prs-mono">${{ formatUsd(buyerCifDubaiEstimate) }}</strong></div>
                    </div>
                </article>

                <article class="prs-card">
                    <div class="prs-card__head">
                        <h4>Seller Net Settlement Reconciliation</h4>
                        <span class="prs-mono prs-text-primary">NET PAYOUT</span>
                    </div>
                    <div class="prs-stack-sm">
                        <div class="prs-panel prs-row-between"><span>Gross FOB Invoiced Price</span><strong class="prs-mono">${{ formatUsd(totalContractValue) }}</strong></div>
                        <div class="prs-row-between prs-pad-x prs-text-danger"><span>Less: UCDA Statutory Export Cess</span><span class="prs-mono">-${{ formatUsd(ucdaCessTotal) }}</span></div>
                        <div class="prs-row-between prs-pad-x prs-muted-xs"><span>Platform Service Surcharge (Absorbed by Buyer)</span><span class="prs-mono">$0.00</span></div>
                        <div class="prs-total-row is-accent"><span>Net Escrow Remittance to Exporter</span><strong class="prs-mono">${{ formatUsd(sellerNetRemittance) }} USD</strong></div>
                        <div class="prs-row-between prs-pad-x prs-muted-xs"><span>Net Effective FOB Rate per kg</span><strong class="prs-mono">${{ sellerEffectivePerKg }} / kg</strong></div>
                    </div>
                </article>
            </section>

            <section class="prs-terms-3">
                <article class="prs-card">
                    <div class="prs-row-between"><small class="prs-label">Validity Window</small><el-tag type="success" size="small" effect="plain">Active Quote</el-tag></div>
                    <h4>Valid until Oct 7, 2026</h4>
                    <p class="prs-muted-sm">Quote automatically lapses at 17:00 EAT (3 days remaining)</p>
                    <div class="prs-bar"><div style="width: 72%"></div></div>
                    <div class="prs-row-between prs-mono-xs"><span>Oct 4</span><span>72% Elapsed</span><span>Oct 7</span></div>
                </article>
                <article class="prs-card">
                    <div class="prs-row-between"><small class="prs-label">Market Context</small><span class="prs-mono prs-text-primary">+{{ differentialPct }}% Spread</span></div>
                    <h4>London ICE vs. Lot 00482</h4>
                    <div class="prs-stack-sm">
                        <div class="prs-row-between"><span>Terminal Benchmark:</span><strong class="prs-mono">${{ formatUsd(basePricePerKg * 1000) }} / MT</strong></div>
                        <div class="prs-row-between"><span>Lot Commercial FOB:</span><strong class="prs-mono prs-text-primary">${{ formatUsd(totalUnitPrice * 1000) }} / MT</strong></div>
                        <div class="prs-row-between"><span>Physical Differential:</span><strong class="prs-mono">+${{ formatUsd(differentialRate * 1000) }} / MT</strong></div>
                    </div>
                </article>
                <article class="prs-card">
                    <div class="prs-row-between"><small class="prs-label">Workflow Audit</small><el-tag type="warning" size="small" effect="plain">Internal Clearance</el-tag></div>
                    <h4>Approval Sign-off Chain</h4>
                    <div class="prs-stack-sm prs-muted-sm">
                        <div><i class="bi bi-check-circle-fill prs-text-primary" aria-hidden="true"></i> <strong>Prepared:</strong> Grace Nabakooza (Pricing Desk)</div>
                        <div><i class="bi bi-check-circle-fill prs-text-primary" aria-hidden="true"></i> <strong>Reviewed:</strong> Kato Moses (Head of Trading)</div>
                        <div><i class="bi bi-clock" aria-hidden="true"></i> <strong>Buyer Confirmation:</strong> Pending Offer Release</div>
                    </div>
                </article>
            </section>

            <section class="prs-grid-12">
                <article class="prs-card prs-col-7">
                    <div class="prs-card__head">
                        <h4><i class="bi bi-file-earmark-text prs-text-primary" aria-hidden="true"></i> Formal Export Proforma Pricing Sheet</h4>
                        <span class="prs-chip">PREVIEW MODE</span>
                    </div>
                    <div class="prs-proforma">
                        <div class="prs-row-between">
                            <div>
                                <strong class="prs-text-primary">Bean Origin Commodity Exchange Ltd.</strong>
                                <small class="prs-sub prs-mono">Plot 14 Lumumba Avenue, Kampala, Uganda · Lic: UCDA/EXP/2026/089</small>
                            </div>
                            <div class="prs-mono-xs">
                                <div>PROFORMA #PRS-2026-00482</div>
                                <div>Date: 04-OCT-2026</div>
                            </div>
                        </div>
                        <div class="prs-proforma__box">
                            <div class="prs-proforma__grid">
                                <div><span>Buyer:</span> <strong>Institutional Counterparty</strong></div>
                                <div><span>Origin:</span> <strong>Uganda (Masaka / Mubende)</strong></div>
                                <div><span>Commodity:</span> <strong>Natural Robusta Screen 18</strong></div>
                                <div><span>Quantity:</span> <strong class="prs-mono">{{ quantityKg.toLocaleString() }} kg ({{ (quantityKg / 1000).toFixed(0) }} MT)</strong></div>
                                <div><span>Delivery:</span> <strong class="prs-text-primary">FOB Kilindini, Mombasa</strong></div>
                                <div><span>Price:</span> <strong class="prs-mono prs-text-primary">${{ totalUnitPrice.toFixed(3) }} USD/kg</strong></div>
                            </div>
                            <div class="prs-proforma__total">
                                <span>Total Invoiced Amount (USD):</span>
                                <strong class="prs-mono prs-text-primary">${{ formatUsd(totalContractValue) }}</strong>
                            </div>
                        </div>
                        <div class="prs-row-between prs-mono-xs">
                            <span>SHA256: 9b2d...f74a · UCDA VERIFIED EXPORT</span>
                            <span>Kato Moses · Trading Desk Officer</span>
                        </div>
                    </div>
                </article>

                <article class="prs-card prs-col-5">
                    <div class="prs-card__head">
                        <h4><i class="bi bi-stars prs-text-primary" aria-hidden="true"></i> Bean Origin Copilot</h4>
                        <el-tag type="success" size="small" effect="plain">Pricing Intelligence</el-tag>
                    </div>
                    <p class="prs-muted-sm">Real-time commercial simulations and margin sensitivity analysis powered by Bean Origin Exchange model.</p>
                    <div class="prs-stack-sm">
                        <button
                            v-for="p in copilotPrompts"
                            :key="p.label"
                            type="button"
                            class="prs-prompt-btn"
                            @click="activeCopilotNote = p.response"
                        >
                            <span><i class="bi" :class="[p.icon, `prs-text-${p.tone}`]" aria-hidden="true"></i> {{ p.label }}</span>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="prs-panel">
                        <strong class="prs-text-primary"><i class="bi bi-lightbulb" aria-hidden="true"></i> Desk Recommendation</strong>
                        <p class="prs-muted-sm">{{ activeCopilotNote }}</p>
                    </div>
                </article>
            </section>

            <section class="prs-card prs-bottom-bar">
                <div class="prs-lot-tags">
                    <span class="prs-dot is-primary"></span>
                    <strong>Ready for execution: Lot LOT-UG-RB-00482 · {{ quantityKg.toLocaleString() }} kg · ${{ formatUsd(totalContractValue) }} USD</strong>
                </div>
                <div class="prs-actions">
                    <el-button class="prs-btn" @click="notify('Audit trail exported.')">Export Audit Trail</el-button>
                    <el-button type="primary" class="prs-btn prs-btn--primary" @click="notify('Pricing sheet PRS-2026-00482 published & sent to buyer.')">
                        Publish &amp; Send to Buyer
                    </el-button>
                </div>
            </section>
        </div>
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }
.prs-page { font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 16px; color: var(--dp-on-surface); }
.prs-mono { font-family: var(--dp-font-mono); }
.prs-mono-xs { font-family: var(--dp-font-mono); font-size: .7rem; color: var(--dp-on-surface-variant); }
.prs-muted-xs { color: var(--dp-on-surface-variant); font-size: .72rem; }
.prs-muted-sm { color: var(--dp-on-surface-variant); font-size: .78rem; margin: 0; }
.prs-sub { display: block; color: var(--dp-on-surface-variant); font-size: .72rem; }
.prs-text-primary { color: var(--dp-primary); }
.prs-text-secondary { color: var(--dp-on-secondary-container); }
.prs-text-danger { color: var(--el-color-danger, #ba1a1a); }
.prs-link { font-size: .75rem; font-weight: 700; color: var(--dp-primary); text-decoration: none; }
.prs-full { width: 100%; }
.prs-pad-x { padding: 4px 10px; font-size: .78rem; }
.prs-justify-between { justify-content: space-between; }

.prs-hero, .prs-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 18px; display: flex; flex-direction: column; gap: 14px; }
.prs-hero__top, .prs-hero__main, .prs-card__head, .prs-lot-head, .prs-row-between, .prs-bottom-bar { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.prs-breadcrumb { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--dp-on-surface-variant); }
.prs-breadcrumb strong { color: var(--dp-primary); }
.prs-status-flow { display: flex; gap: 4px; padding: 4px; border-radius: 8px; background: var(--dp-surface-container-low); flex-wrap: wrap; }
.prs-status-pill { border: 0; background: transparent; padding: 4px 9px; border-radius: 6px; font-size: .68rem; font-weight: 700; color: var(--dp-on-surface-variant); cursor: pointer; }
.prs-status-pill.is-active { background: var(--dp-primary); color: var(--dp-on-primary); }
.prs-status-pill.is-disabled { opacity: .45; cursor: not-allowed; }

.prs-title-row { display: flex; align-items: center; gap: 10px; }
.prs-title { margin: 0; font-size: 1.85rem; font-weight: 800; letter-spacing: -.025em; }
.prs-code-badge { padding: 3px 8px; border-radius: 5px; background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); font-family: var(--dp-font-mono); font-size: .72rem; font-weight: 700; }
.prs-subtitle { margin: 4px 0 0; font-size: .82rem; color: var(--dp-on-surface-variant); display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

.prs-actions { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.prs-btn.el-button { min-height: 34px; height: 34px; margin: 0; padding: 0 11px; border-radius: var(--radius-control); font-size: .75rem; font-weight: 700; }
.prs-btn.el-button i { margin-right: 4px; }
.prs-btn--primary.el-button, .prs-btn--primary.el-button:hover { background: #000; border-color: #000; color: #fff; }

.prs-lot-identity { display: flex; gap: 12px; align-items: flex-start; }
.prs-lot-icon { width: 48px; height: 48px; border-radius: 10px; background: var(--dp-surface-container-low); color: var(--dp-primary); display: flex; align-items: center; justify-content: center; font-size: 1.35rem; flex-shrink: 0; }
.prs-lot-tags { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.prs-lot-title { margin: 4px 0 2px; font-size: 1.15rem; font-weight: 800; }
.prs-chip { padding: 2px 7px; border-radius: 5px; background: var(--dp-surface-container); font-family: var(--dp-font-mono); font-size: .7rem; font-weight: 700; color: var(--dp-on-surface-variant); }
.prs-quick-link { display: inline-flex; align-items: center; gap: 5px; padding: 6px 10px; border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: .75rem; font-weight: 700; text-decoration: none; }

.prs-specs { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 10px; padding: 12px; border-radius: 8px; background: var(--dp-surface-container-low); }
.prs-specs small { display: block; font-size: .64rem; font-weight: 800; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.prs-specs strong { font-size: .84rem; font-weight: 700; }

.prs-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.prs-kpi { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 16px; display: flex; flex-direction: column; gap: 6px; }
.prs-kpi small { font-size: .68rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: var(--dp-on-surface-variant); }
.prs-kpi strong { font-size: 1.75rem; font-weight: 800; line-height: 1.1; }
.prs-kpi strong span { font-size: .8rem; font-weight: 500; color: var(--dp-on-surface-variant); }
.prs-kpi__foot { display: flex; align-items: center; justify-content: space-between; gap: 6px; font-size: .72rem; color: var(--dp-on-surface-variant); }
.prs-kpi.is-featured { background: var(--dp-primary); color: var(--dp-on-primary); border-color: var(--dp-primary); }
.prs-kpi.is-featured small, .prs-kpi.is-featured strong span, .prs-kpi.is-featured .prs-kpi__foot { color: var(--dp-on-primary-container); }

.prs-card__head h3, .prs-card__head h4 { margin: 0; font-size: .96rem; font-weight: 800; display: flex; align-items: center; gap: 6px; }
.prs-card__head p { margin: 2px 0 0; font-size: .78rem; color: var(--dp-on-surface-variant); }
.prs-mono-badge { padding: 4px 10px; border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: .74rem; font-weight: 700; }

.prs-basis-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; }
.prs-label { display: block; font-size: .68rem; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: var(--dp-on-surface-variant); margin-bottom: 5px; }
.prs-lock-box { height: 32px; padding: 0 10px; border-radius: 6px; background: var(--dp-surface-container-low); display: flex; align-items: center; gap: 7px; font-size: .78rem; font-weight: 600; }
.prs-callout { display: flex; align-items: flex-start; gap: 9px; padding: 11px 13px; border-radius: 8px; background: var(--dp-surface-container-low); font-size: .78rem; color: var(--dp-on-surface-variant); }

.prs-records { padding: 0; gap: 0; overflow: hidden; }
.prs-record-head { padding: 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; border-bottom: 1px solid var(--dp-outline-variant); }
.prs-table-frame { background: var(--dp-surface-container-lowest); }
:deep(.prs-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); font-size: .8rem; }
.prs-ledger-foot { padding: 14px 16px; background: var(--dp-surface-container); border-top: 1px solid var(--dp-outline-variant); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: .86rem; }

.prs-split-2, .prs-terms-3 { display: grid; gap: 14px; }
.prs-split-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.prs-terms-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.prs-stack-sm { display: flex; flex-direction: column; gap: 8px; }
.prs-panel { padding: 12px; border-radius: 8px; background: var(--dp-surface-container-low); border: 1px solid var(--card-border); display: flex; flex-direction: column; gap: 4px; }
.prs-hs-box { margin-top: 12px; padding: 10px; border-radius: 6px; background: var(--dp-surface-container); }
.prs-hs-box small { display: block; font-size: .64rem; font-weight: 800; text-transform: uppercase; color: var(--dp-on-surface-variant); }

.prs-total-row { padding: 10px 12px; border-radius: 8px; background: var(--dp-surface-container-high); display: flex; align-items: center; justify-content: space-between; font-size: .84rem; font-weight: 800; }
.prs-total-row.is-accent { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }

.prs-bar { width: 100%; height: 8px; border-radius: 999px; background: var(--dp-surface-container-high); overflow: hidden; margin-top: 10px; }
.prs-bar div { height: 100%; background: var(--dp-primary); }

.prs-grid-12 { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 14px; }
.prs-col-7 { grid-column: span 7; }
.prs-col-5 { grid-column: span 5; }
.prs-proforma { padding: 16px; border-radius: 10px; background: var(--dp-surface-container-low); border: 1px solid var(--card-border); display: flex; flex-direction: column; gap: 12px; }
.prs-proforma__box { background: var(--dp-surface-container-lowest); padding: 14px; border-radius: 8px; }
.prs-proforma__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 14px; font-size: .78rem; }
.prs-proforma__grid span { color: var(--dp-on-surface-variant); }
.prs-proforma__total { margin-top: 12px; padding: 10px 12px; border-radius: 6px; background: var(--dp-surface-container-low); display: flex; align-items: center; justify-content: space-between; font-size: .86rem; font-weight: 800; }

.prs-prompt-btn { border: 1px solid var(--card-border); background: var(--dp-surface-container-low); border-radius: 8px; padding: 10px 12px; font-size: .78rem; font-weight: 700; color: var(--dp-on-surface); cursor: pointer; display: flex; align-items: center; justify-content: space-between; }
.prs-prompt-btn:hover { background: var(--dp-surface-container-high); color: var(--dp-primary); }

.prs-dot { display: inline-block; width: 8px; height: 8px; border-radius: 999px; }
.prs-dot.is-primary { background: var(--dp-primary); }

@media (max-width: 1180px) {
    .prs-specs { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .prs-basis-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .prs-col-7, .prs-col-5 { grid-column: span 12; }
}
@media (max-width: 900px) {
    .prs-kpis, .prs-split-2, .prs-terms-3, .prs-specs, .prs-basis-grid { grid-template-columns: 1fr; }
}
</style>
