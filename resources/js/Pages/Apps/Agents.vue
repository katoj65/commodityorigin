<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import {
    CircleCheck, Close, Connection, Download, Grid, Plus, Setting, StarFilled,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import { resolveIcon } from '@/utils/icon';

const props = defineProps({
    agents: { type: Array, default: () => [] },
    subscribedAgentIds: { type: Array, default: () => [] },
    canCreateAgent: { type: Boolean, default: false },
});

function notify(title, message) {
    ElNotification({ title, message, type: 'success', duration: 3200, offset: 84 });
}

const isSubscribed = (agentId) => props.subscribedAgentIds.includes(agentId);

const toneFor = () => 'emerald';

function formatType(type) {
    if (!type) return 'General';
    return String(type).replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

function formatCategory(type) {
    return formatType(type).replace(/\s+Agent$/i, '');
}

/* ── My Apps table (real subscriptions) ───────────────────────────────── */
const myApps = computed(() => props.agents.filter((a) => isSubscribed(a.id)));
const activeView = ref('discover');
const availableApps = computed(() => props.agents.length - myApps.value.length);
const categoryTabs = computed(() => {
    const categories = new Map();
    for (const app of props.agents) {
        if (!app.agent_type) continue;
        categories.set(app.agent_type, (categories.get(app.agent_type) || 0) + 1);
    }
    return [...categories.entries()]
        .sort(([first], [second]) => first.localeCompare(second))
        .map(([type, count]) => ({ type, label: formatCategory(type), count, key: `category:${type}` }));
});
const visibleApps = computed(() => {
    if (activeView.value === 'available') return props.agents.filter((app) => !isSubscribed(app.id));
    if (activeView.value.startsWith('category:')) {
        const type = activeView.value.slice('category:'.length);
        return props.agents.filter((app) => app.agent_type === type);
    }
    return props.agents;
});
const viewTitle = computed(() => {
    if (activeView.value === 'available') return 'Available to add';
    if (activeView.value.startsWith('category:')) return formatCategory(activeView.value.slice('category:'.length));
    return 'All Apps & Modules';
});
const categoryCount = computed(() => new Set(props.agents.map((app) => app.agent_type).filter(Boolean)).size);
const functionCount = computed(() => props.agents.reduce((count, app) => count + (app.functions?.length || 0), 0));
const summaryStats = computed(() => [
    { label: 'Apps in directory', value: props.agents.length, detail: 'Available Bean Origin tools', icon: Grid },
    { label: 'My apps', value: myApps.value.length, detail: 'Added to your workspace', icon: StarFilled },
    { label: 'Available to add', value: availableApps.value, detail: 'Not yet in your workspace', icon: Download },
    { label: 'App functions', value: functionCount.value, detail: `${categoryCount.value} app categories`, icon: Setting },
]);

/* ── Subscribe / unsubscribe (real) ────────────────────────────────────── */
const subscribing = ref(null);

function toggleSubscription(agent) {
    subscribing.value = agent.id;
    const wasSubscribed = isSubscribed(agent.id);
    const options = {
        preserveScroll: true,
        onSuccess: () => notify(wasSubscribed ? 'App removed' : 'App added', wasSubscribed
            ? `${agent.name} was removed from your workspace.`
            : `${agent.name} was added to your workspace.`),
        onFinish: () => { subscribing.value = null; },
    };

    if (isSubscribed(agent.id)) {
        router.delete(route('agent.unsubscribe', agent.id), options);
    } else {
        router.post(route('agent.subscribe', agent.id), {}, options);
    }
}

/* ── Details modal (real agent + real functions) ──────────────────────── */
const detailsOpen = ref(false);
const detailsApp = ref(null);

function openDetails(app) {
    detailsApp.value = app;
    detailsOpen.value = true;
}

/* An agent's `route` column is where the app itself actually launches —
   set by an admin when creating/editing it. If present, that takes
   priority for every user. Admins with no route set fall back to the
   per-agent management page (agent.show — Gate-checked admin-only,
   since it's an edit/delete/functions-CRUD screen, not a general "app"
   view). Everyone else with no route falls back to the details modal
   (description + real functions + subscribe). */
function handleAppClick(app) {
    if (app.route) {
        if (/^https?:\/\//i.test(app.route)) {
            window.open(app.route, '_blank', 'noopener');
        } else {
            router.visit(app.route);
        }
        return;
    }
    if (props.canCreateAgent) {
        router.visit(route('agent.show', app.id));
        return;
    }
    openDetails(app);
}

/* ── Install (subscribe) confirmation modal ───────────────────────────── */
const installOpen = ref(false);
const installApp = ref(null);

function openInstall(app) {
    installApp.value = app;
    installOpen.value = true;
}

function confirmInstall() {
    toggleSubscription(installApp.value);
    installOpen.value = false;
}

/* ── Create Agent modal (admin only, real) ────────────────────────────── */
const createDialogOpen = ref(false);

const createForm = useForm({
    name: '', icon: '', agent_type: '', action: '', route: '', status: 'pending', description: '',
});

function openCreateDialog() {
    createForm.reset();
    createForm.clearErrors();
    createDialogOpen.value = true;
}

function submitCreateAgent() {
    createForm.post(route('apps.store'), {
        preserveScroll: true,
        onSuccess: () => {
            createDialogOpen.value = false;
            notify('Agent created', 'The new agent is available in the Apps directory.');
        },
    });
}
</script>

<template>
    <MainLayout title="Apps">
        <Head title="Apps" />

        <div class="ap-page">
            <!-- ── Header ──────────────────────────────────────────────── -->
            <div class="ap-header">
                <div class="ap-header__text">
                    <h1 class="ap-title">Apps</h1>
                    <p class="ap-subtitle">Extend your Bean Origin workspace with specialized tools for coffee trading, operations, intelligence, and business management.</p>
                </div>
            </div>

            <nav class="ap-tabs" aria-label="Apps workspace views" role="tablist">
                <div class="ap-tabs__links">
                    <button type="button" role="tab" :aria-selected="activeView === 'discover'" class="ap-tab" :class="{ 'is-active': activeView === 'discover' }" @click="activeView = 'discover'">
                        <el-icon><Connection /></el-icon> Discover <span>{{ agents.length }}</span>
                    </button>
                    <button type="button" role="tab" :aria-selected="activeView === 'mine'" class="ap-tab" :class="{ 'is-active': activeView === 'mine' }" @click="activeView = 'mine'">
                        <el-icon><StarFilled /></el-icon> My Apps <span>{{ myApps.length }}</span>
                    </button>
                    <button type="button" role="tab" :aria-selected="activeView === 'available'" class="ap-tab" :class="{ 'is-active': activeView === 'available' }" @click="activeView = 'available'">
                        <el-icon><Download /></el-icon> Available <span>{{ availableApps }}</span>
                    </button>
                    <button v-for="category in categoryTabs" :key="category.key" type="button" role="tab" :aria-selected="activeView === category.key" class="ap-tab" :class="{ 'is-active': activeView === category.key }" @click="activeView = category.key">
                        <el-icon><Grid /></el-icon> {{ category.label }} <span>{{ category.count }}</span>
                    </button>
                </div>
                <el-button v-if="canCreateAgent" size="small" type="primary" class="ap-tabs__action" @click="openCreateDialog">
                    <el-icon><Plus /></el-icon> New
                </el-button>
            </nav>

            <section class="ap-stats" aria-label="Apps summary">
                <article v-for="stat in summaryStats" :key="stat.label" class="ap-stat">
                    <span class="ap-stat__icon"><el-icon><component :is="stat.icon" /></el-icon></span>
                    <div class="ap-stat__content">
                        <div class="ap-stat__main">
                            <span class="ap-stat__label">{{ stat.label }}</span>
                            <strong>{{ stat.value }}</strong>
                        </div>
                        <small>{{ stat.detail }}</small>
                    </div>
                </article>
            </section>

            <!-- ── All Apps & Modules ──────────────────────────────────── -->
            <section v-if="activeView !== 'mine'" class="ap-section">
                <div class="ap-section__head">
                    <h2 class="ap-section__title">{{ viewTitle }} <span class="ap-section__badge">{{ visibleApps.length }} APPS</span></h2>
                </div>
                <div v-if="visibleApps.length" class="ap-grid">
                    <div v-for="app in visibleApps" :key="app.id" class="ap-tile" @click="handleAppClick(app)">
                        <div class="ap-tile__top">
                            <div class="ap-app-icon" :class="`ap-app-icon--${toneFor(app.id)}`"><el-icon><component :is="resolveIcon(app.icon)" /></el-icon></div>
                            <div class="ap-tile__id">
                                <h4 class="ap-tile__name">{{ app.name }}</h4>
                                <p class="ap-tile__cat">{{ formatType(app.agent_type) }}</p>
                            </div>
                        </div>
                        <p class="ap-tile__desc">{{ app.description || 'No description provided yet.' }}</p>
                        <div class="ap-tile__footer">
                            <span class="ap-badge" :class="isSubscribed(app.id) ? 'ap-badge--active' : 'ap-badge--available'">{{ isSubscribed(app.id) ? 'Active' : 'Available' }}</span>
                            <button v-if="isSubscribed(app.id)" type="button" class="ap-btn ap-btn--outline ap-btn--sm" :disabled="subscribing === app.id" @click.stop="toggleSubscription(app)">
                                {{ subscribing === app.id ? 'Removing…' : 'Unsubscribe' }}
                            </button>
                            <button v-else type="button" class="ap-btn ap-btn--primary ap-btn--sm" @click.stop="openInstall(app)">Install</button>
                        </div>
                    </div>
                </div>
                <p v-else class="ap-no-results">{{ activeView === 'available' ? 'All listed apps are already in your workspace.' : 'No apps available yet.' }}</p>
            </section>

            <!-- ── My Apps ─────────────────────────────────────────────── -->
            <section v-else id="my-apps" class="ap-section">
                <div class="ap-section__head">
                    <h2 class="ap-section__title">My Apps <span class="ap-section__badge">{{ myApps.length }} ACTIVE IN WORKSPACE</span></h2>
                </div>
                <div v-if="myApps.length" class="ap-table-card">
                    <table class="ap-table">
                        <thead>
                            <tr>
                                <th>Application</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Functions</th>
                                <th class="ap-table__end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="app in myApps" :key="app.id" class="ap-table__row" @click="handleAppClick(app)">
                                <td>
                                    <div class="ap-table__app">
                                        <div class="ap-app-icon ap-app-icon--sm" :class="`ap-app-icon--${toneFor(app.id)}`"><el-icon><component :is="resolveIcon(app.icon)" /></el-icon></div>
                                        <div>
                                            <div class="ap-table__app-name">{{ app.name }}</div>
                                            <div class="ap-table__app-desc">{{ app.description || 'No description provided yet.' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="ap-mono">{{ formatType(app.agent_type) }}</td>
                                <td><span class="ap-badge ap-badge--active">Active</span></td>
                                <td class="ap-mono">{{ app.functions?.length || 0 }} function{{ app.functions?.length === 1 ? '' : 's' }}</td>
                                <td class="ap-table__end">
                                    <button type="button" class="ap-btn ap-btn--outline ap-btn--sm" @click.stop="openDetails(app)">Details</button>
                                    <button type="button" class="ap-btn ap-btn--outline ap-btn--sm ap-btn--icon-only" title="Unsubscribe" :disabled="subscribing === app.id" @click.stop="toggleSubscription(app)"><el-icon><Setting /></el-icon></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="myApps.length" class="ap-mobile-apps">
                    <article v-for="app in myApps" :key="app.id" class="ap-mobile-app">
                        <div class="ap-mobile-app__top">
                            <div class="ap-app-icon ap-app-icon--sm" :class="`ap-app-icon--${toneFor(app.id)}`"><el-icon><component :is="resolveIcon(app.icon)" /></el-icon></div>
                            <div class="ap-mobile-app__identity">
                                <strong>{{ app.name }}</strong>
                                <small>{{ formatType(app.agent_type) }}</small>
                            </div>
                            <span class="ap-badge ap-badge--active">Active</span>
                        </div>
                        <p class="ap-mobile-app__description">{{ app.description || 'No description provided yet.' }}</p>
                        <div class="ap-mobile-app__footer">
                            <span>{{ app.functions?.length || 0 }} function{{ app.functions?.length === 1 ? '' : 's' }}</span>
                            <div>
                                <button type="button" class="ap-btn ap-btn--outline ap-btn--sm" @click="openDetails(app)">Details</button>
                                <button type="button" class="ap-btn ap-btn--outline ap-btn--sm" :disabled="subscribing === app.id" @click="toggleSubscription(app)">
                                    {{ subscribing === app.id ? 'Removing…' : 'Remove' }}
                                </button>
                            </div>
                        </div>
                    </article>
                </div>
                <div v-else class="ap-empty">
                    <el-icon :size="22"><StarFilled /></el-icon>
                    <p>You haven't added any apps to your workspace yet.</p>
                </div>
            </section>

        </div>

        <!-- ── App Details Modal ───────────────────────────────────────── -->
        <el-dialog v-model="detailsOpen" width="min(600px, calc(100vw - 2rem))" align-center destroy-on-close :close-on-click-modal="false" :show-close="false" class="ap-modal">
            <template v-if="detailsApp" #header>
                <div class="ap-details-head">
                    <div class="ap-details-head__icon" :class="`ap-app-icon--${toneFor(detailsApp.id)}`">
                        <el-icon :size="22"><component :is="resolveIcon(detailsApp.icon)" /></el-icon>
                    </div>
                    <div class="ap-details-head__text">
                        <div class="ap-details-head__eyebrow">{{ formatType(detailsApp.agent_type) }}</div>
                        <div class="ap-details-head__title-row">
                            <h3 class="ap-details-head__title">{{ detailsApp.name }}</h3>
                            <span class="ap-badge" :class="isSubscribed(detailsApp.id) ? 'ap-badge--active' : 'ap-badge--available'">{{ isSubscribed(detailsApp.id) ? 'Active' : 'Available' }}</span>
                        </div>
                    </div>
                    <button type="button" class="ap-details-head__close" aria-label="Close" @click="detailsOpen = false">
                        <el-icon :size="14"><Close /></el-icon>
                    </button>
                </div>
            </template>

            <div v-if="detailsApp" class="ap-details">
                <section class="ap-details__section">
                    <h4 class="ap-details__label">What this app does</h4>
                    <p class="ap-details__desc">{{ detailsApp.description || 'No description provided yet.' }}</p>
                </section>

                <section class="ap-details__section">
                    <h4 class="ap-details__label">
                        Key Features
                        <span v-if="detailsApp.functions?.length" class="ap-details__count">{{ detailsApp.functions.length }}</span>
                    </h4>
                    <div v-if="detailsApp.functions?.length" class="ap-feature-list">
                        <div v-for="fn in detailsApp.functions" :key="fn.id" class="ap-feature-row">
                            <div class="ap-feature-row__icon"><el-icon :size="15"><component :is="resolveIcon(fn.icon)" /></el-icon></div>
                            <div class="ap-feature-row__text">
                                <span>{{ fn.name }}</span>
                                <small v-if="fn.description">{{ fn.description }}</small>
                            </div>
                        </div>
                    </div>
                    <p v-else class="ap-details__empty">No functions configured for this app yet.</p>
                </section>

                <div class="ap-details__foot">
                    <Link v-if="canCreateAgent" :href="route('agent.show', detailsApp.id)" class="ap-btn ap-btn--outline"><el-icon><Setting /></el-icon> Manage Agent</Link>
                    <button
                        type="button"
                        class="ap-btn"
                        :class="isSubscribed(detailsApp.id) ? 'ap-btn--outline' : 'ap-btn--primary'"
                        :disabled="subscribing === detailsApp.id"
                        @click="toggleSubscription(detailsApp)"
                    >
                        {{ isSubscribed(detailsApp.id) ? 'Unsubscribe' : 'Add to Workspace' }}
                    </button>
                </div>
            </div>
        </el-dialog>

        <!-- ── Install (subscribe) Modal ───────────────────────────────── -->
        <el-dialog v-model="installOpen" width="min(460px, calc(100vw - 2rem))" align-center destroy-on-close class="ap-modal">
            <template #header>
                <div class="ap-modal__head">
                    <div class="ap-modal__head-icon"><el-icon :size="18"><Connection /></el-icon></div>
                    <div class="ap-modal__head-text">
                        <div class="ap-modal__title">Add Tool to Workspace?</div>
                    </div>
                </div>
            </template>

            <div v-if="installApp" class="ap-install">
                <div class="ap-install__id">
                    <div class="ap-app-icon" :class="`ap-app-icon--${toneFor(installApp.id)}`"><el-icon :size="20"><component :is="resolveIcon(installApp.icon)" /></el-icon></div>
                    <div>
                        <div class="ap-install__name">{{ installApp.name }}</div>
                        <div class="ap-install__cat">{{ formatType(installApp.agent_type).toUpperCase() }}</div>
                    </div>
                </div>
                <p class="ap-install__summary">Adding this tool grants it permission to process relevant commercial data in your workspace.</p>

                <template v-if="installApp.functions?.length">
                    <div class="ap-details__label">This app will be able to:</div>
                    <div class="ap-details__perms">
                        <div v-for="fn in installApp.functions" :key="fn.id" class="ap-details__perm"><el-icon><CircleCheck /></el-icon> {{ fn.name }}</div>
                    </div>
                </template>

                <div class="ap-install__note"><el-icon><CircleCheck /></el-icon> You can remove this app from your workspace anytime.</div>
            </div>

            <template #footer>
                <div class="ap-modal__footer">
                    <button type="button" class="ap-btn ap-btn--primary" :disabled="subscribing === installApp?.id" @click="confirmInstall">
                        <el-icon><Download /></el-icon> Add to Workspace
                    </button>
                </div>
            </template>
        </el-dialog>

        <!-- ── Create Agent modal (admin only) ─────────────────────────── -->
        <el-dialog v-model="createDialogOpen" width="50%" align-center class="ap-modal">
            <template #header>
                <div class="ap-modal__head">
                    <div class="ap-modal__head-icon"><el-icon :size="18"><Plus /></el-icon></div>
                    <div class="ap-modal__head-text">
                        <div class="ap-modal__eyebrow">Automation</div>
                        <div class="ap-modal__title">Create Agent</div>
                    </div>
                </div>
            </template>

            <form class="ap-create-form" @submit.prevent="submitCreateAgent">
                <div class="ap-field-row">
                    <div class="ap-field">
                        <label class="ap-field__label">Name</label>
                        <el-input v-model="createForm.name" placeholder="e.g. Farmer Agent" class="ap-input" :class="{ 'ap-input--error': createForm.errors.name }" />
                        <span v-if="createForm.errors.name" class="ap-field__error">{{ createForm.errors.name }}</span>
                    </div>
                    <div class="ap-field">
                        <label class="ap-field__label">Icon <span class="ap-field__optional">(Element Plus icon name)</span></label>
                        <el-input v-model="createForm.icon" placeholder="e.g. Cherry" class="ap-input" :class="{ 'ap-input--error': createForm.errors.icon }" />
                        <span v-if="createForm.errors.icon" class="ap-field__error">{{ createForm.errors.icon }}</span>
                    </div>
                </div>

                <div class="ap-field-row">
                    <div class="ap-field">
                        <label class="ap-field__label">Agent Type <span class="ap-field__optional">(unique slug)</span></label>
                        <el-input v-model="createForm.agent_type" placeholder="e.g. roaster_agent" class="ap-input" :class="{ 'ap-input--error': createForm.errors.agent_type }" />
                        <span v-if="createForm.errors.agent_type" class="ap-field__error">{{ createForm.errors.agent_type }}</span>
                    </div>
                    <div class="ap-field">
                        <label class="ap-field__label">Action</label>
                        <el-input v-model="createForm.action" placeholder="e.g. match_roast_profile" class="ap-input" :class="{ 'ap-input--error': createForm.errors.action }" />
                        <span v-if="createForm.errors.action" class="ap-field__error">{{ createForm.errors.action }}</span>
                    </div>
                </div>

                <div class="ap-field">
                    <label class="ap-field__label">Route <span class="ap-field__optional">(optional — where the app opens, e.g. /lot or https://…)</span></label>
                    <el-input v-model="createForm.route" placeholder="e.g. /lot" class="ap-input" :class="{ 'ap-input--error': createForm.errors.route }" />
                    <span v-if="createForm.errors.route" class="ap-field__error">{{ createForm.errors.route }}</span>
                </div>

                <div class="ap-field">
                    <label class="ap-field__label">Status</label>
                    <el-select v-model="createForm.status" placeholder="Select" style="width:100%" class="ap-input">
                        <el-option label="Pending" value="pending" />
                        <el-option label="Active" value="active" />
                        <el-option label="Success" value="success" />
                        <el-option label="Failed" value="failed" />
                    </el-select>
                </div>

                <div class="ap-field">
                    <label class="ap-field__label">Description <span class="ap-field__optional">(optional)</span></label>
                    <el-input v-model="createForm.description" type="textarea" :rows="3" placeholder="What does this agent do?" class="ap-input" />
                    <span v-if="createForm.errors.description" class="ap-field__error">{{ createForm.errors.description }}</span>
                </div>

                <div class="ap-create-footer">
                    <button type="submit" class="ap-btn ap-btn--primary" :disabled="createForm.processing">
                        <el-icon v-if="!createForm.processing"><Plus /></el-icon>
                        {{ createForm.processing ? 'Creating…' : 'Create Agent' }}
                    </button>
                </div>
            </form>
        </el-dialog>
    </MainLayout>
</template>

<style scoped>
.ap-page { min-width: 0; font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: var(--dp-page-section-gap, 16px); }

/* ── Header ──────────────────────────────────────────────────────────── */
.ap-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; flex-wrap: wrap; }
.ap-header__text { min-width: 0; }
.ap-title { font-size: 1.625rem; line-height: 1.2; font-weight: 800; letter-spacing: -0.015em; color: var(--dp-on-surface); margin: 0 0 5px; }
.ap-subtitle { font-size: .875rem; line-height: 1.45; color: var(--dp-on-surface-variant); margin: 0; max-width: 62ch; }

/* ── Workspace tabs and summary ──────────────────────────────────────── */
.ap-tabs { display: flex; min-height: 48px; min-width: 0; align-items: center; justify-content: space-between; gap: 10px; padding: 5px 8px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius, 10px); background: var(--dp-surface-container-low); }
.ap-tabs__links { display: flex; min-width: 0; flex: 1; align-items: center; gap: 3px; overflow-x: auto; scrollbar-width: none; }
.ap-tabs__links::-webkit-scrollbar { display: none; }
.ap-tab { display: inline-flex; min-width: max-content; min-height: 34px; flex: 0 0 auto; align-items: center; justify-content: flex-start; gap: 6px; padding: 0 9px; border: 0; border-radius: 7px; background: transparent; color: var(--dp-on-surface-variant); font: 650 .75rem var(--dp-font-sans); white-space: nowrap; cursor: pointer; transition: background .15s ease, color .15s ease; }
.ap-tab:hover { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.ap-tab.is-active { background: var(--dp-primary); color: var(--dp-on-primary); }
.ap-tab span { min-width: 20px; padding: 2px 6px; border-radius: 999px; background: color-mix(in srgb, currentColor 12%, transparent); font-family: var(--dp-font-mono); font-size: .6875rem; text-align: center; }
.ap-tabs__action { flex: 0 0 auto; }
.ap-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: var(--dp-card-gap, 12px); padding-bottom: 14px; border-bottom: 1px solid var(--dp-outline-variant); }
.ap-stat { min-width: 0; display: grid; grid-template-columns: 30px minmax(0, 1fr); align-items: center; gap: 9px; padding: 10px 12px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius, 10px); background: var(--dp-surface-container-lowest); }
.ap-stat__icon { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: .875rem; }
.ap-stat__content { min-width: 0; display: flex; flex-direction: column; gap: 3px; }
.ap-stat__main { display: flex; min-width: 0; align-items: baseline; justify-content: space-between; gap: 8px; }
.ap-stat__label { min-width: 0; color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 650; line-height: 1.2; }
.ap-stat__main strong { flex: 0 0 auto; color: var(--dp-on-surface); font-size: 1.0625rem; font-weight: 800; line-height: 1; }
.ap-stat__content small { color: var(--dp-on-surface-variant); font-size: .625rem; line-height: 1.3; }

/* ── Sections ────────────────────────────────────────────────────────── */
.ap-section { display: flex; min-width: 0; flex-direction: column; gap: 12px; }
.ap-section__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.ap-section__title { display: flex; align-items: center; gap: 8px; font-size: 16px; font-weight: 700; color: var(--dp-on-surface); letter-spacing: -0.2px; margin: 0; }
.ap-section__badge { font-family: var(--dp-font-mono); font-size: 10px; font-weight: 600; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); padding: 2px 7px; border-radius: 12px; }
.ap-section__desc { font-size: 13.5px; color: var(--dp-on-surface-variant); margin: -8px 0 0; }
.ap-section__note { font-size: 12px; color: var(--dp-on-surface-variant); }
.ap-no-results { font-size: 13px; color: var(--dp-on-surface-variant); margin: 0; }
.ap-mono { font-family: var(--dp-font-mono); font-size: 11.5px; color: var(--dp-on-surface-variant); }

/* ── App icon tones ──────────────────────────────────────────────────── */
.ap-app-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.ap-app-icon--sm { width: 34px; height: 34px; font-size: 16px; border-radius: 9px; }
.ap-app-icon--emerald { background: var(--dp-secondary-container); color: var(--dp-on-secondary-container); }

/* ── Badges ──────────────────────────────────────────────────────────── */
.ap-badge { display: inline-flex; align-items: center; gap: 6px; font-family: var(--dp-font-mono); font-size: 10.5px; font-weight: 600; padding: 3px 8px; border-radius: 4px; }
.ap-badge--active { background: var(--dp-secondary-container); color: var(--dp-on-secondary-container); }
.ap-badge--available { background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }

/* ── Grid tiles ──────────────────────────────────────────────────────── */
.ap-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; }
.ap-tile { display: flex; flex-direction: column; background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 10px; padding: 16px; cursor: pointer; transition: border-color .15s ease, box-shadow .15s ease; }
.ap-tile:hover { border-color: var(--dp-outline); }
.ap-tile__top { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 10px; }
.ap-tile__id { flex: 1; min-width: 0; }
.ap-tile__name { font-size: 14px; font-weight: 700; color: var(--dp-on-surface); margin: 0; }
.ap-tile__cat { font-family: var(--dp-font-mono); font-size: 10.5px; color: var(--dp-on-surface-variant); margin: 2px 0 0; }
.ap-tile__desc { font-size: 12.5px; color: var(--dp-on-surface-variant); line-height: 1.45; margin-bottom: 14px; min-height: 36px; }
.ap-tile__footer { display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--dp-outline-variant); padding-top: 10px; margin-top: auto; }

