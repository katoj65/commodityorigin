<script setup>
import { computed, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import MainLayout from '@/Layouts/MainLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    orders: { type: Array, default: () => [] },
    openOrders: { type: Array, default: () => [] },
    authUserId: { type: Number, default: null },
    isAdmin: { type: Boolean, default: false },
    demoPaymentSuccess: { type: Object, default: null },
});

const activeTab = ref('all');
const cancelOrderOpen = ref(false);
const orderToCancel = ref(null);
const corridor = ref({
    badge: 'East Africa Corridor Active',
    sessionId: 'STAN-UG-9982',
    greeting: 'Good morning, Moses',
    subtitle: 'Review orders you placed, received, and can respond to across the marketplace.',
});

const activeTrades = computed(() => [...props.orders, ...props.openOrders].map((order) => ({
    id: order.id,
    isPurchase: order.buyer_id === props.authUserId,
    isSale: order.seller_id === props.authUserId,
    code: order.order_reference || order.order_number || `ORD-${order.id}`,
    grade: order.items?.map((item) => [item.coffee_description, item.market_reference].filter(Boolean).join(' · ')).filter(Boolean).join(' / ') || [order.crop_type, order.variety, order.grade].filter(Boolean).join(' · ') || 'Coffee order',
    counterparty: order.buyer_id === props.authUserId ? (order.seller_name || 'Seller pending') : order.seller_id === props.authUserId ? (order.buyer_name || 'Buyer pending') : (order.buyer_name || order.seller_name || 'Marketplace order'),
    volume: order.items?.length
        ? [...order.items.reduce((groups, item) => groups.set(item.unit || 'kg', (groups.get(item.unit || 'kg') || 0) + Number(item.quantity || 0)), new Map())].map(([unit, quantity]) => `${quantity.toLocaleString()} ${unit}`).join(' · ')
        : (order.quantity != null ? `${Number(order.quantity).toLocaleString()} ${order.unit || 'kg'}` : '—'),
    grossValue: order.total_amount != null ? `${order.currency || 'USD'} ${Number(order.total_amount).toLocaleString()}` : '—',
    milestone: order.status || 'Unknown',
    paymentStatus: order.payment_status ? `${order.payment_status}${order.is_demo_payment ? ' (DEMO)' : ''}` : 'Not recorded',
    paymentReference: order.payment_reference || null,
    settlementStatus: order.settlement ? `${order.settlement.status}${order.settlement.is_demo ? ' (DEMO)' : ''}` : 'Not scheduled',
    settlementScheduledAt: order.settlement?.scheduled_at || null,
})));

onMounted(() => {
    if (props.demoPaymentSuccess?.reference) {
        ElNotification({
            title: 'Demo transaction successful',
            message: `${props.demoPaymentSuccess.message} Payment ${props.demoPaymentSuccess.reference}.`,
            type: 'success',
            duration: 6500,
        });
    }
});

const visibleOrders = computed(() => {
    if (activeTab.value === 'purchases') return activeTrades.value.filter((order) => order.isPurchase);
    if (activeTab.value === 'sales') return activeTrades.value.filter((order) => order.isSale);
    if (activeTab.value === 'archived') return activeTrades.value.filter((order) => (order.isPurchase || order.isSale) && ['delivered', 'cancelled', 'withdrawn'].includes(order.milestone));
    return activeTrades.value;
});

const purchaseCount = computed(() => props.orders.filter((order) => order.buyer_id === props.authUserId).length);
const salesCount = computed(() => props.orders.filter((order) => order.seller_id === props.authUserId).length);
const archivedCount = computed(() => props.orders.filter((order) => ['delivered', 'cancelled', 'withdrawn'].includes(order.status)).length);


