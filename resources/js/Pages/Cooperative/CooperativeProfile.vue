<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import { Close, UserFilled } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
  cooperative: { type: Object, required: true },
  members: { type: Array, default: () => [] },
  profileStats: { type: Object, default: () => ({ members_count: 0, farms_count: 0, collections_count: 0, collection_volumes: [], member_types: { farmer: 0, trader: 0, other: 0 } }) },
  certificationSummary: { type: Object, default: () => ({ total: 0, active: 0, pending: 0, attention: 0, recent: [] }) },
  inventorySummary: { type: Object, default: () => ({ lots_count: 0, total_weight_kg: 0, recent_lots: [] }) },
  canManageMembers: { type: Boolean, default: false },
});

const cooperativeName = computed(() => props.cooperative?.name || 'Cooperative Profile');
const cooperativeReference = computed(() => props.cooperative?.code || 'Reference pending');
const cooperativeRegistration = computed(() => props.cooperative?.registration_number || null);
const cooperativeLocation = computed(() => [props.cooperative?.sub_county, props.cooperative?.district, props.cooperative?.address].filter(Boolean).join(', ') || 'Location pending');
const cooperativeStatus = computed(() => String(props.cooperative?.status || 'active').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()));
const cooperativeStatusIsPending = computed(() => ['pending', 'pending review'].includes(cooperativeStatus.value.toLowerCase()));
const cooperativeStatusIsActive = computed(() => ['active', 'verified'].includes(cooperativeStatus.value.toLowerCase()));
const establishedYear = computed(() => props.cooperative?.created_at ? new Date(props.cooperative.created_at).getFullYear() : null);
const cooperativeCreatedDate = computed(() => props.cooperative?.created_at ? new Date(props.cooperative.created_at).toLocaleDateString() : 'Not recorded');

const isAddModalOpen = ref(false);
const isEditCooperativeOpen = ref(false);
const isMemberProfileOpen = ref(false);
const selectedMember = ref(null);

function mapCooperativeMember(member) {
  const name = member.full_name || [member.first_name, member.middle_name, member.last_name].filter(Boolean).join(' ');
  const membershipStatus = member.membership_status || member.status || 'active';

  return {
    ...member,
    id: member.member_number || `COOPM-${member.id}`,
    name,
    phone: member.tel || '—',
    region: member.subcounty || member.district || '—',
    farms: Number(member.farms_count || 0),
    variety: '—',
    delivery: '—',
    status: membershipStatus === 'pending' ? 'Pending KYC' : membershipStatus === 'inactive' ? 'Inactive' : 'Active',
    memberTypeLabel: member.member_type ? member.member_type.charAt(0).toUpperCase() + member.member_type.slice(1) : 'Member',
    identifier: member.national_id || member.business_registration_number || '—',
  };
}

const membersData = computed(() => props.members.map(mapCooperativeMember));
const newMember = useForm({
  member_type: '',
  business_name: '',
  business_registration_number: '',
  address: '',
  first_name: '',
  middle_name: '',
  last_name: '',
  national_id: '',
  tel: '',
  email: '',
  gender: '',
  district: props.cooperative?.district || '',
  subcounty: props.cooperative?.sub_county || '',
  parish: '',
  village: '',
  cooperative_joined_at: '',
  membership_category: '',
  membership_status: 'active',
  membership_notes: '',
});
const editCooperative = useForm({
  name: '',
  registration_number: '',
  contact_person: '',
  telephone: '',
  email: '',
  district: '',
  sub_county: '',
  address: '',
  logo: '',
  status: 'active',
  notes: '',
});

const cooperativeActivities = computed(() => [...new Set(membersData.value.flatMap((member) => member.variety === '—' ? [] : member.variety.split('/').map((variety) => variety.trim())).filter(Boolean))]);

const totalMembers = computed(() => Number(props.profileStats?.members_count ?? props.cooperative?.members_count ?? props.members.length));
const memberTypeCounts = computed(() => membersData.value.reduce((counts, member) => {
  counts[member.member_type || 'farmer'] = (counts[member.member_type || 'farmer'] || 0) + 1;
  return counts;
}, { farmer: 0, trader: 0, other: 0 }));

function formatStatQuantity(quantity) {
  return Number(quantity || 0).toLocaleString(undefined, { maximumFractionDigits: 2 });
}

watch(() => newMember.member_type, (memberType) => {
  if (memberType !== 'trader') {
    newMember.business_name = '';
    newMember.business_registration_number = '';
  }
});

function openModal() {
  newMember.reset();
  newMember.clearErrors();
  newMember.member_type = '';
  newMember.district = props.cooperative?.district || '';
  newMember.cooperative_joined_at = new Date().toLocaleDateString('en-CA');
  isAddModalOpen.value = true;
}

function closeModal() {
  isAddModalOpen.value = false;
}

function openEditCooperative() {
  Object.keys(editCooperative.data()).forEach((field) => {
    editCooperative[field] = props.cooperative?.[field] ?? '';
  });
  editCooperative.clearErrors();
  isEditCooperativeOpen.value = true;
}

function updateCooperative() {
  editCooperative.patch(route('cooperative.update', props.cooperative.id), {
    preserveScroll: true,
    onSuccess: () => {
      isEditCooperativeOpen.value = false;
      ElNotification({
        title: 'Cooperative Updated',
        message: 'Cooperative profile information was saved successfully.',
        type: 'success',
        duration: 3200,
        offset: 84,
      });
    },
  });
}

function handleAddMember() {
  newMember.post(route('cooperative.members.store', props.cooperative.id), {
    preserveScroll: true,
    onSuccess: () => {
      closeModal();
      ElNotification({
        title: 'Member Added',
        message: 'The member was added to this cooperative successfully.',
        type: 'success',
        duration: 3200,
        offset: 84,
      });
    },
  });
}

function openMemberProfile(member) {
  selectedMember.value = member;
  isMemberProfileOpen.value = true;
}
</script>

