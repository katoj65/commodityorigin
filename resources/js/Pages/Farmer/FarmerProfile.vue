<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import {
    User, Plus, Location, Edit,
    Phone, Postcard, Message, OfficeBuilding,
    Crop, MapLocation, Tickets,
    Close, Check,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import AddFarmModal from '@/Components/Modals/AddFarmModal.vue';

const props = defineProps({
    farmer: { type: Object, required: true },
    farms: { type: Array, default: () => [] },
    cooperatives: { type: Array, default: () => [] },
    canCreateFarm: { type: Boolean, default: false },
    canEdit: { type: Boolean, default: false },
    canEditFarms: { type: Boolean, default: false },
});

const farms = computed(() => props.farms);
const addFarmDialogOpen = ref(false);
const farmEditDialogOpen = ref(false);
const editingFarm = ref(null);
const farmEditForm = useForm({
    name: '',
    coffee_type: '',
    country: '',
    region: '',
    district: '',
    county: '',
    subcounty: '',
    parish: '',
    village: '',
    latitude: '',
    longitude: '',
    elevation: '',
    total_area: '',
    coffee_area: '',
});
const farmerChoices = computed(() => [{
    id: props.farmer.id,
    farmer_number: props.farmer.farmer_number,
    full_name: props.farmer.full_name,
    district: props.farmer.district,
}]);

const cooperativeName = computed(() => {
    return props.farmer.cooperative?.name
        ?? props.cooperatives.find((cooperative) => cooperative.id === props.farmer.cooperative_id)?.name
        ?? 'No cooperative recorded';
});

function areaTotal(field) {
    const recordedValues = farms.value.map((farm) => farm[field]).filter((value) => value !== null && value !== undefined && value !== '');
    return recordedValues.length ? recordedValues.reduce((sum, value) => sum + Number(value), 0) : null;
}

const totalAreaHa = computed(() => areaTotal('total_area'));
const coffeeAreaHa = computed(() => areaTotal('coffee_area'));
const totalCollections = computed(() => farms.value.reduce((sum, farm) => sum + Number(farm.collections_count ?? 0), 0));
const totalCollectedKg = computed(() => {
    const recordedValues = farms.value.map((farm) => farm.collected_quantity_kg).filter((value) => value !== null && value !== undefined && value !== '');
    return recordedValues.length ? recordedValues.reduce((sum, value) => sum + Number(value), 0) : null;
});

const locationLabel = computed(() =>
    [props.farmer.village, props.farmer.parish, props.farmer.subcounty, props.farmer.district, props.farmer.region, props.farmer.country]
        .filter(Boolean)
        .join(', ') || 'Location not recorded'
);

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
                ElNotification.success({
                    title: 'Profile updated',
                    message: 'Farmer profile saved successfully.',
                });
                router.reload({ only: ['farmer', 'farms'] });
            },
            onError: () => {
                ElNotification.error({
                    title: 'Unable to update profile',
                    message: 'Please review the highlighted fields.',
                });
            },
        });
}

function viewFarm(farm) {
    router.visit(route('farm.show', farm.id));
}

function editFarm(farm) {
    editingFarm.value = farm;
    farmEditForm.defaults({
        name: farm.name || '',
        coffee_type: farm.coffee_type || '',
        country: farm.country || '',
        region: farm.region || '',
        district: farm.district || '',
        county: farm.county || '',
        subcounty: farm.subcounty || '',
        parish: farm.parish || '',
        village: farm.village || '',
        latitude: farm.latitude ?? '',
        longitude: farm.longitude ?? '',
        elevation: farm.elevation ?? '',
        total_area: farm.total_area ?? '',
        coffee_area: farm.coffee_area ?? '',
    });
    farmEditForm.reset();
    farmEditForm.clearErrors();
    farmEditDialogOpen.value = true;
}

