<script setup>
import { computed, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Box, Close, DataLine, Document, Location, OfficeBuilding, Remove, TrendCharts } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import InputError from '@/Components/InputError.vue';
import SubmitButton from '@/Components/Button/SubmitButton.vue';

const props = defineProps({
    availableFarmCollections: { type: Array, default: () => [] },
});

const page = usePage();

const form = useForm({
    farm_collection_ids: [],
    allocation_quantities: {},
    allocation_measured_kg: {},
    variety: '',
    warehouse_location: '',
    quantity_bags: '',
    net_weight_kg: '',
    price: '',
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
});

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
    const quantities = { ...form.allocation_quantities };
    ids.forEach((id) => {
        const collection = props.availableFarmCollections.find((item) => item.id === id);
        if (collection && quantities[id] === undefined) quantities[id] = Number(collection.available_quantity ?? collection.quantity ?? 0);
    });
    form.allocation_quantities = Object.fromEntries(Object.entries(quantities).filter(([id]) => ids.includes(Number(id))));
}, { deep: true });
const removeFarmCollection = (id) => { form.farm_collection_ids = form.farm_collection_ids.filter((selectedId) => selectedId !== id); };

const successMessage = computed(() => page.props.flash?.success ?? '');
const hasErrors = computed(() => Object.keys(form.errors).length > 0);

const processingMethods = ['Washed', 'Natural', 'Honey', 'Anaerobic', 'Semi-washed'];
const dryingMethods = ['Raised beds', 'Patio', 'Mechanical dryer', 'Greenhouse'];
const millingStatuses = ['Pending', 'In milling', 'Milled', 'Ready for grading'];

