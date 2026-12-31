<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    batch: { type: Object, default: null },
    processingMethods: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue']);
const visible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

function emptyForm() {
    return {
        lot_number: '',
        lot_name: '',
        allocation_kg: Number(props.batch?.available_for_lot_kg ?? props.batch?.net_weight_kg ?? 0),
        quantity_bags: '',
        bag_weight_kg: '',
        grade: '',
        process: props.processingMethods.includes(props.batch?.processing_method) ? props.batch.processing_method : '',
        packaging_type: '',
        quality_score: props.batch?.cup_score || '',
        price: props.batch?.price ?? 0,
        notes: '',
    };
}

const form = useForm(emptyForm());
const remainingKg = computed(() => Number(props.batch?.available_for_lot_kg ?? props.batch?.net_weight_kg ?? 0));
const remainingAfterAllocation = computed(() => Math.max(remainingKg.value - Number(form.allocation_kg || 0), 0));

watch(() => props.modelValue, (isOpen) => {
    if (!isOpen) return;
    form.defaults(emptyForm());
    form.reset();
    form.clearErrors();
});

function close() {
    if (!form.processing) visible.value = false;
}

function submit() {
    if (!props.batch?.id || form.processing) return;

    form.post(route('batch.store-lot', props.batch.id), {
        preserveScroll: true,
        onSuccess: () => {
            visible.value = false;
            ElNotification({
                title: 'Lot created',
                message: 'The lot was created from this batch.',
                type: 'success',
            });
        },
    });
}
</script>

<template>
    <el-dialog
        v-model="visible"
        title="Create lot"
        width="min(680px, calc(100vw - 2rem))"
        align-center
        destroy-on-close
        :close-on-click-modal="false"
        :close-on-press-escape="!form.processing"
        :show-close="!form.processing"
    >
        <form class="clb-form" @submit.prevent="submit">
            <div class="clb-source">
                <div class="clb-source__icon"><i class="bi bi-box-seam" aria-hidden="true"></i></div>
                <div class="clb-source__copy">
                    <strong>{{ batch?.batch_number || 'Selected batch' }}</strong>
                    <span>{{ batch?.variety || 'Coffee variety not recorded' }}<template v-if="batch?.warehouse_location"> · {{ batch.warehouse_location }}</template></span>
                </div>
                <div class="clb-source__weight">
                    <small>Available</small>
                    <strong>{{ remainingKg.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }} kg</strong>
                </div>
            </div>
            <p v-if="form.errors.batch" class="clb-error">{{ form.errors.batch }}</p>

            <div class="clb-grid">
                <label class="clb-field">
                    <span>Lot code <b>*</b></span>
                    <el-input v-model="form.lot_number" placeholder="e.g. LOT-2026-001" :disabled="form.processing" />
                    <small v-if="form.errors.lot_number" class="clb-error">{{ form.errors.lot_number }}</small>
                </label>
                <label class="clb-field">
                    <span>Lot name</span>
                    <el-input v-model="form.lot_name" placeholder="Optional name" :disabled="form.processing" />
                    <small v-if="form.errors.lot_name" class="clb-error">{{ form.errors.lot_name }}</small>
                </label>
                <label class="clb-field">
                    <span>Weight to allocate (kg) <b>*</b></span>
                    <el-input-number v-model="form.allocation_kg" :min="0.01" :max="remainingKg" :precision="2" controls-position="right" class="clb-control" :disabled="form.processing" />
                    <small v-if="form.errors.allocation_kg" class="clb-error">{{ form.errors.allocation_kg }}</small>
                </label>
                <label class="clb-field">
                    <span>Number of bags <b>*</b></span>
                    <el-input-number v-model="form.quantity_bags" :min="1" :precision="0" controls-position="right" class="clb-control" :disabled="form.processing" />
                    <small v-if="form.errors.quantity_bags" class="clb-error">{{ form.errors.quantity_bags }}</small>
                </label>
                <label class="clb-field">
                    <span>Weight per bag (kg) <b>*</b></span>
                    <el-input-number v-model="form.bag_weight_kg" :min="1" :precision="2" controls-position="right" class="clb-control" :disabled="form.processing" />
                    <small v-if="form.errors.bag_weight_kg" class="clb-error">{{ form.errors.bag_weight_kg }}</small>
                </label>
                <label class="clb-field">
                    <span>Grade <b>*</b></span>
                    <el-input v-model="form.grade" placeholder="Enter recorded grade" :disabled="form.processing" />
                    <small v-if="form.errors.grade" class="clb-error">{{ form.errors.grade }}</small>
                </label>
                <label class="clb-field">
                    <span>Processing method <b>*</b></span>
                    <el-select v-model="form.process" filterable placeholder="Select method" class="clb-control" :disabled="form.processing">
                        <el-option v-for="method in processingMethods" :key="method" :label="method" :value="method" />
                    </el-select>
                    <small v-if="form.errors.process" class="clb-error">{{ form.errors.process }}</small>
                </label>
                <label class="clb-field">
                    <span>Packaging <b>*</b></span>
                    <el-select v-model="form.packaging_type" placeholder="Select packaging" class="clb-control" :disabled="form.processing">
                        <el-option label="GrainPro" value="GrainPro" />
                        <el-option label="Jute Only" value="Jute Only" />
                        <el-option label="Vacuum" value="Vacuum" />
                    </el-select>
                    <small v-if="form.errors.packaging_type" class="clb-error">{{ form.errors.packaging_type }}</small>
                </label>
                <label class="clb-field">
                    <span>Quality score</span>
                    <el-input-number v-model="form.quality_score" :min="0" :max="100" :precision="2" controls-position="right" class="clb-control" :disabled="form.processing" />
                    <small v-if="form.errors.quality_score" class="clb-error">{{ form.errors.quality_score }}</small>
                </label>
                <label class="clb-field">
                    <span>Price <b>*</b></span>
                    <el-input-number v-model="form.price" :min="0" :precision="2" controls-position="right" class="clb-control" :disabled="form.processing" />
                    <small v-if="form.errors.price" class="clb-error">{{ form.errors.price }}</small>
                </label>
                <label class="clb-field clb-field--wide">
                    <span>Notes</span>
                    <el-input v-model="form.notes" type="textarea" :rows="2" placeholder="Optional lot notes" :disabled="form.processing" />
                    <small v-if="form.errors.notes" class="clb-error">{{ form.errors.notes }}</small>
                </label>
            </div>

            <div class="clb-summary">
                <span>{{ Number(form.allocation_kg || 0).toLocaleString(undefined, { maximumFractionDigits: 2 }) }} kg allocated</span>
                <span>{{ remainingAfterAllocation.toLocaleString(undefined, { maximumFractionDigits: 2 }) }} kg remains in batch</span>
            </div>

            <div class="clb-actions">
                <el-button :disabled="form.processing" @click="close">Cancel</el-button>
                <el-button type="primary" native-type="submit" :loading="form.processing">Create lot</el-button>
            </div>
        </form>
    </el-dialog>
