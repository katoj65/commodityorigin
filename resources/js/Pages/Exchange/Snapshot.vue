<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight, Box, Shop,
    CircleCheck, TrendCharts, MapLocation,
    Ticket, Medal, Lock, Cpu, Coin,
    CaretTop, CaretBottom,
} from '@element-plus/icons-vue';
import OuterLayout from '@/Layouts/OuterLayout.vue';

const props = defineProps({
    analysis: { type: Object, default: () => ({}) },
    demand: { type: Object, default: () => ({}) },
    uganda: { type: Object, default: () => ({}) },
});

const u = computed(() => props.uganda ?? {});
const regions = computed(() => u.value.regions ?? []);
const regionDirectory = computed(() => u.value.region_directory ?? []);
const featuredLots = computed(() => u.value.featured ?? []);
const offers = computed(() => u.value.offers ?? []);
const rfqs = computed(() => u.value.rfqs ?? []);
const ledgerEvents = computed(() => u.value.ledger_events ?? []);

const totalLiveVolumeKg = computed(() =>
    regions.value.reduce((sum, r) => sum + Number(r.volume_kg ?? 0), 0)
);

const benchmarkAvgPrice = computed(() => {
    const priced = regions.value.filter((r) => r.average_price_per_kg != null);
    if (!priced.length) return null;
    return priced.reduce((sum, r) => sum + Number(r.average_price_per_kg), 0) / priced.length;
});

const maxRegionPrice = computed(() => {
    const prices = regions.value
        .map((r) => Number(r.average_price_per_kg ?? 0))
        .filter((p) => p > 0);
    return prices.length ? Math.max(...prices) : 0;
});

function priceBarWidth(price) {
    if (!price || !maxRegionPrice.value) return '0%';
    const pct = Math.min(100, Math.max(16, Math.round((Number(price) / maxRegionPrice.value) * 100)));
    return `${pct}%`;
}

/* Formatting helpers */
const fmtInt = (n) => (n ?? 0).toLocaleString();
const fmtKg = (n) => (n ?? 0).toLocaleString(undefined, { maximumFractionDigits: 0 });
const fmtPrice = (n) => (n === null || n === undefined) ? 'N/A' : `$${Number(n).toFixed(2)}`;
const fmtPct = (n) => (n === null || n === undefined) ? '0%' : `${n > 0 ? '+' : ''}${n}%`;
const demandTone = (tier) => ({ high: 'primary', medium: 'secondary', low: 'neutral' }[tier] ?? 'muted');
const demandLabel = (tier) => ({ high: 'High demand', medium: 'Active', low: 'Quiet' }[tier] ?? 'Standard');
const deltaTone = (pct) => (pct > 0 ? 'primary' : pct < 0 ? 'error' : 'neutral');
const qualityLabel = (score) => (score >= 85 ? 'Specialty' : score >= 75 ? 'Grade 1' : score >= 50 ? 'Standard' : 'Unrated');
const qualityTone = (score) => (score >= 85 ? 'primary' : score >= 75 ? 'secondary' : 'neutral');

/* Unified Exchange Board Tabs */
const activeBoardTab = ref('featured');
const boardTabs = computed(() => [
    { key: 'featured', label: 'Featured Lots', count: featuredLots.value.length, icon: Medal },
    { key: 'offers', label: 'Seller Offers', count: offers.value.length, icon: Shop },
    { key: 'rfqs', label: 'Buyer Requests', count: rfqs.value.length, icon: Ticket },
]);

/* Quality and verification checks */
const safeguards = [
    {
        icon: Medal,
        title: 'UCDA Licensed Sellers',
        body: 'Cooperatives and exporters are verified against Uganda Coffee Development Authority records.',
    },
    {
        icon: MapLocation,
        title: 'Mapped Farm Plots',
        body: 'GPS farm boundaries are recorded at cherry intake and screened for EUDR compliance.',
    },
    {
        icon: Cpu,
        title: 'Cupping & Moisture',
        body: 'Every lot includes screen size, moisture readings, and licensed Q-Grader cupping notes.',
    },
    {
        icon: Lock,
        title: 'Escrow Settlement',
        body: 'Buyer funds stay protected until pre-shipment inspection and export documents clear.',
    },
];

