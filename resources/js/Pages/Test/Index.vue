<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import FilterForm from '@/Components/Marketplace/FilterForm.vue';

const props = defineProps({
    batch: {
        type: Object,
        default: () => ({
            id: 124,
            code: 'BAT-000124',
            status: 'Ready for Lot Creation',
            processBadge: 'Natural Sun-Dried',
            coffeeTitle: 'Uganda Robusta (KR Clones)',
            createdAt: '15 September 2026',
            location: 'Central Uganda, Mukono District',
            hash: '0xb7e2...94a1',
            inputQuantityKg: 1000,
            collectionsCount: 3,
            cleanQuantityKg: 850,
            outturnLossKg: 150,
            outturnLossPct: 15.0,
            species: 'Robusta',
            botanicalName: 'Robusta (Coffea canephora)',
            variety: 'NARO-Kituza KR Clones (KR1-KR7)',
            originCountry: 'Uganda (East Africa)',
            regionDistrict: 'Central Uganda, Mukono District',
            harvestPeriod: 'Main Crop 2025 / Jan 2026',
            processingMethod: 'Natural Sun-Dried (Raised Beds)',
            dryMillStation: 'Mukono Central Station & Dry Mill',
            ucdaCompliance: 'Pre-Approved #UG-2026-88',
            scopeSummary:
                'This Batch contains Robusta coffee aggregated from three verified farm collection events in the Mukono basin and processed together at the Central Milling Station for commercial lot creation and export grading.',
            yieldNote:
                '150 kg reduction accounted for moisture loss (-40kg to 11.2%), husk and parchment separation (-60kg), and screen 15/17 sorting removal (-50kg).',
            warehouse: {
                status: 'Stored & Ready',
                facility: 'Kampala Coffee Bonded Warehouse (Depot #4)',
                bay: 'Depot #Kampala-04, Bay 3B',
                dateStored: '15 September 2026',
                quantityText: '850 kg (14.2 × 60kg Sacks)',
                climate: '18°C - 21°C • 58% Relative Humidity',
                pallet: 'Palletized & Raised (15cm off deck)',
                packaging: 'GrainPro Hermetic + Food-Grade Jute',
            },
            quality: {
                lab: 'Certified Q-Robusta verification executed at Mukono Cupping Lab #3',
                cqiScore: '82.50',
                cqiGrade: 'Fine Robusta G1',
                screenSize: 'Scr 18',
                retention: '92.4% Retention',
                moisture: '11.2%',
                moistureStatus: 'Optimal (10-12%)',
                waterActivity: '0.54',
                waterActivityStatus: 'Safe (<0.65 aw)',
                primaryDefects: '0 Defects',
                secondaryDefects: '2 minor quakers',
                assessmentDate: '14 Sep 2026',
                inspector: 'Q-Robusta #4819',
                flavorNotes: ['Dark Cocoa Nibs', 'Molasses', 'Toasted Hazelnut', 'Sweet Cedar'],
                sensorySummary: 'Heavy body, clean finish with cane syrup sweetness.',
            },
        }),
    },
});

const activeTab = ref('collections');

const waterfallSteps = ref([
    { step: '01. INTAKE', badge: '100%', tone: 'neutral', value: '1,000', unit: 'kg', label: 'Cherry Intake', note: 'Aggregated Farm Harvest', highlight: false },
    { step: '02. HULLING', badge: '-50 kg', tone: 'danger', value: '950', unit: 'kg', label: 'Dry Process De-hull', note: 'Parchment eliminated', highlight: false },
    { step: '03. DRYING', badge: '-50 kg', tone: 'danger', value: '900', unit: 'kg', label: 'Raised Bed Solar', note: 'Target: 11.2% Moisture', highlight: false },
    { step: '04. CLEAN BATCH', badge: '85% Net', tone: 'primary', value: '850', unit: 'kg', label: 'Screen 18 Graded', note: 'Ready for Lot Allocation', highlight: true },
]);

const yieldSegments = ref([
    { label: '850 kg Commercial Export Grade', width: '85%', color: 'primary', title: 'Net Commercial Clean: 850 kg' },
    { label: '50 kg Husk/Parchment', width: '5%', color: 'secondary', title: 'Husk Elimination: 50 kg' },
    { label: '50 kg Evap Moisture', width: '5%', color: 'secondary-fixed', title: 'Moisture Loss: 50 kg' },
    { label: '50 kg Screen 15/17 Offgrade', width: '5%', color: 'error', title: 'Screen 15/17 Separation: 50 kg' },
]);

const collections = ref([
    { id: 1, code: 'FC-001', farm: 'Kato Family Farm', plot: 'Plot #MK-01 • Verified Smallholder', date: '10 Sep 2026', qtyKg: 300, moisture: '12.0%', status: 'Accepted' },
    { id: 2, code: 'FC-002', farm: 'Namaganda Estate', plot: 'Plot #MK-04 • Verified Smallholder', date: '11 Sep 2026', qtyKg: 400, moisture: '11.8%', status: 'Accepted' },
    { id: 3, code: 'FC-003', farm: 'Ssemwogerere Plot', plot: 'Plot #MK-09 • Verified Smallholder', date: '12 Sep 2026', qtyKg: 300, moisture: '11.9%', status: 'Accepted' },
]);

