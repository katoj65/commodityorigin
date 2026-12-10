<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ElMessageBox, ElNotification } from 'element-plus';
import { ArrowLeft, CircleCheck, CircleClose, Document, Files, Upload, User } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({ agreement: { type: Object, required: true }, inventoryEvidence: { type: Object, default: () => ({ business_owner_linked: false, available_kg: 0, lots: [] }) }, missingFields: { type: Array, default: () => [] }, checklistItems: { type: Array, default: () => [] }, canStartReview: Boolean });
const review = computed(() => props.agreement.review);
const documentForm = useForm({ title: '', category: 'due_diligence', description: '', file: null });
const informationForm = useForm({ party_role: 'buyer', message: '' });
const decisionForm = useForm({ review_notes: '' });
const rejectionForm = useForm({ reason: '' });
const newItemForm = useForm({ name: '', description: '' });
const uploadInput = ref(null);

function updateItem(item) { router.patch(route('admin.buyer-transactions.review.items.update', [props.agreement.id, item.id]), { status: item.status, notes: item.notes }, { preserveScroll: true, onSuccess: () => ElNotification({ title: 'Checklist saved', message: 'The due diligence review item was updated.', type: 'success' }) }); }
function postAction(name, data, message) { router.post(route(name, props.agreement.id), data, { preserveScroll: true, onSuccess: () => ElNotification({ title: 'Transaction updated', message, type: 'success' }) }); }
function requestInformation() { informationForm.post(route('admin.buyer-transactions.review.request-information', props.agreement.id), { preserveScroll: true, onSuccess: () => informationForm.reset('message') }); }
function approve() { ElMessageBox.confirm('Approve due diligence after verifying all checklist items?', 'Approve review', { type: 'warning', confirmButtonText: 'Approve review', cancelButtonText: 'Continue review' }).then(() => decisionForm.post(route('admin.buyer-transactions.review.approve', props.agreement.id), { preserveScroll: true })).catch(() => {}); }
function reject() { rejectionForm.post(route('admin.buyer-transactions.review.reject', props.agreement.id), { preserveScroll: true }); }
function acknowledge() { decisionForm.post(route('admin.buyer-transactions.acknowledge', props.agreement.id), { preserveScroll: true }); }
function uploadDocument() { documentForm.post(route('admin.buyer-transactions.documents.store', props.agreement.id), { forceFormData: true, preserveScroll: true, onSuccess: () => { documentForm.reset(); if (uploadInput.value) uploadInput.value.value = ''; } }); }
function addChecklistItem() { newItemForm.post(route('admin.buyer-transactions.checklist.store'), { preserveScroll: true, onSuccess: () => newItemForm.reset() }); }
function pretty(value) { return (value || 'not recorded').toString().replaceAll('_', ' '); }
</script>

