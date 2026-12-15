<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Box, CircleCheck, Document, Lock, Van } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({ items: { type: Array, default: () => [] }, paymentStatus: { type: String, default: 'pending' }, paymentAvailable: { type: Boolean, default: false } });
const form = useForm({ confirm_terms: false });
const totals = computed(() => {
    const groups = new Map();
    props.items.forEach((item) => {
        if (item.current_line_total === null || !item.currency) return;
        groups.set(item.currency, (groups.get(item.currency) || 0) + Number(item.current_line_total));
    });
    return [...groups.entries()].map(([currency, amount]) => ({ currency, amount }));
});
const money = (value, currency) => {
    if (value === null || value === undefined) return 'Price on request';
    try { return new Intl.NumberFormat('en-US', { style: 'currency', currency }).format(value); }
    catch { return `${currency} ${Number(value).toFixed(2)}`; }
};
function submit() { if (!form.processing) form.post(route('checkout.requests.store'), { preserveScroll: true }); }
</script>

<template>
    <MainLayout title="Review coffee purchase">
        <Head title="Review coffee purchase" />
        <main class="coffee-checkout">
            <header class="cc-head">
                <div>
                    <p class="cc-kicker">Checkout preparation</p>
                    <h1 class="dp-display-md">Review your coffee requests</h1>
                    <p class="cc-sub">Confirm the selected lots and delivery preferences. This sends a purchase request to each seller; it does not create an order, reserve stock or charge a payment method.</p>
                </div>
                <Link :href="route('checkout.index')" class="cc-back"><el-icon><ArrowLeft /></el-icon> Back to cart</Link>
            </header>

            <div class="cc-layout">
                <section class="cc-list">
                    <article v-for="item in items" :key="item.id" class="cc-item">
                        <div class="cc-icon"><el-icon><Box /></el-icon></div>
                        <div class="cc-item__main">
                            <div class="cc-item__top">
                                <div>
                                    <h2>{{ item.name || 'Coffee listing' }}</h2>
                                    <p>{{ item.subtitle }}</p>
                                    <span class="cc-reference">Listing {{ item.listing_reference }} · Lot {{ item.physical_lot_reference || 'not recorded' }}</span>
                                </div>
                                    <strong class="cc-price">{{ money(item.current_line_total, item.currency) }}</strong>
                            </div>
                            <div class="cc-facts">
                                <div><span>Seller</span><strong>{{ item.seller_name || 'Listing seller' }}</strong></div>
                                <div><span>Quantity</span><strong>{{ item.quantity }} {{ item.unit }}</strong></div>
                                <div><span>Current listed price</span><strong>{{ money(item.current_price, item.currency) }} / {{ item.unit }}</strong></div>
                                <div v-if="item.current_price !== item.unit_price"><span>Cart price when added</span><strong>{{ money(item.unit_price, item.currency) }} / {{ item.unit }} · listing price has changed</strong></div>
                                <div><span>Availability</span><strong>{{ item.available_quantity }} {{ item.unit }} available</strong></div>
                                <div><span>Delivery destination</span><strong>{{ item.delivery_destination || 'To be agreed with seller' }}</strong></div>
                                <div><span>Preferred delivery</span><strong>{{ item.preferred_delivery_period || 'To be agreed with seller' }}</strong></div>
                                <div v-if="item.requirements?.packaging"><span>Packaging</span><strong>{{ item.requirements.packaging }}</strong></div>
                                <div v-if="item.requirements?.notes" class="cc-facts__wide"><span>Additional requirements</span><strong>{{ item.requirements.notes }}</strong></div>
                            </div>
                        </div>
                    </article>
                </section>

                <aside class="cc-summary">
                    <section class="cc-card">
                        <h2><el-icon><Document /></el-icon> Purchase summary</h2>
                        <div class="cc-row"><span>Listings</span><strong>{{ items.length }}</strong></div>
                        <div v-for="total in totals" :key="total.currency" class="cc-row"><span>Indicative subtotal · {{ total.currency }}</span><strong>{{ money(total.amount, total.currency) }}</strong></div>
                        <p v-if="!totals.length" class="cc-muted">Some listing prices require seller confirmation.</p>
                        <p class="cc-muted">Shipping and other charges are not included unless confirmed in the seller's quotation.</p>
                    </section>
                    <section class="cc-card cc-next">
                        <h2><el-icon><CircleCheck /></el-icon> What happens next</h2>
                        <ol>
                            <li>Your listing-specific requests go to the respective sellers with current listed terms as context.</li>
                            <li>Sellers provide quotations for review and negotiation.</li>
                            <li>Both parties sign the agreed purchase agreement.</li>
                            <li>Stock is reserved and an order is created only after the signed agreement is activated.</li>
                        </ol>
                        <div class="cc-payment"><el-icon><Lock /></el-icon><span>Payment status: <strong>Pending</strong><small>Payment becomes available after commercial terms and agreement are complete.</small></span></div>
                        <label class="cc-confirm"><input v-model="form.confirm_terms" type="checkbox"><span>I confirm the listings, quantities and delivery preferences above. I understand this submits requests only and does not charge me or reserve stock.</span></label>
                        <small v-if="form.errors.confirm_terms" class="cc-error">{{ form.errors.confirm_terms }}</small>
                        <small v-if="form.errors.cart" class="cc-error">{{ form.errors.cart }}</small>
                        <button class="cc-submit" type="button" :disabled="!form.confirm_terms || form.processing" @click="submit">
                            {{ form.processing ? 'Sending requests…' : 'Send Purchase Requests' }} <el-icon v-if="!form.processing"><ArrowRight /></el-icon>
                        </button>
                    </section>
                </aside>
            </div>
        </main>
    </MainLayout>
