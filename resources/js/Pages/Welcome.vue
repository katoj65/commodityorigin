<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    canLogin: { type: Boolean, default: true },
    canRegister: { type: Boolean, default: true },
    heroImageUrl: {
        type: String,
        default: 'https://images.unsplash.com/photo-1511537190424-bbbab87ac5eb?auto=format&fit=crop&w=1800&q=82',
    },
});

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const mobileNavOpen = ref(false);

function safeRoute(name, params = {}, fallback = '/') {
    try {
        if (typeof route === 'function') {
            return route(name, params);
        }
    } catch {
        // Fallback when route is conditionally disabled
    }
    return fallback;
}

const marketplaceHref = computed(() =>
    isAuthenticated.value
        ? safeRoute('market.index', {}, '/market')
        : safeRoute('exchange-snapshot.index', {}, '/exchange-snapshot')
);

const primaryCtaLabel = computed(() =>
    isAuthenticated.value ? 'Open Trading Floor' : 'Explore Marketplace'
);

const joinHref = computed(() =>
    isAuthenticated.value
        ? safeRoute('dashboard', {}, '/dashboard')
        : safeRoute('register', {}, '/register')
);

const secondaryCtaLabel = computed(() =>
    isAuthenticated.value ? 'Open Workspace' : 'Join Bean Origin'
);

/* ── 1. Origin Exchange Floor (Responsive, Zero-Overflow Desk) ────── */
const expandedLotCode = ref('UG-ELG-AA01');

const exchangeRows = [
    {
        lotCode: 'UG-ELG-AA01',
        category: 'arabica',
        typeLabel: 'Exporter Offer',
        origin: 'Mount Elgon · Kapchorwa',
        altitude: '1,850–2,100 MASL',
        grade: 'Bugisu AA · Washed',
        quality: 'Screen 18 · Moisture ≤ 11.5%',
        notes: 'Stone fruit, panela sweetness, bright citrus acidity',
        compliance: 'GPS Polygon · Grower Intake Log',
        terms: 'FOB Mombasa / Kampala',
        packing: '60 kg GrainPro-lined jute bags',
        varietal: 'SL14, SL28, Nyasaland',
        inspection: 'Pre-shipment sample, lab moisture check, and QR lot passport',
    },
    {
        lotCode: 'UG-RWZ-AB04',
        category: 'arabica',
        typeLabel: 'Cooperative Lot',
        origin: 'Rwenzori · Kasese',
        altitude: '1,700–1,950 MASL',
        grade: 'Washed AB / Drugar',
        quality: 'Screen 15/16 · Moisture ≤ 11.8%',
        notes: 'Dark cocoa, dried fig, balanced medium body',
        compliance: 'EUDR Dossier · Batch Log',
        terms: 'FOB Mombasa · Spot / Forward',
        packing: '60 kg export jute with inner liner',
        varietal: 'SL14, SL28',
        inspection: 'Cooperative washing-station batch log and member delivery ledger',
    },
    {
        lotCode: 'UG-MSK-R18',
        category: 'robusta',
        typeLabel: 'Exporter Offer',
        origin: 'Greater Masaka · Central',
        altitude: '1,200–1,350 MASL',
        grade: 'Robusta Screen 18 · Natural',
        quality: 'Clean Cup · Moisture ≤ 12.0%',
        notes: 'Roasted hazelnut, bittersweet chocolate, heavy crema',
        compliance: 'Origin Certificate · QR Lot',
        terms: 'FOB Mombasa · Container Lot',
        packing: '60 kg woven or jute · Bulk liner option',
        varietal: 'Nganda & Erecta',
        inspection: 'Screen retention, defect count, and plot boundary verification',
    },
    {
        lotCode: 'UG-LUB-R15',
        category: 'robusta',
        typeLabel: 'Washing Station',
        origin: 'Luweero · Kyoga Basin',
        altitude: '1,150–1,300 MASL',
        grade: 'Fine Robusta · Washed',
        quality: 'Screen 15+ · Moisture ≤ 11.5%',
        notes: 'Toasted almond, molasses, low astringency',
        compliance: 'Farm Intake Log · QR Passport',
        terms: 'EXW Kampala / FOB Mombasa',
        packing: '60 kg GrainPro-lined bags',
        varietal: 'Selected clonal Robusta',
        inspection: 'Wet-mill fermentation, raised-bed drying, and intake log',
    },
    {
        lotCode: 'RFQ-EU-204',
        category: 'rfq',
        typeLabel: 'Roaster RFQ',
        origin: 'Uganda · Arabica / Robusta',
        altitude: '1,600+ MASL Preferred',
        grade: 'Washed AA / Fine Robusta',
        quality: 'Pre-shipment Sample Required',
        notes: 'Seasonal roastery blend and single-origin allocation',
        compliance: 'Mandatory EUDR Geolocation',
        terms: 'CIF Hamburg / Antwerp',
        packing: '60 kg GrainPro-lined bags',
        varietal: 'Open to verified Ugandan varietals',
        inspection: 'Approval on 300g green sample and farm polygon file before dispatch',
    },
];

function toggleExpandRow(lotCode) {
    expandedLotCode.value = expandedLotCode.value === lotCode ? null : lotCode;
}

/* ── 2. Core Platform Sections (Verifiable Trade & Ethical Sourcing) ─ */
const platformPillars = [
    {
        id: 'marketplace',
        icon: 'market',
        eyebrow: 'Marketplace',
        title: 'Verified Coffee Marketplace',
        subtitle: 'Graded lots, direct offers, and buyer RFQs backed by lot records.',
        description:
            'List or source Ugandan Arabica and Robusta with screen size, moisture %, cupping notes, and origin verification on every offer, instead of relying on unverified broker claims.',
        capabilities: [
            'Browse washed and natural Arabica and Robusta lots with clear specs',
            'Inspect screen grades, moisture %, defect counts, and cupping notes',
            'Compare exporter offers or post a Request for Quotation (RFQ)',
            'Transact directly with verified cooperatives, exporters, and buyers',
        ],
        ctaLabel: 'Explore Marketplace',
        href: marketplaceHref.value,
    },
    {
        id: 'origins',
        icon: 'origin',
        eyebrow: 'Origins',
        title: 'Coffee Origins & Producer Groups',
        subtitle: 'See the district, washing station, and cooperative behind every bag.',
        description:
            'Explore Uganda’s coffee-growing regions, from Mount Elgon and the Rwenzori slopes to the Lake Victoria basin, and review the producer groups behind each harvest.',
        capabilities: [
            'Browse producing districts by elevation, varietal, and harvest season',
            'Discover vetted farmer cooperatives and washing stations',
            'Review local agronomy practices and wet-mill infrastructure',
            'Check seasonal lot availability directly at origin',
        ],
        ctaLabel: 'Explore Origins',
        href: safeRoute('origin.index', {}, '/origins'),
    },
    {
        id: 'intelligence',
        icon: 'desk',
        eyebrow: 'Market Desk',
        title: 'Market Intelligence',
        subtitle: 'Reference pricing, harvest conditions, and export corridor tracking.',
        description:
            'Support fair, well-timed contracting with transparent benchmark tracking, regional weather outlooks, and Kampala to Mombasa transit updates.',
        capabilities: [
            'Follow global Arabica and Robusta reference prices and origin differentials',
            'Track harvest progression, rainfall patterns, and regional supply',
            'Monitor inland transit and port conditions along East African corridors',
            'Give origin sellers and international buyers shared market context',
        ],
        ctaLabel: 'View Market Intelligence',
        href: safeRoute('market-intelligence.index', {}, '/market-intelligence'),
    },
    {
        id: 'traceability',
        icon: 'shield',
        eyebrow: 'Ethical Sourcing',
        title: 'Traceability & Compliance',
        subtitle: 'Audit-ready farm-to-container custody for ethical import standards.',
        description:
            'Prove where coffee was grown, who delivered the cherry, and how each batch was processed. Records are structured for EUDR due diligence and roaster sourcing commitments.',
        capabilities: [
            'Persistent batch and lot numbers from cherry intake to export',
            'Farm GPS polygons demonstrating deforestation-free origin boundaries',
            'Scannable QR lot passports for roasters, importers, and auditors',
            'Digital fermentation, drying moisture, and quality lab records',
        ],
        ctaLabel: 'See How Traceability Works',
        href: safeRoute('how-it-works.index', {}, '/how-it-works'),
    },
];

/* ── 3. HOW IT WORKS (Clear 5-Step Verifiable Custody Walkthrough) ──── */
const activeStageIndex = ref(0);

const valueChainStages = [
    {
        step: '01',
        icon: 'farm',
        title: 'Farm',
        shortRole: 'Plot Mapping',
        actor: 'Smallholder & Estate Growers',
        headline: 'Every coffee plot is mapped before harvest begins.',
        whatHappens:
            'Field officers or cooperatives register the farm plot with GPS perimeter coordinates, elevation, and tree varietals. This establishes clear land-use history and ties coffee to a real farm rather than an anonymous middleman.',
        proofRecorded: 'Farm Plot ID · GPS Polygon Boundary · Varietal & Elevation',
        ethicalCheck: 'Verifies deforestation-free land boundaries and direct grower registration.',
        nextHandoff: 'Mapped plots are cleared to deliver ripe cherry at harvest.',
    },
    {
        step: '02',
        icon: 'harvest',
        title: 'Harvest',
        shortRole: 'Cherry Intake',
        actor: 'Producers & Collection Centers',
        headline: 'Cherry deliveries are weighed and credited to the grower.',
        whatHappens:
            'When farmers deliver ripe cherry to a collection point or washing station, the weight, date, and grower ID are logged immediately, creating an auditable record of origin volume and farm-gate participation.',
        proofRecorded: 'Digital Intake Receipt · Cherry Weight (kg) · Grower ID',
        ethicalCheck: 'Preserves transparent grower attribution and prevents unverified bulk mixing.',
        nextHandoff: 'Recorded intake lots enter wet or dry processing under a batch code.',
    },
    {
        step: '03',
        icon: 'processing',
        title: 'Processing',
        shortRole: 'Batch & Grading',
        actor: 'Washing Stations & Cooperatives',
        headline: 'Pulping, drying, and hulling stay linked to one batch ID.',
        whatHappens:
            'As coffee moves through fermentation tanks, raised drying beds, hulling, and screen grading, moisture readings, defect counts, and cupping scores are logged under a single batch and export lot number.',
        proofRecorded: 'Batch & Lot Code · Drying Moisture % · Screen & Cupping Sheet',
        ethicalCheck: 'Ensures physical lot integrity and documented quality standards at origin.',
        nextHandoff: 'Graded green coffee lots move to export preparation.',
    },
    {
        step: '04',
        icon: 'export',
        title: 'Export',
        shortRole: 'Lot Verification',
        actor: 'Licensed Exporters & Quality Labs',
        headline: 'Export lots go live with a QR passport and EUDR file.',
        whatHappens:
            'Before a lot is offered on Bean Origin, pre-shipment quality checks, export certificates, and farm geolocation polygons are bundled into a scannable QR lot passport.',
        proofRecorded: 'QR Lot Passport · Pre-Shipment Lab Sheet · EUDR Polygon Pack',
        ethicalCheck: 'Delivers complete, audit-ready due-diligence documentation before shipment.',
        nextHandoff: 'Verified export offers are open for buyer inspection and RFQs.',
    },
    {
        step: '05',
        icon: 'buyer',
        title: 'International Buyer',
        shortRole: 'Direct Trade',
        actor: 'Importers & Global Roasters',
        headline: 'Buyers verify provenance, sample the lot, and contract.',
        whatHappens:
            'Roasters and importers inspect full lot provenance online, request green samples or issue RFQs, and execute contracts with complete chain-of-custody records ready for customs and customer reporting.',
        proofRecorded: 'Signed Contract / RFQ · Shipment Docs · Full Custody Trail',
        ethicalCheck: 'Connects roasters directly to accountable origin partners with verifiable proof.',
        nextHandoff: 'Container ships with end-to-end digital custody intact.',
    },
];

