<script setup>
import { computed, reactive, ref } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const offerState = ref('responding');
const counterWorkspaceOpen = ref(false);
const toastMessage = ref('');
const versionCounter = ref(3);
const termSummary = reactive({
    version: 'Version 3',
    quantity: '20.0 MT',
    price: 'USD 4.65 / kg',
    total: 'USD 93,000.00',
    delivery: 'FOB Mombasa',
    payment: '20% Deposit / 80% Against B/L',
    packaging: '60 kg Jute + GrainPro Liner',
});
const counterForm = reactive({ price: '4.65', quantity: '20', delivery: 'FOB Mombasa', note: '' });
const timeline = ref([
    { version: 'Version 1 · Initial offer', party: 'Uganda Coffee Exporters Ltd', time: 'Dec 19, 2026 · 09:20', status: 'Superseded', quantity: '20 MT', price: 'USD 4.80 / kg', delivery: 'FOB Mombasa', note: 'Initial offer for 20 MT Bugisu AA Screen 18+.' },
    { version: 'Version 2 · Counteroffer', party: 'Nordic Roast Collective AB', time: 'Dec 20, 2026 · 11:05', status: 'Superseded', quantity: '20 MT', price: 'USD 4.55 / kg', delivery: 'FOB Mombasa', note: 'Requested a lower price while keeping the proposed volume and delivery term.' },
    { version: 'Version 3 · Counteroffer', party: 'Uganda Coffee Exporters Ltd', time: 'Dec 21, 2026 · 14:15', status: 'Current proposal', quantity: '20 MT', price: 'USD 4.65 / kg', delivery: 'FOB Mombasa', note: 'Supplier revised the price and included GrainPro liners.', current: true },
]);

const stateLabel = computed(() => ({ responding: 'Counteroffer received', awaiting: 'Awaiting response', accepted: 'Accepted', expired: 'Expired' }[offerState.value]));
const canRespond = computed(() => offerState.value === 'responding');

function openCounterofferForm() {
    counterWorkspaceOpen.value = true;
}