const processingRecords = ref([
    {
        id: 1,
        icon: 'bi-sun',
        title: 'Sun Drying Stabilization',
        date: '12 Sep 2026',
        description: 'Raised Sun Beds #4, Mukono Station • Moisture dropped from 14.5% to 12.1%',
        supervisor: 'Sarah Nabatanzi',
        massLabel: 'Mass In / Out',
        massValue: '1,000 kg → 950 kg',
        status: 'Passed',
        tagType: 'info',
    },
    {
        id: 2,
        icon: 'bi-tools',
        title: 'Hulling & Mechanical Cleaning',
        date: '13 Sep 2026',
        description: 'Cimbria Huller Line 2 • Parchment and husks evacuated; hermetic density separator used',
        supervisor: 'David Ochieng',
        massLabel: 'Mass In / Out',
        massValue: '950 kg → 900 kg',
        status: 'Passed',
        tagType: 'info',
    },
    {
        id: 3,
        icon: 'bi-funnel',
        title: 'Optical Sorting & Screen 18 Grading',
        date: '14 Sep 2026',
        description: 'Satake Optical Sorter • Screen 18 selection; 50 kg screen 15/17 off-grade separated',
        supervisor: 'Emmanuel Kato',
        massLabel: 'Mass In / Out',
        massValue: '900 kg → 850 kg',
        status: 'Screen 18 Q-Grade',
        tagType: 'success',
    },
    {
        id: 4,
        icon: 'bi-building',
        title: 'Storage Staging & Sealed Packaging',
        date: '15 Sep 2026',
        description: 'Kampala Bonded Depot Bay 3 • Sealed in GrainPro hermetic liners inside jute bags',
        supervisor: 'Grace Akello',
        massLabel: 'Quantity Sealed',
        massValue: '850 kg (Net Export)',
        status: 'Vault Staged',
        tagType: 'success',
    },
]);

const custodySteps = ref([
    { step: '1', title: '1. Farm Collections', meta: '3 Farms • 1,000 kg', state: 'done' },
    { step: '2', title: '2. This Batch', meta: 'BAT-000124 • 850 kg', state: 'active' },
    { step: '3', title: '3. Commercial Lot', meta: 'Action Required', state: 'next' },
    { step: '4', title: '4. Marketplace / Auction', meta: 'Terminal Trading', state: 'muted' },
]);

const filterSearchDraft = ref('');
const filterStatusDraft = ref('');
const filterSearch = ref('');
const filterStatus = ref('');
const tablePage = ref(1);
const tablePageSize = 10;

const availableStatuses = computed(() => {
    const source = activeTab.value === 'collections' ? collections.value : processingRecords.value;
    return [...new Set(source.map((item) => item.status).filter(Boolean))];
});

const filteredCollections = computed(() => {
    const q = filterSearch.value.trim().toLowerCase();
    return collections.value.filter((row) => {
        if (filterStatus.value && row.status !== filterStatus.value) return false;
        if (!q) return true;
        return [row.code, row.farm, row.plot, row.status].join(' ').toLowerCase().includes(q);
    });
});

const filteredProcessingRecords = computed(() => {
    const q = filterSearch.value.trim().toLowerCase();
    return processingRecords.value.filter((row) => {
        if (filterStatus.value && row.status !== filterStatus.value) return false;
        if (!q) return true;
        return [row.title, row.description, row.supervisor, row.status].join(' ').toLowerCase().includes(q);
    });
});

const activeCount = computed(() =>
    activeTab.value === 'collections' ? filteredCollections.value.length : filteredProcessingRecords.value.length,
);

const pagedCollections = computed(() => {
    const start = (tablePage.value - 1) * tablePageSize;
    return filteredCollections.value.slice(start, start + tablePageSize);
});

const pagedProcessingRecords = computed(() => {
    const start = (tablePage.value - 1) * tablePageSize;
    return filteredProcessingRecords.value.slice(start, start + tablePageSize);
});

function switchTab(tab) {
    activeTab.value = tab;
    filterStatusDraft.value = '';
    filterStatus.value = '';
    tablePage.value = 1;
}

function applyFilters() {
    filterSearch.value = filterSearchDraft.value.trim();
    filterStatus.value = filterStatusDraft.value;
    tablePage.value = 1;
}

function clearFilters() {
    filterSearchDraft.value = '';
    filterStatusDraft.value = '';
    filterSearch.value = '';
    filterStatus.value = '';
    tablePage.value = 1;
}

function formatQty(value) {
    return Number(value || 0).toLocaleString();
}

function openCollection(row) {
    if (row?.id && typeof route === 'function') {
        router.visit(route('farm-collection.show', row.id));
    }
}
</script>

