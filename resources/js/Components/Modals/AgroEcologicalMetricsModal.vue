<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { Close, Grid, PartlyCloudy } from '@element-plus/icons-vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    farm: { type: Object, required: true },
    soilTypeOptions: { type: Array, default: () => [] },
    climateTypeOptions: { type: Array, default: () => [] },
    soilTextureOptions: { type: Array, default: () => [] },
    soilProfile: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue']);
const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

function initialValues() {
    return {
        soil_profile_id: props.soilProfile?.id ?? null,
        soil_metadata_id: props.farm.soil_metadata_id ?? null,
        climate_zone_metadata_id: props.farm.climate_zone_metadata_id ?? null,
        annual_rainfall_mm: props.farm.annual_rainfall_mm ?? '',
        average_temperature_c: props.farm.average_temperature_c ?? '',
        minimum_temperature_c: props.farm.minimum_temperature_c ?? '',
        maximum_temperature_c: props.farm.maximum_temperature_c ?? '',
        relative_humidity_percent: props.farm.relative_humidity_percent ?? '',
        climate_reference_year: props.farm.climate_reference_year ?? '',
        climate_data_source: props.farm.climate_data_source ?? '',
        climate_notes: props.farm.climate_notes ?? '',
        item: props.soilProfile?.item ?? '',
        soil_ph: props.soilProfile?.soil_ph ?? '',
        drainage: props.soilProfile?.drainage ?? '',
        fertility_classification: props.soilProfile?.fertility_classification ?? '',
        organic_matter_percentage: props.soilProfile?.organic_matter_percentage ?? '',
        soil_data_source: props.soilProfile?.data_source ?? '',
        soil_notes: props.soilProfile?.description ?? '',
    };
}

const form = useForm(initialValues());

watch(() => props.modelValue, (open) => {
    if (!open) return;
    form.defaults(initialValues());
    form.reset();
    form.clearErrors();
});

function closeDialog() {
    dialogVisible.value = false;
}

function submit() {
    form.patch(route('farm.agro-ecological-metrics.update', props.farm.id), {
        preserveScroll: true,
        onSuccess: () => {
            closeDialog();
            ElNotification({
                title: props.soilProfile ? 'Metrics Updated' : 'Metrics Saved',
                message: 'Farm agro-ecological information has been saved.',
                type: 'success',
                duration: 3200,
                offset: 84,
            });
        },
        onError: () => ElNotification({
            title: 'Could Not Save Metrics',
            message: 'Review the highlighted fields and try again.',
            type: 'error',
            duration: 4000,
            offset: 84,
        }),
    });
}
</script>

