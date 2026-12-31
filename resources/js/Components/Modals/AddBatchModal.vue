<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { Box, Close, DataLine, Remove, TrendCharts } from '@element-plus/icons-vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    inventoryContext: { type: Boolean, default: false },
    processOptions: { type: Array, default: () => [] },
    varietyOptions: { type: Array, default: () => [] },
    dryingMethodOptions: { type: Array, default: () => [] },
    currencyOptions: { type: Array, default: () => [] },
    millingOptions: { type: Array, default: () => [] },
    availableFarmCollections: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue']);

const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

function emptyForm() {
    return {
        variety: '',
        farm_collection_ids: [],
        allocation_quantities: {},
        allocation_measured_kg: {},
        warehouse_location: '',
        quantity_bags: '',
        net_weight_kg: '',
        price: '',
        currency: 'USD',
        moisture_content: '',
        processing_date: '',
        processing_method: '',
        drying_method: '',
        drying_duration: '',
        milling_status: '',
        screen_size: '',
        defect_count: '',
        cup_score: '',
        notes: '',
        yield_adjustment_reason: '',
    };
}

const form = useForm(emptyForm());
const selectedFarmCollections = computed(() => props.availableFarmCollections.filter((collection) => form.farm_collection_ids.includes(collection.id)));
const allocationError = computed(() => form.errors.collection_allocations || Object.entries(form.errors).find(([key]) => key.startsWith('collection_allocations.'))?.[1]);
const measuredInputKg = computed(() => {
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
const outputExceedsInput = computed(() => measuredInputKg.value !== null && Number(form.net_weight_kg || 0) > measuredInputKg.value + 0.005);
const needsMeasuredWeight = (collection) => !['kg', 'kilogram', 'kilograms', 'lbs', 'lb', 'pound', 'pounds', 'mt', 'tonne', 'tonnes', 'metric tonne', 'metric tonnes'].includes(String(collection.unit || '').toLowerCase());

watch(() => form.farm_collection_ids, (ids) => {
    const remaining = { ...form.allocation_quantities };
    ids.forEach((id) => {
        const collection = props.availableFarmCollections.find((item) => item.id === id);
        if (collection && remaining[id] === undefined) remaining[id] = Number(collection.available_quantity ?? collection.quantity ?? 0);
    });
    form.allocation_quantities = Object.fromEntries(Object.entries(remaining).filter(([id]) => ids.includes(Number(id))));
}, { deep: true });

function removeFarmCollection(id) {
    form.farm_collection_ids = form.farm_collection_ids.filter((selectedId) => selectedId !== id);
}

/* ── Open instantly, reveal the field grid a frame later — see the
   identical comment in AddFarmCollectionModal.vue for why two nested
   requestAnimationFrame calls are used. ────────────────────────────── */
const contentReady = ref(false);

watch(() => props.modelValue, (open) => {
    if (!open) return;
    form.defaults(emptyForm());
    form.reset();
    form.clearErrors();

    contentReady.value = false;
    requestAnimationFrame(() => requestAnimationFrame(() => {
        contentReady.value = true;
    }));
});

function disableFutureDates(date) {
    return date.getTime() > Date.now();
}

function closeDialog() {
    dialogVisible.value = false;
}

function submit() {
    form.transform((data) => {
        const collection_allocations = selectedFarmCollections.value.map((collection) => ({
            farm_collection_id: collection.id,
            input_quantity: Number(data.allocation_quantities[collection.id] || 0),
            input_unit: collection.unit,
            input_weight_kg: needsMeasuredWeight(collection) ? Number(data.allocation_measured_kg[collection.id] || 0) : null,
            allocation_date: data.processing_date || new Date().toISOString().slice(0, 10),
        }));
        const { farm_collection_ids, allocation_quantities, allocation_measured_kg, ...batchData } = data;
        return { ...batchData, collection_allocations };
    });
    form.post(props.inventoryContext ? route('inventory.batches.store') : route('batch.store'), {
        preserveScroll: !props.inventoryContext,
        onSuccess: () => {
            closeDialog();
            ElNotification({ title: 'Batch Created', message: 'The new batch was added.', type: 'success', duration: 3200, offset: 84 });
        },
    });
}
</script>

<template>
    <el-dialog
        v-model="dialogVisible"
        width="min(640px, calc(100vw - 2rem))"
        destroy-on-close
        align-center
        :close-on-click-modal="false"
        :show-close="false"
        class="abm-modal"
    >
        <template #header>
            <div class="abm-modal__head">
                <div class="abm-modal__head-icon">
                    <el-icon :size="18"><Box /></el-icon>
                </div>
                <div class="abm-modal__head-text">
                    <div class="abm-modal__eyebrow">Inventory</div>
                    <div class="abm-modal__title">New Batch</div>
                </div>
                <button type="button" class="abm-modal__close" aria-label="Close" @click="closeDialog">
                    <el-icon :size="14"><Close /></el-icon>
                </button>
            </div>
        </template>

        <div class="abm-modal__body">
            <div v-if="!contentReady" class="abm-loading">
                <span class="abm-loading__spinner"></span>
                <span>Preparing form…</span>
            </div>
            <div v-else class="abm-grid">
                <div class="abm-field abm-field--span2">
                    <label class="abm-field__label">Farm Collections <small>(required)</small></label>
                    <el-select
                        v-model="form.farm_collection_ids"
                        multiple
                        filterable
                        clearable
                        collapse-tags
                        :max-collapse-tags="3"
                        placeholder="Search by collection number or farm"
                        class="abm-input w-100"
                        :class="{ 'abm-input--error': form.errors.farm_collection_ids }"
                    >
                        <el-option
                            v-for="collection in availableFarmCollections"
                            :key="collection.id"
                            :label="(collection.collection_code || 'Collection') + ' · #' + collection.id + ' · ' + (collection.farm?.name || 'Farm not recorded')"
                            :value="collection.id"
                        />
                    </el-select>
                    <span v-if="form.errors.farm_collection_ids" class="abm-field__error">{{ form.errors.farm_collection_ids }}</span>
                    <span v-else-if="!availableFarmCollections.length" class="abm-field__hint">There are no collections with available quantity.</span>
                    <div v-if="selectedFarmCollections.length" class="abm-selected-collections">
                        <div v-for="collection in selectedFarmCollections" :key="collection.id" class="abm-selected-collection">
                            <el-icon class="abm-selected-collection__icon" :size="14"><Box /></el-icon>
                            <div class="abm-selected-collection__identity">
                                <strong>{{ collection.collection_code || `Collection #${collection.id}` }}</strong>
                                <span>{{ collection.farm?.name || 'Farm not recorded' }} · {{ Number(collection.available_quantity ?? collection.quantity ?? 0).toLocaleString() }} {{ collection.unit || '' }} available</span>
                            </div>
                            <button type="button" :aria-label="`Remove ${collection.collection_code || 'collection'}`" @click="removeFarmCollection(collection.id)">
                                <el-icon :size="14"><Close /></el-icon>
                            </button>
                        </div>
                        <div class="abm-yield-summary">
                            <div class="abm-yield-summary__item">
                                <div class="abm-yield-summary__heading"><el-icon><DataLine /></el-icon><span>Measured input</span></div>
                                <strong>{{ measuredInputKg === null ? 'Incomplete' : measuredInputKg.toFixed(3) + ' kg' }}</strong>
                            </div>
                            <div v-if="measuredInputKg !== null && Number(form.net_weight_kg || 0) <= measuredInputKg" class="abm-yield-summary__item">
                                <div class="abm-yield-summary__heading"><el-icon><Remove /></el-icon><span>Processing loss</span></div>
                                <strong>{{ Math.max(measuredInputKg - Number(form.net_weight_kg || 0), 0).toFixed(3) }} kg</strong>
                            </div>
                            <div v-if="measuredInputKg !== null && Number(form.net_weight_kg || 0) <= measuredInputKg" class="abm-yield-summary__item">
                                <div class="abm-yield-summary__heading"><el-icon><TrendCharts /></el-icon><span>Yield</span></div>
                                <strong>{{ measuredInputKg ? ((Number(form.net_weight_kg || 0) / measuredInputKg) * 100).toFixed(2) : '0.00' }}%</strong>
                            </div>
                            <span v-else-if="outputExceedsInput" class="abm-yield-summary__notice">Output exceeds measured input; add a reason below.</span>
                            <span v-if="allocationError" class="abm-field__error">{{ allocationError }}</span>
                        </div>
                    </div>
                </div>
                <template v-for="(collection, index) in selectedFarmCollections" :key="'allocation-' + collection.id">
                    <div class="abm-field abm-field--span2">
                        <label class="abm-field__label">Input quantity <small>· {{ collection.collection_code || `Collection #${collection.id}` }} ({{ collection.unit || 'unit not recorded' }})</small></label>
                        <el-input-number v-model="form.allocation_quantities[collection.id]" :min="0.001" :max="Number(collection.available_quantity ?? collection.quantity ?? 0)" :precision="3" controls-position="right" class="abm-input w-100" />
                        <span v-if="form.errors[`collection_allocations.${index}.input_quantity`]" class="abm-field__error">{{ form.errors[`collection_allocations.${index}.input_quantity`] }}</span>
                    </div>
                    <div v-if="needsMeasuredWeight(collection)" class="abm-field">
                        <label class="abm-field__label">Measured input weight <small>· {{ collection.collection_code || `Collection #${collection.id}` }}</small></label>
                        <el-input-number v-model="form.allocation_measured_kg[collection.id]" :min="0.001" :precision="3" controls-position="right" placeholder="Measured total kg" class="abm-input w-100" />
                        <span v-if="form.errors[`collection_allocations.${index}.input_weight_kg`]" class="abm-field__error">{{ form.errors[`collection_allocations.${index}.input_weight_kg`] }}</span>
                    </div>
                </template>
                <div class="abm-field abm-field--span2">
                    <div class="abm-field-pair">
                        <div class="abm-field">
                            <label class="abm-field__label">Variety</label>
                            <el-select v-model="form.variety" placeholder="Select variety" filterable class="abm-input w-100" :class="{ 'abm-input--error': form.errors.variety }">
                                <el-option v-for="option in varietyOptions" :key="option" :label="option" :value="option" />
                            </el-select>
                            <span v-if="form.errors.variety" class="abm-field__error">{{ form.errors.variety }}</span>
                        </div>
                        <div class="abm-field">
                            <label class="abm-field__label">Quantity (bags)</label>
                            <el-input-number v-model="form.quantity_bags" :min="1" class="abm-input w-100" :class="{ 'abm-input--error': form.errors.quantity_bags }" />
                            <span v-if="form.errors.quantity_bags" class="abm-field__error">{{ form.errors.quantity_bags }}</span>
                        </div>
                    </div>
                </div>
                <div class="abm-field abm-field--span2">
                    <label class="abm-field__label">Warehouse Location</label>
                    <el-input v-model="form.warehouse_location" placeholder="e.g. Kampala Central Warehouse" class="abm-input" :class="{ 'abm-input--error': form.errors.warehouse_location }" />
                    <span v-if="form.errors.warehouse_location" class="abm-field__error">{{ form.errors.warehouse_location }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Net Weight (kg)</label>
                    <el-input-number v-model="form.net_weight_kg" :min="1" :precision="2" class="abm-input w-100" :class="{ 'abm-input--error': form.errors.net_weight_kg }" />
                    <span v-if="form.errors.net_weight_kg" class="abm-field__error">{{ form.errors.net_weight_kg }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Price</label>
                    <el-input-number v-model="form.price" :min="0" :precision="2" class="abm-input w-100" :class="{ 'abm-input--error': form.errors.price }" />
                    <span v-if="form.errors.price" class="abm-field__error">{{ form.errors.price }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Currency</label>
                    <el-select v-model="form.currency" placeholder="Select currency" filterable class="abm-input w-100" :class="{ 'abm-input--error': form.errors.currency }">
                        <el-option v-for="option in currencyOptions" :key="option" :label="option" :value="option" />
                    </el-select>
                    <span v-if="form.errors.currency" class="abm-field__error">{{ form.errors.currency }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Moisture Content % <small>(optional)</small></label>
                    <el-input-number v-model="form.moisture_content" :min="0" :max="100" :precision="2" class="abm-input w-100" :class="{ 'abm-input--error': form.errors.moisture_content }" />
                    <span v-if="form.errors.moisture_content" class="abm-field__error">{{ form.errors.moisture_content }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Processing Date</label>
                    <el-date-picker v-model="form.processing_date" type="date" value-format="YYYY-MM-DD" placeholder="Select date" :disabled-date="disableFutureDates" class="abm-input w-100" :class="{ 'abm-input--error': form.errors.processing_date }" />
                    <span v-if="form.errors.processing_date" class="abm-field__error">{{ form.errors.processing_date }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Processing Method</label>
                    <el-select v-model="form.processing_method" placeholder="Select processing method" filterable class="abm-input w-100" :class="{ 'abm-input--error': form.errors.processing_method }">
                        <el-option v-for="option in processOptions" :key="option" :label="option" :value="option" />
                    </el-select>
                    <span v-if="form.errors.processing_method" class="abm-field__error">{{ form.errors.processing_method }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Drying Method</label>
                    <el-select v-model="form.drying_method" placeholder="Select drying method" filterable class="abm-input w-100" :class="{ 'abm-input--error': form.errors.drying_method }">
                        <el-option v-for="option in dryingMethodOptions" :key="option" :label="option" :value="option" />
                    </el-select>
                    <span v-if="form.errors.drying_method" class="abm-field__error">{{ form.errors.drying_method }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Drying Duration (days) <small>(optional)</small></label>
                    <el-input-number v-model="form.drying_duration" :min="0" class="abm-input w-100" :class="{ 'abm-input--error': form.errors.drying_duration }" />
                    <span v-if="form.errors.drying_duration" class="abm-field__error">{{ form.errors.drying_duration }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Milling Status <small>(optional)</small></label>
                    <el-select v-model="form.milling_status" placeholder="Select milling status" clearable filterable class="abm-input w-100" :class="{ 'abm-input--error': form.errors.milling_status }">
                        <el-option v-for="option in millingOptions" :key="option" :label="option" :value="option" />
                    </el-select>
                    <span v-if="form.errors.milling_status" class="abm-field__error">{{ form.errors.milling_status }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Screen Size <small>(optional)</small></label>
                    <el-input v-model="form.screen_size" placeholder="e.g. 18" class="abm-input" :class="{ 'abm-input--error': form.errors.screen_size }" />
                    <span v-if="form.errors.screen_size" class="abm-field__error">{{ form.errors.screen_size }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Defect Count <small>(optional)</small></label>
                    <el-input-number v-model="form.defect_count" :min="0" class="abm-input w-100" :class="{ 'abm-input--error': form.errors.defect_count }" />
                    <span v-if="form.errors.defect_count" class="abm-field__error">{{ form.errors.defect_count }}</span>
                </div>
                <div class="abm-field">
                    <label class="abm-field__label">Cup Score <small>(optional)</small></label>
                    <el-input-number v-model="form.cup_score" :min="0" :max="100" :precision="2" class="abm-input w-100" :class="{ 'abm-input--error': form.errors.cup_score }" />
                    <span v-if="form.errors.cup_score" class="abm-field__error">{{ form.errors.cup_score }}</span>
                </div>
                <div class="abm-field abm-field--span2">
                    <label class="abm-field__label">Notes <small>(optional)</small></label>
                    <el-input v-model="form.notes" type="textarea" :rows="2" class="abm-input" :class="{ 'abm-input--error': form.errors.notes }" />
                    <span v-if="form.errors.notes" class="abm-field__error">{{ form.errors.notes }}</span>
                </div>
                <div v-if="outputExceedsInput" class="abm-field abm-field--span2">
                    <label class="abm-field__label">Reason output exceeds input</label>
                    <el-input v-model="form.yield_adjustment_reason" type="textarea" :rows="2" placeholder="Explain the measured output difference" class="abm-input" :class="{ 'abm-input--error': form.errors.yield_adjustment_reason }" />
                    <span v-if="form.errors.yield_adjustment_reason" class="abm-field__error">{{ form.errors.yield_adjustment_reason }}</span>
                </div>
            </div>
        </div>

        <template #footer>
            <div class="abm-modal__footer">
                <button type="button" class="abm-btn-primary" :disabled="form.processing || !contentReady" @click="submit">
                    {{ form.processing ? 'Saving…' : 'Save Batch' }}
                </button>
            </div>
        </template>
    </el-dialog>
</template>

<style>
.el-dialog.abm-modal {
    --el-dialog-padding-primary: 0;
    border-radius: 6px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.18);
    font-family: 'Inter', system-ui, sans-serif;
}
.el-dialog.abm-modal .el-dialog__header { padding: 0; margin: 0; }
.el-dialog.abm-modal .el-dialog__body { padding: 0; }
.el-dialog.abm-modal .el-dialog__footer { padding: 0; }
</style>

<style scoped>
.abm-modal__head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 24px;
    background: #fff;
    border-bottom: 1px solid #E5E7EB;
}
.abm-modal__head-icon {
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
.abm-modal__head-text { flex: 1; min-width: 0; }
.abm-modal__eyebrow {
    font-size: 0.625rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #6F7677;
    margin-bottom: 1px;
}
.abm-modal__title { font-size: 1.0625rem; font-weight: 700; color: #121516; letter-spacing: -0.01em; }
.abm-modal__close {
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
.abm-modal__close:hover { background: #E5E7EB; color: #121516; }
.abm-selected-collections { display: grid; gap: 6px; margin-top: 8px; padding: 8px; border: 1px solid #E5E7EB; border-radius: 6px; background: #F8FAFC; }
.abm-selected-collection { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; padding: 5px 2px; border-bottom: 1px solid #E5E7EB; }
.abm-selected-collection__icon { flex: 0 0 auto; color: #145C42; }
.abm-selected-collection__identity { display: flex; min-width: 0; flex: 1; flex-direction: column; align-items: flex-start; gap: 2px; text-align: left; }
.abm-yield-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px 12px; padding: 8px 2px 2px; }
.abm-yield-summary__item { display: flex; min-width: 0; flex-direction: column; align-items: flex-start; gap: 2px; color: #145C42; }
.abm-yield-summary__heading { display: flex; align-items: center; gap: 5px; }
.abm-yield-summary__heading span { color: #6F7677; font-size: 10px; line-height: 1.25; }
.abm-yield-summary__item strong { color: #121516; font-size: 11px; font-weight: 650; line-height: 1.25; }
.abm-yield-summary__notice { grid-column: 1 / -1; }
.abm-selected-collection__identity strong { color: #145C42; font-size: 11px; }
.abm-selected-collection__identity span { overflow: hidden; color: #6B7280; font-size: 10px; text-overflow: ellipsis; white-space: nowrap; }
.abm-selected-collection > button { display: grid; width: 26px; height: 26px; flex: 0 0 26px; place-items: center; border: 0; border-radius: 5px; background: #EEF2F0; color: #4B5563; cursor: pointer; }
.abm-selected-collection > button:hover { background: #E5E7EB; color: #111827; }

.abm-modal__body { padding: 22px 24px 8px; max-height: 72vh; overflow-y: auto; }

.abm-loading { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; padding: 56px 24px; color: #6F7677; font-size: 13px; font-weight: 500; }
.abm-loading__spinner { width: 26px; height: 26px; border-radius: 50%; border: 2.5px solid #E5E7EB; border-top-color: #121516; animation: abm-spin 0.7s linear infinite; }
@keyframes abm-spin { to { transform: rotate(360deg); } }

.abm-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.abm-field { display: flex; flex-direction: column; gap: 5px; min-width: 0; margin-bottom: 3px; }
.abm-field--span2 { grid-column: span 2; }
.abm-field-pair { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }

.abm-field__label { font-size: 11px; font-weight: 650; color: #121516; line-height: 1.35; }
.abm-field__label small { font-weight: 500; color: #6F7677; text-transform: none; }
.abm-field__error { font-size: 11px; font-weight: 500; color: #F85149; line-height: 1.35; }

.abm-input { width: 100%; }
.abm-input :deep(.el-input__wrapper),
.abm-input :deep(.el-select__wrapper) { min-height: 36px; border-radius: 6px; }
.abm-input :deep(.el-input__wrapper) { min-height: 36px; padding: 0 10px; border-radius: 6px; }
.abm-input :deep(.el-input__inner) { height: 34px; font-size: 13px; }
.abm-input :deep(.el-textarea__inner) { padding: 8px 10px; border-radius: 6px; font-size: 13px; }
.abm-input--error :deep(.el-input__wrapper),
.abm-input--error :deep(.el-select__wrapper),
.abm-input--error :deep(.el-textarea__inner) { box-shadow: 0 0 0 1.5px #F85149 inset !important; }

.abm-modal__footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 16px 24px;
    background: #F5F6F7;
    border-top: 1px solid #E5E7EB;
}
.abm-btn-primary {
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
.abm-btn-primary:hover { opacity: 0.88; }
.abm-btn-primary:disabled { opacity: 0.5; cursor: default; }

@media (max-width: 640px) {
    .abm-grid { grid-template-columns: 1fr; }
    .abm-field--span2 { grid-column: auto; }
    .abm-field-pair { grid-template-columns: 1fr; gap: 10px; }
    .abm-yield-summary { grid-template-columns: 1fr; gap: 5px; }
}
</style>
