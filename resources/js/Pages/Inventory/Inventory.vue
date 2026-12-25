<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import AddFarmCollectionModal from '@/Components/Modals/AddFarmCollectionModal.vue';
import AddBatchModal from '@/Components/Modals/AddBatchModal.vue';
import AddLotModal from '@/Components/Modals/AddLotModal.vue';
import FilterForm from '@/Components/Marketplace/FilterForm.vue';
import StatIcon from '@/Components/StatIcon.vue';

/* The original inventory layout is retained with app theme tokens. The
   summary cards and record tables use data supplied by InventoryController;
   the existing lifecycle cards retain their original fallback presentation. */
const props = defineProps({
    inventoryState: { type: String, default: 'none' },
    initialTab: { type: String, default: null },
    activationCode: { type: String, default: null },
    activationExpiresAt: { type: String, default: null },
    activationRemainingSeconds: { type: Number, default: 0 },
    canAddFarmCollections: { type: Boolean, default: false },
    inventoryStats: { type: Array, default: () => [] },
    processOptions: { type: Array, default: () => [] },
    dryingMethodOptions: { type: Array, default: () => [] },
    millingOptions: { type: Array, default: () => [] },
    coffeeTypeOptions: { type: Array, default: () => [] },
    harvestSeasonOptions: { type: Array, default: () => [] },
    coffeeGradeOptions: { type: Array, default: () => [] },
    packagingTypeOptions: { type: Array, default: () => [] },
    originOptions: { type: Array, default: () => [] },
    currencyOptions: { type: Array, default: () => [] },
    currencyCountries: { type: Object, default: () => ({}) },
    flavorOptions: { type: Array, default: () => [] },
    bodyOptions: { type: Array, default: () => [] },
    acidityOptions: { type: Array, default: () => [] },
    aftertasteOptions: { type: Array, default: () => [] },
    aromaOptions: { type: Array, default: () => [] },
    farmCollections: { type: Array, default: () => [] },
    availableFarmCollections: { type: Array, default: () => [] },
    availableBatches: { type: Array, default: () => [] },
    batches: { type: Array, default: () => [] },
    lots: { type: Array, default: () => [] },
});

/* ── The dialogs open the instant these are toggled — no button-level
   delay. Each modal now shows its own loader internally (over the field
   grid, for a couple of frames) while it mounts, instead of the button
   staying disabled/spinning before the dialog even appears. ─────────── */
const addCollectionOpen = ref(false);
const addBatchOpen = ref(false);
const addLotOpen = ref(false);
const codeForm = useForm({ code: '' });
const generatedActivationCode = ref(props.activationCode);
const localActivationExpiresAt = ref(props.activationExpiresAt);
const secondsRemaining = ref(props.activationRemainingSeconds);
const codeCopied = ref(false);
let countdownInterval;

function verifyCode() {
    codeForm.post(route('inventory.verify-code'), {
        preserveScroll: true,
        onSuccess: () => codeForm.reset(),
    });
}

function updateCountdown() {
    secondsRemaining.value = localActivationExpiresAt.value
        ? Math.max(0, Math.ceil((new Date(localActivationExpiresAt.value).getTime() - Date.now()) / 1000))
        : 0;
}

function formatCountdown(seconds) {
    return [Math.floor(seconds / 3600), Math.floor((seconds % 3600) / 60), seconds % 60]
        .map((part) => String(part).padStart(2, '0')).join(':');
}

async function copyActivationCode() {
    if (!generatedActivationCode.value || !navigator.clipboard) return;
    try {
        await navigator.clipboard.writeText(generatedActivationCode.value);
        codeCopied.value = true;
        window.setTimeout(() => { codeCopied.value = false; }, 1800);
    } catch {
        codeCopied.value = false;
    }
}

function sanitizeCodeInput(event) {
    codeForm.code = event.target.value.replace(/\D/g, '').slice(0, 5);
}

watch(() => props.activationExpiresAt, (value) => {
    localActivationExpiresAt.value = value;
    updateCountdown();
});
watch(() => props.activationCode, (value) => { generatedActivationCode.value = value; });
watch(() => props.inventoryState, (value) => {
    if (value === 'active') generatedActivationCode.value = null;
});
onMounted(() => {
    updateCountdown();
    countdownInterval = window.setInterval(updateCountdown, 1000);
});
onUnmounted(() => window.clearInterval(countdownInterval));

function formatQuantity(value) {
    return Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 2 });
}

const activeTab = ref('collections');
const tableSearch = ref('');
const tableStatus = ref('');
const tableCoffeeType = ref('');
const tableOrigin = ref('');
const tableSearchDraft = ref('');
const tableStatusDraft = ref('');
const tableCoffeeTypeDraft = ref('');
const tableOriginDraft = ref('');
const tablePage = ref(1);
const tablePageSize = 10;
const tableSortProp = ref('');
const tableSortOrder = ref('');

const activeRows = computed(() => ({
    collections: props.farmCollections,
    batches: props.batches,
    lots: props.lots,
}[activeTab.value] || []));

const categoryLabel = computed(() => ({ collections: 'farm collections', batches: 'processing batches', lots: 'commercial lots' }[activeTab.value]));
const availableStatuses = computed(() => [...new Set(activeRows.value.map((row) => row.status).filter(Boolean))].sort());
function coffeeTypeFor(row) {
    if (activeTab.value === 'collections') return row.coffee_type || '';
    if (activeTab.value === 'batches') {
        return row.coffee_type || row.farm_collection_links?.map((link) => link.farm_collection?.coffee_type).find(Boolean) || '';
    }
    return row.coffee_type || '';
}

function originFor(row) {
    if (activeTab.value === 'collections') return [row.farm?.district, row.farm?.region, row.farm?.country].filter(Boolean).join(', ');
    if (activeTab.value === 'batches') {
        const farm = row.farm_collection_links?.map((link) => link.farm_collection?.farm).find(Boolean);
        return [farm?.district, farm?.region, farm?.country].filter(Boolean).join(', ');
    }
    return [row.region, row.origin].filter(Boolean).join(', ');
}

function sourceCollectionReferences(row) {
    return (row.farm_collection_links || [])
        .map((link) => link.farm_collection?.collection_code)
        .filter(Boolean);
}

function sourceBatchReferences(row) {
    return (row.lot_batches || [])
        .map((link) => link.batch_number || link.batch?.batch_number)
        .filter(Boolean);
}

