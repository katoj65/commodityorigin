<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Box, CircleCheck, CollectionTag, Connection, DataAnalysis, Document, Location, PriceTag, Shop, Van } from '@element-plus/icons-vue';

const props = defineProps({
  listing: { type: Object, default: null },
});

const destination = ref('');
const freightRate = ref('');
const insuranceRate = ref('');
const inlandHaulage = ref('');
const handlingAndDocuments = ref('');
const estimate = ref(null);
const estimateError = ref('');
const calculating = ref(false);

const inspection = computed(() => props.listing?.inspection ?? {});
const provenance = computed(() => props.listing?.provenance ?? []);
const quantity = computed(() => Number(props.listing?.quantity ?? 0));
const unit = computed(() => String(props.listing?.unit ?? '').trim().toLowerCase());
const isUsdPerKg = computed(() => String(props.listing?.currency ?? '').toUpperCase() === 'USD'
  && ['kg', 'kilogram', 'kilograms'].includes(unit.value));
const weightMt = computed(() => (isUsdPerKg.value ? quantity.value / 1000 : 0));
const cargoValue = computed(() => isUsdPerKg.value
  ? Number(props.listing?.price_per_unit ?? 0) * quantity.value
  : 0);

const physicalMetrics = computed(() => [
  { label: 'Listing quality score', value: inspection.value.quality_score, suffix: '/100' },
  { label: 'Batch cup score', value: inspection.value.batch_cup_score, suffix: '/100' },
  { label: 'Moisture', value: inspection.value.moisture, suffix: '%' },
  { label: 'Screen', value: inspection.value.screen, suffix: '' },
  { label: 'Defects', value: inspection.value.defects_percentage, suffix: '%' },
].filter((metric) => metric.value !== null && metric.value !== undefined && metric.value !== ''));

const sensoryMetrics = computed(() => [
  { label: 'Aroma', value: inspection.value.sensory?.aroma },
  { label: 'Acidity', value: inspection.value.sensory?.acidity },
  { label: 'Body', value: inspection.value.sensory?.body },
  { label: 'Aftertaste', value: inspection.value.sensory?.aftertaste },
].filter((metric) => metric.value !== null && metric.value !== undefined && metric.value !== ''));

const provenanceStageIcons = {
  'Farm collections': Location,
  'Processing batches': CollectionTag,
  'Physical lot': Box,
  'Exchange listing': Shop,
};

function provenanceIcon(stage) {
  return provenanceStageIcons[stage] ?? Document;
}

watch(() => props.listing?.id, () => {
  estimate.value = null;
  estimateError.value = '';
  destination.value = '';
  freightRate.value = '';
  insuranceRate.value = '';
  inlandHaulage.value = '';
  handlingAndDocuments.value = '';
});

watch([destination, freightRate, insuranceRate, inlandHaulage, handlingAndDocuments], () => {
  estimate.value = null;
  estimateError.value = '';
});

function formatUsd(value, digits = 2) {
  return `USD ${Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: digits, maximumFractionDigits: digits })}`;
}

function formatQuantityForCost(quantity, unit) {
  if (quantity === null || quantity === undefined || quantity === '') return '—';
  return `${Number(quantity).toLocaleString(undefined, { maximumFractionDigits: 2 })} ${unit || ''}`.trim();
}

function calculateLandedCost() {
  estimateError.value = '';
  estimate.value = null;

  const rates = [freightRate.value, insuranceRate.value, inlandHaulage.value, handlingAndDocuments.value];
  if (!isUsdPerKg.value || weightMt.value <= 0 || rates.some((rate) => rate === '' || !Number.isFinite(Number(rate)) || Number(rate) < 0)) {
    estimateError.value = 'Use a USD/kg listing and enter non-negative shipment rates to calculate an estimate.';
    return;
  }

  calculating.value = true;
  window.axios.post(route('logistics.freight-cost-calculator.calculate'), {
    weight_mt: weightMt.value,
    cargo_value: cargoValue.value,
    freight_rate: Number(freightRate.value),
    insurance_rate: Number(insuranceRate.value),
    inland_haulage: Number(inlandHaulage.value),
    thc_docs: Number(handlingAndDocuments.value),
  })
    .then(({ data }) => { estimate.value = data; })
    .catch(() => { estimateError.value = 'The estimate could not be calculated. Review the shipment inputs and try again.'; })
    .finally(() => { calculating.value = false; });
}
</script>

