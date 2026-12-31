<script setup>
import { computed, nextTick, ref } from 'vue';
import axios from 'axios';
import { Link, usePage } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { CircleCheck } from '@element-plus/icons-vue';
import {
    chatCartRetryStorageKey,
    clearPendingCartPayload,
    loadPendingCartPayload,
    persistPendingCartPayload,
} from '@/Pages/Chat/chatCartRetry.js';
import {
    buildListingComparisonRows,
    saveMarketplaceDiscoveryContext,
    splitDiscoveryResults,
} from '@/Components/Chat/discoveryResults.js';

const props = defineProps({
    snapshot: { type: Object, required: true },
    assessment: { type: String, default: '' },
});
const emit = defineEmits(['ask-question']);
const page = usePage();
const retryStorage = (() => {
    try { return globalThis.sessionStorage; } catch { return null; }
})();

const selectedIds = ref([]);
const purchaseStates = ref({});
const compareSection = ref(null);
const cartDialogVisible = ref(false);
const cartDialogListing = ref(null);
const listings = computed(() => Array.isArray(props.snapshot?.results) ? props.snapshot.results : []);
const discoveryPage = computed(() => splitDiscoveryResults(listings.value));
const visibleListings = computed(() => discoveryPage.value.visible);
const remainingListingCount = computed(() => discoveryPage.value.remainingCount);
const comparedListings = computed(() => listings.value.filter((listing) => selectedIds.value.includes(listing.listing_id)));
const comparisonListings = computed(() => props.snapshot?.is_comparison ? listings.value : comparedListings.value);
const recommendedListing = computed(() => listings.value.find((listing) => Number(listing.listing_id) === Number(props.snapshot?.recommended_listing_id) && listing.match === 'exact') || null);
const comparisonRows = computed(() => buildListingComparisonRows(comparisonListings.value));
const cartDialogState = computed(() => cartDialogListing.value ? purchaseState(cartDialogListing.value) : null);

function field(value) {
    return value === null || value === undefined || String(value).trim() === '' ? 'Not specified' : value;
}

function joined(values, separator = ' · ') {
    const present = values.filter((value) => value !== null && value !== undefined && String(value).trim() !== '');
    return present.length ? present.join(separator) : 'Not specified';
}

function money(amount, currency) {
    if (amount === null || amount === undefined || amount === '') return 'Not specified';
    return `${currency || 'Currency not specified'} ${amount}`;
}

function matchedSpecificationSummary(listing) {
    return (listing.matched_requirements || [])
        .map((requirement) => `${requirement.label}: ${field(requirement.actual)}`)
        .join(' · ');
}

