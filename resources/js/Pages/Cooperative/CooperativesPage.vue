<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
  Calendar, CircleCheck, Clock, Location, OfficeBuilding, Phone, Search,
  Tickets, UploadFilled, User,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const activeTab = ref('all');
const searchQuery = ref('');
const districtFilter = ref('all');
const viewMode = ref('table');

const props = defineProps({
  cooperatives: { type: Array, default: () => [] },
});

const prodYear = ref('2025/26');
const prodType = ref('all');
const prodRegion = ref('all');

const addModalOpen = ref(false);
const uploadModalOpen = ref(false);
const selectedFileName = ref('');

const directorySectionRef = ref(null);
const attentionSectionRef = ref(null);

const form = useForm({
  name: '',
  registration_number: '',
  contact_person: '',
  telephone: '',
  email: '',
  district: '',
  sub_county: '',
  address: '',
  notes: '',
});

const cooperatives = computed(() => props.cooperatives.map((cooperative) => {
  const name = cooperative.name || 'Unnamed cooperative';
  const status = String(cooperative.status || 'active').toLowerCase();
  const statusLabel = status.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());

  return {
    ...cooperative,
    displayId: cooperative.code || cooperative.registration_number || `#${cooperative.id}`,
    initials: name.split(/\s+/).slice(0, 2).map((word) => word[0]).join('').toUpperCase(),
    district: cooperative.district || '—',
    subCounty: cooperative.sub_county || '',
    location: [cooperative.sub_county, cooperative.district, cooperative.address].filter(Boolean).join(', ') || '—',
    membersCount: Number(cooperative.members_count ?? cooperative.farmers_count ?? 0),
    contact: cooperative.contact_person || '—',
    status,
    statusLabel,
    statusClass: ['pending', 'pending_review'].includes(status)
      ? 'bg-secondary-fixed text-on-secondary-fixed'
      : 'bg-primary-fixed text-on-primary-fixed',
    registered: cooperative.created_at ? new Date(cooperative.created_at).toLocaleDateString() : '—',
  };
}));

const districts = computed(() => [...new Set(cooperatives.value.map((cooperative) => cooperative.district).filter((district) => district !== '—'))].sort());
const activeCooperativeCount = computed(() => cooperatives.value.filter((cooperative) => ['active', 'verified'].includes(cooperative.status)).length);
const pendingCooperativeCount = computed(() => cooperatives.value.filter((cooperative) => ['pending', 'pending_review'].includes(cooperative.status)).length);
const cooperativeMemberCount = computed(() => cooperatives.value.reduce((total, cooperative) => total + cooperative.membersCount, 0));
const districtCount = computed(() => districts.value.length);

const productionMetrics = computed(() => {
  const yearFactor = prodYear.value === '2024/25' ? 0.88 : 1;
  const typeFactor = prodType.value === 'arabica' ? 0.56 : prodType.value === 'robusta' ? 0.44 : 1;
  const regionMap = {
    all: 1,
    Western: 0.34,
    Eastern: 0.27,
    Central: 0.24,
    Northern: 0.15,
  };
  const scale = yearFactor * typeFactor * (regionMap[prodRegion.value] || 1);
  const fmt = (val) => `${Math.round(val * scale).toLocaleString()} MT`;

  return {
    expected: fmt(2100),
    reported: fmt(1840),
    harvested: fmt(1620),
    collected: fmt(1495),
    verified: fmt(1180),
    available: fmt(845),
  };
});

const filteredCooperatives = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();
  const district = districtFilter.value;

  const list = cooperatives.value.filter((coop) => {
    const matchesTab = activeTab.value === 'all'
      || (activeTab.value === 'active' && ['active', 'verified'].includes(coop.status))
      || (activeTab.value === 'pending' && ['pending', 'pending_review'].includes(coop.status));
    const matchesDistrict = district === 'all' || coop.district === district;
    if (!matchesTab || !matchesDistrict) return false;
    if (!query) return true;

    const searchableText = [
      coop.displayId,
      coop.name,
      coop.district,
      coop.subCounty,
      coop.registration_number,
      coop.contact,
      coop.statusLabel,
      coop.registered,
    ]
      .join(' ')
      .toLowerCase();

    return searchableText.includes(query);
  });

  return list;
});

const summaryText = computed(() => {
  const query = searchQuery.value.trim();
  const visibleCount = filteredCooperatives.value.length;
  return activeTab.value === 'all' && !query && districtFilter.value === 'all'
    ? `Showing ${visibleCount} registered cooperatives`
    : `Showing ${visibleCount} matching cooperatives`;
});

function jumpToPendingAudit() {
  activeTab.value = 'pending';
  directorySectionRef.value?.scrollIntoView({ behavior: 'smooth' });
}

function jumpToAttentionSection() {
  attentionSectionRef.value?.scrollIntoView({ behavior: 'smooth' });
}

function openRegisterModal() {
  form.reset();
  form.clearErrors();
  addModalOpen.value = true;
}

function closeRegisterModal() {
  addModalOpen.value = false;
}

function saveCooperative() {
  form.post(route('cooperative.store'), {
    preserveScroll: true,
    onSuccess: () => {
      closeRegisterModal();
      form.reset();
    },
  });
}

function openUploadModal() {
  selectedFileName.value = '';
  uploadModalOpen.value = true;
}

function handleActionMenu(command) {
  if (command === 'upload') openUploadModal();
  if (command === 'audit') jumpToPendingAudit();
  if (command === 'quality') jumpToAttentionSection();
}

function closeUploadModal() {
  uploadModalOpen.value = false;
}

function handleFileSelect(file) {
  selectedFileName.value = file?.name || '';
}

function exportDirectoryCsv() {
  const headers = ['ID', 'Cooperative', 'Registration Number', 'District', 'Sub-county', 'Members', 'Contact Person', 'Telephone', 'Email', 'Status', 'Registered'];
  const rows = filteredCooperatives.value.map((c) => [
    c.displayId,
    `"${c.name}"`,
    c.registration_number || '',
    c.district,
    c.sub_county || '',
    c.membersCount,
    `"${c.contact}"`,
    c.telephone || '',
    c.email || '',
    c.statusLabel,
    c.registered,
  ]);
  const csvContent = [headers.join(','), ...rows.map((r) => r.join(','))].join('\n');
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.setAttribute('download', 'bean-origin-cooperatives.csv');
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  URL.revokeObjectURL(url);
}
</script>

