<script setup>
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    offerId: { type: String, default: '' },
    offer: { type: Object, default: () => ({}) },
    incoterms: { type: Array, default: () => [] },
});

const offer = computed(() => props.offer ?? {});
const market = computed(() => offer.value.market ?? null);
const lot = computed(() => offer.value.lot ?? null);
const counterWorkspaceOpen = ref(false);
const page = usePage();
const toastMessage = computed(() => page.props.flash?.success ?? '');
const termSummary = computed(() => ({
    version: 'Current terms',
    quantity: formatQuantity(offer.value.quantityKg),
    price: formatMoney(offer.value.unitPrice, ' / kg'),
    total: formatMoney(offer.value.totalAmount),
    delivery: display(offer.value.incoterm || market.value?.deliveryTerms),
    payment: display(market.value?.paymentTerms),
    packaging: display(lot.value?.packagingType),
}));
const stateLabel = computed(() => ({
    open: 'Open',
    pending: 'Pending review',
    confirmed: 'Confirmed',
    processing: 'Processing',
    shipped: 'Shipped',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
}[String(offer.value.status ?? '').toLowerCase()] ?? display(offer.value.status)));
const statusType = computed(() => ({
    open: 'warning', pending: 'info', confirmed: 'success', processing: 'primary',
    shipped: 'primary', delivered: 'success', cancelled: 'danger',
}[String(offer.value.status ?? '').toLowerCase()] ?? 'info'));
const canRespond = computed(() => offer.value.status === 'open' && !offer.value.isSeller);
const counterpartyName = computed(() => offer.value.isSeller ? offer.value.buyerName : offer.value.sellerName);
const lotName = computed(() => display(lot.value?.lotName || market.value?.title || offer.value.commodity));
const lotLocation = computed(() => [lot.value?.region, lot.value?.origin || market.value?.origin]
    .filter((value, index, values) => value && values.indexOf(value) === index)
    .join(', '));
const lotIntro = computed(() => [lotLocation.value, lot.value?.yearOfHarvest ? `Harvest ${lot.value.yearOfHarvest}` : null]
    .filter(Boolean).join(' · '));
const lotVarietyAndProcess = computed(() => [lot.value?.variety || offer.value.variety, lot.value?.process || market.value?.process]
    .filter(Boolean).join(' · '));
const lotGradeAndScreen = computed(() => [lot.value?.grade || offer.value.grade, lot.value?.screen ? `Screen ${lot.value.screen}` : null]
    .filter(Boolean).join(' · '));
const timeline = computed(() => offer.value.id ? [{
    version: 'Offer submission',
    party: display(offer.value.buyerName, 'Offer creator'),
    time: display(offer.value.createdAt),
    status: stateLabel.value,
    quantity: formatQuantity(offer.value.quantityKg),
    price: formatMoney(offer.value.unitPrice, ' / kg'),
    delivery: display(offer.value.incoterm || market.value?.deliveryTerms),
    note: display(offer.value.notes, 'No additional commercial notes were recorded.'),
    current: true,
}] : []);

function display(value, fallback = 'Not recorded') {
    return value === null || value === undefined || value === '' ? fallback : value;
}

function formatAmount(value) {
    if (value === null || value === undefined || value === '') return 'Not recorded';
    return Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatQuantity(value) {
    if (value === null || value === undefined || value === '') return 'Not recorded';
    return `${Number(value).toLocaleString(undefined, { maximumFractionDigits: 2 })} kg`;
}

function formatMoney(value, suffix = '') {
    if (value === null || value === undefined || value === '') return 'Not recorded';
    return `${offer.value.currency || market.value?.currency || ''} ${formatAmount(value)}${suffix}`.trim();
}

const counterForm = useForm({
    price: offer.value.unitPrice ?? '',
    quantity: offer.value.quantityKg ?? '',
    incoterm: offer.value.incoterm || market.value?.incoterm || '',
    message: '',
});

function openCounterofferForm() {
    counterWorkspaceOpen.value = true;
}

function submitCounteroffer() {
    counterForm.post(route('exchange.offers.submit', offer.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            counterWorkspaceOpen.value = false;
            counterForm.reset('message');
        },
    });
}
</script>

