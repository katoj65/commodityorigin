<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { Clock, CircleCheck, CreditCard, Refresh, WarningFilled } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    paymentSummary: { type: Array, default: () => [] },
    settlementSummary: { type: Array, default: () => [] },
    settlements: { type: Object, default: () => ({ data: [] }) },
    scheduledSettlementCount: { type: Number, default: 0 },
    eligibleSettlementCount: { type: Number, default: 0 },
    serverNow: { type: String, required: true },
});

const confirmOpen = ref(false);
const processing = ref(false);
const currentTime = ref(Date.parse(props.serverNow));
let timer = null;

onMounted(() => { timer = window.setInterval(() => { currentTime.value += 1000; }, 1000); });
onBeforeUnmount(() => { if (timer) window.clearInterval(timer); });

function amountByStatus(rows, status) {
    return rows.filter((row) => row.status === status).map((row) => ({ currency: row.currency, amount: Number(row.amount || 0), count: Number(row.count || 0) }));
}
const confirmedPayments = computed(() => amountByStatus(props.paymentSummary, 'confirmed'));
const heldSettlements = computed(() => amountByStatus(props.settlementSummary, 'scheduled'));
const completedSettlements = computed(() => amountByStatus(props.settlementSummary, 'completed'));
const failedSettlements = computed(() => amountByStatus(props.settlementSummary, 'failed'));
const totalDemoPayments = computed(() => props.paymentSummary.reduce((sum, row) => sum + Number(row.count || 0), 0));

function money(value, currency) {
    try { return new Intl.NumberFormat('en-US', { style: 'currency', currency }).format(value); }
    catch { return `${currency} ${Number(value || 0).toFixed(2)}`; }
}
function whenDue(value) {
    const remaining = Date.parse(value) - currentTime.value;
    if (remaining <= 0) return 'Eligible for simulated processing';
    const hours = Math.floor(remaining / 3_600_000);
    const minutes = Math.floor((remaining % 3_600_000) / 60_000);
    const seconds = Math.floor((remaining % 60_000) / 1000);
    return `${hours}h ${minutes}m ${seconds}s remaining`;
}
function processEligibleSettlements() {
    if (processing.value) return;
    processing.value = true;
    router.post(route('admin.demo-settlements.simulate'), { confirm_demo_only: true }, {
        preserveScroll: true,
        onSuccess: () => {
            confirmOpen.value = false;
            ElNotification({ title: 'Demo settlements processed', message: 'Eligible demo records were updated. No real funds were transferred.', type: 'success' });
        },
        onFinish: () => { processing.value = false; },
    });
}
</script>

