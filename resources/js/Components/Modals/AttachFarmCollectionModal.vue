<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { Close, Link as LinkIcon } from '@element-plus/icons-vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    batchId: { type: [Number, String], required: true },
    batch: { type: Object, default: () => ({}) },
    availableFarmCollections: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue']);

const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const form = useForm({ farm_collection_ids: [], allocation_quantities: {}, allocation_measured_kg: {}, yield_adjustment_reason: '' });
const selectedFarmCollections = computed(() => props.availableFarmCollections.filter((collection) => form.farm_collection_ids.includes(collection.id)));
const allocationError = computed(() => form.errors.collection_allocations || Object.entries(form.errors).find(([key]) => key.startsWith('collection_allocations.'))?.[1]);
const needsMeasuredWeight = (collection) => !['kg', 'kilogram', 'kilograms', 'lbs', 'lb', 'pound', 'pounds', 'mt', 'tonne', 'tonnes', 'metric tonne', 'metric tonnes'].includes(String(collection.unit || '').toLowerCase());
const measuredSelectedKg = computed(() => {
    let total = 0;
    for (const collection of selectedFarmCollections.value) {
        const quantity = Number(form.allocation_quantities[collection.id] || 0);
        const unit = String(collection.unit || '').toLowerCase();
        if (['kg', 'kilogram', 'kilograms'].includes(unit)) total += quantity;
        else if (['lbs', 'lb', 'pound', 'pounds'].includes(unit)) total += quantity * 0.45359237;
        else if (['mt', 'tonne', 'tonnes', 'metric tonne', 'metric tonnes'].includes(unit)) total += quantity * 1000;
        else {
            const measured = Number(form.allocation_measured_kg[collection.id] || 0);
            if (measured <= 0) return null;
            total += measured;
        }
    }
    return total;
});
const outputExceedsInput = computed(() => {
    if (measuredSelectedKg.value === null) return false;
    const hasExistingLinks = (props.batch.farm_collection_links || []).length > 0;
    if (hasExistingLinks && (props.batch.input_weight_kg === null || props.batch.input_weight_kg === undefined)) return false;
    return Number(props.batch.net_weight_kg || 0) > Number(props.batch.input_weight_kg || 0) + measuredSelectedKg.value + 0.005;
});
watch(() => form.farm_collection_ids, (ids) => {
    const quantities = { ...form.allocation_quantities };
    ids.forEach((id) => {
        const collection = props.availableFarmCollections.find((item) => item.id === id);
        if (collection && quantities[id] === undefined) quantities[id] = Number(collection.available_quantity ?? collection.quantity ?? 0);
    });
    form.allocation_quantities = Object.fromEntries(Object.entries(quantities).filter(([id]) => ids.includes(Number(id))));
}, { deep: true });

function removeFarmCollection(id) {
    form.farm_collection_ids = form.farm_collection_ids.filter((selectedId) => selectedId !== id);
}

watch(() => props.modelValue, (open) => {
    if (!open) return;
    form.reset();
    form.clearErrors();
});

function closeDialog() {
    dialogVisible.value = false;
}

function submit() {
    if (!form.farm_collection_ids.length) return;

    const collectionAllocations = selectedFarmCollections.value.map((collection) => ({
        farm_collection_id: collection.id,
        input_quantity: Number(form.allocation_quantities[collection.id] || 0),
        input_unit: collection.unit,
        input_weight_kg: needsMeasuredWeight(collection) ? Number(form.allocation_measured_kg[collection.id] || 0) : null,
    }));

    form.transform((data) => ({ collection_allocations: collectionAllocations, yield_adjustment_reason: data.yield_adjustment_reason })).post(route('batch.farm-collections.store', props.batchId), {
        preserveScroll: true,
        onSuccess: () => {
            closeDialog();
            form.reset();
            form.clearErrors();
            ElNotification({ title: 'Collections Added', message: 'The selected farm collections were linked to this batch.', type: 'success', duration: 3200, offset: 84 });
            // The host page's derived display state (Contributing Farm
            // Collections, weight totals, etc.) is computed once from props
            // at setup — Inertia reuses the same mounted instance on
            // redirect, so a hard reload is needed for it to reflect the
            // new link.
            window.location.reload();
        },
    });
}
</script>