<template>
    <MainLayout title="Transaction due diligence">
        <Head :title="`Review ${agreement.reference}`" />
        <div class="review-page">
            <header class="review-head">
                <div><a :href="route('admin.buyer-transactions.index')" class="review-back"><el-icon><ArrowLeft /></el-icon> Transaction queue</a><span class="review-kicker"><el-icon><Files /></el-icon> ADMINISTRATIVE DUE DILIGENCE</span><h1>{{ agreement.reference }} <small>Version {{ agreement.version }}</small></h1><p>{{ agreement.request.reference }} · {{ agreement.request.coffee_type || 'Coffee purchase' }}</p></div>
                <el-tag effect="light" size="large">{{ pretty(agreement.status) }}</el-tag>
            </header>

            <div class="review-grid">
                <main class="review-main">
                    <section class="review-card">
                        <div class="card-title"><div><h2><el-icon><Document /></el-icon> Agreement and signatures</h2><p>Verify the immutable agreement version and both party signatures.</p></div><a class="review-link" :href="agreement.document_url" target="_blank">Open agreement</a></div>
                        <div class="hashes"><div><span>Agreement hash</span><code>{{ agreement.hash || 'Unavailable' }}</code></div><div><span>Signed document hash</span><code>{{ agreement.signed_hash || 'Not signed yet' }}</code></div></div>
                        <div v-if="agreement.signatures.length" class="signature-list"><article v-for="signature in agreement.signatures" :key="signature.party_role" class="signature"><el-icon><CircleCheck /></el-icon><div><strong>{{ signature.business || signature.party_role }} · {{ signature.signer }}</strong><small>{{ signature.title || 'Authorised representative' }} · {{ new Date(signature.signed_at).toLocaleString() }}</small></div><el-tag size="small">{{ signature.party_role }}</el-tag></article></div>
                        <div v-else class="inline-empty">No signatures recorded.</div>
                    </section>

                    <section class="review-card">
                        <div class="card-title"><div><h2><el-icon><CircleCheck /></el-icon> Due diligence checklist</h2><p>Checklist entries are snapshotted for each agreement review.</p></div><el-tag :type="review?.status === 'approved' ? 'success' : 'warning'">{{ pretty(review?.status || 'not started') }}</el-tag></div>
                        <div v-if="review?.items?.length" class="checklist">
                            <article v-for="item in review.items" :key="item.id" class="check-row">
                                <div class="check-copy"><strong>{{ item.name }}</strong><el-input v-model="item.notes" size="small" placeholder="Review note (optional)" :disabled="review.status !== 'in_progress'" /></div>
                                <el-select v-model="item.status" size="small" :disabled="review.status !== 'in_progress'" @change="updateItem(item)"><el-option v-for="status in ['pending','verified','failed','not_applicable']" :key="status" :label="pretty(status)" :value="status" /></el-select>
                                <el-button v-if="review.status === 'in_progress'" size="small" @click="updateItem(item)">Save</el-button>
                            </article>
                        </div>
                        <div v-else class="inline-empty">Start due diligence to create the configured checklist for this agreement.</div>
                        <div class="review-actions" v-if="canStartReview || review?.status === 'awaiting_information'">
                            <el-button v-if="!review || review.status === 'not_started'" type="primary" @click="postAction('admin.buyer-transactions.review.start', {}, 'Review started and checklist created.')">Start review</el-button>
                            <el-button v-else-if="review.status === 'awaiting_information'" type="primary" @click="postAction('admin.buyer-transactions.review.resume', {}, 'Review resumed.')">Resume review</el-button>
                        </div>
                    </section>

                    <section class="review-card">
                        <div class="card-title"><div><h2><el-icon><Upload /></el-icon> Supporting documents</h2><p>Private transaction files are accessible through authorised routes only.</p></div></div>
                        <div v-if="agreement.documents.length" class="document-list"><a v-for="document in agreement.documents" :key="document.id" :href="document.download_url" class="document-row"><el-icon><Document /></el-icon><span><strong>{{ document.title }}</strong><small>{{ document.category }} · {{ document.business || 'Administrative record' }} · {{ document.original_name }}</small></span><el-icon><ArrowLeft class="download-icon" /></el-icon></a></div><div v-else class="inline-empty">No supporting documents are attached.</div>
                        <form class="upload-form" @submit.prevent="uploadDocument"><el-input v-model="documentForm.title" placeholder="Document title" /><el-select v-model="documentForm.category"><el-option label="Business registration" value="business_registration"/><el-option label="Identity verification" value="identity"/><el-option label="Export or compliance" value="compliance"/><el-option label="Other supporting evidence" value="due_diligence"/></el-select><input ref="uploadInput" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.csv" required @change="documentForm.file = $event.target.files[0]"/><el-button native-type="submit" type="primary" :loading="documentForm.processing">Upload document</el-button></form>
                    </section>

                    <section class="review-card">
                        <div class="card-title"><div><h2><el-icon><User /></el-icon> Parties and commercial snapshot</h2><p>Data captured from the request and quotation that produced this agreement.</p></div></div>
                        <div class="party-grid"><article><span>Buyer</span><strong>{{ agreement.data?.buyer?.business_name || 'Not recorded' }}</strong><small>{{ agreement.data?.buyer?.registration_number || 'Registration number missing' }} · {{ agreement.data?.buyer?.country || 'Country missing' }}</small></article><article><span>Seller</span><strong>{{ agreement.data?.seller?.business_name || 'Not recorded' }}</strong><small>{{ agreement.data?.seller?.registration_number || 'Registration number missing' }} · {{ agreement.data?.seller?.country || 'Country missing' }}</small></article></div>
                        <div class="commerce-grid"><div><span>Coffee</span><strong>{{ agreement.data?.coffee?.crop_type }} {{ agreement.data?.coffee?.grade || '' }}</strong></div><div><span>Quantity</span><strong>{{ agreement.data?.commercial?.quantity }} {{ agreement.data?.commercial?.unit }}</strong></div><div><span>Contract value</span><strong>{{ agreement.data?.commercial?.currency }} {{ agreement.data?.commercial?.total_value }}</strong></div><div><span>Origin → destination</span><strong>{{ agreement.data?.commercial?.origin || 'Not recorded' }} → {{ agreement.data?.commercial?.destination || 'Not recorded' }}</strong></div></div>
                    </section>

                    <section class="review-card">
                        <div class="card-title"><div><h2><el-icon><Files /></el-icon> Inventory and traceability evidence</h2><p>Eligible public stock is matched to the seller business owner record and purchase specifications. The request does not reserve or deduct inventory.</p></div></div>
                        <div v-if="inventoryEvidence.business_owner_linked && inventoryEvidence.lots?.length" class="evidence-total"><span>Matching listed stock</span><strong>{{ Number(inventoryEvidence.available_kg).toLocaleString() }} kg</strong><small>{{ inventoryEvidence.lots.length }} lot records shown · duplicate listings are counted once</small></div>
                        <article v-for="lot in inventoryEvidence.lots" :key="lot.lot_id" class="inventory-evidence">
                            <div class="inventory-evidence__head"><strong>{{ lot.lot_number }}</strong><span>{{ Number(lot.available_kg).toLocaleString() }} kg available</span></div>
                            <p>{{ [lot.coffee_type, lot.grade, lot.screen ? `Screen ${lot.screen}` : null, lot.processing_method, lot.origin, lot.region, lot.harvest_year].filter(Boolean).join(' · ') }}</p>
                            <div v-if="lot.traceability?.length" class="trace-evidence"><small>Recorded collection lineage</small><span v-for="(trace, index) in lot.traceability" :key="`${lot.lot_id}-${index}`">{{ trace.collection_reference || 'Collection record' }}<template v-if="trace.collection_date"> · {{ trace.collection_date }}</template><template v-if="trace.farm"> · {{ trace.farm }}</template><template v-if="trace.location"> · {{ trace.location }}</template><template v-if="trace.batch_reference"> · Batch {{ trace.batch_reference }}</template></span></div>
                            <small v-else class="trace-none">No farm collection lineage is linked to this lot.</small>
                        </article>
                        <p v-if="inventoryEvidence.display_limited" class="evidence-note">The list is capped at 50 lots; total matching availability includes all eligible lots.</p>
                        <div v-if="!inventoryEvidence.business_owner_linked || !inventoryEvidence.lots?.length" class="inline-empty">No directly linked eligible public inventory was found for this seller and request. Review supporting documents or request additional evidence.</div>
                    </section>
                </main>

                <aside class="review-side">
                    <section class="review-card"><div class="card-title"><div><h2>Review outcome</h2><p>Actions are recorded in the transaction audit history.</p></div></div>
                        <div v-if="review?.status === 'awaiting_information'" class="alert-note"><strong>Awaiting information from {{ review.requested_from_role }}</strong><p>{{ review.request_message }}</p></div>
                        <div v-if="review?.rejection_reason" class="alert-note alert-danger"><strong>Rejection reason</strong><p>{{ review.rejection_reason }}</p></div>
                        <el-input v-model="decisionForm.review_notes" type="textarea" :rows="3" placeholder="Review notes" />
                        <el-button v-if="review?.status === 'in_progress'" type="success" class="full" @click="approve"><el-icon><CircleCheck /></el-icon>Approve due diligence</el-button>
                        <el-input v-if="review && ['in_progress','awaiting_information'].includes(review.status)" v-model="rejectionForm.reason" type="textarea" :rows="2" placeholder="Mandatory reason for rejection" />
                        <el-button v-if="review && ['in_progress','awaiting_information'].includes(review.status)" type="danger" plain class="full" :disabled="rejectionForm.reason.length < 5" @click="reject"><el-icon><CircleClose /></el-icon>Reject review</el-button>
                        <el-button v-if="agreement.status === 'due_diligence_approved'" type="primary" class="full" @click="acknowledge">Acknowledge transaction</el-button>
                        <div v-if="agreement.acknowledgement" class="ack-box"><strong>{{ agreement.acknowledgement.reference }}</strong><span>Acknowledged {{ new Date(agreement.acknowledgement.acknowledged_at).toLocaleString() }}</span><small>This is administrative acknowledgement, not payment or delivery completion.</small></div>
                    </section>

                    <section class="review-card"><div class="card-title"><div><h2>Request information</h2><p>Ask a party for additional documents or clarification.</p></div></div><el-select v-model="informationForm.party_role" class="full"><el-option label="Buyer" value="buyer"/><el-option label="Seller" value="seller"/></el-select><el-input v-model="informationForm.message" type="textarea" :rows="3" placeholder="Describe the information required"/><el-button class="full" :disabled="informationForm.message.length < 5" @click="requestInformation">Request information</el-button></section>

                    <section class="review-card"><div class="card-title"><div><h2>Checklist configuration</h2><p>New items apply to reviews started after they are added.</p></div></div><form class="new-check" @submit.prevent="addChecklistItem"><el-input v-model="newItemForm.name" placeholder="Checklist item name"/><el-input v-model="newItemForm.description" type="textarea" :rows="2" placeholder="Description (optional)"/><el-button native-type="submit" :disabled="!newItemForm.name">Add checklist item</el-button></form></section>
                </aside>
            </div>
        </div>
    </MainLayout>
</template>

<style scoped>
.evidence-total{display:grid;gap:4px;padding:12px;border-radius:8px;background:var(--dp-surface-container-low)}.evidence-total span{font-size:10px;font-weight:750;text-transform:uppercase;color:var(--dp-on-surface-variant)}.evidence-total strong{font-size:20px}.evidence-total small,.evidence-note,.trace-none{font-size:10px;color:var(--dp-on-surface-variant)}.inventory-evidence{display:grid;gap:6px;padding:12px;border:1px solid var(--dp-outline-variant);border-radius:8px}.inventory-evidence__head{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px}.inventory-evidence__head strong{font-size:12px}.inventory-evidence__head span{font-size:11px;font-weight:700;color:var(--dp-primary)}.inventory-evidence p{margin:0;color:var(--dp-on-surface-variant);font-size:11px}.trace-evidence{display:grid;gap:4px;padding-top:7px;border-top:1px solid var(--dp-outline-variant)}.trace-evidence small{font-size:10px;font-weight:700}.trace-evidence span{font-size:10px;color:var(--dp-on-surface-variant)}
</style>