/* ── Buttons ─────────────────────────────────────────────────────────── */
.ap-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    height: 34px; padding: 0 14px; border-radius: 8px;
    font-size: 12.5px; font-weight: 600; border: 1px solid transparent;
    cursor: pointer; transition: opacity .12s ease, background .12s ease, border-color .12s ease, color .12s ease;
    text-decoration: none; white-space: nowrap;
}
.ap-btn--block { width: 100%; }
.ap-btn--sm { height: 28px; padding: 0 10px; font-size: 11.5px; }
.ap-btn--icon-only { width: 28px; padding: 0; }
.ap-btn--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.ap-btn--primary:hover:not(:disabled) { opacity: .88; }
.ap-btn--outline { background: var(--dp-surface-container-lowest); border-color: var(--dp-outline-variant); color: var(--dp-on-surface); }
.ap-btn--outline:hover:not(:disabled) { background: var(--dp-surface-container-low); }

/* Browser default focus rings render blue — replace with the app's own
   accent so keyboard focus stays visible without the mismatched color. */
.ap-btn:focus-visible,
.ap-details-head__close:focus-visible,
.ap-tile:focus-visible {
    outline: 2px solid var(--dp-primary);
    outline-offset: 2px;
}

/* ── My Apps table ───────────────────────────────────────────────────── */
.ap-table-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 10px; overflow: hidden; }
.ap-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.ap-table th { background: var(--dp-surface-container-low); border-bottom: 1px solid var(--dp-outline-variant); font-family: var(--dp-font-mono); font-size: 11px; font-weight: 600; color: var(--dp-on-surface-variant); text-transform: uppercase; letter-spacing: .5px; padding: 10px 18px; text-align: left; }
.ap-table td { padding: 12px 18px; border-bottom: 1px solid var(--dp-outline-variant); vertical-align: middle; }
.ap-table tr:last-child td { border-bottom: none; }
.ap-table__row { cursor: pointer; transition: background .12s ease; }
.ap-table__row:hover { background: var(--dp-surface-container-low); }
.ap-table__end { text-align: right; }
.ap-table__end .ap-btn { margin-left: 6px; }
.ap-table__app { display: flex; align-items: center; gap: 12px; }
.ap-table__app-name { font-weight: 700; color: var(--dp-on-surface); font-size: 13px; }
.ap-table__app-desc { font-size: 11px; color: var(--dp-on-surface-variant); margin-top: 1px; }
.ap-table__muted { font-size: 12px; color: var(--dp-on-surface-variant); }
.ap-table__scopes { font-size: 11.5px; color: var(--dp-primary); font-family: var(--dp-font-mono); }
.ap-mobile-apps { display: none; }

