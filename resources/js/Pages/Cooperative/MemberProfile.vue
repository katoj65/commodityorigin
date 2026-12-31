<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
  cooperative: { type: Object, required: true },
  member: { type: Object, required: true },
  canManageMembers: { type: Boolean, default: false },
  canRecordCollections: { type: Boolean, default: false },
});

const editDialogVisible = ref(false);
const collectionDialogVisible = ref(false);
const memberName = computed(() => props.member.full_name || [props.member.first_name, props.member.middle_name, props.member.last_name].filter(Boolean).join(' '));
const memberInitials = computed(() => memberName.value.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join('').toUpperCase());
const farms = computed(() => Array.isArray(props.member.farms) ? props.member.farms : []);
const collections = computed(() => farms.value.flatMap((farm) => (farm.collections || []).map((collection) => ({ ...collection, farm }))));
const location = computed(() => [props.member.village, props.member.parish, props.member.subcounty, props.member.district].filter(Boolean).join(', '));
const title = computed(() => memberName.value || 'Cooperative member');

function formatDate(value) {
  if (!value) return '—';
  const date = new Date(`${String(value).slice(0, 10)}T12:00:00`);
  return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat(undefined, { day: 'numeric', month: 'short', year: 'numeric' }).format(date);
}

function formatNumber(value) {
  return new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 }).format(Number(value || 0));
}

function label(value) {
  return value ? String(value).replaceAll('_', ' ').replace(/\b\w/g, (character) => character.toUpperCase()) : '—';
}

function detailRows(rows) {
  return rows.filter(([, value]) => value !== null && value !== undefined && String(value).trim() !== '')
    .map(([name, value]) => ({ name, value }));
}

const personalDetails = computed(() => detailRows([
  ['National ID', props.member.national_id],
  ['Gender', props.member.gender ? label(props.member.gender) : null],
  ['Platform farmer number', props.member.farmer_number],
]));
const membershipDetails = computed(() => detailRows([
  ['Member number', props.member.member_number],
  ['Member type', props.member.member_type ? label(props.member.member_type) : null],
  ['Membership status', props.member.membership_status ? label(props.member.membership_status) : null],
  ['Category', props.member.membership_category],
  ['Member since', props.member.cooperative_joined_at ? formatDate(props.member.cooperative_joined_at) : null],
]));
const contactDetails = computed(() => detailRows([
  ['Telephone', props.member.tel],
  ['Email', props.member.email],
  ['Business name', props.member.business_name],
  ['Business registration', props.member.business_registration_number],
  ['Address', [props.member.address, props.member.village, props.member.parish, props.member.subcounty, props.member.district, props.member.country].filter(Boolean).join(', ')],
]));
const recordedQuantity = computed(() => {
  const totals = new Map();
  collections.value.forEach((item) => {
    const unit = item.unit || 'unit';
    totals.set(unit, (totals.get(unit) || 0) + Number(item.quantity || 0));
  });
  return [...totals].map(([unit, amount]) => `${formatNumber(amount)} ${unit}`).join(' · ');
});

const editForm = useForm({
  first_name: props.member.first_name || '',
  middle_name: props.member.middle_name || '',
  last_name: props.member.last_name || '',
  national_id: props.member.national_id || '',
  telephone: props.member.tel || '',
  email: props.member.email || '',
  gender: props.member.gender || '',
  district: props.member.district || '',
  county: props.member.county || '',
  subcounty: props.member.subcounty || '',
  parish: props.member.parish || '',
  village: props.member.village || '',
  address: props.member.address || '',
  membership_category: props.member.membership_category || '',
  notes: props.member.membership_notes || '',
});

function openEditDialog() {
  editForm.defaults({
    first_name: props.member.first_name || '', middle_name: props.member.middle_name || '', last_name: props.member.last_name || '',
    national_id: props.member.national_id || '', telephone: props.member.tel || '', email: props.member.email || '',
    gender: props.member.gender || '', district: props.member.district || '', county: props.member.county || '',
    subcounty: props.member.subcounty || '', parish: props.member.parish || '', village: props.member.village || '',
    address: props.member.address || '', membership_category: props.member.membership_category || '', notes: props.member.membership_notes || '',
  });
  editForm.reset();
  editDialogVisible.value = true;
}

function saveMember() {
  editForm.patch(route('cooperative.members.update', [props.cooperative.id, props.member.id]), {
    preserveScroll: true,
    onSuccess: () => {
      editDialogVisible.value = false;
      ElNotification({ title: 'Member updated', message: 'Member information has been saved.', type: 'success' });
    },
  });
}

