<script setup>
import { computed, ref } from 'vue';
import { Close, DataAnalysis } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import SubmitButton from '@/Components/Button/SubmitButton.vue';

/* ── Independent, reusable Freight Cost Calculator — an Element Plus
   drawer that slides in from the right. The form connects to the
   App\Helpers\FreightCostCalculator PHP helper (via the
   logistics.freight-cost-calculator.calculate route) only when the
   Calculate button is pressed — nothing recomputes as you type. The
   calculation itself runs server-side; nothing it computes is persisted
   to the database, and the result is rendered straight into this
   component. Self-contained: owns its own form/result state so it can
   be dropped onto any page via a single v-model. */
const props = defineProps({
    modelValue: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const drawerVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const calcWeight = ref(20);
const calcCargoValue = ref(76000);
const calcFreightRate = ref(0.0825);
const calcInsuranceRate = ref(0.3);
const calcInlandHaulage = ref(1420);
const calcThcDocs = ref(540);

const result = ref(null);
const calculating = ref(false);

function calculate() {
    calculating.value = true;

    window.axios.post(route('logistics.freight-cost-calculator.calculate'), {
        weight_mt: calcWeight.value,
        cargo_value: calcCargoValue.value,
        freight_rate: calcFreightRate.value,
        insurance_rate: calcInsuranceRate.value,
        inland_haulage: calcInlandHaulage.value,
        thc_docs: calcThcDocs.value,
    })
        .then(({ data }) => {
            result.value = data;
        })
        .catch(() => {
            ElMessage.error('Could not calculate freight cost. Check your inputs and try again.');
        })
        .finally(() => {
            calculating.value = false;
        });
}

const fmtUsd = (n) => `$${Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
const fmtUsd4 = (n) => `$${Number(n || 0).toFixed(4)}`;
</script>

<template>
    <el-drawer v-model="drawerVisible" direction="rtl" size="min(420px, 100vw)" :with-header="false" class="fcc-drawer">
        <div class="fcc-head">
            <div class="fcc-head__text">
                <div class="fcc-eyebrow">Logistics Desk</div>
                <div class="fcc-title">Freight Cost Calculator</div>
            </div>
            <button type="button" class="fcc-close" aria-label="Close" @click="drawerVisible = false">
                <el-icon :size="14"><Close /></el-icon>
            </button>
        </div>
        <p class="fcc-subtitle">Estimate landed cost per shipment from net weight, freight rate, and insurance basis.</p>

        <div class="fcc-body">
            <div class="fcc-inputs">
                <label class="fcc-field">
                    <span class="fcc-label">Net Weight (MT)</span>
                    <el-input v-model.number="calcWeight" size="small" type="number" :min="0" :step="0.5" />
                </label>
                <label class="fcc-field">
                    <span class="fcc-label">Cargo Value, FOB (USD)</span>
                    <el-input v-model.number="calcCargoValue" size="small" type="number" :min="0" :step="100" />
                </label>
                <label class="fcc-field">
                    <span class="fcc-label">Ocean Freight Rate (USD / kg)</span>
                    <el-input v-model.number="calcFreightRate" size="small" type="number" :min="0" :step="0.001" />
                </label>
                <label class="fcc-field">
                    <span class="fcc-label">Insurance Rate (%)</span>
                    <el-input v-model.number="calcInsuranceRate" size="small" type="number" :min="0" :step="0.05" />
                </label>
                <label class="fcc-field">
                    <span class="fcc-label">Inland Haulage (USD)</span>
                    <el-input v-model.number="calcInlandHaulage" size="small" type="number" :min="0" :step="10" />
                </label>
                <label class="fcc-field">
                    <span class="fcc-label">THC & Customs Docs (USD)</span>
                    <el-input v-model.number="calcThcDocs" size="small" type="number" :min="0" :step="10" />
                </label>
            </div>

            <SubmitButton native-type="button" :full-width="true" :loading="calculating" @click="calculate">
                <span v-if="!calculating" class="bi bi-calculator"></span>
                <span>{{ calculating ? 'Calculating…' : 'Calculate' }}</span>
            </SubmitButton>

            <div v-if="result" class="fcc-cost-box">
                <div class="fcc-cost-row"><span class="fcc-muted">Inland Haulage:</span><span>{{ fmtUsd(calcInlandHaulage) }}</span></div>
                <div class="fcc-cost-row"><span class="fcc-muted">Ocean Freight:</span><span>{{ fmtUsd(result.ocean_freight) }}</span></div>
                <div class="fcc-cost-row"><span class="fcc-muted">Terminal Handling & Customs Docs:</span><span>{{ fmtUsd(calcThcDocs) }}</span></div>
                <div class="fcc-cost-row"><span class="fcc-muted">Marine Insurance:</span><span>{{ fmtUsd(result.insurance) }}</span></div>
                <div class="fcc-cost-row fcc-cost-row--total">
                    <span class="fcc-strong">Total Freight & Insurance:</span>
                    <span class="fcc-tone-text fcc-mono fcc-strong">{{ fmtUsd(result.total_freight) }}</span>
                </div>
                <div class="fcc-cost-foot fcc-mono fcc-muted">{{ fmtUsd4(result.per_kg) }} per kg net green coffee</div>
                <div class="fcc-landed">
                    <span class="fcc-eyebrow-xs">Estimated Landed Cost (CIF)</span>
                    <div class="fcc-landed__value fcc-mono">{{ fmtUsd(result.landed_cost) }}</div>
                </div>
            </div>
            <div v-else class="fcc-empty">
                <el-icon :size="20"><DataAnalysis /></el-icon>
                <span>Enter the shipment details above and press Calculate to see the freight cost breakdown.</span>
            </div>
        </div>
    </el-drawer>
</template>

<style scoped>
/* Overrides design-system.css's global `.el-drawer { border-radius:
   var(--radius-card) }` — this drawer is edge-anchored and should sit
   flush against the viewport edge, not rounded. */
.fcc-drawer { border-radius: 0 !important; }
.fcc-drawer :deep(.el-drawer__body) { padding: 20px; }
.fcc-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.fcc-head__text { flex: 1; min-width: 0; }
.fcc-eyebrow { font-size: 0.625rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--dp-on-surface-variant, #6b7280); margin-bottom: 2px; }
.fcc-title { font-size: 1.0625rem; font-weight: 800; color: var(--dp-on-surface, #111827); letter-spacing: -0.01em; }
.fcc-close { width: 28px; height: 28px; border-radius: 8px; border: none; background: var(--dp-surface-container-high, #f3f4f6); color: var(--dp-on-surface-variant, #6b7280); display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; }
.fcc-close:hover { background: var(--dp-surface-container-highest, #e5e7eb); color: var(--dp-on-surface, #111827); }
.fcc-subtitle { font-size: 11.5px; color: var(--dp-on-surface-variant, #6b7280); line-height: 1.5; margin: 10px 0 0; }

.fcc-body { display: flex; flex-direction: column; gap: 20px; margin-top: 20px; font-family: var(--dp-font-sans); }
.fcc-inputs { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.fcc-field { display: flex; flex-direction: column; gap: 5px; }
.fcc-label { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant, #6b7280); }

.fcc-mono { font-family: var(--dp-font-mono); }
.fcc-muted { color: var(--dp-on-surface-variant, #6b7280); }
.fcc-strong { font-weight: 700; color: var(--dp-on-surface, #111827); }
.fcc-tone-text { color: var(--dp-primary, #1b6b51); }
.fcc-eyebrow-xs { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-on-surface-variant, #6b7280); margin-bottom: 4px; }

.fcc-cost-box { background: var(--dp-surface-container-low, #f2f4f6); border-radius: 10px; padding: 16px; }
.fcc-cost-row { display: flex; align-items: center; justify-content: space-between; font-size: 11.5px; color: var(--dp-on-surface-variant, #6b7280); padding: 4px 0; }
.fcc-cost-row--total { border-top: 1px solid var(--dp-outline-variant, #bec9c2); margin-top: 6px; padding-top: 10px; font-size: 13px; color: var(--dp-on-surface, #111827); }
.fcc-cost-foot { text-align: right; font-size: 10px; margin-top: 4px; }
.fcc-landed { margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--dp-outline-variant, #bec9c2); }
.fcc-landed__value { font-size: 1.25rem; font-weight: 800; color: var(--dp-on-surface, #111827); margin-top: 2px; }

.fcc-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; padding: 32px 20px; text-align: center; color: var(--dp-on-surface-variant, #6b7280); font-size: 12px; line-height: 1.5; background: var(--dp-surface-container-low, #f2f4f6); border-radius: 10px; }

@media (max-width: 480px) {
    .fcc-inputs { grid-template-columns: 1fr; }
}
</style>
