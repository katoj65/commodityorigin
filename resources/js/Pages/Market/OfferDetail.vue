<script setup>
import { computed, onBeforeUnmount, onMounted } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Box, CollectionTag, Coin, Location, User, Van, Calendar, CoffeeCup, CircleCheck, ArrowLeft, ShoppingCart } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    offer: { type: Object, required: true },
    cropTypes: { type: Array, default: () => [] },
});

const submissionToken = () => globalThis.crypto?.randomUUID?.() || `${Date.now()}-${Math.random().toString(16).slice(2)}`;
const cropType = computed(() => props.cropTypes.includes(props.offer.type) ? props.offer.type : '');
const enquiry = useForm({
    submission_token: submissionToken(),
    market_id: props.offer.id,
    crop_type: cropType.value,
    quantity: '',
    unit: props.offer.unit || 'kg',
    target_price: '',
    currency: props.offer.currency || '',
    incoterm: props.offer.incoterm || '',
    destination: '',
    preferred_delivery_date: '',
    notes: '',
});
const withdrawForm = useForm({});
const formattedPrice = computed(() => props.offer.price == null ? 'Price on request' : `${props.offer.currency || 'USD'} ${Number(props.offer.price).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} / ${props.offer.unit}`);
const quantity = (value) => `${Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 2 })} ${props.offer.unit}`;
const proposalHistory = computed(() => Array.isArray(props.offer.proposal_history) ? props.offer.proposal_history : []);
const proposalQuantity = (proposal) => `${Number(proposal.quantity || 0).toLocaleString(undefined, { maximumFractionDigits: 2 })} ${proposal.unit || props.offer.unit}`;
const proposalPrice = (proposal) => `${proposal.currency || props.offer.currency || ''} ${Number(proposal.price || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 4 })} / ${proposal.unit || props.offer.unit}`.trim();
const proposalStatus = (status) => ({ pending: 'Pending review', accepted: 'Accepted', rejected: 'Rejected', withdrawn: 'Withdrawn' })[String(status || '').toLowerCase()] || status || 'Submitted';
const submitEnquiry = () => enquiry.post(route('buyer-requests.store'), { preserveScroll: true });
const withdrawOffer = () => withdrawForm.post(route('offers.withdraw', props.offer.id), { preserveScroll: true });

function refreshProposalHistory(event) {
    if (Number(event.detail?.marketId) !== Number(props.offer.id)) return;

    router.reload({ only: ['offer'], preserveScroll: true, preserveState: true });
}

onMounted(() => window.addEventListener('bean-origin:offer-proposal-submitted', refreshProposalHistory));
onBeforeUnmount(() => window.removeEventListener('bean-origin:offer-proposal-submitted', refreshProposalHistory));
</script>

