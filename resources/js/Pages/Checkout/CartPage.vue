<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ElMessage } from 'element-plus';
import { ElNotification } from '@/utils/notification';
import { ArrowRight, Delete, Lock, Minus, Plus, ShoppingTrolley, WarningFilled } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
});

const formatCurrency = (value, currency = 'USD') => {
    if (value === null || value === undefined) return 'Price on request';
    if (!currency) return `${Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (currency not recorded)`;
    try { return new Intl.NumberFormat('en-US', { style: 'currency', currency, minimumFractionDigits: 2 }).format(value || 0); }
    catch { return `${currency} ${Number(value || 0).toFixed(2)}`; }
};

const itemCount = computed(() => props.items.length);
const totalsByCurrency = computed(() => {
    const groups = new Map();
    props.items.forEach((item) => {
        if (item.line_total === null || item.line_total === undefined || !item.currency) return;
        groups.set(item.currency, (groups.get(item.currency) || 0) + Number(item.current_line_total ?? item.line_total));
    });
    return [...groups.entries()].map(([currency, total]) => ({ currency, total }));
});
const quantityGroups = computed(() => {
    const groups = new Map();
    props.items.forEach((item) => groups.set(item.unit, (groups.get(item.unit) || 0) + Number(item.quantity || 0)));
    return [...groups.entries()].map(([unit, quantity]) => ({ unit, quantity }));
});
const sellerGroups = computed(() => {
    const groups = new Map();
    props.items.forEach((item) => {
        const key = item.seller_reference ?? item.seller_name ?? 'seller-unavailable';
        if (!groups.has(key)) groups.set(key, { key, seller: item.seller_name || 'Seller not recorded', items: [], totals: new Map() });
        const group = groups.get(key);
        group.items.push(item);
        if (item.currency && item.current_line_total !== null && item.current_line_total !== undefined) {
            group.totals.set(item.currency, (group.totals.get(item.currency) || 0) + Number(item.current_line_total));
        }
    });
    return [...groups.values()].map((group) => ({ ...group, totals: [...group.totals.entries()].map(([currency, total]) => ({ currency, total })) }));
});
const hasMixedCurrencies = computed(() => totalsByCurrency.value.length > 1);
const hasUnavailableItems = computed(() => props.items.some((item) => item.availability_status !== 'available' || item.quantity > item.available_quantity || item.quantity < item.minimum_order_quantity));
const hasMixedCart = computed(() => props.items.some((item) => item.cartable_type === 'market') && props.items.some((item) => item.cartable_type !== 'market'));

function qualityTone(score) {
    if (score === null || score === undefined) return 'muted';
    if (score >= 85) return 'green';
    if (score >= 70) return 'amber';
    return 'red';
}

/* ── Row actions — each row tracks its own in-flight state ─────────────── */
const pendingId = ref(null);

function updateQuantity(item, quantity) {
    const next = Number(quantity);
    if (!Number.isFinite(next) || next <= 0 || next === Number(item.quantity) || pendingId.value) return;

    pendingId.value = item.id;
    router.patch(route('checkout.items.update', item.id), { quantity: next }, {
        preserveScroll: true,
        onFinish: () => { pendingId.value = null; },
        onError: () => ElMessage.error('Could not update quantity.'),
    });
}

function stepQuantity(item, amount) {
    const minimum = Number(item.minimum_order_quantity || 0.01);
    updateQuantity(item, Math.max(minimum, Number(item.quantity) + amount));
}

/* ── Remove — requires confirmation before the item leaves the cart ───── */
const removeOpen = ref(false);
const pendingRemove = ref(null);

function requestRemove(item) {
    if (pendingId.value) return;

    pendingRemove.value = item;
    removeOpen.value = true;
}

function confirmRemove() {
    const item = pendingRemove.value;
    if (!item) return;

    pendingId.value = item.id;
    router.delete(route('checkout.items.destroy', item.id), {
        preserveScroll: true,
        onSuccess: () => ElNotification({
            title: 'Removed from Cart',
            message: `${item.name || item.lot_code || 'Item'} was removed from your cart.`,
            type: 'success',
            duration: 3200,
            offset: 84,
        }),
        onFinish: () => { pendingId.value = null; },
        onError: () => ElMessage.error('Could not remove this item.'),
    });
}