const tabSummaryStats = computed(() => [
    { label: 'Total orders', value: activeTrades.value.length, detail: 'Orders visible to you', icon: 'bi-receipt' },
    { label: 'Pending orders', value: activeTrades.value.filter((order) => order.milestone === 'pending').length, detail: 'Waiting to be confirmed', icon: 'bi-hourglass-split' },
    { label: 'Processing orders', value: activeTrades.value.filter((order) => order.milestone === 'processing').length, detail: 'Currently being fulfilled', icon: 'bi-arrow-repeat' },
    { label: 'Completed orders', value: activeTrades.value.filter((order) => order.milestone === 'delivered').length, detail: 'Delivered orders', icon: 'bi-check2-circle' },
]);

function statusTagType(status) {
    if (['delivered', 'confirmed'].includes(status)) return 'success';
    if (['cancelled', 'withdrawn'].includes(status)) return 'danger';
    if (['processing', 'shipped', 'inspection'].includes(status)) return 'warning';
    return 'info';
}

function viewOrder(order) {
    router.visit(route('orders.show', order.id));
}

function orderActionLabel(order) {
    if (props.isAdmin || order.isSale) return 'Manage order';
    if (order.isPurchase && ['shipped', 'delivered'].includes(order.milestone)) return 'Track order';
    return 'View order';
}

function requestCancelOrder(order) {
    orderToCancel.value = order;
    cancelOrderOpen.value = true;
}

function cancelOrder() {
    const order = orderToCancel.value;
    if (!order) return;

    router.patch(route('orders.update', order.id), { status: 'cancelled' }, {
        preserveScroll: true,
        onSuccess: () => {
            cancelOrderOpen.value = false;
            orderToCancel.value = null;
            ElNotification({ title: 'Order cancelled', message: `${order.code} was cancelled.`, type: 'success' });
        },
    });
}
</script>