const submit = () => {
    form.transform((data) => ({
        ...Object.fromEntries(Object.entries(data).filter(([key]) => !['farm_collection_ids', 'allocation_quantities', 'allocation_measured_kg'].includes(key))),
        collection_allocations: selectedFarmCollections.value.map((collection) => ({
            farm_collection_id: collection.id,
            input_quantity: Number(data.allocation_quantities[collection.id] || 0),
            input_unit: collection.unit,
            input_weight_kg: needsMeasuredWeight(collection) ? Number(data.allocation_measured_kg[collection.id] || 0) : null,
            allocation_date: data.processing_date || new Date().toISOString().slice(0, 10),
        })),
    }));
    form.post(route('batch.store'), {
        preserveScroll: 'errors',
        onSuccess: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <MainLayout title="Add Batch">
        <Head title="Add Batch" />

        <div class="space-y-4">
            <section class="rounded-xl border border-[#EEF2F0] bg-white px-4 py-3 sm:px-5">
                <div class="flex flex-col gap-1.5">
                    <h1 class="font-display text-[18px] font-bold leading-tight text-[#111827]">Add Batch</h1>
                    <p class="max-w-2xl text-[13px] leading-relaxed text-[#6B7280]">
                        Register a warehouse batch against an existing lot and capture the operational details needed for inventory and settlement.
                    </p>
                </div>

            </section>

            <section class="grid gap-4 xl:grid-cols-[minmax(0,1.55fr)_320px]">
                <div class="rounded-xl border border-[#EEF2F0] bg-white px-4 py-4 sm:px-5 sm:py-5">
                    <form class="batch-create-form space-y-4" @submit.prevent="submit">
                        <div class="grid gap-3 md:grid-cols-2">
                            <div class="md:col-span-2">
                                <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Farm collections <span class="text-red-500">*</span></label>
                                <el-select v-model="form.farm_collection_ids" multiple filterable clearable collapse-tags :max-collapse-tags="3" placeholder="Search by collection number or farm" class="!w-full">
                                    <el-option
                                        v-for="collection in availableFarmCollections"
                                        :key="collection.id"
                                        :label="(collection.collection_code || 'Collection') + ' · #' + collection.id + ' · ' + (collection.farm?.name || 'Farm not recorded')"
                                        :value="collection.id"
                                    />
                                </el-select>
                                <InputError class="batch-create-input-error" :message="form.errors.farm_collection_ids" />
                                <p v-if="!availableFarmCollections.length" class="mt-1.5 text-[11px] text-[#6B7280]">No pending, unassigned collections are available.</p>
                                <div v-if="selectedFarmCollections.length" class="mt-2 grid gap-2 rounded-md border border-[#E5E7EB] bg-[#F8FAFC] p-2">
                                    <div v-for="collection in selectedFarmCollections" :key="collection.id" class="flex min-w-0 items-center justify-between gap-3 border-b border-[#E5E7EB] px-1 py-1.5 last:border-0">
                                        <div class="flex min-w-0 items-center gap-2">
                                            <el-icon class="shrink-0 text-[#145C42]" :size="14"><Box /></el-icon>
                                            <span class="flex min-w-0 flex-col items-start text-left">
                                                <strong class="text-[11px] font-bold text-[#145C42]">{{ collection.collection_code || `Collection #${collection.id}` }}</strong>
                                                <span class="truncate text-[10px] text-[#6B7280]">{{ collection.farm?.name || 'Farm not recorded' }} · {{ Number(collection.available_quantity ?? collection.quantity ?? 0).toLocaleString() }} {{ collection.unit || '' }} available</span>
                                            </span>
                                        </div>
                                        <el-button text circle aria-label="Remove collection" @click="removeFarmCollection(collection.id)"><el-icon><Close /></el-icon></el-button>
                                    </div>
                                    <div class="grid grid-cols-1 gap-x-4 gap-y-1.5 border-t border-[#E5E7EB] pt-2 sm:grid-cols-3">
                                        <div class="flex min-w-0 flex-col items-start gap-0.5 text-[#145C42]"><span class="flex items-center gap-1.5"><el-icon :size="13"><DataLine /></el-icon><span class="text-[10px] text-[#6B7280]">Measured input</span></span><strong class="text-[11px] font-semibold text-[#111827]">{{ measuredInputKg === null ? 'Incomplete' : `${measuredInputKg.toFixed(3)} kg` }}</strong></div>
                                        <div v-if="measuredInputKg !== null && Number(form.net_weight_kg || 0) <= measuredInputKg" class="flex min-w-0 flex-col items-start gap-0.5 text-[#8A5B32]"><span class="flex items-center gap-1.5"><el-icon :size="13"><Remove /></el-icon><span class="text-[10px] text-[#6B7280]">Processing loss</span></span><strong class="text-[11px] font-semibold text-[#111827]">{{ Math.max(measuredInputKg - Number(form.net_weight_kg || 0), 0).toFixed(3) }} kg</strong></div>
                                        <div v-if="measuredInputKg !== null && Number(form.net_weight_kg || 0) <= measuredInputKg" class="flex min-w-0 flex-col items-start gap-0.5 text-[#806B2E]"><span class="flex items-center gap-1.5"><el-icon :size="13"><TrendCharts /></el-icon><span class="text-[10px] text-[#6B7280]">Yield</span></span><strong class="text-[11px] font-semibold text-[#111827]">{{ measuredInputKg ? ((Number(form.net_weight_kg || 0) / measuredInputKg) * 100).toFixed(2) : '0.00' }}%</strong></div>
                                        <span v-else-if="outputExceedsInput" class="col-span-full text-[11px] text-[#8A4B08]">Output exceeds measured input; add a reason below.</span>
                                        <InputError class="col-span-full" :message="allocationError" />
                                    </div>
                                </div>
                            </div>
                            <template v-for="(collection, index) in selectedFarmCollections" :key="'allocation-' + collection.id">
                                <div class="md:col-span-2">
                                    <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Input quantity · {{ collection.collection_code || ('Collection #' + collection.id) }} ({{ collection.unit || 'unit not recorded' }})</label>
                                    <el-input-number v-model="form.allocation_quantities[collection.id]" :min="0.001" :max="Number(collection.available_quantity ?? collection.quantity ?? 0)" :precision="3" controls-position="right" class="!w-full" />
                                    <InputError class="batch-create-input-error" :message="form.errors['collection_allocations.' + index + '.input_quantity']" />
                                </div>
                                <div v-if="needsMeasuredWeight(collection)">
                                    <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Measured input weight · {{ collection.collection_code || ('Collection #' + collection.id) }}</label>
                                    <el-input-number v-model="form.allocation_measured_kg[collection.id]" :min="0.001" :precision="3" controls-position="right" placeholder="Measured total kg" class="!w-full" />
                                    <InputError class="batch-create-input-error" :message="form.errors['collection_allocations.' + index + '.input_weight_kg']" />
                                </div>
                            </template>
                            <div class="grid gap-3 md:col-span-2 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-semibold text-[#374151]">Variety <span class="text-red-500">*</span></label>
                                    <el-input v-model="form.variety" placeholder="e.g. Bourbon, Geisha, SL-28" />
                                    <InputError class="batch-create-input-error" :message="form.errors.variety" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-semibold text-[#374151]">Quantity (bags)</label>
                                    <el-input v-model="form.quantity_bags" type="number" min="1" placeholder="e.g. 12" />
                                    <InputError class="batch-create-input-error" :message="form.errors.quantity_bags" />
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Warehouse location</label>
                                <el-input v-model="form.warehouse_location" placeholder="Warehouse or collection point" />
                                <InputError class="batch-create-input-error" :message="form.errors.warehouse_location" />
                            </div>

                            <div>
                                <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Net weight (kg)</label>
                                <el-input v-model="form.net_weight_kg" type="number" min="1" step="0.01" placeholder="e.g. 720" />
                                <InputError class="batch-create-input-error" :message="form.errors.net_weight_kg" />
                            </div>

                            <div>
                                <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Moisture content</label>
                                <el-input v-model="form.moisture_content" type="number" min="0" max="100" step="0.01" placeholder="Optional moisture percentage" />
                                <InputError class="batch-create-input-error" :message="form.errors.moisture_content" />
                            </div>

                            <div>
                                <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Price <span class="text-red-500">*</span></label>
                                <el-input v-model="form.price" type="number" min="0" step="0.01" placeholder="e.g. 2450" />
                                <InputError class="batch-create-input-error" :message="form.errors.price" />
                            </div>
                        </div>

                        <div class="border-t border-[#EEF2F0] pt-5">
                            <div class="mb-4">
                                <h2 class="text-[15px] font-semibold text-[#111827]">Processing details</h2>
                                <p class="mt-1 text-[13px] leading-5 text-[#6B7280]">
                                    Add the quality and processing notes available at intake.
                                </p>
                            </div>

                            <div class="grid gap-3 md:grid-cols-2">
                                <div class="batch-create-field">
                                    <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Processing date <span class="text-red-500">*</span></label>
                                    <div class="batch-create-control-row">
                                        <el-date-picker
                                            v-model="form.processing_date"
                                            type="date"
                                            value-format="YYYY-MM-DD"
                                            placeholder="Select date"
                                            class="batch-create-date-picker !w-full"
                                        />
                                    </div>
                                    <div v-if="form.errors.processing_date" class="batch-create-date-error-slot">
                                        <InputError :message="form.errors.processing_date" />
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Processing method <span class="text-red-500">*</span></label>
                                    <el-select v-model="form.processing_method" clearable filterable placeholder="Select method" class="!w-full">
                                        <el-option
                                            v-for="method in processingMethods"
                                            :key="method"
                                            :label="method"
                                            :value="method"
                                        />
                                    </el-select>
                                    <InputError class="batch-create-input-error" :message="form.errors.processing_method" />
                                </div>

                                <div>
                                    <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Drying method <span class="text-red-500">*</span></label>
                                    <el-select v-model="form.drying_method" clearable filterable placeholder="Select drying method" class="!w-full">
                                        <el-option
                                            v-for="method in dryingMethods"
                                            :key="method"
                                            :label="method"
                                            :value="method"
                                        />
                                    </el-select>
                                    <InputError class="batch-create-input-error" :message="form.errors.drying_method" />
                                </div>

                                <div>
                                    <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Drying duration (days)</label>
                                    <el-input v-model="form.drying_duration" type="number" min="0" placeholder="e.g. 14" />
                                    <InputError class="batch-create-input-error" :message="form.errors.drying_duration" />
                                </div>

                                <div>
                                    <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Milling status</label>
                                    <el-select v-model="form.milling_status" clearable filterable placeholder="Select status" class="!w-full">
                                        <el-option
                                            v-for="status in millingStatuses"
                                            :key="status"
                                            :label="status"
                                            :value="status"
                                        />
                                    </el-select>
                                    <InputError class="batch-create-input-error" :message="form.errors.milling_status" />
                                </div>

                                <div>
                                    <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Screen size</label>
                                    <el-input v-model="form.screen_size" placeholder="e.g. 16/18" />
                                    <InputError class="batch-create-input-error" :message="form.errors.screen_size" />
                                </div>

                                <div>
                                    <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Defect count</label>
                                    <el-input v-model="form.defect_count" type="number" min="0" placeholder="e.g. 8" />
                                    <InputError class="batch-create-input-error" :message="form.errors.defect_count" />
                                </div>

                                <div>
                                    <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Cup score</label>
                                    <el-input v-model="form.cup_score" type="number" min="0" max="100" step="0.01" placeholder="e.g. 86.75" />
                                    <InputError class="batch-create-input-error" :message="form.errors.cup_score" />
                                </div>
                            </div>

                        </div>

                        <div>
                            <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Notes</label>
                            <el-input
                                v-model="form.notes"
                                type="textarea"
                                resize="vertical"
                                placeholder="Add warehouse, quality, or traceability notes"
                            />
                            <InputError class="batch-create-input-error" :message="form.errors.notes" />
                        </div>

                        <div v-if="outputExceedsInput">
                            <label class="mb-2 block text-[12px] font-semibold text-[#374151]">Reason output exceeds measured input</label>
                            <el-input v-model="form.yield_adjustment_reason" type="textarea" :rows="2" placeholder="Explain the measured output difference" />
                            <InputError :message="form.errors.yield_adjustment_reason" />
                        </div>

                        <div class="flex justify-end pt-1">
                            <SubmitButton :loading="form.processing" :full-width="false">
                                Save Batch
                            </SubmitButton>
                        </div>
                    </form>
                </div>

                <aside class="rounded-xl border border-[#EEF2F0] bg-white px-4 py-4 sm:px-5">
                    <div class="space-y-4">
                        <div class="rounded-xl border border-[#E8F0EB] bg-[#F8FBF9] p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#6B7280]">
                                        Batch Intake
                                    </p>
                                    <h2 class="mt-1 text-[18px] font-semibold leading-tight text-[#111827]">
                                        Warehouse Batch Registration
                                    </h2>
                                </div>

                                <div class="flex h-11 w-11 items-center justify-center rounded-full bg-[#0F5D3B] text-white">
                                    <el-icon :size="18"><Box /></el-icon>
                                </div>
                            </div>

                            <div class="mt-3 flex items-center gap-2 text-[13px] text-[#4B5563]">
                                <el-icon class="text-[#0F5D3B]"><Location /></el-icon>
                                <span>{{ form.warehouse_location || 'Warehouse location pending' }}</span>
                            </div>

                            <div class="mt-2 flex items-center gap-2 text-[13px] text-[#4B5563]">
                                <el-icon class="text-[#0F5D3B]"><Document /></el-icon>
                                <span>Batch number auto-generated on save</span>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div
                                v-for="item in [
                                    { label: 'Warehouse', value: form.warehouse_location || 'Not set' },
                                    { label: 'Variety', value: form.variety || 'Not set' },
                                    { label: 'Net Weight', value: form.net_weight_kg ? `${form.net_weight_kg} kg` : 'Not set' },
                                    { label: 'Price', value: form.price ? `$${form.price}` : 'Not set' },
                                    { label: 'Cup Score', value: form.cup_score || 'Pending test' },
                                ]"
                                :key="item.label"
                                class="rounded-lg border border-[#EEF2F0] px-3.5 py-3"
                            >
                                <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#6B7280]">
                                    <el-icon class="text-[#0F5D3B]">
                                        <OfficeBuilding v-if="item.label === 'Warehouse'" />
                                        <Document v-else-if="item.label === 'Variety'" />
                                        <Location v-else-if="item.label === 'Net Weight'" />
                                        <Document v-else />
                                    </el-icon>
                                    <span>{{ item.label }}</span>
                                </div>
                                <p class="mt-1.5 text-[14px] font-semibold leading-6 text-[#111827]">
                                    {{ item.value }}
                                </p>
                            </div>
                        </div>

                        <div class="rounded-lg border border-dashed border-[#D1D5DB] bg-[#FAFAFA] px-3.5 py-3.5">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[#6B7280]">
                                Batch Intake Guide
                            </p>
                            <ul class="mt-2.5 space-y-2 text-[13px] leading-5 text-[#4B5563]">
                                <li>Use a unique batch number for warehouse and logistics traceability.</li>
                                <li>Capture warehouse location clearly so storage and dispatch teams can find the batch fast.</li>
                                <li>Capture weight and moisture accurately before the batch enters active inventory.</li>
                            </ul>
                        </div>
                    </div>
                </aside>
            </section>
        </div>
    </MainLayout>
</template>

<style scoped>
.batch-create-field {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.batch-create-date-picker {
    width: 100%;
}

.batch-create-control-row {
    width: 100%;
}

.batch-create-form :deep(.el-input),
.batch-create-form :deep(.el-input-number),
.batch-create-form :deep(.el-textarea),
.batch-create-form :deep(.el-select),
.batch-create-form :deep(.el-date-editor) {
    width: 100%;
}

.batch-create-form label {
    margin-bottom: 6px;
    font-size: 11px;
    line-height: 1.35;
}

.batch-create-form :deep(.el-input__wrapper),
.batch-create-form :deep(.el-select__wrapper) {
    min-height: 36px;
    padding: 0 10px;
    border-radius: 6px;
}

.batch-create-form :deep(.el-input__inner) {
    height: 34px;
    font-size: 13px;
}

.batch-create-form :deep(.el-input-number) {
    width: 100%;
}

.batch-create-form :deep(.el-textarea__inner) {
    min-height: 72px;
    padding: 8px 10px;
    border-radius: 6px;
    font-size: 13px;
}

.batch-create-input-error {
    display: block;
    margin-top: 4px;
    font-size: 11px;
    line-height: 1.35;
}

.batch-create-date-error-slot {
    margin-top: 4px;
    line-height: 1.35;
}

.batch-create-date-error-slot :deep(p) {
    margin: 0;

}
</style>
