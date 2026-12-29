<script setup>
import { computed, ref } from 'vue';
import axios from 'axios';
import { usePage } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import { ChatDotRound, CircleCheck, ScaleToOriginal, ShoppingCart, WarningFilled } from '@element-plus/icons-vue';
import { discoveryActionTargets } from '@/Pages/Chat/chatDiscoveryRoutes.js';
import {
    chatCartRetryStorageKey,
    clearPendingCartPayload,
    loadPendingCartPayload,
    persistPendingCartPayload,
} from '@/Pages/Chat/chatCartRetry.js';

const props = defineProps({
    snapshot: { type: Object, required: true },
});
const emit = defineEmits(['ask-question']);
const page = usePage();
const retryStorage = (() => {
    try { return globalThis.sessionStorage; } catch { return null; }
})();

const selectedIds = ref([]);
const busyOfferId = ref(null);
const actionError = ref('');
const purchaseStates = ref({});
const listings = computed(() => Array.isArray(props.snapshot?.results) ? props.snapshot.results : []);
const comparedListings = computed(() => listings.value.filter((listing) => selectedIds.value.includes(listing.listing_id)));
const followUpQuestion = computed(() => {
    const criteria = props.snapshot?.criteria || {};
    if (criteria.maximum_price && !criteria.currency) return 'Which currency is your budget in?';
    if (criteria.maximum_price && !criteria.price_unit) return 'Is that budget per kg or per tonne?';
    if (!criteria.minimum_quantity) return 'What quantity are you looking to purchase?';
    if (!criteria.delivery_destination) return 'Do you have a preferred delivery destination?';
    if (!props.snapshot?.sample_preference_mentioned) return 'Would you like a sample before proceeding?';
    return '';
});

function field(value) {
    return value === null || value === undefined || String(value).trim() === '' ? 'Not specified' : value;
}

function money(amount, currency) {
    if (amount === null || amount === undefined || amount === '') return 'Not specified';
    return `${currency || 'Currency not specified'} ${amount}`;
}

function target(name, listing, offer = null) {
    const action = discoveryActionTargets(listing, offer)[name];
    return action ? route(action[0], action[1]) : '#';
}

function purchaseState(listing) {
    const key = String(listing.listing_id);
    if (!purchaseStates.value[key]) {
        const storageKey = chatCartRetryStorageKey(page.props.auth?.user?.id ?? 'guest', props.snapshot, listing.listing_id);
        const pendingPayload = loadPendingCartPayload(retryStorage, storageKey, listing.listing_id);
        purchaseStates.value[key] = {
            quantity: pendingPayload ? String(pendingPayload.quantity) : '',
            submissionToken: pendingPayload?.submission_token || newSubmissionToken(),
            pendingPayload,
            storageKey,
            loading: false,
            error: pendingPayload ? 'A previous request may have completed. Retry with the saved request to confirm without adding it twice.' : '',
            success: '',
            cartUrl: '',
        };
    }
    return purchaseStates.value[key];
}

function newSubmissionToken() {
    if (globalThis.crypto?.randomUUID) return globalThis.crypto.randomUUID();
    const bytes = new Uint8Array(16);
    globalThis.crypto.getRandomValues(bytes);
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');
    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

function csrfHeaders() {
    const cookie = document.cookie.split('; ').find((part) => part.startsWith('XSRF-TOKEN='));
    return cookie ? { 'X-XSRF-TOKEN': decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) } : {};
}

function quantityBounds(listing) {
    const minimum = Number(listing.minimum_order_quantity) || 0;
    const available = Number(listing.available_quantity) || 0;
    return { minimum: minimum > 0 ? minimum : 0.01, available };
}

