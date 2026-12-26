<script setup>
import { computed, ref } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const activeStatusTab = ref('all');
const searchQuery = ref('');
const directionFilter = ref('all');
const originFilter = ref('all');
const coffeeTypeFilter = ref('all');
const statusSort = ref('active');

const activeOfferId = ref('OFF-1048');
const selectedCounterPrice = ref(4.15);

const modals = ref({
    counter: false,
    accept: false,
    create: false,
    createStep: 1,
});

const counterForm = ref({
    price: 4.15,
    qtyMt: 20,
    incoterms: 'FOB Mombasa (Kenya)',
    validity: '24 Hours',
    escrow: 'Stanbic Escrow: 30% Deposit upon trade / 70% SGS Bill of Lading',
    note: 'FOB Mombasa counter of $4.15/kg reflects certified CQI 84.5 cup score and guaranteed zero insect defect lots ready at Mombasa consolidation warehouse.',
});

const createForm = ref({
    lot: 'LOT-UG-8821 · Mukono Fine Robusta Screen 18 (120 MT Available)',
    volumeMt: 20,
    askingPrice: 4.18,
    incoterms: 'FOB Mombasa',
    scope: 'target',
});

const toastMessage = ref('');

const statusTabs = [
    { key: 'all', label: 'All Offers', count: 13 },
    { key: 'received', label: 'Received', count: 8 },
    { key: 'sent', label: 'Sent', count: 5 },
    { key: 'negotiating', label: 'Negotiating', count: 3, dot: 'secondary' },
    { key: 'accepted', label: 'Accepted', count: 12 },
    { key: 'declined', label: 'Declined', count: 4 },
    { key: 'expired', label: 'Expired', count: 2 },
];

const kpis = [
    { label: 'Offers Received', value: '8', meta: '3 require response today', icon: 'bi-inbox', tone: 'primary' },
    { label: 'Offers Sent', value: '5', meta: '2 in active counter-turn', icon: 'bi-send', tone: 'secondary' },
    { label: 'Active Negotiating', value: '3', meta: 'Avg spread $0.09/kg', icon: 'bi-handshake', tone: 'secondary' },
    { label: 'Accepted (YTD)', value: '12', meta: '100% converted to Escrow', icon: 'bi-patch-check', tone: 'primary' },
    { label: 'Pipeline Offer Value', value: '$248,500', meta: 'Volume: 58 MT (966 bags)', icon: 'bi-cash-stack', tone: 'neutral', mono: true },
];

