<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { Close, Box, Loading } from '@element-plus/icons-vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    batchId: { type: [Number, String], required: true },
    batchStorage: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue']);

const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

function emptyForm() {
    return {
        location: props.batchStorage?.location ?? '',
        storage_bay: props.batchStorage?.storage_bay ?? '',
        date_stored: props.batchStorage?.date_stored ?? '',
        quantity_stored_kg: props.batchStorage?.quantity_stored_kg ?? '',
        climate_ambient: props.batchStorage?.climate_ambient ?? '',
        physical_pallet: props.batchStorage?.physical_pallet ?? '',
        packaging_spec: props.batchStorage?.packaging_spec ?? '',
    };
}

const form = useForm(emptyForm());

// Deferring hydration to @opened (instead of a modelValue watcher) lets
// the dialog's shell + loading state appear immediately; the real fields
// mount right after, while it's already visible. contentReady never
// resets back to false, so every open after the first is instant.
const contentReady = ref(false);

function onDialogOpened() {
    form.defaults(emptyForm());
    form.reset();
    form.clearErrors();
    contentReady.value = true;
}

function closeDialog() {
    dialogVisible.value = false;
}

function isFutureDate(date) {
    return date.getTime() > Date.now();
}

function submit() {
    if (!form.location || !form.storage_bay || !form.date_stored || !form.quantity_stored_kg) {
        form.setError({
            location: form.location ? undefined : 'Location is required.',
            storage_bay: form.storage_bay ? undefined : 'Storage bay is required.',
            date_stored: form.date_stored ? undefined : 'Date stored is required.',
            quantity_stored_kg: form.quantity_stored_kg ? undefined : 'Quantity stored is required.',
        });
        return;
    }

    form.post(route('batch.storage.store', props.batchId), {
        preserveScroll: true,
        onSuccess: () => {
            closeDialog();
            ElNotification({ title: 'Storage Record Saved', message: "The batch's storage detail was saved.", type: 'success', duration: 3200, offset: 84 });
            // The host page's storage detail is computed once from props at
            // setup — Inertia reuses the same mounted instance on redirect,
            // so a hard reload is needed for it to reflect the new record.
            window.location.reload();
        },
    });
}
</script>

<template>
    <el-dialog
        v-model="dialogVisible"
        width="min(520px, calc(100vw - 2rem))"
        align-center
        :close-on-click-modal="false"
        :show-close="false"
        transition="dialog-fade-fast"
        class="asr-modal"
        @opened="onDialogOpened"
    >
        <template #header>
            <div class="asr-modal__head">
                <div class="asr-modal__head-icon">
                    <el-icon :size="18"><Box /></el-icon>
                </div>
                <div class="asr-modal__head-text">
                    <div class="asr-modal__eyebrow">Batch</div>
                    <div class="asr-modal__title">Add Storage Record</div>
                </div>
                <button type="button" class="asr-modal__close" aria-label="Close" @click="closeDialog">
                    <el-icon :size="14"><Close /></el-icon>
                </button>
            </div>
        </template>

        <div class="asr-modal__body">
            <div v-if="!contentReady" class="asr-modal__loading">
                <el-icon class="is-loading" :size="22"><Loading /></el-icon>
                <span>Preparing form…</span>
            </div>
            <template v-else>
            <div class="asr-field">
                <label class="asr-field__label">Location</label>
                <el-input v-model="form.location" placeholder="e.g. Kampala Coffee Bonded Warehouse (Depot #4)" class="asr-input" :class="{ 'asr-input--error': form.errors.location }" />
                <span v-if="form.errors.location" class="asr-field__error">{{ form.errors.location }}</span>
            </div>

            <div class="asr-field">
                <label class="asr-field__label">Storage Bay</label>
                <el-input v-model="form.storage_bay" placeholder="e.g. Depot #Kampala-04, Bay 3B" class="asr-input" :class="{ 'asr-input--error': form.errors.storage_bay }" />
                <span v-if="form.errors.storage_bay" class="asr-field__error">{{ form.errors.storage_bay }}</span>
            </div>

            <div class="asr-row">
                <div class="asr-field">
                    <label class="asr-field__label">Date Stored</label>
                    <el-date-picker v-model="form.date_stored" type="date" value-format="YYYY-MM-DD" placeholder="Select a date" :disabled-date="isFutureDate" class="asr-input w-100" :class="{ 'asr-input--error': form.errors.date_stored }" />
                    <span v-if="form.errors.date_stored" class="asr-field__error">{{ form.errors.date_stored }}</span>
                </div>
                <div class="asr-field">
                    <label class="asr-field__label">Quantity Stored <small>(kg)</small></label>
                    <el-input-number v-model="form.quantity_stored_kg" :min="0.01" :precision="2" controls-position="right" class="asr-input w-100" :class="{ 'asr-input--error': form.errors.quantity_stored_kg }" />
                    <span v-if="form.errors.quantity_stored_kg" class="asr-field__error">{{ form.errors.quantity_stored_kg }}</span>
                </div>
            </div>

            <div class="asr-field">
                <label class="asr-field__label">Climate Ambient <small>(optional)</small></label>
                <el-input v-model="form.climate_ambient" placeholder="e.g. 18°C - 21°C · 58% Relative Humidity" class="asr-input" :class="{ 'asr-input--error': form.errors.climate_ambient }" />
                <span v-if="form.errors.climate_ambient" class="asr-field__error">{{ form.errors.climate_ambient }}</span>
            </div>

            <div class="asr-field">
                <label class="asr-field__label">Physical Pallet <small>(optional)</small></label>
                <el-input v-model="form.physical_pallet" placeholder="e.g. Palletized & Raised (15cm off deck)" class="asr-input" :class="{ 'asr-input--error': form.errors.physical_pallet }" />
                <span v-if="form.errors.physical_pallet" class="asr-field__error">{{ form.errors.physical_pallet }}</span>
            </div>

            <div class="asr-field">
                <label class="asr-field__label">Packaging Spec <small>(optional)</small></label>
                <el-input v-model="form.packaging_spec" placeholder="e.g. GrainPro Hermetic + Food-Grade Jute" class="asr-input" :class="{ 'asr-input--error': form.errors.packaging_spec }" />
                <span v-if="form.errors.packaging_spec" class="asr-field__error">{{ form.errors.packaging_spec }}</span>
            </div>
            </template>
        </div>

        <template #footer>
            <div class="asr-modal__footer">
                <button type="button" class="asr-btn-primary" :disabled="form.processing || !contentReady" @click="submit">
                    {{ form.processing ? 'Saving…' : 'Save Storage Record' }}
                </button>
            </div>
        </template>
    </el-dialog>
