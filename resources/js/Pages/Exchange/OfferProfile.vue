<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import axios from 'axios';
import { router, useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    offerId: { type: String, default: '' },
    offer: { type: Object, default: () => ({}) },
    incoterms: { type: Array, default: () => [] },
    conversationId: { type: [Number, String], default: null },
});

const offer = computed(() => props.offer ?? {});
const market = computed(() => offer.value.market ?? null);
const lot = computed(() => offer.value.lot ?? null);
const counterWorkspaceOpen = ref(false);
const interestProcessing = ref(false);
const interestError = ref('');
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
const canStartInterest = computed(() => Boolean(page.props.auth?.user?.can_buy_coffee)
    && !offer.value.isSeller
    && offer.value.status === 'pending'
    && market.value?.status === 'live');
const counterpartyName = computed(() => offer.value.isSeller ? offer.value.buyerName : offer.value.sellerName);
const participantCount = computed(() => [offer.value.buyerName, offer.value.sellerName]
    .filter((name) => name !== null && name !== undefined && String(name).trim() !== '').length);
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
const timeline = computed(() => Array.isArray(offer.value.negotiationHistory) ? offer.value.negotiationHistory : []);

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

function historyQuantity(item) {
    return item.quantity === null || item.quantity === undefined || item.quantity === ''
        ? 'Not recorded'
        : `${Number(item.quantity).toLocaleString(undefined, { maximumFractionDigits: 2 })} ${item.unit || 'kg'}`;
}

function historyPrice(item) {
    return item.price === null || item.price === undefined || item.price === ''
        ? 'Not recorded'
        : `${item.currency || ''} ${formatAmount(item.price)} / ${item.unit || 'kg'}`.trim();
}

function historyStatus(status) {
    return ({ pending: 'Pending review', open: 'Open', confirmed: 'Confirmed', rejected: 'Rejected', cancelled: 'Cancelled' })[String(status || '').toLowerCase()]
        || display(status);
}

function historyStatusType(status) {
    return ({ pending: 'info', accepted: 'success', confirmed: 'success', rejected: 'danger', cancelled: 'warning' })[String(status || '').toLowerCase()] || 'info';
}

