<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import {
    Location, OfficeBuilding, User, Phone, Message,
    Edit, Check, Close, TopRight, Sunny, Drizzling,
    Plus, DocumentChecked, Warning, Clock, DataLine,
    CircleCheck, Connection, Box,
} from '@element-plus/icons-vue';

const activeTab = ref('overview');

const farm = ref({
    id: 1,
    name: 'Sipi Ridge Coffee Estate',
    code: 'UG-KAP-014',
    eudr_status: 'EUDR Polygon Verified',
    csddd_status: 'CSDDD Ready',
    owner_name: 'David Chebet',
    cooperative_name: 'Mount Elgon Specialty Growers Cooperative',
    phone: '+256 772 418 920',
    email: 'david.chebet@sipiridgecoffee.ug',
    district: 'Kapchorwa',
    subcounty: 'Sipi Sub-county',
    village: 'Chema Parish',
    altitude_masl: 1880,
    total_acreage: 18.5,
    tree_count: 14200,
    varieties: ['SL14', 'SL28', 'Nyasaland'],
    processing_method: 'Fully Washed & Honey',
    certifications: ['EUDR Polygon Verified', 'Organic', 'Rainforest Alliance'],
    gps_latitude: '1.3389',
    gps_longitude: '34.3792',
    polygon_area_ha: 7.49,
    deforestation_cutoff_date: '2020-12-31',
    soil_type: 'Andosol / Volcanic Loam',
    soil_ph: 6.1,
    organic_matter_pct: 4.8,
    shade_canopy_pct: 45,
    shade_species: 'Cordia africana, Albizia coriaria',
    water_source: 'Sipi Spring Gravity Intake',
    wet_mill_status: 'Active · Eco-Pulper & Raised Beds',
    notes: 'Volcanic loam soils on the northern slopes of Mount Elgon under 45% native Cordia and Albizia shade canopy. Spring-fed wet mill on site with raised African drying beds.',
});

/* Live / Seasonal Microclimate & Weather Telemetry */
const weather = ref({
    updated_at: 'Today, 18:30 EAT',
    current_temp_c: 19,
    feels_like_c: 18,
    condition: 'Partly Cloudy & Mist',
    humidity_pct: 78,
    rainfall_24h_mm: 6.4,
    rainfall_season_mm: 1140,
    wind_kmh: 11,
    soil_moisture_pct: 64,
    soil_temp_c: 17.5,
    dew_point_c: 15.1,
    leaf_wetness_hrs: 5.2,
    berry_borer_risk: 'Low',
    coffee_leaf_rust_risk: 'Moderate (Monitor)',
    forecast: [
        { day: 'Mon', temp_high: 21, temp_low: 14, rain_mm: 1.5, condition: 'Sunny Intervals' },
        { day: 'Wed', temp_high: 20, temp_low: 13, rain_mm: 8.8, condition: 'Showers' },
        { day: 'Thu', temp_high: 21, temp_low: 13, rain_mm: 2.0, condition: 'Clear & Cool' },
        { day: 'Fri', temp_high: 22, temp_low: 14, rain_mm: 0.4, condition: 'Mostly Sunny' },
    ],
});

const plots = ref([
    {
        id: 101,
        name: 'Block A — Upper Ridge',
        variety: 'SL28',
        tree_age_yrs: 11,
        trees: 5800,
        soil_type: 'Volcanic Loam',
        soil_ph: 6.0,
        acreage: 7.5,
        altitude_masl: 1920,
        shade_pct: 48,
        last_pruning: '2026-06-14',
        last_input: 'Compost + Lime (2026-08-22)',
        polygon_status: 'EUDR Verified',
    },
    {
        id: 102,
        name: 'Block B — Waterfall Terrace',
        variety: 'SL14',
        tree_age_yrs: 14,
        trees: 4600,
        soil_type: 'Deep Clay Loam',
        soil_ph: 6.2,
        acreage: 6.0,
        altitude_masl: 1860,
        shade_pct: 42,
        last_pruning: '2026-07-02',
        last_input: 'Foliar Boron & Zinc (2026-09-10)',
        polygon_status: 'EUDR Verified',
    },
    {
        id: 103,
        name: 'Block C — Valley Nursery & Bourbon',
        variety: 'Nyasaland',
        tree_age_yrs: 6,
        trees: 3800,
        soil_type: 'Alluvial Loam',
        soil_ph: 6.1,
        acreage: 5.0,
        altitude_masl: 1810,
        shade_pct: 45,
        last_pruning: '2026-05-19',
        last_input: 'Vermicompost (2026-09-28)',
        polygon_status: 'EUDR Verified',
    },
]);

const lots = ref([
    {
        id: 201,
        lot_number: 'SR-2026-W01',
        source_plot: 'Block A — Upper Ridge',
        process: 'Fully Washed · AA',
        fermentation_hrs: '36h tank + 14d raised beds',
        moisture_pct: 11.2,
        water_activity: 0.56,
        weight_kg: 1800,
        cupping_score: '87.5',
        trace_hash: '0x9f4a...c821',
    },
    {
        id: 202,
        lot_number: 'SR-2026-H02',
        source_plot: 'Block B — Waterfall Terrace',
        process: 'Red Honey · AB',
        fermentation_hrs: '18d raised beds (turned 3x/day)',
        moisture_pct: 10.9,
        water_activity: 0.55,
        weight_kg: 1200,
        cupping_score: '88.0',
        trace_hash: '0x3b7e...e104',
    },
    {
        id: 203,
        lot_number: 'SR-2026-N03',
        source_plot: 'Block C — Valley Nursery & Bourbon',
        process: 'Natural · Screen 17+',
        fermentation_hrs: '24d shaded patio + raised beds',
        moisture_pct: 11.0,
        water_activity: 0.55,
        weight_kg: 960,
        cupping_score: '87.2',
        trace_hash: '0x7c12...4a9b',
    },
]);

