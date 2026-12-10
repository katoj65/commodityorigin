<script setup>
import { computed, ref } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const activeTab = ref('collections');
const searchQuery = ref('');
const statusFilter = ref('all');

const collections = [
  {
    id: 'COL-2026-0124',
    farmer: 'Kato Family Farm',
    origin: 'Masaka District · Central',
    coffeeType: 'Robusta',
    form: 'Red Cherry (Natural)',
    weight: '4,200 kg',
    moisture: '12.4%',
    moistureHighlight: false,
    date: 'Oct 03, 2026',
    statusKey: 'verified',
    statusLabel: 'Verified',
    badgeClass: 'bg-primary-fixed text-on-primary-fixed',
  },
  {
    id: 'COL-2026-0123',
    farmer: 'Rwenzori Highland Coop',
    origin: 'Kasese District · Western',
    coffeeType: 'Arabica SL14 / SL28',
    form: 'Wet Parchment',
    weight: '6,850 kg',
    moisture: '11.8%',
    moistureHighlight: false,
    date: 'Oct 02, 2026',
    statusKey: 'verified',
    statusLabel: 'Verified',
    badgeClass: 'bg-primary-fixed text-on-primary-fixed',
  },
  {
    id: 'COL-2026-0122',
    farmer: 'Mt. Elgon Bukwo Growers',
    origin: 'Bukwo District · Eastern',
    coffeeType: 'Bugisu Arabica AA',
    form: 'Dry Parchment',
    weight: '3,400 kg',
    moisture: '13.2%',
    moistureHighlight: true,
    date: 'Oct 01, 2026',
    statusKey: 'pending',
    statusLabel: 'Pending QC',
    badgeClass: 'bg-secondary-fixed text-on-secondary-fixed',
  },
  {
    id: 'COL-2026-0121',
    farmer: 'Mubende Kalangala Estate',
    origin: 'Mubende District · Central',
    coffeeType: 'Robusta Clonal',
    form: 'Kiboko Dry Cherry',
    weight: '8,950 kg',
    moisture: '12.6%',
    moistureHighlight: false,
    date: 'Sep 29, 2026',
    statusKey: 'active',
    statusLabel: 'In Drying',
    badgeClass: 'bg-tertiary-fixed text-on-tertiary-fixed',
  },
  {
    id: 'COL-2026-0120',
    farmer: 'Bushenyi West Producers',
    origin: 'Bushenyi District · Western',
    coffeeType: 'Robusta',
    form: 'Kiboko Dry Cherry',
    weight: '9,600 kg',
    moisture: '12.0%',
    moistureHighlight: false,
    date: 'Sep 28, 2026',
    statusKey: 'verified',
    statusLabel: 'Verified',
    badgeClass: 'bg-primary-fixed text-on-primary-fixed',
  },
  {
    id: 'COL-2026-0119',
    farmer: 'Kapchorwa Arabica Union',
    origin: 'Kapchorwa District · Eastern',
    coffeeType: 'Arabica Bourbon',
    form: 'Washed Parchment',
    weight: '5,400 kg',
    moisture: '11.5%',
    moistureHighlight: false,
    date: 'Sep 26, 2026',
    statusKey: 'verified',
    statusLabel: 'Verified',
    badgeClass: 'bg-primary-fixed text-on-primary-fixed',
  },
];

