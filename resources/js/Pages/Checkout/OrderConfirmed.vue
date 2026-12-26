<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Box, Calendar, CircleCheck, ShoppingBag, Wallet } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({ orders: { type: Array, default: () => [] } });

const currencyTotals = computed(() => {
    const totals = new Map();
    props.orders.forEach((order) => {
        const currency = order.currency || 'USD';
        totals.set(currency, (totals.get(currency) || 0) + Number(order.total_amount || 0));
    });

    return [...totals.entries()].map(([currency, amount]) => ({ currency, amount }));
});

function money(value, currency = 'USD') {
    return `${currency} ${Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function dateLabel(value) {
    if (!value) return 'Date unavailable';
    const date = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(date.getTime()) ? 'Date unavailable' : date.toLocaleDateString('en', { month: 'short', day: 'numeric', year: 'numeric' });
}

function statusLabel(status) {
    return String(status || 'pending').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
}
</script>

<template>
    <MainLayout title="Order created">
        <main class="order-created">
            <header class="oc-header">
                <span class="oc-header__icon" aria-hidden="true"><el-icon><CircleCheck /></el-icon></span>
                <div class="oc-header__copy">
                    <h1>Order created</h1>
                    <p>Your coffee order is recorded. Payment is still pending.</p>
                </div>
            </header>

            <section class="oc-summary" aria-label="Order summary">
                <div class="oc-summary__item">
                    <span class="oc-summary__label">Orders created</span>
                    <strong>{{ orders.length }}</strong>
                </div>
                <div v-for="total in currencyTotals" :key="total.currency" class="oc-summary__item">
                    <span class="oc-summary__label">Total · {{ total.currency }}</span>
                    <strong>{{ money(total.amount, total.currency) }}</strong>
                </div>
                <div class="oc-summary__item">
                    <span class="oc-summary__label">Payment</span>
                    <strong class="oc-summary__pending"><el-icon><Wallet /></el-icon> Pending</strong>
                </div>
            </section>

            <section class="oc-orders">
                <div class="oc-section-heading">
                    <div>
                        <h2>Order details</h2>
                        <p>Each listing is recorded against its physical lot and seller.</p>
                    </div>
                    <span class="oc-count">{{ orders.length }} {{ orders.length === 1 ? 'order' : 'orders' }}</span>
                </div>

                <article v-for="order in orders" :key="order.id" class="oc-order">
                    <div class="oc-order__top">
                        <div class="oc-order__identity">
                            <strong>{{ order.order_reference || order.order_number }}</strong>
                            <span><el-icon><Calendar /></el-icon>{{ dateLabel(order.created_at) }}</span>
                        </div>
                        <span class="oc-status">{{ statusLabel(order.status) }}</span>
                    </div>

                    <div v-for="item in order.items || []" :key="item.id" class="oc-item">
                        <span class="oc-item__icon"><el-icon><Box /></el-icon></span>
                        <div class="oc-item__details">
                            <strong>{{ item.coffee_description || 'Coffee lot' }}</strong>
                            <span>
                                <template v-if="item.lot_reference">Lot {{ item.lot_reference }}</template>
                                <template v-if="item.market_reference"> · Listing {{ item.market_reference }}</template>
                                <template v-if="order.seller_name"> · {{ order.seller_name }}</template>
                            </span>
                        </div>
                        <div class="oc-item__quantity">
                            <span>{{ item.quantity }} {{ item.unit }} × {{ money(item.unit_price, order.currency) }}</span>
                            <strong>{{ money(item.subtotal, order.currency) }}</strong>
                        </div>
                    </div>

                    <footer class="oc-order__footer">
                        <span class="oc-payment"><el-icon><Wallet /></el-icon> Payment pending · no payment taken</span>
                        <Link :href="route('orders.show', order.id)" class="oc-view-order">
                            View order <el-icon><ArrowRight /></el-icon>
                        </Link>
                    </footer>
                </article>
            </section>

            <nav class="oc-actions" aria-label="Order actions">
                <Link :href="route('orders.index')" class="oc-button oc-button--primary">
                    View my orders <el-icon><ArrowRight /></el-icon>
                </Link>
                <Link :href="route('market.index')" class="oc-button">
                    <el-icon><ShoppingBag /></el-icon> Continue shopping
                </Link>
            </nav>
        </main>
    </MainLayout>
</template>

<style scoped>
.order-created {
    display: grid;
    gap: var(--dp-page-section-gap, 16px);
    color: var(--dp-on-surface);
    font-family: var(--dp-font-sans);
}

.oc-header {
    display: flex;
    align-items: center;
    gap: 12px;
}

.oc-header__icon,
.oc-item__icon {
    display: grid;
    flex: 0 0 auto;
    place-items: center;
    color: var(--dp-primary);
    background: var(--dp-primary-fixed, var(--dp-surface-container-low));
}

.oc-header__icon {
    width: 38px;
    height: 38px;
    border-radius: 7px;
    font-size: 19px;
}

.oc-header__copy h1 {
    margin: 0;
    font-size: 22px;
    font-weight: 750;
    line-height: 1.25;
    letter-spacing: -.02em;
}

.oc-header__copy p {
    margin: 3px 0 0;
    color: var(--dp-on-surface-variant);
    font-size: 13px;
    line-height: 1.45;
}

.oc-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    border: 1px solid var(--dp-outline-variant);
    border-radius: var(--dp-card-radius, 6px);
    background: var(--dp-surface-container-lowest);
}

.oc-summary__item {
    display: grid;
    align-content: center;
    gap: 5px;
    min-height: 66px;
    padding: 11px 14px;
}

.oc-summary__item + .oc-summary__item {
    border-left: 1px solid var(--dp-outline-variant);
}

.oc-summary__label {
    color: var(--dp-on-surface-variant);
    font-size: 11px;
    font-weight: 600;
}

.oc-summary__item strong {
    color: var(--dp-on-surface);
    font-size: 15px;
    font-weight: 700;
    line-height: 1.25;
    font-variant-numeric: tabular-nums;
}

.oc-summary__pending {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.oc-orders {
    display: grid;
    gap: 10px;
}

.oc-section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.oc-section-heading h2 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    line-height: 1.35;
}

.oc-section-heading p {
    margin: 2px 0 0;
    color: var(--dp-on-surface-variant);
    font-size: 12px;
    line-height: 1.4;
}

.oc-count {
    flex: 0 0 auto;
    color: var(--dp-on-surface-variant);
    font-size: 12px;
    font-weight: 650;
}

.oc-order {
    overflow: hidden;
    border: 1px solid var(--dp-outline-variant);
    border-radius: var(--dp-card-radius, 6px);
    background: var(--dp-surface-container-lowest);
}

.oc-order__top,
.oc-order__footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 14px;
}

.oc-order__top {
    border-bottom: 1px solid var(--dp-outline-variant);
    background: var(--dp-surface-container-low);
}

.oc-order__identity {
    display: grid;
    gap: 3px;
    min-width: 0;
}

.oc-order__identity > strong {
    overflow-wrap: anywhere;
    font-family: var(--dp-font-mono);
    font-size: 13px;
    font-weight: 700;
}

.oc-order__identity > span,
.oc-payment {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: var(--dp-on-surface-variant);
    font-size: 11px;
}

.oc-status {
    flex: 0 0 auto;
    padding: 4px 8px;
    border: 1px solid var(--dp-outline-variant);
    border-radius: 5px;
    background: var(--dp-surface-container-lowest);
    color: var(--dp-on-surface);
    font-size: 11px;
    font-weight: 650;
}

.oc-item {
    display: grid;
    grid-template-columns: 30px minmax(0, 1fr) auto;
    align-items: center;
    gap: 10px;
    padding: 12px 14px;
}

.oc-item + .oc-item {
    border-top: 1px solid var(--dp-outline-variant);
}

.oc-item__icon {
    width: 30px;
    height: 30px;
    border-radius: 6px;
    font-size: 15px;
}

.oc-item__details {
    display: grid;
    gap: 3px;
    min-width: 0;
}

.oc-item__details strong {
    overflow-wrap: anywhere;
    font-size: 13px;
    font-weight: 650;
    line-height: 1.35;
}

.oc-item__details span {
    color: var(--dp-on-surface-variant);
    font-size: 11px;
    line-height: 1.4;
}

.oc-item__quantity {
    display: grid;
    gap: 3px;
    text-align: right;
    font-variant-numeric: tabular-nums;
}

.oc-item__quantity span {
    color: var(--dp-on-surface-variant);
    font-size: 11px;
}

.oc-item__quantity strong {
    font-size: 13px;
    font-weight: 700;
}

.oc-order__footer {
    border-top: 1px solid var(--dp-outline-variant);
}

.oc-payment .el-icon,
.oc-order__identity .el-icon {
    color: var(--dp-primary);
}

.oc-view-order,
.oc-button {
    display: inline-flex;
    min-height: 34px;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 6px 10px;
    border: 1px solid var(--dp-outline-variant);
    border-radius: 5px;
    background: var(--dp-surface-container-lowest);
    color: var(--dp-on-surface);
    font-size: 12px;
    font-weight: 650;
    line-height: 1.2;
    text-decoration: none;
    transition: background .15s ease, border-color .15s ease;
}

.oc-view-order {
    min-height: 30px;
    padding: 5px 8px;
    color: var(--dp-primary);
}

.oc-view-order:hover,
.oc-button:hover {
    background: var(--dp-surface-container-low);
}

.oc-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.oc-button--primary {
    border-color: var(--dp-primary);
    background: var(--dp-primary);
    color: var(--dp-on-primary, #fff);
}

.oc-button--primary:hover {
    border-color: var(--dp-primary);
    background: var(--dp-primary);
    color: var(--dp-on-primary, #fff);
    filter: brightness(.94);
}

@media (max-width: 640px) {
    .oc-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .oc-summary__item + .oc-summary__item {
        border-left: 0;
    }

    .oc-summary__item:nth-child(even) {
        border-left: 1px solid var(--dp-outline-variant);
    }

    .oc-summary__item:nth-child(n + 3) {
        border-top: 1px solid var(--dp-outline-variant);
    }

    .oc-item {
        grid-template-columns: 30px minmax(0, 1fr);
    }

    .oc-item__quantity {
        grid-column: 2;
        text-align: left;
    }

    .oc-order__footer {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
