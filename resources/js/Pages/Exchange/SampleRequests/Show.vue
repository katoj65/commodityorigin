<script setup>
import { ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ElMessageBox } from 'element-plus';
import { ElNotification } from '@/utils/notification';
import { Box, Calendar, Check, CircleCheck, CircleClose, Clock, CoffeeCup, Coin, Document, Download, EditPen, Location, Search, Tickets, User, Van, Warning, WarningFilled } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({ sampleRequest: { type: Object, required: true }, isRequester: Boolean, isSeller: Boolean });
const page = usePage();
const actionBusy = ref(false);
const cancelDialogOpen = ref(false);
const responseForm = useForm({ action: '', message: '' });
const prepareForm = useForm({ preparation_notes: '' });
const today = new Date();
const localToday = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
const dispatchForm = useForm({ courier: '', tracking_reference: '', dispatch_date: localToday, expected_delivery_date: '', dispatch_notes: '' });
const trackingForm = useForm({ courier: props.sampleRequest.courier || '', tracking_reference: props.sampleRequest.tracking_reference || '', expected_delivery_date: props.sampleRequest.expected_delivery_date || '', dispatch_notes: props.sampleRequest.dispatch_notes || '' });
const clarificationForm = useForm({ message: '' });
const documentForm = useForm({ document: null });

const statusSteps = ['pending', 'accepted', 'preparing', 'dispatched', 'delivered'];
const purposeLabels = { quality_evaluation: 'Quality evaluation', laboratory_testing: 'Laboratory testing', roasting_trial: 'Roasting trial', commercial_evaluation: 'Commercial evaluation', other: 'Other' };
function label(value) { return String(value || '').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()); }
function when(value) { return value ? new Date(value).toLocaleString() : 'Not recorded'; }
function statusClass(status) { return `sr-status--${status}`; }
function submitSellerAction(action, message = '') {
  responseForm.action = action;
  responseForm.message = message;
  responseForm.post(route('sample-requests.seller-response', props.sampleRequest.id), { preserveScroll: true });
}
function sellerAction(action) {
  if (action === 'accept') { submitSellerAction(action); return; }
  const title = action === 'reject' ? 'Decline sample request' : 'Request clarification';
  const prompt = action === 'reject' ? 'Explain why this sample request cannot be fulfilled.' : 'Tell the buyer what information you need.';
  ElMessageBox.prompt(prompt, title, { inputType: 'textarea', inputValidator: (value) => value?.trim().length >= 5 || 'Enter at least 5 characters.' }).then(({ value }) => submitSellerAction(action, value)).catch(() => {});
}
function prepareSample() { prepareForm.post(route('sample-requests.prepare', props.sampleRequest.id), { preserveScroll: true }); }
function dispatchSample() { dispatchForm.post(route('sample-requests.dispatch', props.sampleRequest.id), { preserveScroll: true }); }
function updateTracking() { trackingForm.patch(route('sample-requests.tracking', props.sampleRequest.id), { preserveScroll: true }); }
function provideClarification() { clarificationForm.post(route('sample-requests.clarification', props.sampleRequest.id), { preserveScroll: true, onSuccess: () => clarificationForm.reset() }); }
function uploadDocument(event) {
  const file = event.target.files?.[0];
  if (!file) return;
  documentForm.document = file;
  documentForm.post(route('sample-requests.documents.store', props.sampleRequest.id), { forceFormData: true, preserveScroll: true, onSuccess: () => { documentForm.reset(); event.target.value = ''; } });
}
function confirmAction(action, title, message, text) {
  if (action === 'cancel') {
    cancelDialogOpen.value = true;
    return;
  }
  ElMessageBox.confirm(message, title, { confirmButtonText: text, cancelButtonText: 'Go back', type: action === 'cancel' ? 'warning' : 'success' }).then(() => {
    actionBusy.value = true;
    router.post(route(action === 'cancel' ? 'sample-requests.cancel' : 'sample-requests.delivery.confirm', props.sampleRequest.id), {}, { preserveScroll: true, onFinish: () => { actionBusy.value = false; } });
  }).catch(() => {});
}
function cancelSampleRequest() {
  if (actionBusy.value) return;
  actionBusy.value = true;
  router.post(route('sample-requests.cancel', props.sampleRequest.id), {}, {
    preserveScroll: true,
    onSuccess: () => { cancelDialogOpen.value = false; },
    onFinish: () => { actionBusy.value = false; },
  });
}
function stepState(step) {
  if (props.sampleRequest.status === 'rejected' || props.sampleRequest.status === 'cancelled') return step === props.sampleRequest.status ? 'is-current' : '';
  const current = statusSteps.indexOf(props.sampleRequest.status === 'clarification_requested' ? 'pending' : props.sampleRequest.status);
  return statusSteps.indexOf(step) < current ? 'is-done' : step === props.sampleRequest.status ? 'is-current' : '';
}
</script>