const currentStage = computed(() => valueChainStages[activeStageIndex.value]);

function prevStage() {
    activeStageIndex.value =
        (activeStageIndex.value - 1 + valueChainStages.length) % valueChainStages.length;
}

function nextStage() {
    activeStageIndex.value = (activeStageIndex.value + 1) % valueChainStages.length;
}

/* ── 4. Global Market Trade Corridors (Uganda -> World) ────────────── */
const activeCorridorId = ref('europe');

const tradeCorridors = [
    {
        id: 'europe',
        label: 'Europe (EUDR Ready)',
        hubs: 'Hamburg · Antwerp · Rotterdam · Trieste',
        focus: 'Polygon-mapped washed Arabica and clean Robusta lots structured for European importer due diligence.',
        path: 'M 556 266 Q 515 170 486 112',
        dest: { x: 486, y: 112, tag: 'Europe' },
    },
    {
        id: 'gulf',
        label: 'Middle East & GCC',
        hubs: 'Dubai · Jebel Ali · Jeddah · Riyadh',
        focus: 'Direct specialty and commercial green coffee sourcing for roasteries and trade houses across the Gulf.',
        path: 'M 556 266 Q 582 224 606 188',
        dest: { x: 606, y: 188, tag: 'GCC' },
    },
    {
        id: 'asia',
        label: 'East Asia',
        hubs: 'Tokyo · Busan · Singapore',
        focus: 'Single-origin lots backed by cupping sheets, moisture logs, and container-level dispatch tracking.',
        path: 'M 556 266 Q 685 245 796 168',
        dest: { x: 796, y: 168, tag: 'East Asia' },
    },
    {
        id: 'americas',
        label: 'North America',
        hubs: 'New York · Houston · Oakland',
        focus: 'Seasonal contracting and RFQ discovery connecting Ugandan exporters with North American green buyers.',
        path: 'M 556 266 Q 385 165 248 138',
        dest: { x: 248, y: 138, tag: 'North America' },
    },
];

const selectedCorridor = computed(
    () => tradeCorridors.find((c) => c.id === activeCorridorId.value) || tradeCorridors[0]
);

/* ── 5. Six Onboarding Pathways ────────────────────────────────────── */
const onboardingRoles = [
    {
        role: 'producer',
        title: 'Producer',
        badge: 'Origin Grower',
        description:
            'Map your coffee plots, record harvest deliveries, and connect your crop with verified buyers.',
        action: 'Register as Producer',
    },
    {
        role: 'cooperative',
        title: 'Cooperative',
        badge: 'Producer Organization',
        description:
            'Maintain member farmer registries, combine traceable batches, and offer collective lots to export buyers.',
        action: 'Onboard Cooperative',
    },
    {
        role: 'exporter',
        title: 'Exporter',
        badge: 'Licensed Origin Trade',
        description:
            'Publish graded export offers, respond to international RFQs, and share EUDR-ready lot files.',
        action: 'Register as Exporter',
    },
    {
        role: 'importer',
        title: 'Importer',
        badge: 'Green Coffee Trade',
        description:
            'Source verified origin lots, run structured RFQs across exporters, and manage import documentation.',
        action: 'Register as Importer',
    },
    {
        role: 'roaster',
        title: 'Roaster',
        badge: 'Specialty & Commercial',
        description:
            'Find traceable Ugandan Arabica and Robusta with cupping data and QR origin records for your roastery.',
        action: 'Register as Roaster',
    },
    {
        role: 'buyer',
        title: 'Other Buyer',
        badge: 'Institutional & Trade',
        description:
            'Follow origin availability, check market intelligence, and connect with vetted coffee suppliers.',
        action: 'Create Buyer Account',
    },
];

function onboardingHref(role) {
    if (isAuthenticated.value) {
        return safeRoute('dashboard', {}, '/dashboard');
    }
    return safeRoute('register', { role }, `/register?role=${role}`);
}
</script>

