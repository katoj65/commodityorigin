<script setup>
import { computed } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { Box, Clock, Coffee, Coin, Location, Trophy } from '@element-plus/icons-vue';

const props = defineProps({
    auction: { type: Object, required: true },
    canBid: { type: Boolean, default: false },
    isAdmin: { type: Boolean, default: false },
});

const minimumBid = computed(() => props.auction.highest_bid === null
    ? Number(props.auction.starting_price)
    : Number((Number(props.auction.highest_bid) + Number(props.auction.bid_increment)).toFixed(2)));
const form = useForm({ bid_amount: '', idempotency_key: '', notes: '' });
const statusLabel = computed(() => ({ pending_verification: 'Pending verification', pending_award: 'Pending award', unsuccessful: 'Unsuccessful' }[props.auction.status] || props.auction.status));

function money(value) {
    return `${props.auction.currency} ${Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function date(value) {
    return value ? new Date(value).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' }) : 'Not scheduled';
}

function submitBid() {
    form.idempotency_key = crypto.randomUUID();
    form.post(route('auction.bids.store', props.auction.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('bid_amount', 'idempotency_key', 'notes');
            router.reload({ only: ['auction', 'canBid'] });
        },
    });
}
</script>

<template>
    <MainLayout title="Auction details">
        <main class="auction-profile">
            <header class="auction-profile__header">
                <div><Link :href="route('auction.index')" class="auction-back">‹ Auctions</Link><div class="auction-title-row"><h1>{{ auction.reference }}</h1><el-tag effect="plain" size="small">{{ statusLabel }}</el-tag></div><p>{{ auction.lot?.name || auction.lot?.coffee || 'Coffee auction' }} · {{ auction.lot?.reference }}</p></div>
                <Link v-if="isAdmin" :href="route('auction.manage.show', auction.id)" class="auction-admin-link">Manage auction</Link>
            </header>

            <div class="auction-profile__layout">
                <div class="auction-profile__main">
                    <section class="auction-card">
                        <div class="auction-section-title"><span class="auction-icon"><el-icon><Coffee /></el-icon></span><div><h2>Coffee and lot</h2><p>Physical lot details linked to this auction</p></div></div>
                        <dl class="auction-details">
                            <div><dt>Lot reference</dt><dd>{{ auction.lot?.reference || '—' }}</dd></div>
                            <div><dt>Coffee</dt><dd>{{ auction.lot?.coffee || '—' }}</dd></div>
                            <div><dt>Grade</dt><dd>{{ auction.lot?.grade || '—' }}</dd></div>
                            <div><dt>Origin</dt><dd>{{ [auction.lot?.origin, auction.lot?.region].filter(Boolean).join(', ') || '—' }}</dd></div>
                            <div><dt>Processing</dt><dd>{{ auction.lot?.process || '—' }}</dd></div>
                            <div v-if="auction.lot?.quality_score !== null && auction.lot?.quality_score !== undefined"><dt>Quality score</dt><dd>{{ auction.lot.quality_score }}</dd></div>
                            <div v-if="auction.lot?.screen"><dt>Screen size</dt><dd>{{ auction.lot.screen }}</dd></div>
                            <div v-if="auction.lot?.moisture !== null && auction.lot?.moisture !== undefined"><dt>Moisture</dt><dd>{{ auction.lot.moisture }}%</dd></div>
                        </dl>
                    </section>

                    <section class="auction-card">
                        <div class="auction-section-title"><span class="auction-icon"><el-icon><Clock /></el-icon></span><div><h2>Bid history</h2><p>{{ auction.bid_count }} valid bid{{ auction.bid_count === 1 ? '' : 's' }} · latest bids first</p></div></div>
                        <div v-if="auction.bids?.length" class="auction-bid-list">
                            <article v-for="(bid, index) in auction.bids" :key="bid.reference || index" class="auction-bid-row"><div><strong>{{ bid.bidder }}</strong><small>{{ date(bid.placed_at) }}</small></div><strong>{{ money(bid.amount) }} / {{ auction.unit }}</strong></article>
                        </div>
                        <div v-else class="auction-empty">No bids have been placed yet.</div>
                    </section>
                </div>

                <aside class="auction-profile__side">
                    <section class="auction-card auction-commercial">
                        <div class="auction-section-title"><span class="auction-icon"><el-icon><Trophy /></el-icon></span><div><h2>Auction terms</h2><p>Seller: {{ auction.seller || '—' }}</p></div></div>
                        <div class="auction-price"><span>Current highest bid</span><strong>{{ auction.highest_bid !== null ? money(auction.highest_bid) : money(auction.starting_price) }}<small> / {{ auction.unit }}</small></strong><small v-if="auction.highest_bid === null">Starting price · no bids yet</small></div>
                        <dl class="auction-details auction-details--single">
                            <div><dt>Quantity</dt><dd>{{ Number(auction.quantity).toLocaleString() }} {{ auction.unit }}</dd></div>
                            <div><dt>Minimum next bid</dt><dd>{{ money(minimumBid) }} / {{ auction.unit }}</dd></div>
                            <div><dt>Opens</dt><dd>{{ date(auction.opens_at) }}</dd></div>
                            <div><dt>Closes</dt><dd>{{ date(auction.closes_at) }}</dd></div>
                            <div><dt>Selling basis</dt><dd>{{ auction.selling_basis || '—' }}</dd></div>
                            <div><dt>Delivery</dt><dd>{{ auction.delivery_location || '—' }}</dd></div>
                            <div v-if="auction.delivery_timeframe"><dt>Delivery timeframe</dt><dd>{{ auction.delivery_timeframe }}</dd></div>
                            <div v-if="auction.payment_terms"><dt>Payment terms</dt><dd>{{ auction.payment_terms }}</dd></div>
                        </dl>
                    </section>

                    <section v-if="canBid" class="auction-card">
                        <div class="auction-section-title"><span class="auction-icon"><el-icon><Coin /></el-icon></span><div><h2>Place a bid</h2><p>Bid for the full auction quantity</p></div></div>
                        <form class="auction-bid-form" @submit.prevent="submitBid">
                            <label>Bid price per {{ auction.unit }}<el-input v-model="form.bid_amount" type="number" :min="minimumBid" :step="auction.bid_increment" /><small class="auction-error" v-if="form.errors.bid_amount">{{ form.errors.bid_amount }}</small></label>
                            <label>Note (optional)<el-input v-model="form.notes" type="textarea" :rows="2" maxlength="1000" show-word-limit /><small class="auction-error" v-if="form.errors.notes">{{ form.errors.notes }}</small></label>
                            <el-button type="primary" native-type="submit" :loading="form.processing">Submit bid</el-button>
                            <small class="auction-error" v-if="form.errors.auction">{{ form.errors.auction }}</small>
                        </form>
                    </section>
                    <section v-else class="auction-card auction-notice">
                        <el-icon><Location /></el-icon>
                        <p v-if="auction.status === 'scheduled'">Bidding opens {{ date(auction.opens_at) }}.</p>
                        <p v-else-if="!['live', 'closing'].includes(auction.status)">This auction is not accepting bids.</p>
                        <p v-else>Your account is not eligible to bid in this auction. Eligible bids require a verified buyer account and, for selected auctions, an invitation.</p>
                    </section>
                </aside>
            </div>
        </main>
    </MainLayout>
</template>

<style scoped>
.auction-profile { display:flex; flex-direction:column; gap:15px; color:var(--dp-on-surface); font-family:var(--dp-font-sans); }
.auction-profile__header { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; }
.auction-back { color:var(--dp-primary); font-size:var(--dp-content-font-size); font-weight:600; text-decoration:none; }
.auction-title-row { display:flex; align-items:center; flex-wrap:wrap; gap:9px; margin-top:5px; }
.auction-profile__header h1 { margin:0; font-size:1.4rem; font-weight:750; }
.auction-profile__header p { margin:4px 0 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.auction-admin-link { color:var(--dp-primary); font-size:var(--dp-content-font-size); font-weight:650; text-decoration:none; }
.auction-profile__layout { display:grid; grid-template-columns:minmax(0,1.7fr) minmax(280px,1fr); gap:14px; align-items:start; }
.auction-profile__main,.auction-profile__side { display:flex; flex-direction:column; gap:14px; min-width:0; }
.auction-card { padding:16px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.auction-section-title { display:flex; align-items:center; gap:9px; margin-bottom:12px; }
.auction-icon { display:grid; place-items:center; width:30px; height:30px; border-radius:7px; background:var(--dp-surface-container); color:var(--dp-primary); }
.auction-section-title h2 { margin:0; font-size:1rem; font-weight:700; }
.auction-section-title p { margin:2px 0 0; color:var(--dp-on-surface-variant); font-size:12px; }
.auction-details { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 16px; margin:0; }
.auction-details--single { grid-template-columns:minmax(0,1fr); }
.auction-details > div { display:flex; justify-content:space-between; gap:10px; padding:8px 0; border-bottom:1px solid var(--dp-outline-variant); }
.auction-details dt { color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.auction-details dd { margin:0; text-align:right; font-size:var(--dp-content-font-size); font-weight:600; overflow-wrap:anywhere; }
.auction-price { display:flex; flex-direction:column; gap:4px; margin-bottom:12px; padding:11px; border-radius:7px; background:var(--dp-surface-container-low); }
.auction-price span,.auction-price > small { color:var(--dp-on-surface-variant); font-size:12px; }
.auction-price strong { font-size:1.25rem; }
.auction-price strong small { color:var(--dp-on-surface-variant); font-size:12px; font-weight:500; }
.auction-bid-list { display:flex; flex-direction:column; }
.auction-bid-row { display:flex; justify-content:space-between; gap:10px; padding:9px 0; border-bottom:1px solid var(--dp-outline-variant); }
.auction-bid-row:last-child { border-bottom:0; }
.auction-bid-row div { display:flex; flex-direction:column; gap:3px; }
.auction-bid-row strong { font-size:var(--dp-content-font-size); }
.auction-bid-row small { color:var(--dp-on-surface-variant); font-size:11px; }
.auction-bid-form { display:flex; flex-direction:column; gap:11px; }
.auction-bid-form label { display:flex; flex-direction:column; gap:5px; font-size:var(--dp-content-font-size); font-weight:600; }
.auction-error { color:var(--dp-error); font-size:12px; font-weight:400; }
.auction-empty { color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.auction-notice { display:flex; gap:8px; align-items:flex-start; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.auction-notice .el-icon { flex:none; margin-top:2px; color:var(--dp-primary); }
.auction-notice p { margin:0; line-height:1.45; }
@media (max-width:850px) { .auction-profile__layout { grid-template-columns:minmax(0,1fr); } }
@media (max-width:560px) { .auction-details { grid-template-columns:minmax(0,1fr); } .auction-profile__header { flex-direction:column; } .auction-card { padding:13px; } }
</style>
