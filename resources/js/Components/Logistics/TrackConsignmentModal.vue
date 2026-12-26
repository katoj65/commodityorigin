<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Close } from '@element-plus/icons-vue';
import SubmitButton from '@/Components/Button/SubmitButton.vue';

/* ── "Track Consignment" modal — a single tracking-number lookup that
   redirects to the Consignment Tracker page (LogisticsController::
   consignmentTracker()) on submit. Mirrors RequestQuoteModal.vue's
   dialog shell/structure, but this one is a search-and-redirect, not a
   create form, so it uses an Inertia GET visit instead of useForm().post. */
const props = defineProps({
    modelValue: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const trackingNumber = ref('');
const error = ref('');
const submitting = ref(false);

const recentLookups = ['SHP-2026-0089', 'SHP-2026-0084', 'LOT-UG-RB-00482', 'MSCU-9481029'];

function onDialogOpened() {
    trackingNumber.value = '';
    error.value = '';
    submitting.value = false;
}

function useLookup(value) {
    trackingNumber.value = value;
}

function submit() {
    const value = trackingNumber.value.trim();

    if (!value) {
        error.value = 'Enter a consignment, tracking, or shipment reference.';
        return;
    }

    error.value = '';
    submitting.value = true;

    router.get(route('logistics.consignment-tracker'), { tracking: value }, {
        onFinish: () => {
            submitting.value = false;
            dialogVisible.value = false;
        },
    });
}
</script>

<template>
    <el-dialog
        v-model="dialogVisible"
        width="min(480px, calc(100vw - 2rem))"
        align-center
        :close-on-click-modal="false"
        :show-close="false"
        class="tcm-modal"
        @opened="onDialogOpened"
    >
        <template #header>
            <div class="tcm-head">
                <div class="tcm-head__text">
                    <div class="tcm-eyebrow">Logistics Desk</div>
                    <div class="tcm-title">Track Consignment</div>
                </div>
                <button type="button" class="tcm-close" aria-label="Close" @click="dialogVisible = false">
                    <el-icon :size="14"><Close /></el-icon>
                </button>
            </div>
        </template>

        <div class="tcm-body">
            <label class="tcm-field" :class="{ 'tcm-field--error': error }">
                <span class="tcm-label">Consignment No., Tracking ID, or Shipment Ref</span>
                <el-input
                    v-model="trackingNumber"
                    size="small"
                    placeholder="e.g. SHP-2026-0089"
                    :class="{ 'tcm-input--error': error }"
                    @keyup.enter="submit"
                />
                <span v-if="error" class="tcm-field__error">{{ error }}</span>
            </label>

            <div class="tcm-recent">
                <span class="tcm-recent__label">Recent Lookups</span>
                <div class="tcm-recent__chips">
                    <button v-for="r in recentLookups" :key="r" type="button" class="tcm-chip" @click="useLookup(r)">{{ r }}</button>
                </div>
            </div>
        </div>

        <template #footer>
            <div class="tcm-footer">
                <SubmitButton native-type="button" :loading="submitting" :full-width="false" class="min-w-[140px]" @click="submit">
                    {{ submitting ? 'Locating…' : 'Locate Consignment' }}
                </SubmitButton>
            </div>
        </template>
    </el-dialog>
</template>

<style scoped>
.tcm-modal { border-radius: 16px; }
.tcm-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.tcm-head__text { flex: 1; min-width: 0; }
.tcm-eyebrow { font-size: 0.625rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--dp-on-surface-variant, #6b7280); margin-bottom: 2px; }
.tcm-title { font-size: 1.0625rem; font-weight: 800; color: var(--dp-on-surface, #111827); letter-spacing: -0.01em; }
.tcm-close { width: 28px; height: 28px; border-radius: 8px; border: none; background: var(--dp-surface-container-high, #f3f4f6); color: var(--dp-on-surface-variant, #6b7280); display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; }
.tcm-close:hover { background: var(--dp-surface-container-highest, #e5e7eb); color: var(--dp-on-surface, #111827); }

.tcm-body { padding: 8px 4px 0; display: flex; flex-direction: column; gap: 18px; }
.tcm-field { display: flex; flex-direction: column; gap: 5px; }
.tcm-label { font-size: 12px; font-weight: 700; color: var(--dp-on-surface, #111827); }
.tcm-field__error { font-size: 12px; font-weight: 500; color: var(--dp-error, #F85149); line-height: 1.4; }
.tcm-input--error :deep(.el-input__wrapper) { box-shadow: 0 0 0 1.5px var(--dp-error, #F85149) inset !important; }

.tcm-recent { display: flex; flex-direction: column; gap: 8px; }
.tcm-recent__label { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-on-surface-variant); }
.tcm-recent__chips { display: flex; flex-wrap: wrap; gap: 6px; }
.tcm-chip { font-family: var(--dp-font-mono); font-size: 10.5px; font-weight: 600; padding: 5px 9px; border-radius: 6px; border: none; background: var(--dp-surface-container-low); color: var(--dp-on-surface); cursor: pointer; }
.tcm-chip:hover { background: var(--dp-surface-container-high); }

.tcm-footer { display: flex; justify-content: flex-end; padding-top: 4px; }
</style>
