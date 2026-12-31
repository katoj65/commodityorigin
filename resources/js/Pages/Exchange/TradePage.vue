<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ElMessage, ElMessageBox } from 'element-plus';
import { ElNotification } from '@/utils/notification';
import { ArrowLeft, Box, Calendar, CircleCheck, DocumentChecked, Van } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    trade: { type: Object, required: true },
    authUserId: { type: Number, required: true },
    canRequestInspection: Boolean,
    canAcknowledgeInspection: Boolean,
    canRecordShipment: Boolean,
    canConfirmDelivery: Boolean,
    canCancel: Boolean,
});

const shipmentForm = useForm({
    carrier: '', tracking_number: '', tracking_url: '', status: 'dispatched', location: '', notes: '',
});
const shipmentStatuses = ['dispatched', 'in_transit', 'customs', 'arrived_at_destination', 'out_for_delivery'];
const actionBusy = ref(false);
const shipmentChoices = computed(() => {
    const lastStatus = props.trade.shipment_events.at(-1)?.status;
    const lastIndex = lastStatus ? shipmentStatuses.indexOf(lastStatus) : -1;
    return shipmentStatuses.filter((status, index) => index > lastIndex);
});
const statusSteps = ['confirmed', 'inspection', 'processing', 'shipped', 'delivered'];
const currentStatusIndex = computed(() => statusSteps.indexOf(props.trade.status));
function fmt(value) { return Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 2 }); }
function runAction(url, data = {}, method = 'post') {
    actionBusy.value = true;
    router[method](url, data, {
        preserveScroll: true,
        onError: (errors) => ElMessage.error(Object.values(errors).flat().join(' ') || 'The action could not be completed.'),
        onFinish: () => { actionBusy.value = false; },
    });
}
function requestInspection() {
    runAction(route('orders.inspections.store', props.trade.id));
}
function acknowledgeInspection() {
    runAction(route('orders.inspections.acknowledge', [props.trade.id, props.trade.inspection.id]));
}
function recordShipment() {
    shipmentForm.post(route('exchange.trades.shipment-events.store', props.trade.id), {
        preserveScroll: true,
        onError: (errors) => ElMessage.error(Object.values(errors).flat().join(' ') || 'Shipment update could not be saved.'),
        onSuccess: () => {
            shipmentForm.reset('tracking_number', 'tracking_url', 'location', 'notes');
            shipmentForm.status = shipmentChoices.value[0] || '';
            ElNotification({ title: 'Shipment update recorded', message: 'The trade shipment history has been updated.', type: 'success' });
        },
    });
}
function confirmDelivery() {
    runAction(route('exchange.trades.delivery.confirm', props.trade.id));
}
function cancelTrade() {
    ElMessageBox.confirm('Cancel this trade and release its reserved quantity?', 'Cancel trade', { confirmButtonText: 'Cancel trade', cancelButtonText: 'Keep trade', type: 'warning' })
        .then(() => runAction(route('orders.update', props.trade.id), { status: 'cancelled' }, 'patch'))
        .catch(() => {});
}
</script>