<template>
    <MainLayout title="Orders">
        <div class="inv-page">
            <header class="inv-hero">
                <div class="inv-hero__top">
                    <div class="inv-hero__text">
                        <p class="inv-eyebrow">
                            Bean Origin <span>/</span> Trade <span>/</span> Orders
                        </p>
                        <div class="inv-title-row">
                            <h1 class="dp-display-md inv-title">Orders</h1>
                        </div>
                        <p class="dp-body-md inv-subtitle">{{ corridor.subtitle }}</p>
                    </div>
                    <el-button v-if="isAdmin" class="inv-action-button" @click="router.visit(route('admin.demo-settlements.index'))">Demo settlements</el-button>

                </div>
            </header>

            <nav class="inv-category-nav" aria-label="Exchange sections and omni command">
                <div class="inv-category-tabs" role="group">
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'all' }"
                        @click="activeTab = 'all'"
                    >
                        <i class="bi bi-list-ul" aria-hidden="true"></i>
                        <span>All orders</span>
                        <span class="inv-tab-count">{{ activeTrades.length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'purchases' }"
                        @click="activeTab = 'purchases'"
                    >
                        <i class="bi bi-bag" aria-hidden="true"></i>
                        <span>Purchases</span>
                        <span class="inv-tab-count">{{ purchaseCount }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'sales' }"
                        @click="activeTab = 'sales'"
                    >
                        <i class="bi bi-shop-window" aria-hidden="true"></i>
                        <span>Sales</span>
                        <span class="inv-tab-count">{{ salesCount }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'archived' }"
                        @click="activeTab = 'archived'"
                    >
                        <i class="bi bi-archive" aria-hidden="true"></i>
                        <span>Archived</span>
                        <span class="inv-tab-count">{{ archivedCount }}</span>
                    </button>
                </div>

            </nav>

            <section class="inv-tab-summary" aria-label="Exchange activity summary">
                <article v-for="stat in tabSummaryStats" :key="stat.label" class="inv-tab-summary__item">
                    <span class="inv-tab-summary__icon"><i class="bi" :class="stat.icon" aria-hidden="true"></i></span>
                    <div class="inv-tab-summary__copy">
                        <span class="inv-tab-summary__label">{{ stat.label }}</span>
                        <strong>{{ stat.value }}</strong>
                        <small>{{ stat.detail }}</small>
                    </div>
                </article>
            </section>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__left inv-records orders-actions-card" aria-label="Available order actions">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>Actions</h2>
                        </div>
                    </div>

                    <div class="inv-table-frame orders-actions-table-frame">
                        <el-table :data="visibleOrders" row-key="id" stripe fit table-layout="fixed" class="inv-el-table orders-actions-table" empty-text="No order actions are available in this view." style="width: 100%">
                            <el-table-column min-width="170">
                                <template #header><span class="orders-table-heading"><i class="bi bi-receipt" aria-hidden="true"></i> Order</span></template>
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-tone-text">{{ row.code }}</strong>
                                    <small class="inv-row-secondary">{{ row.grade }}</small>
                                    <small class="inv-row-secondary">{{ row.milestone }} · {{ isAdmin ? 'Admin' : row.isPurchase ? 'Buyer' : row.isSale ? 'Seller' : 'Marketplace' }}</small>
                                    <small v-if="row.paymentReference" class="inv-row-secondary">Payment {{ row.paymentReference }} · {{ row.paymentStatus }}</small>
                                    <small v-if="row.settlementScheduledAt" class="inv-row-secondary">Seller settlement {{ row.settlementStatus }} · due {{ row.settlementScheduledAt }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column min-width="145">
                                <template #header><span class="orders-table-heading"><i class="bi bi-sliders" aria-hidden="true"></i> Controls</span></template>
                                <template #default="{ row }">
                                    <div class="orders-action-buttons">
                                        <el-button class="inv-action-button" size="small" @click="viewOrder(row)">{{ orderActionLabel(row) }}</el-button>
                                        <el-button
                                            v-if="row.isPurchase && ['pending', 'confirmed'].includes(row.milestone)"
                                            class="inv-action-button"
                                            size="small"
                                            @click="requestCancelOrder(row)"
                                        >Cancel</el-button>
                                    </div>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div class="inv-mobile-records orders-actions-mobile">
                        <article v-for="order in visibleOrders" :key="order.id" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <div><strong>{{ order.code }}</strong><small>{{ order.grade }}</small></div>
                                <el-tag :type="statusTagType(order.milestone)" effect="plain" round>{{ order.milestone }}</el-tag>
                            </div>
                            <small class="inv-row-secondary">{{ isAdmin ? 'Admin' : order.isPurchase ? 'Buyer' : order.isSale ? 'Seller' : 'Marketplace' }}</small>
                            <div class="orders-action-buttons">
                                <el-button class="inv-action-button" size="small" @click="viewOrder(order)">{{ orderActionLabel(order) }}</el-button>
                                <el-button
                                    v-if="order.isPurchase && ['pending', 'confirmed'].includes(order.milestone)"
                                    class="inv-action-button"
                                    size="small"
                                    @click="requestCancelOrder(order)"
                                >Cancel</el-button>
                            </div>
                        </article>
                        <p v-if="visibleOrders.length === 0" class="inv-subtitle">No order actions are available in this view.</p>
                    </div>
                </section>

                <section class="inv-card inv-split-grid__right inv-records orders-table-card" aria-label="Orders">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>Orders</h2>
                        </div>
                        <span class="inv-chip inv-chip--fixed">{{ visibleOrders.length }} Orders</span>
                    </div>

                    <div class="inv-table-frame orders-table-frame">
                        <el-table :data="visibleOrders" row-key="id" stripe fit table-layout="fixed" class="inv-el-table orders-el-table" empty-text="No orders match this view." style="width: 100%">
                            <el-table-column min-width="190">
                                <template #header><span class="orders-table-heading"><i class="bi bi-receipt" aria-hidden="true"></i> Order</span></template>
                                <template #default="{ row }">
                                    <div class="orders-cell-primary"><el-button link type="primary" class="orders-code-link" @click="router.visit(route('orders.show', row.id))">{{ row.code }}</el-button></div>
                                    <small class="inv-row-secondary orders-cell-detail">{{ row.grade }}</small>
                                    <small class="inv-row-secondary orders-cell-detail">{{ row.counterparty }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column min-width="75">
                                <template #header><span class="orders-table-heading"><i class="bi bi-box-seam" aria-hidden="true"></i> Quantity</span></template>
                                <template #default="{ row }"><span class="orders-cell-value">{{ row.volume }}</span></template>
                            </el-table-column>
                            <el-table-column min-width="100">
                                <template #header><span class="orders-table-heading"><i class="bi bi-cash" aria-hidden="true"></i> Amount</span></template>
                                <template #default="{ row }"><span class="orders-cell-value">{{ row.grossValue }}</span></template>
                            </el-table-column>
                            <el-table-column min-width="110">
                                <template #header><span class="orders-table-heading"><i class="bi bi-check2-circle" aria-hidden="true"></i> Status</span></template>
                                <template #default="{ row }">
                                    <el-tag :type="statusTagType(row.milestone)" effect="plain" round>{{ row.milestone }}</el-tag>
                                    <small class="inv-row-secondary">Payment {{ row.paymentStatus }}<template v-if="row.paymentReference"> · {{ row.paymentReference }}</template></small>
                                    <small v-if="row.settlementScheduledAt" class="inv-row-secondary">Settlement {{ row.settlementStatus }} · due {{ row.settlementScheduledAt }}</small>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div class="inv-mobile-records orders-mobile-records">
                        <article v-for="row in visibleOrders" :key="row.id" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <div><el-button link type="primary" class="orders-code-link" @click="router.visit(route('orders.show', row.id))">{{ row.code }}</el-button><small>{{ row.grade }}</small></div>
                                <el-tag :type="statusTagType(row.milestone)" effect="plain" round>{{ row.milestone }}</el-tag>
                            </div>
                            <div class="inv-mobile-record__grid">
                                <div><small>Counterparty</small><strong>{{ row.counterparty }}</strong></div>
                                <div><small>Quantity</small><strong>{{ row.volume }}</strong></div>
                                <div><small>Amount</small><strong>{{ row.grossValue }}</strong></div>
                                <div><small>Payment status</small><strong>{{ row.paymentStatus }}</strong></div>
                                <div><small>Payment reference</small><strong>{{ row.paymentReference || '—' }}</strong></div>
                                <div v-if="row.settlementScheduledAt"><small>Settlement · scheduled</small><strong>{{ row.settlementStatus }} · {{ row.settlementScheduledAt }}</strong></div>
                            </div>
                        </article>
                        <p v-if="visibleOrders.length === 0" class="inv-subtitle">No orders match this view.</p>
                    </div>

                    <div class="inv-compliance-strip">
                        <span>Orders shown: <strong class="inv-mono">{{ visibleOrders.length }}</strong></span>
                    </div>
                </section>
            </div>

            <ConfirmDialog
                v-model="cancelOrderOpen"
                title="Cancel order"
                :message="orderToCancel ? `Cancel ${orderToCancel.code}? This can't be undone.` : 'Cancel this order?'"
                confirm-text="Cancel order"
                icon="warning"
                @confirm="cancelOrder"
            />
        </div>
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }

.inv-page { font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 14px; color: var(--dp-on-surface); }
.inv-mono { font-family: var(--dp-font-mono); }
.inv-muted { color: var(--dp-on-surface-variant); }
.inv-strong { font-weight: 700; color: var(--dp-on-surface); }
.inv-small { font-size: 11px; }
.inv-block { display: block; }
.inv-tone-text { color: var(--dp-primary); }
.inv-tone-text--secondary { color: var(--dp-on-secondary-container); }
.inv-link { font-size: 12px; font-weight: 700; color: var(--dp-primary); text-decoration: none; }
.inv-link:hover { text-decoration: underline; }

.inv-hero { background: transparent; padding: 0; }
.inv-hero__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
.inv-hero__text { min-width: 0; }
.inv-eyebrow { margin: 0; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; }
.inv-eyebrow span { padding: 0 5px; color: var(--dp-outline); }
.inv-eyebrow-sm { color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
.inv-title-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 4px 0; }
.inv-title { margin: 0; font-size: 1.75rem; line-height: 1.2; font-weight: 800; letter-spacing: -.025em; color: var(--dp-on-surface); }
.inv-subtitle { font-size: .8125rem; line-height: 1.5; color: var(--dp-on-surface-variant); margin: 0; }

.inv-tab-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.inv-tab-summary__item { display: flex; min-width: 0; align-items: center; gap: 11px; padding: 11px 13px; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); }
.inv-tab-summary__icon { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 16px; }
.inv-tab-summary__copy { display: grid; min-width: 0; grid-template-columns: 1fr auto; align-items: baseline; gap: 2px 10px; }
.inv-tab-summary__label { color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 650; }
.inv-tab-summary__copy strong { grid-column: 2; grid-row: 1 / span 2; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.2rem; line-height: 1; font-weight: 800; }
.inv-tab-summary__copy small { color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.35; }

.inv-category-nav { display: flex; width: 100%; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; padding: 4px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--dp-surface-container-low); flex-wrap: wrap; }
.inv-category-tabs { display: flex; flex: 0 1 auto; min-width: 0; gap: 3px; overflow-x: auto; scrollbar-width: none; }
.inv-category-tabs::-webkit-scrollbar { display: none; }
.inv-category-tab { display: inline-flex; min-height: 44px; align-items: center; gap: 7px; padding: 7px 10px; border: 1px solid transparent; border-radius: 7px; background: transparent; color: var(--dp-on-surface-variant); font: 700 .78125rem/1.2 var(--dp-font-sans); cursor: pointer; white-space: nowrap; }
.inv-category-tab:hover:not(.is-active) { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.inv-category-tab.is-active { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-tab-count { display: inline-flex; min-width: 20px; padding: 2px 6px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font: 700 .65625rem/1 var(--dp-font-mono); }
.inv-category-tab.is-active .inv-tab-count { background: rgb(255 255 255 / 16%); color: var(--dp-on-primary); }

.inv-category-actions { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.inv-action-button.el-button { min-height: 34px; height: 34px; margin: 0; padding: 0 10px; border-color: var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 700; }
.inv-action-button.el-button:hover { border-color: var(--dp-primary); background: var(--dp-surface-container-low); color: var(--dp-primary); }
.inv-action-button.el-button i { margin-right: 4px; font-size: 13px; }
.inv-action-button--primary.el-button, .inv-action-button--primary.el-button:hover { border-color: #000; background: #000; color: #fff; }
.inv-btn--block { width: 100%; }

.inv-dispatch-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.inv-dispatch-card { justify-content: space-between; }
.inv-dispatch-card__title { margin: 8px 0 4px; font-size: .95rem; font-weight: 800; color: var(--dp-on-surface); }

.inv-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 14px; display: flex; flex-direction: column; gap: 12px; }
.inv-card__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.inv-card__head-label { display: flex; align-items: center; gap: 8px; font-size: .75rem; font-weight: 800; text-transform: uppercase; color: var(--dp-on-surface); }
.inv-card__title-plain { font-size: .875rem; font-weight: 750; color: var(--dp-on-surface); }

.inv-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin: 0; }
.inv-stat { min-width: 0; padding: 10px 12px; gap: 0; }
.inv-stat__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.inv-stat__label { color: var(--dp-on-surface-variant); font-size: .8125rem; font-weight: 650; }
.inv-stat__value { display: block; margin-top: 5px; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.5rem; line-height: 1.1; font-weight: 800; letter-spacing: -.03em; }
.inv-stat__value small { color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 600; }
.inv-stat__meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 6px; color: var(--dp-on-surface-variant); font-size: .75rem; }
.inv-stat__icon { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 14px; }
.inv-bar { width: 100%; height: 6px; border-radius: 999px; background: var(--dp-surface-container-high); overflow: hidden; margin: 6px 0; }
.inv-bar__fill { height: 100%; border-radius: 999px; background: var(--dp-primary); }
.inv-bar__fill.is-secondary { background: var(--dp-secondary); }

.inv-split-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; }
.inv-split-grid__left { grid-column: span 5; }
.inv-split-grid__right { grid-column: span 7; }
.orders-actions-card { grid-column: span 5; min-width: 0; }
.orders-table-card { grid-column: span 7; min-width: 0; }
.orders-actions-table-frame { min-width: 0; }
.orders-actions-table { width: 100%; }
.orders-actions-table :deep(td.el-table__cell) { height: auto; padding-top: 8px; padding-bottom: 8px; }
.orders-actions-table :deep(.cell) { padding-left: 7px; padding-right: 7px; }
.orders-action-buttons { display: flex; flex-wrap: wrap; justify-content: flex-start; gap: 6px; }
.orders-action-buttons .el-button + .el-button { margin-left: 0; }
.orders-actions-empty { padding: 16px 12px; color: var(--dp-on-surface-variant); font-size: .8125rem; }