const batches = [
  {
    id: 'BTH-2026-0048',
    mill: 'Masaka Wet Mill #02',
    sources: '3 source collections',
    grade: 'Fine Robusta Screen 18',
    process: 'Natural / Sun-Dried',
    weight: '12,400 kg',
    outturnMoisture: '78.4% · 11.9%',
    cuppingScore: '83.25 CQI',
    statusKey: 'verified',
    stageLabel: 'Milling Complete',
    badgeClass: 'bg-primary-fixed text-on-primary-fixed',
  },
  {
    id: 'BTH-2026-0047',
    mill: 'Kampala Central Hullery',
    sources: '4 source collections',
    grade: 'Robusta Screen 15',
    process: 'Washed / Mechanical',
    weight: '14,850 kg',
    outturnMoisture: '76.1% · 12.1%',
    cuppingScore: '81.50 CQI',
    statusKey: 'active',
    stageLabel: 'Grading',
    badgeClass: 'bg-tertiary-fixed text-on-tertiary-fixed',
  },
  {
    id: 'BTH-2026-0046',
    mill: 'Mbale Dry Mill',
    sources: '2 source collections',
    grade: 'Bugisu Arabica AA',
    process: 'Fully Washed',
    weight: '9,200 kg',
    outturnMoisture: '80.2% · 11.4%',
    cuppingScore: '85.75 CQI',
    statusKey: 'pending',
    stageLabel: 'QC Lab',
    badgeClass: 'bg-secondary-fixed text-on-secondary-fixed',
  },
  {
    id: 'BTH-2026-0045',
    mill: 'Kasese Mountain Station',
    sources: '5 source collections',
    grade: 'Rwenzori Arabica AB',
    process: 'Honey / Raised Beds',
    weight: '9,800 kg',
    outturnMoisture: '79.0% · 11.6%',
    cuppingScore: '86.25 CQI',
    statusKey: 'verified',
    stageLabel: 'Milling Complete',
    badgeClass: 'bg-primary-fixed text-on-primary-fixed',
  },
];

const lots = [
  {
    id: 'LOT-UG-RB-00482',
    spec: 'Ugandan Robusta Screen 18 — High Altitude Natural',
    subSpec: 'Masaka & Mubende · 83.25 CQI',
    weight: '20,000 kg',
    bags: '333 × 60kg Bags',
    fob: '$4.350 / kg',
    compliance: 'EUDR Verified',
    availability: 'Listed on Exchange',
    availabilityColor: 'text-primary',
    dotColor: 'bg-primary-fixed-dim',
    actionLabel: 'Pricing Sheet',
    statusKey: 'verified',
  },
  {
    id: 'LOT-UG-AR-00479',
    spec: 'Mt. Elgon Washed Arabica AA — Export Grade',
    subSpec: 'Bukwo & Kapchorwa · 85.75 CQI',
    weight: '19,200 kg',
    bags: '320 × 60kg Bags',
    fob: '$6.120 / kg',
    compliance: 'UCDA Certified',
    availability: 'Ready to Ship',
    availabilityColor: 'text-primary',
    dotColor: 'bg-primary-fixed-dim',
    actionLabel: 'View Lot',
    statusKey: 'verified',
  },
  {
    id: 'LOT-UG-RB-00475',
    spec: 'Bushenyi Fine Robusta Screen 15 — FAQ',
    subSpec: 'Bushenyi West · 81.50 CQI',
    weight: '19,000 kg',
    bags: '316 × 60kg Bags',
    fob: '$4.180 / kg',
    compliance: 'EUDR Verified',
    availability: 'Reserved (RFQ)',
    availabilityColor: 'text-secondary',
    dotColor: 'bg-secondary-fixed-dim',
    actionLabel: 'View Lot',
    statusKey: 'active',
  },
];

function matchesRow(row) {
  const q = searchQuery.value.trim().toLowerCase();
  const statusMatch = statusFilter.value === 'all' || row.statusKey === statusFilter.value;
  if (!statusMatch) return false;
  if (!q) return true;
  return Object.values(row).some((val) => String(val).toLowerCase().includes(q));
}

const filteredCollections = computed(() => collections.filter(matchesRow));
const filteredBatches = computed(() => batches.filter(matchesRow));
const filteredLots = computed(() => lots.filter(matchesRow));

const summaryText = computed(() => {
  const q = searchQuery.value.trim();
  const isFiltered = Boolean(q) || statusFilter.value !== 'all';

  if (activeTab.value === 'collections') {
    return isFiltered
      ? `Showing ${filteredCollections.value.length} matching records`
      : 'Showing 6 of 24 farm collections';
  }
  if (activeTab.value === 'batches') {
    return isFiltered
      ? `Showing ${filteredBatches.value.length} matching records`
      : 'Showing 4 of 14 processing batches';
  }
  return isFiltered
    ? `Showing ${filteredLots.value.length} matching records`
    : 'Showing 3 of 9 export-ready lots';
});
</script>