<template>
  <MainLayout title="Cooperatives">
  <Head title="Cooperatives · Bean Origin">
    <link
      href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block"
      rel="stylesheet"
    />
  </Head>
  <div class="cooperative-page">
        <div class="flex flex-col w-full font-body text-on-surface gap-3">

          <!-- A. Page Header & Contextual Actions -->
          <section class="flex flex-col gap-3">
            <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4">
              <div class="min-w-0">
                <div class="flex items-center gap-3 flex-wrap">
                  <h1 class="font-headline text-3xl font-extrabold tracking-tight text-on-surface">Cooperatives</h1>
                  <span class="px-2 py-0.5 rounded text-[11px] font-bold font-mono tracking-wide bg-secondary-fixed text-on-secondary-fixed whitespace-nowrap">COOP-NET-2026</span>
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-primary-fixed text-on-primary-fixed uppercase tracking-wider whitespace-nowrap">Season 2025/26</span>
                </div>
                <p class="text-sm text-on-surface-variant font-medium mt-1">
                  Manage cooperatives, their members, geographic presence and coffee production across origin markets.
                </p>
              </div>
              <div class="flex items-center gap-2 shrink-0 relative">
                <el-button class="coop-toolbar-button" plain size="small" @click="exportDirectoryCsv">
                  <span class="material-symbols-outlined text-[16px]">download</span>
                  <span>Export Data</span>
                </el-button>
                <el-button class="coop-toolbar-button coop-toolbar-button--primary" type="primary" size="small" @click="openRegisterModal">
                  <span class="material-symbols-outlined text-[18px]">add</span>
                  <span>Register Cooperative</span>
                </el-button>
                <el-dropdown trigger="click" placement="bottom-end" @command="handleActionMenu">
                  <el-button class="coop-toolbar-icon-button" plain size="small" aria-label="More cooperative actions">
                    <span class="material-symbols-outlined text-[18px]">more_vert</span>
                  </el-button>
                  <template #dropdown>
                    <el-dropdown-menu class="coop-action-dropdown">
                      <el-dropdown-item command="upload">
                        <span class="flex items-center gap-2"><span class="material-symbols-outlined text-[16px] text-primary">upload_file</span><span>Upload Cooperatives List</span></span>
                      </el-dropdown-item>
                      <el-dropdown-item command="audit">
                        <span class="flex items-center gap-2"><span class="material-symbols-outlined text-[16px] text-secondary">fact_check</span><span>Review Audit Queue (5)</span></span>
                      </el-dropdown-item>
                      <el-dropdown-item command="quality">
                        <span class="flex items-center gap-2"><span class="material-symbols-outlined text-[16px] text-error">warning</span><span>Data Quality Alerts</span></span>
                      </el-dropdown-item>
                    </el-dropdown-menu>
                  </template>
                </el-dropdown>
              </div>
            </div>
          </section>

          <!-- B. Cooperative Performance Overview (4 Metrics) -->
          <section aria-label="Cooperative Performance Overview">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
              <div class="coop-stat-card bg-surface-container-lowest p-2.5 rounded-xl border border-outline-variant/15 relative overflow-hidden">
                <div class="text-[10px] font-bold uppercase tracking-wider text-on-surface-variant">Total Registered Cooperatives</div>
                <div class="text-2xl font-extrabold font-mono text-on-surface mt-1 tabular-nums">{{ cooperatives.length }}</div>
                <div class="text-xs text-on-surface-variant mt-1 flex items-center justify-between gap-1.5">
                  <span>Registered cooperatives</span>
                </div>
                <div class="absolute right-2.5 top-2.5 text-primary/15">
                  <span class="material-symbols-outlined text-2xl">domain</span>
                </div>
              </div>

              <div class="coop-stat-card bg-surface-container-lowest p-2.5 rounded-xl border border-outline-variant/15 relative overflow-hidden">
                <div class="text-[10px] font-bold uppercase tracking-wider text-on-surface-variant">Total Cooperative Members</div>
                <div class="text-2xl font-extrabold font-mono text-on-surface mt-1 tabular-nums">{{ cooperativeMemberCount.toLocaleString() }}</div>
                <div class="text-xs text-on-surface-variant mt-1 flex items-center justify-between gap-1.5">
                  <span>People and businesses registered as members</span>
                </div>
                <div class="absolute right-2.5 top-2.5 text-primary/15">
                  <span class="material-symbols-outlined text-2xl">groups</span>
                </div>
              </div>

              <div class="coop-stat-card bg-surface-container-lowest p-2.5 rounded-xl border border-outline-variant/15 relative overflow-hidden">
                <div class="text-[10px] font-bold uppercase tracking-wider text-on-surface-variant">Active Cooperatives</div>
                <div class="text-2xl font-extrabold font-mono text-on-surface mt-1 tabular-nums">{{ activeCooperativeCount }}</div>
                <div class="text-xs text-on-surface-variant mt-1 flex items-center justify-between gap-1.5">
                  <span>{{ pendingCooperativeCount }} pending review</span>
                </div>
                <div class="absolute right-2.5 top-2.5 text-primary/15">
                  <span class="material-symbols-outlined text-2xl">verified_user</span>
                </div>
              </div>

              <div class="coop-stat-card production-capacity-card bg-primary text-on-primary p-2.5 rounded-xl relative overflow-hidden">
                <div class="text-[10px] font-bold uppercase tracking-wider text-on-primary-container">Districts Represented</div>
                <div class="text-2xl font-black font-mono mt-1 text-white tabular-nums">{{ districtCount }}</div>
                <div class="text-xs text-on-primary-container mt-1 flex items-center justify-between gap-1.5">
                  <span>Based on cooperative records</span>
                </div>
                <div class="absolute right-2.5 top-2.5 text-white/15">
                  <span class="material-symbols-outlined text-2xl">inventory_2</span>
                </div>
              </div>
            </div>
          </section>

          <!-- E. Production & Supply Intelligence -->
          <section class="bg-surface-container-lowest rounded-xl p-3 border border-outline-variant/15 flex flex-col gap-3">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
              <div>
                <div class="flex items-center gap-2 flex-wrap">
                  <h2 class="font-headline text-sm font-extrabold text-on-surface">Production &amp; Supply Intelligence</h2>
                </div>
                <p class="text-xs text-on-surface-variant mt-0.5">Distinguishes pre-season estimates, cooperative-reported harvest figures, and warehouse-verified inventory.</p>
              </div>
              <div class="coop-production-filters flex flex-wrap items-center gap-2 text-xs">
                <el-select v-model="prodYear" size="small" class="coop-filter-select coop-production-filter coop-production-filter--year" aria-label="Crop year">
                  <el-option label="Crop Year: 2025/26" value="2025/26" />
                  <el-option label="Crop Year: 2024/25" value="2024/25" />
                </el-select>
                <el-select v-model="prodType" size="small" class="coop-filter-select coop-production-filter coop-production-filter--type" aria-label="Coffee type">
                  <el-option label="Coffee: All Types" value="all" />
                  <el-option label="Arabica" value="arabica" />
                  <el-option label="Robusta" value="robusta" />
                </el-select>
                <el-select v-model="prodRegion" size="small" class="coop-filter-select coop-production-filter coop-production-filter--region" aria-label="Production region">
                  <el-option label="Region: All" value="all" />
                  <el-option label="Western" value="Western" />
                  <el-option label="Eastern" value="Eastern" />
                  <el-option label="Central" value="Central" />
                  <el-option label="Northern" value="Northern" />
                </el-select>
              </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-2.5">
              <div class="p-3 rounded-lg bg-surface-container-low/70 border border-outline-variant/20">
                <div class="flex items-center justify-between">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-on-surface-variant">Expected</span>
                  <span class="px-1.5 py-0.5 rounded bg-surface-container text-[9px] font-bold text-on-surface-variant">ESTIMATE</span>
                </div>
                <div class="text-xl font-extrabold font-mono text-on-surface mt-2 tabular-nums">{{ productionMetrics.expected }}</div>
                <div class="text-[11px] text-on-surface-variant mt-1">Pre-harvest forecast</div>
              </div>

              <div class="p-3 rounded-lg bg-surface-container-low/70 border border-outline-variant/20">
                <div class="flex items-center justify-between">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-on-surface-variant">Reported</span>
                  <span class="px-1.5 py-0.5 rounded bg-tertiary-fixed text-[9px] font-bold text-on-tertiary-fixed">REPORTED</span>
                </div>
                <div class="text-xl font-extrabold font-mono text-on-surface mt-2 tabular-nums">{{ productionMetrics.reported }}</div>
                <div class="text-[11px] text-on-surface-variant mt-1">30 coops submitted</div>
              </div>

              <div class="p-3 rounded-lg bg-surface-container-low/70 border border-outline-variant/20">
                <div class="flex items-center justify-between">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-on-surface-variant">Harvested</span>
                  <span class="px-1.5 py-0.5 rounded bg-tertiary-fixed text-[9px] font-bold text-on-tertiary-fixed">FIELD LOG</span>
                </div>
                <div class="text-xl font-extrabold font-mono text-on-surface mt-2 tabular-nums">{{ productionMetrics.harvested }}</div>
                <div class="text-[11px] text-on-surface-variant mt-1">Cherry &amp; parchment</div>
              </div>

              <div class="p-3 rounded-lg bg-surface-container-low/70 border border-outline-variant/20">
                <div class="flex items-center justify-between">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-on-surface-variant">Collected</span>
                  <span class="px-1.5 py-0.5 rounded bg-secondary-fixed text-[9px] font-bold text-on-secondary-fixed">INTAKE</span>
                </div>
                <div class="text-xl font-extrabold font-mono text-on-surface mt-2 tabular-nums">{{ productionMetrics.collected }}</div>
                <div class="text-[11px] text-on-surface-variant mt-1">Station weigh-ins</div>
              </div>

              <div class="p-3 rounded-lg bg-primary-fixed/35 border border-primary/20">
                <div class="flex items-center justify-between">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-primary">Physical Stock</span>
                  <span class="px-1.5 py-0.5 rounded bg-primary-fixed text-[9px] font-bold text-on-primary-fixed">VERIFIED</span>
                </div>
                <div class="text-xl font-extrabold font-mono text-primary mt-2 tabular-nums">{{ productionMetrics.verified }}</div>
                <div class="text-[11px] text-on-surface-variant mt-1">Graded &amp; warehoused</div>
              </div>

              <div class="p-3 rounded-lg bg-primary-fixed/35 border border-primary/20">
                <div class="flex items-center justify-between">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-primary">For Sale</span>
                  <span class="px-1.5 py-0.5 rounded bg-primary/10 text-[9px] font-bold text-primary">LISTED</span>
                </div>
                <div class="text-xl font-extrabold font-mono text-primary mt-2 tabular-nums">{{ productionMetrics.available }}</div>
                <div class="text-[11px] text-on-surface-variant mt-1">Open exchange lots</div>
              </div>
            </div>
          </section>

          <!-- F. Cooperative Directory (Table View + Card/Grid View) -->
          <section ref="directorySectionRef" class="bg-surface-container-lowest rounded-xl border border-outline-variant/15 overflow-hidden">
            <!-- Controls Bar -->
            <div class="px-3 pt-3 pb-3 flex flex-col gap-2.5 border-b border-outline-variant/25 min-w-0">
              <div class="coop-directory-toolbar flex flex-wrap items-center justify-between gap-3 min-w-0">
                <div class="flex items-center gap-1 p-1 bg-surface-container-low rounded-lg w-fit whitespace-nowrap" role="tablist" aria-label="Cooperative Status Filter">
                  <el-button
                    text
                    native-type="button"
                    role="tab"
                    :aria-selected="activeTab === 'all'"
                    :class="activeTab === 'all'
                      ? 'coop-tab inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-md bg-primary text-on-primary transition-colors whitespace-nowrap'
                      : 'coop-tab inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors whitespace-nowrap'"
                    @click="activeTab = 'all'"
                  >
                    <el-icon><OfficeBuilding /></el-icon>
                    <span>All Cooperatives</span>
                    <span
                      :class="activeTab === 'all'
                        ? 'px-1.5 py-0.5 rounded text-[10px] font-mono bg-primary-container text-on-primary tabular-nums'
                        : 'px-1.5 py-0.5 rounded text-[10px] font-mono bg-surface-container text-on-surface-variant tabular-nums'"
                    >{{ cooperatives.length }}</span>
                  </el-button>
                  <el-button
                    text
                    native-type="button"
                    role="tab"
                    :aria-selected="activeTab === 'active'"
                    :class="activeTab === 'active'
                      ? 'coop-tab inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-md bg-primary text-on-primary transition-colors whitespace-nowrap'
                      : 'coop-tab inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors whitespace-nowrap'"
                    @click="activeTab = 'active'"
                  >
                    <el-icon><CircleCheck /></el-icon>
                    <span>Active</span>
                    <span
                      :class="activeTab === 'active'
                        ? 'px-1.5 py-0.5 rounded text-[10px] font-mono bg-primary-container text-on-primary tabular-nums'
                        : 'px-1.5 py-0.5 rounded text-[10px] font-mono bg-surface-container text-on-surface-variant tabular-nums'"
                    >{{ activeCooperativeCount }}</span>
                  </el-button>
                  <el-button
                    text
                    native-type="button"
                    role="tab"
                    :aria-selected="activeTab === 'pending'"
                    :class="activeTab === 'pending'
                      ? 'coop-tab inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-md bg-primary text-on-primary transition-colors whitespace-nowrap'
                      : 'coop-tab inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors whitespace-nowrap'"
                    @click="activeTab = 'pending'"
                  >
                    <el-icon><Clock /></el-icon>
                    <span>Pending Review</span>
                    <span
                      :class="activeTab === 'pending'
                        ? 'px-1.5 py-0.5 rounded text-[10px] font-mono bg-primary-container text-on-primary tabular-nums'
                        : 'px-1.5 py-0.5 rounded text-[10px] font-mono bg-surface-container text-on-surface-variant tabular-nums'"
                    >{{ pendingCooperativeCount }}</span>
                  </el-button>
                </div>

                <div class="coop-directory-filters">
                  <el-input v-model="searchQuery" size="small" class="coop-filter-input" placeholder="Search name or ID" clearable aria-label="Search cooperatives">
                    <template #prefix><el-icon><Search /></el-icon></template>
                  </el-input>
                  <el-select v-model="districtFilter" size="small" class="coop-filter-select" aria-label="Filter by district">
                    <el-option label="All Districts" value="all" />
                    <el-option v-for="district in districts" :key="district" :label="district" :value="district" />
                  </el-select>
                  <div class="flex items-center bg-surface-container-low p-0.5 rounded-md">
                    <el-button
                      text
                      native-type="button"
                      class="coop-view-mode-button"
                      :class="viewMode === 'table'
                        ? 'px-2.5 py-1 rounded text-xs font-bold bg-surface-container-lowest text-primary flex items-center gap-1'
                        : 'px-2.5 py-1 rounded text-xs font-semibold text-on-surface-variant hover:text-on-surface flex items-center gap-1'"
                      @click="viewMode = 'table'"
                    >
                      <span class="material-symbols-outlined text-[15px]">table_rows</span>
                      <span>Table</span>
                    </el-button>
                    <el-button
                      text
                      native-type="button"
                      class="coop-view-mode-button"
                      :class="viewMode === 'cards'
                        ? 'px-2.5 py-1 rounded text-xs font-bold bg-surface-container-lowest text-primary flex items-center gap-1'
                        : 'px-2.5 py-1 rounded text-xs font-semibold text-on-surface-variant hover:text-on-surface flex items-center gap-1'"
                      @click="viewMode = 'cards'"
                    >
                      <span class="material-symbols-outlined text-[15px]">grid_view</span>
                      <span>Cards</span>
                    </el-button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Table View -->
            <div v-if="viewMode === 'table'" class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-surface-container-low/70 text-[10px] font-bold uppercase tracking-wider text-on-surface-variant border-b border-outline-variant/25">
                    <th class="py-3 px-4"><span class="inline-flex items-center gap-1.5"><el-icon><OfficeBuilding /></el-icon>Cooperative</span></th>
                    <th class="py-3 px-2.5 whitespace-nowrap"><span class="inline-flex items-center gap-1.5"><el-icon><Tickets /></el-icon>Reg. ID</span></th>
                    <th class="py-3 px-2.5"><span class="inline-flex items-center gap-1.5"><el-icon><Location /></el-icon>Location</span></th>
                    <th class="py-3 px-2.5 text-right whitespace-nowrap"><span class="inline-flex items-center justify-end gap-1.5"><el-icon><User /></el-icon>Members</span></th>
                    <th class="py-3 px-2.5"><span class="inline-flex items-center gap-1.5"><el-icon><Phone /></el-icon>Contact</span></th>
                    <th class="py-3 px-2.5"><span class="inline-flex items-center gap-1.5"><el-icon><CircleCheck /></el-icon>Status</span></th>
                    <th class="py-3 px-2.5 whitespace-nowrap"><span class="inline-flex items-center gap-1.5"><el-icon><Calendar /></el-icon>Registered</span></th>
                    <th class="py-3 px-4 text-right">Actions</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/20 text-xs">
                  <tr
                    v-for="coop in filteredCooperatives"
                    :key="coop.id"
                    class="hover:bg-surface-container-low/50 transition-colors"
                  >
                    <td class="py-3 px-4">
                      <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-md flex items-center justify-center font-bold text-[11px] shrink-0 bg-surface-container text-on-surface">{{ coop.initials }}</div>
                        <div>
                          <div class="font-semibold text-on-surface">{{ coop.name }}</div>
                          <div class="text-[10px] text-on-surface-variant">{{ coop.subCounty || 'Cooperative' }}</div>
                        </div>
                      </div>
                    </td>
                    <td class="py-3 px-2.5 font-mono font-bold text-primary whitespace-nowrap">{{ coop.displayId }}</td>
                    <td class="py-3 px-2.5 text-on-surface-variant">{{ coop.location }}</td>
                    <td class="py-3 px-2.5 text-right font-mono font-bold text-on-surface tabular-nums">{{ coop.membersCount }}</td>
                    <td class="py-3 px-2.5 text-on-surface-variant">{{ coop.contact }}</td>
                    <td class="py-3 px-2.5">
                      <span
                        class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase whitespace-nowrap"
                        :class="coop.statusClass"
                      >{{ coop.statusLabel }}</span>
                    </td>
                    <td class="py-3 px-2.5 font-mono text-[11px] text-on-surface-variant whitespace-nowrap">{{ coop.registered }}</td>
                    <td class="py-3 px-4 text-right whitespace-nowrap">
                      <Link :href="route('cooperative.show', coop.id)">
                        <el-button text native-type="button" class="coop-row-action inline-flex items-center gap-1 px-2 py-1 rounded bg-surface-container-low hover:bg-surface-container-high text-primary font-semibold transition-colors">
                          <span>View</span>
                          <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                        </el-button>
                      </Link>
                    </td>
                  </tr>
                </tbody>
                <tbody v-if="filteredCooperatives.length === 0">
                  <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-on-surface-variant">No cooperatives match these filters.</td></tr>
                </tbody>
              </table>
            </div>

            <!-- Card/Grid View -->
            <div v-else class="p-3 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
              <div
                v-for="coop in filteredCooperatives"
                :key="coop.id"
                class="p-3 rounded-xl bg-surface-container-low/50 border border-outline-variant/25 flex flex-col justify-between gap-2.5"
              >
                <div class="flex items-start justify-between gap-2">
                  <div class="flex items-center gap-2.5">
                    <div
                      class="w-9 h-9 rounded-lg flex items-center justify-center font-bold text-xs bg-surface-container text-on-surface"
                    >{{ coop.initials }}</div>
                    <div>
                      <div class="font-bold text-sm text-on-surface">{{ coop.name }}</div>
                      <div class="text-[11px] text-on-surface-variant">{{ coop.location }} · {{ coop.displayId }}</div>
                    </div>
                  </div>
                  <span
                    class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                    :class="coop.statusClass"
                  >{{ coop.statusLabel }}</span>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs bg-surface-container-lowest p-2.5 rounded-lg">
                  <div>
                    <span class="text-[10px] text-on-surface-variant block">Members</span>
                    <span class="font-mono font-bold text-on-surface">{{ coop.membersCount }} members</span>
                  </div>
                </div>
                <div class="flex items-center justify-between gap-2 pt-1 text-xs">
                  <Link :href="route('cooperative.show', coop.id)" class="text-primary font-bold hover:underline">View Profile →</Link>
                </div>
              </div>
            </div>

            <!-- Directory summary -->
            <div class="px-4 py-3 bg-surface-container-low/40 border-t border-outline-variant/25 flex flex-wrap items-center justify-between gap-4 text-xs">
              <span class="text-on-surface-variant font-medium">{{ summaryText }}</span>
            </div>
          </section>

          <!-- G. Cooperative Activity Feed + H. Attention & Data Quality Indicators + Quick Actions -->
          <section ref="attentionSectionRef" class="grid grid-cols-1 xl:grid-cols-12 gap-3">
            <!-- Cooperative Activity Feed (6 cols) -->
            <div class="xl:col-span-6 bg-surface-container-lowest rounded-xl p-3 border border-outline-variant/15 flex flex-col gap-2.5">
              <div class="flex items-center justify-between">
                <div>
                  <h2 class="font-headline text-sm font-extrabold text-on-surface">Cooperative Activity Feed</h2>
                  <p class="text-xs text-on-surface-variant mt-0.5">Recent audit-logged network, membership, and production events.</p>
                </div>
                <a href="#" class="text-xs font-bold text-primary hover:underline">Full History →</a>
              </div>

              <div class="divide-y divide-outline-variant/20 text-xs">
                <div class="py-2.5 flex items-start justify-between gap-3">
                  <div class="flex items-start gap-2.5">
                    <span class="w-7 h-7 rounded-md bg-primary-fixed text-on-primary-fixed flex items-center justify-center shrink-0">
                      <span class="material-symbols-outlined text-[16px]">verified</span>
                    </span>
                    <div>
                      <div class="font-semibold text-on-surface">Verification updated for <span class="text-primary">Rwenzori Highland Coop</span></div>
                      <div class="text-[11px] text-on-surface-variant">EUDR polygon sign-off completed by Kato Moses</div>
                    </div>
                  </div>
                  <span class="font-mono text-[10px] text-on-surface-variant whitespace-nowrap">2h ago</span>
                </div>

                <div class="py-2.5 flex items-start justify-between gap-3">
                  <div class="flex items-start gap-2.5">
                    <span class="w-7 h-7 rounded-md bg-surface-container text-on-surface flex items-center justify-center shrink-0">
                      <span class="material-symbols-outlined text-[16px]">person_add</span>
                    </span>
                    <div>
                      <div class="font-semibold text-on-surface">14 members added to <span class="text-primary">Mt. Elgon Bukwo Union</span></div>
                      <div class="text-[11px] text-on-surface-variant">Batch import validated against national farmer registry</div>
                    </div>
                  </div>
                  <span class="font-mono text-[10px] text-on-surface-variant whitespace-nowrap">5h ago</span>
                </div>

                <div class="py-2.5 flex items-start justify-between gap-3">
                  <div class="flex items-start gap-2.5">
                    <span class="w-7 h-7 rounded-md bg-tertiary-fixed text-on-tertiary-fixed flex items-center justify-center shrink-0">
                      <span class="material-symbols-outlined text-[16px]">inventory_2</span>
                    </span>
                    <div>
                      <div class="font-semibold text-on-surface">Production recorded for <span class="text-primary">Masaka Kalangala Producers</span></div>
                      <div class="text-[11px] text-on-surface-variant">32,400 kg Fine Robusta Screen 18 logged at washing station</div>
                    </div>
                  </div>
                  <span class="font-mono text-[10px] text-on-surface-variant whitespace-nowrap">1d ago</span>
                </div>

                <div class="py-2.5 flex items-start justify-between gap-3">
                  <div class="flex items-start gap-2.5">
                    <span class="w-7 h-7 rounded-md bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center shrink-0">
                      <span class="material-symbols-outlined text-[16px]">domain_add</span>
                    </span>
                    <div>
                      <div class="font-semibold text-on-surface">Cooperative registered: <span class="text-primary">Kapchorwa Sebei Union</span></div>
                      <div class="text-[11px] text-on-surface-variant">Assigned ID COOP-UG-0094 · Awaiting document verification</div>
                    </div>
                  </div>
                  <span class="font-mono text-[10px] text-on-surface-variant whitespace-nowrap">2d ago</span>
                </div>
              </div>
            </div>

            <!-- H. Attention & Data Quality Indicators + Quick Actions (6 cols) -->
            <div class="xl:col-span-6 flex flex-col gap-3">
              <div class="bg-surface-container-lowest rounded-xl p-3 border border-outline-variant/15 flex flex-col gap-2.5">
                <div class="flex items-center justify-between">
                  <div>
                    <h2 class="font-headline text-sm font-extrabold text-on-surface">Attention &amp; Data Quality Indicators</h2>
                    <p class="text-xs text-on-surface-variant mt-0.5">Live database checks requiring administrative follow-up.</p>
                  </div>
                  <span class="px-2 py-0.5 rounded bg-secondary-fixed text-on-secondary-fixed text-[10px] font-bold uppercase">17 Total Flags</span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                  <a href="#" class="p-2.5 rounded-lg bg-surface-container-low hover:bg-surface-container transition-colors flex flex-col gap-1">
                    <div class="flex items-center justify-between">
                      <span class="font-mono text-base font-extrabold text-secondary">2</span>
                      <span class="material-symbols-outlined text-[16px] text-secondary">edit_note</span>
                    </div>
                    <span class="font-semibold text-on-surface">Incomplete Profiles</span>
                  </a>

                  <a href="#" class="p-2.5 rounded-lg bg-surface-container-low hover:bg-surface-container transition-colors flex flex-col gap-1">
                    <div class="flex items-center justify-between">
                      <span class="font-mono text-base font-extrabold text-error">3</span>
                      <span class="material-symbols-outlined text-[16px] text-error">description</span>
                    </div>
                    <span class="font-semibold text-on-surface">Missing Reg. Docs</span>
                  </a>

                  <a href="#" class="p-2.5 rounded-lg bg-surface-container-low hover:bg-surface-container transition-colors flex flex-col gap-1">
                    <div class="flex items-center justify-between">
                      <span class="font-mono text-base font-extrabold text-secondary">1</span>
                      <span class="material-symbols-outlined text-[16px] text-secondary">group_off</span>
                    </div>
                    <span class="font-semibold text-on-surface">Zero Members</span>
                  </a>

                  <a href="#" class="p-2.5 rounded-lg bg-surface-container-low hover:bg-surface-container transition-colors flex flex-col gap-1">
                    <div class="flex items-center justify-between">
                      <span class="font-mono text-base font-extrabold text-secondary">2</span>
                      <span class="material-symbols-outlined text-[16px] text-secondary">location_off</span>
                    </div>
                    <span class="font-semibold text-on-surface">Missing Geo Data</span>
                  </a>

                  <a href="#" class="p-2.5 rounded-lg bg-surface-container-low hover:bg-surface-container transition-colors flex flex-col gap-1">
                    <div class="flex items-center justify-between">
                      <span class="font-mono text-base font-extrabold text-tertiary">4</span>
                      <span class="material-symbols-outlined text-[16px] text-tertiary">analytics</span>
                    </div>
                    <span class="font-semibold text-on-surface">Missing Production</span>
                  </a>

                  <a href="#" class="p-2.5 rounded-lg bg-secondary-fixed/40 hover:bg-secondary-fixed/70 transition-colors flex flex-col gap-1">
                    <div class="flex items-center justify-between">
                      <span class="font-mono text-base font-extrabold text-on-secondary-fixed">5</span>
                      <span class="material-symbols-outlined text-[16px] text-on-secondary-fixed">pending_actions</span>
                    </div>
                    <span class="font-semibold text-on-secondary-fixed">Pending Verification</span>
                  </a>
                </div>
              </div>

              <!-- 3. Cooperative Quick Actions -->
              <div class="bg-surface-container-lowest rounded-xl p-3 border border-outline-variant/15 flex flex-col gap-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Cooperative Quick Actions</div>
                <div class="flex flex-wrap gap-2 text-xs">
                  <el-button type="primary" size="small" class="coop-quick-action-primary" @click="openRegisterModal">Register Cooperative</el-button>
                  <a href="#" class="px-3 py-1.5 rounded-md bg-surface-container-low hover:bg-surface-container text-on-surface font-semibold transition-colors">View Profile</a>
                  <a href="#" class="px-3 py-1.5 rounded-md bg-surface-container-low hover:bg-surface-container text-on-surface font-semibold transition-colors">Edit Details</a>
                  <a href="#" class="px-3 py-1.5 rounded-md bg-surface-container-low hover:bg-surface-container text-on-surface font-semibold transition-colors">Manage Members</a>
                  <a href="#" class="px-3 py-1.5 rounded-md bg-surface-container-low hover:bg-surface-container text-on-surface font-semibold transition-colors">Review Documents</a>
                  <a href="#" class="px-3 py-1.5 rounded-md bg-surface-container-low hover:bg-surface-container text-on-surface font-semibold transition-colors">Production Records</a>
                  <a href="#" class="px-3 py-1.5 rounded-md bg-surface-container-low hover:bg-surface-container text-on-surface font-semibold transition-colors">Activity History</a>
                </div>
              </div>
            </div>
          </section>

        </div>

    <el-dialog
      v-model="addModalOpen"
      width="min(600px, calc(100vw - 24px))"
      align-center
      destroy-on-close
      :close-on-click-modal="false"
      class="coop-dialog"
    >
      <template #header>
        <div class="coop-dialog__heading">
          <div>
            <h2>Register Cooperative</h2>
            <p>Add a coffee cooperative to the Bean Origin network.</p>
          </div>
        </div>
      </template>
      <el-form id="cooperative-register-form" :model="form" label-position="top" class="coop-dialog__form" novalidate @submit.prevent="saveCooperative">
        <el-row :gutter="16">
          <el-col :span="24">
            <el-form-item label="Cooperative name" :error="form.errors.name">
              <el-input v-model="form.name" placeholder="Enter cooperative name" autocomplete="organization" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12">
            <el-form-item label="Registration number" :error="form.errors.registration_number">
              <el-input v-model="form.registration_number" placeholder="Enter registration number" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12">
            <el-form-item label="Contact person" :error="form.errors.contact_person">
              <el-input v-model="form.contact_person" placeholder="Enter contact person" autocomplete="name" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12">
            <el-form-item label="Telephone" :error="form.errors.telephone">
              <el-input v-model="form.telephone" placeholder="Enter telephone number" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12">
            <el-form-item label="Email" :error="form.errors.email">
              <el-input v-model="form.email" type="email" placeholder="name@example.com" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="District" :error="form.errors.district">
              <el-input v-model="form.district" placeholder="Enter district" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="Sub-county" :error="form.errors.sub_county">
              <el-input v-model="form.sub_county" placeholder="Enter sub-county" />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="Address" :error="form.errors.address">
              <el-input v-model="form.address" placeholder="Enter physical address" />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="Notes" :error="form.errors.notes">
              <el-input v-model="form.notes" type="textarea" :rows="3" placeholder="Optional cooperative notes" />
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
      <template #footer>
        <el-button type="primary" native-type="submit" form="cooperative-register-form" :loading="form.processing">Register Cooperative</el-button>
      </template>
    </el-dialog>

    <el-dialog
      v-model="uploadModalOpen"
      width="min(560px, calc(100vw - 24px))"
      align-center
      destroy-on-close
      :close-on-click-modal="false"
      class="coop-dialog"
    >
      <template #header>
        <div class="coop-dialog__heading">
          <div>
            <h2>Upload Cooperatives List</h2>
            <p>Choose a spreadsheet containing the cooperative records to import.</p>
          </div>
        </div>
      </template>
      <div class="coop-upload">
        <el-upload
          drag
          action="#"
          accept=".csv,.xlsx,.xls"
          :auto-upload="false"
          :limit="1"
          :show-file-list="false"
          :on-change="handleFileSelect"
        >
          <el-icon class="coop-upload__icon"><UploadFilled /></el-icon>
          <div class="el-upload__text">{{ selectedFileName || 'Drop your CSV or XLSX file here' }}</div>
          <div class="coop-upload__hint">Required columns: Name, District, Region, Contact, Members, Variety</div>
          <template #tip>
            <div class="el-upload__tip">CSV, XLSX or XLS files are supported.</div>
          </template>
        </el-upload>
      </div>
      <template #footer>
        <el-button type="primary" :disabled="!selectedFileName" @click="closeUploadModal">Import List</el-button>
      </template>
    </el-dialog>
  </div>
  </MainLayout>
