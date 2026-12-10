<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Files, Search, CircleCheck, Clock } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

defineProps({ agreements: { type: Object, default: () => ({ data: [], links: [] }) }, checklistItems: { type: Array, default: () => [] } });
function label(value) { return (value || 'pending').replaceAll('_', ' '); }
function tone(value) { return ['acknowledged', 'due_diligence_approved'].includes(value) ? 'success' : ['rejected'].includes(value) ? 'danger' : 'warning'; }
</script>

<template>
    <MainLayout title="Purchase transaction review">
        <Head title="Purchase transaction review" />
        <div class="tx-page">
            <header class="tx-head">
                <div><span class="tx-kicker"><el-icon><Files /></el-icon> ADMINISTRATION</span><h1>Purchase transaction review</h1><p>Review signed purchase agreements and complete due diligence before acknowledging a transaction.</p></div>
                <div class="tx-stat"><strong>{{ agreements.total || agreements.data?.length || 0 }}</strong><span>agreements in review</span></div>
            </header>
            <section class="tx-card">
                <div class="tx-card-head"><div><h2>Transaction queue</h2><p>Each record links to its request, approved quotation, signatures and review history.</p></div><span class="tx-check-count"><el-icon><CircleCheck /></el-icon>{{ checklistItems.length }} checklist items configured</span></div>
                <div v-if="agreements.data?.length" class="tx-list">
                    <article v-for="item in agreements.data" :key="item.id" class="tx-row">
                        <div class="tx-ref"><span>{{ item.reference }} · v{{ item.version }}</span><small>{{ item.request_number || 'Request reference unavailable' }}</small></div>
                        <div class="tx-coffee"><strong>{{ item.coffee_type || 'Coffee purchase' }}</strong><small>{{ item.buyer || 'Buyer business not recorded' }} <span>→</span> {{ item.seller || 'Seller business not recorded' }}</small></div>
                        <div class="tx-state"><el-tag :type="tone(item.status)" effect="light">{{ label(item.review_status || item.status) }}</el-tag><small><el-icon><Clock /></el-icon> {{ item.signed_at ? new Date(item.signed_at).toLocaleDateString() : 'Not fully signed' }}</small></div>
                        <Link :href="route('admin.buyer-transactions.show', item.id)" class="tx-link">Open review <span>→</span></Link>
                    </article>
                </div>
                <div v-else class="tx-empty"><el-icon><Search /></el-icon><strong>No signed agreements are waiting for review</strong><span>Fully signed purchase agreements will appear here.</span></div>
                <nav v-if="agreements.links?.length > 3" class="tx-pagination"><Link v-for="(link, i) in agreements.links" :key="i" :href="link.url || undefined" :class="{ active: link.active, disabled: !link.url }" v-html="link.label" /></nav>
            </section>
        </div>
    </MainLayout>
</template>

<style scoped>
.tx-page{display:grid;gap:18px;width:100%;margin:-20px 0 0;color:var(--dp-on-surface);font-family:var(--dp-font-sans)}.tx-head{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;padding:4px 0 18px;border-bottom:1px solid var(--dp-outline-variant)}.tx-kicker{display:flex;align-items:center;gap:7px;color:var(--dp-primary);font-size:11px;font-weight:800;letter-spacing:.1em}.tx-head h1{margin:8px 0;font-size:clamp(24px,3vw,34px);letter-spacing:-.035em}.tx-head p,.tx-card-head p{margin:0;color:var(--dp-on-surface-variant);font-size:13px}.tx-stat{display:grid;min-width:148px;gap:2px;padding:13px 16px;border-radius:10px;background:var(--dp-surface-container-low)}.tx-stat strong{font-size:25px}.tx-stat span,.tx-check-count{color:var(--dp-on-surface-variant);font-size:11px;font-weight:650}.tx-card{display:grid;gap:14px;padding:20px;border:1px solid var(--dp-outline-variant);border-radius:var(--dp-card-radius);background:var(--dp-surface-container-lowest);box-shadow:var(--dp-card-shadow)}.tx-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:15px}.tx-card-head h2{margin:0 0 4px;font-size:17px}.tx-check-count{display:flex;align-items:center;gap:6px;white-space:nowrap}.tx-check-count .el-icon{color:var(--dp-primary)}.tx-list{display:grid;gap:8px}.tx-row{display:grid;grid-template-columns:minmax(140px,1fr) minmax(180px,1.6fr) minmax(145px,1fr) auto;align-items:center;gap:14px;padding:14px;border:1px solid var(--dp-outline-variant);border-radius:9px;background:var(--dp-surface-container-lowest)}.tx-ref,.tx-coffee,.tx-state{display:grid;min-width:0;gap:4px}.tx-ref span,.tx-coffee strong{font-size:13px;font-weight:750}.tx-ref small,.tx-coffee small,.tx-state small{overflow:hidden;color:var(--dp-on-surface-variant);font-size:11px;text-overflow:ellipsis;white-space:nowrap}.tx-coffee small span{padding:0 4px}.tx-state :deep(.el-tag){width:max-content;text-transform:capitalize}.tx-state small{display:flex;align-items:center;gap:4px}.tx-link{display:flex;align-items:center;gap:6px;color:var(--dp-primary);font-size:12px;font-weight:750;text-decoration:none;white-space:nowrap}.tx-link:hover{text-decoration:underline}.tx-empty{display:grid;justify-items:center;gap:8px;padding:44px 16px;color:var(--dp-on-surface-variant);text-align:center}.tx-empty .el-icon{font-size:23px;color:var(--dp-primary)}.tx-empty strong{color:var(--dp-on-surface);font-size:14px}.tx-empty span{font-size:12px}.tx-pagination{display:flex;justify-content:center;gap:5px}.tx-pagination :deep(a){padding:6px 10px;border-radius:6px;color:var(--dp-on-surface);font-size:12px;text-decoration:none}.tx-pagination :deep(a.active){background:var(--dp-primary);color:var(--dp-on-primary)}.tx-pagination :deep(a.disabled){opacity:.4;pointer-events:none}@media(max-width:800px){.tx-row{grid-template-columns:1fr 1.5fr}.tx-link{justify-self:start}.tx-card-head{flex-direction:column}}@media(max-width:520px){.tx-head{align-items:flex-start;flex-direction:column}.tx-stat{width:100%}.tx-row{grid-template-columns:1fr}.tx-page{margin-top:-8px}.tx-card{padding:15px}}
</style>
