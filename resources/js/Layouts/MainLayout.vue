<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Bell, Document, Grid, MagicStick, Menu, Message, Odometer, Setting, ShoppingCart, SwitchButton, Tools, User,
} from '@element-plus/icons-vue';
import AppAside from '@/Components/Aside/AppAside.vue';
import GlobalSearch from '@/Components/GlobalSearch.vue';

defineProps({
    title: { type: String, default: 'Bean Origin' },
    /* Opt-in: drops the sticky top header's shadow/border line. Default
       (false) keeps every existing page's look unchanged. */
    flushHeader: { type: Boolean, default: false },
});

const mobileNavOpen = ref(false);

// Real shared-prop data (same source AppLayout.vue reads), not mock counts —
// injected into every Inertia response by HandleInertiaRequests.php.
const page = usePage();
const unreadNotificationsCount = computed(() => page.props.unreadNotificationsCount ?? 0);
const recentNotifications = computed(() => page.props.recentNotifications ?? []);
const cartActiveCount = ref(Number(page.props.cartActiveCount ?? 0));
watch(() => page.props.cartActiveCount, (count) => {
    cartActiveCount.value = Number(count ?? 0);
});

function syncCartCount(event) {
    const count = Number(event.detail?.itemCount);
    if (Number.isFinite(count) && count >= 0) cartActiveCount.value = count;
}

onMounted(() => window.addEventListener('bean-origin:cart-updated', syncCartCount));
onBeforeUnmount(() => window.removeEventListener('bean-origin:cart-updated', syncCartCount));

const user = computed(() => page.props.auth?.user ?? null);

const accountMenuItems = computed(() => [
    { label: 'Profile Settings', icon: User, href: route('profile.show') },
    { label: 'Overview', icon: Odometer, href: route('dashboard') },
    { label: 'Apps', icon: Grid, href: route('apps.index') },
    { label: 'Settings', icon: Setting, href: route('settings.index') },
    ...(user.value?.role === 'admin'
        ? [{ label: 'System Settings', icon: Tools, href: route('system-settings.index') }]
        : []),
    { label: 'Documentation', icon: Document, href: route('documentation.index') },
]);

function signOut() {
    router.post(route('logout'));
}

function notificationTimeAgo(dateTime) {
    if (!dateTime) return '';

    const diffMs = Date.now() - new Date(dateTime.replace(' ', 'T')).getTime();
    const diffMin = Math.round(diffMs / 60000);

    if (diffMin < 1) return 'Just now';
    if (diffMin < 60) return `${diffMin}m ago`;

    const diffHr = Math.round(diffMin / 60);
    if (diffHr < 24) return `${diffHr}h ago`;

    const diffDay = Math.round(diffHr / 24);
    if (diffDay < 7) return `${diffDay}d ago`;

    return new Date(dateTime.replace(' ', 'T')).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

function openNotification(notification) {
    if (!notification.is_read) {
        router.patch(route('notifications.read', notification.id), {}, {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                if (notification.action_url) router.visit(notification.action_url);
            },
        });

        return;
    }

    if (notification.action_url) {
        router.visit(notification.action_url);
    }
}

