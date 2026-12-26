<script setup>
import { computed, ref } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const activeTab = ref('market');
const activeHeroTab = ref('intelligence');
const searchQuery = ref('');
const activeCategory = ref('All Markets');
const activeQuickFilter = ref('');
const timeframe = ref('1M');
const selectedLotCodes = ref(['LOT-UG-8821', 'LOT-UG-9042', 'LOT-RW-3021']);
const dischargePort = ref('dubai');
const aiPrompt = ref('');
const aiResult = ref({
    badge: 'AI Analysis & Calculation',
    updated: 'Computed against real-time ICE + UCDA price spreads',
    summary:
        'Uganda Robusta Screen 18 (LOT-UG-8821) provides a landed savings of $0.28/kg into Jebel Ali compared to equivalent Grade 2 Vietnam origins, with an earlier transit window of 18 days vs 28 days from Southeast Asia. Deforestation polygon coordinates for Masaka are compliant under EUDR Annex II guidelines.',
});

const buyModal = ref({
    open: false,
    lotCode: 'LOT-UG-8821',
    pricePerKg: 4.18,
    qtyMt: 19.2,
    submittedMessage: '',
});

const marketKpis = ref([
    { label: 'Available Volume', value: '1,284', unit: 'MT', meta: 'Physical inventory verified in warehouse', tone: 'primary' },
    { label: 'Active Lots', value: '86', unit: 'Lots', meta: 'Ready for immediate contract allocation', tone: 'primary' },
    { label: 'Open Spot Offers', value: '24', unit: 'Tranches', meta: 'Avg pricing: $4.15/kg FOB Mombasa', tone: 'secondary' },
    { label: 'Active Buyer RFQs', value: '18', unit: 'Demand Orders', meta: 'Aggregated bid volume: 540 MT', tone: 'primary', highlight: true },
]);

const quickFilters = [
    'Uganda Robusta (Screen 18)',
    'Bugisu Arabica AA',
    'Vietnam Robusta Gr.1',
    'EUDR Deforestation-Free',
    'FOB Mombasa < $4.20/kg',
    'Incoterm: CIF Jebel Ali',
];

const decisionPillars = [
    { label: 'Price Parity', value: '$4.15', unit: '/kg Spot', sub: 'Benchmark: $4.08/kg', metric: '+1.7% Spread', badge: 'Fair Value', tone: 'primary' },
    { label: 'Supply Availability', value: '1,284 MT', unit: '', sub: '86 lots listed on exchange', metric: 'Tightening', badge: 'Moderate', tone: 'secondary' },
    { label: 'Active Demand', value: '18 RFQs', unit: '', sub: 'Buyer target: Robusta Screen 18', metric: 'High Inflow', badge: 'Strong', tone: 'primary' },
    { label: 'Corridor Transit', value: '18–24 Days', unit: '', sub: 'Mombasa to Jebel Ali / Dubai', metric: 'Mombasa: 2.4d delay', badge: 'Normal', tone: 'neutral' },
    { label: 'Macro Risk Index', value: 'EUDR Compliance', unit: '', sub: 'GPS Polygon verification required', metric: 'Strict SLA', badge: 'Critical', tone: 'danger' },
];

const macroDrivers = [
    { label: 'Weather', value: 'Favorable (+0.4)', tone: 'primary' },
    { label: 'Vietnam Output', value: 'Drought (-12%)', tone: 'danger' },
    { label: 'FX UGX/USD', value: 'Stable (3,710)', tone: 'primary' },
    { label: 'Red Sea Shipping', value: 'Cape Reroute (+6d)', tone: 'secondary' },
];

const benchmarkRows = [
    { id: 1, commodity: 'Uganda Robusta', group: 'Robusta', origin: 'Mombasa (FOB)', grade: 'Screen 18', spot: '$4.18', chg: '+1.9%', chgTone: 'primary', volume: '420 MT', cta: 'View Lots', dot: 'primary' },
    { id: 2, commodity: 'Uganda Robusta', group: 'Robusta', origin: 'Mombasa (FOB)', grade: 'Screen 15', spot: '$4.02', chg: '+0.8%', chgTone: 'primary', volume: '310 MT', cta: 'View Lots', dot: 'primary' },
    { id: 3, commodity: 'Bugisu Arabica', group: 'Arabica', origin: 'Mombasa (FOB)', grade: 'Grade AA', spot: '$5.40', chg: '-0.4%', chgTone: 'danger', volume: '180 MT', cta: 'View Lots', dot: 'secondary' },
    { id: 4, commodity: 'Rwenzori Natural', group: 'Arabica', origin: 'Mombasa (FOB)', grade: 'Drugar Clean', spot: '$4.85', chg: '+2.1%', chgTone: 'primary', volume: '95 MT', cta: 'View Lots', dot: 'secondary' },
    { id: 5, commodity: 'Vietnam Robusta', group: 'Robusta', origin: 'Ho Chi Minh (FOB)', grade: 'Grade 2, 5%', spot: '$4.42', chg: '+3.2%', chgTone: 'primary', volume: '620 MT', cta: 'Compare', dot: 'muted' },
];

const parityRows = [
    { grade: 'Uganda Robusta (Kiboko)', ugx: 'UGX 12,400', usd: '$3.34/kg', logistics: '$0.32/kg', fob: '$4.18/kg', spread: '+$0.52/kg', margin: '12.4%' },
    { grade: 'Bugisu Arabica AA (Parchment)', ugx: 'UGX 16,500', usd: '$4.44/kg', logistics: '$0.38/kg', fob: '$5.40/kg', spread: '+$0.58/kg', margin: '10.7%' },
    { grade: 'Rwenzori Drugar Clean', ugx: 'UGX 14,800', usd: '$3.98/kg', logistics: '$0.35/kg', fob: '$4.85/kg', spread: '+$0.52/kg', margin: '10.7%' },
];

const originProfiles = [
    { country: 'Uganda', cycle: 'Main Crop Harvest', price: '$4.18/kg FOB', flow: 'Export Flow: High', tone: 'primary' },
    { country: 'Vietnam', cycle: 'Off-Season Transition', price: '$4.42/kg FOB', flow: 'Export Flow: Constrained', tone: 'secondary' },
    { country: 'Brazil', cycle: 'Conilon / Arabica Tail', price: '$4.65/kg FOB', flow: 'Export Flow: Peak', tone: 'primary' },
    { country: 'Ethiopia', cycle: 'Washed Prep / ECX', price: '$5.90/kg FOB', flow: 'Export Flow: Moderate', tone: 'muted' },
];

const balanceMetrics = [
    { label: 'East Africa Supply Pressure', value: '68% (Adequate)', pct: 68, tone: 'primary' },
    { label: 'European / UAE Buyer Demand', value: '84% (High Appetite)', pct: 84, tone: 'secondary' },
    { label: 'EUDR Traceability Readiness', value: '91% (Compliant)', pct: 91, tone: 'primary' },
];

const opportunities = [
    {
        tag: 'Price Arbitrage',
        metric: '-$0.24/kg Spread',
        title: 'Uganda Screen 18 Discount vs Vietnam',
        body: 'Vietnamese drought has elevated Ho Chi Minh FOB to $4.42/kg. Uganda Screen 18 at $4.18/kg FOB offers instant $240/MT cost reduction for identical soluble/espresso specs.',
        cta: 'Review Matching Lots (6 Available)',
        tone: 'primary',
    },
    {
        tag: 'Origin Alert',
        metric: '120 MT Tranche',
        title: 'Verified Deforestation-Free Bugisu AA',
        body: 'Direct cooperative lot from Mbale with validated polygon coordinate boundaries on chain. Zero risk under EU Deforestation Regulation enforcement.',
        cta: 'Access Inspection Certs',
        tone: 'secondary',
    },
    {
        tag: 'Freight Optimizer',
        metric: 'Jebel Ali Route',
        title: 'Consolidated UAE Direct Vessel Slot',
        body: 'Anchor buyer departing Mombasa on Maersk feeder line Nov 4. Booking open for 4x 20ft FCLs at discounted negotiated rate of $1,450/box.',
        cta: 'Join Shipping Slot',
        tone: 'tertiary',
    },
];

