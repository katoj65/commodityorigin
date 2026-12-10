<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ElMessage, ElMessageBox, ElNotification } from 'element-plus';
import {
    ArrowRight, Calendar, CircleCheck, CircleClose, Clock, Coin, Close, WarningFilled,
    ChatLineRound, CoffeeCup, CollectionTag, EditPen, Files, Grid,
    InfoFilled, Location, Medal, Operation, ShoppingCart, Tickets, Van, Upload, Document, User,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    buyerRequest: { type: Object, required: true },
    quotes: { type: Array, default: () => [] },
    isAdmin: Boolean,
    canRecordOffer: Boolean,
    participantBusinesses: { type: Array, default: () => [] },
    currencies: { type: Array, default: () => [] },
    failedNotifications: { type: Number, default: 0 },
    isRequestCreator: Boolean,
    canRespond: Boolean,
    isRequestingPartyParticipant: Boolean,
    currentUserName: { type: String, default: '' },
    activity: { type: Array, default: () => [] },
    agreement: { type: Object, default: null },
    participation: { type: Object, default: null },
    participatingBusinessIds: { type: Array, default: () => [] },
    canAcceptInterest: Boolean,
    processingMethods: { type: Array, default: () => [] },
    incoterms: { type: Array, default: () => [] },
});

const quoteOpen = ref(false);
const selectedQuote = ref(null);
const requestStatusDialogOpen = ref(false);
const requestedRequestStatus = ref(null);
const requestStatusProcessing = ref(false);
const signatureOpen = ref(false);
const selectedInterestBusinessId = ref('');
const uploadInput = ref(null);
const signatureForm = useForm({ party_role: '', business_profile_id: '', signer_name: props.currentUserName, signer_title: '', signature_representation: props.currentUserName, consent_to_sign: false });
const changeForm = useForm({ message: '' });
const agreementTerms = useForm({ buyer_responsibilities: props.agreement?.data?.terms?.buyer_responsibilities || '', seller_responsibilities: props.agreement?.data?.terms?.seller_responsibilities || '', compliance_requirements: props.agreement?.data?.terms?.compliance_requirements || '', governing_law: props.agreement?.data?.terms?.governing_law || '', dispute_resolution: props.agreement?.data?.terms?.dispute_resolution || '' });
const documentForm = useForm({ title: '', category: 'due_diligence', description: '', file: null });
const quoteForm = useForm({ business_profile_id: '', quantity: '', unit: props.buyerRequest.unit || 'kg', unit_price: '', currency: '', origin: '', available_from: '', delivery_terms: '', valid_until: '', notes: '', quality_specifications: '', processing_method: '', destination: '', incoterm: '', expected_delivery_date: '', payment_terms: '', packaging: '', quality_conditions: '', inspection_conditions: '', additional_conditions: '' });
const canRecordOffer = computed(() => props.canRecordOffer && ['published', 'pending', 'negotiating'].includes(props.buyerRequest.status));
const quoteChoices = computed(() => props.participantBusinesses.map((business) => ({ ...business, quote: props.quotes.find((quote) => Number(quote.business_profile_id) === Number(business.id)) })));
const activeQuoteChoices = computed(() => quoteChoices.value.filter((business) => props.participatingBusinessIds.map(Number).includes(Number(business.id))));
const businessesToAccept = computed(() => props.participantBusinesses.filter((business) => !props.participatingBusinessIds.map(Number).includes(Number(business.id)) && Number(business.id) !== Number(props.buyerRequest.buyer_business_profile_id)));
const canSubmitQuote = computed(() => props.canRespond && props.participation && canRecordOffer.value);