<template>
    <MainLayout title="Coffee Exchange Trade">
        <Head :title="`Trade ${trade.order_number}`" />
        <div class="ce-trade">
            <header class="ce-trade__head">
                <div>
                    <a class="ce-back" :href="route('exchange.index')"><el-icon><ArrowLeft /></el-icon> Coffee Exchange</a>
                    <h1 class="dp-display-md">Trade {{ trade.order_number }}</h1>
                    <p class="dp-body-md ce-muted">{{ trade.listing.title || 'Coffee listing' }} · {{ trade.listing.lot_code || 'Physical lot' }}</p>
                </div>
                <span class="ce-status">{{ trade.status.replaceAll('_', ' ') }}</span>
            </header>

            <section class="ce-panel ce-trade__progress">
                <div v-for="(step, index) in statusSteps" :key="step" class="ce-step" :class="{ 'is-current': index === currentStatusIndex, 'is-complete': index < currentStatusIndex }">
                    <span>{{ index + 1 }}</span><strong>{{ step.replaceAll('_', ' ') }}</strong>
                </div>
            </section>

            <div class="ce-trade__grid">
                <main class="ce-trade__main">
                    <section class="ce-panel">
                        <div class="ce-panel__title"><el-icon><Box /></el-icon><h2 class="dp-headline-md">Trade details</h2></div>
                        <div class="ce-facts">
                            <div><span>Quantity</span><strong>{{ fmt(trade.quantity) }} {{ trade.unit }}</strong></div>
                            <div><span>Unit price</span><strong>{{ trade.currency }} {{ fmt(trade.unit_price) }}</strong></div>
                            <div><span>Trade value</span><strong>{{ trade.currency }} {{ fmt(trade.total_amount) }}</strong></div>
                            <div><span>Buyer</span><strong>{{ trade.buyer.name }}</strong></div>
                            <div><span>Seller</span><strong>{{ trade.seller.name }}</strong></div>
                            <div><span>Origin / grade</span><strong>{{ [trade.listing.origin, trade.listing.grade].filter(Boolean).join(' · ') || 'See listing inspection' }}</strong></div>
                        </div>
                        <p v-if="!['delivered','cancelled'].includes(trade.status)" class="ce-reserved"><el-icon><CircleCheck /></el-icon> Agreed quantity is reserved against this listing while the trade is active.</p>
                        <p v-else class="ce-muted">{{ trade.status === 'delivered' ? 'Delivery was confirmed; the reservation is closed.' : 'The trade was cancelled and its reservation was released.' }}</p>
                        <div v-if="canCancel" class="ce-actions"><el-button type="danger" plain :loading="actionBusy" :disabled="actionBusy" @click="cancelTrade">Cancel trade and release reservation</el-button></div>
                    </section>

                    <section class="ce-panel">
                        <div class="ce-panel__title"><el-icon><DocumentChecked /></el-icon><h2 class="dp-headline-md">{{ trade.auction ? 'Auction award' : 'Signed agreement' }}</h2></div>
                        <template v-if="trade.agreement">
                            <div class="ce-agreement-actions">
                                <a v-if="trade.listing.id" class="ce-link ce-inspect-link" :href="route('inspection.listing', trade.listing.id)">Inspect original listing</a>
                                <a v-if="trade.buyer_request_id" class="ce-link" :href="route('buyer-requests.show', trade.buyer_request_id)">Open enquiry and negotiation</a>
                            </div>
                            <div class="ce-agreement-row">
                                <div><strong>{{ trade.agreement.reference }} · Version {{ trade.agreement.version }}</strong><span>{{ trade.agreement.status.replaceAll('_', ' ') }}</span></div>
                                <a class="ce-link" :href="trade.agreement.download_url" target="_blank" rel="noopener">Open agreement</a>
                            </div>
                            <div class="ce-signatures">
                                <div v-for="signature in trade.agreement.signatures" :key="signature.role" class="ce-signature">
                                    <el-icon><CircleCheck /></el-icon><span>{{ signature.role }} · {{ signature.name }}</span><time>{{ new Date(signature.signed_at).toLocaleString() }}</time>
                                </div>
                            </div>
                        </template>
                        <template v-else-if="trade.auction">
                            <p class="ce-muted">This trade was created from the administrator-confirmed auction award.</p>
                            <div class="ce-facts">
                                <div><span>Auction reference</span><strong>{{ trade.auction.reference }}</strong></div>
                                <div><span>Award status</span><strong>{{ trade.auction.status.replaceAll('_', ' ') }}</strong></div>
                                <div><span>Awarded quantity</span><strong>{{ fmt(trade.auction.quantity) }} {{ trade.auction.unit }}</strong></div>
                                <div><span>Winning price</span><strong>{{ trade.auction.currency }} {{ fmt(trade.auction.price) }} / {{ trade.auction.unit }}</strong></div>
                                <div><span>Selling basis</span><strong>{{ trade.auction.selling_basis || '—' }}</strong></div>
                                <div><span>Delivery</span><strong>{{ [trade.auction.delivery_location, trade.auction.delivery_timeframe].filter(Boolean).join(' · ') || '—' }}</strong></div>
                                <div v-if="trade.auction.payment_terms"><span>Payment terms</span><strong>{{ trade.auction.payment_terms }}</strong></div>
                                <div v-if="trade.auction.inspection_requirements"><span>Inspection requirements</span><strong>{{ trade.auction.inspection_requirements }}</strong></div>
                            </div>
                        </template>
                        <p v-else class="ce-muted">Agreement record unavailable.</p>
                    </section>

                    <section class="ce-panel">
                        <div class="ce-panel__title"><el-icon><Calendar /></el-icon><h2 class="dp-headline-md">Quality inspection</h2></div>
                        <p v-if="!trade.inspection" class="ce-muted">Seller requests an inspection before dispatch. The buyer acknowledges the inspection, then the existing inspection workflow records completion.</p>
                        <div v-else class="ce-inspection">
                            <span class="ce-status">{{ trade.inspection.status }}</span>
                            <span v-if="trade.inspection.result" class="ce-muted">Result: {{ trade.inspection.result }}</span>
                            <span v-if="trade.inspection.buyer_acknowledged_at" class="ce-muted">Buyer acknowledged {{ new Date(trade.inspection.buyer_acknowledged_at).toLocaleString() }}</span>
                            <span v-if="trade.inspection.completed_at" class="ce-muted">Completed {{ new Date(trade.inspection.completed_at).toLocaleString() }}</span>
                            <p v-if="trade.inspection.findings" class="ce-inspection__findings">{{ trade.inspection.findings }}</p>
                        </div>
                        <div v-if="trade.inspection_history.length > 1" class="ce-inspection-history">
                            <h3>Previous inspection records</h3>
                            <article v-for="inspection in trade.inspection_history.slice(1)" :key="inspection.id" class="ce-inspection-history__item">
                                <strong>{{ inspection.result || inspection.status }} · {{ new Date(inspection.created_at).toLocaleString() }}</strong>
                                <span v-if="inspection.completed_by_name">Recorded by {{ inspection.completed_by_name }}</span>
                                <p v-if="inspection.findings">{{ inspection.findings }}</p>
                            </article>
                        </div>
                        <div class="ce-actions">
                            <el-button v-if="canRequestInspection" type="primary" :loading="actionBusy" :disabled="actionBusy" @click="requestInspection">{{ trade.inspection?.status === 'failed' ? 'Request re-inspection' : 'Request quality inspection' }}</el-button>
                            <el-button v-if="canAcknowledgeInspection" type="primary" plain :loading="actionBusy" :disabled="actionBusy" @click="acknowledgeInspection">Acknowledge inspection</el-button>
                        </div>
                    </section>

                    <section class="ce-panel">
                        <div class="ce-panel__title"><el-icon><Van /></el-icon><h2 class="dp-headline-md">Dispatch and tracking</h2></div>
                        <p v-if="!trade.shipment_events.length" class="ce-muted">Tracking updates will appear here after inspection is complete and the seller records dispatch.</p>
                        <div v-else class="ce-timeline">
                            <article v-for="event in [...trade.shipment_events].reverse()" :key="event.id" class="ce-timeline__event">
                                <span class="ce-timeline__dot"></span>
                                <div><strong>{{ event.status.replaceAll('_', ' ') }}</strong><span>{{ event.location || 'Location not provided' }} · {{ new Date(event.event_at).toLocaleString() }}</span>
                                    <p v-if="event.carrier || event.tracking_number">{{ event.carrier }} {{ event.tracking_number }} <a v-if="event.tracking_url" :href="event.tracking_url" target="_blank" rel="noopener">Track shipment</a></p>
                                    <p v-if="event.notes">{{ event.notes }}</p>
                                    <small>Updated by {{ event.reported_by }}</small>
                                </div>
                            </article>
                        </div>
                        <el-form v-if="canRecordShipment && shipmentChoices.length" class="ce-shipment-form" label-position="top" @submit.prevent="recordShipment">
                            <el-form-item label="Tracking milestone" :error="shipmentForm.errors.status">
                                <el-select v-model="shipmentForm.status"><el-option v-for="status in shipmentChoices" :key="status" :label="status.replaceAll('_', ' ')" :value="status" /></el-select>
                            </el-form-item>
                            <div class="ce-form-row">
                                <el-form-item label="Carrier"><el-input v-model="shipmentForm.carrier" maxlength="120" /></el-form-item>
                                <el-form-item label="Tracking number" :error="shipmentForm.errors.tracking_number"><el-input v-model="shipmentForm.tracking_number" maxlength="120" /></el-form-item>
                            </div>
                            <el-form-item label="Tracking URL" :error="shipmentForm.errors.tracking_url"><el-input v-model="shipmentForm.tracking_url" type="url" maxlength="2048" /></el-form-item>
                            <div class="ce-form-row">
                                <el-form-item label="Current location"><el-input v-model="shipmentForm.location" maxlength="255" /></el-form-item>
                            <el-form-item label="Milestone description" :error="shipmentForm.errors.notes"><el-input v-model="shipmentForm.notes" type="textarea" maxlength="2000" /></el-form-item>
                            </div>
                            <div class="ce-actions">
                                <el-button type="primary" :loading="shipmentForm.processing" @click="recordShipment">Save tracking update</el-button>
                            </div>
                        </el-form>
                        <el-button v-if="canConfirmDelivery" type="success" :loading="actionBusy" :disabled="actionBusy" @click="confirmDelivery">Confirm delivery and complete trade</el-button>
                    </section>
                </main>
            </div>
        </div>
    </MainLayout>
