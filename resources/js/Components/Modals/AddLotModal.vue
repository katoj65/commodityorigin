<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { Close, Tickets } from '@element-plus/icons-vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    inventoryContext: { type: Boolean, default: false },
    returnToIndex: { type: Boolean, default: false },
    processOptions: { type: Array, default: () => [] },
    coffeeGradeOptions: { type: Array, default: () => [] },
    packagingTypeOptions: { type: Array, default: () => [] },
    varietyOptions: { type: Array, default: () => [] },
    originOptions: { type: Array, default: () => [] },
    currencyOptions: { type: Array, default: () => [] },
    currencyCountries: { type: Object, default: () => ({}) },
    availableBatches: { type: Array, default: () => [] },
    flavorOptions: { type: Array, default: () => [] },
    bodyOptions: { type: Array, default: () => [] },
    acidityOptions: { type: Array, default: () => [] },
    aftertasteOptions: { type: Array, default: () => [] },
    aromaOptions: { type: Array, default: () => [] },
});

function currencyLabel(code) {
    const country = props.currencyCountries[code];
    return country ? `${code} — ${country}` : code;
}

const emit = defineEmits(['update:modelValue']);

const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

function emptyForm() {
    return {
        lot_name: '',
        description: '',
        image: null,
        batch_ids: [],
        process: '',
        grade: '',
        variety: '',
        origin: '',
        region: '',
        altitude: '',
        year_of_harvest: new Date().getFullYear(),
        moisture: '',
        defects_percentage: '',
        screen: '',
        packaging_type: '',
        quantity_bags: '',
        bag_weight_kg: '',
        price: '',
        currency: 'USD',
        quality_score: '',
        acidity: '',
        body: '',
        flavor: '',
        aroma: '',
        balance: '',
        aftertaste: '',
        notes: '',
    };
}

const form = useForm(emptyForm());
const selectedBatches = computed(() => form.batch_ids.slice().sort((a, b) => Number(a) - Number(b)).map((id) => props.availableBatches.find((batch) => Number(batch.id) === Number(id))).filter(Boolean));
const lotWeightKg = computed(() => Number(form.quantity_bags || 0) * Number(form.bag_weight_kg || 0));
const allocationPlan = computed(() => {
    let remaining = lotWeightKg.value;
    return selectedBatches.value.map((batch) => {
        const available = Number(batch.available_for_lot_kg ?? batch.net_weight_kg ?? 0);
        const allocation = Math.min(Math.max(remaining, 0), available);
        remaining -= allocation;
        return { id: batch.id, allocation, available };
    });
});
const unallocatedLotWeight = computed(() => Math.max(lotWeightKg.value - allocationPlan.value.reduce((sum, item) => sum + item.allocation, 0), 0));
const batchSelectionError = computed(() => form.errors.batch_ids
    || Object.entries(form.errors).find(([key]) => key.startsWith('batch_ids.'))?.[1]);