<template>
    <el-dialog
        v-model="dialogVisible"
        width="min(480px, calc(100vw - 2rem))"
        destroy-on-close
        align-center
        :close-on-click-modal="false"
        :show-close="false"
        class="afc-modal"
    >
        <template #header>
            <div class="afc-modal__head">
                <div class="afc-modal__head-icon">
                    <el-icon :size="18"><LinkIcon /></el-icon>
                </div>
                <div class="afc-modal__head-text">
                    <div class="afc-modal__eyebrow">Batch</div>
                    <div class="afc-modal__title">Attach Farm Collection</div>
                </div>
                <button type="button" class="afc-modal__close" aria-label="Close" @click="closeDialog">
                    <el-icon :size="14"><Close /></el-icon>
                </button>
            </div>
        </template>

        <div class="afc-modal__body">
            <div class="afc-field">
                <label class="afc-field__label">Pending Farm Collections</label>
                <el-select
                    v-model="form.farm_collection_ids"
                    multiple
                    filterable
                    clearable
                    collapse-tags
                    :max-collapse-tags="3"
                    placeholder="Search by collection number or farm"
                    class="afc-input w-100"
                    :class="{ 'afc-input--error': form.errors.farm_collection_ids }"
                >
                    <el-option
                        v-for="collection in availableFarmCollections"
                        :key="collection.id"
                        :label="(collection.collection_code || 'Collection') + ' · #' + collection.id + ' · ' + (collection.farm?.name || 'Farm not recorded')"
                        :value="collection.id"
                    />
                </el-select>
                <span v-if="form.errors.farm_collection_ids" class="afc-field__error">{{ form.errors.farm_collection_ids }}</span>
                <span v-else-if="!availableFarmCollections.length" class="afc-field__hint">No collections with remaining quantity are available for this batch.</span>
            </div>

            <div v-if="selectedFarmCollections.length" class="afc-selected-list">
                <div v-for="collection in selectedFarmCollections" :key="collection.id" class="afc-selected-item">
                    <div class="afc-selected-item__text">
                        <strong>{{ collection.collection_code || `Collection #${collection.id}` }}</strong>
                        <span>{{ collection.farm?.name || 'Farm not recorded' }} · {{ Number(collection.available_quantity ?? collection.quantity ?? 0).toLocaleString() }} {{ collection.unit || '' }} available</span>
                    </div>
                    <div class="afc-selected-item__allocation">
                        <el-input-number v-model="form.allocation_quantities[collection.id]" :min="0.001" :max="Number(collection.available_quantity ?? collection.quantity ?? 0)" :precision="3" controls-position="right" />
                        <span>{{ collection.unit }}</span>
                        <template v-if="needsMeasuredWeight(collection)">
                            <el-input-number v-model="form.allocation_measured_kg[collection.id]" :min="0.001" :precision="3" controls-position="right" placeholder="Measured kg" />
                            <span>kg measured</span>
                        </template>
                    </div>
                    <button type="button" :aria-label="`Remove ${collection.collection_code || 'collection'}`" @click="removeFarmCollection(collection.id)">
                        <el-icon :size="14"><Close /></el-icon>
                    </button>
                </div>
            </div>
            <span v-if="allocationError" class="afc-field__error">{{ allocationError }}</span>
            <div v-if="outputExceedsInput" class="afc-field afc-yield-note">
                <label class="afc-field__label">Reason output exceeds measured input</label>
                <el-input v-model="form.yield_adjustment_reason" type="textarea" :rows="2" placeholder="Explain the measured output difference" />
                <span v-if="form.errors.yield_adjustment_reason" class="afc-field__error">{{ form.errors.yield_adjustment_reason }}</span>
            </div>
        </div>

        <template #footer>
            <div class="afc-modal__footer">
                <button type="button" class="afc-btn-primary" :disabled="form.processing || !form.farm_collection_ids.length" @click="submit">
                    {{ form.processing ? 'Adding…' : 'Add Collections' }}
                </button>
            </div>
        </template>
    </el-dialog>