function markAllNotificationsRead() {
    router.post(route('notifications.read-all'), {}, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <div class="dp-shell">
        <Head :title="title" />
        <!-- User Sidebar is the shared navigation for authenticated layouts. -->
        <div v-if="mobileNavOpen" class="dp-scrim" @click="mobileNavOpen = false" />
        <AppAside :embedded="true" :mobile-open="mobileNavOpen" @close="mobileNavOpen = false" />

        <div class="dp-content">
            <!-- ── Header ───────────────────────────────────────────────── -->
            <header class="dp-header" :class="{ 'dp-header--flush': flushHeader }">
                <el-button text circle class="dp-menu-btn" @click="mobileNavOpen = true">
                    <el-icon :size="20"><Menu /></el-icon>
                </el-button>

                <GlobalSearch />

                <div class="dp-header__actions">
                    <el-button class="dp-ask-ai-btn" round @click="router.visit(route('chat.index'))">
                        <el-icon :size="16"><MagicStick /></el-icon>
                        <span class="dp-ask-ai-btn__label">Ask AI</span>
                    </el-button>
                    <el-popover placement="bottom-end" :width="320" trigger="click" popper-class="dp-notif-popover">
                        <template #reference>
                            <el-badge :value="unreadNotificationsCount" :hidden="unreadNotificationsCount === 0" :max="99" class="dp-icon-badge">
                                <el-button text circle class="dp-icon-btn">
                                    <el-icon :size="20"><Bell /></el-icon>
                                </el-button>
                            </el-badge>
                        </template>

                        <div class="dp-notif-menu__head">
                            <span>Notifications</span>
                            <el-button
                                v-if="unreadNotificationsCount > 0"
                                text
                                size="small"
                                type="primary"
                                @click="markAllNotificationsRead"
                            >
                                Mark all read
                            </el-button>
                        </div>

                        <el-scrollbar max-height="352px" class="dp-notif-menu__list">
                            <button
                                v-for="notification in recentNotifications"
                                :key="notification.id"
                                type="button"
                                class="dp-notif-menu__item"
                                :class="{ 'dp-notif-menu__item--unread': !notification.is_read }"
                                @click="openNotification(notification)"
                            >
                                <span class="dp-notif-menu__dot" :class="{ 'dp-notif-menu__dot--on': !notification.is_read }" />
                                <span class="dp-notif-menu__body">
                                    <span class="dp-notif-menu__title">{{ notification.title }}</span>
                                    <span v-if="notification.body" class="dp-notif-menu__text">{{ notification.body }}</span>
                                    <span class="dp-notif-menu__time" :title="notification.created_at ? new Date(notification.created_at.replace(' ', 'T')).toLocaleString() : ''">{{ notificationTimeAgo(notification.created_at) }}</span>
                                </span>
                            </button>

                            <el-empty
                                v-if="recentNotifications.length === 0"
                                description="You're all caught up"
                                :image-size="44"
                            />
                        </el-scrollbar>

                        <Link :href="route('notifications.index')" class="dp-notif-menu__footer">
                            View all notifications
                        </Link>
                    </el-popover>

                    <el-tooltip content="Messages" placement="bottom" :show-after="200">
                        <el-button text circle class="dp-icon-btn dp-message-btn" @click="router.visit(route('chat.index'))">
                            <el-icon :size="20"><Message /></el-icon>
                        </el-button>
                    </el-tooltip>

                    <el-tooltip content="Cart" placement="bottom" :show-after="200">
                        <el-badge :value="cartActiveCount" :hidden="cartActiveCount === 0" :max="99" class="dp-icon-badge">
                            <el-button text circle class="dp-icon-btn dp-cart-btn" @click="router.visit(route('checkout.index'))">
                                <el-icon :size="20"><ShoppingCart /></el-icon>
                            </el-button>
                        </el-badge>
                    </el-tooltip>
                    <el-dropdown trigger="click" placement="bottom-end" popper-class="dp-account-menu">
                        <div class="dp-account">
                            <el-avatar :size="32" class="dp-avatar"><el-icon><User /></el-icon></el-avatar>
                        </div>

                        <template #dropdown>
                            <div class="dp-account-menu__head">
                                <p class="dp-label-md">{{ user?.name || 'Account' }}</p>
                                <p class="dp-caption">{{ user?.role || 'Bean Origin' }}</p>
                            </div>
                            <el-dropdown-menu>
                                <el-dropdown-item
                                    v-for="item in accountMenuItems"
                                    :key="item.label"
                                    :icon="item.icon"
                                    @click="router.visit(item.href)"
                                >
                                    {{ item.label }}
                                </el-dropdown-item>
                                <el-dropdown-item divided :icon="SwitchButton" @click="signOut">Sign Out</el-dropdown-item>
                            </el-dropdown-menu>
                        </template>
                    </el-dropdown>
                </div>
            </header>

            <main class="dp-main">
                <slot />
            </main>
        </div>
    </div>
</template>

<style>
/* ── Design tokens — scoped to this preview only via CSS custom
   properties, not tailwind.config.js: this app's shared config
   already defines an old dark-theme palette (bg, surface, green,
   gold, cream…) still consumed by Login/Register/OuterLayout, and
   several of this mockup's token NAMES collide (e.g. "surface") with
   different hex values there. Plain scoped CSS also sidesteps a real
   bug found while building this page: the local Vite dev server
   double-escapes parentheses inside Tailwind arbitrary values (e.g.
   bg-[var(--x)]), silently producing invalid selectors — using real
   CSS var() in a normal stylesheet has no such issue. ─────────────── */
.dp-shell {
    /* UI.md theme (2026-08-24): app-wide default, superseding the
       earlier Claude Console pass. See reference_ui_md_design_system
       memory for the full spec. */
    --dp-surface: #ffffff;
    --dp-surface-container-lowest: #ffffff;
    --dp-surface-container-low: #F5F6F7;
    --dp-surface-container: #F1F2F3;
    --dp-surface-container-high: #E5E7EB;
    --dp-surface-container-highest: #D9DCDD;
    --dp-on-surface: #121516;
    --dp-on-surface-variant: #4B5457;
    --dp-outline: #6F7677;
    --dp-outline-variant: #E5E7EB;
    --dp-surface-tint: #000000;
    --dp-primary: #000000;
    --dp-on-primary: #ffffff;
    --dp-primary-container: #262626;
    --dp-on-primary-container: #F1F2F3;
    --dp-primary-fixed: #F1F2F3;
    --dp-on-primary-fixed: #121516;
    --dp-secondary: #7EE787;
    --dp-secondary-container: #E5FAE7;
    --dp-on-secondary-container: #2F6B35;
    --dp-secondary-fixed: #A4EEAA;
    --dp-on-secondary-fixed: #12310F;
    --dp-tertiary-fixed: #F1F2F3;
    --dp-on-tertiary-fixed: #121516;
    --dp-error: #F85149;
    --dp-on-error: #ffffff;
    --dp-on-error-container: #C6413A;
    --dp-error-container: #FEEDED;
    --dp-border-subtle: #E5E7EB;

    --dp-font-sans: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    --dp-font-mono: 'JetBrains Mono', ui-monospace, 'SF Mono', Consolas, monospace;

    /* Shared "content card" tokens — one fixed radius/shadow for every
       bordered white card across pages built on this layout. Reference
       these instead of hardcoding new values. */
    --dp-card-radius: 6px;
    --dp-card-shadow: none;
    --dp-page-section-gap: 16px;
    --dp-card-gap: 12px;
    --dp-card-content-padding: 16px;

    /* Standard body/content text size — matches Market/MarketIntelligence.vue's
       own body copy (.mi-story-card__body, .mi-analytics-sub, etc. are all
       0.8125rem), which is the app's reference page for typography. Use this
       for a page's primary readable content (paragraphs, table cell values,
       descriptions, form inputs, button labels) on every page built or
       edited going forward — keep smaller sizes only for genuinely
       secondary text (labels, eyebrows, captions, badges), matching
       --dp-label-md/--dp-caption above. */
    --dp-content-font-size: 0.8125rem;

    display: flex;
    min-height: 100vh;
    background: var(--dp-surface);
    font-family: var(--dp-font-sans);
    color: var(--dp-on-surface);
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    text-rendering: optimizeLegibility;
}

/* ── Typography tokens — one professional system sans-serif stack
   (dp-font-sans) instead of a display serif or a Google Fonts webfont,
   which reads as editorial/magazine rather than business software and
   carries a network-reliability risk. Numeric values use dp-mono
   separately, matching this app's convention of monospacing
   prices/stats for tabular alignment. ───────────────────────────────── */
.dp-shell .dp-display-lg { font-size: 26px; line-height: 33px; letter-spacing: -0.012em; font-weight: 800; margin: 0; }
/* Shared page-title scale: compact enough for a modern workspace while
   keeping clear hierarchy above section headings. */
.dp-shell .dp-display-md { font-size: 1.375rem; line-height: 1.25; letter-spacing: -0.02em; font-weight: 750; margin: 0 0 6px; }
.dp-shell .dp-headline-md { font-size: 17px; line-height: 25px; letter-spacing: -0.006em; font-weight: 700; margin: 0; }
.dp-shell .dp-headline-sm { font-size: 14px; line-height: 21px; letter-spacing: -0.003em; font-weight: 700; margin: 0; }
.dp-shell .dp-body-lg { font-size: 13.5px; line-height: 21px; font-weight: 500; letter-spacing: 0.001em; margin: 0; }
.dp-shell .dp-body-md { font-size: 13px; line-height: 20px; font-weight: 500; letter-spacing: 0.002em; margin: 0; }
.dp-shell .dp-label-md { font-size: 11.5px; line-height: 16px; letter-spacing: 0.05em; font-weight: 700; margin: 0; }
.dp-shell .dp-caption { font-size: 11px; line-height: 16px; font-weight: 600; letter-spacing: 0.008em; margin: 0; }
.dp-shell .dp-mono { font-family: var(--dp-font-mono); font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }

/* ── Content column ───────────────────────────────────────────────────── */
.dp-content { flex: 1; min-width: 0; }

.dp-header {
    position: sticky;
    top: 0;
    z-index: 10;
    height: 64px;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 12px;
    background: var(--dp-surface-container-lowest);
    box-shadow: 0 1px 3px rgba(15, 23, 42, .06);
}
.dp-header--flush { box-shadow: none; }
.dp-menu-btn.el-button { display: inline-flex; flex-shrink: 0; color: var(--dp-on-surface-variant); font-size: 20px; min-width: 40px; min-height: 40px; }

.dp-header__actions { display: flex; align-items: center; gap: 4px; margin-left: auto; padding-left: 0; }

.dp-ask-ai-btn.el-button {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 40px;
    width: 40px;
    padding: 0;
    margin-right: 4px;
    border: none;
    background: var(--dp-primary);
    color: var(--dp-on-primary);
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.02em;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.dp-ask-ai-btn.el-button:hover {
    background: var(--dp-primary);
    color: var(--dp-on-primary);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(39, 19, 16, 0.24);
}
.dp-ask-ai-btn.el-button .dp-ask-ai-btn__label { font-family: var(--dp-font-sans); }
.dp-ask-ai-btn.el-button .dp-ask-ai-btn__label { display: none; }
.dp-icon-btn { color: var(--dp-on-surface-variant); }
.dp-icon-btn:hover { color: var(--dp-on-surface); background: var(--dp-surface-container); }
.dp-icon-badge :deep(.el-badge__content) { background: var(--dp-error); border: 1.5px solid var(--dp-surface); font-family: var(--dp-font-mono); font-size: 10px; height: 16px; line-height: 16px; padding: 0 4px; }

.dp-avatar { background: var(--dp-primary); color: var(--dp-on-primary); flex-shrink: 0; }

.dp-account { display: flex; align-items: center; cursor: pointer; border-radius: 999px; transition: box-shadow 0.15s ease; }
.dp-account:hover { box-shadow: 0 0 0 3px #eeeeee; }

/* The dropdown popper teleports to <body>, outside .dp-shell, so its
   --dp-* custom properties (defined on .dp-shell) don't cascade in —
   literal hex from the same palette is used here instead. */
.dp-account-menu.el-dropdown__popper {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    border-radius: 10px;
    border: 1px solid #e2e2e2;
    box-shadow: 0 12px 32px rgba(39, 19, 16, 0.16);
    min-width: 220px;
}
.dp-account-menu .el-dropdown-menu { padding: 6px; }
.dp-account-menu__head { padding: 12px 14px 10px; border-bottom: 1px solid #eeeeee; margin-bottom: 4px; }
.dp-account-menu__head p:first-child { color: #1a1c1c; margin: 0 0 2px; }
.dp-account-menu__head p:last-child { color: #827472; margin: 0; text-transform: capitalize; }
.dp-account-menu .el-dropdown-menu__item {
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    color: #504442;
    padding: 9px 10px;
    gap: 10px;
}
.dp-account-menu .el-dropdown-menu__item:hover { background: #f3f3f3; color: #1a1c1c; }
.dp-account-menu .el-dropdown-menu__item.is-divided { border-top-color: #eeeeee; }
.dp-account-menu .el-dropdown-menu__item.is-divided:hover { color: #ba1a1a; background: #ffdad6; }

/* Notifications popover — same teleport-to-<body> caveat as the account
   menu above, so literal hex from the dp palette is used instead of
   var(--dp-*). Structure/behavior mirrors AppLayout.vue's notif-menu
   exactly (real unread state, mark-all-read, per-item read+navigate). */
.dp-notif-popover.el-popover.el-popper {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    border-radius: 10px;
    border: 1px solid #e2e2e2;
    box-shadow: 0 12px 32px rgba(39, 19, 16, 0.16);
    padding: 12px;
}
.dp-notif-menu__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-bottom: 8px;
    font-size: 13px;
    font-weight: 700;
    color: #1a1c1c;
}
.dp-notif-menu__list { border-top: 1px solid #eeeeee; }
.dp-notif-menu__item {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    width: 100%;
    border: 0;
    border-bottom: 1px solid #eeeeee;
    background: transparent;
    padding: 10px 0;
    text-align: left;
    cursor: pointer;
    transition: background 0.15s ease;
}
.dp-notif-menu__item:hover { background: #f3f3f3; }
.dp-notif-menu__item--unread { background: rgba(39, 19, 16, 0.05); }
.dp-notif-menu__item--unread:hover { background: rgba(39, 19, 16, 0.09); }
.dp-notif-menu__dot {
    flex-shrink: 0;
    width: 6px;
    height: 6px;
    margin-top: 6px;
    border-radius: 999px;
    background: transparent;
}
.dp-notif-menu__dot--on { background: #121611; }
.dp-notif-menu__body { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.dp-notif-menu__title { font-size: 14px; font-weight: 600; color: #1a1c1c; line-height: 1.4; }
.dp-notif-menu__text {
    font-size: 13px;
    color: #504442;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.dp-notif-menu__time { font-size: 12px; color: #625b59; margin-top: 1px; }
.dp-notif-menu__footer {
    display: block;
    margin-top: 4px;
    padding-top: 10px;
    border-top: 1px solid #eeeeee;
    font-size: 13px;
    font-weight: 600;
    color: #121611;
    text-align: center;
    text-decoration: none;
}
.dp-notif-menu__footer:hover { text-decoration: underline; }

.dp-main { width: 100%; min-width: 0; padding: 12px 12px 16px; display: flex; flex-direction: column; gap: var(--dp-page-section-gap); }

.dp-scrim {
    position: fixed;
    inset: 0;
    z-index: 35;
    background: rgba(26, 20, 18, 0.45);
    animation: dp-scrim-in 0.2s ease;
}
@keyframes dp-scrim-in { from { opacity: 0; } to { opacity: 1; } }

/* ── Tablet & mobile — sidebar becomes an off-canvas drawer instead of
   disappearing entirely, so nav stays reachable below the desktop
   breakpoint. Opened via the header's hamburger button. ────────────── */
.dp-shell .dp-icon-btn.el-button { min-width: 40px; min-height: 40px; }
.dp-shell .dp-display-md { font-size: 1.25rem; }

@media (max-width: 359.98px) {
    .dp-header { gap: 4px; }
    .dp-header__actions { gap: 0; }
    .dp-message-btn.el-button { display: none; }
}

@media (max-width: 479.98px) {
    .dp-header__search .dp-search__filter { display: none; }
}

@media (min-width: 768px) {
    .dp-header { height: 72px; padding: 0 24px; gap: 12px; }
    .dp-header__actions { gap: 12px; padding-left: 12px; }
    .dp-ask-ai-btn.el-button { width: auto; padding: 0 16px; }
    .dp-ask-ai-btn.el-button .dp-ask-ai-btn__label { display: inline; }
    .dp-main { padding: 20px 24px 32px; }
    .dp-shell .dp-display-md { font-size: 1.375rem; }
}

@media (min-width: 1280px) {
    .dp-shell { padding-left: 288px; }
    .dp-menu-btn.el-button { display: none; }
    .dp-header { height: 80px; padding: 0 24px; }
    .dp-header__actions { gap: 20px; padding-left: 24px; }
    .dp-main { padding: 24px 64px 48px; }
}
</style>
