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
    featuredLots: {
        type: Array,
        default: () => [
            {
                id: 'LOT-UG-8821',
                title: 'Uganda Fine Robusta Screen 18',
                origin: 'Mukono · Central Region',
                process: 'Natural / Sun-Dried',
                cqi: 84.5,
                priceKg: 4.2,
                corridor: 'FOB Mombasa',
                volumeMt: 120,
                eudr: true,
                href: '/exchange/lots/LOT-UG-8821',
            },
            {
                id: 'LOT-UG-9014',
                title: 'Bugisu AA Washed Arabica',
                origin: 'Mbale · Mt. Elgon (1,890m)',
                process: 'Fully Washed',
                cqi: 87.25,
                priceKg: 6.85,
                corridor: 'CIF Jebel Ali',
                volumeMt: 60,
                eudr: true,
                href: '/exchange/lots/LOT-UG-9014',
            },
            {
                id: 'LOT-UG-8742',
                title: 'Rwenzori SL28 Micro-Lot',
                origin: 'Kasese · 1,750m ASL',
                process: 'Honey Process',
                cqi: 88.0,
                priceKg: 7.4,
                corridor: 'FOB Mombasa',
                volumeMt: 18,
                eudr: true,
                href: '/exchange/lots/LOT-UG-8742',
            },
        ],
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
    isAuthenticated.value ? 'Open Marketplace' : 'Browse Coffee'
);

const joinHref = computed(() =>
    isAuthenticated.value
        ? safeRoute('dashboard', {}, '/dashboard')
        : safeRoute('register', {}, '/register')
);

const secondaryCtaLabel = computed(() =>
    isAuthenticated.value ? 'Go to Dashboard' : 'Create an Account'
);

/* ── Live Ticker & Corridor Filtering ─────────────────────────────── */
const tickers = [
    { symbol: 'KC ARABICA', value: '224.45', delta: '+1.8%', positive: true },
    { symbol: 'ROBUSTA RC', value: '4,120', delta: '-0.4%', positive: false },
    { symbol: 'UG ROBUSTA SCR 18', value: '$4.20/kg', delta: '+2.4%', positive: true },
    { symbol: 'BUGISU AA FOB', value: '$6.85/kg', delta: '+1.1%', positive: true },
    { symbol: 'EUDR POLY VERIFIED', value: '99.4%', delta: 'LIVE', positive: true },
];

const activeCorridorFilter = ref('All Corridors');
const corridors = ['All Corridors', 'FOB Mombasa', 'CIF Jebel Ali', 'CIF Rotterdam'];

const filteredFeaturedLots = computed(() => {
    if (activeCorridorFilter.value === 'All Corridors') return props.featuredLots;
    return props.featuredLots.filter((lot) => lot.corridor === activeCorridorFilter.value);
});

/* ── Marketplace sample information ───────────────────────────────── */
const expandedLotCode = ref(null);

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

/* ── 2. Bean Origin features ──────────────────────────────────────── */
const platformPillars = [
    {
        id: 'marketplace',
        icon: 'market',
        eyebrow: 'Marketplace',
        title: 'Coffee marketplace',
        subtitle: 'Browse lots and compare the details that matter.',
        description:
            'Find Arabica and Robusta listings with the quality, origin and commercial information available for each lot.',
        capabilities: [
            'Review grade and processing details',
            'Compare seller prices and delivery terms',
            'Send an enquiry or request a sample',
        ],
        ctaLabel: 'Explore Marketplace',
        href: marketplaceHref.value,
    },
    {
        id: 'origins',
        icon: 'origin',
        eyebrow: 'Origins',
        title: 'Coffee origins and producers',
        subtitle: 'Learn about the places and people behind the coffee.',
        description:
            'Explore coffee-growing areas and the farms, collection points and producer groups recorded in Bean Origin.',
        capabilities: [
            'Explore regions and districts',
            'View producer and cooperative profiles',
            'Follow recorded harvest and collection details',
        ],
        ctaLabel: 'Explore origins',
        href: safeRoute('origin.index', {}, '/origins'),
    },
    {
        id: 'intelligence',
        icon: 'desk',
        eyebrow: 'Market updates',
        title: 'Prices and market updates',
        subtitle: 'Keep up with prices and conditions that affect coffee trade.',
        description:
            'Review market information and updates that can help with buying, selling and delivery.',
        capabilities: [
            'Check Arabica and Robusta reference prices',
            'Follow harvest and weather updates',
            'Review transport and export updates',
        ],
        ctaLabel: 'View market updates',
        href: safeRoute('market-intelligence.index', {}, '/market-intelligence'),
    },
    {
        id: 'traceability',
        icon: 'shield',
        eyebrow: 'Origin records',
        title: 'Traceability',
        subtitle: 'Keep origin, batch and lot records connected.',
        description:
            'Follow the records available for a coffee from farm and collection through processing, grading and lot creation.',
        capabilities: [
            'Link batches and lots to their source records',
            'Keep farm location details with the coffee',
            'Review recorded quality and supporting documents',
        ],
        ctaLabel: 'How it works',
        href: safeRoute('how-it-works.index', {}, '/how-it-works'),
    },
];

/* ── 3. Coffee trade stages ───────────────────────────────────────── */
const coffeeJourneyCards = [
    {
        number: '01',
        icon: 'origin',
        title: 'Farm and harvest',
        summary: 'Record where the coffee comes from and who produced it.',
        information: ['Producer', 'Farm', 'Harvest details'],
    },
    {
        number: '02',
        icon: 'processing',
        title: 'Collection and processing',
        summary: 'Track received coffee and keep its batch and processing details together.',
        information: ['Delivery weight', 'Batch', 'Processing method'],
    },
    {
        number: '03',
        icon: 'lot',
        title: 'Lot and offer',
        summary: 'Prepare a physical lot with the quality and commercial details buyers need.',
        information: ['Lot reference', 'Available quantity', 'Price and delivery terms'],
    },
    {
        number: '04',
        icon: 'trade',
        title: 'Buyer and trade',
        summary: 'Buyers review coffee, request a sample or enquiry, and agree terms with the seller.',
        information: ['Sample or enquiry', 'Quotation', 'Agreement'],
    },
];

/* ── 4. Example destination markets ───────────────────────────────── */
const activeCorridorId = ref('europe');

const tradeCorridors = [
    {
        id: 'europe',
        label: 'Europe',
        hubs: 'Hamburg · Antwerp · Rotterdam · Trieste',
        focus: 'An example of the destinations buyers may arrange for coffee shipments.',
        path: 'M 565 240 Q 579 217 588 240 Q 554 145 492 102',
        dest: { x: 492, y: 102, tag: 'Europe' },
    },
    {
        id: 'gulf',
        label: 'Middle East & GCC',
        hubs: 'Dubai · Jebel Ali · Jeddah · Riyadh',
        focus: 'An example regional market for green coffee buyers and roasters.',
        path: 'M 565 240 Q 579 217 588 240 Q 608 195 627 174',
        dest: { x: 627, y: 174, tag: 'GCC' },
    },
    {
        id: 'asia',
        label: 'East Asia',
        hubs: 'Tokyo · Busan · Singapore',
        focus: 'Buyers can discuss coffee specifications and delivery terms with sellers.',
        path: 'M 565 240 Q 579 217 588 240 Q 723 127 853 146',
        dest: { x: 853, y: 146, tag: 'East Asia' },
    },
    {
        id: 'americas',
        label: 'North America',
        hubs: 'New York · Houston · Oakland',
        focus: 'An example destination market for Ugandan coffee.',
        path: 'M 565 240 Q 579 217 588 240 Q 438 79 283 133',
        dest: { x: 283, y: 133, tag: 'North America' },
    },
];

const selectedCorridor = computed(
    () => tradeCorridors.find((c) => c.id === activeCorridorId.value) || tradeCorridors[0]
);

/* ── 5. Six Onboarding Pathways ────────────────────────────────────── */
const onboardingRoles = [
    { role: 'producer', title: 'Producer', badge: 'Grower', description: 'Keep farm and harvest details together and share your coffee with buyers.', action: 'Register' },
    { role: 'cooperative', title: 'Cooperative', badge: 'Producer group', description: 'Manage member and collection records, then offer group lots to buyers.', action: 'Register' },
    { role: 'exporter', title: 'Exporter', badge: 'Coffee seller', description: 'List coffee, respond to enquiries and keep track of your offers.', action: 'Register' },
    { role: 'importer', title: 'Importer', badge: 'Coffee buyer', description: 'Find coffee, contact sellers and manage your purchase requests.', action: 'Register' },
    { role: 'roaster', title: 'Roaster', badge: 'Coffee buyer', description: 'Compare coffee and review the origin and quality details available for each lot.', action: 'Register' },
    { role: 'buyer', title: 'Other Buyer', badge: 'Coffee buyer', description: 'Browse listings and get in touch with sellers about the coffee you need.', action: 'Register' },
];

function onboardingHref(role) {
    if (isAuthenticated.value) {
        return safeRoute('dashboard', {}, '/dashboard');
    }
    return safeRoute('register', { role }, `/register?role=${role}`);
}

</script>

