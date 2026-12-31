<script setup>
import { reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ElMessage, ElMessageBox } from 'element-plus';
import { ElNotification } from '@/utils/notification';
import { CircleCheck, Clock, Files, Search, Warning } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    relationships: { type: Object, default: () => ({ data: [], links: [], total: 0 }) },
    filters: { type: Object, default: () => ({ batch: '', lot: '', review_status: 'all', conflict_status: 'all' }) },
});

const query = reactive({ ...props.filters });
const forms = reactive({});
const loading = ref(false);
function stateFor(id) {
    if (!forms[id]) forms[id] = { decision: 'investigate', reason: '', proposed_allocation_kg: '' };
    return forms[id];
}
function filter() {
    loading.value = true;
    router.get(route('admin.lot-batch-reconciliation.index'), query, { preserveState: true, preserveScroll: true, onFinish: () => { loading.value = false; } });
}
async function record(row) {
    const form = stateFor(row.id);
    if (!form.reason.trim()) return ElMessage.warning('Add a review reason before recording the decision.');
    if (form.decision === 'correction_approved' && !form.proposed_allocation_kg) return ElMessage.warning('Enter the approved proposed allocation.');
    try {
        await ElMessageBox.confirm(
            'This records an administrator decision and a snapshot only. It will not change or remove the historical lot–batch relationship.',
            'Confirm reconciliation review',
            { confirmButtonText: 'Record decision', cancelButtonText: 'Go back', type: 'warning' },
        );
        router.post(route('admin.lot-batch-reconciliation.decisions.store', row.id), {
            decision: form.decision,
            reason: form.reason,
            proposed_allocation_kg: form.decision === 'correction_approved' ? form.proposed_allocation_kg : null,
            confirmed: true,
        }, { preserveScroll: true, onSuccess: () => ElNotification({ title: 'Review decision recorded', message: 'The allocation history remains unchanged.', type: 'success' }) });
    } catch (_) { /* Administrator cancelled the confirmation dialog. */ }
}
function decisionLabel(value) {
    return ({ confirm_valid: 'Confirmed valid', investigate: 'Investigate', correction_approved: 'Correction approved', removal_approved: 'Removal approved' })[value] || value;
}
function asWeight(value) { return `${Number(value || 0).toFixed(2)} kg`; }
</script>