const harvests = ref([
    { id: 301, batch_code: 'HARV-2026-114', plot_name: 'Block A — Upper Ridge', variety: 'SL28 Cherry', picker_count: 14, brix_deg: 21.4, defect_pct: 1.2, harvest_date: '2026-11-18', weight_kg: 2160 },
    { id: 302, batch_code: 'HARV-2026-109', plot_name: 'Block B — Waterfall Terrace', variety: 'SL14 Cherry', picker_count: 11, brix_deg: 20.8, defect_pct: 1.5, harvest_date: '2026-11-04', weight_kg: 1980 },
    { id: 303, batch_code: 'HARV-2026-102', plot_name: 'Block C — Valley Nursery & Bourbon', variety: 'Nyasaland Cherry', picker_count: 9, brix_deg: 21.1, defect_pct: 1.1, harvest_date: '2026-10-21', weight_kg: 1620 },
    { id: 304, batch_code: 'HARV-2026-096', plot_name: 'Block A — Upper Ridge', variety: 'SL28 Cherry', picker_count: 10, brix_deg: 20.6, defect_pct: 1.8, harvest_date: '2026-10-08', weight_kg: 1410 },
]);

/* Garden Traceability Audit & Input Logs */
const traceabilityLogs = ref([
    {
        id: 401,
        date: '2026-11-18',
        category: 'Harvest & Brix',
        title: 'Selective red cherry pick logged (21.4° Brix · 98.8% ripe cherry)',
        plot: 'Block A — Upper Ridge',
        actor: 'David Chebet',
        status: 'Verified',
    },
    {
        id: 402,
        date: '2026-10-15',
        category: 'EUDR Polygon',
        title: 'Satellite canopy & zero-deforestation check post-2020-12-31',
        plot: 'All Plots (7.49 ha)',
        actor: 'Geo-Audit Engine',
        status: 'Compliant',
    },
    {
        id: 403,
        date: '2026-09-28',
        category: 'Soil & Inputs',
        title: 'Organic vermicompost application (1.2 t) — zero synthetic banned chemicals',
        plot: 'Block C — Valley Nursery & Bourbon',
        actor: 'Grace Namono (Agronomist)',
        status: 'Logged',
    },
    {
        id: 404,
        date: '2026-08-22',
        category: 'Soil Amendment',
        title: 'Agricultural lime & compost applied to stabilize pH at 6.0',
        plot: 'Block A — Upper Ridge',
        actor: 'David Chebet',
        status: 'Logged',
    },
    {
        id: 405,
        date: '2026-06-14',
        category: 'Canopy & Pruning',
        title: 'Post-harvest stumping & shade tree thinning (48% canopy)',
        plot: 'Block A — Upper Ridge',
        actor: 'Field Crew #2',
        status: 'Completed',
    },
]);

const complianceChecklist = [
    { label: 'GeoJSON Polygon Coordinates', detail: '7.49 ha boundary mapped (>4 ha requirement met)', ok: true },
    { label: 'Post-2020 Deforestation Check', detail: 'Sentinel-2 baseline verified clean', ok: true },
    { label: 'Land Tenure & Grower Consent', detail: 'Customary title & cooperative mandate on file', ok: true },
    { label: 'Banned Pesticide Screening', detail: 'Zero restricted agrochemicals in 2026 ledger', ok: true },
];

const newLogOpen = ref(false);
const logDraft = ref({
    date: '2026-12-06',
    category: 'Soil & Inputs',
    plot: 'Block A — Upper Ridge',
    title: '',
    actor: 'David Chebet',
});

function openNewLogModal() {
    logDraft.value = {
        date: '2026-12-06',
        category: 'Soil & Inputs',
        plot: plots.value[0]?.name || 'Block A — Upper Ridge',
        title: '',
        actor: farm.value.owner_name,
    };
    newLogOpen.value = true;
}

function addTraceabilityLog() {
    if (!String(logDraft.value.title || '').trim()) return;
    traceabilityLogs.value.unshift({
        id: Date.now(),
        ...logDraft.value,
        status: 'Logged',
    });
    newLogOpen.value = false;
}

