<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Box, Calendar, CoffeeCup, Document, Location, Lock, PriceTag, WarningFilled } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({ items: { type: Array, default: () => [] }, idempotencyKey: { type: String, required: true } });
const form = useForm({ confirm_terms: false, idempotency_key: props.idempotencyKey });
const cardholder = ref('');
const cardNumber = ref('');
const expiry = ref('');
const cvv = ref('');
const cardFieldsPresent = computed(() => [cardholder, cardNumber, expiry, cvv].every((field) => field.value.trim().length > 0));
const requestErrors = computed(() => [...new Set(Object.values(form.errors).filter(Boolean))]);
const totals = computed(() => {
    const groups = new Map();
    props.items.forEach((item) => {
        if (item.current_line_total === null || !item.currency) return;
        groups.set(item.currency, (groups.get(item.currency) || 0) + Number(item.current_line_total));
    });
    return [...groups.entries()].map(([currency, amount]) => ({ currency, amount }));
});
const sellerGroups = computed(() => {
    const groups = new Map();
    props.items.forEach((item) => {
        const key = item.seller_reference ?? item.seller_name ?? 'seller-unavailable';
        if (!groups.has(key)) groups.set(key, { key, seller: item.seller_name || 'Seller not recorded', items: [], subtotal: 0 });
        const group = groups.get(key);
        group.items.push(item);
        group.subtotal += Number(item.current_line_total || 0);
    });
    return [...groups.values()];
});
const money = (value, currency) => {
    if (value === null || value === undefined) return 'Price on request';
    try { return new Intl.NumberFormat('en-US', { style: 'currency', currency }).format(value); }
    catch { return `${currency} ${Number(value).toFixed(2)}`; }
};
function submit() {
    if (form.processing || !cardFieldsPresent.value || !form.confirm_terms) return;
    // Card values are deliberately never included in the Inertia form/request.
    cardholder.value = '';
    cardNumber.value = '';
    expiry.value = '';
    cvv.value = '';
    form.post(route('checkout.placeOrder'), { preserveScroll: true });
}
</script>