const clearOpen = ref(false);
function confirmClear() {
    pendingId.value = 'all';
    router.delete(route('checkout.clear'), {
        preserveScroll: true,
        onSuccess: () => { clearOpen.value = false; ElNotification({ title: 'Cart cleared', message: 'All items were removed from your cart.', type: 'success' }); },
        onFinish: () => { pendingId.value = null; },
        onError: () => ElMessage.error('Could not clear the cart.'),
    });
}
</script>

<template>
    <MainLayout title="Cart">
        <div class="cart-page">
            <header class="cart-header">
                <div>
                    <p class="cart-eyebrow"><el-icon><ShoppingTrolley /></el-icon> Coffee purchasing</p>
                    <h1 class="cart-title">Your cart</h1>
                    <p class="cart-subtitle">{{ itemCount ? `${itemCount} ${itemCount === 1 ? 'listing' : 'listings'} saved for review.` : 'Coffee lots you add will appear here.' }}</p>
                </div>
                <div class="cart-header__actions">
                    <button v-if="itemCount" type="button" class="cart-btn cart-btn--quiet" :disabled="pendingId !== null" @click="clearOpen = true"><el-icon><Delete /></el-icon> Clear cart</button>
                    <Link :href="route('market.index')" class="cart-btn cart-btn--outline"><el-icon><ArrowRight /></el-icon> Continue shopping</Link>
                </div>
            </header>

            <!-- ── Empty state ──────────────────────────────────────────── -->
            <div v-if="!itemCount" class="cart-empty">
                <div class="cart-empty__icon"><el-icon><ShoppingTrolley /></el-icon></div>
                <h2 class="cart-empty__title">Your cart is empty</h2>
                <p class="cart-empty__text">Browse available coffee listings and add lots you want to review. Adding a lot does not reserve inventory.</p>
                <Link :href="route('exchange.index')" class="cart-btn cart-btn--solid">Explore Coffee Exchange <el-icon><ArrowRight /></el-icon></Link>
            </div>

            <!-- ── Cart ───────────────────────────────────────────────────── -->
            <div v-else class="cart-grid">
                <section class="cart-items">
                    <section v-for="group in sellerGroups" :key="group.key" class="cart-seller-group">
                        <header class="cart-seller-group__header">
                            <div><span>Seller</span><h2>{{ group.seller }}</h2></div>
                            <strong v-for="total in group.totals" :key="total.currency">Seller subtotal · {{ formatCurrency(total.total, total.currency) }}</strong>
                        </header>
                    <article
                        v-for="item in group.items"
                        :key="item.id"
                        class="cart-item"
                        :class="{ 'cart-item--pending': pendingId === item.id, 'cart-item--unavailable': item.availability_status !== 'available' }"
                    >
                        <div class="cart-item__media" aria-hidden="true">
                            <img v-if="item.image_url" :src="item.image_url" :alt="item.name">
                            <svg v-else class="cart-item__media-icon" viewBox="0 0 24 24">
                                <ellipse cx="9" cy="12" rx="5" ry="7" transform="rotate(-25 9 12)" fill="#4b2e1d" />
                                <ellipse cx="16.5" cy="14.5" rx="4" ry="5.5" transform="rotate(20 16.5 14.5)" fill="#6b4226" />
                            </svg>
                        </div>

                        <div class="cart-item__body">
                            <div class="cart-item__top">
                                <div>
                                    <Link v-if="item.detail_route" :href="route(item.detail_route.name, item.detail_route.params)" class="cart-item__title">{{ item.name || item.lot_code }}</Link>
                                    <span v-else class="cart-item__title cart-item__title--static">{{ item.name || item.lot_code }}</span>
                                    <p class="cart-item__subtitle">{{ item.subtitle }}</p>
                                </div>
                                <div class="cart-item__actions">
                                    <span v-if="item.availability_status !== 'available'" class="cart-badge cart-badge--out"><el-icon><WarningFilled /></el-icon>{{ item.available_quantity <= 0 ? 'Out of stock' : 'Unavailable' }}</span>
                                    <span v-else-if="item.quality_score !== null" class="cart-badge" :class="`cart-badge--${qualityTone(item.quality_score)}`">Cup {{ item.quality_score.toFixed(1) }}</span>
                                    <button type="button" class="cart-item__remove" :disabled="pendingId !== null" :aria-label="`Remove ${item.name || 'item'} from cart`" title="Remove from cart" @click="requestRemove(item)"><el-icon><Delete /></el-icon></button>
                                </div>
                            </div>

                            <div v-if="item.cartable_type === 'market'" class="cart-item__identifiers">
                                <span><small>Listing</small><strong>{{ item.listing_reference }}</strong></span>
                                <span><small>Physical lot</small><strong>{{ item.physical_lot_reference || 'Reference unavailable' }}</strong></span>
                            </div>
                            <div class="cart-item__details">
                                <span v-if="item.cartable_type === 'market'">{{ [item.grade, item.processing_method, item.origin].filter(Boolean).join(' · ') || 'Coffee details not recorded' }}</span>
                                <span v-if="item.seller_name">Seller <strong>{{ item.seller_name }}</strong></span>
                                <span v-if="item.delivery_destination">Delivery <strong>{{ item.delivery_destination }}</strong></span>
                                <span v-if="item.preferred_delivery_period">Preferred date <strong>{{ item.preferred_delivery_period }}</strong></span>
                            </div>

                            <p v-if="item.current_price !== null && item.current_price !== item.unit_price" class="cart-item__price-note">
                                <el-icon><WarningFilled /></el-icon>
                                Price is now {{ formatCurrency(item.current_price, item.currency) }}/{{ item.unit }}; cart price was {{ formatCurrency(item.unit_price, item.currency) }}/{{ item.unit }}. Seller terms must be confirmed.
                            </p>
                            <p v-if="item.cartable_type === 'market' && (item.quantity > item.available_quantity || item.quantity < item.minimum_order_quantity || item.availability_status !== 'available')" class="cart-item__price-note cart-item__price-note--warning"><el-icon><WarningFilled /></el-icon>{{ item.availability_message || `Available ${item.available_quantity} ${item.unit}; minimum ${item.minimum_order_quantity} ${item.unit}. Correct quantity before review.` }}</p>

                            <div v-if="item.availability_status === 'available'" class="cart-item__footer">
                                <div class="cart-qty" :class="{ 'cart-qty--disabled': pendingId === item.id }">
                                    <button type="button" class="cart-qty__btn" :disabled="pendingId !== null || item.quantity <= item.minimum_order_quantity" aria-label="Decrease quantity" @click="stepQuantity(item, -1)">
                                        <el-icon><Minus /></el-icon>
                                    </button>
                                    <input class="cart-qty__input" type="number" min="0.01" step="0.01" :value="item.quantity" :disabled="pendingId !== null" :aria-label="`Quantity in ${item.unit}`" @change="updateQuantity(item, $event.target.value)">
                                    <span class="cart-qty__unit">{{ item.unit }}</span>
                                    <button type="button" class="cart-qty__btn" :disabled="pendingId !== null || item.quantity >= item.available_quantity" aria-label="Increase quantity" @click="stepQuantity(item, 1)">
                                        <el-icon><Plus /></el-icon>
                                    </button>
                                </div>

                                <div class="cart-item__price">
                                    <span class="cart-item__price-unit">{{ formatCurrency(item.current_price, item.currency) }} <span>/ {{ item.unit }}</span></span>
                                    <span class="cart-item__price-total">{{ formatCurrency(item.current_line_total, item.currency) }}</span>
                                </div>
                            </div>
                        </div>
                    </article>
                    </section>
                </section>

                <aside class="cart-summary">
                    <div class="cart-summary__card">
                        <div class="cart-summary__heading"><div><p>Order overview</p><h2>Purchase summary</h2></div><span class="cart-summary__count">{{ itemCount }}</span></div>

                        <div class="cart-summary__row"><span>Items</span><span>{{ itemCount }}</span></div>
                        <div v-for="group in quantityGroups" :key="group.unit" class="cart-summary__row"><span>Requested quantity</span><span>{{ group.quantity.toLocaleString() }} {{ group.unit }}</span></div>

                        <div class="cart-summary__divider" />

                        <div v-for="group in totalsByCurrency" :key="group.currency" class="cart-summary__total"><span>Indicative subtotal · {{ group.currency }}</span><strong>{{ formatCurrency(group.total, group.currency) }}</strong></div>
                        <p v-if="!totalsByCurrency.length" class="cart-summary__note">Some items do not have a recorded currency, so no combined estimate is shown.</p>
                        <p class="cart-summary__note"><el-icon><Lock /></el-icon><span>Adding to cart does not reserve stock. Seller quotation and agreement are required before an order.</span></p>
                        <p v-if="hasMixedCart" class="cart-summary__note">Review coffee listings and store products in separate checkout sessions.</p>
                        <p v-if="hasMixedCurrencies" class="cart-summary__note">A demo checkout requires one currency. Remove listings in another currency before continuing.</p>

                        <Link :href="hasUnavailableItems || hasMixedCart || hasMixedCurrencies ? route('checkout.index') : route('checkout.confirmation')" class="cart-btn cart-btn--solid cart-summary__checkout" :class="{ 'cart-btn--disabled': hasUnavailableItems || hasMixedCart || hasMixedCurrencies }" :aria-disabled="hasUnavailableItems || hasMixedCart || hasMixedCurrencies">
                            {{ hasUnavailableItems ? 'Correct Availability' : (hasMixedCart ? 'Separate Cart Items' : (hasMixedCurrencies ? 'Use one currency' : 'Proceed to checkout')) }} <el-icon><ArrowRight /></el-icon>
                        </Link>

                        <p class="cart-summary__foot">Shipping and other charges are confirmed with the seller.</p>
                    </div>
                </aside>
            </div>
        </div>

        <ConfirmDialog
            v-model="removeOpen"
            title="Remove Item"
            :message="`${pendingRemove?.name || pendingRemove?.lot_code || 'This item'} will be removed from your cart.`"
            confirm-text="Remove"
            @confirm="confirmRemove"
        />
        <ConfirmDialog v-model="clearOpen" title="Clear Cart" message="Remove every active item from your cart?" confirm-text="Clear Cart" @confirm="confirmClear" />
    </MainLayout>