const availableCoffeeTypes = computed(() => [...new Set(activeRows.value.map(coffeeTypeFor).filter(Boolean))].sort());
const availableOrigins = computed(() => [...new Set(activeRows.value.map(originFor).filter(Boolean))].sort());
const filteredRows = computed(() => {
    const query = tableSearch.value.trim().toLocaleLowerCase();
    return activeRows.value.filter((row) => {
        if (tableStatus.value && String(row.status || '') !== tableStatus.value) return false;
        if (tableCoffeeType.value && coffeeTypeFor(row) !== tableCoffeeType.value) return false;
        if (tableOrigin.value && originFor(row) !== tableOrigin.value) return false;
        if (!query) return true;

        const searchableValues = {
            collections: [row.collection_code, row.reference, row.farm?.name, row.farm?.district, row.farm?.region, row.coffee_type, row.variety, row.initial_grade, row.status],
            batches: [row.batch_number, row.variety, row.processing_method, row.drying_method, row.warehouse_location, row.screen_size, row.status],
            lots: [row.lot_number, row.lot_name, row.variety, row.grade, row.process, row.origin, row.region, row.status],
        }[activeTab.value] || [];

        return searchableValues.filter(Boolean).join(' ').toLocaleLowerCase().includes(query);
    });
});
const emptyTableMessage = computed(() => {
    if (activeRows.value.length && (tableSearch.value || tableStatus.value)) return 'No records match these filters.';
    return ({
        collections: 'No farm collections recorded yet.',
        batches: 'No batches recorded yet.',
        lots: 'No lots recorded yet.',
    }[activeTab.value]);
});
const paginationSummary = computed(() => {
    const first = filteredRows.value.length ? ((tablePage.value - 1) * tablePageSize) + 1 : 0;
    const last = Math.min(tablePage.value * tablePageSize, filteredRows.value.length);
    return `Showing ${first}–${last} of ${filteredRows.value.length} ${categoryLabel.value}`;
});

function pageRows(rows) {
    let orderedRows = rows;
    if (tableSortProp.value && tableSortOrder.value) {
        const direction = tableSortOrder.value === 'ascending' ? 1 : -1;
        const numericProps = ['quantity', 'net_weight_kg', 'quantity_bags', 'price'];
        orderedRows = [...rows].sort((left, right) => {
            const leftValue = left[tableSortProp.value];
            const rightValue = right[tableSortProp.value];
            if (leftValue == null) return 1;
            if (rightValue == null) return -1;

            const comparison = numericProps.includes(tableSortProp.value)
                ? Number(leftValue) - Number(rightValue)
                : String(leftValue).localeCompare(String(rightValue));

            return comparison * direction;
        });
    }

    const offset = (tablePage.value - 1) * tablePageSize;
    return orderedRows.slice(offset, offset + tablePageSize);
}

function handleTableSort({ prop, order }) {
    tableSortProp.value = prop || '';
    tableSortOrder.value = order || '';
    tablePage.value = 1;
}

function applyTableFilters() {
    tableSearch.value = tableSearchDraft.value.trim();
    tableStatus.value = tableStatusDraft.value;
    tableCoffeeType.value = tableCoffeeTypeDraft.value;
    tableOrigin.value = tableOriginDraft.value;
    tablePage.value = 1;
}

function clearTableFilters() {
    tableSearchDraft.value = '';
    tableStatusDraft.value = '';
    tableCoffeeTypeDraft.value = '';
    tableOriginDraft.value = '';
    tableSearch.value = '';
    tableStatus.value = '';
    tableCoffeeType.value = '';
    tableOrigin.value = '';
    tablePage.value = 1;
}

watch([activeTab, tableSearch, tableStatus, tableCoffeeType, tableOrigin], () => {
    tablePage.value = 1;
    tableSortProp.value = '';
    tableSortOrder.value = '';
});