<template>
    <MainLayout title="Review coffee purchase">
        <Head title="Review coffee purchase" />
        <main class="coffee-checkout">
            <header class="cc-head">
                <div class="cc-head__copy">
                    <p class="cc-kicker"><el-icon><Document /></el-icon> Checkout review</p>
                    <h1 class="dp-display-md">Review your coffee purchase</h1>
                    <p class="cc-sub">Review the seller orders and complete a simulated card payment. This demo does not charge a card.</p>
                </div>
                <Link :href="route('checkout.index')" class="cc-back"><el-icon><ArrowLeft /></el-icon> Back to cart</Link>
            </header>

            <div class="cc-layout">
                <section class="cc-list">
                    <section v-for="group in sellerGroups" :key="group.key" class="cc-seller-group">
                    <header class="cc-seller-group__header"><strong>{{ group.seller }}</strong><span>Seller order subtotal · {{ money(group.subtotal, items[0]?.currency) }}</span></header>
                    <article v-for="item in group.items" :key="item.id" class="cc-item">
                        <div class="cc-icon"><el-icon><CoffeeCup /></el-icon></div>
                        <div class="cc-item__main">
                            <div class="cc-item__top">
                                <div>
                                    <h2>{{ item.name || 'Coffee listing' }}</h2>
                                    <p>{{ item.subtitle }}</p>
                                    <div class="cc-identifiers"><span><el-icon><PriceTag /></el-icon> {{ item.listing_reference }}</span><span><el-icon><Box /></el-icon> Lot {{ item.physical_lot_reference || 'not recorded' }}</span></div>
                                </div>
                                <strong class="cc-price">{{ money(item.current_line_total, item.currency) }}</strong>
                            </div>
                            <div class="cc-facts">
                                <div><span class="cc-fact-label">Seller</span><strong>{{ item.seller_name || 'Listing seller' }}</strong></div>
                                <div><span class="cc-fact-label"><el-icon><Box /></el-icon>Quantity</span><strong>{{ item.quantity }} {{ item.unit }}</strong></div>
                                <div><span class="cc-fact-label"><el-icon><PriceTag /></el-icon>Current listed price</span><strong>{{ money(item.current_price, item.currency) }} / {{ item.unit }}</strong></div>
                                <div v-if="item.current_price !== item.unit_price"><span class="cc-fact-label">Cart price when added</span><strong>{{ money(item.unit_price, item.currency) }} / {{ item.unit }} · listing price has changed</strong></div>
                                <div><span class="cc-fact-label">Availability</span><strong>{{ item.available_quantity }} {{ item.unit }} available</strong></div>
                                <div><span class="cc-fact-label"><el-icon><Location /></el-icon>Delivery destination</span><strong>{{ item.delivery_destination || 'To be agreed with seller' }}</strong></div>
                                <div><span class="cc-fact-label"><el-icon><Calendar /></el-icon>Preferred delivery</span><strong>{{ item.preferred_delivery_period || 'To be agreed with seller' }}</strong></div>
                                <div v-if="item.requirements?.packaging"><span class="cc-fact-label">Packaging</span><strong>{{ item.requirements.packaging }}</strong></div>
                                <div v-if="item.requirements?.notes" class="cc-facts__wide"><span class="cc-fact-label">Additional requirements</span><strong>{{ item.requirements.notes }}</strong></div>
                            </div>
                        </div>
                    </article>
                    </section>
                </section>

                <aside class="cc-summary">
                    <section class="cc-card">
                        <div class="cc-demo-label"><el-icon><WarningFilled /></el-icon> DEMO PAYMENT · NO REAL MONEY WILL BE CHARGED</div>
                        <div class="cc-card__heading"><span class="cc-card__icon"><el-icon><Document /></el-icon></span><div><h2>Order summary</h2><p>{{ items.length }} {{ items.length === 1 ? 'listing' : 'listings' }} from {{ sellerGroups.length }} {{ sellerGroups.length === 1 ? 'seller' : 'sellers' }}</p></div></div>
                        <div class="cc-row"><span>Listings</span><strong>{{ items.length }}</strong></div>
                        <div v-for="group in sellerGroups" :key="group.key" class="cc-row"><span>{{ group.seller }} subtotal</span><strong>{{ money(group.subtotal, items[0]?.currency) }}</strong></div>
                        <div v-for="total in totals" :key="total.currency" class="cc-row cc-row--total"><span>Combined amount payable · {{ total.currency }}</span><strong>{{ money(total.amount, total.currency) }}</strong></div>
                        <p v-if="!totals.length" class="cc-muted">Some listing prices require seller confirmation.</p>
                        <p class="cc-muted">No delivery charge is recorded for these listings, so none is added here. Sellers can confirm delivery terms with you.</p>
                    </section>
                    <section class="cc-card cc-next">
                        <div class="cc-card__heading"><span class="cc-card__icon"><el-icon><Lock /></el-icon></span><div><h2>Credit or debit card</h2><p>Demo form only · any entered details are accepted</p></div></div>
                        <div class="cc-card-fields">
                            <label class="cc-field cc-field--wide"><span>Cardholder name</span><input v-model="cardholder" autocomplete="off" placeholder="Name shown on card"></label>
                            <label class="cc-field cc-field--wide"><span>Card number</span><input v-model="cardNumber" inputmode="numeric" autocomplete="off" placeholder="Enter any demo card number"></label>
                            <label class="cc-field"><span>Expiry date</span><input v-model="expiry" autocomplete="off" placeholder="MM / YY"></label>
                            <label class="cc-field"><span>CVV</span><input v-model="cvv" inputmode="numeric" autocomplete="off" placeholder="Any code"></label>
                        </div>
                        <p class="cc-card-privacy"><el-icon><Lock /></el-icon> Card details remain temporarily in this page and are cleared when Pay Now is pressed. They are never sent to Bean Origin or saved.</p>
                        <label class="cc-confirm"><input v-model="form.confirm_terms" type="checkbox"><span>I confirm the listings and quantities shown above. I understand payment is simulated and no real funds are received.</span></label>
                        <small v-if="form.errors.confirm_terms" class="cc-error">{{ form.errors.confirm_terms }}</small>
                        <small v-if="form.errors.cart" class="cc-error">{{ form.errors.cart }}</small>
                        <div v-if="requestErrors.length" class="cc-errors" role="alert" aria-live="polite"><el-icon><WarningFilled /></el-icon><ul><li v-for="error in requestErrors" :key="error">{{ error }}</li></ul></div>
                        <button class="cc-submit" type="button" :disabled="!form.confirm_terms || !cardFieldsPresent || form.processing" @click="submit">
                            {{ form.processing ? 'Processing demo payment…' : 'Pay Now' }} <el-icon v-if="!form.processing"><ArrowRight /></el-icon>
                        </button>
                        <p class="cc-submit-note">A successful demo payment creates one payment record, separate seller orders, and 24-hour demo settlements.</p>
                    </section>
                </aside>
            </div>
        </main>
    </MainLayout>