</template>

<style scoped>
.ce-trade { max-width: 1280px; margin: 0 auto; padding: 20px 24px 40px; color: var(--dp-on-surface); }
.ce-trade__head { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; margin-bottom:16px; }
.ce-trade__head h1 { margin:8px 0 4px; }
.ce-trade__head p { margin:0; }
.ce-back,.ce-link { display:inline-flex; align-items:center; gap:6px; color:var(--dp-primary); font-weight:700; text-decoration:none; }
.ce-muted { color:var(--dp-on-surface-variant); }
.ce-status { display:inline-flex; padding:6px 10px; border:1px solid var(--card-border); border-radius:999px; color:var(--dp-primary); font-size:.75rem; font-weight:700; text-transform:capitalize; }
.ce-trade__progress { display:grid; grid-template-columns:repeat(5,minmax(100px,1fr)); gap:8px; margin-bottom:16px; }
.ce-step { display:flex; align-items:center; gap:8px; padding:10px; border-radius:8px; background:var(--dp-surface-container-low); color:var(--dp-on-surface-variant); text-transform:capitalize; }
.ce-step>span { width:23px; height:23px; display:grid; place-items:center; border:1px solid var(--card-border); border-radius:50%; font-size:.7rem; }
.ce-step strong { font-size:.75rem; }
.ce-step.is-complete { background:var(--dp-secondary-fixed); color:var(--dp-on-secondary-fixed); }
.ce-step.is-current { outline:2px solid var(--dp-primary); outline-offset:-2px; color:var(--dp-primary); }
.ce-trade__grid { display:grid; grid-template-columns:minmax(0,1fr); }
.ce-trade__main { display:grid; gap:14px; }
.ce-panel { padding:18px; border:1px solid var(--card-border); border-radius:12px; background:var(--dp-surface-container-lowest); }
.ce-panel__title { display:flex; align-items:center; gap:9px; margin-bottom:14px; color:var(--dp-primary); }
.ce-panel__title h2 { margin:0; color:var(--dp-on-surface); }
.ce-facts { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; }
.ce-facts>div { display:flex; flex-direction:column; gap:4px; }
.ce-facts span,.ce-agreement-row span { color:var(--dp-on-surface-variant); font-size:.75rem; }
.ce-facts strong { font-size:.9rem; }
.ce-reserved { display:flex; align-items:center; gap:7px; margin:16px 0 0; color:var(--dp-primary); font-size:.8rem; }
.ce-agreement-row { display:flex; justify-content:space-between; align-items:center; gap:12px; }
.ce-agreement-actions { display:flex; flex-wrap:wrap; gap:14px; margin-bottom:12px; }
.ce-agreement-row>div { display:flex; flex-direction:column; gap:4px; }
.ce-signatures { display:grid; gap:8px; margin-top:14px; }
.ce-signature { display:flex; align-items:center; gap:8px; font-size:.8rem; }
.ce-signature :deep(.el-icon) { color:var(--dp-primary); }
.ce-signature time { margin-left:auto; color:var(--dp-on-surface-variant); font-size:.7rem; }
.ce-inspection { display:flex; align-items:center; flex-wrap:wrap; gap:10px; }
.ce-inspection__findings { flex-basis:100%; margin:0; color:var(--dp-on-surface-variant); font-size:.8125rem; white-space:pre-wrap; }
.ce-inspection-history { display:grid; gap:8px; margin-top:14px; }
.ce-inspection-history h3 { margin:0; font-size:.8125rem; }
.ce-inspection-history__item { display:grid; gap:4px; padding:10px 12px; border:1px solid var(--card-border); border-radius:8px; font-size:.75rem; }
.ce-inspection-history__item span,.ce-inspection-history__item p { margin:0; color:var(--dp-on-surface-variant); }
.ce-inspection-admin { max-width:760px; margin-top:14px; }
.ce-actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:14px; }
.ce-timeline { display:grid; gap:0; margin:12px 0 16px; }
.ce-timeline__event { position:relative; display:flex; gap:12px; padding:0 0 18px; }
.ce-timeline__event:not(:last-child)::before { content:''; position:absolute; top:9px; bottom:-1px; left:4px; width:1px; background:var(--card-border); }
.ce-timeline__dot { position:relative; z-index:1; flex:0 0 9px; height:9px; margin-top:4px; border-radius:50%; background:var(--dp-primary); }
.ce-timeline__event>div { display:grid; gap:4px; font-size:.8rem; }
.ce-timeline__event span,.ce-timeline__event small { color:var(--dp-on-surface-variant); }
.ce-timeline__event p { margin:0; }
.ce-timeline__event a { color:var(--dp-primary); }
.ce-shipment-form { max-width:760px; margin-top:14px; }
.ce-form-row { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
.ce-shipment-form :deep(.el-select) { width:100%; }
@media(max-width:760px) {
    .ce-trade { padding:14px 12px 28px; }
    .ce-trade__head { align-items:flex-start; flex-direction:column; }
    .ce-trade__progress { grid-template-columns:1fr 1fr; }
    .ce-facts { grid-template-columns:1fr 1fr; }
    .ce-agreement-row { align-items:flex-start; flex-direction:column; }
    .ce-signature { align-items:flex-start; flex-wrap:wrap; }
    .ce-signature time { width:100%; margin-left:25px; }
    .ce-form-row { grid-template-columns:1fr; gap:0; }
}
</style>
