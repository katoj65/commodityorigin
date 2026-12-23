<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import ProfileTypeModal from '@/Components/Modals/ProfileTypeModal.vue';

const props = defineProps({
    hasProfile: { type: Boolean, default: true },
    needsTradingRole: { type: Boolean, default: false },
    tradingRole: { type: String, default: null },
    systemRole: { type: String, default: null },
    tradingRoles: { type: Array, default: () => [] },
    businessTypeOptions: { type: Array, default: () => [] },
    dashboardStats: { type: Object, default: () => ({}) },
});

const profileModalOpen = ref(!props.hasProfile || props.needsTradingRole);
const page = usePage();
const displayName = computed(() => {
    const user = page.props.auth?.user;
    return [user?.first_name, user?.last_name].filter(Boolean).join(' ') || user?.name || 'there';
});

const isAdmin = computed(() => props.systemRole === 'admin');
const workspace = computed(() => {
    if (isAdmin.value) {
        return {
            title: 'Platform dashboard',
            description: 'Monitor coffee listings and activity across Bean Origin.',
            roleLabel: 'Administrator',
        };
    }

    const workspaces = {
        buyer: {
            title: 'Buyer dashboard',
            description: 'Find coffee, follow your requests and keep track of trades.',
            roleLabel: 'Buyer',
        },
        seller: {
            title: 'Seller dashboard',
            description: 'Manage your coffee offers and follow buyer activity.',
            roleLabel: 'Seller',
        },
        buyer_seller: {
            title: 'Trading dashboard',
            description: 'Manage your buying and selling activity from one workspace.',
            roleLabel: 'Buyer and seller',
        },
    };

    return workspaces[props.tradingRole] ?? {
        title: 'Welcome to Bean Origin',
        description: 'Choose how you want to take part in coffee trading to set up your workspace.',
        roleLabel: 'Profile setup',
    };
});

const summaryCards = computed(() => {
    const stats = props.dashboardStats;
    const card = (label, value, icon, href) => ({ label, value: value ?? 0, icon, href });

    if (isAdmin.value) {
        return [
            card('Live offers', stats.liveOffers, 'shop-window', route('offers.index')),
            card('Buyer requests', stats.allBuyerRequests, 'journal-text', route('buyer-requests.index')),
            card('Sample requests', stats.allSampleRequests, 'box-seam', route('sample-requests.index')),
            card('Coffee trades', stats.allCoffeeTrades, 'arrow-left-right', route('exchange.trades')),
        ];
    }

    if (props.tradingRole === 'buyer') {
        return [
            card('Live offers', stats.liveOffers, 'shop-window', route('offers.index')),
            card('My requests', stats.myBuyerRequests, 'journal-text', route('buyer-requests.index')),
            card('My sample requests', stats.mySampleRequests, 'box-seam', route('sample-requests.index')),
            card('My trades', stats.myTrades, 'arrow-left-right', route('exchange.trades')),
        ];
    }

    if (props.tradingRole === 'seller') {
        return [
            card('My live offers', stats.myLiveOffers, 'shop-window', route('offers.mine')),
            card('Buyer enquiries', stats.incomingBuyerRequests, 'chat-left-text', route('offers.enquiries')),
            card('Sample requests', stats.incomingSampleRequests, 'box-seam', route('sample-requests.index')),
            card('My trades', stats.myTrades, 'arrow-left-right', route('exchange.trades')),
        ];
    }

    if (props.tradingRole === 'buyer_seller') {
        return [
            card('Live offers to buy', stats.liveOffers, 'shop-window', route('offers.index')),
            card('My live offers', stats.myLiveOffers, 'shop-window', route('offers.mine')),
            card('My requests', stats.myBuyerRequests, 'journal-text', route('buyer-requests.index')),
            card('My trades', stats.myTrades, 'arrow-left-right', route('exchange.trades')),
        ];
    }

    return [];
});