<template>
    <Head title="Bean Origin | Coffee Marketplace" />

    <div class="bo-page">
        <!-- Live Market Ticker Ribbon -->
        <div class="bo-ticker-bar">
            <div class="bo-container bo-ticker-bar__inner">
                <div class="bo-ticker-bar__items">
                    <span class="bo-ticker-live">
                        <span class="bo-ticker-dot" />
                        SAMPLE DATA
                    </span>
                    <div v-for="t in tickers" :key="t.symbol" class="bo-ticker-item">
                        <span class="bo-ticker-sym">{{ t.symbol }}</span>
                        <span class="bo-ticker-val bo-mono">{{ t.value }}</span>
                        <span :class="t.positive ? 'is-pos' : 'is-neg'" class="bo-mono">
                            <svg v-if="t.delta !== 'LIVE'" class="bo-ico-micro" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                <path
                                    :d="t.positive ? 'M6 9.5V2.5M6 2.5L2.8 5.7M6 2.5L9.2 5.7' : 'M6 2.5V9.5M6 9.5L2.8 6.3M6 9.5L9.2 6.3'"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                            {{ t.delta }}
                        </span>
                    </div>
                </div>
                <span class="bo-ticker-corridors">
                    <svg class="bo-ico-xs" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <circle cx="8" cy="8" r="6" stroke="currentColor" stroke-width="1.4"/>
                        <path d="M2 8H14M8 2C9.8 3.8 10.7 5.8 10.7 8C10.7 10.2 9.8 12.2 8 14C6.2 12.2 5.3 10.2 5.3 8C5.3 5.8 6.2 3.8 8 2Z" stroke="currentColor" stroke-width="1.2"/>
                    </svg>
                    Kampala · Mombasa · Jebel Ali · Rotterdam
                </span>
            </div>
        </div>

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
                    <a href="#featured-lots" class="bo-nav__link">Spot Lots</a>
                    <a href="#exchange-board" class="bo-nav__link">Exchange Board</a>
                    <a href="#how-it-works" class="bo-nav__link">How It Works</a>
                    <a href="#origins" class="bo-nav__link">Origins</a>
                    <a href="#onboarding" class="bo-nav__link">Join</a>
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
                            :href="safeRoute('register', {}, '/register')"
                            class="bo-btn bo-btn--primary bo-btn--sm"
                        >
                            <span>Sign Up</span>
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
                <a href="#featured-lots" class="bo-mobile-menu__link" @click="mobileNavOpen = false">Spot Lots</a>
                <a href="#exchange-board" class="bo-mobile-menu__link" @click="mobileNavOpen = false">Exchange Board</a>
                <a href="#how-it-works" class="bo-mobile-menu__link" @click="mobileNavOpen = false">How It Works</a>
                <a href="#origins" class="bo-mobile-menu__link" @click="mobileNavOpen = false">Coffee Origins</a>
                <a href="#onboarding" class="bo-mobile-menu__link" @click="mobileNavOpen = false">Join</a>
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
                                Coffee trade, from farm to market.
                            </h1>

                            <p class="bo-hero__subtitle">
                                Bean Origin brings coffee listings, farm collection and batch records, quality dossiers, and trade conversations together for producers, exporters, and buyers.
                            </p>

                            <div class="bo-hero__ctas">
                                <Link :href="marketplaceHref" class="bo-btn bo-btn--accent bo-btn--lg">
                                    <span>{{ primaryCtaLabel }}</span>
                                    <svg class="bo-ico" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </Link>
                                <a href="#how-it-works" class="bo-btn bo-btn--glass bo-btn--lg">
                                    <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M2.5 8H13.5M9.5 4L13.5 8L9.5 12" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span>See How It Works</span>
                                </a>
                            </div>

                            <!-- Coffee Journey Strip -->
                            <div class="bo-hero-journey" aria-label="Verified coffee supply chain">
                                <span class="bo-hero-journey__label">CUSTODY HIERARCHY</span>
                                <div class="bo-hero-journey__steps">
                                    <span>Farm Collection</span>
                                    <span class="bo-sep">→</span>
                                    <span>Processing Batch</span>
                                    <span class="bo-sep">→</span>
                                    <span class="bo-highlight">Export Lot</span>
                                    <span class="bo-sep">→</span>
                                    <span>International Buyer</span>
                                </div>
                            </div>

                            <div class="bo-hero-metrics">
                                <div>
                                    <span class="bo-hero-metric__val bo-mono">1,420 MT</span>
                                    <span class="bo-hero-metric__lbl">Bonded liquidity</span>
                                </div>
                                <div>
                                    <span class="bo-hero-metric__val bo-mono">99.4%</span>
                                    <span class="bo-hero-metric__lbl">EUDR polygon check</span>
                                </div>
                                <div>
                                    <span class="bo-hero-metric__val bo-mono">48 hrs</span>
                                    <span class="bo-hero-metric__lbl">Escrow-to-release</span>
                                </div>
                            </div>
                        </div>

                        <!-- Exchange Desk Overview Card -->
                        <aside class="bo-terminal-card" aria-label="Bean Origin Exchange Overview">
                            <div class="bo-terminal-card__head">
                                <div class="bo-terminal-card__identity">
                                    <span class="bo-terminal-card__eyebrow">FEATURED LOT</span>
                                    <span class="bo-terminal-card__title bo-mono">LOT-UG-8821</span>
                                </div>
                                <span class="bo-terminal-status">SAMPLE</span>
                            </div>

                            <div class="bo-terminal-card__body">
                                <div class="bo-terminal-product">
                                    <h2 class="bo-terminal-product__title">Uganda Fine Robusta Screen 18</h2>
                                    <span class="bo-terminal-product__quantity">120 MT offered</span>
                                </div>
                                <div class="bo-terminal-row">
                                    <span class="bo-terminal-row__key">Origin</span>
                                    <span class="bo-terminal-row__val">Mukono · Central Region</span>
                                </div>
                                <div class="bo-terminal-row">
                                    <span class="bo-terminal-row__key">Quality</span>
                                    <span class="bo-terminal-row__val">CQI 84.5 · Moisture 11.2%</span>
                                </div>
                                <div class="bo-terminal-row">
                                    <span class="bo-terminal-row__key">Offer terms</span>
                                    <span class="bo-terminal-row__val bo-mono">$4.20 / kg · FOB Mombasa</span>
                                </div>
                            </div>

                            <div class="bo-terminal-card__foot">
                                <Link href="/exchange/lots/LOT-UG-8821" class="bo-terminal-link">
                                    <span>View lot details</span>
                                    <svg class="bo-ico" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </Link>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>

            <!-- 1B. FEATURED SPOT LOTS WITH CORRIDOR FILTER -->
            <section id="featured-lots" class="bo-featured-section" aria-labelledby="featured-lots-heading">
                <div class="bo-container">
                    <div class="bo-featured-head">
                        <div>
                            <span class="bo-section-kicker">SPOT &amp; FORWARD ALLOCATIONS</span>
                            <h2 id="featured-lots-heading" class="bo-board-title">Featured export lots</h2>
                            <p class="bo-featured-description">Compare sample listings by origin, quality, volume and delivery terms.</p>
                        </div>
                        <div class="bo-filter-pills" role="tablist" aria-label="Filter featured lots by corridor">
                            <button
                                v-for="corridor in corridors"
                                :key="corridor"
                                type="button"
                                role="tab"
                                :aria-selected="activeCorridorFilter === corridor"
                                class="bo-filter-pill"
                                :class="{ 'is-active': activeCorridorFilter === corridor }"
                                @click="activeCorridorFilter = corridor"
                            >
                                <svg v-if="corridor !== 'All Corridors'" class="bo-ico-xs" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                    <path d="M2.5 11.5L13.5 4.5M13.5 4.5H9.5M13.5 4.5V8.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>{{ corridor }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="bo-featured-grid">
                        <article v-for="lot in filteredFeaturedLots" :key="lot.id" class="bo-lot-card">
                            <div class="bo-lot-card__top">
                                <span class="bo-lot-code bo-mono">{{ lot.id }}</span>
                                <span class="bo-lot-cqi">CQI {{ lot.cqi }}</span>
                            </div>
                            <h3 class="bo-lot-card__title">{{ lot.title }}</h3>
                            <p class="bo-lot-card__meta">
                                <svg class="bo-ico-xs" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                    <path d="M8 2C5.5 2 3.5 4 3.5 6.5C3.5 9.9 8 14 8 14C8 14 12.5 9.9 12.5 6.5C12.5 4 10.5 2 8 2Z" stroke="currentColor" stroke-width="1.4"/>
                                    <circle cx="8" cy="6.5" r="1.6" stroke="currentColor" stroke-width="1.4"/>
                                </svg>
                                <span>{{ lot.origin }} · {{ lot.process }}</span>
                            </p>
                            <div class="bo-lot-card__stats">
                                <div>
                                    <span class="bo-drawer-key">Asking price</span>
                                    <span class="bo-lot-card__price bo-mono">${{ lot.priceKg.toFixed(2) }}/kg</span>
                                </div>
                                <div>
                                    <span class="bo-drawer-key">Offered volume</span>
                                    <span class="bo-lot-card__vol bo-mono">{{ lot.volumeMt }} MT</span>
                                </div>
                            </div>
                            <div class="bo-lot-card__foot">
                                <span class="bo-lot-corridor">
                                    <svg class="bo-ico-xs" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M2.5 8H13.5M9.5 4L13.5 8L9.5 12" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span>{{ lot.corridor }}</span>
                                </span>
                                <Link :href="lot.href" class="bo-text-cta">
                                    <span>View Lot</span>
                                    <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                        <path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </Link>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- 2. ORIGIN EXCHANGE FLOOR -->
            <section id="exchange-board" class="bo-exchange-section" aria-labelledby="board-heading">
                <div class="bo-container">
                    <div class="bo-board-header">
                        <div class="bo-board-header__copy">
                            <h2 id="board-heading" class="bo-board-title">
                                Coffee listings and buyer requests
                            </h2>
                            <p class="bo-board-subtitle">
                                Browse coffee listings and buyer requests. Open a row’s details to review origin, grade and delivery terms.
                            </p>
                        </div>
                    </div>

                    <div class="bo-floor-frame" role="region" aria-label="Origin Exchange Floor Lot Board">
                        <div class="bo-floor-head" aria-hidden="true">
                            <span>Lot and offer</span>
                            <span>Origin</span>
                            <span>Grade and quality</span>
                            <span>Cup profile</span>
                            <span>Origin records and terms</span>
                            <span class="bo-align-right">Actions</span>
                        </div>

                        <div class="bo-floor-body">
                            <div
                                v-for="row in exchangeRows"
                                :key="row.lotCode"
                                class="bo-floor-item"
                                :class="{ 'is-expanded': expandedLotCode === row.lotCode }"
                            >
                                <div class="bo-floor-row">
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
                                        <span class="bo-mobile-label">Origin</span>
                                        <div class="bo-cell-primary">{{ row.origin }}</div>
                                        <div class="bo-cell-secondary bo-mono">{{ row.altitude }}</div>
                                    </div>

                                    <div class="bo-floor-cell">
                                        <span class="bo-mobile-label">Grade and quality</span>
                                        <div class="bo-cell-primary">{{ row.grade }}</div>
                                        <div class="bo-cell-secondary">{{ row.quality }}</div>
                                    </div>

                                    <div class="bo-floor-cell bo-floor-cell--notes">
                                        <span class="bo-mobile-label">Cup Profile</span>
                                        <div class="bo-cell-notes">{{ row.notes }}</div>
                                    </div>

                                    <div class="bo-floor-cell">
                                        <span class="bo-mobile-label">Origin records and terms</span>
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
                                            :aria-label="`${expandedLotCode === row.lotCode ? 'Hide' : 'Show'} details for ${row.lotCode}`"
                                            @click="toggleExpandRow(row.lotCode)"
                                        >
                                            {{ expandedLotCode === row.lotCode ? 'Hide details' : 'View details' }}
                                        </button>
                                        <Link :href="marketplaceHref" class="bo-table-action">
                                            <span>{{ row.category === 'rfq' ? 'Quote RFQ' : 'Inspect Lot' }}</span>
                                            <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                                <path d="M4 12L12 4M12 4H6M12 4V10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </Link>
                                    </div>
                                </div>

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
                                            <span class="bo-drawer-key">Verification &amp; Lab Proof</span>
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
                                These are examples only. Sign in to see current listings.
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
                        <h2 class="bo-thesis__title">
                            Origin records that stay with the coffee.
                        </h2>
                    </div>
                    <div class="bo-thesis__copy">
                        <p class="bo-thesis__text">
                            Follow farm collections, processing batches and export lots alongside the buyer enquiries and trade details that move each coffee toward market.
                        </p>
                        <a href="#how-it-works" class="bo-thesis__link">
                            <span>See how it works</span>
                            <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                <path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </section>

            <!-- 4. HOW IT WORKS -->
            <section id="how-it-works" class="bo-section" aria-labelledby="journey-heading">
                <div class="bo-container">
                    <div class="bo-section-head">
                        <span class="bo-section-kicker">HOW IT WORKS</span>
                        <h2 id="journey-heading" class="bo-section-title">From farm records to coffee trade</h2>
                        <p class="bo-section-desc">Four steps show the key information carried from origin through to buyer.</p>
                    </div>

                    <div class="bo-hiw-grid">
                        <article v-for="card in coffeeJourneyCards" :key="card.number" class="bo-hiw-card">
                            <div class="bo-hiw-card__top">
                                <span class="bo-hiw-card__icon" aria-hidden="true">
                                    <svg v-if="card.icon === 'origin'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <path d="M10 2.8C6.9 2.8 4.4 5.3 4.4 8.4C4.4 12.5 10 17.2 10 17.2C10 17.2 15.6 12.5 15.6 8.4C15.6 5.3 13.1 2.8 10 2.8Z" stroke="currentColor" stroke-width="1.6"/>
                                        <circle cx="10" cy="8.4" r="2.1" stroke="currentColor" stroke-width="1.6"/>
                                    </svg>
                                    <svg v-else-if="card.icon === 'processing'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <path d="M4 5.5H16M6.5 10H13.5M8.5 14.5H11.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                        <rect x="2.8" y="3" width="14.4" height="14" rx="2.5" stroke="currentColor" stroke-width="1.5"/>
                                    </svg>
                                    <svg v-else-if="card.icon === 'lot'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <path d="M10 2.5L16.5 6.2V13.8L10 17.5L3.5 13.8V6.2L10 2.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                        <path d="M10 10V17.5M10 10L16.5 6.2M10 10L3.5 6.2" stroke="currentColor" stroke-width="1.4"/>
                                    </svg>
                                    <svg v-else class="bo-ico" viewBox="0 0 20 20" fill="none">
                                        <circle cx="10" cy="10" r="7.2" stroke="currentColor" stroke-width="1.6"/>
                                        <path d="M2.8 10H17.2M10 2.8C11.9 4.7 13 7.3 13 10C13 12.7 11.9 15.3 10 17.2C8.1 15.3 7 12.7 7 10C7 7.3 8.1 4.7 10 2.8Z" stroke="currentColor" stroke-width="1.4"/>
                                    </svg>
                                </span>
                                <span class="bo-hiw-card__number bo-mono">{{ card.number }}</span>
                            </div>

                            <h3 class="bo-hiw-card__title">{{ card.title }}</h3>
                            <p class="bo-hiw-card__summary">{{ card.summary }}</p>

                            <div class="bo-hiw-card__information">
                                <span class="bo-hiw-card__label">Includes</span>
                                <div class="bo-hiw-card__tags">
                                    <span v-for="item in card.information" :key="item" class="bo-hiw-card__tag">{{ item }}</span>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- 5. CORE PLATFORM SECTIONS -->
            <section class="bo-section bo-section--surface" aria-labelledby="features-heading">
                <div class="bo-container">
                    <div class="bo-section-head">
                        <span class="bo-section-kicker">THE PLATFORM</span>
                        <h2 id="features-heading" class="bo-section-title">
                            The tools behind a coffee trade
                        </h2>
                        <p class="bo-section-desc">
                            Explore coffee, keep origin and inventory records, and manage conversations with buyers and sellers.
                        </p>
                    </div>

                    <div class="bo-pillars-grid">
                        <article
                            v-for="pillar in platformPillars"
                            :id="pillar.id"
                            :key="pillar.title"
                            class="bo-pillar-card"
                        >
                            <span class="bo-pillar-icon" aria-hidden="true">
                                <svg v-if="pillar.icon === 'market'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                    <path d="M3 6.5H17M3 10.5H17M3 14.5H11" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                    <circle cx="15" cy="14.5" r="2.2" stroke="currentColor" stroke-width="1.6"/>
                                </svg>
                                <svg v-else-if="pillar.icon === 'origin'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                    <path d="M2.5 15.5L7.8 7.5L11.5 12.5L14.2 9L17.5 15.5H2.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                </svg>
                                <svg v-else-if="pillar.icon === 'desk'" class="bo-ico" viewBox="0 0 20 20" fill="none">
                                    <path d="M3.5 14.5L7.8 10.2L11 12.8L16.5 6.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M13 6.5H16.5V10" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <svg v-else class="bo-ico" viewBox="0 0 20 20" fill="none">
                                    <path d="M10 2.5L16 5.2V9.8C16 13.8 13.5 17.1 10 18.2C6.5 17.1 4 13.8 4 9.8V5.2L10 2.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                    <path d="M7.4 10.2L9.2 12L12.8 8.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>

                            <div class="bo-pillar-content">
                                <div class="bo-pillar-card__top">
                                    <span class="bo-pillar-code">{{ pillar.eyebrow }}</span>
                                </div>
                                <h3 class="bo-pillar-title">{{ pillar.title }}</h3>
                                <p class="bo-pillar-subtitle">{{ pillar.subtitle }}</p>

                                <ul class="bo-pillar-list">
                                    <li v-for="cap in pillar.capabilities" :key="cap">
                                        <svg class="bo-check-icon" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>{{ cap }}</span>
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
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- 6. GLOBAL MARKET SECTION -->
            <section id="origins" class="bo-section" aria-labelledby="global-heading">
                <div class="bo-container">
                    <div class="bo-global-grid">
                        <div class="bo-global-copy">
                            <span class="bo-section-kicker">UGANDAN COFFEE</span>
                            <h2 id="global-heading" class="bo-section-title">
                                Ugandan coffee, connected from origin to market.
                            </h2>
                            <p class="bo-section-desc">
                                Bean Origin brings origin information and commercial listings together, helping producers, cooperatives and exporters present Arabica and Robusta coffee to roasters, importers and other buyers.
                            </p>

                            <div class="bo-global-points">
                                <div class="bo-global-point">
                                    <span class="bo-global-point__icon" aria-hidden="true">
                                        <svg class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                            <path d="M8 1.8L13 4V7.8C13 11.1 10.9 13.9 8 14.8C5.1 13.9 3 11.1 3 7.8V4L8 1.8Z" stroke="currentColor" stroke-width="1.5"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <strong>For coffee sellers</strong>
                                        <p>Present available lots with origin, quality and delivery details.</p>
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
                                        <strong>For buyers</strong>
                                        <p>Browse coffee, review lot information and contact sellers.</p>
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

                        <div class="bo-map-shell">
                            <div class="bo-map-heading">
                                <div>
                                    <span class="bo-map-heading__eyebrow">TRADE ROUTES</span>
                                    <h3>From origin to destination</h3>
                                </div>
                                <p>Natural Earth map · Routes are illustrative and depend on agreed delivery terms.</p>
                            </div>
                            <div
                                class="bo-map-canvas"
                                role="img"
                                aria-label="Illustrative coffee trade routes from Uganda"
                            >
                                <svg viewBox="63 31 834 418" class="bo-map-svg" preserveAspectRatio="xMidYMid meet">
                                    <defs>
                                        <pattern id="bo-grid" width="32" height="32" patternUnits="userSpaceOnUse">
                                            <path d="M 32 0 L 0 0 0 32" fill="none" stroke="rgba(255, 255, 255, 0.05)" stroke-width="1" />
                                        </pattern>
                                        <radialGradient id="uganda-pulse" cx="50%" cy="50%" r="50%">
                                            <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.35" />
                                            <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0" />
                                        </radialGradient>
                                    </defs>

                                    <rect width="960" height="480" fill="url(#bo-grid)" />
                                    <image href="/maps/world-countries.svg" x="0" y="0" width="960" height="480" />
                                    <g class="bo-map-graticule" aria-hidden="true">
                                        <path d="M0 120H960M0 240H960M0 360H960" />
                                        <path d="M240 0V480M480 0V480M720 0V480" />
                                    </g>
                                    <path d="M0 240H960" class="bo-map-equator" />
                                    <text x="18" y="232" class="bo-map-coordinate">EQUATOR · 0°</text>

                                    <g class="bo-map-labels" aria-hidden="true">
                                        <text x="197" y="177">NORTH AMERICA</text>
                                        <text x="320" y="319">SOUTH AMERICA</text>
                                        <text x="515" y="116">EUROPE</text>
                                        <text x="510" y="284">AFRICA</text>
                                        <text x="744" y="163">ASIA</text>
                                        <text x="836" y="339">AUSTRALIA</text>
                                    </g>

                                    <g v-for="corridor in tradeCorridors" :key="corridor.id">
                                        <path
                                            :d="corridor.path"
                                            fill="none"
                                            :stroke="activeCorridorId === corridor.id ? '#FFFFFF' : 'rgba(248, 250, 252, 0.22)'"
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
                                                :fill="activeCorridorId === corridor.id ? '#ead8c5' : '#52655e'"
                                                stroke="#e8eeeb"
                                                stroke-width="1.4"
                                            />
                                            <text
                                                :x="corridor.dest.x"
                                                :y="corridor.dest.y - 12"
                                                text-anchor="middle"
                                                :fill="activeCorridorId === corridor.id ? '#f5e5d3' : 'rgba(248, 250, 252, 0.72)'"
                                                font-size="10.5"
                                                font-weight="600"
                                            >
                                                {{ corridor.dest.tag }}
                                            </text>
                                        </g>
                                    </g>

                                    <g class="bo-map-origin">
                                        <circle cx="565" cy="240" r="22" fill="url(#uganda-pulse)" />
                                        <circle cx="565" cy="240" r="6.5" />
                                        <text x="539" y="268" text-anchor="middle">UGANDA</text>
                                    </g>
                                    <g class="bo-map-port">
                                        <circle cx="588" cy="240" r="4" />
                                        <text x="603" y="258">MOMBASA</text>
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
                                        <span class="bo-status-dot" />
                                        <span class="bo-corridor-detail__label">Destination Ports &amp; Hubs:</span>
                                        <strong>{{ selectedCorridor.hubs }}</strong>
                                    </div>
                                    <p class="bo-corridor-detail__desc">{{ selectedCorridor.focus }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 7. REGISTRATION EXPERIENCE (6 ROLE PATHWAYS) -->
            <section id="onboarding" class="bo-section bo-section--surface" aria-labelledby="onboarding-heading">
                <div class="bo-container">
                    <div class="bo-section-head">
                        <span class="bo-section-kicker">GET STARTED</span>
                        <h2 id="onboarding-heading" class="bo-section-title">
                            Choose the account that fits your coffee business
                        </h2>
                        <p class="bo-section-desc">
                            Set up an account to manage coffee, keep records or connect with buyers and sellers.
                        </p>
                    </div>

                    <div class="bo-roles-grid">
                        <article v-for="roleItem in onboardingRoles" :key="roleItem.role" class="bo-role-card">
                            <div class="bo-role-card__top">
                                <span class="bo-role-badge">{{ roleItem.badge }}</span>
                                <span class="bo-role-icon" aria-hidden="true">
                                    <svg v-if="roleItem.role === 'producer'" class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                        <path d="M8 14V7M8 7C8 4.8 9.8 3 12 3C12 5.2 10.2 7 8 7ZM8 8.5C8 6.6 6.4 5 4.5 5C4.5 6.9 6.1 8.5 8 8.5Z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <svg v-else-if="roleItem.role === 'cooperative'" class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                        <circle cx="5.5" cy="5.5" r="2.2" stroke="currentColor" stroke-width="1.4"/>
                                        <circle cx="10.8" cy="6" r="1.8" stroke="currentColor" stroke-width="1.4"/>
                                        <path d="M2.2 13C2.2 11 3.7 9.5 5.5 9.5C7.3 9.5 8.8 11 8.8 13M9.5 13C9.5 11.4 10.6 10.2 12 10.2C13.2 10.2 14.1 11.2 14.1 12.6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                                    </svg>
                                    <svg v-else-if="roleItem.role === 'exporter'" class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                        <path d="M8 2L13.5 5V11L8 14L2.5 11V5L8 2Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/>
                                        <path d="M8 8V14M8 8L13.5 5M8 8L2.5 5" stroke="currentColor" stroke-width="1.3"/>
                                    </svg>
                                    <svg v-else-if="roleItem.role === 'importer'" class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
                                        <circle cx="8" cy="8" r="5.8" stroke="currentColor" stroke-width="1.4"/>
                                        <path d="M2.2 8H13.8M8 2.2C9.5 3.7 10.4 5.8 10.4 8C10.4 10.2 9.5 12.3 8 13.8C6.5 12.3 5.6 10.2 5.6 8C5.6 5.8 6.5 3.7 8 2.2Z" stroke="currentColor" stroke-width="1.3"/>
                                    </svg>
                                    <svg v-else-if="roleItem.role === 'roaster'" class="bo-ico-sm" viewBox="0 0 16 16" fill="none">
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
                            <h3 class="bo-role-title">{{ roleItem.title }}</h3>
                            <p class="bo-role-desc">{{ roleItem.description }}</p>
                            <div class="bo-role-card__foot">
                                <Link :href="onboardingHref(roleItem.role)" class="bo-role-cta">
                                    <span>{{ roleItem.action }}</span>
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
                                <span class="bo-brand__by">Coffee trade and origin records</span>
                            </span>
                        </div>
                        <p class="bo-footer__mission">
                            Bean Origin brings coffee listings, origin records and trade activity together.
                        </p>
                    </div>

                    <div class="bo-footer__cols">
                        <div class="bo-footer-col">
                            <h3 class="bo-footer-col__title">Platform</h3>
                            <ul>
                                <li><Link :href="safeRoute('about.index', {}, '/about')">About Bean Origin</Link></li>
                                <li><Link :href="marketplaceHref">Coffee Marketplace</Link></li>
                                <li><Link :href="safeRoute('market-intelligence.index', {}, '/market-intelligence')">Market Intelligence</Link></li>
                                <li><Link :href="safeRoute('how-it-works.index', {}, '/how-it-works')">Traceability</Link></li>
                            </ul>
                        </div>

                        <div class="bo-footer-col">
                            <h3 class="bo-footer-col__title">Help &amp; policies</h3>
                            <ul>
                                <li><Link :href="safeRoute('contact.index', {}, '/contact')">Contact</Link></li>
                                <li><a href="/privacy-policy">Privacy Policy</a></li>
                                <li><a href="/terms-of-service">Terms of Service</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="bo-footer__bottom">
                    <p class="bo-footer__attribution">
                        Bean Origin is a coffee trading platform by <strong>Coffee Pulse</strong>.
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
/* Disciplined modern editorial palette: crisp white, slate hairlines, deep forest primary, restrained emerald/amber signals */
.bo-page {
    --ink: #0f172a;
    --ink-muted: #475569;
    --ink-subtle: #64748b;
    --surface: #ffffff;
    --surface-subtle: #f8fafc;
    --border: #e2e8f0;
    --border-strong: #cbd5e1;
    --brand: #112a21;
    --brand-hover: #1b3f32;
    --accent: #14532d;
    --accent-soft: #ecfdf5;
    --signal-pos: #15803d;
    --signal-neg: #b45309;
    --radius-card: 12px;
    --radius-control: 8px;
    --shadow-card: 0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 24px -12px rgba(15, 23, 42, 0.08);
    --shadow-card-hover: 0 12px 28px -12px rgba(15, 23, 42, 0.14);

    min-height: 100vh;
    background: var(--surface);
    color: var(--ink);
    font-family: var(--font-sans, 'Inter', system-ui, -apple-system, sans-serif);
    line-height: 1.5;
    -webkit-font-smoothing: antialiased;
    overflow-x: hidden;
}

.bo-page *,
.bo-page *::before,
.bo-page *::after {
    box-sizing: border-box;
}

.bo-ico { width: 16px; height: 16px; flex-shrink: 0; }
.bo-ico-sm { width: 14px; height: 14px; flex-shrink: 0; }
.bo-ico-xs { width: 13px; height: 13px; flex-shrink: 0; }
.bo-ico-micro { width: 10px; height: 10px; display: inline-block; vertical-align: -1px; margin-right: 1px; }
.bo-ico-lg { width: 20px; height: 20px; }

.bo-mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-variant-numeric: tabular-nums;
}