<template>
    <MainLayout title="Lot–Batch reconciliation">
        <Head title="Lot–Batch reconciliation" />
        <main class="recon-page">
            <header class="recon-head">
                <div>
                    <span class="recon-kicker"><el-icon><Files /></el-icon> ADMINISTRATION · TRACEABILITY</span>
                    <h1>Lot–Batch reconciliation</h1>
                    <p>Review historical allocation conflicts and record an auditable decision. Historical relationships remain unchanged.</p>
                </div>
                <div class="recon-stat"><strong>{{ relationships.total || 0 }}</strong><span>conflicting relationship rows</span></div>
            </header>

            <section class="recon-card">
                <form class="recon-filters" @submit.prevent="filter">
                    <el-input v-model="query.batch" clearable placeholder="Filter batch number" @keyup.enter="filter"><template #prefix><el-icon><Search /></el-icon></template></el-input>
                    <el-input v-model="query.lot" clearable placeholder="Filter lot number" @keyup.enter="filter"><template #prefix><el-icon><Search /></el-icon></template></el-input>
                    <el-select v-model="query.review_status" aria-label="Review status">
                        <el-option label="All review states" value="all" /><el-option label="Unreviewed" value="unreviewed" /><el-option label="Reviewed" value="reviewed" />
                    </el-select>
                    <el-select v-model="query.conflict_status" aria-label="Conflict type">
                        <el-option label="All conflict types" value="all" /><el-option label="Batch linked to multiple lots" value="duplicate_batch" /><el-option label="Batch overallocated" value="batch_overallocated" /><el-option label="Lot overallocated" value="lot_overallocated" />
                    </el-select>
                    <el-button type="primary" :loading="loading" native-type="submit"><el-icon><Search /></el-icon> Apply filters</el-button>
                </form>

                <el-table :data="relationships.data || []" row-key="id" stripe class="recon-table" empty-text="No allocation conflicts match these filters">
                    <el-table-column type="expand">
                        <template #default="{ row }">
                            <div class="recon-detail">
                                <section><h3>Batch relationship history</h3><div v-for="link in row.batch_links" :key="link.id" class="recon-linkline"><b>#{{ link.id }}</b><span>{{ link.lot_number || `Lot ID ${link.lot_id}` }}</span><span>{{ asWeight(link.allocation_kg) }}</span><small>Previous status: {{ link.previous_batch_status ?? 'not recorded' }} · {{ link.created_at || 'date unavailable' }}</small></div></section>
                                <section><h3>Lot relationship history</h3><div v-for="link in row.lot_links" :key="link.id" class="recon-linkline"><b>#{{ link.id }}</b><span>{{ link.batch_number || `Batch ID ${link.batch_id}` }}</span><span>{{ asWeight(link.allocation_kg) }}</span></div></section>
                                <section class="recon-review">
                                    <h3>Record administrative review</h3>
                                    <div class="recon-formgrid">
                                        <el-select v-model="stateFor(row.id).decision" aria-label="Decision">
                                            <el-option label="Confirm relationship as valid" value="confirm_valid" />
                                            <el-option label="Flag for further investigation" value="investigate" />
                                            <el-option label="Approve correction proposal" value="correction_approved" />
                                            <el-option label="Approve removal proposal" value="removal_approved" />
                                        </el-select>
                                        <div v-if="stateFor(row.id).decision === 'correction_approved'" class="recon-comparison"><span><small>Original allocation</small><b>{{ asWeight(row.allocation_kg) }}</b></span><span class="recon-arrow">→</span><el-input v-model="stateFor(row.id).proposed_allocation_kg" type="number" min="0.01" step="0.01" placeholder="Approved allocation (kg)" /></div>
                                        <el-input v-model="stateFor(row.id).reason" type="textarea" :rows="2" maxlength="2000" show-word-limit placeholder="Reason and supporting basis for this decision" />
                                        <el-button type="primary" @click="record(row)"><el-icon><CircleCheck /></el-icon> Record decision</el-button>
                                    </div>
                                    <p class="recon-note"><el-icon><Warning /></el-icon> Correction and removal decisions record approval only. This workflow does not alter allocation rows.</p>
                                    <div v-if="row.reviews?.length" class="recon-history"><h4>Decision history</h4><article v-for="review in row.reviews" :key="review.id"><b>{{ decisionLabel(review.decision) }}</b><span>{{ review.admin || 'Administrator' }} · {{ review.created_at }}</span><p>{{ review.reason }}</p><small v-if="review.approved_values">Original {{ asWeight(review.original_values.allocation_kg) }} → Approved proposal {{ asWeight(review.approved_values.allocation_kg) }}</small></article></div>
                                </section>
                            </div>
                        </template>
                    </el-table-column>
                    <el-table-column label="Conflict" min-width="170"><template #default="{ row }"><div class="recon-tags"><el-tag v-if="row.duplicate_batch" type="danger" effect="light">Multiple lots</el-tag><el-tag v-if="row.batch_overallocated" type="danger" effect="plain">Batch excess</el-tag><el-tag v-if="row.lot_overallocated" type="warning" effect="plain">Lot excess</el-tag></div></template></el-table-column>
                    <el-table-column label="Batch" min-width="175"><template #default="{ row }"><strong>{{ row.batch_number || `Batch #${row.batch_id}` }}</strong><small class="recon-sub">Weight {{ asWeight(row.batch_weight_kg) }}</small></template></el-table-column>
                    <el-table-column label="Batch allocation" min-width="170"><template #default="{ row }">{{ asWeight(row.batch_total_allocation_kg) }}<small class="recon-sub" :class="{ 'recon-danger': Number(row.batch_excess_kg) > 0 }">{{ Number(row.batch_excess_kg) > 0 ? `${asWeight(row.batch_excess_kg)} excess` : `${asWeight(row.batch_remaining_kg)} remaining` }}</small></template></el-table-column>
                    <el-table-column label="Lot" min-width="175"><template #default="{ row }"><strong>{{ row.lot_number || `Lot #${row.lot_id}` }}</strong><small class="recon-sub">Weight {{ asWeight(row.lot_weight_kg) }}</small></template></el-table-column>
                    <el-table-column label="Lot allocation" min-width="160"><template #default="{ row }">{{ asWeight(row.lot_total_allocation_kg) }}<small class="recon-sub" :class="{ 'recon-danger': Number(row.lot_excess_kg) > 0 }">{{ Number(row.lot_excess_kg) > 0 ? `${asWeight(row.lot_excess_kg)} over` : 'Within weight' }}</small></template></el-table-column>
                    <el-table-column label="Link details" min-width="185"><template #default="{ row }"><span>Relationship #{{ row.id }}</span><small class="recon-sub">This allocation: {{ asWeight(row.allocation_kg) }}</small><small class="recon-sub">Previous status: {{ row.previous_batch_status ?? 'not recorded' }}</small><small class="recon-sub">{{ row.relationship_created_at || 'Date unavailable' }}</small></template></el-table-column>
                    <el-table-column label="Review" width="125"><template #default="{ row }"><el-tag :type="row.reviews?.length ? 'success' : 'warning'">{{ row.reviews?.length ? 'Reviewed' : 'Unreviewed' }}</el-tag></template></el-table-column>
                </el-table>

                <div class="recon-footer"><span>Showing {{ relationships.data?.length || 0 }} of {{ relationships.total || 0 }} conflicting relationships</span><nav v-if="relationships.links?.length > 3"><a v-for="(link, index) in relationships.links" :key="index" :href="link.url || undefined" :class="{ active: link.active, disabled: !link.url }" v-html="link.label" /></nav></div>
            </section>
            <p class="recon-integrity"><el-icon><Clock /></el-icon> This is an audit and review workspace. It never repairs or deletes historical data automatically.</p>
        </main>
    </MainLayout>
</template>