function openQuote(choice = null) {
    selectedQuote.value = choice?.quote || null;
    quoteForm.reset(); quoteForm.clearErrors();
    if (choice?.quote) quoteForm.defaults({ ...choice.quote, business_profile_id: choice.id });
    else quoteForm.defaults({ business_profile_id: choice?.id || '', quantity: props.buyerRequest.quantity || '', unit: props.buyerRequest.unit || 'kg', unit_price: '', currency: '', origin: '', available_from: '', delivery_terms: '', valid_until: '', notes: '', quality_specifications: '', processing_method: '', destination: props.buyerRequest.destination || '', incoterm: '', expected_delivery_date: '', payment_terms: '', packaging: '', quality_conditions: '', inspection_conditions: '', additional_conditions: '' });
    quoteForm.reset();
    quoteOpen.value = true;
}
function submitQuote() {
    const options = { preserveScroll: true, onSuccess: () => { quoteOpen.value = false; ElNotification({ title: selectedQuote.value ? 'Quotation revised' : 'Quotation submitted', message: 'The quotation and its version history have been saved.', type: 'success' }); } };
    if (selectedQuote.value) quoteForm.patch(route('buyer-requests.quotes.update', [props.buyerRequest.id, selectedQuote.value.id]), options);
    else quoteForm.post(route('buyer-requests.quotes.store', props.buyerRequest.id), options);
}
function review(quote, status) {
    ElMessageBox.confirm(`Approve quotation version ${quote.current_version}? This will prepare the agreement for these terms.`, 'Approve quotation', { confirmButtonText: 'Approve version', cancelButtonText: 'Continue review', type: 'success' }).then(() => {
        router.post(route('buyer-requests.quotes.approve', [props.buyerRequest.id, quote.id]), { version: quote.current_version }, { preserveScroll: true, onSuccess: () => ElMessage.success('Quotation approved; agreement prepared.') });
    }).catch(() => {});
}
function requestChanges(quote) { changeForm.reset(); ElMessageBox.prompt('Explain the changes required from the seller.', 'Request quotation changes', { inputType: 'textarea', inputValidator: (value) => value?.trim().length >= 5 || 'Enter at least 5 characters.' }).then(({ value }) => { router.post(route('buyer-requests.quotes.request-changes', [props.buyerRequest.id, quote.id]), { message: value }, { preserveScroll: true, onSuccess: () => ElMessage.success('Change request sent.') }); }).catch(() => {}); }
function closeRequest(status) {
    requestedRequestStatus.value = status;
    requestStatusDialogOpen.value = true;
}
function confirmRequestStatusChange() {
    if (!requestedRequestStatus.value || requestStatusProcessing.value) return;

    requestStatusProcessing.value = true;
    router.patch(route('buyer-requests.close', props.buyerRequest.id), { status: requestedRequestStatus.value }, {
        preserveScroll: true,
        onSuccess: () => {
            requestStatusDialogOpen.value = false;
            ElNotification({ title: 'Request updated', message: `The purchase request is ${requestedRequestStatus.value}.`, type: 'success' });
        },
        onFinish: () => { requestStatusProcessing.value = false; },
    });
}
function quantityText(quantity, unit) { return `${Number(quantity).toLocaleString()} ${unit}`; }
function acceptInterest(id = selectedInterestBusinessId.value || businessesToAccept.value[0]?.id) { if (!id) return; router.post(route('buyer-requests.participate', props.buyerRequest.id), { business_profile_id: id }, { preserveScroll: true, onSuccess: () => ElNotification({ title: 'Interest accepted', message: 'Your selected business can now submit a quotation.', type: 'success' }) }); }
function openSignature(role) { signatureForm.reset(); signatureForm.party_role = role; signatureForm.business_profile_id = role === 'buyer' ? props.buyerRequest.buyer_business_profile_id : props.agreement?.seller_business_profile_id; signatureForm.signer_name = props.currentUserName; signatureForm.signature_representation = props.currentUserName; signatureOpen.value = true; }
function signAgreement() { signatureForm.post(route('buyer-requests.agreements.sign', [props.buyerRequest.id, props.agreement.id]), { preserveScroll: true, onSuccess: () => { signatureOpen.value = false; ElNotification({ title: 'Signature recorded', message: 'Your signature is bound to this agreement version and its hash.', type: 'success' }); } }); }
function requestAgreementChanges() { ElMessageBox.prompt('Explain the required agreement changes. The current version will be preserved as superseded.', 'Request agreement changes', { inputType: 'textarea', inputValidator: (value) => value?.trim().length >= 5 || 'Enter at least 5 characters.' }).then(({ value }) => router.post(route('buyer-requests.agreements.request-changes', [props.buyerRequest.id, props.agreement.id]), { message: value }, { preserveScroll: true })).catch(() => {}); }
function updateTerms() { agreementTerms.patch(route('buyer-requests.agreements.terms', [props.buyerRequest.id, agreement.value.id]), { preserveScroll: true, onSuccess: () => ElNotification({ title: 'Agreement updated', message: 'Terms saved before signature.', type: 'success' }) }); }
function uploadRequestedDocument() { documentForm.post(route('buyer-requests.agreements.documents.store', [props.buyerRequest.id, agreement.value.id]), { forceFormData: true, preserveScroll: true, onSuccess: () => { documentForm.reset(); if (uploadInput.value) uploadInput.value.value = ''; ElNotification({ title: 'Document uploaded', message: 'Your supporting file was added to the transaction.', type: 'success' }); } }); }
function statusTone(status) {
    if (['published', 'pending', 'accepted'].includes(status)) return 'mkt-tag-mini--secondary';
    if (['cancelled', 'declined', 'rejected'].includes(status)) return 'mkt-tag-mini--error';
    return 'mkt-tag-mini--neutral';
}
</script>