.inv-dossier__panel { background: var(--dp-surface-container-low); border: 1px solid var(--card-border); border-radius: 8px; padding: 10px 12px; display: flex; flex-direction: column; gap: 6px; }
.inv-dwell-list { display: flex; flex-direction: column; gap: 8px; }
.inv-kv { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: .8125rem; }
.inv-kv--sm { font-size: .75rem; }
.inv-compliance-strip { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; border-top: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); font-size: .75rem; flex-wrap: wrap; }

.inv-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; border-radius: 4px; font-size: .6875rem; font-family: var(--dp-font-mono); font-weight: 700; background: var(--dp-surface-container); color: var(--dp-on-surface); white-space: nowrap; }
.inv-chip--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.inv-chip--tone { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.inv-chip--interactive { cursor: pointer; border: 1px solid var(--card-border); }
.inv-chip--interactive:hover { border-color: var(--dp-primary); color: var(--dp-primary); }
.inv-tag-row { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; }

.inv-records { padding: 0; gap: 0; overflow: hidden; }
.inv-record-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 12px; border-bottom: 1px solid var(--dp-outline-variant); flex-wrap: wrap; }
.inv-record-heading h2 { margin: 0; font-size: 1rem; font-weight: 750; color: var(--dp-on-surface); }
.inv-record-heading p { margin: 3px 0 0; font-size: .8125rem; color: var(--dp-on-surface-variant); }
.inv-record-heading-title { margin: 0; font-size: 1.05rem; font-weight: 800; color: var(--dp-on-surface); }
.inv-inventory-filter-form { grid-template-columns: minmax(0, 1fr) max-content max-content; }

