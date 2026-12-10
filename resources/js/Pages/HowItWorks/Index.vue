<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    Compass, Connection, LocationFilled, Box, CollectionTag, Postcard, Shop, ShoppingCart, Sell,
    Operation, Document, Lock, Van, CircleCheckFilled, MapLocation, Medal, Link as LinkIcon, Cpu,
    ArrowRight, Right, TopRight, Check,
} from '@element-plus/icons-vue';
import OuterLayout from '@/Layouts/OuterLayout.vue';

defineProps({
    steps: { type: Array, default: () => [] },
});

/* ── Sidebar navigation ─────────────────────────────────────────────── */
const navGroups = [
    {
        category: 'Getting Started',
        links: [
            { id: 'overview', label: 'Overview', icon: Compass },
            { id: 'journey', label: 'The Bean Origin Journey', icon: Connection },
        ],
    },
    {
        category: 'Coffee Pipeline',
        links: [
            { id: 'step-1-add-coffee', label: 'Add Coffee', icon: LocationFilled },
            { id: 'step-2-batch', label: 'Farm Collection & Batch', icon: Box },
            { id: 'step-3-lot', label: 'Create a Lot', icon: CollectionTag },
            { id: 'step-4-product', label: 'Product Profile', icon: Postcard },
        ],
    },
    {
        category: 'Trading & Exchange',
        links: [
            { id: 'step-5-exchange', label: 'Enter Exchange', icon: Shop },
            { id: 'buying-journey', label: 'Buying Journey', icon: ShoppingCart },
            { id: 'selling-journey', label: 'Selling Journey', icon: Sell },
            { id: 'trading-methods', label: 'Trading Methods', icon: Operation },
        ],
    },
    {
        category: 'Post-Trade Execution',
        links: [
            { id: 'step-7-order', label: 'Order Creation', icon: Document },
            { id: 'step-8-payment', label: 'Escrow & Payment', icon: Lock },
            { id: 'step-9-fulfilment', label: 'Fulfilment & Logistics', icon: Van },
            { id: 'step-10-completed', label: 'Completed Trades', icon: CircleCheckFilled },
        ],
    },
    {
        category: 'Trust & Data Architecture',
        links: [
            { id: 'traceability', label: 'Traceability Model', icon: MapLocation },
            { id: 'verification', label: 'Verification & Compliance', icon: Medal },
            { id: 'trust-and-data', label: 'One Connected Record', icon: LinkIcon },
        ],
    },
    {
        category: 'AI Commerce',
        links: [{ id: 'ai-commerce', label: 'Trade With AI', icon: Cpu }],
    },
];

const allLinks = computed(() => navGroups.flatMap((g) => g.links));
const sectionIds = navGroups.flatMap((g) => g.links.map((l) => l.id));

/* ── Journey map (10 custody milestones) ─────────────────────────────── */
const journeyNodes = [
    { id: 'step-1-add-coffee', label: '1. Farm', icon: LocationFilled },
    { id: 'step-1-add-coffee', label: '2. Collection', icon: Box },
    { id: 'step-2-batch', label: '3. Batch', icon: Box },
    { id: 'step-3-lot', label: '4. Lot', icon: CollectionTag },
    { id: 'step-4-product', label: '5. Product', icon: Postcard },
    { id: 'step-5-exchange', label: '6. Exchange', icon: Shop },
    { id: 'trading-methods', label: '7. Trade', icon: Operation },
    { id: 'step-8-payment', label: '8. Payment', icon: Lock },
    { id: 'step-9-fulfilment', label: '9. Fulfilment', icon: Van },
    { id: 'step-10-completed', label: '10. Delivery', icon: CircleCheckFilled, highlight: true },
];

/* ── Step 1 content ──────────────────────────────────────────────────── */
const capturedParams = [
    'Farm Name & ID', 'Smallholder Producer', 'GPS Polygon Location', 'Collection Date',
    'Wet Weight (kg)', 'Brix Sugar Index', 'EUDR Deforestation Map', 'UCDA Collector License',
];

/* ── Step 2 table ────────────────────────────────────────────────────── */
const batchMetrics = [
    { metric: 'Source Collections', params: 'Links to all parent Farm Collection IDs', threshold: '100% Verified Geofence' },
    { metric: 'Processing Method', params: 'Fully Washed, Natural, Honey, Anaerobic Fermentation', threshold: 'Controlled Fermentation pH' },
    { metric: 'Drying & Moisture', params: 'African Raised Beds, Mechanical Dryers', threshold: '11.0% – 12.0% Target' },
    { metric: 'Grading & Storage', params: 'Gravity separator, color sorter, GrainPro jute bags', threshold: 'Bonded Dry Mill Jinja/Kampala' },
];

/* ── Step 6 trading methods ──────────────────────────────────────────── */
const tradingMethods = [
    { name: 'Direct Buy', tag: 'INSTANT', tone: 'forest', body: 'Purchase export inventory immediately at the published spot FOB price under standard Incoterms.', cta: 'Explore Buy Spot' },
    { name: 'Make an Offer', tag: 'NEGOTIATE', tone: 'slate', body: 'Propose custom pricing, volume split, or container delivery timelines to the verified producer or exporter.', cta: 'Learn Counter-Offers' },
    { name: 'RFQ Sourcing', tag: 'REVERSE AUCTION', tone: 'gold', body: 'Post specific procurement needs (e.g. 100 MT Bugisu AA) and receive competitive proposals from accredited mills.', cta: 'Create Sourcing RFQ' },
    { name: 'Live Auction', tag: 'TIMED BIDDING', tone: 'roast', body: 'Bid against institutional roasters for exclusive specialty microlots and cup-of-excellence award winners.', cta: 'Enter Auction Floor' },
];

