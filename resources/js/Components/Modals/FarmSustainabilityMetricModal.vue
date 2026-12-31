<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { Close, CircleCheckFilled } from '@element-plus/icons-vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    farmId: { type: [Number, String], required: true },
    categories: { type: Array, required: true },
    category: { type: String, default: '' },
    metric: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue']);
const visible = computed({ get: () => props.modelValue, set: (value) => emit('update:modelValue', value) });

function initialForm() {
    return {
        category: props.metric?.category ?? props.category ?? '',
        metric_name: props.metric?.metric_name ?? '',
        description: props.metric?.description ?? '',
        measured_value: props.metric?.measured_value ?? '',
        unit: props.metric?.unit ?? '',
        observation_date: props.metric?.observation_date ?? '',
        assessment_method: props.metric?.assessment_method ?? '',
        data_source: props.metric?.data_source ?? '',
        notes: props.metric?.notes ?? '',
    };
}

const form = useForm(initialForm());
const categoryGuidance = {
    water_conservation: {
        label: 'Water Conservation',
        namePlaceholder: 'e.g. Rainwater harvested, irrigation efficiency, water recycled',
        descriptionPlaceholder: 'Describe the water conservation practice, measurement, or result',
        valueLabel: 'Water Measurement',
        valuePlaceholder: 'Enter a volume, efficiency, or other value',
        unitPlaceholder: 'e.g. litres, m³, %',
        methodPlaceholder: 'e.g. Meter readings, water audit',
        sourcePlaceholder: 'e.g. Farm water log, field assessment',
    },
    carbon_sequestration: {
        label: 'Carbon Sequestration',
        namePlaceholder: 'e.g. Carbon stored, tree cover, agroforestry',
        descriptionPlaceholder: 'Describe the carbon or vegetation assessment and its result',
        valueLabel: 'Carbon Measurement',
        valuePlaceholder: 'Enter the carbon or coverage value',
        unitPlaceholder: 'e.g. tCO₂e/ha, tonnes, %',
        methodPlaceholder: 'e.g. Biomass estimate, tree inventory',
        sourcePlaceholder: 'e.g. Carbon assessment, field inventory',
    },
    soil_health: {
        label: 'Soil Health',
        namePlaceholder: 'e.g. Soil organic matter, erosion control, soil restoration',
        descriptionPlaceholder: 'Describe the soil condition, practice, measurement, or result',
        valueLabel: 'Soil Measurement',
        valuePlaceholder: 'Enter the test result or affected area',
        unitPlaceholder: 'e.g. pH, %, hectares',
        methodPlaceholder: 'e.g. Soil sampling, field inspection',
        sourcePlaceholder: 'e.g. Soil laboratory, field assessment',
    },
};
const defaultGuidance = {
    label: 'Sustainability',
    namePlaceholder: 'e.g. Water use efficiency, carbon stored, soil organic matter',
    descriptionPlaceholder: 'Describe the practice, condition, or result being recorded',
    valueLabel: 'Measured Value',
    valuePlaceholder: 'Enter a number, or leave blank',
    unitPlaceholder: 'e.g. %, pH, tonnes/ha, hectares',
    methodPlaceholder: 'How was it assessed?',
    sourcePlaceholder: 'e.g. Farm records, field assessment, laboratory',
};
const activeGuidance = computed(() => categoryGuidance[form.category] ?? defaultGuidance);
const title = computed(() => `${props.metric ? 'Edit' : 'Add'} ${activeGuidance.value.label} Metric`);

watch(() => props.modelValue, (open) => {
    if (!open) return;
    form.defaults(initialForm());
    form.reset();
    form.clearErrors();
});

function close() {
    visible.value = false;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            close();
            ElNotification({ title: props.metric ? 'Metric Updated' : 'Metric Added', message: 'The sustainability record has been saved.', type: 'success', duration: 3200, offset: 84 });
        },
        onError: () => ElNotification({ title: 'Could Not Save Metric', message: 'Review the highlighted fields and try again.', type: 'error', duration: 4000, offset: 84 }),
    };

    if (props.metric) {
        form.patch(route('farm.sustainability-metrics.update', [props.farmId, props.metric.id]), options);
    } else {
        form.post(route('farm.sustainability-metrics.store', props.farmId), options);
    }
}
</script>