<template>
  <section v-if="listing" class="sli-section" aria-labelledby="sli-title">
    <header class="sli-heading">
      <div class="sli-heading__copy">
        <span class="sli-eyebrow">Selected inspection</span>
        <h2 id="sli-title">{{ listing.name || 'Selected coffee lot' }} <span>({{ listing.lot_code || `Listing #${listing.id}` }})</span></h2>
        <p>Recorded origin, physical quality, and an optional landed-cost estimate.</p>
      </div>
      <Link :href="route('inspection.listing', listing.id)" class="sli-link">
        Open full listing <el-icon><ArrowRight /></el-icon>
      </Link>
    </header>

    <section class="sli-provenance" aria-labelledby="sli-provenance-title">
      <header class="sli-provenance__header">
        <div class="sli-provenance__heading-icon"><el-icon><Connection /></el-icon></div>
        <div class="sli-provenance__heading-copy">
          <h3 id="sli-provenance-title">Recorded lot journey</h3>
          <p>Source records linked to this market lot</p>
        </div>
        <span v-if="provenance.length" class="sli-provenance__count">{{ provenance.length }} {{ provenance.length === 1 ? 'record' : 'records' }}</span>
      </header>
      <ol v-if="provenance.length" class="sli-provenance__steps">
        <li v-for="(step, index) in provenance" :key="`${step.stage}-${index}`" class="sli-provenance__step">
          <div class="sli-step-topline">
            <span class="sli-step-icon"><el-icon><component :is="provenanceIcon(step.stage)" /></el-icon></span>
            <span class="sli-step-index">STEP {{ String(index + 1).padStart(2, '0') }}</span>
            <span class="sli-step-status"><el-icon><CircleCheck /></el-icon>Recorded</span>
          </div>
          <span class="sli-step-label">{{ step.stage }}</span>
          <strong class="sli-step-value">{{ step.value }}</strong>
          <span v-if="step.detail" class="sli-step-detail"><el-icon><Document /></el-icon>{{ step.detail }}</span>
          <span v-else class="sli-step-detail sli-step-detail--empty">No additional detail recorded</span>
        </li>
      </ol>
      <p v-else class="sli-muted">No linked lot journey records are available.</p>
      <p class="sli-provenance__note">Only recorded lot, batch, collection, and listing links are shown here.</p>
    </section>

    <div class="sli-columns">
      <section class="sli-quality" aria-labelledby="sli-quality-title">
        <header class="sli-subheading">
          <h3 id="sli-quality-title">Physical quality &amp; cupping</h3>
          <span v-if="listing.is_traceable" class="sli-recorded"><el-icon><Document /></el-icon>Lot linked</span>
        </header>

        <div v-if="physicalMetrics.length" class="sli-metrics">
          <article v-for="metric in physicalMetrics" :key="metric.label" class="sli-metric">
            <span>{{ metric.label }}</span>
            <strong>{{ metric.value }}<small>{{ metric.suffix }}</small></strong>
          </article>
        </div>
        <p v-else class="sli-empty">No physical inspection measurements are recorded for this listing.</p>

        <section class="sli-sensory">
          <h4>Sensory profile</h4>
          <div v-if="sensoryMetrics.length" class="sli-sensory__scores">
            <div v-for="metric in sensoryMetrics" :key="metric.label">
              <span>{{ metric.label }}</span><strong>{{ metric.value }}</strong>
            </div>
          </div>
          <p v-else class="sli-muted">No sensory scores are recorded for this lot.</p>
          <p v-if="inspection.sensory?.fragrance_notes" class="sli-notes"><strong>Fragrance:</strong> {{ inspection.sensory.fragrance_notes }}</p>
          <p v-if="inspection.sensory?.flavor_notes" class="sli-notes"><strong>Flavor notes:</strong> {{ inspection.sensory.flavor_notes }}</p>
        </section>
      </section>

      <section class="sli-cost" aria-labelledby="sli-cost-title">
        <header class="sli-subheading sli-subheading--cost">
          <div><h3 id="sli-cost-title">Landed cost simulator</h3><p>Enter shipment rates to calculate an estimate.</p></div>
          <el-icon class="sli-cost__icon"><DataAnalysis /></el-icon>
        </header>

        <div class="sli-cost__basis">
          <span>Listing basis</span>
          <strong>{{ isUsdPerKg ? `${formatUsd(Number(listing.price_per_unit))} / kg` : `${listing.currency || '—'} ${listing.price_per_unit ?? '—'} / ${listing.unit || 'unit'}` }}</strong>
          <small>{{ formatQuantityForCost(listing.quantity, listing.unit) }} available</small>
        </div>

        <div class="sli-cost__inputs">
          <label class="sli-field sli-field--destination"><span>Destination</span><el-input v-model="destination" placeholder="Enter destination" /></label>
          <label class="sli-field"><span>Ocean freight (USD/kg)</span><el-input v-model="freightRate" type="number" min="0" step="0.001" placeholder="Enter rate" /></label>
          <label class="sli-field"><span>Insurance (%)</span><el-input v-model="insuranceRate" type="number" min="0" step="0.01" placeholder="Enter rate" /></label>
          <label class="sli-field"><span>Inland haulage (USD)</span><el-input v-model="inlandHaulage" type="number" min="0" step="1" placeholder="Enter cost" /></label>
          <label class="sli-field"><span>Handling &amp; documents (USD)</span><el-input v-model="handlingAndDocuments" type="number" min="0" step="1" placeholder="Enter cost" /></label>
        </div>

        <p v-if="!isUsdPerKg" class="sli-muted">The existing calculator supports listings priced in USD per kg. This listing's currency or unit needs conversion before estimating.</p>
        <p v-if="estimateError" class="sli-error" role="alert">{{ estimateError }}</p>
        <button type="button" class="sli-calculate" :disabled="calculating || !isUsdPerKg || weightMt <= 0" @click="calculateLandedCost">
          {{ calculating ? 'Calculating…' : 'Calculate landed cost' }}
        </button>

        <div v-if="estimate" class="sli-result" aria-live="polite">
          <div><span>Inland haulage</span><strong>{{ formatUsd(inlandHaulage) }}</strong></div>
          <div><span>Ocean freight</span><strong>{{ formatUsd(estimate.ocean_freight) }}</strong></div>
          <div><span>Marine insurance</span><strong>{{ formatUsd(estimate.insurance) }}</strong></div>
          <div><span>Handling &amp; documents</span><strong>{{ formatUsd(handlingAndDocuments) }}</strong></div>
          <div class="sli-result__total"><span>Estimated landed cost · {{ destination || 'Destination not specified' }}</span><strong>{{ formatUsd(estimate.landed_cost) }}</strong></div>
          <div class="sli-result__per-unit"><span>Estimated CIF</span><strong>{{ formatUsd(estimate.landed_cost / estimate.weight_kg, 4) }} / kg</strong></div>
        </div>
        <p v-else class="sli-cost__disclaimer">Estimate only. Rates are supplied by you and are not saved as a quote or trade term.</p>
      </section>
    </div>
  </section>