</template>

<style scoped>
.clb-form { display: flex; flex-direction: column; gap: 14px; }
.clb-source { display: flex; align-items: center; gap: 10px; padding: 10px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-low); }
.clb-source__icon { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-lowest); color: var(--dp-primary); }
.clb-source__copy { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 3px; }
.clb-source__copy strong { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .75rem; }
.clb-source__copy span, .clb-source__weight small { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.clb-source__weight { display: flex; flex-direction: column; align-items: flex-end; gap: 3px; white-space: nowrap; }
.clb-source__weight strong { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .75rem; }
.clb-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.clb-field { display: flex; min-width: 0; flex-direction: column; gap: 5px; color: var(--dp-on-surface); font-size: .75rem; font-weight: 650; }
.clb-field > span b { color: var(--dp-error); }
.clb-field--wide { grid-column: 1 / -1; }
.clb-control { width: 100%; }
.clb-error { margin: 0; color: var(--dp-error); font-size: .6875rem; font-weight: 500; }
.clb-summary { display: flex; justify-content: space-between; gap: 8px; padding: 9px 10px; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: .6875rem; }
.clb-actions { display: flex; justify-content: flex-end; gap: 8px; padding-top: 4px; }
@media (max-width: 560px) { .clb-grid { grid-template-columns: 1fr; } .clb-field--wide { grid-column: auto; } .clb-source { align-items: flex-start; flex-wrap: wrap; } .clb-source__weight { margin-left: 44px; align-items: flex-start; } .clb-summary { flex-direction: column; } }
</style>