/* ── Buying / selling journeys ───────────────────────────────────────── */
const buyingSteps = [
    { n: 1, title: 'Search & Filter', body: 'Browse real-time exchange inventories by origin, screen size, moisture, and cup score.' },
    { n: 2, title: 'Review Dossier', body: 'Inspect UCDA cupping reports, farm GPS polygons, moisture data, and seller ratings.' },
    { n: 3, title: 'Choose Trade Type', body: 'Buy immediately, submit a negotiated counter-offer, broadcast an RFQ, or enter an auction.' },
    { n: 4, title: 'Confirm Terms', body: 'Review Incoterms (FOB Mombasa, CIF Dubai, EXW Mill), container count, and delivery schedules.' },
    { n: 5, title: 'Secure Escrow Pay', body: 'Deposit purchase funds into protected Tier-1 Stanbic Bank custody accounts.' },
    { n: 6, title: 'Receive & Release', body: 'Track container rail and ocean shipping until port arrival and independent SGS signoff.' },
];

const sellingSteps = [
    { n: '1–2', title: 'Record & Batch', body: 'Register smallholder collections and aggregate into dry mill processing batches.' },
    { n: '3–4', title: 'Lot & Product', body: 'Grade screen sizes, verify moisture < 12.0%, and publish digital product passports.' },
    { n: '5–6', title: 'Publish & Trade', body: 'List to global buyers, accept binding escrow purchase orders or counter-offers.' },
    { n: '7', title: 'Stuff & Liquidate', body: 'Stuff containers in Jinja/Mombasa; receive automated payout upon Bill of Lading release.' },
];

/* ── Escrow lifecycle ────────────────────────────────────────────────── */
const escrowStages = [
    { n: 1, label: 'Pending', note: 'Awaiting buyer wire', tone: 'neutral' },
    { n: 2, label: 'In Escrow', note: 'Locked in Stanbic Custody', tone: 'gold' },
    { n: 3, label: 'Verified', note: 'SGS port inspection', tone: 'slate' },
    { n: 4, label: 'Paid Out', note: 'Released to producer', tone: 'forest' },
];

/* ── Completed trade archive ─────────────────────────────────────────── */
const archiveLeft = [
    { label: 'Signed Bill of Lading (B/L)', pill: 'PDF Archival' },
    { label: 'UCDA Export Certificate of Origin', pill: 'Verified' },
    { label: 'SGS Pre-Shipment Assay', pill: 'Assayed' },
];

const archiveRight = [
    { label: 'Stanbic Escrow Release Hash', pill: '0x89a...4b1' },
    { label: 'EUDR Polygon Geofence Dossier', pill: '100% Zero-Deforest' },
    { label: 'Participant Feedback & Rating', pill: '5.0 ★ Rated' },
];

/* ── Verification chips ──────────────────────────────────────────────── */
const verifyChips = ['Business Verified', 'Origin Verified', 'Quality Verified', 'Traceability Available', 'EUDR Deforestation Free'];

/* ── Scrollspy ───────────────────────────────────────────────────────── */
const activeSection = ref('overview');
let observer;

onMounted(() => {
    const targets = sectionIds
        .map((id) => document.getElementById(id))
        .filter(Boolean);

    observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    activeSection.value = entry.target.id;
                }
            });
        },
        { rootMargin: '-96px 0px -70% 0px', threshold: 0 },
    );

    targets.forEach((el) => observer.observe(el));
});

onBeforeUnmount(() => {
    observer?.disconnect();
});
</script>

