<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import {
    Plus, Search, Close, Check, DocumentChecked,
    Box, Location, OfficeBuilding, User, Message,
    Phone, TopRight, CircleCheck, Clock, Warning,
    DataLine, View,
} from '@element-plus/icons-vue';

const activeStatus = ref('all');
const search = ref('');

const requests = ref([
    {
        id: 1,
        reference: 'REQ-2026-089',
        buyer_company: 'Al Habtoor Specialty Roasters',
        buyer_contact: 'Tariq Al Mansoori',
        buyer_email: 'sourcing@alhabtoorroasters.ae',
        buyer_phone: '+971 50 482 9104',
        destination: 'Dubai, UAE (Jebel Ali)',
        coffee_type: 'Uganda Arabica AA · Sipi Washed',
        process: 'Fully Washed',
        screen_size: 'Screen 18+',
        min_sca_score: 86.5,
        moisture_max: 11.5,
        quantity_mt: 18.0,
        bags_60kg: 300,
        target_price_usd_kg: 5.45,
        incoterm: 'FOB Mombasa',
        shipment_window: '2026-12-28',
        certifications_required: ['EUDR Polygon Verified', 'Organic'],
        status: 'new',
        created_at: '2026-12-08',
        notes: 'Requires pre-shipment green sample (500g) and plot-level GeoJSON polygons for EU/GCC re-export compliance.',
    },
    {
        id: 2,
        reference: 'REQ-2026-084',
        buyer_company: 'Nordic Crown Coffee Imports',
        buyer_contact: 'Astrid Lindqvist',
        buyer_email: 'astrid@nordiccrown.se',
        buyer_phone: '+46 70 619 3320',
        destination: 'Gothenburg, Sweden',
        coffee_type: 'Mount Elgon SL28 · Red Honey',
        process: 'Red Honey',
        screen_size: 'Screen 17/18',
        min_sca_score: 87.5,
        moisture_max: 11.2,
        quantity_mt: 12.0,
        bags_60kg: 200,
        target_price_usd_kg: 6.10,
        incoterm: 'CIF Gothenburg',
        shipment_window: '2027-01-15',
        certifications_required: ['EUDR Polygon Verified', 'Rainforest Alliance'],
        status: 'reviewing',
        created_at: '2026-12-05',
        notes: 'Must include farm gate price transparency ledger and zero-deforestation satellite verification post Dec 31, 2020.',
    },
    {
        id: 3,
        reference: 'REQ-2026-079',
        buyer_company: 'Qahwa House Trading LLC',
        buyer_contact: 'Faisal Al-Qahtani',
        buyer_email: 'procurement@qahwahouse.sa',
        buyer_phone: '+966 55 890 1244',
        destination: 'Riyadh / Dammam, Saudi Arabia',
        coffee_type: 'Rwenzori Natural Drugar · Micro-lot',
        process: 'Natural',
        screen_size: 'Screen 16+',
        min_sca_score: 85.5,
        moisture_max: 11.5,
        quantity_mt: 19.2,
        bags_60kg: 320,
        target_price_usd_kg: 4.95,
        incoterm: 'CIF Dammam',
        shipment_window: '2026-12-22',
        certifications_required: ['Phytosanitary', 'UCDA Quality Cert'],
        status: 'quoted',
        created_at: '2026-12-01',
        notes: 'Proforma quote issued at $4.95/kg CIF Dammam in GrainPro lined jute bags. Awaiting LC confirmation.',
    },
    {
        id: 4,
        reference: 'REQ-2026-071',
        buyer_company: 'Rheinland Green Bean GmbH',
        buyer_contact: 'Lukas Weber',
        buyer_email: 'l.weber@rheinlandbeans.de',
        buyer_phone: '+49 172 540 8819',
        destination: 'Hamburg, Germany',
        coffee_type: 'Fine Robusta · Screen 18 Washed',
        process: 'Washed Robusta',
        screen_size: 'Screen 18',
        min_sca_score: 83.0,
        moisture_max: 12.0,
        quantity_mt: 36.0,
        bags_60kg: 600,
        target_price_usd_kg: 4.35,
        incoterm: 'FOB Mombasa',
        shipment_window: '2026-12-18',
        certifications_required: ['EUDR Polygon Verified', '4C'],
        status: 'contracted',
        created_at: '2026-11-22',
        notes: '2x20ft FCL contracted. Lots SR-2026-W01 & KB-2026-R04 allocated and queued for dry milling.',
    },
    {
        id: 5,
        reference: 'REQ-2026-064',
        buyer_company: 'Pacific Crest Roasters',
        buyer_contact: 'Hannah Mercer',
        buyer_email: 'greenbuying@pacificcrest.com',
        buyer_phone: '+1 206 741 9023',
        destination: 'Seattle, United States',
        coffee_type: 'Bugisu AA · Fully Washed',
        process: 'Fully Washed',
        screen_size: 'Screen 18',
        min_sca_score: 86.0,
        moisture_max: 11.5,
        quantity_mt: 18.0,
        bags_60kg: 300,
        target_price_usd_kg: 5.20,
        incoterm: 'FOB Mombasa',
        shipment_window: '2026-11-10',
        certifications_required: ['Organic'],
        status: 'fulfilled',
        created_at: '2026-10-29',
        notes: 'Bill of Lading surrendered; container departed Mombasa on schedule with full QR traceability passport.',
    },
]);