watch(() => props.initialTab, (tab) => {
    if (!['collections', 'batches', 'lots'].includes(tab)) return;

    activeTab.value = tab;
    tablePage.value = 1;

    if (tab === 'batches' || tab === 'lots') {
        nextTick(() => document.getElementById('inventory-records')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
    }
}, { immediate: true });

function formatDate(value) {
    if (!value) return '—';
    const date = new Date(`${value}T00:00:00`);
    return Number.isNaN(date.getTime())
        ? '—'
        : date.toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' });
}

function lotAvailableQuantity(row) {
    return row.market?.available_quantity ?? row.net_weight_kg;
}

function batchAvailableQuantity(row) {
    return row.available_for_lot_kg ?? Math.max(Number(row.net_weight_kg || 0) - Number(row.allocated_to_lots_kg || 0), 0);
}

function statusTagType(status) {
    const normalized = String(status || '').toLowerCase();
    if (/approved|verified|ready|published|complete|batched|assigned_to_lot/.test(normalized)) return 'success';
    if (/pending|queued|review/.test(normalized)) return 'warning';
    if (/reject|cancel|fail|deplet/.test(normalized)) return 'danger';
    return 'info';
}

function statusText(status) {
    return String(status || 'Recorded').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function openInventoryRecord(type, row) {
    const routeName = {
        collections: 'farm-collection.show',
        batches: 'batch.show',
        lots: 'lot.show',
    }[type];

    if (routeName && row?.id) router.visit(route(routeName, row.id));
}



</script>

<template>
    <MainLayout title="Inventory">
        <section v-if="inventoryState === 'pending_activation'" class="inv-gate inv-card">
            <div class="inv-gate__icon"><span class="bi bi-shield-lock" aria-hidden="true"></span></div>
            <p class="inv-eyebrow-sm">Inventory setup</p>
            <h1 class="inv-title">Confirm your inventory code</h1>
            <p class="inv-gate__copy">Enter this one-time code to connect your inventory.</p>
            <div v-if="generatedActivationCode && secondsRemaining > 0" class="inv-code-display" aria-live="polite">
                <strong>{{ generatedActivationCode }}</strong>
                <button type="button" class="inv-btn inv-btn--muted" @click="copyActivationCode">
                    <span :class="codeCopied ? 'bi bi-check2' : 'bi bi-clipboard'" aria-hidden="true"></span>
                    {{ codeCopied ? 'Copied' : 'Copy code' }}
                </button>
            </div>
            <p v-else-if="secondsRemaining > 0" class="inv-gate__copy">Enter the code from your current activation session.</p>
            <p v-else class="inv-error">This code has expired. Reload Inventory to receive a new code.</p>
            <form v-if="secondsRemaining > 0" class="inv-code-form" @submit.prevent="verifyCode">
                <label for="inventory-activation-code">Five-digit activation code</label>
                <input id="inventory-activation-code" :value="codeForm.code" type="text" inputmode="numeric"
                    autocomplete="one-time-code" maxlength="5" placeholder="00000" @input="sanitizeCodeInput">
                <p v-if="codeForm.errors.code" class="inv-error">{{ codeForm.errors.code }}</p>
                <div class="inv-countdown"><span class="bi bi-clock" aria-hidden="true"></span> Code expires in {{ formatCountdown(secondsRemaining) }}</div>
                <button type="submit" class="inv-btn inv-btn--primary inv-btn--block"
                    :disabled="codeForm.processing || codeForm.code.length !== 5">
                    <span class="bi bi-check2-circle" aria-hidden="true"></span>
                    {{ codeForm.processing ? 'Confirming…' : 'Confirm code' }}
                </button>
            </form>
            <button v-else type="button" class="inv-btn inv-btn--muted" @click="router.reload({ preserveScroll: true })">
                <span class="bi bi-arrow-clockwise" aria-hidden="true"></span> Reload Inventory
            </button>
        </section>
        <section v-else-if="inventoryState === 'none'" class="inv-gate inv-card" role="status">
            <div class="inv-gate__icon"><span class="bi bi-box-seam" aria-hidden="true"></span></div>
            <h1 class="inv-title">Preparing Inventory</h1>
            <p class="inv-gate__copy">Reload this page to continue inventory setup.</p>
            <button type="button" class="inv-btn inv-btn--muted" @click="router.reload({ preserveScroll: true })">Reload Inventory</button>
        </section>
        <template v-else-if="inventoryState === 'active'">
        <div class="inv-page">
            <header class="inv-hero">
                <div class="inv-hero__top">
                    <div class="inv-hero__text">
                        <p class="inv-eyebrow">Inventory <span>/</span> Stock management</p>
                        <h1 class="dp-display-md inv-title">Inventory</h1>
                        <p class="dp-body-md inv-subtitle">Manage recorded farm collections, processing batches, and commercial lots.</p>
                    </div>
                </div>

            </header>

            <nav class="inv-category-nav" aria-label="Inventory categories and record actions">
                <div class="inv-category-tabs" role="group">
                    <button type="button" :aria-pressed="activeTab === 'collections'" class="inv-category-tab" :class="{ 'is-active': activeTab === 'collections' }" @click="activeTab = 'collections'">
                        <i class="bi bi-truck" aria-hidden="true"></i><span>Farm collections</span><span class="inv-tab-count">{{ farmCollections.length }}</span>
                    </button>
                    <button type="button" :aria-pressed="activeTab === 'batches'" class="inv-category-tab" :class="{ 'is-active': activeTab === 'batches' }" @click="activeTab = 'batches'">
                        <i class="bi bi-layers" aria-hidden="true"></i><span>Processing batches</span><span class="inv-tab-count">{{ batches.length }}</span>
                    </button>
                    <button type="button" :aria-pressed="activeTab === 'lots'" class="inv-category-tab" :class="{ 'is-active': activeTab === 'lots' }" @click="activeTab = 'lots'">
                        <i class="bi bi-archive" aria-hidden="true"></i><span>Commercial lots</span><span class="inv-tab-count">{{ lots.length }}</span>
                    </button>
                </div>
                <div v-if="canAddFarmCollections || inventoryState === 'active'" class="inv-category-actions" aria-label="Add coffee inventory">
                    <el-button v-if="canAddFarmCollections" class="inv-action-button" @click="addCollectionOpen = true">
                        <i class="bi bi-truck" aria-hidden="true"></i><span>Add Collection</span>
                    </el-button>
                    <el-button class="inv-action-button" @click="addBatchOpen = true">
                        <i class="bi bi-layers" aria-hidden="true"></i><span>Add Batch</span>
                    </el-button>
                    <el-button type="primary" class="inv-action-button inv-action-button--primary" @click="addLotOpen = true">
                        <i class="bi bi-archive" aria-hidden="true"></i><span>Add Lot</span>
                    </el-button>
                </div>
            </nav>

            <section class="inv-stats" aria-label="Inventory summary">
                <article v-for="stat in inventoryStats" :key="stat.label" class="inv-card inv-stat" :title="stat.note">
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">{{ stat.label }}</span>
                        <StatIcon :icon="stat.icon" />
                    </div>
                    <strong class="inv-stat__value">
                        {{ stat.value }} <small v-if="stat.unit">{{ stat.unit }}</small>
                    </strong>
                    <div class="inv-stat__meta" :title="stat.detail"><span>{{ stat.detail }}</span></div>
                </article>
            </section>

            <div class="inv-body">
                <section id="inventory-records" class="inv-records inv-card">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2>Inventory records</h2>
                            <p>Review and manage {{ categoryLabel }}.</p>
                        </div>
                    </div>
                    <FilterForm
                        class="inv-inventory-filter-form"
                        variant="table"
                        apply-label="Apply filters"
                        clear-label="Clear filters"
                        @submit="applyTableFilters"
                        @clear="clearTableFilters"
                    >
                        <label class="market-filter-search"><span>Search inventory</span><el-input v-model="tableSearchDraft" class="inv-record-search" clearable placeholder="ID, origin, grade or coffee"><template #prefix><i class="bi bi-search" aria-hidden="true"></i></template></el-input></label>
                        <label class="inv-filter-type"><span>Coffee type</span><el-select v-model="tableCoffeeTypeDraft" class="inv-record-type" clearable placeholder="All coffee types"><el-option v-for="type in availableCoffeeTypes" :key="type" :label="type" :value="type" /></el-select></label>
                        <label class="inv-filter-origin"><span>Origin</span><el-select v-model="tableOriginDraft" class="inv-record-origin" clearable filterable placeholder="All origins"><el-option v-for="origin in availableOrigins" :key="origin" :label="origin" :value="origin" /></el-select></label>
                        <label class="inv-filter-status"><span>Status</span><el-select v-model="tableStatusDraft" class="inv-record-status" clearable placeholder="All statuses"><el-option v-for="status in availableStatuses" :key="status" :label="statusText(status)" :value="status" /></el-select></label>
                    </FilterForm>

                    <div v-if="activeTab === 'collections'" class="inv-table-frame">
                                <el-table :data="pageRows(filteredRows)" row-key="id" stripe class="inv-el-table" :empty-text="emptyTableMessage" @sort-change="handleTableSort">
                                    <el-table-column label="Collection" min-width="110">
                                        <template #default="{ row }">
                                            <strong class="inv-row-primary">{{ row.collection_code || row.reference || ('Collection #' + row.id) }}</strong>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Farm" min-width="125">
                                        <template #default="{ row }">
                                            <strong class="inv-row-primary">{{ row.farm?.name || ('Farm #' + row.farm_id) }}</strong>
                                            <small class="inv-row-secondary">{{ [row.farm?.district, row.farm?.region].filter(Boolean).join(', ') || 'Location not recorded' }}</small>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Coffee" min-width="125">
                                        <template #default="{ row }">
                                            <span>{{ row.coffee_type || '—' }}</span>
                                            <small v-if="row.variety" class="inv-row-secondary">{{ row.variety }}</small>
                                        </template>
                                    </el-table-column>
                                    <el-table-column prop="quantity" label="Quantity" min-width="90" align="right" sortable="custom">
                                        <template #default="{ row }">{{ formatQuantity(row.quantity) }} {{ row.unit || '' }}</template>
                                    </el-table-column>
                                    <el-table-column label="Grade" min-width="75">
                                        <template #default="{ row }">{{ row.initial_grade || '—' }}</template>
                                    </el-table-column>
                                    <el-table-column prop="collection_date" label="Collection date" min-width="100" sortable="custom">
                                        <template #default="{ row }">{{ formatDate(row.collection_date) }}</template>
                                    </el-table-column>
                                    <el-table-column label="Status" min-width="95">
                                        <template #default="{ row }">
                                            <el-tag :type="statusTagType(row.status)" effect="plain" round>{{ statusText(row.status) }}</el-tag>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="" width="80" align="right" fixed="right">
                                        <template #default="{ row }">
                                            <el-button link type="primary" @click="openInventoryRecord('collections', row)">Open</el-button>
                                        </template>
                                    </el-table-column>
                                    <template #empty><el-empty :description="emptyTableMessage" :image-size="64" /></template>
                                </el-table>
                    </div>

                    <div v-else-if="activeTab === 'batches'" class="inv-table-frame">
                                <el-table :data="pageRows(filteredRows)" row-key="id" stripe class="inv-el-table" :empty-text="emptyTableMessage" @sort-change="handleTableSort">
                                    <el-table-column label="Batch" min-width="110">
                                        <template #default="{ row }"><strong class="inv-row-primary">{{ row.batch_number || ('Batch #' + row.id) }}</strong></template>
                                    </el-table-column>
                                    <el-table-column label="Coffee" min-width="100">
                                        <template #default="{ row }">{{ row.variety || '—' }}</template>
                                    </el-table-column>
                                    <el-table-column label="Processing" min-width="125">
                                        <template #default="{ row }">
                                            <span>{{ row.processing_method || '—' }}</span>
                                            <small class="inv-row-secondary">{{ [row.drying_method, row.screen_size].filter(Boolean).join(' · ') || 'No additional details' }}</small>
                                            <small v-if="sourceCollectionReferences(row).length" class="inv-row-secondary">From {{ sourceCollectionReferences(row).join(', ') }}</small>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Warehouse" min-width="110">
                                        <template #default="{ row }">{{ row.warehouse_location || '—' }}</template>
                                    </el-table-column>
                                    <el-table-column label="Bags" min-width="75" align="right">
                                        <template #default="{ row }">{{ row.quantity_bags == null ? '—' : formatQuantity(row.quantity_bags) }}</template>
                                    </el-table-column>
                                    <el-table-column prop="available_for_lot_kg" label="Available for lots" min-width="110" align="right" sortable="custom">
                                        <template #default="{ row }">
                                            <span>{{ row.net_weight_kg == null ? '—' : formatQuantity(batchAvailableQuantity(row)) + ' kg' }}</span>
                                            <small v-if="Number(row.allocated_to_lots_kg || 0) > 0" class="inv-row-secondary">available · {{ formatQuantity(row.net_weight_kg) }} kg total</small>
                                        </template>
                                    </el-table-column>
                                    <el-table-column prop="processing_date" label="Processing date" min-width="100" sortable="custom">
                                        <template #default="{ row }">{{ formatDate(row.processing_date) }}</template>
                                    </el-table-column>
                                    <el-table-column label="Status" min-width="95">
                                        <template #default="{ row }"><el-tag :type="statusTagType(row.status)" effect="plain" round>{{ statusText(row.status) }}</el-tag></template>
                                    </el-table-column>
                                    <el-table-column label="" width="80" align="right" fixed="right">
                                        <template #default="{ row }"><el-button link type="primary" @click="openInventoryRecord('batches', row)">Open</el-button></template>
                                    </el-table-column>
                                    <template #empty><el-empty :description="emptyTableMessage" :image-size="64" /></template>
                                </el-table>
                    </div>

                    <div v-else class="inv-table-frame">
                                <el-table :data="pageRows(filteredRows)" row-key="id" stripe class="inv-el-table" :empty-text="emptyTableMessage" @sort-change="handleTableSort">
                                    <el-table-column label="Lot" min-width="115">
                                        <template #default="{ row }">
                                            <strong class="inv-row-primary">{{ row.lot_number || ('Lot #' + row.id) }}</strong>
                                            <small v-if="row.lot_name" class="inv-row-secondary">{{ row.lot_name }}</small>
                                            <small v-if="sourceBatchReferences(row).length" class="inv-row-secondary">From {{ sourceBatchReferences(row).join(', ') }}</small>
                                            <small v-if="row.is_published" class="inv-row-secondary inv-published-label">Offer published</small>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Coffee" min-width="120">
                                        <template #default="{ row }">
                                            <span>{{ [row.variety, row.grade].filter(Boolean).join(' · ') || '—' }}</span>
                                            <small v-if="row.process" class="inv-row-secondary">{{ row.process }}</small>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Origin" min-width="115">
                                        <template #default="{ row }">{{ [row.region, row.origin].filter(Boolean).join(', ') || '—' }}</template>
                                    </el-table-column>
                                    <el-table-column prop="net_weight_kg" label="Quantity" min-width="95" align="right" sortable="custom">
                                        <template #default="{ row }">
                                            <span>{{ lotAvailableQuantity(row) == null ? '—' : formatQuantity(lotAvailableQuantity(row)) + ' kg' }}</span>
                                            <small v-if="row.market" class="inv-row-secondary">available · {{ formatQuantity(row.net_weight_kg) }} kg total</small>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Bags" min-width="70" align="right">
                                        <template #default="{ row }">{{ row.quantity_bags == null ? '—' : formatQuantity(row.quantity_bags) }}</template>
                                    </el-table-column>
                                    <el-table-column prop="price" label="Price" min-width="95" align="right" sortable="custom">
                                        <template #default="{ row }">{{ row.price == null ? '—' : ((row.currency || '') + ' ' + formatQuantity(row.price)).trim() }}</template>
                                    </el-table-column>
                                    <el-table-column label="Status" min-width="95">
                                        <template #default="{ row }"><el-tag :type="statusTagType(row.status)" effect="plain" round>{{ statusText(row.status) }}</el-tag></template>
                                    </el-table-column>
                                    <el-table-column label="" width="80" align="right" fixed="right">
                                        <template #default="{ row }"><el-button link type="primary" @click="openInventoryRecord('lots', row)">{{ row.is_published ? 'Open' : 'Create Offer' }}</el-button></template>
                                    </el-table-column>
                                    <template #empty><el-empty :description="emptyTableMessage" :image-size="64" /></template>
                                </el-table>
                    </div>
                    <div class="inv-mobile-records">
                        <template v-if="activeTab === 'collections'">
                            <article v-for="row in pageRows(filteredRows)" :key="row.id" class="inv-mobile-record">
                                <div class="inv-mobile-record__head">
                                    <div><strong>{{ row.collection_code || row.reference || ('Collection #' + row.id) }}</strong><small>{{ row.farm?.name || ('Farm #' + row.farm_id) }} · {{ [row.farm?.district, row.farm?.region].filter(Boolean).join(', ') || 'Location not recorded' }}</small></div>
                                    <el-tag :type="statusTagType(row.status)" effect="plain" round>{{ statusText(row.status) }}</el-tag>
                                </div>
                                <div class="inv-mobile-record__grid">
                                    <div><small>Coffee</small><strong>{{ [row.coffee_type, row.variety].filter(Boolean).join(' · ') || '—' }}</strong></div>
                                    <div><small>Quantity</small><strong>{{ formatQuantity(row.quantity) }} {{ row.unit || '' }}</strong></div>
                                    <div><small>Grade</small><strong>{{ row.initial_grade || '—' }}</strong></div>
                                    <div><small>Collection date</small><strong>{{ formatDate(row.collection_date) }}</strong></div>
                                </div>
                                <el-button link type="primary" @click="openInventoryRecord('collections', row)">Open collection <i class="bi bi-chevron-right" aria-hidden="true"></i></el-button>
                            </article>
                        </template>
                        <template v-else-if="activeTab === 'batches'">
                            <article v-for="row in pageRows(filteredRows)" :key="row.id" class="inv-mobile-record">
                                <div class="inv-mobile-record__head">
                                    <div><strong>{{ row.batch_number || ('Batch #' + row.id) }}</strong><small>{{ row.processing_method || 'Processing not recorded' }} · {{ originFor(row) || row.warehouse_location || 'Origin not recorded' }}</small></div>
                                    <el-tag :type="statusTagType(row.status)" effect="plain" round>{{ statusText(row.status) }}</el-tag>
                                </div>
                                <div class="inv-mobile-record__grid">
                                    <div><small>Coffee</small><strong>{{ row.variety || '—' }}</strong></div>
                                    <div><small>Available for lots</small><strong>{{ row.net_weight_kg == null ? '—' : formatQuantity(batchAvailableQuantity(row)) + ' kg' }}</strong></div>
                                    <div><small>Bags</small><strong>{{ row.quantity_bags == null ? '—' : formatQuantity(row.quantity_bags) }}</strong></div>
                                    <div><small>Processing date</small><strong>{{ formatDate(row.processing_date) }}</strong></div>
                                </div>
                                <el-button link type="primary" @click="openInventoryRecord('batches', row)">Open batch <i class="bi bi-chevron-right" aria-hidden="true"></i></el-button>
                            </article>
                        </template>
                        <template v-else>
                            <article v-for="row in pageRows(filteredRows)" :key="row.id" class="inv-mobile-record">
                                <div class="inv-mobile-record__head">
                                    <div><strong>{{ row.lot_number || ('Lot #' + row.id) }}</strong><small>{{ [row.region, row.origin].filter(Boolean).join(', ') || 'Origin not recorded' }}</small></div>
                                    <el-tag :type="statusTagType(row.status)" effect="plain" round>{{ statusText(row.status) }}</el-tag>
                                </div>
                                <div class="inv-mobile-record__grid">
                                    <div><small>Coffee</small><strong>{{ [row.variety, row.grade].filter(Boolean).join(' · ') || '—' }}</strong></div>
                                    <div><small>{{ row.market ? 'Available' : 'Quantity' }}</small><strong>{{ lotAvailableQuantity(row) == null ? '—' : formatQuantity(lotAvailableQuantity(row)) + ' kg' }}</strong></div>
                                    <div><small>Bags</small><strong>{{ row.quantity_bags == null ? '—' : formatQuantity(row.quantity_bags) }}</strong></div>
                                    <div><small>Price</small><strong>{{ row.price == null ? '—' : ((row.currency || '') + ' ' + formatQuantity(row.price)).trim() }}</strong></div>
                                </div>
                                <el-button link type="primary" @click="openInventoryRecord('lots', row)">{{ row.is_published ? 'Open lot' : 'Create offer' }} <i class="bi bi-chevron-right" aria-hidden="true"></i></el-button>
                            </article>
                        </template>
                        <el-empty v-if="filteredRows.length === 0" :description="emptyTableMessage" :image-size="56" />
                    </div>
                    <div class="inv-table-pagination">
                        <span class="inv-table-result-count">{{ paginationSummary }}</span>
                        <el-pagination v-model:current-page="tablePage" :page-size="tablePageSize"
                            :total="filteredRows.length" layout="prev, pager, next" background
                            :hide-on-single-page="true" />
                    </div>
                </section>
            </div>
        </div>

        <!-- ── "New …" header button modals — the same real modal
             components StoreInventoryLayout.vue's "Register New ▾"
             dropdown opens, reused here rather than rebuilt. ────────── -->
        <AddFarmCollectionModal
            v-if="canAddFarmCollections"
            v-model="addCollectionOpen"
            inventory-context
            :coffee-type-options="coffeeTypeOptions"
            :harvest-season-options="harvestSeasonOptions"
            :currency-options="currencyOptions"
        />
        <AddBatchModal
            v-if="inventoryState === 'active'"
            v-model="addBatchOpen"
            inventory-context
            :process-options="processOptions"
            :variety-options="coffeeTypeOptions"
            :drying-method-options="dryingMethodOptions"
            :currency-options="currencyOptions"
            :milling-options="millingOptions"
            :available-farm-collections="availableFarmCollections"
        />
        <AddLotModal
            v-if="inventoryState === 'active'"
            v-model="addLotOpen"
            inventory-context
            :process-options="processOptions"
            :coffee-grade-options="coffeeGradeOptions"
            :packaging-type-options="packagingTypeOptions"
            :variety-options="coffeeTypeOptions"
            :origin-options="originOptions"
            :currency-options="currencyOptions"
            :currency-countries="currencyCountries"
            :available-batches="availableBatches"
            :flavor-options="flavorOptions"
            :body-options="bodyOptions"
            :acidity-options="acidityOptions"
            :aftertaste-options="aftertasteOptions"
            :aroma-options="aromaOptions"
        />
        </template>
    </MainLayout>
</template>

<style scoped>
/* Base icon rule — mirrors StoreInventoryLayout.vue's own base rule for
   the same Material Symbols font, loaded via the <Head> block above. */
.bi { line-height: 1; }

.inv-page { font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 20px; color: var(--dp-on-surface); }

.inv-mono { font-family: var(--dp-font-mono); }
.inv-muted { color: var(--dp-on-surface-variant); }
.inv-strong { font-weight: 700; color: var(--dp-on-surface); }
.inv-small { font-size: 11px; }
.inv-block { display: block; }
.inv-on-surface { color: var(--dp-on-surface); }
.inv-tone-text { color: var(--dp-primary); }
.inv-tone-text--secondary { color: var(--dp-on-secondary-container); }
.inv-error { color: var(--dp-error); font-weight: 600; }

/* ── Hero / sub-bar ──────────────────────────────────────────────────── */
.inv-hero { background: transparent; padding: 0; }
.inv-hero__top { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; flex-wrap: wrap; }
.inv-hero__text { min-width: 0; }
.inv-title { font-size: 28px; line-height: 1.2; font-weight: 800; letter-spacing: -.025em; color: var(--dp-on-surface); margin: 0; }
.inv-subtitle { font-size: 13px; line-height: 1.5; color: var(--dp-on-surface-variant); margin: 6px 0 0; }
.inv-action-button.el-button { height: 36px; margin: 0; padding: 0 13px; border-color: var(--dp-outline-variant); border-radius: 7px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: 12px; font-weight: 700; }
.inv-action-button.el-button:hover { border-color: var(--dp-primary); background: var(--dp-surface-container-low); color: var(--dp-primary); }
.inv-action-button.el-button i { margin-right: 6px; font-size: 14px; }
.inv-action-button--primary.el-button, .inv-action-button--primary.el-button:hover { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }

/* ── Buttons ─────────────────────────────────────────────────────────── */
.inv-btn { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px; border-radius: 6px; border: none; font-size: var(--dp-content-font-size); font-weight: 700; cursor: pointer; white-space: nowrap; transition: opacity .12s ease, background .12s ease; font-family: var(--dp-font-sans); }
.inv-btn .bi { font-size: 16px; }
.inv-btn--muted { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.inv-btn--muted:hover { background: var(--dp-surface-container-highest); }
.inv-btn--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-btn--primary:hover { opacity: .9; }
.inv-btn--block { width: 100%; justify-content: center; }

/* ── Body ────────────────────────────────────────────────────────────── */
.inv-body { display: flex; flex-direction: column; gap: 20px; }

/* Two-column grid */
.inv-grid { display: grid; grid-template-columns: 1fr; gap: 20px; align-items: start; }
.inv-col-main { display: flex; flex-direction: column; gap: 20px; min-width: 0; }
@media (max-width: 1180px) {
    .inv-grid { grid-template-columns: 1fr; }
}

/* Tab bar */
.inv-tabbar { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); padding: 8px; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.inv-tabbar__tabs { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
.inv-tab { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 6px; border: none; background: transparent; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); font-weight: 700; cursor: pointer; font-family: var(--dp-font-sans); transition: background .12s ease, color .12s ease; }
.inv-tab:hover { background: var(--dp-surface-container-low); }
.inv-tab--active { background: var(--dp-surface-container); color: var(--dp-primary); }
.inv-tab__count { font-family: var(--dp-font-mono); font-size: 10px; padding: 1px 6px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.inv-tab--active .inv-tab__count { background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-tabbar__actions { display: flex; align-items: center; gap: 6px; padding-right: 4px; }

/* Icon buttons */
.inv-icon-btn { display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 6px; border: none; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); cursor: pointer; transition: background .12s ease, color .12s ease; }
.inv-icon-btn:hover { background: var(--dp-surface-container); color: var(--dp-on-surface); }
.inv-icon-btn .bi { font-size: 17px; }

/* Table card */
.inv-table-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); overflow: hidden; }
.inv-table-card__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 18px; background: var(--dp-surface-container-low); flex-wrap: wrap; }
.inv-table-card__title { display: flex; align-items: center; gap: 8px; font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-on-surface); }
.inv-table-wrap { overflow-x: auto; }
.inv-table { width: 100%; border-collapse: collapse; text-align: left; font-size: var(--dp-content-font-size); }
.inv-table thead tr { background: var(--dp-surface-container-low); }
.inv-table th { padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: var(--dp-on-surface-variant); white-space: nowrap; }
.inv-table td { padding: 12px 14px; border-top: 1px solid var(--dp-outline-variant); vertical-align: middle; }
.inv-table tbody tr:hover { background: var(--dp-surface-container-low); }
.inv-table__row--link { cursor: pointer; }
.inv-table__row--link:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: -2px; }
.inv-table__empty { text-align: center; padding: 32px 14px; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.inv-table-card__foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 18px; background: var(--dp-surface-container-low); flex-wrap: wrap; }