function localToday() {
  const date = new Date();
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

const selectedFarmId = ref(farms.value[0]?.id || null);
const collectionForm = useForm({
  collection_date: localToday(),
  coffee_type: farms.value.find((farm) => farm.coffee_type)?.coffee_type || '',
  variety: '',
  quantity: null,
  unit: 'kg',
  initial_grade: '',
  initial_quality_score: null,
  payment_status: 'pending',
  reference: '',
  notes: '',
});

function recordCollection() {
  if (!selectedFarmId.value) return;
  collectionForm.post(route('farm.collections.store', selectedFarmId.value), {
    preserveScroll: true,
    onSuccess: () => {
      collectionDialogVisible.value = false;
      collectionForm.reset();
      collectionForm.collection_date = localToday();
      collectionForm.unit = 'kg';
      collectionForm.payment_status = 'pending';
      ElNotification({ title: 'Collection recorded', message: 'The collection was saved against the selected farm.', type: 'success' });
    },
  });
}
</script>

<template>
  <MainLayout :title="title">
    <Head :title="`${title} · Cooperative member | Bean Origin`">
      <link rel="preconnect" href="https://fonts.googleapis.com" />
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous" />
      <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    </Head>

    <div class="member-profile-page">
      <section class="member-profile-hero dp-card">
        <div class="member-profile-hero__identity">
          <div class="member-profile-avatar" aria-hidden="true">{{ memberInitials || 'M' }}</div>
          <div class="member-profile-hero__copy">
            <p class="dp-label-md member-profile-eyebrow">Cooperative member</p>
            <h1 class="dp-display-md">{{ title }}</h1>
            <div class="member-profile-badges">
              <el-tag v-if="member.member_number" effect="plain" round><span class="material-symbols-outlined">badge</span>{{ member.member_number }}</el-tag>
              <el-tag v-if="member.member_type" effect="plain" round><span class="material-symbols-outlined">{{ member.member_type === 'farmer' ? 'agriculture' : member.member_type === 'trader' ? 'storefront' : 'person' }}</span>{{ label(member.member_type) }}</el-tag>
              <el-tag v-if="member.membership_status" effect="plain" round :type="String(member.membership_status).toLowerCase() === 'active' ? 'success' : 'info'"><span class="material-symbols-outlined">{{ String(member.membership_status).toLowerCase() === 'active' ? 'check_circle' : 'info' }}</span>{{ label(member.membership_status) }}</el-tag>
            </div>
          </div>
        </div>

        <div v-if="canManageMembers || (canRecordCollections && farms.length)" class="member-profile-actions">
          <el-button v-if="canManageMembers" @click="openEditDialog"><span class="material-symbols-outlined">edit</span>Edit member</el-button>
          <el-button v-if="canRecordCollections && farms.length" type="primary" @click="collectionDialogVisible = true"><span class="material-symbols-outlined">add</span>Record collection</el-button>
        </div>

        <div class="member-profile-hero__meta">
          <span v-if="cooperative.name"><span class="material-symbols-outlined">groups</span>{{ cooperative.name }}<small v-if="cooperative.code">{{ cooperative.code }}</small></span>
          <span v-if="location"><span class="material-symbols-outlined">location_on</span>{{ location }}</span>
          <span v-if="member.tel"><span class="material-symbols-outlined">call</span>{{ member.tel }}</span>
          <span v-if="member.cooperative_joined_at"><span class="material-symbols-outlined">calendar_month</span>Joined {{ formatDate(member.cooperative_joined_at) }}</span>
        </div>
      </section>

      <section class="member-profile-stat-grid" aria-label="Member summary">
        <article class="member-profile-stat dp-card"><div><p>Member since</p><strong>{{ member.cooperative_joined_at ? formatDate(member.cooperative_joined_at) : '—' }}</strong></div><span class="material-symbols-outlined">calendar_month</span></article>
        <article class="member-profile-stat dp-card"><div><p>Linked farms</p><strong>{{ member.farms_count ?? farms.length }}</strong></div><span class="material-symbols-outlined">landscape</span></article>
        <article class="member-profile-stat dp-card"><div><p>Farm collections</p><strong>{{ collections.length }}</strong></div><span class="material-symbols-outlined">inventory_2</span></article>
        <article class="member-profile-stat dp-card"><div><p>Recorded volume</p><strong>{{ recordedQuantity || '—' }}</strong></div><span class="material-symbols-outlined">scale</span></article>
      </section>

      <section class="member-profile-info-grid">
        <article class="member-profile-panel dp-card">
          <header class="member-profile-panel__heading"><span class="member-profile-panel__icon material-symbols-outlined">badge</span><div><h2>Personal &amp; identification</h2><p>Identity data recorded for this member.</p></div></header>
          <dl v-if="personalDetails.length" class="member-profile-detail-list"><div v-for="item in personalDetails" :key="item.name"><dt>{{ item.name }}</dt><dd>{{ item.value }}</dd></div></dl>
          <div v-else class="member-profile-empty-inline">No additional identification details recorded.</div>
        </article>

        <article class="member-profile-panel dp-card">
          <header class="member-profile-panel__heading"><span class="member-profile-panel__icon material-symbols-outlined">groups</span><div><h2>Cooperative membership</h2><p>Member reference and standing.</p></div></header>
          <dl v-if="membershipDetails.length" class="member-profile-detail-list"><div v-for="item in membershipDetails" :key="item.name"><dt>{{ item.name }}</dt><dd>{{ item.value }}</dd></div></dl>
          <div v-else class="member-profile-empty-inline">Membership information is unavailable.</div>
        </article>

        <article class="member-profile-panel dp-card">
          <header class="member-profile-panel__heading"><span class="member-profile-panel__icon material-symbols-outlined">contact_page</span><div><h2>Contact &amp; location</h2><p>Contact information provided for membership.</p></div></header>
          <dl v-if="contactDetails.length" class="member-profile-detail-list"><div v-for="item in contactDetails" :key="item.name" :class="{ 'is-wide': item.name === 'Address' || item.name === 'Business registration' }"><dt>{{ item.name }}</dt><dd>{{ item.value }}</dd></div></dl>
          <div v-else class="member-profile-empty-inline">No contact information recorded.</div>
        </article>
      </section>

      <section class="member-profile-panel dp-card">
        <header class="member-profile-section-heading">
          <div class="member-profile-section-heading__title"><span class="material-symbols-outlined">landscape</span><div><h2>Registered farms &amp; coffee parcels</h2><p>Farm records linked to the member’s platform farmer profile.</p></div></div>
          <el-tag effect="plain" round>{{ farms.length }} {{ farms.length === 1 ? 'farm' : 'farms' }}</el-tag>
        </header>
        <div v-if="farms.length" class="member-profile-farm-grid">
          <article v-for="farm in farms" :key="farm.id" class="member-profile-farm-card">
            <div class="member-profile-farm-card__top"><strong>{{ farm.farm_code || `Farm #${farm.id}` }}</strong><el-tag v-if="farm.status" size="small" effect="plain">{{ label(farm.status) }}</el-tag></div>
            <h3 v-if="farm.name">{{ farm.name }}</h3>
            <p v-if="[farm.village, farm.parish, farm.subcounty, farm.district].some(Boolean)" class="member-profile-farm-location"><span class="material-symbols-outlined">location_on</span>{{ [farm.village, farm.parish, farm.subcounty, farm.district].filter(Boolean).join(', ') }}</p>
            <div class="member-profile-farm-facts">
              <span v-if="farm.total_area != null"><small>Total area</small><strong>{{ formatNumber(farm.total_area) }}</strong></span>
              <span v-if="farm.coffee_area != null"><small>Coffee area</small><strong>{{ formatNumber(farm.coffee_area) }}</strong></span>
              <span v-if="farm.coffee_type"><small>Coffee type</small><strong>{{ farm.coffee_type }}</strong></span>
              <span><small>Collections</small><strong>{{ (farm.collections || []).length }}</strong></span>
            </div>
          </article>
        </div>
        <div v-else class="member-profile-empty-state"><span class="material-symbols-outlined">landscape</span><div><strong>No farm records linked</strong><p>Farm records will appear when a platform farmer and their farms are linked to this membership.</p></div></div>
      </section>

      <section class="member-profile-panel dp-card member-profile-collections">
        <header class="member-profile-section-heading">
          <div class="member-profile-section-heading__title"><span class="material-symbols-outlined">inventory_2</span><div><h2>Collections &amp; delivery activity</h2><p>Farm collection records attached to the member’s linked farms.</p></div></div>
          <el-tag effect="plain" round>{{ collections.length }} {{ collections.length === 1 ? 'record' : 'records' }}</el-tag>
        </header>
        <div v-if="collections.length" class="member-profile-table-wrap">
          <table class="member-profile-table">
            <thead><tr><th>Collection</th><th>Source farm</th><th>Coffee</th><th>Quantity</th><th>Grade / score</th><th>Payment</th></tr></thead>
            <tbody><tr v-for="item in collections" :key="item.id">
              <td data-label="Collection"><strong>{{ item.collection_code || item.reference || `Collection #${item.id}` }}</strong><small>{{ formatDate(item.collection_date) }}</small></td>
              <td data-label="Source farm">{{ item.farm.farm_code || item.farm.name || `Farm #${item.farm.id}` }}</td>
              <td data-label="Coffee">{{ [item.coffee_type, item.variety].filter(Boolean).join(' · ') || '—' }}</td>
              <td data-label="Quantity" class="member-profile-table__numeric">{{ formatNumber(item.quantity) }} {{ item.unit || '' }}</td>
              <td data-label="Grade / score">{{ [item.initial_grade, item.initial_quality_score != null ? `${item.initial_quality_score} score` : null].filter(Boolean).join(' · ') || '—' }}</td>
              <td data-label="Payment"><el-tag v-if="item.payment_status" size="small" effect="plain">{{ label(item.payment_status) }}</el-tag><span v-else>—</span></td>
            </tr></tbody>
          </table>
        </div>
        <div v-else class="member-profile-empty-state"><span class="material-symbols-outlined">inventory_2</span><div><strong>No collection records yet</strong><p>Collections will appear here after they are recorded against a farm linked to this member.</p></div></div>
      </section>

      <el-dialog v-model="editDialogVisible" width="min(760px, calc(100vw - 24px))" align-center :close-on-click-modal="false" class="member-profile-dialog">
        <template #header><div class="member-profile-dialog__header"><span class="member-profile-panel__icon material-symbols-outlined">edit</span><div><h2>Edit cooperative member</h2><p>Update the membership details saved in Bean Origin.</p></div></div></template>
        <form class="member-profile-form" @submit.prevent="saveMember">
          <div class="member-profile-form__grid">
            <label><span>First name</span><el-input v-model="editForm.first_name" /><small v-if="editForm.errors.first_name">{{ editForm.errors.first_name }}</small></label>
            <label><span>Other name</span><el-input v-model="editForm.middle_name" /><small v-if="editForm.errors.middle_name">{{ editForm.errors.middle_name }}</small></label>
            <label><span>Last name</span><el-input v-model="editForm.last_name" /><small v-if="editForm.errors.last_name">{{ editForm.errors.last_name }}</small></label>
            <label><span>National ID</span><el-input v-model="editForm.national_id" /><small v-if="editForm.errors.national_id">{{ editForm.errors.national_id }}</small></label>
            <label><span>Telephone</span><el-input v-model="editForm.telephone" /><small v-if="editForm.errors.telephone">{{ editForm.errors.telephone }}</small></label>
            <label><span>Email</span><el-input v-model="editForm.email" /><small v-if="editForm.errors.email">{{ editForm.errors.email }}</small></label>
            <label><span>Gender</span><el-select v-model="editForm.gender" clearable><el-option label="Female" value="female" /><el-option label="Male" value="male" /><el-option label="Other" value="other" /></el-select><small v-if="editForm.errors.gender">{{ editForm.errors.gender }}</small></label>
            <label><span>Membership category</span><el-input v-model="editForm.membership_category" /><small v-if="editForm.errors.membership_category">{{ editForm.errors.membership_category }}</small></label>
            <label><span>District</span><el-input v-model="editForm.district" /><small v-if="editForm.errors.district">{{ editForm.errors.district }}</small></label>
            <label><span>Sub-county</span><el-input v-model="editForm.subcounty" /><small v-if="editForm.errors.subcounty">{{ editForm.errors.subcounty }}</small></label>
            <label class="member-profile-form__wide"><span>Address</span><el-input v-model="editForm.address" /><small v-if="editForm.errors.address">{{ editForm.errors.address }}</small></label>
            <label class="member-profile-form__wide"><span>Notes</span><el-input v-model="editForm.notes" type="textarea" :rows="3" /><small v-if="editForm.errors.notes">{{ editForm.errors.notes }}</small></label>
          </div>
          <div class="member-profile-dialog__actions"><el-button @click="editDialogVisible = false">Close</el-button><el-button type="primary" native-type="submit" :loading="editForm.processing"><span class="material-symbols-outlined">save</span>Save changes</el-button></div>
        </form>
      </el-dialog>

      <el-dialog v-model="collectionDialogVisible" width="min(720px, calc(100vw - 24px))" align-center :close-on-click-modal="false" class="member-profile-dialog">
        <template #header><div class="member-profile-dialog__header"><span class="member-profile-panel__icon material-symbols-outlined">inventory_2</span><div><h2>Record farm collection</h2><p>Add a collection record to one of this member’s linked farms.</p></div></div></template>
        <form class="member-profile-form" @submit.prevent="recordCollection">
          <div class="member-profile-form__grid">
            <label class="member-profile-form__wide"><span>Source farm</span><el-select v-model="selectedFarmId"><el-option v-for="farm in farms" :key="farm.id" :label="`${farm.farm_code || farm.name || `Farm #${farm.id}`} · ${[farm.subcounty, farm.district].filter(Boolean).join(', ')}`" :value="farm.id" /></el-select></label>
            <label><span>Collection date</span><el-date-picker v-model="collectionForm.collection_date" type="date" value-format="YYYY-MM-DD" format="DD MMM YYYY" /><small v-if="collectionForm.errors.collection_date">{{ collectionForm.errors.collection_date }}</small></label>
            <label><span>Coffee type</span><el-input v-model="collectionForm.coffee_type" /><small v-if="collectionForm.errors.coffee_type">{{ collectionForm.errors.coffee_type }}</small></label>
            <label><span>Variety</span><el-input v-model="collectionForm.variety" /><small v-if="collectionForm.errors.variety">{{ collectionForm.errors.variety }}</small></label>
            <label><span>Quantity</span><el-input-number v-model="collectionForm.quantity" :min="0.01" :precision="2" controls-position="right" /><small v-if="collectionForm.errors.quantity">{{ collectionForm.errors.quantity }}</small></label>
            <label><span>Unit</span><el-select v-model="collectionForm.unit"><el-option label="Kilograms (kg)" value="kg" /><el-option label="Pounds (lbs)" value="lbs" /><el-option label="Bags" value="bags" /></el-select><small v-if="collectionForm.errors.unit">{{ collectionForm.errors.unit }}</small></label>
            <label><span>Grade</span><el-input v-model="collectionForm.initial_grade" /><small v-if="collectionForm.errors.initial_grade">{{ collectionForm.errors.initial_grade }}</small></label>
            <label><span>Quality score</span><el-input-number v-model="collectionForm.initial_quality_score" :min="0" :max="100" :precision="2" controls-position="right" /><small v-if="collectionForm.errors.initial_quality_score">{{ collectionForm.errors.initial_quality_score }}</small></label>
            <label class="member-profile-form__wide"><span>Notes</span><el-input v-model="collectionForm.notes" type="textarea" :rows="3" /><small v-if="collectionForm.errors.notes">{{ collectionForm.errors.notes }}</small></label>
          </div>
          <div class="member-profile-dialog__actions"><el-button @click="collectionDialogVisible = false">Close</el-button><el-button type="primary" native-type="submit" :loading="collectionForm.processing"><span class="material-symbols-outlined">save</span>Save collection</el-button></div>
        </form>
      </el-dialog>
    </div>
  </MainLayout>
</template>

<style scoped>
.member-profile-page {
  --member-ink: var(--dp-on-surface, #121516);
  --member-muted: var(--dp-on-surface-variant, #4b5457);
  --member-line: var(--dp-outline-variant, #e5e7eb);
  --member-soft: var(--dp-surface-container-low, #f5f6f7);
  --member-paper: var(--dp-surface-container-lowest, #fff);
  display: grid;
  width: 100%;
  max-width: 1440px;
  margin: 0 auto;
  gap: 18px;
  color: var(--member-ink);
  font-family: var(--dp-font-sans, Inter, sans-serif);
  font-size: var(--dp-content-font-size, 0.8125rem);
  line-height: 1.5;
}
.member-profile-page :deep(.material-symbols-outlined) {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  font-family: 'Material Symbols Outlined';
  font-weight: normal;
  font-style: normal;
  line-height: 1;
  letter-spacing: normal;
  text-transform: none;
  white-space: nowrap;
  word-wrap: normal;
  direction: ltr;
  -webkit-font-feature-settings: 'liga';
  -webkit-font-smoothing: antialiased;
  font-feature-settings: 'liga';
  font-variation-settings: 'FILL' 0, 'wght' 450, 'GRAD' 0, 'opsz' 20;
}
.dp-card { min-width: 0; border: 1px solid var(--member-line); border-radius: var(--dp-card-radius, 6px); background: var(--member-paper); box-shadow: var(--dp-card-shadow, none); }
.member-profile-hero { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 15px 20px; padding: 20px 22px 15px; }
.member-profile-hero__identity { display: flex; min-width: 0; align-items: center; gap: 15px; }
.member-profile-avatar { display: grid; width: 58px; height: 58px; flex: 0 0 auto; place-items: center; border: 1px solid var(--member-line); border-radius: 50%; background: var(--member-soft); color: var(--member-ink); font-size: 17px; font-weight: 800; letter-spacing: .02em; }
.member-profile-hero__copy { min-width: 0; }
.member-profile-eyebrow { margin: 0 0 3px; color: var(--member-muted); }
.member-profile-hero h1 { margin: 0 0 8px; color: var(--member-ink); }
.member-profile-badges { display: flex; flex-wrap: wrap; gap: 6px; }
.member-profile-badges :deep(.el-tag) { height: 26px; gap: 4px; border-color: var(--member-line); color: var(--member-ink); background: var(--member-soft); font-weight: 650; }
.member-profile-badges :deep(.el-tag .material-symbols-outlined) { font-size: 14px; }
.member-profile-badges :deep(.el-tag--success) { border-color: #cfe2d3; color: #29583a; background: #f0f7f1; }
.member-profile-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; }
.member-profile-actions :deep(.el-button), .member-profile-dialog :deep(.el-button) { min-height: 36px; border-radius: 5px; font-family: var(--dp-font-sans, Inter, sans-serif); font-size: var(--dp-content-font-size, 0.8125rem); font-weight: 650; }
.member-profile-actions :deep(.el-button--primary), .member-profile-dialog :deep(.el-button--primary) { border-color: var(--dp-primary, #000); color: var(--dp-on-primary, #fff); background: var(--dp-primary, #000); }
.member-profile-actions :deep(.el-button--primary:hover), .member-profile-dialog :deep(.el-button--primary:hover) { border-color: var(--dp-primary-container, #262626); color: var(--dp-on-primary, #fff); background: var(--dp-primary-container, #262626); }
.member-profile-actions :deep(.material-symbols-outlined), .member-profile-dialog :deep(.material-symbols-outlined) { margin-right: 4px; font-size: 17px; vertical-align: middle; }
.member-profile-hero__meta { display: flex; grid-column: 1 / -1; flex-wrap: wrap; gap: 8px 20px; padding-top: 12px; border-top: 1px solid var(--member-line); color: var(--member-muted); font-size: var(--dp-content-font-size, 0.8125rem); }
.member-profile-hero__meta > span { display: inline-flex; min-width: 0; align-items: center; gap: 5px; }
.member-profile-hero__meta .material-symbols-outlined { color: var(--member-ink); font-size: 16px; }
.member-profile-hero__meta small { color: var(--member-muted); font-size: 11px; }
.member-profile-stat-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.member-profile-stat { display: flex; min-width: 0; min-height: 88px; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; }
.member-profile-stat p { margin: 0 0 5px; color: var(--member-muted); font-size: 11px; font-weight: 650; }
.member-profile-stat strong { display: block; overflow-wrap: anywhere; color: var(--member-ink); font-size: 16px; font-weight: 750; font-variant-numeric: tabular-nums; }
.member-profile-stat > .material-symbols-outlined { display: grid; width: 38px; height: 38px; flex: 0 0 auto; place-items: center; border: 1px solid var(--member-line); border-radius: 6px; background: var(--member-soft); color: var(--member-ink); font-size: 19px; }
.member-profile-info-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; align-items: stretch; }
.member-profile-panel { min-width: 0; padding: 16px 17px; }
.member-profile-info-grid .member-profile-panel { min-height: 215px; }
.member-profile-panel__heading, .member-profile-section-heading, .member-profile-section-heading__title { display: flex; min-width: 0; align-items: center; }
.member-profile-panel__heading { gap: 10px; padding-bottom: 11px; border-bottom: 1px solid var(--member-line); }
.member-profile-panel__heading > div, .member-profile-section-heading__title > div { min-width: 0; }
.member-profile-panel__heading h2, .member-profile-section-heading h2 { margin: 0; color: var(--member-ink); font-size: 15px; font-weight: 720; line-height: 1.35; }
.member-profile-panel__heading p, .member-profile-section-heading p { margin: 2px 0 0; color: var(--member-muted); font-size: var(--dp-caption, 11px); line-height: 1.45; }
.member-profile-panel__icon, .member-profile-section-heading__title > .material-symbols-outlined { display: grid; width: 34px; height: 34px; flex: 0 0 auto; place-items: center; border: 1px solid var(--member-line); border-radius: 6px; background: var(--member-soft); color: var(--member-ink); font-size: 18px; }
.member-profile-detail-list { display: grid; margin: 6px 0 0; }
.member-profile-detail-list > div { display: flex; min-width: 0; align-items: baseline; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid #eff0f0; }
.member-profile-detail-list > div:last-child { border-bottom: 0; }
.member-profile-detail-list dt { flex: 0 0 auto; color: var(--member-muted); font-size: 11px; font-weight: 550; }
.member-profile-detail-list dd { margin: 0; color: var(--member-ink); font-size: var(--dp-content-font-size, 0.8125rem); font-weight: 650; text-align: right; overflow-wrap: anywhere; }
.member-profile-detail-list .is-wide { display: grid; gap: 4px; }
.member-profile-detail-list .is-wide dd { text-align: left; }
.member-profile-empty-inline { margin-top: 12px; padding: 10px 11px; border: 1px dashed var(--member-line); border-radius: 5px; color: var(--member-muted); font-size: 12px; }
.member-profile-section-heading { justify-content: space-between; gap: 12px; padding-bottom: 12px; border-bottom: 1px solid var(--member-line); }
.member-profile-section-heading__title { gap: 10px; }
.member-profile-section-heading > :deep(.el-tag) { flex: 0 0 auto; border-color: var(--member-line); color: var(--member-muted); background: var(--member-soft); font-weight: 650; }
.member-profile-farm-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; padding-top: 13px; }
.member-profile-farm-card { min-width: 0; padding: 13px; border: 1px solid var(--member-line); border-radius: 5px; background: var(--member-soft); }
.member-profile-farm-card__top { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; }
.member-profile-farm-card__top strong { color: var(--member-ink); font-size: 12px; font-weight: 750; overflow-wrap: anywhere; }
.member-profile-farm-card__top :deep(.el-tag) { max-width: 45%; border-color: var(--member-line); color: var(--member-muted); background: var(--member-paper); font-size: 10px; }
.member-profile-farm-card h3 { margin: 9px 0 0; color: var(--member-ink); font-size: 14px; font-weight: 700; line-height: 1.4; }
.member-profile-farm-location { display: flex; align-items: flex-start; gap: 4px; margin: 5px 0 0; color: var(--member-muted); font-size: 11px; line-height: 1.45; }
.member-profile-farm-location .material-symbols-outlined { flex: 0 0 auto; font-size: 15px; }
.member-profile-farm-facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px 12px; margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--member-line); }
.member-profile-farm-facts span { display: grid; min-width: 0; gap: 3px; }
.member-profile-farm-facts small { color: var(--member-muted); font-size: 10px; font-weight: 600; }
.member-profile-farm-facts strong { color: var(--member-ink); font-size: 12px; font-weight: 650; overflow-wrap: anywhere; }
.member-profile-empty-state { display: flex; align-items: center; gap: 11px; margin-top: 13px; padding: 13px 14px; border: 1px dashed var(--member-line); border-radius: 5px; background: var(--member-soft); }
.member-profile-empty-state > .material-symbols-outlined { display: grid; width: 34px; height: 34px; flex: 0 0 auto; place-items: center; border: 1px solid var(--member-line); border-radius: 5px; background: var(--member-paper); color: var(--member-muted); font-size: 18px; }
.member-profile-empty-state strong { display: block; color: var(--member-ink); font-size: 12px; font-weight: 700; }
.member-profile-empty-state p { margin: 3px 0 0; color: var(--member-muted); font-size: 11px; line-height: 1.45; }
.member-profile-table-wrap { width: calc(100% + 34px); margin: 0 -17px -16px; overflow: hidden; }
.member-profile-table { width: 100%; border-collapse: collapse; table-layout: fixed; text-align: left; }
.member-profile-table th { padding: 11px 12px; border-bottom: 1px solid var(--member-line); background: var(--member-soft); color: var(--member-muted); font-size: 10px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
.member-profile-table td { padding: 12px; border-bottom: 1px solid #eff0f0; color: var(--member-ink); font-size: var(--dp-content-font-size, 0.8125rem); line-height: 1.45; overflow-wrap: anywhere; vertical-align: middle; }
.member-profile-table tr:last-child td { border-bottom: 0; }
.member-profile-table td:first-child, .member-profile-table th:first-child { padding-left: 17px; }
.member-profile-table td:last-child, .member-profile-table th:last-child { padding-right: 17px; }
.member-profile-table td strong, .member-profile-table td small { display: block; }
.member-profile-table td strong { font-weight: 700; }
.member-profile-table td small { margin-top: 3px; color: var(--member-muted); font-size: 10px; }
.member-profile-table__numeric { font-variant-numeric: tabular-nums; font-weight: 700; white-space: nowrap; }
.member-profile-table td :deep(.el-tag) { border-color: var(--member-line); color: var(--member-muted); background: var(--member-soft); }
.member-profile-dialog { overflow: hidden; border: 1px solid var(--member-line); border-radius: 8px; color: var(--member-ink); }
.member-profile-dialog :deep(.el-dialog__header) { margin: 0; padding: 0; border-bottom: 1px solid var(--member-line); }
.member-profile-dialog :deep(.el-dialog__body) { max-height: min(68vh, 650px); overflow-y: auto; padding: 16px 18px; }
.member-profile-dialog__header { display: flex; align-items: center; gap: 10px; padding: 14px 18px; }
.member-profile-dialog__header h2 { margin: 0; color: var(--member-ink); font-size: 15px; font-weight: 720; }
.member-profile-dialog__header p { margin: 3px 0 0; color: var(--member-muted); font-size: 11px; }
.member-profile-form__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 14px; }
.member-profile-form__grid label { display: grid; min-width: 0; gap: 5px; color: var(--member-ink); font-size: 11px; font-weight: 650; }
.member-profile-form__grid label > .el-input, .member-profile-form__grid label > .el-select, .member-profile-form__grid label > .el-input-number, .member-profile-form__grid label > .el-date-editor { width: 100%; }
.member-profile-form__grid label small { color: var(--dp-error, #b42318); font-size: 10px; line-height: 1.35; }
.member-profile-form__wide { grid-column: 1 / -1; }
.member-profile-dialog__actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; padding-top: 13px; border-top: 1px solid var(--member-line); }
.member-profile-dialog :deep(.el-input__wrapper), .member-profile-dialog :deep(.el-select__wrapper), .member-profile-dialog :deep(.el-textarea__inner), .member-profile-dialog :deep(.el-input-number) { min-height: 38px; box-shadow: 0 0 0 1px var(--member-line) inset; }
.member-profile-dialog :deep(.el-input__wrapper.is-focus), .member-profile-dialog :deep(.el-select__wrapper.is-focused), .member-profile-dialog :deep(.el-textarea__inner:focus), .member-profile-dialog :deep(.el-input-number:focus-within) { box-shadow: 0 0 0 1px var(--dp-primary, #000) inset; }
@media (max-width: 1100px) { .member-profile-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .member-profile-info-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .member-profile-farm-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 760px) { .member-profile-info-grid { grid-template-columns: minmax(0, 1fr); } .member-profile-hero { grid-template-columns: minmax(0, 1fr); } .member-profile-actions { justify-content: flex-start; } }
@media (max-width: 560px) {
  .member-profile-page { gap: 12px; }
  .member-profile-hero, .member-profile-panel { padding: 13px; }
  .member-profile-hero__identity { align-items: flex-start; gap: 11px; }
  .member-profile-avatar { width: 46px; height: 46px; font-size: 14px; }
  .member-profile-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
  .member-profile-stat { min-height: 70px; gap: 8px; padding: 10px; }
  .member-profile-stat p { font-size: 10px; }
  .member-profile-stat strong { font-size: 12px; }
  .member-profile-stat > .material-symbols-outlined { width: 32px; height: 32px; font-size: 17px; }
  .member-profile-farm-grid { grid-template-columns: minmax(0, 1fr); }
  .member-profile-table-wrap { width: calc(100% + 26px); margin: 0 -13px -13px; }
  .member-profile-table thead { display: none; }
  .member-profile-table, .member-profile-table tbody, .member-profile-table tr { display: block; width: 100%; }
  .member-profile-table tbody tr { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 12px; padding: 7px 13px; border-bottom: 1px solid var(--member-line); }
  .member-profile-table td { display: grid; gap: 3px; padding: 8px 0; border-bottom: 0; }
  .member-profile-table td::before { content: attr(data-label); color: var(--member-muted); font-size: 10px; font-weight: 650; }
  .member-profile-table td:first-child { grid-column: 1 / -1; padding-left: 0; }
  .member-profile-table td:last-child { padding-right: 0; }
  .member-profile-form__grid { grid-template-columns: minmax(0, 1fr); gap: 10px; }
  .member-profile-form__wide { grid-column: auto; }
  .member-profile-dialog :deep(.el-dialog__body) { padding: 13px; }
  .member-profile-dialog__header { padding: 12px 13px; }
  .member-profile-dialog__actions > * { flex: 1; }
}
</style>
