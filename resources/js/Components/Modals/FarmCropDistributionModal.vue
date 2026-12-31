<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { Close, Grid } from '@element-plus/icons-vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    farmId: { type: [Number, String], required: true },
    cropOptions: { type: Array, default: () => [] },
    cropVarietyOptions: { type: Array, default: () => [] },
    distribution: { type: Object, default: null },
});
const emit = defineEmits(['update:modelValue']);
const visible = computed({ get: () => props.modelValue, set: (value) => emit('update:modelValue', value) });

function initialForm() {
    return {
        crop_metadata_id: props.distribution?.crop_metadata_id ?? props.cropOptions.find((crop) => crop.slug === 'coffee')?.id ?? '',
        crop_variety_metadata_id: props.distribution?.crop_variety_metadata_id ?? '',
        percentage_occupied: props.distribution?.percentage_occupied ?? '',
        notes: props.distribution?.notes ?? '',
    };
}

const form = useForm(initialForm());
const title = computed(() => `${props.distribution ? 'Edit' : 'Add'} Crop Distribution`);
const selectedCrop = computed(() => props.cropOptions.find((crop) => Number(crop.id) === Number(form.crop_metadata_id)) || null);
const isCoffee = computed(() => selectedCrop.value?.slug === 'coffee');

watch(() => [props.modelValue, props.distribution], ([open]) => {
    if (!open) return;
    form.defaults(initialForm());
    form.reset();
    form.clearErrors();
});

function close() {
    visible.value = false;
}

function handleCropChange() {
    if (!isCoffee.value) form.crop_variety_metadata_id = '';
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            close();
            ElNotification({ title: props.distribution ? 'Crop Distribution Updated' : 'Crop Distribution Added', message: 'Farm crop allocation saved.', type: 'success', duration: 3200, offset: 84 });
        },
        onError: () => ElNotification({ title: 'Could Not Save Crop Distribution', message: 'Review the highlighted fields and available farm area.', type: 'error', duration: 4000, offset: 84 }),
    };

    if (props.distribution) {
        form.patch(route('farm.crop-distributions.update', [props.farmId, props.distribution.id]), options);
    } else {
        form.post(route('farm.crop-distributions.store', props.farmId), options);
    }
}
</script>

<template>
    <el-dialog v-model="visible" width="min(560px, calc(100vw - 2rem))" align-center destroy-on-close :close-on-click-modal="false" :show-close="false" class="fcd-modal">
        <template #header>
            <div class="fcd-head">
                <div class="fcd-head__icon"><el-icon><Grid /></el-icon></div>
                <div class="fcd-head__copy"><div class="fcd-eyebrow">Farm Management</div><div class="fcd-title">{{ title }}</div></div>
                <button type="button" class="fcd-close" aria-label="Close" @click="close"><el-icon><Close /></el-icon></button>
            </div>
        </template>
        <form id="farm-crop-distribution-form" class="fcd-body" @submit.prevent="submit">
            <div class="fcd-grid">
                <label class="fcd-field"><span>Crop <b>*</b></span>
                    <el-select v-model="form.crop_metadata_id" class="w-100" placeholder="Select crop" filterable @change="handleCropChange">
                        <el-option v-for="crop in cropOptions" :key="crop.id" :label="crop.name" :value="crop.id" />
                    </el-select>
                    <small v-if="form.errors.crop_metadata_id">{{ form.errors.crop_metadata_id }}</small>
                </label>
                <label v-if="isCoffee" class="fcd-field"><span>Coffee Variety <b>*</b></span>
                    <el-select v-model="form.crop_variety_metadata_id" class="w-100" placeholder="Select a variety" filterable>
                        <el-option v-for="option in cropVarietyOptions" :key="option.id" :label="option.name" :value="option.id" />
                    </el-select>
                    <small v-if="form.errors.crop_variety_metadata_id">{{ form.errors.crop_variety_metadata_id }}</small>
                </label>
                <div v-else class="fcd-field"><span>Crop Variety</span><div class="fcd-info">No variety catalogue is configured for this crop.</div></div>
                <label class="fcd-field fcd-field--span"><span>Farm Area Occupied <b>*</b></span>
                    <div class="fcd-percent"><el-input v-model="form.percentage_occupied" type="number" min="0.01" max="100" step="0.01" placeholder="e.g. 35" /><span>%</span></div>
                    <small v-if="form.errors.percentage_occupied">{{ form.errors.percentage_occupied }}</small>
                </label>
                <label class="fcd-field fcd-field--span"><span>Notes <i>(optional)</i></span>
                    <el-input v-model="form.notes" type="textarea" :rows="3" maxlength="5000" show-word-limit placeholder="Additional details about this crop allocation" />
                    <small v-if="form.errors.notes">{{ form.errors.notes }}</small>
                </label>
            </div>
        </form>
        <template #footer><div class="fcd-footer"><button type="submit" form="farm-crop-distribution-form" class="fcd-submit" :disabled="form.processing">{{ form.processing ? 'Saving…' : (distribution ? 'Save Changes' : 'Add Crop') }}</button></div></template>
    </el-dialog>
</template>

<style>
.el-dialog.fcd-modal { --el-dialog-padding-primary: 0; padding:0; border-radius:8px; overflow:hidden; font-family:Inter,system-ui,sans-serif; }
.el-dialog.fcd-modal .el-dialog__header,.el-dialog.fcd-modal .el-dialog__body,.el-dialog.fcd-modal .el-dialog__footer { padding:0; margin:0; }
</style>
<style scoped>
.fcd-head { display:flex; align-items:center; gap:12px; padding:18px 22px; border-bottom:1px solid #e5e7eb; }
.fcd-head__icon { width:36px; height:36px; display:grid; place-items:center; border-radius:7px; background:#f1f2f3; color:#121516; }
.fcd-head__copy { flex:1; min-width:0; }
.fcd-eyebrow { color:#6f7677; font-size:10px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
.fcd-title { margin-top:2px; color:#121516; font-size:17px; font-weight:700; }
.fcd-close { width:30px; height:30px; border:0; border-radius:6px; background:#f1f2f3; color:#4b5457; cursor:pointer; }
.fcd-body { max-height:70vh; overflow:auto; padding:20px 22px; }
.fcd-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
.fcd-field { display:flex; flex-direction:column; gap:6px; min-width:0; color:#30383a; font-size:12px; font-weight:600; }
.fcd-field--span { grid-column:1/-1; }
.fcd-field b { color:#b42318; }
.fcd-field i { color:#747c7f; font-style:normal; font-weight:400; }
.fcd-field small { color:#b42318; font-size:11px; font-weight:500; }
.fcd-info { min-height:34px; display:flex; align-items:center; color:#747c7f; font-size:11px; font-weight:400; }
.fcd-percent { display:flex; align-items:center; gap:8px; }
.fcd-percent :deep(.el-input) { flex:1; }
.fcd-percent > span { color:#4b5457; font-size:13px; font-weight:700; }
.fcd-footer { display:flex; justify-content:flex-end; padding:14px 22px; border-top:1px solid #e5e7eb; background:#f8f9fa; }
.fcd-submit { min-height:36px; padding:0 16px; border:0; border-radius:6px; background:#111; color:#fff; font-size:12px; font-weight:700; cursor:pointer; }
.fcd-submit:disabled { opacity:.6; cursor:wait; }
@media(max-width:560px) { .fcd-grid { grid-template-columns:1fr; } .fcd-field--span { grid-column:auto; } .fcd-body { padding:16px; } }
</style>
