<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import AddFarmCollectionModal from '@/Components/Modals/AddFarmCollectionModal.vue';

const props = defineProps({
    coffeeTypeOptions: { type: Array, default: () => [] },
    harvestSeasonOptions: { type: Array, default: () => [] },
    currencyOptions: { type: Array, default: () => [] },
    farmCollections: { type: Array, default: () => [] },
    kpiCards: { type: Array, default: () => [] },
    inventoryAvailability: { type: Array, default: () => [] },
});

const addCollectionOpen = ref(false);

const activeTab = ref('all');

const corridor = ref({
    badge: 'Farm Collection Overview',
    sessionId: 'FC-UG-001',
    greeting: 'My Farm Collection',
    subtitle: 'Review collection activity, coffee volumes, and progress into processing and trade.',
});

const fallbackFarmCollectionStats = computed(() => {
    const collections = props.farmCollections;
    const linked = collections.filter((collection) => collection.batches?.length || collection.batch).length;
    const coffeeKg = collections
        .filter((collection) => String(collection.unit || '').toLowerCase() === 'kg')
        .reduce((total, collection) => total + Number(collection.quantity || 0), 0);

    return [
        { icon: 'receipt', label: 'Collections', value: String(collections.length), note: 'Total recorded' },
        { icon: 'distribute-vertical', label: 'Coffee collected', value: coffeeKg.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }), unit: 'kg', note: 'Collected weight' },
        { icon: 'cash-coin', label: 'Awaiting payment', value: String(collections.filter((collection) => collection.payment_status === 'pending').length), note: 'Need payment' },
        { icon: 'box-seam', label: 'Awaiting batch', value: String(Math.max(collections.length - linked, 0)), note: 'Not in a batch' },
    ];
});

const kpis = computed(() => {
    const icons = {
        receipt: 'bi-receipt',
        'distribute-vertical': 'bi-boxes',
        'cash-coin': 'bi-cash-coin',
        'arrow-left-right': 'bi-arrow-left-right',
        'box-seam': 'bi-box-seam',
    };

    return (props.kpiCards.length ? props.kpiCards : fallbackFarmCollectionStats.value)
        .filter((kpi) => kpi.label !== 'Linked to Batches')
        .map((kpi) => ({
        label: ({
            'Coffee Collected': 'Coffee collected',
            'Pending Payment': 'Awaiting payment',
            'Awaiting Batching': 'Awaiting batch',
        })[kpi.label] || kpi.label,
        value: kpi.value,
        unit: kpi.unit || '',
        meta: ({
            Collections: 'Total recorded',
            'Coffee Collected': 'Collected weight',
            'Pending Payment': 'Need payment',
            'Awaiting Batching': 'Not in a batch',
        })[kpi.label] || kpi.note || '',
        icon: icons[kpi.icon] || 'bi-clipboard-data',
        highlight: kpi.label === 'Pending Payment',
    }));
});

function allocationStatus(collection) {
    const quantity = Number(collection.quantity || 0);
    const available = Number(collection.available_quantity ?? quantity);
    const allocated = Math.max(Number(collection.allocated_quantity ?? quantity - available), 0);

    if (allocated <= 0) return 'unprocessed';
    return allocated >= quantity ? 'fully_allocated' : 'partially_allocated';
}

const collectionTabs = computed(() => {
    const counts = props.farmCollections.reduce((result, collection) => {
        result[allocationStatus(collection)] += 1;
        return result;
    }, { unprocessed: 0, partially_allocated: 0, fully_allocated: 0 });

    return [
        { id: 'all', label: 'All Collections', count: props.farmCollections.length },
        { id: 'unprocessed', label: 'Unprocessed', count: counts.unprocessed },
        { id: 'partially_allocated', label: 'Partially Allocated', count: counts.partially_allocated },
        { id: 'fully_allocated', label: 'Fully Allocated', count: counts.fully_allocated },
    ];
});

const filteredFarmCollections = computed(() => activeTab.value === 'all'
    ? props.farmCollections
    : props.farmCollections.filter((collection) => allocationStatus(collection) === activeTab.value));

