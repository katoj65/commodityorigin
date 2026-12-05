<script setup>
import { ref, computed, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ElMessage } from 'element-plus';
import {
    User, Plus, CircleCheckFilled, Warning,
    Location, Connection, DocumentChecked, Edit,
    Phone, Postcard, Message, OfficeBuilding, Calendar,
    Crop, MapLocation, Box, DataAnalysis,
    Compass, Tickets, ArrowRight,
    Close, Check,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    farmer: { type: Object, required: true },
    cooperatives: { type: Array, default: () => [] },
    canCreateFarm: { type: Boolean, default: false },
});

const emit = defineEmits(['open-create-farm']);

/* ── Dummy farm plots fallback when farmer.farms is empty ──────────── */
const dummyFarms = [
    {
        id: 1,
        name: 'Kiziba Homestead Plot A',
        village: 'Kiziba, Kabonera',
        district: 'Masaka',
        coffee_variety: 'Robusta (Elite Clonal)',
        acreage: 3.40,
        latitude: '-0.3412',
        longitude: '31.7361',
        eudr_compliant: true,
        polygon: true,
    },
    {
        id: 2,
        name: 'Nabugabo Ridge Block B',
        village: 'Bukakata',
        district: 'Masaka',
        coffee_variety: 'Robusta (Kiboko)',
        acreage: 2.15,
        latitude: '-0.3685',
        longitude: '31.8842',
        eudr_compliant: true,
        polygon: true,
    },
    {
        id: 3,
        name: 'Kyabakuza Valley Extension',
        village: 'Kyabakuza',
        district: 'Masaka',
        coffee_variety: 'Robusta (Screen 18)',
        acreage: 1.80,
        latitude: '-0.3294',
        longitude: '31.7108',
        eudr_compliant: false,
        polygon: false,
    },
];

const farms = computed(() =>
    props.farmer.farms?.length ? props.farmer.farms : dummyFarms
);

const deliveries = computed(() => props.farmer.deliveries ?? props.farmer.batches ?? []);

const profileImageUrl = computed(() =>
    props.farmer.avatar_url
    ?? props.farmer.photo_url
    ?? props.farmer.profile_photo_url
    ?? props.farmer.image_url
    ?? ''
);

const cooperativeName = computed(() => {
    if (props.farmer.cooperative?.name) {
        return props.farmer.cooperative.name;
    }
    const match = props.cooperatives.find((c) => c.id === props.farmer.cooperative_id);
    return match?.name ?? 'Independent Producer';
});

const totalAcreage = computed(() => {
    if (props.farmer.total_acreage != null) {
        return Number(props.farmer.total_acreage).toFixed(2);
    }
    const sum = farms.value.reduce((acc, farm) => acc + Number(farm.acreage ?? farm.size_acres ?? 0), 0);
    return sum.toFixed(2);
});

const mappedFarmsCount = computed(() =>
    farms.value.filter((f) => Boolean(f.polygon || f.geojson || f.eudr_compliant || f.latitude)).length
);

const eudrReadinessPct = computed(() => {
    if (!farms.value.length) {
        return props.farmer.verification_status === 'verified' ? 100 : 0;
    }
    return Math.round((mappedFarmsCount.value / farms.value.length) * 100);
});

const totalDeliveredKg = computed(() =>
    deliveries.value.reduce((acc, item) => acc + Number(item.weight_kg ?? item.quantity_kg ?? 0), 0)
);

const locationLabel = computed(() =>
    [props.farmer.village, props.farmer.subcounty, props.farmer.district, props.farmer.region]
        .filter(Boolean)
        .join(', ') || '—'
);

const activeTab = ref('farms');

/* ── Edit Farmer Profile Dialog ────────────────────────────────────── */
const editDialogVisible = ref(false);

const editForm = useForm({
    first_name: props.farmer.first_name ?? '',
    middle_name: props.farmer.middle_name ?? '',
    last_name: props.farmer.last_name ?? '',
    tel: props.farmer.tel ?? '',
    email: props.farmer.email ?? '',
    national_id: props.farmer.national_id ?? '',
    gender: props.farmer.gender ?? '',
    date_of_birth: props.farmer.date_of_birth ?? '',
    country: props.farmer.country ?? '',
    region: props.farmer.region ?? '',
    district: props.farmer.district ?? '',
    county: props.farmer.county ?? '',
    subcounty: props.farmer.subcounty ?? '',
    parish: props.farmer.parish ?? '',
    village: props.farmer.village ?? '',
    cooperative_id: props.farmer.cooperative_id ?? null,
    status: props.farmer.status ?? 'active',
    verification_status: props.farmer.verification_status ?? 'pending',
});

const ugandaRegions = ['Central', 'Eastern', 'Western', 'Northern'];

watch(() => props.farmer, (updated) => {
    editForm.first_name = updated.first_name ?? '';
    editForm.middle_name = updated.middle_name ?? '';
    editForm.last_name = updated.last_name ?? '';
    editForm.tel = updated.tel ?? '';
    editForm.email = updated.email ?? '';
    editForm.national_id = updated.national_id ?? '';
    editForm.gender = updated.gender ?? '';
    editForm.date_of_birth = updated.date_of_birth ?? '';
    editForm.country = updated.country ?? '';
    editForm.region = updated.region ?? '';
    editForm.district = updated.district ?? '';
    editForm.county = updated.county ?? '';
    editForm.subcounty = updated.subcounty ?? '';
    editForm.parish = updated.parish ?? '';
    editForm.village = updated.village ?? '';
    editForm.cooperative_id = updated.cooperative_id ?? null;
    editForm.status = updated.status ?? 'active';
    editForm.verification_status = updated.verification_status ?? 'pending';
}, { deep: true });