</template>

<style>
.cooperative-page {
  width: 100%;
  min-width: 0;
  margin-top: -16px;
  color: var(--dp-on-surface);
  font-family: var(--dp-font-sans);
  --dp-primary: #000000;
  --dp-primary-container: #262626;
  /* Keep browser-native and Element Plus controls on the shared app palette. */
  --el-color-primary: #000000;
  --el-color-primary-rgb: 0, 0, 0;
  --el-color-primary-light-3: #404040;
  --el-color-primary-light-5: #737373;
  --el-color-primary-light-7: #a6a6a6;
  --el-color-primary-light-8: #bfbfbf;
  --el-color-primary-light-9: var(--dp-surface-container);
  --el-color-primary-dark-2: var(--dp-primary-container);
  --el-color-info: #000000;
  --el-color-info-rgb: 0, 0, 0;
  --el-color-info-light-3: #404040;
  --el-color-info-light-5: #737373;
  --el-color-info-light-7: #a6a6a6;
  --el-color-info-light-8: #bfbfbf;
  --el-color-info-light-9: var(--dp-surface-container);
  --el-color-info-dark-2: #000000;
  --color-on-primary-container: var(--dp-on-primary-container);
  --color-inverse-surface: var(--dp-on-surface);
  --color-secondary-container: var(--dp-secondary-container);
  --color-outline: var(--dp-outline);
  --color-outline-variant: var(--dp-outline-variant);
  --color-primary-fixed-dim: var(--dp-secondary);
  --color-primary: var(--dp-primary);
  --color-error-container: var(--dp-error-container);
  --color-on-tertiary-container: var(--dp-on-surface-variant);
  --color-secondary-fixed-dim: var(--dp-secondary);
  --color-on-tertiary-fixed: var(--dp-on-primary-fixed);
  --color-surface-container-high: var(--dp-surface-container-high);
  --color-secondary: var(--dp-on-surface-variant);
  --color-on-surface-variant: var(--dp-on-surface-variant);
  --color-on-tertiary: var(--dp-on-primary);
  --color-on-secondary-fixed-variant: var(--dp-on-secondary-container);
  --color-surface-dim: var(--dp-surface-container-highest);
  --color-surface-container: var(--dp-surface-container);
  --color-surface: var(--dp-surface);
  --color-inverse-on-surface: var(--dp-surface-container-low);
  --color-surface-container-low: var(--dp-surface-container-low);
  --color-on-secondary-fixed: var(--dp-on-secondary-container);
  --color-surface-tint: var(--dp-primary);
  --color-error: var(--dp-error);
  --color-on-secondary: var(--dp-on-primary);
  --color-tertiary: var(--dp-on-surface-variant);
  --color-surface-bright: var(--dp-surface);
  --color-surface-variant: var(--dp-surface-container-highest);
  --color-on-secondary-container: var(--dp-on-secondary-container);
  --color-on-error: var(--dp-on-primary);
  --color-surface-container-highest: var(--dp-surface-container-highest);
  --color-inverse-primary: var(--dp-secondary);
  --color-tertiary-container: var(--dp-on-surface-variant);
  --color-background: var(--dp-surface);
  --color-primary-container: var(--dp-primary-container);
  --color-tertiary-fixed-dim: var(--dp-surface-container-high);
  --color-on-surface: var(--dp-on-surface);
  --color-secondary-fixed: var(--dp-secondary-container);
  --color-on-primary-fixed-variant: var(--dp-on-primary-fixed);
  --color-surface-container-lowest: var(--dp-on-primary);
  --color-primary-fixed: var(--dp-primary-fixed);
  --color-on-primary-fixed: var(--dp-on-primary-fixed);
  --color-on-primary: var(--dp-on-primary);
  --color-on-error-container: var(--dp-on-error-container);
  --color-on-tertiary-fixed-variant: var(--dp-on-surface-variant);
  --color-on-background: var(--dp-on-surface);
  --color-tertiary-fixed: var(--dp-primary-fixed);
  font-family: var(--dp-font-sans);
}

