<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import MainLayout from '@/Layouts/MainLayout.vue';
import {
    Check, Setting, ArrowRight, CircleCheck, CircleCheckFilled, Bell, Box, Wallet, ShoppingCart,
} from '@element-plus/icons-vue';

const props = defineProps({
    notifications: { type: Array, default: () => [] },
});
const activeFilter = ref('all');

/* ── Category presentation — labels/icons/colors for categories the backend
   actually emits today (orders, wallet); anything else falls back to a
   neutral, title-cased presentation rather than being invented. ────────── */
const CATEGORY_META = {
    orders: { label: 'Orders', icon: Box, bg: 'var(--dp-primary-container)', fg: 'var(--dp-on-primary-container)' },
    wallet: { label: 'Wallet', icon: Wallet, bg: 'var(--dp-secondary-container)', fg: 'var(--dp-on-secondary-container)' },
    purchase_requests: { label: 'Purchase Requests', icon: ShoppingCart, bg: 'var(--dp-tertiary-container, var(--dp-primary-container))', fg: 'var(--dp-on-tertiary-container, var(--dp-on-primary-container))' },
};

function categoryMeta(category) {
    if (CATEGORY_META[category]) return CATEGORY_META[category];
    const label = (category || 'general').replace(/[_.]/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
    return { label, icon: Bell, bg: 'var(--dp-surface-container-high)', fg: 'var(--dp-on-surface-variant)' };
}

function timeAgo(dateTime) {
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

function dateGroupOf(dateTime) {
    if (!dateTime) return 'earlier';
    const date = new Date(dateTime.replace(' ', 'T'));
    const now = new Date();
    const startOfDay = (d) => new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
    const diffDays = Math.round((startOfDay(now) - startOfDay(date)) / 86400000);
    if (diffDays <= 0) return 'today';
    if (diffDays === 1) return 'yesterday';
    if (diffDays <= 7) return 'week';
    return 'older';
}

const GROUP_ORDER = ['today', 'yesterday', 'week', 'older'];
const GROUP_LABEL = { today: 'Today', yesterday: 'Yesterday', week: 'Previous 7 days', older: 'Older' };

const unreadCount = computed(() => props.notifications.filter((n) => !n.is_read).length);
const filterOptions = computed(() => [
    { id: 'all', label: 'All', count: props.notifications.length },
    { id: 'unread', label: 'Unread', count: unreadCount.value },
]);
const filteredNotifications = computed(() => activeFilter.value === 'unread'
    ? props.notifications.filter((notification) => !notification.is_read)
    : props.notifications);

const groupedNotifications = computed(() => {
    const groups = new Map();
    filteredNotifications.value.forEach((n) => {
        const key = dateGroupOf(n.created_at);
        if (!groups.has(key)) groups.set(key, []);
        groups.get(key).push(n);
    });
    return GROUP_ORDER
        .filter((key) => groups.has(key))
        .map((key) => ({ key, label: GROUP_LABEL[key], items: groups.get(key) }));
});

function markRead(notification) {
    if (notification.is_read) return;
    router.patch(route('notifications.read', notification.id), {}, { preserveScroll: true, preserveState: true });
}

function markAllRead() {
    if (unreadCount.value === 0) return;
    router.post(route('notifications.read-all'), {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => ElNotification({ title: 'All Caught Up', message: 'Every notification has been marked as read.', type: 'success', duration: 3000, offset: 84 }),
    });
}

function openAction(notification) {
    if (!notification.is_read) {
        router.patch(route('notifications.read', notification.id), {}, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                if (notification.action_url) router.visit(notification.action_url);
            },
        });
        return;
    }
    if (notification.action_url) router.visit(notification.action_url);
}
</script>

