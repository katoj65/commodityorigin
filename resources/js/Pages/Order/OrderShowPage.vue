<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import {
    ArrowLeft, ShoppingCart, Box, Delete, Close, CircleCheck, CircleClose,
    Loading, Van, Check, Files, Message, Phone, Odometer, Coffee, User,
    Coin, Calendar, Timer, Flag, ChatLineSquare, RefreshRight, Search, Shop,
    CopyDocument, WarningFilled,
} from '@element-plus/icons-vue';

const props = defineProps({
    order: { type: Object, required: true },
    authUserId: { type: Number, default: null },
    isAdmin: { type: Boolean, default: false },
});

/* ── Perspective ─────────────────────────────────────────────────────── */
const buyerIsMe = computed(() => props.order.buyer_id === props.authUserId);
const sellerIsMe = computed(() => props.order.seller_id === props.authUserId);
const amParty = computed(() => buyerIsMe.value || sellerIsMe.value);
// The party who originally posted the order: the buyer on a "request",
// the seller on an "offer".
const amCreator = computed(() => (props.order.type === 'offer' ? sellerIsMe.value : buyerIsMe.value));

/* ── Display helpers ─────────────────────────────────────────────────── */
const typeLabel = computed(() => (props.order.type === 'offer' ? 'Offer' : 'Request'));
const typeTone = computed(() => (props.order.type === 'offer' ? 'blue' : 'muted'));