const workspaceSections = computed(() => {
    if (isAdmin.value) {
        return [{
            title: 'Platform operations',
            description: 'Open the tools used to oversee coffee trading activity.',
            actions: [
                { title: 'Auction management', detail: 'Review auctions and bidding activity.', icon: 'hammer', href: route('auction.index') },
                { title: 'Inventory', detail: 'Review registered coffee inventory.', icon: 'boxes', href: route('inventory.index') },
                { title: 'Offers', detail: 'Browse published coffee offers.', icon: 'shop-window', href: route('offers.index') },
                { title: 'Buyer requests', detail: 'Review sourcing requests and quotations.', icon: 'journal-text', href: route('buyer-requests.index') },
                { title: 'Coffee trades', detail: 'Open trade records and milestones.', icon: 'arrow-left-right', href: route('exchange.trades') },
            ],
        }];
    }

    if (props.tradingRole === 'buyer') {
        return [{
            title: 'Buying desk',
            description: 'Browse offers or continue with an existing request.',
            actions: [
                { title: 'Browse offers', detail: 'Compare live coffee offers and commercial terms.', icon: 'shop-window', href: route('offers.index') },
                { title: 'Coffee market', detail: 'Browse current market listings.', icon: 'cup-hot', href: route('market.index') },
                { title: 'Sourcing requests', detail: 'Create and follow requests for coffee.', icon: 'journal-text', href: route('buyer-requests.index') },
                { title: 'Sample requests', detail: 'Review samples requested from sellers.', icon: 'box-seam', href: route('sample-requests.index') },
                { title: 'My trades', detail: 'Follow agreements, inspection and delivery.', icon: 'arrow-left-right', href: route('exchange.trades') },
            ],
        }];
    }

    if (props.tradingRole === 'seller') {
        return [{
            title: 'Selling desk',
            description: 'Manage coffee inventory and respond to buyer interest.',
            actions: [
                { title: 'Inventory', detail: 'Manage your coffee lots and batches.', icon: 'boxes', href: route('inventory.index') },
                { title: 'My offers', detail: 'Review your published coffee offers.', icon: 'shop-window', href: route('offers.mine') },
                { title: 'Enquiries', detail: 'Respond to buyer requests and negotiations.', icon: 'chat-left-text', href: route('offers.enquiries') },
                { title: 'Sample requests', detail: 'Prepare and dispatch requested samples.', icon: 'box-seam', href: route('sample-requests.index') },
                { title: 'My trades', detail: 'Follow agreements and trade milestones.', icon: 'arrow-left-right', href: route('exchange.trades') },
            ],
        }];
    }

    if (props.tradingRole === 'buyer_seller') {
        return [
            {
                title: 'Buying desk',
                description: 'Browse coffee and manage sourcing conversations.',
                actions: [
                    { title: 'Browse offers', detail: 'Compare live coffee offers and terms.', icon: 'shop-window', href: route('offers.index') },
                    { title: 'Sourcing requests', detail: 'Create and follow requests for coffee.', icon: 'journal-text', href: route('buyer-requests.index') },
                    { title: 'Sample requests', detail: 'Review samples requested from sellers.', icon: 'box-seam', href: route('sample-requests.index') },
                ],
            },
            {
                title: 'Selling desk',
                description: 'Manage inventory and follow buyer enquiries.',
                actions: [
                    { title: 'Inventory', detail: 'Manage your coffee lots and batches.', icon: 'boxes', href: route('inventory.index') },
                    { title: 'My offers', detail: 'Review your published coffee offers.', icon: 'shop-window', href: route('offers.mine') },
                    { title: 'Enquiries', detail: 'Respond to buyer requests and negotiations.', icon: 'chat-left-text', href: route('offers.enquiries') },
                ],
            },
            {
                title: 'Shared trading activity',
                description: 'Follow agreements and fulfilment for your trades.',
                actions: [{ title: 'My trades', detail: 'Open your trade records and milestones.', icon: 'arrow-left-right', href: route('exchange.trades') }],
            },
        ];
    }

    return [];
});
</script>

<template>
    <MainLayout title="Dashboard" :show-search="false">
        <main class="gd-page">
            <header class="gd-hero">
                <div>
                    <p class="gd-greeting">Welcome back, {{ displayName }}</p>
                    <h1 class="gd-title">{{ workspace.title }}</h1>
                    <p class="gd-subtitle">{{ workspace.description }}</p>
                </div>
                <span class="gd-role"><span class="bi bi-person-check"></span>{{ workspace.roleLabel }}</span>
            </header>

            <section v-if="summaryCards.length" class="gd-summary" aria-label="Workspace summary">
                <Link v-for="item in summaryCards" :key="item.label" :href="item.href" class="gd-summary-card">
                    <span class="gd-summary-card__icon"><span class="bi" :class="`bi-${item.icon}`"></span></span>
                    <span class="gd-summary-card__text">
                        <span class="gd-summary-card__label">{{ item.label }}</span>
                        <strong>{{ item.value }}</strong>
                    </span>
                    <span class="bi bi-arrow-up-right gd-summary-card__arrow"></span>
                </Link>
            </section>

            <section v-if="workspaceSections.length" class="gd-sections">
                <section v-for="section in workspaceSections" :key="section.title" class="gd-workspace-section">
                    <div class="gd-section-heading">
                        <div>
                            <h2>{{ section.title }}</h2>
                            <p>{{ section.description }}</p>
                        </div>
                    </div>
                    <div class="gd-actions">
                        <Link v-for="action in section.actions" :key="action.title" :href="action.href" class="gd-action">
                            <span class="gd-action__icon"><span class="bi" :class="`bi-${action.icon}`"></span></span>
                            <span class="gd-action__copy">
                                <strong>{{ action.title }}</strong>
                                <span>{{ action.detail }}</span>
                            </span>
                            <span class="bi bi-arrow-right gd-action__arrow"></span>
                        </Link>
                    </div>
                </section>
            </section>

            <section v-else class="gd-setup-card">
                <span class="gd-setup-card__icon"><span class="bi bi-person-gear"></span></span>
                <div>
                    <h2>Choose your trading activity</h2>
                    <p>Select whether you want to buy coffee, sell coffee, or do both. Your dashboard will be set up for that work.</p>
                </div>
            </section>
        </main>

        <ProfileTypeModal
            v-model="profileModalOpen"
            :has-profile="hasProfile"
            :needs-trading-role="needsTradingRole"
            :trading-role="tradingRole"
            :trading-roles="tradingRoles"
            :business-type-options="businessTypeOptions"
        />
    </MainLayout>