const spotLots = [
    {
        code: 'LOT-UG-8821',
        spec: 'Uganda Screen 18 Robusta Clean',
        origin: 'Masaka / Central',
        altitude: '1,200m ASL',
        grade: 'Fine Robusta 83.5',
        gradeTone: 'primary',
        volMt: 60.0,
        bags: '1,000 Bags (60kg)',
        price: 4.18,
        totalUsd: '$250,800 Total',
        moisture: '11.8%',
        seller: 'Great Lakes Ltd',
        sellerNote: 'Tier-1 Exporter · Escrow Ready',
        eudr: '100% Mapped',
        landedDubai: '$4.48/kg',
        defects: '2/300g',
        bucket: 'Robusta',
    },
    {
        code: 'LOT-UG-9042',
        spec: 'Bugisu Arabica Grade AA Washed',
        origin: 'Mt. Elgon / Mbale',
        altitude: '1,850m ASL',
        grade: 'Specialty 86.0',
        gradeTone: 'secondary',
        volMt: 19.2,
        bags: '320 Bags (60kg)',
        price: 5.40,
        totalUsd: '$103,680 Total',
        moisture: '11.4%',
        seller: 'Mbale Coffee Union',
        sellerNote: 'EUDR Certified Polygon',
        eudr: '100% Mapped',
        landedDubai: '$5.72/kg',
        defects: '0/300g',
        bucket: 'Arabica AA',
    },
    {
        code: 'LOT-RW-3021',
        spec: 'Rwenzori Natural Drugar Arabica',
        origin: 'Kasese / Rwenzori',
        altitude: '1,600m ASL',
        grade: 'Commercial 82.5',
        gradeTone: 'neutral',
        volMt: 38.4,
        bags: '640 Bags (60kg)',
        price: 4.85,
        totalUsd: '$186,240 Total',
        moisture: '12.1%',
        seller: 'Rwenzori Apex Mill',
        sellerNote: 'Direct Origin Warehoused',
        eudr: 'In Verification',
        landedDubai: '$5.16/kg',
        defects: '4/300g',
        bucket: 'Natural Arabica',
    },
    {
        code: 'LOT-UG-7714',
        spec: 'Uganda Screen 15 Robusta Standard',
        origin: 'Luweero / Central',
        altitude: '1,150m ASL',
        grade: 'Commercial 80.0',
        gradeTone: 'neutral',
        volMt: 76.8,
        bags: '1,280 Bags (60kg)',
        price: 4.02,
        totalUsd: '$308,736 Total',
        moisture: '12.0%',
        seller: 'Nalukolongo Hub',
        sellerNote: 'UCDA Stamp Verified',
        eudr: '100% Mapped',
        landedDubai: '$4.34/kg',
        defects: '5/300g',
        bucket: 'Robusta',
    },
    {
        code: 'LOT-TZ-4402',
        spec: 'Tanzania Kilimanjaro Plantation AA',
        origin: 'Moshi / Northern',
        altitude: '1,700m ASL',
        grade: 'Specialty 84.5',
        gradeTone: 'secondary',
        volMt: 21.6,
        bags: '360 Bags (60kg)',
        price: 5.25,
        totalUsd: '$113,400 Total',
        moisture: '11.6%',
        seller: 'Kilimanjaro Traders',
        sellerNote: 'Dar es Salaam Port Ready',
        eudr: '100% Mapped',
        landedDubai: '$5.58/kg',
        defects: '1/300g',
        bucket: 'Arabica AA',
    },
];

const portCorridors = [
    { port: 'Port of Mombasa (KE)', detail: 'Anchor wait: 2.4 days · Berth turnaround: 36h', badge: 'Fluid', tone: 'primary' },
    { port: 'Jebel Ali Terminal (UAE)', detail: 'Transit corridor: 18–22 days direct feeder', badge: 'Optimal', tone: 'primary' },
    { port: 'Rotterdam Terminal (NL)', detail: 'Cape of Good Hope reroute: 32–36 days transit', badge: '+6d Delay', tone: 'secondary' },
];

const microclimates = [
    { region: 'Mukono / Masaka (UG)', status: 'Optimal', tone: 'primary', metrics: '24°C · Rain: 45mm/wk', note: 'Drying conditions ideal on raised patios. Cherry uniform ripening confirmed.' },
    { region: 'Mbale / Bugisu (UG)', status: 'Normal', tone: 'primary', metrics: '19°C · Rain: 60mm/wk', note: 'Mountain showers steady. Pulping washing stations running at 100% capacity.' },
    { region: 'Central Highlands (VN)', status: 'Drought Alert', tone: 'danger', metrics: '32°C · Rain: -35% norm', note: 'Dak Lak province groundwater depletion. Projected 10-15% crop reduction.' },
    { region: 'Cerrado Mineiro (BR)', status: 'Moderate', tone: 'secondary', metrics: '28°C · Rain: Dry season', note: 'Flowering initiated under irrigated sections; awaiting broad seasonal rains.' },
];

const wires = [
    { source: 'European Commission · EUDR', age: '2 hours ago', title: 'EU Parliament Confirms Traceability Standards for East African Exporters', body: 'Due diligence statements with polygon geo-coordinates validated via national coffee registries are recognized as priority fast-track entries.', tone: 'primary' },
    { source: 'Uganda Coffee Development Authority', age: '5 hours ago', title: 'September Coffee Export Volume Reaches Record 785,000 Bags', body: 'High international Robusta prices spur farmer deliveries and rapid processing turnaround across Greater Masaka.', tone: 'secondary' },
    { source: 'Freight Rate Monitor', age: 'Yesterday', title: 'Bunker Fuel Surcharges Stabilize on Middle East Shipping Lanes', body: 'Mombasa to Jebel Ali container rates flat at $1,400 to $1,550 for 20-foot standard dry boxes.', tone: 'neutral' },
];

const scheduleItems = [
    { day: 'Today', time: '14:00', title: 'UCDA Central Quality Floor', note: 'Daily price guide release & sample inspections', accent: true },
    { day: 'Tomorrow', time: '10:00', title: 'Dubai Roaster Group Tender Deadline', note: 'RFQ matching closing for 300 MT Robusta', accent: false },
    { day: '28 Oct', time: '18:00', title: 'CMA CGM Mombasa Terminal Cut-off', note: 'Voyage 409E gate-in deadline for Jebel Ali discharge', accent: false },
];

const auditChecklist = [
    { title: 'Price Competitiveness', note: 'Validated within 1.7% of official ICE/UCDA parity benchmarks.', ok: true },
    { title: 'Moisture & Grade Verification', note: 'Under 12.0% moisture, CQI score verified by certified Q-grader.', ok: true },
    { title: 'EUDR Polygon Geo-Mapping', note: 'Farm boundaries digitized and cross-verified with satellite deforestation maps.', ok: true },
    { title: 'Escrow Account Clearance', note: 'Direct custody tier-1 bank account (Stanbic Uganda) verified active.', ok: true },
    { title: 'Physical Warehouse Inspection', note: 'Coffee inspected in dry palletized bags with phytosanitary permit on file.', ok: true },
    { title: 'Vessel Space Guarantee', note: 'Container booking pending final carrier allocation (within 48h).', ok: false },
];

