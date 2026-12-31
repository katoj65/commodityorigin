<script setup>
import { computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { Box, Calendar, Check, CoffeeCup, Document, Location, PriceTag, ShoppingCart, Van, Warning } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
  listing: { type: Object, required: true },
  lot: { type: Object, default: null },
  seller: { type: Object, default: () => ({}) },
  canSubmit: { type: Boolean, default: false },
  unavailableReason: { type: String, default: '' },
  cropTypes: { type: Array, default: () => [] },
  grades: { type: Array, default: () => [] },
  processingMethods: { type: Array, default: () => [] },
  currencies: { type: Array, default: () => [] },
  defaults: { type: Object, default: () => ({}) },
});

const token = () => globalThis.crypto?.randomUUID?.() || `${Date.now()}-${Math.random().toString(16).slice(2)}`;
const form = useForm({
  submission_token: token(),
  market_id: props.listing.id,
  crop_type: props.defaults.crop_type || '',
  variety: props.defaults.variety || '',
  grade: props.defaults.grade || '',
  screen_size: props.defaults.screen_size || '',
  quality_specifications: '',
  processing_method: props.defaults.processing_method || '',
  origin: props.defaults.origin || '',
  incoterm: props.defaults.incoterm || '',
  quantity: '',
  unit: props.listing.unit || 'kg',
  target_price: '',
  currency: props.defaults.currency || '',
  destination: props.defaults.destination || '',
  preferred_delivery_date: '',
  notes: '',
  packaging: props.lot?.packaging_type || '',
});

const quantityNumber = computed(() => Number(form.quantity) || 0);
const validationMessages = computed(() => [...new Set(Object.values(form.errors).filter(Boolean))]);
const estimatedTotal = computed(() => {
  const price = Number(form.target_price || props.listing.price_per_unit) || 0;
  return quantityNumber.value > 0 && price > 0 ? quantityNumber.value * price : null;
});
const listingPrice = computed(() => props.listing.price_per_unit === null ? 'Price on request' : `${props.listing.currency || ''} ${Number(props.listing.price_per_unit).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} / ${props.listing.unit}`.trim());
const quantityText = (value) => `${Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 2 })} ${props.listing.unit || 'kg'}`;
const fieldError = (name) => form.errors[`requirements.${name}`] || form.errors[name];

function submit() {
  if (form.processing) return;
  if (form.quantity === '' || form.quantity === null || String(form.quantity).trim() === '') {
    form.setError('quantity', 'Quantity is required.');
    return;
  }
  if (!props.canSubmit) return;
  form.transform((data) => ({
    cartable_type: 'market',
    cartable_id: props.listing.id,
    quantity: data.quantity,
    submission_token: data.submission_token,
    requirements: {
      crop_type: data.crop_type,
      variety: data.variety,
      grade: data.grade,
      screen_size: data.screen_size,
      quality_specifications: data.quality_specifications,
      processing_method: data.processing_method,
      origin: data.origin,
      incoterm: data.incoterm,
      target_price: data.target_price || null,
      currency: data.currency,
      destination: data.destination,
      preferred_delivery_date: data.preferred_delivery_date,
      packaging: data.packaging,
      notes: data.notes,
    },
  })).post(route('checkout.items.store'), {
    preserveScroll: false,
    preserveState: false,
    onSuccess: () => {
      ElNotification({
        title: 'Added to cart',
        message: `${quantityText(quantityNumber.value)} of ${props.listing.title || 'this coffee listing'} was added to your cart.`,
        type: 'success',
        duration: 3200,
        offset: 84,
      });

      // Always land on the cart's server-rendered contents after a successful
      // write, so buyers immediately see the saved item and current totals.
      router.visit(route('checkout.index'), {
        preserveState: false,
        preserveScroll: false,
      });
    },
    onError: (errors) => ElNotification({
      title: 'Could not add to cart',
      message: Object.values(errors)[0] || 'Review the request details and try again.',
      type: 'error',
      duration: 4000,
      offset: 84,
    }),
  });
}
</script>