const toneText = {
    primary: 'text-[#10261f]',
    secondary: 'text-[#8a6522]',
    error: 'text-[#b91c1c]',
    neutral: 'text-[#131c18]',
    muted: 'text-[#66706a]',
};

const toneTagBg = {
    primary: 'bg-[#e6f0ea] text-[#10261f]',
    secondary: 'bg-[#f6ecd7] text-[#7c5818]',
    error: 'bg-[#fee2e2] text-[#b91c1c]',
    neutral: 'bg-[#f4f1ea] text-[#4a554f]',
    muted: 'bg-[#f4f1ea] text-[#66706a]',
};

const cardLift = 'shadow-[0_1px_3px_rgba(16,38,31,0.04),0_1px_2px_rgba(16,38,31,0.02)]';
const pillLift = 'shadow-[0_1px_2px_rgba(16,38,31,0.035)]';
</script>

<template>
    <OuterLayout title="Uganda Coffee Exchange · Bean Origin">
        <div class="wp-snapshot bg-[#faf8f4] text-[#131c18]">

            <!-- 1. LIVE MARKET TICKER -->
            <div class="w-full bg-[#091813] flex items-stretch overflow-hidden">
                <div class="shrink-0 flex items-center gap-2 pl-4 sm:pl-6 lg:pl-10 pr-4 bg-[#10261f]">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#d4af63] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-[#d4af63]"></span>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#d4af63]">Live</span>
                </div>
                <div class="flex-1 overflow-hidden">
                    <div class="wp-marquee flex items-center gap-8 font-mono text-[11px] whitespace-nowrap text-[#a3afa9] py-2.5 pl-6">
                        <template v-for="rep in 2" :key="rep">
                            <span class="text-[#faf8f4] font-semibold">Uganda Coffee Exchange</span>
                            <span>{{ fmtInt(u.total_listings) }} lots listed</span>
                            <span>{{ offers.length + rfqs.length }} open deals</span>
                            <template v-for="r in regions.slice(0, 5)" :key="rep + '-' + r.region">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="text-[#faf8f4] font-semibold">{{ r.region }}</span>
                                    <span>{{ fmtPrice(r.average_price_per_kg) }}/kg</span>
                                    <span
                                        v-if="r.price_delta_pct"
                                        class="font-semibold"
                                        :class="r.price_delta_pct < 0 ? 'text-[#fca5a5]' : 'text-[#86efac]'"
                                    >
                                        {{ fmtPct(r.price_delta_pct) }}
                                    </span>
                                </span>
                            </template>
                        </template>
                    </div>
                </div>
            </div>

            <!-- 2. COMPACT PAGE HEADER & SUMMARY STRIP -->
            <section class="w-full bg-white py-10 px-4 sm:px-6 lg:px-10">
                <div class="max-w-6xl mx-auto">
                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                        <div class="max-w-xl">
                            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#10261f]">
                                Uganda Coffee Exchange
                            </h1>
                            <p class="mt-2 text-sm text-[#4a554f] leading-relaxed">
                                Track regional asking prices, UCDA graded export lots, and live buyer requests across Uganda. Browse freely and sign in when you are ready to trade.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            <a
                                href="#exchange-board"
                                :class="pillLift"
                                class="px-4 py-2.5 rounded-xl bg-[#10261f] text-[#faf8f4] font-semibold text-xs hover:bg-[#18382c] transition inline-flex items-center gap-2 no-underline"
                            >
                                <span>Browse {{ fmtInt(u.total_listings) }} lots</span>
                                <el-icon :size="14"><ArrowRight /></el-icon>
                            </a>
                            <Link
                                :href="route('register')"
                                :class="pillLift"
                                class="px-4 py-2.5 rounded-xl bg-[#faf8f4] text-[#10261f] font-semibold text-xs hover:bg-[#f3efe8] transition inline-flex items-center gap-2 no-underline"
                            >
                                <span>Create account</span>
                            </Link>
                        </div>
                    </div>

                    <!-- Inline Market Metrics -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 mt-8">
                        <div :class="cardLift" class="px-4 py-3.5 rounded-xl bg-[#faf8f4] flex items-center gap-3">
                            <span :class="pillLift" class="w-8 h-8 rounded-lg bg-white text-[#10261f] flex items-center justify-center shrink-0">
                                <el-icon :size="15"><Box /></el-icon>
                            </span>
                            <div>
                                <div class="text-[11px] text-[#66706a]">Active lots</div>
                                <div class="text-lg font-extrabold font-mono tabular-nums text-[#10261f]">{{ fmtInt(u.total_listings) }}</div>
                            </div>
                        </div>

                        <div :class="cardLift" class="px-4 py-3.5 rounded-xl bg-[#faf8f4] flex items-center gap-3">
                            <span :class="pillLift" class="w-8 h-8 rounded-lg bg-white text-[#10261f] flex items-center justify-center shrink-0">
                                <el-icon :size="15"><TrendCharts /></el-icon>
                            </span>
                            <div>
                                <div class="text-[11px] text-[#66706a]">Listed volume</div>
                                <div class="text-lg font-extrabold font-mono tabular-nums text-[#10261f]">
                                    {{ fmtKg(totalLiveVolumeKg) }} <span class="text-xs font-normal text-[#66706a]">kg</span>
                                </div>
                            </div>
                        </div>

                        <div :class="cardLift" class="px-4 py-3.5 rounded-xl bg-[#faf8f4] flex items-center gap-3">
                            <span :class="pillLift" class="w-8 h-8 rounded-lg bg-white text-[#10261f] flex items-center justify-center shrink-0">
                                <el-icon :size="15"><Coin /></el-icon>
                            </span>
                            <div>
                                <div class="text-[11px] text-[#66706a]">District average</div>
                                <div class="text-lg font-extrabold font-mono tabular-nums text-[#10261f]">
                                    {{ fmtPrice(benchmarkAvgPrice) }}<span class="text-xs font-normal text-[#66706a]">/kg</span>
                                </div>
                            </div>
                        </div>

                        <div :class="cardLift" class="px-4 py-3.5 rounded-xl bg-[#faf8f4] flex items-center gap-3">
                            <span :class="pillLift" class="w-8 h-8 rounded-lg bg-white text-[#10261f] flex items-center justify-center shrink-0">
                                <el-icon :size="15"><Shop /></el-icon>
                            </span>
                            <div>
                                <div class="text-[11px] text-[#66706a]">Open deals</div>
                                <div class="text-lg font-extrabold font-mono tabular-nums text-[#10261f]">{{ offers.length + rfqs.length }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. REGIONAL PRICE BENCHMARKS -->
            <section class="w-full py-12 px-4 sm:px-6 lg:px-10">
                <div class="max-w-6xl mx-auto">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
                        <div>
                            <h2 class="text-xl font-extrabold text-[#10261f]">Regional Price Benchmarks</h2>
                            <p class="text-sm text-[#66706a] mt-0.5">Average asking prices, available supply, and buyer demand by district.</p>
                        </div>
                        <span v-if="benchmarkAvgPrice != null" :class="pillLift" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white text-xs font-mono text-[#4a554f]">
                            <span>Uganda avg:</span>
                            <strong class="text-[#10261f]">{{ fmtPrice(benchmarkAvgPrice) }}/kg</strong>
                        </span>
                    </div>

                    <div :class="cardLift" class="rounded-2xl bg-white overflow-hidden">
                        <table class="w-full text-left text-sm text-[#131c18] border-collapse">
                            <thead class="bg-[#f6f3ec] text-[11px] uppercase font-semibold text-[#66706a] tracking-wider">
                                <tr>
                                    <th class="py-3.5 px-4 sm:px-5">District</th>
                                    <th class="py-3.5 px-4 hidden md:table-cell">Representative Lot</th>
                                    <th class="py-3.5 px-4 text-right">Avg Price</th>
                                    <th class="py-3.5 px-4 text-right hidden sm:table-cell">Supply</th>
                                    <th class="py-3.5 px-4 sm:px-5 text-right">Demand</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="row in regions"
                                    :key="row.region"
                                    class="odd:bg-white even:bg-[#faf8f4]/70 hover:bg-[#f3efe8]/70 transition-colors"
                                >
                                    <td class="py-3.5 px-4 sm:px-5 align-middle">
                                        <div class="flex items-center gap-2.5">
                                            <span :class="pillLift" class="w-7 h-7 rounded-lg bg-[#faf8f4] text-[#10261f] inline-flex items-center justify-center shrink-0">
                                                <el-icon :size="13"><MapLocation /></el-icon>
                                            </span>
                                            <div class="min-w-0">
                                                <div class="font-bold text-[#10261f] truncate">{{ row.region }}</div>
                                                <div class="text-[11px] text-[#66706a] font-mono md:hidden truncate">
                                                    {{ row.listings }} lot{{ row.listings === 1 ? '' : 's' }} · {{ fmtKg(row.volume_kg) }} kg
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4 align-middle hidden md:table-cell">
                                        <div class="font-medium text-[#131c18] truncate max-w-[260px]">{{ row.sample_title }}</div>
                                        <div class="text-xs text-[#66706a] font-mono mt-0.5">
                                            {{ row.sample_process }} · Score {{ row.top_quality_score ?? 'N/A' }}
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4 text-right align-middle font-mono tabular-nums">
                                        <div class="flex items-center justify-end gap-2">
                                            <span
                                                v-if="row.price_delta_pct != null"
                                                class="inline-flex items-center gap-0.5 text-[11px] font-semibold"
                                                :class="toneText[deltaTone(row.price_delta_pct)]"
                                            >
                                                <el-icon v-if="row.price_delta_pct > 0" :size="11"><CaretTop /></el-icon>
                                                <el-icon v-else-if="row.price_delta_pct < 0" :size="11"><CaretBottom /></el-icon>
                                                <span>{{ fmtPct(row.price_delta_pct) }}</span>
                                            </span>
                                            <span class="font-bold text-[#10261f]">
                                                {{ fmtPrice(row.average_price_per_kg) }}<span class="text-xs font-normal text-[#66706a]">/kg</span>
                                            </span>
                                        </div>
                                        <div class="mt-1.5 ml-auto w-20 h-1 rounded-full bg-[#f4f1ea] overflow-hidden">
                                            <div
                                                class="h-full rounded-full bg-[#10261f]/75"
                                                :style="{ width: priceBarWidth(row.average_price_per_kg) }"
                                            ></div>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4 text-right align-middle font-mono tabular-nums hidden sm:table-cell">
                                        <div class="text-xs font-semibold text-[#131c18]">{{ fmtKg(row.volume_kg) }} kg</div>
                                        <div class="text-[11px] text-[#66706a]">{{ row.listings }} lot{{ row.listings === 1 ? '' : 's' }}</div>
                                    </td>

                                    <td class="py-3.5 px-4 sm:px-5 text-right align-middle">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold whitespace-nowrap" :class="toneTagBg[demandTone(row.demand)]">
                                            {{ demandLabel(row.demand) }}
                                        </span>
                                    </td>
                                </tr>

                                <tr v-if="regions.length === 0">
                                    <td colspan="5" class="py-10 px-5 text-center text-sm text-[#66706a]">
                                        No live Ugandan listings yet. District benchmarks appear automatically once lots are published.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- 4. UNIFIED LIVE EXCHANGE BOARD -->
            <section id="exchange-board" class="w-full bg-white py-12 px-4 sm:px-6 lg:px-10 scroll-mt-20">
                <div class="max-w-6xl mx-auto">
                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
                        <div>
                            <h2 class="text-xl font-extrabold text-[#10261f]">Live Exchange Board</h2>
                            <p class="text-sm text-[#66706a] mt-0.5">Graded Ugandan lots, direct seller offers, and active buyer requests.</p>
                        </div>

                        <div :class="pillLift" class="inline-flex items-center gap-1 p-1 bg-[#faf8f4] rounded-xl self-start md:self-auto">
                            <button
                                v-for="tab in boardTabs"
                                :key="tab.key"
                                type="button"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 cursor-pointer"
                                :class="activeBoardTab === tab.key ? 'bg-[#10261f] text-[#faf8f4]' : 'text-[#66706a] hover:text-[#10261f]'"
                                @click="activeBoardTab = tab.key"
                            >
                                <el-icon :size="13"><component :is="tab.icon" /></el-icon>
                                <span>{{ tab.label }} ({{ tab.count }})</span>
                            </button>
                        </div>
                    </div>

                    <!-- TAB A: FEATURED LOTS TABLE -->
                    <div v-if="activeBoardTab === 'featured'" :class="cardLift" class="rounded-2xl bg-white overflow-hidden">
                        <table class="w-full text-left text-sm text-[#131c18] border-collapse">
                            <thead class="bg-[#f6f3ec] text-[11px] uppercase font-semibold text-[#66706a] tracking-wider">
                                <tr>
                                    <th class="py-3.5 px-4 sm:px-5">Lot &amp; Origin</th>
                                    <th class="py-3.5 px-4 hidden md:table-cell">Grade &amp; Process</th>
                                    <th class="py-3.5 px-4 text-right hidden sm:table-cell">Volume</th>
                                    <th class="py-3.5 px-4 text-right">Asking</th>
                                    <th class="py-3.5 px-4 sm:px-5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="lot in featuredLots"
                                    :key="lot.code"
                                    class="odd:bg-white even:bg-[#faf8f4]/70 hover:bg-[#f3efe8]/70 transition-colors"
                                >
                                    <td class="py-3.5 px-4 sm:px-5 align-middle">
                                        <div class="font-bold text-[#10261f]">{{ lot.title }}</div>
                                        <div class="flex flex-wrap items-center gap-2 mt-0.5 text-xs text-[#66706a]">
                                            <span class="font-mono">{{ lot.code }}</span>
                                            <span>·</span>
                                            <span class="inline-flex items-center gap-1">
                                                <el-icon :size="11" class="text-[#8a6522]"><MapLocation /></el-icon>
                                                {{ lot.region }}
                                            </span>
                                            <span class="sm:hidden font-mono">· {{ fmtKg(lot.volume_kg) }} kg</span>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4 align-middle hidden md:table-cell">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold" :class="toneTagBg[qualityTone(lot.quality_score)]">
                                                {{ qualityLabel(lot.quality_score) }} · {{ lot.quality_score }}
                                            </span>
                                            <span :class="pillLift" class="px-2 py-0.5 rounded-md bg-[#faf8f4] text-[#4a554f] text-[11px] font-medium capitalize">
                                                {{ lot.process ?? 'Processed' }}
                                            </span>
                                            <span
                                                v-for="b in (lot.badges ?? []).slice(0, 2)"
                                                :key="b"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#e6f0ea] text-[#10261f] text-[10px] font-semibold"
                                            >
                                                <el-icon :size="9"><CircleCheck /></el-icon>{{ b }}
                                            </span>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4 text-right align-middle font-mono tabular-nums hidden sm:table-cell">
                                        <div class="text-xs font-semibold text-[#131c18]">{{ fmtKg(lot.volume_kg) }} kg</div>
                                        <div class="text-[11px] text-[#66706a]">{{ lot.target_market ?? 'Domestic' }}</div>
                                    </td>

                                    <td class="py-3.5 px-4 text-right align-middle font-mono tabular-nums">
                                        <span class="font-bold text-[#10261f]">{{ fmtPrice(lot.price_per_kg) }}</span>
                                        <span class="text-xs text-[#66706a]">/kg</span>
                                    </td>

                                    <td class="py-3.5 px-4 sm:px-5 text-right align-middle">
                                        <Link
                                            :href="route('login')"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#10261f] hover:bg-[#18382c] text-[#faf8f4] text-xs font-semibold transition no-underline whitespace-nowrap"
                                        >
                                            <el-icon :size="11"><Lock /></el-icon>
                                            <span>Make offer</span>
                                        </Link>
                                    </td>
                                </tr>

                                <tr v-if="featuredLots.length === 0">
                                    <td colspan="5" class="py-10 px-5 text-center text-sm text-[#66706a]">
                                        No live Ugandan lots available right now. Check back soon.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- TAB B: SELLER OFFERS TABLE -->
                    <div v-else-if="activeBoardTab === 'offers'" :class="cardLift" class="rounded-2xl bg-white overflow-hidden">
                        <table class="w-full text-left text-sm text-[#131c18] border-collapse">
                            <thead class="bg-[#f6f3ec] text-[11px] uppercase font-semibold text-[#66706a] tracking-wider">
                                <tr>
                                    <th class="py-3.5 px-4 sm:px-5">Offer</th>
                                    <th class="py-3.5 px-4 hidden md:table-cell">Terms</th>
                                    <th class="py-3.5 px-4 text-right hidden sm:table-cell">Volume</th>
                                    <th class="py-3.5 px-4 text-right">Indicative</th>
                                    <th class="py-3.5 px-4 sm:px-5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="o in offers"
                                    :key="o.code"
                                    class="odd:bg-white even:bg-[#faf8f4]/70 hover:bg-[#f3efe8]/70 transition-colors"
                                >
                                    <td class="py-3.5 px-4 sm:px-5 align-middle">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded bg-[#e6f0ea] text-[#10261f] font-mono font-bold text-[10px]">{{ o.tag }}</span>
                                            <span class="font-bold text-[#10261f]">{{ o.title }}</span>
                                        </div>
                                        <div class="text-xs text-[#66706a] mt-0.5">
                                            <span class="font-mono">{{ o.code }}</span> · {{ o.sub }}
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4 align-middle font-mono text-xs text-[#4a554f] hidden md:table-cell">
                                        {{ o.incoterm }}
                                    </td>

                                    <td class="py-3.5 px-4 text-right align-middle font-mono tabular-nums text-xs font-semibold hidden sm:table-cell">
                                        {{ fmtKg(o.volume_kg) }} kg
                                    </td>

                                    <td class="py-3.5 px-4 text-right align-middle font-mono tabular-nums">
                                        <span class="font-bold text-[#10261f]">{{ fmtPrice(o.price_per_kg) }}</span>
                                        <span class="text-xs text-[#66706a]">/kg</span>
                                    </td>

                                    <td class="py-3.5 px-4 sm:px-5 text-right align-middle">
                                        <Link
                                            :href="route('login')"
                                            :class="pillLift"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#faf8f4] hover:bg-[#f3efe8] text-[#10261f] text-xs font-semibold transition no-underline whitespace-nowrap"
                                        >
                                            <el-icon :size="11"><Lock /></el-icon>
                                            <span>Inspect</span>
                                        </Link>
                                    </td>
                                </tr>

                                <tr v-if="offers.length === 0">
                                    <td colspan="5" class="py-10 px-5 text-center text-sm text-[#66706a]">
                                        No open seller offers at this time.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- TAB C: BUYER RFQs TABLE -->
                    <div v-else :class="cardLift" class="rounded-2xl bg-white overflow-hidden">
                        <table class="w-full text-left text-sm text-[#131c18] border-collapse">
                            <thead class="bg-[#f6f3ec] text-[11px] uppercase font-semibold text-[#66706a] tracking-wider">
                                <tr>
                                    <th class="py-3.5 px-4 sm:px-5">Buyer Request</th>
                                    <th class="py-3.5 px-4 hidden md:table-cell">Route &amp; Terms</th>
                                    <th class="py-3.5 px-4 text-right hidden sm:table-cell">Quantity</th>
                                    <th class="py-3.5 px-4 text-right">Target Price</th>
                                    <th class="py-3.5 px-4 sm:px-5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="r in rfqs"
                                    :key="r.code"
                                    class="odd:bg-white even:bg-[#faf8f4]/70 hover:bg-[#f3efe8]/70 transition-colors"
                                >
                                    <td class="py-3.5 px-4 sm:px-5 align-middle">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded bg-[#f6ecd7] text-[#7c5818] font-mono font-bold text-[10px]">{{ r.tag }}</span>
                                            <span class="font-bold text-[#10261f]">{{ r.title }}</span>
                                        </div>
                                        <div class="text-xs text-[#66706a] mt-0.5">
                                            <span class="font-mono">{{ r.code }}</span> · {{ r.buyer }}
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4 align-middle text-xs text-[#4a554f] hidden md:table-cell">
                                        <div>{{ r.origin }} to {{ r.destination }}</div>
                                        <div class="font-mono text-[11px] text-[#66706a]">{{ r.incoterm }}</div>
                                    </td>

                                    <td class="py-3.5 px-4 text-right align-middle font-mono tabular-nums text-xs font-semibold hidden sm:table-cell">
                                        {{ fmtKg(r.quantity_kg) }} kg
                                    </td>

                                    <td class="py-3.5 px-4 text-right align-middle font-mono tabular-nums">
                                        <span class="font-bold text-[#10261f]">{{ fmtPrice(r.price_per_kg) }}</span>
                                        <span v-if="r.price_per_kg" class="text-xs text-[#66706a]">/kg</span>
                                    </td>

                                    <td class="py-3.5 px-4 sm:px-5 text-right align-middle">
                                        <Link
                                            :href="route('login')"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#10261f] hover:bg-[#18382c] text-[#faf8f4] text-xs font-semibold transition no-underline whitespace-nowrap"
                                        >
                                            <el-icon :size="11"><Lock /></el-icon>
                                            <span>Quote</span>
                                        </Link>
                                    </td>
                                </tr>

                                <tr v-if="rfqs.length === 0">
                                    <td colspan="5" class="py-10 px-5 text-center text-sm text-[#66706a]">
                                        No open buyer requests at the moment.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-[#66706a]">
                        <span>Sign in to access full cupping reports, farm GPS maps, and verified seller profiles.</span>
                        <Link
                            :href="route('login')"
                            class="inline-flex items-center gap-1.5 font-bold text-[#10261f] hover:underline no-underline"
                        >
                            <span>View all {{ fmtInt(u.total_listings) }} Uganda lots</span>
                            <el-icon :size="13"><ArrowRight /></el-icon>
                        </Link>
                    </div>
                </div>
            </section>

            <!-- 5. GROWING DISTRICTS & RECENT ACTIVITY -->
            <section class="w-full py-12 px-4 sm:px-6 lg:px-10">
                <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <!-- Left: Growing Districts Directory (7 cols) -->
                    <div class="lg:col-span-7">
                        <div class="mb-5">
                            <h2 class="text-lg font-extrabold text-[#10261f]">Growing Districts</h2>
                            <p class="text-xs text-[#66706a] mt-0.5">Tracked coffee regions and live listing status across Uganda.</p>
                        </div>

                        <div :class="cardLift" class="rounded-2xl bg-white overflow-hidden">
                            <table class="w-full text-left text-xs text-[#131c18] border-collapse">
                                <thead class="bg-[#f6f3ec] text-[10.5px] uppercase font-semibold text-[#66706a] tracking-wider">
                                    <tr>
                                        <th class="py-3 px-4">District</th>
                                        <th class="py-3 px-4 text-right">Lots</th>
                                        <th class="py-3 px-4 text-right">Avg Price</th>
                                        <th class="py-3 px-4 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="r in regionDirectory"
                                        :key="r.region"
                                        class="odd:bg-white even:bg-[#faf8f4]/70 hover:bg-[#f3efe8]/70 transition-colors"
                                    >
                                        <td class="py-3 px-4 font-bold text-[#10261f]">
                                            <div>{{ r.region }}</div>
                                            <div v-if="r.top_badge" class="text-[10.5px] font-normal text-[#18382c]">{{ r.top_badge }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono tabular-nums text-[#4a554f]">
                                            {{ r.listings ?? 0 }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono tabular-nums font-semibold text-[#10261f]">
                                            {{ fmtPrice(r.average_price_per_kg) }}<span v-if="r.average_price_per_kg != null" class="font-normal text-[#66706a]">/kg</span>
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-semibold" :class="toneTagBg[demandTone(r.demand)]">
                                                {{ demandLabel(r.demand) }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr v-if="regionDirectory.length === 0">
                                        <td colspan="4" class="py-8 px-4 text-center text-[#66706a]">No growing regions registered yet.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Right: Recent Activity Log (5 cols) -->
                    <div class="lg:col-span-5">
                        <div class="flex items-center justify-between mb-5">
                            <div>
                                <h2 class="text-lg font-extrabold text-[#10261f]">Recent Activity</h2>
                                <p class="text-xs text-[#66706a] mt-0.5">Latest lot updates on the exchange floor.</p>
                            </div>
                            <span :class="pillLift" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white text-[11px] font-mono text-[#4a554f]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#10261f] animate-pulse"></span>
                                <span>Live</span>
                            </span>
                        </div>

                        <div :class="cardLift" class="rounded-2xl bg-white overflow-hidden font-mono text-xs">
                            <div
                                v-for="e in ledgerEvents"
                                :key="e.text"
                                class="px-4 py-3 odd:bg-white even:bg-[#faf8f4]/70 hover:bg-[#faf8f4] transition-colors flex items-start justify-between gap-3"
                            >
                                <div class="min-w-0">
                                    <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold mb-1" :class="toneTagBg.primary">
                                        {{ e.tag }}
                                    </span>
                                    <div class="text-[#131c18] font-sans text-xs font-medium leading-snug">{{ e.text }}</div>
                                </div>
                                <div class="text-right text-[10.5px] text-[#66706a] shrink-0">
                                    <div>{{ e.time }}</div>
                                    <div v-if="e.meta">{{ e.meta }}</div>
                                </div>
                            </div>

                            <div v-if="ledgerEvents.length === 0" class="py-8 px-4 text-center font-sans text-xs text-[#66706a]">
                                No recent activity recorded yet.
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 6. VERIFICATION STANDARDS -->
            <section class="w-full bg-white py-12 px-4 sm:px-6 lg:px-10">
                <div class="max-w-6xl mx-auto">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
                        <div>
                            <h2 class="text-lg font-extrabold text-[#10261f]">How Every Lot Is Verified</h2>
                            <p class="text-xs text-[#66706a] mt-0.5">Standard checks attached to every lot before publication.</p>
                        </div>
                        <Link
                            :href="route('how-it-works.index')"
                            class="text-xs font-bold text-[#10261f] hover:underline inline-flex items-center gap-1 no-underline"
                        >
                            <span>Read full specification</span>
                            <el-icon :size="13"><ArrowRight /></el-icon>
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div
                            v-for="p in safeguards"
                            :key="p.title"
                            :class="cardLift"
                            class="p-4 rounded-xl bg-[#faf8f4] flex items-start gap-3"
                        >
                            <span :class="pillLift" class="w-8 h-8 rounded-lg bg-[#e6f0ea] text-[#10261f] flex items-center justify-center shrink-0 mt-0.5">
                                <el-icon :size="15"><component :is="p.icon" /></el-icon>
                            </span>
                            <div>
                                <h3 class="font-bold text-xs text-[#10261f]">{{ p.title }}</h3>
                                <p class="text-xs text-[#4a554f] mt-1 leading-relaxed">{{ p.body }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </div>
    </OuterLayout>
</template>

<style scoped>
@keyframes wp-marquee {
    from { transform: translateX(0); }
    to { transform: translateX(-50%); }
}
.wp-marquee {
    width: max-content;
    animation: wp-marquee 34s linear infinite;
}
.wp-marquee:hover {
    animation-play-state: paused;
}
@media (prefers-reduced-motion: reduce) {
    .wp-marquee {
        animation: none;
    }
}
</style>
