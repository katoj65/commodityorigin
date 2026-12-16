<script setup>
import { computed, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Box,
    Calendar,
    Close,
    CoffeeCup,
    Coin,
    Compass,
    Document,
    FirstAidKit,
    Grid,
    Histogram,
    House,
    MagicStick,
    Picture,
    Postcard,
    PriceTag,
    School,
    Shop,
    Sunny,
    Tickets,
    Trophy,
    User,
} from '@element-plus/icons-vue';
import ApplicationMark from '@/Components/ApplicationMark.vue';

const props = defineProps({
    embedded: { type: Boolean, default: false },
    mobileOpen: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const page = usePage();

const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => user.value?.role === 'admin');
const purchaseRequestsActive = computed(() => {
    // Track the Inertia URL so the nav state updates on client-side visits.
    page.url;
    return route().current('buyer-requests.*');
});
const sampleRequestsActive = computed(() => {
    page.url;
    return route().current('sample-requests.*');
});
watch(() => page.url, () => {
    if (props.embedded && props.mobileOpen) emit('close');
});

// A function's `slug` holds the URL path it links to (e.g. "farm/create"),
// entered by the admin when the function was created/edited. Built off
// Ziggy's own base URL (the global `Ziggy.url`) since the app can be
// served from a subpath (e.g. http://localhost/commodityorigin).
const sideSections = computed(() => [
    {
        title: 'Main',
        items: [
            { label: 'Dashboard', href: route('dashboard'), active: route().current('dashboard'), icon: Grid },
        ],
    },
    {
        title: 'Marketplace',
        items: [
            { label: 'Browse Coffee', href: route('market.index'), active: route().current('market.index'), icon: Compass },
            { label: 'Offers', href: route('offers.index'), active: route().current('offers.*'), icon: PriceTag },
            { label: 'Purchase Requests', href: route('buyer-requests.index'), active: purchaseRequestsActive.value, icon: Tickets },
            { label: 'Sample Requests', href: route('sample-requests.index'), active: sampleRequestsActive.value, icon: Box },
            { label: 'Exchange', href: route('exchange.index'), active: route().current('exchange.*'), icon: Histogram },
            { label: 'Auctions', href: route('auction.index'), active: route().current('auction.*'), icon: Trophy },
            { label: 'Logistics', href: route('logistics.index'), active: route().current('logistics.*'), icon: Tickets },
        ],
    },
    {
        title: 'Origin Management',
        items: [
            { label: 'Farmers', href: route('farmer.index'), active: route().current('farmer.*'), icon: User },
            { label: 'Cooperatives', href: route('cooperative.index'), active: route().current('cooperative.*'), icon: School },
            { label: 'Coffee Farms', href: route('farm.index'), active: route().current('farm.index') || route().current('farm.show'), icon: House },
            { label: 'Farm Collections', href: route('farm-collection.index'), active: route().current('farm-collection.*'), icon: Box },
            { label: 'Agricultural Inputs', href: route('farm.inputs.index'), active: route().current('farm.inputs.*'), icon: FirstAidKit },
            { label: 'Weather Forecast', href: route('farm.weather'), active: route().current('farm.weather'), icon: Sunny },
        ],
    },
    {
        title: 'Operations',
        items: [
            { label: 'Inventory', href: route('inventory.index'), active: route().current('inventory.*'), icon: Shop },
            { label: 'Calendar', href: route('calendar.index'), active: route().current('calendar.*'), icon: Calendar },
            { label: 'Contacts', href: route('contact.index'), active: route().current('contact.*'), icon: Postcard },
            { label: 'Season', href: route('season.index'), active: route().current('season.*'), icon: Calendar },
            { label: 'All Lots', href: route('lot.index'), active: route().current('lot.index'), icon: CoffeeCup },
            { label: 'Batches', href: route('batch.index'), active: route().current('batch.*'), icon: Box },
            { label: 'Lot–Batch Review', href: route('admin.lot-batch-reconciliation.index'), active: route().current('admin.lot-batch-reconciliation.*'), icon: Document },
        ],
    },
    {
        title: 'Financials',
        items: [
            { label: 'Currencies', href: route('currencies.index'), active: route().current('currencies.*'), icon: Coin },
        ],
    },
    {
        title: 'Analysis',
        items: [
            { label: 'Documentation', href: route('documentation.index'), active: route().current('documentation.*'), icon: Document },
            { label: 'Gallery', href: route('gallery.index'), active: route().current('gallery.*'), icon: Picture },
            { label: 'AI Assistant', href: route('chat.index'), active: route().current('chat.*'), icon: MagicStick, tertiary: true },
        ],
    },
]);

function go(item) {
    router.visit(item.href);
}
</script>

<template>
    <aside class="app-aside" :class="{ 'app-aside--embedded': props.embedded, 'app-aside--mobile-open': props.mobileOpen }">
        <div class="app-aside__brand-row">
            <Link :href="route('dashboard')" class="app-aside__brand">
                <span class="app-aside__mark-wrap">
                    <ApplicationMark class="app-aside__mark" />
                </span>
                <span class="app-aside__brand-text">
                    <span class="app-aside__title">Bean Origin</span>
                    <span class="app-aside__tagline">Coffee Trade Platform</span>
                </span>
            </Link>
            <el-button
                v-if="props.embedded && props.mobileOpen"
                text
                circle
                class="app-aside__close"
                aria-label="Close navigation"
                @click="emit('close')"
            >
                <el-icon :size="18"><Close /></el-icon>
            </el-button>
        </div>

        <nav class="app-aside__nav">
            <template v-if="isAdmin">
                <div v-for="section in sideSections" :key="section.title">
                    <div class="app-aside__label">{{ section.title }}</div>

                    <div
                        v-for="item in section.items"
                        :key="`${section.title}-${item.label}`"
                        class="app-nav-item"
                        :class="{ 'app-nav-item--active': item.active, 'app-nav-item--tertiary': item.tertiary }"
                        @click="go(item)"
                    >
                        <el-icon :size="18"><component :is="item.icon" /></el-icon>
                        <span class="app-nav-item__label">{{ item.label }}</span>
                    </div>
                </div>
            </template>

            <template v-else>
                <div class="app-aside__label">Main</div>
                <div
                    class="app-nav-item"
                    :class="{ 'app-nav-item--active': route().current('dashboard') }"
                    @click="router.visit(route('dashboard'))"
                >
                    <el-icon :size="18"><Grid /></el-icon>
                    <span class="app-nav-item__label">Dashboard</span>
                </div>

                <div class="app-aside__label">Marketplace</div>
                <div
                    class="app-nav-item"
                    :class="{ 'app-nav-item--active': route().current('market.*') }"
                    @click="router.visit(route('market.index'))"
                >
                    <el-icon :size="18"><Compass /></el-icon>
                    <span class="app-nav-item__label">Market</span>
                </div>
                <div
                    class="app-nav-item"
                    :class="{ 'app-nav-item--active': route().current('offers.*') }"
                    @click="router.visit(route('offers.index'))"
                >
                    <el-icon :size="18"><PriceTag /></el-icon>
                    <span class="app-nav-item__label">Offers</span>
                </div>
                <div
                    v-if="user"
                    class="app-nav-item"
                    :class="{ 'app-nav-item--active': purchaseRequestsActive }"
                    @click="router.visit(route('buyer-requests.index'))"
                >
                    <el-icon :size="18"><Tickets /></el-icon>
                    <span class="app-nav-item__label">Purchase Requests</span>
                </div>
                <div
                    v-if="user"
                    class="app-nav-item"
                    :class="{ 'app-nav-item--active': sampleRequestsActive }"
                    @click="router.visit(route('sample-requests.index'))"
                >
                    <el-icon :size="18"><Box /></el-icon>
                    <span class="app-nav-item__label">Sample Requests</span>
                </div>
                <div
                    class="app-nav-item"
                    :class="{ 'app-nav-item--active': route().current('exchange.*') }"
                    @click="router.visit(route('exchange.index'))"
                >
                    <el-icon :size="18"><Histogram /></el-icon>
                    <span class="app-nav-item__label">Exchange</span>
                </div>
                <div
                    class="app-nav-item"
                    :class="{ 'app-nav-item--active': route().current('inventory.*') }"
                    @click="router.visit(route('inventory.index'))"
                >
                    <el-icon :size="18"><Shop /></el-icon>
                    <span class="app-nav-item__label">Inventory</span>
                </div>
                <div class="app-aside__label">Origin Management</div>
                <div
                    class="app-nav-item"
                    :class="{ 'app-nav-item--active': route().current('farmer.*') }"
                    @click="router.visit(route('farmer.index'))"
                >
                    <el-icon :size="18"><User /></el-icon>
                    <span class="app-nav-item__label">Farmers</span>
                </div>
                <div
                    class="app-nav-item"
                    :class="{ 'app-nav-item--active': route().current('cooperative.*') }"
                    @click="router.visit(route('cooperative.index'))"
                >
                    <el-icon :size="18"><School /></el-icon>
                    <span class="app-nav-item__label">Cooperatives</span>
                </div>
                <div class="app-aside__label">Operations</div>
                <div
                    class="app-nav-item"
                    :class="{ 'app-nav-item--active': route().current('calendar.*') }"
                    @click="router.visit(route('calendar.index'))"
                >
                    <el-icon :size="18"><Calendar /></el-icon>
                    <span class="app-nav-item__label">Calendar</span>
                </div>
                <div
                    class="app-nav-item"
                    :class="{ 'app-nav-item--active': route().current('contact.*') }"
                    @click="router.visit(route('contact.index'))"
                >
                    <el-icon :size="18"><Postcard /></el-icon>
                    <span class="app-nav-item__label">Contacts</span>
                </div>

                <div class="app-aside__label">Analysis</div>
                <div
                    class="app-nav-item app-nav-item--tertiary"
                    :class="{ 'app-nav-item--active': route().current('chat.*') }"
                    @click="router.visit(route('chat.index'))"
                >
                    <el-icon :size="18"><MagicStick /></el-icon>
                    <span class="app-nav-item__label">AI Assistant</span>
                </div>
            </template>
        </nav>

        <div class="app-aside__footer">
            <el-avatar :size="34" class="app-aside__avatar">
                {{ (user?.name ?? '').split(' ').filter(Boolean).slice(0, 2).map((p) => p[0]?.toUpperCase()).join('') || 'CO' }}
            </el-avatar>
            <div class="app-aside__user">
                <div class="app-aside__user-name">{{ user?.name }}</div>
                <div class="app-aside__user-role">{{ user?.role || 'Account' }}</div>
            </div>
        </div>
    </aside>
</template>

<style scoped>
.app-aside {
    position: fixed;
    left: 0;
    top: 0;
    z-index: 50;
    display: none;
    height: 100vh;
    width: 288px;
    flex-direction: column;
    overflow-x: hidden;
    overflow-y: hidden;
    border-right: 1px solid var(--border-subtle);
    background: var(--surface-container-lowest);
    scrollbar-width: none;
}

.app-aside::-webkit-scrollbar {
    display: none;
}

@media (min-width: 1024px) {
    .app-aside {
        display: flex;
    }
}

.app-aside__brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 22px;
    height: 64px;
    flex-shrink: 0;
    text-decoration: none;
    transition: background 0.15s ease;
}