const statusMeta = {
    new: { label: 'New Inquiry', badgeClass: 'bg-[#eff6ff] border-[#bfdbfe] text-[#1d4ed8]' },
    reviewing: { label: 'Sourcing & Lab', badgeClass: 'bg-[#fffbeb] border-[#fde68a] text-[#b45309]' },
    quoted: { label: 'Quote Sent', badgeClass: 'bg-[#f8fafc] border-[#cbd5e1] text-[#334155]' },
    contracted: { label: 'Contracted', badgeClass: 'bg-[#f0fdf4] border-[#bbf7d0] text-[#15803d]' },
    fulfilled: { label: 'Shipped', badgeClass: 'bg-[#f0fdf4] border-[#bbf7d0] text-[#15803d]' },
    declined: { label: 'Declined', badgeClass: 'bg-[#fef2f2] border-[#fecaca] text-[#b91c1c]' },
};

const statusTabs = [
    { key: 'all', label: 'All Requests' },
    { key: 'new', label: 'New' },
    { key: 'reviewing', label: 'Sourcing & Lab' },
    { key: 'quoted', label: 'Quoted' },
    { key: 'contracted', label: 'Contracted' },
    { key: 'fulfilled', label: 'Shipped' },
];

function statusCount(key) {
    if (key === 'all') return requests.value.length;
    return requests.value.filter((r) => r.status === key).length;
}

const filteredRequests = computed(() => {
    const q = search.value.trim().toLowerCase();
    return requests.value.filter((r) => {
        const matchesStatus = activeStatus.value === 'all' || r.status === activeStatus.value;
        if (!matchesStatus) return false;
        if (!q) return true;
        return [
            r.reference,
            r.buyer_company,
            r.buyer_contact,
            r.destination,
            r.coffee_type,
            r.process,
            r.incoterm,
        ].filter(Boolean).some((field) => String(field).toLowerCase().includes(q));
    });
});

/* KPI Calculations */
const openVolumeMt = computed(() => (
    requests.value
        .filter((r) => ['new', 'reviewing', 'quoted', 'contracted'].includes(r.status))
        .reduce((sum, r) => sum + Number(r.quantity_mt || 0), 0)
));

const pipelineValueUsd = computed(() => (
    requests.value
        .filter((r) => ['new', 'reviewing', 'quoted', 'contracted'].includes(r.status))
        .reduce((sum, r) => sum + (Number(r.quantity_mt || 0) * 1000 * Number(r.target_price_usd_kg || 0)), 0)
));