<template>
    <MainLayout title="Buyer Requests">
        <Head title="Coffee purchase request" />
        <div class="br-show">
            <header class="br-hero">
                <div class="br-hero__main">
                    <div class="br-hero__copy">
                        <h1 class="dp-display-md">Coffee purchase request</h1>
                        <p class="dp-body-md mkt-muted"><el-icon><Calendar /></el-icon> Published {{ buyerRequest.published_at ? new Date(buyerRequest.published_at).toLocaleString() : 'date unavailable' }}</p>
                    </div>
                    <div class="br-actions">
                        <span class="mkt-tag-mini" :class="statusTone(buyerRequest.status)">{{ buyerRequest.status }}</span>
                        <el-select v-if="canAcceptInterest && businessesToAccept.length > 1" v-model="selectedInterestBusinessId" placeholder="Choose seller business" class="br-interest-select"><el-option v-for="business in businessesToAccept" :key="business.id" :label="business.business_name" :value="business.id" /></el-select>
                        <el-button v-if="canAcceptInterest && businessesToAccept.length <= 1" type="primary" @click="acceptInterest(businessesToAccept[0]?.id)"><el-icon><CircleCheck /></el-icon>Accept interest</el-button>
                        <el-button v-if="canAcceptInterest && businessesToAccept.length > 1" type="primary" :disabled="!selectedInterestBusinessId" @click="acceptInterest()"><el-icon><CircleCheck /></el-icon>Accept interest</el-button>
                        <el-button v-if="isRequestCreator && ['published','pending','negotiating'].includes(buyerRequest.status)" @click="closeRequest('closed')"><el-icon><CircleCheck /></el-icon>Close request</el-button>
                        <el-button v-if="isRequestCreator && ['published','pending','negotiating'].includes(buyerRequest.status)" type="danger" plain @click="closeRequest('cancelled')"><el-icon><CircleClose /></el-icon>Cancel</el-button>
                        <el-button v-if="isAdmin && failedNotifications > 0 && ['published','pending'].includes(buyerRequest.status)" @click="router.post(route('buyer-requests.notifications.retry', buyerRequest.id), {}, { preserveScroll: true })"><el-icon><Clock /></el-icon> Retry {{ failedNotifications }}</el-button>
                    </div>
                </div>
                <div class="br-progress" aria-label="Purchase request progress">
                    <span v-for="step in ['published','negotiating','agreement_preparation','pending_signatures','pending_due_diligence','acknowledged']" :key="step" :class="{ 'is-current': step === buyerRequest.status, 'is-complete': ['published','negotiating','agreement_preparation','pending_signatures','pending_due_diligence','due_diligence_approved','acknowledged'].indexOf(step) < ['published','negotiating','agreement_preparation','pending_signatures','pending_due_diligence','due_diligence_approved','acknowledged'].indexOf(buyerRequest.status) }">{{ step.replaceAll('_',' ') }}</span>
                </div>
                <div class="br-status-line">
                    <span class="br-status-line__item"><el-icon><ShoppingCart /></el-icon> {{ quantityText(buyerRequest.quantity, buyerRequest.unit) }} required</span>
                    <span class="br-status-line__item"><el-icon><CircleCheck /></el-icon> {{ buyerRequest.quote_count ?? quotes.length }} seller offers</span>
                </div>
            </header>

            <div class="br-show-grid">
                <main class="br-maincol">
                    <section class="br-panel">
                        <div class="br-panel__head">
                            <div>
                                <div class="br-title-row"><el-icon class="mkt-icon--primary"><ShoppingCart /></el-icon><h2 class="dp-headline-md">Purchase requirements</h2></div>
                                <p class="dp-caption mkt-muted">Specifications recorded for this coffee request.</p>
                            </div>
                        </div>
                        <div class="br-facts">
                            <div><span class="dp-label-md mkt-muted br-fact-label"><el-icon><ShoppingCart /></el-icon>Quantity required</span><strong class="dp-body-md mkt-strong dp-mono">{{ quantityText(buyerRequest.quantity, buyerRequest.unit) }}</strong></div>
                            <div><span class="dp-label-md mkt-muted br-fact-label"><el-icon><CoffeeCup /></el-icon>Coffee type</span><strong class="dp-body-md mkt-strong">{{ buyerRequest.crop_type }}</strong></div>
                            <div v-if="buyerRequest.variety"><span class="dp-label-md mkt-muted br-fact-label"><el-icon><CollectionTag /></el-icon>Variety</span><strong class="dp-body-md mkt-strong">{{ buyerRequest.variety }}</strong></div>
                            <div v-if="buyerRequest.grade"><span class="dp-label-md mkt-muted br-fact-label"><el-icon><Medal /></el-icon>Grade</span><strong class="dp-body-md mkt-strong">{{ buyerRequest.grade }}</strong></div>
                            <div v-if="buyerRequest.screen_size"><span class="dp-label-md mkt-muted br-fact-label"><el-icon><Grid /></el-icon>Screen size</span><strong class="dp-body-md mkt-strong">{{ buyerRequest.screen_size }}</strong></div>
                            <div v-if="buyerRequest.processing_method"><span class="dp-label-md mkt-muted br-fact-label"><el-icon><Operation /></el-icon>Processing</span><strong class="dp-body-md mkt-strong">{{ buyerRequest.processing_method }}</strong></div>
                            <div v-if="buyerRequest.origin"><span class="dp-label-md mkt-muted br-fact-label"><el-icon><Location /></el-icon>Origin preference</span><strong class="dp-body-md mkt-strong">{{ buyerRequest.origin }}</strong></div>
                            <div v-if="buyerRequest.destination"><span class="dp-label-md mkt-muted br-fact-label"><el-icon><Van /></el-icon>Delivery destination</span><strong class="dp-body-md mkt-strong">{{ buyerRequest.destination }}</strong></div>
                            <div v-if="buyerRequest.preferred_delivery_date"><span class="dp-label-md mkt-muted br-fact-label"><el-icon><Calendar /></el-icon>Preferred delivery</span><strong class="dp-body-md mkt-strong">{{ buyerRequest.preferred_delivery_date }}</strong></div>
                            <div v-if="buyerRequest.target_price"><span class="dp-label-md mkt-muted br-fact-label"><el-icon><Coin /></el-icon>Target price</span><strong class="dp-body-md mkt-strong dp-mono">{{ buyerRequest.currency }} {{ Number(buyerRequest.target_price).toLocaleString() }}</strong></div>
                        </div>
                        <div v-if="buyerRequest.quality_specifications" class="br-note">
                            <h3 class="dp-headline-sm">Quality specifications</h3>
                            <p class="dp-body-md">{{ buyerRequest.quality_specifications }}</p>
                        </div>
                        <div v-if="buyerRequest.notes" class="br-note">
                            <h3 class="dp-headline-sm">Additional requirements</h3>
                            <p class="dp-body-md">{{ buyerRequest.notes }}</p>
                        </div>
                    </section>

                    <section class="br-panel">
                        <div class="br-panel__head">
                            <div>
                                <div class="br-title-row"><el-icon class="mkt-icon--primary"><Coin /></el-icon><h2 class="dp-headline-md">Seller quotations</h2></div>
                                <p class="dp-caption mkt-muted">{{ `${quotes.length} quotation${quotes.length === 1 ? '' : 's'} · previous versions remain in history` }}</p>
                            </div>
                            <el-button v-if="canRecordOffer && activeQuoteChoices.length === 1" type="primary" :disabled="!!activeQuoteChoices[0].quote && (canRespond ? activeQuoteChoices[0].quote.status !== 'changes_requested' : !['changes_requested','submitted','revised'].includes(activeQuoteChoices[0].quote.status))" @click="openQuote(activeQuoteChoices[0])">
                                <el-icon><EditPen /></el-icon>{{ !activeQuoteChoices[0].quote ? 'Submit quotation' : activeQuoteChoices[0].quote.status === 'changes_requested' || isAdmin ? 'Revise quotation' : 'Quotation submitted' }}
                            </el-button>
                        </div>
                        <div v-if="canRecordOffer && activeQuoteChoices.length > 1" class="br-business-select">
                            <span class="dp-label-md mkt-muted">Record offer for</span>
                            <el-select placeholder="Select seller business" @change="(id) => openQuote(activeQuoteChoices.find((item) => item.id === id))">
                                <el-option v-for="business in activeQuoteChoices" :key="business.id" :label="business.business_name + (business.quote ? ` · ${business.quote.status}` : '')" :value="business.id" :disabled="!!business.quote && (canRespond ? business.quote.status !== 'changes_requested' : !['changes_requested','submitted','revised'].includes(business.quote.status))" />
                            </el-select>
                        </div>
                        <div v-if="quotes.length" class="br-quotes-list">
                            <article v-for="quote in quotes" :key="quote.id" class="br-quote">
                                <div class="br-quote__head">
                                    <div><strong class="dp-body-lg mkt-strong">{{ quote.business_name || 'Seller business' }}</strong><small class="dp-caption mkt-muted">Submitted {{ quote.created_at ? new Date(quote.created_at).toLocaleDateString() : 'date unavailable' }}</small></div>
                                    <span class="mkt-tag-mini" :class="statusTone(quote.status)">{{ quote.status }}</span>
                                </div>
                                <div class="br-quote__price dp-display-md dp-mono">{{ quote.currency }} {{ Number(quote.unit_price).toLocaleString() }} <small class="dp-body-md mkt-muted">/ {{ quote.unit }}</small></div>
                                <p class="dp-body-sm mkt-muted">Total quotation value: <strong>{{ quote.currency }} {{ Number(quote.total_value).toLocaleString() }}</strong> · Version {{ quote.current_version }}</p>
                                <div class="br-quote__facts">
                                    <span><el-icon><ShoppingCart /></el-icon>{{ quantityText(quote.quantity, quote.unit) }}</span>
                                    <span v-if="quote.origin"><el-icon><Location /></el-icon>{{ quote.origin }}</span>
                                    <span v-if="quote.delivery_terms"><el-icon><ArrowRight /></el-icon>{{ quote.delivery_terms }}</span>
                                    <span v-if="quote.valid_until"><el-icon><Calendar /></el-icon>Valid until {{ quote.valid_until }}</span>
                                </div>
                                <p v-if="quote.notes" class="br-quote__notes dp-body-md">{{ quote.notes }}</p>
                                <div v-if="quote.versions?.length" class="br-version-list"><strong>Quotation history</strong><div v-for="version in quote.versions" :key="version.version"><span>v{{ version.version }} · {{ version.status }}</span><small>{{ version.submitted_at ? new Date(version.submitted_at).toLocaleString() : 'Date unavailable' }} · {{ version.submitted_by || 'Seller representative' }}</small></div></div>
                                <div v-if="isRequestCreator && ['submitted','revised','expired'].includes(quote.status) && ['published','pending','negotiating'].includes(buyerRequest.status)" class="br-quote__actions">
                                    <el-button v-if="quote.status !== 'expired'" type="success" @click="review(quote)"><el-icon><CircleCheck /></el-icon>Approve v{{ quote.current_version }}</el-button>
                                    <el-button @click="requestChanges(quote)"><el-icon><EditPen /></el-icon>Request changes</el-button>
                                    <el-button plain type="danger" @click="router.post(route('buyer-requests.quotes.withdraw', [buyerRequest.id, quote.id]), {}, { preserveScroll: true })"><el-icon><CircleClose /></el-icon>Withdraw</el-button>
                                </div>
                                <div v-else-if="canRespond && quote.status === 'changes_requested'" class="br-quote__actions"><el-button type="primary" @click="openQuote({ id: quote.business_profile_id, quote })"><el-icon><EditPen /></el-icon>Revise quotation</el-button></div>
                                <div v-if="quote.status === 'changes_requested'" class="br-change-note"><el-icon><ChatLineRound /></el-icon> Buyer requested changes. Review the negotiation history and submit a revised version.</div>
                            </article>
                        </div>
                        <div v-else class="br-empty"><el-icon><Tickets /></el-icon><p class="dp-body-md">No seller offers have been recorded for this request yet.</p></div>
                    </section>

                    <section v-if="agreement" class="br-panel">
                        <div class="br-panel__head"><div><div class="br-title-row"><el-icon class="mkt-icon--primary"><Document /></el-icon><h2 class="dp-headline-md">Purchase agreement · {{ agreement.reference }} v{{ agreement.version }}</h2></div><p class="dp-caption mkt-muted">The agreement is generated from the approved quotation and locks after either party signs.</p></div><span class="mkt-tag-mini" :class="statusTone(agreement.status)">{{ agreement.status.replaceAll('_',' ') }}</span></div>
                        <div v-if="agreement.missing_fields?.length" class="br-missing"><strong>Complete required terms before signing</strong><span v-for="field in agreement.missing_fields" :key="field">{{ field.replaceAll('.',' · ').replaceAll('_',' ') }}</span></div>
                        <div class="br-agreement-facts"><div><span>Buyer</span><strong>{{ agreement.data?.buyer?.business_name || 'Missing business details' }}</strong></div><div><span>Seller</span><strong>{{ agreement.data?.seller?.business_name || 'Missing business details' }}</strong></div><div><span>Quantity and value</span><strong>{{ quantityText(agreement.data?.commercial?.quantity, agreement.data?.commercial?.unit) }} · {{ agreement.data?.commercial?.currency }} {{ Number(agreement.data?.commercial?.total_value || 0).toLocaleString() }}</strong></div><div><span>Document integrity hash</span><code>{{ agreement.agreement_hash }}</code></div></div>
                        <div v-if="agreement.signatures?.length" class="br-signatures"><div v-for="signature in agreement.signatures" :key="signature.party_role"><el-icon><CircleCheck /></el-icon><span><strong>{{ signature.business_name }} · {{ signature.signer_name }}</strong><small>{{ signature.party_role }} signed {{ new Date(signature.signed_at).toLocaleString() }}</small></span></div></div>
                        <form v-if="isAdmin && agreement.can_edit_terms" class="br-terms-form" @submit.prevent="updateTerms"><h3>Complete agreement terms</h3><div class="br-formgrid"><el-form-item label="Buyer responsibilities"><el-input v-model="agreementTerms.buyer_responsibilities" type="textarea" /></el-form-item><el-form-item label="Seller responsibilities"><el-input v-model="agreementTerms.seller_responsibilities" type="textarea" /></el-form-item><el-form-item label="Compliance requirements"><el-input v-model="agreementTerms.compliance_requirements" type="textarea" /></el-form-item><el-form-item label="Governing law"><el-input v-model="agreementTerms.governing_law" /></el-form-item><el-form-item label="Dispute resolution"><el-input v-model="agreementTerms.dispute_resolution" type="textarea" /></el-form-item></div><div class="br-quote__actions"><el-button native-type="submit" type="primary" :loading="agreementTerms.processing">Save terms</el-button></div></form>
                        <div v-if="agreement.review?.status === 'awaiting_information' && ((isRequestingPartyParticipant && agreement.review.requested_from_role === 'buyer') || (canRespond && agreement.review.requested_from_role === 'seller'))" class="br-upload-box"><strong>Additional information requested</strong><p>{{ agreement.review.message }}</p><form class="br-upload-form" @submit.prevent="uploadRequestedDocument"><el-input v-model="documentForm.title" placeholder="Document title"/><el-select v-model="documentForm.category"><el-option label="Business registration" value="business_registration"/><el-option label="Compliance document" value="compliance"/><el-option label="Other supporting information" value="due_diligence"/></el-select><input ref="uploadInput" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.csv" required @change="documentForm.file = $event.target.files[0]"/><el-button native-type="submit" type="primary" :loading="documentForm.processing"><el-icon><Upload /></el-icon>Upload requested document</el-button></form></div>
                        <div class="br-quote__actions"><a class="br-download" :href="route('buyer-requests.agreements.document', [buyerRequest.id, agreement.id])" target="_blank"><el-icon><Files /></el-icon>Open agreement document</a><el-button v-if="agreement.can_sign_buyer && ['awaiting_buyer_signature','awaiting_seller_signature'].includes(agreement.status) && !agreement.signatures.some(item => item.party_role === 'buyer') && !agreement.missing_fields.length" type="primary" @click="openSignature('buyer')"><el-icon><EditPen /></el-icon>Sign as buyer</el-button><el-button v-if="agreement.can_sign_seller && ['awaiting_buyer_signature','awaiting_seller_signature'].includes(agreement.status) && !agreement.signatures.some(item => item.party_role === 'seller') && !agreement.missing_fields.length" type="primary" @click="openSignature('seller')"><el-icon><EditPen /></el-icon>Sign as seller</el-button><el-button v-if="agreement.can_request_changes && ['awaiting_buyer_signature','awaiting_seller_signature'].includes(agreement.status)" type="warning" plain @click="requestAgreementChanges">Request agreement changes</el-button></div>
                    </section>

                    <section class="br-panel"><div class="br-panel__head"><div><div class="br-title-row"><el-icon class="mkt-icon--primary"><Clock /></el-icon><h2 class="dp-headline-md">Negotiation and transaction history</h2></div><p class="dp-caption mkt-muted">Recorded request, quotation and agreement events.</p></div></div><div v-if="activity.length" class="br-activity"><article v-for="event in activity" :key="event.id"><span class="br-activity-dot"><el-icon><CircleCheck /></el-icon></span><div><strong>{{ event.type.replaceAll('_',' ') }}</strong><p>{{ event.message }}</p><small>{{ event.actor || event.business_name || 'System' }} · {{ new Date(event.created_at).toLocaleString() }}</small></div></article></div><div v-else class="br-empty"><el-icon><Clock /></el-icon><p class="dp-body-md">No negotiation events have been recorded yet.</p></div></section>
                </main>

                <aside class="br-side">
                    <section class="br-panel br-sidepanel">
                        <div class="br-title-row"><el-icon class="mkt-icon--primary"><Files /></el-icon><h2 class="dp-headline-md">Request summary</h2></div>
                        <div class="br-sidefact"><span class="br-sidefact__label dp-caption mkt-muted"><el-icon><InfoFilled /></el-icon>Status</span><span class="mkt-tag-mini" :class="statusTone(buyerRequest.status)">{{ buyerRequest.status }}</span></div>
                        <div class="br-sidefact"><span class="br-sidefact__label dp-caption mkt-muted"><el-icon><ShoppingCart /></el-icon>Quantity</span><strong class="dp-body-md mkt-strong dp-mono">{{ quantityText(buyerRequest.quantity, buyerRequest.unit) }}</strong></div>
                        <div class="br-sidefact"><span class="br-sidefact__label dp-caption mkt-muted"><el-icon><ChatLineRound /></el-icon>Seller offers</span><strong class="dp-body-md mkt-strong">{{ buyerRequest.quote_count ?? quotes.length }}</strong></div>
                        <p class="br-privacy dp-caption mkt-muted">Only authorised business representatives can submit quotations or sign agreements. Acknowledgement does not confirm payment or delivery.</p>
                    </section>
                </aside>
            </div>
        </div>

        <el-dialog v-model="quoteOpen" :title="selectedQuote ? 'Revise quotation' : 'Submit quotation'" width="min(600px, calc(100vw - 24px))" :close-on-click-modal="false">
            <form class="br-quote-form" @submit.prevent="submitQuote">
                <el-form-item label="Seller business the offer came from"><el-select v-model="quoteForm.business_profile_id" :disabled="!!selectedQuote" placeholder="Select business"><el-option v-for="business in activeQuoteChoices" :key="business.id" :label="business.business_name" :value="business.id" /></el-select></el-form-item>
                <div class="br-formgrid">
                    <el-form-item label="Offered quantity"><el-input v-model="quoteForm.quantity" type="number" min="0.001" step="any" /></el-form-item>
                    <el-form-item label="Unit"><el-select v-model="quoteForm.unit"><el-option label="kg" value="kg" /><el-option label="MT" value="mt" /></el-select></el-form-item>
                    <el-form-item label="Price per unit"><el-input v-model="quoteForm.unit_price" type="number" min="0.0001" step="any" /></el-form-item>
                    <el-form-item label="Currency"><el-select v-model="quoteForm.currency" filterable><el-option v-for="currency in currencies" :key="currency" :label="currency" :value="currency" /></el-select></el-form-item>
                    <el-form-item label="Origin"><el-input v-model="quoteForm.origin" /></el-form-item>
                    <el-form-item label="Available from"><el-date-picker v-model="quoteForm.available_from" type="date" value-format="YYYY-MM-DD" /></el-form-item>
                    <el-form-item label="Grade and quality"><el-input v-model="quoteForm.quality_specifications" placeholder="Grade, screen, moisture or quality specs" /></el-form-item>
                    <el-form-item label="Processing method"><el-select v-model="quoteForm.processing_method" clearable><el-option v-for="item in processingMethods" :key="item" :label="item" :value="item" /></el-select></el-form-item>
                    <el-form-item label="Destination"><el-input v-model="quoteForm.destination" /></el-form-item>
                    <el-form-item label="Incoterm"><el-select v-model="quoteForm.incoterm" clearable><el-option v-for="item in incoterms" :key="item" :label="item" :value="item" /></el-select></el-form-item>
                    <el-form-item label="Expected delivery"><el-date-picker v-model="quoteForm.expected_delivery_date" type="date" value-format="YYYY-MM-DD" /></el-form-item>
                    <el-form-item label="Delivery terms"><el-input v-model="quoteForm.delivery_terms" placeholder="Delivery location and responsibilities" /></el-form-item>
                    <el-form-item label="Payment terms"><el-input v-model="quoteForm.payment_terms" placeholder="Agreed payment terms" /></el-form-item>
                    <el-form-item label="Packaging"><el-input v-model="quoteForm.packaging" placeholder="Bag type, weight or bulk" /></el-form-item>
                    <el-form-item label="Quality conditions"><el-input v-model="quoteForm.quality_conditions" type="textarea" /></el-form-item>
                    <el-form-item label="Inspection conditions"><el-input v-model="quoteForm.inspection_conditions" type="textarea" /></el-form-item>
                    <el-form-item label="Additional conditions" class="br-formwide"><el-input v-model="quoteForm.additional_conditions" type="textarea" /></el-form-item>
                    <el-form-item label="Valid until"><el-date-picker v-model="quoteForm.valid_until" type="date" value-format="YYYY-MM-DD" /></el-form-item>
                    <el-form-item label="Additional notes" class="br-formwide"><el-input v-model="quoteForm.notes" type="textarea" :rows="3" /></el-form-item>
                </div>
                <p v-if="quoteForm.errors.quote" class="br-formerror">{{ quoteForm.errors.quote }}</p>
            </form>
            <template #footer><div class="br-dialogfoot"><el-button type="primary" :loading="quoteForm.processing" @click="submitQuote">{{ quoteForm.processing ? 'Sending…' : selectedQuote ? 'Update offer' : 'Record offer' }}</el-button></div></template>
        </el-dialog>
        <el-dialog v-model="signatureOpen" title="Sign purchase agreement" width="min(520px, calc(100vw - 24px))" :close-on-click-modal="false">
            <form class="br-quote-form" @submit.prevent="signAgreement">
                <el-alert title="This records a typed-name signature and explicit consent. It is not represented as a qualified electronic signature." type="warning" :closable="false" show-icon />
                <el-form-item label="Signer name"><el-input v-model="signatureForm.signer_name" autocomplete="name" /></el-form-item>
                <el-form-item label="Type your name again to sign"><el-input v-model="signatureForm.signature_representation" autocomplete="off" /></el-form-item>
                <el-form-item label="Role or title"><el-input v-model="signatureForm.signer_title" placeholder="Authorised representative" /></el-form-item>
                <el-checkbox v-model="signatureForm.consent_to_sign">I have authority to represent this business, reviewed this exact agreement version and consent to sign it.</el-checkbox>
                <p v-if="signatureForm.errors.signature || signatureForm.errors.agreement" class="br-formerror">{{ signatureForm.errors.signature || signatureForm.errors.agreement }}</p>
            </form>
            <template #footer><div class="br-dialogfoot"><el-button type="primary" :disabled="!signatureForm.consent_to_sign || signatureForm.signer_name.trim() !== signatureForm.signature_representation.trim()" :loading="signatureForm.processing" @click="signAgreement">Confirm signature</el-button></div></template>
        </el-dialog>

        <el-dialog
            v-model="requestStatusDialogOpen"
            width="min(460px, calc(100vw - 24px))"
            align-center
            :close-on-click-modal="false"
            :close-on-press-escape="!requestStatusProcessing"
            :show-close="false"
            class="br-status-modal"
        >
            <template #header>
                <div class="br-status-modal__head">
                    <div class="br-status-modal__icon" :class="{ 'br-status-modal__icon--danger': requestedRequestStatus === 'cancelled' }">
                        <el-icon :size="19"><WarningFilled /></el-icon>
                    </div>
                    <div class="br-status-modal__heading">
                        <span class="br-status-modal__eyebrow">Purchase request</span>
                        <h2>{{ requestedRequestStatus === 'cancelled' ? 'Cancel request' : 'Close request' }}</h2>
                    </div>
                    <button type="button" class="br-status-modal__close" aria-label="Close dialog" :disabled="requestStatusProcessing" @click="requestStatusDialogOpen = false">
                        <el-icon :size="15"><Close /></el-icon>
                    </button>
                </div>
            </template>

            <div class="br-status-modal__body">
                <p v-if="requestedRequestStatus === 'cancelled'">Cancel this purchase request? Sellers will no longer be able to submit quotations. The request and its existing transaction history will remain available.</p>
                <p v-else>Close this purchase request? It will stop receiving new quotations, while existing quotations and transaction history remain available.</p>
                <div class="br-status-modal__notice">
                    <el-icon><InfoFilled /></el-icon>
                    <span>This status change cannot be undone from this page.</span>
                </div>
            </div>

            <template #footer>
                <div class="br-status-modal__footer">
                    <el-button :disabled="requestStatusProcessing" @click="requestStatusDialogOpen = false">Keep open</el-button>
                    <el-button :type="requestedRequestStatus === 'cancelled' ? 'danger' : 'primary'" :loading="requestStatusProcessing" @click="confirmRequestStatusChange">
                        {{ requestStatusProcessing ? 'Updating…' : requestedRequestStatus === 'cancelled' ? 'Cancel request' : 'Close request' }}
                    </el-button>
                </div>
            </template>
        </el-dialog>
    </MainLayout>
