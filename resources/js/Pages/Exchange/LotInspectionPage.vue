<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import {
  ArrowLeft, Box, Calendar, Check, CircleCheck, CircleClose, Clock, CoffeeCup,
  Coin, Document, Download, InfoFilled, Location, Lock, Notebook, PriceTag,
  Search, Shop, ShoppingCart, User, Van, Warning,
} from '@element-plus/icons-vue';

const props = defineProps({
  listing: { type: Object, required: true },
  lot: { type: Object, default: null },
  farmDetails: { type: Array, default: () => [] },
  farmDetailsRestricted: { type: Boolean, default: false },
  traceability: { type: Array, default: () => [] },
  inspections: { type: Array, default: () => [] },
  inspectionNotice: { type: String, default: '' },
  certifications: { type: Array, default: () => [] },
  documents: { type: Array, default: () => [] },
  cropTypes: { type: Array, default: () => [] },
  currencies: { type: Array, default: () => [] },
  canEnquire: { type: Boolean, default: false },
  canRequestSample: { type: Boolean, default: false },
  sampleDefaults: { type: Object, default: () => ({}) },
});

const enquiryOpen = ref(false);
const sampleOpen = ref(false);
const minimum = computed(() => Number(props.listing.minimum_order_quantity || 0));
const available = computed(() => Number(props.listing.available_quantity || 0));
const selectedCropType = computed(() => props.cropTypes.find((type) => type.toLowerCase() === String(props.lot?.type || '').toLowerCase()) || '');
const sampleUnit = ['kg', 'mt', 'bags'].includes(String(props.listing.unit || '').toLowerCase())
  ? String(props.listing.unit).toLowerCase()
  : String(props.listing.unit || '').toLowerCase() === 'bag' ? 'bags' : 'kg';
const form = useForm({
  submission_token: makeToken(),
  market_id: props.listing.id,
  crop_type: selectedCropType.value,
  quantity: '',
  unit: props.listing.unit || 'kg',
  target_price: '',
  currency: props.listing.currency || 'USD',
  destination: props.listing.delivery_location || '',
  incoterm: props.listing.incoterm || '',
  preferred_delivery_date: '',
  notes: '',
});
const sampleForm = useForm({
  submission_token: makeToken(), market_id: props.listing.id, quantity: '', unit: sampleUnit,
  purpose: 'quality_evaluation', requirements: '', recipient_name: props.sampleDefaults.recipient_name || '',
  organisation: props.sampleDefaults.organisation || '', contact_email: props.sampleDefaults.contact_email || '', contact_phone: props.sampleDefaults.contact_phone || '',
  destination_country: props.sampleDefaults.destination_country || '', city: props.sampleDefaults.city || '', delivery_address: props.sampleDefaults.delivery_address || '',
  postal_code: props.sampleDefaults.postal_code || '', delivery_method: '', delivery_instructions: '', sample_cost_preference: 'prefer_free',
  buyer_covers_shipping: false, commercial_notes: '',
});