async function addListingToCart(listing) {
    const state = purchaseState(listing);
    if (state.loading) return;

    let payload = state.pendingPayload;
    if (!payload) {
        const { minimum, available } = quantityBounds(listing);
        const quantity = Number(state.quantity);
        if (!Number.isFinite(quantity) || quantity <= 0) {
            state.error = 'Enter the quantity you want to add.';
            state.success = '';
            return;
        }
        if (quantity < minimum) {
            state.error = `The minimum order is ${minimum} ${listing.unit || 'kg'}.`;
            state.success = '';
            return;
        }
        if (quantity > available) {
            state.error = `Only ${available} ${listing.unit || 'kg'} were available when this result was returned. The server will check current stock.`;
            state.success = '';
            return;
        }

        payload = Object.freeze({
            cartable_type: 'market',
            cartable_id: Number(listing.listing_id),
            quantity,
            submission_token: state.submissionToken,
        });
        if (!persistPendingCartPayload(retryStorage, state.storageKey, payload)) {
            state.error = 'This browser could not save the retry safely. Allow session storage, then try again.';
            state.success = '';
            return;
        }
        state.pendingPayload = payload;
    }

    state.loading = true;
    state.error = '';
    state.success = '';
    try {
        const { data } = await axios.post(route('checkout.items.store'), {
            ...payload,
        }, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...csrfHeaders(),
            },
        });

        const result = data?.listing;
        if (!result || Number(result.id) !== Number(listing.listing_id)) {
            throw new Error('The cart response did not confirm the selected listing.');
        }
        state.success = data.idempotent_replay
            ? `This request was already completed: ${data.submitted_quantity} ${result.unit || listing.unit || 'kg'} of ${result.name || listing.title || listing.listing_reference} were accepted at the recorded listing price ${money(result.price, result.currency)} per ${result.unit || listing.unit || 'kg'}. Check your cart for its current contents.`
            : `Added ${data.submitted_quantity} ${result.unit || listing.unit || 'kg'} of ${result.name || listing.title || listing.listing_reference} at the recorded listing price ${money(result.price, result.currency)} per ${result.unit || listing.unit || 'kg'}. Your cart now contains ${data.accepted_quantity} ${result.unit || listing.unit || 'kg'} of this listing.`;
        state.cartUrl = data.cart?.url || route('checkout.index');
        clearPendingCartPayload(retryStorage, state.storageKey);
        state.pendingPayload = null;
        state.quantity = '';
        state.submissionToken = newSubmissionToken();
        ElNotification({ title: 'Added to cart', message: state.success, type: 'success' });
    } catch (error) {
        const errors = error.response?.data?.errors;
        state.error = errors
            ? Object.values(errors).flat()[0]
            : error.response?.data?.message || error.message || 'Could not add this listing to your cart. Please try again.';
        const status = error.response?.status;
        if (status >= 400 && status < 500 && ![408, 409, 425, 429].includes(status)) {
            clearPendingCartPayload(retryStorage, state.storageKey);
            state.pendingPayload = null;
            state.submissionToken = newSubmissionToken();
        }
    } finally {
        state.loading = false;
    }
}

function toggleCompare(listing) {
    const id = listing.listing_id;
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((selected) => selected !== id);
    } else if (selectedIds.value.length < 3) {
        selectedIds.value = [...selectedIds.value, id];
    }
}

function askQuestion(listing = null) {
    emit('ask-question', listing
        ? `I have a question about listing ${listing.listing_reference}: `
        : 'Can you help me broaden this coffee search? ');
}

async function expressInterest(offer, listing) {
    if (busyOfferId.value) return;
    busyOfferId.value = offer.id;
    actionError.value = '';
    try {
        const { data } = await axios.post(route('offers.express-interest', offer.id));
        window.dispatchEvent(new CustomEvent('bean-origin:open-negotiation', {
            detail: { conversationId: data.conversation.id, offerId: offer.id },
        }));
        ElNotification({
            title: 'Interest sent',
            message: `Your private conversation for ${offer.reference || listing.listing_reference} is ready. No stock was reserved.`,
            type: 'success',
        });
    } catch (error) {
        const errors = error.response?.data?.errors;
        actionError.value = errors ? Object.values(errors).flat()[0] : error.response?.data?.message || 'This offer is no longer available for an enquiry. Refresh the listing and try again.';
    } finally {
        busyOfferId.value = null;
    }
}
</script>