const offers = ref([
    {
        id: 'OFF-1048',
        spec: 'Uganda Fine Robusta Screen 18',
        lot: 'LOT-UG-8821 · Screen 18+',
        origin: 'Mukono, UG',
        country: 'Uganda',
        type: 'Fine Robusta Screen 18',
        elevation: '1,200m ASL',
        qtyMt: 20,
        bags: '333 bags',
        offeredPrice: 4.05,
        currentTermPrice: 4.12,
        incoterms: 'FOB Mombasa',
        askingPrice: 4.20,
        deltaLabel: 'Δ -$0.15',
        counterparty: 'Green Coffee Traders Ltd',
        counterpartyNote: 'Tier-1 Escrow Verified',
        verified: true,
        validDate: '24 Sep 2026',
        validSub: '14h remaining',
        urgent: true,
        status: 'Negotiating (R3)',
        statusKey: 'negotiating',
        direction: 'received',
        actionType: 'review',
        round: 'Round 3 Negotiation',
        expiration: '14h 22m Expiration',
        lineage: ['Farm: Mukono Central', 'Station: COL-0124', 'Hull: BAT-0082', 'Lot: LOT-UG-8821'],
        screen18: '92.4%',
        moisture: '11.2%',
        cqi: '84.5',
        eudr: 'OK',
        settlement: 'Stanbic Escrow',
        settlementSub: '30% Dep / 70% SGS BL',
        diffPrevPrice: '$4.20',
        diffNewPrice: '$4.12/kg',
        diffPriceDelta: 'Δ -$0.08/kg (-1.9%)',
        diffPrevTotal: '$84,000',
        diffNewTotal: '$82,400',
        diffTotalDelta: 'Δ -$1,600 USD Total',
        diffSchedule: 'Identical Terms',
        diffScheduleSub: '14-day lift window preserved',
        auditHash: '0x882f...a17b (Verified)',
        escrowRef: 'STANBIC_UG_ESCROW_A49',
        nextTradeId: 'TRD-2026-0094',
        transcript: [
            {
                actor: 'Green Coffee Traders Ltd',
                role: '(Buyer)',
                time: '19 Sep, 09:15 UTC',
                headline: 'Submitted Initial Offer: 20 MT @ $4.05/kg ($81,000 USD)',
                quote: 'Seeking 20 MT container load prompt delivery Mombasa for European roaster client.',
                active: false,
            },
            {
                actor: 'Mukono Coffee Union',
                role: '(You · Seller)',
                time: '19 Sep, 10:30 UTC',
                headline: 'Counter-Offer Submitted: 20 MT @ $4.20/kg ($84,000 USD)',
                quote: 'Lot LOT-UG-8821 is screen 18 single origin with CQI 84.5 cup profile and zero defect certification.',
                active: false,
            },
            {
                actor: 'Green Coffee Traders Ltd',
                role: '(Buyer)',
                time: '19 Sep, 11:05 UTC · CURRENT ACTIVE TURN',
                headline: 'Revised Counter-Offer: 20 MT @ $4.12/kg ($82,400 USD)',
                quote: 'Split difference at $4.12/kg. Stanbic Bank letter of commitment is ready to immediately escrow upon your formal confirmation.',
                active: true,
            },
        ],
    },
    {
        id: 'OFF-1047',
        spec: 'Uganda Robusta FAQ',
        lot: 'LOT-UG-7719',
        origin: 'Masaka, UG',
        country: 'Uganda',
        type: 'Robusta FAQ',
        elevation: '1,150m ASL',
        qtyMt: 10,
        bags: '166 bags',
        offeredPrice: 3.92,
        currentTermPrice: 3.92,
        incoterms: 'FOB Mombasa',
        askingPrice: 4.00,
        deltaLabel: 'Δ -$0.08',
        counterparty: 'Bean Origin Global Trade Desk',
        counterpartyNote: 'Direct Buyer Institutional',
        verified: false,
        validDate: '25 Sep 2026',
        validSub: '38h remaining',
        urgent: false,
        status: 'Received',
        statusKey: 'received',
        direction: 'received',
        actionType: 'respond',
        round: 'Round 1 Offer',
        expiration: '38h 00m Expiration',
        lineage: ['Farm: Masaka West', 'Station: COL-0108', 'Hull: BAT-0071', 'Lot: LOT-UG-7719'],
        screen18: '86.0%',
        moisture: '11.9%',
        cqi: '81.0',
        eudr: 'OK',
        settlement: 'Stanbic Escrow',
        settlementSub: '100% LC / Escrow',
        diffPrevPrice: '$4.00',
        diffNewPrice: '$3.92/kg',
        diffPriceDelta: 'Δ -$0.08/kg (-2.0%)',
        diffPrevTotal: '$40,000',
        diffNewTotal: '$39,200',
        diffTotalDelta: 'Δ -$800 USD Total',
        diffSchedule: 'Prompt Lift',
        diffScheduleSub: '10-day Mombasa gate-in',
        auditHash: '0x419a...e301 (Verified)',
        escrowRef: 'STANBIC_UG_ESCROW_A52',
        nextTradeId: 'TRD-2026-0095',
        transcript: [
            {
                actor: 'Bean Origin Global Trade Desk',
                role: '(Buyer)',
                time: '20 Sep, 07:40 UTC · CURRENT ACTIVE TURN',
                headline: 'Submitted Initial Offer: 10 MT @ $3.92/kg ($39,200 USD)',
                quote: 'Standard commercial FAQ tranche for prompt consolidation.',
                active: true,
            },
        ],
    },
    {
        id: 'OFF-1045',
        spec: 'Brazil Santos NY2/3 Screen 17/18',
        lot: 'LOT-BR-4902',
        origin: 'Minas Gerais, BR',
        country: 'Brazil',
        type: 'Natural Drugar',
        elevation: '980m ASL',
        qtyMt: 15,
        bags: '250 bags',
        offeredPrice: 5.30,
        currentTermPrice: 5.30,
        incoterms: 'FOB Santos',
        askingPrice: 5.30,
        deltaLabel: 'Parity 100%',
        counterparty: 'Global Coffee Buyer Inc',
        counterpartyNote: 'Rotterdam Escrow A/C',
        verified: true,
        validDate: 'Executed',
        validSub: 'TRD-1092',
        urgent: false,
        status: 'Accepted',
        statusKey: 'accepted',
        direction: 'sent',
        actionType: 'trade',
        round: 'Executed Contract',
        expiration: 'Locked in Escrow',
        lineage: ['Farm: Cerrado Sul', 'Station: COL-0902', 'Hull: BAT-0311', 'Lot: LOT-BR-4902'],
        screen18: '90.5%',
        moisture: '11.4%',
        cqi: '83.5',
        eudr: 'OK',
        settlement: 'Rotterdam Escrow',
        settlementSub: 'Escrow Funded',
        diffPrevPrice: '$5.30',
        diffNewPrice: '$5.30/kg',
        diffPriceDelta: 'Δ $0.00/kg (0.0%)',
        diffPrevTotal: '$79,500',
        diffNewTotal: '$79,500',
        diffTotalDelta: 'Δ $0 USD Total',
        diffSchedule: 'Executed',
        diffScheduleSub: 'Vessel allocated',
        auditHash: '0x991c...d440 (Executed)',
        escrowRef: 'RTM_ESCROW_B18',
        nextTradeId: 'TRD-1092',
        transcript: [
            {
                actor: 'Global Coffee Buyer Inc',
                role: '(Buyer)',
                time: '15 Sep, 14:20 UTC',
                headline: 'Accepted Offer: 15 MT @ $5.30/kg ($79,500 USD)',
                quote: 'Contract minted as TRD-1092.',
                active: true,
            },
        ],
    },
    {
        id: 'OFF-1042',
        spec: 'Bugisu Arabica AA Washed',
        lot: 'LOT-UG-3112 · Grade 1',
        origin: 'Mt. Elgon, UG',
        country: 'Uganda',
        type: 'Arabica AA Washed',
        elevation: '1,850m ASL',
        qtyMt: 25,
        bags: '416 bags',
        offeredPrice: 5.12,
        currentTermPrice: 5.12,
        incoterms: 'FOB Mombasa',
        askingPrice: 5.25,
        deltaLabel: 'Δ -$0.13',
        counterparty: 'Hamburg Specialty Roasters GmbH',
        counterpartyNote: 'Direct Importer',
        verified: true,
        validDate: '23 Sep 2026',
        validSub: 'Waiting on Buyer',
        urgent: false,
        status: 'Countered (Sent)',
        statusKey: 'sent',
        direction: 'sent',
        actionType: 'history',
        round: 'Round 2 Counter',
        expiration: 'Waiting on Buyer',
        lineage: ['Farm: Mt. Elgon North', 'Station: COL-0441', 'Hull: BAT-0190', 'Lot: LOT-UG-3112'],
        screen18: '94.0%',
        moisture: '10.9%',
        cqi: '86.0',
        eudr: 'OK',
        settlement: 'Stanbic Escrow',
        settlementSub: '30% Dep / 70% BL',
        diffPrevPrice: '$5.25',
        diffNewPrice: '$5.12/kg',
        diffPriceDelta: 'Δ -$0.13/kg (-2.5%)',
        diffPrevTotal: '$131,250',
        diffNewTotal: '$128,000',
        diffTotalDelta: 'Δ -$3,250 USD Total',
        diffSchedule: '21-day lift',
        diffScheduleSub: 'Awaiting buyer sign-off',
        auditHash: '0x552e...7b11 (Pending)',
        escrowRef: 'STANBIC_UG_ESCROW_A31',
        nextTradeId: 'TRD-2026-0096',
        transcript: [
            {
                actor: 'Mukono Coffee Union',
                role: '(You · Seller)',
                time: '18 Sep, 16:05 UTC · CURRENT ACTIVE TURN',
                headline: 'Counter-Offer Sent: 25 MT @ $5.12/kg ($128,000 USD)',
                quote: 'Washed Bugisu AA lots include full EUDR polygon pack.',
                active: true,
            },
        ],
    },
    {
        id: 'OFF-1039',
        spec: 'Rwenzori Natural Drugar',
        lot: 'LOT-UG-6501',
        origin: 'Kasese, UG',
        country: 'Uganda',
        type: 'Natural Drugar',
        elevation: '1,400m ASL',
        qtyMt: 12,
        bags: '200 bags',
        offeredPrice: 4.55,
        currentTermPrice: 4.55,
        incoterms: 'FOB Mombasa',
        askingPrice: 4.80,
        deltaLabel: 'Δ -$0.25',
        counterparty: 'Jebel Ali Importers FZCO',
        counterpartyNote: 'Dubai UAE',
        verified: false,
        validDate: 'Expired',
        validSub: '18 Sep 2026',
        urgent: false,
        status: 'Expired',
        statusKey: 'expired',
        direction: 'received',
        actionType: 'relist',
        round: 'Expired Round 1',
        expiration: 'Closed 18 Sep',
        lineage: ['Farm: Kasese Ridge', 'Station: COL-0212', 'Hull: BAT-0104', 'Lot: LOT-UG-6501'],
        screen18: '85.2%',
        moisture: '11.6%',
        cqi: '82.0',
        eudr: 'OK',
        settlement: 'Escrow Expired',
        settlementSub: 'Re-list required',
        diffPrevPrice: '$4.80',
        diffNewPrice: '$4.55/kg',
        diffPriceDelta: 'Δ -$0.25/kg (-5.2%)',
        diffPrevTotal: '$57,600',
        diffNewTotal: '$54,600',
        diffTotalDelta: 'Δ -$3,000 USD Total',
        diffSchedule: 'Expired',
        diffScheduleSub: 'Window elapsed',
        auditHash: '0x110d...88c2 (Archived)',
        escrowRef: 'N/A',
        nextTradeId: 'TRD-2026-0097',
        transcript: [
            {
                actor: 'Jebel Ali Importers FZCO',
                role: '(Buyer)',
                time: '18 Sep, 00:00 UTC',
                headline: 'Offer Expired Without Counter-Signature',
                quote: 'Quote window closed prior to escrow lock.',
                active: true,
            },
        ],
    },
]);

const lifecycleSteps = [
    { step: '1. Draft', state: 'done' },
    { step: '2. Submitted', state: 'done' },
    { step: '3. Received', state: 'done' },
    { step: '4. Countered', state: 'done' },
    { step: '5. Negotiating (Active)', state: 'active' },
    { step: '6. Accepted', state: 'upcoming' },
    { step: '7. Trade Created', state: 'upcoming' },
    { step: '8. Escrow Funded', state: 'upcoming' },
    { step: '9. Delivery', state: 'upcoming' },
];

const filteredOffers = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    const list = offers.value.filter((offer) => {
        if (activeStatusTab.value !== 'all') {
            if (activeStatusTab.value === 'received' && offer.direction !== 'received') return false;
            if (activeStatusTab.value === 'sent' && offer.direction !== 'sent') return false;
            if (activeStatusTab.value === 'negotiating' && offer.statusKey !== 'negotiating') return false;
            if (activeStatusTab.value === 'accepted' && offer.statusKey !== 'accepted') return false;
            if (activeStatusTab.value === 'declined' && offer.statusKey !== 'declined') return false;
            if (activeStatusTab.value === 'expired' && offer.statusKey !== 'expired') return false;
        }
        if (directionFilter.value !== 'all' && offer.direction !== directionFilter.value) return false;
        if (originFilter.value !== 'all' && offer.country !== originFilter.value) return false;
        if (coffeeTypeFilter.value !== 'all' && offer.type !== coffeeTypeFilter.value) return false;
        if (!q) return true;
        return [offer.id, offer.spec, offer.lot, offer.counterparty, offer.origin].join(' ').toLowerCase().includes(q);
    });

    if (statusSort.value === 'active') {
        const rank = { negotiating: 0, received: 1, sent: 2, accepted: 3, declined: 4, expired: 5 };
        return [...list].sort((a, b) => (rank[a.statusKey] ?? 9) - (rank[b.statusKey] ?? 9));
    }
    return list.filter((o) => o.statusKey === statusSort.value);
});