function allocationLabel(collection) {
    return ({
        unprocessed: 'Unprocessed',
        partially_allocated: 'Partial',
        fully_allocated: 'Allocated',
    })[allocationStatus(collection)];
}

function allocatedQuantity(collection) {
    const quantity = Number(collection.quantity || 0);
    const available = Number(collection.available_quantity ?? quantity);
    return Math.max(Number(collection.allocated_quantity ?? quantity - available), 0);
}

function tagType(tone) {
    if (tone === 'success' || tone === 'primary') return 'success';
    if (tone === 'warning' || tone === 'secondary') return 'warning';
    if (tone === 'danger') return 'danger';
    return 'info';
}
</script>

<template>
    <MainLayout title="My Farm Collection">
        <div class="inv-page">
            <header class="inv-hero">
                <div class="inv-hero__top">
                    <div class="inv-hero__text">
                        <p class="inv-eyebrow">
                            Bean Origin <span>/</span> Farm Collection <span>/</span> My Farm Collection
                        </p>
                        <div class="inv-title-row">
                            <h1 class="dp-display-md inv-title">{{ corridor.greeting }}</h1>
                            <el-tag type="success" effect="dark" round>
                                <i class="bi bi-broadcast" aria-hidden="true"></i> {{ corridor.badge }}
                            </el-tag>
                            <span class="inv-chip inv-chip--tone">Session: {{ corridor.sessionId }}</span>
                        </div>
                        <p class="dp-body-md inv-subtitle">{{ corridor.subtitle }}</p>
                    </div>

                </div>
            </header>

            <nav class="inv-category-nav" aria-label="Exchange sections and omni command">
                <div class="inv-category-tabs" role="tablist" aria-label="Farm collection allocation status">
                    <button
                        v-for="tab in collectionTabs"
                        :key="tab.id"
                        type="button"
                        role="tab"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === tab.id }"
                        :aria-selected="activeTab === tab.id"
                        @click="activeTab = tab.id"
                    >
                        <span>{{ tab.label }}</span>
                        <span class="inv-tab-count">{{ tab.count }}</span>
                    </button>
                </div>

                <div class="inv-category-actions">
                    <el-button type="primary" class="inv-action-button inv-action-button--primary" @click="addCollectionOpen = true">
                        <i class="bi bi-plus-circle" aria-hidden="true"></i><span>Add Farm Collection</span>
                    </el-button>
                    <el-button class="inv-action-button">
                        <i class="bi bi-bar-chart-line" aria-hidden="true"></i><span>Explore Exchange</span>
                    </el-button>
                </div>
            </nav>

            <section class="inv-stats" aria-label="Core business KPIs">
                <article
                    v-for="kpi in kpis"
                    :key="kpi.label"
                    class="inv-card inv-stat"
                    :class="{ 'inv-stat--highlight': kpi.highlight }"
                >
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">{{ kpi.label }}</span>
                        <span class="inv-stat__icon"><i class="bi" :class="kpi.icon" aria-hidden="true"></i></span>
                    </div>
                    <strong class="inv-stat__value">{{ kpi.value }} <small>{{ kpi.unit }}</small></strong>
                    <div class="inv-stat__meta">
                        <span>{{ kpi.meta }}</span>
                        <el-tag v-if="kpi.delta" :type="tagType(kpi.deltaTone)" size="small" effect="plain" round>{{ kpi.delta }}</el-tag>
                    </div>
                </article>
            </section>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__left inv-records inv-farmgate-panel inv-inventory-panel" aria-labelledby="inventory-title">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2 id="inventory-title">Inventory</h2>
                        </div>
                    </div>
                    <nav class="inv-inventory-list" aria-label="Inventory categories">
                        <Link
                            v-for="item in inventoryAvailability"
                            :key="item.route"
                            :href="route(item.route)"
                            class="inv-inventory-item"
                        >
                            <span class="inv-inventory-item__icon"><i class="bi" :class="item.icon" aria-hidden="true"></i></span>
                            <span class="inv-inventory-item__copy">
                                <strong>{{ item.label }}</strong>
                                <small>{{ item.quantity_label }}</small>
                            </span>
                            <span class="inv-inventory-item__quantity">{{ Number(item.quantity_kg || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }} <small>kg</small></span>
                            <i class="bi bi-chevron-right inv-inventory-item__arrow" aria-hidden="true"></i>
                        </Link>
                    </nav>
                </section>

                <section class="inv-card inv-split-grid__right inv-collection-section" aria-labelledby="collections-table-title">
                    <div class="inv-record-toolbar">
                        <div class="inv-record-heading">
                            <h2 id="collections-table-title"><i class="bi bi-collection" aria-hidden="true"></i> My collections</h2>
                            <p>{{ filteredFarmCollections.length }} collection{{ filteredFarmCollections.length === 1 ? '' : 's' }}</p>
                        </div>
                        <span class="inv-chip inv-chip--fixed"><i class="bi bi-box-seam" aria-hidden="true"></i> {{ collectionTabs.find((tab) => tab.id === activeTab)?.label }}</span>
                    </div>

                    <div class="inv-table-frame inv-collection-table-frame">
                        <el-table :data="filteredFarmCollections" row-key="id" stripe class="inv-el-table" table-layout="fixed" style="width: 100%">
                            <el-table-column label="Collection" min-width="95">
                                <template #default="{ row }">
                                    <Link :href="route('farm-collection.show', row.id)" class="app-table-code inv-collection-link">{{ row.collection_code || `FC-${row.id}` }}</Link>
                                    <small class="inv-row-secondary">{{ row.collection_date || '—' }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Farm / coffee" min-width="110">
                                <template #default="{ row }">
                                    <strong class="inv-row-primary">{{ row.farm?.name || `Farm #${row.farm_id}` }}</strong>
                                    <small class="inv-row-secondary">{{ [row.coffee_type, row.variety].filter(Boolean).join(' · ') || 'Coffee not specified' }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Collected / allocated" min-width="125">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-row-primary">{{ Number(row.quantity || 0).toLocaleString() }} {{ row.unit || '' }}</strong>
                                    <small class="inv-row-secondary">{{ allocatedQuantity(row).toLocaleString() }} {{ row.unit || '' }} allocated</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Allocation" min-width="105">
                                <template #default="{ row }"><el-tag size="small" effect="plain">{{ allocationLabel(row) }}</el-tag></template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div class="inv-collection-mobile">
                        <article v-for="row in filteredFarmCollections" :key="row.id" class="inv-collection-mobile__item">
                            <div class="inv-collection-mobile__head">
                                <Link :href="route('farm-collection.show', row.id)" class="app-table-code inv-collection-link">{{ row.collection_code || `FC-${row.id}` }}</Link>
                                <el-tag size="small" effect="plain">{{ allocationLabel(row) }}</el-tag>
                            </div>
                            <strong class="inv-row-primary">{{ row.farm?.name || `Farm #${row.farm_id}` }}</strong>
                            <small class="inv-row-secondary">{{ [row.coffee_type, row.variety].filter(Boolean).join(' · ') || 'Coffee not specified' }}</small>
                            <div class="inv-collection-mobile__details">
                                <span><small>Collected</small><strong>{{ Number(row.quantity || 0).toLocaleString() }} {{ row.unit || '' }}</strong></span>
                                <span><small>Allocated</small><strong>{{ allocatedQuantity(row).toLocaleString() }} {{ row.unit || '' }}</strong></span>
                                <span><small>Date</small><strong>{{ row.collection_date || '—' }}</strong></span>
                            </div>
                        </article>
                        <el-empty v-if="filteredFarmCollections.length === 0" description="No collections in this view" :image-size="48" />
                    </div>
                </section>
            </div>

        </div>
        <AddFarmCollectionModal
            v-model="addCollectionOpen"
            :coffee-type-options="props.coffeeTypeOptions"
            :harvest-season-options="props.harvestSeasonOptions"
            :currency-options="props.currencyOptions"
        />
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }

.inv-page { font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 14px; color: var(--dp-on-surface); }
.inv-mono { font-family: var(--dp-font-mono); }
.inv-block { display: block; }

.inv-hero { background: transparent; padding: 0; }
.inv-hero__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
.inv-hero__text { min-width: 0; }
.inv-eyebrow { margin: 0; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; }
.inv-eyebrow span { padding: 0 5px; color: var(--dp-outline); }
.inv-eyebrow-sm { color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
.inv-title-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 4px 0; }
.inv-title { margin: 0; font-size: 1.75rem; line-height: 1.2; font-weight: 800; letter-spacing: -.025em; color: var(--dp-on-surface); }
.inv-subtitle { font-size: .8125rem; line-height: 1.5; color: var(--dp-on-surface-variant); margin: 0; }

.inv-category-nav { display: flex; width: 100%; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; padding: 4px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--dp-surface-container-low); flex-wrap: wrap; }
.inv-category-tabs { display: flex; flex: 0 1 auto; min-width: 0; gap: 3px; overflow-x: auto; scrollbar-width: none; }
.inv-category-tabs::-webkit-scrollbar { display: none; }
.inv-category-tab { display: inline-flex; min-height: 38px; align-items: center; gap: 7px; padding: 7px 10px; border: 1px solid transparent; border-radius: 7px; background: transparent; color: var(--dp-on-surface-variant); font: 700 .78125rem/1.2 var(--dp-font-sans); cursor: pointer; white-space: nowrap; }
.inv-category-tab:hover:not(.is-active) { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.inv-category-tab.is-active { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-tab-count { display: inline-flex; min-width: 20px; padding: 2px 6px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font: 700 .65625rem/1 var(--dp-font-mono); }
.inv-category-tab.is-active .inv-tab-count { background: rgb(255 255 255 / 16%); color: var(--dp-on-primary); }

.inv-category-actions { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.inv-action-button.el-button { min-height: 34px; height: 34px; margin: 0; padding: 0 10px; border-color: var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 700; }
.inv-action-button.el-button:hover { border-color: var(--dp-primary); background: var(--dp-surface-container-low); color: var(--dp-primary); }
.inv-action-button.el-button i { margin-right: 4px; font-size: 13px; }
.inv-action-button--primary.el-button, .inv-action-button--primary.el-button:hover { border-color: #000; background: #000; color: #fff; }

.inv-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 14px; display: flex; flex-direction: column; gap: 12px; }

.inv-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px; margin: 0; }
.inv-stat { min-width: 0; min-height: 82px; padding: 8px 10px; gap: 0; }
.inv-stat__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.inv-stat__label { color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 650; }
.inv-stat__value { display: block; margin-top: 3px; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.25rem; line-height: 1.1; font-weight: 800; letter-spacing: -.03em; }
.inv-stat__value small { color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 600; }
.inv-stat__meta { display: flex; align-items: center; justify-content: space-between; gap: 6px; margin-top: 4px; color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.3; }
.inv-stat__icon { display: grid; width: 24px; height: 24px; flex: 0 0 24px; place-items: center; border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 12px; }
.inv-split-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; }
.inv-split-grid__left { grid-column: span 5; }
.inv-split-grid__right { grid-column: span 7; }
.inv-inventory-panel { grid-column: span 4; }
.inv-collection-section { grid-column: span 8; }
.inv-farmgate-panel { order: 2; }
.inv-collection-section { order: 1; min-width: 0; gap: 0; padding: 0; overflow: hidden; }
.inv-collection-section .inv-record-heading h2 .bi { margin-right: 6px; font-size: .9em; }
.inv-inventory-panel { gap: 0; padding: 0; overflow: hidden; }
.inv-inventory-list { display: flex; flex-direction: column; }
.inv-inventory-item { display: flex; align-items: center; gap: 12px; min-width: 0; padding: 15px 14px; border-top: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface); text-decoration: none; transition: background-color .15s ease; }
.inv-inventory-item:hover { background: var(--dp-surface-container-low); color: var(--dp-on-surface); }
.inv-inventory-item:focus-visible { position: relative; outline: 2px solid var(--dp-primary); outline-offset: -2px; }
.inv-inventory-item__icon { display: grid; width: 36px; height: 36px; flex: 0 0 36px; place-items: center; border-radius: 8px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 15px; }
.inv-inventory-item__copy { display: flex; flex: 1; min-width: 0; flex-direction: column; gap: 3px; }
.inv-inventory-item__copy strong { font-size: .875rem; font-weight: 700; }
.inv-inventory-item__copy small { color: var(--dp-on-surface-variant); font-size: .75rem; }
.inv-inventory-item__quantity { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .9375rem; font-weight: 750; white-space: nowrap; }
.inv-inventory-item__quantity small { color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 600; }
.inv-inventory-item__arrow { color: var(--dp-on-surface-variant); font-size: .75rem; }

.inv-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; border-radius: 4px; font-size: .6875rem; font-family: var(--dp-font-mono); font-weight: 700; background: var(--dp-surface-container); color: var(--dp-on-surface); white-space: nowrap; }
.inv-chip--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.inv-chip--tone { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }

.inv-records { padding: 0; gap: 0; overflow: hidden; }
.inv-record-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 12px; border-bottom: 1px solid var(--dp-outline-variant); flex-wrap: wrap; }
.inv-record-heading h2 { margin: 0; font-size: 1rem; font-weight: 750; color: var(--dp-on-surface); }
.inv-record-heading p { margin: 3px 0 0; font-size: .8125rem; color: var(--dp-on-surface-variant); }
.inv-record-heading-title { margin: 0; font-size: 1.05rem; font-weight: 800; color: var(--dp-on-surface); }

.inv-table-frame { width: 100%; overflow: hidden; background: var(--dp-surface-container-lowest); }
.inv-collection-table-frame { display: block; width: 100%; min-width: 0; }
.inv-collection-table-frame :deep(.el-table) { width: 100% !important; }
.inv-collection-mobile { display: none; }
.inv-collection-mobile__item { display: flex; min-width: 0; flex-direction: column; gap: 4px; padding: 12px; border-bottom: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-lowest); }
.inv-collection-mobile__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.inv-collection-mobile__details { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; margin-top: 5px; }
.inv-collection-mobile__details span { display: flex; min-width: 0; flex-direction: column; gap: 2px; }
.inv-collection-mobile__details small { color: var(--dp-on-surface-variant); font-size: .625rem; text-transform: uppercase; }
.inv-collection-mobile__details strong { color: var(--dp-on-surface); font-size: .75rem; overflow-wrap: anywhere; }
.inv-row-primary { color: var(--dp-on-surface); font-weight: 700; }
.inv-collection-link { display: block; color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: .75rem; font-weight: 750; letter-spacing: -.01em; text-decoration: none; overflow-wrap: anywhere; }
.inv-collection-link:hover { color: var(--dp-on-surface); text-decoration: none; }
.inv-collection-link:focus-visible { border-radius: 3px; outline: 2px solid var(--dp-primary); outline-offset: 2px; }
.inv-row-secondary { display: block; margin-top: 2px; color: var(--dp-on-surface-variant); font-size: .75rem; }
:deep(.inv-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .875rem; }
:deep(.inv-el-table td.el-table__cell) { height: 58px; }
:deep(.inv-el-table .el-button.is-link) { color: var(--dp-primary); font-weight: 700; }

@media (max-width: 1100px) {
    .inv-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 960px) {
    .inv-split-grid__left, .inv-split-grid__right { grid-column: span 12; }
}
@media (max-width: 900px) {
    .inv-table-frame { display: none; }
    .inv-collection-mobile { display: grid; }
}
@media (max-width: 640px) {
    .inv-stats { grid-template-columns: 1fr; }
}
</style>