<template>
    <OuterLayout title="How Bean Origin Works">
        <div class="bo-guide min-h-screen">
            <div class="max-w-[1380px] mx-auto lg:flex lg:gap-8 lg:px-8">
                <!-- Desktop Sidebar -->
                <aside
                    class="bo-guide-sidebar hidden lg:flex lg:flex-col sticky self-start w-[272px] flex-shrink-0 rounded-2xl bg-white my-8 overflow-y-auto"
                    style="top: 88px; max-height: calc(100vh - 112px);"
                >
                    <div class="p-5 flex-1">
                        <div class="text-[10.5px] font-mono font-bold uppercase tracking-[0.12em] text-[#b68d40] px-2.5 mb-3">
                            Platform Specification
                        </div>
                        <nav>
                            <template v-for="group in navGroups" :key="group.category">
                                <div class="text-[10px] font-bold uppercase tracking-[0.09em] text-[#84908a] mt-5 mb-1.5 px-2.5 first:mt-0">
                                    {{ group.category }}
                                </div>
                                <a
                                    v-for="link in group.links"
                                    :key="link.id"
                                    :href="`#${link.id}`"
                                    class="bo-guide-nav-link"
                                    :class="{ 'is-active': activeSection === link.id }"
                                >
                                    <el-icon :size="14"><component :is="link.icon" /></el-icon>
                                    <span>{{ link.label }}</span>
                                </a>
                            </template>
                        </nav>
                    </div>

                    <div class="p-4 bg-[#f3efe8]/70">
                        <Link :href="route('exchange-snapshot.index')" class="bo-guide-cta">
                            <el-icon :size="14"><TopRight /></el-icon>
                            <span>Open Live Exchange</span>
                        </Link>
                    </div>
                </aside>

                <!-- Main Content -->
                <main class="flex-1 min-w-0 max-w-[1020px] px-4 sm:px-6 lg:px-2 py-7 lg:py-8 pb-20">
                    <!-- Mobile Quick-Jump Strip -->
                    <div class="lg:hidden flex items-center gap-2 overflow-x-auto pb-3 mb-4 no-scrollbar">
                        <a
                            v-for="link in allLinks"
                            :key="link.id"
                            :href="`#${link.id}`"
                            class="bo-mobile-pill"
                            :class="{ 'is-active': activeSection === link.id }"
                        >
                            {{ link.label }}
                        </a>
                    </div>

                    <!-- Breadcrumb -->
                    <div class="flex items-center gap-2 mb-4 text-[#7a847e] text-[12.5px]">
                        <span>Documentation</span>
                        <span>/</span>
                        <span class="text-[#10261f] font-semibold">How Bean Origin Works</span>
                    </div>

                    <!-- HERO OVERVIEW CARD -->
                    <section id="overview" class="bo-hero-banner mb-8">
                        <div class="bo-hero-banner__grid" aria-hidden="true" />
                        <div class="relative z-10">
                            <div class="flex flex-wrap items-center gap-2.5 mb-3">
                                <span class="bo-kicker-pill">PRODUCT GUIDE</span>
                                <span class="text-[12px] font-mono text-[#faf8f4]/60">Updated for 2026 Harvest &amp; EUDR Standards</span>
                            </div>
                            <h1 class="text-2xl sm:text-3xl lg:text-[34px] font-extrabold text-[#faf8f4] tracking-[-0.02em] leading-tight mb-2">
                                How Bean Origin Works
                            </h1>
                            <p class="text-[15.5px] sm:text-base text-[#d4af63] font-medium mb-4">
                                A simple journey from physical coffee to global digital trade.
                            </p>
                            <div class="rounded-xl bg-white/[0.06] backdrop-blur-sm p-4 text-[13.5px] sm:text-sm leading-relaxed text-[#faf8f4]/85">
                                <strong class="text-[#faf8f4]">Bean Origin connects coffee supply with global demand.</strong> Coffee is recorded directly at its origin, aggregated and milled with scientific rigor, published as verified trading units on the digital Exchange, and escorted through automated escrow order, multi-tier payment, maritime fulfilment, and verified delivery.
                            </div>
                        </div>
                    </section>

                    <!-- JOURNEY MAP -->
                    <section id="journey" class="bo-card mb-6">
                        <div class="flex items-baseline justify-between mb-1.5 gap-2 flex-wrap">
                            <h2 class="text-lg font-extrabold text-[#10261f] tracking-tight m-0">The Bean Origin Journey</h2>
                            <span class="text-xs font-medium text-[#7a847e]">Click any stage to jump to its specification</span>
                        </div>
                        <p class="text-sm text-[#5a655f] mb-4">Every bag of coffee flows sequentially through 10 verified custody milestones:</p>
                        <div class="bo-journey-scroll">
                            <template v-for="(node, i) in journeyNodes" :key="i">
                                <a :href="`#${node.id}`" class="bo-journey-node" :class="{ 'is-highlight': node.highlight }">
                                    <el-icon :size="18"><component :is="node.icon" /></el-icon>
                                    <span class="bo-journey-node__title">{{ node.label }}</span>
                                </a>
                                <el-icon v-if="i < journeyNodes.length - 1" :size="13" class="text-[#96a09a] flex-shrink-0"><Right /></el-icon>
                            </template>
                        </div>
                    </section>

                    <!-- STEP 1 -->
                    <section id="step-1-add-coffee" class="bo-card">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="bo-step-badge">01</span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Step 1: Add Coffee &amp; Farm Collection</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Record exactly where the coffee comes from. Producers and cooperatives record verified farm registries and intake cherry batches immediately upon harvest.
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 mb-5">
                            <div class="bg-[#f3efe8] rounded-xl p-4">
                                <div class="text-xs font-bold text-[#10261f] mb-2.5 flex items-center gap-1.5">
                                    <el-icon :size="14" class="text-[#18382c]"><CircleCheckFilled /></el-icon>
                                    <span>Captured Data Parameters</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <span v-for="p in capturedParams" :key="p" class="bo-tag">{{ p }}</span>
                                </div>
                            </div>
                            <div class="bg-[#eef4f0] rounded-xl p-4">
                                <div class="text-xs font-bold text-[#10261f] mb-2">Purpose for Buyers &amp; Roasters</div>
                                <p class="text-xs text-[#3b4a42] leading-relaxed m-0">
                                    Guarantees 100% smallholder provenance and zero-deforestation EUDR compliance before cherry milling begins. Every single bean is anchored to verified land parcels.
                                </p>
                            </div>
                        </div>
                        <div class="flex gap-2.5 flex-wrap">
                            <a href="#step-2-batch" class="bo-btn-primary">
                                <span>Learn About Batches</span>
                                <el-icon :size="12"><ArrowRight /></el-icon>
                            </a>
                            <a href="#" class="bo-btn-secondary">
                                <el-icon :size="12"><TopRight /></el-icon>
                                <span>Explore Farm Directory</span>
                            </a>
                        </div>
                    </section>

                    <!-- STEP 2 -->
                    <section id="step-2-batch" class="bo-card">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="bo-step-badge">02</span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Step 2: Build a Batch</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Combine and process collected cherries. Wet and dry mills aggregate multiple collections into a homogeneous operational batch, tracking milling transformations.
                        </p>
                        <div class="rounded-xl overflow-x-auto mb-5 bg-[#faf8f4]">
                            <table class="w-full text-xs border-collapse min-w-[520px]">
                                <thead>
                                    <tr class="bg-[#10261f] text-[#faf8f4]">
                                        <th class="text-left font-bold uppercase tracking-wider text-[10.5px] px-4 py-3">Operational Metric</th>
                                        <th class="text-left font-bold uppercase tracking-wider text-[10.5px] px-4 py-3">Recorded Parameters</th>
                                        <th class="text-left font-bold uppercase tracking-wider text-[10.5px] px-4 py-3">Standard Threshold</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="row in batchMetrics" :key="row.metric" class="odd:bg-white even:bg-[#f7f4ee]">
                                        <td class="px-4 py-3 font-bold text-[#10261f]">{{ row.metric }}</td>
                                        <td class="px-4 py-3 text-[#5a655f]">{{ row.params }}</td>
                                        <td class="px-4 py-3 font-mono font-semibold text-[#18382c]">{{ row.threshold }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="flex gap-2.5 flex-wrap">
                            <a href="#step-3-lot" class="bo-btn-primary">
                                <span>Learn About Lots</span>
                                <el-icon :size="12"><ArrowRight /></el-icon>
                            </a>
                            <a href="#" class="bo-btn-secondary">
                                <el-icon :size="12"><Document /></el-icon>
                                <span>View Sample Batch Record</span>
                            </a>
                        </div>
                    </section>

                    <!-- STEP 3 -->
                    <section id="step-3-lot" class="bo-card">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="bo-step-badge">03</span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Step 3: Create a Lot</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Turn processed coffee into a commercial trading unit. A Lot represents an export-grade container-ready volume with official cupping analysis and custody documentation.
                        </p>
                        <div class="bg-[#f3efe8] rounded-xl p-4 mb-5">
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                <div>
                                    <span class="block text-[11px] font-medium text-[#66706a] mb-0.5">Commercial Spec</span>
                                    <span class="font-bold font-mono text-sm text-[#10261f]">Screen 18+ / AA</span>
                                </div>
                                <div>
                                    <span class="block text-[11px] font-medium text-[#66706a] mb-0.5">Export Container</span>
                                    <span class="font-bold font-mono text-sm text-[#10261f]">1 FCL (19,200 kg)</span>
                                </div>
                                <div>
                                    <span class="block text-[11px] font-medium text-[#66706a] mb-0.5">SCAA Quality Score</span>
                                    <span class="font-bold font-mono text-sm text-[#18382c]">86.5 pts Specialty</span>
                                </div>
                                <div>
                                    <span class="block text-[11px] font-medium text-[#66706a] mb-0.5">Custody Status</span>
                                    <span class="font-bold font-mono text-sm text-[#4a2e20]">Warehouse Receipt Ready</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex gap-2.5 flex-wrap">
                            <a href="#step-4-product" class="bo-btn-primary">
                                <span>Explore Product Profiles</span>
                                <el-icon :size="12"><ArrowRight /></el-icon>
                            </a>
                            <a href="#" class="bo-btn-secondary">
                                <el-icon :size="12"><CollectionTag /></el-icon>
                                <span>Lot Directory</span>
                            </a>
                        </div>
                    </section>

                    <!-- STEP 4 -->
                    <section id="step-4-product" class="bo-card">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="bo-step-badge">04</span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Step 4: Create a Product</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Present coffee cleanly to buyers. The Product Profile serves as the public-facing Digital Product Passport (DPP), summarizing commercial, sensory, and origin attributes without overwhelming technical jargon.
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 mb-5">
                            <div class="bg-[#faf8f4] rounded-xl p-4 text-center">
                                <div class="text-sm font-bold text-[#10261f]">Sensory Tasting Notes</div>
                                <div class="text-xs text-[#66706a] mt-1">Dark chocolate, blackcurrant, cane sugar</div>
                            </div>
                            <div class="bg-[#faf8f4] rounded-xl p-4 text-center">
                                <div class="text-sm font-bold text-[#10261f]">Spot &amp; Forward Pricing</div>
                                <div class="text-xs text-[#66706a] mt-1">FOB Mombasa: $5.15/kg ($2.34/lb)</div>
                            </div>
                            <div class="bg-[#faf8f4] rounded-xl p-4 text-center">
                                <div class="text-sm font-bold text-[#10261f]">Verified Seller Trust</div>
                                <div class="text-xs text-[#66706a] mt-1">Uganda Coffee Traders · Stanbic Escrow</div>
                            </div>
                        </div>
                        <a href="#step-5-exchange" class="bo-btn-primary">
                            <span>Enter The Exchange</span>
                            <el-icon :size="12"><ArrowRight /></el-icon>
                        </a>
                    </section>

                    <!-- STEP 5 -->
                    <section id="step-5-exchange" class="bo-card">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="bo-step-badge">05</span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Step 5: Enter the Exchange</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Bring coffee to the marketplace. Sellers publish verified lots into direct liquidity pools, where international roasters, traders, and importers discover and benchmark physical inventories.
                        </p>
                        <div class="bg-[#f3efe8] rounded-xl p-4 mb-5">
                            <div class="text-xs font-bold text-[#10261f] mb-2.5">Search &amp; Match Filters Available on Exchange</div>
                            <div class="flex flex-wrap gap-2 text-xs">
                                <span class="bo-tag">Coffee Variety (Arabica / Robusta)</span>
                                <span class="bo-tag">Origin Basin (Mt. Elgon, Rwenzori, West Nile)</span>
                                <span class="bo-tag">Screen Size (15, 17, 18+)</span>
                                <span class="bo-tag">Target FOB Price / kg</span>
                                <span class="bo-tag">Verification (EUDR GPS, UCDA Cert)</span>
                            </div>
                        </div>
                        <a href="#trading-methods" class="bo-btn-primary">
                            <span>View 4 Ways To Trade</span>
                            <el-icon :size="12"><ArrowRight /></el-icon>
                        </a>
                    </section>

                    <!-- STEP 6: TRADING METHODS -->
                    <section id="trading-methods" class="bo-card">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="bo-step-badge">06</span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Step 6: Choose How You Trade</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Bean Origin supports four institutional execution models tailored to commercial flexibility and pricing discovery:
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                            <div v-for="method in tradingMethods" :key="method.name" class="bg-[#faf8f4] rounded-xl p-4 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between mb-2.5 gap-1.5">
                                        <span class="font-bold text-sm text-[#10261f]">{{ method.name }}</span>
                                        <span class="bo-method-tag" :class="`bo-method-tag--${method.tone}`">{{ method.tag }}</span>
                                    </div>
                                    <p class="text-xs text-[#5a655f] leading-relaxed mb-4">{{ method.body }}</p>
                                </div>
                                <a href="#" class="bo-btn-mini">{{ method.cta }}</a>
                            </div>
                        </div>
                    </section>

                    <!-- BUYING JOURNEY -->
                    <section id="buying-journey" class="bo-card bo-card--tinted">
                        <h3 class="text-lg font-extrabold text-[#10261f] mb-1">How Buying Works: The Sourcing Journey</h3>
                        <p class="text-sm text-[#5a655f] mb-4">Six clear steps for roasters, commodity desks, and importers:</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 mb-5">
                            <div v-for="s in buyingSteps" :key="s.n" class="bg-white rounded-xl p-4 shadow-sm">
                                <div class="text-xs font-bold text-[#10261f] mb-1.5 flex items-center gap-2">
                                    <span class="bo-mini-badge">{{ s.n }}</span>
                                    <span>{{ s.title }}</span>
                                </div>
                                <p class="text-xs text-[#5a655f] leading-relaxed m-0">{{ s.body }}</p>
                            </div>
                        </div>
                        <a href="#" class="bo-btn-primary">
                            <el-icon :size="13"><ShoppingCart /></el-icon>
                            <span>Start Sourcing on Exchange</span>
                        </a>
                    </section>

                    <!-- SELLING JOURNEY -->
                    <section id="selling-journey" class="bo-card bo-card--tinted">
                        <h3 class="text-lg font-extrabold text-[#10261f] mb-1">How Selling Works: Producer &amp; Exporter Flow</h3>
                        <p class="text-sm text-[#5a655f] mb-4">Direct international liquidation with zero payment default risks:</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 mb-5">
                            <div v-for="s in sellingSteps" :key="s.n" class="bg-white rounded-xl p-4 shadow-sm">
                                <div class="text-xs font-bold text-[#10261f] mb-1.5 flex items-center gap-2">
                                    <span class="bo-mini-badge bo-mini-badge--gold">{{ s.n }}</span>
                                    <span>{{ s.title }}</span>
                                </div>
                                <p class="text-xs text-[#5a655f] leading-relaxed m-0">{{ s.body }}</p>
                            </div>
                        </div>
                        <a href="#" class="bo-btn-gold">
                            <el-icon :size="13"><ArrowRight /></el-icon>
                            <span>Register Coffee Inventory</span>
                        </a>
                    </section>

                    <!-- STEP 7 -->
                    <section id="step-7-order" class="bo-card">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="bo-step-badge">07</span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Step 7: Turn Trades Into Binding Orders</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Once an agreement is formed across any trading channel, Bean Origin automatically generates an immutable commercial contract and master trade order.
                        </p>
                        <div class="rounded-xl p-4 bg-[#f3efe8] mb-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 font-mono text-xs text-[#10261f]">
                                <div><span class="block text-[10.5px] text-[#66706a] font-sans">Contract ID</span><strong>#ORD-2026-0941</strong></div>
                                <div><span class="block text-[10.5px] text-[#66706a] font-sans">Buyer</span><strong>Nordic Roasters ApS</strong></div>
                                <div><span class="block text-[10.5px] text-[#66706a] font-sans">Seller</span><strong>Bugisu High Altitude Coop</strong></div>
                                <div><span class="block text-[10.5px] text-[#66706a] font-sans">Terms</span><strong>FOB Mombasa Incoterms 2020</strong></div>
                            </div>
                        </div>
                        <a href="#step-8-payment" class="bo-btn-primary">
                            <span>Learn About Escrow Payment</span>
                            <el-icon :size="12"><ArrowRight /></el-icon>
                        </a>
                    </section>

                    <!-- STEP 8 -->
                    <section id="step-8-payment" class="bo-card">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="bo-step-badge">08</span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Step 8: Financial Settlement &amp; Escrow</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Zero default risk for producers; zero non-delivery risk for international buyers. Capital is held in audited Tier-1 Stanbic Bank custody until delivery milestones are met.
                        </p>
                        <div class="rounded-xl p-4 bg-[#faf8f4] mb-5">
                            <div class="flex items-center justify-between flex-wrap gap-2 mb-3.5">
                                <span class="text-xs font-bold text-[#10261f]">Settlement Lifecycle Status Indicator</span>
                                <span class="text-[11px] font-mono bg-white rounded-md px-2.5 py-1 text-[#4a554f] font-semibold">Real-Time SLA: &lt; 24h Payout</span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center">
                                <div v-for="stage in escrowStages" :key="stage.n" class="bo-escrow-stage" :class="`bo-escrow-stage--${stage.tone}`">
                                    <div class="text-xs font-bold">{{ stage.n }}. {{ stage.label }}</div>
                                    <div class="text-[11px] opacity-80 mt-0.5">{{ stage.note }}</div>
                                </div>
                            </div>
                        </div>
                        <a href="#step-9-fulfilment" class="bo-btn-primary">
                            <span>Explore Fulfilment</span>
                            <el-icon :size="12"><ArrowRight /></el-icon>
                        </a>
                    </section>

                    <!-- STEP 9 -->
                    <section id="step-9-fulfilment" class="bo-card">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="bo-step-badge">09</span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Step 9: Fulfilment &amp; Trans-Continental Logistics</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Move coffee from East African dry mills via bonded rail corridors directly into ocean carriers at Port of Mombasa.
                        </p>
                        <div class="rounded-xl p-4 bg-[#f3efe8] mb-5">
                            <div class="text-xs font-bold text-[#10261f] mb-2.5">Live Corridor Milestone Tracking</div>
                            <div class="h-2 rounded-full bg-[#e3dcd0] overflow-hidden mb-2.5">
                                <div class="h-full bg-[#10261f] rounded-full" style="width: 75%;"></div>
                            </div>
                            <div class="flex flex-wrap justify-between gap-1.5 text-[11px] text-[#5a655f]">
                                <span>1. Mill Prep &amp; Stuffing</span>
                                <span>2. Bonded Jinja Rail</span>
                                <span class="font-bold text-[#10261f]">3. Mombasa Berth (Current)</span>
                                <span>4. Destination Delivery</span>
                            </div>
                        </div>
                        <a href="#step-10-completed" class="bo-btn-primary">
                            <span>Completed Trade Records</span>
                            <el-icon :size="12"><ArrowRight /></el-icon>
                        </a>
                    </section>

                    <!-- STEP 10 -->
                    <section id="step-10-completed" class="bo-card">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="bo-step-badge">10</span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Step 10: Trade Completion &amp; Permanent Master Ledger</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            When physical cargo discharge and financial releases conclude, the transaction is codified into the Bean Origin permanent archive with cryptographic proof.
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-5">
                            <ul class="bo-archive-list">
                                <li v-for="item in archiveLeft" :key="item.label">
                                    <span><el-icon :size="14" class="text-[#18382c]"><Check /></el-icon> {{ item.label }}</span>
                                    <span class="bo-code-pill">{{ item.pill }}</span>
                                </li>
                            </ul>
                            <ul class="bo-archive-list">
                                <li v-for="item in archiveRight" :key="item.label">
                                    <span><el-icon :size="14" class="text-[#18382c]"><Check /></el-icon> {{ item.label }}</span>
                                    <span class="bo-code-pill">{{ item.pill }}</span>
                                </li>
                            </ul>
                        </div>
                        <a href="#" class="bo-btn-secondary">
                            <el-icon :size="12"><Document /></el-icon>
                            <span>Access My Trades Ledger</span>
                        </a>
                    </section>

                    <!-- TRACEABILITY -->
                    <section id="traceability" class="bo-card">
                        <div class="flex items-center gap-2.5 mb-3">
                            <span class="bo-icon-box"><el-icon :size="18"><MapLocation /></el-icon></span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Follow the Coffee: How Traceability Works</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Bean Origin connects commercial coffee products directly back to the physical farms and trees behind them. Traceability is never retrofitted; it is established at the cherry scale.
                        </p>
                        <div class="bg-[#f3efe8] rounded-xl p-4 mb-4 flex items-center justify-center flex-wrap gap-2 font-mono text-xs font-bold text-[#10261f]">
                            <span class="bg-white rounded-lg px-3 py-1.5 shadow-sm">Farm</span>
                            <el-icon :size="12" class="text-[#84908a]"><Right /></el-icon>
                            <span class="bg-white rounded-lg px-3 py-1.5 shadow-sm">Collection</span>
                            <el-icon :size="12" class="text-[#84908a]"><Right /></el-icon>
                            <span class="bg-white rounded-lg px-3 py-1.5 shadow-sm">Batch</span>
                            <el-icon :size="12" class="text-[#84908a]"><Right /></el-icon>
                            <span class="bg-white rounded-lg px-3 py-1.5 shadow-sm">Lot</span>
                            <el-icon :size="12" class="text-[#84908a]"><Right /></el-icon>
                            <span class="bg-white rounded-lg px-3 py-1.5 shadow-sm">Product</span>
                            <el-icon :size="12" class="text-[#84908a]"><Right /></el-icon>
                            <span class="bg-[#10261f] text-[#d4af63] rounded-lg px-3 py-1.5">Trade</span>
                        </div>
                        <p class="text-xs text-[#66706a] leading-relaxed m-0">
                            Every buyer can scan the QR code on a coffee bag and immediately access the producer family interview, soil altitude, drying bed humidity logs, and satellite verification.
                        </p>
                    </section>

                    <!-- VERIFICATION -->
                    <section id="verification" class="bo-card">
                        <div class="flex items-center gap-2.5 mb-3">
                            <span class="bo-icon-box"><el-icon :size="18"><Medal /></el-icon></span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Know Who You're Trading With: Verification Standards</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            To maintain institutional integrity, Bean Origin verifies credentials across participants, agricultural assets, and legal documents:
                        </p>
                        <div class="flex flex-wrap gap-2 mb-4">
                            <span v-for="chip in verifyChips" :key="chip" class="bo-verify-chip">
                                <el-icon :size="13"><CircleCheckFilled /></el-icon>
                                <span>{{ chip }}</span>
                            </span>
                        </div>
                        <p class="text-xs text-[#66706a] leading-relaxed m-0">
                            <em>Note:</em> Bean Origin does not label any listing as verified unless underlying official certificates (e.g. UCDA license, phytosanitary certificates, GPS land deed) have been validated by compliance officers.
                        </p>
                    </section>

                    <!-- TRUST & ONE CONNECTED RECORD -->
                    <section id="trust-and-data" class="bo-card">
                        <h3 class="text-[17px] font-bold text-[#10261f] mb-2">One Coffee Record, Connected Throughout the Journey</h3>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Physical commodity integrity relies on a strict single-source-of-truth data model:
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4 text-xs">
                            <div class="rounded-xl p-4 bg-[#f3efe8]">
                                <strong class="text-[#10261f] block text-[13px]">Farm Collection</strong>
                                <div class="text-[#5a655f] mt-1 leading-relaxed">Creates initial ground-truth harvest inventory.</div>
                            </div>
                            <div class="rounded-xl p-4 bg-[#f3efe8]">
                                <strong class="text-[#10261f] block text-[13px]">Batch &amp; Lot</strong>
                                <div class="text-[#5a655f] mt-1 leading-relaxed">Records processing and reserves verified export volume.</div>
                            </div>
                            <div class="rounded-xl p-4 bg-[#f3efe8]">
                                <strong class="text-[#10261f] block text-[13px]">Product &amp; Trade</strong>
                                <div class="text-[#5a655f] mt-1 leading-relaxed">Liquidates exact lot volume, so double-selling is impossible.</div>
                            </div>
                        </div>
                        <p class="text-xs text-[#66706a] leading-relaxed m-0">
                            Because every product profile strictly points to an unallocated physical Lot record, duplicate listings and phantom coffee sales are structurally impossible.
                        </p>
                    </section>

                    <!-- AI COMMERCE -->
                    <section id="ai-commerce" class="bo-card">
                        <div class="flex items-center gap-2.5 mb-3">
                            <span class="bo-icon-box"><el-icon :size="18"><Cpu /></el-icon></span>
                            <h3 class="text-[17px] font-bold text-[#10261f] m-0">Trade With AI: A Conversational Sourcing Copilot</h3>
                        </div>
                        <p class="text-sm text-[#4a554f] leading-relaxed mb-4">
                            Instead of manual navigation through nested filter tables, institutional buyers can execute complex natural-language sourcing directly through the Bean Origin AI Trading Copilot.
                        </p>

                        <div class="rounded-xl p-4 bg-[#faf8f4] space-y-3">
                            <div class="text-right">
                                <span class="block text-[11px] font-medium text-[#7a847e] mb-1">Trader</span>
                                <div class="bo-ai-bubble bo-ai-bubble--user">
                                    "Find me 10 tonnes of Ugandan Robusta Screen 18+ under $4.10/kg FOB Mombasa with EUDR compliance."
                                </div>
                            </div>
                            <div class="text-left">
                                <span class="block text-[11px] font-medium text-[#7a847e] mb-1">Bean Origin AI</span>
                                <div class="bo-ai-bubble bo-ai-bubble--bot">
                                    <div class="flex items-center gap-1.5 font-bold mb-1.5 text-[#10261f]">
                                        <el-icon :size="14" class="text-[#18382c]"><CircleCheckFilled /></el-icon>
                                        <span>Found 2 verified export lots:</span>
                                    </div>
                                    <ul class="text-xs my-1.5 pl-4 space-y-1 text-[#2f3b35]">
                                        <li><strong>#LOT-000124 (Mukono Basin):</strong> 5,000 kg @ $3.95/kg · 82.0 pts</li>
                                        <li><strong>#LOT-000780 (Mubende Forest):</strong> 12,000 kg @ $3.85/kg · 80.5 pts</li>
                                    </ul>
                                    <div class="mt-2 text-xs font-medium text-[#10261f]">
                                        Would you like me to prepare an Escrow purchase contract for 10 MT of #LOT-000780?
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- FINAL CTA -->
                    <section class="bo-final-cta my-10">
                        <h3 class="text-xl sm:text-2xl font-extrabold text-[#faf8f4] mb-2 tracking-tight">Ready to Explore Bean Origin?</h3>
                        <p class="text-sm text-[#faf8f4]/75 max-w-lg mx-auto leading-relaxed mb-6">
                            Whether you are an international roaster seeking verified single origins or an East African producer preparing export lots, the digital exchange is open for trade.
                        </p>
                        <div class="flex justify-center gap-3 flex-wrap">
                            <Link :href="route('exchange-snapshot.index')" class="bo-btn-gold">
                                <el-icon :size="13"><Shop /></el-icon>
                                <span>Explore Coffee Exchange</span>
                            </Link>
                            <Link :href="route('market.index')" class="bo-btn-glass">
                                <el-icon :size="13"><Operation /></el-icon>
                                <span>Start Trading</span>
                            </Link>
                            <a href="#ai-commerce" class="bo-btn-glass">
                                <el-icon :size="13"><Cpu /></el-icon>
                                <span>Try AI Commerce</span>
                            </a>
                        </div>
                    </section>

                    <footer class="pt-4 flex justify-end items-center text-[#7a847e] text-xs">
                        <a href="#overview" class="font-semibold text-[#10261f] hover:underline no-underline">Back to top ↑</a>
                    </footer>
                </main>
            </div>
        </div>
    </OuterLayout>
</template>

<style scoped>
.bo-guide {
    background: #faf8f4;
    color: #131c18;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    -webkit-font-smoothing: antialiased;
}

/* ── Sidebar ────────────────────────────────────────────────────── */
.bo-guide-sidebar {
    box-shadow: 0 12px 32px -18px rgba(16, 38, 31, 0.14);
}

.bo-guide-nav-link {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.48rem 0.7rem;
    font-size: 13px;
    font-weight: 500;
    color: #4a554f;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.15s ease;
    line-height: 1.3;
}

.bo-guide-nav-link:hover {
    background: #f3efe8;
    color: #10261f;
}

.bo-guide-nav-link.is-active {
    background: #10261f;
    color: #faf8f4;
    font-weight: 600;
}

.bo-guide-nav-link.is-active :deep(.el-icon) {
    color: #d4af63;
}

.bo-guide-cta {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    width: 100%;
    padding: 0.6rem 0.85rem;
    border-radius: 10px;
    background: #10261f;
    font-size: 0.8125rem;
    font-weight: 700;
    color: #faf8f4;
    text-decoration: none;
    transition: background 0.15s ease;
}

.bo-guide-cta:hover {
    background: #18382c;
}

/* Mobile Quick-Jump Pills */
.bo-mobile-pill {
    flex-shrink: 0;
    padding: 6px 12px;
    border-radius: 999px;
    background: #ffffff;
    color: #4a554f;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    box-shadow: 0 2px 6px rgba(16, 38, 31, 0.06);
}

.bo-mobile-pill.is-active {
    background: #10261f;
    color: #faf8f4;
}

/* ── Hero Overview Banner ───────────────────────────────────────── */
.bo-hero-banner {
    position: relative;
    overflow: hidden;
    border-radius: 20px;
    padding: 28px 24px;
    background: linear-gradient(145deg, #10261f 0%, #091813 100%);
    box-shadow: 0 20px 42px -24px rgba(16, 38, 31, 0.45);
}

@media (min-width: 640px) {
    .bo-hero-banner {
        padding: 36px 36px;
    }
}

.bo-hero-banner__grid {
    position: absolute;
    inset: 0;
    background-image:
        linear-gradient(to right, rgba(255, 255, 255, 0.035) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
    background-size: 36px 36px;
    pointer-events: none;
}

.bo-kicker-pill {
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.09em;
    padding: 4px 10px;
    border-radius: 6px;
    background: rgba(212, 175, 99, 0.18);
    color: #d4af63;
}

/* ── Cards & Badges ─────────────────────────────────────────────── */
.bo-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 24px;
    margin-bottom: 20px;
    box-shadow: 0 12px 32px -20px rgba(16, 38, 31, 0.14);
}

@media (min-width: 640px) {
    .bo-card {
        padding: 28px 30px;
    }
}

.bo-card--tinted {
    background: #f3efe8;
    box-shadow: none;
}

.bo-step-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 28px;
    padding: 0 9px;
    border-radius: 8px;
    background: #10261f;
    color: #d4af63;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11.5px;
    font-weight: 700;
    flex-shrink: 0;
}

.bo-icon-box {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: #f3efe8;
    color: #10261f;
    flex-shrink: 0;
}

.bo-tag {
    display: inline-flex;
    align-items: center;
    padding: 0.3rem 0.65rem;
    background: #ffffff;
    border-radius: 7px;
    font-size: 11.5px;
    font-weight: 600;
    color: #2f3b35;
    box-shadow: 0 1px 3px rgba(16, 38, 31, 0.06);
}

/* ── Buttons ────────────────────────────────────────────────────── */
.bo-btn-primary,
.bo-btn-secondary,
.bo-btn-gold,
.bo-btn-glass {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.8125rem;
    font-weight: 700;
    padding: 0.55rem 1rem;
    border-radius: 9px;
    text-decoration: none;
    transition: all 0.16s ease;
}

.bo-btn-primary {
    background: #10261f;
    color: #faf8f4;
}

.bo-btn-primary:hover {
    background: #18382c;
}

.bo-btn-secondary {
    background: #f3efe8;
    color: #10261f;
}

.bo-btn-secondary:hover {
    background: #e7e0d4;
}

.bo-btn-gold {
    background: #d4af63;
    color: #091813;
}

.bo-btn-gold:hover {
    background: #dfc07d;
}

.bo-btn-glass {
    background: rgba(255, 255, 255, 0.12);
    color: #faf8f4;
}

.bo-btn-glass:hover {
    background: rgba(255, 255, 255, 0.2);
}

.bo-btn-mini {
    display: block;
    text-align: center;
    font-size: 12.5px;
    font-weight: 700;
    color: #10261f;
    background: #ffffff;
    border-radius: 8px;
    padding: 0.45rem 0.6rem;
    text-decoration: none;
    box-shadow: 0 2px 6px rgba(16, 38, 31, 0.06);
    transition: all 0.15s ease;
}

.bo-btn-mini:hover {
    background: #10261f;
    color: #faf8f4;
}

/* ── Method & Mini Badges ───────────────────────────────────────── */
.bo-method-tag {
    font-size: 9.5px;
    font-weight: 700;
    letter-spacing: 0.05em;
    padding: 0.2rem 0.5rem;
    border-radius: 999px;
    white-space: nowrap;
    flex-shrink: 0;
}

.bo-method-tag--forest {
    background: #e6f0ea;
    color: #10261f;
}

.bo-method-tag--slate {
    background: #e9eef2;
    color: #243b53;
}

.bo-method-tag--gold {
    background: rgba(212, 175, 99, 0.24);
    color: #6b4e16;
}

.bo-method-tag--roast {
    background: #f2e8e3;
    color: #4a2e20;
}

.bo-mini-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 20px;
    height: 20px;
    padding: 0 5px;
    border-radius: 6px;
    background: #10261f;
    color: #faf8f4;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 10.5px;
    font-weight: 700;
}

