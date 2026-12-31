<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { Close, Loading } from '@element-plus/icons-vue';
import SubmitButton from '@/Components/Button/SubmitButton.vue';

/* ── Independent, reusable "Request Freight Quote" modal. Fields map
   1:1 onto LogisticsQuoteRequest's columns (see the migration + model +
   LogisticsQuoteRequestService). Origin Region and Export/Destination
   Port selects are populated from real database metadata the parent
   page already receives (CoffeeGrowingRegion + ShippingPort, via the
   originRegions/ports props LogisticsController passes to
   Logistics/Index.vue) — not invented option lists. Packaging format
   and transport mode are fixed business-domain choices, not DB rows. */
const props = defineProps({
    modelValue: { type: Boolean, default: false },
    originRegions: { type: Array, default: () => [] },
    ports: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue', 'saved']);

const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const contentReady = ref(false);

const packagingFormats = [
    'GrainPro Hermetic Bags (60kg)',
    'Standard Jute Sacks (60kg)',
    'Dry Bulk Liner Container (21.6 MT)',
    'Air Freight Thermo-Insulated Box',
];

const transportModes = [
    { value: 'ocean', label: 'Ocean Freight (FCL / LCL)' },
    { value: 'road', label: 'Road Haulage' },
    { value: 'rail', label: 'Rail Intermodal' },
    { value: 'air', label: 'Air Cargo' },
];

const form = useForm({
    origin_region_id: '',
    origin_detail: '',
    export_port_id: '',
    destination_port_id: '',
    cargo_description: '',
    net_weight_kg: '',
    packaging_format: '',
    transport_mode: '',
    target_ship_date: '',
    notes: '',
});

function onDialogOpened() {
    form.reset();
    form.clearErrors();
    contentReady.value = true;
}

function submit() {
    form.clearErrors();

    if (!form.origin_region_id) form.setError('origin_region_id', 'Select an origin region.');
    if (!form.origin_detail) form.setError('origin_detail', 'Enter the origin mill, estate, or station.');
    if (!form.export_port_id) form.setError('export_port_id', 'Select an export gateway port.');
    if (!form.destination_port_id) form.setError('destination_port_id', 'Select a destination port.');
    if (!form.cargo_description) form.setError('cargo_description', 'Describe the coffee cargo.');

    const weight = form.net_weight_kg === '' ? null : Number(form.net_weight_kg);
    if (weight === null) {
        form.setError('net_weight_kg', 'Enter a net weight.');
    } else if (Number.isNaN(weight) || weight <= 0) {
        form.setError('net_weight_kg', 'Enter a valid weight above 0.');
    }

    if (!form.packaging_format) form.setError('packaging_format', 'Select a packaging format.');
    if (!form.transport_mode) form.setError('transport_mode', 'Select a transport mode.');
    if (!form.target_ship_date) form.setError('target_ship_date', 'Select a target ship date.');

    if (form.export_port_id && form.destination_port_id && form.export_port_id === form.destination_port_id) {
        form.setError('destination_port_id', 'Destination must differ from the export gateway.');
    }

    if (Object.keys(form.errors).length) return;

    form.post(route('logistics.quote-requests.store'), {
        preserveScroll: true,
        onSuccess: () => {
            ElNotification({ title: 'Quote request submitted', message: 'Your freight quote request was sent.', type: 'success' });
            emit('saved');
            dialogVisible.value = false;
        },
    });
}
</script>

<template>
    <el-dialog
        v-model="dialogVisible"
        width="min(640px, calc(100vw - 2rem))"
        align-center
        :close-on-click-modal="false"
        :show-close="false"
        class="rqm-modal"
        @opened="onDialogOpened"
    >
        <template #header>
            <div class="rqm-head">
                <div class="rqm-head__text">
                    <div class="rqm-eyebrow">Logistics Desk</div>
                    <div class="rqm-title">Request Freight Quote</div>
                </div>
                <button type="button" class="rqm-close" aria-label="Close" @click="dialogVisible = false">
                    <el-icon :size="14"><Close /></el-icon>
                </button>
            </div>
        </template>

        <div class="rqm-body">
            <div v-if="!contentReady" class="rqm-loading">
                <el-icon class="is-loading" :size="22"><Loading /></el-icon>
                <span>Preparing form…</span>
            </div>
            <div v-else class="rqm-grid">
                <label class="rqm-field" :class="{ 'rqm-field--error': form.errors.origin_region_id }">
                    <span class="rqm-label">Origin Coffee Region</span>
                    <el-select v-model="form.origin_region_id" size="small" placeholder="Select region" class="!w-full" clearable :class="{ 'rqm-input--error': form.errors.origin_region_id }">
                        <el-option v-for="o in originRegions" :key="o.id" :label="o.label" :value="o.id" />
                    </el-select>
                    <span v-if="form.errors.origin_region_id" class="rqm-field__error">{{ form.errors.origin_region_id }}</span>
                </label>

                <label class="rqm-field" :class="{ 'rqm-field--error': form.errors.origin_detail }">
                    <span class="rqm-label">Origin Detail (mill, estate, station)</span>
                    <el-input v-model="form.origin_detail" size="small" placeholder="e.g. Masaka Union Dry Mill" :class="{ 'rqm-input--error': form.errors.origin_detail }" />
                    <span v-if="form.errors.origin_detail" class="rqm-field__error">{{ form.errors.origin_detail }}</span>
                </label>

                <label class="rqm-field" :class="{ 'rqm-field--error': form.errors.export_port_id }">
                    <span class="rqm-label">Export Gateway Port</span>
                    <el-select v-model="form.export_port_id" size="small" placeholder="Select port" class="!w-full" clearable :class="{ 'rqm-input--error': form.errors.export_port_id }">
                        <el-option v-for="p in ports" :key="p.id" :label="`${p.name} (${p.country})`" :value="p.id" />
                    </el-select>
                    <span v-if="form.errors.export_port_id" class="rqm-field__error">{{ form.errors.export_port_id }}</span>
                </label>

                <label class="rqm-field" :class="{ 'rqm-field--error': form.errors.destination_port_id }">
                    <span class="rqm-label">Destination Port</span>
                    <el-select v-model="form.destination_port_id" size="small" placeholder="Select port" class="!w-full" clearable :class="{ 'rqm-input--error': form.errors.destination_port_id }">
                        <el-option v-for="p in ports" :key="p.id" :label="`${p.name} (${p.country})`" :value="p.id" />
                    </el-select>
                    <span v-if="form.errors.destination_port_id" class="rqm-field__error">{{ form.errors.destination_port_id }}</span>
                </label>

                <label class="rqm-field rqm-field--span2" :class="{ 'rqm-field--error': form.errors.cargo_description }">
                    <span class="rqm-label">Coffee Cargo Description</span>
                    <el-input v-model="form.cargo_description" size="small" placeholder="e.g. 20 MT Robusta Screen 18" :class="{ 'rqm-input--error': form.errors.cargo_description }" />
                    <span v-if="form.errors.cargo_description" class="rqm-field__error">{{ form.errors.cargo_description }}</span>
                </label>

                <label class="rqm-field" :class="{ 'rqm-field--error': form.errors.net_weight_kg }">
                    <span class="rqm-label">Net Weight (kg)</span>
                    <el-input v-model="form.net_weight_kg" size="small" type="number" min="1" step="1" placeholder="e.g. 20000" :class="{ 'rqm-input--error': form.errors.net_weight_kg }" />
                    <span v-if="form.errors.net_weight_kg" class="rqm-field__error">{{ form.errors.net_weight_kg }}</span>
                </label>

                <label class="rqm-field" :class="{ 'rqm-field--error': form.errors.packaging_format }">
                    <span class="rqm-label">Packaging Format</span>
                    <el-select v-model="form.packaging_format" size="small" placeholder="Select packaging" class="!w-full" clearable :class="{ 'rqm-input--error': form.errors.packaging_format }">
                        <el-option v-for="f in packagingFormats" :key="f" :label="f" :value="f" />
                    </el-select>
                    <span v-if="form.errors.packaging_format" class="rqm-field__error">{{ form.errors.packaging_format }}</span>
                </label>

                <label class="rqm-field" :class="{ 'rqm-field--error': form.errors.transport_mode }">
                    <span class="rqm-label">Transport Mode</span>
                    <el-select v-model="form.transport_mode" size="small" placeholder="Select mode" class="!w-full" :class="{ 'rqm-input--error': form.errors.transport_mode }">
                        <el-option v-for="m in transportModes" :key="m.value" :label="m.label" :value="m.value" />
                    </el-select>
                    <span v-if="form.errors.transport_mode" class="rqm-field__error">{{ form.errors.transport_mode }}</span>
                </label>

                <label class="rqm-field" :class="{ 'rqm-field--error': form.errors.target_ship_date }">
                    <span class="rqm-label">Target Ship Date</span>
                    <el-date-picker v-model="form.target_ship_date" size="small" type="date" value-format="YYYY-MM-DD" placeholder="Select date" class="!w-full" :class="{ 'rqm-input--error': form.errors.target_ship_date }" />
                    <span v-if="form.errors.target_ship_date" class="rqm-field__error">{{ form.errors.target_ship_date }}</span>
                </label>

                <label class="rqm-field rqm-field--span2" :class="{ 'rqm-field--error': form.errors.notes }">
                    <span class="rqm-label">Notes for the Logistics Desk</span>
                    <el-input v-model="form.notes" type="textarea" :rows="3" placeholder="Any constraints, preferred carriers, or certification requirements..." :class="{ 'rqm-input--error': form.errors.notes }" />
                    <span v-if="form.errors.notes" class="rqm-field__error">{{ form.errors.notes }}</span>
                </label>
            </div>
        </div>

        <template #footer>
            <div class="rqm-footer">
                <SubmitButton native-type="button" :loading="form.processing" :full-width="false" class="min-w-[170px]" @click="submit">
                    {{ form.processing ? 'Submitting…' : 'Submit Quote Request' }}
                </SubmitButton>
            </div>
        </template>
    </el-dialog>
</template>

<style scoped>
.rqm-modal { border-radius: 16px; }
.rqm-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.rqm-head__text { flex: 1; min-width: 0; }
.rqm-eyebrow { font-size: 0.625rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--dp-on-surface-variant, #6b7280); margin-bottom: 2px; }
.rqm-title { font-size: 1.0625rem; font-weight: 800; color: var(--dp-on-surface, #111827); letter-spacing: -0.01em; }
.rqm-close { width: 28px; height: 28px; border-radius: 8px; border: none; background: var(--dp-surface-container-high, #f3f4f6); color: var(--dp-on-surface-variant, #6b7280); display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; }
.rqm-close:hover { background: var(--dp-surface-container-highest, #e5e7eb); color: var(--dp-on-surface, #111827); }

.rqm-body { padding: 8px 4px 0; }
.rqm-loading { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; padding: 48px 20px; color: #6b7280; font-size: 13px; font-weight: 600; }
.rqm-loading .is-loading { animation: rqm-spin 1s linear infinite; color: #111827; }
@keyframes rqm-spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
.rqm-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px 16px; }
.rqm-field { display: flex; flex-direction: column; gap: 5px; }
.rqm-field--span2 { grid-column: span 2; }
.rqm-label { font-size: 12px; font-weight: 700; color: var(--dp-on-surface, #111827); }
.rqm-field__error { font-size: 12px; font-weight: 500; color: var(--dp-error, #F85149); line-height: 1.4; }
.rqm-input--error :deep(.el-input__wrapper),
.rqm-input--error :deep(.el-select__wrapper) { box-shadow: 0 0 0 1.5px var(--dp-error, #F85149) inset !important; }
.rqm-footer { display: flex; justify-content: flex-end; padding-top: 4px; }

@media (max-width: 560px) {
    .rqm-grid { grid-template-columns: 1fr; }
    .rqm-field--span2 { grid-column: span 1; }
}
</style>