function historyStatusIcon(status) {
    return ({ pending: 'bi-hourglass-split', accepted: 'bi-check-circle', confirmed: 'bi-check-circle-fill', rejected: 'bi-x-circle', cancelled: 'bi-slash-circle' })[String(status || '').toLowerCase()] || 'bi-info-circle';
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

async function expressInterest() {
    if (interestProcessing.value) return;
    const requestSequence = (Number(window.beanOriginInterestRequestSequence) || 0) + 1;
    window.beanOriginInterestRequestSequence = requestSequence;
    interestProcessing.value = true;
    interestError.value = '';
    try {
        const { data } = await axios.post(route('offers.express-interest', offer.value.id));
        window.dispatchEvent(new CustomEvent('bean-origin:open-negotiation', {
            detail: { conversationId: data.conversation.id, offerId: offer.value.id, requestSequence },
        }));
    } catch (requestError) {
        const errors = requestError.response?.data?.errors;
        interestError.value = errors ? Object.values(errors).flat()[0] : requestError.response?.data?.message || 'Your interest could not be started.';
    } finally {
        interestProcessing.value = false;
    }
}

function refreshProposalHistory(event) {
    if (Number(event.detail?.offerId) !== Number(offer.value.id)) return;

    router.reload({ only: ['offer'], preserveScroll: true, preserveState: true });
}

function openOfferConversation() {
    if (!props.conversationId) return;

    window.dispatchEvent(new CustomEvent('bean-origin:open-negotiation', {
        detail: { conversationId: props.conversationId, offerId: offer.value.id },
    }));
}

onMounted(() => {
    window.addEventListener('bean-origin:offer-proposal-submitted', refreshProposalHistory);
    openOfferConversation();
});

watch(() => [offer.value.id, props.conversationId], openOfferConversation);

onBeforeUnmount(() => {
    window.removeEventListener('bean-origin:offer-proposal-submitted', refreshProposalHistory);
});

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
                            <el-tag :type="statusType" effect="light" :class="{ 'pending-review-tag': stateLabel === 'Pending review' }">{{ stateLabel }}</el-tag>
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
                        <header class="section-header history-section-header">
                            <div class="section-title"><i class="bi bi-chat-square-text" aria-hidden="true"></i><div><h2 id="history-heading">Negotiation History</h2><p>Proposals submitted for this offer</p></div></div>
                            <span class="history-count"><i class="bi bi-files" aria-hidden="true"></i>{{ timeline.length }} {{ timeline.length === 1 ? 'proposal' : 'proposals' }}</span>
                        </header>
                        <div class="history-list">
                            <article v-for="item in timeline" :key="item.id" class="history-item">
                                <header class="history-item__header">
                                    <div class="history-item__identity"><strong><i class="bi bi-person" aria-hidden="true"></i>{{ item.participant }}</strong></div>
                                    <div class="history-item__state"><el-tag :type="historyStatusType(item.status)" effect="light" size="small" :class="{ 'pending-review-tag': item.status === 'pending' }"><i class="bi" :class="historyStatusIcon(item.status)" aria-hidden="true"></i>{{ historyStatus(item.status) }}</el-tag><time><i class="bi bi-clock" aria-hidden="true"></i>{{ display(item.submittedAt) }}</time></div>
                                </header>
                                <div class="history-primary-terms">
                                    <div><span><i class="bi bi-box-seam" aria-hidden="true"></i>Quantity offered</span><strong>{{ historyQuantity(item) }}</strong></div>
                                    <div><span><i class="bi bi-currency-exchange" aria-hidden="true"></i>Proposed price</span><strong>{{ historyPrice(item) }}</strong></div>
                                </div>
                                <dl class="history-details">
                                    <div><dt><i class="bi bi-geo-alt" aria-hidden="true"></i>Destination</dt><dd>{{ display(item.destination) }}</dd></div>
                                    <div><dt><i class="bi bi-truck" aria-hidden="true"></i>Delivery term</dt><dd>{{ display(item.delivery) }}</dd></div>
                                    <div><dt><i class="bi bi-calendar3" aria-hidden="true"></i>Preferred date</dt><dd>{{ display(item.preferredDeliveryDate) }}</dd></div>
                                </dl>
                                <p v-if="item.notes" class="history-note"><span><i class="bi bi-card-text" aria-hidden="true"></i>Additional terms</span>{{ item.notes }}</p>
                            </article>
                            <div v-if="!timeline.length" class="history-empty">
                                <span class="history-empty__icon"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
                                <div><strong>No proposals yet</strong><p>Proposals submitted for this offer will appear here with their quantity, price and delivery terms.</p></div>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="side-column">
                    <section class="demo-card demo-section" aria-labelledby="actions-heading">
                        <header class="section-header"><div class="section-title"><i class="bi bi-arrow-left-right" aria-hidden="true"></i><h2 id="actions-heading">Offer Actions</h2></div></header>
                        <div class="section-content action-content">
                            <dl class="action-details"><div><dt>Status</dt><dd>{{ stateLabel }}</dd></div><div><dt>Counterparty</dt><dd>{{ display(counterpartyName) }}</dd></div><div><dt>Latest value</dt><dd>{{ termSummary.total }}</dd></div><div><dt>Current version</dt><dd>{{ termSummary.version }}</dd></div></dl>
                            <el-button v-if="canRespond" type="primary" class="action-button" @click="openCounterofferForm"><i class="bi bi-arrow-left-right" aria-hidden="true"></i>Submit Counteroffer</el-button>
                            <p class="muted-copy">A submitted counteroffer updates the proposal for the other party to review.</p>
                            <el-button v-if="canStartInterest" type="primary" class="action-button express-interest-button" :loading="interestProcessing" @click="expressInterest"><i class="bi bi-chat-dots" aria-hidden="true"></i> Express Interest</el-button>
                            <el-alert v-if="interestError" class="interest-error" type="error" :title="interestError" :closable="true" @close="interestError = ''" />
                            <p v-if="canStartInterest" class="muted-copy">Start a private conversation with the seller. This does not reserve coffee or accept the asking price.</p>
                        </div>
                    </section>

                    <section class="demo-card demo-section" aria-labelledby="participants-heading">
                        <header class="section-header participants-header">
                            <div class="section-title"><i class="bi bi-people" aria-hidden="true"></i><h2 id="participants-heading">Participants</h2></div>
                            <span class="participants-count"><i class="bi bi-person-lines-fill" aria-hidden="true"></i>{{ participantCount }} {{ participantCount === 1 ? 'participant' : 'participants' }}</span>
                        </header>
                        <div class="section-content participants-list"><div><small>Buyer</small><strong>{{ display(offer.buyerName) }}</strong><span>Offer creator</span></div><div><small>Seller</small><strong>{{ display(offer.sellerName) }}</strong><span>Linked listing owner</span></div></div>
                    </section>
                </aside>
            </div>
        </main>
    </MainLayout>
</template>

<style scoped>
.offer-demo :deep(.pending-review-tag.el-tag) {
    --el-tag-bg-color: #111827;
    --el-tag-border-color: #111827;
    --el-tag-text-color: #fff;
    background-color: #111827;
    border-color: #111827;
    color: #fff;
}

.offer-demo { display: flex; flex-direction: column; gap: 13px; color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.demo-card { overflow: hidden; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); }
.demo-hero { padding: 15px 16px; }
.hero-topline, .hero-title-row, .hero-meta, .section-header, .section-title, .form-actions { display: flex; align-items: center; gap: 9px; }
.hero-topline, .section-header { justify-content: space-between; }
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
.history-section-header .section-title { align-items: flex-start; }
.history-section-header .section-title > i { margin-top: 2px; }
.history-section-header .section-title p { margin: 2px 0 0; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 450; }
.history-count { display: inline-flex; flex: none; align-items: center; gap: 5px; padding: 4px 8px; border: 1px solid var(--dp-outline-variant); border-radius: 999px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 650; }
.history-count i { color: var(--dp-primary); }
.history-list { display: grid; gap: 10px; padding: 12px 13px; }
.history-item { min-width: 0; padding: 12px; border: 1px solid var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-lowest); }
.history-item__header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.history-item__identity { display: flex; min-width: 0; flex-direction: column; gap: 2px; }
.history-item__identity strong, .history-item__identity span, .history-item__state time { display: inline-flex; align-items: center; gap: 5px; }
.history-item__identity strong { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .8125rem; }
.history-item__identity strong i { color: var(--dp-primary); font-size: .75rem; }
.history-item__identity span, .history-item__state time { color: var(--dp-on-surface-variant); font-size: .75rem; }
.history-item__identity span i, .history-item__state time i { color: var(--dp-primary); font-size: .6875rem; }
.history-item__state { display: flex; flex: none; flex-direction: column; align-items: flex-end; gap: 4px; }
.history-item__state :deep(.el-tag) { display: inline-flex; align-items: center; gap: 4px; }
.history-primary-terms { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-top: 11px; }
.history-primary-terms > div { display: flex; min-width: 0; flex-direction: column; gap: 3px; padding: 9px 10px; border-radius: var(--radius-control); background: var(--dp-surface-container-low); }
.history-primary-terms span, .history-details dt { display: flex; align-items: center; gap: 5px; color: var(--dp-on-surface-variant); font-size: .75rem; }
.history-primary-terms span i, .history-details dt i { color: var(--dp-primary); font-size: .6875rem; }
.history-primary-terms strong { color: var(--dp-on-surface); font-size: .9375rem; font-weight: 700; overflow-wrap: anywhere; }
.history-details { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px 12px; margin: 10px 0 0; }
.history-details > div { min-width: 0; }
.history-details dt { margin-bottom: 2px; }
.history-details dd { margin: 0; color: var(--dp-on-surface); font-size: .8125rem; font-weight: 600; overflow-wrap: anywhere; }
.history-note { display: flex; flex-direction: column; gap: 3px; margin: 10px 0 0; padding: 8px 10px; border-left: 2px solid var(--dp-outline); border-radius: 0 var(--radius-control) var(--radius-control) 0; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.45; white-space: pre-wrap; }
.history-note span { display: flex; align-items: center; gap: 5px; color: var(--dp-on-surface); font-size: .6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
.history-note span i { color: var(--dp-primary); }
.history-empty { display: flex; align-items: center; gap: 11px; padding: 14px; border: 1px dashed var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-low); }
.history-empty__icon { display: grid; width: 36px; height: 36px; flex: none; place-items: center; border-radius: 8px; background: var(--dp-surface-container-lowest); color: var(--dp-primary); }
.history-empty strong { color: var(--dp-on-surface); font-size: .875rem; }
.history-empty p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.45; }
.action-content { display: flex; flex-direction: column; gap: 10px; }
.action-details { display: flex; flex-direction: column; gap: 0; margin: 0; }
.action-details > div { display: flex; justify-content: space-between; gap: 12px; padding: 7px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.action-details dd { margin: 0; text-align: right; }
.action-button { width: 100%; margin: 0; }
.participants-list { display: flex; flex-direction: column; gap: 10px; }
.participants-header { flex-wrap: nowrap; }
.participants-header .section-title { min-width: 0; }
.participants-count { display: inline-flex; flex: none; align-items: center; gap: 5px; padding: 4px 8px; color: var(--dp-on-surface-variant); background: var(--dp-surface-container-low); border: 1px solid var(--dp-outline-variant); border-radius: 999px; font-size: .75rem; font-weight: 650; white-space: nowrap; }
.participants-count i { color: var(--dp-primary); }
.participants-list > div { display: flex; flex-direction: column; gap: 2px; }
.participants-list strong { font-size: .875rem; }
.participants-list span { color: var(--dp-on-surface-variant); font-size: .8125rem; }
@media (max-width: 900px) { .content-grid { grid-template-columns: 1fr; } .side-column { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; } }
@media (max-width: 620px) { .demo-hero { padding: 13px; } .hero-topline { flex-direction: column; align-items: flex-start; } .hero-title-row h1 { font-size: 1.5rem; } .hero-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); } .detail-grid, .history-details, .counter-form, .side-column { grid-template-columns: 1fr; } .history-primary-terms { grid-template-columns: repeat(2, minmax(0, 1fr)); } .history-item__header { flex-direction: column; } .history-item__state { flex-direction: row; flex-wrap: wrap; align-items: center; } .form-wide, .form-actions { grid-column: auto; } .section-header { align-items: flex-start; flex-wrap: wrap; } }
@media (max-width: 620px) { .participants-header { align-items: center; flex-wrap: nowrap; } .participants-header .section-title { gap: 6px; } .participants-header .section-title h2 { font-size: .9375rem; } .participants-count { padding: 3px 6px; font-size: .6875rem; } }
</style>