.bo-mini-badge--gold {
    background: #d4af63;
    color: #091813;
}

/* ── Escrow Stages ──────────────────────────────────────────────── */
.bo-escrow-stage {
    border-radius: 10px;
    padding: 0.7rem 0.5rem;
    background: #ffffff;
    color: #2f3b35;
}

.bo-escrow-stage--gold {
    background: rgba(212, 175, 99, 0.22);
    color: #5c4312;
}

.bo-escrow-stage--slate {
    background: #e9eef2;
    color: #1e3a5f;
}

.bo-escrow-stage--forest {
    background: #10261f;
    color: #faf8f4;
}

/* ── Archive List ───────────────────────────────────────────────── */
.bo-archive-list {
    list-style: none;
    margin: 0;
    padding: 0;
    border-radius: 12px;
    overflow: hidden;
    background: #faf8f4;
}

.bo-archive-list li {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.65rem 0.85rem;
    font-size: 13px;
    font-weight: 500;
    color: #10261f;
}

.bo-archive-list li:nth-child(even) {
    background: #f3efe8;
}

.bo-archive-list li span:first-child {
    display: flex;
    align-items: center;
    gap: 0.45rem;
}

.bo-code-pill {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 10.5px;
    font-weight: 600;
    background: #ffffff;
    color: #18382c;
    padding: 0.15rem 0.45rem;
    border-radius: 5px;
    flex-shrink: 0;
}