</template>

<style scoped>
.sli-section { display: grid; gap: 16px; margin-top: 16px; padding-top: 18px; border-top: 1px solid var(--card-border); }
.sli-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 18px; }
.sli-heading h2 { margin: 4px 0; color: var(--dp-on-surface); font-size: 1.1rem; line-height: 1.3; }
.sli-heading h2 span { color: var(--dp-on-surface-variant); font-size: .9rem; font-weight: 600; }
.sli-heading p,.sli-cost__disclaimer,.sli-provenance__note { margin: 0; color: var(--dp-on-surface-variant); font-size: .7rem; }
.sli-eyebrow { color: var(--dp-primary); font-size: .625rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
.sli-link { display: inline-flex; flex: 0 0 auto; align-items: center; gap: 6px; padding: 8px 10px; border: 1px solid var(--card-border); border-radius: var(--radius-control); color: var(--dp-on-surface); font-size: .7rem; font-weight: 700; text-decoration: none; }
.sli-link:hover { background: var(--dp-surface-container-low); }
.sli-provenance,.sli-quality,.sli-cost { min-width: 0; padding: 14px; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-low); }
.sli-provenance { background: linear-gradient(145deg, var(--dp-surface-container-lowest), var(--dp-surface-container-low)); }
.sli-provenance__header { display: flex; align-items: center; gap: 10px; }
.sli-provenance__heading-icon { display: inline-flex; width: 34px; height: 34px; flex: 0 0 auto; align-items: center; justify-content: center; border: 1px solid var(--card-border); border-radius: 9px; background: var(--dp-surface-container-lowest); color: var(--dp-primary); font-size: 16px; }
.sli-provenance__heading-copy { min-width: 0; }
.sli-provenance__heading-copy h3,.sli-subheading h3 { margin: 0; color: var(--dp-on-surface); font-size: .8125rem; font-weight: 800; }
.sli-provenance__heading-copy p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .65rem; }
.sli-provenance__count { margin-left: auto; padding: 4px 8px; border: 1px solid var(--card-border); border-radius: 999px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface-variant); font-size: .6rem; font-weight: 700; white-space: nowrap; }
.sli-provenance__steps { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 11px; margin: 14px 0 9px; padding: 0; list-style: none; }
.sli-provenance__step { position: relative; display: flex; min-width: 0; min-height: 142px; flex-direction: column; gap: 8px; padding: 12px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--dp-surface-container-lowest); box-shadow: 0 1px 2px rgb(20 32 26 / 4%); transition: border-color .15s ease, transform .15s ease, box-shadow .15s ease; }
.sli-provenance__step:hover { transform: translateY(-2px); border-color: color-mix(in srgb, var(--dp-primary) 38%, var(--card-border)); box-shadow: 0 5px 14px rgb(20 32 26 / 7%); }
.sli-step-topline { display: flex; align-items: center; gap: 7px; min-width: 0; }
.sli-step-icon { display: inline-flex; width: 28px; height: 28px; flex: 0 0 auto; align-items: center; justify-content: center; border-radius: 8px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 14px; }
.sli-step-index { color: var(--dp-on-surface-variant); font-size: .55rem; font-weight: 800; letter-spacing: .035em; white-space: nowrap; }
.sli-step-status { display: inline-flex; align-items: center; gap: 3px; margin-left: auto; color: var(--dp-primary); font-size: .53rem; font-weight: 700; white-space: nowrap; }
.sli-step-status :deep(.el-icon) { font-size: 11px; }
.sli-step-label { color: var(--dp-on-surface-variant); font-size: .58rem; font-weight: 750; letter-spacing: .035em; line-height: 1.3; text-transform: uppercase; }
.sli-step-value { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: .8rem; font-weight: 750; line-height: 1.3; }
.sli-step-detail { display: flex; align-items: flex-start; gap: 5px; margin-top: auto; color: var(--dp-on-surface-variant); font-size: .625rem; line-height: 1.4; overflow-wrap: anywhere; }
.sli-step-detail :deep(.el-icon) { flex: 0 0 auto; margin-top: 1px; color: var(--dp-primary); font-size: 12px; }
.sli-step-detail--empty { opacity: .7; }
.sli-muted { color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.45; }
.sli-provenance__note { margin: 0; color: var(--dp-on-surface-variant); font-size: .625rem; }
.sli-columns { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: start; gap: 14px; }
.sli-subheading { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
.sli-recorded { display: inline-flex; align-items: center; gap: 5px; color: var(--dp-primary); font-size: .625rem; font-weight: 700; }
.sli-metrics { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
.sli-metric { display: grid; align-content: start; gap: 8px; min-height: 76px; padding: 10px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.sli-metric span,.sli-cost__basis span { color: var(--dp-on-surface-variant); font-size: .625rem; }
.sli-metric strong { color: var(--dp-on-surface); font-size: 1rem; font-variant-numeric: tabular-nums; }
.sli-metric small { margin-left: 3px; color: var(--dp-on-surface-variant); font-size: .625rem; font-weight: 500; }
.sli-sensory { margin-top: 12px; padding: 12px; border-radius: 8px; background: var(--dp-surface-container-lowest); }
.sli-sensory h4 { margin: 0 0 8px; font-size: .75rem; }
.sli-sensory__scores { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px 10px; }
.sli-sensory__scores div { display: flex; justify-content: space-between; gap: 8px; padding: 6px 0; border-bottom: 1px solid var(--card-border); font-size: .6875rem; }
.sli-sensory__scores strong { font-variant-numeric: tabular-nums; }
.sli-notes { margin: 8px 0 0; color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.45; }
.sli-empty { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.sli-subheading--cost { align-items: flex-start; }
.sli-subheading--cost p { margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: .6875rem; }
.sli-cost__icon { color: var(--dp-primary); font-size: 18px; }
.sli-cost__basis { display: grid; grid-template-columns: 1fr auto; gap: 3px 10px; padding: 10px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.sli-cost__basis strong { color: var(--dp-on-surface); font-size: .8125rem; font-variant-numeric: tabular-nums; text-align: right; }
.sli-cost__basis small { grid-column: 1 / -1; color: var(--dp-on-surface-variant); font-size: .625rem; }
.sli-cost__inputs { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-top: 10px; }
.sli-field { display: grid; gap: 4px; min-width: 0; }
.sli-field--destination { grid-column: 1 / -1; }
.sli-field > span { color: var(--dp-on-surface-variant); font-size: .625rem; font-weight: 650; }
.sli-field :deep(.el-input__wrapper) { min-height: 32px; box-shadow: 0 0 0 1px var(--card-border) inset; }
.sli-calculate { width: 100%; min-height: 35px; margin-top: 10px; border: 1px solid #000; border-radius: var(--radius-control); background: #000; color: #fff; font-size: .7rem; font-weight: 750; cursor: pointer; }
.sli-calculate:disabled { cursor: not-allowed; opacity: .45; }
.sli-error { margin: 8px 0 0; color: var(--dp-error, #b42318); font-size: .6875rem; }
.sli-cost__disclaimer { margin-top: 8px; font-size: .625rem; }
.sli-result { display: grid; gap: 6px; margin-top: 12px; padding: 11px; border-radius: 8px; background: var(--dp-surface-container-lowest); }
.sli-result > div { display: flex; justify-content: space-between; gap: 10px; font-size: .6875rem; }
.sli-result > div span { color: var(--dp-on-surface-variant); }
.sli-result > div strong { color: var(--dp-on-surface); font-variant-numeric: tabular-nums; text-align: right; }
.sli-result__total { margin-top: 4px; padding-top: 8px; border-top: 1px solid var(--card-border); }
.sli-result__total strong { color: var(--dp-primary) !important; }
.sli-result__per-unit { font-size: .75rem !important; font-weight: 750; }
@media (max-width: 900px) { .sli-columns { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 700px) { .sli-heading { align-items: flex-start; flex-direction: column; } .sli-provenance__steps { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 420px) { .sli-provenance__steps,.sli-metrics,.sli-cost__inputs { grid-template-columns: minmax(0, 1fr); } .sli-field--destination { grid-column: auto; } .sli-sensory__scores { grid-template-columns: minmax(0, 1fr); } }
</style>