function statusLabel(status) {
    return String(status || 'pending')
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

/* Returns a tone KEY (not a class name) — used to build the badge class
   (`osh-badge--{tone}`). */
function statusTone(status) {
    return {
        open: 'muted',
        pending: 'amber',
        confirmed: 'blue',
        inspection: 'amber',
        processing: 'blue',
        shipped: 'blue',
        delivered: 'green',
        cancelled: 'red',
        withdrawn: 'muted',
    }[status] ?? 'muted';
}

function formatMoney(amount, currency) {
    return `${currency} ${Number(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function formatDate(dateTime) {
    return new Date(dateTime.replace(' ', 'T')).toLocaleDateString('en-US', {
        month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit',
    });
}

/* ── Identity — deterministic initials + palette colour per name, so
   buyer/seller/interested-party rows read as distinct people rather than
   identical grey circles. ─────────────────────────────────────────────── */
const avatarPalette = [
    { bg: '#eef2ff', color: '#4338ca' },
    { bg: '#ecfdf5', color: '#047857' },
    { bg: '#fff7ed', color: '#c2410c' },
    { bg: '#fdf4ff', color: '#a21caf' },
    { bg: '#eff6ff', color: '#1d4ed8' },
    { bg: '#f0fdfa', color: '#0f766e' },
];

function initials(name) {
    const parts = (name || '').trim().split(/\s+/).filter(Boolean);
    return ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || '?';
}

function avatarStyle(name) {
    const str = name || '';
    let hash = 0;
    for (let i = 0; i < str.length; i += 1) hash = (hash * 31 + str.charCodeAt(i)) >>> 0;
    const swatch = avatarPalette[hash % avatarPalette.length];
    return { background: swatch.bg, color: swatch.color };
}

/* ── Copy order number ────────────────────────────────────────────────── */
const orderNumberCopied = ref(false);
let copyResetTimer = null;

function copyOrderNumber() {
    if (!navigator.clipboard) return;

    navigator.clipboard.writeText(props.order.order_number).then(() => {
        orderNumberCopied.value = true;
        clearTimeout(copyResetTimer);
        copyResetTimer = setTimeout(() => { orderNumberCopied.value = false; }, 1500);
    });
}

/* ── Status pipeline ─────────────────────────────────────────────────── */
const steps = [
    {
        key: 'open',
        label: 'Open',
        icon: Box,
        description: () => (props.order.type === 'offer'
            ? 'Waiting for buyers to express interest.'
            : 'Waiting for sellers to express interest.'),
    },
    {
        key: 'pending', label: 'Pending', icon: Timer, description: () => `Waiting on the creator to confirm a ${props.order.type === 'offer' ? 'buyer' : 'seller'}.`,
    },
    {
        key: 'confirmed', label: 'Confirmed', icon: Flag, description: () => 'Waiting on the seller to request an inspection.',
    },
    {
        key: 'inspection',
        label: 'Inspection',
        icon: Search,
        description: () => (props.order.inspection?.buyer_acknowledged_at
            ? "Buyer acknowledged — waiting on admin to confirm it's complete."
            : 'Waiting on the buyer to acknowledge the inspection.'),
    },
    {
        key: 'processing', label: 'Processing', icon: Loading, description: () => 'Coffee is being prepared for shipment.',
    },
    {
        key: 'shipped', label: 'Shipped', icon: Van, description: () => 'Order has shipped and is in transit.',
    },
    {
        key: 'delivered', label: 'Delivered', icon: CircleCheck, description: () => 'Order has been delivered to the buyer.',
    },
];

const checkoutSteps = [
    { key: 'pending', label: 'Order placed', icon: Files, description: () => 'Order is awaiting confirmation.' },
    { key: 'confirmed', label: 'Confirmed', icon: Flag, description: () => 'The order has been confirmed.' },
    { key: 'processing', label: 'Preparing', icon: Loading, description: () => 'Coffee is being prepared for shipment.' },
    { key: 'shipped', label: 'In transit', icon: Van, description: () => 'The shipment is on its way.' },
    { key: 'delivered', label: 'Delivered', icon: CircleCheck, description: () => 'Delivery has been recorded.' },
    { key: 'completed', label: 'Completed', icon: CircleCheck, description: () => 'The order is complete.' },
];

const orderProgressSteps = computed(() => (props.order.items?.length ? checkoutSteps : steps));

const isTerminalAlt = computed(() => ['cancelled', 'withdrawn'].includes(props.order.status));
const currentStepIndex = computed(() => orderProgressSteps.value.findIndex((s) => s.key === props.order.status));

function stepState(idx) {
    if (idx < currentStepIndex.value) return 'done';
    if (idx === currentStepIndex.value) return 'current';
    return 'upcoming';
}

function stepCaption(step, idx) {
    return stepState(idx) === 'done' ? 'Completed' : step.description();
}

/* ── Actions ─────────────────────────────────────────────────────────── */
const sellerFlow = {
    shipped: { label: 'Mark Delivered', next: 'delivered', icon: CircleCheck },
};

const sellerNextStep = computed(() => sellerFlow[props.order.status] ?? null);

/* ── Inspection ──────────────────────────────────────────────────────── */
const inspection = computed(() => props.order.inspection ?? null);
const buyerAcknowledgedInspection = computed(() => !!inspection.value?.buyer_acknowledged_at);
const displayItems = computed(() => {
    if (props.order.items?.length) return props.order.items;

    return props.order.crop_type ? [{
        id: 'legacy-order-line',
        lot_reference: null,
        market_reference: null,
        coffee_description: [props.order.crop_type, props.order.variety, props.order.grade].filter(Boolean).join(' · '),
        quantity: Number(props.order.quantity || 0),
        unit: props.order.unit || 'kg',
        unit_price: Number(props.order.unit_price || 0),
        price_basis: null,
        subtotal: Number(props.order.subtotal ?? props.order.total_amount ?? 0),
    }] : [];
});

const totalQuantityLabel = computed(() => {
    if (!displayItems.value.length) return 'Quantity not recorded';

    const units = [...new Set(displayItems.value.map((item) => item.unit || 'unit'))];
    if (units.length !== 1) return 'Multiple units';

    const quantity = displayItems.value.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
    return `${quantity.toLocaleString('en-US', { maximumFractionDigits: 3 })} ${units[0]}`;
});

function displayMoney(amount, currency = props.order.currency) {
    if (amount === null || amount === undefined || amount === '') return 'Not recorded';

    return currency
        ? formatMoney(amount, currency)
        : Number(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function paymentStatusLabel(status) {
    return status ? status.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()) : 'Not recorded';
}

function requestInspection() {
    router.post(route('orders.inspections.store', props.order.id), {}, { preserveScroll: true });
}

function acknowledgeInspection() {
    if (!inspection.value) return;

    router.post(route('orders.inspections.acknowledge', [props.order.id, inspection.value.id]), {}, { preserveScroll: true });
}

function completeInspection() {
    if (!inspection.value) return;

    router.post(route('orders.inspections.complete', [props.order.id, inspection.value.id]), {}, { preserveScroll: true });
}

/* ── Interest / confirmation ──────────────────────────────────────────── */
const counterpartyLabel = computed(() => (props.order.type === 'offer' ? 'Buyer' : 'Seller'));
const intents = computed(() => props.order.intents ?? []);
const isAcceptingIntent = computed(() => ['open', 'pending'].includes(props.order.status));
const selectedIntent = ref(null);
const intentReviewOpen = ref(false);

function openIntentReview(intent) {
    selectedIntent.value = intent;
    intentReviewOpen.value = true;
}

function confirmSelectedIntent() {
    if (!selectedIntent.value) return;

    router.post(route('orders.intents.confirm', [props.order.id, selectedIntent.value.id]), {}, {
        preserveScroll: true,
        onSuccess: () => { intentReviewOpen.value = false; },
    });
}

function expressInterest() {
    router.post(route('orders.intents.store', props.order.id), {}, { preserveScroll: true });
}

const withdrawIntentOpen = ref(false);

function requestWithdrawIntent() {
    withdrawIntentOpen.value = true;
}

function confirmWithdrawIntent() {
    router.delete(route('orders.intents.destroy', [props.order.id, props.order.my_intent_id]), { preserveScroll: true });
}

function updateStatus(status) {
    router.patch(route('orders.update', props.order.id), { status }, { preserveScroll: true });
}

const confirmCancelOpen = ref(false);
const withdrawOpen = ref(false);

function requestCancel() {
    confirmCancelOpen.value = true;
}

function requestWithdraw() {
    withdrawOpen.value = true;
}

function confirmCancel() {
    updateStatus('cancelled');
}

function confirmWithdraw() {
    router.post(route('orders.withdraw', props.order.id), {}, { preserveScroll: true });
}

function repostOrder() {
    router.post(route('orders.repost', props.order.id), {}, { preserveScroll: true });
}

const primaryAction = computed(() => {
    const o = props.order;

    if (isAcceptingIntent.value) {
        if (amCreator.value || o.my_intent_id) return null;
        return { label: 'Express Interest', icon: ShoppingCart, handler: expressInterest };
    }

    if (o.status === 'cancelled' && amCreator.value) {
        return {
            label: `Repost as New ${typeLabel.value}`, icon: RefreshRight, handler: repostOrder,
        };
    }

    if (o.status === 'confirmed' && sellerIsMe.value) {
        return { label: 'Request Inspection', icon: Search, handler: requestInspection };
    }

    if (o.status === 'inspection') {
        if (buyerIsMe.value && !buyerAcknowledgedInspection.value) {
            return { label: 'Acknowledge Inspection', icon: CircleCheck, handler: acknowledgeInspection };
        }
        if (props.isAdmin && buyerAcknowledgedInspection.value) {
            return { label: 'Confirm Inspection Complete', icon: CircleCheck, handler: completeInspection };
        }
    }

    if (o.status === 'processing' && props.isAdmin) {
        return { label: 'Activate Shipping', icon: Van, handler: () => updateStatus('shipped') };
    }

    if (sellerIsMe.value && sellerNextStep.value) {
        return {
            label: sellerNextStep.value.label,
            icon: sellerNextStep.value.icon,
            handler: () => updateStatus(sellerNextStep.value.next),
        };
    }

    return null;
});

const secondaryAction = computed(() => {
    const o = props.order;

    if (isAcceptingIntent.value) {
        if (amCreator.value) {
            return { label: `Withdraw ${typeLabel.value}`, icon: Delete, handler: requestWithdraw };
        }
        if (o.my_intent_id) {
            return { label: 'Withdraw Interest', icon: Delete, handler: requestWithdrawIntent };
        }
        return null;
    }

    if (buyerIsMe.value && o.status === 'confirmed') {
        return { label: 'Cancel Order', icon: Close, handler: requestCancel };
    }

    return null;
});

const noActionLockBadge = computed(() => {
    if (primaryAction.value || secondaryAction.value) return null;

    if (props.order.status === 'inspection') return { label: 'Under Inspection', icon: Search };
    if (props.order.status === 'processing') return { label: 'Processing', icon: Van };

    return null;
});

const noActionsMessage = computed(() => {
    if (primaryAction.value || secondaryAction.value || noActionLockBadge.value) return null;

    return amParty.value
        ? 'No actions available for this order right now.'
        : "You're viewing this publicly. No actions available.";
});
</script>

<template>
    <MainLayout :title="`Order ${order.order_reference || order.order_number}`">
        <Head :title="`Order ${order.order_reference || order.order_number}`" />

        <div class="od-page">
            <header class="od-card od-header">
                <div class="od-header__main">
                    <div class="od-stack-xs">
                        <nav aria-label="Breadcrumb" class="od-breadcrumb">
                            <Link :href="route('orders.index')">Orders</Link>
                            <span>/</span>
                            <strong>Order details</strong>
                        </nav>
                        <div class="od-title-row">
                            <h1 class="od-title">Order details</h1>
                            <span class="od-status-pill" :class="`is-${statusTone(order.status)}`">
                                <span class="od-status-dot"></span>{{ statusLabel(order.status) }}
                            </span>
                        </div>
                        <div class="od-meta-row">
                            <span class="od-reference"><small>Reference:</small> <strong class="od-mono">{{ order.order_reference || order.order_number }}</strong>
                                <button type="button" class="od-copy-btn" :title="orderNumberCopied ? 'Copied' : 'Copy order reference'" @click="copyOrderNumber">
                                    <el-icon><component :is="orderNumberCopied ? Check : CopyDocument" /></el-icon>
                                </button>
                            </span>
                            <span class="od-muted">·</span>
                            <span>Placed {{ order.created_at ? formatDate(order.created_at) : 'date not recorded' }}</span>
                        </div>
                    </div>
                    <div v-if="primaryAction || secondaryAction || noActionLockBadge || noActionsMessage" class="od-actions no-print">
                        <button v-if="primaryAction" type="button" class="od-btn od-btn--primary" @click="primaryAction.handler">
                            <el-icon><component :is="primaryAction.icon" /></el-icon>{{ primaryAction.label }}
                        </button>
                        <button v-if="secondaryAction" type="button" class="od-btn od-btn--secondary" @click="secondaryAction.handler">
                            <el-icon><component :is="secondaryAction.icon" /></el-icon>{{ secondaryAction.label }}
                        </button>
                        <span v-if="noActionLockBadge" class="od-chip">{{ noActionLockBadge.label }}</span>
                        <span v-if="noActionsMessage" class="od-muted-xs">{{ noActionsMessage }}</span>
                    </div>
                </div>
            </header>

            <section class="od-card od-progress-card" aria-label="Order progress">
                <div v-if="isTerminalAlt" class="od-terminal-state" :class="`is-${statusTone(order.status)}`">
                    <el-icon><component :is="order.status === 'cancelled' ? CircleClose : Delete" /></el-icon>
                    <span>This order is {{ statusLabel(order.status) }}<template v-if="order.updated_at"> · Updated {{ formatDate(order.updated_at) }}</template>.</span>
                </div>
                <div v-else class="od-steps">
                    <div v-for="(step, index) in orderProgressSteps" :key="step.key" class="od-step" :class="`is-${stepState(index)}`">
                        <div class="od-step__badge">
                            <el-icon v-if="stepState(index) === 'done'"><Check /></el-icon>
                            <el-icon v-else><component :is="step.icon" /></el-icon>
                        </div>
                        <div class="od-stack-2xs">
                            <span class="od-step__label">{{ step.label }}</span>
                            <span class="od-step__detail">{{ stepCaption(step, index) }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="od-grid-2">
                <article class="od-card od-party-card">
                    <div class="od-party-card__head"><span class="od-micro-label"><el-icon><User /></el-icon> Buyer</span><span v-if="buyerIsMe" class="od-chip is-primary">You</span></div>
                    <div class="od-stack-2xs">
                        <h2 class="od-party-title">{{ order.buyer_name || 'Buyer not assigned' }}</h2>
                        <p v-if="order.buyer_email" class="od-party-contact">{{ order.buyer_email }}</p>
                        <p v-if="order.buyer_phone" class="od-muted-xs">{{ order.buyer_phone }}</p>
                        <p v-if="!order.buyer_email && !order.buyer_phone" class="od-muted-xs">Contact details are not recorded.</p>
                    </div>
                </article>
                <article class="od-card od-party-card">
                    <div class="od-party-card__head"><span class="od-micro-label"><el-icon><Shop /></el-icon> Seller</span><span v-if="sellerIsMe" class="od-chip is-primary">You</span></div>
                    <div class="od-stack-2xs">
                        <h2 class="od-party-title">{{ order.seller_name || 'Seller not assigned' }}</h2>
                        <p v-if="order.seller_email" class="od-party-contact">{{ order.seller_email }}</p>
                        <p v-if="order.seller_phone" class="od-muted-xs">{{ order.seller_phone }}</p>
                        <p v-if="!order.seller_email && !order.seller_phone" class="od-muted-xs">Contact details are not recorded.</p>
                    </div>
                </article>
            </section>

            <section class="od-card od-section">
                <div class="od-section__head">
                    <h2 class="od-section__title"><el-icon><Coffee /></el-icon> Purchased coffee</h2>
                    <span class="od-muted-xs">{{ displayItems.length }} {{ displayItems.length === 1 ? 'item' : 'items' }} · {{ totalQuantityLabel }}</span>
                </div>
                <div class="od-table-wrap">
                    <table class="od-table">
                        <thead><tr><th>Coffee / lot</th><th>References</th><th>Quantity</th><th>Unit price</th><th>Price basis</th><th class="is-right">Subtotal</th></tr></thead>
                        <tbody>
                            <tr v-for="item in displayItems" :key="item.id">
                                <td><strong>{{ item.coffee_description || 'Coffee description not recorded' }}</strong></td>
                                <td><span class="od-primary is-semibold">{{ item.lot_reference || 'Lot not recorded' }}</span><small v-if="item.market_reference" class="od-table-sub">Listing {{ item.market_reference }}</small></td>
                                <td>{{ Number(item.quantity || 0).toLocaleString('en-US', { maximumFractionDigits: 3 }) }} {{ item.unit || 'unit' }}</td>
                                <td>{{ displayMoney(item.unit_price) }} / {{ item.unit || 'unit' }}</td>
                                <td>{{ item.price_basis || 'Not recorded' }}</td>
                                <td class="is-right is-bold">{{ displayMoney(item.subtotal) }}</td>
                            </tr>
                            <tr v-if="!displayItems.length"><td colspan="6" class="od-empty-row">No coffee items are recorded for this order.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section v-if="amCreator && intents.length" class="od-card od-review-card">
                <div class="od-section__head od-section__head--plain">
                    <h2 class="od-section__title"><el-icon><User /></el-icon> Interested {{ counterpartyLabel }}s</h2>
                    <span class="od-chip">Needs your review</span>
                </div>
                <div class="od-intent-list">
                    <div v-for="intent in intents" :key="intent.id" class="od-intent-row">
                        <div class="od-intent-identity"><span class="osh-avatar" :style="avatarStyle(intent.user_name)">{{ initials(intent.user_name) }}</span><div><strong>{{ intent.user_name }}</strong><small>{{ intent.profile.role || 'Trader' }}</small></div></div>
                        <div class="od-intent-stats"><span>{{ intent.history.completed }} completed</span><span v-if="intent.history.cancelled">{{ intent.history.cancelled }} cancelled</span></div>
                        <button type="button" class="od-btn od-btn--secondary" @click="openIntentReview(intent)"><el-icon><CircleCheck /></el-icon>Review &amp; confirm</button>
                    </div>
                </div>
            </section>

            <section class="od-summary-grid">
                <article class="od-card od-info-card od-col-5">
                    <div class="od-info-card__head"><el-icon class="od-primary"><Van /></el-icon><h2 class="od-section__title">Delivery information</h2></div>
                    <dl class="od-dl">
                        <div><dt>Delivery method</dt><dd>{{ order.delivery_method || 'Not recorded' }}</dd></div>
                        <div><dt>Delivery address</dt><dd>{{ order.delivery_address || 'Not recorded' }}</dd></div>
                        <div><dt>Country</dt><dd>{{ order.delivery_country || 'Not recorded' }}</dd></div>
                        <div><dt>Delivery contact</dt><dd>{{ order.delivery_contact || 'Not recorded' }}</dd></div>
                        <div><dt>Incoterm</dt><dd>{{ order.incoterm || 'Not recorded' }}</dd></div>
                        <div><dt>Expected delivery</dt><dd>{{ order.expected_delivery_date || 'Not recorded' }}</dd></div>
                        <div><dt>Actual delivery</dt><dd>{{ order.actual_delivery_date || 'Not recorded' }}</dd></div>
                    </dl>
                </article>

                <article class="od-card od-info-card od-col-4">
                    <div class="od-info-card__head"><el-icon class="od-primary"><Coin /></el-icon><h2 class="od-section__title">Payment information</h2></div>
                    <dl class="od-dl">
                        <div><dt>Payment status</dt><dd>{{ paymentStatusLabel(order.payment_status) }}</dd></div>
                        <div v-if="order.payment_reference"><dt>Payment reference</dt><dd>{{ order.payment_reference }} · DEMO</dd></div>
                        <div v-if="order.payment_confirmed_at"><dt>Payment confirmed</dt><dd>{{ formatDate(order.payment_confirmed_at) }}</dd></div>
                        <div v-if="order.settlement"><dt>Seller settlement</dt><dd>{{ order.settlement.status }} · {{ order.settlement.reference }}</dd></div>
                        <div v-if="order.settlement?.scheduled_at"><dt>Settlement scheduled</dt><dd>{{ formatDate(order.settlement.scheduled_at) }}</dd></div>
                        <div v-if="order.settlement?.settled_at"><dt>Simulated settlement processed</dt><dd>{{ formatDate(order.settlement.settled_at) }} · no money transferred</dd></div>
                        <div><dt>Payment terms</dt><dd>{{ order.payment_terms || 'Not recorded' }}</dd></div>
                        <div><dt>Currency</dt><dd>{{ order.currency || 'Not recorded' }}</dd></div>
                    </dl>
                </article>

                <aside class="od-card od-finance-card od-col-3">
                    <div class="od-stack-sm">
                        <h2 class="od-section__title"><el-icon><Coin /></el-icon> Financial summary</h2>
                        <dl class="od-dl">
                            <div><dt>Subtotal</dt><dd>{{ displayMoney(order.subtotal) }}</dd></div>
                            <div><dt>Delivery cost</dt><dd>{{ displayMoney(order.delivery_cost) }}</dd></div>
                            <div><dt>Other charges</dt><dd>{{ displayMoney(order.other_charges) }}</dd></div>
                        </dl>
                    </div>
                    <div class="od-finance-card__foot"><div class="od-finance-total"><span>Total amount</span><strong>{{ displayMoney(order.total_amount) }}</strong></div><span class="od-finance-meta">{{ order.currency || 'Currency not recorded' }}</span></div>
                </aside>
            </section>

            <section v-if="order.buyer_notes || order.seller_notes || order.confirmed_at || order.completed_at || order.cancelled_at" class="od-card od-info-card">
                <div class="od-info-card__head"><el-icon class="od-primary"><Files /></el-icon><h2 class="od-section__title">Notes and order dates</h2></div>
                <div v-if="order.buyer_notes || order.seller_notes" class="od-grid-2">
                    <div v-if="order.buyer_notes" class="od-note-box"><span class="od-micro-label">Buyer notes</span><p class="od-note-text">{{ order.buyer_notes }}</p></div>
                    <div v-if="order.seller_notes" class="od-note-box"><span class="od-micro-label">Seller notes</span><p class="od-note-text">{{ order.seller_notes }}</p></div>
                </div>
                <div class="od-dates-row">
                    <div v-if="order.confirmed_at"><span>Confirmed</span><strong>{{ formatDate(order.confirmed_at) }}</strong></div>
                    <div v-if="order.completed_at"><span>Completed</span><strong>{{ formatDate(order.completed_at) }}</strong></div>
                    <div v-if="order.cancelled_at"><span>Cancelled</span><strong>{{ formatDate(order.cancelled_at) }}</strong></div>
                </div>
            </section>
        </div>

        <ConfirmDialog
            v-model="confirmCancelOpen"
            title="Cancel Order"
            :message="`Cancel ${order.order_number}? This can't be undone.`"
            confirm-text="Cancel Order"
            :icon="'warning'"
            @confirm="confirmCancel"
        />

        <ConfirmDialog
            v-model="withdrawOpen"
            title="Withdraw Order"
            :message="`Withdraw ${order.order_number}? This can't be undone.`"
            confirm-text="Withdraw"
            @confirm="confirmWithdraw"
        />

        <ConfirmDialog
            v-model="withdrawIntentOpen"
            title="Withdraw Interest"
            :message="`Withdraw your interest in ${order.order_number}? You can express interest again later if it's still open.`"
            confirm-text="Withdraw"
            @confirm="confirmWithdrawIntent"
        />

        <!-- ── Interested-party review / confirm modal ──────────────────── -->
        <el-dialog
            v-model="intentReviewOpen"
            width="520px"
            destroy-on-close
            align-center
            :show-close="true"
            class="osh-review-modal"
        >
            <template #header>
                <div class="osh-review-head">
                    <div class="osh-avatar osh-avatar--lg" :style="avatarStyle(selectedIntent?.user_name)">{{ initials(selectedIntent?.user_name) }}</div>
                    <div>
                        <div class="osh-review-eyebrow">Confirm This {{ counterpartyLabel }}</div>
                        <div class="osh-review-title">{{ selectedIntent?.user_name }}</div>
                    </div>
                </div>
            </template>

            <div v-if="selectedIntent" class="osh-review-body">
                <div class="osh-review-section">
                    <h4 class="osh-review-section__title">Profile</h4>
                    <div class="osh-review-row">
                        <span class="osh-review-row__label">Role</span>
                        <span class="osh-review-row__value">{{ selectedIntent.profile.role || '—' }}</span>
                    </div>
                    <div class="osh-review-row">
                        <span class="osh-review-row__label">Verified</span>
                        <span
                            class="osh-review-verified"
                            :class="{ 'osh-review-verified--yes': selectedIntent.profile.email_verified }"
                        >
                            {{ selectedIntent.profile.email_verified ? 'Verified' : 'Unverified' }}
                        </span>
                    </div>
                    <div class="osh-review-row">
                        <span class="osh-review-row__label">Member Since</span>
                        <span class="osh-review-row__value">{{ selectedIntent.profile.member_since || '—' }}</span>
                    </div>
                </div>

                <div class="osh-review-section">
                    <h4 class="osh-review-section__title">Company Information</h4>
                    <p class="osh-review-bio">{{ selectedIntent.profile.bio || 'No company information provided.' }}</p>
                    <div v-if="selectedIntent.profile.location" class="osh-review-row">
                        <span class="osh-review-row__label">Location</span>
                        <span class="osh-review-row__value">{{ selectedIntent.profile.location }}</span>
                    </div>
                </div>

                <div class="osh-review-section">
                    <h4 class="osh-review-section__title">Trade History</h4>
                    <div class="osh-review-stats">
                        <div class="osh-review-stat">
                            <strong>{{ selectedIntent.history.completed }}</strong>
                            <span>Completed</span>
                        </div>
                        <div class="osh-review-stat">
                            <strong>{{ selectedIntent.history.active }}</strong>
                            <span>Active</span>
                        </div>
                        <div class="osh-review-stat">
                            <strong>{{ selectedIntent.history.cancelled }}</strong>
                            <span>Cancelled</span>
                        </div>
                    </div>
                </div>
            </div>

            <template #footer>
                <div class="osh-review-footer">
                    <button type="button" class="osh-review-btn osh-review-btn--primary" @click="confirmSelectedIntent">
                        <el-icon :size="14"><CircleCheck /></el-icon> Confirm {{ counterpartyLabel }}
                    </button>
                </div>
            </template>
        </el-dialog>
    </MainLayout>
</template>

<style scoped>
.od-page {
    --card-border: var(--dp-outline-variant, #E5E7EB);
    --radius-card: var(--dp-card-radius, 6px);
    --radius-control: 6px;
    display: flex;
    flex-direction: column;
    gap: var(--dp-page-section-gap, 16px);
    color: var(--dp-on-surface, #121516);
    font-family: var(--dp-font-sans, Inter, system-ui, sans-serif);
    font-size: var(--dp-content-font-size, 0.8125rem);
    font-variant-numeric: tabular-nums;
}
.od-page *, .od-page *::before, .od-page *::after { box-sizing: border-box; }
.od-card { min-width: 0; background: var(--dp-surface-container-lowest, #fff); border: 1px solid var(--dp-outline-variant, #E5E7EB); border-radius: var(--dp-card-radius, 6px); box-shadow: var(--dp-card-shadow, none); }
.od-header { padding: var(--dp-card-content-padding, 16px); }
.od-header__main { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.od-stack-xs, .od-stack-sm, .od-stack-2xs { display: flex; flex-direction: column; }
.od-stack-xs { gap: 6px; }.od-stack-sm { gap: 10px; }.od-stack-2xs { gap: 2px; }
.od-breadcrumb, .od-title-row, .od-meta-row, .od-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.od-breadcrumb { color: var(--dp-on-surface-variant, #4B5457); font-size: .75rem; font-weight: 600; }
.od-breadcrumb a { color: inherit; text-decoration: none; }.od-breadcrumb a:hover { color: var(--dp-primary, #000000); }.od-breadcrumb strong { color: var(--dp-on-surface, #121516); }
.od-title { margin: 0; font-size: 1.5rem; font-weight: 800; letter-spacing: -.015em; line-height: 1.27; }
.od-meta-row { gap: 10px; color: var(--dp-on-surface-variant, #4B5457); font-size: .78rem; }.od-meta-row small { color: var(--dp-outline, #6F7677); }.od-meta-row strong { color: var(--dp-on-surface, #121516); }
.od-reference { display: inline-flex; align-items: center; gap: 5px; }
.od-copy-btn { display: inline-flex; align-items: center; justify-content: center; width: 23px; height: 23px; padding: 0; border: 1px solid var(--dp-outline-variant, #E5E7EB); border-radius: 5px; background: var(--dp-surface-container-lowest, #fff); color: var(--dp-on-surface-variant, #4B5457); cursor: pointer; }.od-copy-btn:hover { background: var(--dp-surface-container-low, #F5F6F7); }
.od-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
.od-status-pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: var(--dp-surface-container-low, #F5F6F7); color: var(--dp-on-surface-variant, #4B5457); font-size: .75rem; font-weight: 700; }
.od-status-dot { width: 6px; height: 6px; flex: 0 0 auto; border-radius: 50%; background: var(--status-dot, #747b78); }
.od-status-pill.is-green { --status-dot: #15803d; }.od-status-pill.is-amber { --status-dot: #a16207; }.od-status-pill.is-red { --status-dot: #b91c1c; }.od-status-pill.is-blue { --status-dot: #2563eb; }
.od-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 36px; padding: 8px 14px; border: 1px solid var(--dp-outline-variant, #E5E7EB); border-radius: var(--radius-control); font-family: inherit; font-size: .78rem; font-weight: 700; line-height: 1.25; cursor: pointer; transition: background-color 150ms ease, transform 120ms ease; }
.od-btn:active { transform: scale(.98); }.od-btn--secondary { background: var(--dp-surface-container-lowest, #fff); color: var(--dp-on-surface, #121516); }.od-btn--secondary:hover { background: var(--dp-surface-container-low, #F5F6F7); }.od-btn--primary { background: var(--dp-primary, #000000); border-color: var(--dp-primary, #000000); color: var(--dp-on-primary, #fff); }.od-btn--primary:hover { background: var(--dp-primary-container, #262626); }
.od-progress-card { padding: 18px 20px; }.od-steps { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.od-step { display: flex; align-items: flex-start; gap: 10px; min-width: 0; }.od-step.is-upcoming { opacity: .58; }
.od-step__badge { display: flex; align-items: center; justify-content: center; width: 28px; height: 28px; flex: 0 0 auto; border-radius: 50%; background: var(--dp-surface-container-high, #E5E7EB); color: var(--dp-on-surface-variant, #4B5457); }
.od-step.is-done .od-step__badge { background: var(--dp-primary-fixed, #F1F2F3); color: var(--dp-on-primary-fixed, #121516); }.od-step.is-current .od-step__badge { background: var(--dp-secondary-container, #E5FAE7); color: var(--dp-on-secondary-fixed, #12310F); }
.od-step__label { color: var(--dp-on-surface, #121516); font-size: .8rem; font-weight: 700; }.od-step__detail { color: var(--dp-on-surface-variant, #4B5457); font-size: .72rem; line-height: 1.4; }
.od-terminal-state { display: flex; align-items: center; gap: 9px; color: var(--dp-on-surface-variant, #4B5457); font-size: .84rem; font-weight: 600; }.od-terminal-state.is-red { color: #b91c1c; }
.od-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: var(--dp-card-gap, 12px); }.od-party-card { display: flex; flex-direction: column; gap: 10px; padding: var(--dp-card-content-padding, 16px); }
.od-party-card__head, .od-section__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }.od-party-title { margin: 0; font-size: 1rem; font-weight: 700; }.od-party-contact { margin: 0; color: var(--dp-on-surface-variant, #4B5457); font-size: .84rem; font-weight: 600; }
.od-micro-label { display: inline-flex; align-items: center; gap: 5px; color: var(--dp-outline, #6F7677); font-size: .68rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }.od-micro-label :deep(.el-icon) { font-size: 14px; }.od-chip { padding: 3px 8px; border-radius: var(--radius-control); background: var(--dp-surface-container-low, #F5F6F7); color: var(--dp-on-surface-variant, #4B5457); font-size: .7rem; font-weight: 700; }.od-chip.is-primary { background: var(--dp-primary-fixed, #F1F2F3); color: var(--dp-on-primary-fixed, #121516); }
.od-section { overflow: hidden; }.od-section__head { padding: 14px 20px; background: color-mix(in srgb, var(--dp-surface-container-low, #F5F6F7) 65%, transparent); border-bottom: 1px solid var(--card-border); }.od-section__head--plain { padding: 0; border: 0; background: transparent; }.od-section__title { display: flex; align-items: center; gap: 8px; margin: 0; color: var(--dp-on-surface, #121516); font-size: .95rem; font-weight: 750; }.od-section__title :deep(.el-icon) { color: var(--dp-primary, #000000); }
.od-table-wrap { overflow-x: auto; }.od-table { width: 100%; border-collapse: collapse; text-align: left; font-size: .82rem; }.od-table th { padding: 11px 16px; background: color-mix(in srgb, var(--dp-surface-container-low, #F5F6F7) 45%, transparent); color: var(--dp-on-surface-variant, #4B5457); font-size: .68rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; white-space: nowrap; }.od-table td { padding: 13px 16px; border-top: 1px solid var(--card-border); vertical-align: top; }.od-table tbody tr:hover { background: color-mix(in srgb, var(--dp-surface-container-low, #F5F6F7) 50%, transparent); }.od-table td strong { color: var(--dp-on-surface, #121516); }.od-table-sub { display: block; margin-top: 4px; color: var(--dp-on-surface-variant, #4B5457); font-size: .72rem; }.od-empty-row { padding: 22px !important; color: var(--dp-on-surface-variant, #4B5457); text-align: center; }.od-primary { color: var(--dp-primary, #000000); }.is-semibold { font-weight: 600; }.is-bold { font-weight: 700; }.is-right { text-align: right; }.od-muted-xs { margin: 0; color: var(--dp-on-surface-variant, #4B5457); font-size: .74rem; }
.od-summary-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: var(--dp-card-gap, 12px); align-items: stretch; }.od-col-5 { grid-column: span 5; }.od-col-4 { grid-column: span 4; }.od-col-3 { grid-column: span 3; }.od-info-card { display: flex; flex-direction: column; gap: 14px; padding: var(--dp-card-content-padding, 16px); }.od-info-card__head { display: flex; align-items: center; gap: 8px; }.od-dl { display: flex; flex-direction: column; gap: 10px; margin: 0; font-size: .8125rem; }.od-dl div { display: flex; justify-content: space-between; gap: 14px; }.od-dl dt { flex: 0 0 auto; color: var(--dp-on-surface-variant, #4B5457); }.od-dl dd { min-width: 0; margin: 0; color: var(--dp-on-surface, #121516); text-align: right; overflow-wrap: anywhere; }
.od-finance-card { display: flex; flex-direction: column; justify-content: space-between; gap: 16px; padding: var(--dp-card-content-padding, 16px); background: var(--dp-surface-container-low, #F5F6F7); }.od-finance-card__foot { display: flex; flex-direction: column; gap: 8px; padding-top: 12px; border-top: 1px solid var(--dp-outline-variant, #E5E7EB); }.od-finance-total, .od-finance-meta { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }.od-finance-total { font-size: .8rem; font-weight: 700; }.od-finance-total strong { color: var(--dp-primary, #000000); font-size: 1.2rem; font-weight: 800; }.od-finance-meta { color: var(--dp-on-surface-variant, #4B5457); font-size: .72rem; }
.od-note-box { display: flex; flex-direction: column; gap: 4px; padding: 12px 14px; border-radius: var(--radius-control); background: color-mix(in srgb, var(--dp-surface-container-low, #F5F6F7) 70%, transparent); }.od-note-text { margin: 0; color: var(--dp-on-surface, #121516); font-size: .8rem; line-height: 1.5; white-space: pre-line; }.od-dates-row { display: flex; flex-wrap: wrap; gap: 12px 28px; padding-top: 6px; font-size: .78rem; }.od-dates-row > div { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }.od-dates-row span { color: var(--dp-on-surface-variant, #4B5457); }
.od-review-card { padding: 18px 20px; }.od-intent-list { display: flex; flex-direction: column; gap: 10px; margin-top: 14px; }.od-intent-row { display: flex; align-items: center; gap: 14px; padding: 12px 14px; border: 1px solid var(--card-border); border-radius: var(--radius-control); }.od-intent-identity { display: flex; align-items: center; gap: 10px; flex: 1; min-width: 0; }.od-intent-identity > div { display: grid; gap: 2px; }.od-intent-identity strong { font-size: .84rem; }.od-intent-identity small, .od-intent-stats { color: var(--dp-on-surface-variant, #4B5457); font-size: .74rem; }.od-intent-stats { display: flex; gap: 10px; }
.osh-avatar { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; flex: 0 0 auto; border-radius: 50%; font-size: .64rem; font-weight: 800; }
:deep(.el-dialog.osh-review-modal) { background: #fff; border: 1px solid #E5E7EB; border-radius: 8px; padding: 0; overflow: hidden; }.osh-review-head { display: flex; align-items: center; gap: 12px; padding: 18px 22px; border-bottom: 1px solid #e5e7eb; }.osh-review-eyebrow { color: #6F7677; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }.osh-review-title { color: #121516; font-size: 15px; font-weight: 700; }.osh-review-body { display: flex; flex-direction: column; gap: 18px; max-height: 60vh; overflow-y: auto; padding: 18px 22px; }.osh-review-section__title { margin: 0 0 8px; color: #6F7677; font-size: 12px; font-weight: 700; text-transform: uppercase; }.osh-review-row { display: flex; justify-content: space-between; gap: 12px; padding: 7px 0; border-bottom: 1px solid #f1f2f3; font-size: 13px; }.osh-review-row__label { color: #6F7677; font-weight: 600; }.osh-review-row__value { color: #121516; font-weight: 600; }.osh-review-verified { padding: 2px 8px; border-radius: 999px; background: #E5E7EB; font-size: 11px; font-weight: 700; }.osh-review-verified--yes { background: #F1F2F3; color: #121516; }.osh-review-bio { margin: 0 0 8px; color: #4B5457; font-size: 13px; line-height: 1.6; }.osh-review-stats { display: flex; gap: 10px; }.osh-review-stat { display: flex; flex: 1; flex-direction: column; align-items: center; gap: 2px; padding: 12px 8px; border: 1px solid #E5E7EB; border-radius: 6px; background: #F5F6F7; }.osh-review-footer { padding: 14px 22px; text-align: right; }.osh-review-btn { display: inline-flex; align-items: center; gap: 6px; min-height: 36px; padding: 8px 14px; border: 0; border-radius: 6px; background: #000000; color: #fff; font: inherit; font-size: .8rem; font-weight: 700; cursor: pointer; }
@media (max-width: 1120px) { .od-col-5, .od-col-4, .od-col-3 { grid-column: span 12; } }
@media (max-width: 768px) { .od-steps, .od-grid-2 { grid-template-columns: 1fr; }.od-intent-row { align-items: flex-start; flex-direction: column; }.od-intent-stats { flex-wrap: wrap; } }
@media (max-width: 640px) { .od-header { padding: 16px; }.od-title { font-size: 1.4rem; }.od-actions, .od-actions .od-btn { width: 100%; }.od-section__head { padding: 12px 14px; }.od-table { min-width: 680px; }.od-summary-grid { gap: 12px; }.od-info-card, .od-finance-card { padding: 16px; } }
@media print { .no-print { display: none !important; }.od-page { gap: 10px; }.od-card { box-shadow: none; } }
</style>
