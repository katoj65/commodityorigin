<script setup>
/* Ported from the uploaded "Complete Pricing Sheet" mockup (code.html +
   DESIGN.md) — a pure static dossier view, same convention used for
   LotProfile.vue / Purchase/PurchasePage.vue originally: literal dummy
   content, no backend wiring yet (this isn't tied to a specific
   market/lot record — see MarketController::pricingSheet()). The
   mockup's own sidebar/topbar are skipped since MainLayout already
   supplies that chrome. Built with this app's own scoped-CSS +
   var(--dp-*) token convention rather than the mockup's own Tailwind
   utility classes, for visual consistency with the rest of the app. */
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    markets: { type: Array, default: () => [] },
});

/* Each row is a real, live market listing (same source as the Market
   page's own table) rather than an invented cost breakdown — unit rate
   and subtotal are both computed straight from that listing's real
   price_per_kg and quantity, so nothing here is fabricated. */
const ledgerRows = computed(() => props.markets.map((market) => {
    const rate = Number(market.price_per_kg || 0);
    const qty = Number(market.quantity || 0);
    return {
        id: market.id,
        name: market.name || 'Untitled Listing',
        desc: [market.origin, market.process].filter(Boolean).join(' · ') || null,
        category: market.type || 'Uncategorized',
        unit: market.unit || 'kg',
        rate: `$${rate.toFixed(3)}`,
        qty: qty.toLocaleString(undefined, { maximumFractionDigits: 2 }),
        subtotal: rate * qty,
        status: market.status || 'live',
    };
}));

const ledgerTotals = computed(() => ({
    quantity: props.markets.reduce((sum, m) => sum + Number(m.quantity || 0), 0),
    subtotal: ledgerRows.value.reduce((sum, r) => sum + r.subtotal, 0),
}));

const ledgerSearch = ref('');
const filteredLedgerRows = computed(() => {
    const q = ledgerSearch.value.trim().toLowerCase();
    if (!q) return ledgerRows.value;
    return ledgerRows.value.filter((row) => row.name.toLowerCase().includes(q) || row.category.toLowerCase().includes(q));
});

/* Totals above reflect ALL live listings, not just the current page or
   search filter — only the table rows themselves are paginated/filtered. */
const ledgerPage = ref(1);
const ledgerPageSize = 20;
const pagedLedgerRows = computed(() => {
    const start = (ledgerPage.value - 1) * ledgerPageSize;
    return filteredLedgerRows.value.slice(start, start + ledgerPageSize);
});

watch(ledgerSearch, () => { ledgerPage.value = 1; });

const ledgerEmptyText = computed(() => (ledgerSearch.value.trim() ? 'No listings match your search.' : 'No live market listings yet.'));

function viewLedgerRow(row) {
    if (row.id) router.visit(route('market.show', row.id));
}

const freightItems = [
    { name: 'Masaka Depot → Mombasa Port', amount: '$2,400.00', note: '$0.120 / kg (Bonded Road Transport)', status: 'Included in FOB', statusTone: 'accent' },
    { name: 'Ocean Freight (Mombasa → Jebel Ali)', amount: '$2,000.00', note: '$0.100 / kg (20ft FCL dry box)', status: 'Excluded (Buyer Option)', statusTone: 'plain' },
    { name: 'Marine Cargo Insurance (0.35%)', amount: '$400.00', note: 'Institute Cargo Clauses (A) Full Cover', status: 'Excluded (Buyer Option)', statusTone: 'plain' },
];

const platformFees = [
    { name: 'Bean Origin Escrow Fee (1.0%)', amount: '$870.00', note: 'Multi-currency vault security', status: 'Payable by Buyer', statusTone: 'secondary' },
    { name: 'UCDA Statutory Export Cess', amount: '$120.00', note: 'Uganda Coffee Development Authority statutory levy', status: 'Payable by Seller', statusTone: 'accent' },
    { name: 'Third-Party Inspection (SGS/BV)', amount: '$250.00', note: 'Pre-shipment weight & quality sealing', status: 'Payable by Buyer', statusTone: 'secondary' },
];

</script>