<template>
    <Head title="Bean Origin · Verifiable Coffee Trade & Ethical Sourcing" />

    <div class="bo-page">
        <!-- INSTITUTIONAL TOP BAR -->
        <header class="bo-nav">
            <div class="bo-container bo-nav__inner">
                <Link :href="safeRoute('home', {}, '/')" class="bo-brand" aria-label="Bean Origin Home">
                    <span class="bo-brand__mark" aria-hidden="true">
                        <span class="bo-brand__bean" />
                    </span>
                    <span class="bo-brand__text">
                        <span class="bo-brand__name">Bean Origin</span>
                        <span class="bo-brand__by">by Coffee Pulse</span>
                    </span>
                </Link>

                <nav class="bo-nav__links" aria-label="Primary navigation">
                    <a href="#exchange-board" class="bo-nav__link">Exchange Floor</a>
                    <a href="#marketplace" class="bo-nav__link">Marketplace</a>
                    <a href="#how-it-works" class="bo-nav__link">How It Works</a>
                    <a href="#origins" class="bo-nav__link">Origins</a>
                    <a href="#traceability" class="bo-nav__link">Ethical Sourcing</a>
                    <a href="#onboarding" class="bo-nav__link">Participants</a>
                </nav>

                <div class="bo-nav__actions">
                    <template v-if="isAuthenticated">
                        <Link :href="safeRoute('dashboard', {}, '/dashboard')" class="bo-btn bo-btn--primary bo-btn--sm">
                            <span>Trading Desk</span>
                            <svg class="bo-ico" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                <path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            v-if="canLogin"
                            :href="safeRoute('login', {}, '/login')"
                            class="bo-nav__signin"
                        >
                            Sign In
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="safeRoute('register', {}, '/register')"
                            class="bo-btn bo-btn--primary bo-btn--sm"
                        >
                            <span>Join Bean Origin</span>
                        </Link>
                    </template>

                    <button
                        type="button"
                        class="bo-mobile-toggle"
                        :aria-expanded="mobileNavOpen"
                        aria-label="Toggle navigation menu"
                        @click="mobileNavOpen = !mobileNavOpen"
                    >
                        <svg v-if="mobileNavOpen" class="bo-ico-lg" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                        <svg v-else class="bo-ico-lg" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M3 6H17M3 10H17M3 14H17" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Navigation Drawer -->
            <div v-if="mobileNavOpen" class="bo-mobile-menu">
                <a href="#exchange-board" class="bo-mobile-menu__link" @click="mobileNavOpen = false">Exchange Floor</a>
                <a href="#marketplace" class="bo-mobile-menu__link" @click="mobileNavOpen = false">Coffee Marketplace</a>
                <a href="#how-it-works" class="bo-mobile-menu__link" @click="mobileNavOpen = false">How It Works</a>
                <a href="#origins" class="bo-mobile-menu__link" @click="mobileNavOpen = false">Coffee Origins</a>
                <a href="#traceability" class="bo-mobile-menu__link" @click="mobileNavOpen = false">Ethical Sourcing</a>
                <a href="#onboarding" class="bo-mobile-menu__link" @click="mobileNavOpen = false">Registration Paths</a>
                <div class="bo-mobile-menu__ctas">
                    <Link
                        v-if="!isAuthenticated && canLogin"
                        :href="safeRoute('login', {}, '/login')"
                        class="bo-btn bo-btn--outline"
                    >
                        Sign In
                    </Link>
                    <Link :href="joinHref" class="bo-btn bo-btn--primary">
                        {{ secondaryCtaLabel }}
                    </Link>
                </div>
            </div>
        </header>

        <main>
            <!-- 1. HERO SECTION -->
            <section class="bo-hero">
                <div class="bo-hero__media">
                    <img
                        :src="heroImageUrl"
                        alt="High-altitude coffee origin landscape and ripe coffee cherries"
                        class="bo-hero__img"
                        fetchpriority="high"
                    />
                    <div class="bo-hero__overlay" />
                </div>

                <div class="bo-container bo-hero__content">
                    <div class="bo-hero__grid">
                        <div class="bo-hero__copy">
                            <h1 class="bo-hero__title">
                                Direct, Verifiable Coffee Trade From Origin to Roastery.
                            </h1>

                            <p class="bo-hero__subtitle">
                                Source graded Arabica and Robusta backed by documented farm plots, grower cherry intake logs, and EUDR-ready provenance. Connect Ugandan producers and exporters directly with international buyers.
                            </p>

                            <div class="bo-hero__ctas">
                                <Link :href="marketplaceHref" class="bo-btn bo-btn--gold bo-btn--lg">
                                    <span>{{ primaryCtaLabel }}</span>
                                    <svg class="bo-ico" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </Link>
                                <Link :href="joinHref" class="bo-btn bo-btn--glass bo-btn--lg">
                                    <span>{{ secondaryCtaLabel }}</span>
                                </Link>
                            </div>

                            <!-- Coffee Journey Strip -->
                            <div class="bo-hero-journey" aria-label="Verified coffee supply chain">
                                <span class="bo-hero-journey__label">VERIFIED CHAIN OF CUSTODY</span>
                                <div class="bo-hero-journey__steps">
                                    <span>Farm</span>
                                    <span class="bo-sep">→</span>
                                    <span>Harvest</span>
                                    <span class="bo-sep">→</span>
                                    <span>Processing</span>
                                    <span class="bo-sep">→</span>
                                    <span>Export</span>
                                    <span class="bo-sep">→</span>
                                    <span class="bo-highlight">International Buyer</span>
                                </div>
                            </div>
                        </div>

                        <!-- Exchange Desk Overview Card -->
                        <aside class="bo-terminal-card" aria-label="Bean Origin Exchange Overview">
                            <div class="bo-terminal-card__head">
                                <span class="bo-terminal-card__title">BEAN ORIGIN · EXCHANGE DESK</span>
                                <span class="bo-terminal-status">UGANDA → GLOBAL</span>
                            </div>

                            <div class="bo-terminal-card__body">
                                <div class="bo-terminal-row">
                                    <span class="bo-terminal-row__key">Origin Coverage</span>
                                    <span class="bo-terminal-row__val">Uganda · Washed Arabica & Screen Robusta</span>
                                </div>
                                <div class="bo-terminal-row">
                                    <span class="bo-terminal-row__key">Trading Formats</span>
                                    <span class="bo-terminal-row__val">Graded Exporter Offers & Buyer RFQs</span>
                                </div>
                                <div class="bo-terminal-row">
                                    <span class="bo-terminal-row__key">Ethical & Legal Proof</span>
                                    <span class="bo-terminal-row__val">Grower Intake Logs, GPS Polygons & QR Passports</span>
                                </div>
                                <div class="bo-terminal-row">
                                    <span class="bo-terminal-row__key">Market Desk</span>
                                    <span class="bo-terminal-row__val">Reference Prices, Weather & Corridor Updates</span>
                                </div>
                            </div>

                            <div class="bo-terminal-card__foot">
                                <a href="#exchange-board" class="bo-terminal-link">
                                    <span>View Origin Exchange Floor</span>
                                    <svg class="bo-ico" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </a>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>

            <!-- 2. ORIGIN EXCHANGE FLOOR -->
            <section id="exchange-board" class="bo-exchange-section" aria-labelledby="board-heading">
                <div class="bo-container">
                    <div class="bo-board-header">
                        <div class="bo-board-header__copy">
                            <div class="bo-board-kicker-row">
                                <span class="bo-section-kicker">ORIGIN EXCHANGE FLOOR</span>
                                <span class="bo-board-pill">VERIFIED LOT SPECS</span>
                            </div>
                            <h2 id="board-heading" class="bo-board-title">
                                Green Coffee Lot & RFQ Specifications
                            </h2>
                            <p class="bo-board-subtitle">
                                Standard Ugandan Arabica, Robusta, and buyer RFQ formats listed on the desk. Select any row to inspect packaging, varietal, and origin verification terms.
                            </p>
                        </div>
                    </div>

                    <div class="bo-floor-frame" role="region" aria-label="Origin Exchange Floor Lot Board">
                        <!-- Desktop Column Header -->
                        <div class="bo-floor-head" aria-hidden="true">
                            <span>Lot / Ref ID</span>
                            <span>Origin & Elevation</span>
                            <span>Grade & Process</span>
                            <span>Cup & Physical Profile</span>
                            <span>Provenance & Delivery</span>
                            <span class="bo-align-right">Desk Action</span>
                        </div>

                        <!-- Responsive Lot Rows -->
                        <div class="bo-floor-body">
                            <div
                                v-for="row in exchangeRows"
                                :key="row.lotCode"
                                class="bo-floor-item"
                                :class="{ 'is-expanded': expandedLotCode === row.lotCode }"
                            >
                                <div class="bo-floor-row" @click="toggleExpandRow(row.lotCode)">
                                    <div class="bo-floor-cell bo-floor-cell--lot">
                                        <span class="bo-lot-code">{{ row.lotCode }}</span>
                                        <span
                                            class="bo-lot-badge"
                                            :class="row.category === 'rfq' ? 'is-rfq' : 'is-offer'"
                                        >
                                            {{ row.typeLabel }}
                                        </span>
                                    </div>

                                    <div class="bo-floor-cell">
                                        <span class="bo-mobile-label">Origin & Elevation</span>
                                        <div class="bo-cell-primary">{{ row.origin }}</div>
                                        <div class="bo-cell-secondary bo-mono">{{ row.altitude }}</div>
                                    </div>

                                    <div class="bo-floor-cell">
                                        <span class="bo-mobile-label">Grade & Process</span>
                                        <div class="bo-cell-primary">{{ row.grade }}</div>
                                        <div class="bo-cell-secondary">{{ row.quality }}</div>
                                    </div>

                                    <div class="bo-floor-cell bo-floor-cell--notes">
                                        <span class="bo-mobile-label">Cup Profile</span>
                                        <div class="bo-cell-notes">{{ row.notes }}</div>
                                    </div>

                                    <div class="bo-floor-cell">
                                        <span class="bo-mobile-label">Provenance & Terms</span>
                                        <div class="bo-cell-primary bo-provenance-inline">
                                            <svg class="bo-ico-xs" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                                <path d="M8 1.8L13 4V7.8C13 11.1 10.9 13.9 8 14.8C5.1 13.9 3 11.1 3 7.8V4L8 1.8Z" stroke="currentColor" stroke-width="1.5"/>
                                                <path d="M5.8 8.2L7.3 9.7L10.4 6.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <span>{{ row.compliance }}</span>
                                        </div>
                                        <div class="bo-cell-secondary bo-mono">{{ row.terms }}</div>
                                    </div>

                                    <div class="bo-floor-cell bo-floor-cell--action" @click.stop>
                                        <button
                                            type="button"
                                            class="bo-spec-toggle"
                                            :aria-expanded="expandedLotCode === row.lotCode"
                                            @click="toggleExpandRow(row.lotCode)"
                                        >
                                            {{ expandedLotCode === row.lotCode ? 'Hide Specs' : 'Specs' }}
                                        </button>
                                        <Link :href="marketplaceHref" class="bo-table-action">
                                            <span>{{ row.category === 'rfq' ? 'Quote RFQ' : 'Inspect Lot' }}</span>
                                            <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                                <path d="M4 12L12 4M12 4H6M12 4V10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </Link>
                                    </div>
                                </div>

                                <!-- Expandable Contract & Quality Dossier -->
                                <div v-if="expandedLotCode === row.lotCode" class="bo-floor-drawer">
                                    <div class="bo-drawer-grid">
                                        <div class="bo-drawer-item">
                                            <span class="bo-drawer-key">Varietal Composition</span>
                                            <span class="bo-drawer-val">{{ row.varietal }}</span>
                                        </div>
                                        <div class="bo-drawer-item">
                                            <span class="bo-drawer-key">Export Packaging</span>
                                            <span class="bo-drawer-val">{{ row.packing }}</span>
                                        </div>
                                        <div class="bo-drawer-item">
                                            <span class="bo-drawer-key">Verification & Lab Proof</span>
                                            <span class="bo-drawer-val">{{ row.inspection }}</span>
                                        </div>
                                    </div>
                                    <div class="bo-drawer-actions">
                                        <Link :href="joinHref" class="bo-drawer-cta">
                                            <span>{{ isAuthenticated ? 'Open in Trading Workspace' : 'Sign In or Register to Transact' }}</span>
                                            <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                                <path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="bo-table-footer">
                            <span class="bo-table-note">
                                Live offers, lot quantities, and verified counterparty identities are available to registered participants.
                            </span>
                            <Link :href="safeRoute('exchange-snapshot.index', {}, '/exchange-snapshot')" class="bo-table-footer-link">
                                Open Exchange Snapshot →
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. ETHICAL SOURCING & VERIFIABLE TRADE THESIS -->
            <section class="bo-thesis">
                <div class="bo-container bo-thesis__inner">
                    <div class="bo-thesis__lead">
                        <span class="bo-section-kicker">BY COFFEE PULSE</span>
                        <h2 class="bo-thesis__title">
                            Ethical sourcing only works when every handoff can be checked.
                        </h2>
                    </div>
                    <p class="bo-thesis__text">
                        Responsible coffee buying breaks down when farm origin, grower deliveries, and quality sheets are lost between middlemen. Bean Origin keeps plot coordinates, cherry intake weights, batch grading, and export documents connected on one desk. This helps Ugandan producers get recognized for quality and buyers prove ethical compliance.
                    </p>
                </div>
            </section>

            <!-- 4. HOW IT WORKS (VISUAL, STEP-BY-STEP CUSTODY WALKTHROUGH) -->
            <section id="how-it-works" class="bo-section" aria-labelledby="journey-heading">
                <div class="bo-container">
                    <div class="bo-hiw-header">
                        <div class="bo-hiw-header__copy">
                            <span class="bo-section-kicker">HOW IT WORKS</span>
                            <h2 id="journey-heading" class="bo-section-title">
                                How every lot stays verifiable from farm to buyer
                            </h2>
                            <p class="bo-section-desc">
                                Follow a coffee lot across five stages. At each handoff, physical movement and ethical sourcing records are locked to the same lot ID.
                            </p>
                        </div>

                        <div class="bo-hiw-stepper-nav" aria-label="Step through supply chain stages">
                            <span class="bo-hiw-counter bo-mono">
                                STEP {{ currentStage.step }} OF 05
                            </span>
                            <div class="bo-hiw-arrows">
                                <button
                                    type="button"
                                    class="bo-hiw-arrow-btn"
                                    aria-label="Previous stage"
                                    @click="prevStage"
                                >
                                    <svg class="bo-ico" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M10 3.5L5.5 8L10 12.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    class="bo-hiw-arrow-btn"
                                    aria-label="Next stage"
                                    @click="nextStage"
                                >
                                    <svg class="bo-ico" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 5-Stage Visual Custody Track -->
                    <div class="bo-hiw-track" role="tablist" aria-label="Coffee chain of custody stages">
                        <button
                            v-for="(stage, idx) in valueChainStages"
                            :key="stage.step"
                            type="button"
                            role="tab"
                            :aria-selected="activeStageIndex === idx"
                            class="bo-hiw-step"
                            :class="{
                                'is-active': activeStageIndex === idx,
                                'is-complete': idx < activeStageIndex,
                            }"
                            @click="activeStageIndex = idx"
                        >
                            <div class="bo-hiw-step__top">
                                <span class="bo-hiw-step__icon" aria-hidden="true">
                                    <!-- Farm Icon -->
                                    <svg v-if="stage.icon === 'farm'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <path d="M10 2.8C6.9 2.8 4.4 5.3 4.4 8.4C4.4 12.5 10 17.2 10 17.2C10 17.2 15.6 12.5 15.6 8.4C15.6 5.3 13.1 2.8 10 2.8Z" stroke="currentColor" stroke-width="1.6"/>
                                        <circle cx="10" cy="8.4" r="2.1" stroke="currentColor" stroke-width="1.6"/>
                                    </svg>
                                    <!-- Harvest Icon -->
                                    <svg v-else-if="stage.icon === 'harvest'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <path d="M4 8.5H16L14.8 16.2H5.2L4 8.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                        <path d="M7.2 8.5V6.2C7.2 4.7 8.4 3.5 10 3.5C11.6 3.5 12.8 4.7 12.8 6.2V8.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                                    </svg>
                                    <!-- Processing Icon -->
                                    <svg v-else-if="stage.icon === 'processing'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <path d="M4 5.5H16M6.5 10H13.5M8.5 14.5H11.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                        <rect x="2.8" y="3" width="14.4" height="14" rx="2.5" stroke="currentColor" stroke-width="1.5"/>
                                    </svg>
                                    <!-- Export Icon -->
                                    <svg v-else-if="stage.icon === 'export'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <path d="M10 2.5L16.5 6.2V13.8L10 17.5L3.5 13.8V6.2L10 2.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                        <path d="M10 10V17.5M10 10L16.5 6.2M10 10L3.5 6.2" stroke="currentColor" stroke-width="1.4"/>
                                    </svg>
                                    <!-- International Buyer Icon -->
                                    <svg v-else class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <circle cx="10" cy="10" r="7.2" stroke="currentColor" stroke-width="1.6"/>
                                        <path d="M2.8 10H17.2M10 2.8C11.9 4.7 13 7.3 13 10C13 12.7 11.9 15.3 10 17.2C8.1 15.3 7 12.7 7 10C7 7.3 8.1 4.7 10 2.8Z" stroke="currentColor" stroke-width="1.4"/>
                                    </svg>
                                </span>
                                <span class="bo-hiw-step__badge">{{ stage.step }}</span>
                            </div>

                            <div class="bo-hiw-step__title">{{ stage.title }}</div>
                            <div class="bo-hiw-step__sub">{{ stage.shortRole }}</div>
                        </button>
                    </div>

                    <!-- Detailed Stage Breakdown Card -->
                    <div class="bo-hiw-detail" role="tabpanel">
                        <div class="bo-hiw-detail__left">
                            <div class="bo-hiw-detail__meta">
                                <span class="bo-hiw-pill">STAGE {{ currentStage.step }} · {{ currentStage.title.toUpperCase() }}</span>
                                <span class="bo-hiw-actor">{{ currentStage.actor }}</span>
                            </div>

                            <h3 class="bo-hiw-detail__headline">{{ currentStage.headline }}</h3>
                            <p class="bo-hiw-detail__body">{{ currentStage.whatHappens }}</p>

                            <div class="bo-hiw-handoff">
                                <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                    <path d="M3 8H13M13 8L9 4M13 8L9 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span><strong>Next handoff:</strong> {{ currentStage.nextHandoff }}</span>
                            </div>
                        </div>

                        <div class="bo-hiw-detail__right">
                            <!-- Card A: Digital Custody Record -->
                            <div class="bo-proof-box">
                                <div class="bo-proof-box__head">
                                    <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <rect x="2.5" y="2" width="11" height="12" rx="1.8" stroke="currentColor" stroke-width="1.5"/>
                                        <path d="M5.2 5.5H10.8M5.2 8H10.8M5.2 10.5H8.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                                    </svg>
                                    <span>WHAT GETS RECORDED</span>
                                </div>
                                <div class="bo-proof-box__value">{{ currentStage.proofRecorded }}</div>
                            </div>

                            <!-- Card B: Ethical Sourcing Check -->
                            <div class="bo-proof-box bo-proof-box--ethical">
                                <div class="bo-proof-box__head">
                                    <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M8 1.8L13 4V7.8C13 11.1 10.9 13.9 8 14.8C5.1 13.9 3 11.1 3 7.8V4L8 1.8Z" stroke="currentColor" stroke-width="1.5"/>
                                        <path d="M5.8 8.2L7.3 9.7L10.4 6.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span>ETHICAL & COMPLIANCE CHECK</span>
                                </div>
                                <p class="bo-proof-box__text">{{ currentStage.ethicalCheck }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 5. CORE PLATFORM SECTIONS -->
            <section class="bo-section bo-section--tinted" aria-labelledby="features-heading">
                <div class="bo-container">
                    <div class="bo-section-head">
                        <span class="bo-section-kicker">THE PLATFORM</span>
                        <h2 id="features-heading" class="bo-section-title">
                            Built for transparent, accountable coffee trade
                        </h2>
                        <p class="bo-section-desc">
                            Everything cooperatives, exporters, importers, and roasters need to verify origin provenance, evaluate lot quality, and contract directly.
                        </p>
                    </div>

                    <div class="bo-pillars-grid">
                        <article
                            v-for="pillar in platformPillars"
                            :id="pillar.id"
                            :key="pillar.title"
                            class="bo-pillar-card"
                        >
                            <div class="bo-pillar-card__top">
                                <span class="bo-pillar-code">{{ pillar.eyebrow }}</span>
                                <span class="bo-pillar-icon" aria-hidden="true">
                                    <!-- Marketplace Icon -->
                                    <svg v-if="pillar.icon === 'market'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <path d="M3 6.5H17M3 10.5H17M3 14.5H11" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                        <circle cx="15" cy="14.5" r="2.2" stroke="currentColor" stroke-width="1.6"/>
                                    </svg>
                                    <!-- Origins Icon -->
                                    <svg v-else-if="pillar.icon === 'origin'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <path d="M2.5 15.5L7.8 7.5L11.5 12.5L14.2 9L17.5 15.5H2.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                    </svg>
                                    <!-- Market Intelligence Icon -->
                                    <svg v-else-if="pillar.icon === 'desk'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <path d="M3.5 14.5L7.8 10.2L11 12.8L16.5 6.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M13 6.5H16.5V10" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <!-- Ethical Sourcing / Shield Icon -->
                                    <svg v-else class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <path d="M10 2.5L16 5.2V9.8C16 13.8 13.5 17.1 10 18.2C6.5 17.1 4 13.8 4 9.8V5.2L10 2.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                        <path d="M7.4 10.2L9.2 12L12.8 8.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                            </div>

                            <h3 class="bo-pillar-title">{{ pillar.title }}</h3>
                            <p class="bo-pillar-subtitle">{{ pillar.subtitle }}</p>
                            <p class="bo-pillar-desc">{{ pillar.description }}</p>

                            <ul class="bo-pillar-list">
                                <li v-for="item in pillar.capabilities" :key="item">
                                    <svg class="bo-check-icon" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span>{{ item }}</span>
                                </li>
                            </ul>

                            <div class="bo-pillar-card__foot">
                                <Link :href="pillar.href" class="bo-text-cta">
                                    <span>{{ pillar.ctaLabel }}</span>
                                    <svg class="bo-ico" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </Link>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- 6. GLOBAL MARKET SECTION -->
            <section class="bo-section" aria-labelledby="global-heading">
                <div class="bo-container">
                    <div class="bo-global-grid">
                        <div class="bo-global-copy">
                            <span class="bo-section-kicker">GLOBAL MARKET ACCESS</span>
                            <h2 id="global-heading" class="bo-section-title">
                                Starting in Uganda, connecting origins with international buyers.
                            </h2>
                            <p class="bo-section-desc">
                                Uganda cultivates both high-altitude washed Arabica and screen-graded Robusta. Bean Origin links Ugandan exporters and cooperatives directly with roasters and importers in Europe, the Gulf, Asia, and North America.
                            </p>

                            <div class="bo-global-points">
                                <div class="bo-global-point">
                                    <span class="bo-global-point__icon" aria-hidden="true">
                                        <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                            <path d="M8 1.8L13 4V7.8C13 11.1 10.9 13.9 8 14.8C5.1 13.9 3 11.1 3 7.8V4L8 1.8Z" stroke="currentColor" stroke-width="1.5"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <strong>For Ugandan Exporters & Cooperatives</strong>
                                        <p>Present graded lots, cupping notes, and verified grower files directly to international buyers.</p>
                                    </div>
                                </div>
                                <div class="bo-global-point">
                                    <span class="bo-global-point__icon" aria-hidden="true">
                                        <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                            <circle cx="8" cy="8" r="6" stroke="currentColor" stroke-width="1.5"/>
                                            <path d="M2 8H14M8 2C9.6 3.6 10.5 5.7 10.5 8C10.5 10.3 9.6 12.4 8 14C6.4 12.4 5.5 10.3 5.5 8C5.5 5.7 6.4 3.6 8 2Z" stroke="currentColor" stroke-width="1.3"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <strong>For Roasters & Importers in Europe, GCC & Beyond</strong>
                                        <p>Check origin availability, submit RFQs, and review EUDR polygon and batch provenance before contracting.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="bo-global-cta">
                                <Link :href="safeRoute('origin.index', {}, '/origins')" class="bo-btn bo-btn--primary">
                                    <span>Explore Coffee Origins</span>
                                    <svg class="bo-ico" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </Link>
                            </div>
                        </div>

                        <!-- Interactive Global Trade Corridor Map -->
                        <div class="bo-map-shell">
                            <div
                                class="bo-map-canvas"
                                role="img"
                                aria-label="Coffee trade corridors originating from Uganda to international markets"
                            >
                                <svg viewBox="0 0 960 420" class="bo-map-svg" preserveAspectRatio="xMidYMid meet">
                                    <defs>
                                        <pattern id="bo-grid" width="32" height="32" patternUnits="userSpaceOnUse">
                                            <path
                                                d="M 32 0 L 0 0 0 32"
                                                fill="none"
                                                stroke="rgba(255, 255, 255, 0.045)"
                                                stroke-width="1"
                                            />
                                        </pattern>
                                        <radialGradient id="uganda-pulse" cx="50%" cy="50%" r="50%">
                                            <stop offset="0%" stop-color="#D4AF63" stop-opacity="0.55" />
                                            <stop offset="100%" stop-color="#D4AF63" stop-opacity="0" />
                                        </radialGradient>
                                    </defs>

                                    <rect width="960" height="420" fill="url(#bo-grid)" />

                                    <line
                                        x1="0"
                                        y1="262"
                                        x2="960"
                                        y2="262"
                                        stroke="rgba(212, 175, 99, 0.14)"
                                        stroke-dasharray="4 6"
                                    />
                                    <text x="20" y="256" fill="rgba(246, 243, 236, 0.35)" font-size="9" font-family="monospace">
                                        EQUATOR · 0°00′N
                                    </text>

                                    <!-- Minimalist Continental Silhouettes -->
                                    <g fill="rgba(255, 255, 255, 0.055)" stroke="rgba(255, 255, 255, 0.10)" stroke-width="1">
                                        <path d="M 110 85 L 265 78 L 295 130 L 250 185 L 195 198 L 165 162 L 118 135 Z" />
                                        <path d="M 272 232 L 335 248 L 352 308 L 312 378 L 282 365 L 268 290 Z" />
                                        <path d="M 442 75 L 545 68 L 562 118 L 512 138 L 455 132 L 438 105 Z" />
                                        <path d="M 448 158 L 538 155 L 585 215 L 568 298 L 525 358 L 492 342 L 480 265 L 438 228 Z" />
                                        <path d="M 565 148 L 635 152 L 642 195 L 585 202 Z" />
                                        <path d="M 575 72 L 825 75 L 855 155 L 788 212 L 685 218 L 645 165 L 575 135 Z" />
                                        <path d="M 745 288 L 828 285 L 840 342 L 762 348 Z" />
                                    </g>

                                    <!-- Trade Corridor Arcs -->
                                    <g v-for="corridor in tradeCorridors" :key="corridor.id">
                                        <path
                                            :d="corridor.path"
                                            fill="none"
                                            :stroke="activeCorridorId === corridor.id ? '#D4AF63' : 'rgba(246, 243, 236, 0.22)'"
                                            :stroke-width="activeCorridorId === corridor.id ? 2.2 : 1.2"
                                            :stroke-dasharray="activeCorridorId === corridor.id ? 'none' : '4 5'"
                                            class="bo-corridor-path"
                                        />
                                        <g
                                            class="bo-dest-node"
                                            role="button"
                                            tabindex="0"
                                            @click="activeCorridorId = corridor.id"
                                            @keydown.enter.prevent="activeCorridorId = corridor.id"
                                        >
                                            <circle
                                                :cx="corridor.dest.x"
                                                :cy="corridor.dest.y"
                                                :r="activeCorridorId === corridor.id ? 7 : 4.5"
                                                :fill="activeCorridorId === corridor.id ? '#D4AF63' : '#18382C'"
                                                stroke="#F6F3EC"
                                                stroke-width="1.5"
                                            />
                                            <text
                                                :x="corridor.dest.x"
                                                :y="corridor.dest.y - 12"
                                                text-anchor="middle"
                                                :fill="activeCorridorId === corridor.id ? '#F6F3EC' : 'rgba(246, 243, 236, 0.62)'"
                                                font-size="10.5"
                                                font-weight="600"
                                            >
                                                {{ corridor.dest.tag }}
                                            </text>
                                        </g>
                                    </g>

                                    <!-- Origin Anchor: Uganda -->
                                    <g>
                                        <circle cx="556" cy="266" r="24" fill="url(#uganda-pulse)" />
                                        <circle cx="556" cy="266" r="6.5" fill="#D4AF63" stroke="#112A21" stroke-width="2" />
                                        <rect
                                            x="512"
                                            y="278"
                                            width="88"
                                            height="22"
                                            rx="4"
                                            fill="#112A21"
                                            stroke="rgba(212, 175, 99, 0.55)"
                                            stroke-width="1"
                                        />
                                        <text
                                            x="556"
                                            y="292"
                                            text-anchor="middle"
                                            fill="#F6F3EC"
                                            font-size="10"
                                            font-weight="700"
                                            letter-spacing="0.06em"
                                        >
                                            UGANDA · ORIGIN
                                        </text>
                                    </g>
                                </svg>
                            </div>

                            <div class="bo-map-footer">
                                <div class="bo-corridor-tabs" role="tablist" aria-label="Destination trade corridors">
                                    <button
                                        v-for="corridor in tradeCorridors"
                                        :key="corridor.id"
                                        type="button"
                                        role="tab"
                                        :aria-selected="activeCorridorId === corridor.id"
                                        class="bo-corridor-tab"
                                        :class="{ 'is-active': activeCorridorId === corridor.id }"
                                        @click="activeCorridorId = corridor.id"
                                    >
                                        {{ corridor.label }}
                                    </button>
                                </div>

                                <div class="bo-corridor-detail">
                                    <div class="bo-corridor-detail__hubs">
                                        <span class="bo-gold-dot" />
                                        <span class="bo-corridor-detail__label">Destination Ports & Hubs:</span>
                                        <strong>{{ selectedCorridor.hubs }}</strong>
                                    </div>
                                    <p class="bo-corridor-detail__desc">
                                        {{ selectedCorridor.focus }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 7. REGISTRATION EXPERIENCE (6 ROLE PATHWAYS) -->
            <section id="onboarding" class="bo-section bo-section--dark" aria-labelledby="onboarding-heading">
                <div class="bo-container">
                    <div class="bo-section-head bo-section-head--light">
                        <span class="bo-section-kicker bo-section-kicker--gold">GET STARTED</span>
                        <h2 id="onboarding-heading" class="bo-section-title bo-section-title--light">
                            Create an account for your role in the trade
                        </h2>
                        <p class="bo-section-desc bo-section-desc--light">
                            Select how you participate in the coffee supply chain to open a workspace built around your daily operations.
                        </p>
                    </div>

                    <div class="bo-roles-grid">
                        <article
                            v-for="item in onboardingRoles"
                            :key="item.role"
                            class="bo-role-card"
                        >
                            <div class="bo-role-card__top">
                                <span class="bo-role-badge">{{ item.badge }}</span>
                                <span class="bo-role-icon" aria-hidden="true">
                                    <svg v-if="item.role === 'producer'" class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                        <path d="M8 14V7M8 7C8 4.8 9.8 3 12 3C12 5.2 10.2 7 8 7ZM8 8.5C8 6.6 6.4 5 4.5 5C4.5 6.9 6.1 8.5 8 8.5Z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <svg v-else-if="item.role === 'cooperative'" class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                        <circle cx="5.5" cy="5.5" r="2.2" stroke="currentColor" stroke-width="1.4"/>
                                        <circle cx="10.8" cy="6" r="1.8" stroke="currentColor" stroke-width="1.4"/>
                                        <path d="M2.2 13C2.2 11 3.7 9.5 5.5 9.5C7.3 9.5 8.8 11 8.8 13M9.5 13C9.5 11.4 10.6 10.2 12 10.2C13.2 10.2 14.1 11.2 14.1 12.6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                                    </svg>
                                    <svg v-else-if="item.role === 'exporter'" class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                        <path d="M8 2L13.5 5V11L8 14L2.5 11V5L8 2Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/>
                                        <path d="M8 8V14M8 8L13.5 5M8 8L2.5 5" stroke="currentColor" stroke-width="1.3"/>
                                    </svg>
                                    <svg v-else-if="item.role === 'importer'" class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                        <circle cx="8" cy="8" r="5.8" stroke="currentColor" stroke-width="1.4"/>
                                        <path d="M2.2 8H13.8M8 2.2C9.5 3.7 10.4 5.8 10.4 8C10.4 10.2 9.5 12.3 8 13.8C6.5 12.3 5.6 10.2 5.6 8C5.6 5.8 6.5 3.7 8 2.2Z" stroke="currentColor" stroke-width="1.3"/>
                                    </svg>
                                    <svg v-else-if="item.role === 'roaster'" class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                        <path d="M3 6.5H11.5V10.2C11.5 12.1 10 13.5 8.2 13.5H6.3C4.5 13.5 3 12.1 3 10.2V6.5Z" stroke="currentColor" stroke-width="1.4"/>
                                        <path d="M11.5 7.5H12.8C13.6 7.5 14.2 8.1 14.2 8.9C14.2 9.7 13.6 10.3 12.8 10.3H11.5" stroke="currentColor" stroke-width="1.4"/>
                                        <path d="M5.5 3.2V4.6M8.5 3.2V4.6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                                    </svg>
                                    <svg v-else class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                        <rect x="2.5" y="4" width="11" height="9" rx="1.6" stroke="currentColor" stroke-width="1.4"/>
                                        <path d="M5.8 4V2.8C5.8 2.4 6.1 2 6.6 2H9.4C9.9 2 10.2 2.4 10.2 2.8V4" stroke="currentColor" stroke-width="1.4"/>
                                    </svg>
                                </span>
                            </div>
                            <h3 class="bo-role-title">{{ item.title }}</h3>
                            <p class="bo-role-desc">{{ item.description }}</p>
                            <div class="bo-role-card__foot">
                                <Link :href="onboardingHref(item.role)" class="bo-role-cta">
                                    <span>{{ item.action }}</span>
                                    <svg class="bo-ico" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </Link>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        </main>

        <!-- 8. FOOTER -->
        <footer class="bo-footer">
            <div class="bo-container">
                <div class="bo-footer__top">
                    <div class="bo-footer__brand">
                        <div class="bo-brand">
                            <span class="bo-brand__mark" aria-hidden="true">
                                <span class="bo-brand__bean" />
                            </span>
                            <span class="bo-brand__text">
                                <span class="bo-brand__name">Bean Origin</span>
                                <span class="bo-brand__by">Verifiable Coffee Trade & Ethical Sourcing</span>
                            </span>
                        </div>
                        <p class="bo-footer__mission">
                            Digital coffee trading, farm-to-lot traceability, and market intelligence connecting coffee-producing origins with international buyers.
                        </p>
                    </div>

                    <div class="bo-footer__cols">
                        <div class="bo-footer-col">
                            <h3 class="bo-footer-col__title">Platform</h3>
                            <ul>
                                <li>
                                    <Link :href="safeRoute('about.index', {}, '/about')">About Bean Origin</Link>
                                </li>
                                <li>
                                    <Link :href="marketplaceHref">Coffee Marketplace</Link>
                                </li>
                                <li>
                                    <Link :href="safeRoute('market-intelligence.index', {}, '/market-intelligence')">Market Intelligence</Link>
                                </li>
                                <li>
                                    <Link :href="safeRoute('how-it-works.index', {}, '/how-it-works')">Traceability</Link>
                                </li>
                            </ul>
                        </div>

                        <div class="bo-footer-col">
                            <h3 class="bo-footer-col__title">Governance & Support</h3>
                            <ul>
                                <li>
                                    <Link :href="safeRoute('contact.index', {}, '/contact')">Contact</Link>
                                </li>
                                <li>
                                    <a href="/privacy-policy">Privacy Policy</a>
                                </li>
                                <li>
                                    <a href="/terms-of-service">Terms of Service</a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="bo-footer__bottom">
                    <p class="bo-footer__attribution">
                        Bean Origin is a digital coffee trading platform by <strong>Coffee Pulse</strong>.
                    </p>
                    <p class="bo-footer__copy">
                        © {{ new Date().getFullYear() }} Coffee Pulse. All rights reserved.
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>

<style scoped>
/* ── Palette: Deep Forest Green, Roasted Brown, Muted Gold, Cream ─── */
.bo-page {
    --bo-forest-950: #091813;
    --bo-forest-900: #10261f;
    --bo-forest-800: #18382c;
    --bo-forest-700: #234d3d;
    --bo-coffee-800: #4a2e20;
    --bo-gold-500: #b68d40;
    --bo-gold-400: #d4af63;
    --bo-cream-50: #faf8f4;
    --bo-cream-100: #f3efe8;
    --bo-cream-200: #e3dcd0;
    --bo-ink-900: #131c18;
    --bo-ink-600: #4a554f;
    --bo-ink-500: #66706a;

    min-height: 100vh;
    background: var(--bo-cream-50);
    color: var(--bo-ink-900);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    -webkit-font-smoothing: antialiased;
    overflow-x: hidden;
}

.bo-page *,
.bo-page *::before,
.bo-page *::after {
    box-sizing: border-box;
}

.bo-ico {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

.bo-ico-sm {
    width: 14px;
    height: 14px;
    flex-shrink: 0;
}

.bo-ico-xs {
    width: 13px;
    height: 13px;
    flex-shrink: 0;
    color: var(--bo-forest-700);
}

.bo-ico-lg {
    width: 20px;
    height: 20px;
}

.bo-mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-variant-numeric: tabular-nums;
}

.bo-container {
    width: 100%;
    max-width: 1220px;
    margin: 0 auto;
    padding: 0 20px;
}

@media (min-width: 768px) {
    .bo-container {
        padding: 0 28px;
    }
}

/* ── Navigation ──────────────────────────────────────────────────── */
.bo-nav {
    position: sticky;
    top: 0;
    z-index: 40;
    background: rgba(250, 248, 244, 0.94);
    backdrop-filter: blur(12px);
}

.bo-nav__inner {
    height: 66px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}

.bo-brand {
    display: inline-flex;
    align-items: center;
    gap: 11px;
    text-decoration: none;
    color: inherit;
}

.bo-brand__mark {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: var(--bo-forest-900);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.bo-brand__bean {
    width: 12px;
    height: 17px;
    border-radius: 50%;
    border: 2px solid var(--bo-gold-400);
    transform: rotate(-22deg);
    position: relative;
}

.bo-brand__bean::after {
    content: '';
    position: absolute;
    top: 2px;
    bottom: 2px;
    left: 50%;
    width: 1.5px;
    background: var(--bo-gold-400);
    transform: translateX(-50%);
}

.bo-brand__text {
    display: flex;
    flex-direction: column;
    line-height: 1.15;
}

.bo-brand__name {
    font-size: 16px;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: var(--bo-forest-900);
}

.bo-brand__by {
    font-size: 11px;
    font-weight: 500;
    color: var(--bo-coffee-800);
}

.bo-nav__links {
    display: none;
    align-items: center;
    gap: 22px;
}

@media (min-width: 1024px) {
    .bo-nav__links {
        display: flex;
    }
}

.bo-nav__link {
    font-size: 13px;
    font-weight: 600;
    color: var(--bo-ink-600);
    text-decoration: none;
    transition: color 0.15s ease;
}

.bo-nav__link:hover {
    color: var(--bo-forest-900);
}

.bo-nav__actions {
    display: flex;
    align-items: center;
    gap: 14px;
}

.bo-nav__signin {
    display: none;
    font-size: 13px;
    font-weight: 600;
    color: var(--bo-forest-900);
    text-decoration: none;
}

@media (min-width: 640px) {
    .bo-nav__signin {
        display: inline-block;
    }
}

.bo-mobile-toggle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    border: none;
    background: var(--bo-cream-100);
    color: var(--bo-forest-900);
    cursor: pointer;
}

@media (min-width: 1024px) {
    .bo-mobile-toggle {
        display: none;
    }
}

.bo-mobile-menu {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 14px 20px 20px;
    background: var(--bo-cream-50);
}

.bo-mobile-menu__link {
    padding: 10px 6px;
    font-size: 14px;
    font-weight: 600;
    color: var(--bo-ink-900);
    text-decoration: none;
}

.bo-mobile-menu__ctas {
    display: flex;
    gap: 10px;
    margin-top: 12px;
}

/* ── Buttons ─────────────────────────────────────────────────────── */
.bo-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.2s ease;
    border: 1px solid transparent;
    white-space: nowrap;
}

.bo-btn--sm {
    padding: 8px 14px;
    font-size: 12.5px;
}

.bo-btn--lg {
    padding: 12px 20px;
    font-size: 13.5px;
}

.bo-btn--primary {
    background: var(--bo-forest-900);
    color: #faf8f4;
    padding: 10px 18px;
}

.bo-btn--primary:hover {
    background: var(--bo-forest-800);
}

.bo-btn--gold {
    background: var(--bo-gold-400);
    color: var(--bo-forest-950);
}

.bo-btn--gold:hover {
    background: #dfc07d;
}

.bo-btn--glass {
    background: rgba(255, 255, 255, 0.1);
    color: #faf8f4;
    backdrop-filter: blur(8px);
}

.bo-btn--glass:hover {
    background: rgba(255, 255, 255, 0.18);
}

.bo-btn--outline {
    background: #ffffff;
    border-color: var(--bo-cream-200);
    color: var(--bo-forest-900);
    padding: 10px 16px;
}

/* ── Hero Section ────────────────────────────────────────────────── */
.bo-hero {
    position: relative;
    background: var(--bo-forest-950);
    color: #faf8f4;
    overflow: hidden;
}

.bo-hero__media {
    position: absolute;
    inset: 0;
}

.bo-hero__img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    opacity: 0.32;
}