<template>
    <MainLayout title="Offer details">
        <Head :title="`${offer.title} · Offer`" />
        <main class="offer-detail">
            <div class="offer-back-row"><Link :href="route('offers.index')" class="offer-back"><el-icon><ArrowLeft /></el-icon> Back to Offers</Link><span class="offer-detail__status">{{ offer.status }}</span></div>
            <header class="offer-detail__header">
                <div>
                    <p class="offer-detail__eyebrow">OFFER {{ offer.reference }}</p>
                    <h1 class="dp-display-md">{{ offer.title }}</h1>
                        <p v-if="offer.description" class="offer-detail__description">{{ offer.description }}</p>
                    <div class="offer-detail__identity">
                        <span v-if="offer.type"><el-icon><CoffeeCup /></el-icon>{{ offer.type }}</span>
                        <span v-if="offer.grade"><el-icon><CollectionTag /></el-icon>{{ offer.grade }}</span>
                        <span v-if="offer.origin"><el-icon><Location /></el-icon>{{ offer.origin }}<template v-if="offer.region"> · {{ offer.region }}</template></span>
                        <span v-if="offer.process">{{ offer.process }}</span>
                        <span v-if="offer.crop_year">Crop year {{ offer.crop_year }}</span>
                    </div>
                </div>
                <div class="offer-detail__price"><span>Asking price</span><strong>{{ formattedPrice }}</strong><small>{{ offer.pricing_type || 'Commercial offer' }}</small></div>
            </header>

            <div class="offer-detail__layout">
                <div class="offer-detail__main">
                    <section class="od-card">
                        <div class="od-title"><el-icon><CoffeeCup /></el-icon><div><h2>Coffee details</h2><p>Information recorded against the linked physical lot</p></div></div>
                        <div class="od-facts">
                            <div><span>Coffee type</span><strong>{{ offer.type || 'Not recorded' }}</strong></div>
                            <div><span>Grade</span><strong>{{ offer.grade || 'Not recorded' }}</strong></div>
                            <div><span>Origin</span><strong>{{ [offer.origin, offer.region].filter(Boolean).join(' · ') || 'Not recorded' }}</strong></div>
                            <div><span>Processing</span><strong>{{ offer.process || 'Not recorded' }}</strong></div>
                            <div><span>Crop year</span><strong>{{ offer.crop_year || 'Not recorded' }}</strong></div>
                            <div><span>Physical lot</span><strong>{{ offer.lot_reference || 'Not linked' }}</strong></div>
                            <div><span>Cup score</span><strong>{{ offer.quality_score ?? 'Not recorded' }}</strong></div>
                            <div><span>Moisture</span><strong>{{ offer.quality?.moisture != null ? `${offer.quality.moisture}%` : 'Not recorded' }}</strong></div>
                            <div><span>Screen size</span><strong>{{ offer.quality?.screen || 'Not recorded' }}</strong></div>
                            <div><span>Defects</span><strong>{{ offer.quality?.defects_percentage != null ? `${offer.quality.defects_percentage}%` : 'Not recorded' }}</strong></div>
                        </div>
                        <div v-if="offer.quality?.sensory" class="od-sensory">
                            <div v-for="item in [
                                ['Aroma score', offer.quality.sensory.aroma_score],
                                ['Acidity score', offer.quality.sensory.acidity_score],
                                ['Body score', offer.quality.sensory.body_score],
                                ['Aftertaste score', offer.quality.sensory.aftertaste_score],
                            ].filter(([, value]) => value != null)" :key="item[0]">
                                <span>{{ item[0] }}</span><strong>{{ item[1] }}</strong>
                            </div>
                            <p v-if="offer.quality.sensory.fragrance_notes || offer.quality.sensory.flavor_notes || offer.quality.sensory.cupping_notes">
                                {{ [offer.quality.sensory.fragrance_notes, offer.quality.sensory.flavor_notes, offer.quality.sensory.cupping_notes].filter(Boolean).join(' · ') }}
                            </p>
                        </div>
                        <div class="od-actions"><Link :href="route('inspection.listing', offer.id)" class="od-button od-button--outline"><el-icon><CircleCheck /></el-icon> Inspect lot and traceability</Link></div>
                    </section>

                    <section class="od-card">
                        <div class="od-title"><el-icon><Van /></el-icon><div><h2>Commercial details</h2><p>Current terms for this listing</p></div></div>
                        <div class="od-facts">
                            <div><span>Offered quantity</span><strong>{{ quantity(offer.quantity) }}</strong></div>
                            <div><span>Available quantity</span><strong>{{ quantity(offer.available_quantity) }}</strong></div>
                            <div><span>Minimum order</span><strong>{{ offer.minimum_order_quantity > 0 ? quantity(offer.minimum_order_quantity) : 'No minimum listed' }}</strong></div>
                            <div><span>Unit price</span><strong>{{ formattedPrice }}</strong></div>
                            <div><span>Pricing</span><strong>{{ offer.pricing_type || 'Not recorded' }}</strong></div>
                            <div><span>Packaging</span><strong>{{ offer.packaging || 'Not recorded' }}</strong></div>
                            <div><span>Delivery location</span><strong>{{ offer.delivery_location || 'Not recorded' }}</strong></div>
                            <div><span>Incoterm</span><strong>{{ offer.incoterm || 'Not recorded' }}</strong></div>
                            <div><span>Payment terms</span><strong>{{ offer.payment_terms || 'Not recorded' }}</strong></div>
                            <div><span>Expected availability</span><strong>{{ offer.available_from || 'Not recorded' }}</strong></div>
                            <div><span>Offer valid until</span><strong>{{ offer.offer_expires_at || 'No expiry recorded' }}</strong></div>
                            <div><span>Published</span><strong>{{ offer.published_at ? new Date(offer.published_at).toLocaleDateString() : '—' }}</strong></div>
                        </div>
                        <p v-if="offer.commercial_notes" class="od-notes">{{ offer.commercial_notes }}</p>
                    </section>
                    <section v-if="offer.terms_history?.length" class="od-card">
                        <div class="od-title"><el-icon><Calendar /></el-icon><div><h2>Previous commercial terms</h2><p>Earlier listing terms remain recorded for reference</p></div></div>
                        <div v-for="(entry, index) in offer.terms_history" :key="`${entry.changed_at}-${index}`" class="od-history-row">
                            <span>{{ entry.changed_at ? new Date(entry.changed_at).toLocaleString() : 'Earlier terms' }}</span>
                            <strong>{{ entry.terms.currency || offer.currency }} {{ Number(entry.terms.price_per_unit || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }} / {{ entry.terms.unit || offer.unit }}</strong>
                            <small>{{ Number(entry.terms.quantity || 0).toLocaleString() }} {{ entry.terms.unit || offer.unit }} offered</small>
                        </div>
                    </section>
                    <section class="od-card">
                        <div class="od-title"><el-icon><CollectionTag /></el-icon><div><h2>Negotiation history</h2><p>Submitted proposals linked to this listing</p></div><span class="od-proposal-count">{{ proposalHistory.length }}</span></div>
                        <div v-if="proposalHistory.length" class="od-proposal-list">
                            <article v-for="proposal in proposalHistory" :key="proposal.id" class="od-proposal">
                                <header class="od-proposal__header">
                                    <div><strong>{{ proposal.reference }}</strong><span>{{ proposal.participant }}</span></div>
                                    <div class="od-proposal__status"><span>{{ proposalStatus(proposal.status) }}</span><time>{{ proposal.submitted_at || 'Date not recorded' }}</time></div>
                                </header>
                                <dl class="od-proposal__terms">
                                    <div><dt>Quantity</dt><dd>{{ proposalQuantity(proposal) }}</dd></div>
                                    <div><dt>Proposed price</dt><dd>{{ proposalPrice(proposal) }}</dd></div>
                                    <div><dt>Destination</dt><dd>{{ proposal.destination || 'Not recorded' }}</dd></div>
                                    <div><dt>Delivery term</dt><dd>{{ proposal.incoterm || 'Not recorded' }}</dd></div>
                                    <div><dt>Preferred date</dt><dd>{{ proposal.preferred_delivery_date || 'Not recorded' }}</dd></div>
                                </dl>
                                <p v-if="proposal.notes" class="od-proposal__notes">{{ proposal.notes }}</p>
                            </article>
                        </div>
                        <p v-else class="od-proposal-empty">No proposals have been submitted for this listing.</p>
                    </section>
                </div>

                <aside class="offer-detail__side">
                    <section class="od-card od-seller">
                        <div class="od-title"><el-icon><User /></el-icon><div><h2>Seller</h2><p>Listing owner</p></div></div>
                        <strong>{{ offer.seller }}</strong>
                    </section>

                    <section v-if="offer.can_enquire" class="od-card od-enquiry">
                        <div class="od-title"><el-icon><ShoppingCart /></el-icon><div><h2>Start a negotiation</h2><p>Send a listing-specific enquiry to the seller</p></div></div>
                        <div class="od-enquiry__note">The seller can respond with a quotation. Agreement signing and stock reservation remain part of the existing trade process.</div>
                        <form class="od-form" @submit.prevent="submitEnquiry">
                            <label><span>Coffee type</span><el-select v-model="enquiry.crop_type" placeholder="Select coffee type"><el-option v-for="type in cropTypes" :key="type" :label="type" :value="type" /></el-select><small v-if="enquiry.errors.crop_type">{{ enquiry.errors.crop_type }}</small></label>
                            <label><span>Requested quantity</span><el-input v-model="enquiry.quantity" type="number" min="0.01" :max="offer.available_quantity" step="0.01" :placeholder="`Up to ${offer.available_quantity} ${offer.unit}`" /><small v-if="enquiry.errors.quantity || enquiry.errors.market_id">{{ enquiry.errors.quantity || enquiry.errors.market_id }}</small></label>
                            <label><span>Proposed price <em>Optional</em></span><el-input v-model="enquiry.target_price" type="number" min="0.01" step="0.01" placeholder="Use asking price" /><small v-if="enquiry.errors.target_price">{{ enquiry.errors.target_price }}</small></label>
                            <label><span>Currency</span><el-input v-model="enquiry.currency" :disabled="!enquiry.target_price" /></label>
                            <label><span>Preferred delivery location</span><el-input v-model="enquiry.destination" placeholder="Port, city or destination" /><small v-if="enquiry.errors.destination">{{ enquiry.errors.destination }}</small></label>
                            <label><span>Preferred delivery date <em>Optional</em></span><el-date-picker v-model="enquiry.preferred_delivery_date" type="date" value-format="YYYY-MM-DD" placeholder="Select date" /><small v-if="enquiry.errors.preferred_delivery_date">{{ enquiry.errors.preferred_delivery_date }}</small></label>
                            <label><span>Notes <em>Optional</em></span><el-input v-model="enquiry.notes" type="textarea" :rows="3" maxlength="3000" placeholder="Share quality or delivery requirements" /><small v-if="enquiry.errors.notes">{{ enquiry.errors.notes }}</small></label>
                            <button type="submit" class="od-button od-button--primary" :disabled="enquiry.processing"><el-icon><ShoppingCart /></el-icon>{{ enquiry.processing ? 'Sending…' : 'Submit purchase enquiry' }}</button>
                        </form>
                    </section>
                    <section v-else-if="offer.is_seller" class="od-card od-seller-tools">
                        <p>This is your published offer. Buyers can review the physical lot and send a purchase enquiry.</p>
                        <button v-if="offer.can_withdraw" type="button" class="od-button od-button--outline" :disabled="withdrawForm.processing" @click="withdrawOffer">{{ withdrawForm.processing ? 'Withdrawing…' : 'Withdraw offer' }}</button>
                    </section>
                    <section v-else class="od-card od-seller-tools"><p>This offer is not available for new enquiries.</p></section>

                    <section v-if="!offer.is_seller" class="od-card od-sample">
                        <h2>Need to evaluate the coffee?</h2>
                        <p>Review the lot and request a sample through the existing sample request workflow.</p>
                        <Link :href="route('inspection.listing', offer.id)" class="od-button od-button--outline">View inspection and request sample</Link>
                    </section>
                </aside>
            </div>
        </main>
    </MainLayout>
</template>

<style scoped>
.offer-detail { max-width: 1440px; margin: -16px auto 0; padding: 0 22px 28px; color: var(--dp-on-surface); }
.offer-back-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
.offer-back { display: inline-flex; align-items: center; gap: 6px; color: var(--dp-on-surface-variant); font-size: 12px; text-decoration: none; }
.offer-detail__status { padding: 5px 8px; border-radius: 4px; background: var(--dp-surface-container-low); font-size: 11px; font-weight: 700; text-transform: capitalize; }
.offer-detail__header { display: flex; justify-content: space-between; align-items: flex-start; gap: 18px; margin-bottom: 14px; padding: 15px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.offer-detail__eyebrow { margin: 0 0 3px; color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 700; letter-spacing: .05em; }
.offer-detail__description { margin: -3px 0 8px; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.5; }
.offer-detail__header h1 { margin: 0 0 9px; font-size: 24px; line-height: 1.2; }
.offer-detail__identity { display: flex; flex-wrap: wrap; gap: 6px 12px; color: var(--dp-on-surface-variant); font-size: 12px; }
.offer-detail__identity span { display: inline-flex; align-items: center; gap: 4px; }
.offer-detail__price { display: flex; min-width: 180px; flex-direction: column; gap: 4px; text-align: right; }
.offer-detail__price span,.offer-detail__price small { color: var(--dp-on-surface-variant); font-size: 11px; }
.offer-detail__price strong { font-size: 17px; }
.offer-detail__price small { text-transform: capitalize; }
.offer-detail__layout { display: grid; grid-template-columns: minmax(0,1fr) 330px; align-items: start; gap: 14px; }
.offer-detail__main,.offer-detail__side { display: grid; gap: 12px; min-width: 0; }
.od-card { min-width: 0; padding: 14px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.od-title { display: flex; align-items: center; gap: 9px; margin-bottom: 12px; }
.od-title > .el-icon { display: grid; width: 32px; height: 32px; place-items: center; border-radius: 6px; background: var(--dp-surface-container-low); }
.od-title h2 { margin: 0; font-size: 15px; }
.od-title p { margin: 2px 0 0; color: var(--dp-on-surface-variant); font-size: 11px; }
.od-facts { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 10px 12px; }
.od-facts > div { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.od-facts span { color: var(--dp-on-surface-variant); font-size: 11px; }
.od-facts strong { overflow-wrap: anywhere; font-size: 12px; font-weight: 650; }
.od-sensory { display: flex; flex-wrap: wrap; gap: 7px; margin-top: 12px; }
.od-sensory div { display: flex; gap: 5px; padding: 6px 8px; border-radius: 4px; background: var(--dp-surface-container-low); font-size: 11px; }
.od-sensory div span { color: var(--dp-on-surface-variant); }
.od-sensory p { flex-basis: 100%; margin: 2px 0 0; color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.45; }
.od-actions { margin-top: 13px; }
.od-notes,.od-enquiry__note,.od-seller-tools p,.od-sample p { color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.5; }
.od-notes { margin: 12px 0 0; padding: 10px; border-radius: 5px; background: var(--dp-surface-container-low); }
.od-history-row { display: grid; grid-template-columns: 1fr auto; gap: 3px 10px; padding: 9px 0; border-top: 1px solid var(--dp-outline-variant); font-size: 11px; }
.od-history-row:first-of-type { border-top: 0; }
.od-history-row > span,.od-history-row small { color: var(--dp-on-surface-variant); }
.od-history-row strong { grid-column: 2; grid-row: 1 / span 2; align-self: center; }
.od-proposal-count { margin-left: auto; padding: 3px 8px; border-radius: 20px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 700; }
.od-proposal-list { display: grid; gap: 10px; }
.od-proposal { padding: 11px 12px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-lowest); }
.od-proposal__header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.od-proposal__header > div:first-child,.od-proposal__status { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.od-proposal__header strong { font-size: 12px; }
.od-proposal__header span,.od-proposal__status time { color: var(--dp-on-surface-variant); font-size: 11px; }
.od-proposal__status { align-items: flex-end; text-align: right; }
.od-proposal__status > span { padding: 2px 6px; border-radius: 4px; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-weight: 600; }
.od-proposal__terms { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 9px 12px; margin: 10px 0 0; }
.od-proposal__terms > div { min-width: 0; }
.od-proposal__terms dt { margin-bottom: 2px; color: var(--dp-on-surface-variant); font-size: 10px; }
.od-proposal__terms dd { margin: 0; font-size: 12px; font-weight: 600; overflow-wrap: anywhere; }
.od-proposal__notes { margin: 10px 0 0; padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.45; white-space: pre-wrap; }
.od-proposal-empty { margin: 0; color: var(--dp-on-surface-variant); font-size: 12px; }
.od-seller > strong { font-size: 14px; }
.od-enquiry__note { margin-bottom: 11px; padding: 9px; border-radius: 5px; background: var(--dp-surface-container-low); }
.od-form { display: grid; gap: 10px; }
.od-form label { display: grid; gap: 4px; font-size: 11px; font-weight: 650; }
.od-form label span { color: var(--dp-on-surface); }
.od-form label em { color: var(--dp-on-surface-variant); font-style: normal; font-weight: 400; }
.od-form label small { color: #b42318; font-size: 11px; }
.od-form :deep(.el-input),.od-form :deep(.el-select),.od-form :deep(.el-date-editor) { width: 100%; }
.od-form :deep(.el-input__wrapper),.od-form :deep(.el-select__wrapper) { min-height: 36px; box-shadow: 0 0 0 1px var(--dp-outline-variant) inset; }
.od-button { display: inline-flex; min-height: 36px; align-items: center; justify-content: center; gap: 6px; padding: 7px 10px; border: 1px solid var(--dp-outline-variant); border-radius: 5px; color: var(--dp-on-surface); background: var(--dp-surface-container-lowest); font-size: 12px; font-weight: 650; text-decoration: none; cursor: pointer; }
.od-button--primary { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.od-button--outline { border-color: var(--dp-outline); }
.od-button:disabled { opacity: .55; cursor: not-allowed; }
.od-sample h2 { margin: 0; font-size: 14px; }
.od-sample p { margin: 6px 0 10px; }
.od-sample .od-button { width: 100%; }
@media (max-width: 1000px) { .offer-detail__layout { grid-template-columns: minmax(0,1fr) 290px; } .od-facts { grid-template-columns: repeat(2,minmax(0,1fr)); } }
@media (max-width: 760px) { .offer-detail { margin-top: -8px; padding: 0 12px 22px; } .offer-detail__header { flex-direction: column; } .offer-detail__header h1 { font-size: 21px; } .offer-detail__price { text-align: left; } .offer-detail__layout { grid-template-columns: 1fr; } .offer-detail__side { order: -1; } .od-facts,.od-proposal__terms { grid-template-columns: repeat(2,minmax(0,1fr)); } }
</style>
