<script setup>
import { computed, reactive, ref } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const toastVisible = ref(false);
const toastMessage = ref('');
let toastTimer = null;

const order = reactive({
    ref: 'BO-2026-000124',
    status: 'Processing',
    createdAt: 'Oct 14, 2026 · 09:42 EAT',
    confirmedAt: 'Oct 14, 2026 · 14:15 EAT',
    completedAt: '—',
    cancelledAt: 'N/A',
    estimatedDelivery: 'Nov 12, 2026',
    actualDelivery: 'Pending',
    buyer: {
        name: 'Al Quoz Specialty Roasters LLC',
        contact: 'Tariq Al-Mansoor',
        meta: '+971 50 482 1904 · procurement@alquozroasters.ae',
        badge: 'Importer · UAE',
    },
    seller: {
        name: 'Uganda Coffee Exporters Ltd',
        contact: 'Kato Moses',
        meta: '+256 772 401 824 · exports@ugandacoffee.co.ug',
        badge: 'Exporter · Uganda',
    },
    delivery: {
        method: 'Multimodal (Road + SGR Rail + Ocean Freight)',
        address: 'Plot 42, Al Quoz Industrial Area 3, Dubai',
        country: 'United Arab Emirates',
        contact: 'Tariq Al-Mansoor (+971 50 482 1904)',
        incoterm: 'CIF Jebel Ali (Incoterms 2020)',
    },
    payment: {
        badge: '50% Deposit Paid',
        terms: '50% upon Order Confirmation, 50% against Bill of Lading',
        currency: 'USD',
        amountPaid: 41855.0,
        amountDue: 41855.0,
    },
    financials: {
        subtotal: 79440.0,
        deliveryCost: 3850.0,
        otherChargesLabel: 'Other charges (Phytosanitary & EUDR Docs)',
        otherCharges: 420.0,
        total: 83710.0,
        escrowStatus: 'Escrow Funded',
    },
    notes: {
        buyer: 'Please ensure GrainPro hermetic liners are sealed and UCDA phytosanitary certificate accompanies original B/L.',
        seller: 'Dry milling completed. Container loading scheduled at Kampala ICD on Oct 18, 2026.',
    },
});

const progressSteps = [
    { id: 'pending', label: 'Pending', detail: 'Oct 14 · 09:42 EAT', state: 'done', icon: 'check' },
    { id: 'confirmed', label: 'Confirmed', detail: 'Oct 14 · 14:15 EAT', state: 'done', icon: 'check' },
    { id: 'processing', label: 'Processing', detail: 'Milling & ICD Loading', state: 'active', icon: '' },
    { id: 'completed', label: 'Completed', detail: 'Est. Nov 12, 2026', state: 'upcoming', icon: '4' },
];

const items = ref([
    {
        lot: 'LOT-UG-AR-00412',
        description: 'Bugisu Mt. Elgon Washed Arabica AA',
        listingRef: 'MKT-2026-0891',
        quantity: 12000,
        unit: 'kg',
        unitPrice: 4.85,
        basis: 'FOB Mombasa',
        subtotal: 58200.0,
    },
    {
        lot: 'LOT-UG-RB-00482',
        description: 'Masaka Fine Robusta Screen 18',
        listingRef: 'MKT-2026-0914',
        quantity: 7200,
        unit: 'kg',
        unitPrice: 2.95,
        basis: 'FOB Mombasa',
        subtotal: 21240.0,
    },
]);

const totalQuantityKg = computed(() =>
    items.value.reduce((sum, item) => sum + item.quantity, 0),
);

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount);
}

function formatNumber(value) {
    return new Intl.NumberFormat('en-US').format(value);
}

function printOrder() {
    window.print();
}

function downloadInvoice() {
    toastMessage.value = `Commercial Invoice ${order.ref}.pdf prepared for download.`;
    toastVisible.value = true;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastVisible.value = false;
    }, 3200);
}
</script>