</template>

<style scoped>
.coffee-checkout { display: flex; flex-direction: column; gap: var(--dp-page-section-gap, 16px); color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.cc-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; padding-bottom: 16px; border-bottom: 1px solid var(--dp-outline-variant); }
.cc-head__copy { min-width: 0; }
.cc-kicker { display: flex; align-items: center; gap: 7px; margin: 0 0 5px; color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 750; letter-spacing: .05em; text-transform: uppercase; }
.cc-kicker .el-icon { color: var(--dp-primary); font-size: 14px; }
.cc-head h1 { margin: 0 0 6px; }
.cc-sub { max-width: 760px; margin: 0; color: var(--dp-on-surface-variant); line-height: 1.5; }
.cc-back { display: inline-flex; min-height: 36px; flex: 0 0 auto; align-items: center; gap: 7px; padding: 0 11px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-size: 12px; font-weight: 650; text-decoration: none; }
.cc-back:hover { background: var(--dp-surface-container-low); }
.cc-layout { display: grid; grid-template-columns: minmax(0, 1.65fr) minmax(290px, .8fr); gap: var(--dp-card-gap, 12px); align-items: start; }
.cc-list, .cc-summary { display: grid; gap: var(--dp-card-gap, 12px); min-width: 0; }
.cc-seller-group { display: grid; min-width: 0; gap: 0; overflow: hidden; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius, 6px); background: var(--dp-surface-container-lowest); }
.cc-seller-group__header { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 14px; border-bottom: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: 12px; }
.cc-seller-group__header span { color: var(--dp-on-surface-variant); font-variant-numeric: tabular-nums; }
.cc-item, .cc-card { min-width: 0; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius, 6px); background: var(--dp-surface-container-lowest); }
.cc-seller-group .cc-item { border: 0; border-radius: 0; border-bottom: 1px solid var(--dp-outline-variant); }
.cc-seller-group .cc-item:last-child { border-bottom: 0; }
.cc-item { display: grid; grid-template-columns: 38px minmax(0, 1fr); gap: 12px; padding: var(--dp-card-content-padding, 16px); }
.cc-icon, .cc-card__icon { display: grid; width: 36px; height: 36px; flex: 0 0 auto; place-items: center; border: 1px solid var(--dp-outline-variant); border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 17px; }
.cc-item__main { min-width: 0; }
.cc-item__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; }
.cc-item__top > div { min-width: 0; }
.cc-item h2 { margin: 0; color: var(--dp-on-surface); font-size: 15px; font-weight: 700; line-height: 1.35; }
.cc-item p { margin: 3px 0 6px; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.4; }
.cc-identifiers { display: flex; flex-wrap: wrap; gap: 6px 13px; color: var(--dp-on-surface-variant); font-size: 11px; }
.cc-identifiers span { display: inline-flex; align-items: center; gap: 4px; }
.cc-identifiers .el-icon { color: var(--dp-primary); }
.cc-price { flex: 0 0 auto; color: var(--dp-on-surface); font-size: 14px; font-variant-numeric: tabular-nums; }
.cc-facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 11px 16px; margin-top: 13px; padding-top: 12px; border-top: 1px solid var(--dp-outline-variant); }
.cc-facts div { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.cc-fact-label { display: inline-flex; align-items: center; gap: 5px; color: var(--dp-on-surface-variant); font-size: 11px; }
.cc-fact-label .el-icon { color: var(--dp-primary); font-size: 12px; }
.cc-facts strong { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: 12px; font-weight: 600; line-height: 1.4; }
.cc-facts__wide { grid-column: 1 / -1; }
.cc-card { padding: var(--dp-card-content-padding, 16px); }
.cc-card__heading { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
.cc-card__heading > div { min-width: 0; }
.cc-card__heading h2 { margin: 0; color: var(--dp-on-surface); font-size: 15px; font-weight: 700; }
.cc-card__heading p { margin: 2px 0 0; color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.4; }
.cc-row { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--dp-outline-variant); font-size: 12px; }
.cc-row span, .cc-muted { color: var(--dp-on-surface-variant); }
.cc-row strong { color: var(--dp-on-surface); font-variant-numeric: tabular-nums; text-align: right; }
.cc-row--total { margin-top: 7px; border-top: 1px solid var(--dp-outline-variant); font-weight: 750; }
.cc-muted { margin: 9px 0 0; font-size: 12px; line-height: 1.45; }
.cc-steps { display: grid; gap: 12px; margin: 0; padding: 0; list-style: none; }
.cc-steps li { display: flex; align-items: flex-start; gap: 9px; }
.cc-steps li > span { display: grid; width: 23px; height: 23px; flex: 0 0 auto; place-items: center; border-radius: 50%; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 11px; font-weight: 750; }
.cc-steps li div { display: grid; gap: 2px; padding-top: 1px; }
.cc-steps strong { color: var(--dp-on-surface); font-size: 12px; }
.cc-steps small { color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.4; }
.cc-payment { display: flex; align-items: flex-start; gap: 9px; margin-top: 14px; padding: 11px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-low); font-size: 12px; }
.cc-payment > .el-icon { flex: 0 0 auto; margin-top: 1px; color: var(--dp-primary); }
.cc-payment > span { display: grid; min-width: 0; gap: 3px; }
.cc-payment__status { display: flex; align-items: center; justify-content: space-between; gap: 10px; color: var(--dp-on-surface-variant); }
.cc-payment__status strong { color: var(--dp-on-surface); }
.cc-payment small { color: var(--dp-on-surface-variant); line-height: 1.4; }
.cc-confirm { display: flex; gap: 9px; align-items: flex-start; margin: 14px 0 6px; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.45; cursor: pointer; }
.cc-confirm input { flex: 0 0 auto; margin: 2px 0 0; accent-color: var(--dp-primary); }
.cc-error { display: block; margin-top: 5px; color: var(--dp-error); font-size: 12px; }
.cc-errors { display: flex; align-items: flex-start; gap: 8px; margin-top: 10px; padding: 10px 11px; border: 1px solid var(--dp-error); border-radius: 6px; background: var(--dp-error-container); color: var(--dp-on-surface); font-size: 12px; line-height: 1.4; }
.cc-errors > .el-icon { flex: 0 0 auto; margin-top: 1px; color: var(--dp-error); }
.cc-errors ul { display: grid; gap: 3px; margin: 0; padding-left: 15px; }
.cc-submit { display: flex; width: 100%; min-height: 42px; justify-content: center; align-items: center; gap: 8px; margin-top: 12px; padding: 8px 12px; border: 1px solid var(--dp-primary); border-radius: 6px; background: var(--dp-primary); color: var(--dp-on-primary); font: inherit; font-weight: 700; cursor: pointer; }
.cc-submit:hover:not(:disabled) { background: var(--dp-primary-container); }
.cc-submit:disabled { opacity: .55; cursor: not-allowed; }
.cc-submit-note { margin: 8px 0 0; color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.4; text-align: center; }
.cc-demo-label { display: flex; align-items: center; gap: 7px; margin-bottom: 13px; padding: 9px 10px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: 11px; font-weight: 800; letter-spacing: .035em; }
.cc-card-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 11px; }
.cc-field { display: grid; min-width: 0; gap: 5px; color: var(--dp-on-surface); font-size: 12px; font-weight: 650; }
.cc-field--wide { grid-column: 1 / -1; }
.cc-field input { width: 100%; min-height: 39px; box-sizing: border-box; padding: 8px 10px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font: inherit; font-weight: 400; }
.cc-field input:focus { border-color: var(--dp-primary); outline: 2px solid color-mix(in srgb, var(--dp-primary) 18%, transparent); outline-offset: 1px; }
.cc-card-privacy { display: flex; align-items: flex-start; gap: 6px; margin: 9px 0 0; color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.4; }
.cc-card-privacy .el-icon { flex: 0 0 auto; margin-top: 1px; }
@media (max-width: 920px) { .cc-layout { grid-template-columns: minmax(0, 1fr); } .cc-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; } }
@media (max-width: 640px) { .cc-head { display: block; } .cc-back { margin-top: 12px; } .cc-summary { grid-template-columns: 1fr; } .cc-item { grid-template-columns: 32px minmax(0, 1fr); gap: 9px; padding: 12px; } .cc-icon { width: 32px; height: 32px; font-size: 15px; } .cc-facts { gap: 10px; } }
@media (max-width: 500px) { .cc-seller-group__header { align-items: flex-start; flex-direction: column; } }
@media (max-width: 460px) { .cc-item__top { display: block; } .cc-price { display: block; margin-top: 7px; } .cc-facts { grid-template-columns: 1fr; } .cc-facts__wide { grid-column: auto; } }
@media (max-width: 460px) { .cc-card-fields { grid-template-columns: 1fr; } .cc-field--wide { grid-column: auto; } }
</style>