<template>
  <MainLayout title="Inventory">
    <div class="test-inventory-page">
      <header class="ti-page-header">
        <div class="ti-page-heading">
          <div class="ti-title-row">
            <h1 class="ti-title">Inventory</h1>
          </div>
          <p class="ti-description">Track coffee across farm collections, processing batches, and export-ready lots.</p>
          <span class="ti-sync"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Last synced October 4, 2026 · 09:42 EAT</span>
        </div>
        <div class="ti-actions">
          <el-button class="ti-secondary-action"><i class="bi bi-download" aria-hidden="true"></i><span>Export CSV</span></el-button>
          <el-button type="primary" class="ti-primary-action"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Record Collection</span></el-button>
        </div>
      </header>

      <section class="ti-stats" aria-label="Inventory summary">
        <article class="ti-stat">
          <div class="ti-stat-top"><span class="ti-stat-label">Total stock on hand</span><span class="ti-stat-icon"><i class="bi bi-boxes" aria-hidden="true"></i></span></div>
          <strong class="ti-stat-value">142,850 <small>kg</small></strong>
          <div class="ti-stat-meta"><span>3 lifecycle stages</span><strong>142.85 MT</strong></div>
        </article>
        <article class="ti-stat">
          <div class="ti-stat-top"><span class="ti-stat-label">Farm collections</span><span class="ti-stat-icon"><i class="bi bi-basket3" aria-hidden="true"></i></span></div>
          <strong class="ti-stat-value">38,400 <small>kg</small></strong>
          <div class="ti-stat-meta"><span>Cherry &amp; parchment</span><strong>24 deliveries</strong></div>
        </article>
        <article class="ti-stat">
          <div class="ti-stat-top"><span class="ti-stat-label">Processing batches</span><span class="ti-stat-icon"><i class="bi bi-layers" aria-hidden="true"></i></span></div>
          <strong class="ti-stat-value">46,250 <small>kg</small></strong>
          <div class="ti-stat-meta"><span>Hull &amp; grade</span><strong>14 batches</strong></div>
        </article>
        <article class="ti-stat ti-stat--highlight">
          <div class="ti-stat-top"><span class="ti-stat-label">Export-ready lots</span><span class="ti-stat-icon"><i class="bi bi-patch-check" aria-hidden="true"></i></span></div>
          <strong class="ti-stat-value">58,200 <small>kg</small></strong>
          <div class="ti-stat-meta"><span>EUDR &amp; UCDA</span><strong>9 lots</strong></div>
        </article>
      </section>

      <section class="ti-records" aria-label="Inventory records">
        <div class="ti-toolbar">
          <el-tabs v-model="activeTab" class="ti-tabs">
            <el-tab-pane name="collections">
              <template #label><span class="ti-tab-label"><i class="bi bi-truck" aria-hidden="true"></i><span>Farm Collection</span><span class="ti-tab-count">24</span></span></template>
            </el-tab-pane>
            <el-tab-pane name="batches">
              <template #label><span class="ti-tab-label"><i class="bi bi-layers" aria-hidden="true"></i><span>Batches</span><span class="ti-tab-count">14</span></span></template>
            </el-tab-pane>
            <el-tab-pane name="lots">
              <template #label><span class="ti-tab-label"><i class="bi bi-archive" aria-hidden="true"></i><span>Lots</span><span class="ti-tab-count">9</span></span></template>
            </el-tab-pane>
          </el-tabs>
          <div class="ti-filters">
            <el-input v-model="searchQuery" clearable class="ti-search" placeholder="Filter by ID, origin, grade..." aria-label="Filter inventory records">
              <template #prefix><i class="bi bi-search" aria-hidden="true"></i></template>
            </el-input>
            <el-select v-model="statusFilter" class="ti-status-filter" aria-label="Filter by status">
              <el-option label="All statuses" value="all" />
              <el-option label="Verified / cleared" value="verified" />
              <el-option label="In progress" value="active" />
              <el-option label="Pending QC" value="pending" />
            </el-select>
          </div>
        </div>

        <div v-show="activeTab === 'collections'" class="ti-table-wrap">
          <el-table :data="filteredCollections" stripe class="ti-table" row-key="id">
            <el-table-column prop="id" label="Collection ID" min-width="115">
              <template #default="{ row }"><strong class="ti-record-id">{{ row.id }}</strong></template>
            </el-table-column>
            <el-table-column label="Farmer / Cooperative" min-width="140">
              <template #default="{ row }"><strong>{{ row.farmer }}</strong><small class="ti-cell-note">{{ row.origin }}</small></template>
            </el-table-column>
            <el-table-column label="Coffee type &amp; form" min-width="135">
              <template #default="{ row }"><strong>{{ row.coffeeType }}</strong><small class="ti-cell-note">{{ row.form }}</small></template>
            </el-table-column>
            <el-table-column prop="weight" label="Intake weight" min-width="90" align="right" />
            <el-table-column prop="moisture" label="Moisture" min-width="78" align="right">
              <template #default="{ row }"><span :class="{ 'ti-value-warning': row.moistureHighlight }">{{ row.moisture }}</span></template>
            </el-table-column>
            <el-table-column prop="date" label="Collection date" min-width="105" />
            <el-table-column label="Status" min-width="100">
              <template #default="{ row }"><el-tag :type="row.statusKey === 'verified' ? 'success' : row.statusKey === 'pending' ? 'warning' : 'info'" effect="light" round>{{ row.statusLabel }}</el-tag></template>
            </el-table-column>
            <el-table-column label="Action" width="90" align="right">
              <template #default><el-button class="ti-row-action" text type="primary">Inspect <i class="bi bi-chevron-right" aria-hidden="true"></i></el-button></template>
            </el-table-column>
            <template #empty><el-empty description="No farm collections match these filters." :image-size="56" /></template>
          </el-table>
        </div>
        <div v-show="activeTab === 'collections'" class="ti-mobile-list">
          <article v-for="row in filteredCollections" :key="row.id" class="ti-mobile-card">
            <div class="ti-mobile-card__head">
              <div><strong class="ti-record-id">{{ row.id }}</strong><small class="ti-cell-note">{{ row.farmer }} · {{ row.origin }}</small></div>
              <el-tag :type="row.statusKey === 'verified' ? 'success' : row.statusKey === 'pending' ? 'warning' : 'info'" effect="light" round>{{ row.statusLabel }}</el-tag>
            </div>
            <div class="ti-mobile-grid">
              <div><small>Coffee type &amp; form</small><strong>{{ row.coffeeType }}</strong><span>{{ row.form }}</span></div>
              <div><small>Intake weight</small><strong>{{ row.weight }}</strong></div>
              <div><small>Moisture</small><strong :class="{ 'ti-value-warning': row.moistureHighlight }">{{ row.moisture }}</strong></div>
              <div><small>Collection date</small><strong>{{ row.date }}</strong></div>
            </div>
            <el-button class="ti-row-action" text type="primary">Inspect <i class="bi bi-chevron-right" aria-hidden="true"></i></el-button>
          </article>
          <el-empty v-if="filteredCollections.length === 0" description="No farm collections match these filters." :image-size="48" />
        </div>

        <div v-show="activeTab === 'batches'" class="ti-table-wrap">
          <el-table :data="filteredBatches" stripe class="ti-table" row-key="id">
            <el-table-column prop="id" label="Batch ID" min-width="115">
              <template #default="{ row }"><strong class="ti-record-id">{{ row.id }}</strong></template>
            </el-table-column>
            <el-table-column label="Origin &amp; mill" min-width="125">
              <template #default="{ row }"><strong>{{ row.mill }}</strong><small class="ti-cell-note">{{ row.sources }}</small></template>
            </el-table-column>
            <el-table-column label="Grade &amp; process" min-width="135">
              <template #default="{ row }"><strong>{{ row.grade }}</strong><small class="ti-cell-note">{{ row.process }}</small></template>
            </el-table-column>
            <el-table-column prop="weight" label="Net weight" min-width="95" align="right" />
            <el-table-column prop="outturnMoisture" label="Outturn / moisture" min-width="110" align="right" />
            <el-table-column prop="cuppingScore" label="Cupping score" min-width="100" align="right">
              <template #default="{ row }"><strong class="ti-score">{{ row.cuppingScore }}</strong></template>
            </el-table-column>
            <el-table-column label="Stage" min-width="105">
              <template #default="{ row }"><el-tag :type="row.statusKey === 'verified' ? 'success' : row.statusKey === 'pending' ? 'warning' : 'info'" effect="light">{{ row.stageLabel }}</el-tag></template>
            </el-table-column>
            <el-table-column label="Action" width="100" align="right">
              <template #default><el-button class="ti-row-action" text type="primary">View Batch <i class="bi bi-chevron-right" aria-hidden="true"></i></el-button></template>
            </el-table-column>
            <template #empty><el-empty description="No batches match these filters." :image-size="56" /></template>
          </el-table>
        </div>
        <div v-show="activeTab === 'batches'" class="ti-mobile-list">
          <article v-for="row in filteredBatches" :key="row.id" class="ti-mobile-card">
            <div class="ti-mobile-card__head">
              <div><strong class="ti-record-id">{{ row.id }}</strong><small class="ti-cell-note">{{ row.mill }} · {{ row.sources }}</small></div>
              <el-tag :type="row.statusKey === 'verified' ? 'success' : row.statusKey === 'pending' ? 'warning' : 'info'" effect="light">{{ row.stageLabel }}</el-tag>
            </div>
            <div class="ti-mobile-grid">
              <div><small>Grade &amp; process</small><strong>{{ row.grade }}</strong><span>{{ row.process }}</span></div>
              <div><small>Net weight</small><strong>{{ row.weight }}</strong></div>
              <div><small>Outturn / moisture</small><strong>{{ row.outturnMoisture }}</strong></div>
              <div><small>Cupping score</small><strong class="ti-score">{{ row.cuppingScore }}</strong></div>
            </div>
            <el-button class="ti-row-action" text type="primary">View Batch <i class="bi bi-chevron-right" aria-hidden="true"></i></el-button>
          </article>
          <el-empty v-if="filteredBatches.length === 0" description="No batches match these filters." :image-size="48" />
        </div>

        <div v-show="activeTab === 'lots'" class="ti-table-wrap">
          <el-table :data="filteredLots" stripe class="ti-table" row-key="id">
            <el-table-column prop="id" label="Lot ID" min-width="130">
              <template #default="{ row }"><strong class="ti-record-id">{{ row.id }}</strong></template>
            </el-table-column>
            <el-table-column label="Specification" min-width="190">
              <template #default="{ row }"><strong>{{ row.spec }}</strong><small class="ti-cell-note">{{ row.subSpec }}</small></template>
            </el-table-column>
            <el-table-column label="Quantity &amp; bags" min-width="120" align="right">
              <template #default="{ row }"><strong>{{ row.weight }}</strong><small class="ti-cell-note">{{ row.bags }}</small></template>
            </el-table-column>
            <el-table-column prop="fob" label="FOB reference" min-width="105" align="right">
              <template #default="{ row }"><strong class="ti-score">{{ row.fob }}</strong></template>
            </el-table-column>
            <el-table-column prop="compliance" label="Compliance" min-width="100">
              <template #default="{ row }"><el-tag type="success" effect="light" round>{{ row.compliance }}</el-tag></template>
            </el-table-column>
            <el-table-column label="Availability" min-width="120">
              <template #default="{ row }"><span class="ti-availability"><i :class="row.dotColor" aria-hidden="true"></i>{{ row.availability }}</span></template>
            </el-table-column>
            <el-table-column label="Action" width="115" align="right">
              <template #default="{ row }"><el-button class="ti-row-action" text type="primary">{{ row.actionLabel }} <i class="bi bi-chevron-right" aria-hidden="true"></i></el-button></template>
            </el-table-column>
            <template #empty><el-empty description="No lots match these filters." :image-size="56" /></template>
          </el-table>
        </div>
        <div v-show="activeTab === 'lots'" class="ti-mobile-list">
          <article v-for="row in filteredLots" :key="row.id" class="ti-mobile-card">
            <div class="ti-mobile-card__head">
              <div><strong class="ti-record-id">{{ row.id }}</strong><small class="ti-cell-note">{{ row.subSpec }}</small></div>
              <el-tag type="success" effect="light" round>{{ row.compliance }}</el-tag>
            </div>
            <div class="ti-mobile-grid">
              <div class="ti-mobile-grid__wide"><small>Specification</small><strong>{{ row.spec }}</strong></div>
              <div><small>Quantity &amp; bags</small><strong>{{ row.weight }}</strong><span>{{ row.bags }}</span></div>
              <div><small>FOB reference</small><strong class="ti-score">{{ row.fob }}</strong></div>
              <div><small>Availability</small><strong>{{ row.availability }}</strong></div>
            </div>
            <el-button class="ti-row-action" text type="primary">{{ row.actionLabel }} <i class="bi bi-chevron-right" aria-hidden="true"></i></el-button>
          </article>
          <el-empty v-if="filteredLots.length === 0" description="No lots match these filters." :image-size="48" />
        </div>

        <footer class="ti-table-footer">
          <span class="ti-summary">{{ summaryText }}</span>
          <nav class="ti-pagination" aria-label="Inventory table pages">
            <el-button>Previous</el-button><el-button type="primary">1</el-button><el-button>2</el-button><el-button>3</el-button><el-button>Next</el-button>
          </nav>
        </footer>
      </section>
    </div>
  </MainLayout>