.cooperative-page .el-button + .el-button { margin-left: 0; }
.cooperative-page .coop-toolbar-button.el-button {
  height: 32px;
  min-height: 32px;
  padding: 0 10px;
  border-radius: 6px;
  font-family: var(--dp-font-sans);
  font-size: 12px;
  font-weight: 600;
  gap: 6px;
}
.cooperative-page .coop-toolbar-button.el-button.is-plain {
  color: var(--dp-on-surface);
  border-color: var(--dp-outline-variant);
  background: var(--dp-surface-container-lowest);
}
.cooperative-page .coop-toolbar-button--primary.el-button--primary,
.cooperative-page .coop-quick-action-primary.el-button--primary {
  color: #ffffff;
  border-color: #000000;
  background: #000000;
}
.cooperative-page .coop-toolbar-button--primary.el-button--primary:hover,
.cooperative-page .coop-quick-action-primary.el-button--primary:hover {
  color: #ffffff;
  border-color: #262626;
  background: #262626;
}
.cooperative-page .coop-toolbar-icon-button.el-button {
  width: 32px;
  height: 32px;
  min-height: 32px;
  padding: 0;
  border-radius: 6px;
  color: var(--dp-on-surface);
  border-color: var(--dp-outline-variant);
  background: var(--dp-surface-container-lowest);
}
.cooperative-page .coop-tab.el-button {
  height: auto;
  min-height: 28px;
  padding: 6px 12px;
  border: 0;
  font-family: var(--dp-font-sans);
  font-size: 12px;
}
.cooperative-page .coop-view-mode-button.el-button,
.cooperative-page .coop-row-action.el-button,
.cooperative-page .coop-card-action.el-button,
.cooperative-page .coop-pagination-button.el-button {
  height: 30px;
  min-height: 30px;
  padding: 0 9px;
  border-radius: 6px;
  font-family: var(--dp-font-sans);
  font-size: 12px;
}
.cooperative-page .coop-quick-action-primary.el-button {
  height: 32px;
  min-height: 32px;
  padding: 0 12px;
  border-radius: 6px;
  font-family: var(--dp-font-sans);
  font-size: 12px;
}
.coop-action-dropdown.el-dropdown-menu {
  min-width: 208px;
  padding: 4px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  font-family: var(--dp-font-sans, Inter, sans-serif);
}
.coop-action-dropdown .el-dropdown-menu__item {
  height: 34px;
  padding: 0 9px;
  border-radius: 5px;
  color: #121516;
  font-size: 12px;
  line-height: 1;
}
.coop-action-dropdown .el-dropdown-menu__item:hover,
.coop-action-dropdown .el-dropdown-menu__item:focus {
  color: #000000;
  background: #f5f6f7;
}