.app-aside__brand-row {
    display: flex;
    align-items: center;
    flex-shrink: 0;
    padding-right: 12px;
}

.app-aside__brand:focus,
.app-aside__brand:focus-visible,
.app-aside__brand:active {
    outline: none;
    background: transparent;
}

.app-aside__brand:hover .app-aside__mark-wrap {
    transform: scale(1.04);
}

.app-aside__mark-wrap {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 10px;
    background: var(--surface-container-lowest);
    box-shadow: 0 0 0 1px var(--border-subtle), 0 2px 6px rgba(13, 99, 27, 0.12);
    transition: transform 0.15s ease;
}

.app-aside__mark {
    height: 28px;
    width: 28px;
    flex-shrink: 0;
}

.app-aside__brand-text {
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
}

.app-aside__title {
    font-size: 18px;
    font-weight: 700;
    line-height: 1.15;
    letter-spacing: -0.01em;
    color: var(--brand-primary);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.app-aside__tagline {
    font-size: 10.5px;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--text-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.app-aside__nav {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    overscroll-behavior: contain;
    padding: 4px 16px 16px;
    scrollbar-width: none;
}

.app-aside__nav::-webkit-scrollbar {
    display: none;
}

.app-aside__label {
    margin: 16px 0 4px 16px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-muted);
}

.app-nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    border-radius: var(--radius-control);
    padding: 10px 16px;
    margin-bottom: 2px;
    font-size: 14px;
    color: var(--on-surface-variant);
    cursor: pointer;
    transition: all 0.15s ease;
}