const suggestedAiPrompts = [
    { label: 'Compare selected Robusta lots Landed Dubai', query: 'Compare these three Uganda Robusta lots based on landed cost in Dubai' },
    { label: 'Uganda vs Vietnam arbitrage spread', query: 'What is the price arbitrage between Uganda and Vietnam right now?' },
    { label: 'Verify EUDR compliance for LOT-UG-8821', query: 'Verify EUDR deforestation risk for LOT-UG-8821 Masaka' },
];

const filteredBenchmarks = computed(() => {
    if (activeCategory.value === 'All Markets') return benchmarkRows;
    if (activeCategory.value === 'Uganda Floor') return benchmarkRows.filter((r) => r.origin.includes('Mombasa'));
    return benchmarkRows.filter((r) => r.group === activeCategory.value);
});

const filteredLots = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return spotLots.filter((lot) => {
        if (activeQuickFilter.value === 'EUDR Deforestation-Free' && lot.eudr !== '100% Mapped') return false;
        if (activeQuickFilter.value === 'FOB Mombasa < $4.20/kg' && lot.price >= 4.2) return false;
        if (activeQuickFilter.value === 'Uganda Robusta (Screen 18)' && !lot.code.includes('8821')) return false;
        if (activeQuickFilter.value === 'Bugisu Arabica AA' && !lot.code.includes('9042')) return false;
        if (!q) return true;
        return [lot.code, lot.spec, lot.origin, lot.grade, lot.seller].join(' ').toLowerCase().includes(q);
    });
});

const comparedLots = computed(() => {
    const picks = spotLots.filter((l) => selectedLotCodes.value.includes(l.code));
    return picks.length ? picks.slice(0, 3) : spotLots.slice(0, 3);
});

const oceanFreightRate = computed(() => {
    if (dischargePort.value === 'rotterdam') return 0.22;
    if (dischargePort.value === 'houston') return 0.26;
    return 0.14;
});