@media (max-width: 1279.98px) {
  .cooperative-page { margin-top: -8px; }
}

.cooperative-page a {
  color: var(--dp-primary);
  text-decoration: none;
  transition: color 0.15s ease, background-color 0.15s ease;
}
.cooperative-page a:hover {
  color: var(--dp-primary-container);
  text-decoration: underline;
  text-underline-offset: 2px;
}
.cooperative-page a:focus-visible {
  outline: 2px solid var(--dp-primary);
  outline-offset: 2px;
  border-radius: 3px;
}

.cooperative-page :is(input, select, textarea, button) {
  accent-color: var(--dp-primary);
}

.cooperative-page :is(input, select, textarea):focus-visible {
  outline-color: var(--dp-primary);
}
.cooperative-page .coop-filter-input,
.cooperative-page .coop-filter-select { width: 100%; min-width: 0; }
.cooperative-page .coop-production-filters {
  display: grid;
  grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr) minmax(0, .95fr);
  width: min(100%, 360px);
  min-width: 0;
}
.cooperative-page .coop-directory-filters {
  display: grid;
  grid-template-columns: minmax(0, 1.15fr) minmax(0, .9fr) auto;
  align-items: center;
  gap: 6px;
  width: min(100%, 440px);
  min-width: 0;
}
.cooperative-page .coop-directory-toolbar > * { min-width: 0; }
.cooperative-page .coop-directory-filters > * { min-width: 0; }
.cooperative-page .coop-filter-input .el-input__wrapper,
.cooperative-page .coop-filter-select .el-select__wrapper {
  height: 36px !important;
  min-height: 36px !important;
  padding: 0 10px !important;
  background: var(--dp-surface-container-low);
  box-shadow: 0 0 0 1px #dbe1e6 inset !important;
  border-radius: 6px;
}
.cooperative-page .coop-filter-input .el-input__wrapper:hover,
.cooperative-page .coop-filter-select .el-select__wrapper:hover {
  box-shadow: 0 0 0 1px #cfd7de inset !important;
}
.cooperative-page .coop-filter-input .el-input__wrapper.is-focus,
.cooperative-page .coop-filter-select .el-select__wrapper.is-focused {
  box-shadow: 0 0 0 1px #dbe1e6 inset !important;
}
.cooperative-page .coop-filter-input .el-input__inner,
.cooperative-page .coop-filter-select .el-select__placeholder,
.cooperative-page .coop-filter-select .el-select__selected-item {
  color: var(--dp-on-surface);
  font-size: 12px !important;
}

