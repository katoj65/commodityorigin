<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import {
    Box, Clock, Coffee, Collection, Delete, EditPen, Files,
    OfficeBuilding, Operation, Plus, Trophy, User,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import UpdateBatchModal from '@/Components/Modals/UpdateBatchModal.vue';
import AttachFarmCollectionModal from '@/Components/Modals/AttachFarmCollectionModal.vue';
import AddBatchActivityModal from '@/Components/Modals/AddBatchActivityModal.vue';
import AddStorageRecordModal from '@/Components/Modals/AddStorageRecordModal.vue';
import CreateLotFromBatchModal from '@/Components/Modals/CreateLotFromBatchModal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    batch: { type: Object, default: () => ({}) },
    currencyOptions: { type: Array, default: () => [] },
    activities: { type: Array, default: () => [] },
    activityOptions: { type: Array, default: () => [] },
    availableFarmCollections: { type: Array, default: () => [] },
    processingMethods: { type: Array, default: () => [] },
});

const b = computed(() => props.batch ?? {});
const collectionLinks = computed(() => b.value.farm_collection_links ?? []);
const collections = computed(() => collectionLinks.value.map((link) => {
    const collection = link.farm_collection ?? {};
    const farm = collection.farm ?? {};

    return {
        id: link.farm_collection_id ?? collection.id,
        code: link.farm_collection_code || collection.collection_code || 'Collection',
        farm: farm.name || 'Farm not recorded',
        location: [farm.district, farm.region, farm.country].filter(Boolean).join(', '),
        date: collection.collection_date,
        quantity: collection.quantity,
        unit: collection.unit,
        inputQuantity: link.input_quantity,
        inputUnit: link.input_unit,
        inputWeightKg: link.input_weight_kg,
        moisture: collection.initial_moisture,
        status: collection.status || link.status,
    };
}));

const linkedLots = computed(() => b.value.lots ?? []);
const storage = computed(() => b.value.batch_storage ?? null);
const batchStatus = computed(() => b.value.status ? titleCase(b.value.status) : 'Not recorded');
const location = computed(() => {
    const farms = collectionLinks.value.map((link) => link.farm_collection?.farm).filter(Boolean);
    const farmLocation = farms.map((farm) => [farm.region, farm.district, farm.country].filter(Boolean).join(', ')).find(Boolean);
    return farmLocation || b.value.warehouse_location || null;
});

const batchDetails = computed(() => [
    { label: 'Batch reference', value: b.value.batch_number },
    { label: 'Coffee variety', value: b.value.variety },
    { label: 'Bags', value: b.value.quantity_bags },
    { label: 'Net weight', value: has(b.value.net_weight_kg) ? `${formatNumber(b.value.net_weight_kg)} kg` : null },
    { label: 'Measured input', value: has(b.value.input_weight_kg) ? `${formatNumber(b.value.input_weight_kg)} kg` : null },
    { label: 'Processing loss', value: has(b.value.processing_loss_kg) ? `${formatNumber(b.value.processing_loss_kg)} kg` : null },
    { label: 'Yield adjustment', value: Number(b.value.yield_adjustment_kg || 0) > 0 ? `${formatNumber(b.value.yield_adjustment_kg)} kg · ${b.value.yield_adjustment_reason}` : null },
    { label: 'Yield', value: has(b.value.yield_percentage) ? `${formatNumber(b.value.yield_percentage)}%` : null },
    { label: 'Processing method', value: b.value.processing_method },
    { label: 'Drying method', value: b.value.drying_method },
    { label: 'Drying duration', value: has(b.value.drying_duration) ? `${b.value.drying_duration} days` : null },
    { label: 'Processing date', value: formatDate(b.value.processing_date) },
    { label: 'Milling status', value: b.value.milling_status ? titleCase(b.value.milling_status) : null },
    { label: 'Warehouse', value: b.value.warehouse_location },
    { label: 'Price', value: has(b.value.price) ? `${b.value.currency || ''} ${formatNumber(b.value.price)}`.trim() : null },
]);

const qualityDetails = computed(() => [
    { label: 'Moisture', value: has(b.value.moisture_content) ? `${b.value.moisture_content}%` : null },
    { label: 'Screen size', value: b.value.screen_size },
    { label: 'Defects', value: b.value.defect_count },
    { label: 'Cup score', value: b.value.cup_score },
].filter((item) => has(item.value)));