const landedCostPerKg = computed(() => (4.18 + 0.08 + oceanFreightRate.value + 0.02 + 0.06).toFixed(2));
const modalTotalUsd = computed(() => (buyModal.value.qtyMt * 1000 * buyModal.value.pricePerKg).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

function toggleLotSelection(code) {
    if (selectedLotCodes.value.includes(code)) {
        selectedLotCodes.value = selectedLotCodes.value.filter((c) => c !== code);
    } else {
        selectedLotCodes.value = [...selectedLotCodes.value, code];
    }
}

function openBuyModal(lot) {
    buyModal.value = {
        open: true,
        lotCode: lot.code,
        pricePerKg: lot.price,
        qtyMt: lot.volMt,
        submittedMessage: '',
    };
}

function confirmAllocation() {
    buyModal.value.submittedMessage = `Stanbic Escrow deposit order generated for ${buyModal.value.lotCode}.`;
    setTimeout(() => {
        buyModal.value.open = false;
    }, 900);
}

function submitAiPrompt(query) {
    const q = (query ?? aiPrompt.value).trim();
    if (!q) return;
    aiPrompt.value = q;
    aiResult.value = {
        badge: 'Bean Origin AI Active Analysis',
        updated: 'Just updated',
        summary: `Query "${q}" evaluated against live Mombasa & ICE desks: LOT-UG-8821 trades at a 1.7% discount to parity with CIF Dubai estimated at $${landedCostPerKg.value}/kg and EUDR polygon clearance active.`,
    };
}

function tagTone(tone) {
    if (tone === 'primary') return 'success';
    if (tone === 'secondary') return 'warning';
    if (tone === 'danger') return 'danger';
    return 'info';
}

function goToHeroTab(tab, targetId) {
    activeHeroTab.value = tab;
    document.getElementById(targetId)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>

<template>
    <MainLayout title="Coffee Market">
        <div class="mkt-page">
            <header class="mkt-hero">
                <div class="mkt-hero__top">
                    <div>
                        <p class="mkt-eyebrow">Bean Origin <span>/</span> Live Market <span>/</span> Exchange</p>
                        <div class="mkt-title-row">
                            <h1 class="mkt-title">Coffee Market</h1>
                            <el-tag type="success" effect="dark" round>
                                <i class="bi bi-broadcast" aria-hidden="true"></i> Live Floor
                            </el-tag>
                        </div>
                        <p class="mkt-subtitle">Institutional coffee market intelligence, benchmark parity, and real-time physical lot execution.</p>
                    </div>

                    <nav class="mkt-hero-tabs" aria-label="Coffee market sections">
                        <a href="#market-intelligence" class="mkt-hero-tab" :class="{ 'is-active': activeHeroTab === 'intelligence' }" :aria-current="activeHeroTab === 'intelligence' ? 'location' : undefined" @click.prevent="goToHeroTab('intelligence', 'market-intelligence')">
                            <i class="bi bi-bar-chart-steps" aria-hidden="true"></i><span>Market Intelligence</span>
                        </a>
                        <a href="#benchmark-parity" class="mkt-hero-tab" :class="{ 'is-active': activeHeroTab === 'parity' }" :aria-current="activeHeroTab === 'parity' ? 'location' : undefined" @click.prevent="goToHeroTab('parity', 'benchmark-parity')">
                            <i class="bi bi-graph-up-arrow" aria-hidden="true"></i><span>Benchmark Parity</span>
                        </a>
                        <a href="#origin-profiles" class="mkt-hero-tab" :class="{ 'is-active': activeHeroTab === 'origins' }" :aria-current="activeHeroTab === 'origins' ? 'location' : undefined" @click.prevent="goToHeroTab('origins', 'origin-profiles')">
                            <i class="bi bi-geo-alt" aria-hidden="true"></i><span>Origin Profiles</span>
                        </a>
                        <a href="#physical-lot-execution" class="mkt-hero-tab" :class="{ 'is-active': activeHeroTab === 'lots' }" :aria-current="activeHeroTab === 'lots' ? 'location' : undefined" @click.prevent="goToHeroTab('lots', 'physical-lot-execution')">
                            <i class="bi bi-cup-hot" aria-hidden="true"></i><span>Physical Lot Execution</span>
                        </a>
                        <a href="#trade-tools" class="mkt-hero-tab" :class="{ 'is-active': activeHeroTab === 'tools' }" :aria-current="activeHeroTab === 'tools' ? 'location' : undefined" @click.prevent="goToHeroTab('tools', 'trade-tools')">
                            <i class="bi bi-columns-gap" aria-hidden="true"></i><span>Trade Tools</span>
                        </a>
                        <a href="#market-advisor" class="mkt-hero-tab" :class="{ 'is-active': activeHeroTab === 'advisor' }" :aria-current="activeHeroTab === 'advisor' ? 'location' : undefined" @click.prevent="goToHeroTab('advisor', 'market-advisor')">
                            <i class="bi bi-stars" aria-hidden="true"></i><span>Market Advisor</span>
                        </a>
                    </nav>
                </div>

                <div class="mkt-ribbon">
                    <div class="mkt-ribbon__group">
                        <span class="mkt-ribbon__live"><i class="bi bi-activity" aria-hidden="true"></i> Trading Session Open</span>
                        <span>Last tick: 42s ago</span>
                        <span>Coverage: <strong>East Africa · LatAm · SE Asia</strong></span>
                        <span>Currency: <strong>USD/kg (Metric)</strong></span>
                        <span>Feeds: <strong>ICO · ICE Futures · UCDA</strong></span>
                    </div>
                    <span class="mkt-chip mkt-chip--muted">Validated Parity</span>
                </div>

                <div class="mkt-kpis">
                    <article
                        v-for="kpi in marketKpis"
                        :key="kpi.label"
                        class="mkt-kpi"
                        :class="{ 'is-highlight': kpi.highlight }"
                    >
                        <div class="mkt-kpi__top">
                            <span>{{ kpi.label }}</span>
                            <el-tag :type="tagTone(kpi.tone)" size="small" effect="plain" round>{{ kpi.unit }}</el-tag>
                        </div>
                        <strong class="mkt-kpi__value">{{ kpi.value }}</strong>
                        <small>{{ kpi.meta }}</small>
                    </article>
                </div>
            </header>

            <nav class="mkt-filter-bar" aria-label="Market search and tabs">
                <div class="mkt-filter-row">
                    <el-input
                        v-model="searchQuery"
                        clearable
                        placeholder="Search coffee, origin, grade, warehouse, lot reference (e.g. Uganda Screen 18, Bugisu AA)..."
                    >
                        <template #prefix><i class="bi bi-search" aria-hidden="true"></i></template>
                    </el-input>
                    <div class="mkt-seg-tabs" role="group">
                        <button type="button" class="mkt-seg-tab" :class="{ 'is-active': activeTab === 'market' }" @click="activeTab = 'market'">
                            Market Overview <span class="mkt-seg-count">{{ spotLots.length }}</span>
                        </button>
                        <button type="button" class="mkt-seg-tab" :class="{ 'is-active': activeTab === 'parity' }" @click="activeTab = 'parity'">
                            Parity &amp; Freight <span class="mkt-seg-count">{{ parityRows.length }}</span>
                        </button>
                    </div>
                </div>

                <div class="mkt-chips">
                    <span class="mkt-eyebrow-sm">Quick Select:</span>
                    <button
                        v-for="qf in quickFilters"
                        :key="qf"
                        type="button"
                        class="mkt-chip mkt-chip--interactive"
                        :class="{ 'is-active': activeQuickFilter === qf }"
                        @click="activeQuickFilter = activeQuickFilter === qf ? '' : qf"
                    >
                        {{ qf }}
                    </button>
                </div>
            </nav>

            <section id="market-intelligence" class="mkt-card mkt-anchor-section">
                <div class="mkt-card__head">
                    <div>
                        <h2><i class="bi bi-bar-chart-steps" aria-hidden="true"></i> Market Decision Center</h2>
                        <p>Aggregated execution indicators calibrated against spot physical flows &amp; ICE benchmarks.</p>
                    </div>
                    <span class="mkt-chip mkt-chip--fixed">Composite Sentiment: <strong>BUY-ACCUMULATE</strong></span>
                </div>

                <div class="mkt-pillars">
                    <article v-for="p in decisionPillars" :key="p.label" class="mkt-pillar">
                        <div>
                            <small class="mkt-eyebrow-sm">{{ p.label }}</small>
                            <strong class="mkt-pillar__val">{{ p.value }} <small>{{ p.unit }}</small></strong>
                            <div class="mkt-muted-sm">{{ p.sub }}</div>
                        </div>
                        <div class="mkt-pillar__foot">
                            <span :class="`mkt-text-${p.tone}`" class="mkt-mono-xs">{{ p.metric }}</span>
                            <el-tag :type="tagTone(p.tone)" size="small" effect="plain" round>{{ p.badge }}</el-tag>
                        </div>
                    </article>
                </div>

                <div class="mkt-drivers">
                    <span class="mkt-muted-sm">Core Macro Drivers:</span>
                    <div class="mkt-chips">
                        <span v-for="d in macroDrivers" :key="d.label" class="mkt-chip mkt-chip--muted">
                            {{ d.label }}: <strong :class="`mkt-text-${d.tone}`">{{ d.value }}</strong>
                        </span>
                    </div>
                </div>
            </section>

            <div class="mkt-split-12">
                <section id="benchmark-parity" class="mkt-card mkt-col-8 mkt-records mkt-anchor-section">
                    <div class="mkt-record-toolbar">
                        <div>
                            <h2>Cash Market Benchmark Prices</h2>
                            <p>Official exchange benchmark prices updated continuously</p>
                        </div>
                        <div class="mkt-seg-tabs">
                            <button
                                v-for="cat in ['All Markets', 'Robusta', 'Arabica', 'Uganda Floor']"
                                :key="cat"
                                type="button"
                                class="mkt-seg-tab"
                                :class="{ 'is-active': activeCategory === cat }"
                                @click="activeCategory = cat"
                            >
                                {{ cat }}
                            </button>
                        </div>
                    </div>

                    <div class="mkt-table-frame">
                        <el-table :data="filteredBenchmarks" row-key="id" stripe class="mkt-el-table">
                            <el-table-column label="Commodity" min-width="155">
                                <template #default="{ row }">
                                    <span class="mkt-dot" :class="`is-${row.dot}`"></span>
                                    <strong>{{ row.commodity }}</strong>
                                </template>
                            </el-table-column>
                            <el-table-column prop="origin" label="Origin / Port" min-width="135" />
                            <el-table-column label="Grade" min-width="115">
                                <template #default="{ row }">
                                    <span class="mkt-chip mkt-chip--muted">{{ row.grade }}</span>
                                </template>
                            </el-table-column>
                            <el-table-column label="Spot ($/kg)" min-width="95" align="right">
                                <template #default="{ row }">
                                    <strong class="mkt-mono">{{ row.spot }}</strong>
                                </template>
                            </el-table-column>
                            <el-table-column label="24h Chg" min-width="90" align="right">
                                <template #default="{ row }">
                                    <strong class="mkt-mono" :class="`mkt-text-${row.chgTone}`">{{ row.chg }}</strong>
                                </template>
                            </el-table-column>
                            <el-table-column prop="volume" label="24h Volume" min-width="95" align="right" />
                            <el-table-column label="Action" width="105" align="right">
                                <template #default="{ row }">
                                    <el-button link type="primary">{{ row.cta }}</el-button>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <div class="mkt-foot-strip">
                        <span>Benchmark basis: 60kg export bags, seaworthy jute or grainpro lined.</span>
                        <a href="#" class="mkt-link">Complete Pricing Sheet →</a>
                    </div>
                </section>

                <section class="mkt-card mkt-col-4">
                    <div class="mkt-card__head">
                        <div>
                            <h2>Price Trajectory &amp; Spreads</h2>
                            <p>Uganda Screen 18 vs ICE Robusta Futures</p>
                        </div>
                        <div class="mkt-seg-tabs">
                            <button
                                v-for="tf in ['1M', '3M', '1Y']"
                                :key="tf"
                                type="button"
                                class="mkt-seg-tab"
                                :class="{ 'is-active': timeframe === tf }"
                                @click="timeframe = tf"
                            >
                                {{ tf }}
                            </button>
                        </div>
                    </div>

                    <div class="mkt-chart-box">
                        <div class="mkt-chart-legend">
                            <span><i class="mkt-dot is-primary"></i> UG Robusta Scr 18 ($4.18)</span>
                            <span><i class="mkt-dot is-secondary"></i> ICE Robusta London ($4.05)</span>
                        </div>
                        <svg class="mkt-svg" viewBox="0 0 360 132">
                            <line stroke="#bec9c2" stroke-dasharray="2,2" stroke-opacity="0.35" x1="0" x2="360" y1="22" y2="22" />
                            <line stroke="#bec9c2" stroke-dasharray="2,2" stroke-opacity="0.35" x1="0" x2="360" y1="62" y2="62" />
                            <line stroke="#bec9c2" stroke-dasharray="2,2" stroke-opacity="0.35" x1="0" x2="360" y1="102" y2="102" />
                            <polygon fill="#004532" fill-opacity="0.09" points="10,108 50,94 90,100 130,78 170,74 210,58 250,53 290,39 330,34 350,29 350,128 10,128" />
                            <polyline fill="none" points="10,108 50,94 90,100 130,78 170,74 210,58 250,53 290,39 330,34 350,29" stroke="#004532" stroke-width="2.5" />
                            <polyline fill="none" stroke="#725a42" stroke-dasharray="3,3" stroke-width="1.8" points="10,118 50,113 90,108 130,93 170,86 210,78 250,70 290,59 330,54 350,49" />
                            <circle cx="350" cy="29" fill="#004532" r="4" />
                        </svg>
                        <div class="mkt-chart-axis">
                            <span>30 Days Ago</span>
                            <span>15 Days Ago</span>
                            <strong class="mkt-text-primary">Today ({{ timeframe }})</strong>
                        </div>
                    </div>

                    <div class="mkt-panel">
                        <div class="mkt-kv">
                            <span class="mkt-muted-sm">Mombasa Export Parity:</span>
                            <strong class="mkt-text-primary">+13.4 c/lb over ICE</strong>
                        </div>
                        <p class="mkt-muted-sm">East African screen 18 quality premium holds firm due to tight European port stocks.</p>
                    </div>
                </section>
            </div>

                <section class="mkt-card mkt-records">
                <div class="mkt-record-toolbar">
                    <div>
                        <h2>Farmgate Parity vs. FOB Mombasa Export Arbitrage</h2>
                        <p>Live transparent breakdown of internal buying costs in Uganda Shillings (UGX) to FOB ocean export margin.</p>
                    </div>
                    <span class="mkt-mono-xs">FX Parity Basis: 1 USD = 3,710 UGX</span>
                </div>

                <div class="mkt-table-frame">
                    <el-table :data="parityRows" row-key="grade" stripe class="mkt-el-table">
                        <el-table-column prop="grade" label="Coffee Type / Origin" min-width="190" />
                        <el-table-column prop="ugx" label="Farmgate (UGX/kg)" min-width="130" />
                        <el-table-column prop="usd" label="Farmgate USD Equiv." min-width="135" />
                        <el-table-column prop="logistics" label="Milling & Trucking" min-width="125" />
                        <el-table-column prop="fob" label="FOB Mombasa Price" min-width="130" />
                        <el-table-column label="Gross Spread ($/kg)" min-width="125" align="right">
                            <template #default="{ row }">
                                <strong class="mkt-mono mkt-text-primary">{{ row.spread }}</strong>
                            </template>
                        </el-table-column>
                        <el-table-column label="Gross Margin %" min-width="115" align="right">
                            <template #default="{ row }">
                                <el-tag type="success" effect="plain" round>{{ row.margin }}</el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column label="Origin Action" width="120" align="right">
                            <template #default>
                                <el-button size="small">Audit Parity</el-button>
                            </template>
                        </el-table-column>
                    </el-table>
                </div>
            </section>

            <div class="mkt-split-12">
                <section id="origin-profiles" class="mkt-card mkt-col-8 mkt-anchor-section">
                    <div class="mkt-card__head">
                        <div>
                            <h2>Primary Origin Execution Profiles</h2>
                            <p>Production calendar cycles and export availability</p>
                        </div>
                        <span class="mkt-muted-sm">8 Key Origins Tracked</span>
                    </div>
                    <div class="mkt-origins-grid">
                        <article v-for="o in originProfiles" :key="o.country" class="mkt-panel">
                            <div class="mkt-kv">
                                <strong>{{ o.country }}</strong>
                                <span class="mkt-dot" :class="`is-${o.tone}`"></span>
                            </div>
                            <small class="mkt-muted-sm">{{ o.cycle }}</small>
                            <strong class="mkt-mono">{{ o.price }}</strong>
                            <span class="mkt-mono-xs" :class="`mkt-text-${o.tone}`">{{ o.flow }}</span>
                        </article>
                    </div>
                </section>

                <section class="mkt-card mkt-col-4">
                    <div class="mkt-card__head">
                        <div>
                            <h2>Market Balance Metric</h2>
                            <p>Physical spot inventory vs recorded procurement orders</p>
                        </div>
                    </div>
                    <div class="mkt-stack">
                        <div v-for="m in balanceMetrics" :key="m.label">
                            <div class="mkt-kv mkt-kv--sm">
                                <strong>{{ m.label }}</strong>
                                <span :class="`mkt-text-${m.tone}`">{{ m.value }}</span>
                            </div>
                            <div class="mkt-bar">
                                <div class="mkt-bar__fill" :class="{ 'is-secondary': m.tone === 'secondary' }" :style="{ width: `${m.pct}%` }"></div>
                            </div>
                        </div>
                    </div>
                    <div class="mkt-panel mkt-kv">
                        <span class="mkt-muted-sm">Physical Balance Outlook:</span>
                        <strong class="mkt-text-primary">Bullish on Robusta Screener</strong>
                    </div>
                </section>
            </div>

            <section class="mkt-opportunities">
                <article v-for="op in opportunities" :key="op.title" class="mkt-card">
                    <div>
                        <div class="mkt-kv">
                            <el-tag :type="tagTone(op.tone)" size="small" effect="plain" round>{{ op.tag }}</el-tag>
                            <span class="mkt-mono-xs mkt-text-primary">{{ op.metric }}</span>
                        </div>
                        <h3 class="mkt-op-title">{{ op.title }}</h3>
                        <p class="mkt-muted-sm">{{ op.body }}</p>
                    </div>
                    <el-button class="mkt-btn mkt-btn--block">{{ op.cta }}</el-button>
                </article>
            </section>

            <section id="physical-lot-execution" class="mkt-card mkt-records mkt-anchor-section">
                <div class="mkt-record-toolbar">
                    <div>
                        <h2>Buy Coffee — Spot &amp; Forward Lots</h2>
                        <p>Inspected physical coffee available for immediate purchase, escrow allocation, or firm negotiation.</p>
                    </div>
                    <div class="mkt-actions">
                        <el-button class="mkt-btn">
                            <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                            <span>Compare Selected ({{ selectedLotCodes.length }})</span>
                        </el-button>
                        <span class="mkt-muted-sm">Showing <strong>{{ filteredLots.length }} of 86 Lots</strong></span>
                    </div>
                </div>

                <div class="mkt-table-frame">
                    <el-table :data="filteredLots" row-key="code" stripe class="mkt-el-table">
                        <el-table-column width="46">
                            <template #default="{ row }">
                                <input
                                    type="checkbox"
                                    :checked="selectedLotCodes.includes(row.code)"
                                    @change="toggleLotSelection(row.code)"
                                >
                            </template>
                        </el-table-column>
                        <el-table-column label="Lot Code / Coffee Spec" min-width="195">
                            <template #default="{ row }">
                                <strong>{{ row.code }}</strong>
                                <small class="mkt-row-sub">{{ row.spec }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Origin / Region" min-width="135">
                            <template #default="{ row }">
                                <span>{{ row.origin }}</span>
                                <small class="mkt-row-sub mkt-mono">{{ row.altitude }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Grade & CQI" min-width="140">
                            <template #default="{ row }">
                                <el-tag :type="tagTone(row.gradeTone)" size="small" effect="plain" round>{{ row.grade }}</el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column label="Available Vol." min-width="120" align="right">
                            <template #default="{ row }">
                                <strong class="mkt-mono">{{ row.volMt.toFixed(1) }} MT</strong>
                                <small class="mkt-row-sub">{{ row.bags }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Price (FOB Mombasa)" min-width="125" align="right">
                            <template #default="{ row }">
                                <strong class="mkt-mono">${{ row.price.toFixed(2) }} <small>/kg</small></strong>
                                <small class="mkt-row-sub mkt-mono">{{ row.totalUsd }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column prop="moisture" label="Moisture" width="90" align="right" />
                        <el-table-column label="Seller Verification" min-width="165">
                            <template #default="{ row }">
                                <strong><i class="bi bi-patch-check-fill mkt-text-primary" aria-hidden="true"></i> {{ row.seller }}</strong>
                                <small class="mkt-row-sub">{{ row.sellerNote }}</small>
                            </template>
                        </el-table-column>
                        <el-table-column label="Actions" width="145" align="right" fixed="right">
                            <template #default="{ row }">
                                <el-button type="primary" size="small" @click="openBuyModal(row)">Buy</el-button>
                                <el-button size="small">Offer</el-button>
                            </template>
                        </el-table-column>
                    </el-table>
                </div>
            </section>

            <section id="trade-tools" class="mkt-card mkt-anchor-section">
                <div class="mkt-card__head">
                    <div>
                        <h2>Active Lot Comparison Matrix</h2>
                        <p>Technical audit of the selected candidate lots for purchase</p>
                    </div>
                    <button type="button" class="mkt-link-btn" @click="selectedLotCodes = ['LOT-UG-8821', 'LOT-UG-9042', 'LOT-RW-3021']">Reset Selection</button>
                </div>
                <div class="mkt-compare-grid">
                    <article v-for="lot in comparedLots" :key="lot.code" class="mkt-panel mkt-compare-card">
                        <div>
                            <div class="mkt-kv">
                                <strong>{{ lot.code }}</strong>
                                <el-tag :type="tagTone(lot.gradeTone)" size="small" effect="plain" round>{{ lot.bucket }}</el-tag>
                            </div>
                            <div class="mkt-compare-price">${{ lot.price.toFixed(2) }}/kg FOB</div>
                            <small class="mkt-muted-sm">{{ lot.spec }} · {{ lot.origin }}</small>
                            <div class="mkt-compare-rows">
                                <div class="mkt-kv mkt-kv--sm"><span>CQI Cup Score:</span><strong>{{ lot.grade }}</strong></div>
                                <div class="mkt-kv mkt-kv--sm"><span>Altitude:</span><strong>{{ lot.altitude }}</strong></div>
                                <div class="mkt-kv mkt-kv--sm"><span>Moisture &amp; Def:</span><strong>{{ lot.moisture }} · {{ lot.defects }}</strong></div>
                                <div class="mkt-kv mkt-kv--sm"><span>EUDR Polygons:</span><strong class="mkt-text-primary">{{ lot.eudr }}</strong></div>
                                <div class="mkt-kv mkt-kv--sm"><span>Landed Dubai Est:</span><strong>{{ lot.landedDubai }}</strong></div>
                            </div>
                        </div>
                        <el-button type="primary" class="mkt-btn mkt-btn--primary mkt-btn--block" @click="openBuyModal(lot)">
                            Select for Allocation
                        </el-button>
                    </article>
                </div>
            </section>

            <div class="mkt-split-2">
                <section class="mkt-card">
                    <div class="mkt-card__head">
                        <div>
                            <h2>Total Landed Cost Engine</h2>
                            <p>Dynamic freight, port fees, &amp; cargo insurance simulator</p>
                        </div>
                        <el-select v-model="dischargePort" class="mkt-port-select">
                            <el-option label="Jebel Ali (Dubai)" value="dubai" />
                            <el-option label="Rotterdam (Europe)" value="rotterdam" />
                            <el-option label="Houston (USA)" value="houston" />
                        </el-select>
                    </div>
                    <div class="mkt-stack">
                        <div class="mkt-panel mkt-kv"><span>Base FOB Mombasa Price</span><strong class="mkt-mono">$4.18 / kg</strong></div>
                        <div class="mkt-panel mkt-kv"><span>Inland Rail / Trucking Transit (Kampala → Mombasa)</span><strong class="mkt-mono">$0.08 / kg</strong></div>
                        <div class="mkt-panel mkt-kv"><span>Ocean Freight (Per 20ft FCL 19.2 MT)</span><strong class="mkt-mono">${{ oceanFreightRate.toFixed(2) }} / kg</strong></div>
                        <div class="mkt-panel mkt-kv"><span>Marine Cargo Insurance (All-Risk 110%)</span><strong class="mkt-mono">$0.02 / kg</strong></div>
                        <div class="mkt-panel mkt-kv"><span>Port Handling &amp; Pre-Shipment Inspection (SGS)</span><strong class="mkt-mono">$0.06 / kg</strong></div>
                    </div>
                    <div class="mkt-total-banner">
                        <div>
                            <small>Estimated CIF Landed Rate</small>
                            <span>Full transit guarantee included</span>
                        </div>
                        <strong>${{ landedCostPerKg }} <small>/kg</small></strong>
                    </div>
                </section>

                <section class="mkt-card">
                    <div class="mkt-card__head">
                        <div>
                            <h2>Logistics Corridors &amp; Port Wait Times</h2>
                            <p>Real-time terminal congestion and maritime voyage durations</p>
                        </div>
                        <span class="mkt-chip mkt-chip--muted">AIS Monitored</span>
                    </div>
                    <div class="mkt-stack">
                        <div v-for="c in portCorridors" :key="c.port" class="mkt-panel mkt-kv">
                            <div>
                                <strong>{{ c.port }}</strong>
                                <small class="mkt-row-sub">{{ c.detail }}</small>
                            </div>
                            <el-tag :type="tagTone(c.tone)" size="small" effect="plain" round>{{ c.badge }}</el-tag>
                        </div>
                    </div>
                    <div class="mkt-foot-strip">
                        <span>Carriers operating: Maersk, CMA CGM, MSC, Hapag-Lloyd</span>
                        <strong class="mkt-text-primary">Live Schedule Active</strong>
                    </div>
                </section>
            </div>

            <div class="mkt-split-2">
                <section class="mkt-card">
                    <div class="mkt-card__head">
                        <div>
                            <h2>Regional Microclimates &amp; Harvest Impact</h2>
                            <p>Satellite soil moisture and precipitation anomalies</p>
                        </div>
                    </div>
                    <div class="mkt-micro-grid">
                        <article v-for="w in microclimates" :key="w.region" class="mkt-panel">
                            <div class="mkt-kv">
                                <strong>{{ w.region }}</strong>
                                <span :class="`mkt-text-${w.tone}`" class="mkt-mono-xs">{{ w.status }}</span>
                            </div>
                            <small class="mkt-mono-xs">{{ w.metrics }}</small>
                            <p class="mkt-muted-sm">{{ w.note }}</p>
                        </article>
                    </div>
                </section>

                <section class="mkt-card">
                    <div class="mkt-card__head">
                        <div>
                            <h2>Regulatory &amp; Market Intelligence Wire</h2>
                            <p>Verified trade notices directly relevant to buyer execution</p>
                        </div>
                        <a href="#" class="mkt-link">View All Wires</a>
                    </div>
                    <div class="mkt-stack">
                        <article v-for="wire in wires" :key="wire.title" class="mkt-panel">
                            <div class="mkt-kv mkt-kv--sm">
                                <strong :class="`mkt-text-${wire.tone}`">{{ wire.source }}</strong>
                                <span class="mkt-muted-sm">{{ wire.age }}</span>
                            </div>
                            <strong>{{ wire.title }}</strong>
                            <p class="mkt-muted-sm">{{ wire.body }}</p>
                        </article>
                    </div>
                </section>
            </div>

            <div class="mkt-split-12">
                <section class="mkt-card mkt-col-4">
                    <div class="mkt-card__head">
                        <h2>Trading &amp; Port Calendar</h2>
                    </div>
                    <div class="mkt-stack">
                        <div v-for="item in scheduleItems" :key="item.title" class="mkt-panel mkt-sched">
                            <div class="mkt-sched__box">
                                <small>{{ item.day }}</small>
                                <strong :class="{ 'mkt-text-primary': item.accent }">{{ item.time }}</strong>
                            </div>
                            <div>
                                <strong>{{ item.title }}</strong>
                                <small class="mkt-row-sub">{{ item.note }}</small>
                            </div>
                        </div>
                    </div>
                    <el-button class="mkt-btn mkt-btn--block">Complete Operations Schedule</el-button>
                </section>

                <section class="mkt-card mkt-col-8">
                    <div class="mkt-card__head">
                        <div>
                            <h2>Pre-Execution Buyer Due Diligence Checklist</h2>
                            <p>Systematic institutional verification before committing capital to escrow</p>
                        </div>
                        <el-tag type="success" effect="plain" round>6/7 Passed · High Confidence</el-tag>
                    </div>
                    <div class="mkt-audit-grid">
                        <div v-for="chk in auditChecklist" :key="chk.title" class="mkt-panel mkt-audit-item">
                            <i
                                class="bi"
                                :class="chk.ok ? 'bi-check-circle-fill mkt-text-primary' : 'bi-hourglass-split mkt-text-secondary'"
                                aria-hidden="true"
                            ></i>
                            <div>
                                <strong>{{ chk.title }}</strong>
                                <small class="mkt-row-sub">{{ chk.note }}</small>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <section id="market-advisor" class="mkt-card mkt-anchor-section" aria-label="Bean Origin AI Market Advisor">
                <div class="mkt-card__head">
                    <div>
                        <h2><i class="bi bi-stars mkt-text-primary" aria-hidden="true"></i> Bean Origin AI Market Advisor</h2>
                        <p>Query physical commodity fundamentals, calculate tailored landed arbitrage, or audit suppliers</p>
                    </div>
                </div>
                <div class="mkt-chips">
                    <span class="mkt-eyebrow-sm">Suggested Queries:</span>
                    <button
                        v-for="sp in suggestedAiPrompts"
                        :key="sp.label"
                        type="button"
                        class="mkt-chip mkt-chip--interactive"
                        @click="submitAiPrompt(sp.query)"
                    >
                        {{ sp.label }}
                    </button>
                </div>
                <div class="mkt-ai-bar">
                    <el-input
                        v-model="aiPrompt"
                        clearable
                        placeholder="Ask Bean Origin AI about prices, lot quality, vessel cutoffs, or landed parity..."
                        @keyup.enter="submitAiPrompt()"
                    />
                    <el-button type="primary" class="mkt-btn mkt-btn--primary" @click="submitAiPrompt()">
                        <span>Query Desk</span><i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </el-button>
                </div>
                <div class="mkt-panel">
                    <div class="mkt-kv mkt-kv--sm">
                        <el-tag type="success" size="small" effect="plain" round>{{ aiResult.badge }}</el-tag>
                        <span class="mkt-muted-sm">{{ aiResult.updated }}</span>
                    </div>
                    <p class="mkt-ai-summary">{{ aiResult.summary }}</p>
                </div>
            </section>

            <el-dialog v-model="buyModal.open" title="Initiate Spot Purchase Allocation" width="520px">
                <div class="mkt-stack">
                    <div class="mkt-panel mkt-stack">
                        <div class="mkt-kv"><span>Target Lot Code:</span><strong>{{ buyModal.lotCode }}</strong></div>
                        <div class="mkt-kv"><span>Agreed FOB Mombasa Price:</span><strong>${{ buyModal.pricePerKg.toFixed(2) }} / kg</strong></div>
                        <div class="mkt-kv">
                            <span>Selected Quantity (MT):</span>
                            <el-input-number v-model="buyModal.qtyMt" :min="1" :max="100" :step="0.6" size="small" />
                        </div>
                        <div class="mkt-kv"><span>Incoterms Basis:</span><strong>FOB Port of Mombasa (Kenya)</strong></div>
                    </div>
                    <div class="mkt-total-banner">
                        <div>
                            <small>Estimated Total Value</small>
                            <span>Escrow via Stanbic Uganda Ltd</span>
                        </div>
                        <strong>${{ modalTotalUsd }}</strong>
                    </div>
                    <p class="mkt-muted-sm">
                        <i class="bi bi-lock-fill mkt-text-primary" aria-hidden="true"></i>
                        Funds are held in secure escrow and released only upon independent SGS pre-shipment inspection and clean On-Board Bills of Lading.
                    </p>
                    <el-alert v-if="buyModal.submittedMessage" type="success" :title="buyModal.submittedMessage" :closable="false" />
                </div>
                <template #footer>
                    <el-button @click="buyModal.open = false">Cancel</el-button>
                    <el-button type="primary" class="mkt-btn--primary" @click="confirmAllocation">
                        Confirm Allocation &amp; Open Escrow
                    </el-button>
                </template>
            </el-dialog>
        </div>
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }
.mkt-page { font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 14px; color: var(--dp-on-surface); }
.mkt-mono { font-family: var(--dp-font-mono); }
.mkt-mono-xs { font-family: var(--dp-font-mono); font-size: .6875rem; font-weight: 700; }
.mkt-muted-sm { color: var(--dp-on-surface-variant); font-size: .75rem; margin: 0; }
.mkt-eyebrow { margin: 0; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; }
.mkt-eyebrow span { padding: 0 5px; color: var(--dp-outline); }
.mkt-eyebrow-sm { color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
.mkt-text-primary { color: var(--dp-primary); }
.mkt-text-secondary { color: var(--dp-on-secondary-container); }
.mkt-text-danger { color: var(--el-color-danger, #ba1a1a); }
.mkt-text-neutral { color: var(--dp-on-surface-variant); }
.mkt-link { font-size: .75rem; font-weight: 700; color: var(--dp-primary); text-decoration: none; }
.mkt-link-btn { border: 0; background: transparent; color: var(--dp-primary); font-size: .75rem; font-weight: 700; cursor: pointer; }

.mkt-hero, .mkt-card, .mkt-filter-bar { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 16px; display: flex; flex-direction: column; gap: 12px; }
.mkt-hero__top, .mkt-card__head, .mkt-record-toolbar { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.mkt-title-row { display: flex; align-items: center; gap: 10px; margin: 4px 0; }
.mkt-title { margin: 0; font-size: 1.65rem; font-weight: 800; letter-spacing: -.025em; }
.mkt-subtitle { margin: 0; color: var(--dp-on-surface-variant); font-size: .8125rem; }
.mkt-card__head h2, .mkt-record-toolbar h2 { margin: 0; font-size: 1rem; font-weight: 800; display: flex; align-items: center; gap: 6px; }
.mkt-card__head p, .mkt-record-toolbar p { margin: 2px 0 0; font-size: .78125rem; color: var(--dp-on-surface-variant); }

.mkt-actions { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.mkt-hero-tabs { display: flex; flex: 0 0 100%; width: 100%; max-width: 100%; align-items: center; gap: 3px; margin-top: 12px; padding: 3px; overflow-x: auto; border: 1px solid var(--card-border); border-radius: 8px; background: var(--dp-surface-container-low); scrollbar-width: thin; }
.mkt-hero-tab { display: inline-flex; flex: 1 1 0; min-width: 0; min-height: 34px; align-items: center; justify-content: center; gap: 7px; padding: 7px 11px; border: 1px solid transparent; border-radius: 6px; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 700; line-height: 1.2; text-decoration: none; white-space: nowrap; transition: background-color .15s ease, color .15s ease; }
.mkt-hero-tab:hover { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); text-decoration: none; }
.mkt-hero-tab.is-active { background: var(--dp-primary); color: var(--dp-on-primary); }
.mkt-anchor-section { scroll-margin-top: 96px; }
.mkt-btn.el-button { min-height: 34px; height: 34px; margin: 0; padding: 0 11px; border-radius: var(--radius-control); font-size: .75rem; font-weight: 700; }
.mkt-btn.el-button i { margin-right: 4px; }
.mkt-btn--primary.el-button, .mkt-btn--primary.el-button:hover { background: #000; border-color: #000; color: #fff; }
.mkt-btn--tertiary.el-button { background: var(--dp-tertiary, #343c51); border-color: transparent; color: #fff; }
.mkt-btn--block { width: 100%; }

.mkt-ribbon, .mkt-drivers, .mkt-foot-strip { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 12px; border-radius: 8px; background: var(--dp-surface-container-low); font-size: .75rem; flex-wrap: wrap; }
.mkt-ribbon__group { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; color: var(--dp-on-surface-variant); }
.mkt-ribbon__live { font-weight: 800; color: var(--dp-primary); display: inline-flex; align-items: center; gap: 4px; }

.mkt-kpis, .mkt-pillars, .mkt-opportunities, .mkt-compare-grid { display: grid; gap: 10px; }
.mkt-kpis { grid-template-columns: repeat(4, minmax(0, 1fr)); }
.mkt-pillars { grid-template-columns: repeat(5, minmax(0, 1fr)); }
.mkt-opportunities, .mkt-compare-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.mkt-kpi { padding: 12px; border-radius: 8px; border: 1px solid var(--card-border); background: var(--dp-surface-container-low); display: flex; flex-direction: column; gap: 4px; }
.mkt-kpi.is-highlight { border-color: var(--dp-primary); }
.mkt-kpi__top { display: flex; align-items: center; justify-content: space-between; font-size: .75rem; font-weight: 700; color: var(--dp-on-surface-variant); }
.mkt-kpi__value { font-family: var(--dp-font-mono); font-size: 1.5rem; font-weight: 800; line-height: 1.1; }

.mkt-filter-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.mkt-filter-row .el-input { flex: 1 1 320px; }
.mkt-seg-tabs { display: flex; gap: 3px; padding: 3px; border-radius: 8px; background: var(--dp-surface-container-low); overflow-x: auto; }
.mkt-seg-tab { border: 1px solid transparent; border-radius: 6px; background: transparent; padding: 6px 10px; font-size: .75rem; font-weight: 700; color: var(--dp-on-surface-variant); cursor: pointer; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
.mkt-seg-tab.is-active { background: var(--dp-primary); color: var(--dp-on-primary); }
.mkt-seg-count { padding: 1px 6px; border-radius: 999px; background: var(--dp-surface-container-high); font-family: var(--dp-font-mono); font-size: .65rem; }
.mkt-seg-tab.is-active .mkt-seg-count { background: rgb(255 255 255 / 18%); color: #fff; }

.mkt-chips { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.mkt-chip { display: inline-flex; align-items: center; gap: 5px; padding: 4px 8px; border-radius: 5px; font-size: .7rem; font-weight: 700; background: var(--dp-surface-container); color: var(--dp-on-surface); }
.mkt-chip--muted { background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); }
.mkt-chip--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.mkt-chip--interactive { cursor: pointer; border: 1px solid var(--card-border); }
.mkt-chip--interactive.is-active { background: var(--dp-primary); color: var(--dp-on-primary); border-color: var(--dp-primary); }

.mkt-pillar { padding: 12px; border-radius: 8px; border: 1px solid var(--card-border); background: var(--dp-surface-container-low); display: flex; flex-direction: column; justify-content: space-between; gap: 10px; }
.mkt-pillar__val { display: block; font-family: var(--dp-font-mono); font-size: 1.2rem; font-weight: 800; margin-top: 4px; }
.mkt-pillar__foot { display: flex; align-items: center; justify-content: space-between; gap: 6px; padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); }

.mkt-split-12, .mkt-split-2 { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 12px; }
.mkt-col-8 { grid-column: span 8; }
.mkt-col-4 { grid-column: span 4; }
.mkt-split-2 > section { grid-column: span 6; }

.mkt-records { padding: 0; gap: 0; overflow: hidden; }
.mkt-records .mkt-record-toolbar { padding: 14px; border-bottom: 1px solid var(--dp-outline-variant); }
.mkt-records .mkt-foot-strip { border-radius: 0; border-top: 1px solid var(--dp-outline-variant); }
.mkt-table-frame { background: var(--dp-surface-container-lowest); }
.mkt-row-sub { display: block; color: var(--dp-on-surface-variant); font-size: .72rem; }
:deep(.mkt-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); font-size: .8125rem; }

.mkt-dot { display: inline-block; width: 8px; height: 8px; border-radius: 999px; margin-right: 6px; }
.mkt-dot.is-primary { background: var(--dp-primary); }
.mkt-dot.is-secondary { background: var(--dp-secondary); }
.mkt-dot.is-muted { background: var(--dp-outline); }

.mkt-chart-box { padding: 12px; border-radius: 8px; background: var(--dp-surface-container-low); border: 1px solid var(--card-border); }
.mkt-chart-legend, .mkt-chart-axis { display: flex; align-items: center; justify-content: space-between; font-size: .6875rem; color: var(--dp-on-surface-variant); }
.mkt-svg { width: 100%; height: 126px; display: block; }

.mkt-panel { padding: 10px 12px; border-radius: 8px; background: var(--dp-surface-container-low); border: 1px solid var(--card-border); display: flex; flex-direction: column; gap: 4px; }
.mkt-kv { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: .8rem; }
.mkt-kv--sm { font-size: .74rem; }
.mkt-stack { display: flex; flex-direction: column; gap: 8px; }
.mkt-origins-grid, .mkt-micro-grid, .mkt-audit-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.mkt-bar { width: 100%; height: 6px; border-radius: 999px; background: var(--dp-surface-container-high); overflow: hidden; margin-top: 4px; }
.mkt-bar__fill { height: 100%; background: var(--dp-primary); }
.mkt-bar__fill.is-secondary { background: var(--dp-secondary); }
.mkt-op-title { margin: 8px 0 4px; font-size: .92rem; font-weight: 800; }
.mkt-compare-card { justify-content: space-between; gap: 12px; }
.mkt-compare-price { font-family: var(--dp-font-mono); font-size: 1.2rem; font-weight: 800; margin-top: 6px; }
.mkt-compare-rows { margin-top: 10px; display: flex; flex-direction: column; gap: 5px; }
.mkt-port-select { width: 175px; }
.mkt-total-banner { display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; border-radius: 8px; background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.mkt-total-banner small { display: block; font-size: .6875rem; font-weight: 800; text-transform: uppercase; }
.mkt-total-banner strong { font-family: var(--dp-font-mono); font-size: 1.35rem; font-weight: 800; }
.mkt-sched { flex-direction: row; align-items: center; justify-content: flex-start; gap: 10px; }
.mkt-sched__box { min-width: 52px; padding: 6px; border-radius: 6px; background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); text-align: center; }
.mkt-sched__box small { display: block; font-size: .625rem; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.mkt-audit-item { flex-direction: row; align-items: flex-start; justify-content: flex-start; gap: 10px; }
.mkt-ai-bar { display: flex; gap: 8px; align-items: center; }
.mkt-ai-summary { margin: 4px 0 0; font-size: .8125rem; line-height: 1.5; }

@media (max-width: 1180px) {
    .mkt-pillars { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .mkt-col-8, .mkt-col-4, .mkt-split-2 > section { grid-column: span 12; }
}
@media (max-width: 900px) {
    .mkt-kpis, .mkt-opportunities, .mkt-compare-grid, .mkt-origins-grid, .mkt-micro-grid, .mkt-audit-grid { grid-template-columns: 1fr; }
}
@media (max-width: 600px) {
    .mkt-hero-tab { flex: 0 0 auto; }
}
</style>