<template>
  <MainLayout title="Sample Request">
    <Head :title="`Sample Request ${sampleRequest.reference}`" />
    <main class="sr-detail">
      <header class="sr-detail-head">
        <div><p class="sr-kicker"><el-icon><Box /></el-icon>COFFEE SAMPLE</p><h1 class="dp-display-md">{{ sampleRequest.coffee_name }}</h1><p class="sr-muted">{{ sampleRequest.listing_reference }}<template v-if="sampleRequest.lot_reference"> · Physical lot {{ sampleRequest.lot_reference }}</template> · Requested {{ when(sampleRequest.created_at) }}</p></div>
        <span class="sr-status" :class="statusClass(sampleRequest.status)">{{ label(sampleRequest.status) }}</span>
      </header>
      <div v-if="Object.keys(page.props.errors || {}).length" class="sr-errors" role="alert"><p v-for="(message, field) in page.props.errors" :key="field">{{ message }}</p></div>

      <section v-if="!['rejected','cancelled'].includes(sampleRequest.status)" class="sr-progress" aria-label="Sample request progress">
        <div v-for="step in statusSteps" :key="step" :class="stepState(step)"><i><el-icon v-if="stepState(step) === 'is-done'"><Check /></el-icon><el-icon v-else-if="step === sampleRequest.status"><CircleCheck /></el-icon></i><span>{{ label(step) }}</span></div>
      </section>
      <div v-else class="sr-closed-state"><el-icon><CircleClose /></el-icon><span>{{ sampleRequest.status === 'rejected' ? 'Seller declined this request.' : 'This request was cancelled.' }}</span><strong v-if="sampleRequest.seller_response">{{ sampleRequest.seller_response }}</strong></div>

      <div class="sr-detail-grid">
        <div class="sr-main">
          <section class="sr-panel">
            <header class="sr-panel-head"><div><h2><el-icon><Tickets /></el-icon>Request information</h2><p>Sample, coffee and commercial preferences</p></div></header>
            <div class="sr-facts">
              <div><span>Requested quantity</span><strong>{{ Number(sampleRequest.quantity).toLocaleString() }} {{ sampleRequest.unit }}</strong></div>
              <div><span>Sample purpose</span><strong>{{ purposeLabels[sampleRequest.purpose] || label(sampleRequest.purpose) }}</strong></div>
              <div><span>Coffee type</span><strong>{{ sampleRequest.lot?.type || 'Not recorded' }}</strong></div>
              <div><span>Grade and process</span><strong>{{ [sampleRequest.lot?.grade, sampleRequest.lot?.process].filter(Boolean).join(' · ') || 'Not recorded' }}</strong></div>
              <div><span>Sample cost preference</span><strong>{{ sampleRequest.sample_cost_preference === 'prefer_free' ? 'Prefer free sample' : 'Willing to pay' }}</strong></div>
              <div><span>Courier costs</span><strong>{{ sampleRequest.buyer_covers_shipping ? 'Buyer can cover shipping' : 'To be discussed' }}</strong></div>
            </div>
            <div v-if="sampleRequest.requirements || sampleRequest.commercial_notes" class="sr-note-grid">
              <div v-if="sampleRequest.requirements"><span>Sample requirements</span><p>{{ sampleRequest.requirements }}</p></div>
              <div v-if="sampleRequest.commercial_notes"><span>Commercial notes</span><p>{{ sampleRequest.commercial_notes }}</p></div>
            </div>
          </section>

          <section class="sr-panel">
            <header class="sr-panel-head"><div><h2><el-icon><Van /></el-icon>Delivery and tracking</h2><p>Recipient, destination and seller fulfilment details</p></div></header>
            <div class="sr-facts">
              <div><span>Recipient</span><strong>{{ sampleRequest.recipient_name }}<small v-if="sampleRequest.organisation">{{ sampleRequest.organisation }}</small></strong></div>
              <div><span>Contact</span><strong><a :href="`mailto:${sampleRequest.contact_email}`">{{ sampleRequest.contact_email }}</a><small><a :href="`tel:${sampleRequest.contact_phone}`">{{ sampleRequest.contact_phone }}</a></small></strong></div>
              <div><span>Destination</span><strong>{{ [sampleRequest.city, sampleRequest.destination_country].filter(Boolean).join(', ') }}</strong></div>
              <div><span>Delivery address</span><strong>{{ [sampleRequest.delivery_address, sampleRequest.postal_code].filter(Boolean).join(', ') }}</strong></div>
              <div><span>Preferred method</span><strong>{{ sampleRequest.delivery_method || 'Not specified' }}</strong></div>
              <div><span>Instructions</span><strong>{{ sampleRequest.delivery_instructions || 'None provided' }}</strong></div>
              <div><span>Courier</span><strong>{{ sampleRequest.courier || 'Not dispatched' }}</strong></div>
              <div><span>Tracking reference</span><strong>{{ sampleRequest.tracking_reference || 'Not available' }}</strong></div>
              <div><span>Dispatched</span><strong>{{ when(sampleRequest.dispatched_at) }}</strong></div>
              <div><span>Expected delivery</span><strong>{{ sampleRequest.expected_delivery_date || 'Not recorded' }}</strong></div>
              <div><span>Receipt confirmed</span><strong>{{ when(sampleRequest.delivered_at) }}</strong></div>
            </div>
            <div v-if="sampleRequest.seller_response || sampleRequest.preparation_notes || sampleRequest.dispatch_notes" class="sr-note-grid">
              <div v-if="sampleRequest.seller_response"><span>Latest seller response</span><p>{{ sampleRequest.seller_response }}</p></div>
              <div v-if="sampleRequest.preparation_notes"><span>Preparation notes · {{ when(sampleRequest.prepared_at) }}</span><p>{{ sampleRequest.preparation_notes }}</p></div>
              <div v-if="sampleRequest.dispatch_notes"><span>Dispatch notes</span><p>{{ sampleRequest.dispatch_notes }}</p></div>
            </div>
          </section>

          <section class="sr-panel">
            <header class="sr-panel-head"><div><h2><el-icon><Document /></el-icon>Supporting documents</h2><p>Private files shared by the sample request participants</p></div></header>
            <div v-if="sampleRequest.documents?.length" class="sr-documents"><a v-for="document in sampleRequest.documents" :key="document.id" :href="document.download_url"><el-icon><Document /></el-icon><span><strong>{{ document.name }}</strong><small>{{ document.uploaded_by }} · {{ when(document.created_at) }}</small></span><el-icon><Download /></el-icon></a></div>
            <p v-else class="sr-empty-note">No supporting documents have been added.</p>
            <label v-if="isSeller && ['accepted','preparing','dispatched'].includes(sampleRequest.status)" class="sr-upload"><span>Add a dispatch or sample document (PDF, image or Word, up to 10 MB)</span><input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" :disabled="documentForm.processing" @change="uploadDocument" /><small v-if="documentForm.errors.document">{{ documentForm.errors.document }}</small></label>
          </section>

          <section class="sr-panel">
            <header class="sr-panel-head"><div><h2><el-icon><Clock /></el-icon>Request history</h2><p>Recorded actions by the buyer and seller</p></div></header>
            <div class="sr-history"><article v-for="event in sampleRequest.activities" :key="event.id"><i><el-icon><CircleCheck /></el-icon></i><div><strong>{{ label(event.event_type) }}</strong><p v-if="event.message">{{ event.message }}</p><small>{{ event.actor }} · {{ when(event.created_at) }}</small></div></article></div>
          </section>
        </div>

        <aside class="sr-side">
          <section class="sr-panel sr-participants">
            <header class="sr-panel-head"><div><h2><el-icon><User /></el-icon>Participants</h2></div></header>
            <div v-for="party in [{label:'Buyer',data:sampleRequest.requester},{label:'Seller',data:sampleRequest.seller}]" :key="party.label" class="sr-party-card"><small>{{ party.label }}</small><strong>{{ party.data?.name || 'Account unavailable' }}</strong><a v-if="party.data?.email" :href="`mailto:${party.data.email}`">{{ party.data.email }}</a><a v-if="party.data?.phone" :href="`tel:${party.data.phone}`">{{ party.data.phone }}</a></div>
          </section>

          <section v-if="isSeller && ['pending','clarification_requested'].includes(sampleRequest.status)" class="sr-panel sr-action-panel">
            <header class="sr-panel-head"><div><h2><el-icon><EditPen /></el-icon>Review request</h2><p>Respond to the buyer’s sample request.</p></div></header>
            <p v-if="responseForm.errors.status || responseForm.errors.message" class="sr-error">{{ responseForm.errors.status || responseForm.errors.message }}</p>
            <button class="sr-button sr-button--primary" :disabled="responseForm.processing" @click="sellerAction('accept')"><el-icon><Check /></el-icon>Accept request</button>
            <button class="sr-button sr-button--secondary" :disabled="responseForm.processing" @click="sellerAction('clarify')"><el-icon><Search /></el-icon>Ask for clarification</button>
            <button class="sr-button sr-button--danger" :disabled="responseForm.processing" @click="sellerAction('reject')"><el-icon><CircleClose /></el-icon>Decline request</button>
          </section>

          <section v-if="isSeller && sampleRequest.status === 'accepted'" class="sr-panel sr-action-panel">
            <header class="sr-panel-head"><div><h2><el-icon><CoffeeCup /></el-icon>Prepare sample</h2><p>Start fulfilment when preparation begins.</p></div></header>
            <label class="sr-field">Preparation notes<textarea v-model="prepareForm.preparation_notes" rows="3" maxlength="2000" placeholder="Optional update for the buyer" /></label>
            <button class="sr-button sr-button--primary" :disabled="prepareForm.processing" @click="prepareSample">{{ prepareForm.processing ? 'Saving…' : 'Mark as preparing' }}</button>
          </section>

          <section v-if="isSeller && sampleRequest.status === 'preparing'" class="sr-panel sr-action-panel">
            <header class="sr-panel-head"><div><h2><el-icon><Van /></el-icon>Dispatch sample</h2><p>Courier and tracking are required before dispatch.</p></div></header>
            <label class="sr-field">Courier<input v-model="dispatchForm.courier" maxlength="160" /></label>
            <label class="sr-field">Tracking reference<input v-model="dispatchForm.tracking_reference" maxlength="160" /></label>
            <label class="sr-field">Dispatch date<input v-model="dispatchForm.dispatch_date" type="date" /></label>
            <label class="sr-field">Expected delivery<input v-model="dispatchForm.expected_delivery_date" type="date" /></label>
            <label class="sr-field">Dispatch notes<textarea v-model="dispatchForm.dispatch_notes" rows="2" maxlength="2000" /></label>
            <p v-if="dispatchForm.errors.courier || dispatchForm.errors.tracking_reference || dispatchForm.errors.dispatch_date" class="sr-error">{{ dispatchForm.errors.courier || dispatchForm.errors.tracking_reference || dispatchForm.errors.dispatch_date }}</p>
            <button class="sr-button sr-button--primary" :disabled="dispatchForm.processing" @click="dispatchSample">{{ dispatchForm.processing ? 'Saving…' : 'Mark as dispatched' }}</button>
          </section>

          <section v-if="isSeller && sampleRequest.status === 'dispatched'" class="sr-panel sr-action-panel">
            <header class="sr-panel-head"><div><h2><el-icon><Van /></el-icon>Update tracking</h2><p>Share the latest courier information.</p></div></header>
            <label class="sr-field">Courier<input v-model="trackingForm.courier" maxlength="160" /></label>
            <label class="sr-field">Tracking reference<input v-model="trackingForm.tracking_reference" maxlength="160" /></label>
            <label class="sr-field">Expected delivery<input v-model="trackingForm.expected_delivery_date" type="date" /></label>
            <label class="sr-field">Dispatch notes<textarea v-model="trackingForm.dispatch_notes" rows="2" maxlength="2000" /></label>
            <button class="sr-button sr-button--primary" :disabled="trackingForm.processing" @click="updateTracking">{{ trackingForm.processing ? 'Saving…' : 'Save tracking update' }}</button>
          </section>

          <section v-if="isRequester && sampleRequest.status === 'clarification_requested'" class="sr-panel sr-action-panel">
            <header class="sr-panel-head"><div><h2><el-icon><Search /></el-icon>Seller needs more information</h2><p>{{ sampleRequest.seller_response }}</p></div></header>
            <label class="sr-field">Your clarification<textarea v-model="clarificationForm.message" rows="4" minlength="5" maxlength="2000" /></label>
            <p v-if="clarificationForm.errors.message" class="sr-error">{{ clarificationForm.errors.message }}</p>
            <button class="sr-button sr-button--primary" :disabled="clarificationForm.processing || clarificationForm.message.trim().length < 5" @click="provideClarification">{{ clarificationForm.processing ? 'Sending…' : 'Send clarification' }}</button>
          </section>

          <section v-if="isRequester && sampleRequest.status === 'dispatched'" class="sr-panel sr-action-panel">
            <header class="sr-panel-head"><div><h2><el-icon><Check /></el-icon>Confirm receipt</h2><p>Confirm only after the sample has arrived.</p></div></header>
            <button class="sr-button sr-button--primary" :disabled="actionBusy" @click="confirmAction('deliver', 'Confirm sample receipt', 'Confirm that you have received this coffee sample?', 'Confirm receipt')">{{ actionBusy ? 'Saving…' : 'Confirm delivery' }}</button>
          </section>

          <section v-if="isRequester && sampleRequest.status === 'pending'" class="sr-panel sr-action-panel">
            <button class="sr-button sr-button--danger" :disabled="actionBusy" @click="confirmAction('cancel', 'Cancel sample request', 'This cancels the pending request. The history will remain available to both participants.', 'Cancel request')">Cancel pending request</button>
          </section>
        </aside>
      </div>
    </main>
    <el-dialog
      v-model="cancelDialogOpen"
      width="min(460px, calc(100vw - 28px))"
      align-center
      :show-close="false"
      :close-on-click-modal="!actionBusy"
      :close-on-press-escape="!actionBusy"
      class="sr-cancel-modal"
    >
      <template #header>
        <div class="sr-cancel-modal__head">
          <span class="sr-cancel-modal__icon"><el-icon><WarningFilled /></el-icon></span>
          <div class="sr-cancel-modal__heading">
            <span>Sample request · {{ sampleRequest.reference }}</span>
            <h2 id="cancel-sample-title">Cancel this request?</h2>
          </div>
          <button type="button" class="sr-cancel-modal__close" aria-label="Close dialog" :disabled="actionBusy" @click="cancelDialogOpen = false"><el-icon><CircleClose /></el-icon></button>
        </div>
      </template>

      <div class="sr-cancel-modal__body" aria-labelledby="cancel-sample-title">
        <p>Cancel your sample request for <strong>{{ sampleRequest.coffee_name }}</strong>? The seller will no longer be able to respond. The request and its history will remain available to both participants.</p>
        <div v-if="page.props.errors?.status" class="sr-cancel-modal__error" role="alert"><el-icon><Warning /></el-icon>{{ page.props.errors.status }}</div>
      </div>

      <template #footer>
        <div class="sr-cancel-modal__actions">
          <button type="button" class="sr-cancel-modal__button sr-cancel-modal__button--quiet" :disabled="actionBusy" @click="cancelDialogOpen = false">Keep request</button>
          <button type="button" class="sr-cancel-modal__button sr-cancel-modal__button--danger" :disabled="actionBusy" @click="cancelSampleRequest">
            <el-icon v-if="actionBusy" class="is-loading"><Clock /></el-icon>
            {{ actionBusy ? 'Cancelling…' : 'Cancel sample request' }}
          </button>
        </div>
      </template>
    </el-dialog>
  </MainLayout>
