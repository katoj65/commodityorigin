<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { Box, Check, Clock, Coin, Files, Trophy, User } from '@element-plus/icons-vue';

const props = defineProps({
    auction: { type: Object, required: true },
    canPublish: { type: Boolean, default: false },
    canAward: { type: Boolean, default: false },
    canCancel: { type: Boolean, default: false },
});

const verificationForm = useForm({ status: 'verified', verification_notes: '' });
const cancelForm = useForm({ reason: '' });
const cancelDialogOpen = ref(false);

function verify() {
    verificationForm.post(route('auction.manage.verify', props.auction.id), { preserveScroll: true });
}

function publish() {
    router.post(route('auction.manage.publish', props.auction.id), {}, { preserveScroll: true });
}

function award() {
    router.post(route('auction.manage.award', props.auction.id), {}, { preserveScroll: true });
}

function cancel() {
    cancelForm.post(route('auction.manage.cancel', props.auction.id), { preserveScroll: true, onSuccess: () => { cancelDialogOpen.value = false; } });
}

function date(value) {
    return value ? new Date(value).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' }) : '—';
}

function money(value) {
    return value === null || value === undefined ? '—' : `${auction.currency} ${Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function label(value) {
    return String(value || '').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
}
</script>

<template>
    <MainLayout title="Auction profile">
        <main class="auction-admin-profile">
            <header class="auction-admin-header">
                <div><div class="auction-title-row"><h1>{{ auction.reference }}</h1><el-tag effect="plain" size="small">{{ label(auction.status) }}</el-tag></div><p>{{ auction.lot?.reference }} · {{ auction.lot?.coffee || 'Coffee' }} · {{ auction.lot?.grade || 'Grade not recorded' }}</p></div>
                <div class="auction-actions">
                    <el-button v-if="canPublish" type="primary" @click="publish"><el-icon><Check /></el-icon>Publish auction</el-button>
                    <el-button v-if="canAward" type="primary" @click="award"><el-icon><Trophy /></el-icon>Confirm award</el-button>
                    <el-button v-if="canCancel" type="danger" plain @click="cancelDialogOpen = true">Cancel auction</el-button>
                </div>
            </header>

            <section class="auction-summary">
                <article><span class="summary-icon"><el-icon><Box /></el-icon></span><div><span>Auction quantity</span><strong>{{ Number(auction.quantity).toLocaleString() }} {{ auction.unit }}</strong></div></article>
                <article><span class="summary-icon"><el-icon><Coin /></el-icon></span><div><span>Starting price</span><strong>{{ money(auction.starting_price) }} / {{ auction.unit }}</strong></div></article>
                <article><span class="summary-icon"><el-icon><Trophy /></el-icon></span><div><span>Highest bid</span><strong>{{ money(auction.highest_bid) }}<small v-if="auction.highest_bid !== null"> / {{ auction.unit }}</small></strong></div></article>
                <article><span class="summary-icon"><el-icon><User /></el-icon></span><div><span>Bidders</span><strong>{{ auction.bidders_count }}</strong></div></article>
            </section>

            <div class="auction-admin-layout">
                <div class="auction-admin-main">
                    <section class="auction-card">
                        <div class="auction-section-title"><span class="auction-icon"><el-icon><Box /></el-icon></span><div><h2>Physical lot</h2><p>Selected inventory and quality data</p></div></div>
                        <dl class="auction-details">
                            <div><dt>Lot reference</dt><dd>{{ auction.lot?.reference || '—' }}</dd></div>
                            <div><dt>Coffee / grade</dt><dd>{{ [auction.lot?.coffee, auction.lot?.grade].filter(Boolean).join(' · ') || '—' }}</dd></div>
                            <div><dt>Origin</dt><dd>{{ [auction.lot?.origin, auction.lot?.region].filter(Boolean).join(', ') || '—' }}</dd></div>
                            <div><dt>Processing</dt><dd>{{ auction.lot?.process || '—' }}</dd></div>
                            <div><dt>Physical quantity</dt><dd>{{ auction.lot?.weight ? `${Number(auction.lot.weight).toLocaleString()} kg` : '—' }}</dd></div>
                            <div><dt>Quality score</dt><dd>{{ auction.lot?.quality_score ?? '—' }}</dd></div>
                            <div><dt>Screen / moisture</dt><dd>{{ [auction.lot?.screen ? `Screen ${auction.lot.screen}` : null, auction.lot?.moisture !== null && auction.lot?.moisture !== undefined ? `${auction.lot.moisture}% moisture` : null].filter(Boolean).join(' · ') || '—' }}</dd></div>
                            <div><dt>Schedule</dt><dd>{{ date(auction.opens_at) }} – {{ date(auction.closes_at) }} ({{ auction.timezone }})</dd></div>
                        </dl>
                    </section>

                    <section class="auction-card">
                        <div class="auction-section-title"><span class="auction-icon"><el-icon><Files /></el-icon></span><div><h2>Ownership and seller authorization</h2><p>Administrator verification record</p></div><el-tag class="section-tag" effect="plain" size="small">{{ label(auction.authorization?.status || auction.verification_status) }}</el-tag></div>
                        <dl class="auction-details">
                            <div><dt>Physical owner</dt><dd>{{ auction.owner?.name || 'Not established' }}</dd></div>
                            <div><dt>Authorized seller</dt><dd>{{ auction.seller?.name || 'Not selected' }}</dd></div>
                            <div><dt>Relationship</dt><dd>{{ auction.authorization?.relationship || '—' }}</dd></div>
                            <div><dt>Authorization type</dt><dd>{{ auction.authorization?.type || '—' }}</dd></div>
                            <div><dt>Reference</dt><dd>{{ auction.authorization?.reference || '—' }}</dd></div>
                            <div><dt>Expires</dt><dd>{{ auction.authorization?.expires_at || 'No expiry recorded' }}</dd></div>
                            <div><dt>Verified by</dt><dd>{{ auction.authorization?.verified_by || 'Pending' }}</dd></div>
                            <div><dt>Verified at</dt><dd>{{ date(auction.authorization?.verified_at) }}</dd></div>
                        </dl>
                        <div v-if="auction.authorization?.document_url" class="authorization-file"><span><el-icon><Files /></el-icon> Supporting authorization document</span><a :href="auction.authorization.document_url">Download</a></div>
                        <p v-if="auction.authorization?.notes" class="auction-note">{{ auction.authorization.notes }}</p>
                        <form v-if="auction.status === 'pending_verification'" class="verification-form" @submit.prevent="verify">
                            <el-input v-model="verificationForm.verification_notes" type="textarea" :rows="2" placeholder="Verification notes or rejection reason"/>
                            <small v-if="verificationForm.errors.verification_notes" class="auction-error">{{ verificationForm.errors.verification_notes }}</small>
                            <div><el-button type="primary" :loading="verificationForm.processing" @click="verificationForm.status = 'verified'; verify()">Verify and continue</el-button><el-button type="danger" plain :loading="verificationForm.processing" @click="verificationForm.status = 'rejected'; verify()">Reject</el-button></div>
                        </form>
                    </section>

                    <section class="auction-card">
                        <div class="auction-section-title"><span class="auction-icon"><el-icon><Trophy /></el-icon></span><div><h2>Bidding activity</h2><p>Valid bids are preserved in submission order and price order</p></div></div>
                        <div v-if="auction.bids?.length" class="bid-history">
                            <div class="bid-history__header"><span>Bid / bidder</span><span>Bid amount</span><span>Submitted</span></div>
                            <article v-for="bid in auction.bids" :key="bid.id" class="bid-history__row"><div><strong>{{ bid.reference }}</strong><small>{{ bid.bidder || 'Buyer account unavailable' }}</small></div><strong>{{ money(bid.amount) }} / {{ bid.unit }}</strong><time>{{ date(bid.created_at) }}</time></article>
                        </div>
                        <div v-else class="auction-empty">No valid bids have been submitted.</div>
                    </section>

                    <section class="auction-card">
                        <div class="auction-section-title"><span class="auction-icon"><el-icon><Clock /></el-icon></span><div><h2>Auction history</h2><p>Recorded lifecycle and administration events</p></div></div>
                        <div v-if="auction.events?.length" class="auction-events"><article v-for="(event, index) in auction.events" :key="`${event.event}-${index}`"><span class="event-dot"></span><div><strong>{{ label(event.event) }}</strong><p>{{ event.actor || 'System' }} · {{ date(event.at) }}</p><small v-if="event.details?.reason || event.details?.notes">{{ event.details.reason || event.details.notes }}</small></div></article></div>
                        <div v-else class="auction-empty">No auction events have been recorded.</div>
                    </section>
                </div>

                <aside class="auction-admin-side">
                    <section class="auction-card">
                        <div class="auction-section-title"><span class="auction-icon"><el-icon><Coin /></el-icon></span><div><h2>Commercial terms</h2><p>Terms bidders accepted</p></div></div>
                        <dl class="auction-details auction-details--single">
                            <div><dt>Reserve price</dt><dd>{{ auction.reserve_price !== null ? `${money(auction.reserve_price)} / ${auction.unit}` : 'No reserve' }}</dd></div>
                            <div><dt>Bid increment</dt><dd>{{ money(auction.bid_increment) }} / {{ auction.unit }}</dd></div>
                            <div><dt>Currency / unit</dt><dd>{{ auction.currency }} / {{ auction.unit }}</dd></div>
                            <div><dt>Selling basis</dt><dd>{{ auction.selling_basis }}</dd></div>
                            <div><dt>Delivery location</dt><dd>{{ auction.delivery_location }}</dd></div>
                            <div v-if="auction.delivery_timeframe"><dt>Delivery timeframe</dt><dd>{{ auction.delivery_timeframe }}</dd></div>
                            <div v-if="auction.payment_terms"><dt>Payment terms</dt><dd>{{ auction.payment_terms }}</dd></div>
                        </dl>
                        <p v-if="auction.logistics_conditions" class="auction-note">{{ auction.logistics_conditions }}</p>
                        <p v-if="auction.inspection_requirements" class="auction-note">Inspection: {{ auction.inspection_requirements }}</p>
                    </section>

                    <section v-if="auction.participants?.length" class="auction-card">
                        <div class="auction-section-title"><span class="auction-icon"><el-icon><User /></el-icon></span><div><h2>Eligible buyers</h2><p>{{ auction.participants.length }} invited account{{ auction.participants.length === 1 ? '' : 's' }}</p></div></div>
                        <ul class="participant-list"><li v-for="participant in auction.participants" :key="participant.id">{{ participant.name }}<small>{{ participant.email }}</small></li></ul>
                    </section>

                    <section v-if="auction.order" class="auction-card">
                        <div class="auction-section-title"><span class="auction-icon"><el-icon><Files /></el-icon></span><div><h2>Trade execution</h2><p>Existing Coffee Exchange order</p></div></div>
                        <dl class="auction-details auction-details--single"><div><dt>Trade</dt><dd>{{ auction.order.number }}</dd></div><div><dt>Winning buyer</dt><dd>{{ auction.order.buyer }}</dd></div><div><dt>Seller</dt><dd>{{ auction.order.seller }}</dd></div><div><dt>Order status</dt><dd>{{ label(auction.order.status) }}</dd></div><div v-if="auction.order.shipment_events?.length"><dt>Latest delivery milestone</dt><dd>{{ label(auction.order.shipment_events.at(-1).status) }} · {{ date(auction.order.shipment_events.at(-1).event_at) }}</dd></div><div><dt>Payment</dt><dd>Payment confirmation is not configured in this application.</dd></div></dl>
                        <Link :href="auction.order.url" class="auction-primary auction-primary--wide">Open trade</Link>
                    </section>
                </aside>
            </div>

            <el-dialog v-model="cancelDialogOpen" title="Cancel auction" width="min(480px, calc(100vw - 32px))">
                <form class="cancel-form" @submit.prevent="cancel"><p>This releases the auction inventory reservation. The audit history will remain.</p><label>Cancellation reason<el-input v-model="cancelForm.reason" type="textarea" :rows="3" maxlength="2000"/><small v-if="cancelForm.errors.reason" class="auction-error">{{ cancelForm.errors.reason }}</small></label><div class="cancel-actions"><el-button @click="cancelDialogOpen = false">Keep auction</el-button><el-button type="danger" native-type="submit" :loading="cancelForm.processing">Cancel auction</el-button></div></form>
            </el-dialog>
        </main>
    </MainLayout>
</template>

<style scoped>
.auction-admin-profile { display:flex; flex-direction:column; gap:14px; color:var(--dp-on-surface); font-family:var(--dp-font-sans); }
.auction-admin-header { display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:12px; }
.auction-back { color:var(--dp-primary); font-size:var(--dp-content-font-size); font-weight:600; text-decoration:none; }
.auction-title-row { display:flex; align-items:center; flex-wrap:wrap; gap:9px; margin-top:4px; }
.auction-admin-header h1 { margin:0; font-size:1.4rem; font-weight:750; }
.auction-admin-header p { margin:4px 0 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.auction-actions { display:flex; flex-wrap:wrap; gap:6px; }
.auction-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:9px; }
.auction-summary article { display:flex; align-items:center; gap:9px; min-width:0; padding:11px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.summary-icon,.auction-icon { display:grid; flex:none; place-items:center; width:30px; height:30px; border-radius:7px; background:var(--dp-surface-container); color:var(--dp-primary); }
.auction-summary article div { display:flex; flex-direction:column; gap:3px; min-width:0; }
.auction-summary article span:not(.summary-icon) { color:var(--dp-on-surface-variant); font-size:11px; }
.auction-summary article strong { font-size:.95rem; overflow-wrap:anywhere; }
.auction-summary article small { color:var(--dp-on-surface-variant); font-size:11px; font-weight:400; }
.auction-admin-layout { display:grid; grid-template-columns:minmax(0,1.7fr) minmax(270px,1fr); gap:14px; align-items:start; }
.auction-admin-main,.auction-admin-side { display:flex; flex-direction:column; gap:14px; min-width:0; }
.auction-card { padding:15px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.auction-section-title { display:flex; align-items:center; gap:9px; margin-bottom:11px; }
.auction-section-title > div { min-width:0; }
.auction-section-title h2 { margin:0; font-size:1rem; font-weight:700; }
.auction-section-title p { margin:2px 0 0; color:var(--dp-on-surface-variant); font-size:12px; }
.section-tag { margin-left:auto; }
.auction-details { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 15px; margin:0; }
.auction-details--single { grid-template-columns:minmax(0,1fr); }
.auction-details > div { display:flex; justify-content:space-between; gap:10px; padding:7px 0; border-bottom:1px solid var(--dp-outline-variant); }
.auction-details dt { color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.auction-details dd { max-width:65%; margin:0; text-align:right; font-size:var(--dp-content-font-size); font-weight:600; overflow-wrap:anywhere; }
.authorization-file { display:flex; justify-content:space-between; gap:10px; margin-top:10px; padding:9px; border-radius:6px; background:var(--dp-surface-container-low); font-size:var(--dp-content-font-size); }
.authorization-file span { display:flex; align-items:center; gap:6px; }
.authorization-file a { color:var(--dp-primary); font-weight:650; text-decoration:none; }
.auction-note { margin:9px 0 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); line-height:1.45; white-space:pre-wrap; }
.verification-form { display:flex; flex-direction:column; gap:8px; margin-top:12px; padding-top:12px; border-top:1px solid var(--dp-outline-variant); }
.verification-form > div { display:flex; flex-wrap:wrap; gap:7px; }
.auction-error { color:var(--dp-error); font-size:12px; }
.bid-history__header,.bid-history__row { display:grid; grid-template-columns:minmax(0,1fr) auto auto; align-items:center; gap:10px; padding:8px 0; border-bottom:1px solid var(--dp-outline-variant); }
.bid-history__header { color:var(--dp-on-surface-variant); font-size:11px; font-weight:700; }
.bid-history__row > div { display:flex; flex-direction:column; gap:3px; }
.bid-history__row strong { font-size:var(--dp-content-font-size); }
.bid-history__row small,.bid-history__row time { color:var(--dp-on-surface-variant); font-size:11px; }
.auction-empty { padding:9px 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.auction-events { display:flex; flex-direction:column; }
.auction-events article { display:flex; gap:9px; padding:8px 0; border-bottom:1px solid var(--dp-outline-variant); }
.event-dot { flex:none; width:8px; height:8px; margin:5px 2px 0; border-radius:50%; background:var(--dp-primary); }
.auction-events article > div { min-width:0; }
.auction-events strong { font-size:var(--dp-content-font-size); }
.auction-events p,.auction-events small { display:block; margin:3px 0 0; color:var(--dp-on-surface-variant); font-size:11px; }
.participant-list { display:flex; flex-direction:column; gap:7px; margin:0; padding:0; list-style:none; font-size:var(--dp-content-font-size); }
.participant-list li { display:flex; flex-direction:column; gap:2px; }
.participant-list small { color:var(--dp-on-surface-variant); font-size:11px; }
.auction-primary { display:inline-flex; align-items:center; justify-content:center; gap:6px; min-height:33px; padding:0 12px; border-radius:var(--dp-card-radius); background:var(--dp-primary); color:var(--dp-on-primary); font-size:var(--dp-content-font-size); font-weight:650; text-decoration:none; }
.auction-primary--wide { width:100%; margin-top:10px; }
.cancel-form { display:flex; flex-direction:column; gap:12px; }
.cancel-form p { margin:0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.cancel-form label { display:flex; flex-direction:column; gap:6px; font-size:var(--dp-content-font-size); font-weight:600; }
.cancel-actions { display:flex; justify-content:flex-end; gap:8px; }
@media (max-width:900px) { .auction-admin-layout { grid-template-columns:minmax(0,1fr); } }
@media (max-width:650px) { .auction-summary { grid-template-columns:repeat(2,minmax(0,1fr)); } .auction-details { grid-template-columns:minmax(0,1fr); } .bid-history__header { display:none; } .bid-history__row { grid-template-columns:1fr; gap:4px; } }
</style>