function submitEditFarm() {
    if (!editingFarm.value) return;

    farmEditForm.patch(route('farm.update', editingFarm.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            farmEditDialogOpen.value = false;
            editingFarm.value = null;
            ElNotification.success({
                title: 'Farm updated',
                message: 'Farm details saved successfully.',
            });
            router.reload({ only: ['farms'] });
        },
    });
}

function handleAddFarm() {
    addFarmDialogOpen.value = true;
}

function formatNumber(value, maximumFractionDigits = 2) {
    if (value === null || value === undefined || value === '') return 'Not recorded';
    return new Intl.NumberFormat(undefined, { maximumFractionDigits }).format(Number(value));
}

function farmLocation(farm) {
    return [farm.village, farm.parish, farm.subcounty, farm.district, farm.region, farm.country]
        .filter(Boolean)
        .join(', ') || 'Location not recorded';
}

function farmCoordinates(farm) {
    if (farm.latitude === null || farm.latitude === undefined || farm.longitude === null || farm.longitude === undefined) return null;
    return `${farm.latitude}, ${farm.longitude}`;
}

function farmVarieties(farm) {
    const varieties = (farm.crop_varieties ?? []).map((variety) => variety.name).filter(Boolean);
    if (varieties.length) return varieties.join(', ');
    return farm.coffee_type || 'Not recorded';
}

function areaLabel(value) {
    return value === null || value === undefined ? 'Not recorded' : `${formatNumber(value)} ha`;
}

function formatDate(value) {
    if (!value) return 'Not recorded';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Not recorded' : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(date);
}