.app-nav-item:hover {
    background: var(--surface-container);
    color: var(--text-main);
}

.app-nav-item--active {
    background: var(--brand-primary-container);
    color: var(--on-primary-container);
    font-weight: 600;
}

.app-nav-item--tertiary {
    color: var(--brand-tertiary);
}

.app-nav-item--tertiary:hover {
    background: rgba(146, 51, 87, 0.08);
    color: var(--brand-tertiary);
}

.app-nav-item--tertiary.app-nav-item--active {
    background: var(--brand-tertiary);
    color: #fff;
}

.app-nav-item__label {
    flex: 1 1 auto;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.app-aside__footer {
    display: flex;
    align-items: center;
    gap: 10px;
    border-top: 1px solid var(--border-subtle);
    padding: 12px 16px;
    flex-shrink: 0;
}

.app-aside__avatar {
    flex-shrink: 0;
    background: var(--brand-primary);
    font-size: 12px;
    font-weight: 700;
}

.app-aside__user {
    min-width: 0;
}

.app-aside__user-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 13px;
    font-weight: 500;
    color: var(--text-main);
}

.app-aside__user-role {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 11px;
    text-transform: capitalize;
    color: var(--text-muted);
}

.app-aside--embedded {
    position: sticky;
    flex-shrink: 0;
    display: flex;
    background: #121611;
    border-right-color: rgba(0, 0, 0, 0.12);
}

