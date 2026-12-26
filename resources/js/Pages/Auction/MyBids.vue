<script setup>
import { Link } from '@inertiajs/vue3';
import AuctionLayout from '@/Layouts/AuctionLayout.vue';
import AuctionBidsTable from '@/Components/Auction/AuctionBidsTable.vue';
import { Trophy } from '@element-plus/icons-vue';

defineProps({
    overview: { type: Object, default: () => ({}) },
    myBids: { type: Object, default: () => ({ data: [], links: [], meta: { total: 0 } }) },
});
</script>

<template>
    <AuctionLayout title="My Bids" subtitle="Every bid you've placed across the exchange." :overview="overview">
        <section class="auc-section">
            <div class="auc-section__head">
                <h2 class="auc-section__title"><el-icon><Trophy /></el-icon> My Bids</h2>
                <span class="auc-section__count">{{ myBids.meta?.total || 0 }}</span>
            </div>
            <AuctionBidsTable :bids="myBids.data || []" />
            <nav v-if="myBids.links?.length > 3" class="auc-pagination" aria-label="My bid pages">
                <Link v-for="link in myBids.links" :key="link.label" :href="link.url || '#'" class="auc-page-link" :class="{ 'is-current': link.active, 'is-disabled': !link.url }" v-html="link.label" />
            </nav>
        </section>
    </AuctionLayout>
</template>

<style scoped>
.auc-section {
    background: var(--dp-surface);
    border: 1px solid var(--dp-outline-variant);
    border-radius: var(--dp-card-radius, 6px);
    padding: 18px;
}
.auc-section__head { display: flex; align-items: center; gap: 8px; margin-bottom: 16px; }
.auc-section__title {
    display: flex; align-items: center; gap: 8px;
    font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em;
    color: var(--dp-outline); margin: 0;
}
.auc-section__count {
    font-size: 11px; font-weight: 700; color: var(--dp-on-surface-variant);
    background: var(--dp-surface-container-high); padding: 1px 8px; border-radius: 999px;
}
.auc-pagination { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:5px; margin-top:12px; }
.auc-page-link { min-width:30px; padding:5px 8px; border:1px solid var(--dp-outline-variant); border-radius:6px; color:var(--dp-on-surface); font-size:12px; text-align:center; text-decoration:none; }
.auc-page-link.is-current { background:var(--dp-primary); border-color:var(--dp-primary); color:var(--dp-on-primary); }
.auc-page-link.is-disabled { opacity:.45; pointer-events:none; }
</style>