<template>
    <MainLayout :title="`Order Details · ${order.ref} | Bean Origin`">
        <div class="od-page dp-terminal-theme">
            <!-- 1. Page Header -->
            <header class="od-card od-header">
                <div class="od-header__main">
                    <div class="od-stack-xs">
                        <nav aria-label="Breadcrumb" class="od-breadcrumb">
                            <a href="#">Orders</a>
                            <span>/</span>
                            <strong>Order Details</strong>
                        </nav>

                        <div class="od-title-row">
                            <h1 class="od-title">Order Details</h1>
                            <span class="od-status-pill is-processing">
                                <span class="od-status-dot"></span>
                                {{ order.status }}
                            </span>
                        </div>

                        <div class="od-meta-row">
                            <span>
                                <small>Ref:</small>
                                <strong class="od-mono">{{ order.ref }}</strong>
                            </span>
                            <span class="od-muted">·</span>
                            <span>Created {{ order.createdAt }}</span>
                        </div>
                    </div>

                    <div class="od-actions no-print">
                        <button type="button" class="od-btn od-btn--secondary" @click="printOrder">
                            <span class="material-symbols-outlined">print</span>
                            <span>Print Order</span>
                        </button>
                        <button type="button" class="od-btn od-btn--primary" @click="downloadInvoice">
                            <span class="material-symbols-outlined">download</span>
                            <span>Download Invoice</span>
                        </button>
                    </div>
                </div>
            </header>

            <!-- 2. Order Progress Tracker -->
            <section class="od-card od-progress-card" aria-label="Order progress">
                <div class="od-steps">
                    <div
                        v-for="step in progressSteps"
                        :key="step.id"
                        class="od-step"
                        :class="`is-${step.state}`"
                    >
                        <div class="od-step__badge">
                            <span
                                v-if="step.state === 'done'"
                                class="material-symbols-outlined is-filled"
                                aria-hidden="true"
                            >
                                {{ step.icon }}
                            </span>
                            <span v-else-if="step.state === 'active'" class="od-step__pulse"></span>
                            <span v-else>{{ step.icon }}</span>
                        </div>
                        <div class="od-stack-2xs">
                            <span class="od-step__label">{{ step.label }}</span>
                            <span class="od-step__detail">{{ step.detail }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. Buyer & Seller Information -->
            <section class="od-grid-2">
                <article class="od-card od-party-card">
                    <div class="od-party-card__head">
                        <span class="od-micro-label">Buyer</span>
                        <span class="od-chip">{{ order.buyer.badge }}</span>
                    </div>
                    <div class="od-stack-2xs">
                        <h2 class="od-party-title">{{ order.buyer.name }}</h2>
                        <p class="od-party-contact">{{ order.buyer.contact }}</p>
                        <p class="od-muted-xs od-mono">{{ order.buyer.meta }}</p>
                    </div>
                </article>

                <article class="od-card od-party-card">
                    <div class="od-party-card__head">
                        <span class="od-micro-label">Seller</span>
                        <span class="od-chip is-primary">{{ order.seller.badge }}</span>
                    </div>
                    <div class="od-stack-2xs">
                        <h2 class="od-party-title">{{ order.seller.name }}</h2>
                        <p class="od-party-contact">{{ order.seller.contact }}</p>
                        <p class="od-muted-xs od-mono">{{ order.seller.meta }}</p>
                    </div>
                </article>
            </section>

            <!-- 4. Purchased Coffee (Order Items Table) -->
            <section class="od-card od-section">
                <div class="od-section__head">
                    <h2 class="od-section__title">Purchased Coffee</h2>
                    <span class="od-muted-xs">
                        {{ items.length }} Lots · {{ formatNumber(totalQuantityKg) }} kg Total
                    </span>
                </div>

                <div class="od-table-wrap">
                    <table class="od-table">
                        <thead>
                            <tr>
                                <th>Coffee / Lot Description</th>
                                <th>Lot Reference</th>
                                <th>Market Listing Ref</th>
                                <th class="is-right">Quantity</th>
                                <th>Unit</th>
                                <th class="is-right">Unit Price</th>
                                <th>Price Basis</th>
                                <th class="is-right">Line Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in items" :key="item.lot">
                                <td class="is-strong">{{ item.description }}</td>
                                <td class="od-mono od-primary is-semibold">{{ item.lot }}</td>
                                <td class="od-mono od-muted-text">{{ item.listingRef }}</td>
                                <td class="is-right od-mono">{{ formatNumber(item.quantity) }}</td>
                                <td class="od-muted-text">{{ item.unit }}</td>
                                <td class="is-right od-mono">{{ formatCurrency(item.unitPrice) }}</td>
                                <td class="od-muted-text">{{ item.basis }}</td>
                                <td class="is-right od-mono is-bold">{{ formatCurrency(item.subtotal) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- 5, 6, 7. Delivery, Payment & Financial Summary -->
            <section class="od-summary-grid">
                <!-- Delivery Information -->
                <article class="od-card od-info-card od-col-5">
                    <div class="od-info-card__head">
                        <span class="material-symbols-outlined od-primary">local_shipping</span>
                        <h2 class="od-section__title">Delivery Information</h2>
                    </div>
                    <dl class="od-dl">
                        <div>
                            <dt>Delivery method</dt>
                            <dd class="is-strong">{{ order.delivery.method }}</dd>
                        </div>
                        <div>
                            <dt>Delivery address</dt>
                            <dd>{{ order.delivery.address }}</dd>
                        </div>
                        <div>
                            <dt>Country</dt>
                            <dd>{{ order.delivery.country }}</dd>
                        </div>
                        <div>
                            <dt>Delivery contact</dt>
                            <dd>{{ order.delivery.contact }}</dd>
                        </div>
                        <div>
                            <dt>Incoterm</dt>
                            <dd class="od-primary is-strong">{{ order.delivery.incoterm }}</dd>
                        </div>
                        <div>
                            <dt>Expected delivery</dt>
                            <dd class="is-strong">{{ order.estimatedDelivery }}</dd>
                        </div>
                        <div>
                            <dt>Actual delivery</dt>
                            <dd class="od-muted-text">{{ order.actualDelivery }}</dd>
                        </div>
                    </dl>
                </article>

                <!-- Payment Information -->
                <article class="od-card od-info-card od-col-4">
                    <div class="od-info-card__head is-spread">
                        <div class="od-title-row">
                            <span class="material-symbols-outlined od-primary">account_balance_wallet</span>
                            <h2 class="od-section__title">Payment Information</h2>
                        </div>
                        <span class="od-chip is-primary">{{ order.payment.badge }}</span>
                    </div>
                    <dl class="od-dl">
                        <div>
                            <dt>Payment terms</dt>
                            <dd>{{ order.payment.terms }}</dd>
                        </div>
                        <div>
                            <dt>Currency</dt>
                            <dd class="is-strong">{{ order.payment.currency }}</dd>
                        </div>
                        <div class="od-dl__divider">
                            <dt>Amount paid</dt>
                            <dd class="od-mono od-primary is-bold">{{ formatCurrency(order.payment.amountPaid) }}</dd>
                        </div>
                        <div>
                            <dt>Amount due</dt>
                            <dd class="od-mono od-secondary is-bold">{{ formatCurrency(order.payment.amountDue) }}</dd>
                        </div>
                    </dl>
                </article>

                <!-- Financial Summary -->
                <aside class="od-card od-finance-card od-col-3">
                    <div class="od-stack-sm">
                        <h2 class="od-section__title">Financial Summary</h2>
                        <dl class="od-dl">
                            <div>
                                <dt>Subtotal</dt>
                                <dd class="od-mono">{{ formatCurrency(order.financials.subtotal) }}</dd>
                            </div>
                            <div>
                                <dt>Delivery cost</dt>
                                <dd class="od-mono">{{ formatCurrency(order.financials.deliveryCost) }}</dd>
                            </div>
                            <div>
                                <dt>{{ order.financials.otherChargesLabel }}</dt>
                                <dd class="od-mono">{{ formatCurrency(order.financials.otherCharges) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="od-finance-card__foot">
                        <div class="od-finance-total">
                            <span class="od-finance-total__label">Total amount</span>
                            <span class="od-finance-total__value od-mono">{{ formatCurrency(order.financials.total) }}</span>
                        </div>
                        <div class="od-finance-meta">
                            <span>Currency: <strong>{{ order.payment.currency }}</strong></span>
                            <span class="od-primary is-semibold">{{ order.financials.escrowStatus }}</span>
                        </div>
                    </div>
                </aside>
            </section>

            <!-- 8. Additional Information -->
            <section class="od-card od-info-card">
                <div class="od-info-card__head">
                    <span class="material-symbols-outlined od-primary">description</span>
                    <h2 class="od-section__title">Additional Information</h2>
                </div>

                <div class="od-grid-2">
                    <div class="od-note-box">
                        <span class="od-micro-label">Buyer Notes</span>
                        <p class="od-note-text">"{{ order.notes.buyer }}"</p>
                    </div>
                    <div class="od-note-box">
                        <span class="od-micro-label">Seller Notes</span>
                        <p class="od-note-text">"{{ order.notes.seller }}"</p>
                    </div>
                </div>

                <div class="od-dates-row">
                    <div>
                        <span class="od-muted-text">Confirmed date:</span>
                        <strong>{{ order.confirmedAt }}</strong>
                    </div>
                    <div>
                        <span class="od-muted-text">Completed date:</span>
                        <span class="od-muted-text">{{ order.completedAt }}</span>
                    </div>
                    <div>
                        <span class="od-muted-text">Cancelled date:</span>
                        <span class="od-muted-text">{{ order.cancelledAt }}</span>
                    </div>
                </div>
            </section>

            <!-- Toast Feedback -->
            <Transition name="od-toast">
                <div v-if="toastVisible" class="od-toast no-print" role="status" aria-live="polite">
                    <span class="material-symbols-outlined od-toast__icon">check_circle</span>
                    <span>{{ toastMessage }}</span>
                </div>
            </Transition>
        </div>
    </MainLayout>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap');

/* Bean Origin Institutional Terminal System Tokens */
.dp-terminal-theme {
    --dp-primary: #004532;
    --dp-primary-container: #065f46;
    --dp-primary-fixed: #a6f2d1;
    --dp-on-primary: #ffffff;
    --dp-on-primary-fixed: #002116;
    --dp-secondary: #725a42;
    --dp-secondary-container: #fedcbe;
    --dp-secondary-fixed: #fedcbe;
    --dp-on-secondary-fixed: #291806;
    --dp-tertiary: #343c51;
    --dp-tertiary-fixed: #dae2fd;
    --dp-surface: #f7f9fb;
    --dp-surface-container-lowest: #ffffff;
    --dp-surface-container-low: #f2f4f6;
    --dp-surface-container: #eceef0;
    --dp-surface-container-high: #e6e8ea;
    --dp-inverse-surface: #2d3133;
    --dp-inverse-on-surface: #eff1f3;
    --dp-on-surface: #191c1e;
    --dp-on-surface-variant: #3f4944;
    --dp-outline: #57615b;
    --dp-outline-variant: #bec9c2;

    --card-border: color-mix(in srgb, var(--dp-outline-variant) 60%, transparent);
    --radius-card: 0.75rem;
    --radius-control: 0.5rem;
    --dp-font-sans: 'Manrope', sans-serif;
    --dp-font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', monospace;
}

.material-symbols-outlined {
    font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 20;
    font-size: 18px;
    line-height: 1;
}
.material-symbols-outlined.is-filled {
    font-variation-settings: 'FILL' 1, 'wght' 500, 'GRAD' 0, 'opsz' 20;
}

.od-page {
    font-family: var(--dp-font-sans);
    display: flex;
    flex-direction: column;
    gap: 16px;
    color: var(--dp-on-surface);
    font-variant-numeric: tabular-nums;
}

.od-card {
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--card-border);
    border-radius: var(--radius-card);
}

.od-header { padding: 18px 20px; }
.od-header__main {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}

.od-breadcrumb {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--dp-on-surface-variant);
}
.od-breadcrumb a { color: inherit; text-decoration: none; }
.od-breadcrumb a:hover { color: var(--dp-primary); }
.od-breadcrumb strong { color: var(--dp-on-surface); }

.od-title-row, .od-meta-row, .od-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.od-title {
    margin: 0;
    font-size: 1.65rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.15;
}
.od-meta-row {
    gap: 10px;
    font-size: 0.78rem;
    color: var(--dp-on-surface-variant);
}
.od-meta-row small { color: var(--dp-outline); }
.od-meta-row strong { color: var(--dp-on-surface); }

.od-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 700;
}
.od-status-pill.is-processing {
    background: var(--dp-secondary-fixed);
    color: var(--dp-on-secondary-fixed);
}
.od-status-dot {
    width: 6px;
    height: 6px;
    border-radius: 9999px;
    background: var(--dp-secondary);
}

.od-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 14px;
    border-radius: var(--radius-control);
    font-family: var(--dp-font-sans);
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    transition: background-color 150ms ease, transform 120ms ease;
}
.od-btn:active { transform: scale(0.97); }
.od-btn--secondary {
    background: var(--dp-surface-container-lowest);
    color: var(--dp-on-surface);
    border: 1px solid var(--dp-outline-variant);
}
.od-btn--secondary:hover { background: var(--dp-surface-container-low); }
.od-btn--primary {
    background: var(--dp-primary);
    color: var(--dp-on-primary);
    border: 1px solid var(--dp-primary);
}
.od-btn--primary:hover { background: var(--dp-primary-container); }

/* Progress Tracker */
.od-progress-card { padding: 18px 20px; }
.od-steps {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.od-step { display: flex; align-items: flex-start; gap: 12px; }
.od-step.is-upcoming { opacity: 0.58; }
.od-step__badge {
    width: 28px;
    height: 28px;
    border-radius: 9999px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 0.75rem;
    font-weight: 700;
    background: var(--dp-surface-container-high);
    color: var(--dp-on-surface-variant);
}
.od-step.is-done .od-step__badge {
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
}
.od-step.is-active .od-step__badge {
    background: var(--dp-secondary-fixed);
    color: var(--dp-on-secondary-fixed);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--dp-secondary) 22%, transparent);
}
.od-step__pulse {
    width: 8px;
    height: 8px;
    border-radius: 9999px;
    background: var(--dp-secondary);
}
.od-step__label { font-size: 0.8rem; font-weight: 700; color: var(--dp-on-surface); }
.od-step.is-active .od-step__label { color: var(--dp-secondary); }
.od-step__detail { font-size: 0.72rem; color: var(--dp-on-surface-variant); }