/* Chips / flags */
.inv-chip { display: inline-flex; align-items: center; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-family: var(--dp-font-mono); font-weight: 700; background: var(--dp-surface-container); color: var(--dp-on-surface); white-space: nowrap; }
.inv-chip--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.inv-chip--tone { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.inv-chip--secondary { background: var(--dp-secondary-container); color: var(--dp-on-secondary-container); }
.inv-chip--a { background: var(--dp-surface-container); color: var(--dp-on-surface-variant); }

/* Secondary preview cards */
.inv-preview-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px; }
.inv-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); padding: 18px; display: flex; flex-direction: column; gap: 12px; }
.inv-card__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.inv-card__head-label { display: flex; align-items: center; gap: 8px; font-size: .75rem; font-weight: 800; text-transform: uppercase; color: var(--dp-on-surface); }
.inv-card__head-label .bi { font-size: 18px; }
.inv-card__title-plain { font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-on-surface); }

.inv-mini-list { display: flex; flex-direction: column; gap: 10px; }
.inv-mini-row { padding: 12px; background: var(--dp-surface-container-low); border-radius: 8px; }
.inv-mini-row__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: var(--dp-content-font-size); }
.inv-mini-row__meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 4px; font-size: 11px; color: var(--dp-on-surface-variant); }
.inv-mini-row__tags { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 8px; }
.inv-bar { width: 100%; height: 6px; border-radius: 999px; background: var(--dp-surface-container-high); overflow: hidden; margin-top: 8px; }
.inv-bar__fill { height: 100%; border-radius: 999px; background: var(--dp-primary); }