const activeOffer = computed(() => offers.value.find((o) => o.id === activeOfferId.value) ?? offers.value[0]);

const activeOfferTotalUsd = computed(() => (activeOffer.value.qtyMt * 1000 * activeOffer.value.currentTermPrice).toLocaleString('en-US', { maximumFractionDigits: 0 }));
const counterTotalUsd = computed(() => (Number(counterForm.value.price || 0) * Number(counterForm.value.qtyMt || 0) * 1000).toLocaleString('en-US', { maximumFractionDigits: 0 }));

function clearFilters() {
    searchQuery.value = '';
    activeStatusTab.value = 'all';
    directionFilter.value = 'all';
    originFilter.value = 'all';
    coffeeTypeFilter.value = 'all';
    statusSort.value = 'active';
}

function focusOffer(offer) {
    activeOfferId.value = offer.id;
    counterForm.value.qtyMt = offer.qtyMt;
    counterForm.value.price = Number((offer.currentTermPrice + 0.03).toFixed(2));
    document.getElementById('workspaceSection')?.scrollIntoView({ behavior: 'smooth' });
}

function openCounterModal(price = null) {
    counterForm.value.qtyMt = activeOffer.value.qtyMt;
    counterForm.value.price = price ?? Number((activeOffer.value.currentTermPrice + 0.03).toFixed(2));
    selectedCounterPrice.value = counterForm.value.price;
    modals.value.counter = true;
}

function submitCounter() {
    const target = offers.value.find((o) => o.id === activeOfferId.value);
    if (target) {
        target.currentTermPrice = Number(counterForm.value.price);
        target.status = 'Countered (Sent)';
        target.statusKey = 'sent';
        target.transcript.push({
            actor: 'Mukono Coffee Union',
            role: '(You · Seller)',
            time: 'Just now · COUNTER TRANSMITTED',
            headline: `Counter-Offer Submitted: ${counterForm.value.qtyMt} MT @ $${Number(counterForm.value.price).toFixed(2)}/kg ($${counterTotalUsd.value} USD)`,
            quote: counterForm.value.note,
            active: true,
        });
    }
    modals.value.counter = false;
    notify(`Counter-offer transmitted for ${activeOfferId.value}. Audit block signed.`);
}

function executeAcceptance() {
    const target = offers.value.find((o) => o.id === activeOfferId.value);
    if (target) {
        target.status = 'Accepted';
        target.statusKey = 'accepted';
        target.validDate = 'Executed';
        target.validSub = target.nextTradeId;
    }
    modals.value.accept = false;
    notify(`Offer ${activeOfferId.value} accepted. Trade ${target?.nextTradeId ?? 'TRD-2026-0094'} minted with Stanbic Escrow.`);
}

function publishOffer() {
    const id = `OFF-${Math.floor(1050 + Math.random() * 80)}`;
    offers.value.unshift({
        id,
        spec: createForm.value.lot.split('·')[1]?.trim() || 'Uganda Fine Robusta Screen 18',
        lot: createForm.value.lot.split('·')[0].trim(),
        origin: 'Mukono, UG',
        country: 'Uganda',
        type: 'Fine Robusta Screen 18',
        elevation: '1,200m ASL',
        qtyMt: Number(createForm.value.volumeMt),
        bags: `${Math.round(Number(createForm.value.volumeMt) * 16.65)} bags`,
        offeredPrice: Number(createForm.value.askingPrice),
        currentTermPrice: Number(createForm.value.askingPrice),
        incoterms: createForm.value.incoterms,
        askingPrice: Number(createForm.value.askingPrice),
        deltaLabel: 'Parity 100%',
        counterparty: createForm.value.scope === 'public' ? 'Public Exchange Floor' : 'Green Coffee Traders Ltd',
        counterpartyNote: 'Published Offer',
        verified: true,
        validDate: '27 Sep 2026',
        validSub: '48h remaining',
        urgent: false,
        status: 'Countered (Sent)',
        statusKey: 'sent',
        direction: 'sent',
        actionType: 'history',
        round: 'Round 1 Published',
        expiration: '48h 00m Expiration',
        lineage: ['Farm: Mukono Central', 'Station: COL-0124', 'Hull: BAT-0082', 'Lot: LOT-UG-8821'],
        screen18: '92.4%',
        moisture: '11.2%',
        cqi: '84.5',
        eudr: 'OK',
        settlement: 'Stanbic Escrow',
        settlementSub: '30% Dep / 70% SGS BL',
        diffPrevPrice: `$${Number(createForm.value.askingPrice).toFixed(2)}`,
        diffNewPrice: `$${Number(createForm.value.askingPrice).toFixed(2)}/kg`,
        diffPriceDelta: 'Δ $0.00/kg',
        diffPrevTotal: `$${(Number(createForm.value.volumeMt) * Number(createForm.value.askingPrice) * 1000).toLocaleString()}`,
        diffNewTotal: `$${(Number(createForm.value.volumeMt) * Number(createForm.value.askingPrice) * 1000).toLocaleString()}`,
        diffTotalDelta: 'Initial Broadcast',
        diffSchedule: '14-day lift',
        diffScheduleSub: 'Standard FOB',
        auditHash: '0x714b...90c2 (Signed)',
        escrowRef: 'STANBIC_UG_ESCROW_NEW',
        nextTradeId: 'TRD-2026-0098',
        transcript: [
            {
                actor: 'Mukono Coffee Union',
                role: '(You · Seller)',
                time: 'Just now · PUBLISHED',
                headline: `Offer Published: ${createForm.value.volumeMt} MT @ $${Number(createForm.value.askingPrice).toFixed(2)}/kg`,
                quote: 'Broadcasted on Bean Origin pre-trade liquidity desk.',
                active: true,
            },
        ],
    });
    activeOfferId.value = id;
    modals.value.create = false;
    modals.value.createStep = 1;
    notify(`Offer ${id} published and opened for negotiation.`);
}

function declineActiveOffer() {
    const target = offers.value.find((o) => o.id === activeOfferId.value);
    if (target) {
        target.status = 'Declined';
        target.statusKey = 'declined';
    }
    notify(`Offer ${activeOfferId.value} declined and archived.`);
}

function notify(msg) {
    toastMessage.value = msg;
    setTimeout(() => {
        if (toastMessage.value === msg) toastMessage.value = '';
    }, 3600);
}

function statusTagType(statusKey) {
    if (statusKey === 'negotiating') return 'warning';
    if (statusKey === 'received') return 'success';
    if (statusKey === 'accepted') return 'success';
    if (statusKey === 'sent') return 'info';
    return 'info';
}
</script>