/* Grids & Cards */
.od-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.od-party-card { padding: 18px 20px; display: flex; flex-direction: column; gap: 10px; }
.od-party-card__head, .od-info-card__head.is-spread, .od-section__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.od-party-title { margin: 0; font-size: 1rem; font-weight: 700; }
.od-party-contact { margin: 0; font-size: 0.84rem; font-weight: 600; color: var(--dp-on-surface-variant); }

.od-micro-label {
    font-size: 0.68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--dp-outline);
}
.od-chip {
    padding: 2px 8px;
    border-radius: var(--radius-control);
    font-size: 0.7rem;
    font-weight: 700;
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface-variant);
}
.od-chip.is-primary {
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
}

/* Section & Table */
.od-section { overflow: hidden; }
.od-section__head {
    padding: 14px 20px;
    background: color-mix(in srgb, var(--dp-surface-container-low) 65%, transparent);
    border-bottom: 1px solid var(--card-border);
}
.od-section__title { margin: 0; font-size: 0.9rem; font-weight: 700; }
.od-table-wrap { overflow-x: auto; }
.od-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.82rem; min-width: 780px; }
.od-table th {
    padding: 11px 16px;
    font-size: 0.68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--dp-on-surface-variant);
    background: color-mix(in srgb, var(--dp-surface-container-low) 45%, transparent);
}
.od-table td {
    padding: 13px 16px;
    border-top: 1px solid var(--card-border);
}
.od-table tbody tr:hover { background: color-mix(in srgb, var(--dp-surface-container-low) 50%, transparent); }
.is-right { text-align: right; }
.is-strong { font-weight: 600; color: var(--dp-on-surface); }
.is-semibold { font-weight: 600; }
.is-bold { font-weight: 700; color: var(--dp-on-surface); }