function submitCounteroffer() {
    const quantity = Number(counterForm.quantity) || 20;
    const price = Number(counterForm.price) || 4.65;
    const version = ++versionCounter.value;
    timeline.value = timeline.value.map((item) => ({ ...item, current: false, status: 'Superseded' }));
    timeline.value.push({
        version: `Version ${version} · Counteroffer`,
        party: 'Nordic Roast Collective AB',
        time: 'Just now',
        status: 'Current proposal',
        quantity: `${quantity.toFixed(1)} MT`,
        price: `USD ${price.toFixed(2)} / kg`,
        delivery: counterForm.delivery,
        note: counterForm.note.trim() || 'Revised commercial proposal submitted for review.',
        current: true,
    });
    termSummary.version = `Version ${version}`;
    termSummary.quantity = `${quantity.toFixed(1)} MT`;
    termSummary.price = `USD ${price.toFixed(2)} / kg`;
    termSummary.total = `USD ${(quantity * 1000 * price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    termSummary.delivery = counterForm.delivery;
    offerState.value = 'awaiting';
    counterWorkspaceOpen.value = false;
    counterForm.note = '';
    toastMessage.value = `Version ${version} counteroffer submitted.`;
    window.setTimeout(() => { toastMessage.value = ''; }, 3200);
}
</script>

<template>
    <MainLayout title="Coffee Offer — Trade Desk">
        <main class="offer-demo">
            <el-alert v-if="toastMessage" type="success" :title="toastMessage" show-icon :closable="true" @close="toastMessage = ''" />

            <header class="demo-card demo-hero">
                <div class="hero-topline">
                    <div>
                        <p class="eyebrow">Trade desk <span>/</span> Offers</p>
                        <div class="hero-title-row">
                            <h1>Coffee Offer</h1>
                            <el-tag :type="offerState === 'accepted' ? 'success' : offerState === 'expired' ? 'danger' : offerState === 'awaiting' ? 'info' : 'warning'" effect="light">{{ stateLabel }}</el-tag>
                            <span class="version-chip">{{ termSummary.version }}</span>
                        </div>
                    </div>
                    <div class="hero-reference">OFF-2026-001</div>
                </div>
                <div class="hero-meta">
                    <span><small>Buyer</small><strong>Nordic Roast Collective AB</strong></span>
                    <span><small>Seller</small><strong>Uganda Coffee Exporters Ltd</strong></span>
                    <span><small>Created</small><strong>19 Dec 2026</strong></span>
                    <span><small>Updated</small><strong>21 Dec 2026 · 14:15</strong></span>
                </div>
                <p class="hero-summary">Commercial discussion for a physical coffee lot. Review the lot details and current proposal before responding.</p>
            </header>

            <section class="demo-card demo-section" aria-labelledby="lot-heading">
                <header class="section-header">
                    <div class="section-title"><i class="bi bi-cup-hot" aria-hidden="true"></i><h2 id="lot-heading">Linked Physical Coffee Lot</h2></div>
                    <a href="#lot-details" class="text-link">Lot LOT-UG-AR-00184 <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </header>
                <div id="lot-details" class="lot-content">
                    <div class="lot-intro">
                        <div><h3>Uganda Bugisu AA Washed Arabica</h3><p>Mt. Elgon, Mbale, Uganda · Harvest 2026/27</p></div>
                        <span class="plain-status">Physical lot</span>
                    </div>
                    <dl class="detail-grid">
                        <div><dt>Variety &amp; processing</dt><dd>SL14, SL28 · Washed</dd></div>
                        <div><dt>Grade &amp; screen</dt><dd>AA · Screen 18+</dd></div>
                        <div><dt>Cupping score</dt><dd>86.75 SCA</dd></div>
                        <div><dt>Available quantity</dt><dd>32 MT</dd></div>
                        <div><dt>Origin</dt><dd>Mbale, Uganda</dd></div>
                        <div><dt>Supplier</dt><dd>Uganda Coffee Exporters Ltd</dd></div>
                    </dl>
                </div>
            </section>

            <div class="content-grid">
                <div class="main-column">
                    <section class="demo-card demo-section" aria-labelledby="terms-heading">
                        <header class="section-header">
                            <div class="section-title"><i class="bi bi-receipt" aria-hidden="true"></i><h2 id="terms-heading">Commercial Offer Terms</h2></div>
                            <span class="version-chip">{{ termSummary.version }}</span>
                        </header>
                        <div class="section-content">
                            <dl class="detail-grid terms-grid">
                                <div><dt>Quantity</dt><dd>{{ termSummary.quantity }}</dd></div>
                                <div><dt>Unit price</dt><dd>{{ termSummary.price }}</dd></div>
                                <div><dt>Indicative total</dt><dd>{{ termSummary.total }}</dd></div>
                                <div><dt>Delivery term</dt><dd>{{ termSummary.delivery }}</dd></div>
                                <div><dt>Payment terms</dt><dd>{{ termSummary.payment }}</dd></div>
                                <div><dt>Packaging</dt><dd>{{ termSummary.packaging }}</dd></div>
                            </dl>
                        </div>
                    </section>

                    <section v-if="counterWorkspaceOpen" class="demo-card demo-section" aria-labelledby="counter-heading">
                        <header class="section-header"><div class="section-title"><i class="bi bi-pencil-square" aria-hidden="true"></i><h2 id="counter-heading">Submit a Counteroffer</h2></div><el-button text @click="counterWorkspaceOpen = false">Close</el-button></header>
                        <form class="section-content counter-form" @submit.prevent="submitCounteroffer">
                            <p class="muted-copy">Adjust the proposed commercial terms for the other party to review.</p>
                            <label><span>Unit price (USD/kg)</span><el-input v-model="counterForm.price" type="number" min="0.01" step="0.01" /></label>
                            <label><span>Quantity (MT)</span><el-input v-model="counterForm.quantity" type="number" min="0.01" step="0.1" /></label>
                            <label><span>Delivery term</span><el-select v-model="counterForm.delivery"><el-option label="FOB Mombasa" value="FOB Mombasa" /><el-option label="CIF Gothenburg" value="CIF Gothenburg" /><el-option label="FCA Kampala Dry Port" value="FCA Kampala Dry Port" /></el-select></label>
                            <label class="form-wide"><span>Message to the other party</span><el-input v-model="counterForm.note" type="textarea" :rows="3" maxlength="1000" placeholder="Explain your proposed changes" /></label>
                            <div class="form-actions"><el-button @click="counterWorkspaceOpen = false">Cancel</el-button><el-button type="primary" native-type="submit">Submit Counteroffer</el-button></div>
                        </form>
                    </section>

                    <section class="demo-card demo-section" aria-labelledby="history-heading">
                        <header class="section-header"><div class="section-title"><i class="bi bi-chat-square-text" aria-hidden="true"></i><h2 id="history-heading">Negotiation History</h2></div><span class="muted-copy">{{ timeline.length }} proposals</span></header>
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
                            <dl class="action-details"><div><dt>Status</dt><dd>{{ stateLabel }}</dd></div><div><dt>Counterparty</dt><dd>{{ offerState === 'awaiting' ? 'Uganda Coffee Exporters Ltd' : 'Nordic Roast Collective AB' }}</dd></div><div><dt>Latest value</dt><dd>{{ termSummary.total }}</dd></div><div><dt>Current version</dt><dd>{{ termSummary.version }}</dd></div></dl>
                            <el-button v-if="canRespond" type="primary" class="action-button" @click="openCounterofferForm"><i class="bi bi-arrow-left-right" aria-hidden="true"></i>Submit Counteroffer</el-button>
                            <el-button v-else class="action-button" disabled><i class="bi bi-hourglass-split" aria-hidden="true"></i>Awaiting response</el-button>
                            <p class="muted-copy">A submitted counteroffer updates the proposal for the other party to review.</p>
                        </div>
                    </section>

                    <section class="demo-card demo-section" aria-labelledby="participants-heading">
                        <header class="section-header"><div class="section-title"><i class="bi bi-people" aria-hidden="true"></i><h2 id="participants-heading">Participants</h2></div></header>
                        <div class="section-content participants-list"><div><small>Buyer</small><strong>Nordic Roast Collective AB</strong><span>Henrik Lindqvist · Gothenburg</span></div><div><small>Seller</small><strong>Uganda Coffee Exporters Ltd</strong><span>Kato Moses · Kampala</span></div></div>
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
.eyebrow { margin: 0 0 4px; color: var(--dp-on-surface-variant); font-size: .72rem; font-weight: 650; }
.eyebrow span { padding: 0 4px; color: var(--dp-outline); }
.hero-title-row { flex-wrap: wrap; }
.hero-title-row h1 { margin: 0; font-size: 1.45rem; line-height: 1.25; font-weight: 750; }
.hero-reference, .version-chip { padding: 4px 8px; border: 1px solid var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .7rem; font-weight: 650; }
.hero-meta { flex-wrap: wrap; gap: 10px 22px; margin-top: 12px; }
.hero-meta span { display: flex; flex-direction: column; gap: 2px; min-width: 120px; }
.hero-meta small, .detail-grid dt, .action-details dt, .participants-list small { color: var(--dp-on-surface-variant); font-size: .68rem; }
.hero-meta strong, .detail-grid dd, .action-details dd { color: var(--dp-on-surface); font-size: .78rem; font-weight: 650; }
.hero-summary { margin: 12px 0 0; padding-top: 10px; border-top: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface-variant); font-size: .78rem; }
.section-header { min-height: 42px; padding: 9px 13px; border-bottom: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-lowest); }
.section-header h2 { margin: 0; font-size: .9rem; line-height: 1.3; font-weight: 700; }
.section-title { min-width: 0; }
.section-title > i { color: var(--dp-primary); }
.text-link { color: var(--dp-primary); font-size: .75rem; font-weight: 650; text-decoration: none; }
.lot-content, .section-content { padding: 12px 13px; }
.lot-intro { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.lot-intro h3 { margin: 0; font-size: .88rem; font-weight: 700; }
.lot-intro p, .muted-copy { margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: .73rem; line-height: 1.45; }
.plain-status { color: var(--dp-on-surface-variant); font-size: .7rem; }
.detail-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0 16px; margin: 9px 0 0; }
.detail-grid > div { min-width: 0; padding: 8px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.detail-grid dt { margin-bottom: 3px; }
.detail-grid dd { margin: 0; overflow-wrap: anywhere; }
.content-grid { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(260px, .8fr); gap: 13px; align-items: start; }
.main-column, .side-column { display: flex; min-width: 0; flex-direction: column; gap: 13px; }
.section-content > .detail-grid { margin-top: 0; }
.counter-form { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
.counter-form > .muted-copy, .form-wide, .form-actions { grid-column: 1 / -1; }
.counter-form label { display: flex; min-width: 0; flex-direction: column; gap: 5px; font-size: .73rem; font-weight: 650; }
.form-actions { justify-content: flex-end; margin-top: 2px; }
.history-list { padding: 3px 13px; }
.history-item { padding: 11px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.history-item:last-child { border-bottom: 0; }
.history-item.is-current { border-left: 2px solid var(--dp-primary); padding-left: 10px; }
.history-heading { align-items: flex-start; }
.history-heading > div:first-child { display: flex; flex-direction: column; gap: 2px; }
.history-heading strong { font-size: .77rem; }
.history-heading span, .history-state time { color: var(--dp-on-surface-variant); font-size: .69rem; }
.history-state { flex-wrap: wrap; justify-content: flex-end; }
.history-terms { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.history-note { margin: 8px 0 0; color: var(--dp-on-surface-variant); font-size: .73rem; line-height: 1.45; }
.action-content { display: flex; flex-direction: column; gap: 10px; }
.action-details { display: flex; flex-direction: column; gap: 0; margin: 0; }
.action-details > div { display: flex; justify-content: space-between; gap: 12px; padding: 7px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.action-details dd { margin: 0; text-align: right; }
.action-button { width: 100%; margin: 0; }
.participants-list { display: flex; flex-direction: column; gap: 10px; }
.participants-list > div { display: flex; flex-direction: column; gap: 2px; }
.participants-list strong { font-size: .77rem; }
.participants-list span { color: var(--dp-on-surface-variant); font-size: .7rem; }
@media (max-width: 900px) { .content-grid { grid-template-columns: 1fr; } .side-column { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; } }
@media (max-width: 620px) { .demo-hero { padding: 13px; } .hero-topline { flex-direction: column; align-items: flex-start; } .hero-title-row h1 { font-size: 1.25rem; } .hero-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); } .detail-grid, .history-terms, .counter-form, .side-column { grid-template-columns: 1fr; } .form-wide, .form-actions { grid-column: auto; } .section-header { align-items: flex-start; flex-wrap: wrap; } .history-heading { flex-direction: column; } .history-state { justify-content: flex-start; } }
</style>