/* Inspection dossier */
.inv-dot { width: 10px; height: 10px; border-radius: 999px; background: var(--dp-primary); }
.inv-dossier { display: flex; flex-direction: column; gap: 14px; }
.inv-dossier__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding: 14px; background: var(--dp-surface-container-low); border-radius: 8px; }
.inv-eyebrow-sm { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-on-surface-variant); }
.inv-dossier__title { font-size: 1rem; font-weight: 800; color: var(--dp-on-surface); margin: 2px 0 0; }
.inv-dossier__panel { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 8px; padding: 10px 12px; display: flex; flex-direction: column; gap: 8px; }
.inv-dossier__panel--tight { gap: 6px; padding: 10px; }
.inv-dossier__section { display: flex; flex-direction: column; gap: 8px; }
.inv-kv { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: var(--dp-content-font-size); }
.inv-kv--sm { font-size: 11px; }
.inv-kv--divider { padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); font-size: var(--dp-content-font-size); }
.inv-dossier__market { flex-direction: row; align-items: center; justify-content: space-between; }
.inv-dossier__token { background: var(--dp-surface-container-low); border: none; }
.inv-dossier__actions { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }

@media (max-width: 640px) {
    .inv-hero { padding: 0; }
    .inv-stats { grid-template-columns: 1fr; }
    .inv-dossier__actions { grid-template-columns: 1fr; }
}
.inv-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
.inv-stat { min-width: 0; min-height: 130px; padding: 17px 18px; overflow: hidden; gap: 0; box-shadow: 0 2px 8px rgb(18 21 22 / 3%); }
.inv-stat__top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.inv-stat__label { color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
.inv-stat__value { display: block; margin-top: 13px; overflow: hidden; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: clamp(22px, 2vw, 28px); line-height: 1.1; font-weight: 800; letter-spacing: -.03em; text-overflow: ellipsis; white-space: nowrap; }
.inv-stat__value small { color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: 11px; font-weight: 600; letter-spacing: 0; }
.inv-stat__meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 11px; color: var(--dp-on-surface-variant); font-size: 10px; }
.inv-stat__meta strong { overflow: hidden; color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 10px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.inv-stat__icon { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border-radius: 8px; background: var(--dp-secondary-container); color: var(--dp-primary); font-size: 15px; }
.inv-stat--highlight { border-color: var(--dp-primary); background: var(--dp-primary); }
.inv-stat--highlight .inv-stat__label, .inv-stat--highlight .inv-stat__value, .inv-stat--highlight .inv-stat__meta { color: var(--dp-on-primary); }
.inv-stat--highlight .inv-stat__label, .inv-stat--highlight .inv-stat__meta { opacity: .85; }
.inv-stat--highlight .inv-stat__value small, .inv-stat--highlight .inv-stat__meta strong { color: var(--dp-on-primary); }
.inv-stat--highlight .inv-stat__icon { background: color-mix(in srgb, var(--dp-on-primary) 14%, transparent); color: var(--dp-on-primary); }
.inv-stats-note { grid-column: 1 / -1; margin: -5px 1px 0; color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.45; }
.inv-records { padding: 0; gap: 0; overflow: hidden; border-color: color-mix(in srgb, var(--dp-outline-variant) 82%, transparent); box-shadow: 0 5px 20px rgb(24 36 32 / 5%); }
.inv-record-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 24px; padding: 17px 20px; border-bottom: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-lowest); }
.inv-category-tabs { display: flex; flex: 0 1 auto; gap: 4px; min-width: 0; padding: 4px; border-radius: 8px; background: var(--dp-surface-container-low); }
.inv-category-tab { display: inline-flex; min-height: 46px; align-items: center; justify-content: center; gap: 10px; padding: 0 15px; border: 0; border-radius: 6px; background: transparent; color: var(--dp-on-surface-variant); font: 600 13px/1.2 var(--dp-font-sans); cursor: pointer; white-space: nowrap; transition: background-color .16s ease, color .16s ease, box-shadow .16s ease; }
.inv-category-tab > i { color: currentColor; font-size: 17px; }
.inv-category-tab:hover:not(.is-active) { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.inv-category-tab.is-active { background: var(--dp-primary); color: var(--dp-on-primary); box-shadow: 0 2px 5px rgb(0 0 0 / 12%); }
.inv-category-tab.is-active .inv-tab-count { background: color-mix(in srgb, var(--dp-on-primary) 14%, transparent); color: var(--dp-on-primary); }
.inv-tab-count { display: inline-flex; min-width: 24px; height: 24px; align-items: center; justify-content: center; padding: 0 6px; border-radius: 5px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font: 700 11px/1 var(--dp-font-mono); }
.inv-table-frame { width: 100%; overflow: hidden; border: 0; border-radius: 0; background: var(--dp-surface-container-lowest); }
.inv-row-primary { color: var(--dp-on-surface); font-weight: 700; }
.inv-row-secondary { display: block; margin-top: 4px; color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.35; }
:deep(.inv-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); --el-table-current-row-bg-color: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
:deep(.inv-el-table .el-table__inner-wrapper) { min-width: 0; }
:deep(.inv-el-table .cell) { padding-right: 7px; padding-left: 7px; line-height: 1.35; overflow-wrap: anywhere; white-space: normal; }
:deep(.inv-el-table .el-table__header-wrapper th.el-table__cell) { height: 58px; background: var(--dp-surface-container-low); }
:deep(.inv-el-table th.el-table__cell) { color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 750; letter-spacing: .03em; text-transform: uppercase; }
:deep(.inv-el-table th.el-table__cell .cell) { text-align: center; }
:deep(.inv-el-table td.el-table__cell) { height: 68px; color: var(--dp-on-surface); font-size: 12px; }
:deep(.inv-el-table .el-table__row--striped td.el-table__cell) { background: var(--dp-surface-container-lowest); }
:deep(.inv-el-table .el-table__inner-wrapper::before) { background: var(--dp-outline-variant); }
:deep(.inv-el-table .el-table__empty-text) { color: var(--dp-on-surface-variant); }
:deep(.inv-el-table .el-tag) { border-radius: 12px; font-size: 10px; font-weight: 700; }
:deep(.inv-el-table .el-button.is-link) { color: var(--dp-primary); font-weight: 700; }
.inv-table-pagination { display: flex; align-items: center; justify-content: space-between; gap: 14px; min-height: 60px; margin: 0; padding: 10px 20px; border-top: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); }
.inv-table-result-count { color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 550; }
:deep(.inv-table-pagination .el-pagination) { --el-pagination-button-bg-color: var(--dp-surface-container-lowest); --el-pagination-hover-color: var(--dp-primary); font-family: var(--dp-font-sans); }
.inv-mobile-records { display: none; }
.inv-mobile-record { display: flex; flex-direction: column; gap: 12px; padding: 14px; border: 1px solid var(--dp-outline-variant); border-radius: 9px; background: var(--dp-surface-container-lowest); }
.inv-mobile-record__head { display: flex; min-width: 0; align-items: flex-start; justify-content: space-between; gap: 10px; }
.inv-mobile-record__head > div { min-width: 0; }
.inv-mobile-record__head > div > strong { display: block; overflow-wrap: anywhere; color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 12px; }
.inv-mobile-record__head .el-tag { flex: 0 0 auto; max-width: 45%; white-space: normal; }
.inv-mobile-record__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.inv-mobile-record__grid > div { display: flex; min-width: 0; flex-direction: column; gap: 4px; padding: 9px; border-radius: 6px; background: var(--dp-surface-container-low); }
.inv-mobile-record__grid small { color: var(--dp-on-surface-variant); font-size: 9px; font-weight: 750; letter-spacing: .04em; text-transform: uppercase; }
.inv-mobile-record__grid strong { overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: 11px; line-height: 1.4; }
.inv-mobile-record > .el-button { align-self: flex-end; }
@media (max-width: 900px) {
    .inv-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; }
    .inv-record-toolbar { align-items: stretch; flex-direction: column; gap: 12px; }
    .inv-table-frame { display: none; }
    .inv-mobile-records { display: grid; gap: 10px; padding: 12px; background: var(--dp-surface-container-low); }
}
@media (max-width: 420px) {
    .inv-stat { min-height: 116px; padding: 13px; }
    .inv-record-toolbar { align-items: stretch; flex-direction: column; gap: 13px; padding: 13px; }
    .inv-category-tabs { width: 100%; }
    .inv-category-tab { min-width: 0; min-height: 42px; flex: 1 1 0; gap: 6px; padding: 0 6px; font-size: 10px; }
    .inv-category-tab > i { display: none; }
    .inv-tab-count { min-width: 19px; height: 19px; padding: 0 4px; font-size: 9px; }
    .inv-table-pagination { align-items: center; flex-direction: column; gap: 8px; padding: 11px 13px; }
    :deep(.inv-table-pagination .el-pagination) { align-self: flex-end; }
    .inv-mobile-records { gap: 8px; padding: 9px; }
    .inv-mobile-record { gap: 10px; padding: 11px; }
}
@media (max-width: 640px) {
    .inv-hero__top { align-items: stretch; flex-direction: column; gap: 14px; }
    .inv-stats { grid-template-columns: 1fr; }
}
.inv-gate { width: min(100%, 520px); margin: clamp(18px, 6vh, 70px) auto; padding: clamp(22px, 5vw, 38px); text-align: center; }
.inv-gate__icon { display: grid; width: 52px; height: 52px; place-items: center; margin: 0 auto 17px; border-radius: 50%; background: var(--dp-secondary-container); color: var(--dp-primary); font-size: 21px; }
.inv-gate .inv-title { margin: 3px 0 0; }
.inv-gate__copy { margin: 8px 0 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); line-height: 1.55; }
.inv-code-display { display: flex; align-items: center; justify-content: center; gap: 14px; margin: 24px 0; padding: 15px; border: 1px dashed var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-low); }
.inv-code-display strong { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: clamp(25px, 7vw, 34px); letter-spacing: .2em; }
.inv-code-form { display: flex; flex-direction: column; gap: 10px; text-align: left; }
.inv-code-form label { color: var(--dp-on-surface); font-size: var(--dp-content-font-size); font-weight: 700; }
.inv-code-form input { width: 100%; height: 42px; padding: 0 12px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font: 650 15px/1 var(--dp-font-mono); letter-spacing: .25em; }
.inv-code-form input:focus { border-color: var(--dp-primary); outline: 3px solid color-mix(in srgb, var(--dp-primary) 14%, transparent); }
.inv-countdown { display: flex; align-items: center; gap: 7px; color: var(--dp-on-surface-variant); font-size: 11px; }
.inv-code-form .inv-btn { margin-top: 5px; }
.inv-error { margin: 0; color: var(--dp-error); font-size: 11px; font-weight: 700; }
.inv-gate > .inv-btn { margin-top: 20px; }
@media (max-width: 640px) {
    .inv-code-display { align-items: stretch; flex-direction: column; }
    .inv-code-display .inv-btn { align-self: center; }
}