function removeBatch(id) {
    form.batch_ids = form.batch_ids.filter((selectedId) => selectedId !== id);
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

function closeDialog() {
    dialogVisible.value = false;
}

function onImageChange(event) {
    const [file] = event.target.files ?? [];
    form.image = file ?? null;
}

function submit() {
    const destination = props.inventoryContext
        ? route('inventory.lots.store')
        : route('lot.store', props.returnToIndex ? { return_to_index: 1 } : {});

    form.post(destination, {
        preserveScroll: !props.inventoryContext,
        forceFormData: true,
        onSuccess: () => {
            closeDialog();
            ElNotification({ title: 'Lot Created', message: 'The new lot was added.', type: 'success', duration: 3200, offset: 84 });
        },
    });
}
</script>

<template>
    <el-dialog
        v-model="dialogVisible"
        width="min(600px, calc(100vw - 2rem))"
        destroy-on-close
        align-center
        :close-on-click-modal="false"
        :show-close="false"
        class="alm-modal"
    >
        <template #header>
            <div class="alm-modal__head">
                <div class="alm-modal__head-icon">
                    <el-icon :size="18"><Tickets /></el-icon>
                </div>
                <div class="alm-modal__head-text">
                    <div class="alm-modal__eyebrow">Inventory</div>
                    <div class="alm-modal__title">New Lot</div>
                </div>
                <button type="button" class="alm-modal__close" aria-label="Close" @click="closeDialog">
                    <el-icon :size="14"><Close /></el-icon>
                </button>
            </div>
        </template>

        <div class="alm-modal__body">
                <div v-if="!contentReady" class="alm-loading">
                    <span class="alm-loading__spinner"></span>
                    <span>Preparing form…</span>
                </div>
                <div v-else class="alm-grid">
                    <div v-if="inventoryContext" class="alm-field alm-field--span2">
                        <label class="alm-field__label">Source Batches <small>(optional)</small></label>
                        <el-select
                            v-model="form.batch_ids"
                            size="small"
                            multiple
                            filterable
                            clearable
                            collapse-tags
                            :max-collapse-tags="3"
                            placeholder="Search by batch number"
                            class="alm-input w-100"
                            :class="{ 'alm-input--error': batchSelectionError }"
                        >
                            <el-option
                                v-for="batch in availableBatches"
                                :key="batch.id"
                                :label="`${batch.batch_number} · ${batch.variety || 'Coffee'} · ${Number(batch.available_for_lot_kg ?? batch.net_weight_kg ?? 0).toLocaleString()} kg available`"
                                :value="batch.id"
                            />
                        </el-select>
                        <span v-if="batchSelectionError" class="alm-field__error">{{ batchSelectionError }}</span>
                        <span v-else-if="!availableBatches.length" class="alm-field__hint">No batches with available weight are in this inventory.</span>
                        <div v-if="selectedBatches.length" class="alm-selected-batches">
                            <div v-for="batch in selectedBatches" :key="batch.id" class="alm-selected-batch">
                                <div class="alm-selected-batch__identity">
                                    <strong>{{ batch.batch_number }}</strong>
                                    <span>{{ batch.variety || 'Coffee' }} · {{ Number(batch.available_for_lot_kg ?? batch.net_weight_kg ?? 0).toLocaleString() }} kg available</span>
                                </div>
                                <div class="alm-selected-batch__allocation">Lot allocation <strong>{{ Number(allocationPlan.find((item) => item.id === batch.id)?.allocation || 0).toLocaleString() }} kg</strong></div>
                                <button type="button" :aria-label="`Remove ${batch.batch_number}`" @click="removeBatch(batch.id)">
                                    <el-icon :size="13"><Close /></el-icon>
                                </button>
                            </div>
                        </div>
                        <div v-if="selectedBatches.length" class="alm-allocation-summary">
                            <span>Lot quantity {{ lotWeightKg.toLocaleString() }} kg</span>
                            <span v-if="unallocatedLotWeight > 0">{{ unallocatedLotWeight.toLocaleString() }} kg still needs batch allocation</span>
                            <span v-else>Selected batches cover the lot quantity</span>
                        </div>
                    </div>
                    <div class="alm-field alm-field--span2">
                        <label class="alm-field__label">Lot Name <small>(optional)</small></label>
                        <el-input v-model="form.lot_name" size="small" placeholder="e.g. Yirgacheffe Reserve" class="alm-input" :class="{ 'alm-input--error': form.errors.lot_name }" />
                        <span v-if="form.errors.lot_name" class="alm-field__error">{{ form.errors.lot_name }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Variety</label>
                        <el-select v-model="form.variety" size="small" placeholder="Select variety" filterable class="alm-input w-100" :class="{ 'alm-input--error': form.errors.variety }">
                            <el-option v-for="option in varietyOptions" :key="option" :label="option" :value="option" />
                        </el-select>
                        <span v-if="form.errors.variety" class="alm-field__error">{{ form.errors.variety }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Grade</label>
                        <el-select v-model="form.grade" size="small" placeholder="Select grade" filterable class="alm-input w-100" :class="{ 'alm-input--error': form.errors.grade }">
                            <el-option v-for="option in coffeeGradeOptions" :key="option" :label="option" :value="option" />
                        </el-select>
                        <span v-if="form.errors.grade" class="alm-field__error">{{ form.errors.grade }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Screen</label>
                        <el-input v-model="form.screen" size="small" placeholder="e.g. 16/18" class="alm-input" :class="{ 'alm-input--error': form.errors.screen }" />
                        <span v-if="form.errors.screen" class="alm-field__error">{{ form.errors.screen }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Origin</label>
                        <el-select v-model="form.origin" size="small" placeholder="Select origin country" filterable class="alm-input w-100" :class="{ 'alm-input--error': form.errors.origin }">
                            <el-option v-for="option in originOptions" :key="option" :label="option" :value="option" />
                        </el-select>
                        <span v-if="form.errors.origin" class="alm-field__error">{{ form.errors.origin }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Year of Harvest</label>
                        <el-input-number v-model="form.year_of_harvest" size="small" :min="2000" :max="2100" :controls="false" class="alm-input w-100" :class="{ 'alm-input--error': form.errors.year_of_harvest }" />
                        <span v-if="form.errors.year_of_harvest" class="alm-field__error">{{ form.errors.year_of_harvest }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Region</label>
                        <el-input v-model="form.region" size="small" placeholder="e.g. Sidama" class="alm-input" :class="{ 'alm-input--error': form.errors.region }" />
                        <span v-if="form.errors.region" class="alm-field__error">{{ form.errors.region }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Altitude (m) <small>(optional)</small></label>
                        <el-input-number v-model="form.altitude" size="small" :min="0" :max="5000" :precision="2" class="alm-input w-100" :class="{ 'alm-input--error': form.errors.altitude }" />
                        <span v-if="form.errors.altitude" class="alm-field__error">{{ form.errors.altitude }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Process</label>
                        <el-select v-model="form.process" size="small" placeholder="Select process" filterable class="alm-input w-100" :class="{ 'alm-input--error': form.errors.process }">
                            <el-option v-for="option in processOptions" :key="option" :label="option" :value="option" />
                        </el-select>
                        <span v-if="form.errors.process" class="alm-field__error">{{ form.errors.process }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Moisture %</label>
                        <el-input-number v-model="form.moisture" size="small" :min="0" :max="100" :precision="2" class="alm-input w-100" :class="{ 'alm-input--error': form.errors.moisture }" />
                        <span v-if="form.errors.moisture" class="alm-field__error">{{ form.errors.moisture }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Defects % <small>(optional)</small></label>
                        <el-input-number v-model="form.defects_percentage" size="small" :min="0" :max="100" :precision="2" class="alm-input w-100" :class="{ 'alm-input--error': form.errors.defects_percentage }" />
                        <span v-if="form.errors.defects_percentage" class="alm-field__error">{{ form.errors.defects_percentage }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Packaging Type <small>(optional)</small></label>
                        <el-select v-model="form.packaging_type" size="small" placeholder="Select packaging type" clearable class="alm-input w-100" :class="{ 'alm-input--error': form.errors.packaging_type }">
                            <el-option v-for="option in packagingTypeOptions" :key="option" :label="option" :value="option" />
                        </el-select>
                        <span v-if="form.errors.packaging_type" class="alm-field__error">{{ form.errors.packaging_type }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Quantity (bags)</label>
                        <el-input-number v-model="form.quantity_bags" size="small" :min="1" class="alm-input w-100" :class="{ 'alm-input--error': form.errors.quantity_bags }" />
                        <span v-if="form.errors.quantity_bags" class="alm-field__error">{{ form.errors.quantity_bags }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Bag Weight (kg)</label>
                        <el-input-number v-model="form.bag_weight_kg" size="small" :min="1" :precision="2" class="alm-input w-100" :class="{ 'alm-input--error': form.errors.bag_weight_kg }" />
                        <span v-if="form.errors.bag_weight_kg" class="alm-field__error">{{ form.errors.bag_weight_kg }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Price <small>(optional)</small></label>
                        <el-input-number v-model="form.price" size="small" :min="0" :precision="2" class="alm-input w-100" :class="{ 'alm-input--error': form.errors.price }" />
                        <span v-if="form.errors.price" class="alm-field__error">{{ form.errors.price }}</span>
                    </div>
                    <div class="alm-field alm-field--span2">
                        <label class="alm-field__label">Currency</label>
                        <el-select v-model="form.currency" size="small" placeholder="Select currency" filterable class="alm-input w-100" :class="{ 'alm-input--error': form.errors.currency }">
                            <el-option v-for="option in currencyOptions" :key="option" :label="currencyLabel(option)" :value="option" />
                        </el-select>
                        <span v-if="form.errors.currency" class="alm-field__error">{{ form.errors.currency }}</span>
                    </div>
                    <div class="alm-field alm-field--span2">
                        <label class="alm-field__label">Quality Score <small>(optional)</small></label>
                        <el-input-number v-model="form.quality_score" size="small" :min="0" :max="100" :precision="2" class="alm-input w-100" :class="{ 'alm-input--error': form.errors.quality_score }" />
                        <span v-if="form.errors.quality_score" class="alm-field__error">{{ form.errors.quality_score }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Acidity <small>(optional)</small></label>
                        <el-select v-model="form.acidity" size="small" placeholder="Select an acidity" filterable clearable class="alm-input w-100" :class="{ 'alm-input--error': form.errors.acidity }">
                            <el-option v-for="option in acidityOptions" :key="option.slug" :label="option.name" :value="option.slug" />
                        </el-select>
                        <span v-if="form.errors.acidity" class="alm-field__error">{{ form.errors.acidity }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Body <small>(optional)</small></label>
                        <el-select v-model="form.body" size="small" placeholder="Select a body" filterable clearable class="alm-input w-100" :class="{ 'alm-input--error': form.errors.body }">
                            <el-option v-for="option in bodyOptions" :key="option.slug" :label="option.name" :value="option.slug" />
                        </el-select>
                        <span v-if="form.errors.body" class="alm-field__error">{{ form.errors.body }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Flavor <small>(optional)</small></label>
                        <el-select v-model="form.flavor" size="small" placeholder="Select a flavor" filterable clearable class="alm-input w-100" :class="{ 'alm-input--error': form.errors.flavor }">
                            <el-option v-for="option in flavorOptions" :key="option.slug" :label="option.name" :value="option.slug" />
                        </el-select>
                        <span v-if="form.errors.flavor" class="alm-field__error">{{ form.errors.flavor }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Aroma <small>(optional)</small></label>
                        <el-select v-model="form.aroma" size="small" placeholder="Select an aroma" filterable clearable class="alm-input w-100" :class="{ 'alm-input--error': form.errors.aroma }">
                            <el-option v-for="option in aromaOptions" :key="option.slug" :label="option.name" :value="option.slug" />
                        </el-select>
                        <span v-if="form.errors.aroma" class="alm-field__error">{{ form.errors.aroma }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Balance <small>(optional)</small></label>
                        <el-input-number v-model="form.balance" size="small" :min="0" :max="10" :precision="2" class="alm-input w-100" :class="{ 'alm-input--error': form.errors.balance }" />
                        <span v-if="form.errors.balance" class="alm-field__error">{{ form.errors.balance }}</span>
                    </div>
                    <div class="alm-field">
                        <label class="alm-field__label">Aftertaste <small>(optional)</small></label>
                        <el-select v-model="form.aftertaste" size="small" placeholder="Select an aftertaste" filterable clearable class="alm-input w-100" :class="{ 'alm-input--error': form.errors.aftertaste }">
                            <el-option v-for="option in aftertasteOptions" :key="option.slug" :label="option.name" :value="option.slug" />
                        </el-select>
                        <span v-if="form.errors.aftertaste" class="alm-field__error">{{ form.errors.aftertaste }}</span>
                    </div>
                    <div class="alm-field alm-field--span2">
                        <label class="alm-field__label">Description <small>(optional)</small></label>
                        <el-input v-model="form.description" size="small" type="textarea" :rows="2" class="alm-input" :class="{ 'alm-input--error': form.errors.description }" />
                        <span v-if="form.errors.description" class="alm-field__error">{{ form.errors.description }}</span>
                    </div>
                    <div class="alm-field alm-field--span2">
                        <label class="alm-field__label">Notes <small>(optional)</small></label>
                        <el-input v-model="form.notes" size="small" type="textarea" :rows="2" class="alm-input" :class="{ 'alm-input--error': form.errors.notes }" />
                        <span v-if="form.errors.notes" class="alm-field__error">{{ form.errors.notes }}</span>
                    </div>
                    <div class="alm-field alm-field--span2">
                        <label class="alm-field__label">Image <small>(optional)</small></label>
                        <input type="file" accept="image/*" class="alm-file-input" @change="onImageChange">
                        <small v-if="form.image" class="alm-file-name">{{ form.image.name }}</small>
                        <span v-if="form.errors.image" class="alm-field__error">{{ form.errors.image }}</span>
                    </div>
                </div>
        </div>

        <template #footer>
            <div class="alm-modal__footer">
                <button type="button" class="alm-btn-primary" :disabled="form.processing || !contentReady" @click="submit">
                    {{ form.processing ? 'Saving…' : 'Save Lot' }}
                </button>
            </div>
        </template>
    </el-dialog>
</template>

<style>
.el-dialog.alm-modal {
    --el-dialog-padding-primary: 0;
    border-radius: 6px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.18);
    font-family: 'Inter', system-ui, sans-serif;
}
.el-dialog.alm-modal .el-dialog__header { padding: 0; margin: 0; }
.el-dialog.alm-modal .el-dialog__body { padding: 0; }
.el-dialog.alm-modal .el-dialog__footer { padding: 0; }
</style>

<style scoped>
.alm-modal__head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 24px;
    background: #fff;
    border-bottom: 1px solid #E5E7EB;
}
.alm-modal__head-icon {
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
.alm-modal__head-text { flex: 1; min-width: 0; }
.alm-modal__eyebrow {
    font-size: 0.625rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #6F7677;
    margin-bottom: 1px;
}
.alm-modal__title { font-size: 1.0625rem; font-weight: 700; color: #121516; letter-spacing: -0.01em; }
.alm-modal__close {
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
.alm-modal__close:hover { background: #E5E7EB; color: #121516; }

.alm-modal__body { padding: 22px 24px 8px; max-height: 72vh; overflow-y: auto; }

.alm-loading { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; padding: 56px 24px; color: #6F7677; font-size: 13px; font-weight: 500; }
.alm-loading__spinner { width: 26px; height: 26px; border-radius: 50%; border: 2.5px solid #E5E7EB; border-top-color: #121516; animation: alm-spin 0.7s linear infinite; }
@keyframes alm-spin { to { transform: rotate(360deg); } }

.alm-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.alm-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; margin-bottom: 16px; }
.alm-field--span2 { grid-column: span 2; }

.alm-field__label { font-size: 12px; font-weight: 600; color: #121516; }
.alm-field__label small { font-weight: 500; color: #6F7677; text-transform: none; }
.alm-field__error { font-size: 12px; font-weight: 500; color: #F85149; line-height: 1.4; }
.alm-field__hint { color: #6F7677; font-size: 11px; line-height: 1.4; }
.alm-selected-batches { display: grid; gap: 6px; margin-top: 4px; }
.alm-selected-batch { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 10px; border: 1px solid #E5E7EB; border-radius: 6px; background: #F8FAFC; }
.alm-selected-batch__identity { display: flex; min-width: 0; flex-direction: column; gap: 2px; }
.alm-selected-batch__identity strong { color: #145C42; font-size: 11px; }
.alm-selected-batch__identity span { color: #6F7677; font-size: 10px; }
.alm-selected-batch__allocation { color: #6F7677; font-size: 10px; white-space: nowrap; }
.alm-selected-batch__allocation strong { color: #121516; }
.alm-allocation-summary { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 5px 10px; padding: 8px 10px; color: #4B5457; font-size: 10px; background: #F1F2F3; border-radius: 5px; }
.alm-selected-batch button { display: grid; width: 25px; height: 25px; flex: 0 0 25px; place-items: center; border: 0; border-radius: 5px; background: #E9EFEC; color: #41504A; cursor: pointer; }

.alm-input { width: 100%; }
.alm-input :deep(.el-input__wrapper),
.alm-input :deep(.el-select__wrapper),
.alm-input :deep(.el-textarea__inner) { border-radius: 6px; }
.alm-input--error :deep(.el-input__wrapper),
.alm-input--error :deep(.el-select__wrapper),
.alm-input--error :deep(.el-textarea__inner) { box-shadow: 0 0 0 1.5px #F85149 inset !important; }

.alm-file-input {
    width: 100%;
    border: 1px solid #E5E7EB;
    border-radius: 6px;
    padding: 8px 10px;
    font-size: 13px;
    color: #121516;
    background: #fff;
    cursor: pointer;
}
.alm-file-name { font-size: 12px; color: #6F7677; }

.alm-modal__footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 16px 24px;
    background: #F5F6F7;
    border-top: 1px solid #E5E7EB;
}
.alm-btn-primary {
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
.alm-btn-primary:hover { opacity: 0.88; }
.alm-btn-primary:disabled { opacity: 0.5; cursor: default; }

@media (max-width: 640px) {
    .alm-grid { grid-template-columns: 1fr; }
}
</style>
