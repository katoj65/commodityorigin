<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import MainLayout from '@/Layouts/MainLayout.vue';
import EditFarmCollectionModal from '@/Components/Modals/EditFarmCollectionModal.vue';
import AddFarmCollectionActivityModal from '@/Components/Modals/AddFarmCollectionActivityModal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import {
    ArrowDown, ArrowRight, Box, Clock, Coffee, Coin, Delete, EditPen, Files,
    Medal, OfficeBuilding, User, WarningFilled,
} from '@element-plus/icons-vue';

const props = defineProps({
    collection: { type: Object, required: true },
    custodyChain: { type: Object, default: () => ({ batch: null, lot: null, tokenised: null }) },
    farmOwner: { type: Object, default: null },
    coffeeTypeOptions: { type: Array, default: () => [] },
    harvestSeasonOptions: { type: Array, default: () => [] },
    currencyOptions: { type: Array, default: () => [] },
    activities: { type: Array, default: () => [] },
    activityOptions: { type: Array, default: () => [] },
    sustainabilityPractices: { type: Array, default: () => [] },
    sustainabilityPracticeOptions: { type: Array, default: () => [] },
});

const editDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const deleting = ref(false);
const addActivityOpen = ref(false);
const deleteActivityDialogOpen = ref(false);
const pendingActivity = ref(null);
const deletingActivity = ref(false);

function handleActionCommand(command) {
    if (command === 'add-activity') addActivityOpen.value = true;
    else if (command === 'delete') deleteDialogOpen.value = true;
}

/* ── Farm Collection Activity — event slugs are resolved to their
   metadata display name; anything not found (a retired slug) falls back
   to a titleized version of the slug itself rather than disappearing. ── */
function eventLabel(slug) {
    const match = props.activityOptions.find((option) => option.slug === slug);
    if (match) return match.name;
    return slug.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

function requestDeleteActivity(activity) {
    pendingActivity.value = activity;
    deleteActivityDialogOpen.value = true;
}

function confirmDeleteActivity() {
    if (!pendingActivity.value) return;
    deletingActivity.value = true;
    router.delete(route('farm-collection.activities.destroy', [props.collection.id, pendingActivity.value.id]), {
        preserveScroll: true,
        onFinish: () => {
            deletingActivity.value = false;
            deleteActivityDialogOpen.value = false;
            pendingActivity.value = null;
        },
    });
}

const deleteActivityMessage = computed(() => `Remove the "${pendingActivity.value ? eventLabel(pendingActivity.value.event) : ''}" activity from this collection's log? This action cannot be undone.`);

function readCookie(name) {
    const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));
    return match ? decodeURIComponent(match[1]) : null;
}

function deleteCollection() {
    deleting.value = true;
    // Deleting the very record this page shows means the backend's
    // back()-redirect target (this page's own URL) would 404 after the
    // row is gone. Both Inertia's router.delete() and a plain
    // axios.delete() transparently FOLLOW that redirect (the browser's
    // XHR layer can't be told not to — confirmed live: Chromium replays
    // it as DELETE against the 404 target, which itself then 405s since
    // that route is GET-only), so either would misreport a successful
    // delete as a failure. `fetch` with redirect:'manual' is the only
    // browser API that can see "the server redirected" (response.type
    // === 'opaqueredirect') without following it, so that's used here
    // instead — treat any redirect as success, navigate to the Store
    // page ourselves.
    fetch(route('farm.collections.destroy', [props.collection.farm_id, props.collection.id]), {
        method: 'DELETE',
        redirect: 'manual',
        credentials: 'same-origin',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': readCookie('XSRF-TOKEN') || '',
        },
    })
        .then((response) => {
            if (response.type !== 'opaqueredirect' && !response.ok) {
                throw new Error(`Unexpected response: ${response.status}`);
            }
            router.visit(route('farm-collection.index'));
            ElNotification({ title: 'Collection Deleted', message: 'The farm collection was removed.', type: 'success', duration: 3200, offset: 84 });
        })
        .catch(() => {
            ElNotification({ title: 'Delete Failed', message: 'Could not delete this collection.', type: 'error', duration: 3200, offset: 84 });
        })
        .finally(() => {
            deleting.value = false;
            deleteDialogOpen.value = false;
        });
}