/* Match Coffee Exchange's compact, bordered workspace while keeping the
   inventory categories and quantities at the center of this page. */
.inv-page { gap: 14px; }
.inv-hero__top { align-items: center; gap: 14px; }
.inv-eyebrow { margin: 0; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; }
.inv-eyebrow span { padding: 0 5px; color: var(--dp-outline); }
.inv-title { margin: 4px 0; font-size: 1.75rem; }
.inv-subtitle { margin: 0; }
.inv-action-button.el-button { min-height: 38px; height: 38px; border-radius: var(--radius-control); font-size: .8125rem; }
.inv-action-button--primary.el-button,.inv-action-button--primary.el-button:hover { border-color: #000; background: #000; color: #fff; }
.inv-action-button--primary.el-button:hover { border-color: #262626; background: #262626; }
.inv-category-nav { display: flex; width: 100%; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; overflow: hidden; padding: 4px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--dp-surface-container-low); }
.inv-category-tabs { display: flex; flex: 0 1 auto; min-width: 0; gap: 3px; overflow-x: auto; padding: 0; scrollbar-width: none; }
.inv-category-tabs::-webkit-scrollbar { display: none; }
.inv-category-tab { min-height: 38px; flex: 0 0 auto; justify-content: center; gap: 7px; padding: 7px 10px; border: 1px solid transparent; border-radius: 7px; font-size: .78125rem; font-weight: 700; }
.inv-category-tab > i { font-size: 15px; }
.inv-category-tab:hover:not(.is-active) { background: var(--dp-surface-container-lowest); }
.inv-category-tab.is-active { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); box-shadow: none; }
.inv-category-tab.is-active .inv-tab-count { background: rgb(255 255 255 / 16%); color: var(--dp-on-primary); }
.inv-tab-count { min-width: 20px; height: auto; padding: 2px 6px; border-radius: 999px; font-size: .65625rem; }
.inv-category-actions { display: flex; min-width: 0; flex: 0 0 auto; align-items: center; justify-content: flex-end; gap: 5px; margin-left: auto; padding-left: 8px; border-left: 1px solid var(--card-border); }
.inv-category-actions .inv-action-button.el-button { min-height: 34px; height: 34px; padding: 0 9px; font-size: .75rem; }
.inv-category-actions .inv-action-button.el-button i { margin-right: 4px; }
.inv-stats { grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px; margin: 0; }
.inv-stat { min-height: 82px; padding: 9px 10px; border-color: var(--card-border); border-radius: var(--radius-card); box-shadow: none; }
.inv-stat__label { font-size: .8125rem; font-weight: 650; letter-spacing: 0; text-transform: none; }
.inv-stat__value { margin-top: 5px; font-size: 1.15rem; }
.inv-stat__value--units { overflow: hidden; font-family: var(--dp-font-sans); font-size: clamp(.75rem, .95vw, .875rem); line-height: 1.25; letter-spacing: 0; text-overflow: ellipsis; white-space: nowrap; }
.inv-stat__value small { font-size: .75rem; }
.inv-stat__meta { display: block; overflow: hidden; margin-top: 3px; font-size: .6875rem; line-height: 1.25; text-overflow: ellipsis; white-space: nowrap; }
.inv-stat__meta strong { font-size: .6875rem; }
.inv-stat__icon { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-secondary-container); color: var(--dp-primary); font-size: 15px; }
.inv-stat--highlight { border-color: var(--card-border); background: var(--dp-surface-container-lowest); }
.inv-stat--highlight .inv-stat__label,.inv-stat--highlight .inv-stat__value,.inv-stat--highlight .inv-stat__meta { color: inherit; }
.inv-stat--highlight .inv-stat__label,.inv-stat--highlight .inv-stat__meta { opacity: 1; }
.inv-stat--highlight .inv-stat__value small,.inv-stat--highlight .inv-stat__meta strong { color: var(--dp-on-surface-variant); }
.inv-stat--highlight .inv-stat__icon { background: var(--dp-surface-container-low); color: var(--dp-primary); }
.inv-records { border-color: var(--card-border); border-radius: var(--radius-card); box-shadow: none; }
.inv-record-toolbar { align-items: center; gap: 14px; padding: 12px; }
.inv-record-heading { min-width: 0; }
.inv-record-heading h2 { margin: 0; color: var(--dp-on-surface); font-size: 1rem; font-weight: 750; }
.inv-record-heading p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; }
.inv-table-frame { background: var(--dp-surface-container-lowest); }
:deep(.inv-el-table) { font-size: .875rem; }
:deep(.inv-el-table th.el-table__cell) { font-size: .75rem; }
:deep(.inv-el-table td.el-table__cell) { height: 58px; font-size: .875rem; }
:deep(.inv-el-table .el-tag) { font-size: .6875rem; }
.inv-row-secondary { font-size: .75rem; }
.inv-table-pagination { min-height: 48px; padding: 9px 12px; background: var(--dp-surface-container-lowest); }
.inv-mobile-record { gap: 9px; padding: 11px; border-radius: 7px; }
.inv-mobile-record__grid { gap: 6px; }
.inv-mobile-record__grid > div { padding: 8px; border: 1px solid var(--card-border); border-radius: 6px; background: var(--dp-surface-container-lowest); }
.inv-mobile-record__grid small { font-size: .6875rem; }
.inv-mobile-record__grid strong { font-size: .8125rem; }
@media (min-width: 700px) {
    .inv-category-tab { flex: 0 0 auto; }
}
@media (max-width: 900px) {
    .inv-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .inv-record-toolbar { align-items: stretch; }
}
@media (max-width: 640px) {
    .inv-hero__top { align-items: flex-start; }
    .inv-category-nav { align-items: stretch; flex-direction: column; }
    .inv-category-tabs { width: 100%; }
    .inv-category-actions { justify-content: flex-end; margin: 0; padding: 5px 0 0; border-top: 1px solid var(--card-border); border-left: 0; }
    .inv-category-actions .inv-action-button.el-button { flex: 1 1 auto; }
    .inv-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 7px; }
    .inv-stat { min-height: 68px; padding: 8px; }
    .inv-stat__label { font-size: .75rem; }
    .inv-stat__value { font-size: 1.05rem; }
    .inv-stat__meta { align-items: flex-start; flex-direction: column; gap: 2px; }
}
@media (max-width: 420px) {
    .inv-category-tab { min-width: max-content; min-height: 38px; flex: 0 0 auto; gap: 6px; padding: 7px 9px; font-size: .75rem; }
    .inv-category-tab > i { display: inline; }
    .inv-tab-count { min-width: 18px; height: auto; font-size: .65625rem; }
}
@media (max-width: 360px) {
    .inv-stats { grid-template-columns: 1fr; }
}
.inv-inventory-filter-form { grid-template-columns: minmax(190px,1.35fr) repeat(3,minmax(130px,.8fr)) max-content max-content; }
@media (max-width: 1160px) {
    .inv-inventory-filter-form { grid-template-columns: repeat(2,minmax(0,1fr)) max-content max-content; }
}
@media (max-width: 760px) {
    .inv-inventory-filter-form { grid-template-columns: repeat(2,minmax(0,1fr)); }
    .inv-inventory-filter-form .market-filter-search { grid-column: 1 / -1; }
}
</style>