/* ── Verification Chips ─────────────────────────────────────────── */
.bo-verify-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    background: #eef4f0;
    color: #10261f;
    font-size: 12px;
    font-weight: 700;
    padding: 0.4rem 0.85rem;
    border-radius: 999px;
}

/* ── AI Chat Bubbles ────────────────────────────────────────────── */
.bo-ai-bubble {
    display: inline-block;
    max-width: 88%;
    padding: 0.8rem 1rem;
    font-size: 13px;
    line-height: 1.55;
}

.bo-ai-bubble--user {
    background: #10261f;
    border-radius: 14px 14px 4px 14px;
    color: #faf8f4;
    text-align: left;
}

.bo-ai-bubble--bot {
    background: #ffffff;
    border-radius: 14px 14px 14px 4px;
    color: #2f3b35;
    box-shadow: 0 4px 14px -6px rgba(16, 38, 31, 0.12);
}

/* ── 10-Stage Journey Track ─────────────────────────────────────── */
.bo-journey-scroll {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    overflow-x: auto;
    padding: 0.9rem;
    background: #f3efe8;
    border-radius: 14px;
}

.bo-journey-node {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    background: #ffffff;
    border-radius: 10px;
    padding: 0.65rem 0.85rem;
    min-width: 92px;
    text-align: center;
    text-decoration: none;
    color: #18382c;
    flex-shrink: 0;
    box-shadow: 0 2px 8px rgba(16, 38, 31, 0.06);
    transition: all 0.18s ease;
}

.bo-journey-node:hover {
    transform: translateY(-2px);
    background: #10261f;
    color: #d4af63;
}

.bo-journey-node:hover .bo-journey-node__title {
    color: #faf8f4;
}

.bo-journey-node.is-highlight {
    background: #10261f;
    color: #d4af63;
}

.bo-journey-node.is-highlight .bo-journey-node__title {
    color: #faf8f4;
}

.bo-journey-node__title {
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
    color: #10261f;
}

/* ── Final CTA Card ─────────────────────────────────────────────── */
.bo-final-cta {
    padding: 34px 24px;
    border-radius: 20px;
    background: linear-gradient(145deg, #10261f 0%, #091813 100%);
    text-align: center;
    box-shadow: 0 20px 42px -24px rgba(16, 38, 31, 0.45);
}

.no-scrollbar::-webkit-scrollbar {
    display: none;
}

.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
