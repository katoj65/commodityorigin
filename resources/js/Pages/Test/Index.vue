<script setup>
import { computed, reactive, ref } from 'vue';
import { Head } from '@inertiajs/vue3';

const activeStatusFilter = ref('all');
const memberSearch = ref('');
const regionFilter = ref('all');
const isAddModalOpen = ref(false);

const membersData = ref([
  { id: 'MEM-0412', name: 'Grace Biira', phone: '+256 772 318 904', region: 'Kyarumba', farms: 3, variety: 'SL14 / SL28', delivery: '1,420 kg', status: 'Active' },
  { id: 'MEM-0411', name: 'Samuel Muhindo', phone: '+256 782 119 440', region: 'Bugoye', farms: 2, variety: 'SL28', delivery: '980 kg', status: 'Active' },
  { id: 'MEM-0410', name: 'Beatrice Mbambu', phone: '+256 751 884 210', region: 'Kitswamba', farms: 4, variety: 'Nyasaland', delivery: '1,850 kg', status: 'Active' },
  { id: 'MEM-0409', name: 'Josephat Bwambale', phone: '+256 774 602 115', region: 'Mahango', farms: 1, variety: 'SL14', delivery: '410 kg', status: 'Pending KYC' },
  { id: 'MEM-0408', name: 'Esther Masika', phone: '+256 701 945 332', region: 'Kyarumba', farms: 2, variety: 'SL14 / SL28', delivery: '1,120 kg', status: 'Active' },
  { id: 'MEM-0407', name: 'Daniel Thembo', phone: '+256 789 220 718', region: 'Bugoye', farms: 1, variety: 'Bugisu Local', delivery: '340 kg', status: 'Pending KYC' },
]);

const newMember = reactive({
  name: '',
  phone: '',
  region: 'Kyarumba',
  farms: 2,
  variety: 'SL14 / SL28',
});

const totalMembers = computed(() => 406 + membersData.value.length);
const pendingKycCount = computed(() => 26 + membersData.value.filter((m) => m.status === 'Pending KYC').length);
const activeMembersCount = computed(() => totalMembers.value - pendingKycCount.value);

const filteredMembers = computed(() => {
  const search = memberSearch.value.trim().toLowerCase();
  const region = regionFilter.value;

  return membersData.value.filter((m) => {
    const matchesStatus = activeStatusFilter.value === 'all' || m.status === activeStatusFilter.value;
    const matchesRegion = region === 'all' || m.region === region;
    const matchesSearch = !search || m.name.toLowerCase().includes(search) || m.id.toLowerCase().includes(search);
    return matchesStatus && matchesRegion && matchesSearch;
  });
});

function openModal() {
  isAddModalOpen.value = true;
}

function closeModal() {
  isAddModalOpen.value = false;
}

function handleAddMember() {
  const name = newMember.name.trim();
  const phone = newMember.phone.trim();
  if (!name || !phone) return;

  const nextNum = 407 + membersData.value.length;
  membersData.value.unshift({
    id: `MEM-0${nextNum}`,
    name,
    phone,
    region: newMember.region,
    farms: Number(newMember.farms) || 1,
    variety: newMember.variety,
    delivery: '0 kg',
    status: 'Pending KYC',
  });

  newMember.name = '';
  newMember.phone = '';
  newMember.region = 'Kyarumba';
  newMember.farms = 2;
  newMember.variety = 'SL14 / SL28';

  closeModal();
}
</script>