const eudrRequestCount = computed(() => (
    requests.value.filter((r) => (r.certifications_required || []).some((c) => c.toLowerCase().includes('eudr'))).length
));

function formatNumber(val, decimals = 1) {
    const num = Number(val ?? 0);
    return Number.isFinite(num) ? num.toLocaleString(undefined, { maximumFractionDigits: decimals }) : '0';
}

function formatCurrency(val) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(Number(val ?? 0));
}

function formatDate(dateStr) {
    if (!dateStr) return '—';
    return new Date(`${String(dateStr).slice(0, 10)}T00:00:00`).toLocaleDateString(undefined, {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

/* Buyer Request Inspection Popup Modal */
const detailOpen = ref(false);
const activeRequestId = ref(null);
const activeRequest = computed(() => requests.value.find((r) => r.id === activeRequestId.value) || null);

function openRequestDetail(req) {
    activeRequestId.value = req.id;
    detailOpen.value = true;
}

function updateRequestStatus(req, newStatus) {
    if (!req) return;
    req.status = newStatus;
}

/* Log New Buyer Request Modal */
const createOpen = ref(false);
const formError = ref('');

const draft = ref({
    buyer_company: '',
    buyer_contact: '',
    buyer_email: '',
    buyer_phone: '',
    destination: '',
    coffee_type: '',
    process: 'Fully Washed',
    screen_size: 'Screen 18',
    min_sca_score: 86.0,
    quantity_mt: 18.0,
    target_price_usd_kg: 5.25,
    incoterm: 'FOB Mombasa',
    shipment_window: '2027-01-20',
    certifications_required: 'EUDR Polygon Verified',
    notes: '',
});

function openCreateModal() {
    formError.value = '';
    draft.value = {
        buyer_company: '',
        buyer_contact: '',
        buyer_email: '',
        buyer_phone: '',
        destination: '',
        coffee_type: '',
        process: 'Fully Washed',
        screen_size: 'Screen 18',
        min_sca_score: 86.0,
        quantity_mt: 18.0,
        target_price_usd_kg: 5.25,
        incoterm: 'FOB Mombasa',
        shipment_window: '2027-01-20',
        certifications_required: 'EUDR Polygon Verified',
        notes: '',
    };
    createOpen.value = true;
}

function saveNewRequest() {
    if (!String(draft.value.buyer_company || '').trim() || !String(draft.value.coffee_type || '').trim()) {
        formError.value = 'Buyer company and coffee specification are required.';
        return;
    }

    const qtyMt = Number(draft.value.quantity_mt) || 0;
    const nextNum = 90 + requests.value.length;

    requests.value.unshift({
        id: Date.now(),
        reference: `REQ-2026-0${nextNum}`,
        buyer_company: draft.value.buyer_company.trim(),
        buyer_contact: draft.value.buyer_contact.trim() || 'Sourcing Desk',
        buyer_email: draft.value.buyer_email.trim(),
        buyer_phone: draft.value.buyer_phone.trim(),
        destination: draft.value.destination.trim() || 'TBD',
        coffee_type: draft.value.coffee_type.trim(),
        process: draft.value.process,
        screen_size: draft.value.screen_size,
        min_sca_score: Number(draft.value.min_sca_score) || 85.0,
        moisture_max: 11.5,
        quantity_mt: qtyMt,
        bags_60kg: Math.round((qtyMt * 1000) / 60),
        target_price_usd_kg: Number(draft.value.target_price_usd_kg) || 0,
        incoterm: draft.value.incoterm,
        shipment_window: draft.value.shipment_window,
        certifications_required: String(draft.value.certifications_required || '')
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean),
        status: 'new',
        created_at: '2026-12-09',
        notes: draft.value.notes.trim(),
    });

    createOpen.value = false;
}
</script>

<template>
    <MainLayout title="Buyer Requests" flush-header>
        <Head title="Coffee Buyer Requests" />

        <div class="clp-page min-h-full bg-white text-[#0f172a] pt-3">

            <!-- 1. FLAT COMPACT WORKSPACE TOOLBAR -->
            <header class="w-full bg-white border-b border-[#e2e8f0] py-4 px-6 sm:px-10 lg:px-16">
                <div class="max-w-7xl mx-auto flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-lg bg-[#f8fafc] border border-[#e2e8f0] text-[#10261f] inline-flex items-center justify-center shrink-0">
                            <el-icon :size="16"><Box /></el-icon>
                        </span>

                        <h1 class="text-lg font-bold tracking-tight text-[#10261f]">
                            Coffee Buyer Requests
                        </h1>

                        <span class="px-2 py-0.5 rounded-md bg-white border border-[#e2e8f0] text-[11px] font-mono font-semibold text-[#475569]">
                            {{ filteredRequests.length }} RFQs
                        </span>

                        <span class="hidden sm:inline-flex items-center gap-1 text-xs text-[#64748b] pl-1">
                            <el-icon :size="13"><DocumentChecked /></el-icon>
                            <span>Green Bean Export & EUDR Lot Allocation</span>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <div class="w-60 sm:w-64">
                            <el-input
                                v-model="search"
                                placeholder="Search buyer, ref, origin..."
                                :prefix-icon="Search"
                                clearable
                            />
                        </div>

                        <button
                            type="button"
                            class="px-3.5 py-2 rounded-lg bg-[#10261f] hover:bg-[#18382c] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer shrink-0"
                            @click="openCreateModal"
                        >
                            <el-icon :size="13"><Plus /></el-icon>
                            <span>New Buyer Request</span>
                        </button>
                    </div>
                </div>

                <!-- Status Filter Bar -->
                <div class="max-w-7xl mx-auto flex flex-wrap items-center gap-1.5 mt-4 pt-3 border-t border-[#f1f5f9]">
                    <button
                        v-for="tab in statusTabs"
                        :key="tab.key"
                        type="button"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer"
                        :class="activeStatus === tab.key
                            ? 'bg-[#10261f] text-white'
                            : 'bg-white text-[#64748b] hover:bg-[#f8fafc] hover:text-[#10261f] border border-[#e2e8f0]'"
                        @click="activeStatus = tab.key"
                    >
                        <span>{{ tab.label }}</span>
                        <span
                            class="text-[11px] font-mono"
                            :class="activeStatus === tab.key ? 'text-white/80' : 'text-[#94a3b8]'"
                        >
                            {{ statusCount(tab.key) }}
                        </span>
                    </button>
                </div>
            </header>

            <!-- 2. MAIN WORKSPACE -->
            <div class="w-full mt-4 py-6 lg:py-8 px-6 sm:px-10 lg:px-16 bg-white">
                <div class="max-w-7xl mx-auto flex flex-col gap-6">

                    <!-- Flat KPI Strip -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                        <div class="rounded-xl bg-white border border-[#e2e8f0] p-4 flex items-start justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-semibold text-[#64748b]">Active Demand Volume</div>
                                <div class="mt-1.5 text-lg font-extrabold text-[#10261f]">
                                    {{ formatNumber(openVolumeMt) }} <span class="text-xs font-medium text-[#64748b]">MT ({{ Math.round((openVolumeMt * 1000) / 60) }} bags)</span>
                                </div>
                            </div>
                            <el-icon :size="16" class="text-[#64748b]"><Box /></el-icon>
                        </div>

                        <div class="rounded-xl bg-white border border-[#e2e8f0] p-4 flex items-start justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-semibold text-[#64748b]">Open Pipeline Value</div>
                                <div class="mt-1.5 text-lg font-extrabold text-[#10261f]">
                                    {{ formatCurrency(pipelineValueUsd) }} <span class="text-xs font-medium text-[#64748b]">est.</span>
                                </div>
                            </div>
                            <el-icon :size="16" class="text-[#64748b]"><DataLine /></el-icon>
                        </div>

                        <div class="rounded-xl bg-white border border-[#e2e8f0] p-4 flex items-start justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-semibold text-[#64748b]">EUDR Traceable RFQs</div>
                                <div class="mt-1.5 text-lg font-extrabold text-[#10261f]">
                                    {{ eudrRequestCount }} <span class="text-xs font-medium text-[#64748b]">of {{ requests.length }} requests</span>
                                </div>
                            </div>
                            <el-icon :size="16" class="text-[#15803d]"><CircleCheck /></el-icon>
                        </div>

                        <div class="rounded-xl bg-white border border-[#e2e8f0] p-4 flex items-start justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-semibold text-[#64748b]">Awaiting Action</div>
                                <div class="mt-1.5 text-lg font-extrabold text-[#10261f]">
                                    {{ statusCount('new') + statusCount('reviewing') }} <span class="text-xs font-medium text-[#64748b]">inquiries</span>
                                </div>
                            </div>
                            <el-icon :size="16" class="text-[#b45309]"><Clock /></el-icon>
                        </div>
                    </div>

                    <!-- BUYER REQUESTS & STATUSES TABLE -->
                    <div class="rounded-xl bg-white border border-[#e2e8f0] overflow-hidden">
                        <div class="px-6 py-3.5 border-b border-[#e2e8f0] flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <el-icon :size="15" class="text-[#10261f]"><DocumentChecked /></el-icon>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-[#10261f]">
                                    Buyer Inquiries & Fulfillment Statuses
                                </h2>
                            </div>
                            <span class="text-[11px] font-mono text-[#64748b]">
                                Showing {{ filteredRequests.length }} of {{ requests.length }}
                            </span>
                        </div>

                        <div v-if="filteredRequests.length" class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-semibold text-[#64748b]">
                                        <th class="py-3 px-6 whitespace-nowrap">Ref & Buyer</th>
                                        <th class="py-3 px-4 whitespace-nowrap">Coffee Specification</th>
                                        <th class="py-3 px-4 whitespace-nowrap">Volume</th>
                                        <th class="py-3 px-4 whitespace-nowrap">Target Price</th>
                                        <th class="py-3 px-4 whitespace-nowrap">Shipment</th>
                                        <th class="py-3 px-4 whitespace-nowrap">Status</th>
                                        <th class="py-3 px-6 text-right whitespace-nowrap">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#f1f5f9] text-xs">
                                    <tr
                                        v-for="req in filteredRequests"
                                        :key="req.id"
                                        class="bg-white hover:bg-[#f8fafc] transition cursor-pointer"
                                        @click="openRequestDetail(req)"
                                    >
                                        <!-- Ref & Buyer -->
                                        <td class="py-3.5 px-6 align-top">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono text-[11px] font-bold text-[#475569]">{{ req.reference }}</span>
                                                <span class="text-[11px] text-[#94a3b8]">· {{ formatDate(req.created_at) }}</span>
                                            </div>
                                            <div class="mt-0.5 font-bold text-[#10261f]">{{ req.buyer_company }}</div>
                                            <div class="mt-0.5 inline-flex items-center gap-1 text-[11px] text-[#64748b]">
                                                <el-icon :size="11"><Location /></el-icon>
                                                <span>{{ req.destination }}</span>
                                            </div>
                                        </td>

                                        <!-- Coffee Spec -->
                                        <td class="py-3.5 px-4 align-top">
                                            <div class="font-semibold text-[#10261f]">{{ req.coffee_type }}</div>
                                            <div class="mt-0.5 text-[11px] text-[#64748b]">
                                                {{ req.screen_size }} · Min SCA {{ req.min_sca_score }}
                                            </div>
                                            <div v-if="req.certifications_required?.length" class="mt-1 flex flex-wrap gap-1">
                                                <span
                                                    v-for="cert in req.certifications_required"
                                                    :key="cert"
                                                    class="px-1.5 py-0.2 rounded bg-white border border-[#e2e8f0] text-[10px] font-medium text-[#475569]"
                                                >
                                                    {{ cert }}
                                                </span>
                                            </div>
                                        </td>

                                        <!-- Volume -->
                                        <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                            <div class="font-mono font-bold text-[#10261f]">{{ formatNumber(req.quantity_mt) }} MT</div>
                                            <div class="text-[11px] text-[#64748b]">{{ req.bags_60kg }} bags (60kg)</div>
                                        </td>

                                        <!-- Target Price & Incoterm -->
                                        <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                            <div class="font-mono font-bold text-[#10261f]">${{ req.target_price_usd_kg.toFixed(2) }} / kg</div>
                                            <div class="text-[11px] text-[#64748b]">{{ req.incoterm }}</div>
                                        </td>

                                        <!-- Shipment Window -->
                                        <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                            <div class="font-mono font-semibold text-[#10261f]">{{ formatDate(req.shipment_window) }}</div>
                                            <div class="text-[11px] text-[#64748b]">Target ETD</div>
                                        </td>

                                        <!-- Interactive Status Dropdown -->
                                        <td class="py-3.5 px-4 align-top whitespace-nowrap" @click.stop>
                                            <el-dropdown trigger="click" @command="(cmd) => updateRequestStatus(req, cmd)">
                                                <button
                                                    type="button"
                                                    class="px-2.5 py-1 rounded-md border text-[11px] font-bold inline-flex items-center gap-1.5 cursor-pointer transition"
                                                    :class="statusMeta[req.status]?.badgeClass || 'bg-white border-[#e2e8f0] text-[#334155]'"
                                                >
                                                    <span>{{ statusMeta[req.status]?.label || req.status }}</span>
                                                    <span class="text-[9px] opacity-70">▼</span>
                                                </button>
                                                <template #dropdown>
                                                    <el-dropdown-menu>
                                                        <el-dropdown-item
                                                            v-for="(meta, key) in statusMeta"
                                                            :key="key"
                                                            :command="key"
                                                        >
                                                            <span class="text-xs font-semibold">{{ meta.label }}</span>
                                                        </el-dropdown-item>
                                                    </el-dropdown-menu>
                                                </template>
                                            </el-dropdown>
                                        </td>

                                        <!-- Action -->
                                        <td class="py-3.5 px-6 align-top text-right whitespace-nowrap" @click.stop>
                                            <button
                                                type="button"
                                                class="px-2.5 py-1.5 rounded-lg bg-white border border-[#e2e8f0] hover:bg-[#f8fafc] text-[#10261f] text-xs font-semibold inline-flex items-center gap-1 transition cursor-pointer"
                                                @click="openRequestDetail(req)"
                                            >
                                                <el-icon :size="13"><View /></el-icon>
                                                <span>Inspect</span>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-else class="py-14 px-6 text-center">
                            <p class="text-xs font-medium text-[#64748b]">
                                No buyer requests match the current filter.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Buyer Request Inspection & Lot Allocation Modal -->
        <el-dialog
            v-model="detailOpen"
            width="540px"
            destroy-on-close
            align-center
            :show-close="false"
            class="cp-modal"
        >
            <template #header>
                <div v-if="activeRequest" class="cp-modal__head">
                    <div class="cp-modal__head-icon">
                        <el-icon :size="18"><OfficeBuilding /></el-icon>
                    </div>
                    <div class="cp-modal__head-text">
                        <div class="cp-modal__eyebrow">{{ activeRequest.reference }} · {{ activeRequest.destination }}</div>
                        <div class="cp-modal__title truncate">{{ activeRequest.buyer_company }}</div>
                    </div>
                    <button type="button" class="cp-modal__close" aria-label="Close" @click="detailOpen = false">
                        <el-icon :size="14"><Close /></el-icon>
                    </button>
                </div>
            </template>

            <div v-if="activeRequest" class="cp-modal__body">
                <!-- Status Switcher Strip -->
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#f1f5f9]">
                    <span class="text-xs font-semibold text-[#64748b]">Request Status</span>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="(meta, key) in statusMeta"
                            :key="key"
                            type="button"
                            class="px-2.5 py-1 rounded-md border text-[11px] font-semibold transition cursor-pointer"
                            :class="activeRequest.status === key
                                ? 'bg-[#10261f] border-[#10261f] text-white'
                                : 'bg-white border-[#e2e8f0] text-[#64748b] hover:text-[#10261f]'"
                            @click="updateRequestStatus(activeRequest, key)"
                        >
                            {{ meta.label }}
                        </button>
                    </div>
                </div>

                <!-- Commercial & Quality Specs -->
                <div class="rounded-xl bg-white border border-[#e2e8f0] p-4 flex flex-col gap-2.5 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[#64748b]">Coffee Grade & Origin</span>
                        <span class="font-bold text-[#10261f] text-right">{{ activeRequest.coffee_type }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[#64748b]">Screen & Quality Floor</span>
                        <span class="font-semibold text-[#10261f]">{{ activeRequest.screen_size }} · Min SCA {{ activeRequest.min_sca_score }} · Max {{ activeRequest.moisture_max }}% MC</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[#64748b]">Requested Volume</span>
                        <span class="font-mono font-bold text-[#10261f]">{{ formatNumber(activeRequest.quantity_mt) }} MT ({{ activeRequest.bags_60kg }} bags)</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[#64748b]">Indicative Offer</span>
                        <span class="font-mono font-bold text-[#10261f]">
                            ${{ activeRequest.target_price_usd_kg.toFixed(2) }}/kg {{ activeRequest.incoterm }}
                            ({{ formatCurrency(activeRequest.quantity_mt * 1000 * activeRequest.target_price_usd_kg) }})
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[#64748b]">Target Shipment</span>
                        <span class="font-mono font-semibold text-[#10261f]">{{ formatDate(activeRequest.shipment_window) }}</span>
                    </div>
                    <div v-if="activeRequest.certifications_required?.length" class="flex items-center justify-between gap-3">
                        <span class="text-[#64748b]">Compliance</span>
                        <div class="flex flex-wrap justify-end gap-1">
                            <span
                                v-for="cert in activeRequest.certifications_required"
                                :key="cert"
                                class="px-2 py-0.5 rounded bg-[#f0fdf4] border border-[#bbf7d0] text-[#15803d] text-[11px] font-semibold"
                            >
                                {{ cert }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Buyer Contact -->
                <div class="rounded-xl bg-white border border-[#e2e8f0] p-4 flex flex-col gap-2 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-1.5 text-[#64748b]">
                            <el-icon :size="13"><User /></el-icon>
                            <span>Buyer Contact</span>
                        </span>
                        <span class="font-bold text-[#10261f]">{{ activeRequest.buyer_contact }}</span>
                    </div>
                    <div v-if="activeRequest.buyer_email" class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-1.5 text-[#64748b]">
                            <el-icon :size="13"><Message /></el-icon>
                            <span>Email</span>
                        </span>
                        <a :href="`mailto:${activeRequest.buyer_email}`" class="font-semibold text-[#10261f] hover:underline">
                            {{ activeRequest.buyer_email }}
                        </a>
                    </div>
                    <div v-if="activeRequest.buyer_phone" class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-1.5 text-[#64748b]">
                            <el-icon :size="13"><Phone /></el-icon>
                            <span>Phone</span>
                        </span>
                        <a :href="`tel:${activeRequest.buyer_phone}`" class="font-mono font-semibold text-[#10261f] hover:underline">
                            {{ activeRequest.buyer_phone }}
                        </a>
                    </div>
                </div>

                <p v-if="activeRequest.notes" class="rounded-xl bg-[#f8fafc] border border-[#e2e8f0] p-3.5 text-xs text-[#475569] leading-relaxed">
                    {{ activeRequest.notes }}
                </p>
            </div>

            <template #footer>
                <div v-if="activeRequest" class="cp-modal__footer">
                    <button type="button" class="cp-btn-outline" @click="detailOpen = false">Close</button>
                    <a
                        v-if="activeRequest.buyer_email"
                        :href="`mailto:${activeRequest.buyer_email}?subject=Offer%20for%20${encodeURIComponent(activeRequest.reference)}`"
                        class="cp-btn-primary"
                    >
                        <el-icon><Message /></el-icon>
                        <span>Send Quote Email</span>
                    </a>
                </div>
            </template>
        </el-dialog>

        <!-- New Buyer Request Modal -->
        <el-dialog
            v-model="createOpen"
            width="560px"
            destroy-on-close
            align-center
            :show-close="false"
            class="cp-modal"
        >
            <template #header>
                <div class="cp-modal__head">
                    <div class="cp-modal__head-icon">
                        <el-icon :size="18"><Plus /></el-icon>
                    </div>
                    <div class="cp-modal__head-text">
                        <div class="cp-modal__eyebrow">Buyer Inquiries</div>
                        <div class="cp-modal__title">Log coffee buyer request</div>
                    </div>
                    <button type="button" class="cp-modal__close" aria-label="Close" @click="createOpen = false">
                        <el-icon :size="14"><Close /></el-icon>
                    </button>
                </div>
            </template>

            <div class="cp-modal__body">
                <div v-if="formError" class="rounded-lg bg-[#fef2f2] border border-[#fecaca] px-3 py-2 text-xs font-medium text-[#b91c1c]">
                    {{ formError }}
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">Buyer company</label>
                        <el-input v-model="draft.buyer_company" placeholder="e.g. Al Habtoor Specialty Roasters" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Destination port / city</label>
                        <el-input v-model="draft.destination" placeholder="e.g. Dubai, UAE" class="cp-input" />
                    </div>
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">Contact person</label>
                        <el-input v-model="draft.buyer_contact" placeholder="Full name" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Buyer email</label>
                        <el-input v-model="draft.buyer_email" placeholder="sourcing@buyer.com" class="cp-input" />
                    </div>
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">Coffee specification</label>
                        <el-input v-model="draft.coffee_type" placeholder="e.g. Uganda Arabica AA · Washed" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Screen & min SCA</label>
                        <el-input v-model="draft.screen_size" placeholder="Screen 18+" class="cp-input" />
                    </div>
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">Volume (Metric Tons)</label>
                        <el-input v-model="draft.quantity_mt" placeholder="18.0" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Target price (USD / kg)</label>
                        <el-input v-model="draft.target_price_usd_kg" placeholder="5.45" class="cp-input" />
                    </div>
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label">Incoterm</label>
                        <el-input v-model="draft.incoterm" placeholder="FOB Mombasa / CIF Jebel Ali" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Target shipment date</label>
                        <el-input v-model="draft.shipment_window" placeholder="YYYY-MM-DD" class="cp-input" />
                    </div>
                </div>

                <div class="cp-field">
                    <label class="cp-field__label">Required certifications</label>
                    <el-input v-model="draft.certifications_required" placeholder="EUDR Polygon Verified, Organic" class="cp-input" />
                </div>

                <div class="cp-field">
                    <label class="cp-field__label">Packaging & sample notes</label>
                    <el-input v-model="draft.notes" type="textarea" :rows="2" placeholder="GrainPro bags, green sample requirements, or traceability notes" class="cp-input" />
                </div>
            </div>

            <template #footer>
                <div class="cp-modal__footer">
                    <button type="button" class="cp-btn-outline" @click="createOpen = false">Cancel</button>
                    <button type="button" class="cp-btn-primary" @click="saveNewRequest">
                        <el-icon><Check /></el-icon>
                        <span>Save Request</span>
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
    text-decoration: none;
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
