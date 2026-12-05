<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    title: {
        type: String,
        default: 'Bean Origin · Verifiable Coffee Trade & Ethical Sourcing',
    },
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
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

const isHomePage = computed(() => {
    const url = page.url || '/';
    return url === '/' || url.startsWith('/?') || url.startsWith('/#');
});

function sectionHref(hash) {
    return isHomePage.value ? `#${hash}` : `/#${hash}`;
}

const marketplaceHref = computed(() =>
    isAuthenticated.value
        ? safeRoute('market.index', {}, '/market')
        : safeRoute('exchange-snapshot.index', {}, '/exchange-snapshot')
);

const joinHref = computed(() =>
    isAuthenticated.value
        ? safeRoute('dashboard', {}, '/dashboard')
        : safeRoute('register', {}, '/register')
);

const secondaryCtaLabel = computed(() =>
    isAuthenticated.value ? 'Open Workspace' : 'Join Bean Origin'
);

const navItems = computed(() => [
    { label: 'Exchange Floor', href: sectionHref('exchange-board'), isAnchor: isHomePage.value },
    { label: 'Marketplace', href: marketplaceHref.value, isAnchor: false },
    { label: 'How It Works', href: safeRoute('how-it-works.index', {}, '/how-it-works'), isAnchor: false },
    { label: 'Origins', href: safeRoute('origin.index', {}, '/origins'), isAnchor: false },
    { label: 'Ethical Sourcing', href: sectionHref('traceability'), isAnchor: isHomePage.value },
    { label: 'Participants', href: sectionHref('onboarding'), isAnchor: isHomePage.value },
]);
</script>

<template>
    <Head :title="title" />

    <div class="bo-layout">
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
                    <template v-for="item in navItems" :key="item.label">
                        <a
                            v-if="item.isAnchor"
                            :href="item.href"
                            class="bo-nav__link"
                        >
                            {{ item.label }}
                        </a>
                        <Link
                            v-else
                            :href="item.href"
                            class="bo-nav__link"
                        >
                            {{ item.label }}
                        </Link>
                    </template>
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
                <template v-for="item in navItems" :key="item.label">
                    <a
                        v-if="item.isAnchor"
                        :href="item.href"
                        class="bo-mobile-menu__link"
                        @click="mobileNavOpen = false"
                    >
                        {{ item.label }}
                    </a>
                    <Link
                        v-else
                        :href="item.href"
                        class="bo-mobile-menu__link"
                        @click="mobileNavOpen = false"
                    >
                        {{ item.label }}
                    </Link>
                </template>

                <div class="bo-mobile-menu__ctas">
                    <Link
                        v-if="!isAuthenticated && canLogin"
                        :href="safeRoute('login', {}, '/login')"
                        class="bo-btn bo-btn--outline"
                        @click="mobileNavOpen = false"
                    >
                        Sign In
                    </Link>
                    <Link
                        :href="joinHref"
                        class="bo-btn bo-btn--primary"
                        @click="mobileNavOpen = false"
                    >
                        {{ secondaryCtaLabel }}
                    </Link>
                </div>
            </div>
        </header>

        <!-- PAGE CONTENT SLOT -->
        <main class="bo-main">
            <slot />
        </main>

        <!-- FOOTER -->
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
                                <span class="bo-brand__by">Verifiable Coffee Trade &amp; Ethical Sourcing</span>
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
                            <h3 class="bo-footer-col__title">Governance &amp; Support</h3>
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
.bo-layout {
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
    display: flex;
    flex-direction: column;
    background: var(--bo-cream-50);
    color: var(--bo-ink-900);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    -webkit-font-smoothing: antialiased;
}

.bo-layout *,
.bo-layout *::before,
.bo-layout *::after {
    box-sizing: border-box;
}

.bo-main {
    flex: 1;
}

.bo-ico {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

.bo-ico-lg {
    width: 20px;
    height: 20px;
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

.bo-btn--primary {
    background: var(--bo-forest-900);
    color: #faf8f4;
    padding: 10px 18px;
}

.bo-btn--primary:hover {
    background: var(--bo-forest-800);
}

.bo-btn--outline {
    background: #ffffff;
    border-color: var(--bo-cream-200);
    color: var(--bo-forest-900);
    padding: 10px 16px;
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