</template>

<style>
/* ── App theme (see reference_ui_md_design_system memory) ─────────────── */
.el-dialog.afc-modal {
    --el-dialog-padding-primary: 0;
    border-radius: 6px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.18);
    font-family: 'Inter', system-ui, sans-serif;
}
.el-dialog.afc-modal .el-dialog__header { padding: 0; margin: 0; }
.el-dialog.afc-modal .el-dialog__body { padding: 0; }
.el-dialog.afc-modal .el-dialog__footer { padding: 0; }
</style>

<style scoped>
.afc-modal__head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 24px;
    background: #fff;
    border-bottom: 1px solid #E5E7EB;
}
.afc-modal__head-icon {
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
.afc-modal__head-text { flex: 1; min-width: 0; }
.afc-modal__eyebrow {
    font-size: 0.625rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #6F7677;
    margin-bottom: 1px;
}
.afc-modal__title { font-size: 1.0625rem; font-weight: 700; color: #121516; letter-spacing: -0.01em; }
.afc-modal__close {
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
.afc-modal__close:hover { background: #E5E7EB; color: #121516; }

.afc-modal__body { padding: 22px 24px; }

.afc-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.afc-field__label { font-size: 12px; font-weight: 600; color: #121516; }
.afc-field__error { font-size: 12px; font-weight: 500; color: #F85149; line-height: 1.4; }
.afc-field__hint { font-size: 12px; font-weight: 500; color: #6F7677; line-height: 1.4; }
.afc-yield-note { margin-top: 12px; }

.afc-input { width: 100%; }
.afc-input :deep(.el-input__wrapper) { border-radius: 6px; }
.afc-input--error :deep(.el-input__wrapper) { box-shadow: 0 0 0 1.5px #F85149 inset !important; }

.afc-selected-list { display: grid; gap: 7px; margin-top: 13px; }
.afc-selected-item { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 10px; border: 1px solid #E5E7EB; border-radius: 6px; background: #F9FAFB; }
.afc-selected-item__text { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.afc-selected-item__text strong { color: #145C42; font-size: 12px; }
.afc-selected-item__text span { overflow: hidden; color: #6F7677; font-size: 11px; text-overflow: ellipsis; white-space: nowrap; }
.afc-selected-item__allocation { display: flex; align-items: center; flex-wrap: wrap; gap: 5px; }
.afc-selected-item__allocation :deep(.el-input-number) { width: 118px; }
.afc-selected-item__allocation span { color: #4B5457; font-size: 10px; white-space: nowrap; }
.afc-selected-item > button { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border: 0; border-radius: 5px; background: #EEF2F0; color: #4B5457; cursor: pointer; }
.afc-selected-item > button:hover { background: #E5E7EB; color: #121516; }

.afc-modal__footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 16px 24px;
    background: #F5F6F7;
    border-top: 1px solid #E5E7EB;
}
.afc-btn-primary {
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
.afc-btn-primary:hover:not(:disabled) { opacity: 0.88; }
.afc-btn-primary:disabled { opacity: 0.5; cursor: default; }
.afc-btn-outline {
    display: inline-flex; align-items: center; justify-content: center;
    height: 36px; padding: 0 16px;
    background: #fff;
    border: 1px solid #E5E7EB;
    color: #121516;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease;
}
.afc-btn-outline:hover { background: #F5F6F7; }
</style>