.app-aside--embedded .app-aside__title,
.app-aside--embedded .app-aside__user-name {
    color: #fff;
}

.app-aside--embedded .app-aside__tagline,
.app-aside--embedded .app-aside__label,
.app-aside--embedded .app-aside__user-role {
    color: rgba(255, 255, 255, 0.65);
}

.app-aside--embedded .app-nav-item {
    color: rgba(255, 255, 255, 0.75);
}

.app-aside--embedded .app-nav-item:hover {
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
}

.app-aside--embedded .app-nav-item--active {
    background: #fff;
    color: #121611;
}

.app-aside--embedded .app-nav-item--tertiary {
    color: #dba5bb;
}

.app-aside--embedded .app-nav-item--tertiary.app-nav-item--active {
    background: #923357;
    color: #fff;
}

.app-aside--embedded .app-aside__footer {
    border-top-color: rgba(255, 255, 255, 0.12);
}

.app-aside__close {
    display: none;
}

@media (max-width: 1279.98px) {
    .app-aside--embedded {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 50;
        height: 100dvh;
        width: 288px;
        max-width: 84vw;
        transform: translateX(-100%);
        box-shadow: 0 16px 40px rgba(39, 19, 16, 0.24);
        transition: transform 0.25s ease;
    }

    .app-aside--embedded.app-aside--mobile-open {
        transform: translateX(0);
    }

    .app-aside--embedded .app-aside__close {
        display: inline-flex;
        margin-left: auto;
        flex-shrink: 0;
        color: rgba(255, 255, 255, 0.75);
    }
}

@media (min-width: 1280px) {
    .app-aside--embedded {
        position: sticky;
        top: 0;
        height: 100vh;
        transform: none;
    }
}
</style>