<template>
  <MainLayout :title="cooperativeName">
    <Head :title="`${cooperativeName} | Bean Origin`">
      <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    </Head>

    <div class="cooperative-profile-page w-full space-y-3">

      <!-- Cooperative Identity Header -->
      <section class="cooperative-profile-header">
        <div class="cooperative-hero-top">
          <div class="cooperative-hero-identity">
            <div class="cooperative-hero-mark" aria-hidden="true"><span class="material-symbols-outlined">agriculture</span></div>
            <div class="cooperative-hero-title-wrap">
              <div class="cooperative-hero-eyebrow">Cooperative profile</div>
              <div class="cooperative-hero-title-line">
                <h1>{{ cooperativeName }}</h1>
                <span class="cooperative-hero-status" :class="cooperativeStatusIsPending ? 'is-pending' : 'is-active'">{{ cooperativeStatus }}</span>
              </div>
              <div class="cooperative-hero-reference">
                <span>{{ cooperativeReference }}</span>
                <span v-if="cooperativeRegistration">Registration {{ cooperativeRegistration }}</span>
              </div>
            </div>
          </div>

          <div class="cooperative-hero-actions">
            <button
              v-if="props.canManageMembers"
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded text-xs font-semibold border border-outline-variant/70 bg-surface-container-lowest text-on-surface hover:bg-surface-container-low transition-colors"
              @click="openEditCooperative"
            >
              <span class="material-symbols-outlined text-[16px]">edit</span>
              <span>Edit Cooperative</span>
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded text-xs font-semibold border border-outline-variant/70 bg-surface-container-lowest text-on-surface hover:bg-surface-container-low transition-colors"
            >
              <span class="material-symbols-outlined text-[16px]">download</span>
              <span>Export Dossier</span>
            </button>
            <button
              v-if="props.canManageMembers"
              type="button"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded text-xs font-bold bg-primary text-on-primary hover:bg-primary-container transition-colors"
              @click="openModal"
            >
              <span class="material-symbols-outlined text-[16px]">person_add</span>
              <span>Add Member</span>
            </button>
          </div>
        </div>

        <div class="cooperative-hero-details">
          <div class="cooperative-hero-detail">
            <span class="material-symbols-outlined">location_on</span>
            <div><small>Location</small><strong>{{ cooperativeLocation }}</strong></div>
          </div>
          <div v-if="establishedYear" class="cooperative-hero-detail">
            <span class="material-symbols-outlined">calendar_today</span>
            <div><small>Registered</small><strong>{{ establishedYear }}</strong></div>
          </div>
          <div v-if="props.cooperative.contact_person" class="cooperative-hero-detail">
            <span class="material-symbols-outlined">person</span>
            <div><small>Contact person</small><strong>{{ props.cooperative.contact_person }}</strong></div>
          </div>
          <a v-if="props.cooperative.telephone" class="cooperative-hero-detail" :href="`tel:${props.cooperative.telephone}`">
            <span class="material-symbols-outlined">call</span><div><small>Telephone</small><strong>{{ props.cooperative.telephone }}</strong></div>
          </a>
          <a v-if="props.cooperative.email" class="cooperative-hero-detail" :href="`mailto:${props.cooperative.email}`">
            <span class="material-symbols-outlined">mail</span><div><small>Email</small><strong>{{ props.cooperative.email }}</strong></div>
          </a>
          <div v-if="cooperativeActivities.length" class="cooperative-hero-detail cooperative-hero-varieties">
            <span class="material-symbols-outlined">coffee</span>
            <div><small>Coffee varieties</small><strong>{{ cooperativeActivities.join(' · ') }}</strong></div>
          </div>
        </div>
      </section>

      <!-- Database-backed cooperative statistics -->
      <section class="cooperative-summary-grid grid grid-cols-2 lg:grid-cols-4 gap-3">
          <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-semibold text-on-surface-variant">Total Members</span>
              <span class="material-symbols-outlined text-[18px] text-primary">groups</span>
            </div>
            <p class="text-2xl font-extrabold text-on-surface tabular-nums">{{ totalMembers }}</p>
            <p class="text-xs text-on-surface-variant mt-1">{{ memberTypeCounts.farmer }} farmers · {{ memberTypeCounts.trader }} traders · {{ memberTypeCounts.other }} other</p>
          </div>

          <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-semibold text-on-surface-variant">Registered Farms</span>
              <span class="material-symbols-outlined text-[18px] text-primary">map</span>
            </div>
            <p class="text-2xl font-extrabold text-on-surface tabular-nums">{{ Number(profileStats.farms_count || 0).toLocaleString() }}</p>
            <p class="text-xs text-on-surface-variant mt-1">Linked to cooperative members</p>
          </div>

          <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-semibold text-on-surface-variant">Farm Collections</span>
              <span class="material-symbols-outlined text-[18px] text-secondary">scale</span>
            </div>
            <p class="text-2xl font-extrabold text-on-surface tabular-nums">{{ Number(profileStats.collections_count || 0).toLocaleString() }}</p>
            <p class="text-xs text-on-surface-variant mt-1">Recorded against linked farms</p>
          </div>

          <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-semibold text-on-surface-variant">Recorded Volume</span>
              <span class="material-symbols-outlined text-[18px] text-secondary">inventory_2</span>
            </div>
            <div v-if="profileStats.collection_volumes?.length" class="cooperative-stat-volumes">
              <span v-for="volume in profileStats.collection_volumes" :key="volume.unit" class="cooperative-stat-volume">
                {{ formatStatQuantity(volume.total_quantity) }} <small>{{ volume.unit }}</small>
              </span>
            </div>
            <p v-else class="cooperative-stat-empty">No collections recorded</p>
            <p class="text-xs text-on-surface-variant mt-1">Grouped by recorded unit</p>
          </div>
        </section>

      <!-- Cooperative Components Strip (3 Visible Panels) -->
      <section class="cooperative-profile-panels grid grid-cols-1 lg:grid-cols-3 gap-3">
          <!-- 1. Governance & Leadership -->
          <div class="governance-panel bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4 flex flex-col">
            <div class="flex items-center justify-between pb-2 border-b border-outline-variant/40">
              <div class="flex items-start gap-2">
                <span class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-primary">account_balance</span>
                <div>
                  <h2 class="text-sm font-bold text-on-surface">Governance &amp; Leadership</h2>
                  <p class="text-xs text-on-surface-variant">Contact and registration details</p>
                </div>
              </div>
              <span class="governance-status-badge" :class="cooperativeStatusIsPending ? 'is-pending' : cooperativeStatusIsActive ? 'is-active' : 'is-neutral'">{{ cooperativeStatus }}</span>
            </div>

            <div class="governance-contact-card">
              <div class="governance-contact-avatar"><span class="material-symbols-outlined" aria-hidden="true">person</span></div>
              <div class="min-w-0 flex-1">
                <span class="governance-overline">Primary contact person</span>
                <strong>{{ props.cooperative.contact_person || 'Contact not recorded' }}</strong>
                <div class="governance-contact-links">
                  <a v-if="props.cooperative.telephone" :href="`tel:${props.cooperative.telephone}`"><span class="material-symbols-outlined" aria-hidden="true">call</span>{{ props.cooperative.telephone }}</a>
                  <a v-if="props.cooperative.email" :href="`mailto:${props.cooperative.email}`"><span class="material-symbols-outlined" aria-hidden="true">mail</span>{{ props.cooperative.email }}</a>
                  <span v-if="!props.cooperative.telephone && !props.cooperative.email" class="text-on-surface-variant">No contact details recorded</span>
                </div>
              </div>
            </div>

            <p class="governance-leadership-note"><span class="material-symbols-outlined" aria-hidden="true">info</span>Board roles are not recorded in this cooperative profile.</p>
            <div class="governance-summary-grid">
              <div class="governance-summary-item">
                <span class="material-symbols-outlined" aria-hidden="true">badge</span>
                <div><small>Registration</small><strong>{{ cooperativeRegistration || cooperativeReference }}</strong></div>
              </div>
              <div class="governance-summary-item">
                <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                <div><small>Location</small><strong>{{ cooperativeLocation }}</strong></div>
              </div>
              <div class="governance-summary-item">
                <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                <div><small>Registered members</small><strong>{{ totalMembers.toLocaleString() }}</strong></div>
              </div>
              <div class="governance-summary-item">
                <span class="material-symbols-outlined" aria-hidden="true">calendar_month</span>
                <div><small>Registered</small><strong>{{ cooperativeCreatedDate }}</strong></div>
              </div>
            </div>

            <div class="governance-panel-footer">
              <span><span class="material-symbols-outlined" aria-hidden="true">database</span>Details from cooperative records</span>
              <button v-if="props.canManageMembers" type="button" @click="openEditCooperative"><span class="material-symbols-outlined" aria-hidden="true">edit</span>Edit details</button>
            </div>
          </div>

          <!-- 2. Compliance & Certifications -->
          <div class="compliance-panel bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4 flex flex-col">
            <div class="compliance-panel-header">
              <div class="flex items-start gap-2 min-w-0">
                <span class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-primary">verified_user</span>
                <div class="min-w-0">
                  <h2 class="text-sm font-bold text-on-surface">Compliance &amp; Certifications</h2>
                  <p>Recorded on cooperative member farms</p>
                </div>
              </div>
              <span class="compliance-total">{{ certificationSummary.total }} total</span>
            </div>

            <div class="compliance-counts" aria-label="Certification status summary">
              <div><small>Active</small><strong>{{ certificationSummary.active }}</strong></div>
              <div><small>Pending</small><strong>{{ certificationSummary.pending }}</strong></div>
              <div><small>Attention</small><strong>{{ certificationSummary.attention }}</strong></div>
            </div>

            <div v-if="certificationSummary.recent?.length" class="compliance-records">
              <div v-for="certification in certificationSummary.recent" :key="certification.id" class="compliance-record">
                <span class="material-symbols-outlined" aria-hidden="true">workspace_premium</span>
                <div class="compliance-record-copy">
                  <strong>{{ certification.name }}</strong>
                  <small>{{ certification.farm_name || 'Farm name not recorded' }}<template v-if="certification.expiry_date"> · Expires {{ certification.expiry_date }}</template></small>
                </div>
                <span class="compliance-status" :class="certification.status === 'active' ? 'is-active' : certification.status === 'pending' ? 'is-pending' : 'is-attention'">{{ certification.status.replaceAll('_', ' ') }}</span>
              </div>
            </div>
            <div v-else class="compliance-empty">
              <span class="material-symbols-outlined" aria-hidden="true">workspace_premium</span>
              <span>No certifications recorded for linked member farms.</span>
            </div>

            <div class="compliance-panel-footer">
              <span><span class="material-symbols-outlined" aria-hidden="true">database</span>Farm certification records</span>
            </div>
          </div>

          <!-- 3. Inventory & Recent Lots -->
          <div class="inventory-panel bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-4 flex flex-col">
            <div class="inventory-panel-header">
              <div class="flex items-start gap-2 min-w-0">
                <span class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-primary" aria-hidden="true">warehouse</span>
                <div class="min-w-0">
                  <h2 class="text-sm font-bold text-on-surface">Inventory &amp; Recent Lots</h2>
                  <p>Lots traced to member farms</p>
                </div>
              </div>
              <div class="inventory-total">
                <strong>{{ Number(inventorySummary.lots_count || 0).toLocaleString() }}</strong>
                <span>lots</span>
              </div>
            </div>

            <div class="inventory-weight">
              <span class="material-symbols-outlined" aria-hidden="true">scale</span>
              <span>Total recorded lot weight</span>
              <strong>{{ Number(inventorySummary.total_weight_kg || 0).toLocaleString(undefined, { maximumFractionDigits: 2 }) }} kg</strong>
            </div>

            <div v-if="inventorySummary.recent_lots?.length" class="inventory-lot-list">
              <article v-for="lot in inventorySummary.recent_lots" :key="lot.id" class="inventory-lot-row">
                <div class="inventory-lot-main">
                  <strong class="inventory-lot-number">{{ lot.lot_number }}</strong>
                  <span class="inventory-lot-coffee">{{ lot.coffee }}</span>
                  <span v-if="lot.origin || lot.process" class="inventory-lot-meta">
                    {{ [lot.origin, lot.process].filter(Boolean).join(' · ') }}
                  </span>
                  <span v-if="lot.batch_numbers?.length" class="inventory-lot-meta">{{ lot.batch_numbers.length }} linked {{ lot.batch_numbers.length === 1 ? 'batch' : 'batches' }}</span>
                </div>
                <div class="inventory-lot-side">
                  <strong>{{ lot.weight_kg !== null ? `${Number(lot.weight_kg).toLocaleString(undefined, { maximumFractionDigits: 2 })} kg` : 'Weight not recorded' }}</strong>
                  <span v-if="lot.quality_score !== null">Score {{ Number(lot.quality_score).toFixed(2) }}</span>
                  <span v-if="lot.status" class="inventory-lot-status">{{ lot.status.replaceAll('_', ' ') }}</span>
                </div>
              </article>
            </div>
            <div v-else class="inventory-empty">
              <span class="material-symbols-outlined" aria-hidden="true">inventory_2</span>
              <span>No lots are linked to this cooperative’s member farms yet.</span>
            </div>

            <div class="inventory-panel-footer">
              <span><span class="material-symbols-outlined" aria-hidden="true">database</span>Recorded lot and batch relationships</span>
            </div>
          </div>
        </section>

      <!-- Cooperative Members Table Section -->
      <section class="cooperative-members-section bg-surface-container-lowest border border-outline-variant/50 rounded-lg overflow-hidden">
          <!-- Table Header & Controls -->
          <div class="cooperative-members-header">
            <div class="cooperative-members-heading">
              <h2 class="text-base font-extrabold text-on-surface">Cooperative Members</h2>
              <p class="text-xs text-on-surface-variant">Directory of farmer, trader and other cooperative members.</p>
            </div>
            <span class="cooperative-members-total">{{ totalMembers.toLocaleString() }} {{ totalMembers === 1 ? 'member' : 'members' }}</span>
          </div>

          <!-- Data Table -->
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-surface-container-low text-on-surface-variant border-b border-outline-variant/40 text-xs uppercase tracking-wider font-bold">
                  <th class="py-2.5 pl-4 pr-2.5 whitespace-nowrap">Member ID</th>
                  <th class="py-2.5 px-2.5 whitespace-nowrap">Member Name &amp; Contact</th>
                  <th class="py-2.5 px-2.5 whitespace-nowrap">Member Type</th>
                  <th class="py-2.5 px-2.5 whitespace-nowrap">Sub-County</th>
                  <th class="py-2.5 px-2.5 text-right whitespace-nowrap">Farms</th>
                  <th class="py-2.5 px-2.5 whitespace-nowrap">Coffee Variety</th>
                  <th class="py-2.5 px-2.5 text-right whitespace-nowrap">Season Delivery</th>
                  <th class="py-2.5 px-2.5 whitespace-nowrap">Status</th>
                  <th class="py-2.5 pl-2.5 pr-4 text-right whitespace-nowrap">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant/30">
                <tr v-if="membersData.length === 0">
                  <td colspan="9" class="px-4 py-10 text-center text-sm text-on-surface-variant">
                    No members are registered with this cooperative yet.
                  </td>
                </tr>
                <tr
                  v-for="member in membersData"
                  :key="member.id"
                  class="hover:bg-surface-container-low/60 transition-colors"
                >
                  <td class="py-2.5 pl-4 pr-2.5 font-bold text-on-surface tabular-nums whitespace-nowrap">{{ member.id }}</td>
                  <td class="py-2.5 px-2.5 whitespace-nowrap">
                    <p class="font-bold text-on-surface">{{ member.name }}</p>
                    <p class="text-xs text-on-surface-variant tabular-nums">{{ member.phone }}</p>
                  </td>
                  <td class="py-2.5 px-2.5 whitespace-nowrap">
                    <span class="member-type-badge px-2 py-0.5 rounded text-[11px] font-bold bg-surface-container text-on-surface-variant">{{ member.memberTypeLabel }}</span>
                  </td>
                  <td class="py-2.5 px-2.5 text-on-surface whitespace-nowrap">{{ member.region }}</td>
                  <td class="py-2.5 px-2.5 text-right font-semibold text-on-surface tabular-nums whitespace-nowrap">{{ member.farms }}</td>
                  <td class="py-2.5 px-2.5 text-on-surface-variant whitespace-nowrap">{{ member.variety }}</td>
                  <td class="py-2.5 px-2.5 text-right font-bold text-on-surface tabular-nums whitespace-nowrap">{{ member.delivery }}</td>
                  <td class="py-2.5 px-2.5 whitespace-nowrap">
                    <span
                      v-if="member.status === 'Active'"
                      class="member-status-badge px-2 py-0.5 rounded text-[11px] font-bold bg-primary-fixed text-on-primary-fixed whitespace-nowrap"
                    >Active</span>
                    <span
                      v-else-if="member.status === 'Pending KYC'"
                      class="member-status-badge px-2 py-0.5 rounded text-[11px] font-bold bg-secondary-fixed text-on-secondary-fixed whitespace-nowrap"
                    >Pending KYC</span>
                    <span v-else class="member-status-badge px-2 py-0.5 rounded text-[11px] font-bold bg-surface-container text-on-surface-variant whitespace-nowrap">Inactive</span>
                  </td>
                  <td class="py-2.5 pl-2.5 pr-4 text-right whitespace-nowrap">
                    <button type="button" class="text-xs font-bold text-primary hover:underline" @click="openMemberProfile(member)">View details</button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Member count footer -->
          <div class="px-4 py-3 bg-surface-container-low/50 border-t border-outline-variant/40 flex flex-wrap items-center justify-between gap-2 text-xs text-on-surface-variant">
            <span>Showing {{ membersData.length }} of {{ totalMembers }} members</span>
          </div>
        </section>
    </div>

    <el-dialog
      v-model="isMemberProfileOpen"
      width="min(620px, calc(100vw - 24px))"
      align-center
      :show-close="false"
      class="cooperative-member-dialog"
    >
      <template #header>
        <div class="cooperative-dialog-header">
          <div class="cooperative-dialog-icon"><el-icon><UserFilled /></el-icon></div>
          <div class="cooperative-dialog-heading">
            <span class="cooperative-dialog-eyebrow">Member profile</span>
            <h2>{{ selectedMember?.name || 'Member details' }}</h2>
            <p>{{ selectedMember?.member_number }} · {{ selectedMember?.memberTypeLabel }}</p>
          </div>
          <el-button text circle aria-label="Close member details" class="cooperative-dialog-close" @click="isMemberProfileOpen = false"><el-icon><Close /></el-icon></el-button>
        </div>
      </template>
      <dl v-if="selectedMember" class="member-details-grid">
        <div><dt>Member type</dt><dd>{{ selectedMember.memberTypeLabel }}</dd></div>
        <div><dt>Membership status</dt><dd>{{ selectedMember.membership_status || selectedMember.status }}</dd></div>
        <div><dt>Telephone</dt><dd>{{ selectedMember.phone }}</dd></div>
        <div><dt>Email</dt><dd>{{ selectedMember.email || 'Not recorded' }}</dd></div>
        <div><dt>National ID / Registration</dt><dd>{{ selectedMember.identifier }}</dd></div>
        <div><dt>Business name</dt><dd>{{ selectedMember.business_name || 'Not recorded' }}</dd></div>
        <div><dt>Business registration</dt><dd>{{ selectedMember.business_registration_number || 'Not recorded' }}</dd></div>
        <div><dt>Platform farmer link</dt><dd>{{ selectedMember.farmer_id ? `Farmer #${selectedMember.farmer_id}` : 'Cooperative-only member' }}</dd></div>
        <div><dt>Membership category</dt><dd>{{ selectedMember.membership_category || 'Not recorded' }}</dd></div>
        <div><dt>Location</dt><dd>{{ [selectedMember.village, selectedMember.parish, selectedMember.subcounty, selectedMember.district].filter(Boolean).join(', ') || 'Not recorded' }}</dd></div>
        <div><dt>Membership date</dt><dd>{{ selectedMember.cooperative_joined_at || 'Not recorded' }}</dd></div>
        <div class="member-details-grid__full"><dt>Notes</dt><dd>{{ selectedMember.membership_notes || 'No additional notes' }}</dd></div>
      </dl>
    </el-dialog>

    <el-dialog
      v-model="isEditCooperativeOpen"
      width="min(720px, calc(100vw - 24px))"
      align-center
      destroy-on-close
      :close-on-click-modal="false"
      :close-on-press-escape="!editCooperative.processing"
      :show-close="false"
      class="cooperative-member-dialog"
    >
      <template #header>
        <div class="cooperative-dialog-header">
          <div class="cooperative-dialog-icon"><span class="material-symbols-outlined">apartment</span></div>
          <div class="cooperative-dialog-heading">
            <span class="cooperative-dialog-eyebrow">Cooperative profile</span>
            <h2>Edit Cooperative Information</h2>
            <p>Update the registration, contact, and location details.</p>
          </div>
          <el-button text circle aria-label="Close modal" class="cooperative-dialog-close" @click="isEditCooperativeOpen = false"><el-icon><Close /></el-icon></el-button>
        </div>
      </template>

      <form id="edit-cooperative-form" class="cooperative-member-form" novalidate @submit.prevent="updateCooperative">
        <section class="member-form-section">
          <h3>Cooperative Information</h3>
          <div class="member-form-grid">
            <div class="member-form-field">
              <label for="edit-cooperative-name">Cooperative Name</label>
              <el-input id="edit-cooperative-name" v-model.trim="editCooperative.name" placeholder="Enter cooperative name" :class="{ 'member-control--error': !!editCooperative.errors.name }" />
              <p v-if="editCooperative.errors.name" class="member-field-error">{{ editCooperative.errors.name }}</p>
            </div>
            <div class="member-form-field">
              <label for="edit-cooperative-registration">Registration Number</label>
              <el-input id="edit-cooperative-registration" v-model.trim="editCooperative.registration_number" placeholder="Enter registration number" :class="{ 'member-control--error': !!editCooperative.errors.registration_number }" />
              <p v-if="editCooperative.errors.registration_number" class="member-field-error">{{ editCooperative.errors.registration_number }}</p>
            </div>
            <div class="member-form-field">
              <label for="edit-cooperative-contact">Contact Person</label>
              <el-input id="edit-cooperative-contact" v-model.trim="editCooperative.contact_person" placeholder="Enter contact person’s name" :class="{ 'member-control--error': !!editCooperative.errors.contact_person }" />
              <p v-if="editCooperative.errors.contact_person" class="member-field-error">{{ editCooperative.errors.contact_person }}</p>
            </div>
            <div class="member-form-field">
              <label for="edit-cooperative-phone">Telephone</label>
              <el-input id="edit-cooperative-phone" v-model.trim="editCooperative.telephone" placeholder="e.g. +256 700 000 000" :class="{ 'member-control--error': !!editCooperative.errors.telephone }" />
              <p v-if="editCooperative.errors.telephone" class="member-field-error">{{ editCooperative.errors.telephone }}</p>
            </div>
            <div class="member-form-field">
              <label for="edit-cooperative-email">Email</label>
              <el-input id="edit-cooperative-email" v-model.trim="editCooperative.email" placeholder="name@example.com" :class="{ 'member-control--error': !!editCooperative.errors.email }" />
              <p v-if="editCooperative.errors.email" class="member-field-error">{{ editCooperative.errors.email }}</p>
            </div>
            <div class="member-form-field">
              <label for="edit-cooperative-status">Status</label>
              <el-input id="edit-cooperative-status" v-model.trim="editCooperative.status" placeholder="e.g. active" :class="{ 'member-control--error': !!editCooperative.errors.status }" />
              <p v-if="editCooperative.errors.status" class="member-field-error">{{ editCooperative.errors.status }}</p>
            </div>
            <div class="member-form-field">
              <label for="edit-cooperative-district">District</label>
              <el-input id="edit-cooperative-district" v-model.trim="editCooperative.district" placeholder="Enter district" :class="{ 'member-control--error': !!editCooperative.errors.district }" />
              <p v-if="editCooperative.errors.district" class="member-field-error">{{ editCooperative.errors.district }}</p>
            </div>
            <div class="member-form-field">
              <label for="edit-cooperative-subcounty">Sub-county</label>
              <el-input id="edit-cooperative-subcounty" v-model.trim="editCooperative.sub_county" placeholder="Enter sub-county" :class="{ 'member-control--error': !!editCooperative.errors.sub_county }" />
              <p v-if="editCooperative.errors.sub_county" class="member-field-error">{{ editCooperative.errors.sub_county }}</p>
            </div>
            <div class="member-form-field member-form-field--full">
              <label for="edit-cooperative-address">Address</label>
              <el-input id="edit-cooperative-address" v-model.trim="editCooperative.address" placeholder="Enter physical address" :class="{ 'member-control--error': !!editCooperative.errors.address }" />
              <p v-if="editCooperative.errors.address" class="member-field-error">{{ editCooperative.errors.address }}</p>
            </div>
            <div class="member-form-field member-form-field--full">
              <label for="edit-cooperative-logo">Logo URL</label>
              <el-input id="edit-cooperative-logo" v-model.trim="editCooperative.logo" placeholder="Paste a logo URL, if available" :class="{ 'member-control--error': !!editCooperative.errors.logo }" />
              <p v-if="editCooperative.errors.logo" class="member-field-error">{{ editCooperative.errors.logo }}</p>
            </div>
            <div class="member-form-field member-form-field--full">
              <label for="edit-cooperative-notes">Notes</label>
              <el-input id="edit-cooperative-notes" v-model.trim="editCooperative.notes" type="textarea" :rows="3" placeholder="Add cooperative notes (optional)" :class="{ 'member-control--error': !!editCooperative.errors.notes }" />
              <p v-if="editCooperative.errors.notes" class="member-field-error">{{ editCooperative.errors.notes }}</p>
            </div>
          </div>
        </section>
      </form>

      <template #footer>
        <div class="member-form-actions">
          <el-button type="primary" native-type="submit" form="edit-cooperative-form" :loading="editCooperative.processing" :disabled="editCooperative.processing">Save Changes</el-button>
        </div>
      </template>
    </el-dialog>

    <el-dialog
      v-model="isAddModalOpen"
      width="min(760px, calc(100vw - 24px))"
      align-center
      destroy-on-close
      :close-on-click-modal="false"
      :close-on-press-escape="!newMember.processing"
      :show-close="false"
      class="cooperative-member-dialog"
      @close="closeModal"
    >
      <template #header>
        <div class="cooperative-dialog-header">
          <div class="cooperative-dialog-icon"><el-icon><UserFilled /></el-icon></div>
          <div class="cooperative-dialog-heading">
            <span class="cooperative-dialog-eyebrow">Membership</span>
            <h2 id="add-member-title">Add Cooperative Member</h2>
            <p>Choose a member type and enter their identification, contact and membership information.</p>
          </div>
          <el-button text circle aria-label="Close modal" class="cooperative-dialog-close" @click="closeModal"><el-icon><Close /></el-icon></el-button>
        </div>
      </template>

        <form id="cooperative-member-form" class="cooperative-member-form" novalidate @submit.prevent="handleAddMember">
          <section class="member-form-section">
            <h3>Member Identification</h3>
            <div class="member-form-grid">
              <div class="member-form-field member-form-field--full">
                <label for="member-type">Member Type</label>
                <el-select id="member-type" v-model="newMember.member_type" placeholder="Select member type" aria-required="true" :class="{ 'member-control--error': !!newMember.errors.member_type }">
                  <el-option label="Farmer" value="farmer" />
                  <el-option label="Trader" value="trader" />
                  <el-option label="Other" value="other" />
                </el-select>
                <p v-if="newMember.errors.member_type" class="member-field-error">{{ newMember.errors.member_type }}</p>
              </div>

              <template v-if="newMember.member_type === 'farmer'">
              <div class="member-form-field">
                <label for="member-national-id">National ID</label>
                <el-input id="member-national-id" v-model.trim="newMember.national_id" placeholder="Enter National ID" autocomplete="off" aria-required="true" :class="{ 'member-control--error': !!newMember.errors.national_id }" />
                <p v-if="newMember.errors.national_id" class="member-field-error">{{ newMember.errors.national_id }}</p>
                <p class="member-field-hint">A matching platform Farmer record is linked automatically. Duplicate membership in this cooperative is prevented.</p>
              </div>
              </template>

              <template v-else-if="newMember.member_type === 'trader'">
                <div class="member-form-field member-form-field--full">
                  <label for="member-business-name">Business Name <span>(optional)</span></label>
                  <el-input id="member-business-name" v-model.trim="newMember.business_name" placeholder="Enter trader business name (optional)" :class="{ 'member-control--error': !!newMember.errors.business_name }" />
                  <p v-if="newMember.errors.business_name" class="member-field-error">{{ newMember.errors.business_name }}</p>
                </div>
                <div class="member-form-field">
                  <label for="member-business-registration">Business Registration Number</label>
                  <el-input id="member-business-registration" v-model.trim="newMember.business_registration_number" placeholder="Enter registration number, if available" :class="{ 'member-control--error': !!newMember.errors.business_registration_number }" />
                  <p v-if="newMember.errors.business_registration_number" class="member-field-error">{{ newMember.errors.business_registration_number }}</p>
                </div>
                <div class="member-form-field">
                  <label for="member-trader-national-id">National ID <span>(or business registration number)</span></label>
                  <el-input id="member-trader-national-id" v-model.trim="newMember.national_id" placeholder="Enter National ID (optional if registered business)" :class="{ 'member-control--error': !!newMember.errors.national_id }" />
                  <p v-if="newMember.errors.national_id" class="member-field-error">{{ newMember.errors.national_id }}</p>
                </div>
              </template>

              <template v-else-if="newMember.member_type === 'other'">
                <div class="member-form-field">
                  <label for="member-other-national-id">Identification Number <span>(optional)</span></label>
                  <el-input id="member-other-national-id" v-model.trim="newMember.national_id" placeholder="Enter identification number (optional)" :class="{ 'member-control--error': !!newMember.errors.national_id }" />
                  <p v-if="newMember.errors.national_id" class="member-field-error">{{ newMember.errors.national_id }}</p>
                </div>
              </template>

              <div class="member-form-field">
                <label for="member-first-name">First Name</label>
                <el-input id="member-first-name" v-model.trim="newMember.first_name" placeholder="Enter first name" autocomplete="given-name" :class="{ 'member-control--error': !!newMember.errors.first_name }" />
                <p v-if="newMember.errors.first_name" class="member-field-error">{{ newMember.errors.first_name }}</p>
              </div>
              <div class="member-form-field">
                <label for="member-other-name">Other Name <span>(optional)</span></label>
                <el-input id="member-other-name" v-model.trim="newMember.middle_name" placeholder="Enter other name (optional)" autocomplete="additional-name" :class="{ 'member-control--error': !!newMember.errors.middle_name }" />
                <p v-if="newMember.errors.middle_name" class="member-field-error">{{ newMember.errors.middle_name }}</p>
              </div>
              <div class="member-form-field">
                <label for="member-last-name">Last Name</label>
                <el-input id="member-last-name" v-model.trim="newMember.last_name" placeholder="Enter last name" autocomplete="family-name" :class="{ 'member-control--error': !!newMember.errors.last_name }" />
                <p v-if="newMember.errors.last_name" class="member-field-error">{{ newMember.errors.last_name }}</p>
              </div>
              <div v-if="newMember.member_type === 'trader'" class="member-form-field member-form-field--full">
                <label for="member-trader-address">Business / Postal Address <span>(optional)</span></label>
                <el-input id="member-trader-address" v-model.trim="newMember.address" placeholder="Enter trader address (optional)" :class="{ 'member-control--error': !!newMember.errors.address }" />
                <p v-if="newMember.errors.address" class="member-field-error">{{ newMember.errors.address }}</p>
              </div>
              <div class="member-form-field member-form-field--full">
                <label for="member-gender">Gender</label>
                <el-select id="member-gender" v-model="newMember.gender" placeholder="Select gender" aria-required="true" :class="{ 'member-control--error': !!newMember.errors.gender }">
                  <el-option label="Female" value="female" /><el-option label="Male" value="male" /><el-option label="Other" value="other" />
                </el-select>
                <p v-if="newMember.errors.gender" class="member-field-error">{{ newMember.errors.gender }}</p>
              </div>
              <div class="member-form-field">
                <label for="member-telephone">Telephone</label>
                <el-input id="member-telephone" v-model.trim="newMember.tel" type="tel" placeholder="e.g. +256 700 000 000" autocomplete="tel" :class="{ 'member-control--error': !!newMember.errors.tel }" />
                <p v-if="newMember.errors.tel" class="member-field-error">{{ newMember.errors.tel }}</p>
              </div>
              <div class="member-form-field">
                <label for="member-email">Email</label>
                <el-input id="member-email" v-model.trim="newMember.email" type="email" placeholder="name@example.com (optional)" autocomplete="email" :class="{ 'member-control--error': !!newMember.errors.email }" />
                <p v-if="newMember.errors.email" class="member-field-error">{{ newMember.errors.email }}</p>
              </div>
            </div>
          </section>

          <section class="member-form-section">
            <h3>Location Information</h3>
            <div class="member-form-grid">
              <div class="member-form-field">
                <label for="member-district">District</label>
                <el-input id="member-district" v-model.trim="newMember.district" placeholder="Enter district" :class="{ 'member-control--error': !!newMember.errors.district }" />
                <p v-if="newMember.errors.district" class="member-field-error">{{ newMember.errors.district }}</p>
              </div>
              <div class="member-form-field">
                <label for="member-subcounty">Sub-county</label>
                <el-input id="member-subcounty" v-model.trim="newMember.subcounty" placeholder="Enter sub-county (optional)" :class="{ 'member-control--error': !!newMember.errors.subcounty }" />
                <p v-if="newMember.errors.subcounty" class="member-field-error">{{ newMember.errors.subcounty }}</p>
              </div>
              <div class="member-form-field">
                <label for="member-parish">Parish</label>
                <el-input id="member-parish" v-model.trim="newMember.parish" placeholder="Enter parish (optional)" :class="{ 'member-control--error': !!newMember.errors.parish }" />
                <p v-if="newMember.errors.parish" class="member-field-error">{{ newMember.errors.parish }}</p>
              </div>
              <div class="member-form-field">
                <label for="member-village">Village</label>
                <el-input id="member-village" v-model.trim="newMember.village" placeholder="Enter village (optional)" :class="{ 'member-control--error': !!newMember.errors.village }" />
                <p v-if="newMember.errors.village" class="member-field-error">{{ newMember.errors.village }}</p>
              </div>
            </div>
          </section>

          <section class="member-form-section">
            <h3>Membership Information</h3>
            <div class="member-form-grid">
              <div class="member-form-field">
                <label for="member-number">Membership Number</label>
                <el-input id="member-number" model-value="Assigned after registration" placeholder="Assigned after registration" readonly />
              </div>
              <div class="member-form-field">
                <label for="member-date">Membership Date</label>
                <el-date-picker id="member-date" v-model="newMember.cooperative_joined_at" type="date" value-format="YYYY-MM-DD" placeholder="Select membership date" :class="{ 'member-control--error': !!newMember.errors.cooperative_joined_at }" />
                <p v-if="newMember.errors.cooperative_joined_at" class="member-field-error">{{ newMember.errors.cooperative_joined_at }}</p>
              </div>
              <div class="member-form-field">
                <label for="member-category">Membership Category</label>
                <el-input id="member-category" v-model.trim="newMember.membership_category" placeholder="e.g. Smallholder farmer" :class="{ 'member-control--error': !!newMember.errors.membership_category }" />
                <p v-if="newMember.errors.membership_category" class="member-field-error">{{ newMember.errors.membership_category }}</p>
              </div>
              <div class="member-form-field">
                <label for="member-status">Membership Status</label>
                <el-select id="member-status" v-model="newMember.membership_status" placeholder="Select membership status" :class="{ 'member-control--error': !!newMember.errors.membership_status }">
                  <el-option label="Active" value="active" /><el-option label="Pending" value="pending" /><el-option label="Inactive" value="inactive" />
                </el-select>
                <p v-if="newMember.errors.membership_status" class="member-field-error">{{ newMember.errors.membership_status }}</p>
              </div>
              <div class="member-form-field member-form-field--full">
                <label for="member-notes">Additional Notes <span>(optional)</span></label>
                <el-input id="member-notes" v-model.trim="newMember.membership_notes" type="textarea" :rows="3" placeholder="Add membership notes or relevant information (optional)" :class="{ 'member-control--error': !!newMember.errors.membership_notes }" />
                <p v-if="newMember.errors.membership_notes" class="member-field-error">{{ newMember.errors.membership_notes }}</p>
              </div>
            </div>
          </section>

        </form>
      <template #footer>
        <div class="member-form-actions">
          <el-button type="primary" native-type="submit" form="cooperative-member-form" :loading="newMember.processing" :disabled="newMember.processing">Add Member</el-button>
        </div>
      </template>
    </el-dialog>

  </MainLayout>