const storageDetails = computed(() => {
    if (!storage.value) return [];
    return [
        { label: 'Facility', value: storage.value.location },
        { label: 'Storage bay', value: storage.value.storage_bay },
        { label: 'Date stored', value: formatDate(storage.value.date_stored) },
        { label: 'Quantity stored', value: has(storage.value.quantity_stored_kg) ? `${formatNumber(storage.value.quantity_stored_kg)} kg` : null },
        { label: 'Packaging', value: storage.value.packaging_spec },
        { label: 'Climate', value: storage.value.climate_ambient },
        { label: 'Pallet', value: storage.value.physical_pallet },
    ].filter((item) => has(item.value));
});

const summary = computed(() => [
    { label: 'Batch weight', value: has(b.value.net_weight_kg) ? formatNumber(b.value.net_weight_kg) : '—', unit: has(b.value.net_weight_kg) ? 'kg' : '', icon: Box },
    { label: 'Farm collections', value: collections.value.length, unit: '', icon: Collection },
    { label: 'Processing', value: b.value.processing_method || b.value.drying_method || 'Not recorded', unit: '', icon: Operation },
    { label: 'Linked lots', value: linkedLots.value.length, unit: '', icon: Files },
]);

const editModalOpen = ref(false);
const deleteDialogOpen = ref(false);
const deleting = ref(false);
const attachModalOpen = ref(false);
const addActivityModalOpen = ref(false);
const addStorageModalOpen = ref(false);
const createLotModalOpen = ref(false);
const activityToDelete = ref(null);
const deleteActivityDialogOpen = ref(false);
const deletingActivity = ref(false);