.inv-table-frame { width: 100%; overflow: hidden; background: var(--dp-surface-container-lowest); }
.orders-table-frame { min-width: 0; }
.orders-el-table { width: 100%; }
.orders-cell-primary, .orders-cell-detail, .orders-cell-value { display: flex; align-items: center; gap: 12px; min-width: 0; }
.orders-cell-primary { overflow-wrap: anywhere; }
.orders-code-link.el-button { min-width: 0; height: auto; margin: 0; padding: 0; font-family: var(--dp-font-mono); font-size: .8125rem; font-weight: 750; line-height: 1.35; white-space: normal; overflow-wrap: anywhere; text-align: left; }
.orders-cell-detail { white-space: normal; overflow-wrap: anywhere; }
.orders-cell-detail i, .orders-cell-value i { flex: 0 0 auto; color: var(--dp-on-surface-variant); }
.orders-cell-value { justify-content: flex-start; font-family: var(--dp-font-mono); font-size: .75rem; white-space: nowrap; }
.orders-table-heading { display: inline-flex; align-items: center; gap: 7px; }
.orders-el-table :deep(td.el-table__cell) { height: auto; padding-top: 8px; padding-bottom: 8px; }
.orders-el-table :deep(.cell) { padding-left: 7px; padding-right: 7px; }
.inv-row-primary { color: var(--dp-on-surface); font-weight: 700; }
.inv-row-secondary { display: block; margin-top: 2px; color: var(--dp-on-surface-variant); font-size: .75rem; }
:deep(.inv-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .875rem; }
:deep(.inv-el-table td.el-table__cell) { height: 58px; }
:deep(.inv-el-table .el-button.is-link) { color: var(--dp-primary); font-weight: 700; }