</template>

<style scoped>
.test-inventory-page {
  display: flex;
  flex-direction: column;
  gap: 22px;
  color: var(--dp-on-surface);
  font-family: var(--dp-font-sans);
}
.ti-page-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; }
.ti-page-heading { min-width: 0; }
.ti-breadcrumb { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
.ti-breadcrumb i { color: var(--dp-outline); font-size: 9px; }
.ti-breadcrumb strong { color: var(--dp-primary); }
.ti-title-row { display: flex; align-items: center; gap: 12px; }
.ti-title { margin: 0; color: var(--dp-on-surface); font-size: 28px; font-weight: 800; letter-spacing: -.03em; line-height: 1.2; }
.ti-description { margin: 7px 0 0; color: var(--dp-on-surface-variant); font-size: 13px; line-height: 1.5; }
.ti-sync { display: inline-flex; align-items: center; gap: 5px; margin-top: 7px; color: var(--dp-on-surface-variant); font-size: 10px; }
.ti-sync i { color: var(--dp-primary); }
.ti-actions { display: flex; flex: 0 0 auto; gap: 9px; }
.ti-actions .el-button { height: 36px; margin: 0; border-radius: 7px; font-family: var(--dp-font-sans); font-size: 12px; font-weight: 700; }
.ti-actions .el-button i { margin-right: 6px; }
.ti-secondary-action { border-color: var(--dp-outline-variant); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.ti-primary-action { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.ti-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
.ti-stat { min-width: 0; padding: 17px 18px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-lowest); box-shadow: 0 2px 8px rgb(18 21 22 / 3%); }
.ti-stat--highlight { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.ti-stat-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.ti-stat-label { color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
.ti-stat--highlight .ti-stat-label { color: var(--dp-on-primary); opacity: .82; }
.ti-stat-icon { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border-radius: 8px; background: var(--dp-secondary-container); color: var(--dp-primary); font-size: 15px; }
.ti-stat--highlight .ti-stat-icon { background: color-mix(in srgb, var(--dp-on-primary) 14%, transparent); color: var(--dp-on-primary); }
.ti-stat-value { display: block; margin-top: 13px; color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: clamp(22px, 2vw, 28px); font-weight: 800; letter-spacing: -.03em; line-height: 1.1; white-space: nowrap; }
.ti-stat-value small { color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: 11px; font-weight: 600; letter-spacing: 0; }
.ti-stat--highlight .ti-stat-value, .ti-stat--highlight .ti-stat-value small { color: var(--dp-on-primary); }
.ti-stat-meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 11px; color: var(--dp-on-surface-variant); font-size: 10px; }
.ti-stat-meta strong { color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 10px; white-space: nowrap; }
.ti-stat--highlight .ti-stat-meta, .ti-stat--highlight .ti-stat-meta strong { color: var(--dp-on-primary); }
.ti-records { overflow: hidden; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-lowest); box-shadow: 0 3px 12px rgb(18 21 22 / 4%); }
.ti-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 17px 20px; border-bottom: 1px solid var(--dp-outline-variant); }
.ti-tabs { min-width: 0; }
.ti-tabs :deep(.el-tabs__header) { margin: 0; padding: 4px; border-radius: 8px; background: var(--dp-surface-container-low); }
.ti-tabs :deep(.el-tabs__nav-wrap::after), .ti-tabs :deep(.el-tabs__active-bar) { display: none; }
.ti-tabs :deep(.el-tabs__nav) { display: flex; gap: 4px; border: 0; }
.ti-tabs :deep(.el-tabs__item) { display: flex; height: 42px; align-items: center; padding: 0 13px; border: 0 !important; border-radius: 6px; color: var(--dp-on-surface-variant); font: 650 11px/1 var(--dp-font-sans); transition: background .15s ease, color .15s ease; }
.ti-tabs :deep(.el-tabs__item:hover) { color: var(--dp-on-surface); background: var(--dp-surface-container-high); }
.ti-tabs :deep(.el-tabs__item.is-active) { color: var(--dp-on-primary); background: var(--dp-primary); box-shadow: 0 1px 3px rgb(0 0 0 / 12%); }
.ti-tab-label { display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; }
.ti-tab-label > i { font-size: 14px; }
.ti-tab-count { display: inline-grid; min-width: 20px; height: 20px; place-items: center; padding: 0 5px; border-radius: 4px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font: 700 10px/1 var(--dp-font-mono); }
.ti-tabs :deep(.el-tabs__item.is-active .ti-tab-count) { background: color-mix(in srgb, var(--dp-on-primary) 15%, transparent); color: var(--dp-on-primary); }
.ti-tabs :deep(.el-tabs__content) { display: none; }
.ti-filters { display: flex; align-items: center; justify-content: flex-end; gap: 10px; }
.ti-search { width: clamp(210px, 25vw, 330px); }
.ti-status-filter { width: 175px; }
.ti-filters :deep(.el-input__wrapper), .ti-filters :deep(.el-select__wrapper) { min-height: 42px; padding: 0 12px; border-radius: 7px; background: var(--dp-surface-container-low); box-shadow: none; }
.ti-filters :deep(.el-input__wrapper.is-focus), .ti-filters :deep(.el-select__wrapper.is-focused) { box-shadow: 0 0 0 1px var(--dp-primary) inset; }
.ti-filters :deep(.el-input__inner), .ti-filters :deep(.el-select__placeholder), .ti-filters :deep(.el-select__selected-item) { color: var(--dp-on-surface); font: 500 11px/1.4 var(--dp-font-sans); }
.ti-table-wrap { width: 100%; overflow: hidden; }
.ti-table { width: 100%; --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); --el-table-row-hover-bg-color: var(--dp-surface-container-low); --el-table-current-row-bg-color: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.ti-table :deep(.el-table__inner-wrapper) { min-width: 0; }
.ti-table :deep(.cell) { padding-right: 7px; padding-left: 7px; line-height: 1.35; overflow-wrap: anywhere; white-space: normal; }
.ti-table :deep(.el-table__header-wrapper th.el-table__cell) { height: 56px; background: var(--dp-surface-container-low); }
.ti-table :deep(th.el-table__cell .cell) { color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 800; letter-spacing: .045em; text-align: center; text-transform: uppercase; }
.ti-table :deep(td.el-table__cell) { height: 76px; color: var(--dp-on-surface); font-size: 12px; }
.ti-table :deep(.el-table__row--striped td.el-table__cell) { background: var(--dp-surface-container-lowest); }
.ti-table :deep(.el-table__inner-wrapper::before) { background: var(--dp-outline-variant); }
.ti-table :deep(.el-tag) { font-size: 10px; font-weight: 700; }
.ti-table :deep(.el-button.is-text) { font-family: var(--dp-font-sans); font-size: 11px; font-weight: 700; }
.ti-record-id { color: var(--dp-primary); font-family: var(--dp-font-mono); font-size: 12px; font-weight: 800; }
.ti-cell-note { display: block; margin-top: 4px; color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.4; }
.ti-value-warning { color: var(--dp-secondary); font-weight: 700; }
.ti-score { color: var(--dp-primary); font-family: var(--dp-font-mono); font-weight: 800; white-space: nowrap; }
.ti-row-action { gap: 5px; padding: 8px 10px; border-radius: 5px; background: var(--dp-surface-container-low); }
.ti-row-action:hover { background: var(--dp-surface-container-high); }
.ti-row-action .bi { margin-left: 4px; font-size: 11px; }
.ti-availability { display: inline-flex; align-items: center; gap: 7px; color: var(--dp-on-surface); font-weight: 650; }
.ti-availability i { width: 7px; height: 7px; border-radius: 50%; background: var(--dp-primary); }
.ti-availability i.bg-secondary-fixed-dim { background: var(--dp-secondary); }
.ti-mobile-list { display: none; }
.ti-mobile-card { display: flex; flex-direction: column; gap: 13px; padding: 14px; border: 1px solid var(--dp-outline-variant); border-radius: 9px; background: var(--dp-surface-container-lowest); }
.ti-mobile-card__head { display: flex; min-width: 0; align-items: flex-start; justify-content: space-between; gap: 10px; }
.ti-mobile-card__head > div { min-width: 0; }
.ti-mobile-card__head .el-tag { flex: 0 0 auto; max-width: 45%; white-space: normal; }
.ti-mobile-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.ti-mobile-grid > div { display: flex; min-width: 0; flex-direction: column; gap: 4px; padding: 9px; border-radius: 6px; background: var(--dp-surface-container-low); }
.ti-mobile-grid small { color: var(--dp-on-surface-variant); font-size: 9px; font-weight: 750; letter-spacing: .04em; text-transform: uppercase; }
.ti-mobile-grid strong, .ti-mobile-grid span { overflow-wrap: anywhere; font-size: 11px; line-height: 1.4; }
.ti-mobile-grid__wide { grid-column: 1 / -1; }
.ti-mobile-card > .el-button { align-self: flex-end; }
.ti-table-footer { display: flex; min-height: 60px; align-items: center; justify-content: space-between; gap: 14px; padding: 11px 20px; border-top: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); }
.ti-summary { color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 550; }
.ti-pagination { display: flex; align-items: center; gap: 6px; }
.ti-pagination .el-button { min-height: 34px; margin: 0; border-color: var(--dp-outline-variant); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-family: var(--dp-font-sans); font-weight: 650; }
.ti-pagination .el-button--primary { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
@media (max-width: 1100px) {
  .ti-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .ti-toolbar { align-items: stretch; flex-direction: column; gap: 12px; }
  .ti-filters { justify-content: flex-start; }
}
@media (max-width: 1350px) {
  .ti-table-wrap { display: none; }
  .ti-mobile-list { display: grid; gap: 10px; padding: 12px; background: var(--dp-surface-container-low); }
}
@media (max-width: 640px) {
  .test-inventory-page { gap: 16px; }
  .ti-page-header { align-items: stretch; flex-direction: column; gap: 14px; }
  .ti-title { font-size: 24px; }
  .ti-description { font-size: 12px; }
  .ti-actions { width: 100%; }
  .ti-actions .el-button { flex: 1; }
  .ti-toolbar { padding: 12px; }
  .ti-tabs :deep(.el-tabs__item) { height: 38px; padding: 0 8px; font-size: 10px; }
  .ti-tab-label { gap: 5px; }
  .ti-tab-label > i { font-size: 12px; }
  .ti-tab-count { min-width: 18px; height: 18px; font-size: 9px; }
  .ti-filters { width: 100%; gap: 7px; }
  .ti-search { min-width: 0; width: auto; flex: 1; }
  .ti-status-filter { width: 130px; }
  .ti-table-footer { align-items: flex-start; flex-direction: column; padding: 12px; }
  .ti-mobile-list { gap: 8px; padding: 9px; }
  .ti-mobile-card { gap: 10px; padding: 11px; }
  .ti-pagination { width: 100%; justify-content: flex-end; gap: 4px; }
  .ti-pagination .el-button { padding: 8px 9px; }
}
</style>