</template>

<style>
.cooperative-profile-page {
  width: 100%;
  margin-top: -16px;
  color: var(--dp-on-surface, #121516);
  --dp-primary: #000000;
  --dp-primary-container: #262626;
  --el-color-primary: #000000;
  --el-color-primary-rgb: 0, 0, 0;
}

/* Tailwind's legacy primary utilities are blue in this app. Map them to
   the same black and neutral palette used by the Cooperative directory. */
.cooperative-profile-page .bg-primary { background-color: var(--dp-primary) !important; }
.cooperative-profile-page .bg-primary\/10 { background-color: rgb(0 0 0 / 0.1) !important; }
.cooperative-profile-page .bg-primary-fixed { background-color: var(--dp-primary-fixed) !important; }
.cooperative-profile-page .bg-primary-container { background-color: var(--dp-primary-container) !important; }
.cooperative-profile-page .text-primary { color: var(--dp-primary) !important; }
.cooperative-profile-page .text-on-primary { color: var(--dp-on-primary) !important; }
.cooperative-profile-page .text-on-primary-fixed { color: var(--dp-on-primary-fixed) !important; }
.cooperative-profile-page .border-primary\/20 { border-color: rgb(0 0 0 / 0.2) !important; }
.cooperative-profile-page .hover\:bg-primary-container:hover { background-color: var(--dp-primary-container) !important; }
.cooperative-profile-page .hover\:text-primary:hover { color: var(--dp-primary) !important; }
.cooperative-profile-page .focus-visible\:ring-primary:focus-visible { --tw-ring-color: var(--dp-primary); }
.cooperative-profile-page .cooperative-filter-active {
  color: #000000 !important;
}
.cooperative-profile-page .cooperative-pagination-active {
  color: #ffffff !important;
  background-color: #000000 !important;
  border-color: #000000 !important;
}

.cooperative-profile-page .material-symbols-outlined {
  font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 20;
}

.cooperative-profile-page .material-symbols-outlined.icon-filled {
  font-variation-settings: 'FILL' 1, 'wght' 500, 'GRAD' 0, 'opsz' 20;
}

.cooperative-profile-page .tabular-nums {
  font-variant-numeric: tabular-nums;
}

.cooperative-profile-page .p-4 {
  padding: 0.7rem;
}

.cooperative-profile-page .cooperative-profile-header {
  padding: 1rem 1.125rem;
  border: 1px solid var(--dp-outline-variant, #e2e5e4);
  border-radius: 0.75rem;
  background: var(--dp-surface-container-lowest, #fff);
}

.cooperative-profile-page .gap-4 {
  gap: 0.75rem;
}

.cooperative-profile-page .space-y-2\.5 > :not([hidden]) ~ :not([hidden]) {
  margin-top: 0.5rem;
}

.cooperative-profile-page .p-2\.5 {
  padding: 0.5rem;
}

.cooperative-profile-page .text-2xl {
  font-size: 1.25rem;
  line-height: 1.5rem;
}

.governance-panel { gap: 0.55rem; min-width: 0; }
.governance-status-badge { padding: 0.2rem 0.5rem; border: 1px solid var(--dp-outline-variant, #e2e5e4); border-radius: 999px; color: var(--dp-on-surface-variant, #59615e); background: var(--dp-surface-container-low, #f5f6f5); font-size: 0.7rem; font-weight: 700; white-space: nowrap; }
.governance-status-badge.is-active { color: #245c3b; background: #edf5ef; border-color: #d7e7dc; }
.governance-status-badge.is-pending { color: #77590d; background: #fbf4df; border-color: #efe1af; }
.governance-status-badge.is-neutral { color: var(--dp-on-surface-variant, #59615e); background: var(--dp-surface-container-low, #f5f6f5); }
.governance-contact-card {
  display: flex;
  align-items: flex-start;
  gap: 0.55rem;
  padding: 0.55rem 0.65rem;
  border: 1px solid var(--dp-outline-variant, #e2e5e4);
  border-radius: 0.65rem;
  background: var(--dp-surface-container-low, #f6f7f6);
}
.governance-contact-avatar {
  display: grid;
  width: 1.85rem;
  height: 1.85rem;
  flex: 0 0 1.85rem;
  place-items: center;
  border-radius: 50%;
  color: var(--dp-primary, #222);
  background: var(--dp-surface-container-lowest, #fff);
}
.governance-contact-avatar .material-symbols-outlined { font-size: 17px; }
.governance-contact-card > div:last-child { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 0.15rem; }
.governance-overline,
.governance-summary-item small { color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; line-height: 1.35; }
.governance-contact-card strong,
.governance-summary-item strong { color: var(--dp-on-surface, #171b19); font-size: 0.8125rem; font-weight: 700; line-height: 1.3; overflow-wrap: anywhere; }
.governance-contact-links { display: flex; flex-wrap: wrap; gap: 0.35rem 0.75rem; margin-top: 0.25rem; }
.governance-contact-links a,
.governance-contact-links > span { display: inline-flex; min-width: 0; align-items: center; gap: 0.25rem; color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; overflow-wrap: anywhere; }
.governance-contact-links .material-symbols-outlined { flex: 0 0 auto; font-size: 14px; }
.governance-leadership-note { display: flex; align-items: center; gap: 0.3rem; margin: 0; color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; line-height: 1.4; }
.governance-leadership-note .material-symbols-outlined { flex: 0 0 auto; font-size: 14px; }
.governance-summary-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.35rem; }
.governance-summary-item { display: flex; min-width: 0; align-items: flex-start; gap: 0.4rem; padding: 0.45rem; border: 1px solid var(--dp-outline-variant, #e2e5e4); border-radius: 0.5rem; background: var(--dp-surface-container-lowest, #fff); }
.governance-summary-item > .material-symbols-outlined { flex: 0 0 auto; color: var(--dp-primary, #222); font-size: 15px; }
.governance-summary-item > div { display: flex; min-width: 0; flex-direction: column; gap: 0.1rem; }
.governance-panel-footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.4rem; margin-top: auto; padding-top: 0.5rem; border-top: 1px solid var(--dp-outline-variant, #e2e5e4); font-size: 0.75rem; }
.governance-panel-footer > span,
.governance-panel-footer > button { display: inline-flex; align-items: center; gap: 0.3rem; }
.governance-panel-footer > span { color: var(--dp-on-surface-variant, #59615e); }
.governance-panel-footer > button { color: var(--dp-primary, #222); font-weight: 700; }
.governance-panel-footer .material-symbols-outlined { font-size: 14px; }
.compliance-panel { gap: 0.55rem; min-width: 0; }
.compliance-panel-header { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 0.5rem; padding-bottom: 0.55rem; border-bottom: 1px solid var(--dp-outline-variant, #e2e5e4); }
.compliance-panel-header p { margin: 0.1rem 0 0; color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; }
.compliance-total { flex: 0 0 auto; padding: 0.2rem 0.45rem; border-radius: 999px; color: var(--dp-on-surface-variant, #59615e); background: var(--dp-surface-container-low, #f5f6f5); font-size: 0.7rem; font-weight: 700; }
.compliance-counts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.35rem; }
.compliance-counts > div { display: flex; align-items: center; justify-content: space-between; gap: 0.3rem; padding: 0.4rem 0.5rem; border: 1px solid var(--dp-outline-variant, #e2e5e4); border-radius: 0.5rem; background: var(--dp-surface-container-low, #f6f7f6); }
.compliance-counts small { color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; }
.compliance-counts strong { color: var(--dp-on-surface, #171b19); font-size: 0.8125rem; font-variant-numeric: tabular-nums; }
.compliance-records { display: flex; min-width: 0; flex-direction: column; gap: 0.35rem; }
.compliance-record { display: grid; min-width: 0; grid-template-columns: 16px minmax(0, 1fr) auto; align-items: center; gap: 0.4rem; padding: 0.4rem 0; border-bottom: 1px solid var(--dp-outline-variant, #eceeed); }
.compliance-record > .material-symbols-outlined { color: var(--dp-primary, #222); font-size: 16px; }
.compliance-record-copy { display: flex; min-width: 0; flex-direction: column; gap: 0.08rem; }
.compliance-record-copy strong { overflow: hidden; color: var(--dp-on-surface, #171b19); font-size: 0.8125rem; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.compliance-record-copy small { overflow: hidden; color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; text-overflow: ellipsis; white-space: nowrap; }
.compliance-status { padding: 0.16rem 0.38rem; border-radius: 999px; color: var(--dp-on-surface-variant, #59615e); background: var(--dp-surface-container-low, #f5f6f5); font-size: 0.7rem; font-weight: 700; text-transform: capitalize; white-space: nowrap; }
.compliance-status.is-active { color: #245c3b; background: #edf5ef; }
.compliance-status.is-pending { color: #77590d; background: #fbf4df; }
.compliance-status.is-attention { color: #8a3029; background: #fbefee; }
.compliance-empty { display: flex; min-height: 3.1rem; align-items: center; gap: 0.45rem; padding: 0.6rem; border: 1px dashed var(--dp-outline-variant, #d9ddda); border-radius: 0.5rem; color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; line-height: 1.4; }
.compliance-empty .material-symbols-outlined { flex: 0 0 auto; font-size: 17px; }
.compliance-panel-footer { display: flex; align-items: center; gap: 0.3rem; margin-top: auto; padding-top: 0.45rem; border-top: 1px solid var(--dp-outline-variant, #e2e5e4); color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; }
.compliance-panel-footer > span { display: inline-flex; align-items: center; gap: 0.25rem; }
.compliance-panel-footer .material-symbols-outlined { font-size: 13px; }

.inventory-panel { gap: 0.65rem; min-width: 0; }
.inventory-panel-header { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 0.5rem; padding-bottom: 0.55rem; border-bottom: 1px solid var(--dp-outline-variant, #e2e5e4); }
.inventory-panel-header p { margin: 0.12rem 0 0; color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; line-height: 1.35; }
.inventory-total { display: flex; flex: 0 0 auto; align-items: baseline; gap: 0.25rem; color: var(--dp-on-surface-variant, #59615e); }
.inventory-total strong { color: var(--dp-on-surface, #171b19); font-size: 0.95rem; font-variant-numeric: tabular-nums; }
.inventory-total span { font-size: 0.75rem; }
.inventory-weight { display: grid; grid-template-columns: 16px minmax(0, 1fr) auto; align-items: center; gap: 0.4rem; padding: 0.45rem 0.55rem; border-radius: 0.5rem; color: var(--dp-on-surface-variant, #59615e); background: var(--dp-surface-container-low, #f6f7f6); font-size: 0.75rem; }
.inventory-weight > .material-symbols-outlined { color: var(--dp-primary, #222); font-size: 16px; }
.inventory-weight strong { color: var(--dp-on-surface, #171b19); font-size: 0.8125rem; font-variant-numeric: tabular-nums; text-align: right; white-space: nowrap; }
.inventory-lot-list { display: flex; min-width: 0; flex-direction: column; }
.inventory-lot-row { display: grid; min-width: 0; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 0.55rem; padding: 0.52rem 0; border-bottom: 1px solid var(--dp-outline-variant, #eceeed); }
.inventory-lot-row:last-child { border-bottom: 0; }
.inventory-lot-main, .inventory-lot-side { display: flex; min-width: 0; flex-direction: column; gap: 0.13rem; }
.inventory-lot-number { overflow: hidden; color: var(--dp-on-surface, #171b19); font-size: 0.8125rem; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.inventory-lot-coffee, .inventory-lot-meta, .inventory-lot-side > span { overflow: hidden; color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; line-height: 1.35; text-overflow: ellipsis; white-space: nowrap; }
.inventory-lot-side { align-items: flex-end; text-align: right; }
.inventory-lot-side > strong { color: var(--dp-on-surface, #171b19); font-size: 0.8125rem; font-variant-numeric: tabular-nums; white-space: nowrap; }
.inventory-lot-side .inventory-lot-status { max-width: 9rem; padding: 0.15rem 0.38rem; border-radius: 999px; color: var(--dp-on-surface-variant, #59615e); background: var(--dp-surface-container-low, #f5f6f5); font-size: 0.7rem; font-weight: 700; text-transform: capitalize; }
.inventory-empty { display: flex; min-height: 3rem; align-items: center; gap: 0.45rem; padding: 0.6rem; border: 1px dashed var(--dp-outline-variant, #d9ddda); border-radius: 0.5rem; color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; line-height: 1.4; }
.inventory-empty .material-symbols-outlined { flex: 0 0 auto; color: var(--dp-primary, #222); font-size: 17px; }
.inventory-panel-footer { display: flex; align-items: center; gap: 0.3rem; margin-top: auto; padding-top: 0.45rem; border-top: 1px solid var(--dp-outline-variant, #e2e5e4); color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; }
.inventory-panel-footer > span { display: inline-flex; align-items: center; gap: 0.25rem; }
.inventory-panel-footer .material-symbols-outlined { font-size: 14px; }

.cooperative-profile-page .cooperative-summary-grid > div {
  padding: 0.55rem 0.7rem;
}

.cooperative-profile-page .cooperative-summary-grid .mb-2 {
  margin-bottom: 0.2rem;
}

.cooperative-profile-page .cooperative-summary-grid {
  gap: 0.55rem;
}

.cooperative-profile-page .cooperative-summary-grid > div > p.text-2xl {
  margin: 0;
  font-size: 1.2rem;
  line-height: 1.3;
}

.cooperative-profile-page .cooperative-summary-grid > div > p:last-child {
  margin-top: 0.15rem;
  font-size: 0.67rem;
  line-height: 1.25;
}

.cooperative-stat-volumes {
  display: flex;
  min-height: 1.55rem;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.25rem 0.55rem;
  color: var(--dp-on-surface, #171b19);
  font-size: 0.95rem;
  font-weight: 800;
  line-height: 1.2;
  font-variant-numeric: tabular-nums;
}

.cooperative-stat-volume small {
  color: var(--dp-on-surface-variant, #68716d);
  font-size: 0.65rem;
  font-weight: 700;
}

.cooperative-stat-empty {
  min-height: 1.55rem;
  margin: 0;
  color: var(--dp-on-surface-variant, #68716d);
  font-size: 0.76rem;
  font-weight: 600;
  line-height: 1.2;
}

.cooperative-profile-page .cooperative-profile-header { min-width: 0; }

.cooperative-hero-top,
.cooperative-hero-identity,
.cooperative-hero-title-line,
.cooperative-hero-actions { display: flex; align-items: center; }
.cooperative-hero-top { justify-content: space-between; gap: 1rem; }
.cooperative-hero-identity { min-width: 0; gap: 0.875rem; }
.cooperative-hero-mark { display: grid; width: 2.75rem; height: 2.75rem; flex: 0 0 auto; place-items: center; border: 1px solid #e2e5e4; border-radius: 0.65rem; background: #f5f6f5; color: #252a28; }
.cooperative-hero-mark .material-symbols-outlined { font-size: 1.45rem; }
.cooperative-hero-title-wrap { min-width: 0; }
.cooperative-hero-eyebrow,
.cooperative-dialog-eyebrow { color: #69716e; font-size: 0.65rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; }
.cooperative-hero-title-line { flex-wrap: wrap; gap: 0.55rem; }
.cooperative-hero-title-line h1 { margin: 0; color: #171b19; font-size: 1.3rem; font-weight: 750; letter-spacing: -0.025em; line-height: 1.25; }
.cooperative-hero-status { padding: 0.2rem 0.5rem; border-radius: 999px; background: #edf4ef; color: #24543a; font-size: 0.66rem; font-weight: 700; text-transform: capitalize; }
.cooperative-hero-status.is-pending { background: #f5f0e5; color: #765d20; }
.cooperative-hero-reference { display: flex; flex-wrap: wrap; gap: 0.35rem 0.8rem; margin-top: 0.25rem; color: #68716d; font-size: 0.72rem; }
.cooperative-hero-reference span:first-child { color: #363d39; font-weight: 650; }
.cooperative-hero-actions { flex: 0 0 auto; gap: 0.5rem; }
.cooperative-hero-actions > button { white-space: nowrap; }
.cooperative-hero-details { display: flex; flex-wrap: wrap; align-items: stretch; gap: 0.5rem; margin-top: 0.9rem; padding-top: 0.75rem; border-top: 1px solid #eceeed; }
.cooperative-hero-detail { display: flex; min-width: 9rem; align-items: center; gap: 0.45rem; padding: 0.35rem 0.55rem; border-radius: 0.45rem; color: inherit; text-decoration: none; }
.cooperative-hero-detail > .material-symbols-outlined { color: #69716e; font-size: 1rem; }
.cooperative-hero-detail div { display: flex; min-width: 0; flex-direction: column; gap: 0.1rem; }
.cooperative-hero-detail small { color: #757d79; font-size: 0.62rem; line-height: 1.1; }
.cooperative-hero-detail strong { overflow-wrap: anywhere; color: #303733; font-size: 0.72rem; font-weight: 600; line-height: 1.25; }
.cooperative-hero-detail a:hover,
a.cooperative-hero-detail:hover { background: #f5f6f5; }
.cooperative-hero-varieties { flex: 1 1 14rem; }

.cooperative-profile-page .cooperative-profile-panels > div {
  padding: 0.75rem;
}

.cooperative-profile-page .cooperative-members-section table {
  min-width: 900px;
  table-layout: fixed;
}

.cooperative-members-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 1rem;
  border-bottom: 1px solid var(--dp-outline-variant, #e2e5e4);
}
.cooperative-members-heading h2 { margin: 0; line-height: 1.3; }
.cooperative-members-heading p { margin: 0.2rem 0 0; line-height: 1.4; }
.cooperative-members-total { flex: 0 0 auto; padding: 0.3rem 0.6rem; border: 1px solid var(--dp-outline-variant, #e2e5e4); border-radius: 999px; background: var(--dp-surface-container-low, #f6f7f6); color: var(--dp-on-surface-variant, #59615e); font-size: 0.75rem; font-weight: 700; }
.cooperative-members-section th { height: 2.85rem; padding-top: 0.65rem; padding-bottom: 0.65rem; font-size: 0.75rem; line-height: 1.25; vertical-align: middle; }
.cooperative-members-section td { height: 3.75rem; padding-top: 0.65rem; padding-bottom: 0.65rem; font-size: 0.8125rem; line-height: 1.35; vertical-align: middle; }
.cooperative-members-section th:nth-child(1) { width: 11%; }
.cooperative-members-section th:nth-child(2) { width: 20%; }
.cooperative-members-section th:nth-child(3) { width: 11%; }
.cooperative-members-section th:nth-child(4) { width: 12%; }
.cooperative-members-section th:nth-child(5) { width: 7%; }
.cooperative-members-section th:nth-child(6) { width: 12%; }
.cooperative-members-section th:nth-child(7) { width: 11%; }
.cooperative-members-section th:nth-child(8) { width: 9%; }
.cooperative-members-section th:nth-child(9) { width: 7%; }
.cooperative-members-section tbody tr:hover { background-color: var(--dp-surface-container-low, #f6f7f6); }
.cooperative-members-section .member-type-badge,
.cooperative-members-section .member-status-badge { display: inline-flex; max-width: 100%; align-items: center; justify-content: center; border-radius: 0.35rem; padding: 0.22rem 0.45rem; font-size: 0.7rem; line-height: 1.2; white-space: nowrap; }
.cooperative-members-section .member-type-badge { background: var(--dp-surface-container, #eef0ef); color: var(--dp-on-surface-variant, #59615e); }
.cooperative-members-section .member-status-badge { font-weight: 700; }

@media (max-width: 640px) {
  .cooperative-members-header { padding: 0.85rem; }
  .cooperative-members-header { align-items: flex-start; flex-direction: column; }
}

@media (max-width: 767px) {
  .cooperative-profile-page {
    margin-top: -8px;
  }

  .cooperative-profile-page .cooperative-profile-header { padding: 0.85rem; }
  .cooperative-hero-top { align-items: flex-start; flex-direction: column; }
  .cooperative-hero-actions { width: 100%; flex-wrap: wrap; }
  .cooperative-hero-actions > button { flex: 1 1 auto; justify-content: center; }
  .cooperative-hero-details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .cooperative-hero-detail { min-width: 0; padding-inline: 0.25rem; }

  .cooperative-profile-page .cooperative-summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

.cooperative-member-dialog.el-dialog { overflow: hidden; padding: 0; border: 1px solid #e2e5e4; border-radius: 0.75rem; color: var(--dp-on-surface, #121516); box-shadow: 0 18px 50px rgb(20 26 23 / 0.18); }
.cooperative-member-dialog .el-dialog__header { margin: 0; padding: 0; border-bottom: 1px solid #eceeed; }
.cooperative-member-dialog .el-dialog__body { max-height: min(68vh, 680px); overflow-y: auto; padding: 1rem 1.25rem; }
.cooperative-member-dialog .el-dialog__footer { padding: 0 1.25rem 1rem; }
.cooperative-dialog-header { display: flex; align-items: center; gap: 0.8rem; padding: 1rem 1.25rem; }
.cooperative-dialog-icon { display: grid; width: 2.4rem; height: 2.4rem; flex: 0 0 auto; place-items: center; border: 1px solid #e2e5e4; border-radius: 0.6rem; background: #f5f6f5; color: #252a28; font-size: 1.1rem; }
.cooperative-dialog-heading { min-width: 0; flex: 1; }
.cooperative-dialog-heading h2 { margin: 0.1rem 0 0; color: #171b19; font-size: 1rem; font-weight: 700; line-height: 1.3; }
.cooperative-dialog-heading p { margin: 0.2rem 0 0; color: #68716d; font-size: 0.75rem; line-height: 1.4; }
.cooperative-member-dialog .cooperative-dialog-close { color: #59615d; }
.cooperative-member-dialog .cooperative-dialog-close:hover { background: #f1f3f2; color: #171b19; }

.cooperative-member-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.member-form-section {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.member-form-section h3 {
  margin: 0;
  padding-bottom: 0.45rem;
  border-bottom: 1px solid var(--dp-outline-variant, #e5e7eb);
  color: var(--dp-on-surface, #121516);
  font-size: 0.8rem;
  font-weight: 700;
}

.member-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem 1rem;
}

.member-form-field {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.35rem;
}

.member-form-field--full {
  grid-column: 1 / -1;
}

.member-form-field label {
  color: var(--dp-on-surface-variant, #4b5457);
  font-size: 0.75rem;
  font-weight: 600;
}

.member-form-field label span {
  color: var(--dp-outline, #6f7677);
  font-weight: 400;
}

.member-form-field > .el-input,
.member-form-field > .el-select,
.member-form-field > .el-date-editor { width: 100%; }
.member-field-hint { margin: 0.2rem 0 0; color: var(--dp-on-surface-variant, #59615e); font-size: 0.72rem; line-height: 1.45; }
.member-details-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.8rem 1.1rem; }
.member-details-grid > div { min-width: 0; padding-bottom: 0.6rem; border-bottom: 1px solid var(--dp-outline-variant, #e5e7eb); }
.member-details-grid .member-details-grid__full { grid-column: 1 / -1; }
.member-details-grid dt { color: var(--dp-on-surface-variant, #59615e); font-size: 0.7rem; font-weight: 600; }
.member-details-grid dd { margin: 0.2rem 0 0; color: var(--dp-on-surface, #121516); font-size: 0.82rem; font-weight: 600; overflow-wrap: anywhere; }
.cooperative-member-dialog { --el-color-primary: #000; --el-color-primary-rgb: 0, 0, 0; --el-border-radius-base: 6px; }
.cooperative-member-dialog .el-input__wrapper,
.cooperative-member-dialog .el-select__wrapper,
.cooperative-member-dialog .el-textarea__inner { min-height: 36px; box-shadow: 0 0 0 1px #dfe3e1 inset; }
.cooperative-member-dialog .el-input__wrapper:hover,
.cooperative-member-dialog .el-select__wrapper:hover,
.cooperative-member-dialog .el-textarea__inner:hover { box-shadow: 0 0 0 1px #aeb6b2 inset; }
.cooperative-member-dialog .el-input__wrapper.is-focus,
.cooperative-member-dialog .el-select__wrapper.is-focused,
.cooperative-member-dialog .el-textarea__inner:focus { box-shadow: 0 0 0 1px #171b19 inset; }
.cooperative-member-dialog .el-textarea__inner { min-height: 76px; padding: 0.55rem 0.7rem; resize: vertical; }
.cooperative-member-dialog .is-disabled .el-input__wrapper,
.cooperative-member-dialog .is-disabled .el-select__wrapper { background: #f5f6f5; }

.member-field-error {
  margin: 0.15rem 0 0;
  font-size: 0.72rem;
  line-height: 1.4;
}

.member-field-error {
  color: var(--dp-error, #b42318);
}

.cooperative-member-dialog .member-control--error .el-input__wrapper,
.cooperative-member-dialog .member-control--error .el-select__wrapper,
.cooperative-member-dialog .member-control--error .el-textarea__inner,
.cooperative-member-dialog .member-control--error.el-input .el-input__wrapper,
.cooperative-member-dialog .member-control--error.el-select .el-select__wrapper,
.cooperative-member-dialog .member-control--error.el-date-editor .el-input__wrapper {
  box-shadow: 0 0 0 1.5px #c2413b inset !important;
}

.cooperative-member-dialog .member-control--error .el-input__wrapper.is-focus,
.cooperative-member-dialog .member-control--error .el-select__wrapper.is-focused,
.cooperative-member-dialog .member-control--error .el-textarea__inner:focus {
  box-shadow: 0 0 0 1.5px #c2413b inset !important;
}

.member-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  justify-content: flex-end;
  padding-top: 0.85rem;
  border-top: 0;
}

@media (max-width: 640px) {
  .member-form-grid {
    grid-template-columns: minmax(0, 1fr);
  }

  .member-form-field--full {
    grid-column: auto;
  }

  .member-form-actions {
    flex-wrap: wrap;
  }

  .member-form-actions .el-button {
    flex: 1 1 auto;
  }

  .cooperative-member-dialog .el-dialog__body { max-height: 65vh; padding: 0.9rem; }
  .cooperative-member-dialog .el-dialog__footer { padding: 0 0.9rem 0.9rem; }
  .cooperative-dialog-header { padding: 0.85rem 0.9rem; }
  .member-details-grid { grid-template-columns: minmax(0, 1fr); }
  .member-details-grid .member-details-grid__full { grid-column: auto; }
}
</style>