function formatDate(value) {
    if (!value) return '—';
    return new Date(`${value}T00:00:00`).toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' });
}

function formatDateTime(value) {
    if (!value) return '—';
    return new Date(value.replace(' ', 'T')).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
}

function formatMoney(amount, currency) {
    if (amount === null || amount === undefined) return '—';
    const value = Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    return currency ? `${currency} ${value}` : `$${value}`;
}

const farmName = computed(() => props.collection.farm?.name || (props.collection.farm_id ? `Farm #${props.collection.farm_id}` : 'Farm not linked'));

const defectsKnown = computed(() => props.collection.initial_defects !== null && props.collection.initial_defects !== undefined);
const qualityScoreKnown = computed(() => props.collection.initial_quality_score !== null && props.collection.initial_quality_score !== undefined);

const farmLocation = computed(() => {
    const farm = props.collection.farm;
    if (!farm) return '';
    return [farm.district, farm.region, farm.country].filter(Boolean).join(', ');
});

const deleteMessage = computed(() => `Are you sure you want to delete this collection recorded against ${farmName.value}? This action cannot be undone.`);

const custodyStage = computed(() => {
    const { batch, lot } = props.custodyChain;
    if (lot) return 'Lot created';
    if (batch) return 'In batch';
    return 'Collection received';
});

/* The managed farmer association and legacy account ownership are separate
   relationships and are displayed independently. */