.bo-hero__overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(
        105deg,
        rgba(9, 24, 19, 0.95) 0%,
        rgba(16, 38, 31, 0.88) 54%,
        rgba(16, 38, 31, 0.72) 100%
    );
}

.bo-hero__content {
    position: relative;
    z-index: 2;
    padding-top: 56px;
    padding-bottom: 62px;
}

@media (min-width: 1024px) {
    .bo-hero__content {
        padding-top: 72px;
        padding-bottom: 76px;
    }
}

.bo-hero__grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 32px;
    align-items: center;
}

@media (min-width: 1024px) {
    .bo-hero__grid {
        grid-template-columns: 1.3fr 0.9fr;
    }
}

.bo-eyebrow-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 12px;
    border-radius: 999px;
    background: rgba(212, 175, 99, 0.14);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    color: var(--bo-gold-400);
    margin-bottom: 16px;
}

.bo-hero__title {
    margin: 0 0 14px;
    font-size: clamp(30px, 4.2vw, 48px);
    font-weight: 800;
    line-height: 1.09;
    letter-spacing: -0.025em;
    color: #faf8f4;
}

.bo-hero__subtitle {
    margin: 0 0 24px;
    max-width: 590px;
    font-size: 16px;
    line-height: 1.6;
    color: rgba(250, 248, 244, 0.82);
}