<template>
    <MainLayout title="Demo settlements">
        <main class="demo-settlements">
            <header class="ds-header">
                <div><p class="ds-kicker">Administration · DEMO ONLY</p><h1 class="dp-display-md">Payments and seller settlements</h1><p>Inspect simulated buyer payments, seller orders and the 24-hour settlement schedule. No real funds are held or transferred.</p></div>
                <el-button type="primary" :icon="Refresh" :loading="processing" :disabled="eligibleSettlementCount === 0" @click="confirmOpen = true">Process eligible demo settlements</el-button>
            </header>

            <section class="ds-stats" aria-label="Demo payment summary">
                <article class="ds-stat"><span><el-icon><CreditCard /></el-icon> Simulated payments</span><strong>{{ totalDemoPayments }}</strong><small>Payment records</small></article>
                <article class="ds-stat"><span><el-icon><CircleCheck /></el-icon> Confirmed payments</span><div v-for="row in confirmedPayments" :key="row.currency"><strong>{{ money(row.amount, row.currency) }}</strong><small>{{ row.count }} · {{ row.currency }}</small></div><small v-if="!confirmedPayments.length">None recorded</small></article>
                <article class="ds-stat"><span><el-icon><Clock /></el-icon> Funds shown as held</span><div v-for="row in heldSettlements" :key="row.currency"><strong>{{ money(row.amount, row.currency) }}</strong><small>{{ row.count }} scheduled · {{ row.currency }}</small></div><small v-if="!heldSettlements.length">None scheduled</small><small>{{ scheduledSettlementCount }} scheduled settlements</small></article>
                <article class="ds-stat"><span><el-icon><CircleCheck /></el-icon> Completed demo settlements</span><div v-for="row in completedSettlements" :key="row.currency"><strong>{{ money(row.amount, row.currency) }}</strong><small>{{ row.count }} · {{ row.currency }}</small></div><small v-if="!completedSettlements.length">None completed</small></article>
                <article class="ds-stat"><span><el-icon><WarningFilled /></el-icon> Failed demo settlements</span><div v-for="row in failedSettlements" :key="row.currency"><strong>{{ money(row.amount, row.currency) }}</strong><small>{{ row.count }} · {{ row.currency }}</small></div><small v-if="!failedSettlements.length">None failed</small></article>
                <article class="ds-stat"><span><el-icon><Clock /></el-icon> Eligible now</span><strong>{{ eligibleSettlementCount }}</strong><small>Ready for simulated processing</small></article>
            </section>

            <section class="ds-panel">
                <div class="ds-panel__header"><div><h2>Buyer payment → seller orders → settlements</h2><p>Each order and settlement belongs to one seller. All rows are marked as demonstrations.</p></div></div>
                <el-table :data="settlements.data" row-key="id" stripe fit table-layout="fixed" class="ds-table" empty-text="No demo settlements have been created.">
                    <el-table-column label="Payment / buyer" min-width="190"><template #default="{ row }"><strong>{{ row.payment?.reference || 'Payment unavailable' }}</strong><small>{{ row.payment?.buyer?.name || 'Buyer unavailable' }}</small></template></el-table-column>
                    <el-table-column label="Seller order" min-width="170"><template #default="{ row }"><strong>{{ row.order?.order_reference || 'Order unavailable' }}</strong><small>{{ row.seller?.name || 'Seller unavailable' }}</small></template></el-table-column>
                    <el-table-column label="Amount" min-width="135"><template #default="{ row }">{{ money(row.amount, row.currency) }}</template></el-table-column>
                    <el-table-column label="Payment confirmed" min-width="175"><template #default="{ row }">{{ row.payment_confirmed_at }}</template></el-table-column>
                    <el-table-column label="Settlement due / countdown" min-width="205"><template #default="{ row }"><strong>{{ row.scheduled_at }}</strong><small v-if="row.status === 'scheduled'">{{ whenDue(row.scheduled_at) }}</small><small v-else-if="row.settled_at">Completed {{ row.settled_at }}</small></template></el-table-column>
                    <el-table-column label="Status" min-width="150"><template #default="{ row }"><el-tag effect="dark" :type="row.status === 'completed' ? 'success' : row.status === 'failed' ? 'danger' : 'info'">DEMO · {{ row.status }}</el-tag><small v-if="row.failure_reason">{{ row.failure_reason }}</small></template></el-table-column>
                </el-table>
                <el-pagination v-if="settlements.last_page > 1" layout="prev, pager, next" :current-page="settlements.current_page" :page-count="settlements.last_page" @current-change="(page) => router.get(route('admin.demo-settlements.index'), { page }, { preserveState: true, preserveScroll: true })" />
            </section>
        </main>
        <ConfirmDialog v-model="confirmOpen" title="Process eligible demo settlements" message="Process only demo settlements whose 24-hour deadline has passed. Settlements still waiting remain scheduled. No real money will be transferred." confirm-text="Process eligible settlements" icon="warning" @confirm="processEligibleSettlements" />
    </MainLayout>
</template>

<style scoped>
.demo-settlements { display: grid; gap: var(--dp-page-section-gap, 16px); color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.ds-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 18px; padding-bottom: 14px; border-bottom: 1px solid var(--dp-outline-variant); }
.ds-header h1 { margin: 4px 0; }
.ds-header p:not(.ds-kicker) { margin: 0; color: var(--dp-on-surface-variant); font-size: 13px; line-height: 1.5; }
.ds-kicker { margin: 0; color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
.ds-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: var(--dp-card-gap, 12px); }
.ds-stat, .ds-panel { min-width: 0; border: 1px solid var(--dp-outline-variant); border-radius: 7px; background: var(--dp-surface-container-lowest); }
.ds-stat { display: grid; align-content: start; gap: 7px; padding: var(--dp-card-content-padding, 16px); }
.ds-stat > span { display: flex; align-items: center; gap: 7px; color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 700; }
.ds-stat > span .el-icon { color: var(--dp-primary); }
.ds-stat strong { color: var(--dp-on-surface); font-size: 20px; font-variant-numeric: tabular-nums; }
.ds-stat small { color: var(--dp-on-surface-variant); font-size: 11px; }
.ds-stat > div { display: grid; gap: 2px; }
.ds-panel { overflow: hidden; }
.ds-panel__header { padding: 14px 16px; border-bottom: 1px solid var(--dp-outline-variant); }
.ds-panel__header h2 { margin: 0; font-size: 16px; }
.ds-panel__header p { margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: 12px; }
.ds-table { width: 100%; }
.ds-table :deep(.cell) { display: grid; gap: 4px; overflow-wrap: anywhere; }
.ds-table small { color: var(--dp-on-surface-variant); font-size: 11px; }
.ds-panel :deep(.el-pagination) { justify-content: flex-end; padding: 12px; }
@media (max-width: 860px) { .ds-header { flex-direction: column; } .ds-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 560px) { .ds-stats { grid-template-columns: 1fr; } .ds-header :deep(.el-button) { width: 100%; margin: 0; } }
</style>