<template>
  <Head>
    <title>Cooperative Profile - Rwenzori Highland Cooperative | Bean Origin</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
  </Head>

  <div class="bo-profile-shell bg-surface text-on-surface antialiased selection:bg-primary-fixed selection:text-on-primary-fixed min-h-screen">
    <!-- Left Navigation Sidebar -->
    <aside
      class="fixed left-0 top-0 h-[1024px] w-64 bg-surface-container-low border-r border-outline-variant/40 flex flex-col justify-between py-6 z-40"
      data-stitch-vh="h-[1024px]===h-screen"
    >
      <div>
        <!-- Brand -->
        <div class="px-6 mb-7 flex items-center gap-3">
          <div class="w-8 h-8 rounded bg-primary flex items-center justify-center text-on-primary">
            <span class="material-symbols-outlined text-[20px]">eco</span>
          </div>
          <div>
            <span class="block text-base font-extrabold tracking-tight text-primary leading-none">Bean Origin</span>
            <span class="block text-[10px] font-semibold uppercase tracking-widest text-on-surface-variant mt-1">Coffee Pulse OS</span>
          </div>
        </div>

        <!-- Nav Links -->
        <nav class="px-3 space-y-1 text-sm">
          <a href="#" class="flex items-center gap-3 px-3 py-2 rounded font-medium text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors">
            <span class="material-symbols-outlined text-[19px]">dashboard</span>
            <span>Command Center</span>
          </a>
          <a href="#" class="flex items-center gap-3 px-3 py-2 rounded font-medium text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors">
            <span class="material-symbols-outlined text-[19px]">candlestick_chart</span>
            <span>Coffee Market</span>
          </a>
          <a href="#" class="flex items-center gap-3 px-3 py-2 rounded font-semibold bg-primary/10 text-primary border-l-2 border-primary">
            <span class="material-symbols-outlined text-[19px] icon-filled">groups</span>
            <span>Cooperatives</span>
          </a>
          <a href="#" class="flex items-center gap-3 px-3 py-2 rounded font-medium text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors">
            <span class="material-symbols-outlined text-[19px]">inventory_2</span>
            <span>Inventory &amp; Lots</span>
          </a>
          <a href="#" class="flex items-center gap-3 px-3 py-2 rounded font-medium text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors">
            <span class="material-symbols-outlined text-[19px]">verified_user</span>
            <span>EUDR Traceability</span>
          </a>
          <a href="#" class="flex items-center gap-3 px-3 py-2 rounded font-medium text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors">
            <span class="material-symbols-outlined text-[19px]">payments</span>
            <span>Pricing &amp; Trade</span>
          </a>
        </nav>
      </div>

      <!-- Bottom Status -->
      <div class="px-4">
        <div class="p-3 rounded bg-surface-container-lowest border border-outline-variant/50">
          <div class="flex items-center justify-between mb-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Origin Sync</span>
            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-primary">
              <span class="w-1.5 h-1.5 rounded-full bg-primary"></span> Live
            </span>
          </div>
          <p class="text-[11px] text-on-surface-variant leading-snug">Kasese Hub synced 2m ago · 356 farm polygons verified</p>
        </div>
      </div>
    </aside>

    <!-- Top Utility Bar -->
    <header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/95 backdrop-blur border-b border-outline-variant/40 px-8 flex items-center justify-between z-30">
      <div class="flex items-center gap-6">
        <!-- Search -->
        <div class="relative w-64">
          <span class="material-symbols-outlined text-[18px] text-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2">search</span>
          <input
            type="text"
            placeholder="Search co-ops, lots, farmers..."
            class="w-full pl-9 pr-3 py-1.5 text-xs bg-surface-container-low border border-outline-variant/50 rounded text-on-surface placeholder:text-on-surface-variant/70 outline-none focus-visible:ring-2 focus-visible:ring-primary"
          />
        </div>

        <!-- Market Ticker -->
        <div class="hidden xl:flex items-center gap-4 text-xs border-l border-outline-variant/40 pl-5">
          <div class="flex items-center gap-1.5 tabular-nums">
            <span class="font-bold text-on-surface-variant">KC ARABICA</span>
            <span class="font-bold text-on-surface">284.50¢</span>
            <span class="text-primary font-semibold">+1.8%</span>
          </div>
          <div class="flex items-center gap-1.5 tabular-nums">
            <span class="font-bold text-on-surface-variant">RC ROBUSTA</span>
            <span class="font-bold text-on-surface">$4,620</span>
            <span class="text-secondary font-semibold">-0.4%</span>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-3">
        <button
          type="button"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded text-xs font-semibold bg-surface-container-low text-on-surface hover:bg-surface-container border border-outline-variant/40 transition-colors"
        >
          <span class="material-symbols-outlined text-[16px] text-primary">auto_awesome</span>
          <span>Copilot</span>
        </button>
        <button
          type="button"
          aria-label="Notifications"
          class="relative p-1.5 rounded text-on-surface-variant hover:bg-surface-container-low transition-colors"
        >
          <span class="material-symbols-outlined text-[20px]">notifications</span>
          <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-secondary"></span>
        </button>
        <div class="flex items-center gap-2.5 pl-3 border-l border-outline-variant/40">
          <div class="w-8 h-8 rounded-full bg-primary-fixed text-on-primary-fixed flex items-center justify-center text-xs font-bold">KM</div>
          <div class="hidden sm:block text-left">
            <p class="text-xs font-bold text-on-surface leading-none">Kato Moses</p>
            <p class="text-[10px] text-on-surface-variant mt-0.5">Origin Operations</p>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Workspace -->
    <main class="pl-64 pt-16 min-h-[1024px]" data-stitch-vh="min-h-[1024px]===min-h-screen">
      <div class="px-8 py-6 max-w-[1440px] mx-auto space-y-5">

        <!-- Breadcrumb -->
        <div class="flex items-center gap-2 text-xs text-on-surface-variant">
          <a href="#" class="hover:text-primary font-medium">Cooperatives</a>
          <span class="material-symbols-outlined text-[14px]">chevron_right</span>
          <span class="text-on-surface font-semibold">Rwenzori Highland Cooperative</span>
        </div>

        <!-- Cooperative Identity Header -->
        <section class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-5 flex flex-wrap items-center justify-between gap-4">
          <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-lg bg-primary/10 border border-primary/20 flex items-center justify-center text-primary shrink-0">
              <span class="material-symbols-outlined text-[26px]">agriculture</span>
            </div>
            <div>
              <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-extrabold tracking-tight text-on-surface">Rwenzori Highland Cooperative</h1>
                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-primary-fixed text-on-primary-fixed">Active</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold bg-primary/10 text-primary">
                  <span class="material-symbols-outlined text-[13px]">verified</span> EUDR Verified
                </span>
              </div>
              <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-on-surface-variant">
                <span class="font-semibold text-on-surface tabular-nums">COOP-UG-0084</span>
                <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">location_on</span> Kasese District, Western Uganda</span>
                <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">terrain</span> 1,650 – 2,100m ASL</span>
                <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">calendar_today</span> Est. 2014</span>
              </div>
            </div>
          </div>

          <div class="flex items-center gap-2.5">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded text-xs font-semibold border border-outline-variant/70 bg-surface-container-lowest text-on-surface hover:bg-surface-container-low transition-colors"
            >
              <span class="material-symbols-outlined text-[16px]">edit</span>
              <span>Edit Profile</span>
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded text-xs font-semibold border border-outline-variant/70 bg-surface-container-lowest text-on-surface hover:bg-surface-container-low transition-colors"
            >
              <span class="material-symbols-outlined text-[16px]">download</span>
              <span>Export Dossier</span>
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded text-xs font-bold bg-primary text-on-primary hover:bg-primary-container transition-colors"
              @click="openModal"
            >
              <span class="material-symbols-outlined text-[16px]">person_add</span>
              <span>Add Member</span>
            </button>
          </div>
        </section>

        <!-- 4 KPI Cards -->
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-semibold text-on-surface-variant">Total Members</span>
              <span class="material-symbols-outlined text-[18px] text-primary">groups</span>
            </div>
            <p class="text-2xl font-extrabold text-on-surface tabular-nums">{{ totalMembers }}</p>
            <p class="text-[11px] text-primary font-semibold mt-1">+18 this harvest season</p>
          </div>

          <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-semibold text-on-surface-variant">Registered Farms</span>
              <span class="material-symbols-outlined text-[18px] text-primary">map</span>
            </div>
            <p class="text-2xl font-extrabold text-on-surface tabular-nums">356</p>
            <p class="text-[11px] text-on-surface-variant mt-1">86.4% GPS polygon mapped</p>
          </div>

          <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-semibold text-on-surface-variant">Season Output</span>
              <span class="material-symbols-outlined text-[18px] text-secondary">scale</span>
            </div>
            <p class="text-2xl font-extrabold text-on-surface tabular-nums">118.4 <span class="text-sm font-bold text-on-surface-variant">MT</span></p>
            <p class="text-[11px] text-primary font-semibold mt-1">94% Grade AA / AB</p>
          </div>

          <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-semibold text-on-surface-variant">Available Coffee</span>
              <span class="material-symbols-outlined text-[18px] text-secondary">inventory_2</span>
            </div>
            <p class="text-2xl font-extrabold text-on-surface tabular-nums">42.5 <span class="text-sm font-bold text-on-surface-variant">MT</span></p>
            <p class="text-[11px] text-on-surface-variant mt-1">6 export-ready lots</p>
          </div>
        </section>

        <!-- Cooperative Components Strip (3 Visible Panels) -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <!-- 1. Governance & Leadership -->
          <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between pb-3 border-b border-outline-variant/40">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-[18px] text-primary">account_balance</span>
                  <h2 class="text-sm font-bold text-on-surface">Governance &amp; Leadership</h2>
                </div>
                <span class="text-[11px] font-semibold text-on-surface-variant">Board</span>
              </div>
              <dl class="mt-3 space-y-2.5 text-xs">
                <div class="flex items-center justify-between">
                  <dt class="text-on-surface-variant">Chairperson</dt>
                  <dd class="font-bold text-on-surface">Grace Biira</dd>
                </div>
                <div class="flex items-center justify-between">
                  <dt class="text-on-surface-variant">General Secretary</dt>
                  <dd class="font-semibold text-on-surface">Samuel Muhindo</dd>
                </div>
                <div class="flex items-center justify-between">
                  <dt class="text-on-surface-variant">Quality &amp; Cupping Lead</dt>
                  <dd class="font-semibold text-on-surface">Peter Baluku</dd>
                </div>
                <div class="flex items-center justify-between">
                  <dt class="text-on-surface-variant">UCDA License</dt>
                  <dd class="font-semibold text-on-surface tabular-nums">UCDA-EXP-4491</dd>
                </div>
                <div class="flex items-center justify-between">
                  <dt class="text-on-surface-variant">Washing Stations</dt>
                  <dd class="font-semibold text-on-surface">3 Active (Kyarumba, Bugoye, Kitswamba)</dd>
                </div>
              </dl>
            </div>
            <div class="mt-4 pt-3 border-t border-outline-variant/40 flex items-center justify-between text-[11px]">
              <span class="text-on-surface-variant">Next AGM: 18 Jan 2027</span>
              <a href="#" class="font-bold text-primary hover:underline">View Bylaws</a>
            </div>
          </div>

          <!-- 2. Compliance & Certifications -->
          <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between pb-3 border-b border-outline-variant/40">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-[18px] text-primary">verified_user</span>
                  <h2 class="text-sm font-bold text-on-surface">Compliance &amp; Certifications</h2>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-primary/10 text-primary">Audit Ready</span>
              </div>
              <ul class="mt-3 space-y-2.5 text-xs">
                <li class="flex items-center justify-between">
                  <div>
                    <p class="font-bold text-on-surface">EUDR Geo-Polygons</p>
                    <p class="text-[11px] text-on-surface-variant">356 / 356 active farms cleared</p>
                  </div>
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-primary-fixed text-on-primary-fixed">100%</span>
                </li>
                <li class="flex items-center justify-between">
                  <div>
                    <p class="font-bold text-on-surface">Fairtrade Certified</p>
                    <p class="text-[11px] text-on-surface-variant">FLO ID 38291 · Valid thru Nov 2027</p>
                  </div>
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-primary/10 text-primary">Active</span>
                </li>
                <li class="flex items-center justify-between">
                  <div>
                    <p class="font-bold text-on-surface">Deforestation Screen</p>
                    <p class="text-[11px] text-on-surface-variant">Sentinel-2 baseline 2020–2026</p>
                  </div>
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-primary/10 text-primary">Zero Risk</span>
                </li>
              </ul>
            </div>
            <div class="mt-4 pt-3 border-t border-outline-variant/40 flex items-center justify-between text-[11px]">
              <span class="text-on-surface-variant">Last Audit: 04 Dec 2026</span>
              <a href="#" class="font-bold text-primary hover:underline">Download Certs</a>
            </div>
          </div>

          <!-- 3. Inventory & Recent Lots -->
          <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between pb-3 border-b border-outline-variant/40">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-[18px] text-secondary">warehouse</span>
                  <h2 class="text-sm font-bold text-on-surface">Inventory &amp; Recent Lots</h2>
                </div>
                <span class="text-[11px] font-semibold text-on-surface-variant tabular-nums">42.5 MT</span>
              </div>
              <div class="mt-3 space-y-2.5 text-xs">
                <div class="p-2.5 rounded bg-surface-container-low flex items-center justify-between">
                  <div>
                    <p class="font-bold text-on-surface tabular-nums">LOT-RWZ-2611 <span class="font-normal text-on-surface-variant">· Washed AA</span></p>
                    <p class="text-[11px] text-on-surface-variant">Score 86.5 · Kyarumba Station</p>
                  </div>
                  <div class="text-right">
                    <p class="font-bold text-on-surface tabular-nums">18.0 MT</p>
                    <span class="text-[10px] font-bold text-primary">Available</span>
                  </div>
                </div>
                <div class="p-2.5 rounded bg-surface-container-low flex items-center justify-between">
                  <div>
                    <p class="font-bold text-on-surface tabular-nums">LOT-RWZ-2609 <span class="font-normal text-on-surface-variant">· Natural SL28</span></p>
                    <p class="text-[11px] text-on-surface-variant">Score 87.2 · Bugoye Station</p>
                  </div>
                  <div class="text-right">
                    <p class="font-bold text-on-surface tabular-nums">12.5 MT</p>
                    <span class="text-[10px] font-bold text-secondary">Reserved</span>
                  </div>
                </div>
                <div class="p-2.5 rounded bg-surface-container-low flex items-center justify-between">
                  <div>
                    <p class="font-bold text-on-surface tabular-nums">LOT-RWZ-2604 <span class="font-normal text-on-surface-variant">· Washed AB</span></p>
                    <p class="text-[11px] text-on-surface-variant">Score 84.8 · Kitswamba Station</p>
                  </div>
                  <div class="text-right">
                    <p class="font-bold text-on-surface tabular-nums">12.0 MT</p>
                    <span class="text-[10px] font-bold text-primary">Available</span>
                  </div>
                </div>
              </div>
            </div>
            <div class="mt-4 pt-3 border-t border-outline-variant/40 flex items-center justify-between text-[11px]">
              <span class="text-on-surface-variant">Moisture avg: 10.8%</span>
              <a href="#" class="font-bold text-primary hover:underline">Open Inventory</a>
            </div>
          </div>
        </section>

        <!-- Cooperative Members Table Section -->
        <section class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg overflow-hidden">
          <!-- Table Header & Controls -->
          <div class="p-4 border-b border-outline-variant/40 flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 class="text-base font-extrabold text-on-surface">Cooperative Members</h2>
              <p class="text-xs text-on-surface-variant">Manage registered farmer profiles, farm counts, seasonal deliveries, and KYC verification.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <!-- Status Filter Tabs -->
              <div class="inline-flex rounded bg-surface-container-low p-0.5 border border-outline-variant/40 text-xs" role="tablist">
                <button
                  type="button"
                  :class="activeStatusFilter === 'all'
                    ? 'px-2.5 py-1 rounded font-bold bg-surface-container-lowest text-primary shadow-sm'
                    : 'px-2.5 py-1 rounded font-semibold text-on-surface-variant hover:text-on-surface'"
                  @click="activeStatusFilter = 'all'"
                >All ({{ totalMembers }})</button>
                <button
                  type="button"
                  :class="activeStatusFilter === 'Active'
                    ? 'px-2.5 py-1 rounded font-bold bg-surface-container-lowest text-primary shadow-sm'
                    : 'px-2.5 py-1 rounded font-semibold text-on-surface-variant hover:text-on-surface'"
                  @click="activeStatusFilter = 'Active'"
                >Active ({{ activeMembersCount }})</button>
                <button
                  type="button"
                  :class="activeStatusFilter === 'Pending KYC'
                    ? 'px-2.5 py-1 rounded font-bold bg-surface-container-lowest text-primary shadow-sm'
                    : 'px-2.5 py-1 rounded font-semibold text-on-surface-variant hover:text-on-surface'"
                  @click="activeStatusFilter = 'Pending KYC'"
                >Pending KYC ({{ pendingKycCount }})</button>
              </div>

              <!-- Search Input -->
              <div class="relative">
                <span class="material-symbols-outlined text-[16px] text-on-surface-variant absolute left-2.5 top-1/2 -translate-y-1/2">search</span>
                <input
                  v-model="memberSearch"
                  type="text"
                  placeholder="Search name or ID..."
                  class="w-44 pl-8 pr-2.5 py-1.5 text-xs bg-surface-container-low border border-outline-variant/50 rounded text-on-surface placeholder:text-on-surface-variant/70 outline-none focus-visible:ring-2 focus-visible:ring-primary"
                />
              </div>

              <!-- Sub-County Select -->
              <select
                v-model="regionFilter"
                class="px-2.5 py-1.5 text-xs bg-surface-container-low border border-outline-variant/50 rounded text-on-surface outline-none focus-visible:ring-2 focus-visible:ring-primary"
              >
                <option value="all">All Sub-Counties</option>
                <option value="Kyarumba">Kyarumba</option>
                <option value="Bugoye">Bugoye</option>
                <option value="Kitswamba">Kitswamba</option>
                <option value="Mahango">Mahango</option>
              </select>
            </div>
          </div>

          <!-- Data Table -->
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-surface-container-low text-on-surface-variant border-b border-outline-variant/40 text-[11px] uppercase tracking-wider font-bold">
                  <th class="py-2.5 pl-4 pr-2.5 whitespace-nowrap">Member ID</th>
                  <th class="py-2.5 px-2.5 whitespace-nowrap">Farmer Name &amp; Contact</th>
                  <th class="py-2.5 px-2.5 whitespace-nowrap">Sub-County</th>
                  <th class="py-2.5 px-2.5 text-right whitespace-nowrap">Farms</th>
                  <th class="py-2.5 px-2.5 whitespace-nowrap">Coffee Variety</th>
                  <th class="py-2.5 px-2.5 text-right whitespace-nowrap">Season Delivery</th>
                  <th class="py-2.5 px-2.5 whitespace-nowrap">Status</th>
                  <th class="py-2.5 pl-2.5 pr-4 text-right whitespace-nowrap">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant/30">
                <tr
                  v-for="member in filteredMembers"
                  :key="member.id"
                  class="hover:bg-surface-container-low/60 transition-colors"
                >
                  <td class="py-2.5 pl-4 pr-2.5 font-bold text-on-surface tabular-nums whitespace-nowrap">{{ member.id }}</td>
                  <td class="py-2.5 px-2.5 whitespace-nowrap">
                    <p class="font-bold text-on-surface">{{ member.name }}</p>
                    <p class="text-[11px] text-on-surface-variant tabular-nums">{{ member.phone }}</p>
                  </td>
                  <td class="py-2.5 px-2.5 text-on-surface whitespace-nowrap">{{ member.region }}</td>
                  <td class="py-2.5 px-2.5 text-right font-semibold text-on-surface tabular-nums whitespace-nowrap">{{ member.farms }}</td>
                  <td class="py-2.5 px-2.5 text-on-surface-variant whitespace-nowrap">{{ member.variety }}</td>
                  <td class="py-2.5 px-2.5 text-right font-bold text-on-surface tabular-nums whitespace-nowrap">{{ member.delivery }}</td>
                  <td class="py-2.5 px-2.5 whitespace-nowrap">
                    <span
                      v-if="member.status === 'Active'"
                      class="px-2 py-0.5 rounded text-[10px] font-bold bg-primary-fixed text-on-primary-fixed whitespace-nowrap"
                    >Active</span>
                    <span
                      v-else
                      class="px-2 py-0.5 rounded text-[10px] font-bold bg-secondary-fixed text-on-secondary-fixed whitespace-nowrap"
                    >Pending KYC</span>
                  </td>
                  <td class="py-2.5 pl-2.5 pr-4 text-right whitespace-nowrap">
                    <button type="button" class="text-xs font-bold text-primary hover:underline">Manage</button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination Footer -->
          <div class="px-4 py-3 bg-surface-container-low/50 border-t border-outline-variant/40 flex flex-wrap items-center justify-between gap-2 text-xs text-on-surface-variant">
            <span>Showing {{ filteredMembers.length }} of {{ totalMembers }} members</span>
            <div class="flex items-center gap-1.5">
              <button type="button" class="px-2.5 py-1 rounded border border-outline-variant/60 bg-surface-container-lowest text-on-surface-variant hover:text-on-surface">Previous</button>
              <button type="button" class="px-2.5 py-1 rounded bg-primary text-on-primary font-bold">1</button>
              <button type="button" class="px-2.5 py-1 rounded border border-outline-variant/60 bg-surface-container-lowest text-on-surface hover:bg-surface-container-low">2</button>
              <button type="button" class="px-2.5 py-1 rounded border border-outline-variant/60 bg-surface-container-lowest text-on-surface hover:bg-surface-container-low">3</button>
              <button type="button" class="px-2.5 py-1 rounded border border-outline-variant/60 bg-surface-container-lowest text-on-surface hover:bg-surface-container-low">Next</button>
            </div>
          </div>
        </section>

      </div>
    </main>

    <!-- Add Member Modal -->
    <div
      v-if="isAddModalOpen"
      class="fixed inset-0 bg-on-surface/40 backdrop-blur-xs z-50 flex items-center justify-center p-4"
    >
      <div class="bg-surface-container-lowest border border-outline-variant/60 rounded-lg w-full max-w-md shadow-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-outline-variant/40 flex items-center justify-between">
          <h3 class="text-sm font-extrabold text-on-surface">Register Cooperative Member</h3>
          <button type="button" class="text-on-surface-variant hover:text-on-surface" @click="closeModal">
            <span class="material-symbols-outlined text-[20px]">close</span>
          </button>
        </div>
        <form class="p-5 space-y-3.5 text-xs" @submit.prevent="handleAddMember">
          <div>
            <label class="block font-semibold text-on-surface-variant mb-1">Full Name</label>
            <input
              v-model="newMember.name"
              type="text"
              required
              placeholder="e.g. Sarah Kabugho"
              class="w-full px-3 py-2 bg-surface-container-low border border-outline-variant/60 rounded text-on-surface outline-none focus-visible:ring-2 focus-visible:ring-primary"
            />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-on-surface-variant mb-1">Phone Contact</label>
              <input
                v-model="newMember.phone"
                type="text"
                required
                placeholder="+256 772 401 882"
                class="w-full px-3 py-2 bg-surface-container-low border border-outline-variant/60 rounded text-on-surface outline-none focus-visible:ring-2 focus-visible:ring-primary"
              />
            </div>
            <div>
              <label class="block font-semibold text-on-surface-variant mb-1">Sub-County</label>
              <select
                v-model="newMember.region"
                class="w-full px-3 py-2 bg-surface-container-low border border-outline-variant/60 rounded text-on-surface outline-none focus-visible:ring-2 focus-visible:ring-primary"
              >
                <option value="Kyarumba">Kyarumba</option>
                <option value="Bugoye">Bugoye</option>
                <option value="Kitswamba">Kitswamba</option>
                <option value="Mahango">Mahango</option>
              </select>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-on-surface-variant mb-1">Registered Farms</label>
              <input
                v-model.number="newMember.farms"
                type="number"
                min="1"
                class="w-full px-3 py-2 bg-surface-container-low border border-outline-variant/60 rounded text-on-surface outline-none focus-visible:ring-2 focus-visible:ring-primary"
              />
            </div>
            <div>
              <label class="block font-semibold text-on-surface-variant mb-1">Coffee Variety</label>
              <select
                v-model="newMember.variety"
                class="w-full px-3 py-2 bg-surface-container-low border border-outline-variant/60 rounded text-on-surface outline-none focus-visible:ring-2 focus-visible:ring-primary"
              >
                <option value="SL14 / SL28">SL14 / SL28</option>
                <option value="Nyasaland">Nyasaland</option>
                <option value="Bugisu Local">Bugisu Local</option>
              </select>
            </div>
          </div>
          <div class="pt-2 flex items-center justify-end gap-2">
            <button
              type="button"
              class="px-3.5 py-2 rounded font-semibold border border-outline-variant/60 text-on-surface hover:bg-surface-container-low"
              @click="closeModal"
            >Cancel</button>
            <button
              type="submit"
              class="px-4 py-2 rounded font-bold bg-primary text-on-primary hover:bg-primary-container"
            >Save Member</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<style>