.inv-audit-list { display: flex; flex-direction: column; gap: 8px; }
.inv-audit-list--flat { padding: 0; }
.inv-audit-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 12px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-low); flex-wrap: wrap; }
.inv-audit-row__left { display: flex; align-items: flex-start; gap: 10px; }
.inv-audit-row__right { display: flex; align-items: center; gap: 10px; }
.inv-custody-node__badge { display: grid; width: 30px; height: 30px; place-items: center; border-radius: 999px; background: var(--dp-primary); color: var(--dp-on-primary); font-size: 12px; font-weight: 800; flex: 0 0 30px; }
.inv-calendar-date { display: flex; flex-direction: column; align-items: center; justify-content: center; min-width: 44px; padding: 6px 8px; border-radius: 6px; border: 1px solid var(--card-border); background: var(--dp-surface-container-lowest); }
.inv-calendar-date small { font-size: 10px; font-weight: 800; color: var(--dp-primary); }
.inv-calendar-date strong { font-family: var(--dp-font-mono); font-size: 15px; }

.inv-table-pagination { display: flex; align-items: center; justify-content: space-between; gap: 14px; min-height: 48px; padding: 9px 12px; border-top: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-lowest); }
.inv-table-result-count { color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 550; }

.inv-mobile-records { display: none; }
.inv-mobile-record { display: flex; flex-direction: column; gap: 9px; padding: 11px; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-lowest); }
.inv-mobile-record__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.inv-mobile-record__head strong { display: block; color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 12px; }
.inv-mobile-record__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
.inv-mobile-record__grid > div { display: flex; flex-direction: column; gap: 3px; padding: 8px; border: 1px solid var(--card-border); border-radius: 6px; }
.inv-mobile-record__grid small { color: var(--dp-on-surface-variant); font-size: .6875rem; text-transform: uppercase; }
.inv-mobile-record__grid strong { overflow-wrap: anywhere; }