.bo-hero__ctas {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 28px;
}

.bo-hero-journey {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.bo-hero-journey__label {
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.09em;
    color: rgba(250, 248, 244, 0.56);
}

.bo-hero-journey__steps {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    color: rgba(250, 248, 244, 0.88);
}

.bo-sep {
    color: var(--bo-gold-400);
}

.bo-highlight {
    color: var(--bo-gold-400);
}

/* Hero Exchange Desk Card */
.bo-terminal-card {
    background: rgba(16, 38, 31, 0.9);
    border-radius: 14px;
    backdrop-filter: blur(12px);
    overflow: hidden;
    box-shadow: 0 28px 50px -24px rgba(0, 0, 0, 0.6);
}

.bo-terminal-card__head {
    padding: 13px 18px;
    background: rgba(9, 24, 19, 0.82);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.bo-terminal-card__title {
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.08em;
    color: rgba(250, 248, 244, 0.78);
}

.bo-terminal-status {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.06em;
    padding: 3px 8px;
    border-radius: 5px;
    background: rgba(212, 175, 99, 0.18);
    color: var(--bo-gold-400);
}

.bo-terminal-card__body {
    padding: 18px;
    display: flex;
    flex-direction: column;
    gap: 13px;
}

.bo-terminal-row {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.bo-terminal-row__key {
    font-size: 11px;
    color: rgba(250, 248, 244, 0.58);
}

.bo-terminal-row__val {
    font-size: 13px;
    font-weight: 600;
    color: #faf8f4;
}

.bo-terminal-card__foot {
    padding: 12px 18px;
    background: rgba(9, 24, 19, 0.68);
}

.bo-terminal-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    font-weight: 700;
    color: var(--bo-gold-400);
    text-decoration: none;
}

.bo-terminal-link:hover {
    text-decoration: underline;
}

/* ── ORIGIN EXCHANGE FLOOR ───────────────────────────────────────── */
.bo-exchange-section {
    background: #ffffff;
    padding: 60px 0;
}

.bo-board-header {
    margin-bottom: 22px;
}

.bo-board-header__copy {
    max-width: 680px;
}

.bo-board-kicker-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 6px;
}

.bo-board-kicker-row .bo-section-kicker {
    margin-bottom: 0;
}

.bo-board-pill {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.07em;
    padding: 2px 8px;
    border-radius: 4px;
    background: var(--bo-forest-900);
    color: var(--bo-gold-400);
}

.bo-board-title {
    margin: 0 0 6px;
    font-size: clamp(21px, 2.5vw, 28px);
    font-weight: 800;
    letter-spacing: -0.02em;
    color: var(--bo-forest-900);
}

.bo-board-subtitle {
    margin: 0;
    font-size: 13.5px;
    line-height: 1.55;
    color: var(--bo-ink-600);
}

.bo-floor-frame {
    border-radius: 14px;
    overflow: hidden;
    background: #ffffff;
    box-shadow: 0 18px 42px -24px rgba(16, 38, 31, 0.22);
}

.bo-floor-head {
    display: none;
}

@media (min-width: 1024px) {
    .bo-floor-head {
        display: grid;
        grid-template-columns: 1.05fr 1.2fr 1.2fr 1.5fr 1.25fr 158px;
        gap: 14px;
        align-items: center;
        padding: 13px 18px;
        background: var(--bo-forest-950);
        color: rgba(250, 248, 244, 0.85);
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
}

.bo-align-right {
    text-align: right;
}

.bo-floor-item {
    background: #ffffff;
    transition: background 0.15s ease;
}

.bo-floor-item:nth-child(even) {
    background: #fbf9f5;
}

.bo-floor-item:hover {
    background: #f5f1e8;
}

.bo-floor-item.is-expanded {
    background: #f5f1e8;
}

.bo-floor-row {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
    padding: 16px 18px;
    cursor: pointer;
}

@media (min-width: 640px) and (max-width: 1023px) {
    .bo-floor-row {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
}

@media (min-width: 1024px) {
    .bo-floor-row {
        grid-template-columns: 1.05fr 1.2fr 1.2fr 1.5fr 1.25fr 158px;
        gap: 14px;
        align-items: center;
        padding: 15px 18px;
    }
}

.bo-floor-cell {
    min-width: 0;
}

.bo-floor-cell--lot {
    display: flex;
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

@media (min-width: 640px) {
    .bo-floor-cell--lot {
        flex-direction: column;
        align-items: flex-start;
        justify-content: center;
        gap: 5px;
    }
}

.bo-mobile-label {
    display: block;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.07em;
    text-transform: uppercase;
    color: var(--bo-ink-500);
    margin-bottom: 3px;
}

@media (min-width: 1024px) {
    .bo-mobile-label {
        display: none;
    }
}

.bo-lot-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 13px;
    font-weight: 700;
    color: var(--bo-forest-900);
}

.bo-lot-badge {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.04em;
    padding: 2px 7px;
    border-radius: 4px;
}

.bo-lot-badge.is-offer {
    background: rgba(24, 56, 44, 0.09);
    color: var(--bo-forest-800);
}

.bo-lot-badge.is-rfq {
    background: rgba(182, 141, 64, 0.16);
    color: #7c5c1e;
}

.bo-cell-primary {
    font-size: 13px;
    font-weight: 600;
    color: var(--bo-ink-900);
    line-height: 1.35;
}

.bo-provenance-inline {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.bo-cell-secondary {
    margin-top: 2px;
    font-size: 11.5px;
    color: var(--bo-ink-500);
    line-height: 1.35;
}

.bo-cell-notes {
    font-size: 12.5px;
    line-height: 1.45;
    color: var(--bo-ink-600);
}

.bo-floor-cell--action {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 6px;
}

@media (min-width: 1024px) {
    .bo-floor-cell--action {
        justify-content: flex-end;
    }
}

.bo-spec-toggle {
    padding: 6px 9px;
    border-radius: 7px;
    border: none;
    background: var(--bo-cream-100);
    font-size: 11.5px;
    font-weight: 600;
    color: var(--bo-ink-600);
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.bo-spec-toggle:hover {
    background: var(--bo-cream-200);
    color: var(--bo-forest-900);
}

.bo-table-action {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 6px 10px;
    border-radius: 7px;
    background: var(--bo-forest-900);
    font-size: 11.5px;
    font-weight: 700;
    color: #faf8f4;
    text-decoration: none;
    white-space: nowrap;
    transition: all 0.15s ease;
}

.bo-table-action:hover {
    background: var(--bo-forest-800);
}

/* Expandable Lot Dossier Drawer */
.bo-floor-drawer {
    padding: 14px 18px 16px;
    background: var(--bo-cream-100);
    display: flex;
    flex-direction: column;
    gap: 12px;
}

@media (min-width: 900px) {
    .bo-floor-drawer {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
}

.bo-drawer-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 10px;
    flex: 1;
}

@media (min-width: 640px) {
    .bo-drawer-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
    }
}

.bo-drawer-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.bo-drawer-key {
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--bo-ink-500);
}

.bo-drawer-val {
    font-size: 12.5px;
    font-weight: 600;
    color: var(--bo-forest-900);
}

.bo-drawer-cta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    font-weight: 700;
    color: var(--bo-coffee-800);
    text-decoration: none;
    white-space: nowrap;
}

.bo-drawer-cta:hover {
    text-decoration: underline;
}

.bo-table-footer {
    padding: 13px 18px;
    background: var(--bo-cream-100);
    display: flex;
    flex-direction: column;
    gap: 8px;
    font-size: 12.5px;
}

@media (min-width: 768px) {
    .bo-table-footer {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
}

.bo-table-note {
    color: var(--bo-ink-500);
}

.bo-table-footer-link {
    font-weight: 700;
    color: var(--bo-forest-900);
    text-decoration: none;
}

.bo-table-footer-link:hover {
    text-decoration: underline;
}

/* ── Brand Positioning Strip ─────────────────────────────────────── */
.bo-thesis {
    background: var(--bo-cream-100);
    padding: 52px 0;
}

.bo-thesis__inner {
    display: grid;
    grid-template-columns: 1fr;
    gap: 18px;
    align-items: center;
}

@media (min-width: 900px) {
    .bo-thesis__inner {
        grid-template-columns: 1.1fr 1fr;
        gap: 44px;
    }
}

.bo-thesis__title {
    margin: 6px 0 0;
    font-size: 22px;
    font-weight: 700;
    line-height: 1.3;
    letter-spacing: -0.02em;
    color: var(--bo-forest-900);
}

.bo-thesis__text {
    margin: 0;
    font-size: 14px;
    line-height: 1.68;
    color: var(--bo-ink-600);
}

/* ── Shared Section Framing ──────────────────────────────────────── */
.bo-section {
    padding: 72px 0;
    background: var(--bo-cream-50);
}

@media (min-width: 1024px) {
    .bo-section {
        padding: 84px 0;
    }
}

.bo-section--tinted {
    background: var(--bo-cream-100);
}

.bo-section--dark {
    background: var(--bo-forest-900);
    color: #faf8f4;
}

.bo-section-head {
    max-width: 660px;
    margin-bottom: 36px;
}

.bo-section-kicker {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.09em;
    text-transform: uppercase;
    color: var(--bo-coffee-800);
    margin-bottom: 8px;
}

.bo-section-kicker--gold {
    color: var(--bo-gold-400);
}

.bo-section-title {
    margin: 0 0 10px;
    font-size: clamp(24px, 3vw, 34px);
    font-weight: 800;
    line-height: 1.18;
    letter-spacing: -0.022em;
    color: var(--bo-forest-900);
}

.bo-section-title--light {
    color: #faf8f4;
}

.bo-section-desc {
    margin: 0;
    font-size: 14.5px;
    line-height: 1.62;
    color: var(--bo-ink-600);
}

.bo-section-desc--light {
    color: rgba(250, 248, 244, 0.76);
}

/* ── HOW IT WORKS (Visual Custody Walkthrough) ───────────────────── */
.bo-hiw-header {
    display: flex;
    flex-direction: column;
    gap: 18px;
    margin-bottom: 28px;
}

@media (min-width: 900px) {
    .bo-hiw-header {
        flex-direction: row;
        align-items: flex-end;
        justify-content: space-between;
    }
}

.bo-hiw-header__copy {
    max-width: 650px;
}

.bo-hiw-stepper-nav {
    display: inline-flex;
    align-items: center;
    gap: 12px;
}

.bo-hiw-counter {
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.06em;
    color: var(--bo-forest-800);
}

.bo-hiw-arrows {
    display: inline-flex;
    gap: 6px;
}

.bo-hiw-arrow-btn {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    border: none;
    background: #ffffff;
    color: var(--bo-forest-900);
    box-shadow: 0 2px 6px rgba(16, 38, 31, 0.08);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
}

.bo-hiw-arrow-btn:hover {
    background: var(--bo-forest-900);
    color: #faf8f4;
}

.bo-hiw-track {
    display: grid;
    grid-template-columns: 1fr;
    gap: 10px;
    margin-bottom: 18px;
}

@media (min-width: 640px) {
    .bo-hiw-track {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 1024px) {
    .bo-hiw-track {
        grid-template-columns: repeat(5, minmax(0, 1fr));
    }
}

.bo-hiw-step {
    background: #ffffff;
    border: none;
    border-radius: 13px;
    padding: 16px;
    text-align: left;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    flex-direction: column;
    gap: 6px;
    box-shadow: 0 4px 14px -8px rgba(16, 38, 31, 0.14);
}

.bo-hiw-step:hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 22px -12px rgba(16, 38, 31, 0.24);
}

.bo-hiw-step.is-active {
    background: var(--bo-forest-900);
    color: #faf8f4;
    box-shadow: 0 14px 28px -16px rgba(16, 38, 31, 0.6);
}

.bo-hiw-step__top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 4px;
}

.bo-hiw-step__icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: var(--bo-cream-100);
    color: var(--bo-forest-900);
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.bo-hiw-step.is-active .bo-hiw-step__icon {
    background: rgba(212, 175, 99, 0.18);
    color: var(--bo-gold-400);
}

.bo-hiw-step__badge {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 7px;
    border-radius: 5px;
    background: var(--bo-cream-100);
    color: var(--bo-coffee-800);
}

.bo-hiw-step.is-active .bo-hiw-step__badge {
    background: var(--bo-gold-400);
    color: var(--bo-forest-950);
}

.bo-hiw-step__title {
    font-size: 15px;
    font-weight: 700;
    color: var(--bo-forest-900);
}

.bo-hiw-step.is-active .bo-hiw-step__title {
    color: #faf8f4;
}

.bo-hiw-step__sub {
    font-size: 12px;
    color: var(--bo-ink-500);
}

.bo-hiw-step.is-active .bo-hiw-step__sub {
    color: rgba(250, 248, 244, 0.74);
}

/* Detailed Stage Panel */
.bo-hiw-detail {
    background: #ffffff;
    border-radius: 16px;
    padding: 26px 28px;
    display: grid;
    grid-template-columns: 1fr;
    gap: 24px;
    align-items: start;
    box-shadow: 0 12px 32px -18px rgba(16, 38, 31, 0.18);
}

@media (min-width: 960px) {
    .bo-hiw-detail {
        grid-template-columns: 1.35fr 1fr;
        gap: 32px;
    }
}

.bo-hiw-detail__meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.bo-hiw-pill {
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.08em;
    padding: 4px 9px;
    border-radius: 5px;
    background: var(--bo-forest-900);
    color: var(--bo-gold-400);
}

.bo-hiw-actor {
    font-size: 12.5px;
    font-weight: 600;
    color: var(--bo-coffee-800);
}

.bo-hiw-detail__headline {
    margin: 0 0 10px;
    font-size: 21px;
    font-weight: 700;
    line-height: 1.28;
    color: var(--bo-forest-900);
}

.bo-hiw-detail__body {
    margin: 0 0 16px;
    font-size: 14px;
    line-height: 1.65;
    color: var(--bo-ink-600);
}

.bo-hiw-handoff {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border-radius: 8px;
    background: var(--bo-cream-100);
    font-size: 12.5px;
    color: var(--bo-ink-900);
}

.bo-hiw-handoff svg {
    color: var(--bo-forest-800);
}

.bo-hiw-detail__right {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.bo-proof-box {
    background: var(--bo-cream-100);
    border-radius: 11px;
    padding: 15px 17px;
}

.bo-proof-box--ethical {
    background: #eef4f0;
}

.bo-proof-box__head {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.08em;
    color: var(--bo-ink-500);
    margin-bottom: 6px;
}

.bo-proof-box--ethical .bo-proof-box__head {
    color: var(--bo-forest-800);
}

.bo-proof-box__value {
    font-size: 13.5px;
    font-weight: 700;
    line-height: 1.48;
    color: var(--bo-forest-900);
}

.bo-proof-box__text {
    margin: 0;
    font-size: 13px;
    line-height: 1.55;
    color: var(--bo-ink-900);
}

/* ── 4 Core Platform Sections ────────────────────────────────────── */
.bo-pillars-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 20px;
}

@media (min-width: 900px) {
    .bo-pillars-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

.bo-pillar-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 26px 28px;
    display: flex;
    flex-direction: column;
    box-shadow: 0 12px 30px -20px rgba(16, 38, 31, 0.2);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.bo-pillar-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 20px 38px -22px rgba(16, 38, 31, 0.3);
}

.bo-pillar-card__top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
}

.bo-pillar-code {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--bo-gold-500);
}