</template>

<style>
.el-dialog.br-status-modal {
    --el-dialog-padding-primary: 0;
    padding: 0;
    overflow: hidden;
    border: 1px solid var(--dp-outline-variant, #e3e6e8);
    border-radius: var(--dp-card-radius, 10px);
    background: var(--dp-surface-container-lowest, #fff);
    box-shadow: var(--dp-card-shadow, 0 18px 48px rgba(20, 30, 25, .2));
    font-family: var(--dp-font-sans, 'Inter', system-ui, sans-serif);
}
.el-dialog.br-status-modal .el-dialog__header,
.el-dialog.br-status-modal .el-dialog__body,
.el-dialog.br-status-modal .el-dialog__footer { margin: 0; padding: 0; }
</style>

<style scoped>
.br-show { display: flex; width: 100%; max-width: none; flex-direction: column; gap: 16px; margin: -24px 0 0; padding: 0; color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.br-show .dp-body-md { font-size: 14px; line-height: 21px; }
.br-show .dp-label-md { font-size: 12.5px; line-height: 18px; }
.br-show .dp-caption { font-size: 12px; line-height: 18px; }
.mkt-muted { color: var(--dp-on-surface-variant); }
.mkt-strong { color: var(--dp-on-surface); font-weight: 700; }
.mkt-icon--primary { color: var(--dp-primary); }
.br-hero { padding: 0 0 20px; border-bottom: 1px solid var(--dp-outline-variant); }
.br-hero__main { display: flex; align-items: center; justify-content: space-between; gap: 20px; }
.br-hero h1 { margin: 0 0 6px; }
.br-hero__copy>p:last-child { display: flex; align-items: center; gap: 5px; margin: 0; }
.br-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 8px; }
.br-actions :deep(.el-button),.br-panel__head :deep(.el-button),.br-quote__actions :deep(.el-button),.br-dialogfoot :deep(.el-button) { min-height: 34px; margin: 0; border-radius: 8px; font-family: var(--dp-font-sans); font-size: 12px; font-weight: 700; }
.br-show :deep(.el-button .el-icon) { flex: 0 0 auto; margin-right: 5px; }
.br-actions :deep(.el-button--primary),.br-panel__head :deep(.el-button--primary),.br-dialogfoot :deep(.el-button--primary) { border: 0; background: var(--dp-primary); color: var(--dp-on-primary); }
.br-actions :deep(.el-button--primary:hover),.br-panel__head :deep(.el-button--primary:hover),.br-dialogfoot :deep(.el-button--primary:hover) { background: var(--dp-primary-container); color: var(--dp-on-primary-container); }
.mkt-tag-mini { display: inline-flex; align-items: center; gap: 3px; padding: 3px 9px; border-radius: 6px; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; white-space: nowrap; }
.mkt-tag-mini--primary { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.mkt-tag-mini--secondary { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.mkt-tag-mini--neutral { background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }
.mkt-tag-mini--error { background: var(--dp-error-container); color: var(--dp-on-error-container); }
.br-status-line { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 18px; margin-top: 16px; padding: 10px 14px; border-radius: 8px; background: var(--dp-surface-container-low); }
.br-status-line__item { display: inline-flex; align-items: center; gap: 6px; color: var(--dp-on-surface-variant); font-size: 13px; }
.br-status-line__item .el-icon { color: var(--dp-primary); }
.br-progress { display:flex; gap:5px; overflow-x:auto; padding:12px 0 2px; }
.br-progress span { flex:1 0 auto; padding:7px 9px; border-radius:7px; background:var(--dp-surface-container-low); color:var(--dp-on-surface-variant); font-size:10px; font-weight:700; text-align:center; text-transform:capitalize; }
.br-progress span.is-complete { background:var(--dp-secondary-fixed); color:var(--dp-on-secondary-fixed); }
.br-progress span.is-current { outline:2px solid var(--dp-primary); outline-offset:-2px; }
.br-show-grid { display: grid; grid-template-columns: minmax(0,8fr) minmax(250px,4fr); gap: 16px; align-items: start; }
.br-maincol { display: grid; min-width: 0; gap: 16px; }
.br-panel { display: flex; min-width: 0; flex-direction: column; gap: 16px; padding: 20px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-lowest); box-shadow: var(--dp-card-shadow); }
.br-panel__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.br-title-row { display: flex; align-items: center; gap: 9px; }
.br-panel__head p { margin: 4px 0 0; }
.br-facts { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 16px; }
.br-facts>div { display: grid; min-width: 0; align-content: start; gap: 5px; }
.br-fact-label { display: inline-flex; align-items: center; gap: 6px; }
.br-fact-label .el-icon { color: var(--dp-primary); font-size: 13px; }
.br-facts strong { overflow-wrap: anywhere; }
.br-note { padding-top: 13px; border-top: 1px solid var(--dp-outline-variant); }
.br-note h3 { margin: 0 0 5px; }
.br-note p { margin: 0; white-space: pre-wrap; }
.br-version-list { display:grid; gap:5px; padding:10px; border-radius:7px; background:var(--dp-surface-container-lowest); }
.br-version-list>strong { font-size:11px; }
.br-version-list>div { display:flex; flex-wrap:wrap; justify-content:space-between; gap:5px; color:var(--dp-on-surface-variant); font-size:10px; }
.br-change-note,.br-upload-box { display:grid; gap:7px; padding:12px; border-radius:8px; background:var(--dp-secondary-fixed); color:var(--dp-on-secondary-fixed); font-size:12px; }
.br-change-note { grid-template-columns:auto 1fr; align-items:start; }
.br-upload-box p { margin:0; white-space:pre-wrap; }
.br-upload-form { display:grid; grid-template-columns:1fr 1fr; gap:8px; align-items:center; }
.br-upload-form input[type=file] { grid-column:1/-1; min-width:0; font-size:11px; }
.br-upload-form .el-button { margin:0; }
.br-missing { display:flex; flex-wrap:wrap; gap:6px; padding:11px; border-radius:8px; background:var(--dp-error-container); color:var(--dp-on-error-container); }
.br-missing strong { flex:1 0 100%; font-size:12px; }
.br-missing span { padding:4px 7px; border-radius:5px; background:rgba(255,255,255,.42); font-size:10px; text-transform:capitalize; }
.br-agreement-facts { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
.br-agreement-facts>div { display:grid; gap:4px; min-width:0; padding:10px; border-radius:7px; background:var(--dp-surface-container-low); }
.br-agreement-facts span { color:var(--dp-on-surface-variant); font-size:10px; font-weight:750; text-transform:uppercase; }
.br-agreement-facts strong,.br-agreement-facts code { overflow-wrap:anywhere; font-size:11px; }
.br-agreement-facts code { font-size:9px; }
.br-signatures,.br-activity { display:grid; gap:8px; }
.br-signatures>div,.br-activity article { display:flex; gap:9px; padding:10px; border:1px solid var(--dp-outline-variant); border-radius:8px; }
.br-signatures .el-icon,.br-activity-dot { flex:0 0 auto; color:var(--dp-secondary); }
.br-signatures span,.br-activity article>div { display:grid; gap:3px; min-width:0; }
.br-signatures strong,.br-activity strong { font-size:11px; }
.br-signatures small,.br-activity small { color:var(--dp-on-surface-variant); font-size:10px; }
.br-activity p { margin:0; color:var(--dp-on-surface-variant); font-size:11px; }
.br-terms-form { display:grid; gap:8px; padding:12px; border:1px solid var(--dp-outline-variant); border-radius:8px; }
.br-terms-form h3 { margin:0; font-size:13px; }
.br-download { display:inline-flex; align-items:center; gap:6px; color:var(--dp-primary); font-size:12px; font-weight:700; text-decoration:none; }
.br-business-select { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.br-business-select :deep(.el-select) { width: min(340px,100%); }
.br-quotes-list { display: grid; gap: 12px; }
.br-quote { display: flex; min-width: 0; flex-direction: column; gap: 12px; padding: 16px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-low); }
.br-quote__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.br-quote__head>div { display: grid; min-width: 0; gap: 3px; }
.br-quote__price { margin: 0; color: var(--dp-primary); }
.br-quote__price small { font-size: 12px; font-weight: 600; letter-spacing: 0; }
.br-quote__facts { display: flex; flex-wrap: wrap; gap: 7px; }
.br-quote__facts span { display: inline-flex; align-items: center; gap: 5px; padding: 5px 8px; border-radius: 6px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface-variant); font-size: 12px; }
.br-quote__facts .el-icon { color: var(--dp-on-surface-variant); }
.br-quote__notes { margin: 0; white-space: pre-wrap; }
.br-quote__actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; padding-top: 12px; border-top: 1px solid var(--dp-outline-variant); }
.br-empty { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 26px 18px; border: 1px dashed var(--dp-outline-variant); border-radius: 8px; color: var(--dp-on-surface-variant); text-align: center; }
.br-empty .el-icon { font-size: 20px; }
.br-empty p { margin: 0; }
.br-sidepanel { position: sticky; top: 18px; }
.br-sidefact { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-top: 11px; border-top: 1px solid var(--dp-outline-variant); }
.br-sidefact__label { display: inline-flex; align-items: center; gap: 6px; }
.br-sidefact__label .el-icon { color: var(--dp-primary); font-size: 14px; }
.br-sidefact strong { text-align: right; }
.br-privacy { margin: 0; padding: 11px; border-radius: 8px; background: var(--dp-surface-container-low); line-height: 1.5; }
.br-quote-form :deep(.el-select),.br-quote-form :deep(.el-date-editor) { width: 100%; }
.br-formgrid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 0 12px; }
.br-formwide { grid-column: 1/-1; }
.br-dialogfoot { display: flex; justify-content: flex-end; }
.br-status-modal__head { display:flex; align-items:center; gap:12px; padding:20px 22px; border-bottom:1px solid var(--dp-outline-variant); }
.br-status-modal__icon { display:flex; width:40px; height:40px; flex:0 0 auto; align-items:center; justify-content:center; border-radius:11px; background:var(--dp-primary-container); color:var(--dp-on-primary-container); }
.br-status-modal__icon--danger { background:var(--dp-error-container); color:var(--dp-on-error-container); }
.br-status-modal__heading { display:grid; min-width:0; flex:1; gap:3px; }
.br-status-modal__eyebrow { color:var(--dp-on-surface-variant); font-size:10px; font-weight:750; letter-spacing:.07em; text-transform:uppercase; }
.br-status-modal__heading h2 { margin:0; color:var(--dp-on-surface); font-size:16px; font-weight:750; line-height:1.3; }
.br-status-modal__close { display:flex; width:30px; height:30px; flex:0 0 auto; align-items:center; justify-content:center; border:0; border-radius:8px; background:var(--dp-surface-container-high); color:var(--dp-on-surface-variant); cursor:pointer; }
.br-status-modal__close:hover:not(:disabled) { background:var(--dp-surface-container-highest); color:var(--dp-on-surface); }
.br-status-modal__close:disabled { cursor:not-allowed; opacity:.55; }
.br-status-modal__body { display:grid; gap:14px; padding:20px 22px; color:var(--dp-on-surface); font-size:13px; line-height:1.6; }
.br-status-modal__body p { margin:0; }
.br-status-modal__notice { display:flex; align-items:flex-start; gap:8px; padding:10px 12px; border-radius:8px; background:var(--dp-surface-container-low); color:var(--dp-on-surface-variant); font-size:12px; }
.br-status-modal__notice .el-icon { flex:0 0 auto; margin-top:2px; color:var(--dp-primary); }
.br-status-modal__footer { display:flex; justify-content:flex-end; gap:8px; padding:0 22px 20px; }
.br-status-modal__footer :deep(.el-button) { min-height:36px; margin:0; border-radius:8px; font-family:var(--dp-font-sans); font-size:12px; font-weight:700; }
.br-status-modal__footer :deep(.el-button--primary) { border:0; background:var(--dp-primary); color:var(--dp-on-primary); }
.br-status-modal__footer :deep(.el-button--primary:hover) { background:var(--dp-primary-container); color:var(--dp-on-primary-container); }
.br-status-modal__footer :deep(.el-button--danger) { border:0; }
.br-formerror { color: var(--dp-error); font-size: 13px; }
@media(max-width:1050px) { .br-show-grid { grid-template-columns: 1fr; } .br-sidepanel { position: static; } }
@media(max-width:760px) { .br-show { gap: 16px; margin-top: -8px; } .br-hero__main { align-items: flex-start; flex-direction: column; } .br-actions { justify-content: flex-start; } .br-facts { grid-template-columns: repeat(2,minmax(0,1fr)); } }
@media(max-width:520px) { .br-panel { padding: 15px; } .br-facts,.br-formgrid { grid-template-columns: 1fr; } .br-formwide { grid-column: auto; } .br-status-line { gap: 8px 12px; } .br-quote__head { align-items: flex-start; } .br-status-modal__head { padding:16px; } .br-status-modal__body { padding:16px; } .br-status-modal__footer { padding:0 16px 16px; } }
</style>