<template>
    <MainLayout title="Notifications">
        <div class="np-page">
            <div class="np-header">
                <div class="np-header__text">
                    <h1 class="np-title">Notifications</h1>
                    <p class="np-subtitle">Updates about your coffee activity and account.</p>
                </div>
                <div class="np-header__actions">
                    <button type="button" class="np-btn" :disabled="unreadCount === 0" @click="markAllRead">
                        <el-icon :size="16" color="var(--dp-primary)"><Check /></el-icon> Mark all as read
                    </button>
                    <Link :href="route('settings.index')" class="np-btn np-btn--ghost">
                        <el-icon :size="16"><Setting /></el-icon> Notification Settings
                    </Link>
                </div>
            </div>

            <section class="np-inbox" aria-label="Notification inbox">
                <div class="np-inbox__toolbar">
                    <div class="np-inbox__heading">
                        <h2>Inbox</h2>
                        <span>{{ unreadCount }} unread</span>
                    </div>
                    <div class="np-filters" role="tablist" aria-label="Filter notifications">
                        <button
                            v-for="filter in filterOptions"
                            :key="filter.id"
                            type="button"
                            role="tab"
                            class="np-filter"
                            :class="{ 'is-active': activeFilter === filter.id }"
                            :aria-selected="activeFilter === filter.id"
                            @click="activeFilter = filter.id"
                        >
                            {{ filter.label }} <span>{{ filter.count }}</span>
                        </button>
                    </div>
                </div>

                <div class="np-feed">
                    <section v-for="group in groupedNotifications" :key="group.key" class="np-group">
                        <div class="np-group__head">
                            <span class="np-group__label">{{ group.label }}</span>
                            <span class="np-group__badge">{{ group.items.length }}</span>
                        </div>
                        <div class="np-list">
                            <article
                                v-for="notification in group.items"
                                :key="notification.id"
                                class="np-item"
                                :class="{ 'np-item--read': notification.is_read, 'np-item--unread': !notification.is_read }"
                            >
                                <span class="np-item__icon" :style="{ background: categoryMeta(notification.category).bg, color: categoryMeta(notification.category).fg }">
                                    <el-icon :size="18"><component :is="categoryMeta(notification.category).icon" /></el-icon>
                                </span>
                                <div class="np-item__body">
                                    <div class="np-item__top">
                                        <div class="np-item__titlewrap">
                                            <span v-if="!notification.is_read" class="np-item__unread-dot" aria-label="Unread" />
                                            <h3 class="np-item__title" :class="{ 'np-item__title--unread': !notification.is_read }">{{ notification.title }}</h3>
                                            <span v-if="notification.priority === 'high'" class="np-badge np-badge--urgent">Action required</span>
                                        </div>
                                        <time class="np-item__time" :datetime="notification.created_at" :title="notification.created_at ? new Date(notification.created_at.replace(' ', 'T')).toLocaleString() : ''">{{ timeAgo(notification.created_at) }}</time>
                                    </div>
                                    <p v-if="notification.body" class="np-item__text">{{ notification.body }}</p>
                                    <div class="np-item__footer">
                                        <span class="np-badge np-badge--category">
                                            <el-icon :size="12"><component :is="categoryMeta(notification.category).icon" /></el-icon>
                                            {{ categoryMeta(notification.category).label }}
                                        </span>
                                        <div class="np-item__actions">
                                            <button v-if="notification.action_url" type="button" class="np-cta" @click="openAction(notification)">
                                                Open <el-icon :size="13"><ArrowRight /></el-icon>
                                            </button>
                                            <button v-if="!notification.is_read" type="button" class="np-read-action" @click="markRead(notification)">
                                                <el-icon :size="14"><CircleCheckFilled /></el-icon> Mark as read
                                            </button>
                                            <span v-else class="np-read-state"><el-icon :size="14"><CircleCheck /></el-icon> Read</span>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </section>

                    <div v-if="groupedNotifications.length === 0" class="np-empty">
                        <div class="np-empty__icon"><el-icon :size="26"><CircleCheck /></el-icon></div>
                        <h3 class="np-empty__title">{{ activeFilter === 'unread' ? 'You have no unread notifications' : 'No notifications yet' }}</h3>
                        <p class="np-empty__text">{{ activeFilter === 'unread' ? 'You are all caught up.' : 'Updates about your coffee activity and account will appear here.' }}</p>
                    </div>
                </div>
            </section>
        </div>
    </MainLayout>
</template>

<style scoped>
.np-page { display: flex; flex-direction: column; gap: 16px; padding-bottom: 24px; }
.np-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.np-title { margin: 0; color: var(--dp-on-surface); font-size: 1.5rem; font-weight: 750; letter-spacing: -.02em; }
.np-subtitle { max-width: 40rem; margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: 14px; line-height: 1.45; }
.np-header__actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.np-btn { display: inline-flex; height: 34px; align-items: center; gap: 7px; padding: 0 11px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font-size: 12px; font-weight: 650; cursor: pointer; white-space: nowrap; text-decoration: none; }
.np-btn:hover:not(:disabled) { background: var(--dp-surface-container-low); border-color: var(--dp-outline); }
.np-btn:disabled { opacity: .5; cursor: default; }