.cooperative-page .font-headline,
.cooperative-page .font-display,
.cooperative-page .font-body,
.cooperative-page .font-label {
  font-family: var(--dp-font-sans);
}

.cooperative-page .material-symbols-outlined {
  display: inline-block;
  width: 1em;
  height: 1em;
  line-height: 1 !important;
  box-sizing: content-box;
  overflow: hidden;
  white-space: nowrap;
  direction: ltr;
  vertical-align: middle;
}

.cooperative-page .production-capacity-card {
  background-color: #000000 !important;
}

/* Custom color utility mappings */
.cooperative-page .bg-surface { background-color: var(--dp-surface); }
.cooperative-page .bg-surface-container-lowest { background-color: var(--dp-surface-container-lowest); }
.cooperative-page .bg-surface-container-lowest\/90 { background-color: rgb(255 255 255 / 0.9); }
.cooperative-page .bg-surface-container-low { background-color: var(--dp-surface-container-low); }
.cooperative-page .bg-surface-container-low\/70 { background-color: rgb(245 246 247 / 0.7); }
.cooperative-page .bg-surface-container-low\/60 { background-color: rgb(245 246 247 / 0.6); }
.cooperative-page .bg-surface-container-low\/50 { background-color: rgb(245 246 247 / 0.5); }
.cooperative-page .bg-surface-container-low\/40 { background-color: rgb(245 246 247 / 0.4); }
.cooperative-page .bg-surface-container { background-color: var(--dp-surface-container); }
.cooperative-page .bg-surface-container-high { background-color: var(--dp-surface-container-high); }
.cooperative-page .bg-surface-tint { background-color: var(--dp-primary); }
.cooperative-page .bg-primary { background-color: var(--dp-primary); }
.cooperative-page .coop-tab[aria-selected="true"] {
  background-color: #000000 !important;
  color: #ffffff !important;
}
.cooperative-page .coop-pagination-active {
  background-color: #000000 !important;
  color: #ffffff !important;
}
.cooperative-page .bg-primary\/10 { background-color: rgb(0 0 0 / 0.1); }
.cooperative-page .bg-primary\/35 { background-color: rgb(0 0 0 / 0.35); }
.cooperative-page .bg-primary\/45 { background-color: rgb(0 0 0 / 0.45); }
.cooperative-page .bg-primary\/60 { background-color: rgb(0 0 0 / 0.6); }
.cooperative-page .bg-primary\/70 { background-color: rgb(0 0 0 / 0.7); }
.cooperative-page .bg-primary\/85 { background-color: rgb(0 0 0 / 0.85); }
.cooperative-page .bg-primary-container { background-color: var(--dp-primary-container); }
.cooperative-page .bg-primary-fixed { background-color: var(--dp-primary-fixed); }
.cooperative-page .bg-primary-fixed\/35 { background-color: rgb(241 242 243 / 0.35); }
.cooperative-page .bg-primary-fixed\/40 { background-color: rgb(241 242 243 / 0.4); }
.cooperative-page .bg-primary-fixed\/50 { background-color: rgb(241 242 243 / 0.5); }
.cooperative-page .bg-primary-fixed-dim { background-color: var(--dp-secondary); }
.cooperative-page .bg-secondary { background-color: var(--dp-secondary); }
.cooperative-page .bg-secondary-fixed { background-color: var(--dp-secondary-container); }
.cooperative-page .bg-secondary-fixed\/40 { background-color: rgb(229 250 231 / 0.4); }
.cooperative-page .bg-secondary-fixed\/70 { background-color: rgb(229 250 231 / 0.7); }
.cooperative-page .bg-tertiary-fixed { background-color: var(--dp-primary-fixed); }
.cooperative-page .bg-outline-variant\/30 { background-color: rgb(229 231 235 / 0.3); }
.cooperative-page .bg-inverse-surface\/50 { background-color: rgb(18 21 22 / 0.5); }

