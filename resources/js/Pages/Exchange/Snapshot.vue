<script setup>
/* Public, no-login Exchange Snapshot — now scoped entirely to Ugandan
   coffee. Every "items for display" section (benchmarks, featured lots,
   live offers, buyer RFQs, region explorer, ledger events) is driven by
   the real `uganda` data bundle from ExchangeSnapshotController (backed by
   MarketService::ugandaSnapshot(), itself reading the live `markets`/
   `lots`/`lot_requests` tables) — nothing in those sections is invented.
   Only the structural/process sections (traceability steps, pillars, how
   it works) stay as static illustrative copy, same convention as the
   sibling OuterLayout pages: plain Tailwind + literal hex arbitrary
   values, no scoped <style> block beyond the marquee keyframes, el-icon
   from @element-plus/icons-vue. */
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    ArrowDown, ArrowRight, Box, Shop, Connection,
    CircleCheck, TrendCharts, MapLocation,
    DataLine, Ticket, Medal, Lock, Cpu, Coin,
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

/* ── Formatting / tone helpers ──────────────────────────────────────── */
const fmtInt = (n) => (n ?? 0).toLocaleString();
const fmtKg = (n) => (n ?? 0).toLocaleString(undefined, { maximumFractionDigits: 0 });
const fmtPrice = (n) => (n === null || n === undefined) ? 'N/A' : `$${Number(n).toFixed(2)}`;
const fmtPct = (n) => (n === null || n === undefined) ? 'N/A' : `${n > 0 ? '+' : ''}${n}%`;
const demandTone = (tier) => ({ high: 'primary', medium: 'secondary', low: 'neutral' }[tier] ?? 'muted');
const demandLabel = (tier) => ({ high: 'High Demand', medium: 'Active Sourcing', low: 'Limited Demand' }[tier] ?? 'Unspecified');
const deltaTone = (pct) => (pct > 0 ? 'primary' : pct < 0 ? 'error' : 'neutral');
const qualityLabel = (score) => (score >= 85 ? 'Excellent' : score >= 75 ? 'Good' : score >= 50 ? 'Fair' : 'Unrated');
const qualityTone = (score) => (score >= 85 ? 'primary' : score >= 75 ? 'secondary' : 'neutral');

/* ── Live market opportunities ──────────────────────────────────────── */
const opportunityTabs = computed(() => [
    { key: 'offers', label: 'Live Offers', count: offers.value.length, icon: Shop },
    { key: 'rfqs', label: 'Buyer RFQs', count: rfqs.value.length, icon: Ticket },
]);
const activeOppTab = ref('offers');

/* ── Traceability, farm to shipment ─────────────────────────────────── */
const traceSteps = [
    { n: 1, title: 'Farm Mapped', note: 'Verified by satellite, zero deforestation' },
    { n: 2, title: 'Cherry Collected', note: 'Weighed and logged at the farm' },
    { n: 3, title: 'Milled & Graded', note: 'Checked for defects at the mill' },
    { n: 4, title: 'Lot Registered', note: 'Given an ID and a cupping score' },
    { n: 5, title: 'Matched to Buyer', note: 'Sold at a fair, visible price' },
    { n: 6, title: 'Paid & Shipped', note: 'Released once documents clear' },
];
const pillars = [
    { icon: Medal, title: 'Verified Sellers', body: "Every seller is registered with Uganda's Coffee Development Authority (UCDA), so their export certificates and grower credentials are real." },
    { icon: MapLocation, title: 'Mapped Farms', body: "We map every farm by satellite and check it against EU deforestation cutoff dates, so you know exactly where your coffee came from." },
    { icon: Cpu, title: 'Lab-Tested Quality', body: 'Licensed Q-Graders score each lot for cupping quality, moisture, and screen size against SCA standards.' },
    { icon: Lock, title: 'Secure Payments', body: 'Your money stays in escrow until the coffee passes inspection and the shipping paperwork checks out.' },
];

/* ── How the exchange works ─────────────────────────────────────────── */
const howItWorks = [
    { n: '01', title: 'Discover', body: 'Browse verified Ugandan lots and see real prices and demand across every region.' },
    { n: '02', title: 'Evaluate', body: 'Check cupping scores, moisture readings, farm maps, and mill certificates.' },
    { n: '03', title: 'Connect', body: 'Respond to a live offer, or send a request straight to a verified cooperative or mill.' },
    { n: '04', title: 'Trade', body: 'Sign a binding agreement, backed by secure escrow from start to finish.' },
    { n: '05', title: 'Fulfil', body: 'Track loading, certification, and clearance all the way to port.' },
];