.np-inbox { overflow: hidden; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-lowest); }
.np-inbox__toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; border-bottom: 1px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); flex-wrap: wrap; }
.np-inbox__heading { display: flex; align-items: baseline; gap: 9px; }
.np-inbox__heading h2 { margin: 0; color: var(--dp-on-surface); font-size: 14px; font-weight: 750; }
.np-inbox__heading > span { color: var(--dp-on-surface-variant); font-size: 11px; }
.np-filters { display: inline-flex; align-items: center; gap: 3px; padding: 3px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.np-filter { display: inline-flex; min-height: 28px; align-items: center; gap: 6px; padding: 0 9px; border: 0; border-radius: 6px; background: transparent; color: var(--dp-on-surface-variant); font: 650 11px/1 var(--dp-font-sans); cursor: pointer; }
.np-filter:hover:not(.is-active) { background: var(--dp-surface-container-low); color: var(--dp-on-surface); }
.np-filter.is-active { background: #000; color: #fff; }
.np-filter span { min-width: 18px; padding: 3px 5px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font: 700 10px/1 var(--dp-font-mono); text-align: center; }
.np-filter.is-active span { background: rgb(255 255 255 / 18%); color: #fff; }
.np-feed { display: flex; flex-direction: column; gap: 0; }
.np-group + .np-group { border-top: 1px solid var(--dp-outline-variant); }
.np-group__head { display: flex; align-items: center; gap: 7px; padding: 11px 15px 7px; }
.np-group__label { color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 750; letter-spacing: .04em; text-transform: uppercase; }
.np-group__badge { min-width: 19px; padding: 2px 5px; border-radius: 999px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font: 700 10px/1.2 var(--dp-font-mono); text-align: center; }
.np-list { display: flex; flex-direction: column; padding: 0 10px 8px; }
.np-item { display: flex; align-items: flex-start; gap: 11px; padding: 12px 10px; border-bottom: 1px solid var(--dp-outline-variant); border-left: 3px solid transparent; }
.np-item:last-child { border-bottom: 0; }
.np-item--unread { border-left-color: var(--dp-primary); background: var(--dp-surface-container-low); }
.np-item__icon { display: flex; width: 34px; height: 34px; flex: 0 0 34px; align-items: center; justify-content: center; border-radius: 8px; }
.np-item__body { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 6px; }
.np-item__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px 14px; flex-wrap: wrap; }
.np-item__titlewrap { display: flex; min-width: 0; align-items: center; gap: 7px; flex-wrap: wrap; }
.np-item__unread-dot { width: 7px; height: 7px; flex: 0 0 7px; border-radius: 50%; background: var(--dp-primary); }
.np-item__title { margin: 0; color: var(--dp-on-surface); font-size: 13px; font-weight: 550; line-height: 1.35; }
.np-item__title--unread { font-weight: 750; }
.np-item__time { flex: 0 0 auto; color: var(--dp-on-surface-variant); font-size: 11px; white-space: nowrap; }
.np-badge { display: inline-flex; align-items: center; gap: 4px; padding: 3px 7px; border-radius: 5px; font-size: 10px; font-weight: 700; line-height: 1.2; }
.np-badge--urgent { background: var(--dp-error-container); color: var(--dp-on-error-container); }
.np-badge--category { background: var(--dp-surface-container); color: var(--dp-on-surface-variant); font-weight: 600; }
.np-item__text { margin: 0; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.5; overflow-wrap: anywhere; }
.np-item__footer { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.np-item__actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.np-cta, .np-read-action { display: inline-flex; height: 27px; align-items: center; gap: 5px; padding: 0 8px; border: 1px solid var(--dp-outline-variant); border-radius: 6px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font: 650 11px/1 var(--dp-font-sans); cursor: pointer; }
.np-cta:hover, .np-read-action:hover { border-color: var(--dp-primary); color: var(--dp-primary); }
.np-read-state { display: inline-flex; align-items: center; gap: 4px; color: var(--dp-on-surface-variant); font-size: 11px; }
.np-empty { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 42px 20px; text-align: center; }
.np-empty__icon { display: grid; width: 44px; height: 44px; place-items: center; margin-bottom: 2px; border: 1px solid var(--dp-outline-variant); border-radius: 10px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); }
.np-empty__title { margin: 0; color: var(--dp-on-surface); font-size: 14px; font-weight: 700; }
.np-empty__text { max-width: 26rem; margin: 0; color: var(--dp-on-surface-variant); font-size: 12px; line-height: 1.5; }

@media (max-width: 640px) {
    .np-page { gap: 12px; }
    .np-header { align-items: flex-start; }
    .np-header__actions { width: 100%; }
    .np-btn { flex: 1; justify-content: center; }
    .np-inbox__toolbar { align-items: flex-start; }
    .np-item { gap: 8px; padding: 10px 7px; }
    .np-item__icon { width: 30px; height: 30px; flex-basis: 30px; }
    .np-item__footer { align-items: flex-start; }
    .np-item__actions { width: 100%; }
}
</style>