/* Summary Grid */
.od-summary-grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 16px;
    align-items: stretch;
}
.od-col-5 { grid-column: span 5; }
.od-col-4 { grid-column: span 4; }
.od-col-3 { grid-column: span 3; }

.od-info-card { padding: 18px 20px; display: flex; flex-direction: column; gap: 14px; }
.od-info-card__head { display: flex; align-items: center; gap: 8px; }

.od-dl { margin: 0; display: flex; flex-direction: column; gap: 10px; font-size: 0.78rem; }
.od-dl div { display: flex; justify-content: space-between; gap: 14px; }
.od-dl dt { color: var(--dp-on-surface-variant); }
.od-dl dd { margin: 0; text-align: right; color: var(--dp-on-surface); }
.od-dl__divider { padding-top: 8px; border-top: 1px solid var(--card-border); }

.od-finance-card {
    background: var(--dp-surface-container-low);
    padding: 18px 20px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 16px;
}
.od-finance-card__foot {
    padding-top: 12px;
    border-top: 1px solid var(--dp-outline-variant);
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.od-finance-total { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
.od-finance-total__label { font-size: 0.8rem; font-weight: 700; }
.od-finance-total__value { font-size: 1.35rem; font-weight: 800; color: var(--dp-primary); }
.od-finance-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.72rem;
    color: var(--dp-on-surface-variant);
}

/* Additional Info */
.od-note-box {
    background: color-mix(in srgb, var(--dp-surface-container-low) 70%, transparent);
    border-radius: var(--radius-control);
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.od-note-text { margin: 0; font-size: 0.8rem; line-height: 1.5; color: var(--dp-on-surface); }
.od-dates-row {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    padding-top: 6px;
    font-size: 0.78rem;
}
.od-dates-row > div { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }

/* Helpers */
.od-stack-xs { display: flex; flex-direction: column; gap: 6px; }
.od-stack-sm { display: flex; flex-direction: column; gap: 10px; }
.od-stack-2xs { display: flex; flex-direction: column; gap: 2px; }
.od-mono { font-family: var(--dp-font-mono); font-variant-numeric: tabular-nums; }
.od-primary { color: var(--dp-primary); }
.od-secondary { color: var(--dp-secondary); }
.od-muted { color: var(--dp-outline); }
.od-muted-text { color: var(--dp-on-surface-variant); }
.od-muted-xs { margin: 0; font-size: 0.74rem; color: var(--dp-on-surface-variant); }

/* Toast */
.od-toast {
    position: fixed;
    right: 20px;
    bottom: 20px;
    z-index: 60;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    border-radius: var(--radius-card);
    background: var(--dp-inverse-surface);
    color: var(--dp-inverse-on-surface);
    font-size: 0.8rem;
    font-weight: 600;
    box-shadow: 0 10px 25px rgba(25, 28, 30, 0.18);
}
.od-toast__icon { color: var(--dp-primary-fixed); }
.od-toast-enter-active, .od-toast-leave-active { transition: opacity 180ms ease, transform 180ms ease; }
.od-toast-enter-from, .od-toast-leave-to { opacity: 0; transform: translateY(8px); }

@media (max-width: 1120px) {
    .od-col-5, .od-col-4, .od-col-3 { grid-column: span 12; }
}
@media (max-width: 768px) {
    .od-steps, .od-grid-2, .od-dates-row { grid-template-columns: 1fr; }
}
@media print {
    .no-print { display: none !important; }
    .od-page { gap: 10px; }
    .od-card { box-shadow: none; }
}
</style>