.bo-container {
    width: 100%;
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 20px;
}

@media (min-width: 768px) {
    .bo-container { padding: 0 28px; }
}

/* Live Ticker Bar */
.bo-ticker-bar {
    background: #0b1310;
    color: #e2e8f0;
    font-size: 11px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.bo-ticker-bar__inner {
    padding-top: 7px;
    padding-bottom: 7px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    overflow-x: auto;
}

.bo-ticker-bar__items {
    display: flex;
    align-items: center;
    gap: 18px;
    white-space: nowrap;
}

.bo-ticker-live {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 700;
    letter-spacing: 0.08em;
    color: #86efac;
}

.bo-ticker-dot {
    width: 6px;
    height: 6px;
    border-radius: 999px;
    background: #22c55e;
}

.bo-ticker-item { display: inline-flex; align-items: center; gap: 6px; }
.bo-ticker-sym { color: #94a3b8; }
.bo-ticker-val { color: #ffffff; font-weight: 600; }
.bo-ticker-item .is-pos { color: #86efac; display: inline-flex; align-items: center; }
.bo-ticker-item .is-neg { color: #fcd34d; display: inline-flex; align-items: center; }

.bo-ticker-corridors {
    display: none;
    align-items: center;
    gap: 6px;
    color: #94a3b8;
    white-space: nowrap;
}

@media (min-width: 1024px) {
    .bo-ticker-corridors { display: inline-flex; }
}

/* Navigation */
.bo-nav {
    position: sticky;
    top: 0;
    z-index: 40;
    background: rgba(255, 255, 255, 0.9);
    border-bottom: 1px solid var(--border);
    backdrop-filter: blur(12px);
}

.bo-nav__inner {
    height: 64px;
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
    background: var(--brand);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.bo-brand__bean {
    width: 12px;
    height: 17px;
    border-radius: 50%;
    border: 2px solid #f8fafc;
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
    background: #f8fafc;
    transform: translateX(-50%);
}

.bo-brand__text { display: flex; flex-direction: column; line-height: 1.15; }
.bo-brand__name { font-size: 16px; font-weight: 800; letter-spacing: -0.02em; color: var(--ink); }
.bo-brand__by { font-size: 11px; font-weight: 500; color: var(--ink-subtle); }

.bo-nav__links { display: none; align-items: center; gap: 24px; }
@media (min-width: 1024px) { .bo-nav__links { display: flex; } }

.bo-nav__link {
    font-size: 13px;
    font-weight: 600;
    color: var(--ink-muted);
    text-decoration: none;
    transition: color 0.15s ease;
}
.bo-nav__link:hover { color: var(--ink); }

.bo-nav__actions { display: flex; align-items: center; gap: 14px; }
.bo-nav__signin { display: none; font-size: 13px; font-weight: 600; color: var(--ink); text-decoration: none; }
@media (min-width: 640px) { .bo-nav__signin { display: inline-block; } }

.bo-mobile-toggle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: var(--radius-control);
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--ink);
    cursor: pointer;
}
@media (min-width: 1024px) { .bo-mobile-toggle { display: none; } }

.bo-mobile-menu {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 14px 20px 20px;
    background: var(--surface);
    border-top: 1px solid var(--border);
}
.bo-mobile-menu__link { padding: 10px 6px; font-size: 14px; font-weight: 600; color: var(--ink); text-decoration: none; }
.bo-mobile-menu__ctas { display: flex; gap: 10px; margin-top: 12px; }

/* Buttons */
.bo-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: var(--radius-control);
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: background-color 0.18s ease, border-color 0.18s ease, transform 0.18s ease;
    border: 1px solid transparent;
    white-space: nowrap;
}
.bo-btn--sm { padding: 8px 14px; font-size: 12.5px; }
.bo-btn--lg { padding: 12px 20px; font-size: 13.5px; }
.bo-btn--primary { background: var(--brand); color: #ffffff; padding: 10px 18px; }
.bo-btn--primary:hover { background: var(--brand-hover); }
.bo-btn--accent { background: #ffffff; color: var(--brand); }
.bo-btn--accent:hover { background: #f1f5f9; }
.bo-btn--glass {
    background: rgba(255, 255, 255, 0.08);
    border-color: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}
.bo-btn--glass:hover { background: rgba(255, 255, 255, 0.16); }
.bo-btn--outline { background: var(--surface); border-color: var(--border); color: var(--ink); padding: 10px 16px; }

/* Hero */
.bo-hero { position: relative; background: #0b1310; color: #ffffff; overflow: hidden; }
.bo-hero__media { position: absolute; inset: 0; }
.bo-hero__img { width: 100%; height: 100%; object-fit: cover; opacity: 0.26; }
.bo-hero__overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(105deg, rgba(11, 19, 16, 0.96) 0%, rgba(11, 19, 16, 0.88) 58%, rgba(11, 19, 16, 0.76) 100%);
}
.bo-hero__content { position: relative; z-index: 2; padding-top: 56px; padding-bottom: 64px; }
@media (min-width: 1024px) { .bo-hero__content { padding-top: 72px; padding-bottom: 76px; } }

.bo-hero__grid { display: grid; grid-template-columns: 1fr; gap: 36px; align-items: center; }
@media (min-width: 1024px) { .bo-hero__grid { grid-template-columns: 1.22fr 0.95fr; } }

.bo-eyebrow-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    background: rgba(255, 255, 255, 0.06);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    color: #e2e8f0;
    margin-bottom: 16px;
}

.bo-hero__title { margin: 0 0 14px; font-size: clamp(32px, 4.3vw, 50px); font-weight: 800; line-height: 1.08; letter-spacing: -0.03em; color: #ffffff; }
.bo-hero__subtitle { margin: 0 0 24px; max-width: 580px; font-size: 16px; line-height: 1.62; color: #cbd5e1; }
.bo-hero__ctas { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 26px; }

.bo-hero-journey { display: flex; flex-direction: column; gap: 6px; }
.bo-hero-journey__label { font-size: 10.5px; font-weight: 700; letter-spacing: 0.09em; color: #94a3b8; }
.bo-hero-journey__steps { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #e2e8f0; }
.bo-sep { color: #64748b; }
.bo-highlight { color: #86efac; }

.bo-hero-metrics {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.14);
    max-width: 520px;
}
.bo-hero-metric__val { display: block; font-size: 20px; font-weight: 800; color: #ffffff; }
.bo-hero-metric__lbl { display: block; font-size: 11.5px; color: #94a3b8; }

/* Hero Contract Card */
.bo-terminal-card {
    background: var(--surface);
    color: var(--ink);
    border: 1px solid var(--border);
    border-radius: var(--radius-card);
    box-shadow: 0 20px 40px -20px rgba(0, 0, 0, 0.45);
    overflow: hidden;
}
.bo-terminal-card__head {
    padding: 14px 20px;
    background: var(--surface-subtle);
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.bo-terminal-card__title { font-size: 13.5px; font-weight: 700; color: var(--ink); }
.bo-terminal-status {
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.05em;
    padding: 3px 8px;
    border-radius: 6px;
    background: var(--accent-soft);
    color: var(--accent);
}
.bo-terminal-card__body { padding: 20px; display: flex; flex-direction: column; gap: 13px; }
.bo-terminal-row { display: flex; flex-direction: column; gap: 2px; }
.bo-terminal-row__key { font-size: 11px; font-weight: 600; color: var(--ink-subtle); }
.bo-terminal-row__val { font-size: 13px; font-weight: 600; color: var(--ink); }
.bo-terminal-card__foot {
    padding: 13px 20px;
    background: var(--surface-subtle);
    border-top: 1px solid var(--border);
}
.bo-terminal-link { display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: var(--brand); text-decoration: none; }
.bo-terminal-link:hover { text-decoration: underline; }

/* Featured Spot Lots */
.bo-featured-section {
    padding: 52px 0 18px;
    background: var(--surface);
}
.bo-featured-head {
    display: flex;
    flex-direction: column;
    gap: 14px;
    margin-bottom: 22px;
}
@media (min-width: 768px) {
    .bo-featured-head { flex-direction: row; align-items: flex-end; justify-content: space-between; }
}
.bo-filter-pills { display: flex; flex-wrap: wrap; gap: 8px; }
.bo-filter-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 13px;
    border-radius: var(--radius-control);
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--ink-muted);
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
}
.bo-filter-pill:hover { border-color: var(--border-strong); color: var(--ink); }
.bo-filter-pill.is-active { background: var(--brand); color: #ffffff; border-color: var(--brand); }

.bo-featured-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 18px;
}
@media (min-width: 768px) {
    .bo-featured-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
.bo-lot-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-card);
    box-shadow: var(--shadow-card);
    padding: 22px;
    display: flex;
    flex-direction: column;
    gap: 11px;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
}
.bo-lot-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-card-hover);
    border-color: var(--border-strong);
}
.bo-lot-card__top { display: flex; align-items: center; justify-content: space-between; }
.bo-lot-cqi { font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 6px; background: var(--accent-soft); color: var(--accent); }
.bo-lot-card__title { margin: 0; font-size: 16px; font-weight: 700; color: var(--ink); }
.bo-lot-card__meta {
    margin: 0;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12.5px;
    color: var(--ink-muted);
}
.bo-lot-card__stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    padding-top: 12px;
    border-top: 1px solid var(--border);
}
.bo-lot-card__price { font-size: 15.5px; font-weight: 800; color: var(--accent); }
.bo-lot-card__vol { font-size: 12.5px; font-weight: 700; color: var(--ink); }
.bo-lot-card__foot {
    margin-top: auto;
    padding-top: 12px;
    border-top: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.bo-lot-eudr {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 11.5px;
    font-weight: 700;
    color: var(--accent);
}

/* Exchange Floor */
.bo-exchange-section { background: var(--surface); padding: 52px 0; }
.bo-board-header { margin-bottom: 22px; }
.bo-board-header__copy { max-width: 680px; }
.bo-board-kicker-row { display: flex; align-items: center; gap: 10px; margin-bottom: 6px; }
.bo-board-kicker-row .bo-section-kicker { margin-bottom: 0; }
.bo-board-pill {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.07em;
    padding: 3px 8px;
    border-radius: 6px;
    background: var(--surface-subtle);
    border: 1px solid var(--border);
    color: var(--ink);
}
.bo-board-title { margin: 0 0 6px; font-size: clamp(22px, 2.5vw, 29px); font-weight: 800; letter-spacing: -0.025em; color: var(--ink); line-height: 1.22; }
.bo-board-subtitle { margin: 0; font-size: 14px; line-height: 1.6; color: var(--ink-muted); }

.bo-floor-frame {
    border: 1px solid var(--border);
    border-radius: var(--radius-card);
    box-shadow: var(--shadow-card);
    overflow: hidden;
    background: var(--surface);
}
.bo-floor-head { display: none; }
@media (min-width: 1024px) {
    .bo-floor-head {
        display: grid;
        grid-template-columns: 1.05fr 1.2fr 1.2fr 1.5fr 1.25fr 158px;
        gap: 14px;
        align-items: center;
        padding: 13px 18px;
        background: #0b1310;
        color: #e2e8f0;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
}
.bo-align-right { text-align: right; }

.bo-floor-item {
    background: var(--surface);
    border-top: 1px solid var(--border);
    transition: background-color 0.15s ease;
}
.bo-floor-item:first-child { border-top: 0; }
.bo-floor-item:hover, .bo-floor-item.is-expanded { background: var(--surface-subtle); }

.bo-floor-row { display: grid; grid-template-columns: 1fr; gap: 12px; padding: 16px 18px; cursor: pointer; }
@media (min-width: 640px) and (max-width: 1023px) { .bo-floor-row { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; } }
@media (min-width: 1024px) { .bo-floor-row { grid-template-columns: 1.05fr 1.2fr 1.2fr 1.5fr 1.25fr 158px; gap: 14px; align-items: center; padding: 15px 18px; } }

.bo-floor-cell { min-width: 0; }
.bo-floor-cell--lot { display: flex; flex-direction: row; align-items: center; justify-content: space-between; gap: 8px; }
@media (min-width: 640px) { .bo-floor-cell--lot { flex-direction: column; align-items: flex-start; justify-content: center; gap: 5px; } }

.bo-mobile-label { display: block; font-size: 10px; font-weight: 700; letter-spacing: 0.07em; text-transform: uppercase; color: var(--ink-subtle); margin-bottom: 3px; }
@media (min-width: 1024px) { .bo-mobile-label { display: none; } }

.bo-lot-code { font-size: 13px; font-weight: 700; color: var(--ink); }
.bo-lot-badge { font-size: 10px; font-weight: 700; letter-spacing: 0.04em; padding: 2px 7px; border-radius: 5px; }
.bo-lot-badge.is-offer { background: var(--accent-soft); color: var(--accent); }
.bo-lot-badge.is-rfq { background: #fef3c7; color: #92400e; }

.bo-cell-primary { font-size: 13px; font-weight: 600; color: var(--ink); line-height: 1.35; }
.bo-provenance-inline { display: inline-flex; align-items: center; gap: 5px; color: var(--accent); }
.bo-cell-secondary { margin-top: 2px; font-size: 11.5px; color: var(--ink-subtle); line-height: 1.35; }
.bo-cell-notes { font-size: 12.5px; line-height: 1.45; color: var(--ink-muted); }

.bo-floor-cell--action { display: flex; align-items: center; justify-content: flex-start; gap: 6px; }
@media (min-width: 1024px) { .bo-floor-cell--action { justify-content: flex-end; } }

.bo-spec-toggle {
    padding: 6px 9px;
    border-radius: var(--radius-control);
    border: 1px solid var(--border);
    background: var(--surface);
    font-size: 11.5px;
    font-weight: 600;
    color: var(--ink-muted);
    cursor: pointer;
    white-space: nowrap;
}
.bo-spec-toggle:hover { border-color: var(--border-strong); color: var(--ink); }

.bo-table-action {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 6px 10px;
    border-radius: var(--radius-control);
    background: var(--brand);
    font-size: 11.5px;
    font-weight: 700;
    color: #ffffff;
    text-decoration: none;
    white-space: nowrap;
}
.bo-table-action:hover { background: var(--brand-hover); }

.bo-floor-drawer {
    padding: 16px 18px 18px;
    background: var(--surface-subtle);
    border-top: 1px dashed var(--border);
    display: flex;
    flex-direction: column;
    gap: 12px;
}
@media (min-width: 900px) { .bo-floor-drawer { flex-direction: row; align-items: center; justify-content: space-between; } }

.bo-drawer-grid { display: grid; grid-template-columns: 1fr; gap: 10px; flex: 1; }
@media (min-width: 640px) { .bo-drawer-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; } }

.bo-drawer-item { display: flex; flex-direction: column; gap: 2px; }
.bo-drawer-key { font-size: 10.5px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: var(--ink-subtle); }
.bo-drawer-val { font-size: 12.5px; font-weight: 600; color: var(--ink); }
.bo-drawer-cta { display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: var(--brand); text-decoration: none; white-space: nowrap; }
.bo-drawer-cta:hover { text-decoration: underline; }

.bo-table-footer {
    padding: 13px 18px;
    background: var(--surface-subtle);
    border-top: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    gap: 8px;
    font-size: 12.5px;
}
@media (min-width: 768px) { .bo-table-footer { flex-direction: row; align-items: center; justify-content: space-between; } }
.bo-table-note { color: var(--ink-subtle); }
.bo-table-footer-link { font-weight: 700; color: var(--ink); text-decoration: none; }
.bo-table-footer-link:hover { text-decoration: underline; }

/* Thesis */
.bo-thesis {
    background: var(--surface-subtle);
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
    padding: 52px 0;
}
.bo-thesis__inner { display: grid; grid-template-columns: 1fr; gap: 18px; align-items: center; }
@media (min-width: 900px) { .bo-thesis__inner { grid-template-columns: 1.1fr 1fr; gap: 44px; } }
.bo-thesis__title { margin: 6px 0 0; font-size: 22px; font-weight: 700; line-height: 1.3; letter-spacing: -0.02em; color: var(--ink); }
.bo-thesis__text { margin: 0; font-size: 14px; line-height: 1.68; color: var(--ink-muted); }

/* Sections */
.bo-section { padding: 60px 0; background: var(--surface); }
@media (min-width: 1024px) { .bo-section { padding: 68px 0; } }
.bo-section--surface {
    background: var(--surface-subtle);
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
}

.bo-section-head { max-width: 660px; margin-bottom: 28px; }
.bo-section-kicker { display: inline-block; font-size: 11px; font-weight: 700; letter-spacing: 0.09em; text-transform: uppercase; color: var(--accent); margin-bottom: 8px; }
.bo-section-title { margin: 0 0 12px; font-size: clamp(24px, 3vw, 34px); font-weight: 800; line-height: 1.2; letter-spacing: -0.025em; color: var(--ink); }
.bo-section-desc { margin: 0; font-size: 14.5px; line-height: 1.6; color: var(--ink-muted); }

/* Pillars */
.bo-pillars-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
@media (min-width: 900px) { .bo-pillars-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.bo-pillar-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-card);
    box-shadow: var(--shadow-card);
    padding: 26px 28px;
    display: flex;
    flex-direction: column;
    transition: transform 0.18s ease, box-shadow 0.18s ease;
}
.bo-pillar-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-card-hover); }
.bo-pillar-card__top { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
.bo-pillar-code { font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: var(--accent); }
.bo-pillar-icon { width: 34px; height: 34px; border-radius: 9px; background: var(--surface-subtle); border: 1px solid var(--border); color: var(--ink); display: inline-flex; align-items: center; justify-content: center; }
.bo-pillar-title { margin: 0 0 5px; font-size: 20px; font-weight: 700; color: var(--ink); }
.bo-pillar-subtitle { margin: 0 0 10px; font-size: 13px; font-weight: 600; color: var(--ink-muted); }
.bo-pillar-desc { margin: 0 0 16px; font-size: 13.5px; line-height: 1.62; color: var(--ink-muted); }
.bo-pillar-list { list-style: none; padding: 4px 0 0; margin: 0 0 20px; display: flex; flex-direction: column; gap: 9px; flex: 1; }
.bo-pillar-list li { display: flex; align-items: flex-start; gap: 9px; font-size: 13px; line-height: 1.48; color: var(--ink); }
.bo-check-icon { width: 15px; height: 15px; color: var(--accent); margin-top: 2px; flex-shrink: 0; }
.bo-text-cta { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: var(--brand); text-decoration: none; }
.bo-text-cta:hover { text-decoration: underline; }

/* Global Map */
.bo-global-grid { display: grid; grid-template-columns: 1fr; gap: 32px; align-items: center; }
@media (min-width: 1024px) { .bo-global-grid { grid-template-columns: 0.92fr 1.18fr; gap: 40px; } }
.bo-global-note { margin: 8px 0 0; color: var(--ink-subtle); font-size: 12px; }
.bo-global-points { margin: 20px 0 24px; display: flex; flex-direction: column; gap: 14px; }
.bo-global-point { display: flex; align-items: flex-start; gap: 12px; }
.bo-global-point__icon { width: 28px; height: 28px; border-radius: 7px; background: var(--surface-subtle); border: 1px solid var(--border); color: var(--ink); display: inline-flex; align-items: center; justify-content: center; margin-top: 2px; flex-shrink: 0; }
.bo-global-point strong { display: block; font-size: 14px; color: var(--ink); margin-bottom: 2px; }
.bo-global-point p { margin: 0; font-size: 13.5px; line-height: 1.58; color: var(--ink-muted); }

.bo-map-shell { background: #0f172a; border: 1px solid var(--border); border-radius: var(--radius-card); overflow: hidden; }
.bo-map-canvas { width: 100%; padding: 12px 12px 0; }
.bo-map-svg { width: 100%; height: auto; display: block; }
.bo-corridor-path { transition: stroke 0.25s ease, stroke-width 0.25s ease; }
.bo-dest-node { cursor: pointer; outline: none; }
.bo-map-footer { background: rgba(2, 6, 23, 0.72); padding: 16px 20px; display: flex; flex-direction: column; gap: 12px; }
.bo-corridor-tabs { display: flex; flex-wrap: wrap; gap: 8px; }
.bo-corridor-tab { padding: 6px 13px; border-radius: 999px; border: 1px solid rgba(255, 255, 255, 0.14); background: transparent; color: #cbd5e1; font-size: 12px; font-weight: 600; cursor: pointer; }
.bo-corridor-tab.is-active { background: #ffffff; color: #0f172a; border-color: #ffffff; }
.bo-corridor-detail__hubs { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; font-size: 13px; color: #f8fafc; }
.bo-corridor-detail__label { color: #94a3b8; }
.bo-status-dot { width: 7px; height: 7px; border-radius: 999px; background: #22c55e; }
.bo-corridor-detail__desc { margin: 4px 0 0; font-size: 13px; line-height: 1.55; color: #94a3b8; }

/* Roles */
.bo-roles-grid { display: grid; grid-template-columns: 1fr; gap: 16px; }
@media (min-width: 640px) { .bo-roles-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (min-width: 1024px) { .bo-roles-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.bo-role-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-card);
    padding: 24px;
    display: flex;
    flex-direction: column;
    transition: border-color 0.15s ease, transform 0.15s ease;
}
.bo-role-card:hover { border-color: var(--border-strong); transform: translateY(-2px); }
.bo-role-card__top { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
.bo-role-badge { font-size: 11px; font-weight: 700; padding: 4px 9px; border-radius: 6px; background: var(--surface-subtle); border: 1px solid var(--border); color: var(--ink-muted); }
.bo-role-icon { width: 28px; height: 28px; border-radius: 7px; background: var(--surface-subtle); border: 1px solid var(--border); color: var(--ink); display: inline-flex; align-items: center; justify-content: center; }
.bo-role-title { margin: 0 0 8px; font-size: 18.5px; font-weight: 700; color: var(--ink); }
.bo-role-desc { margin: 0 0 18px; font-size: 13.5px; line-height: 1.58; color: var(--ink-muted); flex: 1; }
.bo-role-cta { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: var(--brand); text-decoration: none; }
.bo-role-cta:hover { text-decoration: underline; }

/* Footer */
.bo-footer { background: #0b1310; color: #cbd5e1; padding: 52px 0 34px; border-top: 1px solid var(--border); }
.bo-footer__top { display: grid; grid-template-columns: 1fr; gap: 32px; padding-bottom: 32px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
@media (min-width: 900px) { .bo-footer__top { grid-template-columns: 1.2fr 1fr; } }
.bo-footer .bo-brand__name { color: #ffffff; }
.bo-footer .bo-brand__by { color: #94a3b8; }
.bo-footer__mission { margin: 12px 0 0; max-width: 440px; font-size: 13.5px; line-height: 1.62; color: #94a3b8; }
.bo-footer__cols { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
.bo-footer-col__title { margin: 0 0 12px; font-size: 11.5px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #ffffff; }
.bo-footer-col ul { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 9px; }
.bo-footer-col a { font-size: 13.5px; color: #cbd5e1; text-decoration: none; }
.bo-footer-col a:hover { color: #ffffff; text-decoration: underline; }
.bo-footer__bottom { padding-top: 18px; display: flex; flex-direction: column; gap: 8px; font-size: 12.5px; }
@media (min-width: 768px) { .bo-footer__bottom { flex-direction: row; align-items: center; justify-content: space-between; } }
.bo-footer__attribution { margin: 0; color: #e2e8f0; }
.bo-footer__attribution strong { color: #ffffff; }
.bo-footer__copy { margin: 0; color: #64748b; }

.bo-btn:focus-visible,
.bo-nav__link:focus-visible,
.bo-mobile-menu__link:focus-visible,
.bo-text-cta:focus-visible,
.bo-role-cta:focus-visible,
.bo-table-action:focus-visible,
.bo-spec-toggle:focus-visible,
.bo-filter-pill:focus-visible {
    outline: 2px solid var(--brand);
    outline-offset: 3px;
}

@media (max-width: 639px) {
    .bo-nav__inner { height: 60px; }
    .bo-hero__content { padding-top: 40px; padding-bottom: 42px; }
    .bo-hero__title { font-size: clamp(29px, 8vw, 38px); }
    .bo-section { padding: 44px 0; }
}

/* Bean Origin system styling: neutral surfaces, compact bordered panels,
   charcoal actions and restrained coffee accents. */
.bo-page {
    --ink: var(--text-main, #121516);
    --ink-muted: var(--text-muted, #4b5457);
    --ink-subtle: #6f7677;
    --surface: #fff;
    --surface-subtle: var(--surface-container-low, #f2f4f6);
    --border: var(--card-border, #e5e7eb);
    --border-strong: #cbd0d4;
    --brand: var(--brand-primary, #000);
    --brand-hover: var(--brand-primary-container, #262626);
    --accent: var(--brand-secondary, #79573f);
    --accent-soft: #f4eee8;
    --signal-pos: #39764d;
    --signal-neg: #9b592e;
    --radius-card: 6px;
    --radius-control: 6px;
    --shadow-card: none;
    --shadow-card-hover: none;
    background: var(--el-bg-color-page, #f7f9fb);
    color: var(--text-main, #121516);
    font-family: var(--font-sans, Inter, system-ui, sans-serif);
}

.bo-container {
    max-width: 1320px;
}

.bo-ticker-bar {
    background: var(--brand-primary-container, #262626);
    border-bottom-color: rgba(255, 255, 255, 0.1);
}

.bo-ticker-live {
    color: #f1f2f3;
}

.bo-ticker-dot {
    background: var(--brand-secondary, #79573f);
}

.bo-nav {
    background: rgba(255, 255, 255, 0.96);
    border-bottom-color: var(--card-border, #e5e7eb);
    backdrop-filter: blur(8px);
}

.bo-brand__mark {
    background: var(--brand-primary, #000);
    border-radius: 6px;
}

.bo-nav__link:hover,
.bo-nav__link.is-active,
.bo-nav__signin:hover {
    color: var(--brand-secondary, #79573f);
}

.bo-btn,
.bo-mobile-toggle,
.bo-filter-pill,
.bo-spec-toggle,
.bo-table-action,
.bo-corridor-tab {
    border-radius: var(--radius-control, 6px);
}

.bo-btn--primary {
    background: var(--brand-primary, #000);
    color: #fff;
}

.bo-btn--primary:hover {
    background: var(--brand-primary-container, #262626);
}

.bo-btn--accent {
    color: var(--brand-primary, #000);
}

.bo-hero {
    background: var(--brand-primary-container, #262626);
}

.bo-hero__overlay {
    background: linear-gradient(105deg, rgba(18, 21, 22, 0.97) 0%, rgba(18, 21, 22, 0.9) 58%, rgba(18, 21, 22, 0.78) 100%);
}

.bo-highlight {
    color: #fff;
}

.bo-terminal-card,
.bo-lot-card,
.bo-floor-frame,
.bo-hiw-card,
.bo-pillar-card,
.bo-role-card {
    border-color: var(--card-border, #e5e7eb);
    border-radius: var(--radius-card, 6px);
    box-shadow: none;
}

.bo-terminal-card__head,
.bo-terminal-card__foot,
.bo-table-footer {
    background: var(--surface-container-low, #f2f4f6);
}

.bo-terminal-card__head {
    padding: 12px 16px;
}

.bo-terminal-card__identity {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.bo-terminal-card__eyebrow {
    color: var(--text-muted, #6f7677);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.07em;
}

.bo-terminal-card__title {
    color: var(--text-main, #121516);
    font-size: 13px;
}

.bo-terminal-status {
    border: 1px solid var(--card-border, #e5e7eb);
    border-radius: 4px;
    font-size: 10px;
}

.bo-terminal-card__body {
    padding: 16px;
    gap: 10px;
}

.bo-terminal-product {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--card-border, #e5e7eb);
}

.bo-terminal-product__title {
    margin: 0;
    color: var(--text-main, #121516);
    font-size: 16px;
    font-weight: 650;
    line-height: 1.35;
}

.bo-terminal-product__quantity {
    flex-shrink: 0;
    color: var(--text-main, #121516);
    font-family: var(--font-mono, ui-monospace, monospace);
    font-size: 12px;
    font-weight: 650;
    white-space: nowrap;
}

.bo-terminal-row {
    display: grid;
    grid-template-columns: 76px minmax(0, 1fr);
    align-items: start;
    gap: 10px;
}

.bo-terminal-row__key {
    font-size: 11px;
}

.bo-terminal-row__val {
    font-size: 12px;
    line-height: 1.45;
}

.bo-terminal-card__foot {
    padding: 11px 16px;
}

.bo-featured-section {
    background: var(--el-bg-color-page, #f7f9fb);
}

.bo-featured-section {
    padding-top: 40px;
    padding-bottom: 40px;
}

.bo-featured-grid {
    gap: 12px;
}

.bo-featured-description {
    margin: 5px 0 0;
    color: var(--text-muted, #6f7677);
    font-size: 13px;
    line-height: 1.5;
}

.bo-lot-card {
    padding: 16px;
    gap: 9px;
    min-width: 0;
    height: 100%;
    transition: border-color 0.16s ease, background-color 0.16s ease;
}

.bo-lot-card:hover,
.bo-pillar-card:hover {
    transform: none;
    border-color: var(--text-muted, #6f7677);
    box-shadow: none;
}

.bo-lot-cqi,
.bo-terminal-status,
.bo-lot-badge.is-offer,
.bo-role-badge {
    background: var(--surface-container-low, #f2f4f6);
    color: var(--text-main, #121516);
}

.bo-lot-card__price,
.bo-lot-eudr,
.bo-pillar-code,
.bo-section-kicker {
    color: var(--brand-secondary, #79573f);
}

.bo-lot-card__title {
    min-height: 2.6em;
    font-size: 15px;
    line-height: 1.35;
}

.bo-lot-card__meta {
    min-height: 34px;
    align-items: flex-start;
    line-height: 1.45;
}

.bo-lot-card__stats {
    gap: 8px;
    padding: 10px;
    border: 1px solid var(--card-border, #e5e7eb);
    border-radius: var(--radius-control, 6px);
    background: var(--surface-container-low, #f2f4f6);
}

.bo-lot-card__stats > div {
    min-width: 0;
}

.bo-lot-card__stats .bo-drawer-key {
    display: block;
    margin-bottom: 3px;
    letter-spacing: 0.04em;
}

.bo-lot-card__price,
.bo-lot-card__vol {
    display: block;
    font-size: 14px;
    line-height: 1.35;
}

.bo-lot-card__foot {
    min-height: 40px;
    padding-top: 10px;
}

.bo-lot-corridor {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    min-width: 0;
    color: var(--text-muted, #6f7677);
    font-size: 11px;
    line-height: 1.35;
}

.bo-lot-card .bo-text-cta {
    flex-shrink: 0;
    padding: 6px 9px;
    border: 1px solid var(--brand-primary, #000);
    border-radius: var(--radius-control, 6px);
    background: var(--brand-primary, #000);
    color: #fff;
    font-size: 11px;
    text-decoration: none;
}

.bo-lot-card .bo-text-cta:hover {
    background: var(--brand-primary-container, #262626);
    text-decoration: none;
}

.bo-exchange-section {
    padding: 48px 0;
    background: var(--surface, #fff);
}

.bo-board-header {
    margin-bottom: 18px;
}

.bo-board-header__copy {
    max-width: 720px;
}

.bo-board-kicker-row {
    margin-bottom: 8px;
}

.bo-board-pill {
    border-radius: 4px;
    background: var(--surface-container-low, #f2f4f6);
    border-color: var(--card-border, #e5e7eb);
    color: var(--text-muted, #6f7677);
}

.bo-board-title {
    margin-bottom: 7px;
    font-size: clamp(22px, 2.2vw, 28px);
    font-weight: 650;
}

.bo-board-subtitle {
    max-width: 640px;
    font-size: 13px;
}

.bo-floor-frame {
    border: 1px solid var(--card-border, #e5e7eb);
    border-radius: var(--radius-card, 6px);
    background: var(--surface, #fff);
}

.bo-floor-head {
    background: var(--surface-container-low, #f2f4f6);
    color: var(--text-muted, #4b5457);
    border-bottom: 1px solid var(--card-border, #e5e7eb);
    font-size: 10px;
    letter-spacing: 0.045em;
    padding: 11px 14px;
    gap: 12px;
}

.bo-floor-row {
    gap: 12px;
    padding: 13px 14px;
    cursor: default;
}

.bo-floor-item {
    border-top-color: var(--card-border, #e5e7eb);
}

.bo-floor-item:hover,
.bo-floor-item.is-expanded {
    background: #faf9f7;
}

.bo-floor-cell--lot {
    gap: 5px;
}

.bo-lot-code {
    font-size: 12px;
}

.bo-lot-badge {
    border: 1px solid var(--card-border, #e5e7eb);
    border-radius: 4px;
    background: var(--surface-container-low, #f2f4f6);
    color: var(--text-muted, #4b5457);
}

.bo-lot-badge.is-offer,
.bo-lot-badge.is-rfq {
    background: var(--surface-container-low, #f2f4f6);
    color: var(--text-main, #121516);
}

.bo-cell-primary {
    font-size: 12px;
}

.bo-cell-secondary {
    font-size: 11px;
}

.bo-cell-notes {
    font-size: 12px;
    line-height: 1.45;
}

.bo-mobile-label {
    color: var(--text-muted, #6f7677);
    font-size: 9px;
    letter-spacing: 0.045em;
}

.bo-provenance-inline {
    color: var(--brand-secondary, #79573f);
    font-size: 12px;
}

.bo-floor-cell--action {
    flex-wrap: wrap;
    gap: 6px;
}

.bo-spec-toggle {
    min-height: 30px;
    padding: 5px 8px;
    border-color: var(--card-border, #e5e7eb);
    border-radius: var(--radius-control, 6px);
    color: var(--text-main, #121516);
    font-size: 11px;
}

.bo-spec-toggle:hover {
    background: var(--surface-container-low, #f2f4f6);
    border-color: var(--text-muted, #6f7677);
}

.bo-floor-drawer {
    padding: 12px 14px;
    background: var(--surface-container-low, #f2f4f6);
    border-top: 1px solid var(--card-border, #e5e7eb);
}

.bo-drawer-item {
    padding: 10px;
    border: 1px solid var(--card-border, #e5e7eb);
    border-radius: var(--radius-control, 6px);
    background: var(--surface, #fff);
}

.bo-drawer-key {
    font-size: 9px;
    letter-spacing: 0.045em;
}

.bo-drawer-val {
    font-size: 12px;
    line-height: 1.45;
}

.bo-drawer-cta {
    color: var(--brand-primary, #000);
    font-size: 12px;
}

.bo-table-footer {
    padding: 11px 14px;
    font-size: 11.5px;
}

.bo-table-footer-link {
    color: var(--brand-primary, #000);
}

.bo-thesis,
.bo-section--surface {
    background: var(--surface-container-low, #f2f4f6);
    border-color: var(--card-border, #e5e7eb);
}

.bo-thesis {
    padding: 44px 0;
    background: var(--brand-primary, #000);
    border: 0;
    color: #fff;
}

.bo-thesis__inner {
    grid-template-columns: 1fr;
    gap: 18px;
    align-items: start;
}

.bo-thesis__title {
    max-width: 460px;
    margin: 0;
    color: #fff;
    font-size: clamp(26px, 3vw, 36px);
    font-weight: 600;
    line-height: 1.2;
    letter-spacing: -0.025em;
}

.bo-thesis__copy {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 14px;
    padding-top: 16px;
    border-top: 1px solid rgba(255, 255, 255, 0.2);
}

.bo-thesis__text {
    max-width: 650px;
    margin: 0;
    color: #e0e3e5;
    font-size: 15px;
    line-height: 1.72;
}

.bo-thesis__link {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #fff;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.bo-thesis__link:hover {
    text-decoration: underline;
    text-underline-offset: 3px;
}

.bo-thesis__link:focus-visible {
    outline: 2px solid #fff;
    outline-offset: 4px;
    border-radius: 2px;
}

@media (min-width: 900px) {
    .bo-thesis__inner {
        grid-template-columns: 0.9fr 1.1fr;
        gap: 56px;
        align-items: center;
    }

    .bo-thesis__copy {
        padding: 4px 0 4px 36px;
        border-top: 0;
        border-left: 1px solid rgba(255, 255, 255, 0.2);
    }
}

.bo-section {
    padding: 52px 0;
}

.bo-section-title,
.bo-board-title,
.bo-pillar-title,
.bo-role-title {
    color: var(--text-main, #121516);
    letter-spacing: -0.02em;
}

.bo-section-desc,
.bo-board-subtitle,
.bo-thesis__text,
.bo-pillar-desc,
.bo-role-desc,
.bo-global-point p {
    color: var(--text-muted, #4b5457);
}

.bo-table-action {
    background: var(--brand-primary, #000);
    border-color: var(--brand-primary, #000);
}

.bo-table-action:hover {
    background: var(--brand-primary-container, #262626);
}

.bo-global-point__icon,
.bo-role-badge,
.bo-role-icon {
    border-radius: var(--radius-control, 6px);
}

.bo-map-shell {
    background: var(--brand-primary-container, #262626);
    border-color: var(--card-border, #e5e7eb);
    border-radius: var(--radius-card, 6px);
}

.bo-map-footer {
    background: rgba(18, 21, 22, 0.9);
}

.bo-corridor-tab.is-active {
    background: #fff;
    color: var(--brand-primary, #000);
    border-color: #fff;
}

.bo-footer {
    background: var(--brand-primary-container, #262626);
    border-top-color: rgba(255, 255, 255, 0.12);
}

.bo-btn:focus-visible,
.bo-nav__link:focus-visible,
.bo-mobile-menu__link:focus-visible,
.bo-text-cta:focus-visible,
.bo-role-cta:focus-visible,
.bo-table-action:focus-visible,
.bo-spec-toggle:focus-visible,
.bo-filter-pill:focus-visible {
    outline-color: var(--brand-secondary, #79573f);
}

@media (max-width: 767px) {
    .bo-container {
        padding-right: 16px;
        padding-left: 16px;
    }

    .bo-ticker-bar__items {
        gap: 12px;
    }

    .bo-hero__grid {
        gap: 24px;
    }

    .bo-hero-metrics {
        gap: 10px;
    }

    .bo-hero-metric__val {
        font-size: 17px;
    }

    .bo-terminal-card__head,
    .bo-terminal-card__body,
    .bo-terminal-card__foot {
        padding-right: 14px;
        padding-left: 14px;
    }

    .bo-terminal-product {
        flex-direction: column;
        gap: 5px;
    }

    .bo-lot-card__stats {
        grid-template-columns: 1fr;
        gap: 8px;
    }

    .bo-section,
    .bo-exchange-section {
        padding-top: 40px;
        padding-bottom: 40px;
    }

    .bo-floor-row {
        gap: 10px;
        padding: 14px;
    }

    .bo-floor-cell--action {
        padding-top: 2px;
    }

    .bo-floor-cell--action .bo-table-action {
        flex: 1;
        justify-content: center;
    }

    .bo-floor-drawer {
        padding: 10px 14px 14px;
    }

    .bo-pillar-card,
    .bo-role-card {
        padding: 18px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .bo-page *,
    .bo-page *::before,
    .bo-page *::after {
        scroll-behavior: auto !important;
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}

#how-it-works {
    background: var(--el-bg-color-page, #f7f9fb);
}

.bo-hiw-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    align-items: stretch;
}

.bo-hiw-card {
    min-width: 0;
    min-height: 204px;
    padding: 16px 17px;
    display: flex;
    flex-direction: column;
    background: var(--surface, #fff);
    border: 1px solid var(--card-border, #e5e7eb);
    border-radius: var(--radius-card, 6px);
    transition: border-color 160ms ease, background-color 160ms ease;
}

.bo-hiw-card:hover {
    border-color: var(--border-strong, #cbd0d4);
    background: #fdfdfd;
}

.bo-hiw-card__top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
}

.bo-hiw-card__icon {
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: var(--brand-secondary, #79573f);
    background: var(--surface-container-low, #f2f4f6);
    border: 1px solid var(--card-border, #e5e7eb);
    border-radius: var(--radius-control, 6px);
}

.bo-hiw-card__icon .bo-ico {
    width: 18px;
    height: 18px;
}

.bo-hiw-card__number {
    width: 30px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #5f4634;
    background: #f3ece5;
    border: 1px solid #e6d9cd;
    border-radius: 50%;
    font-size: 13px;
    font-weight: 600;
}

.bo-hiw-card:nth-child(2) .bo-hiw-card__number {
    color: #42604a;
    background: #edf3ee;
    border-color: #d7e4d9;
}

.bo-hiw-card:nth-child(3) .bo-hiw-card__number {
    color: #775d34;
    background: #f5f1e7;
    border-color: #e8dfc9;
}

.bo-hiw-card:nth-child(4) .bo-hiw-card__number {
    color: #50575a;
    background: #eef0f1;
    border-color: #dce0e2;
}

.bo-hiw-card__title {
    margin: 0 0 6px;
    color: var(--text-main, #121516);
    font-size: 16px;
    font-weight: 650;
    line-height: 1.3;
    letter-spacing: -0.015em;
}

.bo-hiw-card__summary {
    margin: 0;
    color: var(--text-muted, #4b5457);
    font-size: 14px;
    line-height: 1.5;
}

.bo-hiw-card__information {
    margin-top: auto;
    padding-top: 12px;
    border-top: 1px solid var(--card-border, #e5e7eb);
}

.bo-hiw-card__label {
    display: block;
    margin-bottom: 5px;
    color: var(--text-muted, #6f7677);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.055em;
    text-transform: uppercase;
}

.bo-hiw-card__tags {
    display: flex;
    flex-wrap: wrap;
    column-gap: 0;
    row-gap: 3px;
}

.bo-hiw-card__tag {
    color: var(--text-main, #121516);
    font-size: 12px;
    line-height: 1.45;
}

.bo-hiw-card__tag + .bo-hiw-card__tag::before {
    content: '·';
    margin: 0 6px;
    color: var(--text-muted, #6f7677);
}

@media (max-width: 1100px) {
    .bo-hiw-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 639px) {
    .bo-hiw-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .bo-hiw-card {
        min-height: 0;
        padding: 15px;
    }

    .bo-hiw-card__top {
        margin-bottom: 12px;
    }

    .bo-hiw-card__information {
        margin-top: 12px;
        padding-top: 10px;
    }
}

/* Small color cues help users scan the other card groups without changing
   the page's neutral surfaces or coffee-brown brand accents. */
.bo-lot-card:nth-child(4n + 1) .bo-lot-cqi,
.bo-pillar-card:nth-child(4n + 1) .bo-pillar-icon {
    color: #674b37;
    background: #f3ece5;
    border-color: #e6d9cd;
}

.bo-lot-card:nth-child(4n + 2) .bo-lot-cqi,
.bo-pillar-card:nth-child(4n + 2) .bo-pillar-icon {
    color: #42604a;
    background: #edf3ee;
    border-color: #d7e4d9;
}

.bo-lot-card:nth-child(4n + 3) .bo-lot-cqi,
.bo-pillar-card:nth-child(4n + 3) .bo-pillar-icon {
    color: #775d34;
    background: #f5f1e7;
    border-color: #e8dfc9;
}

.bo-lot-card:nth-child(4n) .bo-lot-cqi,
.bo-pillar-card:nth-child(4n) .bo-pillar-icon {
    color: #50575a;
    background: #eef0f1;
    border-color: #dce0e2;
}

.bo-lot-cqi {
    border: 1px solid transparent;
}

.bo-role-card:nth-child(6n + 1) .bo-role-icon,
.bo-global-point:first-child .bo-global-point__icon {
    color: #674b37;
    background: #f3ece5;
    border-color: #e6d9cd;
}

.bo-role-card:nth-child(6n + 2) .bo-role-icon,
.bo-global-point:nth-child(2) .bo-global-point__icon {
    color: #42604a;
    background: #edf3ee;
    border-color: #d7e4d9;
}

.bo-role-card:nth-child(6n + 3) .bo-role-icon {
    color: #775d34;
    background: #f5f1e7;
    border-color: #e8dfc9;
}

.bo-role-card:nth-child(6n + 4) .bo-role-icon {
    color: #50575a;
    background: #eef0f1;
    border-color: #dce0e2;
}

.bo-role-card:nth-child(6n + 5) .bo-role-icon {
    color: #5b526c;
    background: #f0eef4;
    border-color: #ded9e8;
}

.bo-role-card:nth-child(6n) .bo-role-icon {
    color: #6b5551;
    background: #f4eeed;
    border-color: #e6d9d6;
}

/* THE PLATFORM uses open feature rows instead of another set of cards. */
.bo-section--surface[aria-labelledby="features-heading"] {
    background: #f7f8f8;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-section-head {
    margin-bottom: 22px;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-section-title {
    font-size: clamp(27px, 3vw, 36px);
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-section-desc {
    color: #394245;
    font-size: 15px;
    line-height: 1.6;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillars-grid {
    grid-template-columns: 1fr;
    gap: 0;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-card {
    min-width: 0;
    display: grid;
    grid-template-columns: 34px minmax(0, 1fr);
    align-items: start;
    column-gap: 13px;
    padding: 16px 0;
    background: transparent;
    border: 0;
    border-bottom: 1px solid var(--card-border, #e5e7eb);
    border-radius: 0;
    box-shadow: none;
    transition: none;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-card:hover {
    transform: none;
    box-shadow: none;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-card:last-child {
    border-bottom: 0;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-card__top {
    justify-content: flex-start;
    gap: 0;
    margin-bottom: 5px;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-icon {
    width: 34px;
    height: 34px;
    border-radius: 7px;
    margin-top: 2px;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-content {
    min-width: 0;
    display: flex;
    flex-direction: column;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-code {
    color: #684a34;
    font-size: 11px;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-title {
    margin-bottom: 4px;
    font-size: 20px;
    line-height: 1.35;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-subtitle {
    margin-bottom: 8px;
    color: #3f494c;
    font-size: 14px;
    line-height: 1.55;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-list {
    gap: 5px;
    margin-bottom: 8px;
    padding-top: 0;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-list li {
    gap: 7px;
    color: #293235;
    font-size: 13px;
    line-height: 1.45;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-check-icon {
    color: #42604a;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-card__foot {
    margin-top: 4px;
}

.bo-section--surface[aria-labelledby="features-heading"] .bo-text-cta {
    font-size: 13.5px;
}

@media (min-width: 900px) {
    .bo-section--surface[aria-labelledby="features-heading"] .bo-pillars-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-card {
        padding: 18px 22px;
    }

    .bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-card:nth-child(odd) {
        padding-left: 0;
        border-right: 1px solid var(--card-border, #e5e7eb);
    }

    .bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-card:nth-child(even) {
        padding-right: 0;
    }

    .bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-card:nth-last-child(-n + 2) {
        border-bottom: 0;
    }
}

@media (max-width: 639px) {
    .bo-section--surface[aria-labelledby="features-heading"] .bo-pillar-card {
        padding: 16px 0;
    }
}

#origins .bo-global-grid {
    gap: 26px;
}

#origins .bo-global-copy .bo-section-title {
    max-width: 520px;
    margin-bottom: 14px;
    font-size: clamp(28px, 3.2vw, 40px);
    line-height: 1.15;
}

#origins .bo-global-copy .bo-section-desc {
    max-width: 560px;
    color: #3f494c;
    font-size: 15px;
    line-height: 1.65;
}

#origins .bo-global-points {
    margin: 20px 0 22px;
    gap: 12px;
}

#origins .bo-global-point {
    gap: 11px;
}

#origins .bo-global-point__icon {
    width: 32px;
    height: 32px;
    margin-top: 0;
}

#origins .bo-global-point strong {
    margin-bottom: 3px;
    font-size: 14px;
}

#origins .bo-global-point p {
    color: #465154;
    font-size: 13.5px;
    line-height: 1.5;
}

#origins .bo-map-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    padding: 15px 18px 12px;
    background: #1b2724;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

#origins .bo-map-heading__eyebrow {
    display: block;
    margin-bottom: 3px;
    color: #c9b39c;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.1em;
}

#origins .bo-map-heading h3 {
    margin: 0;
    color: #fff;
    font-size: 15px;
    font-weight: 650;
    line-height: 1.35;
}

#origins .bo-map-heading p {
    max-width: 255px;
    margin: 0;
    color: #c2cbca;
    font-size: 11px;
    line-height: 1.45;
    text-align: right;
}

#origins .bo-map-svg > image {
    pointer-events: none;
}

#origins .bo-map-graticule path {
    fill: none;
    stroke: rgba(228, 236, 232, 0.1);
    stroke-width: 0.8;
}

#origins .bo-map-equator {
    fill: none;
    stroke: rgba(211, 185, 157, 0.28);
    stroke-width: 1;
    stroke-dasharray: 4 6;
}

#origins .bo-map-coordinate {
    fill: rgba(229, 235, 232, 0.55);
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 9px;
    letter-spacing: 0.04em;
}

#origins .bo-map-labels text {
    fill: rgba(235, 240, 237, 0.48);
    font-family: var(--font-sans, Inter, system-ui, sans-serif);
    font-size: 8px;
    font-weight: 650;
    letter-spacing: 0.12em;
    text-anchor: middle;
}

#origins .bo-corridor-path {
    stroke: rgba(227, 207, 185, 0.28);
    stroke-linecap: round;
}

#origins .bo-map-origin circle:last-of-type {
    fill: #f1dfcb;
    stroke: #26352f;
    stroke-width: 2;
}

#origins .bo-map-origin text,
#origins .bo-map-port text {
    fill: #f4e5d5;
    font-family: var(--font-sans, Inter, system-ui, sans-serif);
    font-size: 8px;
    font-weight: 700;
    letter-spacing: 0.08em;
}

#origins .bo-map-port circle {
    fill: #d0a77e;
    stroke: #26352f;
    stroke-width: 1.5;
}

@media (min-width: 1024px) {
    #origins .bo-global-grid {
        grid-template-columns: 0.9fr 1.1fr;
        gap: 48px;
    }
}

@media (max-width: 639px) {
    #origins .bo-map-heading {
        align-items: flex-start;
        flex-direction: column;
        gap: 5px;
        padding: 14px;
    }

    #origins .bo-map-heading p {
        max-width: none;
        text-align: left;
    }

    #origins .bo-map-labels text {
        font-size: 7px;
    }
}
</style>