/* ── Empty state ─────────────────────────────────────────────────────── */
.ap-empty {
    display: flex; flex-direction: column; align-items: center; gap: 10px;
    padding: 40px 20px; background: var(--dp-surface-container-low); border: 1px solid var(--dp-outline-variant);
    border-radius: 10px; text-align: center; color: var(--dp-on-surface-variant);
}
.ap-empty p { font-size: 12.5px; margin: 0; }

/* ── Modals — el-dialog teleports its content to <body>, outside this
   component's DOM subtree (and outside .dp-shell, where --dp-* custom
   properties are defined), so those tokens don't cascade in here.
   Literal hex from the app's default palette is used instead, matching
   every other teleported dialog in this app. */
:deep(.el-dialog.ap-modal) { border-radius: 6px; padding: 0; overflow: hidden; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.18); font-family: var(--dp-font-sans); }
:deep(.el-dialog.ap-modal .el-dialog__header) { padding: 0; margin: 0; }
:deep(.el-dialog.ap-modal .el-dialog__body) { padding: 0; }
:deep(.el-dialog.ap-modal .el-dialog__footer) { padding: 0; }

.ap-modal__head { display: flex; align-items: center; gap: 12px; padding: 20px 24px; background: #fff; border-bottom: 1px solid #E5E7EB; }
.ap-modal__head-icon { width: 36px; height: 36px; border-radius: 6px; background: #F1F2F3; color: #121516; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.ap-modal__head-text { flex: 1; min-width: 0; }
.ap-modal__eyebrow { font-size: 0.625rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #6F7677; margin-bottom: 1px; }
.ap-modal__title { font-size: 1.0625rem; font-weight: 700; color: #121516; letter-spacing: -0.01em; }
.ap-modal__footer { display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; background: #F5F6F7; border-top: 1px solid #E5E7EB; }

/* ── Details modal — redesigned: hero-ish header (icon, title, live
   status pill, real close button), tonal feature cards instead of a
   plain bullet list. No gradients/decorative bars per standing feedback
   — spacing and tonal layering carry the "modern" feel instead. ──────── */
.ap-details-head { display: flex; align-items: flex-start; gap: 14px; padding: 22px 24px; background: #fff; border-bottom: 1px solid #F1F2F3; }
.ap-details-head__icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.ap-details-head__text { flex: 1; min-width: 0; }
.ap-details-head__eyebrow { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: #6F7677; margin-bottom: 4px; }
.ap-details-head__title-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.ap-details-head__title { font-size: 1.125rem; font-weight: 800; color: #121516; letter-spacing: -0.01em; margin: 0; }
.ap-details-head__close { width: 30px; height: 30px; border-radius: 8px; border: none; background: #F5F6F7; color: #6F7677; display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; transition: background .12s ease, color .12s ease; }
.ap-details-head__close:hover { background: #EDEFF0; color: #121516; }

.ap-details { padding: 22px 24px 24px; display: flex; flex-direction: column; gap: 22px; max-height: 68vh; overflow-y: auto; }
.ap-details__section { display: flex; flex-direction: column; gap: 10px; }
.ap-details__label { display: flex; align-items: center; gap: 8px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #6F7677; margin: 0; }
.ap-details__count { font-family: var(--dp-font-mono); font-size: 10px; font-weight: 700; background: #F1F2F3; color: #6F7677; padding: 1px 7px; border-radius: 999px; }
.ap-details__desc { font-size: 13.5px; color: #4B5457; line-height: 1.6; margin: 0; }
.ap-details__empty { font-size: 12.5px; color: #6F7677; background: #F5F6F7; border-radius: 10px; padding: 14px; text-align: center; margin: 0; }

.ap-feature-list { display: flex; flex-direction: column; gap: 6px; }
.ap-feature-row { display: flex; align-items: flex-start; gap: 12px; padding: 12px; border-radius: 10px; background: #F5F6F7; transition: background .12s ease; }
.ap-feature-row:hover { background: #F1F2F3; }
.ap-feature-row__icon { width: 30px; height: 30px; border-radius: 8px; background: #ECFDF5; color: #065F46; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.ap-feature-row__text { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.ap-feature-row__text span { font-size: 13px; font-weight: 700; color: #121516; }
.ap-feature-row__text small { font-size: 11.5px; color: #6F7677; line-height: 1.4; }

.ap-details__foot { display: flex; gap: 10px; border-top: 1px solid #E5E7EB; padding-top: 18px; }
.ap-details__foot .ap-btn { flex: 1; }

.ap-install { padding: 22px 24px; display: flex; flex-direction: column; gap: 4px; }
.ap-install__id { display: flex; align-items: center; gap: 12px; margin-bottom: 6px; }
.ap-install__name { font-weight: 800; font-size: 15px; color: #121516; }
.ap-install__cat { font-size: 11.5px; color: #6F7677; font-family: var(--dp-font-mono); }
.ap-install__summary { font-size: 13px; color: #4B5457; line-height: 1.45; margin: 0 0 4px; }
.ap-install__note { display: flex; align-items: center; gap: 8px; font-size: 11.5px; color: #4B5457; background: #F5F6F7; border: 1px solid #E5E7EB; border-radius: 8px; padding: 9px 12px; margin-top: 10px; }
.ap-install__note .el-icon { color: #065F46; }

.ap-create-form { padding: 20px 24px; display: flex; flex-direction: column; gap: 14px; max-height: 65vh; overflow-y: auto; }
.ap-create-footer { position: sticky; bottom: -20px; z-index: 1; display: flex; justify-content: flex-end; margin: 0 -24px -20px; padding: 14px 24px; background: #fff; border-top: 1px solid #E5E7EB; }
.ap-field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.ap-field { display: flex; flex-direction: column; gap: 5px; }
.ap-field__label { font-size: 12px; font-weight: 600; color: #121516; }
.ap-field__optional { font-weight: 400; color: #6F7677; }
.ap-field__error { font-size: 12px; font-weight: 500; color: #F85149; margin-top: 4px; display: block; }
.ap-input--error :deep(.el-input__wrapper),
.ap-input--error :deep(.el-textarea__inner) { box-shadow: 0 0 0 1.5px #F85149 inset !important; }
.ap-input :deep(.el-input__wrapper),
.ap-input :deep(.el-textarea__inner),
.ap-input :deep(.el-select__wrapper) { border-radius: 6px; box-shadow: 0 0 0 1px #E5E7EB inset; background: #F5F6F7; transition: box-shadow 120ms ease, background 120ms ease; }
.ap-input :deep(.el-input__wrapper:hover),
.ap-input :deep(.el-textarea__inner:hover),
.ap-input :deep(.el-select__wrapper:hover) { background: #fff; box-shadow: 0 0 0 1px #E5E7EB inset; }
.ap-input :deep(.el-input__wrapper.is-focus),
.ap-input :deep(.el-textarea__inner:focus),
.ap-input :deep(.el-select__wrapper.is-focused) { background: #fff; box-shadow: 0 0 0 1.5px #000000 inset; }

@media (max-width: 767.98px) {
    .ap-field-row { grid-template-columns: 1fr; }
    .ap-header { flex-direction: column; align-items: stretch; }
    .ap-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ap-table-card { display: none; }
    .ap-mobile-apps { display: grid; gap: 10px; }
    .ap-mobile-app { min-width: 0; padding: 12px; border: 1px solid var(--dp-outline-variant); border-radius: 9px; background: var(--dp-surface-container-lowest); }
    .ap-mobile-app__top { display: flex; min-width: 0; align-items: center; gap: 9px; }
    .ap-mobile-app__identity { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 2px; }
    .ap-mobile-app__identity strong { overflow: hidden; color: var(--dp-on-surface); font-size: .8125rem; text-overflow: ellipsis; white-space: nowrap; }
    .ap-mobile-app__identity small { color: var(--dp-on-surface-variant); font-family: var(--dp-font-mono); font-size: .625rem; }
    .ap-mobile-app__description { margin: 10px 0; color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.4; }
    .ap-mobile-app__footer { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-top: 9px; border-top: 1px solid var(--dp-outline-variant); }
    .ap-mobile-app__footer > span { color: var(--dp-on-surface-variant); font-size: .6875rem; }
    .ap-mobile-app__footer > div { display: flex; gap: 5px; }
    .ap-details__foot { flex-direction: column; }
    :deep(.el-dialog.ap-modal) { width: 92vw !important; }
}
@media (max-width: 520px) {
    .ap-tabs { align-items: stretch; flex-direction: column; }
    .ap-tabs__links { width: 100%; }
    .ap-tabs__action { width: 100%; }
    .ap-stat { padding: 9px 10px; }
    .ap-mobile-app__footer { align-items: flex-start; flex-direction: column; }
    .ap-mobile-app__footer > div { width: 100%; }
    .ap-mobile-app__footer .ap-btn { flex: 1; }
    .ap-tabs__links { scrollbar-width: thin; }
}
</style>