<template>
    <section class="coffee-discovery" aria-label="Coffee listings from Bean Origin">
        <div v-if="listings.length" class="coffee-discovery__summary">
            <strong>{{ snapshot.count }} matching {{ snapshot.count === 1 ? 'listing' : 'listings' }} found on Bean Origin</strong>
            <span>Availability and terms shown are a snapshot from {{ snapshot.captured_at ? new Date(snapshot.captured_at).toLocaleString() : 'the time of search' }}. Confirm current details before proceeding.</span>
        </div>
        <div v-else class="coffee-discovery__empty">
            <p>No matching eligible listings were found on Bean Origin for these requirements.</p>
            <span>This search does not determine availability elsewhere. Try a broader origin, process or coffee type.</span>
            <button type="button" class="coffee-discovery__button coffee-discovery__button--quiet" @click="askQuestion()">Adjust my search</button>
        </div>

        <div v-if="listings.length" class="coffee-discovery__cards">
            <article v-for="listing in listings" :key="listing.listing_id" class="coffee-listing-card">
                <header class="coffee-listing-card__header">
                    <div>
                        <p class="coffee-listing-card__eyebrow">{{ listing.listing_reference }}</p>
                        <h3>{{ field(listing.title || listing.coffee_type) }}</h3>
                    </div>
                <span class="coffee-listing-card__match">{{ listing.is_own_listing ? 'Your listing' : `${listing.match || 'Marketplace'} match` }}</span>
                </header>

                <div v-if="listing.match === 'alternative' && listing.unmet_requirements?.length" class="coffee-listing-card__mismatches" role="note">
                    <strong>Does not meet all requested requirements</strong>
                    <ul>
                        <li v-for="requirement in listing.unmet_requirements" :key="requirement">{{ requirement }}</li>
                    </ul>
                    <span>BUY is available only for listings that meet every stated requirement.</span>
                </div>

                <dl class="coffee-listing-card__details">
                    <div><dt>Coffee</dt><dd>{{ field(listing.coffee_type) }}</dd></div>
                    <div><dt>Origin</dt><dd>{{ field(listing.origin_country) }}</dd></div>
                    <div><dt>Region / farm</dt><dd>{{ [listing.region, listing.farm].filter(Boolean).join(' · ') || 'Not specified' }}</dd></div>
                    <div><dt>Processing</dt><dd>{{ field(listing.processing_method) }}</dd></div>
                    <div><dt>Variety</dt><dd>{{ field(listing.variety) }}</dd></div>
                    <div><dt>Grade / screen</dt><dd>{{ [listing.grade, listing.screen_size].filter(Boolean).join(' / ') || 'Not specified' }}</dd></div>
                    <div><dt>Available at search</dt><dd>{{ field(listing.available_quantity) }} {{ listing.unit || '' }}</dd></div>
                    <div><dt>Minimum order</dt><dd>{{ listing.minimum_order_quantity == null ? 'Not specified' : `${listing.minimum_order_quantity} ${listing.unit || ''}` }}</dd></div>
                    <div><dt>Asking price</dt><dd>{{ money(listing.listing_price, listing.listing_currency) }}<small>Listing price; not a confirmed transaction price.</small></dd></div>
                    <div><dt>Price basis / Incoterm</dt><dd>{{ [listing.pricing_basis, listing.incoterm].filter(Boolean).join(' · ') || 'Not specified' }}</dd></div>
                    <div><dt>Delivery</dt><dd>{{ [listing.delivery_destination, listing.delivery_terms].filter(Boolean).join(' · ') || 'Not specified' }}</dd></div>
                    <div><dt>Seller</dt><dd>{{ field(listing.seller) }}</dd></div>
                </dl>

                <div v-if="listing.offers?.length" class="coffee-listing-card__offers">
                    <strong>Linked commercial offers</strong>
                    <div v-for="offer in listing.offers" :key="offer.id || offer.reference" class="coffee-listing-card__offer">
                        <span>{{ offer.reference || 'Offer reference not specified' }} · {{ money(offer.unit_price, offer.currency) }} · {{ field(offer.quantity) }} {{ listing.unit || '' }}<template v-if="offer.incoterm"> · {{ offer.incoterm }}</template></span>
                    </div>
                </div>

                <div v-if="listing.can_buy" class="coffee-listing-card__buy">
                    <label :for="`coffee-buy-quantity-${listing.listing_id}`">Quantity ({{ listing.unit || 'kg' }})</label>
                    <div class="coffee-listing-card__buy-row">
                        <input
                            :id="`coffee-buy-quantity-${listing.listing_id}`"
                            v-model="purchaseState(listing).quantity"
                            type="number"
                            inputmode="decimal"
                            step="0.01"
                            :min="quantityBounds(listing).minimum"
                            :max="quantityBounds(listing).available"
                            :disabled="purchaseState(listing).loading || Boolean(purchaseState(listing).pendingPayload)"
                            :aria-describedby="`coffee-buy-feedback-${listing.listing_id}`"
                        >
                        <button
                            type="button"
                            class="coffee-discovery__button coffee-discovery__button--buy"
                            :disabled="purchaseState(listing).loading"
                            @click="addListingToCart(listing)"
                        >
                            <el-icon><ShoppingCart /></el-icon>
                            {{ purchaseState(listing).loading ? 'Adding…' : purchaseState(listing).pendingPayload ? 'Retry add' : 'Buy' }}
                        </button>
                    </div>
                    <p v-if="purchaseState(listing).error" :id="`coffee-buy-feedback-${listing.listing_id}`" class="coffee-discovery__error" role="alert">{{ purchaseState(listing).error }}</p>
                    <p v-else-if="purchaseState(listing).success" :id="`coffee-buy-feedback-${listing.listing_id}`" class="coffee-listing-card__buy-success" role="status">
                        {{ purchaseState(listing).success }}
                        <a :href="purchaseState(listing).cartUrl">Open cart</a>
                    </p>
                    <p v-else :id="`coffee-buy-feedback-${listing.listing_id}`" class="coffee-listing-card__buy-hint">
                        Minimum {{ listing.minimum_order_quantity || '0.01' }} {{ listing.unit || 'kg' }} · {{ listing.available_quantity }} {{ listing.unit || 'kg' }} shown available at search
                    </p>
                </div>
                <div v-else-if="listing.is_own_listing" class="coffee-listing-card__buy">
                    <button type="button" class="coffee-discovery__button coffee-discovery__button--buy" disabled>
                        <el-icon><ShoppingCart /></el-icon>Buy unavailable
                    </button>
                    <p class="coffee-listing-card__buy-hint">This is your listing. You can view its recorded details here, but you cannot add your own stock to your cart.</p>
                </div>

                <button type="button" class="coffee-discovery__button coffee-discovery__button--quiet coffee-listing-card__compare" :disabled="!selectedIds.includes(listing.listing_id) && selectedIds.length >= 3" @click="toggleCompare(listing)">
                    <el-icon><ScaleToOriginal /></el-icon>{{ selectedIds.includes(listing.listing_id) ? 'Remove comparison' : 'Compare' }}
                </button>
                <p v-if="listing.offers?.length" class="coffee-listing-card__offer-note">Offer terms are separate from the listing asking price. Express Interest opens a private conversation only; it does not reserve stock or buy coffee.</p>
            </article>
        </div>

        <section v-if="comparedListings.length" class="coffee-compare" aria-label="Listing comparison">
            <div class="coffee-compare__heading"><div><el-icon><CircleCheck /></el-icon><h3>Compare selected listings</h3></div><span>Based on recorded listing details</span></div>
            <div class="coffee-compare__table-wrap">
                <table class="coffee-compare__table">
                    <thead><tr><th>Details</th><th v-for="listing in comparedListings" :key="listing.listing_id">{{ listing.listing_reference }}</th></tr></thead>
                    <tbody>
                        <tr v-for="row in [
                            ['Coffee', 'coffee_type'], ['Origin', 'origin_country'], ['Processing', 'processing_method'],
                            ['Available at search', 'available_quantity'], ['Asking price', 'listing_price'], ['Incoterm', 'incoterm'],
                        ]" :key="row[0]"><th>{{ row[0] }}</th><td v-for="listing in comparedListings" :key="listing.listing_id">{{ row[1] === 'available_quantity' ? `${field(listing[row[1]])} ${listing.unit || ''}` : row[1] === 'listing_price' ? money(listing[row[1]], listing.listing_currency) : field(listing[row[1]]) }}</td></tr>
                    </tbody>
                </table>
            </div>
            <p>Compare these details against your stated needs. Confirm current availability, price and terms with the seller before making a decision.</p>
        </section>
        <section v-if="listings.length" class="coffee-next-steps" aria-label="Next steps for matching listings">
            <div class="coffee-next-steps__heading">Next steps</div>
            <p v-if="followUpQuestion" class="coffee-next-steps__question">{{ followUpQuestion }}</p>
            <div v-for="listing in listings" :key="listing.listing_id" class="coffee-next-steps__listing">
                <strong>{{ listing.listing_reference }}</strong>
                <div class="coffee-listing-card__actions">
                    <a class="coffee-discovery__button" :href="target('view', listing)">View listing</a>
                    <a v-if="discoveryActionTargets(listing).sample" class="coffee-discovery__button coffee-discovery__button--quiet" :href="target('sample', listing)">Request a sample</a>
                    <button
                        v-for="offer in listing.offers?.filter((item) => item.can_express_interest && discoveryActionTargets(listing, item).interest) || []"
                        :key="offer.id"
                        type="button"
                        class="coffee-discovery__button"
                        :disabled="busyOfferId !== null"
                        @click="expressInterest(offer, listing)"
                    >{{ busyOfferId === offer.id ? 'Opening…' : `Express Interest · ${offer.reference}` }}</button>
                    <button type="button" class="coffee-discovery__button coffee-discovery__button--text" @click="askQuestion(listing)">
                        <el-icon><ChatDotRound /></el-icon>Ask a question
                    </button>
                </div>
            </div>
        </section>
        <p v-if="actionError" class="coffee-discovery__error" role="alert"><el-icon><WarningFilled /></el-icon>{{ actionError }}</p>
    </section>