.inv-ai-bar { display: flex; gap: 8px; align-items: center; }
.inv-ai-response { padding: 12px; border: 1px solid var(--dp-primary); border-radius: 8px; background: var(--dp-surface-container-low); display: flex; flex-direction: column; gap: 6px; }
.inv-ai-list { margin: 0; padding-left: 18px; font-size: .8125rem; color: var(--dp-on-surface); display: flex; flex-direction: column; gap: 4px; }

@media (max-width: 1100px) {
    .inv-dispatch-grid, .inv-stats, .inv-tab-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 960px) {
    .inv-split-grid__left, .inv-split-grid__right { grid-column: span 12; }
}
@media (max-width: 900px) {
    .inv-table-frame { display: none; }
    .inv-mobile-records { display: grid; gap: 8px; padding: 10px; background: var(--dp-surface-container-low); }
}
@media (max-width: 640px) {
    .inv-page { gap: 12px; }
    .inv-title { font-size: 1.5rem; }
    .inv-category-nav { padding: 3px; }
    .inv-category-tabs { display: grid; width: 100%; grid-template-columns: repeat(2, minmax(0, 1fr)); overflow: visible; }
    .inv-category-tab { min-width: 0; flex-direction: column; justify-content: center; gap: 4px; padding: 7px 4px; text-align: center; white-space: normal; font-size: .6875rem; }
    .inv-tab-count { min-width: 18px; }
    .inv-tab-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
    .inv-tab-summary__item { gap: 7px; padding: 9px; }
    .inv-tab-summary__icon { width: 30px; height: 30px; flex-basis: 30px; font-size: 14px; }
    .inv-tab-summary__copy { grid-template-columns: 1fr auto; gap: 2px 5px; }
    .inv-tab-summary__copy strong { font-size: 1rem; }
    .inv-record-toolbar { padding: 10px; }
    .inv-mobile-records { padding: 8px; }
    .orders-action-row { align-items: flex-start; flex-direction: column; gap: 8px; }
    .orders-action-buttons { justify-content: flex-start; }
    .inv-ai-bar { flex-direction: column; align-items: stretch; }
}
@media (max-width: 400px) {
    .inv-tab-summary { grid-template-columns: 1fr; }
}
</style>