<style scoped>
.recon-page{display:grid;gap:18px;width:100%;margin:-20px 0 0;color:var(--dp-on-surface);font-family:var(--dp-font-sans)}.recon-head{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;padding:4px 0 18px;border-bottom:1px solid var(--dp-outline-variant)}.recon-kicker{display:flex;align-items:center;gap:7px;color:var(--dp-primary);font-size:11px;font-weight:800;letter-spacing:.1em}.recon-head h1{margin:8px 0;font-size:clamp(24px,3vw,34px);letter-spacing:-.035em}.recon-head p{max-width:720px;margin:0;color:var(--dp-on-surface-variant);font-size:13px}.recon-stat{display:grid;min-width:165px;gap:2px;padding:13px 16px;border-radius:10px;background:var(--dp-surface-container-low)}.recon-stat strong{font-size:25px}.recon-stat span{color:var(--dp-on-surface-variant);font-size:11px;font-weight:650}.recon-card{display:grid;gap:14px;padding:18px;border:1px solid var(--dp-outline-variant);border-radius:var(--dp-card-radius);background:var(--dp-surface-container-lowest);box-shadow:var(--dp-card-shadow)}.recon-filters{display:grid;grid-template-columns:1fr 1fr 170px 190px auto;gap:9px}.recon-filters :deep(.el-input__wrapper),.recon-filters :deep(.el-select__wrapper){min-height:36px;background:var(--dp-surface-container-low);box-shadow:none}.recon-table{width:100%}.recon-table :deep(.el-table__header th){background:var(--dp-surface-container-low);color:var(--dp-on-surface-variant);font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}.recon-table :deep(.el-table__cell){padding:11px 5px}.recon-table :deep(.cell){line-height:1.4;white-space:normal;overflow-wrap:anywhere}.recon-table :deep(.el-tag){gap:4px}.recon-tags{display:flex;flex-wrap:wrap;gap:4px}.recon-sub{display:block;margin-top:4px;color:var(--dp-on-surface-variant);font-size:11px}.recon-danger{color:var(--el-color-danger);font-weight:750}.recon-detail{display:grid;grid-template-columns:1fr 1fr;gap:16px;padding:12px 18px}.recon-detail section{min-width:0}.recon-detail h3{margin:0 0 9px;font-size:14px}.recon-linkline{display:grid;grid-template-columns:auto 1fr auto;gap:4px 9px;align-items:center;padding:8px 0;border-bottom:1px solid var(--dp-outline-variant);font-size:12px}.recon-linkline small{grid-column:1/-1;color:var(--dp-on-surface-variant);font-size:10px}.recon-review{grid-column:1/-1;padding:13px;border:1px solid var(--dp-outline-variant);border-radius:9px;background:var(--dp-surface-container-lowest)}.recon-formgrid{display:grid;grid-template-columns:minmax(190px,1fr) minmax(220px,2fr) auto;gap:9px;align-items:start}.recon-formgrid :deep(.el-textarea){grid-column:1/3}.recon-comparison{display:flex;align-items:center;gap:8px}.recon-comparison span:first-child{display:grid;min-width:105px;gap:3px;padding:7px 9px;border-radius:6px;background:var(--dp-surface-container-low)}.recon-comparison small{color:var(--dp-on-surface-variant);font-size:10px}.recon-arrow{color:var(--dp-primary)}.recon-note{display:flex;align-items:center;gap:6px;color:var(--dp-on-surface-variant);font-size:11px}.recon-history{display:grid;gap:8px;margin-top:13px}.recon-history h4{margin:0;font-size:12px}.recon-history article{display:grid;gap:4px;padding:9px;border-radius:7px;background:var(--dp-surface-container-low);font-size:11px}.recon-history article span,.recon-history article small{color:var(--dp-on-surface-variant)}.recon-history article p{margin:0}.recon-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;color:var(--dp-on-surface-variant);font-size:12px}.recon-footer nav{display:flex;gap:4px}.recon-footer a{padding:6px 9px;border-radius:6px;color:var(--dp-on-surface);text-decoration:none}.recon-footer a.active{background:var(--dp-primary);color:var(--dp-on-primary)}.recon-footer a.disabled{opacity:.4;pointer-events:none}.recon-integrity{display:flex;align-items:center;gap:7px;margin:0;color:var(--dp-on-surface-variant);font-size:12px}@media(max-width:1100px){.recon-filters{grid-template-columns:1fr 1fr 1fr}.recon-filters :deep(.el-button){grid-column:3}}@media(max-width:800px){.recon-filters{grid-template-columns:1fr 1fr}.recon-filters :deep(.el-button){grid-column:auto}.recon-detail{grid-template-columns:1fr}.recon-review{grid-column:auto}.recon-formgrid{grid-template-columns:1fr}.recon-formgrid :deep(.el-textarea){grid-column:auto}.recon-comparison{flex-wrap:wrap}}@media(max-width:550px){.recon-head{align-items:flex-start;flex-direction:column}.recon-stat{width:100%}.recon-card{padding:12px}.recon-filters{grid-template-columns:1fr}.recon-footer{align-items:flex-start;flex-direction:column}}
</style>