</template>

<style scoped>
.gd-page { display: flex; flex-direction: column; gap: 24px; color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.gd-hero { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px; flex-wrap: wrap; }
.gd-greeting { margin: 0 0 5px; color: var(--dp-on-surface-variant); font-size: .875rem; }
.gd-title { margin: 0; color: var(--dp-on-surface); font-size: 1.5rem; font-weight: 800; letter-spacing: -.02em; }
.gd-subtitle { margin: 5px 0 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); line-height: 1.5; }
.gd-role { display: inline-flex; align-items: center; gap: 7px; padding: 7px 11px; border: 1px solid var(--dp-outline-variant); border-radius: 999px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 700; }
.gd-role .bi { color: var(--dp-primary); }
.gd-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.gd-summary-card { display: flex; align-items: center; gap: 12px; min-width: 0; padding: 15px; border: 1px solid var(--dp-outline-variant); border-radius: 11px; background: var(--dp-surface-container-lowest); color: inherit; text-decoration: none; transition: border-color .15s ease, transform .15s ease; }
.gd-summary-card:hover { border-color: var(--dp-outline); transform: translateY(-1px); }
.gd-summary-card__icon, .gd-action__icon { display: inline-flex; flex: 0 0 38px; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 9px; background: var(--dp-surface-container-high); color: var(--dp-primary); font-size: 1rem; }
.gd-summary-card__text { display: flex; flex: 1; min-width: 0; flex-direction: column; gap: 3px; }
.gd-summary-card__label { overflow: hidden; color: var(--dp-on-surface-variant); font-size: .75rem; text-overflow: ellipsis; white-space: nowrap; }
.gd-summary-card__text strong { color: var(--dp-on-surface); font-size: 1.2rem; font-weight: 800; line-height: 1.1; }
.gd-summary-card__arrow, .gd-action__arrow { color: var(--dp-on-surface-variant); font-size: .8rem; }
.gd-sections { display: flex; flex-direction: column; gap: 22px; }
.gd-workspace-section { padding: 18px; border: 1px solid var(--dp-outline-variant); border-radius: 12px; background: var(--dp-surface-container-lowest); }
.gd-section-heading { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
.gd-section-heading h2 { margin: 0; color: var(--dp-on-surface); font-size: 1rem; font-weight: 800; }
.gd-section-heading p { margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; }
.gd-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.gd-action { display: flex; align-items: center; gap: 11px; min-width: 0; padding: 12px; border: 1px solid var(--dp-outline-variant); border-radius: 9px; color: inherit; text-decoration: none; transition: background .15s ease, border-color .15s ease; }
.gd-action:hover { border-color: var(--dp-outline); background: var(--dp-surface-container-low); }
.gd-action__copy { display: flex; flex: 1; min-width: 0; flex-direction: column; gap: 3px; }
.gd-action__copy strong { color: var(--dp-on-surface); font-size: .875rem; font-weight: 750; }
.gd-action__copy span { color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.4; }
.gd-setup-card { display: flex; align-items: flex-start; gap: 14px; padding: 18px; border: 1px solid var(--dp-outline-variant); border-radius: 12px; background: var(--dp-surface-container-lowest); }
.gd-setup-card__icon { display: grid; flex: 0 0 40px; place-items: center; width: 40px; height: 40px; border-radius: 10px; background: var(--dp-surface-container-high); color: var(--dp-primary); }
.gd-setup-card h2 { margin: 0; font-size: .9375rem; font-weight: 800; }
.gd-setup-card p { margin: 5px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.5; }
@media (max-width: 900px) { .gd-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 600px) {
    .gd-page { gap: 18px; }
    .gd-hero { align-items: flex-start; flex-direction: column; }
    .gd-title { font-size: 1.3rem; }
    .gd-summary, .gd-actions { grid-template-columns: 1fr; }
    .gd-workspace-section { padding: 14px; }
}
</style>