</template>

<style>
/* ── App theme (see reference_ui_md_design_system memory) ─────────────── */
.el-dialog.asr-modal {
    --el-dialog-padding-primary: 0;
    border-radius: 6px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.18);
    font-family: 'Inter', system-ui, sans-serif;
}
.el-dialog.asr-modal .el-dialog__header { padding: 0; margin: 0; }
.el-dialog.asr-modal .el-dialog__body { padding: 0; }
.el-dialog.asr-modal .el-dialog__footer { padding: 0; }

/* Element Plus's default dialog-fade transition (and the --el-transition-duration
   it's keyed to) takes 0.3s, which reads as a perceptible delay before the
   modal appears. Reusing the same open() animation shape at a snappier
   duration removes that lag without an abrupt pop-in. */
.dialog-fade-fast-enter-active { animation: modal-fade-in .12s; }
.dialog-fade-fast-enter-active .el-overlay-dialog { animation: dialog-fade-in .12s; }
.dialog-fade-fast-leave-active { animation: modal-fade-out .12s; }
.dialog-fade-fast-leave-active .el-overlay-dialog { animation: dialog-fade-out .12s; }
</style>

<style scoped>
.asr-modal__head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 24px;
    background: #fff;
    border-bottom: 1px solid #E5E7EB;
}
.asr-modal__head-icon {
    width: 36px;
    height: 36px;
    border-radius: 6px;
    background: #F1F2F3;
    color: #121516;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.asr-modal__head-text { flex: 1; min-width: 0; }
.asr-modal__eyebrow {
    font-size: 0.625rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #6F7677;
    margin-bottom: 1px;
}
.asr-modal__title { font-size: 1.0625rem; font-weight: 700; color: #121516; letter-spacing: -0.01em; }
.asr-modal__close {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    border: none;
    background: #F1F2F3;
    color: #4B5457;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.12s;
}
.asr-modal__close:hover { background: #E5E7EB; color: #121516; }

.asr-modal__body { padding: 22px 24px; display: flex; flex-direction: column; gap: 16px; }
.asr-modal__loading { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; padding: 48px 0; color: #6F7677; font-size: .8125rem; font-weight: 600; }
.asr-modal__loading .is-loading { animation: asr-spin 1s linear infinite; color: #121516; }
@keyframes asr-spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
.asr-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

.asr-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.asr-field__label { font-size: 12px; font-weight: 600; color: #121516; }
.asr-field__label small { font-weight: 500; color: #6F7677; text-transform: none; }
.asr-field__error { font-size: 12px; font-weight: 500; color: #F85149; line-height: 1.4; }

.asr-input { width: 100%; }
.w-100 { width: 100%; }
.asr-input :deep(.el-input__wrapper),
.asr-input :deep(.el-input-number),
.asr-input :deep(.el-textarea__inner) { border-radius: 6px; }
.asr-input--error :deep(.el-input__wrapper) { box-shadow: 0 0 0 1.5px #F85149 inset !important; }

.asr-modal__footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 16px 24px;
    background: #F5F6F7;
    border-top: 1px solid #E5E7EB;
}
.asr-btn-primary {
    display: inline-flex; align-items: center; justify-content: center;
    height: 36px; padding: 0 16px;
    background: #000000;
    border: 1px solid transparent;
    color: #fff;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: opacity 0.15s ease;
}
.asr-btn-primary:hover:not(:disabled) { opacity: 0.88; }
.asr-btn-primary:disabled { opacity: 0.5; cursor: default; }

@media (max-width: 520px) {
    .asr-row { grid-template-columns: 1fr; }
}
</style>