<template>
    <MainLayout title="Offers">
        <div class="ofr-page">
            <el-alert
                v-if="toastMessage"
                type="success"
                :title="toastMessage"
                show-icon
                closable
                @close="toastMessage = ''"
            />

            <header class="ofr-hero">
                <div class="ofr-hero__top">
                    <div>
                        <div class="ofr-badges">
                            <span class="ofr-live-pill">
                                <span class="ofr-live-dot"></span> Pre-Trade Liquidity Desk
                            </span>
                            <span class="ofr-mono-xs">EXCH-TERM // PROD-V4.2</span>
                        </div>
                        <h1 class="ofr-title">Offers</h1>
                        <p class="ofr-subtitle">
                            Negotiate physical green coffee spot prices, Incoterms, and Stanbic institutional escrow terms prior to legally binding trade execution.
                        </p>
                    </div>
                    <div class="ofr-actions">
                        <el-button class="ofr-btn" @click="document.getElementById('aiAdvisorPanel')?.scrollIntoView({ behavior: 'smooth' })">
                            <i class="bi bi-stars ofr-text-primary" aria-hidden="true"></i>
                            <span>Ask Bean Origin AI</span>
                        </el-button>
                        <el-button class="ofr-btn">
                            <i class="bi bi-graph-up" aria-hidden="true"></i>
                            <span>View Exchange</span>
                        </el-button>
                        <el-button type="primary" class="ofr-btn ofr-btn--primary" @click="modals.create = true">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                            <span>Create Offer</span>
                        </el-button>
                    </div>
                </div>

                <div class="ofr-status-bar">
                    <div class="ofr-tabs" role="tablist">
                        <button
                            v-for="tab in statusTabs"
                            :key="tab.key"
                            type="button"
                            class="ofr-tab"
                            :class="{ 'is-active': activeStatusTab === tab.key }"
                            @click="activeStatusTab = tab.key"
                        >
                            <span v-if="tab.dot === 'secondary'" class="ofr-dot is-secondary"></span>
                            <span>{{ tab.label }}</span>
                            <span class="ofr-tab__count">{{ tab.count }}</span>
                        </button>
                    </div>
                    <span class="ofr-mono-xs ofr-sync">
                        <i class="bi bi-arrow-repeat ofr-text-primary" aria-hidden="true"></i>
                        Automated clearing window: 24h
                    </span>
                </div>
            </header>

            <section class="ofr-kpis" aria-label="Offers summary">
                <article v-for="kpi in kpis" :key="kpi.label" class="ofr-kpi">
                    <div class="ofr-kpi__head">
                        <span>{{ kpi.label }}</span>
                        <i class="bi" :class="[kpi.icon, `ofr-text-${kpi.tone}`]" aria-hidden="true"></i>
                    </div>
                    <strong class="ofr-kpi__val" :class="{ 'ofr-mono': kpi.mono }">{{ kpi.value }}</strong>
                    <small :class="`ofr-text-${kpi.tone}`">{{ kpi.meta }}</small>
                </article>
            </section>

            <section class="ofr-card ofr-records">
                <div class="ofr-filters">
                    <el-input
                        v-model="searchQuery"
                        clearable
                        class="ofr-search"
                        placeholder="Search by Offer ID, Coffee, Lot, Counterparty..."
                    >
                        <template #prefix><i class="bi bi-search" aria-hidden="true"></i></template>
                    </el-input>

                    <div class="ofr-filter-group">
                        <div class="ofr-seg">
                            <button type="button" :class="{ 'is-active': directionFilter === 'all' }" @click="directionFilter = 'all'">All</button>
                            <button type="button" :class="{ 'is-active': directionFilter === 'received' }" @click="directionFilter = 'received'">Buy Offers</button>
                            <button type="button" :class="{ 'is-active': directionFilter === 'sent' }" @click="directionFilter = 'sent'">Sell Offers</button>
                        </div>
                        <el-select v-model="originFilter" class="ofr-select" size="small">
                            <el-option label="Origin: All" value="all" />
                            <el-option label="Uganda" value="Uganda" />
                            <el-option label="Brazil" value="Brazil" />
                        </el-select>
                        <el-select v-model="coffeeTypeFilter" class="ofr-select" size="small">
                            <el-option label="Coffee Type: All" value="all" />
                            <el-option label="Fine Robusta Screen 18" value="Fine Robusta Screen 18" />
                            <el-option label="Robusta FAQ" value="Robusta FAQ" />
                            <el-option label="Arabica AA Washed" value="Arabica AA Washed" />
                            <el-option label="Natural Drugar" value="Natural Drugar" />
                        </el-select>
                        <el-select v-model="statusSort" class="ofr-select" size="small">
                            <el-option label="Status: Active First" value="active" />
                            <el-option label="Negotiating" value="negotiating" />
                            <el-option label="Received" value="received" />
                            <el-option label="Accepted" value="accepted" />
                            <el-option label="Expired" value="expired" />
                        </el-select>
                        <el-button size="small" title="Clear Filters" @click="clearFilters">
                            <i class="bi bi-funnel-fill" aria-hidden="true"></i>
                        </el-button>
                    </div>
                </div>

                <div class="ofr-table-frame">
                    <el-table :data="filteredOffers" row-key="id" stripe class="ofr-el-table">
                        <el-table-column label="Offer ID" min-width="115">
                            <template #default="{ row }">
                                <button type="button" class="ofr-id-btn" @click="focusOffer(row)">
                                    <span v-if="row.id === activeOfferId" class="ofr-dot is-secondary"></span>
                                    <strong class="ofr-mono" :class="{ 'ofr-text-primary': row.id === activeOfferId }">{{ row.id }}</strong>
                                </button>
                            </template>
                        </el-table-column>
                        <el-table-column label="Coffee Specification & Lot" min-width="210">
                            <template #default="{ row }">
                                <strong>{{ row.spec }}</strong>
                                <small class="ofr-sub ofr-mono">ref {{ row.lot }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Origin / Elev." min-width="125">
                            <template #default="{ row }">
                                <span>{{ row.origin }}</span>
                                <small class="ofr-sub ofr-mono">{{ row.elevation }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Quantity" min-width="95" align="right">
                            <template #default="{ row }">
                                <strong class="ofr-mono">{{ row.qtyMt }} MT</strong>
                                <small class="ofr-sub">{{ row.bags }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Offered Price" min-width="120" align="right">
                            <template #default="{ row }">
                                <strong class="ofr-mono" :class="{ 'ofr-text-primary': row.id === activeOfferId }">
                                    ${{ row.offeredPrice.toFixed(2) }}<small>/kg</small>
                                </strong>
                                <small class="ofr-sub">{{ row.incoterms }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Original Asking" min-width="115" align="right">
                            <template #default="{ row }">
                                <span class="ofr-mono">${{ row.askingPrice.toFixed(2) }}/kg</span>
                                <small class="ofr-sub ofr-mono ofr-text-secondary">{{ row.deltaLabel }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Counterparty" min-width="195">
                            <template #default="{ row }">
                                <strong>{{ row.counterparty }}</strong>
                                <small class="ofr-sub" :class="{ 'ofr-text-primary': row.verified }">
                                    <i v-if="row.verified" class="bi bi-patch-check-fill" aria-hidden="true"></i>
                                    {{ row.counterpartyNote }}
                                </small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Valid Until" min-width="125">
                            <template #default="{ row }">
                                <span class="ofr-mono">{{ row.validDate }}</span>
                                <small class="ofr-sub ofr-mono" :class="{ 'ofr-text-secondary': row.urgent }">{{ row.validSub }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Status" min-width="135" align="center">
                            <template #default="{ row }">
                                <el-tag :type="statusTagType(row.statusKey)" size="small" effect="plain" round>{{ row.status }}</el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column label="Action" width="150" align="right" fixed="right">
                            <template #default="{ row }">
                                <el-button v-if="row.actionType === 'review'" type="primary" size="small" @click="focusOffer(row)">
                                    Review &amp; Counter
                                </el-button>
                                <el-button v-else-if="row.actionType === 'respond'" size="small" @click="focusOffer(row); openCounterModal()">
                                    Respond
                                </el-button>
                                <el-button v-else size="small" @click="focusOffer(row)">
                                    {{ row.actionType === 'trade' ? 'View Trade' : row.actionType === 'relist' ? 'Re-list' : 'View History' }}
                                </el-button>
                            </template>
                        </el-table-column>
                    </el-table>
                </div>

                <div class="ofr-foot">
                    <span>Showing {{ filteredOffers.length }} of {{ offers.length }} active physical contracts</span>
                    <div class="ofr-pages">
                        <span class="is-active">1</span>
                        <span>2</span>
                        <span>3</span>
                    </div>
                </div>
            </section>

            <section id="workspaceSection" class="ofr-workspace">
                <div class="ofr-workspace__head">
                    <div>
                        <span class="ofr-eyebrow">Focused Negotiation Chamber</span>
                        <h2>Offer Dossier: {{ activeOffer.id }}</h2>
                    </div>
                    <div class="ofr-actions">
                        <el-tag type="warning" effect="plain" round>{{ activeOffer.round }}</el-tag>
                        <span class="ofr-chip"><i class="bi bi-clock" aria-hidden="true"></i> {{ activeOffer.expiration }}</span>
                    </div>
                </div>

                <div class="ofr-grid-12">
                    <div class="ofr-col-7 ofr-stack-lg">
                        <article class="ofr-card">
                            <div>
                                <div class="ofr-eyebrow">Immutable Supply Lineage</div>
                                <div class="ofr-lineage">
                                    <template v-for="(node, idx) in activeOffer.lineage" :key="node">
                                        <span class="ofr-node" :class="{ 'is-lot': idx === activeOffer.lineage.length - 1 }">{{ node }}</span>
                                        <i v-if="idx < activeOffer.lineage.length - 1" class="bi bi-arrow-right ofr-muted" aria-hidden="true"></i>
                                    </template>
                                </div>
                            </div>

                            <div class="ofr-spec-banner">
                                <div>
                                    <span class="ofr-eyebrow">Coffee Spec &amp; Quality</span>
                                    <h3>{{ activeOffer.spec }}</h3>
                                    <small class="ofr-muted">Origin: {{ activeOffer.origin }} · Altitude {{ activeOffer.elevation }}</small>
                                </div>
                                <div class="ofr-spec-metrics">
                                    <div><small>Screen 18</small><strong>{{ activeOffer.screen18 }}</strong></div>
                                    <div><small>Moisture</small><strong>{{ activeOffer.moisture }}</strong></div>
                                    <div><small>CQI Score</small><strong class="ofr-text-primary">{{ activeOffer.cqi }}</strong></div>
                                    <div><small>EUDR</small><strong class="ofr-text-primary">{{ activeOffer.eudr }}</strong></div>
                                </div>
                            </div>

                            <div>
                                <div class="ofr-eyebrow">Proposed Commercial Terms (Current Offer)</div>
                                <div class="ofr-terms-grid">
                                    <div class="ofr-panel">
                                        <small>Quantity</small>
                                        <strong class="ofr-mono">{{ activeOffer.qtyMt }} MT</strong>
                                        <span>{{ (activeOffer.qtyMt * 1000).toLocaleString() }} kg / {{ activeOffer.bags }}</span>
                                    </div>
                                    <div class="ofr-panel is-accent">
                                        <small class="ofr-text-primary">Unit Price</small>
                                        <strong class="ofr-mono ofr-text-primary">${{ activeOffer.currentTermPrice.toFixed(2) }}/kg</strong>
                                        <span class="ofr-text-primary">Total: ${{ activeOfferTotalUsd }}</span>
                                    </div>
                                    <div class="ofr-panel">
                                        <small>Incoterms</small>
                                        <strong>{{ activeOffer.incoterms.split(' ')[0] }}</strong>
                                        <span>{{ activeOffer.incoterms }}</span>
                                    </div>
                                    <div class="ofr-panel">
                                        <small>Settlement</small>
                                        <strong>{{ activeOffer.settlement }}</strong>
                                        <span>{{ activeOffer.settlementSub }}</span>
                                    </div>
                                </div>
                            </div>
                        </article>

                        <article class="ofr-panel ofr-diff">
                            <div class="ofr-row-between">
                                <span class="ofr-eyebrow">Term Comparison: Previous Counter vs Current Revision</span>
                                <span class="ofr-chip">DIFF VIEW</span>
                            </div>
                            <div class="ofr-diff-grid">
                                <div class="ofr-diff-box">
                                    <small>Unit Price Delta</small>
                                    <div class="ofr-mono">
                                        <del>{{ activeOffer.diffPrevPrice }}</del>
                                        <strong>{{ activeOffer.diffNewPrice }}</strong>
                                    </div>
                                    <span class="ofr-text-secondary ofr-mono-xs">{{ activeOffer.diffPriceDelta }}</span>
                                </div>
                                <div class="ofr-diff-box">
                                    <small>Total Gross Value</small>
                                    <div class="ofr-mono">
                                        <del>{{ activeOffer.diffPrevTotal }}</del>
                                        <strong>{{ activeOffer.diffNewTotal }}</strong>
                                    </div>
                                    <span class="ofr-text-secondary ofr-mono-xs">{{ activeOffer.diffTotalDelta }}</span>
                                </div>
                                <div class="ofr-diff-box">
                                    <small>Payment &amp; Lift Schedule</small>
                                    <strong>{{ activeOffer.diffSchedule }}</strong>
                                    <span class="ofr-text-primary">{{ activeOffer.diffScheduleSub }}</span>
                                </div>
                            </div>
                        </article>

                        <article class="ofr-card">
                            <div class="ofr-row-between">
                                <h3 class="ofr-card-title">Negotiation Transcript &amp; Audit Trail</h3>
                                <span class="ofr-mono-xs">{{ activeOffer.transcript.length }} Iterations</span>
                            </div>
                            <div class="ofr-timeline">
                                <div v-for="entry in activeOffer.transcript" :key="entry.time" class="ofr-step">
                                    <span class="ofr-step__dot" :class="{ 'is-active': entry.active }"></span>
                                    <div class="ofr-row-between">
                                        <strong>{{ entry.actor }} <span class="ofr-muted">{{ entry.role }}</span></strong>
                                        <span class="ofr-mono-xs" :class="{ 'ofr-text-primary': entry.active }">{{ entry.time }}</span>
                                    </div>
                                    <div class="ofr-step__body" :class="{ 'is-active': entry.active }">
                                        <p class="ofr-mono">{{ entry.headline }}</p>
                                        <small>{{ entry.quote }}</small>
                                    </div>
                                </div>
                            </div>
                        </article>

                        <div class="ofr-card ofr-action-bar">
                            <div class="ofr-actions">
                                <el-button type="primary" class="ofr-btn ofr-btn--primary" @click="modals.accept = true">
                                    <i class="bi bi-check-circle" aria-hidden="true"></i>
                                    <span>Accept Offer (${{ activeOfferTotalUsd }})</span>
                                </el-button>
                                <el-button class="ofr-btn ofr-btn--warm" @click="openCounterModal()">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                    <span>Make Counter-Offer</span>
                                </el-button>
                            </div>
                            <div class="ofr-actions">
                                <el-button class="ofr-btn" @click="declineActiveOffer">Decline Offer</el-button>
                                <el-button class="ofr-btn" @click="notify('Encrypted counterparty messaging corridor opened.')">
                                    <i class="bi bi-chat-dots" aria-hidden="true"></i>
                                    <span>Message Counterparty</span>
                                </el-button>
                            </div>
                        </div>
                    </div>

                    <div class="ofr-col-5 ofr-stack-lg">
                        <article id="aiAdvisorPanel" class="ofr-card">
                            <div class="ofr-row-between">
                                <div class="ofr-ai-head">
                                    <span class="ofr-ai-icon"><i class="bi bi-cpu" aria-hidden="true"></i></span>
                                    <div>
                                        <strong>AI Commercial Advisor</strong>
                                        <small class="ofr-mono-xs">Model: BeanIntelligence-Coffee-v3</small>
                                    </div>
                                </div>
                                <el-tag type="success" size="small" effect="plain" round>High Confidence</el-tag>
                            </div>
                            <div class="ofr-panel">
                                <p class="ofr-ai-copy">
                                    Current offer of <strong class="ofr-mono">${{ activeOffer.currentTermPrice.toFixed(2) }}/kg</strong> sits against the 30-day FOB Mombasa Screen 18 weighted mean (<strong class="ofr-mono">$4.15/kg</strong>) with Tier-1 Stanbic escrow readiness.
                                </p>
                                <small class="ofr-muted">
                                    <strong>Recommendation:</strong> Accept immediately to lock zero-warehousing carrying cost, or submit final firm counter at <strong class="ofr-mono">$4.15/kg</strong>.
                                </small>
                            </div>
                            <div class="ofr-stack-sm">
                                <button type="button" class="ofr-ai-btn" @click="openCounterModal(4.15)">
                                    <span><i class="bi bi-cash-coin ofr-text-primary" aria-hidden="true"></i> Suggest Optimal Counter ($4.15/kg)</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="ofr-ai-btn" @click="notify('ICO Robusta parity spread: +13.4 c/lb across Mombasa & Dar corridors.')">
                                    <span><i class="bi bi-arrow-left-right ofr-text-secondary" aria-hidden="true"></i> Compare Market Parity to ICO Robusta</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="ofr-ai-btn" @click="notify('Estimated CIF landed cost to Jebel Ali: $4.38/kg (20ft FCL).')">
                                    <span><i class="bi bi-ship" aria-hidden="true"></i> Calculate CIF Landed Cost (Dubai / Jebel Ali)</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </button>
                            </div>
                        </article>

                        <article class="ofr-card">
                            <div class="ofr-row-between">
                                <h3 class="ofr-eyebrow">Physical Market Context</h3>
                                <span class="ofr-mono-xs">Live Terminal Tick</span>
                            </div>
                            <div class="ofr-snap-grid">
                                <div class="ofr-panel"><small>Robusta Benchmark</small><strong class="ofr-mono">$4.15/kg</strong><span class="ofr-text-primary">+1.8% 24h</span></div>
                                <div class="ofr-panel"><small>Arabica Benchmark</small><strong class="ofr-mono">$5.62/kg</strong><span class="ofr-text-primary">+2.9% 24h</span></div>
                                <div class="ofr-panel"><small>Active Buyer RFQs</small><strong class="ofr-mono">18 Active</strong><span>Demand: High</span></div>
                                <div class="ofr-panel"><small>Floor Supply</small><strong class="ofr-mono">1,284 MT</strong><span>Physical verified</span></div>
                            </div>
                        </article>

                        <article class="ofr-card">
                            <h3 class="ofr-eyebrow">Connected Registry Records</h3>
                            <div class="ofr-stack-sm">
                                <div class="ofr-panel ofr-row-between">
                                    <div><strong class="ofr-mono">{{ activeOffer.lot.split('·')[0].trim() }}</strong><small class="ofr-sub">Physical Available · {{ activeOffer.origin }}</small></div>
                                    <span class="ofr-link">View Lot →</span>
                                </div>
                                <div class="ofr-panel ofr-row-between">
                                    <div><strong class="ofr-mono">BAT-0082</strong><small class="ofr-sub">Hulling &amp; Optical Sorting Master Spec</small></div>
                                    <span class="ofr-link">View Batch →</span>
                                </div>
                                <div class="ofr-panel ofr-row-between">
                                    <div><strong class="ofr-mono">PRD-UG-8821</strong><small class="ofr-sub">EUDR Geofence Polygon Certificate</small></div>
                                    <span class="ofr-link">Passport →</span>
                                </div>
                                <div class="ofr-panel ofr-row-between">
                                    <span class="ofr-muted">Next Trade ID if Accepted:</span>
                                    <strong class="ofr-mono">{{ activeOffer.nextTradeId }}</strong>
                                </div>
                            </div>
                        </article>

                        <article class="ofr-panel ofr-mono-xs ofr-audit">
                            <div class="ofr-eyebrow">Cryptographic Audit &amp; Event Record</div>
                            <div class="ofr-row-between"><span>{{ activeOffer.id }}_CREATION</span><span>19-09 09:15:22 UTC</span></div>
                            <div class="ofr-row-between"><span>SIG_AUTH_BUYER</span><span>{{ activeOffer.auditHash }}</span></div>
                            <div class="ofr-row-between"><span>COMMITTED_ESCROW</span><span>{{ activeOffer.escrowRef }}</span></div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="ofr-card">
                <div class="ofr-row-between">
                    <div>
                        <h4 class="ofr-eyebrow">Institutional Transaction Lifecycle</h4>
                        <small class="ofr-muted">Physical green coffee progression from pre-trade price discovery to physical release.</small>
                    </div>
                    <div class="ofr-legend">
                        <span><i class="ofr-dot is-primary"></i> Pre-Trade (Offer)</span>
                        <span>→</span>
                        <span><i class="ofr-dot is-secondary"></i> Legal Trade Contract</span>
                        <span>→</span>
                        <span class="ofr-muted"><i class="ofr-dot is-muted"></i> Logistics Fulfillment</span>
                    </div>
                </div>

                <div class="ofr-ribbon">
                    <div
                        v-for="item in lifecycleSteps"
                        :key="item.step"
                        class="ofr-ribbon__step"
                        :class="`is-${item.state}`"
                    >
                        <span v-if="item.state === 'active'" class="ofr-live-dot"></span>
                        <span>{{ item.step }}</span>
                    </div>
                </div>

                <div class="ofr-panel ofr-row-between">
                    <span class="ofr-muted">
                        <i class="bi bi-info-circle ofr-text-primary" aria-hidden="true"></i>
                        <strong>Legal Safeguard:</strong> An <em>Offer</em> is non-binding until mutually accepted. Acceptance mints an institutional <em>Trade</em> with Stanbic Escrow terms.
                    </span>
                    <a href="#" class="ofr-link">Download B2B Exchange Rulebook (PDF)</a>
                </div>
            </section>

            <el-dialog v-model="modals.counter" title="Submit Counter-Offer" width="560px">
                <div class="ofr-stack-md">
                    <div class="ofr-form-grid">
                        <div>
                            <label class="ofr-label">Counter Price ($ / kg)</label>
                            <el-input-number v-model="counterForm.price" :min="1" :max="20" :step="0.01" :precision="2" class="ofr-full" />
                        </div>
                        <div>
                            <label class="ofr-label">Quantity (MT)</label>
                            <el-input-number v-model="counterForm.qtyMt" :min="1" :max="250" class="ofr-full" />
                        </div>
                    </div>
                    <div class="ofr-form-grid">
                        <div>
                            <label class="ofr-label">Incoterms</label>
                            <el-select v-model="counterForm.incoterms" class="ofr-full">
                                <el-option label="FOB Mombasa (Kenya)" value="FOB Mombasa (Kenya)" />
                                <el-option label="CIF Jebel Ali (Dubai)" value="CIF Jebel Ali (Dubai)" />
                                <el-option label="CFR Genoa (Italy)" value="CFR Genoa (Italy)" />
                            </el-select>
                        </div>
                        <div>
                            <label class="ofr-label">Validity Window</label>
                            <el-select v-model="counterForm.validity" class="ofr-full">
                                <el-option label="24 Hours" value="24 Hours" />
                                <el-option label="48 Hours" value="48 Hours" />
                                <el-option label="7 Calendar Days" value="7 Calendar Days" />
                            </el-select>
                        </div>
                    </div>
                    <div>
                        <label class="ofr-label">Escrow &amp; Payment Schedule</label>
                        <el-select v-model="counterForm.escrow" class="ofr-full">
                            <el-option label="Stanbic Escrow: 30% Deposit upon trade / 70% SGS Bill of Lading" value="Stanbic Escrow: 30% Deposit upon trade / 70% SGS Bill of Lading" />
                            <el-option label="Stanbic Escrow: 100% Upfront Institutional Escrow" value="Stanbic Escrow: 100% Upfront Institutional Escrow" />
                            <el-option label="Direct Commercial Letter of Credit (LC at Sight)" value="Direct Commercial Letter of Credit (LC at Sight)" />
                        </el-select>
                    </div>
                    <div>
                        <label class="ofr-label">Commercial Note to Buyer</label>
                        <el-input v-model="counterForm.note" type="textarea" :rows="3" />
                    </div>
                    <div class="ofr-calc-banner">
                        <div>
                            <small>Total Proposed Value</small>
                            <strong class="ofr-mono">${{ counterTotalUsd }} USD</strong>
                        </div>
                        <span class="ofr-mono-xs">{{ (counterForm.qtyMt * 1000).toLocaleString() }} kg @ ${{ Number(counterForm.price).toFixed(2) }}/kg</span>
                    </div>
                </div>
                <template #footer>
                    <el-button @click="modals.counter = false">Cancel</el-button>
                    <el-button type="primary" class="ofr-btn--primary" @click="submitCounter">Transmit Counter-Offer</el-button>
                </template>
            </el-dialog>

            <el-dialog v-model="modals.accept" title="Confirm Offer Acceptance" width="480px">
                <div class="ofr-stack-md">
                    <div class="ofr-panel ofr-stack-sm">
                        <div class="ofr-row-between"><span>Offer Reference:</span><strong class="ofr-mono">{{ activeOffer.id }}</strong></div>
                        <div class="ofr-row-between"><span>Commodity:</span><strong>{{ activeOffer.spec }} ({{ activeOffer.qtyMt }} MT)</strong></div>
                        <div class="ofr-row-between"><span>Agreed Unit Price:</span><strong class="ofr-mono ofr-text-primary">${{ activeOffer.currentTermPrice.toFixed(2) }} / kg</strong></div>
                        <div class="ofr-row-between"><span>Total Contract Sum:</span><strong class="ofr-mono">${{ activeOfferTotalUsd }} USD</strong></div>
                        <div class="ofr-row-between"><span>Escrow Facility:</span><strong>Stanbic Bank Tier-1 Custody</strong></div>
                    </div>
                    <el-alert
                        type="error"
                        :closable="false"
                        :title="`Acceptance legally binds both counterparties and mints ${activeOffer.nextTradeId} with Stanbic escrow lock.`"
                    />
                </div>
                <template #footer>
                    <el-button @click="modals.accept = false">Cancel</el-button>
                    <el-button type="primary" class="ofr-btn--primary" @click="executeAcceptance">Confirm Acceptance &amp; Mint Trade</el-button>
                </template>
            </el-dialog>

            <el-dialog v-model="modals.create" title="Create New Coffee Offer" width="600px">
                <div class="ofr-stack-md">
                    <div class="ofr-steps">
                        <button type="button" :class="{ 'is-active': modals.createStep === 1 }" @click="modals.createStep = 1">1. Select Lot</button>
                        <span>→</span>
                        <button type="button" :class="{ 'is-active': modals.createStep === 2 }" @click="modals.createStep = 2">2. Set Commercials</button>
                        <span>→</span>
                        <button type="button" :class="{ 'is-active': modals.createStep === 3 }" @click="modals.createStep = 3">3. Target Buyer</button>
                    </div>

                    <div v-if="modals.createStep === 1">
                        <label class="ofr-label">Select Coffee Lot from Verified Inventory</label>
                        <el-select v-model="createForm.lot" class="ofr-full">
                            <el-option label="LOT-UG-8821 · Mukono Fine Robusta Screen 18 (120 MT Available)" value="LOT-UG-8821 · Mukono Fine Robusta Screen 18 (120 MT Available)" />
                            <el-option label="LOT-UG-3112 · Bugisu Arabica AA Washed (45 MT Available)" value="LOT-UG-3112 · Bugisu Arabica AA Washed (45 MT Available)" />
                            <el-option label="LOT-UG-7719 · Masaka Robusta FAQ (80 MT Available)" value="LOT-UG-7719 · Masaka Robusta FAQ (80 MT Available)" />
                        </el-select>
                    </div>

                    <div v-else-if="modals.createStep === 2" class="ofr-form-grid-3">
                        <div>
                            <label class="ofr-label">Offer Volume (MT)</label>
                            <el-input-number v-model="createForm.volumeMt" :min="1" :max="250" class="ofr-full" />
                        </div>
                        <div>
                            <label class="ofr-label">Asking Price ($/kg)</label>
                            <el-input-number v-model="createForm.askingPrice" :min="1" :max="20" :step="0.01" :precision="2" class="ofr-full" />
                        </div>
                        <div>
                            <label class="ofr-label">Incoterms Port</label>
                            <el-select v-model="createForm.incoterms" class="ofr-full">
                                <el-option label="FOB Mombasa" value="FOB Mombasa" />
                                <el-option label="FOB Dar es Salaam" value="FOB Dar es Salaam" />
                                <el-option label="CIF European Main Port" value="CIF European Main Port" />
                            </el-select>
                        </div>
                    </div>

                    <div v-else class="ofr-form-grid">
                        <label class="ofr-panel ofr-radio-card" :class="{ 'is-active': createForm.scope === 'target' }">
                            <input v-model="createForm.scope" type="radio" value="target">
                            <div><strong>Target Specific Counterparty</strong><small class="ofr-sub">Private negotiation chamber</small></div>
                        </label>
                        <label class="ofr-panel ofr-radio-card" :class="{ 'is-active': createForm.scope === 'public' }">
                            <input v-model="createForm.scope" type="radio" value="public">
                            <div><strong>Public Exchange Broadcast</strong><small class="ofr-sub">Visible to all registered buyers</small></div>
                        </label>
                    </div>
                </div>
                <template #footer>
                    <el-button @click="modals.create = false">Save Draft</el-button>
                    <el-button v-if="modals.createStep < 3" @click="modals.createStep++">Next Step</el-button>
                    <el-button type="primary" class="ofr-btn--primary" @click="publishOffer">Publish &amp; Open Negotiation</el-button>
                </template>
            </el-dialog>
        </div>
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }
.ofr-page { width: 100%; min-width: 0; font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 14px; color: var(--dp-on-surface); }
.ofr-mono { font-family: var(--dp-font-mono); }
.ofr-mono-xs { font-family: var(--dp-font-mono); font-size: .7rem; font-weight: 700; color: var(--dp-on-surface-variant); }
.ofr-muted { color: var(--dp-on-surface-variant); font-size: .78rem; }
.ofr-sub { display: block; color: var(--dp-on-surface-variant); font-size: .72rem; }
.ofr-text-primary { color: var(--dp-primary); }
.ofr-text-secondary { color: var(--dp-on-secondary-container); }
.ofr-text-neutral { color: var(--dp-on-surface-variant); }
.ofr-link { font-size: .75rem; font-weight: 700; color: var(--dp-primary); text-decoration: none; white-space: nowrap; }
.ofr-full { width: 100%; }

.ofr-hero, .ofr-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 16px; display: flex; flex-direction: column; gap: 12px; }
.ofr-hero__top, .ofr-row-between, .ofr-workspace__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.ofr-badges { display: flex; align-items: center; gap: 10px; margin-bottom: 6px; }
.ofr-live-pill { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); font-size: .68rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; }
.ofr-live-dot { width: 7px; height: 7px; border-radius: 999px; background: var(--dp-primary); }
.ofr-title { margin: 0; font-size: 1.85rem; font-weight: 800; letter-spacing: -.025em; line-height: 1.1; }
.ofr-subtitle { margin: 6px 0 0; max-width: 48rem; font-size: .85rem; line-height: 1.5; color: var(--dp-on-surface-variant); }
.ofr-card-title { margin: 0; font-size: .92rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; }

.ofr-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.ofr-btn.el-button { min-height: 36px; height: 36px; margin: 0; padding: 0 12px; border-radius: var(--radius-control); font-size: .78rem; font-weight: 700; }
.ofr-btn.el-button i { margin-right: 5px; }
.ofr-btn--primary.el-button, .ofr-btn--primary.el-button:hover { background: #000; border-color: #000; color: #fff; }
.ofr-btn--warm.el-button { background: var(--dp-secondary-container); border-color: transparent; color: var(--dp-on-secondary-fixed); }

.ofr-status-bar { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 6px 10px; border-radius: 10px; background: var(--dp-surface-container-low); flex-wrap: wrap; }
.ofr-tabs { display: flex; min-width: 0; max-width: 100%; align-items: center; gap: 4px; flex-wrap: nowrap; overflow-x: auto; scrollbar-width: thin; }
.ofr-tab { border: 0; background: transparent; border-radius: 8px; padding: 7px 11px; font-size: .76rem; font-weight: 700; color: var(--dp-on-surface-variant); cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
.ofr-tab { flex: 0 0 auto; white-space: nowrap; }
.ofr-tab.is-active { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); box-shadow: 0 1px 3px rgb(0 0 0 / 8%); }
.ofr-tab:focus-visible, .ofr-seg button:focus-visible, .ofr-id-btn:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: 2px; }
.ofr-tab__count { padding: 1px 6px; border-radius: 999px; background: var(--dp-surface-container-high); font-family: var(--dp-font-mono); font-size: .66rem; }
.ofr-sync { display: inline-flex; align-items: center; gap: 5px; padding-right: 6px; }

.ofr-kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; }
.ofr-kpi { min-width: 0; background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 12px; display: flex; flex-direction: column; gap: 5px; }
.ofr-kpi__head { display: flex; align-items: center; justify-content: space-between; font-size: .7rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: var(--dp-on-surface-variant); }
.ofr-kpi__val { font-size: 1.45rem; font-weight: 800; line-height: 1.1; }

.ofr-records { padding: 0; gap: 0; overflow: hidden; }
.ofr-filters { padding: 12px 14px; display: grid; grid-template-columns: minmax(220px, 1fr) minmax(0, 2fr); align-items: center; gap: 10px; border-bottom: 1px solid var(--dp-outline-variant); }
.ofr-search { width: 100%; min-width: 0; }
.ofr-filter-group { min-width: 0; display: flex; align-items: center; justify-content: flex-end; gap: 7px; flex-wrap: wrap; }
.ofr-select { width: 145px; }
.ofr-seg { display: flex; padding: 3px; border-radius: 8px; background: var(--dp-surface-container-low); }
.ofr-seg button { border: 0; background: transparent; padding: 5px 10px; border-radius: 6px; font-size: .74rem; font-weight: 700; color: var(--dp-on-surface-variant); cursor: pointer; }
.ofr-seg button.is-active { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }

.ofr-table-frame { background: var(--dp-surface-container-lowest); }
:deep(.ofr-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); font-size: .8rem; }
.ofr-id-btn { border: 0; background: transparent; padding: 0; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
.ofr-foot { padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; font-size: .78rem; color: var(--dp-on-surface-variant); border-top: 1px solid var(--dp-outline-variant); }
.ofr-pages { display: flex; gap: 6px; font-family: var(--dp-font-mono); font-size: .74rem; }
.ofr-pages span { padding: 3px 9px; border-radius: 6px; background: var(--dp-surface-container-low); }
.ofr-pages .is-active { background: var(--dp-primary); color: var(--dp-on-primary); font-weight: 700; }

.ofr-workspace { display: flex; flex-direction: column; gap: 14px; }
.ofr-workspace__head h2 { margin: 2px 0 0; font-size: 1.5rem; font-weight: 800; }
.ofr-eyebrow { font-size: .68rem; font-weight: 800; text-transform: uppercase; letter-spacing: .07em; color: var(--dp-on-surface-variant); }
.ofr-chip { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; background: var(--dp-surface-container-high); font-family: var(--dp-font-mono); font-size: .7rem; font-weight: 700; color: var(--dp-on-surface-variant); }

.ofr-grid-12 { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 16px; align-items: start; }
.ofr-col-7 { grid-column: span 7; }
.ofr-col-5 { grid-column: span 5; }
.ofr-stack-lg { display: flex; flex-direction: column; gap: 14px; }
.ofr-stack-md { display: flex; flex-direction: column; gap: 12px; }
.ofr-stack-sm { display: flex; flex-direction: column; gap: 8px; }

.ofr-lineage { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 6px; font-family: var(--dp-font-mono); font-size: .74rem; }
.ofr-node { padding: 4px 9px; border-radius: 6px; background: var(--dp-surface-container); font-weight: 600; }
.ofr-node.is-lot { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); font-weight: 800; }

.ofr-spec-banner { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 14px; border-radius: 10px; background: var(--dp-surface-container-low); flex-wrap: wrap; }
.ofr-spec-banner h3 { margin: 2px 0; font-size: 1rem; font-weight: 800; }
.ofr-spec-metrics { display: flex; gap: 16px; font-family: var(--dp-font-mono); }
.ofr-spec-metrics small { display: block; font-size: .65rem; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.ofr-spec-metrics strong { font-size: .9rem; }

.ofr-terms-grid, .ofr-diff-grid, .ofr-snap-grid { display: grid; gap: 10px; margin-top: 8px; }
.ofr-terms-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
.ofr-diff-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.ofr-snap-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }

.ofr-panel { padding: 12px; border-radius: 10px; background: var(--dp-surface-container-low); border: 1px solid var(--card-border); display: flex; flex-direction: column; gap: 3px; }
.ofr-panel.is-accent { background: var(--dp-primary-fixed); border-color: transparent; }
.ofr-panel small { font-size: .68rem; font-weight: 700; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.ofr-panel strong { font-size: 1rem; }
.ofr-panel span { font-size: .72rem; color: var(--dp-on-surface-variant); }

.ofr-diff-box { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: 8px; padding: 10px; display: flex; flex-direction: column; gap: 4px; }
.ofr-diff-box del { color: var(--dp-on-surface-variant); margin-right: 6px; font-size: .78rem; }

.ofr-timeline { display: flex; flex-direction: column; gap: 14px; padding-left: 18px; border-left: 2px solid var(--dp-surface-container-high); margin-left: 6px; }
.ofr-step { position: relative; }
.ofr-step__dot { position: absolute; left: -24px; top: 4px; width: 10px; height: 10px; border-radius: 999px; background: var(--dp-outline-variant); border: 2px solid var(--dp-surface-container-lowest); }
.ofr-step__dot.is-active { background: var(--dp-secondary); }
.ofr-step__body { margin-top: 6px; padding: 10px 12px; border-radius: 8px; background: var(--dp-surface-container-low); }
.ofr-step__body.is-active { background: var(--dp-secondary-container); }
.ofr-step__body p { margin: 0; font-size: .8rem; font-weight: 700; }
.ofr-step__body small { display: block; margin-top: 3px; font-size: .74rem; color: var(--dp-on-surface-variant); }

.ofr-action-bar { flex-direction: row; align-items: center; justify-content: space-between; flex-wrap: wrap; }
.ofr-ai-head { display: flex; align-items: center; gap: 10px; }
.ofr-ai-icon { width: 32px; height: 32px; border-radius: 8px; background: var(--dp-primary-fixed); color: var(--dp-primary); display: inline-flex; align-items: center; justify-content: center; }
.ofr-ai-copy { margin: 0 0 6px; font-size: .8rem; line-height: 1.45; }
.ofr-ai-btn { border: 1px solid var(--card-border); background: var(--dp-surface-container); border-radius: 8px; padding: 9px 12px; font-size: .78rem; font-weight: 600; color: var(--dp-on-surface); cursor: pointer; display: flex; align-items: center; justify-content: space-between; }
.ofr-ai-btn:hover { background: var(--dp-surface-container-high); }
.ofr-audit { gap: 6px; }

.ofr-legend { display: flex; align-items: center; gap: 8px; font-size: .74rem; font-weight: 600; flex-wrap: wrap; }
.ofr-ribbon { display: grid; grid-template-columns: repeat(9, minmax(0, 1fr)); gap: 4px; overflow-x: auto; }
.ofr-ribbon__step { padding: 8px 6px; border-radius: 6px; font-family: var(--dp-font-mono); font-size: .68rem; text-align: center; display: flex; align-items: center; justify-content: center; gap: 5px; white-space: nowrap; }
.ofr-ribbon__step.is-done { background: var(--dp-surface-container-high); color: var(--dp-on-surface); font-weight: 600; }
.ofr-ribbon__step.is-active { background: var(--dp-secondary); color: var(--dp-on-secondary); font-weight: 800; }
.ofr-ribbon__step.is-upcoming { background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); }

.ofr-dot { display: inline-block; width: 8px; height: 8px; border-radius: 999px; }
.ofr-dot.is-primary { background: var(--dp-primary); }
.ofr-dot.is-secondary { background: var(--dp-secondary); }
.ofr-dot.is-muted { background: var(--dp-outline); }

.ofr-label { display: block; font-size: .75rem; font-weight: 700; color: var(--dp-on-surface-variant); margin-bottom: 5px; }
.ofr-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.ofr-form-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
.ofr-calc-banner { display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; border-radius: 10px; background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.ofr-calc-banner small { display: block; font-size: .68rem; font-weight: 800; text-transform: uppercase; }
.ofr-calc-banner strong { font-size: 1.25rem; }
.ofr-steps { display: flex; align-items: center; gap: 8px; font-size: .76rem; font-weight: 700; }
.ofr-steps button { border: 0; background: var(--dp-surface-container); color: var(--dp-on-surface-variant); padding: 5px 10px; border-radius: 6px; cursor: pointer; }
.ofr-steps button.is-active { background: var(--dp-primary); color: var(--dp-on-primary); }
.ofr-radio-card { flex-direction: row; align-items: center; gap: 10px; cursor: pointer; }
.ofr-radio-card.is-active { border-color: var(--dp-primary); }

@media (max-width: 1180px) {
    .ofr-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ofr-col-7, .ofr-col-5 { grid-column: span 12; }
    .ofr-terms-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ofr-filters { grid-template-columns: 1fr; }
    .ofr-filter-group { justify-content: flex-start; }
}
@media (max-width: 760px) {
    .ofr-kpis, .ofr-terms-grid, .ofr-diff-grid, .ofr-form-grid, .ofr-form-grid-3 { grid-template-columns: 1fr; }
    .ofr-hero, .ofr-card { padding: 12px; }
    .ofr-actions { width: 100%; }
    .ofr-actions .el-button { flex: 1 1 auto; }
    .ofr-status-bar { align-items: flex-start; }
    .ofr-sync { padding: 2px 0; }
    .ofr-filter-group { align-items: stretch; }
    .ofr-seg { max-width: 100%; overflow-x: auto; }
    .ofr-select { flex: 1 1 130px; min-width: 0; }
    .ofr-foot { align-items: flex-start; gap: 10px; flex-direction: column; }
    .ofr-ribbon { grid-template-columns: repeat(9, minmax(120px, 1fr)); }
    .ofr-spec-metrics { width: 100%; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
    .ofr-steps { flex-wrap: wrap; }
}
</style>