<template>
    <MainLayout :title="`Batch ${batch.code}`">
        <div class="inv-page">
            <header class="inv-hero">
                <div class="inv-hero__top">
                    <div class="inv-hero__text">
                        <p class="inv-eyebrow">
                            Inventory <span>/</span> Batches <span>/</span> {{ batch.code }}
                        </p>
                        <div class="inv-title-row">
                            <h1 class="dp-display-md inv-title">Batch #{{ batch.code }}</h1>
                            <el-tag type="success" effect="dark" round>
                                <i class="bi bi-check-circle" aria-hidden="true"></i> {{ batch.status }}
                            </el-tag>
                            <span class="inv-chip inv-chip--tone">
                                <i class="bi bi-flower1" aria-hidden="true"></i> {{ batch.processBadge }}
                            </span>
                        </div>
                        <p class="dp-body-md inv-subtitle inv-meta-line">
                            <span>Coffee: <strong class="inv-tone-text">{{ batch.coffeeTitle }}</strong></span>
                            <span>•</span>
                            <span>Created: {{ batch.createdAt }}</span>
                            <span>•</span>
                            <span><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ batch.location }}</span>
                            <span class="inv-mono inv-hash">Hash: {{ batch.hash }}</span>
                        </p>
                    </div>
                </div>
            </header>

            <nav class="inv-category-nav" aria-label="Batch sections and actions">
                <div class="inv-category-tabs" role="group">
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'collections' }"
                        @click="switchTab('collections')"
                    >
                        <i class="bi bi-truck" aria-hidden="true"></i>
                        <span>Farm collections</span>
                        <span class="inv-tab-count">{{ collections.length }}</span>
                    </button>
                    <button
                        type="button"
                        class="inv-category-tab"
                        :class="{ 'is-active': activeTab === 'processing' }"
                        @click="switchTab('processing')"
                    >
                        <i class="bi bi-gear" aria-hidden="true"></i>
                        <span>Processing audit</span>
                        <span class="inv-tab-count">{{ processingRecords.length }}</span>
                    </button>
                </div>

                <div class="inv-category-actions" aria-label="Batch actions">
                    <el-button class="inv-action-button">
                        <i class="bi bi-pencil" aria-hidden="true"></i><span>Edit Batch</span>
                    </el-button>
                    <el-button class="inv-action-button">
                        <i class="bi bi-clipboard2-pulse" aria-hidden="true"></i><span>Record Quality</span>
                    </el-button>
                    <el-button class="inv-action-button">
                        <i class="bi bi-sliders" aria-hidden="true"></i><span>Record Processing</span>
                    </el-button>
                    <el-button class="inv-action-button">
                        <i class="bi bi-plus-circle" aria-hidden="true"></i><span>Add Collection</span>
                    </el-button>
                    <el-button type="primary" class="inv-action-button inv-action-button--primary">
                        <i class="bi bi-archive" aria-hidden="true"></i><span>Create Lot</span>
                    </el-button>
                </div>
            </nav>

            <section class="inv-stats inv-stats--six" aria-label="Batch summary metrics">
                <article class="inv-card inv-stat">
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">Input Quantity</span>
                        <span class="inv-stat__icon"><i class="bi bi-speedometer2" aria-hidden="true"></i></span>
                    </div>
                    <strong class="inv-stat__value">{{ formatQty(batch.inputQuantityKg) }} <small>kg</small></strong>
                    <div class="inv-stat__meta"><span>Aggregated intake</span><strong>{{ batch.collectionsCount }} collections</strong></div>
                    <div class="inv-bar"><div class="inv-bar__fill" style="width: 100%"></div></div>
                </article>

                <article class="inv-card inv-stat inv-stat--highlight">
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">Current Clean</span>
                        <span class="inv-stat__icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
                    </div>
                    <strong class="inv-stat__value">{{ formatQty(batch.cleanQuantityKg) }} <small>kg</small></strong>
                    <div class="inv-stat__meta"><span>Outturn loss</span><strong>-{{ batch.outturnLossKg }} kg ({{ batch.outturnLossPct }}%)</strong></div>
                    <div class="inv-bar"><div class="inv-bar__fill" style="width: 85%"></div></div>
                </article>

                <article class="inv-card inv-stat">
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">Coffee Species</span>
                        <span class="inv-stat__icon"><i class="bi bi-flower2" aria-hidden="true"></i></span>
                    </div>
                    <strong class="inv-stat__value">{{ batch.species }}</strong>
                    <div class="inv-stat__meta"><span>Botanical line</span><strong>KR Clones</strong></div>
                </article>

                <article class="inv-card inv-stat">
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">Processing Method</span>
                        <span class="inv-stat__icon"><i class="bi bi-sun" aria-hidden="true"></i></span>
                    </div>
                    <strong class="inv-stat__value inv-stat__value--sm">Natural Sun-Dried</strong>
                    <div class="inv-stat__meta"><span>Raised beds</span><strong>Controlled aeration</strong></div>
                </article>

                <article class="inv-card inv-stat">
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">Lot Readiness</span>
                        <span class="inv-stat__icon"><i class="bi bi-patch-check" aria-hidden="true"></i></span>
                    </div>
                    <strong class="inv-stat__value inv-stat__value--sm inv-tone-text">Ready for Lot</strong>
                    <div class="inv-stat__meta"><span>CQI &amp; physical</span><strong>0 pending</strong></div>
                </article>

                <article class="inv-card inv-stat">
                    <div class="inv-stat__top">
                        <span class="inv-stat__label">Source Intake</span>
                        <span class="inv-stat__icon"><i class="bi bi-people" aria-hidden="true"></i></span>
                    </div>
                    <strong class="inv-stat__value">{{ batch.collectionsCount }} <small>Farms</small></strong>
                    <div class="inv-stat__meta"><span>Smallholder verified</span><strong>100% traced</strong></div>
                </article>
            </section>

            <section class="inv-card inv-scope-banner" aria-label="Operational scope and yield reconciliation">
                <div class="inv-scope-banner__copy">
                    <div class="inv-card__head-label">
                        <i class="bi bi-info-circle inv-tone-text" aria-hidden="true"></i>
                        <span>Operational Scope &amp; Aggregation Context</span>
                    </div>
                    <p class="inv-subtitle">{{ batch.scopeSummary }}</p>
                </div>
                <div class="inv-scope-banner__callout">
                    <span class="inv-stat__icon"><i class="bi bi-percent" aria-hidden="true"></i></span>
                    <div>
                        <strong class="inv-strong inv-block">15% Yield Reconciliation Cleared</strong>
                        <small class="inv-muted">{{ batch.yieldNote }}</small>
                    </div>
                </div>
            </section>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__left" aria-label="Institutional specifications">
                    <div class="inv-card__head">
                        <div class="inv-card__head-label">
                            <span class="inv-dot"></span>
                            <span>Institutional Specifications</span>
                        </div>
                        <span class="inv-chip">SPEC-V2.4</span>
                    </div>

                    <div class="inv-dossier__panel">
                        <div class="inv-kv"><span class="inv-muted">Batch ID</span><span class="inv-chip">{{ batch.code }}</span></div>
                        <div class="inv-kv"><span class="inv-muted">Botanical Species</span><strong class="inv-strong">{{ batch.botanicalName }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Genetic Variety</span><strong class="inv-tone-text">{{ batch.variety }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Origin / Country</span><strong class="inv-strong">{{ batch.originCountry }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Region / District</span><strong class="inv-strong">{{ batch.regionDistrict }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Harvest Period</span><strong class="inv-strong">{{ batch.harvestPeriod }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Primary Processing</span><strong class="inv-tone-text--secondary">{{ batch.processingMethod }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Dry Mill Station</span><strong class="inv-strong">{{ batch.dryMillStation }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Batch Creation Date</span><strong class="inv-strong">{{ batch.createdAt }}</strong></div>
                        <div class="inv-kv inv-kv--divider">
                            <span class="inv-muted">Operational Status</span>
                            <el-tag type="success" effect="plain" round>{{ batch.status }}</el-tag>
                        </div>
                    </div>

                    <div class="inv-compliance-strip">
                        <span><i class="bi bi-shield-check inv-tone-text" aria-hidden="true"></i> UCDA Export Compliance</span>
                        <strong class="inv-mono inv-tone-text">{{ batch.ucdaCompliance }}</strong>
                    </div>
                </section>

                <section class="inv-card inv-split-grid__right" aria-label="Processing yield and outturn waterfall">
                    <div class="inv-card__head">
                        <div>
                            <div class="inv-card__title-plain">Processing Yield &amp; Outturn Waterfall</div>
                            <p class="inv-subtitle">Physical mass balance tracking across mechanical and dehydration phases</p>
                        </div>
                        <el-button class="inv-action-button">
                            <i class="bi bi-sliders" aria-hidden="true"></i><span>Record Processing</span>
                        </el-button>
                    </div>

                    <div class="inv-waterfall-grid">
                        <article
                            v-for="item in waterfallSteps"
                            :key="item.step"
                            class="inv-waterfall-step"
                            :class="{ 'is-highlight': item.highlight }"
                        >
                            <div class="inv-waterfall-step__top">
                                <span class="inv-eyebrow-sm">{{ item.step }}</span>
                                <span class="inv-chip" :class="`inv-chip--${item.tone}`">{{ item.badge }}</span>
                            </div>
                            <div>
                                <strong class="inv-stat__value">{{ item.value }} <small>{{ item.unit }}</small></strong>
                                <div class="inv-row-secondary">{{ item.label }}</div>
                            </div>
                            <small class="inv-mono inv-muted">{{ item.note }}</small>
                        </article>
                    </div>

                    <div class="inv-yield-bar-box">
                        <div class="inv-kv inv-kv--sm">
                            <strong class="inv-strong">Yield Efficiency Mass Balance</strong>
                            <span class="inv-mono inv-tone-text">850 kg Net (85.0%) / 150 kg Loss (15.0%)</span>
                        </div>
                        <div class="inv-stacked-bar">
                            <span
                                v-for="seg in yieldSegments"
                                :key="seg.label"
                                class="inv-stacked-bar__seg"
                                :class="`is-${seg.color}`"
                                :style="{ width: seg.width }"
                                :title="seg.title"
                            ></span>
                        </div>
                        <div class="inv-legend">
                            <span v-for="seg in yieldSegments" :key="seg.label" class="inv-legend__item">
                                <i class="inv-legend__dot" :class="`is-${seg.color}`"></i>{{ seg.label }}
                            </span>
                        </div>
                    </div>
                </section>
            </div>

            <section id="batch-records" class="inv-records inv-card" aria-label="Batch collections and processing audit">
                <div class="inv-record-toolbar">
                    <div class="inv-record-heading">
                        <h2>
                            {{ activeTab === 'collections' ? 'Contributing Farm Collections' : 'Processing Records & Station Audit Trail' }}
                        </h2>
                        <p>
                            {{
                                activeTab === 'collections'
                                    ? '3 smallholder intake batches verified with farmgate biometric IDs and moisture log'
                                    : 'Chronological station transformations verified by certified station masters'
                            }}
                        </p>
                    </div>
                    <div class="inv-record-toolbar__meta">
                        <span class="inv-chip inv-chip--fixed">Total Intake: 1,000 kg (100%)</span>
                    </div>
                </div>

                <FilterForm
                    class="inv-inventory-filter-form"
                    variant="table"
                    apply-label="Apply filters"
                    clear-label="Clear filters"
                    @submit="applyFilters"
                    @clear="clearFilters"
                >
                    <label class="market-filter-search">
                        <span>Search records</span>
                        <el-input
                            v-model="filterSearchDraft"
                            class="inv-record-search"
                            clearable
                            placeholder="ID, farm, supervisor or stage"
                        >
                            <template #prefix><i class="bi bi-search" aria-hidden="true"></i></template>
                        </el-input>
                    </label>
                    <label class="inv-filter-status">
                        <span>Status</span>
                        <el-select v-model="filterStatusDraft" class="inv-record-status" clearable placeholder="All statuses">
                            <el-option v-for="st in availableStatuses" :key="st" :label="st" :value="st" />
                        </el-select>
                    </label>
                </FilterForm>

                <template v-if="activeTab === 'collections'">
                    <div class="inv-table-frame">
                        <el-table :data="pagedCollections" row-key="id" stripe class="inv-el-table">
                            <el-table-column label="Collection ID" min-width="110">
                                <template #default="{ row }">
                                    <strong class="inv-mono inv-tone-text">{{ row.code }}</strong>
                                </template>
                            </el-table-column>
                            <el-table-column label="Farm / Smallholder" min-width="180">
                                <template #default="{ row }">
                                    <strong class="inv-row-primary">{{ row.farm }}</strong>
                                    <small class="inv-row-secondary">{{ row.plot }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column prop="date" label="Intake Date" min-width="120" />
                            <el-table-column label="Intake Qty" min-width="110" align="right">
                                <template #default="{ row }"><span class="inv-mono inv-strong">{{ formatQty(row.qtyKg) }} kg</span></template>
                            </el-table-column>
                            <el-table-column prop="moisture" label="Moisture" min-width="95" align="right" />
                            <el-table-column label="QA Status" min-width="110">
                                <template #default="{ row }">
                                    <el-tag type="success" effect="plain" round>{{ row.status }}</el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column label="" width="130" align="right" fixed="right">
                                <template #default="{ row }">
                                    <el-button link type="primary" @click="openCollection(row)">View Collection</el-button>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div class="inv-mobile-records">
                        <article v-for="row in pagedCollections" :key="row.id" class="inv-mobile-record">
                            <div class="inv-mobile-record__head">
                                <div>
                                    <strong>{{ row.code }}</strong>
                                    <small>{{ row.farm }} · {{ row.plot }}</small>
                                </div>
                                <el-tag type="success" effect="plain" round>{{ row.status }}</el-tag>
                            </div>
                            <div class="inv-mobile-record__grid">
                                <div><small>Intake Date</small><strong>{{ row.date }}</strong></div>
                                <div><small>Intake Qty</small><strong>{{ formatQty(row.qtyKg) }} kg</strong></div>
                                <div><small>Moisture</small><strong>{{ row.moisture }}</strong></div>
                                <div><small>Verification</small><strong>Farmgate ID</strong></div>
                            </div>
                            <el-button link type="primary" @click="openCollection(row)">View Collection</el-button>
                        </article>
                    </div>
                </template>

                <template v-else>
                    <div class="inv-audit-list">
                        <article v-for="rec in pagedProcessingRecords" :key="rec.id" class="inv-audit-row">
                            <div class="inv-audit-row__left">
                                <span class="inv-stat__icon"><i class="bi" :class="rec.icon" aria-hidden="true"></i></span>
                                <div>
                                    <div class="inv-audit-row__head">
                                        <strong class="inv-strong">{{ rec.title }}</strong>
                                        <span class="inv-chip">{{ rec.date }}</span>
                                    </div>
                                    <p class="inv-subtitle">{{ rec.description }}</p>
                                    <small class="inv-muted">Supervisor: {{ rec.supervisor }}</small>
                                </div>
                            </div>
                            <div class="inv-audit-row__right">
                                <div class="inv-audit-row__mass">
                                    <small class="inv-muted">{{ rec.massLabel }}</small>
                                    <strong class="inv-mono inv-strong">{{ rec.massValue }}</strong>
                                </div>
                                <el-tag :type="rec.tagType" effect="plain" round>{{ rec.status }}</el-tag>
                            </div>
                        </article>
                    </div>
                </template>

                <div class="inv-table-pagination">
                    <span class="inv-table-result-count">
                        Showing {{ activeCount }} {{ activeTab === 'collections' ? 'farm collections' : 'processing records' }}
                    </span>
                    <el-pagination
                        :current-page="tablePage"
                        :page-size="tablePageSize"
                        :total="activeCount"
                        layout="prev, pager, next"
                        background
                        :hide-on-single-page="true"
                        @current-change="(p) => (tablePage = p)"
                    />
                </div>
            </section>

            <div class="inv-split-grid">
                <section class="inv-card inv-split-grid__left" aria-label="Bonded warehousing and storage">
                    <div class="inv-card__head">
                        <div class="inv-card__head-label">
                            <span class="inv-dot inv-dot--secondary"></span>
                            <span>Bonded Warehousing &amp; Storage</span>
                        </div>
                        <el-tag type="success" effect="plain" round>{{ batch.warehouse.status }}</el-tag>
                    </div>

                    <div class="inv-dossier__panel">
                        <div class="inv-kv"><span class="inv-muted">Warehouse Facility</span><strong class="inv-strong">{{ batch.warehouse.facility }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Storage Bay</span><span class="inv-chip">{{ batch.warehouse.bay }}</span></div>
                        <div class="inv-kv"><span class="inv-muted">Date Stored</span><strong class="inv-strong">{{ batch.warehouse.dateStored }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Quantity Stored</span><strong class="inv-mono inv-tone-text">{{ batch.warehouse.quantityText }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Climate Ambient</span><strong class="inv-strong">{{ batch.warehouse.climate }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Physical Pallet</span><strong class="inv-strong">{{ batch.warehouse.pallet }}</strong></div>
                        <div class="inv-kv"><span class="inv-muted">Packaging Spec</span><strong class="inv-strong">{{ batch.warehouse.packaging }}</strong></div>
                    </div>

                    <el-button class="inv-action-button inv-btn--block">
                        <i class="bi bi-box-seam" aria-hidden="true"></i><span>View Storage Details &amp; Logistics Slip</span>
                    </el-button>
                </section>

                <section class="inv-card inv-split-grid__right" aria-label="Physical assessment and CQI cupping">
                    <div class="inv-card__head">
                        <div>
                            <div class="inv-card__title-plain">Physical Assessment &amp; CQI Cupping</div>
                            <p class="inv-subtitle">{{ batch.quality.lab }}</p>
                        </div>
                        <el-button class="inv-action-button">
                            <i class="bi bi-award" aria-hidden="true"></i><span>View Quality Certificate</span>
                        </el-button>
                    </div>

                    <div class="inv-quality-tiles">
                        <div class="inv-quality-tile">
                            <small>CQI Score</small>
                            <strong class="inv-tone-text">{{ batch.quality.cqiScore }}</strong>
                            <span>{{ batch.quality.cqiGrade }}</span>
                        </div>
                        <div class="inv-quality-tile">
                            <small>Screen Size</small>
                            <strong>{{ batch.quality.screenSize }}</strong>
                            <span>{{ batch.quality.retention }}</span>
                        </div>
                        <div class="inv-quality-tile">
                            <small>Moisture</small>
                            <strong>{{ batch.quality.moisture }}</strong>
                            <span class="inv-tone-text">{{ batch.quality.moistureStatus }}</span>
                        </div>
                        <div class="inv-quality-tile">
                            <small>Water Activity</small>
                            <strong>{{ batch.quality.waterActivity }} <small>aw</small></strong>
                            <span class="inv-tone-text">{{ batch.quality.waterActivityStatus }}</span>
                        </div>
                    </div>

                    <div class="inv-quality-grid">
                        <div class="inv-dossier__panel">
                            <div class="inv-kv inv-kv--sm"><span class="inv-strong">Primary Defects / 350g</span><strong class="inv-mono inv-tone-text">{{ batch.quality.primaryDefects }}</strong></div>
                            <div class="inv-kv inv-kv--sm"><span class="inv-muted">Secondary Defects / 350g</span><strong class="inv-mono inv-strong">{{ batch.quality.secondaryDefects }}</strong></div>
                            <div class="inv-kv inv-kv--sm"><span class="inv-muted">Assessment Date</span><span class="inv-mono">{{ batch.quality.assessmentDate }}</span></div>
                            <small class="inv-mono inv-muted">Certified Inspector: {{ batch.quality.inspector }}</small>
                        </div>

                        <div class="inv-dossier__panel">
                            <strong class="inv-strong inv-small">Sensory &amp; Flavor Notes</strong>
                            <div class="inv-flavor-tags">
                                <span v-for="note in batch.quality.flavorNotes" :key="note" class="inv-chip inv-chip--tone">{{ note }}</span>
                            </div>
                            <small class="inv-muted">{{ batch.quality.sensorySummary }}</small>
                        </div>
                    </div>
                </section>
            </div>

            <section class="inv-card inv-custody-section" aria-label="Traceability custody flow">
                <div class="inv-card__head">
                    <div>
                        <p class="inv-eyebrow">Traceability Custody Flow</p>
                        <h2 class="inv-record-heading-title">Custodial Transformation Stage</h2>
                    </div>
                    <span class="inv-mono inv-muted inv-small">Step 2 of 4 Active</span>
                </div>

                <div class="inv-custody-grid">
                    <div
                        v-for="node in custodySteps"
                        :key="node.step"
                        class="inv-custody-node"
                        :class="`is-${node.state}`"
                    >
                        <span class="inv-custody-node__badge">
                            <i v-if="node.state === 'done'" class="bi bi-check-lg" aria-hidden="true"></i>
                            <template v-else>{{ node.step }}</template>
                        </span>
                        <div>
                            <strong class="inv-strong">{{ node.title }}</strong>
                            <small class="inv-row-secondary">{{ node.meta }}</small>
                        </div>
                    </div>
                </div>

                <div class="inv-cta-banner">
                    <div>
                        <strong class="inv-cta-banner__title">
                            <i class="bi bi-rocket-takeoff" aria-hidden="true"></i> Ready for Lot Creation
                        </strong>
                        <p class="inv-cta-banner__copy">
                            850 kg clean Grade 1 Robusta is staged in Kampala Depot Bay 3B, fully verified and ready to allocate into export lot records or bilateral contract specifications.
                        </p>
                    </div>
                    <div class="inv-cta-banner__actions">
                        <el-button class="inv-action-button">Download Dossier (PDF)</el-button>
                        <el-button type="primary" class="inv-action-button inv-action-button--primary">Create Lot Now</el-button>
                    </div>
                </div>
            </section>
        </div>
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }

.inv-page { font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 14px; color: var(--dp-on-surface); }
.inv-mono { font-family: var(--dp-font-mono); }
.inv-muted { color: var(--dp-on-surface-variant); }
.inv-strong { font-weight: 700; color: var(--dp-on-surface); }
.inv-small { font-size: 11px; }
.inv-block { display: block; }
.inv-tone-text { color: var(--dp-primary); }
.inv-tone-text--secondary { color: var(--dp-on-secondary-container); }

.inv-hero { background: transparent; padding: 0; }
.inv-hero__top { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
.inv-hero__text { min-width: 0; }
.inv-eyebrow { margin: 0; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; }
.inv-eyebrow span { padding: 0 5px; color: var(--dp-outline); }
.inv-title-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 4px 0; }
.inv-title { margin: 0; font-size: 1.75rem; line-height: 1.2; font-weight: 800; letter-spacing: -.025em; color: var(--dp-on-surface); }
.inv-subtitle { font-size: .8125rem; line-height: 1.5; color: var(--dp-on-surface-variant); margin: 0; }
.inv-meta-line { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.inv-hash { font-size: 11px; padding: 2px 7px; border-radius: 5px; background: var(--dp-surface-container-high); color: var(--dp-tertiary); }

.inv-category-nav { display: flex; width: 100%; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; overflow: hidden; padding: 4px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--dp-surface-container-low); }
.inv-category-tabs { display: flex; flex: 0 1 auto; min-width: 0; gap: 3px; overflow-x: auto; padding: 0; scrollbar-width: none; }
.inv-category-tabs::-webkit-scrollbar { display: none; }
.inv-category-tab { display: inline-flex; min-height: 38px; flex: 0 0 auto; align-items: center; justify-content: center; gap: 7px; padding: 7px 10px; border: 1px solid transparent; border-radius: 7px; background: transparent; color: var(--dp-on-surface-variant); font: 700 .78125rem/1.2 var(--dp-font-sans); cursor: pointer; white-space: nowrap; }
.inv-category-tab:hover:not(.is-active) { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.inv-category-tab.is-active { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-tab-count { display: inline-flex; min-width: 20px; padding: 2px 6px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font: 700 .65625rem/1 var(--dp-font-mono); }
.inv-category-tab.is-active .inv-tab-count { background: rgb(255 255 255 / 16%); color: var(--dp-on-primary); }

.inv-category-actions { display: flex; min-width: 0; flex: 0 0 auto; align-items: center; justify-content: flex-end; gap: 5px; margin-left: auto; padding-left: 8px; border-left: 1px solid var(--card-border); flex-wrap: wrap; }
.inv-action-button.el-button { min-height: 34px; height: 34px; margin: 0; padding: 0 9px; border-color: var(--dp-outline-variant); border-radius: var(--radius-control); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 700; }
.inv-action-button.el-button:hover { border-color: var(--dp-primary); background: var(--dp-surface-container-low); color: var(--dp-primary); }
.inv-action-button.el-button i { margin-right: 4px; font-size: 13px; }
.inv-action-button--primary.el-button, .inv-action-button--primary.el-button:hover { border-color: #000; background: #000; color: #fff; }
.inv-action-button--primary.el-button:hover { border-color: #262626; background: #262626; }

.inv-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 14px; display: flex; flex-direction: column; gap: 12px; }
.inv-card__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.inv-card__head-label { display: flex; align-items: center; gap: 8px; font-size: .75rem; font-weight: 800; text-transform: uppercase; color: var(--dp-on-surface); }
.inv-card__title-plain { font-size: .875rem; font-weight: 750; color: var(--dp-on-surface); }
.inv-dot { width: 9px; height: 9px; border-radius: 2px; background: var(--dp-primary); }
.inv-dot--secondary { background: var(--dp-secondary); }

.inv-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin: 0; }
.inv-stats--six { grid-template-columns: repeat(6, minmax(0, 1fr)); }
.inv-stat { min-width: 0; padding: 10px 12px; gap: 0; }
.inv-stat__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.inv-stat__label { color: var(--dp-on-surface-variant); font-size: .8125rem; font-weight: 650; }
.inv-stat__value { display: block; margin-top: 5px; overflow: hidden; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.5rem; line-height: 1.1; font-weight: 800; letter-spacing: -.03em; text-overflow: ellipsis; white-space: nowrap; }
.inv-stat__value--sm { font-size: 1.05rem; letter-spacing: -.01em; }
.inv-stat__value small { color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: .75rem; font-weight: 600; }
.inv-stat__meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 5px; color: var(--dp-on-surface-variant); font-size: .75rem; }
.inv-stat__meta strong { color: var(--dp-on-surface-variant); font-family: var(--dp-font-mono); font-size: .6875rem; font-weight: 700; }
.inv-stat__icon { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 14px; }
.inv-bar { width: 100%; height: 5px; border-radius: 999px; background: var(--dp-surface-container-high); overflow: hidden; margin-top: 8px; }
.inv-bar__fill { height: 100%; border-radius: 999px; background: var(--dp-primary); }

.inv-scope-banner { flex-direction: row; align-items: center; justify-content: space-between; gap: 16px; background: var(--dp-surface-container-low); }
.inv-scope-banner__copy { display: flex; flex-direction: column; gap: 6px; max-width: 780px; }
.inv-scope-banner__callout { display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border: 1px solid var(--card-border); border-radius: var(--radius-card); background: var(--dp-surface-container-lowest); max-width: 420px; }

.inv-split-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; }
.inv-split-grid__left { grid-column: span 5; }
.inv-split-grid__right { grid-column: span 7; }

.inv-dossier__panel { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: 8px; padding: 10px 12px; display: flex; flex-direction: column; gap: 8px; }
.inv-kv { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: .8125rem; }
.inv-kv--sm { font-size: .75rem; }
.inv-kv--divider { padding-top: 8px; border-top: 1px solid var(--card-border); }
.inv-compliance-strip { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; border-radius: 8px; background: var(--dp-surface-container-low); font-size: .75rem; }

.inv-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; border-radius: 4px; font-size: .6875rem; font-family: var(--dp-font-mono); font-weight: 700; background: var(--dp-surface-container); color: var(--dp-on-surface); white-space: nowrap; }
.inv-chip--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.inv-chip--tone { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.inv-chip--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-chip--danger { background: var(--dp-error-container); color: var(--dp-on-error-container); }

.inv-waterfall-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.inv-waterfall-step { display: flex; flex-direction: column; justify-content: space-between; gap: 10px; padding: 12px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-low); }
.inv-waterfall-step.is-highlight { border-color: var(--dp-primary); background: var(--dp-primary-container); color: var(--dp-on-primary-container); }
.inv-waterfall-step.is-highlight .inv-stat__value,
.inv-waterfall-step.is-highlight .inv-stat__value small,
.inv-waterfall-step.is-highlight .inv-row-secondary,
.inv-waterfall-step.is-highlight .inv-eyebrow-sm,
.inv-waterfall-step.is-highlight .inv-muted { color: var(--dp-on-primary-container); }
.inv-waterfall-step__top { display: flex; align-items: center; justify-content: space-between; gap: 6px; }

.inv-yield-bar-box { padding: 12px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-low); display: flex; flex-direction: column; gap: 8px; }
.inv-stacked-bar { display: flex; width: 100%; height: 10px; border-radius: 999px; overflow: hidden; background: var(--dp-surface-container-high); }
.inv-stacked-bar__seg.is-primary { background: var(--dp-primary); }
.inv-stacked-bar__seg.is-secondary { background: var(--dp-secondary); }
.inv-stacked-bar__seg.is-secondary-fixed { background: var(--dp-secondary-fixed-dim); }
.inv-stacked-bar__seg.is-error { background: var(--dp-error); }
.inv-legend { display: flex; flex-wrap: wrap; gap: 12px; font-size: 11px; color: var(--dp-on-surface-variant); }
.inv-legend__item { display: inline-flex; align-items: center; gap: 6px; }
.inv-legend__dot { width: 8px; height: 8px; border-radius: 999px; display: inline-block; }
.inv-legend__dot.is-primary { background: var(--dp-primary); }
.inv-legend__dot.is-secondary { background: var(--dp-secondary); }
.inv-legend__dot.is-secondary-fixed { background: var(--dp-secondary-fixed-dim); }
.inv-legend__dot.is-error { background: var(--dp-error); }

.inv-records { padding: 0; gap: 0; overflow: hidden; }
.inv-record-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 12px; border-bottom: 1px solid var(--dp-outline-variant); }
.inv-record-heading h2 { margin: 0; font-size: 1rem; font-weight: 750; color: var(--dp-on-surface); }
.inv-record-heading p { margin: 3px 0 0; font-size: .8125rem; color: var(--dp-on-surface-variant); }
.inv-record-heading-title { margin: 2px 0 0; font-size: 1.05rem; font-weight: 800; color: var(--dp-on-surface); }
.inv-inventory-filter-form { grid-template-columns: minmax(0, 1.5fr) minmax(145px, .85fr) max-content max-content; }

.inv-table-frame { width: 100%; overflow: hidden; background: var(--dp-surface-container-lowest); }
.inv-row-primary { color: var(--dp-on-surface); font-weight: 700; }
.inv-row-secondary { display: block; margin-top: 3px; color: var(--dp-on-surface-variant); font-size: .75rem; }
:deep(.inv-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-size: .875rem; }
:deep(.inv-el-table td.el-table__cell) { height: 58px; }
:deep(.inv-el-table .el-button.is-link) { color: var(--dp-primary); font-weight: 700; }

.inv-audit-list { display: flex; flex-direction: column; gap: 8px; padding: 12px; background: var(--dp-surface-container-low); }
.inv-audit-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-lowest); flex-wrap: wrap; }
.inv-audit-row__left { display: flex; align-items: flex-start; gap: 12px; }
.inv-audit-row__head { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.inv-audit-row__right { display: flex; align-items: center; gap: 14px; }
.inv-audit-row__mass { text-align: right; }
.inv-audit-row__mass small { display: block; font-size: 10px; text-transform: uppercase; }

.inv-table-pagination { display: flex; align-items: center; justify-content: space-between; gap: 14px; min-height: 48px; padding: 9px 12px; border-top: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-lowest); }
.inv-table-result-count { color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 550; }

.inv-mobile-records { display: none; }
.inv-mobile-record { display: flex; flex-direction: column; gap: 9px; padding: 11px; border: 1px solid var(--card-border); border-radius: 7px; background: var(--dp-surface-container-lowest); }
.inv-mobile-record__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.inv-mobile-record__head strong { display: block; color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 12px; }
.inv-mobile-record__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
.inv-mobile-record__grid > div { display: flex; flex-direction: column; gap: 3px; padding: 8px; border: 1px solid var(--card-border); border-radius: 6px; }
.inv-mobile-record__grid small { color: var(--dp-on-surface-variant); font-size: .6875rem; text-transform: uppercase; }

.inv-quality-tiles { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.inv-quality-tile { display: flex; flex-direction: column; gap: 3px; padding: 10px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-low); text-align: center; }
.inv-quality-tile small { font-size: .6875rem; font-weight: 700; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.inv-quality-tile strong { font-family: var(--dp-font-mono); font-size: 1.35rem; font-weight: 800; color: var(--dp-on-surface); }
.inv-quality-tile span { font-size: 11px; color: var(--dp-on-surface-variant); }
.inv-quality-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.inv-flavor-tags { display: flex; flex-wrap: wrap; gap: 6px; }

.inv-custody-section { background: var(--dp-surface-container-low); }
.inv-custody-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.inv-custody-node { display: flex; align-items: center; gap: 10px; padding: 12px; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.inv-custody-node.is-active { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-custody-node.is-active .inv-strong,
.inv-custody-node.is-active .inv-row-secondary { color: var(--dp-on-primary); }
.inv-custody-node.is-next { border-style: dashed; }
.inv-custody-node.is-muted { opacity: .65; }
.inv-custody-node__badge { display: grid; width: 30px; height: 30px; place-items: center; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface); font-size: 12px; font-weight: 800; flex: 0 0 30px; }
.inv-custody-node.is-done .inv-custody-node__badge { background: var(--dp-primary); color: var(--dp-on-primary); }
.inv-custody-node.is-active .inv-custody-node__badge { background: var(--dp-surface-container-lowest); color: var(--dp-primary); }

.inv-cta-banner { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px; border-radius: var(--radius-card); background: var(--dp-primary); color: var(--dp-on-primary); flex-wrap: wrap; }
.inv-cta-banner__title { display: inline-flex; align-items: center; gap: 8px; font-size: .95rem; font-weight: 800; }
.inv-cta-banner__copy { margin: 4px 0 0; font-size: .8125rem; color: var(--dp-on-primary-container); max-width: 720px; }
.inv-cta-banner__actions { display: flex; gap: 8px; flex-wrap: wrap; }

@media (max-width: 1280px) {
    .inv-stats--six { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .inv-waterfall-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 960px) {
    .inv-split-grid__left, .inv-split-grid__right { grid-column: span 12; }
    .inv-scope-banner { flex-direction: column; align-items: stretch; }
    .inv-scope-banner__callout { max-width: none; }
    .inv-custody-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 900px) {
    .inv-table-frame { display: none; }
    .inv-mobile-records { display: grid; gap: 8px; padding: 10px; background: var(--dp-surface-container-low); }
}
@media (max-width: 640px) {
    .inv-stats, .inv-stats--six { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .inv-quality-tiles, .inv-quality-grid, .inv-waterfall-grid, .inv-custody-grid { grid-template-columns: 1fr; }
    .inv-category-nav { flex-direction: column; align-items: stretch; }
    .inv-category-actions { border-left: 0; border-top: 1px solid var(--card-border); padding: 6px 0 0; margin-left: 0; justify-content: flex-start; }
}
</style>