function formatDate(dateStr) {
    if (!dateStr) return '—';
    return new Date(`${String(dateStr).slice(0, 10)}T00:00:00`).toLocaleDateString(undefined, {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function formatNumber(val, decimals = 1) {
    const num = Number(val ?? 0);
    return Number.isFinite(num) ? num.toLocaleString(undefined, { maximumFractionDigits: decimals }) : '0';
}

const totalAcreage = computed(() => {
    if (farm.value.total_acreage != null) return Number(farm.value.total_acreage);
    return plots.value.reduce((sum, p) => sum + Number(p.acreage ?? 0), 0);
});

const totalHarvestKg = computed(() => (
    harvests.value.reduce((sum, h) => sum + Number(h.weight_kg ?? 0), 0)
));

const avgBrix = computed(() => {
    if (!harvests.value.length) return '0.0';
    const total = harvests.value.reduce((s, h) => s + Number(h.brix_deg ?? 0), 0);
    return (total / harvests.value.length).toFixed(1);
});

/* Edit Farm Profile Modal */
const editOpen = ref(false);
const editError = ref('');
const draft = ref({});

function openEditModal() {
    editError.value = '';
    draft.value = {
        name: farm.value.name,
        code: farm.value.code,
        owner_name: farm.value.owner_name,
        cooperative_name: farm.value.cooperative_name,
        phone: farm.value.phone,
        email: farm.value.email,
        district: farm.value.district,
        subcounty: farm.value.subcounty,
        village: farm.value.village,
        altitude_masl: farm.value.altitude_masl,
        total_acreage: farm.value.total_acreage,
        tree_count: farm.value.tree_count,
        varieties: farm.value.varieties.join(', '),
        processing_method: farm.value.processing_method,
        certifications: farm.value.certifications.join(', '),
        gps_latitude: farm.value.gps_latitude,
        gps_longitude: farm.value.gps_longitude,
        soil_type: farm.value.soil_type,
        soil_ph: farm.value.soil_ph,
        shade_canopy_pct: farm.value.shade_canopy_pct,
        water_source: farm.value.water_source,
        notes: farm.value.notes,
    };
    editOpen.value = true;
}

function saveFarmProfile() {
    if (!String(draft.value.name || '').trim()) {
        editError.value = 'Farm name is required.';
        return;
    }

    farm.value = {
        ...farm.value,
        ...draft.value,
        altitude_masl: Number(draft.value.altitude_masl) || 0,
        total_acreage: Number(draft.value.total_acreage) || 0,
        tree_count: Number(draft.value.tree_count) || 0,
        soil_ph: Number(draft.value.soil_ph) || farm.value.soil_ph,
        shade_canopy_pct: Number(draft.value.shade_canopy_pct) || farm.value.shade_canopy_pct,
        varieties: String(draft.value.varieties || '').split(',').map((s) => s.trim()).filter(Boolean),
        certifications: String(draft.value.certifications || '').split(',').map((s) => s.trim()).filter(Boolean),
    };
    editOpen.value = false;
}
</script>

<template>
    <MainLayout title="Farm Profile" flush-header>
        <Head :title="`${farm.name} · Garden Traceability`" />

        <div class="clp-page min-h-full bg-white text-[#0f172a] pt-3">

            <!-- 1. FLAT COMPACT WORKSPACE TOOLBAR (NO HERO SECTION) -->
            <header class="w-full bg-white border-b border-[#e2e8f0] py-4 px-6 sm:px-10 lg:px-16">
                <div class="max-w-7xl mx-auto flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-lg bg-[#f8fafc] border border-[#e2e8f0] text-[#10261f] inline-flex items-center justify-center shrink-0">
                            <el-icon :size="16"><OfficeBuilding /></el-icon>
                        </span>

                        <h1 class="text-lg font-bold tracking-tight text-[#10261f] truncate">
                            {{ farm.name }}
                        </h1>

                        <span class="px-2 py-0.5 rounded-md bg-white border border-[#e2e8f0] text-[11px] font-mono font-semibold text-[#475569]">
                            {{ farm.code }}
                        </span>

                        <span class="px-2 py-0.5 rounded-md bg-[#f0fdf4] border border-[#bbf7d0] text-[#15803d] text-[11px] font-semibold inline-flex items-center gap-1">
                            <el-icon :size="12"><CircleCheck /></el-icon>
                            <span>{{ farm.eudr_status }}</span>
                        </span>

                        <span class="hidden sm:inline-flex items-center gap-1 text-xs text-[#64748b] pl-1">
                            <el-icon :size="13"><Location /></el-icon>
                            <span>{{ farm.village }}, {{ farm.district }} ({{ formatNumber(farm.altitude_masl, 0) }} m)</span>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button
                            type="button"
                            class="px-3 py-1.5 rounded-lg bg-white border border-[#e2e8f0] hover:bg-[#f8fafc] text-[#10261f] text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer"
                            @click="openNewLogModal"
                        >
                            <el-icon :size="13"><Plus /></el-icon>
                            <span>Log Event</span>
                        </button>

                        <button
                            type="button"
                            class="px-3.5 py-1.5 rounded-lg bg-[#10261f] hover:bg-[#18382c] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer"
                            @click="openEditModal"
                        >
                            <el-icon :size="13"><Edit /></el-icon>
                            <span>Edit Record</span>
                        </button>
                    </div>
                </div>

                <!-- Segmented Navigation Bar -->
                <div class="max-w-7xl mx-auto flex flex-wrap items-center gap-1.5 mt-4 pt-3 border-t border-[#f1f5f9]">
                    <button
                        v-for="tab in [
                            { key: 'overview', label: 'Overview & Weather', icon: Sunny },
                            { key: 'traceability', label: `Traceability Ledger (${traceabilityLogs.length})`, icon: DocumentChecked },
                            { key: 'plots', label: `Garden Plots (${plots.length})`, icon: Location },
                            { key: 'harvests', label: `Harvests & Lots (${harvests.length + lots.length})`, icon: Box },
                        ]"
                        :key="tab.key"
                        type="button"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer"
                        :class="activeTab === tab.key
                            ? 'bg-[#10261f] text-white'
                            : 'bg-white text-[#64748b] hover:bg-[#f8fafc] hover:text-[#10261f] border border-[#e2e8f0]'"
                        @click="activeTab = tab.key"
                    >
                        <el-icon :size="13"><component :is="tab.icon" /></el-icon>
                        <span>{{ tab.label }}</span>
                    </button>
                </div>
            </header>

            <!-- 2. MAIN WORKSPACE -->
            <div class="w-full mt-4 py-6 lg:py-8 px-6 sm:px-10 lg:px-16 bg-white">
                <div class="max-w-7xl mx-auto flex flex-col gap-6">

                    <!-- Flat KPI Strip -->
                    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
                        <div class="rounded-xl bg-white border border-[#e2e8f0] p-4 flex items-start justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-semibold text-[#64748b]">Mapped Area</div>
                                <div class="mt-1.5 text-lg font-extrabold text-[#10261f]">
                                    {{ formatNumber(totalAcreage) }} <span class="text-xs font-medium text-[#64748b]">ac / {{ farm.polygon_area_ha }}ha</span>
                                </div>
                            </div>
                            <el-icon :size="16" class="text-[#64748b]"><Location /></el-icon>
                        </div>

                        <div class="rounded-xl bg-white border border-[#e2e8f0] p-4 flex items-start justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-semibold text-[#64748b]">Tree Inventory</div>
                                <div class="mt-1.5 text-lg font-extrabold text-[#10261f]">
                                    {{ formatNumber(farm.tree_count, 0) }} <span class="text-xs font-medium text-[#64748b]">trees</span>
                                </div>
                            </div>
                            <el-icon :size="16" class="text-[#64748b]"><DataLine /></el-icon>
                        </div>

                        <div class="rounded-xl bg-white border border-[#e2e8f0] p-4 flex items-start justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-semibold text-[#64748b]">Microclimate</div>
                                <div class="mt-1.5 text-lg font-extrabold text-[#10261f]">
                                    {{ weather.current_temp_c }}°C <span class="text-xs font-medium text-[#64748b]">· {{ weather.rainfall_24h_mm }}mm</span>
                                </div>
                            </div>
                            <el-icon :size="16" class="text-[#64748b]"><Sunny /></el-icon>
                        </div>

                        <div class="rounded-xl bg-white border border-[#e2e8f0] p-4 flex items-start justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-semibold text-[#64748b]">Cherry Harvested</div>
                                <div class="mt-1.5 text-lg font-extrabold text-[#10261f]">
                                    {{ formatNumber(totalHarvestKg, 0) }} <span class="text-xs font-medium text-[#64748b]">kg</span>
                                </div>
                            </div>
                            <el-icon :size="16" class="text-[#64748b]"><Box /></el-icon>
                        </div>

                        <div class="col-span-2 lg:col-span-1 rounded-xl bg-white border border-[#e2e8f0] p-4 flex items-start justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-semibold text-[#64748b]">Avg Cherry Brix</div>
                                <div class="mt-1.5 text-lg font-extrabold text-[#10261f]">
                                    {{ avgBrix }}° <span class="text-xs font-medium text-[#64748b]">Bx</span>
                                </div>
                            </div>
                            <el-icon :size="16" class="text-[#15803d]"><CircleCheck /></el-icon>
                        </div>
                    </div>

                    <!-- TAB 1: OVERVIEW & WEATHER -->
                    <div v-if="activeTab === 'overview'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                        <!-- Left Column: Weather, Agronomy & EUDR Geolocation (7 cols) -->
                        <div class="lg:col-span-7 flex flex-col gap-6">

                            <!-- Garden Weather & Microclimate -->
                            <div class="rounded-xl bg-white border border-[#e2e8f0] p-5">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#f1f5f9]">
                                    <div class="flex items-center gap-2">
                                        <el-icon :size="15" class="text-[#10261f]"><Sunny /></el-icon>
                                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#10261f]">
                                            Garden Weather & Soil Telemetry
                                        </h2>
                                    </div>
                                    <span class="inline-flex items-center gap-1 text-[11px] text-[#64748b]">
                                        <el-icon :size="12"><Clock /></el-icon>
                                        <span>{{ weather.updated_at }} · {{ weather.condition }}</span>
                                    </span>
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 py-3.5 border-b border-[#f1f5f9] text-xs">
                                    <div>
                                        <div class="text-[#64748b]">Air / Dew Point</div>
                                        <div class="mt-1 font-bold text-[#10261f]">{{ weather.current_temp_c }}°C / {{ weather.dew_point_c }}°C</div>
                                    </div>
                                    <div>
                                        <div class="text-[#64748b]">Relative Humidity</div>
                                        <div class="mt-1 font-bold text-[#10261f]">{{ weather.humidity_pct }}%</div>
                                    </div>
                                    <div>
                                        <div class="text-[#64748b]">Soil Moisture / Temp</div>
                                        <div class="mt-1 font-bold text-[#10261f]">{{ weather.soil_moisture_pct }}% · {{ weather.soil_temp_c }}°C</div>
                                    </div>
                                    <div>
                                        <div class="text-[#64748b]">Seasonal Rainfall</div>
                                        <div class="mt-1 font-bold text-[#10261f]">{{ formatNumber(weather.rainfall_season_mm, 0) }} mm</div>
                                    </div>
                                </div>

                                <!-- 5-Day Forecast Strip -->
                                <div class="grid grid-cols-5 gap-2 pt-3.5 text-center text-xs">
                                    <div
                                        v-for="day in weather.forecast"
                                        :key="day.day"
                                        class="rounded-lg bg-white border border-[#f1f5f9] py-2 px-1.5 flex flex-col gap-1"
                                    >
                                        <span class="font-bold text-[#10261f]">{{ day.day }}</span>
                                        <span class="text-[10px] text-[#64748b] truncate">{{ day.condition }}</span>
                                        <span class="font-mono font-bold text-[#10261f]">{{ day.temp_high }}° / {{ day.temp_low }}°</span>
                                        <span class="text-[10px] font-mono text-[#0369a1] inline-flex items-center justify-center gap-0.5">
                                            <el-icon :size="11"><Drizzling /></el-icon>
                                            <span>{{ day.rain_mm }}mm</span>
                                        </span>
                                    </div>
                                </div>

                                <!-- Pest & Disease Risk Signals -->
                                <div class="mt-3.5 pt-3 border-t border-[#f1f5f9] flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="inline-flex items-center gap-1.5 text-[#64748b]">
                                        <el-icon :size="13" class="text-[#15803d]"><CircleCheck /></el-icon>
                                        <span>Coffee Berry Borer: <strong class="text-[#15803d]">{{ weather.berry_borer_risk }}</strong></span>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 text-[#64748b]">
                                        <el-icon :size="13" class="text-[#b45309]"><Warning /></el-icon>
                                        <span>Leaf Rust (Leaf wetness {{ weather.leaf_wetness_hrs }}h): <strong class="text-[#b45309]">{{ weather.coffee_leaf_rust_risk }}</strong></span>
                                    </span>
                                </div>
                            </div>

                            <!-- Agronomy, Soil & Processing -->
                            <div class="rounded-xl bg-white border border-[#e2e8f0] p-5">
                                <div class="flex items-center gap-2 pb-3 border-b border-[#f1f5f9]">
                                    <el-icon :size="15" class="text-[#10261f]"><DataLine /></el-icon>
                                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#10261f]">
                                        Agronomy, Soil & Wet Mill Specs
                                    </h2>
                                </div>

                                <div class="divide-y divide-[#f1f5f9] mt-1 text-xs">
                                    <div class="py-2.5 flex items-center justify-between gap-4">
                                        <span class="text-[#64748b]">Cultivated Varieties</span>
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <span
                                                v-for="v in farm.varieties"
                                                :key="v"
                                                class="px-2 py-0.5 rounded-md bg-white border border-[#e2e8f0] font-semibold text-[#10261f]"
                                            >
                                                {{ v }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="py-2.5 flex items-center justify-between gap-4">
                                        <span class="text-[#64748b]">Soil Classification & Chemistry</span>
                                        <span class="font-semibold text-[#10261f]">{{ farm.soil_type }} · pH {{ farm.soil_ph }} · {{ farm.organic_matter_pct }}% OM</span>
                                    </div>

                                    <div class="py-2.5 flex items-center justify-between gap-4">
                                        <span class="text-[#64748b]">Agroforestry Shade Canopy</span>
                                        <span class="font-semibold text-[#10261f] text-right">{{ farm.shade_canopy_pct }}% ({{ farm.shade_species }})</span>
                                    </div>

                                    <div class="py-2.5 flex items-center justify-between gap-4">
                                        <span class="text-[#64748b]">Water Intake & Wet Mill</span>
                                        <span class="font-semibold text-[#10261f] text-right">{{ farm.water_source }} · {{ farm.wet_mill_status }}</span>
                                    </div>

                                    <div class="py-2.5 flex items-center justify-between gap-4">
                                        <span class="text-[#64748b]">Processing Protocols</span>
                                        <span class="font-semibold text-[#10261f]">{{ farm.processing_method }}</span>
                                    </div>

                                    <div class="py-2.5 flex items-center justify-between gap-4">
                                        <span class="text-[#64748b]">Active Certifications</span>
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <span
                                                v-for="cert in farm.certifications"
                                                :key="cert"
                                                class="px-2 py-0.5 rounded-md bg-[#f0fdf4] border border-[#bbf7d0] text-[#15803d] font-semibold"
                                            >
                                                {{ cert }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- EUDR Geolocation & Deforestation Cutoff -->
                            <div class="rounded-xl bg-white border border-[#e2e8f0] p-5">
                                <div class="flex items-center justify-between pb-3 border-b border-[#f1f5f9]">
                                    <div class="flex items-center gap-2">
                                        <el-icon :size="15" class="text-[#10261f]"><Location /></el-icon>
                                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#10261f]">
                                            EUDR Geolocation & Deforestation Cutoff
                                        </h2>
                                    </div>
                                    <a
                                        :href="`https://www.google.com/maps?q=${farm.gps_latitude},${farm.gps_longitude}`"
                                        target="_blank"
                                        rel="noopener"
                                        class="text-xs font-semibold text-[#10261f] hover:underline inline-flex items-center gap-1"
                                    >
                                        <span>Inspect Coordinates</span>
                                        <el-icon :size="12"><TopRight /></el-icon>
                                    </a>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3.5 text-xs">
                                    <div>
                                        <div class="text-[#64748b]">Parish & District</div>
                                        <div class="mt-1 font-bold text-[#10261f]">{{ farm.village }}, {{ farm.subcounty }}, {{ farm.district }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[#64748b]">Centroid & Polygon Area</div>
                                        <div class="mt-1 font-mono font-bold text-[#10261f]">
                                            {{ farm.gps_latitude }}, {{ farm.gps_longitude }} ({{ farm.polygon_area_ha }} ha)
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-[#64748b]">Deforestation Cutoff</div>
                                        <div class="mt-1 font-mono font-bold text-[#15803d]">
                                            Post {{ formatDate(farm.deforestation_cutoff_date) }} · 0% Loss
                                        </div>
                                    </div>
                                </div>

                                <p v-if="farm.notes" class="mt-3.5 pt-3 border-t border-[#f1f5f9] text-xs text-[#475569] leading-relaxed">
                                    {{ farm.notes }}
                                </p>
                            </div>
                        </div>

                        <!-- Right Column: Compliance, Producer Contact & Lots (5 cols) -->
                        <aside class="lg:col-span-5 flex flex-col gap-6">

                            <!-- EUDR & CSDDD Readiness Checklist -->
                            <div class="rounded-xl bg-white border border-[#e2e8f0] p-5">
                                <div class="flex items-center justify-between pb-3 border-b border-[#f1f5f9]">
                                    <div class="flex items-center gap-2">
                                        <el-icon :size="15" class="text-[#15803d]"><DocumentChecked /></el-icon>
                                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#10261f]">Traceability Compliance</h2>
                                    </div>
                                    <span class="text-[11px] font-bold text-[#15803d]">4 / 4 Passed</span>
                                </div>

                                <div class="divide-y divide-[#f1f5f9] mt-1 text-xs">
                                    <div
                                        v-for="item in complianceChecklist"
                                        :key="item.label"
                                        class="py-2.5 flex items-start gap-2.5"
                                    >
                                        <el-icon :size="14" class="text-[#15803d] mt-0.5 shrink-0"><CircleCheck /></el-icon>
                                        <div>
                                            <div class="font-semibold text-[#10261f]">{{ item.label }}</div>
                                            <div class="text-[11px] text-[#64748b]">{{ item.detail }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Producer & Cooperative -->
                            <div class="rounded-xl bg-white border border-[#e2e8f0] p-5">
                                <div class="flex items-center gap-2 pb-3 border-b border-[#f1f5f9]">
                                    <el-icon :size="15" class="text-[#10261f]"><User /></el-icon>
                                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#10261f]">
                                        Grower & Cooperative
                                    </h2>
                                </div>

                                <div class="mt-3 flex flex-col gap-2.5 text-xs">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="inline-flex items-center gap-2 text-[#64748b]">
                                            <el-icon :size="14"><User /></el-icon>
                                            <span>Grower</span>
                                        </span>
                                        <span class="font-bold text-[#10261f]">{{ farm.owner_name }}</span>
                                    </div>

                                    <div class="flex items-center justify-between gap-3">
                                        <span class="inline-flex items-center gap-2 text-[#64748b]">
                                            <el-icon :size="14"><OfficeBuilding /></el-icon>
                                            <span>Cooperative</span>
                                        </span>
                                        <span class="font-semibold text-[#10261f] text-right">{{ farm.cooperative_name }}</span>
                                    </div>

                                    <div class="flex items-center justify-between gap-3">
                                        <span class="inline-flex items-center gap-2 text-[#64748b]">
                                            <el-icon :size="14"><Phone /></el-icon>
                                            <span>Phone</span>
                                        </span>
                                        <a :href="`tel:${farm.phone}`" class="font-mono font-semibold text-[#10261f] hover:underline">
                                            {{ farm.phone }}
                                        </a>
                                    </div>

                                    <div class="flex items-center justify-between gap-3">
                                        <span class="inline-flex items-center gap-2 text-[#64748b]">
                                            <el-icon :size="14"><Message /></el-icon>
                                            <span>Email</span>
                                        </span>
                                        <a :href="`mailto:${farm.email}`" class="font-semibold text-[#10261f] hover:underline truncate">
                                            {{ farm.email }}
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Traceable Coffee Lots -->
                            <div class="rounded-xl bg-white border border-[#e2e8f0] p-5">
                                <div class="flex items-center justify-between pb-3 border-b border-[#f1f5f9]">
                                    <div class="flex items-center gap-2">
                                        <el-icon :size="15" class="text-[#10261f]"><Connection /></el-icon>
                                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#10261f]">Chain-of-Custody Lots</h2>
                                    </div>
                                    <span class="text-[11px] font-mono text-[#64748b]">{{ lots.length }} lots</span>
                                </div>

                                <div class="divide-y divide-[#f1f5f9] mt-1">
                                    <div
                                        v-for="lot in lots"
                                        :key="lot.id"
                                        class="py-2.5 flex items-center justify-between gap-3 text-xs"
                                    >
                                        <div class="min-w-0">
                                            <div class="font-bold text-[#10261f] truncate">{{ lot.lot_number }} · {{ lot.source_plot }}</div>
                                            <div class="text-[11px] text-[#64748b] mt-0.5 truncate">
                                                {{ lot.process }} · SCA {{ lot.cupping_score }} · {{ lot.moisture_pct }}% MC (aw {{ lot.water_activity }})
                                            </div>
                                            <div class="text-[10px] font-mono text-[#94a3b8] mt-0.5">
                                                Trace ID {{ lot.trace_hash }}
                                            </div>
                                        </div>
                                        <span class="font-mono font-semibold text-[#10261f] shrink-0">
                                            {{ formatNumber(lot.weight_kg, 0) }} kg
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </aside>
                    </div>

                    <!-- TAB 2: GARDEN TRACEABILITY LEDGER -->
                    <div v-if="activeTab === 'traceability'" class="rounded-xl bg-white border border-[#e2e8f0] overflow-hidden">
                        <div class="px-6 py-4 border-b border-[#e2e8f0] flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <el-icon :size="16" class="text-[#10261f]"><DocumentChecked /></el-icon>
                                <div>
                                    <h2 class="text-sm font-bold text-[#10261f]">Garden Traceability & Agronomic Audit Trail</h2>
                                    <p class="text-xs text-[#64748b]">Chronological record of inputs, pruning, Brix harvest readings, and EUDR polygon checks.</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="px-3.5 py-2 rounded-lg bg-[#10261f] hover:bg-[#18382c] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer"
                                @click="openNewLogModal"
                            >
                                <el-icon :size="13"><Plus /></el-icon>
                                <span>Log Garden Event</span>
                            </button>
                        </div>

                        <div class="divide-y divide-[#f1f5f9]">
                            <div
                                v-for="log in traceabilityLogs"
                                :key="log.id"
                                class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs"
                            >
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md bg-white border border-[#e2e8f0] font-bold text-[#10261f]">
                                            {{ log.category }}
                                        </span>
                                        <span class="font-mono text-[#64748b]">{{ formatDate(log.date) }}</span>
                                        <span class="text-[#64748b]">· {{ log.plot }}</span>
                                    </div>
                                    <div class="text-sm font-semibold text-[#10261f]">{{ log.title }}</div>
                                    <div class="text-[11px] text-[#64748b]">Recorded by {{ log.actor }}</div>
                                </div>

                                <span class="px-2.5 py-0.5 rounded-md bg-[#f0fdf4] border border-[#bbf7d0] text-[#15803d] font-bold inline-flex items-center gap-1 self-start sm:self-center shrink-0">
                                    <el-icon :size="12"><CircleCheck /></el-icon>
                                    <span>{{ log.status }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: PLOTS -->
                    <div v-if="activeTab === 'plots'" class="rounded-xl bg-white border border-[#e2e8f0] overflow-hidden">
                        <div class="px-6 py-4 border-b border-[#e2e8f0] flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <el-icon :size="16" class="text-[#10261f]"><Location /></el-icon>
                                <h2 class="text-sm font-bold text-[#10261f]">Registered Garden Plots</h2>
                            </div>
                            <span class="text-xs font-mono text-[#64748b]">{{ plots.length }} blocks</span>
                        </div>

                        <div class="divide-y divide-[#f1f5f9]">
                            <div
                                v-for="plot in plots"
                                :key="plot.id"
                                class="px-6 py-4 flex flex-col md:flex-row md:items-center justify-between gap-4 text-xs"
                            >
                                <div class="space-y-1">
                                    <div class="text-sm font-bold text-[#10261f]">{{ plot.name }}</div>
                                    <div class="text-[#64748b]">
                                        Variety: <strong class="text-[#10261f]">{{ plot.variety }}</strong> ·
                                        {{ formatNumber(plot.trees, 0) }} trees ({{ plot.tree_age_yrs }} yrs) ·
                                        {{ plot.soil_type }} (pH {{ plot.soil_ph }}) ·
                                        Shade {{ plot.shade_pct }}% ·
                                        {{ plot.altitude_masl }} m.a.s.l
                                    </div>
                                    <div class="text-[11px] text-[#64748b]">
                                        Pruned {{ formatDate(plot.last_pruning) }} · {{ plot.last_input }}
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 shrink-0">
                                    <span class="font-mono font-bold text-[#10261f]">
                                        {{ formatNumber(plot.acreage) }} acres
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-md bg-[#f0fdf4] border border-[#bbf7d0] text-[#15803d] font-semibold inline-flex items-center gap-1">
                                        <el-icon :size="12"><CircleCheck /></el-icon>
                                        <span>{{ plot.polygon_status }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: HARVESTS & LOTS -->
                    <div v-if="activeTab === 'harvests'" class="rounded-xl bg-white border border-[#e2e8f0] overflow-hidden">
                        <div class="px-6 py-4 border-b border-[#e2e8f0] flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <el-icon :size="16" class="text-[#10261f]"><Box /></el-icon>
                                <h2 class="text-sm font-bold text-[#10261f]">Cherry Harvest Logs & Lot Traceability</h2>
                            </div>
                            <span class="text-xs font-mono text-[#64748b]">{{ harvests.length }} batches</span>
                        </div>

                        <div class="divide-y divide-[#f1f5f9]">
                            <div
                                v-for="h in harvests"
                                :key="h.id"
                                class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 text-xs"
                            >
                                <div>
                                    <div class="text-sm font-bold text-[#10261f]">{{ h.batch_code }} · {{ h.variety }}</div>
                                    <div class="text-[#64748b] mt-0.5">
                                        {{ h.plot_name }} · {{ h.brix_deg }}° Brix · {{ h.defect_pct }}% defects · {{ h.picker_count }} harvesters · {{ formatDate(h.harvest_date) }}
                                    </div>
                                </div>
                                <div class="font-mono font-bold text-[#10261f]">
                                    {{ formatNumber(h.weight_kg, 0) }} kg
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Log Garden Traceability Event Modal -->
        <el-dialog
            v-model="newLogOpen"
            width="480px"
            destroy-on-close
            align-center
            :show-close="false"
            class="cp-modal"
        >
            <template #header>
                <div class="cp-modal__head">
                    <div class="cp-modal__head-icon">
                        <el-icon :size="18"><DocumentChecked /></el-icon>
                    </div>
                    <div class="cp-modal__head-text">
                        <div class="cp-modal__eyebrow">Garden Traceability</div>
                        <div class="cp-modal__title">Log field or compliance record</div>
                    </div>
                    <button type="button" class="cp-modal__close" aria-label="Close" @click="newLogOpen = false">
                        <el-icon :size="14"><Close /></el-icon>
                    </button>
                </div>
            </template>

            <div class="cp-modal__body">
                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">Category</label>
                        <el-input v-model="logDraft.category" placeholder="Soil & Inputs, Pruning, EUDR" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Date</label>
                        <el-input v-model="logDraft.date" placeholder="YYYY-MM-DD" class="cp-input" />
                    </div>
                </div>

                <div class="cp-field">
                    <label class="cp-field__label">Plot / Block</label>
                    <el-input v-model="logDraft.plot" placeholder="Plot name" class="cp-input" />
                </div>

                <div class="cp-field">
                    <label class="cp-field__label">Traceability Record</label>
                    <el-input v-model="logDraft.title" type="textarea" :rows="3" placeholder="Describe input applied, cherry Brix %, or field audit finding" class="cp-input" />
                </div>
            </div>

            <template #footer>
                <div class="cp-modal__footer">
                    <button type="button" class="cp-btn-primary" @click="addTraceabilityLog">
                        <el-icon><Check /></el-icon>
                        <span>Add Record</span>
                    </button>
                </div>
            </template>
        </el-dialog>

        <!-- Edit Farm Profile Modal -->
        <el-dialog
            v-model="editOpen"
            width="560px"
            destroy-on-close
            align-center
            :show-close="false"
            class="cp-modal"
        >
            <template #header>
                <div class="cp-modal__head">
                    <div class="cp-modal__head-icon">
                        <el-icon :size="18"><OfficeBuilding /></el-icon>
                    </div>
                    <div class="cp-modal__head-text">
                        <div class="cp-modal__eyebrow">Farm Profile</div>
                        <div class="cp-modal__title">Edit farm details</div>
                    </div>
                    <button type="button" class="cp-modal__close" aria-label="Close" @click="editOpen = false">
                        <el-icon :size="14"><Close /></el-icon>
                    </button>
                </div>
            </template>

            <div class="cp-modal__body">
                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">Farm name</label>
                        <el-input v-model="draft.name" placeholder="e.g. Sipi Ridge Estate" class="cp-input" :class="{ 'cp-input--error': editError }" />
                        <span v-if="editError" class="cp-field__error">{{ editError }}</span>
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Farm code</label>
                        <el-input v-model="draft.code" placeholder="e.g. UG-KAP-014" class="cp-input" />
                    </div>
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">Grower / owner</label>
                        <el-input v-model="draft.owner_name" placeholder="Full name" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Phone</label>
                        <el-input v-model="draft.phone" placeholder="+256 700 000 000" class="cp-input" />
                    </div>
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">District</label>
                        <el-input v-model="draft.district" placeholder="e.g. Kapchorwa" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Sub-county</label>
                        <el-input v-model="draft.subcounty" placeholder="Sub-county" class="cp-input" />
                    </div>
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">Total acreage</label>
                        <el-input v-model="draft.total_acreage" placeholder="e.g. 18.5" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Altitude (m.a.s.l)</label>
                        <el-input v-model="draft.altitude_masl" placeholder="e.g. 1880" class="cp-input" />
                    </div>
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">Soil type</label>
                        <el-input v-model="draft.soil_type" placeholder="Volcanic Loam" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Shade canopy (%)</label>
                        <el-input v-model="draft.shade_canopy_pct" placeholder="45" class="cp-input" />
                    </div>
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">Varieties</label>
                        <el-input v-model="draft.varieties" placeholder="SL14, SL28, Nyasaland" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Processing method</label>
                        <el-input v-model="draft.processing_method" placeholder="Washed, Natural, Honey" class="cp-input" />
                    </div>
                </div>

                <div class="cp-field">
                    <label class="cp-field__label">Certifications</label>
                    <el-input v-model="draft.certifications" placeholder="EUDR Polygon Verified, Organic, Rainforest Alliance" class="cp-input" />
                </div>

                <div class="cp-field">
                    <label class="cp-field__label">Notes</label>
                    <el-input v-model="draft.notes" type="textarea" :rows="3" placeholder="Soil profile, shade trees, or farm notes" class="cp-input" />
                </div>
            </div>

            <template #footer>
                <div class="cp-modal__footer">
                    <button type="button" class="cp-btn-primary" @click="saveFarmProfile">
                        <el-icon><Check /></el-icon>
                        <span>Save changes</span>
                    </button>
                </div>
            </template>
        </el-dialog>
    </MainLayout>
</template>

<style scoped>
/* Remove outer padding between MainLayout wrapper and page content */
:global(main:has(.clp-page)),
:global(.main-content:has(.clp-page)) {
    padding: 0 !important;
    background-color: #ffffff !important;
}

.cp-btn-primary {
    height: 36px;
    padding: 0 16px;
    background: #10261f;
    border: 1px solid transparent;
    color: #ffffff;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: opacity 120ms ease;
}
.cp-btn-primary:hover:not(:disabled) { opacity: 0.9; }

.cp-btn-outline {
    height: 36px;
    padding: 0 16px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    color: #0f172a;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: background 120ms ease;
}
.cp-btn-outline:hover { background: #f8fafc; }

:deep(.el-dialog.cp-modal) {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 0;
    overflow: hidden;
    box-shadow: none;
}
:deep(.el-dialog.cp-modal .el-dialog__header),
:deep(.el-dialog.cp-modal .el-dialog__body),
:deep(.el-dialog.cp-modal .el-dialog__footer) {
    padding: 0;
    margin: 0;
}

.cp-modal__head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px 24px;
    border-bottom: 1px solid #e2e8f0;
}
.cp-modal__head-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    color: #10261f;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.cp-modal__head-text { flex: 1; min-width: 0; }
.cp-modal__eyebrow {
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b;
}
.cp-modal__title { font-size: 15px; font-weight: 700; color: #10261f; }
.cp-modal__close {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    border: 1px solid transparent;
    background: transparent;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.cp-modal__close:hover { background: #f8fafc; color: #10261f; }

.cp-modal__body {
    padding: 20px 24px;
    display: flex;
    flex-direction: column;
    gap: 14px;
    max-height: 66vh;
    overflow-y: auto;
}
.cp-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
@media (max-width: 639.98px) { .cp-grid { grid-template-columns: 1fr; } }

.cp-field { display: flex; flex-direction: column; }
.cp-field__label {
    font-size: 12px;
    font-weight: 600;
    color: #10261f;
    margin-bottom: 6px;
}
.cp-field__error { font-size: 12px; font-weight: 500; color: #dc2626; margin-top: 4px; }
.cp-input--error :deep(.el-input__wrapper) {
    box-shadow: 0 0 0 1.5px #dc2626 inset !important;
}
.cp-input :deep(.el-input__wrapper),
.cp-input :deep(.el-textarea__inner) {
    border-radius: 8px;
    box-shadow: 0 0 0 1px #e2e8f0 inset;
}

.cp-modal__footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 24px;
    background: #ffffff;
    border-top: 1px solid #e2e8f0;
}
</style>