<template>
    <MainLayout title="Pricing Sheet">
        <Head title="Pricing Sheet">
            <link rel="preconnect" href="https://fonts.googleapis.com" />
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous" />
            <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
        </Head>

        <div class="prs-page">
        

            <!-- ── Title + actions ───────────────────────────────────────── -->
            <div class="prs-header">
                <div>
                    <div class="prs-header__title-row">
                        <h1 class="dp-display-md">Complete Pricing Sheet</h1>
                    </div>
                    <p class="dp-body-md prs-muted">Build, analyze, and review the complete commercial price build-up for this coffee lot. <span class="prs-mono">Last Updated: October 4, 2026 · 09:42 EAT</span></p>
                </div>
                <div class="prs-header__actions">
                    <button type="button" class="prs-btn prs-btn--ghost"><span class="material-symbols-outlined">save</span><span>Save Draft</span></button>
                    <button type="button" class="prs-btn prs-btn--ghost"><span class="material-symbols-outlined">picture_as_pdf</span><span>Download PDF</span></button>
                    <button type="button" class="prs-btn prs-btn--ghost"><span class="material-symbols-outlined">print</span><span>Print</span></button>
                    <button type="button" class="prs-btn prs-btn--ghost"><span class="material-symbols-outlined">share</span><span>Share</span></button>
                </div>
            </div>

            <!-- ── Commercial Price Build-Up Ledger ───────────────────────── -->
            <div class="prs-card">
                <div class="prs-card__head">
                    <div>
                        <div class="prs-title-row"><span class="material-symbols-outlined prs-icon--accent">receipt_long</span><h3 class="dp-headline-sm">Commercial Price Build-Up Ledger</h3></div>
                        <p class="dp-caption prs-muted">Every row below is a live listing straight from the market, so the rate, quantity, and subtotal are all real.</p>
                    </div>
                    <div class="prs-search-wrap">
                        <span class="material-symbols-outlined prs-search-icon">search</span>
                        <input v-model="ledgerSearch" type="text" class="prs-search" placeholder="Search listings…" />
                    </div>
                </div>
                <div class="prs-ledger-block">
                    <div class="prs-table-wrap">
                        <el-table :data="pagedLedgerRows" class="prs-el-table" :empty-text="ledgerEmptyText">
                            <el-table-column min-width="220" align="left" header-align="left" show-overflow-tooltip>
                                <template #header><span class="prs-flex-icon"><span class="material-symbols-outlined">inventory_2</span>Component Description</span></template>
                                <template #default="{ row }">
                                    <div class="prs-ledger-name">
                                        <button type="button" class="prs-ledger-link" @click="viewLedgerRow(row)">{{ row.name }}</button>
                                        <div v-if="row.desc" class="prs-cell-sub">{{ row.desc }}</div>
                                    </div>
                                </template>
                            </el-table-column>
                            <el-table-column width="165" align="left" header-align="left" show-overflow-tooltip>
                                <template #header><span class="prs-flex-icon"><span class="material-symbols-outlined">sell</span>Type / Category</span></template>
                                <template #default="{ row }"><span class="prs-mini-tag prs-mini-tag--neutral">{{ row.category }}</span></template>
                            </el-table-column>
                            <el-table-column width="100" align="right" header-align="right">
                                <template #header><span class="prs-flex-icon"><span class="material-symbols-outlined">scale</span>Quantity</span></template>
                                <template #default="{ row }">
                                    <div class="prs-stack-cell prs-stack-cell--right">
                                        <div class="prs-mono prs-strong-surface">{{ row.qty }}</div>
                                        <div class="prs-cell-sub">{{ row.unit }}</div>
                                    </div>
                                </template>
                            </el-table-column>
                            <el-table-column width="110" align="right" header-align="right">
                                <template #header><span class="prs-flex-icon"><span class="material-symbols-outlined">payments</span>Amount</span></template>
                                <template #default="{ row }">
                                    <div class="prs-stack-cell prs-stack-cell--right">
                                        <div class="prs-mono prs-strong-surface">{{ row.rate }}</div>
                                        <div class="prs-cell-sub">/ {{ row.unit }}</div>
                                    </div>
                                </template>
                            </el-table-column>
                            <el-table-column width="96" align="center" header-align="center">
                                <template #header><span class="prs-flex-icon"><span class="material-symbols-outlined">task_alt</span>Status</span></template>
                                <template #default="{ row }"><span class="prs-mini-tag prs-mini-tag--highlight">{{ row.status }}</span></template>
                            </el-table-column>
                        </el-table>
                    </div>
                    <div v-if="filteredLedgerRows.length > ledgerPageSize" class="prs-ledger-pagination">
                        <el-pagination
                            v-model:current-page="ledgerPage"
                            :page-size="ledgerPageSize"
                            :total="filteredLedgerRows.length"
                            layout="total, prev, pager, next"
                            background
                        />
                    </div>
                    <div v-if="ledgerRows.length" class="prs-ledger-total-bar">
                        <span class="dp-caption prs-muted prs-ledger-total-label">Total FOB Commercial Subtotal</span>
                        <span class="prs-mono prs-muted prs-ledger-total-qty">{{ ledgerTotals.quantity.toLocaleString(undefined, { maximumFractionDigits: 2 }) }} kg</span>
                        <span class="prs-mono prs-ledger-total-value">${{ ledgerTotals.subtotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</span>
                    </div>
                </div>
            </div>

            <!-- ── Logistics, Platform Fees & Statutory Duties ────────────── -->
            <div class="prs-card">
                <div class="prs-card__head">
                    <div>
                        <div class="prs-title-row"><span class="material-symbols-outlined prs-icon--accent">local_shipping</span><h3 class="dp-headline-sm">Logistics, Platform Fees &amp; Statutory Duties Schedule</h3></div>
                        <p class="dp-caption prs-muted">Detailed attribution of institutional platform fees, third-party inspection, and estimated destination tariffs.</p>
                    </div>
                    <span class="prs-mono prs-muted prs-small prs-flex-icon"><span class="material-symbols-outlined">public</span>Jurisdiction: East African Community (EAC) / Destination Customs</span>
                </div>
                <div class="prs-logistics-grid">
                    <div>
                        <span class="prs-eyebrow prs-flex-icon"><span class="material-symbols-outlined">directions_boat</span>Freight &amp; Cargo Handling</span>
                        <div class="prs-fee-list">
                            <div v-for="f in freightItems" :key="f.name" class="prs-fee-row">
                                <div class="prs-fee-row__top">
                                    <span class="prs-strong-surface prs-small">{{ f.name }}</span>
                                    <span class="prs-mono prs-strong-surface prs-small">{{ f.amount }}</span>
                                </div>
                                <div class="prs-fee-row__bottom">
                                    <span class="prs-cell-sub">{{ f.note }}</span>
                                    <span class="prs-cell-sub" :class="f.statusTone === 'accent' ? 'prs-strong-accent' : ''">{{ f.status }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div>
                        <span class="prs-eyebrow prs-flex-icon"><span class="material-symbols-outlined">account_balance</span>Platform Escrow &amp; Inspection Fees</span>
                        <div class="prs-fee-list">
                            <div v-for="f in platformFees" :key="f.name" class="prs-fee-row">
                                <div class="prs-fee-row__top">
                                    <span class="prs-strong-surface prs-small">{{ f.name }}</span>
                                    <span class="prs-mono prs-strong-surface prs-small">{{ f.amount }}</span>
                                </div>
                                <div class="prs-fee-row__bottom">
                                    <span class="prs-cell-sub">{{ f.note }}</span>
                                    <span class="prs-cell-sub prs-fee-status" :class="f.statusTone === 'accent' ? 'prs-strong-accent' : 'prs-strong-secondary'">{{ f.status }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="prs-tax-box">
                        <span class="prs-eyebrow prs-flex-icon"><span class="material-symbols-outlined">gavel</span>Taxes &amp; Fiscal Regulations</span>
                        <div class="prs-tax-points">
                            <div class="prs-term-point"><span class="material-symbols-outlined prs-icon--accent">verified</span><span class="prs-muted prs-small"><strong class="prs-strong-surface">Uganda Export Tax:</strong> Zero-rated (0.00% VAT/export tariff pursuant to EAC export promotion framework).</span></div>
                            <div class="prs-term-point"><span class="material-symbols-outlined prs-icon--muted">help_outline</span><span class="prs-muted prs-small"><strong class="prs-strong-surface">Destination Tariffs:</strong> Import tariffs are the responsibility of the consignee. E.g., GCC standard tariff estimate is 5% CIF (~$4,350.00 if unexempted).</span></div>
                        </div>
                        <div class="prs-hs-box">
                            <span class="prs-eyebrow prs-flex-icon"><span class="material-symbols-outlined">qr_code_2</span>Harmonized Tariff Code (HS Code)</span>
                            <div class="prs-mono prs-strong-surface prs-small">HS 0901.11.00 — Coffee, not roasted, not decaffeinated</div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </MainLayout>
</template>

<style scoped>
.prs-page { font-family: var(--dp-font-sans); color: var(--dp-on-surface); font-size: var(--dp-content-font-size); display: flex; flex-direction: column; gap: 20px; }
.prs-page .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; line-height: 1; font-size: 16px; }

/* ── Shared helpers ───────────────────────────────────────────────────── */
.prs-muted { color: var(--dp-on-surface-variant); }
.prs-small { font-size: .75rem; }
.prs-mono { font-family: var(--dp-font-mono); }
.prs-strong-surface { color: var(--dp-on-surface); font-weight: 700; }
.prs-strong-accent { color: var(--dp-primary); font-weight: 700; }
.prs-strong-secondary { color: var(--dp-secondary); font-weight: 700; }
.prs-eyebrow { font-size: .6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--dp-on-surface-variant); }
.prs-icon--accent { color: var(--dp-primary) !important; }
.prs-icon--muted { color: var(--dp-on-surface-variant) !important; }
.prs-cell-sub { font-size: 11px; color: var(--dp-on-surface-variant); margin-top: 1px; }
.prs-flex-icon { display: inline-flex; align-items: center; gap: 5px; }
.prs-flex-icon .material-symbols-outlined { font-size: 14px; }
.prs-nowrap { white-space: nowrap; }

/* ── Buttons & tags ───────────────────────────────────────────────────── */
.prs-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 36px; padding: 0 14px; border-radius: 8px; font-size: .75rem; font-weight: 700; font-family: inherit; border: none; cursor: pointer; transition: opacity .15s ease, background .15s ease; white-space: nowrap; }
.prs-btn .material-symbols-outlined { font-size: 16px; }
.prs-btn--ghost { background: var(--dp-surface-container-low); color: var(--dp-on-surface); }
.prs-btn--ghost:hover { background: var(--dp-surface-container-high); }

.prs-mini-tag { display: inline-flex; align-items: center; padding: 3px 8px; border-radius: 5px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; background: var(--dp-surface-container); color: var(--dp-on-surface); white-space: nowrap; }
.prs-mini-tag--neutral { background: var(--dp-surface-container); color: var(--dp-on-surface); }
.prs-mini-tag--highlight { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }

/* ── Header ───────────────────────────────────────────────────────────── */
.prs-header { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px; }
.prs-header__title-row { display: flex; align-items: center; gap: 10px; }
.prs-header__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }

/* ── Card title row (icon + heading) ───────────────────────────────────── */
.prs-title-row { display: flex; align-items: center; gap: 8px; }

/* ── Cards ────────────────────────────────────────────────────────────── */
.prs-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); padding: 20px; display: flex; flex-direction: column; gap: 14px; overflow: hidden; }
.prs-card__head { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
.prs-search-wrap { position: relative; flex-shrink: 0; }
.prs-search-icon { position: absolute; left: 9px; top: 50%; transform: translateY(-50%); font-size: 16px !important; color: var(--dp-on-surface-variant); pointer-events: none; }
.prs-search { height: 32px; width: 220px; padding: 0 10px 0 30px; border: 1px solid var(--dp-outline-variant); border-radius: 7px; background: var(--dp-surface-container-lowest); font-family: inherit; font-size: var(--dp-content-font-size); color: var(--dp-on-surface); outline: none; transition: border-color .15s ease; }
.prs-search::placeholder { color: var(--dp-on-surface-variant); }
.prs-search:focus { border-color: var(--dp-primary); }

/* ── Ledger table (Element Plus) — bleeds to the card's own edges ──────── */
.prs-ledger-block { margin: 0 -20px -20px; }
.prs-table-wrap { overflow-x: auto; }
.prs-el-table {
    width: 100%;
    font-size: var(--dp-content-font-size);
    --el-table-border-color: var(--dp-outline-variant);
    --el-table-header-bg-color: var(--dp-surface-container-low);
    --el-table-header-text-color: var(--dp-on-surface-variant);
    --el-table-row-hover-bg-color: var(--dp-surface-container-low);
    --el-table-text-color: var(--dp-on-surface);
}
.prs-el-table :deep(.el-table__header th.el-table__cell) {
    padding: 11px 14px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .03em;
}
/* text-transform: uppercase above would otherwise mangle the Material
   Symbols ligature text inside header icons, breaking the glyph. */
.prs-el-table :deep(.el-table__header .material-symbols-outlined) { text-transform: none; }
.prs-el-table :deep(.el-table__body td.el-table__cell) {
    padding: 13px 14px;
    vertical-align: middle;
}
.prs-el-table :deep(.el-table__header th.el-table__cell:first-child),
.prs-el-table :deep(.el-table__body td.el-table__cell:first-child) { padding-left: 20px; }
.prs-el-table :deep(.el-table__header th.el-table__cell:last-child),
.prs-el-table :deep(.el-table__body td.el-table__cell:last-child) { padding-right: 20px; }
/* Element Plus's own .cell sets word-break: break-word, which overrides any
   nowrap set on the th/td ancestor — without this, a narrow header (e.g.
   "Status") wraps one letter per line instead of staying on one line. */
.prs-el-table :deep(.el-table__header .cell) { white-space: nowrap; word-break: normal; overflow: visible; }
.prs-el-table :deep(.el-table__body .cell) { word-break: normal; }
.prs-ledger-name { display: flex; flex-direction: column; gap: 2px; }
.prs-stack-cell { display: flex; flex-direction: column; gap: 1px; }
.prs-stack-cell--right { align-items: flex-end; }
.prs-ledger-link { display: block; font-family: inherit; font-size: inherit; font-weight: 700; color: var(--dp-on-surface); background: none; border: none; padding: 0; margin: 0; text-align: left; cursor: pointer; }
.prs-ledger-link:hover { color: var(--dp-primary); text-decoration: underline; }
.prs-ledger-pagination { display: flex; justify-content: flex-end; padding: 12px 20px; border-top: 1px solid var(--dp-outline-variant); }
.prs-ledger-total-bar { display: flex; align-items: center; gap: 16px; padding: 13px 20px; background: var(--dp-surface-container); border-top: 1px solid var(--dp-outline-variant); }
.prs-ledger-total-label { flex: 1; min-width: 0; }
.prs-ledger-total-qty { width: 100px; text-align: right; flex-shrink: 0; }
.prs-ledger-total-value { width: 110px; text-align: right; flex-shrink: 0; font-size: 1rem; font-weight: 800; color: var(--dp-primary); }

/* ── Logistics grid ───────────────────────────────────────────────────── */
.prs-logistics-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.prs-fee-list { display: flex; flex-direction: column; gap: 8px; margin-top: 8px; }
.prs-fee-row { padding: 10px 12px; border-radius: 8px; background: var(--dp-surface-container-low); }
.prs-fee-row__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.prs-fee-row__bottom { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 4px; }
.prs-fee-status { font-weight: 700 !important; }
.prs-tax-box { display: flex; flex-direction: column; gap: 10px; padding: 14px; border-radius: 10px; background: var(--dp-surface-container-low); }
.prs-tax-points { display: flex; flex-direction: column; gap: 8px; }
.prs-hs-box { margin-top: 4px; padding: 10px; border-radius: 7px; background: var(--dp-surface-container); display: flex; flex-direction: column; gap: 3px; }

@media (max-width: 1200px) {
    .prs-logistics-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 640px) {
    .prs-logistics-grid { grid-template-columns: 1fr 1fr; }
    .prs-header__actions { width: 100%; }
}
</style>