<template>
    <el-dialog v-model="visible" width="min(620px, calc(100vw - 2rem))" align-center destroy-on-close :close-on-click-modal="false" :show-close="false" class="fsmm-modal">
        <template #header>
            <div class="fsmm-head">
                <div class="fsmm-head__icon"><el-icon><CircleCheckFilled /></el-icon></div>
                <div class="fsmm-head__copy"><div class="fsmm-eyebrow">Farm Sustainability</div><div class="fsmm-title">{{ title }}</div></div>
                <button type="button" class="fsmm-close" aria-label="Close" @click="close"><el-icon><Close /></el-icon></button>
            </div>
        </template>
        <form id="sustainability-metric-form" class="fsmm-body" @submit.prevent="submit">
            <div class="fsmm-grid">
                <label class="fsmm-field fsmm-field--span"><span>Category <b>*</b></span>
                    <el-select v-model="form.category" class="w-100" placeholder="Select category">
                        <el-option v-for="item in categories" :key="item.key" :label="item.label" :value="item.key" />
                    </el-select>
                    <small v-if="form.errors.category">{{ form.errors.category }}</small>
                </label>
                <label class="fsmm-field fsmm-field--span"><span>Metric Name <b>*</b></span><el-input v-model="form.metric_name" maxlength="255" :placeholder="activeGuidance.namePlaceholder" /><small v-if="form.errors.metric_name">{{ form.errors.metric_name }}</small></label>
                <label class="fsmm-field fsmm-field--span"><span>Description</span><el-input v-model="form.description" type="textarea" :rows="2" maxlength="5000" :placeholder="activeGuidance.descriptionPlaceholder" /><small v-if="form.errors.description">{{ form.errors.description }}</small></label>
                <label class="fsmm-field"><span>{{ activeGuidance.valueLabel }} <i>(optional)</i></span><el-input v-model="form.measured_value" type="number" step="0.0001" :placeholder="activeGuidance.valuePlaceholder" /><small v-if="form.errors.measured_value">{{ form.errors.measured_value }}</small></label>
                <label class="fsmm-field"><span>Measurement Unit <i>(optional)</i></span><el-input v-model="form.unit" maxlength="50" :placeholder="activeGuidance.unitPlaceholder" /><small v-if="form.errors.unit">{{ form.errors.unit }}</small></label>
                <label class="fsmm-field"><span>Observation Date</span><el-date-picker v-model="form.observation_date" type="date" value-format="YYYY-MM-DD" class="w-100" placeholder="Select date" /><small v-if="form.errors.observation_date">{{ form.errors.observation_date }}</small></label>
                <label class="fsmm-field"><span>Assessment Method</span><el-input v-model="form.assessment_method" maxlength="255" :placeholder="activeGuidance.methodPlaceholder" /><small v-if="form.errors.assessment_method">{{ form.errors.assessment_method }}</small></label>
                <label class="fsmm-field fsmm-field--span"><span>Data Source</span><el-input v-model="form.data_source" maxlength="255" :placeholder="activeGuidance.sourcePlaceholder" /><small v-if="form.errors.data_source">{{ form.errors.data_source }}</small></label>
                <label class="fsmm-field fsmm-field--span"><span>Notes</span><el-input v-model="form.notes" type="textarea" :rows="2" maxlength="10000" /><small v-if="form.errors.notes">{{ form.errors.notes }}</small></label>
            </div>
        </form>
        <template #footer><div class="fsmm-footer"><button type="submit" form="sustainability-metric-form" class="fsmm-submit" :disabled="form.processing">{{ form.processing ? 'Saving…' : (metric ? 'Save Changes' : 'Add Metric') }}</button></div></template>
    </el-dialog>
</template>

<style>
.el-dialog.fsmm-modal { --el-dialog-padding-primary: 0; padding:0; border-radius:8px; overflow:hidden; font-family:Inter,system-ui,sans-serif; }
.el-dialog.fsmm-modal .el-dialog__header,.el-dialog.fsmm-modal .el-dialog__body,.el-dialog.fsmm-modal .el-dialog__footer { padding:0; margin:0; }
</style>
<style scoped>
.fsmm-head { display:flex; align-items:center; gap:12px; padding:18px 22px; border-bottom:1px solid #e5e7eb; }
.fsmm-head__icon { width:36px; height:36px; display:grid; place-items:center; border-radius:7px; background:#f1f2f3; color:#121516; }
.fsmm-head__copy { flex:1; min-width:0; }
.fsmm-eyebrow { color:#6f7677; font-size:10px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
.fsmm-title { margin-top:2px; color:#121516; font-size:17px; font-weight:700; }
.fsmm-close { width:30px; height:30px; border:0; border-radius:6px; background:#f1f2f3; color:#4b5457; cursor:pointer; }
.fsmm-body { max-height:70vh; overflow:auto; padding:20px 22px; }
.fsmm-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
.fsmm-field { display:flex; flex-direction:column; gap:6px; min-width:0; color:#30383a; font-size:12px; font-weight:600; }
.fsmm-field--span { grid-column:1/-1; }
.fsmm-field b { color:#b42318; }
.fsmm-field i { color:#747c7f; font-style:normal; font-weight:400; }
.fsmm-field small { color:#b42318; font-size:11px; font-weight:500; }
.fsmm-footer { display:flex; justify-content:flex-end; padding:14px 22px; border-top:1px solid #e5e7eb; background:#f8f9fa; }
.fsmm-submit { min-height:36px; padding:0 16px; border:0; border-radius:6px; background:#111; color:#fff; font-size:12px; font-weight:700; cursor:pointer; }
.fsmm-submit:disabled { opacity:.6; cursor:wait; }
@media(max-width:560px) { .fsmm-grid { grid-template-columns:1fr; } .fsmm-field--span { grid-column:auto; } .fsmm-body { padding:16px; } }
</style>