const farmerName = computed(() => {
    const farmer = props.collection.farm?.farmer;
    return farmer?.full_name || [farmer?.first_name, farmer?.middle_name, farmer?.last_name].filter(Boolean).join(' ');
});
</script><template>
    <MainLayout title="Farm Collection">
        <main class="fcp-page">
            <header class="fcp-header">
                <div class="fcp-header__main">
                    <span class="fcp-eyebrow">Farm collection</span>
                    <div class="fcp-header__title-row">
                        <h1>{{ collection.collection_code || `Record #${collection.id}` }}</h1>
                        <el-tag v-if="collection.status" effect="plain" size="small">{{ collection.status }}</el-tag>
                    </div>
                    <p class="fcp-header__subtitle">
                        {{ [collection.coffee_type, collection.variety, farmName].filter(Boolean).join(' · ') }}
                    </p>
                    <div class="fcp-header__meta">
                        <span v-if="collection.collection_date"><el-icon><Clock /></el-icon>{{ formatDate(collection.collection_date) }}</span>
                        <span v-if="collection.user?.name"><el-icon><User /></el-icon>Recorded by {{ collection.user.name }}</span>
                    </div>
                </div>
                <div class="fcp-header__actions">
                    <el-button v-if="collection.can_manage" @click="editDialogOpen = true"><el-icon><EditPen /></el-icon>Edit collection</el-button>
                    <Link v-if="custodyChain.batch" :href="route('batch.show', custodyChain.batch.id)" class="fcp-action-primary"><el-icon><Files /></el-icon>View batch</Link>
                    <el-dropdown v-if="collection.can_manage" trigger="click" @command="handleActionCommand">
                        <el-button aria-label="More collection actions" :disabled="deleting"><el-icon><ArrowDown /></el-icon></el-button>
                        <template #dropdown>
                            <el-dropdown-menu class="fcp-actions-menu">
                                <el-dropdown-item command="add-activity"><el-icon><Clock /></el-icon>Add activity</el-dropdown-item>
                                <el-dropdown-item command="delete" class="fcp-actions-menu__danger"><el-icon><Delete /></el-icon>Delete collection</el-dropdown-item>
                            </el-dropdown-menu>
                        </template>
                    </el-dropdown>
                </div>
            </header>

            <section class="fcp-summary" aria-label="Collection summary">
                <article class="fcp-summary__item">
                    <span class="fcp-summary__icon"><el-icon><Box /></el-icon></span>
                    <div><span>Collected quantity</span><strong>{{ collection.quantity !== null && collection.quantity !== undefined ? Number(collection.quantity).toLocaleString() : '—' }}<small v-if="collection.unit"> {{ collection.unit }}</small></strong></div>
                </article>
                <article class="fcp-summary__item">
                    <span class="fcp-summary__icon"><el-icon><Coin /></el-icon></span>
                    <div><span>Price per unit</span><strong>{{ formatMoney(collection.collection_price, collection.currency) }}</strong></div>
                </article>
                <article class="fcp-summary__item">
                    <span class="fcp-summary__icon"><el-icon><Medal /></el-icon></span>
                    <div><span>Intake quality</span><strong>{{ qualityScoreKnown ? `${collection.initial_quality_score} / 100` : (defectsKnown ? `${collection.initial_defects} defects` : 'Not recorded') }}</strong></div>
                </article>
                <article class="fcp-summary__item">
                    <span class="fcp-summary__icon"><el-icon><Files /></el-icon></span>
                    <div><span>Custody stage</span><strong>{{ custodyStage.label }}</strong><small>{{ custodyStage.detail }}</small></div>
                </article>
            </section>

            <div class="fcp-layout">
                <div class="fcp-main-column">
                    <section class="fcp-card">
                        <div class="fcp-section-title"><span class="fcp-section-title__icon"><el-icon><Coffee /></el-icon></span><div><h2>Collection details</h2><p>Recorded information for this intake</p></div></div>
                        <dl class="fcp-data-grid">
                            <div><dt>Coffee type</dt><dd>{{ collection.coffee_type || '—' }}</dd></div>
                            <div><dt>Variety</dt><dd>{{ collection.variety || '—' }}</dd></div>
                            <div><dt>Harvest season</dt><dd>{{ collection.harvest_season || '—' }}</dd></div>
                            <div><dt>Collection date</dt><dd>{{ formatDate(collection.collection_date) }}</dd></div>
                            <div v-if="collection.reference"><dt>Reference</dt><dd>{{ collection.reference }}</dd></div>
                        </dl>
                        <div class="fcp-subsection">
                            <h3><el-icon><WarningFilled /></el-icon>Quality at intake</h3>
                            <div class="fcp-quality-grid">
                                <div><span>Moisture</span><strong>{{ collection.initial_moisture !== null && collection.initial_moisture !== undefined ? `${collection.initial_moisture}%` : '—' }}</strong></div>
                                <div><span>Defects</span><strong>{{ collection.initial_defects ?? '—' }}</strong></div>
                                <div><span>Grade</span><strong>{{ collection.initial_grade || '—' }}</strong></div>
                                <div><span>Quality score</span><strong>{{ collection.initial_quality_score ?? '—' }}<small v-if="qualityScoreKnown"> / 100</small></strong></div>
                            </div>
                        </div>
                        <p v-if="collection.notes" class="fcp-notes">{{ collection.notes }}</p>
                    </section>

                    <section class="fcp-card">
                        <div class="fcp-section-title"><span class="fcp-section-title__icon"><el-icon><OfficeBuilding /></el-icon></span><div><h2>Farm and producer</h2><p>Origin records linked to this collection</p></div></div>
                        <div class="fcp-farm-heading">
                            <div><strong>{{ farmName }}</strong><span v-if="collection.farm?.farm_code">{{ collection.farm.farm_code }}</span></div>
                            <Link v-if="collection.farm_id" :href="route('farm.show', collection.farm_id)" class="fcp-inline-link">Farm profile <el-icon><ArrowRight /></el-icon></Link>
                        </div>
                        <dl class="fcp-data-grid fcp-data-grid--compact">
                            <div v-if="farmLocation"><dt>Location</dt><dd>{{ farmLocation }}</dd></div>
                            <div v-if="collection.farm?.total_area !== null && collection.farm?.total_area !== undefined"><dt>Farm area</dt><dd>{{ collection.farm.total_area }} ha</dd></div>
                            <div v-if="collection.farm?.coffee_type"><dt>Primary crop</dt><dd>{{ collection.farm.coffee_type }}</dd></div>
                            <div v-if="collection.farm?.elevation !== null && collection.farm?.elevation !== undefined"><dt>Elevation</dt><dd>{{ collection.farm.elevation }} m</dd></div>
                            <div v-if="collection.farm?.latitude !== null && collection.farm?.latitude !== undefined && collection.farm?.longitude !== null && collection.farm?.longitude !== undefined"><dt>Coordinates</dt><dd>{{ collection.farm.latitude }}, {{ collection.farm.longitude }}</dd></div>
                        </dl>
                        <div class="fcp-participants">
                            <div class="fcp-participant">
                                <span class="fcp-participant__icon"><el-icon><User /></el-icon></span>
                                <div><span>Associated farmer</span><strong v-if="collection.farm?.farmer">{{ farmerName || 'Farmer record' }}</strong><strong v-else>Not linked</strong><small v-if="collection.farm?.farmer?.farmer_number">{{ collection.farm.farmer.farmer_number }}</small></div>
                            </div>
                            <div class="fcp-participant">
                                <span class="fcp-participant__icon"><el-icon><User /></el-icon></span>
                                <div><span>Farm account owner</span><strong v-if="farmOwner">{{ farmOwner.name || [farmOwner.first_name, farmOwner.last_name].filter(Boolean).join(' ') }}</strong><strong v-else>Not linked</strong><small v-if="farmOwner">{{ farmOwner.is_primary ? 'Primary owner' : 'Owner' }}<template v-if="farmOwner.ownership_percentage !== null"> · {{ farmOwner.ownership_percentage }}%</template></small></div>
                            </div>
                        </div>
                    </section>

                    <section class="fcp-card">
                        <div class="fcp-section-title"><span class="fcp-section-title__icon"><el-icon><Clock /></el-icon></span><div><h2>Activity history</h2><p>Recorded changes and collection events</p></div><span v-if="activities.length" class="fcp-count">{{ activities.length }} events</span></div>
                        <div v-if="activities.length" class="fcp-timeline">
                            <article v-for="activity in activities" :key="activity.id" class="fcp-timeline__item">
                                <span class="fcp-timeline__dot"></span>
                                <div class="fcp-timeline__content"><div class="fcp-timeline__head"><strong>{{ eventLabel(activity.event) }}</strong><time>{{ formatDateTime(activity.created_at) }}</time></div><p v-if="activity.description">{{ activity.description }}</p><div class="fcp-timeline__foot"><span>{{ activity.recorded_by?.name || 'System' }}</span><button v-if="collection.can_manage" type="button" aria-label="Delete activity" @click="requestDeleteActivity(activity)"><el-icon><Delete /></el-icon></button></div></div>
                            </article>
                        </div>
                        <div v-else class="fcp-empty"><el-icon><Clock /></el-icon>No activity recorded for this collection yet.</div>
                    </section>
                </div>

                <aside class="fcp-side-column">
                    <section class="fcp-card">
                        <div class="fcp-section-title"><span class="fcp-section-title__icon"><el-icon><Files /></el-icon></span><div><h2>Linked records</h2><p>Where this collection has moved</p></div></div>
                        <dl class="fcp-data-list">
                            <div><dt>Current stage</dt><dd>{{ custodyStage.label }}</dd></div>
                        </dl>
                        <div v-if="custodyChain.batches?.length" class="fcp-linked-transformations">
                            <article v-for="item in custodyChain.batches" :key="item.id" class="fcp-linked-transformations__item">
                                <div><Link :href="route('batch.show', item.id)" class="fcp-inline-link">{{ item.batch_number }}</Link><span>Input {{ Number(item.input_quantity || 0).toLocaleString() }} {{ item.input_unit || '' }}<template v-if="item.input_weight_kg !== null"> · {{ Number(item.input_weight_kg).toLocaleString() }} kg measured</template></span></div>
                                <Link v-for="lot in item.lots" :key="lot.id" :href="route('lot.show', lot.id)" class="fcp-linked-transformations__lot">{{ lot.lot_name || lot.lot_number }} · {{ Number(lot.allocation_kg || 0).toLocaleString() }} kg allocated</Link>
                            </article>
                        </div>
                        <p v-if="!custodyChain.batch && !custodyChain.lot" class="fcp-muted-note">No batch or lot is linked to this collection yet.</p>
                    </section>

                    <section class="fcp-card">
                        <div class="fcp-section-title"><span class="fcp-section-title__icon"><el-icon><Coin /></el-icon></span><div><h2>Payment</h2><p>Collection transaction terms</p></div></div>
                        <dl class="fcp-data-list">
                            <div><dt>Price per unit</dt><dd>{{ formatMoney(collection.collection_price, collection.currency) }}</dd></div>
                            <div><dt>Currency</dt><dd>{{ collection.currency || '—' }}</dd></div>
                            <div><dt>Payment status</dt><dd class="fcp-capitalize">{{ collection.payment_status || '—' }}</dd></div>
                        </dl>
                    </section>

                    <section class="fcp-card fcp-recorder-card">
                        <div class="fcp-section-title"><span class="fcp-section-title__icon"><el-icon><User /></el-icon></span><div><h2>Recorded by</h2><p>Collection record owner</p></div></div>
                        <strong>{{ collection.user?.name || 'Unknown' }}</strong>
                        <small><el-icon><Clock /></el-icon>{{ formatDateTime(collection.created_at) }}</small>
                    </section>

                </aside>
            </div>
        </main>

        <EditFarmCollectionModal
            v-if="collection.can_manage"
            v-model="editDialogOpen"
            :collection="collection"
            :coffee-type-options="coffeeTypeOptions"
            :harvest-season-options="harvestSeasonOptions"
            :currency-options="currencyOptions"
        />

        <ConfirmDialog
            v-model="deleteDialogOpen"
            eyebrow="Farm Collection"
            title="Delete Collection"
            :message="deleteMessage"
            confirm-text="Delete Collection"
            :auto-close="false"
            :loading="deleting"
            @confirm="deleteCollection"
        />

        <AddFarmCollectionActivityModal
            v-if="collection.can_manage"
            v-model="addActivityOpen"
            :collection-id="collection.id"
            :activity-options="activityOptions"
        />

        <ConfirmDialog
            v-model="deleteActivityDialogOpen"
            eyebrow="Farm Collection Activity"
            title="Delete Activity"
            :message="deleteActivityMessage"
            confirm-text="Delete Activity"
            :auto-close="false"
            :loading="deletingActivity"
            @confirm="confirmDeleteActivity"
        />
    </MainLayout>