<template>
    <MainLayout :title="offer.reference ? `Offer ${offer.reference} — Trade Desk` : 'Coffee Offer — Trade Desk'">
        <main class="offer-demo">
            <el-alert v-if="toastMessage" type="success" :title="toastMessage" show-icon :closable="true" @close="toastMessage = ''" />

            <header class="demo-card demo-hero">
                <div class="hero-topline">
                    <div>
                        <p class="eyebrow"><i class="bi bi-briefcase" aria-hidden="true"></i> Trade desk <span>/</span> Offers</p>
                        <div class="hero-title-row">
                            <h1>{{ display(offer.commodity, 'Coffee Offer') }}</h1>
                            <el-tag :type="statusType" effect="light">{{ stateLabel }}</el-tag>
                            <span class="version-chip">{{ termSummary.version }}</span>
                        </div>
                    </div>
                    <div class="hero-reference"><i class="bi bi-hash" aria-hidden="true"></i> {{ display(offer.reference || props.offerId) }}</div>
                </div>
                <div class="hero-meta">
                    <span><small><i class="bi bi-person" aria-hidden="true"></i> Buyer</small><strong>{{ display(offer.buyerName) }}</strong></span>
                    <span><small><i class="bi bi-shop" aria-hidden="true"></i> Seller</small><strong>{{ display(offer.sellerName) }}</strong></span>
                    <span><small><i class="bi bi-calendar3" aria-hidden="true"></i> Created</small><strong>{{ display(offer.createdAt) }}</strong></span>
                    <span><small><i class="bi bi-clock-history" aria-hidden="true"></i> Updated</small><strong>{{ display(offer.updatedAt) }}</strong></span>
                </div>
                <p class="hero-summary">Commercial offer for {{ display(offer.commodity, 'coffee') }}<span v-if="offer.origin"> from {{ offer.origin }}</span>. Review the linked lot and current terms before responding.</p>
            </header>

            <section class="demo-card demo-section" aria-labelledby="lot-heading">
                <header class="section-header">
                    <div class="section-title"><i class="bi bi-cup-hot" aria-hidden="true"></i><h2 id="lot-heading">Linked Physical Coffee Lot</h2></div>
                    <a :href="market?.id ? route('market-offers.show', market.id) : '#lot-details'" class="text-link">Lot {{ display(offer.lotCode || lot?.lotNumber, 'details') }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </header>
                <div id="lot-details" class="lot-content">
                    <div class="lot-intro">
                        <div class="lot-intro__identity">
                            <span class="lot-intro__icon"><i class="bi bi-cup-hot" aria-hidden="true"></i></span>
                            <div><h3>{{ lotName }}</h3><p>{{ display(lotIntro) }}</p></div>
                        </div>
                        <span class="plain-status"><i class="bi bi-box-seam" aria-hidden="true"></i> Physical lot</span>
                    </div>
                    <dl class="detail-grid lot-spec-grid">
                        <div><dt><i class="bi bi-flower1" aria-hidden="true"></i> Variety &amp; processing</dt><dd>{{ display(lotVarietyAndProcess) }}</dd></div>
                        <div><dt><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i> Grade &amp; screen</dt><dd>{{ display(lotGradeAndScreen) }}</dd></div>
                        <div><dt><i class="bi bi-award" aria-hidden="true"></i> Cupping score</dt><dd>{{ lot?.qualityScore == null ? 'Not recorded' : `${Number(lot.qualityScore).toFixed(2)} SCA` }}</dd></div>
                        <div><dt><i class="bi bi-boxes" aria-hidden="true"></i> Available quantity</dt><dd>{{ market?.availableQuantity == null ? 'Not recorded' : `${Number(market.availableQuantity).toLocaleString()} ${market.unit || 'kg'}` }}</dd></div>
                        <div><dt><i class="bi bi-geo-alt" aria-hidden="true"></i> Origin</dt><dd>{{ display(lot?.origin || market?.origin) }}</dd></div>
                        <div><dt><i class="bi bi-building" aria-hidden="true"></i> Supplier</dt><dd>{{ display(offer.sellerName) }}</dd></div>
                    </dl>
                </div>
            </section>

            <div class="content-grid">
                <div class="main-column">
                    <section class="demo-card demo-section commercial-terms-card" aria-labelledby="terms-heading">
                        <header class="section-header">
                            <div class="section-title"><i class="bi bi-receipt" aria-hidden="true"></i><h2 id="terms-heading">Commercial Offer Terms</h2></div>
                            <span class="version-chip">{{ termSummary.version }}</span>
                        </header>
                        <div class="section-content">
                            <dl class="detail-grid terms-grid commercial-terms-grid">
                                <div><dt><i class="bi bi-boxes" aria-hidden="true"></i> Quantity</dt><dd>{{ termSummary.quantity }}</dd></div>
                                <div><dt><i class="bi bi-currency-exchange" aria-hidden="true"></i> Unit price</dt><dd>{{ termSummary.price }}</dd></div>
                                <div class="commercial-terms-grid__total"><dt><i class="bi bi-calculator" aria-hidden="true"></i> Indicative total</dt><dd>{{ termSummary.total }}</dd></div>
                                <div><dt><i class="bi bi-truck" aria-hidden="true"></i> Delivery term</dt><dd>{{ termSummary.delivery }}</dd></div>
                                <div><dt><i class="bi bi-credit-card" aria-hidden="true"></i> Payment terms</dt><dd>{{ termSummary.payment }}</dd></div>
                                <div><dt><i class="bi bi-box-seam" aria-hidden="true"></i> Packaging</dt><dd>{{ termSummary.packaging }}</dd></div>
                            </dl>
                        </div>
                    </section>

                    <section v-if="counterWorkspaceOpen" class="demo-card demo-section" aria-labelledby="counter-heading">
                        <header class="section-header"><div class="section-title"><i class="bi bi-pencil-square" aria-hidden="true"></i><h2 id="counter-heading">Submit a Counteroffer</h2></div><el-button text @click="counterWorkspaceOpen = false">Close</el-button></header>
                        <form class="section-content counter-form" @submit.prevent="submitCounteroffer">
                            <p class="muted-copy">Adjust the proposed commercial terms for the other party to review.</p>
                            <label><span>Unit price ({{ offer.currency || market?.currency || 'currency' }}/kg)</span><el-input v-model="counterForm.price" type="number" min="0.01" step="0.01" /></label>
                            <label><span>Quantity (kg)</span><el-input v-model="counterForm.quantity" type="number" min="1" step="0.01" /></label>
                            <label><span>Delivery term</span><el-select v-model="counterForm.incoterm"><el-option v-for="term in props.incoterms" :key="term" :label="term" :value="term" /></el-select></label>
                            <label class="form-wide"><span>Message to the other party</span><el-input v-model="counterForm.message" type="textarea" :rows="3" maxlength="1000" placeholder="Explain your proposed changes" /></label>
                            <div class="form-actions"><el-button :disabled="counterForm.processing" @click="counterWorkspaceOpen = false">Cancel</el-button><el-button type="primary" native-type="submit" :loading="counterForm.processing">Submit Counteroffer</el-button></div>
                        </form>
                    </section>

                    <section class="demo-card demo-section" aria-labelledby="history-heading">
                        <header class="section-header"><div class="section-title"><i class="bi bi-chat-square-text" aria-hidden="true"></i><h2 id="history-heading">Negotiation History</h2></div><span class="muted-copy">{{ timeline.length }} {{ timeline.length === 1 ? 'record' : 'records' }}</span></header>
                        <div class="history-list">
                            <article v-for="item in timeline" :key="item.version" class="history-item" :class="{ 'is-current': item.current }">
                                <div class="history-heading"><div><strong>{{ item.version }}</strong><span>{{ item.party }}</span></div><div class="history-state"><el-tag :type="item.current ? 'success' : 'info'" effect="light" size="small">{{ item.status }}</el-tag><time>{{ item.time }}</time></div></div>
                                <dl class="detail-grid history-terms"><div><dt>Quantity</dt><dd>{{ item.quantity }}</dd></div><div><dt>Price</dt><dd>{{ item.price }}</dd></div><div><dt>Delivery</dt><dd>{{ item.delivery }}</dd></div></dl>
                                <p class="history-note">{{ item.note }}</p>
                            </article>
                        </div>
                    </section>
                </div>

                <aside class="side-column">
                    <section class="demo-card demo-section" aria-labelledby="actions-heading">
                        <header class="section-header"><div class="section-title"><i class="bi bi-arrow-left-right" aria-hidden="true"></i><h2 id="actions-heading">Offer Actions</h2></div></header>
                        <div class="section-content action-content">
                            <dl class="action-details"><div><dt>Status</dt><dd>{{ stateLabel }}</dd></div><div><dt>Counterparty</dt><dd>{{ display(counterpartyName) }}</dd></div><div><dt>Latest value</dt><dd>{{ termSummary.total }}</dd></div><div><dt>Current version</dt><dd>{{ termSummary.version }}</dd></div></dl>
                            <el-button v-if="canRespond" type="primary" class="action-button" @click="openCounterofferForm"><i class="bi bi-arrow-left-right" aria-hidden="true"></i>Submit Counteroffer</el-button>
                            <el-button v-else class="action-button" disabled><i class="bi bi-hourglass-split" aria-hidden="true"></i>Awaiting response</el-button>
                            <p class="muted-copy">A submitted counteroffer updates the proposal for the other party to review.</p>
                        </div>
                    </section>

                    <section class="demo-card demo-section" aria-labelledby="participants-heading">
                        <header class="section-header"><div class="section-title"><i class="bi bi-people" aria-hidden="true"></i><h2 id="participants-heading">Participants</h2></div></header>
                        <div class="section-content participants-list"><div><small>Buyer</small><strong>{{ display(offer.buyerName) }}</strong><span>Offer creator</span></div><div><small>Seller</small><strong>{{ display(offer.sellerName) }}</strong><span>Linked listing owner</span></div></div>
                    </section>
                </aside>
            </div>
        </main>
    </MainLayout>
</template>

<style scoped>
.offer-demo { display: flex; flex-direction: column; gap: 13px; color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.demo-card { overflow: hidden; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); }
.demo-hero { padding: 15px 16px; }
.hero-topline, .hero-title-row, .hero-meta, .section-header, .section-title, .history-heading, .history-state, .form-actions { display: flex; align-items: center; gap: 9px; }
.hero-topline, .section-header, .history-heading { justify-content: space-between; }
.hero-topline { align-items: flex-start; }
.eyebrow { margin: 0 0 4px; color: var(--dp-on-surface-variant); font-size: .8125rem; font-weight: 650; }
.eyebrow > i, .hero-reference > i, .hero-meta small > i { margin-right: 4px; color: var(--dp-primary); }
.eyebrow span { padding: 0 4px; color: var(--dp-outline); }
.hero-title-row { flex-wrap: wrap; }
.hero-title-row h1 { margin: 0; font-size: 1.75rem; line-height: 1.25; font-weight: 750; }
.hero-reference, .version-chip { padding: 4px 8px; border: 1px solid var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .8125rem; font-weight: 650; }
.hero-meta { flex-wrap: wrap; gap: 10px 22px; margin-top: 12px; }
.hero-meta span { display: flex; flex-direction: column; gap: 2px; min-width: 120px; }
.hero-meta small, .detail-grid dt, .action-details dt, .participants-list small { color: var(--dp-on-surface-variant); font-size: .8125rem; }
.hero-meta strong, .detail-grid dd, .action-details dd { color: var(--dp-on-surface); font-size: .875rem; font-weight: 650; }
.hero-summary { margin: 12px 0 0; padding-top: 10px; border-top: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface-variant); font-size: .875rem; }
.section-header { min-height: 42px; padding: 9px 13px; border-bottom: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-lowest); }
.section-header h2 { margin: 0; font-size: 1rem; line-height: 1.3; font-weight: 700; }
.section-title { min-width: 0; }
.section-title > i { color: var(--dp-primary); }
.text-link { color: var(--dp-primary); font-size: .8125rem; font-weight: 650; text-decoration: none; }
.lot-content, .section-content { padding: 12px 13px; }
.lot-intro { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 12px; border: 1px solid var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-low); }
.lot-intro__identity { display: flex; min-width: 0; align-items: center; gap: 10px; }
.lot-intro__icon { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border-radius: 8px; background: var(--dp-surface-container-lowest); color: var(--dp-primary); }
.lot-intro h3 { margin: 0; font-size: .9375rem; font-weight: 700; }
.lot-intro p, .muted-copy { margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.45; }
.plain-status { display: inline-flex; flex: 0 0 auto; align-items: center; gap: 5px; padding: 4px 8px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font-size: .8125rem; font-weight: 650; }
.lot-spec-grid dt { display: flex; align-items: center; gap: 5px; }
.lot-spec-grid dt i { color: var(--dp-primary); }
.detail-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0 16px; margin: 9px 0 0; }
.detail-grid > div { min-width: 0; padding: 8px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.detail-grid dt { margin-bottom: 3px; }
.detail-grid dd { margin: 0; overflow-wrap: anywhere; }
.content-grid { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(260px, .8fr); gap: 13px; align-items: start; }
.main-column, .side-column { display: flex; min-width: 0; flex-direction: column; gap: 13px; }
.section-content > .detail-grid { margin-top: 0; }
.commercial-terms-grid { gap: 8px; }
.commercial-terms-grid > div { padding: 10px 11px; border: 1px solid var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-low); }
.commercial-terms-grid dt { display: flex; align-items: center; gap: 6px; color: var(--dp-on-surface-variant); }
.commercial-terms-grid dt i { color: var(--dp-primary); }
.commercial-terms-grid dd { margin-top: 5px; font-weight: 700; }
.commercial-terms-grid__total dd { color: var(--dp-primary); }
.counter-form { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
.counter-form > .muted-copy, .form-wide, .form-actions { grid-column: 1 / -1; }
.counter-form label { display: flex; min-width: 0; flex-direction: column; gap: 5px; font-size: .8125rem; font-weight: 650; }
.form-actions { justify-content: flex-end; margin-top: 2px; }
.history-list { padding: 3px 13px; }
.history-item { padding: 11px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.history-item:last-child { border-bottom: 0; }
.history-item.is-current { border-left: 2px solid var(--dp-primary); padding-left: 10px; }
.history-heading { align-items: flex-start; }
.history-heading > div:first-child { display: flex; flex-direction: column; gap: 2px; }
.history-heading strong { font-size: .875rem; }
.history-heading span, .history-state time { color: var(--dp-on-surface-variant); font-size: .8125rem; }
.history-state { flex-wrap: wrap; justify-content: flex-end; }
.history-terms { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.history-note { margin: 8px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.45; }
.action-content { display: flex; flex-direction: column; gap: 10px; }
.action-details { display: flex; flex-direction: column; gap: 0; margin: 0; }
.action-details > div { display: flex; justify-content: space-between; gap: 12px; padding: 7px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.action-details dd { margin: 0; text-align: right; }
.action-button { width: 100%; margin: 0; }
.participants-list { display: flex; flex-direction: column; gap: 10px; }
.participants-list > div { display: flex; flex-direction: column; gap: 2px; }
.participants-list strong { font-size: .875rem; }
.participants-list span { color: var(--dp-on-surface-variant); font-size: .8125rem; }
@media (max-width: 900px) { .content-grid { grid-template-columns: 1fr; } .side-column { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; } }
@media (max-width: 620px) { .demo-hero { padding: 13px; } .hero-topline { flex-direction: column; align-items: flex-start; } .hero-title-row h1 { font-size: 1.5rem; } .hero-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); } .detail-grid, .history-terms, .counter-form, .side-column { grid-template-columns: 1fr; } .form-wide, .form-actions { grid-column: auto; } .section-header { align-items: flex-start; flex-wrap: wrap; } .history-heading { flex-direction: column; } .history-state { justify-content: flex-start; } }
</style>