</template>

<style scoped>
.coffee-discovery{display:grid;gap:12px;margin-top:12px;min-width:0;color:#352b23}.coffee-discovery__summary,.coffee-discovery__empty{display:grid;gap:4px;padding:12px 14px;border:1px solid #e7ddd0;border-radius:10px;background:#faf7f2}.coffee-discovery__summary strong,.coffee-discovery__empty p{margin:0;font-size:13px;font-weight:650}.coffee-discovery__summary span,.coffee-discovery__empty span,.coffee-compare>p{color:#75695d;font-size:12px;line-height:1.5}.coffee-discovery__empty{justify-items:start}.coffee-discovery__cards{display:grid;gap:10px}.coffee-listing-card{min-width:0;padding:14px;border:1px solid #e5dbce;border-radius:12px;background:#fff}.coffee-listing-card__header{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}.coffee-listing-card__eyebrow{margin:0 0 3px;color:#8d6a44;font-size:11px;font-weight:700;letter-spacing:.04em}.coffee-listing-card__header h3{margin:0;color:#34291f;font-size:16px;line-height:1.3}.coffee-listing-card__match{padding:4px 8px;border-radius:20px;background:#f3eee6;color:#765634;font-size:11px;text-transform:capitalize;white-space:nowrap}.coffee-listing-card__details{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px 14px;margin:13px 0 0}.coffee-listing-card__details div{min-width:0}.coffee-listing-card__details dt{margin-bottom:2px;color:#807469;font-size:10px}.coffee-listing-card__details dd{margin:0;color:#352b23;font-size:12px;overflow-wrap:anywhere}.coffee-listing-card__details small{display:block;margin-top:2px;color:#85796d;font-size:10px}.coffee-listing-card__offers{display:grid;gap:7px;margin-top:12px;padding-top:10px;border-top:1px solid #eee7de}.coffee-listing-card__offers>strong{font-size:11px}.coffee-listing-card__offer{display:flex;align-items:center;justify-content:space-between;gap:10px;color:#62564a;font-size:11px}.coffee-listing-card__offer span{min-width:0;overflow-wrap:anywhere}.coffee-listing-card__compare{margin-top:10px}.coffee-listing-card__actions{display:flex;flex-wrap:wrap;align-items:center;gap:7px}.coffee-discovery__button{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:32px;padding:6px 10px;border:1px solid #806247;border-radius:7px;background:#806247;color:#fff;font-size:11px;font-weight:600;text-decoration:none;cursor:pointer}.coffee-discovery__button:disabled{opacity:.55;cursor:not-allowed}.coffee-discovery__button--quiet{background:#fff;color:#5d4935}.coffee-discovery__button--buy{border-color:#33271e;background:#33271e}.coffee-discovery__button--text{border-color:transparent;background:transparent;color:#5d4935}.coffee-listing-card__offer-note{margin:7px 0 0;color:#807469;font-size:10px;line-height:1.45}.coffee-compare{min-width:0;padding:13px;border:1px solid #dfd2c3;border-radius:10px;background:#f8f4ee}.coffee-compare__heading,.coffee-compare__heading>div{display:flex;align-items:center;gap:7px}.coffee-compare__heading{justify-content:space-between}.coffee-compare__heading h3{margin:0;font-size:13px}.coffee-compare__heading span{color:#807469;font-size:10px}.coffee-compare__table-wrap{overflow-x:auto;margin-top:9px}.coffee-compare__table{width:100%;border-collapse:collapse;font-size:11px;text-align:left}.coffee-compare__table th,.coffee-compare__table td{padding:7px;border-bottom:1px solid #e8ded2;vertical-align:top}.coffee-compare__table tbody th{font-weight:600}.coffee-next-steps{display:grid;gap:8px;padding:12px;border:1px solid #e5dbce;border-radius:10px;background:#fff}.coffee-next-steps__heading{font-size:12px;font-weight:700}.coffee-next-steps__question{margin:0;color:#62564a;font-size:12px}.coffee-next-steps__listing{display:grid;gap:5px;padding-top:8px;border-top:1px solid #eee7de}.coffee-next-steps__listing>strong{color:#75695d;font-size:10px}.coffee-discovery__error{display:flex;gap:6px;align-items:flex-start;margin:0;color:#a33f32;font-size:12px}@media(max-width:640px){.coffee-listing-card{padding:11px}.coffee-listing-card__header{display:grid}.coffee-listing-card__details{grid-template-columns:repeat(2,minmax(0,1fr))}.coffee-listing-card__offer{align-items:flex-start;flex-direction:column}.coffee-listing-card__actions{align-items:stretch}.coffee-discovery__button{flex:1 1 auto}.coffee-compare__heading{align-items:flex-start;flex-direction:column;gap:3px}}
</style>

<style scoped>
.coffee-discovery{container-type:inline-size}
@container (max-width:480px){.coffee-listing-card__header{display:grid}.coffee-listing-card__details{grid-template-columns:repeat(2,minmax(0,1fr))}.coffee-listing-card__actions{align-items:stretch}.coffee-discovery__button{flex:1 1 auto}.coffee-compare__heading{align-items:flex-start;flex-direction:column;gap:3px}}
</style>

<style scoped>
.coffee-listing-card__buy{display:grid;gap:6px;margin-top:12px;padding:11px;border:1px solid #e8ded2;border-radius:9px;background:#faf8f5}
.coffee-listing-card__buy>label{color:#62564a;font-size:11px;font-weight:650}
.coffee-listing-card__buy-row{display:flex;gap:8px}
.coffee-listing-card__buy-row input{width:140px;min-width:0;padding:7px 9px;border:1px solid #d8cbbb;border-radius:7px;background:#fff;color:#352b23;font:inherit;font-size:12px}
.coffee-listing-card__buy-row input:focus{outline:2px solid #806247;outline-offset:1px}
.coffee-listing-card__buy-row button{min-width:100px}
.coffee-listing-card__buy-hint,.coffee-listing-card__buy-success{margin:0;color:#75695d;font-size:10px;line-height:1.5}
.coffee-listing-card__buy-success{color:#315c3d}
.coffee-listing-card__buy-success a{margin-left:5px;color:#5d4935;font-weight:700}
.coffee-listing-card__buy .coffee-discovery__error{font-size:11px}
.coffee-listing-card__mismatches{display:grid;gap:5px;margin-top:10px;padding:9px 10px;border:1px solid #e8c7a0;border-radius:8px;background:#fff8ef;color:#5d4935;font-size:11px;line-height:1.45}
.coffee-listing-card__mismatches strong{font-size:11px}
.coffee-listing-card__mismatches ul{margin:0;padding-left:17px}
.coffee-listing-card__mismatches span{color:#806247}
@media(max-width:480px){.coffee-listing-card__buy-row input{flex:1}.coffee-listing-card__buy-row button{min-width:88px}}
</style>