<template>
  <MainLayout title="Purchase request">
    <Head :title="`Purchase request · ${listing.title || listing.reference}`" />

    <main class="buy-page">
      <header class="buy-heading">
        <div class="buy-heading__main">
          <p class="buy-eyebrow"><el-icon><ShoppingCart /></el-icon> Purchase request <span>{{ listing.reference }}</span></p>
          <h1 class="dp-display-md">{{ listing.title || `${listing.type || 'Coffee'} listing` }}</h1>
          <p class="buy-heading__sub dp-body-md">Choose your quantity and share the terms you need. The seller will review your request.</p>
        </div>
        <span class="buy-live"><i></i>{{ listing.status }}</span>
      </header>

      <div v-if="!canSubmit" class="buy-alert" role="status">
        <el-icon><Warning /></el-icon><span>{{ unavailableReason || 'This listing cannot currently accept purchase requests.' }}</span>
      </div>

      <div class="buy-layout">
        <form id="buy-purchase-form" class="buy-form" @submit.prevent="submit">
          <section class="buy-card buy-listing">
            <div class="buy-card__title"><span class="buy-card__icon"><el-icon><CoffeeCup /></el-icon></span><div><h2 class="dp-headline-md">Coffee and listing</h2><p class="dp-caption">The market listing selected for this request</p></div></div>
            <div class="buy-facts">
              <div><span>Listing reference</span><strong>{{ listing.reference }}</strong></div>
              <div><span>Physical lot</span><strong>{{ lot?.reference || 'Not linked' }}</strong></div>
              <div><span>Coffee</span><strong>{{ [listing.type, lot?.variety].filter(Boolean).join(' · ') || 'Not recorded' }}</strong></div>
              <div><span>Grade and screen</span><strong>{{ [listing.grade, listing.screen].filter(Boolean).join(' · ') || 'Not recorded' }}</strong></div>
              <div><span>Processing</span><strong>{{ listing.process || 'Not recorded' }}</strong></div>
              <div><span>Origin</span><strong>{{ [listing.origin, listing.region].filter(Boolean).join(' · ') || 'Not recorded' }}</strong></div>
              <div><span>Seller</span><strong>{{ seller.name || 'Listing seller' }}</strong></div>
            </div>
          </section>

          <section class="buy-card">
            <div class="buy-card__title"><span class="buy-card__icon"><el-icon><Box /></el-icon></span><div><h2 class="dp-headline-md">Purchase details</h2><p class="dp-caption">Set the quantity and coffee specifications you need</p></div></div>
            <div class="buy-availability">
              <div><span>Listed quantity</span><strong>{{ quantityText(listing.quantity) }}</strong></div>
              <div><span>Currently available</span><strong>{{ quantityText(listing.available_quantity) }}</strong></div>
              <div><span>Minimum order</span><strong>{{ listing.minimum_order_quantity > 0 ? quantityText(listing.minimum_order_quantity) : 'Not specified' }}</strong></div>
              <div><span>Asking price</span><strong>{{ listingPrice }}</strong></div>
            </div>
            <div class="buy-fields buy-fields--purchase">
              <label class="buy-field"><span>Requested quantity <em>Required</em></span><el-input v-model="form.quantity" type="number" min="0.01" :max="listing.available_quantity" :step="0.01" inputmode="decimal" placeholder="Enter quantity" :aria-required="true" :aria-invalid="Boolean(form.errors.quantity)" @input="form.clearErrors('quantity')" /><small v-if="form.errors.quantity || form.errors.market_id" role="alert">{{ form.errors.quantity || form.errors.market_id }}</small><small v-else class="buy-field__hint">Available: {{ quantityText(listing.available_quantity) }}<template v-if="listing.minimum_order_quantity > 0"> · Minimum: {{ quantityText(listing.minimum_order_quantity) }}</template></small></label>
              <label class="buy-field"><span>Unit</span><el-input :model-value="listing.unit || 'kg'" disabled /><small v-if="form.errors.unit">{{ form.errors.unit }}</small></label>
              <label class="buy-field"><span>Your proposed price <em>Optional</em></span><el-input v-model="form.target_price" type="number" min="0.01" step="0.01" inputmode="decimal" placeholder="Use asking price" /><small v-if="form.errors['requirements.target_price']">{{ form.errors['requirements.target_price'] }}</small></label>
            </div>
            <div class="buy-subsection-title"><el-icon><Document /></el-icon><h3>Coffee specifications</h3><span>Pre-filled from the listing where available</span></div>
            <div class="buy-fields buy-fields--three">
              <label class="buy-field"><span>Coffee type</span><el-select v-model="form.crop_type" placeholder="Select coffee type"><el-option v-for="item in cropTypes" :key="item" :label="item" :value="item" /></el-select><small v-if="fieldError('crop_type')">{{ fieldError('crop_type') }}</small></label>
              <label class="buy-field"><span>Variety <em>Optional</em></span><el-input v-model="form.variety" placeholder="Variety" /><small v-if="fieldError('variety')">{{ fieldError('variety') }}</small></label>
              <label class="buy-field"><span>Grade <em>Optional</em></span><el-select v-model="form.grade" clearable placeholder="As listed / discuss"><el-option v-for="item in grades" :key="item" :label="item" :value="item" /></el-select><small v-if="fieldError('grade')">{{ fieldError('grade') }}</small></label>
              <label class="buy-field"><span>Processing</span><el-select v-model="form.processing_method" clearable placeholder="As listed / discuss"><el-option v-for="item in processingMethods" :key="item" :label="item" :value="item" /></el-select><small v-if="fieldError('processing_method')">{{ fieldError('processing_method') }}</small></label>
              <label class="buy-field"><span>Screen size <em>Optional</em></span><el-input v-model="form.screen_size" placeholder="Screen size" /><small v-if="fieldError('screen_size')">{{ fieldError('screen_size') }}</small></label>
              <label class="buy-field"><span>Origin</span><el-input v-model="form.origin" placeholder="Origin" /><small v-if="fieldError('origin')">{{ fieldError('origin') }}</small></label>
            </div>
          </section>

          <section class="buy-card">
            <div class="buy-card__title"><span class="buy-card__icon"><el-icon><Van /></el-icon></span><div><h2 class="dp-headline-md">Delivery requirements</h2><p class="dp-caption">Share where and when you need the coffee</p></div></div>
            <div class="buy-fields buy-fields--two">
              <label class="buy-field"><span>Delivery destination</span><el-input v-model="form.destination" placeholder="Port, city or delivery point" /><small v-if="fieldError('destination')">{{ fieldError('destination') }}</small></label>
              <label class="buy-field"><span>Incoterm <em>Optional</em></span><el-input v-model="form.incoterm" placeholder="e.g. FOB" /><small v-if="fieldError('incoterm')">{{ fieldError('incoterm') }}</small></label>
              <label class="buy-field"><span>Preferred delivery date <em>Optional</em></span><el-date-picker v-model="form.preferred_delivery_date" type="date" value-format="YYYY-MM-DD" placeholder="Select date" /><small v-if="fieldError('preferred_delivery_date')">{{ fieldError('preferred_delivery_date') }}</small></label>
              <label class="buy-field"><span>Currency for proposed price</span><el-select v-model="form.currency" placeholder="Select currency"><el-option v-for="item in currencies" :key="item" :label="item" :value="item" /></el-select><small v-if="fieldError('currency')">{{ fieldError('currency') }}</small></label>
            </div>
            <label class="buy-field buy-notes"><span>Packaging requirements <em>Optional</em></span><el-input v-model="form.packaging" placeholder="Bag type, weight or handling requirements" /><small v-if="form.errors['requirements.packaging']">{{ form.errors['requirements.packaging'] }}</small></label>
            <label class="buy-field buy-notes"><span>Additional requirements or notes <em>Optional</em></span><el-input v-model="form.notes" type="textarea" :rows="3" maxlength="3000" placeholder="Quality requirements or other commercial details" /><small v-if="form.errors['requirements.notes']">{{ form.errors['requirements.notes'] }}</small></label>
          </section>
        </form>

        <aside class="buy-summary">
          <section class="buy-card buy-summary__card">
            <div class="buy-card__title"><span class="buy-card__icon"><el-icon><PriceTag /></el-icon></span><div><h2 class="dp-headline-md">Request summary</h2><p class="dp-caption">Listing {{ listing.reference }}</p></div></div>
            <div class="buy-summary__line"><span>Seller</span><strong>{{ seller.name || 'Listing seller' }}</strong></div>
            <div class="buy-summary__line"><span>Requested quantity</span><strong>{{ quantityNumber > 0 ? quantityText(quantityNumber) : 'Enter quantity' }}</strong></div>
            <div class="buy-summary__line"><span>Price per unit</span><strong>{{ form.target_price ? `${form.currency} ${Number(form.target_price).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} / ${listing.unit}` : listingPrice }}</strong></div>
            <div v-if="estimatedTotal" class="buy-summary__total"><span>Estimated value</span><strong>{{ form.currency || listing.currency }} {{ estimatedTotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</strong></div>
            <div class="buy-summary__note"><el-icon><Check /></el-icon><p>The seller confirms availability and final terms. Adding this request does not reserve stock or create an order.</p></div>
            <div v-if="validationMessages.length" class="buy-submit-errors" role="alert" aria-live="polite">
              <el-icon><Warning /></el-icon>
              <ul>
                <li v-for="message in validationMessages" :key="message">{{ message }}</li>
              </ul>
            </div>
            <button class="buy-submit" type="submit" form="buy-purchase-form" :disabled="!canSubmit || form.processing">
              <el-icon><ShoppingCart /></el-icon>{{ form.processing ? 'Adding to cart…' : 'Add to Cart' }}
            </button>
            <p class="buy-summary__foot">The seller can respond with a quotation. Any trade follows the current agreement and signing workflow.</p>
          </section>
          <section class="buy-card buy-delivery-card">
            <h3><el-icon><Location /></el-icon> Listing terms</h3>
            <div v-if="listing.delivery_location" class="buy-summary__line"><span>Delivery location</span><strong>{{ listing.delivery_location }}</strong></div>
            <div v-if="listing.incoterm" class="buy-summary__line"><span>Incoterm</span><strong>{{ listing.incoterm }}</strong></div>
            <div v-if="listing.delivery_method" class="buy-summary__line"><span>Delivery method</span><strong>{{ listing.delivery_method }}</strong></div>
            <div v-if="listing.payment_terms" class="buy-summary__line"><span>Payment</span><strong>{{ listing.payment_terms }}</strong></div>
            <p v-if="!listing.delivery_location && !listing.incoterm && !listing.delivery_method && !listing.payment_terms" class="buy-muted">The seller has not recorded additional delivery terms.</p>
            <p v-if="listing.available_from" class="buy-date"><el-icon><Calendar /></el-icon> Available from {{ listing.available_from }}</p>
          </section>
        </aside>
      </div>
    </main>
  </MainLayout>
</template>

<style scoped>
.buy-page {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 16px;
  color: var(--dp-on-surface);
  font-size: var(--dp-content-font-size, 13px);
}
.buy-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; padding-bottom: 16px; border-bottom: 1px solid var(--dp-outline-variant); }
.buy-heading__main { min-width: 0; }
.buy-eyebrow { display: flex; align-items: center; gap: 7px; margin: 0 0 5px; color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
.buy-eyebrow .el-icon { color: var(--dp-primary); font-size: 14px; }
.buy-eyebrow span { padding-left: 8px; border-left: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface); letter-spacing: 0; text-transform: none; }
.buy-heading h1 { margin: 0 0 5px; }
.buy-heading__sub { max-width: 760px; color: var(--dp-on-surface-variant); }
.buy-live { display: inline-flex; flex: 0 0 auto; align-items: center; gap: 7px; margin-top: 6px; padding: 5px 9px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface-variant); font-size: 12px; text-transform: capitalize; white-space: nowrap; }
.buy-live i { width: 7px; height: 7px; border-radius: 50%; background: #16834d; }
.buy-alert { display: flex; align-items: flex-start; gap: 9px; padding: 12px 14px; border: 1px solid #ead7ac; border-radius: var(--dp-card-radius, 6px); background: #fffaf0; color: #744b0b; }
.buy-alert .el-icon { flex: 0 0 auto; margin-top: 1px; }
.buy-layout { display: grid; grid-template-columns: minmax(0, 1.65fr) minmax(280px, .8fr); align-items: start; gap: 16px; }
.buy-form { display: grid; gap: 16px; min-width: 0; }
.buy-summary { position: sticky; top: 16px; display: grid; gap: 16px; min-width: 0; }
.buy-card { min-width: 0; padding: var(--dp-card-content-padding, 16px); border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius, 6px); background: var(--dp-surface-container-lowest); }
.buy-card__title { display: flex; align-items: center; gap: 10px; margin-bottom: 15px; }
.buy-card__icon { display: grid; width: 34px; height: 34px; flex: 0 0 auto; place-items: center; border: 1px solid var(--dp-outline-variant); border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 16px; }
.buy-card__title h2 { margin: 0; color: var(--dp-on-surface); }
.buy-card__title p { margin: 2px 0 0; color: var(--dp-on-surface-variant); }
.buy-facts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px 16px; }
.buy-facts div, .buy-availability > div { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.buy-facts span, .buy-availability span { color: var(--dp-on-surface-variant); font-size: 12px; }
.buy-facts strong, .buy-availability strong { overflow-wrap: anywhere; font-size: 13px; font-weight: 650; }
.buy-availability { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 15px; padding: 12px; border: 1px solid var(--dp-outline-variant); border-radius: 7px; background: var(--dp-surface-container-low); }
.buy-fields { display: grid; gap: 14px 12px; }
.buy-fields--purchase { grid-template-columns: minmax(0, 1.25fr) minmax(90px, .65fr) minmax(0, 1fr); align-items: start; }
.buy-fields--three { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.buy-fields--two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.buy-subsection-title { display: flex; align-items: center; gap: 7px; margin: 17px 0 11px; padding-top: 14px; border-top: 1px solid var(--dp-outline-variant); }
.buy-subsection-title > .el-icon { color: var(--dp-primary); font-size: 15px; }
.buy-subsection-title h3 { margin: 0; color: var(--dp-on-surface); font-size: 13px; font-weight: 700; }
.buy-subsection-title span { margin-left: auto; color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 400; }
.buy-field { display: flex; min-width: 0; flex-direction: column; gap: 5px; color: var(--dp-on-surface); font-size: 12px; font-weight: 650; }
.buy-field em { color: var(--dp-on-surface-variant); font-size: 11px; font-style: normal; font-weight: 400; }
.buy-field :deep(.el-input), .buy-field :deep(.el-select), .buy-field :deep(.el-date-editor) { width: 100%; }
.buy-field :deep(.el-input__wrapper), .buy-field :deep(.el-select__wrapper) { min-height: 38px; padding: 1px 9px; border-radius: 5px; background: var(--dp-surface-container-lowest); box-shadow: 0 0 0 1px var(--dp-outline-variant) inset; }
.buy-field :deep(.el-input__inner), .buy-field :deep(.el-select__placeholder), .buy-field :deep(.el-select__selected-item) { color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: 13px; }
.buy-field :deep(.el-input__wrapper:hover), .buy-field :deep(.el-select__wrapper:hover) { box-shadow: 0 0 0 1px var(--dp-outline) inset; }
.buy-field :deep(.el-input__wrapper.is-focus), .buy-field :deep(.el-select__wrapper.is-focused), .buy-field :deep(.el-date-editor.is-active) { box-shadow: 0 0 0 1px var(--dp-on-surface) inset; }
.buy-field :deep(.el-input.is-disabled .el-input__wrapper) { background: var(--dp-surface-container-low); box-shadow: 0 0 0 1px var(--dp-outline-variant) inset; }
.buy-field :deep(.el-input.is-disabled .el-input__inner) { color: var(--dp-on-surface-variant); }
.buy-field :deep(.el-textarea__inner) { min-height: 78px; padding: 8px 9px; border: 0; border-radius: 5px; box-shadow: 0 0 0 1px var(--dp-outline-variant) inset; color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: 13px; }
.buy-field :deep(.el-textarea__inner:focus) { box-shadow: 0 0 0 1px var(--dp-on-surface) inset; }
.buy-field small { color: #b42318; font-size: 12px; font-weight: 500; line-height: 1.35; }
.buy-field small.buy-field__hint { color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 400; }
.buy-notes { margin-top: 12px; }
.buy-summary__card { padding: var(--dp-card-content-padding, 16px); }
.buy-summary__line { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.buy-summary__line span { color: var(--dp-on-surface-variant); }
.buy-summary__line strong { overflow-wrap: anywhere; font-weight: 650; text-align: right; }
.buy-summary__total { display: flex; justify-content: space-between; gap: 12px; padding: 12px 0 8px; font-weight: 650; }
.buy-summary__total strong { font-size: 15px; font-variant-numeric: tabular-nums; }
.buy-summary__note { display: flex; align-items: flex-start; gap: 7px; margin: 12px 0; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.45; }
.buy-summary__note .el-icon { flex: none; margin-top: 2px; color: var(--dp-primary); }
.buy-summary__note p { margin: 0; }
.buy-submit-errors { display: flex; align-items: flex-start; gap: 8px; margin: 12px 0 0; padding: 10px 11px; border: 1px solid var(--dp-error); border-radius: 6px; background: var(--dp-error-container); color: var(--dp-on-surface); font-size: 12px; line-height: 1.4; }
.buy-submit-errors > .el-icon { flex: 0 0 auto; margin-top: 1px; color: var(--dp-error); }
.buy-submit-errors ul { display: grid; gap: 3px; margin: 0; padding-left: 15px; }
.buy-submit-errors + .buy-submit { margin-top: 8px; }
.buy-submit { display: inline-flex; width: 100%; min-height: 40px; align-items: center; justify-content: center; gap: 8px; padding: 8px 12px; border: 1px solid var(--dp-primary); border-radius: 6px; background: var(--dp-primary); color: var(--dp-on-primary); font: inherit; font-weight: 700; cursor: pointer; }
.buy-submit:hover:not(:disabled) { background: var(--dp-primary-container); }
.buy-submit:disabled { cursor: not-allowed; opacity: .55; }
.buy-summary__foot, .buy-muted { margin: 9px 0 0; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.45; }
.buy-delivery-card h3 { display: flex; align-items: center; gap: 8px; margin: 0 0 7px; font-size: 14px; font-weight: 700; }
.buy-delivery-card h3 .el-icon, .buy-date .el-icon { color: var(--dp-on-surface); }
.buy-date { display: flex; align-items: center; gap: 7px; margin: 11px 0 0; color: var(--dp-on-surface-variant); font-size: 12px; }
@media (max-width: 1000px) {
  .buy-layout { grid-template-columns: minmax(0, 1fr) 280px; }
  .buy-facts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .buy-fields--three, .buy-fields--purchase { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .buy-availability { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 760px) {
  .buy-layout { grid-template-columns: 1fr; }
  .buy-summary { position: static; grid-row: 1; }
}
@media (max-width: 520px) {
  .buy-page { gap: 13px; }
  .buy-heading { align-items: flex-start; flex-direction: column; gap: 8px; }
  .buy-live { margin-top: 0; }
  .buy-fields--three, .buy-fields--two, .buy-fields--purchase { grid-template-columns: 1fr; }
  .buy-availability > div:last-child { grid-column: 1 / -1; }
  .buy-card { padding: 13px; }
  .buy-subsection-title { flex-wrap: wrap; }
  .buy-subsection-title span { width: 100%; margin-left: 22px; }
}
</style>