</template>

<style scoped>
.sr-detail { display:grid; gap:14px; margin-top:-24px; color:var(--dp-on-surface); font-family:var(--dp-font-sans); }
.sr-detail-head { display:flex; align-items:flex-start; justify-content:space-between; gap:15px; padding-bottom:14px; border-bottom:1px solid var(--dp-outline-variant); }
.sr-detail-head h1 { margin:0 0 5px; }
.sr-detail-head p { margin:0; }
.sr-kicker { display:flex; align-items:center; gap:5px; margin-bottom:4px !important; color:var(--dp-on-surface-variant); font-size:11px; font-weight:750; letter-spacing:.06em; }
.sr-kicker .el-icon { color:var(--dp-primary); }
.sr-muted { color:var(--dp-on-surface-variant); font-size:13px; }
.sr-status { display:inline-flex; flex:none; padding:5px 9px; border-radius:5px; background:var(--dp-surface-container-high); color:var(--dp-on-surface-variant); font-size:11px; font-weight:750; text-transform:uppercase; }
.sr-status--pending,.sr-status--accepted,.sr-status--preparing { background:var(--dp-secondary-fixed); color:var(--dp-on-secondary-fixed); }
.sr-status--rejected,.sr-status--cancelled { background:var(--dp-error-container); color:var(--dp-on-error-container); }
.sr-status--dispatched,.sr-status--delivered { background:var(--dp-primary-container); color:var(--dp-on-primary-container); }
.sr-progress { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:6px; }
.sr-progress > div { display:grid; justify-items:center; gap:5px; color:var(--dp-on-surface-variant); font-size:12px; text-transform:capitalize; }
.sr-progress i { display:grid; width:26px; height:26px; place-items:center; border:1px solid var(--dp-outline-variant); border-radius:50%; background:var(--dp-surface-container-low); font-style:normal; }
.sr-progress .is-current { color:var(--dp-primary); font-weight:700; }
.sr-progress .is-current i,.sr-progress .is-done i { border-color:var(--dp-primary); background:var(--dp-primary); color:var(--dp-on-primary); }
.sr-closed-state { display:flex; align-items:center; gap:8px; padding:10px 12px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-low); color:var(--dp-on-surface); font-size:13px; }
.sr-closed-state > .el-icon { color:var(--dp-error); }
.sr-closed-state strong { margin-left:auto; color:var(--dp-on-surface-variant); font-weight:500; }
.sr-detail-grid { display:grid; grid-template-columns:minmax(0,1fr) 300px; align-items:start; gap:14px; }
.sr-main,.sr-side { display:grid; min-width:0; gap:12px; }
.sr-side { position:sticky; top:16px; }
.sr-panel { display:grid; min-width:0; align-content:start; gap:12px; padding:16px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); box-shadow:var(--dp-card-shadow); }
.sr-panel-head { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; }
.sr-panel-head h2 { display:flex; align-items:center; gap:7px; margin:0; font-size:15px; font-weight:750; }
.sr-panel-head h2 .el-icon { color:var(--dp-primary); }
.sr-panel-head p { margin:4px 0 0; color:var(--dp-on-surface-variant); font-size:13px; line-height:1.45; }
.sr-facts { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; }
.sr-facts > div { display:grid; min-width:0; align-content:start; gap:4px; padding:9px; border:1px solid var(--dp-outline-variant); border-radius:7px; background:var(--dp-surface-container-low); }
.sr-facts span,.sr-note-grid span { color:var(--dp-on-surface-variant); font-size:12px; font-weight:650; }
.sr-facts strong { min-width:0; color:var(--dp-on-surface); font-size:13px; line-height:1.45; overflow-wrap:anywhere; }
.sr-facts strong small { display:block; margin-top:3px; color:var(--dp-on-surface-variant); font-size:11px; font-weight:450; }
.sr-facts a { color:var(--dp-primary); text-decoration:none; }
.sr-facts a:hover { text-decoration:underline; }
.sr-note-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
.sr-note-grid > div { padding:10px; border-radius:7px; background:var(--dp-surface-container-low); }
.sr-note-grid p { margin:4px 0 0; color:var(--dp-on-surface); font-size:13px; line-height:1.5; white-space:pre-wrap; overflow-wrap:anywhere; }
.sr-documents { display:grid; gap:6px; }
.sr-documents a { display:flex; align-items:center; gap:9px; padding:9px; border:1px solid var(--dp-outline-variant); border-radius:7px; color:var(--dp-primary); text-decoration:none; }
.sr-documents a > span { display:grid; flex:1; min-width:0; gap:3px; }
.sr-documents strong { overflow:hidden; color:var(--dp-on-surface); font-size:13px; text-overflow:ellipsis; }
.sr-documents small,.sr-empty-note { color:var(--dp-on-surface-variant); font-size:12px; }
.sr-empty-note { margin:0; }
.sr-upload { display:grid; gap:6px; padding-top:9px; border-top:1px solid var(--dp-outline-variant); color:var(--dp-on-surface-variant); font-size:12px; }
.sr-upload input { max-width:100%; font-size:12px; }
.sr-upload small,.sr-error { color:var(--dp-error); font-size:12px; }
.sr-errors { display:grid; gap:4px; padding:9px 11px; border-radius:7px; background:var(--dp-error-container); color:var(--dp-on-error-container); font-size:12px; }
.sr-errors p { margin:0; }
.sr-history { display:grid; gap:0; }
.sr-history article { position:relative; display:grid; grid-template-columns:20px 1fr; gap:9px; padding:0 0 13px; }
.sr-history article:not(:last-child)::before { position:absolute; top:18px; bottom:0; left:9px; width:1px; background:var(--dp-outline-variant); content:''; }
.sr-history article > i { z-index:1; display:grid; width:19px; height:19px; place-items:center; border:1px solid var(--dp-outline-variant); border-radius:50%; background:var(--dp-surface-container-lowest); color:var(--dp-primary); font-style:normal; font-size:12px; }
.sr-history article > div { display:grid; gap:3px; min-width:0; }
.sr-history strong { font-size:13px; }
.sr-history p { margin:0; color:var(--dp-on-surface-variant); font-size:13px; white-space:pre-wrap; }
.sr-history small { color:var(--dp-on-surface-variant); font-size:12px; }
.sr-party-card { display:grid; gap:4px; padding:10px; border:1px solid var(--dp-outline-variant); border-radius:7px; background:var(--dp-surface-container-low); }
.sr-party-card small { color:var(--dp-on-surface-variant); font-size:11px; font-weight:700; text-transform:uppercase; }
.sr-party-card strong { font-size:14px; }
.sr-party-card a { color:var(--dp-primary); font-size:13px; text-decoration:none; overflow-wrap:anywhere; }
.sr-action-panel { gap:9px; }
.sr-button { display:inline-flex; min-height:36px; align-items:center; justify-content:center; gap:7px; padding:7px 10px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); color:var(--dp-on-surface); font:650 13px var(--dp-font-sans); cursor:pointer; }
.sr-button:disabled { cursor:not-allowed; opacity:.5; }
.sr-button--primary { border-color:var(--dp-primary); background:var(--dp-primary); color:var(--dp-on-primary); }
.sr-button--danger { color:var(--dp-error); }
.sr-field { display:grid; gap:5px; color:var(--dp-on-surface-variant); font-size:12px; font-weight:650; }
.sr-field input,.sr-field textarea { width:100%; box-sizing:border-box; padding:8px 9px; border:1px solid var(--dp-outline-variant); border-radius:6px; background:var(--dp-surface-container-lowest); color:var(--dp-on-surface); font:13px var(--dp-font-sans); }
.sr-field textarea { resize:vertical; }
:global(.el-dialog.sr-cancel-modal) { overflow:hidden; padding:0; border-radius:8px; }
:global(.el-dialog.sr-cancel-modal .el-dialog__header) { margin:0; padding:0; }
:global(.el-dialog.sr-cancel-modal .el-dialog__body) { padding:0; }
:global(.el-dialog.sr-cancel-modal .el-dialog__footer) { padding:0; }
.sr-cancel-modal__head { display:flex; align-items:center; gap:12px; padding:18px 20px; border-bottom:1px solid var(--dp-outline-variant); }
.sr-cancel-modal__icon { display:grid; width:38px; height:38px; flex:none; place-items:center; border-radius:7px; background:var(--dp-error-container); color:var(--dp-error); font-size:18px; }
.sr-cancel-modal__heading { flex:1; min-width:0; }
.sr-cancel-modal__heading > span { color:var(--dp-on-surface-variant); font-size:12px; }
.sr-cancel-modal__heading h2 { margin:2px 0 0; color:var(--dp-on-surface); font-size:18px; font-weight:700; }
.sr-cancel-modal__close { display:grid; width:32px; height:32px; flex:none; place-items:center; border:0; border-radius:6px; background:transparent; color:var(--dp-on-surface-variant); cursor:pointer; }
.sr-cancel-modal__close:hover:not(:disabled) { background:var(--dp-surface-container-high); color:var(--dp-on-surface); }
.sr-cancel-modal__close:disabled { cursor:not-allowed; opacity:.5; }
.sr-cancel-modal__body { padding:18px 20px; color:var(--dp-on-surface-variant); font-size:14px; line-height:1.6; }
.sr-cancel-modal__body p { margin:0; }
.sr-cancel-modal__body strong { color:var(--dp-on-surface); }
.sr-cancel-modal__error { display:flex; align-items:flex-start; gap:7px; margin-top:12px; padding:9px 10px; border-radius:6px; background:var(--dp-error-container); color:var(--dp-on-error-container); font-size:13px; }
.sr-cancel-modal__actions { display:flex; justify-content:flex-end; gap:8px; padding:13px 20px; border-top:1px solid var(--dp-outline-variant); background:var(--dp-surface-container-low); }
.sr-cancel-modal__button { display:inline-flex; min-height:36px; align-items:center; justify-content:center; gap:7px; padding:7px 12px; border:1px solid var(--dp-outline-variant); border-radius:6px; font:650 13px var(--dp-font-sans); cursor:pointer; }
.sr-cancel-modal__button:disabled { cursor:not-allowed; opacity:.55; }
.sr-cancel-modal__button--quiet { background:var(--dp-surface-container-lowest); color:var(--dp-on-surface); }
.sr-cancel-modal__button--danger { border-color:var(--dp-error); background:var(--dp-error); color:var(--dp-on-error, #fff); }
@media(max-width:520px) { .sr-cancel-modal__head,.sr-cancel-modal__body { padding-right:16px; padding-left:16px; } .sr-cancel-modal__actions { flex-direction:column-reverse; padding:12px 16px; } .sr-cancel-modal__button { width:100%; } }
@media(max-width:1000px) { .sr-detail-grid { grid-template-columns:minmax(0,1fr) 260px; } .sr-facts { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media(max-width:760px) { .sr-detail-grid { grid-template-columns:1fr; } .sr-side { position:static; grid-row:1; } .sr-participants { grid-template-columns:1fr 1fr; } .sr-participants .sr-panel-head { grid-column:1/-1; } }
@media(max-width:520px) { .sr-detail-head { align-items:flex-start; flex-direction:column; } .sr-progress { gap:3px; } .sr-progress > div { font-size:10px; text-align:center; } .sr-facts,.sr-note-grid { grid-template-columns:1fr 1fr; } .sr-panel { padding:12px; } .sr-closed-state { align-items:flex-start; flex-wrap:wrap; } .sr-closed-state strong { flex-basis:100%; margin-left:0; } }
</style>