<template>
    <el-dialog
        v-model="dialogVisible"
        width="min(760px, calc(100vw - 2rem))"
        destroy-on-close
        align-center
        :close-on-click-modal="false"
        :show-close="false"
        class="aem-modal"
    >
        <template #header>
            <div class="aem-modal__head">
                <div class="aem-modal__head-icon"><el-icon :size="18"><Grid /></el-icon></div>
                <div class="aem-modal__head-text">
                    <div class="aem-modal__eyebrow">{{ farm.name }}</div>
                    <div class="aem-modal__title">{{ soilProfile ? 'Edit Agro-Ecological Metrics' : 'Manage Agro-Ecological Metrics' }}</div>
                </div>
                <button type="button" class="aem-modal__close" aria-label="Close" @click="closeDialog"><el-icon :size="14"><Close /></el-icon></button>
            </div>
        </template>

        <div class="aem-modal__body">
            <section class="aem-section">
                <div class="aem-section__heading"><el-icon><PartlyCloudy /></el-icon><div><h3>Climate Information</h3><p>Optional farm climate observations and their source.</p></div></div>
                <div class="aem-grid">
                    <label class="aem-field"><span>Climate Type / Classification</span><el-select v-model="form.climate_zone_metadata_id" clearable filterable placeholder="Select climate classification" class="w-100"><el-option v-for="item in climateTypeOptions" :key="item.id" :label="item.name" :value="item.id" /></el-select><small v-if="form.errors.climate_zone_metadata_id">{{ form.errors.climate_zone_metadata_id }}</small></label>
                    <label class="aem-field"><span>Annual Rainfall (mm)</span><el-input v-model="form.annual_rainfall_mm" type="number" min="0" step="0.01" /><small v-if="form.errors.annual_rainfall_mm">{{ form.errors.annual_rainfall_mm }}</small></label>
                    <label class="aem-field"><span>Average Temperature (°C)</span><el-input v-model="form.average_temperature_c" type="number" step="0.01" /><small v-if="form.errors.average_temperature_c">{{ form.errors.average_temperature_c }}</small></label>
                    <label class="aem-field"><span>Minimum Temperature (°C)</span><el-input v-model="form.minimum_temperature_c" type="number" step="0.01" /><small v-if="form.errors.minimum_temperature_c">{{ form.errors.minimum_temperature_c }}</small></label>
                    <label class="aem-field"><span>Maximum Temperature (°C)</span><el-input v-model="form.maximum_temperature_c" type="number" step="0.01" /><small v-if="form.errors.maximum_temperature_c">{{ form.errors.maximum_temperature_c }}</small></label>
                    <label class="aem-field"><span>Relative Humidity (%)</span><el-input v-model="form.relative_humidity_percent" type="number" min="0" max="100" step="0.01" /><small v-if="form.errors.relative_humidity_percent">{{ form.errors.relative_humidity_percent }}</small></label>
                    <label class="aem-field"><span>Observation Year</span><el-input v-model="form.climate_reference_year" type="number" min="1900" max="2100" /><small v-if="form.errors.climate_reference_year">{{ form.errors.climate_reference_year }}</small></label>
                    <label class="aem-field aem-field--span"><span>Climate Data Source</span><el-input v-model="form.climate_data_source" placeholder="e.g. District station or field assessment" /><small v-if="form.errors.climate_data_source">{{ form.errors.climate_data_source }}</small></label>
                    <label class="aem-field aem-field--span"><span>Climate Notes</span><el-input v-model="form.climate_notes" type="textarea" :rows="2" /><small v-if="form.errors.climate_notes">{{ form.errors.climate_notes }}</small></label>
                </div>
            </section>

            <section class="aem-section">
                <div class="aem-section__heading"><el-icon><Grid /></el-icon><div><h3>Soil Information</h3><p>Record a soil assessment. Leave fields blank when data is unavailable.</p></div></div>
                <div class="aem-grid">
                    <label class="aem-field"><span>Soil Type</span><el-select v-model="form.soil_metadata_id" clearable filterable placeholder="Select soil type" class="w-100"><el-option v-for="item in soilTypeOptions" :key="item.id" :label="item.name" :value="item.id" /></el-select><small v-if="form.errors.soil_metadata_id">{{ form.errors.soil_metadata_id }}</small></label>
                    <label class="aem-field"><span>Soil Texture</span><el-select v-model="form.item" clearable filterable placeholder="Select soil texture" class="w-100"><el-option v-for="item in soilTextureOptions" :key="item.slug" :label="item.name" :value="item.slug" /></el-select><small v-if="form.errors.item">{{ form.errors.item }}</small></label>
                    <label class="aem-field"><span>Soil pH (0–14)</span><el-input v-model="form.soil_ph" type="number" min="0" max="14" step="0.01" /><small v-if="form.errors.soil_ph">{{ form.errors.soil_ph }}</small></label>
                    <label class="aem-field"><span>Drainage</span><el-input v-model="form.drainage" placeholder="e.g. Well drained" /><small v-if="form.errors.drainage">{{ form.errors.drainage }}</small></label>
                    <label class="aem-field"><span>Fertility Classification</span><el-input v-model="form.fertility_classification" placeholder="e.g. Moderate" /><small v-if="form.errors.fertility_classification">{{ form.errors.fertility_classification }}</small></label>
                    <label class="aem-field"><span>Organic Matter (%)</span><el-input v-model="form.organic_matter_percentage" type="number" min="0" max="100" step="0.01" /><small v-if="form.errors.organic_matter_percentage">{{ form.errors.organic_matter_percentage }}</small></label>
                    <label class="aem-field aem-field--span"><span>Soil Data Source</span><el-input v-model="form.soil_data_source" placeholder="e.g. Soil laboratory" /><small v-if="form.errors.soil_data_source">{{ form.errors.soil_data_source }}</small></label>
                    <label class="aem-field aem-field--span"><span>Soil Notes</span><el-input v-model="form.soil_notes" type="textarea" :rows="2" /><small v-if="form.errors.soil_notes">{{ form.errors.soil_notes }}</small></label>
                </div>
            </section>
        </div>

        <template #footer>
            <div class="aem-modal__footer"><button type="button" class="aem-btn-primary" :disabled="form.processing" @click="submit">{{ form.processing ? 'Saving…' : 'Save Metrics' }}</button></div>
        </template>
    </el-dialog>
</template>

<style>
.el-dialog.aem-modal { --el-dialog-padding-primary: 0; border-radius: 8px; padding: 0; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,.18); font-family: 'Inter',system-ui,sans-serif; }
.el-dialog.aem-modal .el-dialog__header,.el-dialog.aem-modal .el-dialog__body,.el-dialog.aem-modal .el-dialog__footer { padding: 0; margin: 0; }
</style>

<style scoped>
.aem-modal__head { display:flex; align-items:center; gap:12px; padding:18px 22px; border-bottom:1px solid #e5e7eb; }
.aem-modal__head-icon { width:36px; height:36px; display:grid; place-items:center; border-radius:7px; background:#f1f2f3; color:#121516; }
.aem-modal__head-text { flex:1; min-width:0; }
.aem-modal__eyebrow { color:#6f7677; font-size:10px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
.aem-modal__title { margin-top:2px; color:#121516; font-size:17px; font-weight:700; }
.aem-modal__close { width:30px; height:30px; border:0; border-radius:6px; background:#f1f2f3; color:#4b5457; cursor:pointer; }
.aem-modal__body { max-height:min(72vh,760px); overflow:auto; padding:20px 22px; display:grid; gap:20px; }
.aem-section { display:grid; gap:14px; }
.aem-section__heading { display:flex; align-items:flex-start; gap:10px; color:#30383a; }
.aem-section__heading h3 { margin:0; color:#121516; font-size:14px; }
.aem-section__heading p { margin:3px 0 0; color:#6f7677; font-size:12px; }
.aem-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
.aem-field { display:flex; flex-direction:column; gap:6px; min-width:0; color:#30383a; font-size:12px; font-weight:600; }
.aem-field--span { grid-column:1/-1; }
.aem-field small { color:#b42318; font-size:11px; font-weight:500; }
.aem-modal__footer { display:flex; justify-content:flex-end; padding:14px 22px; border-top:1px solid #e5e7eb; background:#f8f9fa; }
.aem-btn-primary { min-height:36px; padding:0 16px; border:0; border-radius:6px; background:#111; color:#fff; font-size:12px; font-weight:700; cursor:pointer; }
.aem-btn-primary:disabled { cursor:wait; opacity:.6; }
@media(max-width:600px) { .aem-grid { grid-template-columns:1fr; } .aem-field--span { grid-column:auto; } .aem-modal__body { padding:16px; } }
</style>