onMounted(() => {
    if (typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('edit') === '1' && props.canEdit) openEditDialog();
});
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
                                Update identity, contact, cooperative, verification and location information.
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
                                <el-option label="Other" value="other" />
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
                            </el-select>
                        </el-form-item>

                        <el-form-item label="Verification Status" :error="editForm.errors.verification_status">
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
            <section class="mkt-hero">
                <div class="mkt-hero__top">
                    <div class="fp-identity">
                        <div class="fp-avatar-ring">
                            <el-avatar :size="58" class="fp-avatar-img">
                                <el-icon :size="26"><User /></el-icon>
                            </el-avatar>
                        </div>
                        <div class="fp-identity__meta">
                            <div class="mkt-title-row">
                                <h1 class="fp-hero-title">{{ farmer.full_name }}</h1>
                                <span class="mkt-tag-mini" :class="farmer.status === 'active' ? 'mkt-tag-mini--primary' : 'mkt-tag-mini--secondary'">
                                    {{ farmer.status || 'Status not recorded' }}
                                </span>
                                <span class="mkt-tag-mini" :class="farmer.verification_status === 'verified' ? 'mkt-tag-mini--primary' : 'mkt-tag-mini--secondary'">
                                    {{ farmer.verification_status || 'Verification not recorded' }}
                                </span>
                            </div>
                            <p class="fp-hero-sub mkt-muted">
                                <span class="mkt-flex-icon"><el-icon :size="14"><OfficeBuilding /></el-icon>{{ cooperativeName }}</span>
                                <span class="fp-dot">•</span>
                                <span class="mkt-flex-icon"><el-icon :size="14"><Location /></el-icon>{{ locationLabel }}</span>
                            </p>
                        </div>
                    </div>
                    <div class="fp-hero-actions">
                        <button v-if="canEdit" type="button" class="mkt-btn mkt-btn--muted" @click="openEditDialog">
                            <el-icon :size="15"><Edit /></el-icon><span>Edit Profile</span>
                        </button>
                        <button v-if="canCreateFarm" type="button" class="mkt-btn mkt-btn--primary" @click="handleAddFarm">
                            <el-icon :size="15"><Plus /></el-icon><span>Register Farm</span>
                        </button>
                    </div>
                </div>

                <div class="mkt-status-line">
                    <div class="mkt-status-line__left">
                        <span class="mkt-flex-icon mkt-strong mkt-icon--primary">
                            <el-icon :size="15"><User /></el-icon>
                            Farmer Record
                        </span>
                        <span class="fp-divider" />
                        <span class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><Tickets /></el-icon>
                            Farmer ID: <strong class="mkt-on">{{ farmer.farmer_number || `FRM-${farmer.id}` }}</strong>
                        </span>
                        <span class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><Phone /></el-icon>
                            Phone: <strong class="mkt-on">{{ farmer.tel || 'Not recorded' }}</strong>
                        </span>
                        <span class="mkt-muted mkt-flex-icon">
                            <el-icon :size="13"><Postcard /></el-icon>
                            National ID: <strong class="mkt-on">{{ farmer.national_id || 'Not recorded' }}</strong>
                        </span>
                    </div>
                    <div class="mkt-status-line__right">
                        <span class="dp-caption mkt-muted">Registered {{ formatDate(farmer.registration?.created_at || farmer.created_at) }}</span>
                        <span class="dp-caption mkt-muted">By {{ farmer.registration?.admin_user?.name || 'Administrator not recorded' }}</span>
                    </div>
                </div>

                <div class="mkt-decision-grid fp-stats-grid" aria-label="Farmer statistics">
                    <div class="mkt-decision">
                        <div class="fp-kpi-head">
                            <span class="dp-caption mkt-muted">Registered Farms</span>
                            <span class="fp-kpi-icon fp-kpi-icon--primary"><el-icon :size="15"><MapLocation /></el-icon></span>
                        </div>
                        <div class="fp-kpi-value mkt-strong">{{ farms.length }} Farms</div>
                        <div class="mkt-decision__foot"><span class="dp-caption mkt-muted">Linked to this profile</span><span class="dp-caption mkt-strong">{{ farms.length }}</span></div>
                    </div>
                    <div class="mkt-decision">
                        <div class="fp-kpi-head">
                            <span class="dp-caption mkt-muted">Total Farm Area</span>
                            <span class="fp-kpi-icon fp-kpi-icon--primary"><el-icon :size="15"><Crop /></el-icon></span>
                        </div>
                        <div class="fp-kpi-value mkt-strong">{{ areaLabel(totalAreaHa) }}</div>
                        <div class="mkt-decision__foot"><span class="dp-caption mkt-muted">Combined area</span><span class="dp-caption mkt-strong">Hectares</span></div>
                    </div>
                    <div class="mkt-decision">
                        <div class="fp-kpi-head">
                            <span class="dp-caption mkt-muted">Coffee-Growing Area</span>
                            <span class="fp-kpi-icon fp-kpi-icon--primary"><el-icon :size="15"><Crop /></el-icon></span>
                        </div>
                        <div class="fp-kpi-value mkt-strong">{{ areaLabel(coffeeAreaHa) }}</div>
                        <div class="mkt-decision__foot"><span class="dp-caption mkt-muted">Coffee area recorded</span><span class="dp-caption mkt-strong">Hectares</span></div>
                    </div>
                    <div class="mkt-decision">
                        <div class="fp-kpi-head">
                            <span class="dp-caption mkt-muted">Recorded Collections</span>
                            <span class="fp-kpi-icon fp-kpi-icon--primary"><el-icon :size="15"><Crop /></el-icon></span>
                        </div>
                        <div class="fp-kpi-value mkt-strong">{{ totalCollections }}</div>
                        <div class="mkt-decision__foot"><span class="dp-caption mkt-muted">Collected coffee</span><span class="dp-caption mkt-strong">{{ totalCollectedKg === null ? 'Quantity not recorded' : `${formatNumber(totalCollectedKg)} kg` }}</span></div>
                    </div>
                </div>
            </section>

            <div class="mkt-grid-12 fp-content-grid">
                <section class="mkt-card mkt-col-4">
                    <div class="fp-card-body">
                        <div class="mkt-card__head fp-card-header">
                            <div class="fp-farm-heading">
                                <div class="fp-header-icon"><el-icon :size="16"><Postcard /></el-icon></div>
                                <div><h2 class="fp-section-title">Farmer information</h2><p class="dp-caption mkt-muted">Administrative registration record</p></div>
                            </div>
                        </div>
                        <dl class="fp-details">
                            <div class="fp-detail-row"><dt><span class="fp-detail-label"><el-icon class="fp-detail-icon"><Phone /></el-icon>Phone</span></dt><dd>{{ farmer.tel || 'Not recorded' }}</dd></div>
                            <div class="fp-detail-row"><dt><span class="fp-detail-label"><el-icon class="fp-detail-icon"><Message /></el-icon>Email</span></dt><dd>{{ farmer.email || 'Not recorded' }}</dd></div>
                            <div class="fp-detail-row"><dt><span class="fp-detail-label"><el-icon class="fp-detail-icon"><Postcard /></el-icon>National ID</span></dt><dd>{{ farmer.national_id || 'Not recorded' }}</dd></div>
                            <div class="fp-detail-row"><dt><span class="fp-detail-label"><el-icon class="fp-detail-icon"><User /></el-icon>Gender / date of birth</span></dt><dd>{{ [farmer.gender, farmer.date_of_birth].filter(Boolean).join(' · ') || 'Not recorded' }}</dd></div>
                            <div class="fp-detail-row"><dt><span class="fp-detail-label"><el-icon class="fp-detail-icon"><OfficeBuilding /></el-icon>Cooperative</span></dt><dd>{{ cooperativeName }}</dd></div>
                            <div class="fp-detail-row"><dt><span class="fp-detail-label"><el-icon class="fp-detail-icon"><Location /></el-icon>Location</span></dt><dd>{{ locationLabel }}</dd></div>
                            <div class="fp-detail-row"><dt><span class="fp-detail-label"><el-icon class="fp-detail-icon"><Check /></el-icon>Verification</span></dt><dd>{{ farmer.verification_status || 'Not recorded' }}</dd></div>
                            <div class="fp-detail-row"><dt><span class="fp-detail-label"><el-icon class="fp-detail-icon"><Tickets /></el-icon>Registered</span></dt><dd>{{ formatDate(farmer.registration?.created_at || farmer.created_at) }}</dd></div>
                            <div class="fp-detail-row"><dt><span class="fp-detail-label"><el-icon class="fp-detail-icon"><User /></el-icon>Registered by</span></dt><dd>{{ farmer.registration?.admin_user?.name || 'Administrator not recorded' }}</dd></div>
                            <div class="fp-detail-row"><dt><span class="fp-detail-label"><el-icon class="fp-detail-icon"><Edit /></el-icon>Last updated</span></dt><dd>{{ formatDate(farmer.updated_at) }}</dd></div>
                        </dl>
                    </div>
                    <p class="fp-audit-note">Detailed change history is not available for this profile.</p>
                </section>

                <section class="mkt-card mkt-col-8">
                    <div class="fp-card-body">
                        <div class="mkt-card__head fp-card-header">
                            <div class="fp-farm-heading">
                                <div class="fp-header-icon"><el-icon :size="16"><MapLocation /></el-icon></div>
                                <div><h2 class="fp-section-title">Registered farms</h2><p class="dp-caption mkt-muted">{{ farms.length }} farm{{ farms.length === 1 ? '' : 's' }} linked to this farmer</p></div>
                            </div>
                            <button v-if="canCreateFarm" type="button" class="mkt-btn mkt-btn--primary fp-add-farm" @click="handleAddFarm">
                                <el-icon :size="14"><Plus /></el-icon><span>Add Farm</span>
                            </button>
                        </div>

                        <div v-if="farms.length" class="mkt-table-wrap fp-farm-table-wrap">
                            <table class="mkt-table mkt-table--compact fp-farm-table">
                                <thead><tr><th>Farm</th><th>Location</th><th>Area</th><th>Coffee varieties</th><th>Collections</th><th>Actions</th></tr></thead>
                                <tbody>
                                    <tr v-for="farm in farms" :key="farm.id" class="fp-farm-row" tabindex="0" :aria-label="`Open ${farm.name || 'Unnamed farm'} profile`" @click="viewFarm(farm)" @keydown.enter.self="viewFarm(farm)">
                                        <td data-label="Farm"><span class="fp-farm-name">{{ farm.name || 'Unnamed farm' }}</span><span v-if="farm.farm_code" class="fp-table-sub">{{ farm.farm_code }}</span></td>
                                        <td data-label="Location">{{ farmLocation(farm) }}<span v-if="farmCoordinates(farm)" class="fp-table-sub">GPS: {{ farmCoordinates(farm) }}</span></td>
                                        <td data-label="Area"><span class="fp-nowrap">Total: {{ areaLabel(farm.total_area) }}</span><span class="fp-table-sub">Coffee: {{ areaLabel(farm.coffee_area) }}</span></td>
                                        <td data-label="Coffee varieties">{{ farmVarieties(farm) }}</td>
                                        <td data-label="Collections"><span v-if="farm.collections_count !== null && farm.collections_count !== undefined">{{ farm.collections_count }}<span v-if="farm.collected_quantity_kg !== null"> · {{ formatNumber(farm.collected_quantity_kg) }} kg</span></span><span v-else>Not recorded</span></td>
                                        <td data-label="Actions"><div class="fp-row-actions"><button v-if="canEditFarms" type="button" class="mkt-link" @click.stop="editFarm(farm)">Edit</button></div></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-else class="fp-empty-state">
                            <span class="fp-empty-icon"><el-icon :size="22"><MapLocation /></el-icon></span>
                            <h3>No farms have been registered under this farmer yet.</h3>
                            <p>Register a farm to keep its location, area and coffee information with this profile.</p>
                            <button v-if="canCreateFarm" type="button" class="mkt-btn mkt-btn--primary" @click="handleAddFarm">
                                <el-icon :size="14"><Plus /></el-icon><span>Add Farm</span>
                            </button>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <el-dialog
            v-model="farmEditDialogOpen"
            width="min(680px, calc(100vw - 24px))"
            align-center
            class="fp-edit-dialog"
            :show-close="false"
        >
            <template #header="{ close }">
                <div class="fp-dlg-head">
                    <div class="fp-dlg-head__left">
                        <span class="fp-dlg-head__icon"><el-icon :size="18"><Edit /></el-icon></span>
                        <div>
                            <div class="fp-dlg-title-row">
                                <h3 class="fp-dlg-title">Edit Farm</h3>
                                <span v-if="editingFarm?.farm_code" class="mkt-tag-mini">{{ editingFarm.farm_code }}</span>
                            </div>
                            <p class="dp-caption mkt-muted">Update the farm's location and production details.</p>
                        </div>
                    </div>
                    <button type="button" class="fp-dlg-close" aria-label="Close dialog" @click="close">
                        <el-icon :size="16"><Close /></el-icon>
                    </button>
                </div>
            </template>

            <el-form label-position="top" class="fp-dlg-form" @submit.prevent="submitEditFarm">
                <div class="fp-dlg-section">
                    <div class="fp-dlg-section__title"><el-icon :size="14"><MapLocation /></el-icon><span>Farm details</span></div>
                    <div class="fp-form-grid">
                        <el-form-item label="Farm name" :error="farmEditForm.errors.name" required class="fp-col-span-2">
                            <el-input v-model="farmEditForm.name" />
                        </el-form-item>
                        <el-form-item label="Coffee type" :error="farmEditForm.errors.coffee_type">
                            <el-input v-model="farmEditForm.coffee_type" />
                        </el-form-item>
                        <el-form-item label="Country" :error="farmEditForm.errors.country">
                            <el-input v-model="farmEditForm.country" />
                        </el-form-item>
                        <el-form-item label="Region" :error="farmEditForm.errors.region">
                            <el-input v-model="farmEditForm.region" />
                        </el-form-item>
                        <el-form-item label="District" :error="farmEditForm.errors.district">
                            <el-input v-model="farmEditForm.district" />
                        </el-form-item>
                        <el-form-item label="County" :error="farmEditForm.errors.county">
                            <el-input v-model="farmEditForm.county" />
                        </el-form-item>
                        <el-form-item label="Subcounty" :error="farmEditForm.errors.subcounty">
                            <el-input v-model="farmEditForm.subcounty" />
                        </el-form-item>
                        <el-form-item label="Parish" :error="farmEditForm.errors.parish">
                            <el-input v-model="farmEditForm.parish" />
                        </el-form-item>
                        <el-form-item label="Village" :error="farmEditForm.errors.village">
                            <el-input v-model="farmEditForm.village" />
                        </el-form-item>
                    </div>
                </div>

                <div class="fp-dlg-section fp-dlg-section--last">
                    <div class="fp-dlg-section__title"><el-icon :size="14"><Crop /></el-icon><span>Coordinates and area</span></div>
                    <div class="fp-form-grid">
                        <el-form-item label="Latitude" :error="farmEditForm.errors.latitude">
                            <el-input v-model="farmEditForm.latitude" type="number" step="any" />
                        </el-form-item>
                        <el-form-item label="Longitude" :error="farmEditForm.errors.longitude">
                            <el-input v-model="farmEditForm.longitude" type="number" step="any" />
                        </el-form-item>
                        <el-form-item label="Elevation (m)" :error="farmEditForm.errors.elevation">
                            <el-input v-model="farmEditForm.elevation" type="number" step="any" />
                        </el-form-item>
                        <el-form-item label="Total area (ha)" :error="farmEditForm.errors.total_area">
                            <el-input v-model="farmEditForm.total_area" type="number" min="0" step="any" />
                        </el-form-item>
                        <el-form-item label="Coffee area (ha)" :error="farmEditForm.errors.coffee_area">
                            <el-input v-model="farmEditForm.coffee_area" type="number" min="0" step="any" />
                        </el-form-item>
                    </div>
                </div>
            </el-form>

            <template #footer>
                <div class="fp-dialog-footer">
                    <div class="fp-dialog-footer__actions">
                        <button type="button" class="mkt-btn mkt-btn--primary" :disabled="farmEditForm.processing" @click="submitEditFarm">
                            {{ farmEditForm.processing ? 'Saving…' : 'Save Changes' }}
                        </button>
                    </div>
                </div>
            </template>
        </el-dialog>

        <AddFarmModal
            v-if="canCreateFarm"
            v-model="addFarmDialogOpen"
            :farmers="farmerChoices"
            :farmer-id="farmer.id"
        />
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