const deleteMessage = computed(() => `Are you sure you want to delete batch ${b.value.batch_number || `#${b.value.id}`}? This action cannot be undone.`);
const deleteActivityMessage = computed(() => `Remove the "${activityToDelete.value ? eventLabel(activityToDelete.value.event) : ''}" record from this batch's activity history? This action cannot be undone.`);

function has(value) {
    return value !== null && value !== undefined && value !== '';
}

function formatNumber(value) {
    return Number(value).toLocaleString(undefined, { maximumFractionDigits: 2 });
}

function formatDate(value) {
    if (!has(value)) return null;
    const date = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(date.getTime()) ? null : date.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
}

function titleCase(value) {
    return String(value).replace(/[_-]/g, ' ').replace(/\b\w/g, (character) => character.toUpperCase());
}

function eventLabel(event) {
    const option = props.activityOptions.find((item) => item.slug === event);
    return option?.name || titleCase(event || 'Activity');
}

function reloadPage() {
    router.reload({ preserveScroll: true });
}

function deleteBatch() {
    deleting.value = true;
    router.delete(route('batch.destroy', b.value.id), {
        onError: () => ElNotification({ title: 'Delete failed', message: 'This batch could not be deleted.', type: 'error' }),
        onFinish: () => {
            deleting.value = false;
            deleteDialogOpen.value = false;
        },
    });
}

function requestDeleteActivity(activity) {
    activityToDelete.value = activity;
    deleteActivityDialogOpen.value = true;
}

function deleteActivity() {
    if (!activityToDelete.value) return;
    deletingActivity.value = true;
    router.delete(route('batch.activities.destroy', { batch: b.value.id, activity: activityToDelete.value.id }), {
        preserveScroll: true,
        onSuccess: () => {
            ElNotification({ title: 'Activity removed', message: 'The activity was removed from this batch history.', type: 'success' });
            router.reload({ preserveScroll: true });
        },
        onError: () => ElNotification({ title: 'Remove failed', message: 'This activity could not be removed.', type: 'error' }),
        onFinish: () => {
            deletingActivity.value = false;
            deleteActivityDialogOpen.value = false;
            activityToDelete.value = null;
        },
    });
}
</script>

<template>
    <MainLayout title="Batch Profile">
        <main class="batch-profile">
            <header class="batch-header">
                <div class="batch-header__copy">
                    <span class="batch-eyebrow">Coffee batch</span>
                    <div class="batch-header__title-row">
                        <h1>{{ b.batch_number || `Batch #${b.id}` }}</h1>
                        <el-tag v-if="b.status" effect="plain" size="small">{{ batchStatus }}</el-tag>
                    </div>
                    <p>{{ [b.variety, location].filter(Boolean).join(' · ') || 'Batch details and source collections' }}</p>
                    <div class="batch-header__meta">
                        <span v-if="b.processing_date || b.created_at"><el-icon><Clock /></el-icon>{{ formatDate(b.processing_date || b.created_at) }}</span>
                        <span v-if="b.user?.name"><el-icon><User /></el-icon>Recorded by {{ b.user.name }}</span>
                    </div>
                </div>
                <div v-if="b.can_manage" class="batch-header__actions">
                    <el-button @click="editModalOpen = true"><el-icon><EditPen /></el-icon>Edit batch</el-button>
                    <el-button v-if="!linkedLots.length" @click="attachModalOpen = true"><el-icon><Plus /></el-icon>Add collection</el-button>
                    <el-button @click="addActivityModalOpen = true"><el-icon><Operation /></el-icon>Record activity</el-button>
                    <el-button @click="addStorageModalOpen = true"><el-icon><Box /></el-icon>{{ storage ? 'Update storage' : 'Add storage' }}</el-button>
                    <el-button type="danger" plain @click="deleteDialogOpen = true"><el-icon><Delete /></el-icon>Delete</el-button>
                </div>
                <el-button v-if="b.can_manage && !linkedLots.length && Number(b.available_for_lot_kg ?? b.net_weight_kg ?? 0) > 0" class="batch-primary-action" @click="createLotModalOpen = true"><el-icon><Plus /></el-icon>Create lot</el-button>
            </header>

            <section class="batch-summary" aria-label="Batch summary">
                <article v-for="item in summary" :key="item.label" class="batch-summary__item">
                    <span class="batch-summary__icon"><el-icon><component :is="item.icon" /></el-icon></span>
                    <div><span>{{ item.label }}</span><strong>{{ item.value }}<small v-if="item.unit"> {{ item.unit }}</small></strong></div>
                </article>
            </section>

            <div class="batch-layout">
                <div class="batch-main">
                    <section class="batch-card">
                        <div class="batch-section-title"><span class="batch-section-title__icon"><el-icon><Coffee /></el-icon></span><div><h2>Batch details</h2><p>Recorded coffee and processing information</p></div></div>
                        <dl class="batch-detail-grid">
                            <div v-for="item in batchDetails" :key="item.label"><dt>{{ item.label }}</dt><dd>{{ item.value || '—' }}</dd></div>
                            <div><dt>Status</dt><dd>{{ batchStatus }}</dd></div>
                        </dl>
                        <p v-if="b.notes" class="batch-notes">{{ b.notes }}</p>
                    </section>

                    <section class="batch-card">
                        <div class="batch-section-title"><span class="batch-section-title__icon"><el-icon><Collection /></el-icon></span><div><h2>Source collections</h2><p>{{ collections.length }} farm collection{{ collections.length === 1 ? '' : 's' }} linked to this batch</p></div></div>
                        <div v-if="collections.length" class="batch-collection-list">
                            <article v-for="item in collections" :key="item.id || item.code" class="batch-collection-row">
                                <div class="batch-collection-row__main">
                                    <strong>{{ item.code }}</strong>
                                    <span>{{ item.farm }}<template v-if="item.location"> · {{ item.location }}</template></span>
                                </div>
                                <div class="batch-collection-row__facts">
                                    <span>Allocated {{ item.inputQuantity !== null && item.inputQuantity !== undefined ? `${formatNumber(item.inputQuantity)} ${item.inputUnit || ''}`.trim() : 'quantity not recorded' }}</span>
                                    <span v-if="item.inputWeightKg !== null && item.inputWeightKg !== undefined">{{ formatNumber(item.inputWeightKg) }} kg measured</span>
                                    <span v-if="item.date">{{ formatDate(item.date) }}</span>
                                    <span v-if="item.moisture !== null && item.moisture !== undefined">{{ item.moisture }}% moisture</span>
                                    <el-tag v-if="item.status" size="small" effect="plain">{{ titleCase(item.status) }}</el-tag>
                                </div>
                                <Link v-if="item.id" :href="route('farm-collection.show', item.id)" class="batch-inline-link">View collection</Link>
                            </article>
                        </div>
                        <div v-else class="batch-empty"><el-icon><Collection /></el-icon>No farm collections are linked to this batch.</div>
                        <el-button v-if="b.can_manage && !linkedLots.length" class="batch-card__action" @click="attachModalOpen = true"><el-icon><Plus /></el-icon>Add farm collection</el-button>
                    </section>

                    <section class="batch-card">
                        <div class="batch-section-title"><span class="batch-section-title__icon"><el-icon><Clock /></el-icon></span><div><h2>Activity history</h2><p>Recorded processing and batch events</p></div><span v-if="activities.length" class="batch-count">{{ activities.length }} events</span></div>
                        <div v-if="activities.length" class="batch-activity-list">
                            <article v-for="activity in activities" :key="activity.id" class="batch-activity-row">
                                <span class="batch-activity-row__icon"><el-icon><Operation /></el-icon></span>
                                <div class="batch-activity-row__content"><div><strong>{{ eventLabel(activity.event) }}</strong><time>{{ formatDate(activity.created_at) || '—' }}</time></div><p v-if="activity.description">{{ activity.description }}</p><small>{{ activity.recorded_by?.name || 'Recorded user unavailable' }}</small></div>
                                <el-button v-if="b.can_manage" text type="danger" aria-label="Delete activity" @click="requestDeleteActivity(activity)"><el-icon><Delete /></el-icon></el-button>
                            </article>
                        </div>
                        <div v-else class="batch-empty"><el-icon><Clock /></el-icon>No activity has been recorded for this batch yet.</div>
                        <el-button v-if="b.can_manage" class="batch-card__action" @click="addActivityModalOpen = true"><el-icon><Plus /></el-icon>Record activity</el-button>
                    </section>
                </div>

                <aside class="batch-side">
                    <section class="batch-card">
                        <div class="batch-section-title"><span class="batch-section-title__icon"><el-icon><Trophy /></el-icon></span><div><h2>Quality</h2><p>Measurements recorded for this batch</p></div></div>
                        <dl v-if="qualityDetails.length" class="batch-detail-list"><div v-for="item in qualityDetails" :key="item.label"><dt>{{ item.label }}</dt><dd>{{ item.value }}<template v-if="item.label === 'Cup score'"> / 100</template><template v-if="item.label === 'Moisture'">%</template></dd></div></dl>
                        <div v-else class="batch-empty">No quality measurements recorded.</div>
                    </section>

                    <section class="batch-card">
                        <div class="batch-section-title"><span class="batch-section-title__icon"><el-icon><OfficeBuilding /></el-icon></span><div><h2>Storage</h2><p>Recorded storage information</p></div></div>
                        <dl v-if="storageDetails.length" class="batch-detail-list"><div v-for="item in storageDetails" :key="item.label"><dt>{{ item.label }}</dt><dd>{{ item.value }}</dd></div></dl>
                        <div v-else class="batch-empty">No storage record has been added.</div>
                        <el-button v-if="b.can_manage" class="batch-card__action" @click="addStorageModalOpen = true"><el-icon><EditPen /></el-icon>{{ storage ? 'Update storage record' : 'Add storage record' }}</el-button>
                    </section>

                    <section class="batch-card">
                        <div class="batch-section-title"><span class="batch-section-title__icon"><el-icon><Files /></el-icon></span><div><h2>Commercial lots</h2><p>Lots created from this batch</p></div></div>
                        <div v-if="linkedLots.length" class="batch-linked-list">
                            <Link v-for="lot in linkedLots" :key="lot.id" :href="route('lot.show', lot.id)" class="batch-linked-row"><span><strong>{{ lot.lot_number || lot.lot_name || `Lot #${lot.id}` }}</strong><small>{{ [lot.grade, lot.variety, lot.net_weight_kg ? `${formatNumber(lot.net_weight_kg)} kg` : null].filter(Boolean).join(' · ') }}</small></span><el-icon><Files /></el-icon></Link>
                        </div>
                        <div v-else class="batch-empty">No commercial lot has been created from this batch.</div>
                        <el-button v-if="b.can_manage && !linkedLots.length && Number(b.available_for_lot_kg ?? b.net_weight_kg ?? 0) > 0" class="batch-primary-action batch-primary-action--wide" @click="createLotModalOpen = true"><el-icon><Plus /></el-icon>Create lot</el-button>
                    </section>

                    <section class="batch-card batch-recorded-by">
                        <div class="batch-section-title"><span class="batch-section-title__icon"><el-icon><User /></el-icon></span><div><h2>Recorded by</h2><p>Batch record owner</p></div></div>
                        <strong>{{ b.user?.name || 'User not recorded' }}</strong>
                        <small>{{ formatDate(b.created_at) || '—' }}</small>
                    </section>
                </aside>
            </div>
        </main>

        <UpdateBatchModal v-if="b.can_manage" v-model="editModalOpen" :batch="b" :currency-options="currencyOptions" @success="reloadPage" />
        <ConfirmDialog v-model="deleteDialogOpen" eyebrow="Batch" title="Delete batch" :message="deleteMessage" confirm-text="Delete batch" :auto-close="false" :loading="deleting" @confirm="deleteBatch" />
        <AttachFarmCollectionModal v-if="b.can_manage && !linkedLots.length" v-model="attachModalOpen" :batch-id="b.id" :batch="b" :available-farm-collections="availableFarmCollections" />
        <AddBatchActivityModal v-if="b.can_manage" v-model="addActivityModalOpen" :batch-id="b.id" :activity-options="activityOptions" />
        <AddStorageRecordModal v-if="b.can_manage" v-model="addStorageModalOpen" :batch-id="b.id" :batch-storage="storage" />
        <CreateLotFromBatchModal v-if="b.can_manage" v-model="createLotModalOpen" :batch="b" :processing-methods="processingMethods" />
        <ConfirmDialog v-model="deleteActivityDialogOpen" eyebrow="Batch activity" title="Remove activity?" :message="deleteActivityMessage" confirm-text="Remove activity" :loading="deletingActivity" :auto-close="false" @confirm="deleteActivity" />
    </MainLayout>
</template>

<style scoped>
.batch-profile { display:flex; flex-direction:column; gap:16px; min-width:0; color:var(--dp-on-surface); font-family:var(--dp-font-sans); }
.batch-header { display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:14px; }
.batch-header__copy { min-width:0; }
.batch-eyebrow { color:var(--dp-on-surface-variant); font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; }
.batch-header__title-row { display:flex; align-items:center; flex-wrap:wrap; gap:9px; margin-top:3px; }
.batch-header h1 { margin:0; color:var(--dp-on-surface); font-size:1.45rem; font-weight:750; line-height:1.3; }
.batch-header p { margin:5px 0 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.batch-header__meta { display:flex; flex-wrap:wrap; gap:12px; margin-top:8px; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.batch-header__meta span { display:inline-flex; align-items:center; gap:5px; }
.batch-header__meta .el-icon { color:var(--dp-primary); }
.batch-header__actions { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:6px; }
.batch-header__actions :deep(.el-button) { margin:0; }
.batch-primary-action { display:inline-flex; align-items:center; justify-content:center; gap:6px; min-height:32px; padding:0 12px; border:0; border-radius:var(--dp-card-radius); background:var(--dp-primary); color:var(--dp-on-primary); font-family:var(--dp-font-sans); font-size:var(--dp-content-font-size); font-weight:600; text-decoration:none; white-space:nowrap; cursor:pointer; }
.batch-primary-action:hover { opacity:.9; }
.batch-primary-action--wide { width:100%; margin-top:10px; }
.batch-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; }
.batch-summary__item { display:flex; align-items:center; gap:10px; min-width:0; padding:12px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.batch-summary__icon,.batch-section-title__icon,.batch-activity-row__icon { display:grid; flex:0 0 auto; place-items:center; width:31px; height:31px; border-radius:7px; background:var(--dp-surface-container); color:var(--dp-primary); }
.batch-summary__item > div { display:flex; flex-direction:column; min-width:0; gap:3px; }
.batch-summary__item > div > span { color:var(--dp-on-surface-variant); font-size:11px; font-weight:600; }
.batch-summary__item strong { color:var(--dp-on-surface); font-size:1rem; line-height:1.25; overflow-wrap:anywhere; }
.batch-summary__item small { color:var(--dp-on-surface-variant); font-size:11px; font-weight:400; }
.batch-layout { display:grid; grid-template-columns:minmax(0,1.8fr) minmax(270px,1fr); align-items:start; gap:14px; }
.batch-main,.batch-side { display:flex; flex-direction:column; min-width:0; gap:14px; }
.batch-card { min-width:0; padding:16px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.batch-section-title { display:flex; align-items:center; gap:9px; margin-bottom:12px; }
.batch-section-title__icon { width:30px; height:30px; }
.batch-section-title > div { min-width:0; }
.batch-section-title h2 { margin:0; color:var(--dp-on-surface); font-size:1rem; font-weight:700; }
.batch-section-title p { margin:2px 0 0; color:var(--dp-on-surface-variant); font-size:12px; }
.batch-detail-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 18px; margin:0; }
.batch-detail-grid > div,.batch-detail-list > div { display:flex; justify-content:space-between; gap:12px; padding:8px 0; border-bottom:1px solid var(--dp-outline-variant); }
.batch-detail-grid dt,.batch-detail-list dt { color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.batch-detail-grid dd,.batch-detail-list dd { margin:0; color:var(--dp-on-surface); font-size:var(--dp-content-font-size); font-weight:600; text-align:right; overflow-wrap:anywhere; }
.batch-detail-list { display:flex; flex-direction:column; margin:0; }
.batch-detail-list > div:last-child,.batch-detail-grid > div:nth-last-child(-n+2) { border-bottom:0; }
.batch-notes { margin:12px 0 0; padding-top:10px; border-top:1px solid var(--dp-outline-variant); color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); line-height:1.5; white-space:pre-wrap; }
.batch-collection-list,.batch-activity-list,.batch-linked-list { display:flex; flex-direction:column; }
.batch-collection-row { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:center; gap:10px; padding:10px 0; border-bottom:1px solid var(--dp-outline-variant); }
.batch-collection-row:last-child,.batch-activity-row:last-child { border-bottom:0; }
.batch-collection-row__main { display:flex; flex-direction:column; gap:3px; min-width:0; }
.batch-collection-row__main strong,.batch-activity-row__content strong { color:var(--dp-on-surface); font-size:var(--dp-content-font-size); }
.batch-collection-row__main span,.batch-collection-row__facts { color:var(--dp-on-surface-variant); font-size:12px; }
.batch-collection-row__facts { display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; gap:7px 10px; }
.batch-inline-link { color:var(--dp-primary); font-size:12px; font-weight:600; text-decoration:none; white-space:nowrap; }
.batch-inline-link:hover { text-decoration:underline; }
.batch-card__action { margin-top:10px; }
.batch-card__action :deep(.el-icon) { margin-right:4px; }
.batch-empty { display:flex; align-items:center; gap:7px; padding:10px; border:1px dashed var(--dp-outline-variant); border-radius:7px; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.batch-empty .el-icon { color:var(--dp-primary); }
.batch-activity-row { display:flex; align-items:flex-start; gap:9px; padding:10px 0; border-bottom:1px solid var(--dp-outline-variant); }
.batch-activity-row__icon { width:27px; height:27px; }
.batch-activity-row__content { flex:1; min-width:0; }
.batch-activity-row__content > div { display:flex; justify-content:space-between; gap:10px; }
.batch-activity-row__content time,.batch-activity-row__content small { color:var(--dp-on-surface-variant); font-size:11px; }
.batch-activity-row__content p { margin:4px 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); line-height:1.45; white-space:pre-wrap; }
.batch-count { margin-left:auto; color:var(--dp-on-surface-variant); font-size:11px; }
.batch-linked-row { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 0; border-bottom:1px solid var(--dp-outline-variant); color:var(--dp-primary); text-decoration:none; }
.batch-linked-row:last-child { border-bottom:0; }
.batch-linked-row > span { display:flex; flex-direction:column; gap:3px; min-width:0; }
.batch-linked-row strong { color:var(--dp-on-surface); font-size:var(--dp-content-font-size); }
.batch-linked-row small { color:var(--dp-on-surface-variant); font-size:11px; }
.batch-recorded-by > strong { color:var(--dp-on-surface); font-size:var(--dp-content-font-size); }
.batch-recorded-by > small { display:block; margin-top:4px; color:var(--dp-on-surface-variant); font-size:11px; }
@media (max-width: 1000px) { .batch-layout { grid-template-columns:minmax(0,1fr); } }
@media (max-width: 700px) { .batch-summary { grid-template-columns:repeat(2,minmax(0,1fr)); } .batch-header__actions { justify-content:flex-start; } }
@media (max-width: 560px) { .batch-detail-grid { grid-template-columns:minmax(0,1fr); } .batch-summary { gap:7px; } .batch-summary__item { padding:9px; } .batch-card { padding:13px; } .batch-collection-row { grid-template-columns:minmax(0,1fr); } .batch-collection-row__facts { justify-content:flex-start; } .batch-activity-row__content > div { flex-direction:column; gap:3px; } }
</style>