function openMarketplaceResults() {
    saveMarketplaceDiscoveryContext(retryStorage, page.props.auth?.user?.id, props.snapshot);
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

function blurQuantityOnWheel(event) {
    if (event.target === document.activeElement) event.target.blur();
}

function openCartForm(listing) {
    if (!listing.can_buy) return;
    cartDialogListing.value = listing;
    const state = purchaseState(listing);
    state.error = '';
    if (!state.pendingPayload && !state.quantity) {
        const minimumOrder = Number(listing.minimum_order_quantity);
        if (minimumOrder > 0) state.quantity = String(minimumOrder);
    }
    cartDialogVisible.value = true;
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
            ? `Your saved request was already completed for ${data.submitted_quantity} ${result.unit || listing.unit || 'kg'}.`
            : `Added ${data.accepted_quantity} ${result.unit || listing.unit || 'kg'} of this listing to your cart.`;
        state.cartUrl = data.cart?.url || route('checkout.index');
        if (Number.isFinite(Number(data.cart?.item_count))) {
            window.dispatchEvent(new CustomEvent('bean-origin:cart-updated', {
                detail: { itemCount: Number(data.cart.item_count) },
            }));
        }
        clearPendingCartPayload(retryStorage, state.storageKey);
        state.pendingPayload = null;
        state.quantity = '';
        state.submissionToken = newSubmissionToken();
        ElNotification({ title: 'Added to cart', message: state.success, type: 'success', position: 'bottom-right' });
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

async function addDialogListingToCart() {
    const listing = cartDialogListing.value;
    if (!listing) return;

    await addListingToCart(listing);
    if (purchaseState(listing).success) cartDialogVisible.value = false;
}

function toggleCompare(listing) {
    const id = listing.listing_id;
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((selected) => selected !== id);
    } else if (selectedIds.value.length < 3) {
        selectedIds.value = [...selectedIds.value, id];
        if (selectedIds.value.length === 2) {
            nextTick(() => compareSection.value?.scrollIntoView?.({ behavior: 'smooth', block: 'center' }));
        }
    }
}

function askQuestion(listing = null) {
    emit('ask-question', listing
        ? `I have a question about listing ${listing.listing_reference}: `
        : 'Can you help me broaden this coffee search? ');
}

function askAiToCompare() {
    if (comparedListings.value.length < 2) return;
    const references = comparedListings.value.map((listing) => listing.listing_reference).filter(Boolean);
    if (references.length < 2) return;

    emit('ask-question', `Compare these Bean Origin listings against my stated requirements and recommend one only if it meets every requirement: ${references.join(', ')}.`);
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

        <div v-if="listings.length" class="coffee-discovery__results" aria-label="Matching coffee listings">
            <article
                v-for="(listing, index) in visibleListings"
                :key="listing.listing_id"
                class="coffee-result"
            >
                <div class="coffee-result__line">
                    <span class="coffee-result__number" aria-hidden="true">{{ index + 1 }}.</span>
                    <div class="coffee-result__content">
                        <p class="coffee-result__lead">
                            <strong>{{ field(listing.title || joined([listing.coffee_type, listing.variety])) }}</strong>
                            <span> · {{ joined([listing.origin_country, listing.region, listing.farm]) }}</span>
                        </p>
                        <p class="coffee-result__details">
                            Processing: {{ field(listing.processing_method) }} ·
                            Grade / screen: {{ joined([listing.grade, listing.screen_size], ' / ') }} ·
                            Available: {{ joined([listing.available_quantity, listing.unit], ' ') }} ·
                            Minimum order: {{ listing.minimum_order_quantity == null ? 'Not specified' : joined([listing.minimum_order_quantity, listing.unit], ' ') }} ·
                            Delivery: {{ joined([listing.delivery_terms, listing.delivery_destination]) }}
                        </p>
                        <p class="coffee-result__meta">
                            Lot <Link v-if="listing.listing_url" :href="listing.listing_url" class="coffee-result__lot-link">{{ field(listing.listing_reference) }}</Link><span v-else>{{ field(listing.listing_reference) }}</span>
                            · Seller {{ field(listing.seller) }}
                            · <span class="coffee-result__match">{{ listing.is_own_listing ? 'Your listing' : listing.match === 'exact' ? 'Exact match' : 'Alternative' }} · {{ listing.match_score == null ? 'Relevance not specified' : `${listing.match_score}% relevant` }}<template v-if="snapshot.recommended_listing_id === listing.listing_id"> · Recommended</template></span>
                            · <strong>{{ money(listing.listing_price, listing.listing_currency) }} / {{ field(listing.unit) }}</strong>
                            ({{ joined([listing.pricing_basis, listing.incoterm]) }})
                        </p>
                        <p v-if="listing.match === 'alternative'" class="coffee-result__restriction" role="note">
                            <template v-if="listing.matched_requirements?.length">Matches: {{ matchedSpecificationSummary(listing) }}. </template>Alternative — Add to cart is available only when the listing meets all stated requirements.
                            <template v-if="listing.unmet_requirements?.length"> Differs: {{ listing.unmet_requirements.join('; ') }}.</template>
                        </p>
                        <p v-if="listing.offers?.length" class="coffee-result__offers">
                            Linked offer{{ listing.offers.length === 1 ? '' : 's' }}: <span v-for="(offer, offerIndex) in listing.offers" :key="offer.id || offer.reference">{{ offer.reference || 'Reference not specified' }} · {{ money(offer.unit_price, offer.currency) }} · {{ field(offer.quantity) }} {{ field(listing.unit) }}<template v-if="offer.incoterm"> · {{ offer.incoterm }}</template><template v-if="offerIndex < listing.offers.length - 1">; </template></span>
                        </p>
                        <div class="coffee-result__actions">
                            <button type="button" class="coffee-discovery__button coffee-discovery__button--quiet" :disabled="!selectedIds.includes(listing.listing_id) && selectedIds.length >= 3" @click="toggleCompare(listing)">
                                {{ selectedIds.includes(listing.listing_id) ? 'Remove compare' : 'Compare' }}
                            </button>
                            <button
                                type="button"
                                class="coffee-discovery__button coffee-discovery__button--buy"
                                :class="{ 'coffee-discovery__button--added': purchaseState(listing).success }"
                                :disabled="!listing.can_buy || purchaseState(listing).loading"
                                :title="listing.can_buy ? 'Add this listing to your cart' : listing.is_own_listing ? 'You cannot buy your own listing' : listing.match === 'alternative' ? 'Alternative listings cannot be added until they meet every stated requirement' : 'This listing is not currently available to buy'"
                                @click="openCartForm(listing)"
                            >
                                {{ purchaseState(listing).loading ? 'Adding…' : purchaseState(listing).success ? 'Added to cart ✓' : 'Add to cart' }}
                            </button>
                            <span v-if="purchaseState(listing).success" class="coffee-result__cart-confirmation" role="status">
                                {{ purchaseState(listing).success }} <a :href="purchaseState(listing).cartUrl">Open cart</a>
                            </span>
                        </div>
                    </div>
                </div>
            </article>
        </div>
        <Link
            v-if="remainingListingCount > 0"
            :href="route('market.index')"
            class="coffee-discovery__more-link"
            @click="openMarketplaceResults"
        >
            View {{ remainingListingCount }} more {{ remainingListingCount === 1 ? 'product' : 'products' }}
        </Link>

        <el-dialog
            v-model="cartDialogVisible"
            class="coffee-cart-dialog"
            width="min(480px, calc(100vw - 32px))"
            append-to-body
            modal-class="coffee-cart-dialog-overlay"
            destroy-on-close
        >
            <template #header="{ titleId, titleClass }">
                <div class="coffee-cart-dialog__header">
                    <div>
                        <h2 :id="titleId" :class="titleClass">{{ cartDialogListing?.title || cartDialogListing?.coffee_type || 'Coffee listing' }}</h2>
                        <p>{{ cartDialogListing?.listing_reference || 'Listing reference unavailable' }}</p>
                    </div>
                </div>
            </template>
            <div v-if="cartDialogListing && cartDialogState" class="coffee-cart-form">
                <dl class="coffee-cart-form__details">
                    <div><dt>Origin</dt><dd>{{ [cartDialogListing.origin_country, cartDialogListing.region].filter(Boolean).join(' · ') || 'Not specified' }}</dd></div>
                    <div><dt>Processing</dt><dd>{{ cartDialogListing.processing_method || 'Not specified' }}</dd></div>
                    <div><dt>Asking price</dt><dd>{{ money(cartDialogListing.listing_price, cartDialogListing.listing_currency) }} / {{ cartDialogListing.unit || 'unit' }}</dd></div>
                </dl>

                <div class="coffee-cart-form__quantity-heading">
                    <label :for="`coffee-cart-quantity-${cartDialogListing.listing_id}`">Quantity to add ({{ cartDialogListing.unit || 'kg' }})</label>
                </div>
                <input
                    :id="`coffee-cart-quantity-${cartDialogListing.listing_id}`"
                    class="coffee-cart-form__quantity-input"
                    v-model="cartDialogState.quantity"
                    type="number"
                    inputmode="decimal"
                    step="0.01"
                    :min="quantityBounds(cartDialogListing).minimum"
                    :max="quantityBounds(cartDialogListing).available"
                    :disabled="cartDialogState.loading || Boolean(cartDialogState.pendingPayload)"
                    :aria-describedby="`coffee-cart-limits-${cartDialogListing.listing_id} coffee-cart-feedback-${cartDialogListing.listing_id}`"
                    placeholder="Enter quantity"
                    @wheel="blurQuantityOnWheel"
                >
                <p :id="`coffee-cart-limits-${cartDialogListing.listing_id}`" class="coffee-cart-form__limits">Minimum order: {{ quantityBounds(cartDialogListing).minimum }} {{ cartDialogListing.unit || 'kg' }} · Available at search: {{ quantityBounds(cartDialogListing).available }} {{ cartDialogListing.unit || 'kg' }}</p>
                <p v-if="cartDialogState.error" :id="`coffee-cart-feedback-${cartDialogListing.listing_id}`" class="coffee-discovery__error" role="alert">{{ cartDialogState.error }}</p>
                <p v-else :id="`coffee-cart-feedback-${cartDialogListing.listing_id}`" class="coffee-cart-form__note">Availability is checked again when you add this item. Adding to cart does not reserve stock.</p>
            </div>
            <template #footer>
                <button type="button" class="coffee-discovery__button coffee-discovery__button--buy" :disabled="cartDialogState?.loading" @click="addDialogListingToCart">
                    {{ cartDialogState?.loading ? 'Adding…' : cartDialogState?.pendingPayload ? 'Retry add to cart' : cartDialogState?.quantity ? `Add ${cartDialogState.quantity} ${cartDialogListing?.unit || 'kg'} to cart` : 'Add to cart' }}
                </button>
            </template>
        </el-dialog>

        <section v-if="comparedListings.length || snapshot.is_comparison" ref="compareSection" class="coffee-compare" aria-label="Listing comparison">
            <div class="coffee-compare__heading">
                <div><el-icon><CircleCheck /></el-icon><h3>{{ snapshot.is_comparison ? 'Listing comparison' : 'Compare selected listings' }}</h3></div>
                <button v-if="!snapshot.is_comparison" type="button" class="coffee-discovery__button" :disabled="comparedListings.length < 2" @click="askAiToCompare">Ask AI to compare</button>
                <span v-if="snapshot.is_comparison">Current listing data checked {{ snapshot.captured_at ? new Date(snapshot.captured_at).toLocaleString() : 'for this comparison' }}</span>
                <span v-else>Select two or three listings to compare their recorded terms.</span>
            </div>
            <div v-if="comparisonListings.length" class="coffee-compare__grid" :style="{ '--comparison-count': comparisonListings.length }">
                <div class="coffee-compare__grid-row coffee-compare__grid-row--head">
                    <span>Specification</span>
                    <span v-for="listing in comparisonListings" :key="listing.listing_id">
                        <Link v-if="listing.listing_url" :href="listing.listing_url" class="coffee-compare__listing-link">{{ field(listing.listing_reference) }}</Link>
                        <template v-else>{{ field(listing.listing_reference) }}</template>
                        <small>{{ field(listing.title || listing.coffee_type) }}</small>
                    </span>
                </div>
                <div v-for="row in comparisonRows" :key="row.label" class="coffee-compare__grid-row">
                    <strong>{{ row.label }}</strong>
                    <span v-for="(value, index) in row.values" :key="comparisonListings[index].listing_id" :class="row.differs ? 'coffee-compare__value--different' : 'coffee-compare__value--matching'">{{ value }}</span>
                </div>
            </div>
            <div v-if="comparisonListings.length" class="coffee-compare__mobile-list">
                <section v-for="listing in comparisonListings" :key="listing.listing_id" class="coffee-compare__mobile-listing">
                    <h4>
                        <Link v-if="listing.listing_url" :href="listing.listing_url" class="coffee-compare__listing-link">{{ field(listing.listing_reference) }}</Link>
                        <template v-else>{{ field(listing.listing_reference) }}</template>
                        <span> · {{ field(listing.title || listing.coffee_type) }}</span>
                    </h4>
                    <div v-for="row in comparisonRows" :key="row.label" class="coffee-compare__mobile-row">
                        <strong>{{ row.label }}</strong>
                        <span :class="row.differs ? 'coffee-compare__value--different' : 'coffee-compare__value--matching'">{{ row.values[comparisonListings.findIndex((item) => item.listing_id === listing.listing_id)] }}</span>
                    </div>
                </section>
            </div>
            <div v-if="snapshot.is_comparison" class="coffee-compare__assessment">
                <section>
                    <h4>AI assessment</h4>
                    <p>{{ assessment || snapshot.message || 'The listings were rechecked. Review their recorded matches and differences above.' }}</p>
                </section>
                <section>
                    <h4>Recommendation</h4>
                    <p v-if="recommendedListing"><strong>{{ field(recommendedListing.listing_reference) }}</strong> is recommended as an exact match against the original requirements. The assessment above explains its strengths and trade-offs using the refreshed listing details.</p>
                    <p v-else>No listing is recommended as a match. The comparison above shows the recorded differences and any unmet requirements.</p>
                </section>
            </div>
        </section>
    </section>
</template>

<style scoped>
.coffee-discovery{display:grid;gap:12px;margin-top:12px;min-width:0;color:#352b23}.coffee-discovery__summary,.coffee-discovery__empty{display:grid;gap:4px;padding:12px 14px;border:1px solid #e7ddd0;border-radius:10px;background:#faf7f2}.coffee-discovery__summary strong,.coffee-discovery__empty p{margin:0;font-size:13px;font-weight:650}.coffee-discovery__summary span,.coffee-discovery__empty span,.coffee-compare>p{color:#75695d;font-size:12px;line-height:1.5}.coffee-discovery__empty{justify-items:start}.coffee-discovery__cards{display:grid;gap:10px}.coffee-listing-card{min-width:0;padding:14px;border:1px solid #e5dbce;border-radius:12px;background:#fff}.coffee-listing-card__header{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}.coffee-listing-card__eyebrow{margin:0 0 3px;color:#8d6a44;font-size:11px;font-weight:700;letter-spacing:.04em}.coffee-listing-card__header h3{margin:0;color:#34291f;font-size:16px;line-height:1.3}.coffee-listing-card__match{padding:4px 8px;border-radius:20px;background:#f3eee6;color:#765634;font-size:11px;text-transform:capitalize;white-space:nowrap}.coffee-listing-card__details{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px 14px;margin:13px 0 0}.coffee-listing-card__details div{min-width:0}.coffee-listing-card__details dt{margin-bottom:2px;color:#807469;font-size:10px}.coffee-listing-card__details dd{margin:0;color:#352b23;font-size:12px;overflow-wrap:anywhere}.coffee-listing-card__details small{display:block;margin-top:2px;color:#85796d;font-size:10px}.coffee-listing-card__offers{display:grid;gap:7px;margin-top:12px;padding-top:10px;border-top:1px solid #eee7de}.coffee-listing-card__offers>strong{font-size:11px}.coffee-listing-card__offer{display:flex;align-items:center;justify-content:space-between;gap:10px;color:#62564a;font-size:11px}.coffee-listing-card__offer span{min-width:0;overflow-wrap:anywhere}.coffee-listing-card__compare{margin-top:10px}.coffee-listing-card__actions{display:flex;flex-wrap:wrap;align-items:center;gap:7px}.coffee-discovery__button{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:32px;padding:6px 10px;border:1px solid #806247;border-radius:7px;background:#806247;color:#fff;font-size:11px;font-weight:600;text-decoration:none;cursor:pointer}.coffee-discovery__button:disabled{opacity:.55;cursor:not-allowed}.coffee-discovery__button--quiet{background:#fff;color:#5d4935}.coffee-discovery__button--buy{border-color:#33271e;background:#33271e}.coffee-discovery__button--text{border-color:transparent;background:transparent;color:#5d4935}.coffee-listing-card__offer-note{margin:7px 0 0;color:#807469;font-size:10px;line-height:1.45}.coffee-compare{min-width:0;padding:13px;border:1px solid #dfd2c3;border-radius:10px;background:#f8f4ee}.coffee-compare__heading,.coffee-compare__heading>div{display:flex;align-items:center;gap:7px}.coffee-compare__heading{justify-content:space-between}.coffee-compare__heading h3{margin:0;font-size:13px}.coffee-compare__heading span{color:#807469;font-size:10px}.coffee-compare__table-wrap{overflow-x:auto;margin-top:9px}.coffee-compare__table{width:100%;border-collapse:collapse;font-size:11px;text-align:left}.coffee-compare__table th,.coffee-compare__table td{padding:7px;border-bottom:1px solid #e8ded2;vertical-align:top}.coffee-compare__table tbody th{font-weight:600}.coffee-discovery__error{display:flex;gap:6px;align-items:flex-start;margin:0;color:#a33f32;font-size:12px}@media(max-width:640px){.coffee-listing-card{padding:11px}.coffee-listing-card__header{display:grid}.coffee-listing-card__details{grid-template-columns:repeat(2,minmax(0,1fr))}.coffee-listing-card__offer{align-items:flex-start;flex-direction:column}.coffee-listing-card__actions{align-items:stretch}.coffee-discovery__button{flex:1 1 auto}.coffee-compare__heading{align-items:flex-start;flex-direction:column;gap:3px}}
</style>

<style>
body:has(.coffee-cart-dialog-overlay) .dp-header,
body:has(.coffee-cart-dialog-overlay) .shell-header {
    z-index: 2101 !important;
}
</style>

<style scoped>
.coffee-discovery{container-type:inline-size}
@container (max-width:480px){.coffee-listing-card__header{display:grid}.coffee-listing-card__details{grid-template-columns:repeat(2,minmax(0,1fr))}.coffee-listing-card__actions{align-items:stretch}.coffee-discovery__button{flex:1 1 auto}.coffee-compare__heading{align-items:flex-start;flex-direction:column;gap:3px}}
</style>

<style scoped>
.coffee-listing-card__mismatches{display:grid;gap:5px;margin-top:10px;padding:9px 10px;border:1px solid #e8c7a0;border-radius:8px;background:#fff8ef;color:#5d4935;font-size:11px;line-height:1.45}
.coffee-listing-card__mismatches strong{font-size:11px}
.coffee-listing-card__mismatches p{margin:0}
.coffee-listing-card__mismatches>div{display:grid;gap:4px}
.coffee-listing-card__mismatches ul{margin:0;padding-left:17px}
.coffee-listing-card__mismatches span{color:#806247}
</style>

<style scoped>
.coffee-discovery{width:100%;max-width:56rem;box-sizing:border-box}
.coffee-listing-card{border-radius:4px 10px 10px 10px}
.coffee-listing-card__details{border-radius:0}
.coffee-listing-card__details>div,.coffee-listing-card__details>div:nth-child(2n),.coffee-listing-card__details>div:nth-child(3n){border:0}
.coffee-discovery__cards{gap:8px}
.coffee-discovery__more-link{justify-self:start;color:var(--dp-primary,#08684f);font-size:12px;font-weight:700;text-decoration:none}
.coffee-discovery__more-link:hover{text-decoration:underline}
.coffee-listing-card{display:flex;flex-direction:column;gap:12px;padding:16px;border-color:var(--dp-outline-variant,#d8ded9);border-radius:12px;background:var(--dp-surface-container-lowest,#fff)}
.coffee-listing-card__header{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;padding-bottom:0;border-bottom:0}
.coffee-listing-card__eyebrow{max-width:100%;overflow-wrap:anywhere}
.coffee-listing-card__header-meta{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:7px;flex:0 0 auto}
.coffee-listing-card--recommended{border-color:#9a7348;box-shadow:inset 3px 0 #9a7348}
.coffee-listing-card__recommendation{padding:3px 7px;border-radius:20px;background:#efe4d5;color:#5d432b;font-size:11px;font-weight:700;white-space:nowrap}
.coffee-listing-card__price{display:flex;align-items:baseline;gap:5px}
.coffee-listing-card__price strong{color:var(--dp-primary,#004532);font-size:15px;line-height:1.25}
.coffee-listing-card__price span{color:#75695d;font-size:11px}
.coffee-listing-card__match{font-size:11px}
.coffee-listing-card__details{grid-template-columns:repeat(4,minmax(0,1fr));gap:10px 14px;margin:0;padding-top:10px;border:0;border-top:1px solid #e6ebe8;border-radius:0;overflow:visible}
.coffee-listing-card__details>div{min-width:0;padding:0;border:0}
.coffee-listing-card__details>div:nth-child(3n){border-right:0}
.coffee-listing-card__details>div:last-child{border-bottom:0}
.coffee-listing-card__details dt{margin-bottom:1px;font-size:10px}
.coffee-listing-card__details dd{font-size:11px;line-height:1.35}
.coffee-listing-card__offers{gap:5px;margin-top:9px;padding-top:8px}
.coffee-listing-card__offers>strong,.coffee-listing-card__offer{font-size:12px}
.coffee-listing-card__offer-note{font-size:10px}
.coffee-discovery__button{min-height:29px;padding:5px 8px;font-size:11px}
.coffee-listing-card__mismatches{font-size:12px}
.coffee-listing-card__mismatches strong{font-size:12px}
.coffee-listing-card__compare{margin-top:8px}
.coffee-listing-card__footer{display:grid;gap:8px;margin-top:0;padding-top:0;border-top:0}
.coffee-listing-card__actions{justify-content:flex-end;gap:8px}
.coffee-listing-card__actions .coffee-discovery__button{flex:0 1 auto}
.coffee-listing-card__offer-note{margin:0}
.coffee-compare__heading{flex-wrap:wrap;gap:8px 12px}
.coffee-compare__heading>span{margin-left:auto}
@media(max-width:640px){
    .coffee-listing-card__header{align-items:flex-start}
    .coffee-listing-card__header-meta{justify-content:flex-start}
    .coffee-listing-card__details{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@container (max-width:360px){
    .coffee-listing-card__header{display:flex;flex-direction:column}
    .coffee-listing-card__header-meta{justify-content:flex-start}
    .coffee-listing-card__details{grid-template-columns:1fr}
}
.coffee-listing-card__details>div,.coffee-listing-card__details>div:nth-child(2n),.coffee-listing-card__details>div:nth-child(3n){border:0}
.coffee-listing-card__offers{border-top:0}
.coffee-listing-card__details{border-radius:0}
.coffee-discovery__button{min-height:40px;padding:9px 16px;border-radius:7px;font-size:13px;font-weight:700}
.coffee-discovery__button--quiet{border-color:transparent;background:#f0f2f3;color:#202522}
.coffee-discovery__button--buy{border-color:#08684f;background:#08684f;color:#fff}
.coffee-discovery__button--added{border-color:#a4c9bd;background:#f0f2f3;color:#08684f}
.coffee-listing-card__actions{gap:8px}
.coffee-cart-form{display:grid;gap:8px}
.coffee-cart-form__summary{margin:0 0 4px;color:#59635d;font-size:13px}
.coffee-cart-form>label{color:#303b35;font-size:13px;font-weight:600}
.coffee-cart-form>input{width:100%;height:44px;box-sizing:border-box;padding:0 12px;border:1px solid #aebbb3;border-radius:7px;background:#fff;color:#202522;font:inherit;font-size:15px;font-weight:500}
.coffee-cart-form>input::placeholder{font-weight:400;color:#78817c}
.coffee-cart-form>input:focus{outline:2px solid #08684f;outline-offset:1px}
.coffee-cart-form__limits{margin:0;color:#66716b;font-size:12px;line-height:1.45}
.coffee-cart-dialog__header{padding-right:24px}
.coffee-cart-dialog__header h2{margin:0;color:#202522;font-size:19px;font-weight:700;line-height:1.3;overflow-wrap:anywhere}
.coffee-cart-dialog__header p{margin:5px 0 0;color:#69736e;font-size:12px;font-weight:600}
.coffee-cart-form{gap:12px}
.coffee-cart-form__details{display:grid;grid-template-columns:1fr 1fr;gap:10px 16px;margin:0;padding:0 0 12px;border-bottom:1px solid #e9eeeb}
.coffee-cart-form__details>div{min-width:0}
.coffee-cart-form__details>div:last-child{grid-column:1 / -1}
.coffee-cart-form__details dt{margin-bottom:2px;color:#69736e;font-size:11px}
.coffee-cart-form__details dd{margin:0;color:#303b35;font-size:12px;font-weight:600;overflow-wrap:anywhere}
.coffee-cart-form__quantity-heading{display:flex;align-items:center;justify-content:space-between;gap:8px}
.coffee-cart-form__limits{margin:-5px 0 0;color:#69736e;font-size:11px;line-height:1.4}
.coffee-cart-form__note{margin:0;color:#69736e;font-size:10px;line-height:1.45}
.coffee-listing-card__cart-confirmation{color:#315c3d;font-size:12px;line-height:1.45}
.coffee-listing-card__cart-confirmation a{margin-left:6px;color:#08684f;font-weight:700}
:global(.coffee-cart-dialog .el-dialog){overflow:hidden;border:1px solid #e2e8e4;border-radius:10px;background:#fff;box-shadow:0 8px 24px rgba(24,40,31,.12)}
:global(.coffee-cart-dialog .el-dialog__header){margin:0;padding:16px 20px 13px;border-bottom:1px solid #e9eeeb;background:#fff}
:global(.coffee-cart-dialog .el-dialog__headerbtn){top:18px;right:18px;width:30px;height:30px;border-radius:8px;background:#eef2ef}
:global(.coffee-cart-dialog .el-dialog__headerbtn:hover){background:#e4ebe6}
:global(.coffee-cart-dialog .el-dialog__body){padding:14px 20px 16px}
:global(.coffee-cart-dialog .el-dialog__footer){display:flex;padding:0 20px 16px;border-top:0;background:#fff}
:global(.coffee-cart-dialog .el-dialog__footer) .coffee-discovery__button{width:100%;min-height:42px}
@media(max-width:480px){:global(.coffee-cart-dialog .el-dialog__header){padding:15px 16px 12px}:global(.coffee-cart-dialog .el-dialog__body){padding:12px 16px 14px}:global(.coffee-cart-dialog .el-dialog__footer){padding:0 16px 14px}.coffee-cart-dialog__header h2{font-size:18px}}
.coffee-discovery__results{display:grid;min-width:0}
.coffee-result{min-width:0;padding:10px 0;border-bottom:1px solid var(--dp-outline-variant,#d8ded9)}
.coffee-result:first-child{padding-top:2px}
.coffee-result:last-child{border-bottom:0}
.coffee-result__line{display:grid;grid-template-columns:24px minmax(0,1fr);gap:4px;align-items:start}
.coffee-result__number{padding-top:1px;color:var(--dp-primary,#08684f);font-size:13px;font-weight:700;text-align:right}
.coffee-result__content{min-width:0}
.coffee-result__lead,.coffee-result__details,.coffee-result__meta,.coffee-result__restriction,.coffee-result__offers{margin:0;overflow-wrap:anywhere}
.coffee-result__lead{color:var(--dp-on-surface,#202522);font-size:13px;line-height:1.45}
.coffee-result__lead strong{font-weight:700}
.coffee-result__details,.coffee-result__meta{margin-top:2px;color:var(--dp-on-surface-variant,#59635d);font-size:12px;line-height:1.5}
.coffee-result__meta strong{color:var(--dp-on-surface,#202522);font-weight:700}
.coffee-result__lot-link{color:var(--dp-primary,#08684f);font-weight:650;text-decoration:underline;text-decoration-color:transparent;text-underline-offset:2px}
.coffee-result__lot-link:hover,.coffee-result__lot-link:focus-visible{text-decoration-color:currentColor}
.coffee-result__match{font-weight:650;color:var(--dp-primary,#08684f)}
.coffee-result__restriction,.coffee-result__offers{margin-top:3px;color:var(--dp-on-surface-variant,#59635d);font-size:11px;line-height:1.45}
.coffee-result__restriction{color:#75522d}
.coffee-result__actions{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:6px}
.coffee-result__actions .coffee-discovery__button{min-height:27px;padding:4px 8px;font-size:11px}
.coffee-result__actions .coffee-discovery__button:disabled{opacity:.52}
.coffee-result__cart-confirmation{color:#315c3d;font-size:11px;line-height:1.4}
.coffee-result__cart-confirmation a{margin-left:4px;color:var(--dp-primary,#08684f);font-weight:700}
@media(max-width:480px){.coffee-result{padding:9px 0}.coffee-result__line{grid-template-columns:19px minmax(0,1fr);gap:3px}.coffee-result__lead{font-size:12px}.coffee-result__details,.coffee-result__meta{font-size:11px}.coffee-result__actions{gap:5px}.coffee-result__actions .coffee-discovery__button{flex:0 0 auto}}
.coffee-compare{display:grid;gap:9px;min-width:0;margin-top:5px;padding:12px 0 0;border:0;border-top:1px solid var(--dp-outline-variant,#d8ded9);border-radius:0;background:transparent;box-shadow:none}
.coffee-compare__heading{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px 12px}
.coffee-compare__heading>div{display:flex;align-items:center;gap:6px;color:var(--dp-on-surface,#202522)}
.coffee-compare__heading h3{margin:0;font-size:14px;font-weight:700}
.coffee-compare__heading>span{margin:0;color:var(--dp-on-surface-variant,#59635d);font-size:11px}
.coffee-compare__grid{display:grid;min-width:0}
.coffee-compare__grid-row{display:grid;grid-template-columns:minmax(112px,.82fr) repeat(var(--comparison-count),minmax(0,1fr));gap:8px;align-items:start;padding:6px 0;border-bottom:1px solid var(--dp-outline-variant,#d8ded9)}
.coffee-compare__grid-row>strong{color:var(--dp-on-surface-variant,#59635d);font-size:11px;font-weight:650;line-height:1.4}
.coffee-compare__grid-row>span{min-width:0;color:var(--dp-on-surface,#202522);font-size:11px;line-height:1.4;overflow-wrap:anywhere}
.coffee-compare__grid-row--head{padding-top:2px;color:var(--dp-on-surface,#202522)}
.coffee-compare__grid-row--head>span{font-weight:700}
.coffee-compare__grid-row--head small{display:block;margin-top:2px;color:var(--dp-on-surface-variant,#59635d);font-size:10px;font-weight:500}
.coffee-compare__listing-link{color:var(--dp-primary,#08684f);font-weight:750;text-decoration:none}
.coffee-compare__listing-link:hover,.coffee-compare__listing-link:focus-visible{text-decoration:underline;text-underline-offset:2px}
.coffee-compare__value--matching,.coffee-compare__value--different{display:inline-block;padding:2px 5px;border-radius:4px}
.coffee-compare__value--matching{background:#edf4ef;color:#315c3d!important}
.coffee-compare__value--different{background:#f7f0e7;color:#6a4b2b!important}
.coffee-compare__mobile-list{display:none}
.coffee-compare__assessment{display:grid;grid-template-columns:1.15fr 1fr;gap:12px;padding-top:9px;border-top:1px solid var(--dp-outline-variant,#d8ded9)}
.coffee-compare__assessment section{min-width:0}
.coffee-compare__assessment h4{margin:0 0 3px;color:var(--dp-on-surface,#202522);font-size:11px;font-weight:750}
.coffee-compare__assessment p{margin:0;color:var(--dp-on-surface-variant,#59635d);font-size:12px;line-height:1.5;overflow-wrap:anywhere}
.coffee-compare__assessment p strong{color:var(--dp-primary,#08684f)}
@media(max-width:640px){
    .coffee-compare__grid{display:none}
    .coffee-compare__mobile-list{display:grid;gap:0;min-width:0}
    .coffee-compare__mobile-listing{min-width:0;padding:8px 0;border-bottom:1px solid var(--dp-outline-variant,#d8ded9)}
    .coffee-compare__mobile-listing h4{margin:0 0 5px;color:var(--dp-on-surface,#202522);font-size:12px;font-weight:700;overflow-wrap:anywhere}
    .coffee-compare__mobile-listing h4 span{font-weight:550}
    .coffee-compare__mobile-row{display:grid;grid-template-columns:minmax(112px,.8fr) minmax(0,1.2fr);gap:8px;padding:3px 0}
    .coffee-compare__mobile-row>strong{color:var(--dp-on-surface-variant,#59635d);font-size:10px;font-weight:650}
    .coffee-compare__mobile-row>span{min-width:0;font-size:11px;line-height:1.4;overflow-wrap:anywhere}
    .coffee-compare__assessment{grid-template-columns:1fr;gap:8px}
}
</style>