const toneText = { primary: 'text-[#0d631b]', secondary: 'text-[#b45309]', tertiary: 'text-[#1e40af]', error: 'text-[#b91c1c]', neutral: 'text-[#181d17]', muted: 'text-[#6b7568]' };
const toneBg = { primary: 'bg-[#0d631b]', secondary: 'bg-[#b45309]', tertiary: 'bg-[#1e40af]', error: 'bg-[#b91c1c]', neutral: 'bg-[#9ca69a]', muted: 'bg-[#d8ded3]' };
const toneTagBg = { primary: 'bg-[#e6f4ee] text-[#0d631b]', secondary: 'bg-[#fdecd3] text-[#b45309]', tertiary: 'bg-[#e0e7ff] text-[#1e40af]', error: 'bg-[#fee2e2] text-[#b91c1c]', neutral: 'bg-[#eef1ec] text-[#40493d]', muted: 'bg-[#eef1ec] text-[#6b7568]' };
</script>

<template>
    <OuterLayout title="Bean Origin Exchange · Uganda">
        <div class="wp-snapshot bg-white">

            <!-- 1. LIVE MARKET STATUS BAR -->
            <section class="w-full bg-[#121611] flex items-stretch overflow-hidden">
                <div class="shrink-0 flex items-center gap-2 pl-4 sm:pl-6 lg:pl-12 pr-4 sm:pr-6 bg-[#0d631b]">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-white">Live</span>
                </div>
                <div class="flex-1 overflow-hidden">
                    <div class="wp-marquee flex items-center gap-10 font-mono text-[11px] whitespace-nowrap text-[#8b9686] py-2.5 pl-6">
                        <template v-for="rep in 2" :key="rep">
                            <span class="inline-flex items-center gap-2">
                                <span class="text-white font-semibold">Bean Origin Exchange</span>
                                <span>Uganda Market Open</span>
                            </span>
                            <span class="text-[#3a4435]">•</span>
                            <span><span class="text-white font-semibold">{{ fmtInt(u.total_listings) }}</span> Uganda Lots Live</span>
                            <span class="text-[#3a4435]">•</span>
                            <span><span class="text-white font-semibold">{{ offers.length + rfqs.length }}</span> Open Opportunities</span>
                            <span class="text-[#3a4435]">•</span>
                            <template v-for="r in regions.slice(0, 5)" :key="rep + '-' + r.region">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="text-white font-semibold">{{ r.region }}</span>
                                    <span>{{ fmtPrice(r.average_price_per_kg) }}/kg</span>
                                    <span v-if="r.price_delta_pct" class="font-bold inline-flex items-center gap-0.5" :class="r.price_delta_pct < 0 ? 'text-[#ff8178]' : 'text-[#a3f69c]'">{{ r.price_delta_pct < 0 ? '▼' : '▲' }} {{ fmtPct(r.price_delta_pct) }} vs avg</span>
                                </span>
                                <span class="text-[#3a4435]">•</span>
                            </template>
                        </template>
                    </div>
                </div>
            </section>

            <!-- 2. HERO -->
            <section class="w-full bg-[#f7fbf0] py-14 lg:py-20 px-4 sm:px-6 lg:px-12">
                <div class="max-w-5xl mx-auto flex flex-col items-center text-center">
                    <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-[#181d17] max-w-4xl leading-[1.15]">
                        Discover Uganda's <span class="text-[#0d631b]">Coffee Market</span>
                    </h1>
                    <p class="mt-6 text-base sm:text-lg text-[#6b7568] max-w-2xl leading-relaxed">
                        Browse traceable coffee lots from Bugisu, Mount Elgon, Kapchorwa, Rwenzori, and West Nile, with real UCDA-graded pricing and live market data in one place.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                        <a href="#featured-lots" class="px-6 py-3.5 rounded-xl bg-[#0d631b] text-white font-semibold text-sm hover:bg-[#0a4f15] transition flex items-center gap-2 no-underline">
                            <span>Explore Coffee Lots</span>
                            <el-icon :size="16"><ArrowDown /></el-icon>
                        </a>
                        <Link :href="route('register')" class="px-6 py-3.5 rounded-xl bg-white border border-[#e2e8e0] text-[#181d17] font-semibold text-sm hover:bg-[#f0f4ee] transition flex items-center gap-2 no-underline">
                            <span>Create Free Account</span>
                            <el-icon :size="16"><ArrowRight /></el-icon>
                        </Link>
                    </div>
                    <p class="mt-3 text-xs text-[#6b7568] font-medium">No account needed to browse. Sign up only when you're ready to trade.</p>
                </div>
            </section>

            <!-- 3. UGANDA COFFEE PRICE BENCHMARKS -->
            <section class="w-full bg-[#f7fbf0] py-16 px-4 sm:px-6 lg:px-12">
                <div class="max-w-7xl mx-auto">
                    <div class="mb-8">
                        <h2 class="text-2xl lg:text-3xl font-extrabold text-[#181d17]">Uganda Coffee Price Benchmarks</h2>
                        <p class="text-sm text-[#6b7568] mt-1">See how prices and demand compare across Uganda's coffee-growing districts, updated live.</p>
                    </div>
                    <div class="w-full overflow-x-auto rounded-xl bg-white">
                        <table class="w-full text-left text-sm text-[#181d17]">
                            <thead class="bg-[#f0f4ee] text-xs uppercase font-semibold text-[#6b7568] tracking-wider">
                                <tr>
                                    <th class="py-3.5 px-4"><span class="inline-flex items-center gap-1.5"><el-icon :size="13"><MapLocation /></el-icon>Region</span></th>
                                    <th class="py-3.5 px-4"><span class="inline-flex items-center gap-1.5"><el-icon :size="13"><Box /></el-icon>Sample Lot</span></th>
                                    <th class="py-3.5 px-4 text-right"><span class="inline-flex items-center justify-end gap-1.5"><el-icon :size="13"><Coin /></el-icon>Price</span></th>
                                    <th class="py-3.5 px-4 text-right"><span class="inline-flex items-center justify-end gap-1.5"><el-icon :size="13"><TrendCharts /></el-icon>vs UG Avg</span></th>
                                    <th class="py-3.5 px-4 text-right"><span class="inline-flex items-center justify-end gap-1.5"><el-icon :size="13"><DataLine /></el-icon>Volume</span></th>
                                    <th class="py-3.5 px-4 text-right"><span class="inline-flex items-center justify-end gap-1.5"><el-icon :size="13"><Medal /></el-icon>Quality</span></th>
                                    <th class="py-3.5 px-4 text-center"><span class="inline-flex items-center justify-center gap-1.5"><el-icon :size="13"><CircleCheck /></el-icon>Liquidity</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in regions" :key="row.region" class="border-t border-[#f0f4ee] hover:bg-[#f7fbf0] transition-colors">
                                    <td class="py-4 px-4 font-semibold">{{ row.region }}</td>
                                    <td class="py-4 px-4">
                                        <span>{{ row.sample_title }}</span>
                                        <span class="block text-xs font-normal text-[#6b7568] font-mono">{{ row.listings }} listing{{ row.listings === 1 ? '' : 's' }} · {{ row.sample_process }}</span>
                                    </td>
                                    <td class="py-4 px-4 text-right font-mono font-bold text-base">{{ fmtPrice(row.average_price_per_kg) }} <span class="text-xs font-normal text-[#6b7568]">/ kg</span></td>
                                    <td class="py-4 px-4 text-right font-mono font-semibold" :class="toneText[deltaTone(row.price_delta_pct)]">{{ fmtPct(row.price_delta_pct) }} {{ row.price_delta_pct > 0 ? '▲' : row.price_delta_pct < 0 ? '▼' : '' }}</td>
                                    <td class="py-4 px-4 text-right font-mono text-xs text-[#6b7568]">{{ fmtKg(row.volume_kg) }} kg</td>
                                    <td class="py-4 px-4 text-right font-mono text-xs text-[#6b7568]">{{ row.top_quality_score }}</td>
                                    <td class="py-4 px-4 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium font-mono" :class="toneTagBg[demandTone(row.demand)]">{{ demandLabel(row.demand) }}</span>
                                    </td>
                                </tr>
                                <tr v-if="regions.length === 0">
                                    <td colspan="7" class="py-8 px-4 text-center text-sm text-[#6b7568]">No live Ugandan listings yet. Benchmarks will appear here once sellers list coffee.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- 5. FEATURED SINGLE-ORIGIN LOTS -->
            <section id="featured-lots" class="w-full bg-white py-16 px-4 sm:px-6 lg:px-12 scroll-mt-20">
                <div class="max-w-7xl mx-auto">
                    <div class="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-3">
                        <div>
                            <h2 class="text-2xl lg:text-3xl font-extrabold text-[#181d17]">Featured Ugandan Lots</h2>
                            <p class="text-sm text-[#6b7568] mt-1">Our best-cupped lots available right now, ranked by quality score.</p>
                        </div>
                        <span class="text-xs font-mono text-[#6b7568]">Showing {{ featuredLots.length }} of {{ fmtInt(u.total_listings) }} live Uganda lots</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div v-for="lot in featuredLots" :key="lot.code" class="rounded-xl bg-white shadow-sm p-4 flex flex-col hover:shadow-md transition">
                            <!-- Region + quality rating -->
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-[#6b7568]">
                                    <el-icon :size="11" class="text-[#9ca69a]"><MapLocation /></el-icon>
                                    {{ lot.region }}, Uganda
                                </span>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-bold shrink-0" :class="toneTagBg[qualityTone(lot.quality_score)]">
                                    <el-icon :size="10"><Medal /></el-icon>
                                    {{ qualityLabel(lot.quality_score) }} · {{ lot.quality_score }}
                                </span>
                            </div>

                            <!-- Name + lot code -->
                            <h3 class="font-bold text-sm text-[#181d17] leading-snug mt-2">{{ lot.title }}</h3>
                            <span class="font-mono text-[10px] text-[#9ca69a]">{{ lot.code }}</span>

                            <!-- Process + certifications -->
                            <div class="flex flex-wrap gap-1 mt-2">
                                <span class="px-1.5 py-0.5 rounded-full bg-[#f0f4ee] text-[#40493d] text-[10px] font-semibold capitalize">{{ lot.process ?? 'Processed' }}</span>
                                <span v-for="b in lot.badges" :key="b" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-[#e6f4ee] text-[#0d631b] text-[10px] font-semibold">
                                    <el-icon :size="9"><CircleCheck /></el-icon>{{ b }}
                                </span>
                            </div>

                            <!-- Volume + destination, icon-led for quick scanning -->
                            <div class="grid grid-cols-2 gap-2 mt-3 pt-3 border-t border-[#f0f4ee]">
                                <div class="flex items-center gap-1.5">
                                    <el-icon :size="14" class="text-[#9ca69a] shrink-0"><Box /></el-icon>
                                    <div class="leading-tight">
                                        <div class="text-[9px] text-[#9ca69a] uppercase tracking-wide">Available</div>
                                        <div class="font-semibold text-[#181d17] text-xs font-mono">{{ fmtKg(lot.volume_kg) }} kg</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <el-icon :size="14" class="text-[#9ca69a] shrink-0"><Connection /></el-icon>
                                    <div class="leading-tight">
                                        <div class="text-[9px] text-[#9ca69a] uppercase tracking-wide">Shipping To</div>
                                        <div class="font-semibold text-[#181d17] text-xs">{{ lot.target_market ?? 'Domestic' }}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Price, called out so it reads at a glance -->
                            <div class="mt-3 p-2.5 rounded-lg bg-[#f7fbf0] flex items-center justify-between">
                                <span class="text-[10px] text-[#6b7568]">Asking price</span>
                                <span class="text-lg font-bold text-[#0d631b] font-mono">{{ fmtPrice(lot.price_per_kg) }}<span class="text-xs font-normal text-[#6b7568]"> / kg</span></span>
                            </div>

                            <Link :href="route('login')" class="mt-2.5 w-full py-2 rounded-lg bg-[#0d631b] hover:bg-[#0a4f15] text-white text-xs font-semibold transition flex items-center justify-center gap-1.5 no-underline">
                                <el-icon :size="13"><Lock /></el-icon>
                                Sign In to Make Offer
                            </Link>
                        </div>
                        <div v-if="featuredLots.length === 0" class="col-span-full py-10 text-center text-sm text-[#6b7568]">No live Ugandan lots yet. Check back soon.</div>
                    </div>
                    <div class="mt-10 text-center">
                        <Link :href="route('login')" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#f0f4ee] text-[#181d17] hover:bg-[#e6ebe2] font-semibold text-sm transition no-underline">
                            <span>View All {{ fmtInt(u.total_listings) }} Uganda Lots</span>
                            <el-icon :size="16"><ArrowRight /></el-icon>
                        </Link>
                    </div>
                </div>
            </section>

            <!-- 6. LIVE MARKET OPPORTUNITIES -->
            <section class="w-full bg-[#f7fbf0] py-16 px-4 sm:px-6 lg:px-12">
                <div class="max-w-7xl mx-auto">
                    <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
                        <div>
                            <span class="text-xs uppercase tracking-widest text-[#b45309] font-extrabold">Open Deals</span>
                            <h2 class="text-2xl lg:text-3xl font-extrabold text-[#181d17]">Live Market Opportunities</h2>
                            <p class="text-sm text-[#6b7568] mt-1">Real offers from Ugandan sellers and real requests from buyers, straight off the ledger.</p>
                        </div>
                        <div class="flex items-center gap-1 p-1 bg-white border border-[#e2e8e0] rounded-xl">
                            <button
                                v-for="tab in opportunityTabs"
                                :key="tab.key"
                                type="button"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5"
                                :class="activeOppTab === tab.key ? 'bg-[#f7fbf0] text-[#0d631b]' : 'text-[#6b7568] hover:text-[#181d17]'"
                                @click="activeOppTab = tab.key"
                            >
                                <el-icon :size="14"><component :is="tab.icon" /></el-icon>
                                {{ tab.label }} ({{ tab.count }})
                            </button>
                        </div>
                    </div>

                    <!-- Live Offers -->
                    <div v-if="activeOppTab === 'offers'" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div v-for="o in offers" :key="o.code" class="p-4 rounded-xl bg-white shadow-sm hover:shadow-md flex flex-col justify-between transition">
                            <div>
                                <div class="flex items-center justify-between text-xs mb-2">
                                    <span class="px-1.5 py-0.5 rounded bg-[#e6f4ee] text-[#0d631b] font-mono font-semibold">{{ o.tag }}</span>
                                    <span class="text-[#6b7568] font-mono">{{ o.code }}</span>
                                </div>
                                <h3 class="font-bold text-sm text-[#181d17]">{{ o.title }}</h3>
                                <p class="text-xs text-[#6b7568] mt-0.5">{{ o.sub }}</p>
                                <div class="mt-3 space-y-1 text-xs font-mono">
                                    <div class="flex justify-between text-[#6b7568]"><span>Incoterm:</span><span class="font-semibold text-[#181d17]">{{ o.incoterm }}</span></div>
                                    <div class="flex justify-between text-[#6b7568]"><span>Available:</span><span class="font-semibold text-[#181d17]">{{ fmtKg(o.volume_kg) }} kg</span></div>
                                    <div class="flex justify-between text-[#6b7568]"><span>Indicative Price:</span><span class="font-semibold text-[#0d631b]">{{ fmtPrice(o.price_per_kg) }} / kg</span></div>
                                </div>
                            </div>
                            <Link :href="route('login')" class="mt-4 w-full py-2 rounded-lg bg-[#f0f4ee] hover:bg-[#e6ebe2] text-[#0d631b] text-xs font-semibold transition flex items-center justify-center gap-1.5 no-underline">
                                <span>See Full Details</span>
                                <el-icon :size="13"><Lock /></el-icon>
                            </Link>
                        </div>
                        <div v-if="offers.length === 0" class="col-span-full py-10 text-center text-sm text-[#6b7568]">No other live offers right now. See the featured lots above.</div>
                    </div>

                    <!-- Buyer RFQs -->
                    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div v-for="r in rfqs" :key="r.code" class="p-4 rounded-xl bg-white shadow-sm hover:shadow-md transition flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between text-xs mb-2">
                                    <span class="px-1.5 py-0.5 rounded bg-[#fdecd3] text-[#b45309] font-mono font-semibold">BUYER RFQ · {{ r.tag }}</span>
                                    <span class="text-[#6b7568] font-mono">{{ r.code }}</span>
                                </div>
                                <h3 class="font-bold text-sm text-[#181d17]">{{ fmtKg(r.quantity_kg) }} kg {{ r.title }}</h3>
                                <p class="text-xs text-[#6b7568] mt-0.5">Buyer: {{ r.buyer }}</p>
                                <div class="mt-3 space-y-0.5 text-xs font-mono">
                                    <p><span class="text-[#6b7568]">Preferred origin:</span> {{ r.origin }}</p>
                                    <p><span class="text-[#6b7568]">Destination:</span> {{ r.destination }}</p>
                                    <p><span class="text-[#6b7568]">Incoterm:</span> {{ r.incoterm }}</p>
                                    <p v-if="r.price_per_kg"><span class="text-[#6b7568]">Indicative budget:</span> {{ fmtPrice(r.price_per_kg) }} / kg</p>
                                </div>
                            </div>
                            <Link :href="route('login')" class="mt-4 py-2 rounded-lg bg-[#0d631b] text-white text-xs font-semibold transition flex items-center justify-center gap-1.5 no-underline">
                                <span>Respond to This Request</span>
                                <el-icon :size="13"><Lock /></el-icon>
                            </Link>
                        </div>
                        <div v-if="rfqs.length === 0" class="col-span-full py-10 text-center text-sm text-[#6b7568]">No open buyer RFQs right now. Check back soon.</div>
                    </div>
                </div>
            </section>

            <!-- 7. EXPLORE UGANDA'S COFFEE REGIONS -->
            <section class="w-full bg-[#f7fbf0] py-16 px-4 sm:px-6 lg:px-12">
                <div class="max-w-7xl mx-auto">
                    <div class="mb-10">
                        <span class="text-xs uppercase tracking-widest text-[#b45309] font-extrabold">Growing Regions</span>
                        <h2 class="text-2xl lg:text-3xl font-extrabold text-[#181d17]">Explore Uganda's Coffee Regions</h2>
                        <p class="text-sm text-[#6b7568] mt-1">Every district we track, with live prices and listing counts where we have them.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <div v-for="r in regionDirectory" :key="r.region" class="p-4 rounded-xl bg-white shadow-sm hover:shadow-md transition flex flex-col justify-between">
                            <div>
                                <div class="w-7 h-7 rounded-lg flex items-center justify-center mb-2.5" :class="toneTagBg[demandTone(r.demand)]">
                                    <el-icon :size="14"><MapLocation /></el-icon>
                                </div>
                                <h3 class="font-bold text-sm text-[#181d17]">{{ r.region }}</h3>
                                <span class="text-[11px] font-semibold" :class="toneText[demandTone(r.demand)]">{{ demandLabel(r.demand) }}</span>
                                <div class="mt-2 text-[11px] text-[#6b7568] space-y-0.5">
                                    <p v-if="r.listings > 0">{{ r.listings }} live listing{{ r.listings === 1 ? '' : 's' }}</p>
                                    <p v-else>No live listings yet</p>
                                    <p v-if="r.average_price_per_kg != null">Avg price: {{ fmtPrice(r.average_price_per_kg) }} / kg</p>
                                    <p v-if="r.volume_kg > 0">Volume: {{ fmtKg(r.volume_kg) }} kg</p>
                                    <p v-if="r.top_badge">Top cert: {{ r.top_badge }}</p>
                                </div>
                            </div>
                        </div>
                        <div v-if="regionDirectory.length === 0" class="col-span-full py-10 text-center text-sm text-[#6b7568]">No Ugandan growing regions registered yet.</div>
                    </div>
                </div>
            </section>

            <!-- 9. SOVEREIGN TRACEABILITY ARCHITECTURE -->
            <section class="w-full bg-white py-16 px-4 sm:px-6 lg:px-12">
                <div class="max-w-7xl mx-auto">
                    <div class="text-center max-w-2xl mx-auto mb-12">
                        <span class="text-xs uppercase tracking-widest text-[#0d631b] font-extrabold">Trust & Verification</span>
                        <h2 class="text-2xl lg:text-3xl font-extrabold text-[#181d17] mt-1">Full Traceability, Every Step</h2>
                        <p class="text-sm text-[#6b7568] mt-2">Every kilogram you see here is tied to a real farm plot, a verified export permit, and an escrow-protected payment.</p>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2.5 mb-8">
                        <div v-for="s in traceSteps" :key="s.n" class="p-3 rounded-lg bg-[#f7fbf0] shadow-sm hover:shadow-md transition text-center flex flex-col items-center">
                            <span class="w-6 h-6 rounded-full bg-[#0d631b] text-white text-[11px] font-bold flex items-center justify-center mb-1.5 font-mono">{{ s.n }}</span>
                            <span class="text-[11px] font-bold text-[#181d17]">{{ s.title }}</span>
                            <span class="text-[10px] text-[#6b7568] mt-0.5">{{ s.note }}</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div v-for="p in pillars" :key="p.title" class="p-4 rounded-xl bg-[#f7fbf0] shadow-sm hover:shadow-md transition">
                            <div class="w-8 h-8 rounded-lg bg-[#e6f4ee] text-[#0d631b] flex items-center justify-center mb-3">
                                <el-icon :size="16"><component :is="p.icon" /></el-icon>
                            </div>
                            <h3 class="font-bold text-sm text-[#181d17]">{{ p.title }}</h3>
                            <p class="text-xs text-[#6b7568] mt-1.5 leading-relaxed">{{ p.body }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 10. HOW THE EXCHANGE WORKS -->
            <section class="w-full bg-[#f7fbf0] py-16 px-4 sm:px-6 lg:px-12">
                <div class="max-w-7xl mx-auto">
                    <div class="mb-12">
                        <span class="text-xs uppercase tracking-widest text-[#0d631b] font-extrabold">Getting Started</span>
                        <h2 class="text-2xl lg:text-3xl font-extrabold text-[#181d17]">How the Exchange Works</h2>
                        <p class="text-sm text-[#6b7568] mt-1">From browsing lots to the coffee landing at port.</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <div v-for="step in howItWorks" :key="step.n" class="p-4 rounded-xl bg-white shadow-sm hover:shadow-md transition">
                            <span class="font-mono text-xl font-bold text-[#9ca69a]">{{ step.n }}</span>
                            <h3 class="font-bold text-sm text-[#181d17] mt-1.5">{{ step.title }}</h3>
                            <p class="text-xs text-[#6b7568] mt-1.5 leading-relaxed">{{ step.body }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 12. RECENT EXCHANGE LEDGER EVENTS -->
            <section class="w-full bg-[#f7fbf0] py-16 px-4 sm:px-6 lg:px-12">
                <div class="max-w-7xl mx-auto">
                    <div class="flex items-center justify-between mb-8">
                        <div>
                            <span class="text-xs uppercase tracking-widest text-[#0d631b] font-extrabold">Activity Log</span>
                            <h2 class="text-2xl font-extrabold text-[#181d17]">Recent Activity</h2>
                        </div>
                        <div class="hidden sm:flex items-center gap-2 text-xs font-mono text-[#6b7568]">
                            <span class="w-2 h-2 rounded-full bg-[#0d631b] animate-pulse"></span>
                            Live Updates
                        </div>
                    </div>
                    <div class="space-y-2 font-mono text-xs">
                        <div v-for="e in ledgerEvents" :key="e.text" class="p-2.5 rounded-lg bg-white shadow-sm hover:shadow-md transition flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold" :class="toneTagBg.primary">
                                    <el-icon :size="11"><CircleCheck /></el-icon>
                                    {{ e.tag }}
                                </span>
                                <span class="text-[#181d17] font-medium">{{ e.text }}</span>
                            </div>
                            <div class="flex items-center gap-3 text-[#6b7568] text-[11px] shrink-0">
                                <span>{{ e.meta }}</span>
                                <span>{{ e.time }}</span>
                            </div>
                        </div>
                        <div v-if="ledgerEvents.length === 0" class="py-8 text-center text-[#6b7568]">No recent activity yet.</div>
                    </div>
                </div>
            </section>

        </div>
    </OuterLayout>
</template>

<style scoped>
/* Seamless marquee loop for the live status bar — content above is
   rendered twice (v-for="rep in 2") so translating exactly -50% hands
   off from the first copy to the identical second copy with no gap. */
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