.cooperative-page .hover\:bg-surface-container-lowest:hover { background-color: var(--dp-on-primary); }
.cooperative-page .hover\:bg-surface-container-low:hover { background-color: var(--dp-surface-container-low); }
.cooperative-page .hover\:bg-surface-container-low\/50:hover { background-color: rgb(245 246 247 / 0.5); }
.cooperative-page .hover\:bg-surface-container:hover { background-color: var(--dp-surface-container); }
.cooperative-page .hover\:bg-surface-container-high:hover { background-color: var(--dp-surface-container-high); }
.cooperative-page .hover\:bg-primary:hover { background-color: var(--dp-primary); }
.cooperative-page .hover\:bg-secondary-fixed\/70:hover { background-color: rgb(229 250 231 / 0.7); }
.cooperative-page .focus\:bg-surface-container-high:focus { background-color: var(--dp-surface-container-high); }

.cooperative-page .text-on-surface { color: var(--dp-on-surface); }
.cooperative-page .text-on-surface-variant { color: var(--dp-on-surface-variant); }
.cooperative-page .text-primary { color: #000000 !important; }
.cooperative-page .text-primary\/15 { color: rgb(0 0 0 / 0.15); }
.cooperative-page .text-primary-container { color: var(--dp-primary-container); }
.cooperative-page .text-on-primary { color: var(--dp-on-primary); }
.cooperative-page .text-on-primary-container { color: var(--dp-on-primary-container); }
.cooperative-page .text-on-primary-fixed { color: var(--dp-on-primary-fixed); }
.cooperative-page .text-secondary { color: var(--dp-on-secondary-container); }
.cooperative-page .text-on-secondary-fixed { color: var(--dp-on-secondary-container); }
.cooperative-page .text-tertiary { color: var(--dp-on-surface-variant); }
.cooperative-page .text-on-tertiary-fixed { color: var(--dp-on-primary-fixed); }
.cooperative-page .text-error { color: var(--dp-error); }
.cooperative-page .text-white\/15 { color: rgb(255 255 255 / 0.15); }
.cooperative-page .text-outline { color: var(--dp-outline); }
.cooperative-page .text-outline-variant { color: var(--dp-outline-variant); }
.cooperative-page .text-secondary-fixed { color: var(--dp-secondary-container); }
.cooperative-page .text-surface-container-high { color: var(--dp-surface-container-high); }

.cooperative-page .hover\:text-on-surface:hover { color: var(--dp-on-surface); }
.cooperative-page .hover\:text-primary:hover { color: var(--dp-primary); }
.cooperative-page .placeholder\:text-on-surface-variant::placeholder { color: var(--dp-on-surface-variant); }

.cooperative-page .border-primary { border-color: var(--dp-primary); }
.cooperative-page .border-primary\/20 { border-color: rgb(0 0 0 / 0.2); }
.cooperative-page .hover\:border-primary\/50:hover { border-color: rgb(0 0 0 / 0.5); }
.cooperative-page .border-outline-variant { border-color: var(--dp-outline-variant); }
.cooperative-page .border-outline-variant\/15 { border-color: rgb(229 231 235 / 0.15); }
.cooperative-page .border-outline-variant\/20 { border-color: rgb(229 231 235 / 0.2); }
.cooperative-page .border-outline-variant\/25 { border-color: rgb(229 231 235 / 0.25); }
.cooperative-page .border-outline-variant\/30 { border-color: rgb(229 231 235 / 0.3); }
.cooperative-page .divide-outline-variant\/20 > :not([hidden]) ~ :not([hidden]) { border-color: rgb(229 231 235 / 0.2); }
.cooperative-page .focus-visible\:ring-primary:focus-visible { --tw-ring-color: var(--dp-primary); }
.cooperative-page .focus\:ring-primary:focus { --tw-ring-color: var(--dp-primary); }

/* Border radius tokens */
.cooperative-page .rounded { border-radius: 0.125rem; }
.cooperative-page .rounded-md { border-radius: 0.375rem; }
.cooperative-page .rounded-lg,
.cooperative-page .rounded-xl { border-radius: var(--dp-card-radius); }
.cooperative-page .rounded-full { border-radius: 0.75rem; }

/* Element Plus dialogs use the same compact, restrained treatment as the
   other application forms. Dialog content is teleported outside the page. */
.coop-dialog.el-dialog {
  --el-color-primary: #000000;
  --el-color-primary-rgb: 0, 0, 0;
  --el-color-primary-light-3: #404040;
  --el-color-primary-light-5: #737373;
  --el-color-primary-light-7: #a6a6a6;
  --el-color-primary-light-8: #bfbfbf;
  --el-color-primary-light-9: #f1f2f3;
  --el-color-primary-dark-2: #262626;
  --el-color-info: #000000;
  --el-color-info-rgb: 0, 0, 0;
  --el-color-info-light-3: #404040;
  --el-color-info-light-5: #737373;
  --el-color-info-light-7: #a6a6a6;
  --el-color-info-light-8: #bfbfbf;
  --el-color-info-light-9: #f1f2f3;
  --el-color-info-dark-2: #000000;
  --el-dialog-padding-primary: 0px;
  border-radius: 8px;
  overflow: hidden;
}
.coop-dialog .el-dialog__header {
  margin: 0;
  padding: 20px 24px 16px;
  border-bottom: 1px solid var(--dp-outline-variant, #e5e7eb);
}
.coop-dialog .el-dialog__body { padding: 18px 24px 4px; }
.coop-dialog .el-dialog__footer {
  display: flex;
  justify-content: flex-end;
  padding: 14px 24px 20px;
  border-top: 1px solid var(--dp-outline-variant, #e5e7eb);
}
.coop-dialog__heading h2 {
  margin: 0;
  color: var(--dp-on-surface, #121516);
  font: 700 16px/1.4 var(--dp-font-sans, Inter, sans-serif);
}
.coop-dialog__heading p {
  margin: 3px 0 0;
  color: var(--dp-on-surface-variant, #4b5457);
  font: 400 13px/1.5 var(--dp-font-sans, Inter, sans-serif);
}
.coop-dialog .el-form-item { margin-bottom: 20px; }
.coop-dialog .el-form-item__error {
  padding-top: 6px;
  line-height: 1.4;
}
.coop-dialog .el-form-item__label {
  color: var(--dp-on-surface, #121516);
  margin-top: 8px;
  padding-bottom: 5px;
  font-weight: 600;
}
.coop-dialog .el-input__wrapper,
.coop-dialog .el-select__wrapper {
  min-height: 38px;
  border-radius: 6px;
  box-shadow: 0 0 0 1px var(--dp-outline-variant, #e5e7eb) inset;
}
.coop-dialog .el-input__wrapper:hover,
.coop-dialog .el-select__wrapper:hover {
  box-shadow: 0 0 0 1px var(--dp-outline, #6f7677) inset;
}
.coop-dialog .el-input__wrapper.is-focus,
.coop-dialog .el-select__wrapper.is-focused {
  box-shadow: 0 0 0 1.5px var(--dp-primary, #000) inset;
}
.coop-upload .el-upload { width: 100%; }
.coop-upload .el-upload-dragger {
  width: 100%;
  padding: 28px 16px;
  border-color: var(--dp-outline-variant, #e5e7eb);
  border-radius: 6px;
  background: var(--dp-surface-container-low, #f5f6f7);
}
.coop-upload .el-upload-dragger:hover { border-color: var(--dp-primary, #000); }
.coop-upload__icon { color: var(--dp-primary, #000); font-size: 28px; }
.coop-upload__hint,
.coop-upload .el-upload__tip {
  color: var(--dp-on-surface-variant, #4b5457);
  font: 400 12px/1.5 var(--dp-font-sans, Inter, sans-serif);
}

@media (max-width: 640px) {
  .cooperative-page .coop-production-filters {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    width: 100%;
  }
  .cooperative-page .coop-directory-filters {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    width: 100%;
  }
  .coop-dialog .el-dialog__header { padding: 18px 18px 14px; }
  .coop-dialog .el-dialog__body { padding: 16px 18px 2px; }
  .coop-dialog .el-dialog__footer { padding: 12px 18px 18px; }
}

@media (max-width: 380px) {
  .cooperative-page .coop-production-filters,
  .cooperative-page .coop-directory-filters {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