</template>
<style scoped>
.fcp-page { display:flex; flex-direction:column; gap:16px; min-width:0; color:var(--dp-on-surface); font-family:var(--dp-font-sans); }
.fcp-header { display:flex; align-items:flex-start; justify-content:space-between; gap:18px; }
.fcp-header__main { min-width:0; }
.fcp-eyebrow { display:block; color:var(--dp-on-surface-variant); font-size:11px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; }
.fcp-header__title-row { display:flex; align-items:center; flex-wrap:wrap; gap:10px; margin-top:3px; }
.fcp-header h1 { margin:0; color:var(--dp-on-surface); font-size:1.45rem; font-weight:750; line-height:1.3; }
.fcp-header__subtitle { margin:5px 0 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.fcp-header__meta { display:flex; flex-wrap:wrap; gap:14px; margin-top:9px; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.fcp-header__meta span { display:inline-flex; align-items:center; gap:5px; }
.fcp-header__meta .el-icon { color:var(--dp-primary); }
.fcp-header__actions { display:flex; align-items:center; justify-content:flex-end; gap:7px; flex-wrap:wrap; }
.fcp-action-primary { display:inline-flex; align-items:center; gap:6px; min-height:32px; padding:0 12px; border-radius:var(--dp-card-radius); background:var(--dp-primary); color:var(--dp-on-primary); font-size:var(--dp-content-font-size); font-weight:600; text-decoration:none; }
.fcp-action-primary:hover { opacity:.88; }
.fcp-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; }
.fcp-summary__item { display:flex; align-items:center; gap:10px; min-width:0; padding:12px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.fcp-summary__icon { display:grid; flex:0 0 auto; place-items:center; width:32px; height:32px; border-radius:8px; background:var(--dp-surface-container); color:var(--dp-primary); }
.fcp-summary__item div { display:flex; flex-direction:column; min-width:0; gap:3px; }
.fcp-summary__item span:not(.fcp-summary__icon) { color:var(--dp-on-surface-variant); font-size:11px; font-weight:600; }
.fcp-summary__item strong { color:var(--dp-on-surface); font-size:1rem; line-height:1.2; overflow-wrap:anywhere; }
.fcp-summary__item small { color:var(--dp-on-surface-variant); font-size:11px; font-weight:400; }
.fcp-layout { display:grid; grid-template-columns:minmax(0,2fr) minmax(280px,1fr); align-items:start; gap:14px; }
.fcp-main-column,.fcp-side-column { display:flex; flex-direction:column; min-width:0; gap:14px; }
.fcp-card { min-width:0; padding:16px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.fcp-section-title { display:flex; align-items:center; gap:9px; margin-bottom:13px; }
.fcp-section-title__icon { display:grid; flex:0 0 auto; place-items:center; width:30px; height:30px; border-radius:7px; background:var(--dp-surface-container); color:var(--dp-primary); }
.fcp-section-title h2 { margin:0; color:var(--dp-on-surface); font-size:1rem; font-weight:700; }
.fcp-section-title p { margin:2px 0 0; color:var(--dp-on-surface-variant); font-size:12px; }
.fcp-data-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 18px; margin:0; }
.fcp-data-grid > div,.fcp-data-list > div { display:flex; justify-content:space-between; gap:12px; padding:8px 0; border-bottom:1px solid var(--dp-outline-variant); }
.fcp-data-grid dt,.fcp-data-list dt { color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.fcp-data-grid dd,.fcp-data-list dd { margin:0; color:var(--dp-on-surface); font-size:var(--dp-content-font-size); font-weight:600; text-align:right; overflow-wrap:anywhere; }
.fcp-data-grid--compact { gap:0 14px; }
.fcp-subsection,.fcp-sustainability { margin-top:14px; padding-top:12px; border-top:1px solid var(--dp-outline-variant); }
.fcp-subsection h3,.fcp-sustainability h3 { display:flex; align-items:center; gap:6px; margin:0 0 9px; color:var(--dp-on-surface); font-size:var(--dp-content-font-size); font-weight:700; }
.fcp-subsection h3 .el-icon,.fcp-sustainability h3 .el-icon { color:var(--dp-primary); }
.fcp-quality-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; }
.fcp-quality-grid > div { display:flex; flex-direction:column; gap:5px; padding:10px; border-radius:7px; background:var(--dp-surface-container-low); }
.fcp-quality-grid span { color:var(--dp-on-surface-variant); font-size:11px; }
.fcp-quality-grid strong { color:var(--dp-on-surface); font-size:14px; overflow-wrap:anywhere; }
.fcp-quality-grid small { color:var(--dp-on-surface-variant); font-size:11px; font-weight:500; }
.fcp-notes { margin:12px 0 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); line-height:1.55; white-space:pre-wrap; }
.fcp-farm-heading { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 0; }
.fcp-farm-heading > div { display:flex; flex-direction:column; gap:3px; }
.fcp-farm-heading strong { color:var(--dp-on-surface); font-size:15px; }
.fcp-farm-heading span { color:var(--dp-on-surface-variant); font-family:var(--dp-font-mono); font-size:11px; }
.fcp-inline-link { display:inline-flex; align-items:center; gap:5px; color:var(--dp-primary); font-size:var(--dp-content-font-size); font-weight:600; text-decoration:none; white-space:nowrap; }
.fcp-participants { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px; margin-top:12px; }
.fcp-participant { display:flex; align-items:flex-start; gap:9px; padding:10px; border:1px solid var(--dp-outline-variant); border-radius:7px; }
.fcp-participant__icon { display:grid; flex:0 0 auto; place-items:center; width:27px; height:27px; border-radius:6px; background:var(--dp-surface-container); color:var(--dp-primary); }
.fcp-participant > div { display:flex; flex-direction:column; gap:3px; min-width:0; }
.fcp-participant span:not(.fcp-participant__icon) { color:var(--dp-on-surface-variant); font-size:11px; }
.fcp-participant strong { color:var(--dp-on-surface); font-size:var(--dp-content-font-size); overflow-wrap:anywhere; }
.fcp-participant small { color:var(--dp-on-surface-variant); font-size:11px; }
.fcp-chip-list { display:flex; flex-wrap:wrap; gap:6px; margin-top:9px; }
.fcp-chip-list span { padding:4px 8px; border:1px solid var(--dp-outline-variant); border-radius:999px; background:var(--dp-surface-container-low); color:var(--dp-on-surface-variant); font-size:11px; }
.fcp-practice-list { display:flex; flex-direction:column; gap:5px; margin:8px 0 0; padding:0; list-style:none; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.fcp-practice-list li { display:flex; align-items:center; gap:6px; }
.fcp-practice-list .el-icon { color:var(--dp-primary); }
.fcp-sustainability > small { display:block; margin-top:6px; color:var(--dp-on-surface-variant); }
.fcp-custody-list { display:flex; flex-direction:column; gap:0; margin:0; padding:0; list-style:none; }
.fcp-custody-list li { position:relative; display:grid; grid-template-columns:30px minmax(0,1fr) auto; align-items:start; gap:9px; padding:9px 0; border-bottom:1px solid var(--dp-outline-variant); }
.fcp-custody-list li:last-child { border-bottom:0; }
.fcp-custody-list__icon { display:grid; place-items:center; width:28px; height:28px; border-radius:7px; background:var(--dp-surface-container); color:var(--dp-on-surface-variant); }
.fcp-custody-list li.is-recorded .fcp-custody-list__icon { background:var(--dp-primary); color:var(--dp-on-primary); }
.fcp-custody-list li > div { display:flex; flex-direction:column; gap:2px; min-width:0; }
.fcp-custody-list li > div span { color:var(--dp-on-surface-variant); font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }
.fcp-custody-list li > div strong { color:var(--dp-on-surface); font-size:var(--dp-content-font-size); overflow-wrap:anywhere; }
.fcp-custody-list li > div small { color:var(--dp-on-surface-variant); font-size:11px; overflow-wrap:anywhere; }
.fcp-custody-list :deep(.el-tag) { margin-top:2px; }
.fcp-batch-summary { display:flex; flex-direction:column; gap:4px; margin-top:10px; padding:10px; border-radius:7px; background:var(--dp-surface-container-low); }
.fcp-batch-summary > span { color:var(--dp-on-surface-variant); font-size:11px; }
.fcp-batch-summary > strong { color:var(--dp-on-surface); font-size:var(--dp-content-font-size); }
.fcp-batch-summary a { display:inline-flex; align-items:center; gap:5px; margin-top:3px; color:var(--dp-primary); font-size:var(--dp-content-font-size); font-weight:600; text-decoration:none; }
.fcp-data-list { display:flex; flex-direction:column; margin:0; }
.fcp-linked-transformations { display:grid; gap:8px; margin-top:8px; }
.fcp-linked-transformations__item { display:grid; gap:5px; padding:9px 10px; border:1px solid var(--dp-outline-variant); border-radius:6px; }
.fcp-linked-transformations__item > div { display:flex; flex-direction:column; gap:3px; }
.fcp-linked-transformations__item span,.fcp-linked-transformations__lot { color:var(--dp-on-surface-variant); font-size:var(--dp-caption-font-size); }
.fcp-linked-transformations__lot { padding-left:10px; border-left:2px solid var(--dp-primary); }
.fcp-recorder-card > strong { color:var(--dp-on-surface); font-size:var(--dp-content-font-size); }
.fcp-recorder-card > small { display:flex; align-items:center; gap:5px; margin-top:4px; color:var(--dp-on-surface-variant); font-size:11px; }
.fcp-map-tile { position:relative; min-height:190px; overflow:hidden; border-radius:7px; background:var(--dp-surface-container-low); }
.fcp-map-canvas { width:100%; height:190px; }
.fcp-map-empty { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:7px; padding:16px; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); text-align:center; }
.fcp-map-facts { display:flex; flex-wrap:wrap; gap:10px 14px; margin-top:9px; color:var(--dp-on-surface-variant); font-size:11px; }
.fcp-map-facts span { display:inline-flex; align-items:center; gap:4px; }
.fcp-map-facts .el-icon { color:var(--dp-primary); }
.fcp-timeline { display:flex; flex-direction:column; }
.fcp-timeline__item { display:flex; gap:9px; padding:9px 0; border-bottom:1px solid var(--dp-outline-variant); }
.fcp-timeline__item:last-child { border-bottom:0; }
.fcp-timeline__dot { flex:0 0 auto; width:8px; height:8px; margin:5px 2px 0; border-radius:50%; background:var(--dp-primary); }
.fcp-timeline__content { flex:1; min-width:0; }
.fcp-timeline__head { display:flex; align-items:flex-start; justify-content:space-between; gap:8px; }
.fcp-timeline__head strong { color:var(--dp-on-surface); font-size:var(--dp-content-font-size); }
.fcp-timeline__head time { color:var(--dp-on-surface-variant); font-size:11px; text-align:right; }
.fcp-timeline__content p { margin:4px 0 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); line-height:1.45; }
.fcp-timeline__foot { display:flex; justify-content:space-between; align-items:center; margin-top:5px; color:var(--dp-on-surface-variant); font-size:11px; }
.fcp-timeline__foot button { display:grid; place-items:center; width:26px; height:26px; border:0; border-radius:6px; background:transparent; color:var(--dp-on-surface-variant); cursor:pointer; }
.fcp-timeline__foot button:hover { background:var(--dp-error-container); color:var(--dp-error); }
.fcp-empty { display:flex; align-items:center; gap:7px; margin:0; padding:10px; border:1px dashed var(--dp-outline-variant); border-radius:7px; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.fcp-empty .el-icon { color:var(--dp-primary); }
.fcp-count { margin-left:auto; color:var(--dp-on-surface-variant); font-size:11px; }
.fcp-capitalize { text-transform:capitalize; }
@media (max-width: 1050px) { .fcp-layout { grid-template-columns:minmax(0,1fr); } }
@media (max-width: 720px) { .fcp-summary { grid-template-columns:repeat(2,minmax(0,1fr)); } .fcp-quality-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media (max-width: 575px) { .fcp-header { flex-direction:column; } .fcp-header__actions { justify-content:flex-start; } .fcp-participants,.fcp-data-grid { grid-template-columns:minmax(0,1fr); } .fcp-summary { gap:7px; } .fcp-summary__item { padding:9px; } .fcp-summary__icon { width:28px;height:28px; } .fcp-card { padding:13px; } .fcp-timeline__head { flex-direction:column; } .fcp-timeline__head time { text-align:left; } }
</style>
<style>
.fcp-actions-menu.el-dropdown-menu { border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); padding:4px; }
.fcp-actions-menu .el-dropdown-menu__item { display:flex; align-items:center; gap:8px; padding:8px 12px; border-radius:6px; color:var(--dp-on-surface); font-size:var(--dp-content-font-size); }
.fcp-actions-menu .el-dropdown-menu__item:hover { background:var(--dp-surface-container-low); color:var(--dp-on-surface); }
.fcp-actions-menu .fcp-actions-menu__danger { color:var(--dp-error); }
.fcp-actions-menu .fcp-actions-menu__danger:hover { background:var(--dp-error-container); color:var(--dp-on-error-container); }
</style>