.fp-stats-grid {
    gap: 12px;
}
.fp-content-grid {
    align-items: start;
}
.fp-details {
    display: grid;
    gap: 0;
    margin: 0;
}
.fp-detail-row {
    display: grid;
    grid-template-columns: minmax(115px, 0.8fr) minmax(0, 1.2fr);
    gap: 12px;
    padding: 11px 0;
    border-bottom: 1px solid var(--dp-outline-variant);
    font-size: 13px;
}
.fp-detail-row:last-child { border-bottom: 0; }
.fp-detail-row dt { color: var(--dp-on-surface-variant); }
.fp-detail-row dd { color: var(--dp-on-surface); font-weight: 600; margin: 0; overflow-wrap: anywhere; }
.fp-detail-label { display: inline-flex; align-items: center; gap: 7px; }
.fp-detail-icon { flex: 0 0 14px; color: var(--dp-on-surface-variant); }
.fp-audit-note {
    margin: 0;
    border-top: 1px solid var(--dp-outline-variant);
    padding-top: 14px;
    color: var(--dp-on-surface-variant);
    font-size: 12px;
}
.fp-farm-heading { display: flex; align-items: center; gap: 10px; min-width: 0; }
.fp-add-farm { flex-shrink: 0; }
.fp-farm-table {
    width: 100%;
    min-width: 0;
    table-layout: fixed;
}
.fp-farm-table th,
.fp-farm-table td {
    min-width: 0;
    padding: 8px 6px;
    overflow-wrap: anywhere;
}
.fp-farm-table th {
    white-space: normal;
    line-height: 1.25;
    font-size: 9px;
}
.fp-farm-table th:nth-child(1) { width: 17%; }
.fp-farm-table th:nth-child(2) { width: 24%; }
.fp-farm-table th:nth-child(3) { width: 16%; }
.fp-farm-table th:nth-child(4) { width: 17%; }
.fp-farm-table th:nth-child(5) { width: 14%; }
.fp-farm-table th:nth-child(6) { width: 12%; }
.fp-farm-table .fp-nowrap { white-space: normal; }
.fp-farm-table-wrap { overflow-x: visible; }
.fp-farm-name {
    padding: 0;
    border: 0;
    background: none;
    color: var(--dp-primary);
    font: inherit;
    font-weight: 700;
    text-align: left;
    cursor: pointer;
}
.fp-farm-row { cursor: pointer; }
.fp-farm-row:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: -2px; }
.fp-table-sub { display: block; margin-top: 4px; color: var(--dp-on-surface-variant); font-size: 11px; }
.fp-row-actions { display: flex; flex-wrap: wrap; gap: 6px; white-space: nowrap; }
.fp-empty-state {
    min-height: 250px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 28px;
    text-align: center;
}
.fp-empty-icon {
    display: inline-flex;
    width: 48px;
    height: 48px;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    color: var(--dp-primary);
    background: var(--dp-primary-fixed);
}
.fp-empty-state h3 { margin: 2px 0 0; color: var(--dp-on-surface); font-size: 15px; }
.fp-empty-state p { max-width: 420px; margin: 0 0 6px; color: var(--dp-on-surface-variant); font-size: 13px; }
@media (max-width: 760px) {
    .fp-detail-row { grid-template-columns: minmax(100px, 0.7fr) minmax(0, 1.3fr); }
    .fp-card-header { align-items: flex-start; flex-direction: column; }
    .fp-add-farm { align-self: stretch; }
    .fp-hero-actions { width: 100%; justify-content: flex-start; }
}
@media (max-width: 760px) {
    .fp-farm-table,
    .fp-farm-table tbody,
    .fp-farm-table tr,
    .fp-farm-table td {
        display: block;
        width: 100%;
    }
    .fp-farm-table thead { display: none; }
    .fp-farm-table tbody tr {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0 12px;
        padding: 8px 0;
        border-bottom: 1px solid var(--dp-outline-variant);
    }
    .fp-farm-table tbody tr:last-child { border-bottom: 0; }
    .fp-farm-table td {
        width: auto;
        padding: 7px 4px;
        border: 0;
        font-size: 12px;
    }
    .fp-farm-table td::before {
        display: block;
        margin-bottom: 3px;
        color: var(--dp-on-surface-variant);
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        content: attr(data-label);
    }
    .fp-farm-table td:first-child,
    .fp-farm-table td:last-child { grid-column: 1 / -1; }
    .fp-row-actions { gap: 14px; }
}
@media (max-width: 480px) {
    .fp-hero-actions { flex-direction: column; align-items: stretch; }
    .fp-hero-actions .mkt-btn { width: 100%; }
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
@media (min-width: 1150px) {
    .mkt-hero__top {
        flex-direction: row;
        align-items: flex-start;
        justify-content: space-between;
    }
}
.fp-identity {
    display: flex;
    align-items: center;
    gap: 14px;
    flex: 1 1 auto;
    min-width: 0;
}
.fp-identity__meta {
    flex: 1 1 auto;
    min-width: 0;
}
.fp-hero-actions {
    display: flex;
    flex: 0 0 auto;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 8px;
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
    margin-left: auto;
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

.fp-stats-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
@media (max-width: 1023px) {
    .fp-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 480px) {
    .fp-stats-grid { grid-template-columns: minmax(0, 1fr); }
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