</template>

<style scoped>
.cart-page { --cart-border: var(--dp-outline-variant); display: flex; flex-direction: column; gap: 18px; margin-top: -16px; color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.cart-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; flex-wrap: wrap; padding-bottom: 16px; border-bottom: 1px solid var(--cart-border); }
.cart-eyebrow { display: flex; align-items: center; gap: 6px; margin: 0 0 4px; color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 700; letter-spacing: .045em; text-transform: uppercase; }
.cart-title { margin: 0 0 4px; color: var(--dp-on-surface); font-size: clamp(24px, 3vw, 30px); font-weight: 700; letter-spacing: -.025em; line-height: 1.15; }
.cart-subtitle { margin: 0; color: var(--dp-on-surface-variant); font-size: 14px; }
.cart-header__actions { display: flex; flex-wrap: wrap; gap: 8px; }
.cart-btn { display: inline-flex; min-height: 38px; align-items: center; justify-content: center; gap: 7px; padding: 0 13px; border: 1px solid transparent; border-radius: 6px; font: inherit; font-size: 13px; font-weight: 650; text-decoration: none; white-space: nowrap; cursor: pointer; transition: background 140ms ease, border-color 140ms ease, opacity 140ms ease; }
.cart-btn--outline { border-color: var(--cart-border); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.cart-btn--outline:hover { border-color: var(--dp-outline); background: var(--dp-surface-container-low); }
.cart-btn--quiet { background: transparent; color: var(--dp-on-surface-variant); }
.cart-btn--quiet:hover:not(:disabled) { background: var(--dp-surface-container-low); color: var(--dp-error); }
.cart-btn--solid { background: var(--dp-primary); color: var(--dp-on-primary); }
.cart-btn--solid:hover:not(.cart-btn--disabled) { opacity: .88; }
.cart-btn:disabled { opacity: .5; cursor: not-allowed; }
.cart-btn--disabled { opacity: .55; }

.cart-empty { display: flex; min-height: 310px; flex-direction: column; align-items: center; justify-content: center; padding: 36px 22px; border: 1px solid var(--cart-border); border-radius: 8px; background: var(--dp-surface-container-lowest); text-align: center; }
.cart-empty__icon { display: grid; width: 56px; height: 56px; place-items: center; margin-bottom: 14px; border: 1px solid var(--cart-border); border-radius: 50%; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: 24px; }
.cart-empty__title { margin: 0 0 6px; font-size: 18px; font-weight: 700; }
.cart-empty__text { max-width: 390px; margin: 0 0 18px; color: var(--dp-on-surface-variant); font-size: 14px; line-height: 1.5; }

.cart-grid { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(290px, .85fr); align-items: start; gap: 16px; }
.cart-items { display: flex; min-width: 0; flex-direction: column; gap: 10px; }
.cart-seller-group { min-width: 0; overflow: hidden; border: 1px solid var(--cart-border); border-radius: 7px; background: var(--dp-surface-container-lowest); }
.cart-seller-group__header { display: flex; min-height: 52px; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 13px; border-bottom: 1px solid var(--cart-border); background: var(--dp-surface-container-low); }
.cart-seller-group__header span { color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
.cart-seller-group__header h2 { margin: 2px 0 0; color: var(--dp-on-surface); font-size: 14px; font-weight: 700; }
.cart-seller-group__header > strong { color: var(--dp-on-surface); font-size: 13px; font-variant-numeric: tabular-nums; text-align: right; }
.cart-item { display: grid; grid-template-columns: 78px minmax(0, 1fr); gap: 14px; padding: 14px; border: 1px solid var(--cart-border); border-radius: 7px; background: var(--dp-surface-container-lowest); transition: border-color 140ms ease, opacity 140ms ease, background 140ms ease; }
.cart-seller-group .cart-item { border: 0; border-radius: 0; border-bottom: 1px solid var(--cart-border); }
.cart-seller-group .cart-item:last-child { border-bottom: 0; }
.cart-item:hover { border-color: var(--dp-outline); }
.cart-item--pending { opacity: .6; pointer-events: none; }
.cart-item--unavailable { background: var(--dp-surface-container-low); }
.cart-item__media { display: flex; width: 78px; height: 78px; align-items: center; justify-content: center; overflow: hidden; border: 1px solid var(--cart-border); border-radius: 6px; background: var(--dp-surface-container-low); }
.cart-item__media img { width: 100%; height: 100%; object-fit: cover; }
.cart-item__media-icon { width: 30px; height: 30px; }
.cart-item__body { display: flex; min-width: 0; flex-direction: column; gap: 8px; }
.cart-item__top { display: flex; min-width: 0; align-items: flex-start; justify-content: space-between; gap: 12px; }
.cart-item__title { color: var(--dp-on-surface); font-size: 16px; font-weight: 700; line-height: 1.35; text-decoration: none; }
.cart-item__title:hover { text-decoration: underline; text-underline-offset: 3px; }
.cart-item__title--static { cursor: default; }
.cart-item__subtitle { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: 13px; line-height: 1.35; }
.cart-item__actions { display: flex; flex: none; align-items: center; gap: 6px; }
.cart-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 8px; border: 1px solid transparent; border-radius: 99px; font-size: 11px; font-weight: 700; white-space: nowrap; }
.cart-badge--green { border-color: var(--dp-outline-variant); background: var(--dp-surface-container-low); color: var(--dp-on-surface); }
.cart-badge--amber { background: #fffbeb; color: #8a5a00; }
.cart-badge--red, .cart-badge--out { background: var(--dp-error-container); color: var(--dp-on-error-container); }
.cart-badge--muted { background: var(--dp-surface-container); color: var(--dp-outline); }
.cart-item__identifiers { display: flex; flex-wrap: wrap; gap: 8px; }
.cart-item__identifiers > span { display: flex; min-width: min(180px, 100%); flex-direction: column; gap: 2px; padding: 7px 9px; border: 1px solid var(--cart-border); border-radius: 5px; background: var(--dp-surface-container-low); }
.cart-item__identifiers small { color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 650; letter-spacing: .04em; text-transform: uppercase; }
.cart-item__identifiers strong { color: var(--dp-on-surface); font-size: 12px; font-weight: 650; overflow-wrap: anywhere; }
.cart-item__details { display: flex; flex-wrap: wrap; gap: 4px 14px; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.4; }
.cart-item__details strong { color: var(--dp-on-surface); font-weight: 600; }
.cart-item__price-note { display: flex; max-width: 100%; align-items: flex-start; gap: 7px; margin: 0; padding: 8px 10px; border: 1px solid #eed9ae; border-radius: 5px; background: #fffbf1; color: #75500e; font-size: 12px; line-height: 1.4; }
.cart-item__price-note .el-icon { flex: none; margin-top: 1px; }
.cart-item__price-note--warning { border-color: var(--dp-error-container); background: var(--dp-error-container); color: var(--dp-on-error-container); }
.cart-item__footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: auto; padding-top: 10px; border-top: 1px solid var(--cart-border); }
.cart-qty { display: inline-flex; min-height: 34px; align-items: center; gap: 7px; padding: 3px 5px; border: 1px solid var(--cart-border); border-radius: 5px; background: var(--dp-surface-container-lowest); }
.cart-qty__btn { display: inline-flex; width: 24px; height: 24px; align-items: center; justify-content: center; border: 0; border-radius: 4px; background: var(--dp-surface-container-low); color: var(--dp-on-surface); cursor: pointer; }
.cart-qty__btn:hover:not(:disabled) { background: var(--dp-surface-container-high); }
.cart-qty__btn:disabled { opacity: .4; cursor: not-allowed; }
.cart-qty__input { width: 62px; min-width: 0; padding: 3px 2px; border: 0; background: transparent; color: var(--dp-on-surface); text-align: center; font: inherit; font-size: 13px; font-weight: 700; font-variant-numeric: tabular-nums; outline: none; }
.cart-qty__input:focus-visible { border-radius: 3px; outline: 2px solid var(--dp-outline); outline-offset: 1px; }
.cart-qty__unit { color: var(--dp-on-surface-variant); font-size: 11px; }
.cart-item__price { display: flex; flex-direction: column; align-items: flex-end; gap: 2px; text-align: right; }
.cart-item__price-unit { color: var(--dp-on-surface-variant); font-size: 12px; }
.cart-item__price-total { color: var(--dp-on-surface); font-size: 17px; font-weight: 750; font-variant-numeric: tabular-nums; }
.cart-item__remove { display: inline-flex; width: 30px; height: 30px; align-items: center; justify-content: center; border: 1px solid transparent; border-radius: 5px; background: transparent; color: var(--dp-on-surface-variant); cursor: pointer; }
.cart-item__remove:hover:not(:disabled) { border-color: var(--dp-error-container); background: var(--dp-error-container); color: var(--dp-error); }
.cart-item__remove:disabled { opacity: .45; cursor: not-allowed; }

.cart-summary { min-width: 0; }
.cart-summary__card { position: sticky; top: 92px; padding: 17px; border: 1px solid var(--cart-border); border-radius: 7px; background: var(--dp-surface-container-lowest); }
.cart-summary__heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
.cart-summary__heading p { margin: 0 0 2px; color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
.cart-summary__heading h2 { margin: 0; color: var(--dp-on-surface); font-size: 17px; font-weight: 700; }
.cart-summary__count { display: grid; min-width: 30px; height: 30px; place-items: center; padding: 0 8px; border: 1px solid var(--cart-border); border-radius: 50%; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: 12px; font-weight: 700; }
.cart-summary__row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 8px 0; color: var(--dp-on-surface-variant); font-size: 13px; font-variant-numeric: tabular-nums; }
.cart-summary__row span:last-child { color: var(--dp-on-surface); font-weight: 650; text-align: right; }
.cart-summary__divider { margin: 10px 0; border-top: 1px solid var(--cart-border); }
.cart-summary__total { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; padding: 7px 0; color: var(--dp-on-surface); font-size: 12px; font-weight: 650; }
.cart-summary__total strong { color: var(--dp-on-surface); font-size: 17px; font-weight: 750; font-variant-numeric: tabular-nums; text-align: right; }
.cart-summary__note { display: flex; align-items: flex-start; gap: 7px; margin: 9px 0 0; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.45; }
.cart-summary__note .el-icon { flex: none; margin-top: 2px; }
.cart-summary__checkout { width: 100%; min-height: 42px; margin-top: 15px; }
.cart-summary__foot { margin: 9px 0 0; color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.4; text-align: center; }

@media (max-width: 980px) {
    .cart-grid { grid-template-columns: minmax(0, 1fr); }
    .cart-summary__card { position: static; }
}
@media (max-width: 600px) {
    .cart-page { gap: 14px; margin-top: -8px; }
    .cart-header { align-items: flex-start; }
    .cart-header__actions { width: 100%; }
    .cart-grid { gap: 12px; }
    .cart-item { grid-template-columns: 56px minmax(0, 1fr); gap: 10px; padding: 11px; }
    .cart-seller-group__header { align-items: flex-start; flex-direction: column; }
    .cart-item__media { width: 56px; height: 56px; }
    .cart-item__top { padding-right: 0; }
    .cart-item__actions { flex-direction: column-reverse; align-items: flex-end; }
    .cart-item__title { padding-right: 4px; font-size: 14px; }
    .cart-item__subtitle { font-size: 12px; }
    .cart-item__identifiers > span { flex: 1 1 120px; min-width: 0; }
    .cart-item__footer { align-items: flex-end; }
    .cart-qty { gap: 4px; }
    .cart-qty__input { width: 48px; }
    .cart-item__price-total { font-size: 15px; }
    .cart-summary__card { padding: 14px; }
}
</style>