.bo-pillar-icon {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: var(--bo-cream-100);
    color: var(--bo-forest-900);
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.bo-pillar-title {
    margin: 0 0 5px;
    font-size: 20px;
    font-weight: 700;
    color: var(--bo-forest-900);
}

.bo-pillar-subtitle {
    margin: 0 0 10px;
    font-size: 13px;
    font-weight: 600;
    color: var(--bo-coffee-800);
}

.bo-pillar-desc {
    margin: 0 0 16px;
    font-size: 13.5px;
    line-height: 1.62;
    color: var(--bo-ink-600);
}

.bo-pillar-list {
    list-style: none;
    padding: 4px 0 0;
    margin: 0 0 20px;
    display: flex;
    flex-direction: column;
    gap: 9px;
    flex: 1;
}

.bo-pillar-list li {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    font-size: 13px;
    line-height: 1.48;
    color: var(--bo-ink-900);
}

.bo-check-icon {
    width: 15px;
    height: 15px;
    color: var(--bo-forest-800);
    margin-top: 2px;
    flex-shrink: 0;
}

.bo-pillar-card__foot {
    padding-top: 4px;
}

.bo-text-cta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: var(--bo-forest-900);
    text-decoration: none;
}

.bo-text-cta:hover {
    color: var(--bo-coffee-800);
    text-decoration: underline;
}