function makeToken() {
  return globalThis.crypto?.randomUUID?.() || `${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

function has(value) {
  return value !== null && value !== undefined && String(value).trim() !== '';
}

function display(value, suffix = '') {
  return has(value) ? `${value}${suffix}` : 'Not recorded';
}

function amount(value, currency = props.listing.currency) {
  if (!has(value)) return 'Not listed';
  return `${currency || ''} ${Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`.trim();
}

function quantity(value, unit = props.listing.unit) {
  if (!has(value)) return 'Not recorded';
  return `${Number(value).toLocaleString(undefined, { maximumFractionDigits: 2 })} ${unit || ''}`.trim();
}

function date(value) {
  if (!has(value)) return 'Date not recorded';
  return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeZone: 'UTC' }).format(new Date(`${value}T00:00:00Z`));
}

function traceabilityIcon(source) {
  return {
    'Farm collection': Location,
    Batch: CoffeeCup,
    Lot: Box,
    'Lot storage profile': Box,
    'Warehouse record': Box,
    'Batch storage': Box,
    'Lot activity': Notebook,
    'Market listing': PriceTag,
  }[source] || Notebook;
}

function inspectionStatus(inspection) {
  if (inspection.result === 'passed' || inspection.status === 'completed') {
    return { label: 'Passed', class: 'passed', icon: CircleCheck };
  }
  if (inspection.status === 'failed' || inspection.result === 'failed') {
    return { label: 'Failed', class: 'failed', icon: CircleClose };
  }
  return { label: 'Pending', class: 'pending', icon: Clock };
}

function submitEnquiry() {
  if (form.processing || !props.canEnquire) return;
  form.post(route('buyer-requests.store'), {
    preserveScroll: true,
    onSuccess: () => { enquiryOpen.value = false; },
  });
}

function submitSampleRequest() {
  if (sampleForm.processing || !props.canRequestSample) return;
  sampleForm.post(route('sample-requests.store'), { preserveScroll: true });
}
</script>

<template>
  <MainLayout title="Lot Inspection">
    <Head :title="`Inspect ${listing.title || listing.reference}`" />

    <main class="li-page">
      <header class="li-hero">
        <div class="li-hero__copy">
          <div class="li-kicker"><span><el-icon><PriceTag /></el-icon>Market listing</span><b>{{ listing.reference }}</b><i>·</i><span><el-icon><CoffeeCup /></el-icon>Physical lot</span><b>{{ lot?.reference || 'Not linked' }}</b></div>
          <h1>{{ listing.title || lot?.name || 'Coffee listing' }}</h1>
          <p class="li-hero__meta">
            <span>{{ lot?.type || 'Coffee type not recorded' }}</span><span v-if="lot?.grade">{{ lot.grade }} grade</span>
            <span v-if="lot?.process">{{ lot.process }}</span><span>{{ [lot?.region, lot?.origin].filter(Boolean).join(', ') || 'Origin not recorded' }}</span>
          </p>
          <span class="li-status" :class="listing.available_quantity > 0 ? 'li-status--live' : 'li-status--empty'">
            <el-icon><component :is="listing.available_quantity > 0 ? CircleCheck : Warning" /></el-icon>
            {{ listing.available_quantity > 0 ? 'Listing available' : 'No quantity currently available' }}
          </span>
        </div>
      </header>

      <div v-if="!lot" class="li-unlinked" role="status">
        <el-icon><Warning /></el-icon>
        <div><strong>Physical lot details are unavailable</strong><p>This market listing is not linked to a physical lot, so lot inspection and purchase enquiry are unavailable.</p></div>
      </div>

      <div class="li-layout">
        <div class="li-content">
          <section class="li-card">
            <div class="li-section-heading"><div><span class="li-overline">COFFEE PROFILE</span><h2>Lot overview</h2></div><el-icon><CoffeeCup /></el-icon></div>
            <p v-if="lot?.description" class="li-description">{{ lot.description }}</p>
            <div class="li-facts">
              <div><span><el-icon><CoffeeCup /></el-icon>Type</span><strong>{{ display(lot?.type) }}</strong></div>
              <div><span><el-icon><CoffeeCup /></el-icon>Variety</span><strong>{{ display(lot?.variety) }}</strong></div>
              <div><span><el-icon><Check /></el-icon>Grade</span><strong>{{ display(lot?.grade) }}</strong></div>
              <div><span><el-icon><Box /></el-icon>Screen size</span><strong>{{ display(lot?.screen) }}</strong></div>
              <div><span><el-icon><CoffeeCup /></el-icon>Processing</span><strong>{{ display(lot?.process) }}</strong></div>
              <div><span><el-icon><Calendar /></el-icon>Harvest / crop year</span><strong>{{ display(lot?.harvest_year) }}</strong></div>
              <div><span><el-icon><Box /></el-icon>Number of bags</span><strong>{{ display(lot?.quantity_bags) }}</strong></div>
              <div><span><el-icon><Check /></el-icon>Moisture</span><strong>{{ display(lot?.moisture, '%') }}</strong></div>
              <div><span><el-icon><Warning /></el-icon>Defects</span><strong>{{ display(lot?.defects_percentage, '%') }}</strong></div>
              <div><span><el-icon><Check /></el-icon>Recorded quality score</span><strong>{{ display(lot?.quality_score) }}</strong></div>
              <div><span><el-icon><Box /></el-icon>Net lot weight</span><strong>{{ quantity(lot?.net_weight_kg, 'kg') }}</strong></div>
              <div><span><el-icon><Box /></el-icon>Packaging</span><strong>{{ display(lot?.storage?.packaging || lot?.bag_weight_kg && `${lot.bag_weight_kg} kg bags`) }}</strong></div>
              <div><span><el-icon><Location /></el-icon>Storage location</span><strong>{{ display([lot?.storage?.warehouse, lot?.storage?.location].filter(Boolean).join(' · ') || (lot?.storage?.recorded_at ? 'Warehouse storage recorded' : null)) }}</strong></div>
              <div><span><el-icon><Box /></el-icon>Storage condition</span><strong>{{ display(lot?.storage?.condition) }}</strong></div>
            </div>
            <div v-if="lot?.sensory" class="li-sensory">
              <h3>Recorded sensory profile</h3>
              <div v-for="item in [
                ['Aroma', lot.sensory.aroma], ['Acidity', lot.sensory.acidity], ['Body', lot.sensory.body], ['Aftertaste', lot.sensory.aftertaste],
              ].filter(([, value]) => value !== null && value !== undefined)" :key="item[0]" class="li-sensory__item"><span>{{ item[0] }}</span><strong>{{ item[1] }}</strong></div>
              <p v-if="lot.sensory.fragrance_notes || lot.sensory.flavor_notes || lot.sensory.cupping_notes">{{ [lot.sensory.fragrance_notes, lot.sensory.flavor_notes, lot.sensory.cupping_notes].filter(Boolean).join(' · ') }}</p>
            </div>
            <div v-if="lot?.batches?.length" class="li-batches">
              <h3>Linked processing batches</h3>
              <div v-for="(batch, index) in lot.batches" :key="`${batch.reference}-${index}`" class="li-batch"><strong>{{ batch.reference || 'Batch reference not recorded' }}</strong><span>{{ batch.method || 'Method not recorded' }}</span><span>Screen {{ display(batch.screen) }}</span><span>Cup score {{ display(batch.cup_score) }}</span><span>{{ date(batch.processing_date) }}</span><span v-if="batch.storage_location || batch.storage_packaging">Storage: {{ [batch.storage_location, batch.storage_packaging].filter(Boolean).join(' · ') }}</span></div>
            </div>
          </section>

          <section class="li-card">
            <div class="li-section-heading"><div><span class="li-overline">ORIGIN & SUPPLY</span><h2>Producer and origin</h2></div><el-icon><Location /></el-icon></div>
            <div class="li-origin-grid">
              <div><span>Recorded origin</span><strong>{{ display([lot?.region, lot?.origin].filter(Boolean).join(', ')) }}</strong></div>
              <div><span>Altitude</span><strong>{{ display(lot?.altitude, ' m') }}</strong></div>
              <div><span><el-icon><User /></el-icon>Producer</span><strong>{{ farmDetails[0]?.producer || (farmDetailsRestricted ? 'Details restricted by current access policy' : 'Not linked to a buyer-visible producer profile') }}</strong></div>
              <div><span><el-icon><Shop /></el-icon>Supplier / listing seller</span><strong>{{ listing.seller?.name || 'Seller identity not recorded' }}</strong></div>
            </div>
            <div v-if="farmDetailsRestricted" class="li-note"><el-icon><Lock /></el-icon><span>Farm and membership records are protected by the application’s existing farm access policy. The listing’s recorded origin is shown above.</span></div>
            <div v-else-if="farmDetails.length" class="li-farms">
              <article v-for="(farm, index) in farmDetails" :key="`${farm.reference || farm.name}-${index}`" class="li-farm">
                <strong>{{ farm.name || 'Farm name not recorded' }}</strong><span>{{ farm.reference || 'Farm reference not recorded' }}</span>
                <span><el-icon><Location /></el-icon>{{ [farm.district, farm.region, farm.country].filter(Boolean).join(', ') || 'Location not recorded' }}</span>
                <span v-if="farm.cooperative"><el-icon><Shop /></el-icon>Cooperative: {{ farm.cooperative }}</span>
                <span v-if="farm.area">Production area: {{ farm.area }} {{ farm.area_unit }}</span>
                <span v-if="farm.latitude && farm.longitude">Recorded coordinates: {{ farm.latitude }}, {{ farm.longitude }}</span>
              </article>
            </div>
            <p v-else class="li-muted">No farm or producer relationship is established by the linked records.</p>
          </section>

          <section class="li-card">
            <div class="li-section-heading"><div><span class="li-overline">RECORDED PROVENANCE</span><h2>Traceability history</h2></div><el-icon><Notebook /></el-icon></div>
            <ol v-if="traceability.length" class="li-timeline">
              <li v-for="(entry, index) in traceability" :key="`${entry.source}-${entry.reference}-${index}`">
                <el-icon class="li-timeline__icon"><component :is="traceabilityIcon(entry.source)" /></el-icon><div><div class="li-timeline__top"><strong>{{ entry.title }}</strong><time><el-icon><Calendar /></el-icon>{{ date(entry.date) }}</time></div>
                  <p v-if="entry.detail">{{ entry.detail }}</p><small>{{ entry.source }}<template v-if="entry.reference"> · {{ entry.reference }}</template></small>
                </div>
              </li>
            </ol>
            <p v-else class="li-muted">No linked collection, batch or lot activity records are available for this listing.</p>
          </section>

          <section class="li-card">
            <div class="li-section-heading"><div><span class="li-overline">QUALITY & EVIDENCE</span><h2>Inspection and compliance</h2></div><el-icon><Check /></el-icon></div>
            <div class="li-inspection-state"><el-icon><InfoFilled /></el-icon><div><strong>No listing-level inspection report</strong><p>{{ inspectionNotice }}</p></div></div>
            <div v-if="inspections.length" class="li-inspection-history">
              <h3>Inspection history available to you</h3>
              <article v-for="inspection in inspections" :key="inspection.id" class="li-inspection-record">
                <div class="li-inspection-record__head"><strong>{{ inspection.reference || `Trade inspection #${inspection.id}` }}</strong><span :class="`li-inspection-record__status--${inspectionStatus(inspection).class}`"><el-icon><component :is="inspectionStatus(inspection).icon" /></el-icon>{{ inspectionStatus(inspection).label }}</span></div>
                <p v-if="inspection.findings">{{ inspection.findings }}</p>
                <small>Requested by {{ inspection.requested_by || 'participant not recorded' }} · {{ date((inspection.completed_at || inspection.created_at || '').slice(0, 10)) }}</small>
              </article>
            </div>
            <div v-if="certifications.length" class="li-evidence-list">
              <h3>Recorded certification and verification entries</h3>
              <div v-for="(evidence, index) in certifications" :key="`${evidence.name}-${index}`" class="li-evidence"><span><strong>{{ evidence.name || 'Evidence item' }}</strong><small>{{ evidence.description || 'No description recorded' }}</small></span><b :class="`li-evidence__status--${String(evidence.status || 'unknown').toLowerCase().replace(/[^a-z0-9]+/g, '-')}`">{{ evidence.status || 'Status not recorded' }}</b></div>
              <p class="li-muted">These records show the stored status only; they do not by themselves establish certification or regulatory compliance.</p>
            </div>
            <p v-else class="li-muted">No certification or compliance evidence is recorded against this lot.</p>
            <div class="li-documents">
              <h3>Supporting documents</h3>
              <a v-for="document in documents" :key="document.id" :href="document.url" class="li-document"><el-icon><Document /></el-icon><span>{{ document.name }}</span><el-icon><Download /></el-icon></a>
              <p v-if="!documents.length" class="li-muted">No buyer-accessible supporting documents are available for this listing.</p>
            </div>
          </section>
        </div>

        <aside class="li-decision">
          <div class="li-decision__heading"><span class="li-overline">PURCHASE DECISION</span><h2><el-icon><PriceTag /></el-icon>Commercial terms</h2></div>
          <div class="li-price"><span>Asking price</span><strong>{{ amount(listing.price) }}<small> / {{ listing.unit || 'unit' }}</small></strong></div>
          <div class="li-availability"><span><el-icon><Box /></el-icon>Available now</span><strong>{{ quantity(listing.available_quantity) }}</strong></div>
          <div class="li-terms">
            <div><span><el-icon><Box /></el-icon>Total listing quantity</span><strong>{{ quantity(listing.quantity) }}</strong></div>
            <div><span><el-icon><Check /></el-icon>Reserved</span><strong>{{ quantity(listing.reserved_quantity) }}</strong></div>
            <div><span><el-icon><Box /></el-icon>Minimum order</span><strong>{{ quantity(listing.minimum_order_quantity) }}</strong></div>
            <div><span><el-icon><Location /></el-icon>Delivery location</span><strong>{{ listing.delivery_location || 'Not specified' }}</strong></div>
            <div><span><el-icon><Van /></el-icon>Delivery terms</span><strong>{{ [listing.incoterm, listing.delivery_terms, listing.delivery_method].filter(Boolean).join(' · ') || 'Not specified' }}</strong></div>
            <div><span><el-icon><Coin /></el-icon>Payment terms</span><strong>{{ listing.payment_terms || 'To be agreed' }}</strong></div>
            <div><span><el-icon><Calendar /></el-icon>Available from</span><strong>{{ display(listing.available_from) }}</strong></div>
            <div><span><el-icon><Calendar /></el-icon>Published</span><strong>{{ date(listing.published_at) }}</strong></div>
          </div>
          <button type="button" class="li-button li-button--primary" :disabled="!canEnquire" @click="enquiryOpen = true"><el-icon><ShoppingCart /></el-icon>Submit Enquiry</button>
          <button type="button" class="li-button li-button--secondary" :disabled="!canRequestSample" @click="sampleOpen = true"><el-icon><Search /></el-icon>Request Sample</button>
          <p v-if="!canRequestSample" class="li-decision__note">This listing is not currently eligible for sample requests.</p>
          <Link :href="route('exchange.index')" class="li-return"><el-icon><ArrowLeft /></el-icon> Return to marketplace</Link>
          <p v-if="!canEnquire" class="li-decision__note">This listing cannot accept an enquiry from your account at this time.</p>
          <p class="li-decision__footnote">An enquiry begins the existing seller quotation and bilateral agreement process. No order is created until both parties sign.</p>
        </aside>
      </div>
    </main>

    <el-dialog v-model="enquiryOpen" title="Enquire about this listing" width="min(620px, calc(100vw - 28px))" class="li-dialog" destroy-on-close>
      <template #header="{ titleId, titleClass }">
        <div class="li-dialog__header">
          <span class="li-dialog__header-icon"><el-icon><ShoppingCart /></el-icon></span>
          <div><h2 :id="titleId" :class="titleClass">Enquire about this listing</h2><p>Start a purchase discussion with the seller</p></div>
        </div>
      </template>
      <div class="li-enquiry-summary">
        <div class="li-enquiry-summary__identity"><strong>{{ listing.title || 'Coffee listing' }}</strong><span>{{ listing.reference }}<template v-if="listing.seller?.name"> · {{ listing.seller.name }}</template></span></div>
        <div class="li-enquiry-summary__terms"><span><el-icon><PriceTag /></el-icon> Asking price</span><strong>{{ amount(listing.price) }} / {{ listing.unit || 'unit' }}</strong></div>
        <div class="li-enquiry-summary__terms"><span><el-icon><Box /></el-icon> Available</span><strong>{{ quantity(listing.available_quantity) }}</strong></div>
      </div>
      <p class="li-dialog__intro"><el-icon><InfoFilled /></el-icon>This sends a listing-specific enquiry. It does not place an order; the seller can respond with a quotation for both parties to review.</p>
      <form novalidate class="li-form" @submit.prevent="submitEnquiry">
        <label><span class="li-form__label"><el-icon><CoffeeCup /></el-icon>Coffee type</span><select v-model="form.crop_type" :aria-invalid="!!form.errors.crop_type"><option value="" disabled>Select type</option><option v-for="type in cropTypes" :key="type" :value="type">{{ type }}</option></select><small v-if="form.errors.crop_type" class="li-form__error-text">{{ form.errors.crop_type }}</small></label>
        <div class="li-form__row li-form__row--quantity">
          <label><span class="li-form__label"><el-icon><Box /></el-icon>Requested quantity</span><input v-model="form.quantity" type="number" :aria-invalid="!!form.errors.quantity" /><small class="li-form__help">Available {{ quantity(available) }}<template v-if="minimum"> · Minimum {{ quantity(minimum) }}</template></small><small v-if="form.errors.quantity" class="li-form__error-text">{{ form.errors.quantity }}</small></label>
          <label><span class="li-form__label">Unit</span><input :value="listing.unit || 'kg'" readonly /></label>
        </div>
        <div class="li-form__row"><label><span class="li-form__label"><el-icon><PriceTag /></el-icon>Proposed price <small>(optional)</small></span><input v-model="form.target_price" type="number" placeholder="Leave blank to discuss" :aria-invalid="!!form.errors.target_price" /><small v-if="form.errors.target_price" class="li-form__error-text">{{ form.errors.target_price }}</small></label>
          <label><span class="li-form__label"><el-icon><Coin /></el-icon>Currency</span><select v-model="form.currency" :aria-invalid="!!form.errors.currency"><option v-for="currency in currencies" :key="currency" :value="currency">{{ currency }}</option></select><small v-if="form.errors.currency" class="li-form__error-text">{{ form.errors.currency }}</small></label></div>
        <div class="li-form__row"><label><span class="li-form__label"><el-icon><Location /></el-icon>Delivery destination</span><input v-model="form.destination" placeholder="Country, port or delivery location" :aria-invalid="!!form.errors.destination" /><small v-if="form.errors.destination" class="li-form__error-text">{{ form.errors.destination }}</small></label>
          <label><span class="li-form__label"><el-icon><Calendar /></el-icon>Preferred delivery date</span><input v-model="form.preferred_delivery_date" type="date" :aria-invalid="!!form.errors.preferred_delivery_date" /><small v-if="form.errors.preferred_delivery_date" class="li-form__error-text">{{ form.errors.preferred_delivery_date }}</small></label></div>
        <label><span class="li-form__label"><el-icon><Document /></el-icon>Delivery requirements or notes <small>(optional)</small></span><textarea v-model="form.notes" rows="3" placeholder="Packaging, delivery or quality requirements" :aria-invalid="!!form.errors.notes"></textarea><small v-if="form.errors.notes" class="li-form__error-text">{{ form.errors.notes }}</small></label>
        <div v-if="form.errors.market_id" class="li-form__error"><el-icon><Warning /></el-icon>{{ form.errors.market_id }}</div>
        <div class="li-form__actions"><button type="button" class="li-button li-button--secondary" @click="enquiryOpen = false">Cancel</button><button type="submit" class="li-button li-button--primary" :disabled="form.processing"><el-icon><ShoppingCart /></el-icon>{{ form.processing ? 'Sending…' : 'Send enquiry' }}</button></div>
      </form>
    </el-dialog>

    <el-dialog v-model="sampleOpen" width="min(720px, calc(100vw - 28px))" class="li-dialog" :close-on-click-modal="!sampleForm.processing" :close-on-press-escape="!sampleForm.processing">
      <template #header><div class="li-dialog__header"><span class="li-dialog__header-icon"><el-icon><Box /></el-icon></span><div><h2>Request a coffee sample</h2><p>Send a sample request directly to the listing seller</p></div></div></template>
      <div class="li-sample-summary"><div><small>Selected coffee</small><strong>{{ listing.title || 'Coffee listing' }}</strong><span>{{ listing.reference }} · Lot {{ lot?.reference || 'Not linked' }}</span></div><span class="li-sample-summary__price">{{ amount(listing.price) }} / {{ listing.unit || 'unit' }}</span></div>
      <p class="li-dialog__intro"><el-icon><InfoFilled /></el-icon>This is separate from a purchase enquiry. It will not create an order or reserve listing quantity.</p>
      <form novalidate class="li-form li-sample-form" @submit.prevent="submitSampleRequest">
        <section class="li-sample-section"><h3><el-icon><CoffeeCup /></el-icon>Sample details</h3><div class="li-form__row li-form__row--sample"><label><span class="li-form__label">Sample quantity</span><input v-model="sampleForm.quantity" type="number" placeholder="e.g. 2" :aria-invalid="!!sampleForm.errors.quantity" /><small v-if="sampleForm.errors.quantity" class="li-form__error-text">{{ sampleForm.errors.quantity }}</small></label><label><span class="li-form__label">Unit</span><select v-model="sampleForm.unit"><option value="kg">kg</option><option value="mt">MT</option><option value="bags">Bags</option></select><small v-if="sampleForm.errors.unit" class="li-form__error-text">{{ sampleForm.errors.unit }}</small></label><label><span class="li-form__label">Purpose</span><select v-model="sampleForm.purpose"><option value="quality_evaluation">Quality evaluation</option><option value="laboratory_testing">Laboratory testing</option><option value="roasting_trial">Roasting trial</option><option value="commercial_evaluation">Commercial evaluation</option><option value="other">Other</option></select><small v-if="sampleForm.errors.purpose" class="li-form__error-text">{{ sampleForm.errors.purpose }}</small></label></div><label><span class="li-form__label">Sample requirements <small>(optional)</small></span><textarea v-model="sampleForm.requirements" rows="2" placeholder="Specific grading, preparation or packaging instructions"></textarea></label></section>
        <section class="li-sample-section"><h3><el-icon><Van /></el-icon>Delivery details</h3><div class="li-form__row"><label><span class="li-form__label">Recipient name</span><input v-model="sampleForm.recipient_name" autocomplete="name" :aria-invalid="!!sampleForm.errors.recipient_name" /><small v-if="sampleForm.errors.recipient_name" class="li-form__error-text">{{ sampleForm.errors.recipient_name }}</small></label><label><span class="li-form__label">Organisation <small>(optional)</small></span><input v-model="sampleForm.organisation" autocomplete="organization" /></label></div><div class="li-form__row"><label><span class="li-form__label">Contact email</span><input v-model="sampleForm.contact_email" type="email" autocomplete="email" :aria-invalid="!!sampleForm.errors.contact_email" /><small v-if="sampleForm.errors.contact_email" class="li-form__error-text">{{ sampleForm.errors.contact_email }}</small></label><label><span class="li-form__label">Contact phone</span><input v-model="sampleForm.contact_phone" autocomplete="tel" :aria-invalid="!!sampleForm.errors.contact_phone" /><small v-if="sampleForm.errors.contact_phone" class="li-form__error-text">{{ sampleForm.errors.contact_phone }}</small></label></div><div class="li-form__row"><label><span class="li-form__label">Country</span><input v-model="sampleForm.destination_country" autocomplete="country-name" :aria-invalid="!!sampleForm.errors.destination_country" /><small v-if="sampleForm.errors.destination_country" class="li-form__error-text">{{ sampleForm.errors.destination_country }}</small></label><label><span class="li-form__label">City</span><input v-model="sampleForm.city" autocomplete="address-level2" :aria-invalid="!!sampleForm.errors.city" /><small v-if="sampleForm.errors.city" class="li-form__error-text">{{ sampleForm.errors.city }}</small></label></div><label><span class="li-form__label">Delivery address</span><input v-model="sampleForm.delivery_address" autocomplete="street-address" :aria-invalid="!!sampleForm.errors.delivery_address" /><small v-if="sampleForm.errors.delivery_address" class="li-form__error-text">{{ sampleForm.errors.delivery_address }}</small></label><div class="li-form__row"><label><span class="li-form__label">Postal code <small>(optional)</small></span><input v-model="sampleForm.postal_code" autocomplete="postal-code" /></label><label><span class="li-form__label">Preferred delivery method <small>(optional)</small></span><input v-model="sampleForm.delivery_method" placeholder="Courier or shipping preference" /></label></div><label><span class="li-form__label">Delivery instructions <small>(optional)</small></span><textarea v-model="sampleForm.delivery_instructions" rows="2" placeholder="Access details or delivery timing"></textarea></label></section>
        <section class="li-sample-section"><h3><el-icon><Coin /></el-icon>Commercial preference</h3><div class="li-form__row"><label><span class="li-form__label">Sample cost</span><select v-model="sampleForm.sample_cost_preference"><option value="prefer_free">Prefer a free sample</option><option value="willing_to_pay">Willing to pay for the sample</option></select></label><label class="li-form__check" :class="{ 'is-selected': sampleForm.buyer_covers_shipping }"><input v-model="sampleForm.buyer_covers_shipping" type="checkbox" /><span>I can cover courier or shipping costs</span></label></div><label><span class="li-form__label">Commercial notes <small>(optional)</small></span><textarea v-model="sampleForm.commercial_notes" rows="2" placeholder="Any other commercial considerations"></textarea></label></section>
        <div v-if="sampleForm.errors.postal_code || sampleForm.errors.organisation || sampleForm.errors.delivery_method || sampleForm.errors.requirements || sampleForm.errors.delivery_instructions || sampleForm.errors.commercial_notes || sampleForm.errors.sample_cost_preference || sampleForm.errors.buyer_covers_shipping" class="li-form__error-list"><template v-for="field in ['postal_code','organisation','delivery_method','requirements','delivery_instructions','commercial_notes','sample_cost_preference','buyer_covers_shipping']" :key="field"><p v-if="sampleForm.errors[field]">{{ sampleForm.errors[field] }}</p></template></div>
        <div v-if="sampleForm.errors.market_id || sampleForm.errors.submission_token" class="li-form__error"><el-icon><Warning /></el-icon>{{ sampleForm.errors.market_id || sampleForm.errors.submission_token }}</div>
        <div class="li-form__actions"><button type="button" class="li-button li-button--secondary" :disabled="sampleForm.processing" @click="sampleOpen = false">Cancel</button><button type="submit" class="li-button li-button--primary" :disabled="sampleForm.processing"><el-icon><Box /></el-icon>{{ sampleForm.processing ? 'Submitting…' : 'Submit sample request' }}</button></div>
      </form>
    </el-dialog>
  </MainLayout>
</template>

<style scoped>
:global(.dp-main:has(.li-page)) {
  padding-top: 24px;
}

.li-page {
  width: 100%;
  margin: 0;
  padding: 0;
  color: var(--dp-on-surface, #121516);
  font-family: var(--dp-font-sans, Inter, system-ui, sans-serif);
  font-size: var(--dp-content-font-size, .8125rem);
}

.li-return,
.li-kicker,
.li-hero__meta,
.li-status,
.li-section-heading,
.li-decision h2,
.li-availability,
.li-terms > div,
.li-button,
.li-form__actions {
  display: flex;
  align-items: center;
}

.li-return {
  gap: 6px;
  color: var(--dp-on-surface-variant, #4b5457);
  font-weight: 600;
  text-decoration: none;
}

.li-return:hover { color: var(--dp-on-surface, #121516); }

.li-hero {
  margin-bottom: 12px;
  padding: 14px 0;
  border-bottom: 1px solid var(--dp-outline-variant, #e5e7eb);
}

.li-kicker { flex-wrap: wrap; gap: 6px; color: var(--dp-on-surface-variant, #4b5457); font-size: 11.5px; font-weight: 600; }
.li-kicker span { display: inline-flex; align-items: center; gap: 4px; }
.li-kicker .el-icon { color: var(--dp-on-surface-variant, #4b5457); font-size: 12px; }
.li-kicker b { color: var(--dp-on-surface, #121516); font-size: inherit; font-weight: 700; }
.li-kicker i { padding: 0 2px; color: var(--dp-outline, #6f7677); font-style: normal; }
.li-hero h1 { margin: 5px 0; color: var(--dp-on-surface, #121516); font-size: 24px; font-weight: 800; line-height: 1.25; letter-spacing: -.015em; }
.li-hero__meta { flex-wrap: wrap; gap: 5px 12px; margin: 0 0 8px; color: var(--dp-on-surface-variant, #4b5457); font-size: 13px; }
.li-hero__meta span + span::before { margin-right: 12px; color: var(--dp-outline, #6f7677); content: '·'; }
.li-status { width: fit-content; gap: 6px; padding: 4px 8px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); font-size: 11px; font-weight: 650; }
.li-status .el-icon { font-size: 13px; }
.li-status--live { border-color: var(--dp-secondary, #7ee787); background: var(--dp-secondary-container, #e5fae7); color: var(--dp-on-secondary-container, #2f6b35); }
.li-status--empty { background: var(--dp-surface-container-low, #f5f6f7); color: var(--dp-on-surface-variant, #4b5457); }

.li-unlinked,
.li-inspection-state,
.li-sample-state,
.li-note {
  display: flex;
  align-items: flex-start;
  gap: 9px;
  padding: 10px 12px;
  border: 1px solid var(--dp-outline-variant, #e5e7eb);
  border-radius: var(--dp-card-radius, 6px);
  background: var(--dp-surface-container-low, #f5f6f7);
  color: var(--dp-on-surface-variant, #4b5457);
  font-size: 13px;
  line-height: 1.45;
}
.li-unlinked { margin: 0 0 12px; }
.li-unlinked > .el-icon,
.li-inspection-state > .el-icon,
.li-sample-state > .el-icon,
.li-note > .el-icon { flex: none; margin-top: 1px; font-size: 15px; }
.li-unlinked strong,
.li-inspection-state strong,
.li-sample-state strong { display: block; color: var(--dp-on-surface, #121516); font-weight: 700; }
.li-unlinked p,
.li-inspection-state p,
.li-sample-state p { margin: 3px 0 0; }

.li-layout { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 12px; align-items: start; }
.li-content { display: grid; min-width: 0; gap: 10px; }
.li-card,
.li-decision { min-width: 0; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); background: var(--dp-surface, #fff); box-shadow: var(--dp-card-shadow, none); }
.li-card { padding: 14px; }
.li-section-heading { justify-content: space-between; gap: 10px; margin-bottom: 11px; }
.li-section-heading > .el-icon { flex: none; padding: 7px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); color: var(--dp-on-surface-variant, #4b5457); font-size: 15px; }
.li-overline { display: block; color: var(--dp-on-surface-variant, #4b5457); font-size: 11.5px; font-weight: 700; letter-spacing: .035em; }
.li-section-heading h2,
.li-decision h2 { gap: 6px; margin: 2px 0 0; color: var(--dp-on-surface, #121516); font-size: 17px; font-weight: 700; line-height: 1.3; }
.li-section-heading h2 { display: block; }
.li-section-heading h2 + .el-icon { color: var(--dp-on-surface-variant, #4b5457); }
.li-description { margin: 0 0 10px; color: var(--dp-on-surface-variant, #4b5457); font-size: 13px; line-height: 1.5; }

.li-facts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); overflow: hidden; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); }
.li-facts > div { display: flex; min-width: 0; min-height: 55px; flex-direction: column; justify-content: center; gap: 4px; padding: 8px 10px; border-right: 1px solid var(--dp-outline-variant, #e5e7eb); border-bottom: 1px solid var(--dp-outline-variant, #e5e7eb); }
.li-facts > div:nth-child(4n) { border-right: 0; }
.li-facts > div:nth-last-child(-n + 4) { border-bottom: 0; }
.li-facts span,
.li-origin-grid span,
.li-terms span { color: var(--dp-on-surface-variant, #4b5457); font-size: 11.5px; }
.li-facts span { display: flex; align-items: center; gap: 5px; }
.li-facts span .el-icon { flex: none; color: var(--dp-on-surface-variant, #4b5457); font-size: 12px; }
.li-facts strong,
.li-origin-grid strong { overflow-wrap: anywhere; color: var(--dp-on-surface, #121516); font-size: var(--dp-content-font-size, .8125rem); font-weight: 600; }

.li-sensory,
.li-batches,
.li-documents,
.li-evidence-list { margin-top: 12px; padding-top: 11px; border-top: 1px solid var(--dp-outline-variant, #e5e7eb); }
.li-sensory h3,
.li-batches h3,
.li-evidence-list h3,
.li-documents h3,
.li-inspection-history h3 { margin: 0 0 8px; color: var(--dp-on-surface, #121516); font-size: 14px; font-weight: 700; }
.li-sensory { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.li-sensory h3 { width: 100%; }
.li-sensory__item { display: flex; align-items: center; gap: 6px; padding: 6px 8px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); background: var(--dp-surface-container-low, #f5f6f7); font-size: 13px; }
.li-sensory__item span { color: var(--dp-on-surface-variant, #4b5457); }
.li-sensory__item strong { color: var(--dp-on-surface, #121516); }
.li-sensory p { width: 100%; margin: 2px 0 0; color: var(--dp-on-surface-variant, #4b5457); font-size: 13px; }
.li-batch { display: grid; grid-template-columns: 1.15fr 1fr 1fr .8fr 1fr; gap: 7px; padding: 8px 0; border-top: 1px solid var(--dp-outline-variant, #e5e7eb); color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; }
.li-batch strong { color: var(--dp-on-surface, #121516); }

.li-origin-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.li-origin-grid > div { display: flex; min-width: 0; flex-direction: column; gap: 4px; padding: 9px 10px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); background: var(--dp-surface, #fff); }
.li-origin-grid span { display: inline-flex; align-items: center; gap: 5px; }
.li-origin-grid span .el-icon,
.li-farm span .el-icon { color: var(--dp-on-surface-variant, #4b5457); font-size: 12px; }
.li-farms { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-top: 10px; }
.li-farms > .li-farm:last-child { grid-column: 1 / -1; }
.li-farm { display: flex; flex-direction: column; gap: 4px; padding: 9px 10px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); color: var(--dp-on-surface-variant, #4b5457); font-size: 13px; }
.li-farm span { display: inline-flex; align-items: center; gap: 5px; }
.li-farm strong { color: var(--dp-on-surface, #121516); font-size: var(--dp-content-font-size, .8125rem); }
.li-note { margin-top: 10px; padding: 8px 10px; }

.li-timeline { position: relative; margin: 0; padding: 0; list-style: none; }
.li-timeline::before { position: absolute; top: 6px; bottom: 7px; left: 10px; width: 1px; background: var(--dp-outline-variant, #e5e7eb); content: ''; }
.li-timeline li { position: relative; display: flex; gap: 10px; padding-bottom: 13px; }
.li-timeline li:last-child { padding-bottom: 0; }
.li-timeline__icon { position: relative; z-index: 1; display: flex; width: 22px; height: 22px; flex: none; align-items: center; justify-content: center; margin-left: -5px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: 50%; background: var(--dp-surface, #fff); color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; }
.li-timeline li > div { flex: 1; min-width: 0; }
.li-timeline__top { display: flex; justify-content: space-between; gap: 10px; }
.li-timeline__top strong { color: var(--dp-on-surface, #121516); font-size: var(--dp-content-font-size, .8125rem); font-weight: 650; }
.li-timeline time,
.li-timeline small { color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; }
.li-timeline time { display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
.li-timeline time .el-icon { font-size: 11px; }
.li-timeline p { margin: 2px 0; color: var(--dp-on-surface-variant, #4b5457); font-size: 13px; }

.li-inspection-state { margin-bottom: 10px; }
.li-evidence { display: flex; justify-content: space-between; gap: 10px; padding: 8px 0; border-top: 1px solid var(--dp-outline-variant, #e5e7eb); }
.li-evidence span { display: flex; flex-direction: column; gap: 2px; }
.li-evidence strong { color: var(--dp-on-surface, #121516); font-size: var(--dp-content-font-size, .8125rem); }
.li-evidence small { color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; }
.li-evidence b { align-self: flex-start; padding: 3px 6px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; font-weight: 600; }
.li-evidence__status--verified,
.li-evidence__status--passed { border-color: var(--dp-secondary, #7ee787) !important; background: var(--dp-secondary-container, #e5fae7); color: var(--dp-on-secondary-container, #2f6b35) !important; }
.li-muted { margin: 6px 0 0; color: var(--dp-on-surface-variant, #4b5457); font-size: 13px; line-height: 1.45; }
.li-document { display: flex; align-items: center; gap: 8px; padding: 8px 0; border-top: 1px solid var(--dp-outline-variant, #e5e7eb); color: var(--dp-on-surface, #121516); font-size: 13px; text-decoration: none; }
.li-document span { flex: 1; }
.li-inspection-history { margin-top: 10px; }
.li-inspection-record { padding: 8px 0; border-top: 1px solid var(--dp-outline-variant, #e5e7eb); }
.li-inspection-record__head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.li-inspection-record__head strong { color: var(--dp-on-surface, #121516); font-size: var(--dp-content-font-size, .8125rem); }
.li-inspection-record__head span { display: inline-flex; align-items: center; gap: 4px; padding: 3px 6px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; font-weight: 650; }
.li-inspection-record__status--passed { border-color: var(--dp-secondary, #7ee787) !important; background: var(--dp-secondary-container, #e5fae7); color: var(--dp-on-secondary-container, #2f6b35) !important; }
.li-inspection-record__status--failed { background: var(--dp-error-container, #feeded); color: var(--dp-on-error-container, #c6413a) !important; }
.li-inspection-record__status--pending { background: var(--dp-surface-container-low, #f5f6f7); }
.li-inspection-record p { margin: 5px 0; color: var(--dp-on-surface-variant, #4b5457); font-size: 13px; white-space: pre-wrap; }
.li-inspection-record small { color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; }

.li-decision { position: sticky; top: 12px; padding: 14px; }
.li-decision__heading { margin-bottom: 11px; }
.li-decision h2 .el-icon { color: var(--dp-on-surface-variant, #4b5457); font-size: 14px; }
.li-price { display: flex; flex-direction: column; gap: 4px; padding: 10px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); background: var(--dp-surface-container-low, #f5f6f7); }
.li-price > span,
.li-availability > span { color: var(--dp-on-surface-variant, #4b5457); font-size: 11.5px; }
.li-price > strong { color: var(--dp-on-surface, #121516); font-size: 19px; font-weight: 750; overflow-wrap: anywhere; }
.li-price small { color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; font-weight: 500; }
.li-availability { justify-content: space-between; gap: 8px; padding: 10px 1px; border-bottom: 1px solid var(--dp-outline-variant, #e5e7eb); }
.li-availability > span { display: inline-flex; align-items: center; gap: 5px; }
.li-availability > span .el-icon,
.li-terms span .el-icon { color: var(--dp-on-surface-variant, #4b5457); font-size: 12px; }
.li-availability strong { color: var(--dp-on-surface, #121516); font-size: var(--dp-content-font-size, .8125rem); }
.li-terms { display: grid; padding: 4px 0 10px; }
.li-terms > div { justify-content: space-between; gap: 9px; padding: 6px 0; }
.li-terms span { display: inline-flex; align-items: center; gap: 5px; }
.li-terms strong { max-width: 58%; color: var(--dp-on-surface, #121516); font-size: 13px; font-weight: 600; text-align: right; overflow-wrap: anywhere; }
.li-button { width: 100%; min-height: 36px; justify-content: center; gap: 7px; padding: 7px 10px; border: 1px solid var(--dp-primary, #000); border-radius: var(--dp-card-radius, 6px); cursor: pointer; font-family: inherit; font-size: 13px; font-weight: 650; text-decoration: none; transition: background .15s ease, color .15s ease; }
.li-button:disabled { cursor: not-allowed; opacity: .5; }
.li-button--primary { background: var(--dp-primary, #000); color: var(--dp-on-primary, #fff); }
.li-button--primary:hover:not(:disabled) { background: var(--dp-primary-container, #262626); }
.li-button--secondary { margin-top: 7px; background: var(--dp-surface, #fff); color: var(--dp-on-surface, #121516); }
.li-button--secondary:hover:not(:disabled) { background: var(--dp-surface-container-low, #f5f6f7); }
.li-return { justify-content: center; width: 100%; margin-top: 10px; font-size: 13px; }
.li-decision__note,
.li-decision__footnote { color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; line-height: 1.45; }
.li-decision__note { padding: 8px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); background: var(--dp-surface-container-low, #f5f6f7); }
.li-decision__footnote { margin: 10px 0 0; padding-top: 9px; border-top: 1px solid var(--dp-outline-variant, #e5e7eb); }

.li-dialog__header { display: flex; align-items: center; gap: 11px; }
.li-dialog__header-icon { display: inline-flex; width: 36px; height: 36px; flex: none; align-items: center; justify-content: center; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); background: var(--dp-surface-container-low, #f5f6f7); color: var(--dp-on-surface, #121516); font-size: 16px; }
.li-dialog__header h2 { margin: 0; color: var(--dp-on-surface, #121516); font-size: 17px; font-weight: 700; line-height: 1.3; }
.li-dialog__header p { margin: 2px 0 0; color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; font-weight: 450; }
.li-enquiry-summary { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 1fr); gap: 10px; align-items: center; margin-bottom: 11px; padding: 10px 11px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); background: var(--dp-surface-container-low, #f5f6f7); }
.li-enquiry-summary__identity { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.li-enquiry-summary__identity strong { overflow: hidden; color: var(--dp-on-surface, #121516); font-size: 13px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.li-enquiry-summary__identity > span { color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; }
.li-enquiry-summary__terms { display: flex; min-width: 0; flex-direction: column; gap: 3px; padding-left: 10px; border-left: 1px solid var(--dp-outline-variant, #e5e7eb); }
.li-enquiry-summary__terms span { display: inline-flex; align-items: center; gap: 4px; color: var(--dp-on-surface-variant, #4b5457); font-size: 10px; }
.li-enquiry-summary__terms strong { color: var(--dp-on-surface, #121516); font-size: 12px; font-weight: 700; overflow-wrap: anywhere; }
.li-dialog__intro { display: flex; align-items: flex-start; gap: 6px; margin: 0 0 12px; color: var(--dp-on-surface-variant, #4b5457); font-size: 12px; line-height: 1.45; }
.li-dialog__intro .el-icon { flex: none; margin-top: 1px; font-size: 14px; }
:global(.li-dialog .el-dialog__body) { max-height: min(68vh, 620px); overflow-y: auto; overscroll-behavior: contain; }
.li-sample-summary { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:10px; padding:10px 11px; border:1px solid var(--dp-outline-variant, #e5e7eb); border-radius:var(--dp-card-radius, 6px); background:var(--dp-surface-container-low, #f5f6f7); }
.li-sample-summary > div { display:grid; min-width:0; gap:2px; }
.li-sample-summary small { color:var(--dp-on-surface-variant, #4b5457); font-size:10px; }
.li-sample-summary strong { overflow:hidden; color:var(--dp-on-surface, #121516); font-size:13px; text-overflow:ellipsis; white-space:nowrap; }
.li-sample-summary span { color:var(--dp-on-surface-variant, #4b5457); font-size:11px; }
.li-sample-summary .li-sample-summary__price { flex:none; color:var(--dp-on-surface, #121516); font-size:12px; font-weight:700; }
.li-form { display: grid; gap: 11px; }
.li-sample-form { gap:10px; }
.li-sample-section { display:grid; gap:9px; padding:11px; border:1px solid var(--dp-outline-variant, #e5e7eb); border-radius:var(--dp-card-radius, 6px); background:var(--dp-surface-container-lowest, #fff); }
.li-sample-section h3 { display:flex; align-items:center; gap:6px; margin:0; padding-bottom:7px; border-bottom:1px solid var(--dp-outline-variant, #e5e7eb); color:var(--dp-on-surface, #121516); font-size:12px; font-weight:700; }
.li-sample-section h3 .el-icon { color:var(--dp-on-surface-variant, #4b5457); font-size:14px; }
.li-form label { display: flex; flex-direction: column; gap: 5px; color: var(--dp-on-surface, #121516); font-size: 13px; font-weight: 650; }
.li-form__label { display: inline-flex; min-height: 16px; align-items: center; gap: 5px; }
.li-form__label > .el-icon { color: var(--dp-on-surface-variant, #4b5457); font-size: 13px; }
.li-form__label small { color: var(--dp-on-surface-variant, #4b5457); font-size: 10px; font-weight: 450; }
.li-form input,
.li-form select,
.li-form textarea { width: 100%; min-width: 0; padding: 8px 10px; border: 1px solid var(--dp-outline-variant, #e5e7eb); border-radius: var(--dp-card-radius, 6px); outline: none; background: var(--dp-surface, #fff); color: var(--dp-on-surface, #121516); font: inherit; font-weight: 450; transition: border-color .15s ease, box-shadow .15s ease; }
.li-form input:focus,
.li-form select:focus,
.li-form textarea:focus { border-color: var(--dp-outline, #6f7677); box-shadow: 0 0 0 2px var(--dp-surface-container-high, #e5e7eb); }
.li-form input[readonly],
.li-form :disabled { background: var(--dp-surface-container-low, #f5f6f7); color: var(--dp-on-surface-variant, #4b5457); }
.li-form small { color: var(--dp-on-surface-variant, #4b5457); font-size: 11px; font-weight: 450; }
.li-form__help { line-height: 1.35; }
.li-form__error-text { color: var(--dp-on-error-container, #c6413a) !important; }
.li-form [aria-invalid="true"] { border-color: var(--dp-on-error-container, #c6413a); }
.li-form__row { display: grid; grid-template-columns: 1.2fr .8fr; gap: 10px; }
.li-form__row--sample { grid-template-columns: 1fr .65fr 1.35fr; }
.li-form__check { display:flex !important; min-height:38px; flex-direction:row !important; align-items:center; gap:8px !important; padding:8px 10px; border:1px solid var(--dp-outline-variant, #e5e7eb); border-radius:var(--dp-card-radius, 6px); background:var(--dp-surface-container-lowest, #fff); color:var(--dp-on-surface, #121516) !important; cursor:pointer; font-size:12px !important; font-weight:500 !important; transition:background .15s ease,border-color .15s ease,box-shadow .15s ease; }
.li-form__check:hover,.li-form__check.is-selected { border-color:var(--dp-primary, #000); background:var(--dp-surface-container-low, #f5f6f7); }
.li-form__check:focus-within { outline:2px solid var(--dp-primary, #000); outline-offset:2px; }
.li-form .li-form__check input[type="checkbox"] { appearance:none; display:grid; width:18px; height:18px; flex:none; place-content:center; margin:0; padding:0; border:1.5px solid var(--dp-outline, #6f7677); border-radius:4px; background:var(--dp-surface-container-lowest, #fff); cursor:pointer; }
.li-form .li-form__check input[type="checkbox"]::before { width:5px; height:9px; border:solid var(--dp-on-primary, #fff); border-width:0 2px 2px 0; content:""; opacity:0; transform:rotate(45deg) scale(.75); transition:opacity .12s ease,transform .12s ease; }
.li-form .li-form__check input[type="checkbox"]:checked { border-color:var(--dp-primary, #000); background:var(--dp-primary, #000); }
.li-form .li-form__check input[type="checkbox"]:checked::before { opacity:1; transform:rotate(45deg) scale(1); }
.li-form .li-form__check input[type="checkbox"]:focus-visible { outline:2px solid var(--dp-primary, #000); outline-offset:2px; }
.li-form__actions { justify-content: flex-end; gap: 8px; margin-top: 3px; }
.li-form__actions .li-button { width: auto; min-width: 110px; }
.li-form__actions .li-button:focus-visible { outline: 2px solid var(--dp-on-surface, #121516); outline-offset: 2px; }
.li-form__error { display: flex; align-items: flex-start; gap: 6px; color: var(--dp-on-error-container, #c6413a); font-size: 13px; }
.li-form__error-list { display:grid; gap:4px; padding:8px 10px; border:1px solid var(--dp-error-container, #f4d6d4); border-radius:var(--dp-card-radius, 6px); background:var(--dp-error-container, #f4d6d4); color:var(--dp-on-error-container, #8c2925); font-size:11px; }
.li-form__error-list p { margin:0; }
.li-form__actions .li-button--secondary { margin-top: 0; }

@media (max-width: 980px) {
  :global(.dp-main:has(.li-page)) { padding-top: 20px; }
  .li-layout { grid-template-columns: minmax(0, 1fr) 270px; gap: 10px; }
  .li-facts { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .li-facts > div:nth-child(4n) { border-right: 1px solid var(--dp-outline-variant, #e5e7eb); }
  .li-facts > div:nth-child(3n) { border-right: 0; }
  .li-facts > div:nth-last-child(-n + 4) { border-bottom: 1px solid var(--dp-outline-variant, #e5e7eb); }
  .li-facts > div:nth-last-child(-n + 3) { border-bottom: 0; }
}

@media (max-width: 720px) {
  :global(.dp-main:has(.li-page)) { padding-top: 16px; }
  .li-layout { display: flex; flex-direction: column; }
  .li-content,
  .li-decision { width: 100%; }
  .li-decision { position: relative; top: auto; order: 0; }
  .li-content { order: 1; }
  .li-card,
  .li-decision { padding: 12px; }
  .li-facts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .li-facts > div:nth-child(3n) { border-right: 1px solid var(--dp-outline-variant, #e5e7eb); }
  .li-facts > div:nth-child(2n) { border-right: 0; }
  .li-facts > div:nth-last-child(-n + 3) { border-bottom: 1px solid var(--dp-outline-variant, #e5e7eb); }
  .li-facts > div:nth-last-child(-n + 2) { border-bottom: 0; }
  .li-origin-grid,
  .li-farms { grid-template-columns: 1fr; }
  .li-timeline__top { align-items: flex-start; flex-direction: column; gap: 2px; }
  .li-batch { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .li-form__row { grid-template-columns: 1fr; }
  .li-form__row--sample { grid-template-columns: 1fr; }
  .li-enquiry-summary { grid-template-columns: 1fr 1fr; gap: 8px; }
  .li-enquiry-summary__identity { grid-column: 1 / -1; }
  .li-enquiry-summary__terms:nth-child(2) { padding-left: 0; border-left: 0; }
}

@media (max-width: 390px) {
  :global(.dp-main:has(.li-page)) { padding-top: 12px; }
}
</style>