</template>

<style scoped>
.coffee-checkout { display: flex; flex-direction: column; gap: 16px; margin-top: -20px; color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.cc-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; border-bottom: 1px solid var(--dp-outline-variant); padding-bottom: 14px; }
.cc-kicker { margin: 0 0 4px; color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
.cc-head h1 { margin: 0 0 5px; }
.cc-sub { max-width: 780px; margin: 0; color: var(--dp-on-surface-variant); line-height: 1.5; }
.cc-back { display: inline-flex; align-items: center; gap: 6px; flex: none; color: var(--dp-on-surface); text-decoration: none; font-weight: 650; }
.cc-layout { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(290px, .8fr); gap: 14px; align-items: start; }
.cc-list, .cc-summary { display: grid; gap: 10px; min-width: 0; }
.cc-item, .cc-card { border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius, 6px); background: var(--dp-surface-container-lowest); }
.cc-item { display: grid; grid-template-columns: 40px minmax(0, 1fr); gap: 12px; padding: 14px; }
.cc-icon { display: grid; width: 38px; height: 38px; place-items: center; border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: 18px; }
.cc-item__main { min-width: 0; }
.cc-item__top { display: flex; justify-content: space-between; gap: 12px; }
.cc-item h2 { margin: 0; font-size: 16px; font-weight: 700; }
.cc-item p { margin: 3px 0; color: var(--dp-on-surface-variant); font-size: 13px; }
.cc-reference { color: var(--dp-on-surface-variant); font-size: 12px; }
.cc-price { flex: none; font-size: 14px; }
.cc-facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px 16px; margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--dp-outline-variant); }
.cc-facts div { display: flex; min-width: 0; flex-direction: column; gap: 2px; }
.cc-facts span { color: var(--dp-on-surface-variant); font-size: 12px; }
.cc-facts strong { overflow-wrap: anywhere; font-size: 13px; font-weight: 600; }
.cc-facts__wide { grid-column: 1 / -1; }
.cc-card { padding: 15px; }
.cc-card h2 { display: flex; align-items: center; gap: 8px; margin: 0 0 12px; font-size: 15px; }
.cc-row { display: flex; justify-content: space-between; gap: 10px; padding: 8px 0; border-bottom: 1px solid var(--dp-outline-variant); font-size: 13px; }
.cc-row span, .cc-muted { color: var(--dp-on-surface-variant); }
.cc-row strong { text-align: right; }
.cc-muted { margin: 9px 0 0; font-size: 12px; line-height: 1.45; }
.cc-next ol { margin: 0; padding-left: 19px; color: var(--dp-on-surface-variant); font-size: 13px; line-height: 1.5; }
.cc-next li + li { margin-top: 6px; }
.cc-payment { display: flex; gap: 9px; margin-top: 14px; padding: 10px; border: 1px solid var(--dp-outline-variant); border-radius: 5px; background: var(--dp-surface-container-low); font-size: 13px; }
.cc-payment > .el-icon { margin-top: 2px; }
.cc-payment span { display: flex; flex-direction: column; gap: 2px; }
.cc-payment small { color: var(--dp-on-surface-variant); }
.cc-confirm { display: flex; gap: 9px; align-items: flex-start; margin: 14px 0 6px; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.45; cursor: pointer; }
.cc-confirm input { margin: 2px 0 0; accent-color: var(--dp-primary); }
.cc-error { display: block; margin-top: 5px; color: #b42318; font-size: 12px; }
.cc-submit { display: flex; width: 100%; min-height: 40px; justify-content: center; align-items: center; gap: 8px; margin-top: 10px; border: 1px solid var(--dp-primary); border-radius: 6px; background: var(--dp-primary); color: var(--dp-on-primary); font: inherit; font-weight: 700; cursor: pointer; }
.cc-submit:disabled { opacity: .55; cursor: not-allowed; }
@media (max-width: 800px) { .cc-layout { grid-template-columns: 1fr; } }
@media (max-width: 560px) { .cc-head { display: block; } .cc-back { margin-top: 10px; } .cc-item { grid-template-columns: 32px minmax(0,1fr); gap: 9px; padding: 11px; } .cc-icon { width: 32px; height: 32px; } .cc-item__top { display: block; } .cc-price { display: block; margin-top: 5px; } .cc-facts { grid-template-columns: 1fr; } }
</style>