function openEditDialog() {
    editForm.clearErrors();
    editDialogVisible.value = true;
}

function submitEditFarmer() {
    editForm
        .transform((data) => ({
            ...data,
            _method: 'PATCH',
        }))
        .post(route('farmer.update', props.farmer.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                editDialogVisible.value = false;
                ElMessage.success('Farmer profile updated.');
                router.reload({ only: ['farmer'] });
            },
            onError: () => {
                ElMessage.error('Please review the highlighted fields.');
            },
        });
}

function viewFarm(farm) {
    router.visit(route('farms.show', farm.id));
}

function handleAddFarm() {
    emit('open-create-farm', props.farmer);
    ElMessage.info('Open Create Farm modal.');
}

function formatNumber(val) {
    return Number(val || 0).toLocaleString();
}
</script>

<template>
    <MainLayout :title="farmer.full_name || 'Farmer Profile'">
        <Head :title="`${farmer.full_name || 'Farmer'} · Profile`" />

        <!-- FLUSH EDGE-TO-EDGE EDIT FARMER DIALOG -->
        <el-dialog
            v-model="editDialogVisible"
            width="680px"
            align-center
            destroy-on-close
            class="fp-edit-dialog"
            style="--el-dialog-padding-primary: 0px;"
            :show-close="false"
        >
            <template #header="{ close }">
                <div class="fp-dlg-head">
                    <div class="fp-dlg-head__left">
                        <span class="fp-dlg-head__icon">
                            <el-icon :size="18"><Edit /></el-icon>
                        </span>
                        <div>
                            <div class="fp-dlg-title-row">
                                <h3 class="fp-dlg-title">Edit Farmer Profile</h3>
                                <span class="mkt-tag-mini">
                                    {{ farmer.farmer_number ?? farmer.code ?? `FRM-${farmer.id}` }}
                                </span>
                            </div>
                            <p class="dp-caption mkt-muted">
                                Update producer KYC records, cooperative assignment, and EUDR verification status.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="fp-dlg-close"
                        aria-label="Close dialog"
                        @click="close"
                    >
                        <el-icon :size="16"><Close /></el-icon>
                    </button>
                </div>
            </template>

            <el-form
                label-position="top"
                class="fp-dlg-form"
                @submit.prevent="submitEditFarmer"
            >
                <!-- Section 1: Identity & KYC -->
                <div class="fp-dlg-section">
                    <div class="fp-dlg-section__title">
                        <el-icon :size="14"><Postcard /></el-icon>
                        <span>Identity & KYC Verification</span>
                    </div>
                    <div class="fp-form-grid">
                        <el-form-item
                            label="First Name"
                            :error="editForm.errors.first_name"
                            required
                            class="fp-col-span-2"
                        >
                            <el-input
                                v-model="editForm.first_name"
                                placeholder="e.g. Joshua"
                                :prefix-icon="User"
                            />
                        </el-form-item>

                        <el-form-item
                            label="Middle Name"
                            :error="editForm.errors.middle_name"
                        >
                            <el-input
                                v-model="editForm.middle_name"
                                placeholder="e.g. Wasswa"
                                :prefix-icon="User"
                            />
                        </el-form-item>

                        <el-form-item
                            label="Last Name"
                            :error="editForm.errors.last_name"
                            required
                            class="fp-col-span-2"
                        >
                            <el-input
                                v-model="editForm.last_name"
                                placeholder="e.g. Kato"
                                :prefix-icon="User"
                            />
                        </el-form-item>

                        <el-form-item label="Telephone" :error="editForm.errors.tel" required>
                            <el-input
                                v-model="editForm.tel"
                                type="tel"
                                placeholder="+256 7XX XXX XXX"
                                :prefix-icon="Phone"
                            />
                        </el-form-item>

                        <el-form-item label="Email Address" :error="editForm.errors.email">
                            <el-input
                                v-model="editForm.email"
                                type="email"
                                placeholder="farmer@example.com"
                                :prefix-icon="Message"
                            />
                        </el-form-item>

                        <el-form-item label="National ID (NIN)" :error="editForm.errors.national_id">
                            <el-input
                                v-model="editForm.national_id"
                                placeholder="CFXXXXXXXXXXXX"
                                :prefix-icon="Postcard"
                            />
                        </el-form-item>

                        <el-form-item label="Gender" :error="editForm.errors.gender">
                            <el-select
                                v-model="editForm.gender"
                                placeholder="Select gender"
                                clearable
                                style="width: 100%"
                            >
                                <el-option label="Female" value="female" />
                                <el-option label="Male" value="male" />
                            </el-select>
                        </el-form-item>

                        <el-form-item label="Date of Birth" :error="editForm.errors.date_of_birth">
                            <el-date-picker
                                v-model="editForm.date_of_birth"
                                type="date"
                                value-format="YYYY-MM-DD"
                                placeholder="YYYY-MM-DD"
                                style="width: 100%"
                            />
                        </el-form-item>
                    </div>
                </div>

                <!-- Section 2: Cooperative & Account -->
                <div class="fp-dlg-section">
                    <div class="fp-dlg-section__title">
                        <el-icon :size="14"><OfficeBuilding /></el-icon>
                        <span>Cooperative & Account</span>
                    </div>
                    <div class="fp-form-grid">
                        <el-form-item label="Affiliated Cooperative" :error="editForm.errors.cooperative_id">
                            <el-select
                                v-model="editForm.cooperative_id"
                                placeholder="Independent Producer"
                                clearable
                                filterable
                                style="width: 100%"
                            >
                                <el-option
                                    v-for="coop in cooperatives"
                                    :key="coop.id"
                                    :label="coop.name"
                                    :value="coop.id"
                                />
                            </el-select>
                        </el-form-item>

                        <el-form-item label="Account Status" :error="editForm.errors.status">
                            <el-select v-model="editForm.status" style="width: 100%">
                                <el-option label="Active" value="active" />
                                <el-option label="Inactive" value="inactive" />
                                <el-option label="Suspended" value="suspended" />
                            </el-select>
                        </el-form-item>

                        <el-form-item label="EUDR / KYC Verification" :error="editForm.errors.verification_status">
                            <el-select v-model="editForm.verification_status" style="width: 100%">
                                <el-option label="Verified" value="verified" />
                                <el-option label="Pending Review" value="pending" />
                                <el-option label="Rejected" value="rejected" />
                            </el-select>
                        </el-form-item>
                    </div>
                </div>

                <!-- Section 3: Administrative Location -->
                <div class="fp-dlg-section fp-dlg-section--last">
                    <div class="fp-dlg-section__title">
                        <el-icon :size="14"><Location /></el-icon>
                        <span>Origin Location</span>
                    </div>
                    <div class="fp-form-grid">
                        <el-form-item label="Country" :error="editForm.errors.country">
                            <el-input v-model="editForm.country" placeholder="e.g. Uganda" />
                        </el-form-item>

                        <el-form-item label="Region" :error="editForm.errors.region">
                            <el-select
                                v-model="editForm.region"
                                placeholder="Select region"
                                filterable
                                allow-create
                                clearable
                                style="width: 100%"
                            >
                                <el-option
                                    v-for="reg in ugandaRegions"
                                    :key="reg"
                                    :label="reg"
                                    :value="reg"
                                />
                            </el-select>
                        </el-form-item>

                        <el-form-item label="District" :error="editForm.errors.district">
                            <el-input v-model="editForm.district" placeholder="e.g. Masaka" />
                        </el-form-item>

                        <el-form-item label="County" :error="editForm.errors.county">
                            <el-input v-model="editForm.county" placeholder="e.g. Bungokho" />
                        </el-form-item>

                        <el-form-item label="Sub-County" :error="editForm.errors.subcounty">
                            <el-input v-model="editForm.subcounty" placeholder="e.g. Kabonera" />
                        </el-form-item>

                        <el-form-item label="Parish" :error="editForm.errors.parish">
                            <el-input v-model="editForm.parish" placeholder="e.g. Bumwoni" />
                        </el-form-item>

                        <el-form-item label="Village" :error="editForm.errors.village">
                            <el-input v-model="editForm.village" placeholder="e.g. Kiziba" />
                        </el-form-item>
                    </div>
                </div>
            </el-form>

            <template #footer>
                <div class="fp-dialog-footer">
                    <span class="dp-caption mkt-muted">
                        {{ editForm.isDirty ? 'Unsaved changes' : 'All changes synced' }}
                    </span>
                    <div class="fp-dialog-footer__actions">
                        <button
                            type="button"
                            class="mkt-btn mkt-btn--muted"
                            :disabled="editForm.processing"
                            @click="editDialogVisible = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            class="mkt-btn mkt-btn--primary"
                            :disabled="editForm.processing"
                            @click="submitEditFarmer"
                        >
                            <el-icon :size="14"><Check /></el-icon>
                            <span>{{ editForm.processing ? 'Saving...' : 'Save Profile' }}</span>
                        </button>
                    </div>
                </div>
            </template>
        </el-dialog>

        <div class="fp-stack">
            <!-- 1. BORDERLESS PROFILE HERO HEADER -->
            <section class="mkt-hero">
                <div class="mkt-hero__top">
                    <div class="fp-identity">
                        <div class="fp-avatar-ring">
                            <el-avatar :size="58" :src="profileImageUrl" class="fp-avatar-img">
                                <el-icon :size="26"><User /></el-icon>
                            </el-avatar>
                        </div>
                        <div class="fp-identity__meta">
                            <div class="mkt-title-row">
                                <h1 class="fp-hero-title">{{ farmer.full_name }}</h1>
                                <span
                                    class="mkt-tag-mini"
                                    :class="`mkt-tag-mini--${farmer.status === 'active' ? 'primary' : 'secondary'}`"
                                >
                                    <el-icon :size="11"><CircleCheckFilled /></el-icon>
                                    {{ farmer.status ?? 'active' }}
                                </span>
                                <span
                                    class="mkt-tag-mini"
                                    :class="`mkt-tag-mini--${farmer.verification_status === 'verified' ? 'primary' : 'secondary'}`"
                                >
                                    <el-icon :size="11">
                                        <CircleCheckFilled v-if="farmer.verification_status === 'verified'" />
                                        <Warning v-else />
                                    </el-icon>
                                    {{ farmer.verification_status ?? 'pending' }}
                                </span>
                            </div>
                            <p class="fp-hero-sub mkt-muted">
                                <span class="mkt-flex-icon">
                                    <el-icon :size="14"><OfficeBuilding /></el-icon>
                                    {{ cooperativeName }}
                                </span>
                                <span class="fp-dot">•</span>
                                <span class="mkt-flex-icon">
                                    <el-icon :size="14"><Location /></el-icon>
                                    {{ [farmer.district, farmer.region].filter(Boolean).join(', ') || 'Uganda' }}
                                </span>
                            </p>
                        </div>
                    </div>

                    <div class="mkt-hero__actions">
                        <button type="button" class="mkt-btn mkt-btn--muted" @click="openEditDialog">
                            <el-icon :size="15"><Edit /></el-icon>
                            <span>Edit Profile</span>
                        </button>
                        <button
                            v-if="canCreateFarm"
                            type="button"
                            class="mkt-btn mkt-btn--primary"
                            @click="handleAddFarm"
                        >
                            <el-icon :size="15"><Plus /></el-icon>
                            <span>Register Farm Plot</span>
                        </button>
                    </div>
                </div>

                <div class="mkt-status-line">
                    <div class="mkt-status-line__left">
                        <span class="mkt-flex-icon mkt-strong mkt-icon--primary">
                            <el-icon :size="15"><DocumentChecked /></el-icon>
                            Origin Passport
                        </span>
                        <span class="fp-divider" />
                        <span class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><Tickets /></el-icon>
                            Farmer ID: <strong class="mkt-on">{{ farmer.farmer_number ?? farmer.code ?? `FRM-${farmer.id}` }}</strong>
                        </span>
                        <span class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><Phone /></el-icon>
                            Phone: <strong class="mkt-on">{{ farmer.tel ?? '—' }}</strong>
                        </span>
                        <span class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><Postcard /></el-icon>
                            National ID: <strong class="mkt-on">{{ farmer.national_id ?? farmer.nin ?? '—' }}</strong>
                        </span>
                    </div>
                    <div class="mkt-status-line__right">
                        <span
                            class="mkt-tag-mini"
                            :class="eudrReadinessPct === 100 ? 'mkt-tag-mini--primary' : 'mkt-tag-mini--secondary'"
                        >
                            <el-icon :size="11">
                                <CircleCheckFilled v-if="eudrReadinessPct === 100" />
                                <Warning v-else />
                            </el-icon>
                            {{ eudrReadinessPct === 100 ? 'EUDR Polygon Ready' : 'Polygon Verification Pending' }}
                        </span>
                    </div>
                </div>

                <!-- 2. KPI SUMMARY STRIP -->
                <div class="mkt-decision-grid">
                    <div class="mkt-decision">
                        <div class="fp-kpi-head">
                            <span class="dp-caption mkt-muted">Registered Farms</span>
                            <span class="fp-kpi-icon fp-kpi-icon--primary">
                                <el-icon :size="15"><MapLocation /></el-icon>
                            </span>
                        </div>
                        <div class="fp-kpi-value mkt-strong">{{ farms.length }} Plots</div>
                        <div class="mkt-decision__foot">
                            <span class="dp-caption mkt-muted mkt-flex-icon">
                                <el-icon :size="12"><Compass /></el-icon>
                                Geo-tagged
                            </span>
                            <span class="mkt-tag-mini mkt-tag-mini--primary">{{ mappedFarmsCount }}/{{ farms.length }}</span>
                        </div>
                    </div>

                    <div class="mkt-decision">
                        <div class="fp-kpi-head">
                            <span class="dp-caption mkt-muted">Total Farm Area</span>
                            <span class="fp-kpi-icon fp-kpi-icon--primary">
                                <el-icon :size="15"><Crop /></el-icon>
                            </span>
                        </div>
                        <div class="fp-kpi-value mkt-strong">{{ totalAcreage }} Acres</div>
                        <div class="mkt-decision__foot">
                            <span class="dp-caption mkt-muted">Est. Hectares</span>
                            <span class="dp-caption mkt-strong">{{ (Number(totalAcreage) * 0.4047).toFixed(2) }} ha</span>
                        </div>
                    </div>

                    <div class="mkt-decision">
                        <div class="fp-kpi-head">
                            <span class="dp-caption mkt-muted">EUDR Compliance</span>
                            <span
                                class="fp-kpi-icon"
                                :class="eudrReadinessPct === 100 ? 'fp-kpi-icon--primary' : 'fp-kpi-icon--secondary'"
                            >
                                <el-icon :size="15"><DataAnalysis /></el-icon>
                            </span>
                        </div>
                        <div class="fp-kpi-value mkt-strong">{{ eudrReadinessPct }}%</div>
                        <div class="mkt-decision__foot">
                            <span class="dp-caption mkt-muted">Deforestation Check</span>
                            <span
                                class="mkt-tag-mini"
                                :class="eudrReadinessPct === 100 ? 'mkt-tag-mini--primary' : 'mkt-tag-mini--secondary'"
                            >
                                {{ eudrReadinessPct === 100 ? 'Cleared' : 'Action Needed' }}
                            </span>
                        </div>
                    </div>

                    <div class="mkt-decision">
                        <div class="fp-kpi-head">
                            <span class="dp-caption mkt-muted">Traceable Deliveries</span>
                            <span class="fp-kpi-icon fp-kpi-icon--primary">
                                <el-icon :size="15"><Box /></el-icon>
                            </span>
                        </div>
                        <div class="fp-kpi-value mkt-strong">{{ formatNumber(totalDeliveredKg) }} kg</div>
                        <div class="mkt-decision__foot">
                            <span class="dp-caption mkt-muted">Recorded Lots</span>
                            <span class="dp-caption mkt-strong">{{ deliveries.length }} Batches</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. PRODUCER METADATA + FARMS / DELIVERIES -->
            <div class="mkt-grid-12">
                <!-- Left Column: Farmer Details & Compliance -->
                <section class="mkt-card mkt-col-4">
                    <div>
                        <div class="mkt-card__head fp-card-header">
                            <div class="fp-header-with-icon">
                                <span class="fp-header-icon">
                                    <el-icon :size="16"><User /></el-icon>
                                </span>
                                <div>
                                    <h2 class="fp-section-title mkt-strong">Producer Details</h2>
                                    <p class="dp-caption mkt-muted">KYC, cooperative membership & geolocation</p>
                                </div>
                            </div>
                        </div>

                        <div class="fp-detail-list">
                            <div class="fp-detail-row">
                                <span class="dp-caption mkt-muted mkt-flex-icon">
                                    <el-icon :size="14"><User /></el-icon>
                                    Full Name
                                </span>
                                <span class="dp-caption mkt-strong">{{ farmer.full_name }}</span>
                            </div>
                            <div class="fp-detail-row">
                                <span class="dp-caption mkt-muted mkt-flex-icon">
                                    <el-icon :size="14"><Phone /></el-icon>
                                    Phone Number
                                </span>
                                <span class="dp-caption mkt-strong">{{ farmer.tel ?? '—' }}</span>
                            </div>
                            <div class="fp-detail-row">
                                <span class="dp-caption mkt-muted mkt-flex-icon">
                                    <el-icon :size="14"><OfficeBuilding /></el-icon>
                                    Cooperative
                                </span>
                                <span class="mkt-tag-mini">{{ cooperativeName }}</span>
                            </div>
                            <div class="fp-detail-row">
                                <span class="dp-caption mkt-muted mkt-flex-icon">
                                    <el-icon :size="14"><Calendar /></el-icon>
                                    Gender / DOB
                                </span>
                                <span class="dp-caption mkt-strong">
                                    {{ [farmer.gender, farmer.date_of_birth].filter(Boolean).join(' · ') || '—' }}
                                </span>
                            </div>
                            <div class="fp-detail-row">
                                <span class="dp-caption mkt-muted mkt-flex-icon">
                                    <el-icon :size="14"><Crop /></el-icon>
                                    Primary Variety
                                </span>
                                <span class="dp-caption mkt-strong">{{ farmer.primary_variety ?? farmer.coffee_variety ?? 'Robusta / Arabica' }}</span>
                            </div>
                            <div class="fp-detail-row">
                                <span class="dp-caption mkt-muted mkt-flex-icon">
                                    <el-icon :size="14"><Location /></el-icon>
                                    Location
                                </span>
                                <span class="dp-caption mkt-strong fp-right-wrap">{{ locationLabel }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mkt-note-box">
                        <div class="mkt-note-box__row">
                            <span class="mkt-flex-icon dp-caption mkt-strong">
                                <el-icon :size="15" :class="farmer.verification_status === 'verified' ? 'mkt-icon--primary' : 'mkt-icon--secondary'">
                                    <CircleCheckFilled v-if="farmer.verification_status === 'verified'" />
                                    <Warning v-else />
                                </el-icon>
                                Due Diligence Status
                            </span>
                            <span
                                class="mkt-tag-mini"
                                :class="`mkt-tag-mini--${farmer.verification_status === 'verified' ? 'primary' : 'secondary'}`"
                            >
                                {{ farmer.verification_status ?? 'pending' }}
                            </span>
                        </div>
                        <div class="fp-progress-track">
                            <div
                                class="fp-progress-fill"
                                :style="{ width: `${eudrReadinessPct}%` }"
                            />
                        </div>
                        <p class="dp-caption mkt-muted">
                            All farm polygons must be mapped and verified against Dec 31, 2020 baseline satellite imagery prior to EU lot aggregation.
                        </p>
                    </div>
                </section>

                <!-- Right Column: Farms & Deliveries -->
                <section class="mkt-card mkt-col-8">
                    <div class="fp-card-body">
                        <div class="mkt-card__head fp-card-header">
                            <div class="fp-header-with-icon">
                                <span class="fp-header-icon">
                                    <el-icon :size="16">
                                        <MapLocation v-if="activeTab === 'farms'" />
                                        <Box v-else />
                                    </el-icon>
                                </span>
                                <div>
                                    <h2 class="fp-section-title mkt-strong">
                                        {{ activeTab === 'farms' ? 'Registered Farm Plots' : 'Harvest & Delivery Ledger' }}
                                    </h2>
                                    <p class="dp-caption mkt-muted">
                                        {{ activeTab === 'farms'
                                            ? 'Click any plot to open full polygon map & farm records'
                                            : 'Origin intake records linked to traceability batches and lots' }}
                                    </p>
                                </div>
                            </div>

                            <div class="mkt-toggle-group">
                                <button
                                    type="button"
                                    class="mkt-toggle mkt-flex-icon"
                                    :class="{ 'mkt-toggle--active': activeTab === 'farms' }"
                                    @click="activeTab = 'farms'"
                                >
                                    <el-icon :size="13"><MapLocation /></el-icon>
                                    <span>Plots ({{ farms.length }})</span>
                                </button>
                                <button
                                    type="button"
                                    class="mkt-toggle mkt-flex-icon"
                                    :class="{ 'mkt-toggle--active': activeTab === 'deliveries' }"
                                    @click="activeTab = 'deliveries'"
                                >
                                    <el-icon :size="13"><Box /></el-icon>
                                    <span>Deliveries ({{ deliveries.length }})</span>
                                </button>
                            </div>
                        </div>

                        <!-- TAB 1: FARM PLOTS -->
                        <div v-if="activeTab === 'farms'" class="mkt-table-wrap">
                            <table class="mkt-table mkt-table--compact">
                                <thead>
                                    <tr>
                                        <th>Plot & Variety</th>
                                        <th>Area & Coordinates</th>
                                        <th class="mkt-right">EUDR Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="farm in farms"
                                        :key="farm.id"
                                        role="button"
                                        tabindex="0"
                                        class="fp-clickable-row"
                                        @click="viewFarm(farm)"
                                        @keydown.enter.prevent="viewFarm(farm)"
                                    >
                                        <td>
                                            <div class="fp-plot-cell">
                                                <span class="fp-plot-badge">
                                                    <el-icon :size="14"><MapLocation /></el-icon>
                                                </span>
                                                <div class="fp-plot-info">
                                                    <div class="mkt-strong fp-plot-name">{{ farm.name ?? `Plot #${farm.id}` }}</div>
                                                    <div class="fp-sub-meta">
                                                        <span class="dp-caption mkt-muted">{{ farm.village ?? farm.district ?? '—' }}</span>
                                                        <span class="fp-dot">•</span>
                                                        <span class="mkt-tag-mini">
                                                            <el-icon :size="10"><Crop /></el-icon>
                                                            {{ farm.coffee_variety ?? farm.variety ?? 'Robusta' }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="mkt-strong fp-nowrap">
                                                {{ Number(farm.acreage ?? farm.size_acres ?? 0).toFixed(2) }} Acres
                                            </div>
                                            <div class="dp-caption mkt-muted mkt-flex-icon fp-nowrap">
                                                <el-icon :size="12"><Compass /></el-icon>
                                                <span>{{ farm.latitude && farm.longitude ? `${farm.latitude}, ${farm.longitude}` : 'Polygon Attached' }}</span>
                                            </div>
                                        </td>
                                        <td class="mkt-right">
                                            <div class="fp-status-action">
                                                <span
                                                    class="mkt-tag-mini"
                                                    :class="`mkt-tag-mini--${farm.eudr_compliant || farm.polygon ? 'primary' : 'secondary'}`"
                                                >
                                                    <el-icon :size="11">
                                                        <CircleCheckFilled v-if="farm.eudr_compliant || farm.polygon" />
                                                        <Warning v-else />
                                                    </el-icon>
                                                    {{ farm.eudr_compliant || farm.polygon ? 'Polygon Verified' : 'Unmapped' }}
                                                </span>
                                                <el-icon :size="14" class="fp-row-arrow"><ArrowRight /></el-icon>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- TAB 2: DELIVERIES -->
                        <div v-else class="mkt-table-wrap">
                            <table class="mkt-table mkt-table--compact">
                                <thead>
                                    <tr>
                                        <th>Batch & Processing</th>
                                        <th>Weight & Date</th>
                                        <th class="mkt-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="!deliveries.length">
                                        <td colspan="3" class="mkt-center dp-caption mkt-muted">
                                            No harvest deliveries recorded for this farmer.
                                        </td>
                                    </tr>
                                    <tr v-for="delivery in deliveries" :key="delivery.id">
                                        <td>
                                            <div class="fp-plot-cell">
                                                <span class="fp-plot-badge">
                                                    <el-icon :size="14"><Box /></el-icon>
                                                </span>
                                                <div class="fp-plot-info">
                                                    <div class="mkt-strong">{{ delivery.batch_number ?? delivery.reference ?? `DEL-${delivery.id}` }}</div>
                                                    <div class="fp-sub-meta">
                                                        <span class="dp-caption mkt-muted">{{ delivery.lot_number ?? 'Unassigned Lot' }}</span>
                                                        <span class="fp-dot">•</span>
                                                        <span class="mkt-tag-mini">{{ delivery.coffee_form ?? delivery.process_type ?? 'Kiboko / Cherry' }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="mkt-strong fp-nowrap">{{ formatNumber(delivery.weight_kg ?? delivery.quantity_kg) }} kg</div>
                                            <div class="dp-caption mkt-muted mkt-flex-icon fp-nowrap">
                                                <el-icon :size="12"><Calendar /></el-icon>
                                                <span>{{ delivery.delivered_at ?? delivery.created_at ?? '—' }}</span>
                                            </div>
                                        </td>
                                        <td class="mkt-right">
                                            <span class="mkt-tag-mini mkt-tag-mini--primary">
                                                <el-icon :size="11"><CircleCheckFilled /></el-icon>
                                                {{ delivery.status ?? 'Logged' }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mkt-footline">
                        <span class="dp-caption mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><Connection /></el-icon>
                            Linked to Bean Origin Digital Twin Traceability Ledger
                        </span>
                        <button
                            v-if="canCreateFarm && activeTab === 'farms'"
                            type="button"
                            class="mkt-link mkt-flex-icon"
                            @click="handleAddFarm"
                        >
                            <el-icon :size="13"><Plus /></el-icon>
                            <span>Add Another Farm Plot</span>
                        </button>
                    </div>
                </section>
            </div>
        </div>
    </MainLayout>
</template>

<style scoped>
.fp-stack {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.fp-hero-title {
    font-size: 23px;
    font-weight: 700;
    line-height: 1.25;
    letter-spacing: -0.02em;
    color: var(--dp-on-surface);
    margin: 0;
}

.fp-hero-sub {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    font-size: 13px;
    margin: 5px 0 0;
}

.fp-dot {
    opacity: 0.45;
}

.fp-section-title {
    font-size: 16px;
    font-weight: 700;
    line-height: 1.3;
    letter-spacing: -0.015em;
    color: var(--dp-on-surface);
    margin: 0 0 2px;
}

.fp-card-header {
    padding-bottom: 14px;
    margin-bottom: 14px;
    border-bottom: 1px solid var(--dp-outline-variant);
}

.fp-card-body {
    min-width: 0;
}

.fp-header-with-icon {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.fp-header-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: var(--dp-surface-container-low);
    border: 1px solid var(--dp-outline-variant);
    color: var(--dp-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.fp-kpi-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.fp-kpi-icon {
    width: 28px;
    height: 28px;
    border-radius: 7px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.fp-kpi-icon--primary {
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
}
.fp-kpi-icon--secondary {
    background: var(--dp-secondary-fixed);
    color: var(--dp-on-secondary-fixed);
}

.fp-kpi-value {
    font-size: 20px;
    line-height: 1.2;
    letter-spacing: -0.02em;
}

.mkt-card {
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--dp-outline-variant);
    border-radius: var(--dp-card-radius);
    box-shadow: var(--dp-card-shadow);
    padding: 20px;
    min-width: 0;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 16px;
}
.mkt-muted { color: var(--dp-on-surface-variant); }
.mkt-strong { color: var(--dp-on-surface); font-weight: 700; }
.mkt-on { color: var(--dp-on-surface); }
.mkt-flex-icon { display: inline-flex; align-items: center; gap: 6px; }

.mkt-icon--primary { color: var(--dp-primary); }
.mkt-icon--secondary { color: var(--dp-secondary); }

/* Borderless Hero Section */
.mkt-hero {
    border: none;
    box-shadow: none;
    background: transparent;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.mkt-hero__top {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
@media (min-width: 1024px) {
    .mkt-hero__top {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
}
.fp-identity {
    display: flex;
    align-items: center;
    gap: 14px;
}
.fp-avatar-ring {
    padding: 3px;
    border-radius: 15px;
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--dp-outline-variant);
    display: inline-flex;
    flex-shrink: 0;
}
.fp-avatar-img {
    border-radius: 12px;
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
    flex-shrink: 0;
}

/* ── Edit Dialog Styling (Flush Edge-to-Edge Fit) ────────────────── */
:deep(.fp-edit-dialog) {
    --el-dialog-padding-primary: 0px;
    padding: 0 !important;
    border-radius: 14px;
    overflow: hidden;
    width: min(680px, calc(100vw - 24px)) !important;
    max-width: calc(100vw - 24px);
    box-sizing: border-box;
}
:deep(.fp-edit-dialog .el-dialog__header) {
    padding: 18px 22px !important;
    margin: 0 !important;
    width: 100%;
    box-sizing: border-box;
    border-bottom: 1px solid var(--dp-outline-variant);
    background: var(--dp-surface-container-lowest);
}
:deep(.fp-edit-dialog .el-dialog__body) {
    padding: 20px 22px !important;
    margin: 0 !important;
    width: 100%;
    box-sizing: border-box;
    max-height: 70vh;
    overflow-y: auto;
    background: var(--dp-surface-container-lowest);
}
:deep(.fp-edit-dialog .el-dialog__footer) {
    padding: 14px 22px !important;
    margin: 0 !important;
    width: 100%;
    box-sizing: border-box;
    border-top: 1px solid var(--dp-outline-variant);
    background: var(--dp-surface-container-low);
}
.fp-dlg-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
}
.fp-dlg-head__left {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    flex: 1;
}
.fp-dlg-head__left > div {
    min-width: 0;
}
.fp-dlg-head__icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.fp-dlg-title-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.fp-dlg-title {
    font-size: 16px;
    font-weight: 700;
    line-height: 1.3;
    color: var(--dp-on-surface);
    margin: 0;
}
.fp-dlg-close {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: 1px solid var(--dp-outline-variant);
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface-variant);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease;
}
.fp-dlg-close:hover {
    background: var(--dp-surface-container-high);
    color: var(--dp-on-surface);
}
.fp-hidden-input {
    display: none;
}
.fp-dlg-section {
    padding-bottom: 10px;
    margin-bottom: 16px;
    border-bottom: 1px solid var(--dp-outline-variant);
}
.fp-dlg-section--last {
    padding-bottom: 0;
    margin-bottom: 0;
    border-bottom: none;
}
.fp-dlg-section__title {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--dp-primary);
    margin-bottom: 12px;
}
.fp-form-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 0 14px;
}
@media (min-width: 640px) {
    .fp-form-grid {
        grid-template-columns: 1fr 1fr;
    }
    .fp-col-span-2 {
        grid-column: span 2;
    }
}
.fp-dlg-form :deep(.el-form-item) {
    margin-bottom: 14px;
}
.fp-dlg-form :deep(.el-form-item__label) {
    font-size: 12px;
    font-weight: 600;
    color: var(--dp-on-surface);
    padding-bottom: 4px;
}
.fp-dialog-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.fp-dialog-footer__actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.mkt-title-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.mkt-hero__actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.mkt-status-line {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 12px 16px;
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--dp-outline-variant);
    border-radius: 10px;
    font-size: 12px;
}
@media (min-width: 1024px) {
    .mkt-status-line {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
}
.mkt-status-line__left {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}
.fp-divider {
    width: 1px;
    height: 14px;
    background: var(--dp-outline-variant);
}
.mkt-status-line__right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
}

.mkt-decision-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}
@media (min-width: 1024px) {
    .mkt-decision-grid {
        grid-template-columns: repeat(4, 1fr);
    }
}
.mkt-decision {
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--dp-outline-variant);
    border-radius: 10px;
    padding: 15px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 10px;
}
.mkt-decision__foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    background: var(--dp-surface-container-low);
    padding: 6px 9px;
    border-radius: 6px;
}

.mkt-grid-12 {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 20px;
}
@media (min-width: 1200px) {
    .mkt-grid-12 {
        grid-template-columns: repeat(12, minmax(0, 1fr));
    }
    .mkt-col-4 {
        grid-column: span 4;
        min-width: 0;
    }
    .mkt-col-8 {
        grid-column: span 8;
        min-width: 0;
    }
}

.mkt-card__head {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
@media (min-width: 640px) {
    .mkt-card__head {
        flex-direction: row;
        align-items: flex-start;
        justify-content: space-between;
    }
}

.fp-detail-list {
    display: flex;
    flex-direction: column;
}
.fp-detail-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 4px;
    border-bottom: 1px solid var(--dp-outline-variant);
}
.fp-detail-row:last-child {
    border-bottom: none;
}
.fp-right-wrap {
    text-align: right;
}

.fp-plot-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}
.fp-plot-info {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.fp-plot-name {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.fp-sub-meta {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.fp-plot-badge {
    width: 30px;
    height: 30px;
    border-radius: 7px;
    background: var(--dp-surface-container-low);
    border: 1px solid var(--dp-outline-variant);
    color: var(--dp-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.fp-status-action {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
}
.fp-nowrap {
    white-space: nowrap;
}

.fp-clickable-row {
    cursor: pointer;
    transition: background 0.15s ease;
}
.fp-clickable-row:hover {
    background: var(--dp-surface-container-low);
}
.fp-clickable-row:hover .fp-plot-name {
    color: var(--dp-primary);
}
.fp-clickable-row:focus-visible {
    outline: 2px solid var(--dp-primary);
    outline-offset: -2px;
}
.fp-row-arrow {
    color: var(--dp-on-surface-variant);
    transition: transform 0.15s ease, color 0.15s ease;
}
.fp-clickable-row:hover .fp-row-arrow {
    color: var(--dp-primary);
    transform: translateX(2px);
}

.mkt-note-box {
    background: var(--dp-surface-container-low);
    border: 1px solid var(--dp-outline-variant);
    border-radius: 10px;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.mkt-note-box__row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.fp-progress-track {
    width: 100%;
    height: 6px;
    border-radius: 999px;
    background: var(--dp-surface-container-high);
    overflow: hidden;
}
.fp-progress-fill {
    height: 100%;
    border-radius: 999px;
    background: var(--dp-primary);
    transition: width 0.25s ease;
}

.mkt-toggle-group {
    display: flex;
    align-items: center;
    gap: 2px;
    background: var(--dp-surface-container-low);
    border: 1px solid var(--dp-outline-variant);
    padding: 3px;
    border-radius: 8px;
    font-size: 12px;
    flex-shrink: 0;
}
.mkt-toggle {
    padding: 5px 10px;
    border-radius: 6px;
    border: none;
    background: transparent;
    color: var(--dp-on-surface-variant);
    font-weight: 700;
    cursor: pointer;
    font-family: var(--dp-font-sans);
    transition: background 0.15s ease, color 0.15s ease;
}
.mkt-toggle--active {
    background: var(--dp-surface-container-lowest);
    color: var(--dp-primary);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.mkt-tag-mini {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    padding: 3px 8px;
    border-radius: 6px;
    background: var(--dp-surface-container-high);
    color: var(--dp-on-surface-variant);
    white-space: nowrap;
}
.mkt-tag-mini--primary {
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
}
.mkt-tag-mini--secondary {
    background: var(--dp-secondary-fixed);
    color: var(--dp-on-secondary-fixed);
}

.mkt-table-wrap {
    width: 100%;
    overflow-x: auto;
}
.mkt-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 12px;
}
.mkt-table--compact th {
    padding: 9px 10px;
}
.mkt-table--compact td {
    padding: 12px 10px;
}
.mkt-table thead tr {
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface-variant);
    text-transform: uppercase;
    font-size: 10px;
    letter-spacing: 0.04em;
    font-weight: 700;
}
.mkt-table th {
    padding: 10px 12px;
    white-space: nowrap;
}
.mkt-table th:first-child {
    border-radius: 6px 0 0 6px;
}
.mkt-table th:last-child {
    border-radius: 0 6px 6px 0;
}
.mkt-table tbody tr {
    border-bottom: 1px solid var(--dp-outline-variant);
    transition: background 0.15s ease;
}
.mkt-table tbody tr:last-child {
    border-bottom: none;
}
.mkt-table tbody tr:hover {
    background: var(--dp-surface-container-low);
}
.mkt-table td {
    padding: 12px;
    vertical-align: middle;
}
.mkt-right {
    text-align: right;
}
.mkt-center {
    text-align: center;
    padding: 24px 12px;
}

.mkt-footline {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-top: 12px;
    border-top: 1px solid var(--dp-outline-variant);
    font-size: 12px;
}
.mkt-link {
    font-weight: 700;
    color: var(--dp-primary);
    text-decoration: none;
    background: none;
    border: none;
    cursor: pointer;
    font-size: 12px;
    font-family: var(--dp-font-sans);
}
.mkt-link:hover {
    text-decoration: underline;
}

.mkt-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 9px 14px;
    border-radius: 8px;
    border: none;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease;
    font-family: var(--dp-font-sans);
    white-space: nowrap;
}
.mkt-btn--sm {
    padding: 6px 10px;
}
.mkt-btn--primary {
    background: var(--dp-primary);
    color: var(--dp-on-primary);
}
.mkt-btn--primary:hover {
    background: var(--dp-primary-container);
    color: var(--dp-on-primary-container);
}
.mkt-btn--muted {
    background: var(--dp-surface-container-high);
    color: var(--dp-on-surface);
}
.mkt-btn--muted:hover {
    background: var(--dp-surface-dim);
}
</style>