/* ── Global Market Section & Interactive Map ─────────────────────── */
.bo-global-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 32px;
    align-items: center;
}

@media (min-width: 1024px) {
    .bo-global-grid {
        grid-template-columns: 0.92fr 1.18fr;
        gap: 40px;
    }
}

.bo-global-points {
    margin: 20px 0 24px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.bo-global-point {
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.bo-global-point__icon {
    width: 28px;
    height: 28px;
    border-radius: 7px;
    background: var(--bo-cream-100);
    color: var(--bo-forest-900);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-top: 2px;
    flex-shrink: 0;
}

.bo-global-point strong {
    display: block;
    font-size: 14px;
    color: var(--bo-forest-900);
    margin-bottom: 2px;
}

.bo-global-point p {
    margin: 0;
    font-size: 13.5px;
    line-height: 1.58;
    color: var(--bo-ink-600);
}

.bo-map-shell {
    background: var(--bo-forest-900);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 24px 48px -24px rgba(16, 38, 31, 0.45);
}

.bo-map-canvas {
    width: 100%;
    padding: 12px 12px 0;
}

.bo-map-svg {
    width: 100%;
    height: auto;
    display: block;
}

.bo-corridor-path {
    transition: stroke 0.25s ease, stroke-width 0.25s ease;
}

.bo-dest-node {
    cursor: pointer;
    outline: none;
}

.bo-map-footer {
    background: rgba(9, 24, 19, 0.68);
    padding: 16px 20px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.bo-corridor-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.bo-corridor-tab {
    padding: 6px 13px;
    border-radius: 999px;
    border: none;
    background: rgba(255, 255, 255, 0.08);
    color: rgba(246, 243, 236, 0.78);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.bo-corridor-tab:hover {
    background: rgba(255, 255, 255, 0.14);
    color: #f6f3ec;
}

.bo-corridor-tab.is-active {
    background: var(--bo-gold-400);
    color: var(--bo-forest-900);
}

.bo-corridor-detail {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.bo-corridor-detail__hubs {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 13px;
    color: #f6f3ec;
}

.bo-corridor-detail__label {
    color: rgba(246, 243, 236, 0.65);
}

.bo-gold-dot {
    width: 7px;
    height: 7px;
    border-radius: 999px;
    background: var(--bo-gold-400);
    flex-shrink: 0;
}

.bo-corridor-detail__desc {
    margin: 0;
    font-size: 13px;
    line-height: 1.55;
    color: rgba(246, 243, 236, 0.74);
}

/* ── Registration Pathways ───────────────────────────────────────── */
.bo-roles-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 16px;
}

@media (min-width: 640px) {
    .bo-roles-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 1024px) {
    .bo-roles-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

.bo-role-card {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 14px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    transition: background 0.2s ease, transform 0.2s ease;
}

.bo-role-card:hover {
    background: rgba(255, 255, 255, 0.085);
    transform: translateY(-2px);
}

.bo-role-card__top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 12px;
}

.bo-role-badge {
    display: inline-block;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.07em;
    text-transform: uppercase;
    padding: 4px 9px;
    border-radius: 6px;
    background: rgba(212, 175, 99, 0.16);
    color: var(--bo-gold-400);
}

.bo-role-icon {
    width: 28px;
    height: 28px;
    border-radius: 7px;
    background: rgba(255, 255, 255, 0.06);
    color: var(--bo-gold-400);
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.bo-role-title {
    margin: 0 0 8px;
    font-size: 18.5px;
    font-weight: 700;
    color: #faf8f4;
}

.bo-role-desc {
    margin: 0 0 18px;
    font-size: 13.5px;
    line-height: 1.58;
    color: rgba(250, 248, 244, 0.74);
    flex: 1;
}

.bo-role-card__foot {
    padding-top: 4px;
}

.bo-role-cta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: var(--bo-gold-400);
    text-decoration: none;
}

.bo-role-cta:hover {
    color: #ebd091;
    text-decoration: underline;
}

/* ── Footer ──────────────────────────────────────────────────────── */
.bo-footer {
    background: var(--bo-forest-950);
    color: rgba(250, 248, 244, 0.78);
    padding: 52px 0 34px;
}

.bo-footer__top {
    display: grid;
    grid-template-columns: 1fr;
    gap: 32px;
    padding-bottom: 32px;
}

@media (min-width: 900px) {
    .bo-footer__top {
        grid-template-columns: 1.2fr 1fr;
    }
}

.bo-footer .bo-brand__name {
    color: #faf8f4;
}

.bo-footer .bo-brand__by {
    color: var(--bo-gold-400);
}

.bo-footer__mission {
    margin: 12px 0 0;
    max-width: 440px;
    font-size: 13.5px;
    line-height: 1.62;
    color: rgba(250, 248, 244, 0.66);
}

.bo-footer__cols {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px;
}

.bo-footer-col__title {
    margin: 0 0 12px;
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #faf8f4;
}

.bo-footer-col ul {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 9px;
}

.bo-footer-col a {
    font-size: 13.5px;
    color: rgba(250, 248, 244, 0.72);
    text-decoration: none;
    transition: color 0.15s ease;
}

.bo-footer-col a:hover {
    color: var(--bo-gold-400);
}

.bo-footer__bottom {
    padding-top: 12px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    font-size: 12.5px;
}

@media (min-width: 768px) {
    .bo-footer__bottom {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
}

.bo-footer__attribution {
    margin: 0;
    color: rgba(250, 248, 244, 0.85);
}

.bo-footer__attribution strong {
    color: var(--bo-gold-400);
}

.bo-footer__copy {
    margin: 0;
    color: rgba(250, 248, 244, 0.52);
}
</style>