.bo-profile-shell {
  font-family: 'Manrope', sans-serif;
  background-color: #f7f9fb;
  color: #191c1e;
}

.bo-profile-shell .material-symbols-outlined {
  font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
}

.bo-profile-shell .material-symbols-outlined.icon-filled {
  font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24;
}

.bo-profile-shell .tabular-nums {
  font-variant-numeric: tabular-nums;
}

/* Custom Theme Color & Radius Mappings */
.bo-profile-shell .bg-surface { background-color: #f7f9fb; }
.bo-profile-shell .bg-surface-container-lowest { background-color: #ffffff; }
.bo-profile-shell .bg-surface-container-lowest\/95 { background-color: rgb(255 255 255 / 0.95); }
.bo-profile-shell .bg-surface-container-low { background-color: #f2f4f6; }
.bo-profile-shell .bg-surface-container-low\/50 { background-color: rgb(242 244 246 / 0.5); }
.bo-profile-shell .bg-surface-container { background-color: #eceef0; }
.bo-profile-shell .bg-primary { background-color: #004532; }
.bo-profile-shell .bg-primary\/10 { background-color: rgb(0 69 50 / 0.1); }
.bo-profile-shell .bg-primary-fixed { background-color: #a6f2d1; }
.bo-profile-shell .bg-secondary { background-color: #725a42; }
.bo-profile-shell .bg-secondary-fixed { background-color: #fedcbe; }
.bo-profile-shell .bg-on-surface\/40 { background-color: rgb(25 28 30 / 0.4); }

.bo-profile-shell .hover\:bg-surface-container:hover { background-color: #eceef0; }
.bo-profile-shell .hover\:bg-surface-container-low:hover { background-color: #f2f4f6; }
.bo-profile-shell .hover\:bg-surface-container-low\/60:hover { background-color: rgb(242 244 246 / 0.6); }
.bo-profile-shell .hover\:bg-primary-container:hover { background-color: #065f46; }

.bo-profile-shell .text-on-surface { color: #191c1e; }
.bo-profile-shell .text-on-surface-variant { color: #3f4944; }
.bo-profile-shell .text-primary { color: #004532; }
.bo-profile-shell .text-on-primary { color: #ffffff; }
.bo-profile-shell .text-on-primary-fixed { color: #002116; }
.bo-profile-shell .text-secondary { color: #725a42; }
.bo-profile-shell .text-on-secondary-fixed { color: #291806; }

.bo-profile-shell .hover\:text-on-surface:hover { color: #191c1e; }
.bo-profile-shell .hover\:text-primary:hover { color: #004532; }
.bo-profile-shell .placeholder\:text-on-surface-variant\/70::placeholder { color: rgb(63 73 68 / 0.7); }

.bo-profile-shell .border-primary { border-color: #004532; }
.bo-profile-shell .border-primary\/20 { border-color: rgb(0 69 50 / 0.2); }
.bo-profile-shell .border-outline-variant\/40 { border-color: rgb(190 201 194 / 0.4); }
.bo-profile-shell .border-outline-variant\/50 { border-color: rgb(190 201 194 / 0.5); }
.bo-profile-shell .border-outline-variant\/60 { border-color: rgb(190 201 194 / 0.6); }
.bo-profile-shell .border-outline-variant\/70 { border-color: rgb(190 201 194 / 0.7); }
.bo-profile-shell .divide-outline-variant\/30 > :not([hidden]) ~ :not([hidden]) { border-color: rgb(190 201 194 / 0.3); }
.bo-profile-shell .focus-visible\:ring-primary:focus-visible { --tw-ring-color: #004532; }

.bo-profile-shell .rounded { border-radius: 0.125rem; }
.bo-profile-shell .rounded-lg { border-radius: 0.25rem; }
.bo-profile-shell .rounded-xl { border-radius: 0.5rem; }
.bo-profile-shell .rounded-full { border-radius: 0.75rem; }
</style>
