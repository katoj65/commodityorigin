<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import MainLayout from '@/Layouts/MainLayout.vue';
import InputError from '@/Components/InputError.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import AddFarmSustainabilityPracticeModal from '@/Components/Modals/AddFarmSustainabilityPracticeModal.vue';
import FarmSustainabilityMetricModal from '@/Components/Modals/FarmSustainabilityMetricModal.vue';
import FarmCropDistributionModal from '@/Components/Modals/FarmCropDistributionModal.vue';
import FarmCertificationModal from '@/Components/Modals/FarmCertificationModal.vue';
import AgroEcologicalMetricsModal from '@/Components/Modals/AgroEcologicalMetricsModal.vue';
import { isGoogleMapsConfigured, renderMap } from '@/services/googleMaps';
import { ElNotification } from '@/utils/notification';
import { Line } from 'vue-chartjs';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Legend } from 'chart.js';
import {
    Box, ChatDotRound, CircleCheckFilled, Close, Coffee, Delete, Download, Edit,
    Location, Plus, Promotion, User,
    Sunny, PartlyCloudy, Cloudy, Umbrella, Lightning, Grid,
    UploadFilled, Warning, WarningFilled,
    InfoFilled, LocationFilled, HomeFilled, Aim, Top,
    Calendar, Document, Medal, Money, Ticket, Memo,
} from '@element-plus/icons-vue';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Legend);

const props = defineProps({
    farm: { type: Object, required: true },
    owners: { type: Array, default: () => [] },
    canEdit: { type: Boolean, default: false },
    canRestore: { type: Boolean, default: false },
    varietyOptions: { type: Array, default: () => [] },
    cropVarietyOptions: { type: Array, default: () => [] },
    certificationOptions: { type: Array, default: () => [] },
    soilTypeOptions: { type: Array, default: () => [] },
    climaticZoneOptions: { type: Array, default: () => [] },
    harvestSeasonOptions: { type: Array, default: () => [] },
    weatherDashboard: { type: Object, default: () => ({ location: null, source_status: 'unavailable', current_conditions: {}, forecast_months: [], historical_observations: [] }) },
    documents: { type: Array, default: () => [] },
    collections: { type: Array, default: () => [] },
    collectionUnitOptions: { type: Array, default: () => [] },
    collectionPaymentStatusOptions: { type: Array, default: () => [] },
    sustainabilityPractices: { type: Array, default: () => [] },
    sustainabilityPracticeOptions: { type: Array, default: () => [] },
    sustainabilityMetrics: { type: Array, default: () => [] },
    cropDistributions: { type: Array, default: () => [] },
    cropOptions: { type: Array, default: () => [] },
    certificationRecords: { type: Array, default: () => [] },
    cropDistributionSummary: { type: Object, default: () => ({ allocated_percentage: 0, unallocated_percentage: 100, total_area_ha: null }) },
    soilProfiles: { type: Array, default: () => [] },
    soilProfileOptions: { type: Array, default: () => [] },
    collectionImportResult: { type: Object, default: null },
});

/* ── Real display computed — every value below comes straight from a
   genuine Farm column; nothing here is invented to fill a layout slot. */
const farmName = computed(() => props.farm.name || 'Farm Profile');

const addressParts = computed(() => [
    props.farm.village, props.farm.parish, props.farm.subcounty,
    props.farm.county, props.farm.district, props.farm.region, props.farm.country,
].filter(Boolean));

const subtitle = computed(() => {
    const place = [props.farm.district, props.farm.country].filter(Boolean).join(', ');
    const type = props.farm.coffee_type ? `${props.farm.coffee_type} coffee` : 'Coffee';
    return place ? `A ${type} farm in ${place}.` : `A ${type} farm.`;
});

const hasCoordinates = computed(() =>
    props.farm.latitude !== null && props.farm.latitude !== undefined &&
    props.farm.longitude !== null && props.farm.longitude !== undefined,
);
const latitudeLabel = computed(() => hasCoordinates.value ? `${props.farm.latitude}°` : '—');
const longitudeLabel = computed(() => hasCoordinates.value ? `${props.farm.longitude}°` : '—');
const elevationLabel = computed(() => (props.farm.elevation !== null && props.farm.elevation !== undefined) ? `${props.farm.elevation}m` : '—');

const collectionPaymentStatusMeta = {
    pending: { label: 'Pending payment', description: 'No payment has been recorded.', tone: 'pending' },
    partial: { label: 'Partially paid', description: 'Some payment remains outstanding.', tone: 'partial' },
    paid: { label: 'Paid in full', description: 'Payment has been completed.', tone: 'paid' },
    cancelled: { label: 'Cancelled', description: 'This collection payment was cancelled.', tone: 'cancelled' },
};
const collectionPaymentStatusOption = (value) => collectionPaymentStatusMeta[value] || {
    label: value.charAt(0).toUpperCase() + value.slice(1), description: '', tone: 'pending',
};

const locationTrail = computed(() => [props.farm.country, props.farm.region, props.farm.district, props.farm.county].filter(Boolean).join(' › '));

const primaryOwner = computed(() => props.farm.farmer || null);
const farmerName = computed(() => primaryOwner.value?.full_name || '');
const ownerName = computed(() => farmerName.value);

/* ── Agronomy — real, linked via soil_metadata_id / climate_zone_metadata_id
   / the farm_crop_varieties & farm_certifications pivots. Composed into
   readable copy from the linked records' own real fields; nothing here
   is invented per-farm. ───────────────────────────────────────────────── */
const certificationList = computed(() => [...props.certificationRecords].sort((a, b) => Number(b.status === 'active') - Number(a.status === 'active')));
const hasUnallocatedCropRecords = computed(() => props.cropDistributions.some((distribution) => distribution.percentage_occupied === null || distribution.percentage_occupied === undefined));

const certificationModalOpen = ref(false);
const certificationBeingEdited = ref(null);
const certificationDetailsOpen = ref(false);
const certificationInDetails = ref(null);
const certificationDeleteOpen = ref(false);
const certificationPendingDeletion = ref(null);
const deletingCertification = ref(false);

function openCertificationModal(certification = null) {
    certificationBeingEdited.value = certification;
    certificationModalOpen.value = true;
}

function viewCertification(certification) {
    certificationInDetails.value = certification;
    certificationDetailsOpen.value = true;
}

function certificationDate(value) {
    return value ? formatDocDate(value) : 'No expiry date';
}

function certificationStatusTone(status) {
    return ({ active: 'green', pending: 'amber', suspended: 'red', expired: 'muted', revoked: 'red' })[status] || 'muted';
}

function requestDeleteCertification(certification) {
    certificationPendingDeletion.value = certification;
    certificationDeleteOpen.value = true;
}

function confirmDeleteCertification() {
    if (!certificationPendingDeletion.value) return;
    deletingCertification.value = true;
    router.delete(route('farm.certifications.destroy', [props.farm.id, certificationPendingDeletion.value.id]), {
        preserveScroll: true,
        onSuccess: () => ElNotification({ title: 'Certification Removed', message: 'The certification record and its attached file were removed.', type: 'success', duration: 3200, offset: 84 }),
        onError: () => ElNotification({ title: 'Could Not Remove Certification', message: 'Please try again.', type: 'error', duration: 4000, offset: 84 }),
        onFinish: () => {
            deletingCertification.value = false;
            certificationDeleteOpen.value = false;
            certificationPendingDeletion.value = null;
        },
    });
}

const cropDistributionModalOpen = ref(false);
const cropDistributionBeingEdited = ref(null);
const cropDistributionDetailsOpen = ref(false);
const cropDistributionInDetails = ref(null);
const cropDistributionDeleteOpen = ref(false);
const cropDistributionPendingDeletion = ref(null);
const deletingCropDistribution = ref(false);

function openCropDistributionModal(distribution = null) {
    cropDistributionBeingEdited.value = distribution;
    cropDistributionModalOpen.value = true;
}

function viewCropDistribution(distribution) {
    cropDistributionInDetails.value = distribution;
    cropDistributionDetailsOpen.value = true;
}

function cropAreaHectares(distribution) {
    if (distribution.percentage_occupied === null || distribution.percentage_occupied === undefined || props.farm.total_area === null || props.farm.total_area === undefined) return null;
    return (Number(props.farm.total_area) * Number(distribution.percentage_occupied) / 100).toFixed(2);
}

function formatAllocation(value) {
    return Number(value || 0).toFixed(2).replace(/\.00$/, '');
}

function requestDeleteCropDistribution(distribution) {
    cropDistributionPendingDeletion.value = distribution;
    cropDistributionDeleteOpen.value = true;
}

function confirmDeleteCropDistribution() {
    if (!cropDistributionPendingDeletion.value) return;
    deletingCropDistribution.value = true;
    router.delete(route('farm.crop-distributions.destroy', [props.farm.id, cropDistributionPendingDeletion.value.id]), {
        preserveScroll: true,
        onSuccess: () => ElNotification({ title: 'Crop Distribution Removed', message: 'The farm allocation was removed.', type: 'success', duration: 3200, offset: 84 }),
        onError: () => ElNotification({ title: 'Could Not Remove Crop Distribution', message: 'Please try again.', type: 'error', duration: 4000, offset: 84 }),
        onFinish: () => {
            deletingCropDistribution.value = false;
            cropDistributionDeleteOpen.value = false;
            cropDistributionPendingDeletion.value = null;
        },
    });
}

const sustainabilityMetricCategories = [
    { key: 'water_conservation', label: 'Water Conservation', icon: Umbrella },
    { key: 'carbon_sequestration', label: 'Carbon Sequestration', icon: Cloudy },
    { key: 'soil_health', label: 'Soil Health', icon: Grid },
];
const populatedSustainabilityMetricCategories = computed(() =>
    sustainabilityMetricCategories.filter((category) => props.sustainabilityMetrics.some((metric) => metric.category === category.key)),
);
const metricModalOpen = ref(false);
const metricModalCategory = ref('');
const metricBeingEdited = ref(null);
const metricDetailsOpen = ref(false);
const metricInDetails = ref(null);
const metricDeleteDialogOpen = ref(false);
const metricPendingDeletion = ref(null);
const deletingMetric = ref(false);

function metricsForCategory(category) {
    return props.sustainabilityMetrics.filter((metric) => metric.category === category);
}

function openMetricModal(category = '', metric = null) {
    metricModalCategory.value = metric?.category ?? category;
    metricBeingEdited.value = metric;
    metricModalOpen.value = true;
}

function viewMetric(metric) {
    metricInDetails.value = metric;
    metricDetailsOpen.value = true;
}

function requestDeleteMetric(metric) {
    metricPendingDeletion.value = metric;
    metricDeleteDialogOpen.value = true;
}

function confirmDeleteMetric() {
    if (!metricPendingDeletion.value) return;
    deletingMetric.value = true;
    router.delete(route('farm.sustainability-metrics.destroy', [props.farm.id, metricPendingDeletion.value.id]), {
        preserveScroll: true,
        onSuccess: () => ElNotification({ title: 'Metric Removed', message: 'The sustainability record was deleted.', type: 'success', duration: 3200, offset: 84 }),
        onError: () => ElNotification({ title: 'Could Not Remove Metric', message: 'Please try again.', type: 'error', duration: 4000, offset: 84 }),
        onFinish: () => {
            deletingMetric.value = false;
            metricDeleteDialogOpen.value = false;
            metricPendingDeletion.value = null;
        },
    });
}

function metricValue(metric) {
    if (metric.measured_value === null || metric.measured_value === undefined || metric.measured_value === '') return 'Descriptive record';
    return [metric.measured_value, metric.unit].filter(Boolean).join(' ');
}

function metricCategoryLabel(category) {
    return sustainabilityMetricCategories.find((item) => item.key === category)?.label || category;
}

/* ── Sustainability practices — slugs resolved to their metadata display
   name; anything not found (a retired slug) falls back to a titleized
   version of the slug itself rather than disappearing. ────────────────── */
const practiceDialogOpen = ref(false);

function practiceLabel(slug) {
    const match = props.sustainabilityPracticeOptions.find((option) => option.slug === slug);
    if (match) return match.name;
    return slug.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

const deletePracticeDialogOpen = ref(false);
const pendingPractice = ref(null);
const deletingPractice = ref(false);

function requestDeletePractice(practice) {
    pendingPractice.value = practice;
    deletePracticeDialogOpen.value = true;
}

function confirmDeletePractice() {
    if (!pendingPractice.value) return;
    deletingPractice.value = true;
    router.delete(route('farm.sustainability-practices.destroy', [props.farm.id, pendingPractice.value.id]), {
        preserveScroll: true,
        onFinish: () => {
            deletingPractice.value = false;
            deletePracticeDialogOpen.value = false;
            pendingPractice.value = null;
        },
    });
}

const deletePracticeMessage = computed(() => `Remove "${pendingPractice.value ? practiceLabel(pendingPractice.value.practice) : ''}" from this farm's sustainability practices?`);

/* ── Soil profile entries — slugs resolved to their metadata display
   name; anything not found (a retired slug) falls back to a titleized
   version of the slug itself rather than disappearing. ────────────────── */
const agroMetricsDialogOpen = ref(false);
const soilProfileToEdit = ref(null);
const climateDeleteDialogOpen = ref(false);
const deletingClimateMetrics = ref(false);

const hasClimateMetrics = computed(() => Boolean(
    props.farm.climate_zone_metadata_id || props.farm.annual_rainfall_mm != null ||
    props.farm.average_temperature_c != null || props.farm.minimum_temperature_c != null ||
    props.farm.maximum_temperature_c != null || props.farm.relative_humidity_percent != null ||
    props.farm.climate_reference_year || props.farm.climate_data_source || props.farm.climate_notes,
));
const hasAnyAgroMetrics = computed(() => hasClimateMetrics.value || Boolean(props.farm.soil_metadata_id) || props.soilProfiles.length > 0);

function openAgroMetricsModal(profile = null) {
    soilProfileToEdit.value = profile;
    agroMetricsDialogOpen.value = true;
}

function deleteClimateMetrics() {
    deletingClimateMetrics.value = true;
    router.delete(route('farm.agro-ecological-metrics.climate.destroy', props.farm.id), {
        preserveScroll: true,
        onSuccess: () => ElNotification({ title: 'Climate Metrics Removed', message: 'Soil assessment history was preserved.', type: 'success', duration: 3200, offset: 84 }),
        onError: () => ElNotification({ title: 'Could Not Remove Climate Metrics', message: 'Please try again. Existing data has not been changed.', type: 'error', duration: 4000, offset: 84 }),
        onFinish: () => {
            deletingClimateMetrics.value = false;
            climateDeleteDialogOpen.value = false;
        },
    });
}

function soilProfileLabel(slug) {
    const match = props.soilProfileOptions.find((option) => option.slug === slug);
    if (match) return match.name;
    return slug.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

const deleteSoilProfileDialogOpen = ref(false);
const pendingSoilProfile = ref(null);
const deletingSoilProfile = ref(false);

function requestDeleteSoilProfile(profile) {
    pendingSoilProfile.value = profile;
    deleteSoilProfileDialogOpen.value = true;
}

function confirmDeleteSoilProfile() {
    if (!pendingSoilProfile.value) return;
    deletingSoilProfile.value = true;
    router.delete(route('farm.soil-profiles.destroy', [props.farm.id, pendingSoilProfile.value.id]), {
        preserveScroll: true,
        onSuccess: () => ElNotification({ title: 'Soil Assessment Removed', message: 'The assessment was removed from this farm.', type: 'success', duration: 3200, offset: 84 }),
        onError: () => ElNotification({ title: 'Could Not Remove Soil Assessment', message: 'Please try again.', type: 'error', duration: 4000, offset: 84 }),
        onFinish: () => {
            deletingSoilProfile.value = false;
            deleteSoilProfileDialogOpen.value = false;
            pendingSoilProfile.value = null;
        },
    });
}

const deleteSoilProfileMessage = computed(() => `Remove "${pendingSoilProfile.value ? soilProfileLabel(pendingSoilProfile.value.item) : ''}" from this farm's soil profiles?`);

/* ── Edit farm dialog — general identity, contact, location and size
   information only. Agro-ecological metrics live in their own section. ─ */
const editDialogOpen = ref(false);

function emptyEditForm() {
    return {
        name: props.farm.name || '',
        coffee_type: props.farm.coffee_type || '',
        tel: props.farm.tel || '',
        email: props.farm.email || '',
        status: props.farm.status || 'active',
        country: props.farm.country || '',
        region: props.farm.region || '',
        district: props.farm.district || '',
        county: props.farm.county || '',
        subcounty: props.farm.subcounty || '',
        parish: props.farm.parish || '',
        village: props.farm.village || '',
        latitude: props.farm.latitude ?? '',
        longitude: props.farm.longitude ?? '',
        elevation: props.farm.elevation ?? '',
        total_area: props.farm.total_area ?? '',
        coffee_area: props.farm.coffee_area ?? '',
    };
}

const editForm = useForm(emptyEditForm());

function openEditDialog() {
    editForm.defaults(emptyEditForm());
    editForm.reset();
    editForm.clearErrors();
    editDialogOpen.value = true;
}

function submitEditFarm() {
    editForm.patch(route('farm.update', props.farm.id), {
        preserveScroll: true,
        onSuccess: () => { editDialogOpen.value = false; },
    });
}

/* ── Geocode from address — composed from the farm's own real address
   fields (the legacy single `location` string this used to read never
   existed as a Farm column). ─────────────────────────────────────────── */
const geocoding = ref(false);
const geocodeError = ref('');

async function locateFromAddress() {
    geocodeError.value = '';
    const address = addressParts.value.join(', ');

    if (!address) {
        geocodeError.value = 'This farm has no address fields on file to look up.';
        return;
    }

    geocoding.value = true;
    try {
        const { data } = await axios.post(route('farm.geocode'), { address });
        editForm.latitude = data.lat;
        editForm.longitude = data.lng;
    } catch (error) {
        geocodeError.value = error.response?.data?.message || 'Could not resolve coordinates for that address.';
    } finally {
        geocoding.value = false;
    }
}

/* ── Delete farm ───────────────────────────────────────────────────────── */
const deleteDialogOpen = ref(false);
const deletingFarm = ref(false);

function deleteFarm() {
    deletingFarm.value = true;
    router.delete(route('farm.destroy', props.farm.id), {
        onFinish: () => {
            deletingFarm.value = false;
            deleteDialogOpen.value = false;
        },
    });
}

function disableFutureDates(date) {
    const today = new Date();
    today.setHours(23, 59, 59, 999);
    return date.getTime() > today.getTime();
}

/* ── Add / edit collection dialog (admin or creator) ───────────────────── */
const collectionDialogOpen = ref(false);
const editingCollectionId = ref(null);

const collectionForm = useForm({
    collection_date: '',
    coffee_type: '',
    variety: '',
    harvest_season: '',
    quantity: '',
    unit: 'kg',
    initial_moisture: '',
    initial_defects: '',
    initial_grade: '',
    initial_quality_score: '',
    collection_price: '',
    currency: 'USD',
    payment_status: 'pending',
    reference: '',
    notes: '',
});

const collectionDialogTitle = computed(() => editingCollectionId.value ? 'Edit Collection' : 'Add Collection');
const collectionSubmitLabel = computed(() => {
    if (collectionForm.processing) return 'Saving…';
    return editingCollectionId.value ? 'Update Collection' : 'Save Collection';
});

function openCollectionDialog() {
    collectionForm.reset();
    collectionForm.clearErrors();
    editingCollectionId.value = null;
    collectionForm.coffee_type = props.farm.coffee_type || '';
    collectionDialogOpen.value = true;
}

function openEditCollectionDialog(row) {
    const collection = props.collections.find((c) => String(c.id) === String(row.id)) || row;
    collectionForm.clearErrors();
    editingCollectionId.value = collection.id;
    collectionForm.collection_date = collection.collection_date || '';
    collectionForm.coffee_type = collection.coffee_type || '';
    collectionForm.variety = collection.variety || '';
    collectionForm.harvest_season = collection.harvest_season || '';
    collectionForm.quantity = collection.quantity ?? '';
    collectionForm.unit = collection.unit || 'kg';
    collectionForm.initial_moisture = collection.initial_moisture ?? '';
    collectionForm.initial_defects = collection.initial_defects ?? '';
    collectionForm.initial_grade = collection.initial_grade || '';
    collectionForm.initial_quality_score = collection.initial_quality_score ?? '';
    collectionForm.collection_price = collection.collection_price ?? '';
    collectionForm.currency = collection.currency || 'USD';
    collectionForm.payment_status = collection.payment_status || 'pending';
    collectionForm.reference = collection.reference || '';
    collectionForm.notes = collection.notes || '';
    viewCollectionDialogOpen.value = false;
    collectionDialogOpen.value = true;
}

function editCollectionFromView() {
    if (collectionToView.value) openEditCollectionDialog(collectionToView.value);
}

/* ── Import collections from Excel ──────────────────────────────────── */
const collectionFileInput = ref(null);
const importingCollections = ref(false);
const collectionImportResultVisible = ref(Boolean(props.collectionImportResult));

function handleCollectionFileChange(event) {
    const file = event.target.files?.[0];
    if (!file) return;

    importingCollections.value = true;

    router.post(route('farm.collections.import', props.farm.id), { file }, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            collectionImportResultVisible.value = true;
            const imported = props.collectionImportResult?.imported ?? 0;
            const skipped = props.collectionImportResult?.errors?.length ?? 0;
            ElNotification({
                title: imported > 0 ? 'Import Complete' : 'Import Failed',
                message: imported > 0
                    ? `${imported} collection${imported === 1 ? '' : 's'} imported${skipped ? `, ${skipped} row(s) skipped.` : '.'}`
                    : 'No rows were imported. See the details below.',
                type: imported > 0 ? (skipped ? 'warning' : 'success') : 'error',
                duration: 4000,
                offset: 84,
            });
        },
        onError: (errors) => {
            ElNotification({
                title: 'Import Failed',
                message: errors.file || 'Please check the file and try again.',
                type: 'error',
                duration: 4000,
                offset: 84,
            });
        },
        onFinish: () => {
            importingCollections.value = false;
            event.target.value = '';
        },
    });
}

function submitCollectionForm() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            collectionDialogOpen.value = false;
            collectionForm.reset();
            editingCollectionId.value = null;
        },
    };

    if (editingCollectionId.value) {
        collectionForm.patch(route('farm.collections.update', [props.farm.id, editingCollectionId.value]), options);
    } else {
        collectionForm.post(route('farm.collections.store', props.farm.id), options);
    }
}

/* ── Delete collection dialog (admin or creator) ───────────────────────── */
const deleteCollectionDialogOpen = ref(false);
const deletingCollection = ref(false);
const collectionToDelete = ref(null);

function openDeleteCollectionDialog(row) {
    collectionToDelete.value = props.collections.find((c) => String(c.id) === String(row.id)) || row;
    viewCollectionDialogOpen.value = false;
    deleteCollectionDialogOpen.value = true;
}

const collectionDeleteMessage = computed(() => {
    if (!collectionToDelete.value) return '';
    const c = collectionToDelete.value;
    const qty = (c.quantity !== null && c.quantity !== undefined) ? `${Number(c.quantity).toLocaleString()} ${c.unit || 'kg'}` : null;
    const parts = [c.coffee_type, c.collection_date, qty].filter(Boolean);
    return `Are you sure you want to delete this collection record${parts.length ? ` (${parts.join(' · ')})` : ''}? This action cannot be undone.`;
});

function deleteCollection() {
    if (!collectionToDelete.value) return;
    deletingCollection.value = true;
    router.delete(route('farm.collections.destroy', [props.farm.id, collectionToDelete.value.id]), {
        preserveScroll: true,
        onFinish: () => {
            deletingCollection.value = false;
            deleteCollectionDialogOpen.value = false;
            collectionToDelete.value = null;
        },
    });
}

const collectionPaymentStatusTone = { pending: 'amber', partial: 'amber', paid: 'green', cancelled: 'muted' };

const collectionRows = computed(() => props.collections.map((c) => ({
    id: c.id,
    code: c.collection_code || '—',
    date: c.collection_date || '—',
    coffeeType: c.coffee_type || '—',
    variety: c.variety || '—',
    qty: (c.quantity !== null && c.quantity !== undefined) ? `${Number(c.quantity).toLocaleString()} ${c.unit || 'kg'}` : '—',
    grade: c.initial_grade || '—',
    paymentStatus: c.payment_status ? c.payment_status.charAt(0).toUpperCase() + c.payment_status.slice(1) : 'Pending',
    tone: collectionPaymentStatusTone[(c.payment_status || 'pending').toLowerCase()] || 'primary',
})));

/* ── View collection dialog ────────────────────────────────────────────── */
const viewCollectionDialogOpen = ref(false);
const collectionToView = ref(null);

function openViewCollectionDialog(row) {
    collectionToView.value = props.collections.find((c) => String(c.id) === String(row.id)) || null;
    viewCollectionDialogOpen.value = true;
}

const collectionToViewPaymentStatus = computed(() => {
    if (!collectionToView.value?.payment_status) return 'Pending';
    const s = collectionToView.value.payment_status;
    return s.charAt(0).toUpperCase() + s.slice(1);
});

const collectionToViewTone = computed(() => collectionPaymentStatusTone[(collectionToView.value?.payment_status || 'pending').toLowerCase()] || 'primary');

function formatDocDate(value) {
    if (!value) return '—';
    const date = new Date(value.replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return '—';
    return date.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
}

/* ── Google Map — real, driven by the farm's own lat/long. ───────────── */
const mapConfigured = isGoogleMapsConfigured();
const mapEl = ref(null);
const mapReady = ref(false);
const mapFailed = ref(false);

async function mountMap() {
    if (!hasCoordinates.value || !mapEl.value || !mapConfigured) return;
    mapFailed.value = false;
    try {
        await renderMap(
            mapEl.value,
            { lat: Number(props.farm.latitude), lng: Number(props.farm.longitude) },
            { markerTitle: farmName.value },
        );
        mapReady.value = true;
    } catch {
        mapFailed.value = true;
    }
}

onMounted(() => {
    mountMap();
    loadFarmActivity(1);
    if (typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('edit') === '1' && props.canEdit) {
        openEditDialog();
    }
});
watch(() => [props.farm.latitude, props.farm.longitude], mountMap);

/* ── Farm Weather — verified data only. The current database contains
   seeded regional examples without a provider/source, so the profile gets
   a calendar frame with unavailable metrics until a real feed is connected. */
const weatherConditionMeta = {
    'Sunny': { icon: Sunny, bg: '#fffbeb', color: '#b45309' },
    'Partly Cloudy': { icon: PartlyCloudy, bg: '#eff6ff', color: '#1d4ed8' },
    'Cloudy': { icon: Cloudy, bg: '#f3f4f6', color: '#4b5563' },
    'Rainy': { icon: Umbrella, bg: '#eef2ff', color: '#4338ca' },
    'Thunderstorms': { icon: Lightning, bg: '#fef2f2', color: '#b91c1c' },
};

function weatherIcon(row) {
    return weatherConditionMeta[row.condition]?.icon || Cloudy;
}

function weatherIconStyle(row) {
    const meta = weatherConditionMeta[row.condition];
    return { background: meta?.bg || '#f3f4f6', color: meta?.color || '#4b5563' };
}

const weatherMonths = computed(() => props.weatherDashboard.forecast_months || []);
const currentWeather = computed(() => props.weatherDashboard.current_conditions || {});
const weatherCurrentAvailable = computed(() => Boolean(currentWeather.value.condition || currentWeather.value.temperature_c !== null && currentWeather.value.temperature_c !== undefined));

const rainfallChartData = computed(() => ({
    labels: weatherMonths.value.map((month) => `${month.month} ${month.year}`),
    datasets: [{
        label: 'Expected rainfall (mm)',
        data: weatherMonths.value.map((month) => month.rainfall_mm),
        borderColor: '#2563eb',
        backgroundColor: 'rgba(37, 99, 235, 0.12)',
        pointBackgroundColor: '#2563eb',
        pointRadius: 4,
        tension: 0.35,
        spanGaps: false,
    }],
}));

const temperatureChartData = computed(() => ({
    labels: weatherMonths.value.map((month) => `${month.month} ${month.year}`),
    datasets: [{
        label: 'Average temperature (°C)',
        data: weatherMonths.value.map((month) => month.average_temperature_c),
        borderColor: '#d97706',
        backgroundColor: 'rgba(217, 119, 6, 0.12)',
        pointBackgroundColor: '#d97706',
        pointRadius: 4,
        tension: 0.35,
        spanGaps: false,
    }],
}));

const hasRainfallTrend = computed(() => weatherMonths.value.filter((month) => Number.isFinite(Number(month.rainfall_mm)) && month.rainfall_mm !== null).length > 1);
const hasTemperatureTrend = computed(() => weatherMonths.value.filter((month) => Number.isFinite(Number(month.average_temperature_c)) && month.average_temperature_c !== null).length > 1);
const weatherChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: false, ticks: { precision: 0 } },
    },
};

function weatherValue(value, unit = '') {
    return value === null || value === undefined || value === '' ? 'Unavailable' : `${value}${unit}`;
}

function weatherTemperatureRange(month) {
    if (month.temperature_min === null && month.temperature_max === null) return 'Unavailable';

    return `${month.temperature_min ?? '—'}° / ${month.temperature_max ?? '—'}°C`;
}

function fmtVolume(kg) {
    const value = Number(kg || 0);
    if (value > 0 && value < 1000) {
        return { value: value.toLocaleString(undefined, { maximumFractionDigits: 0 }), unit: 'KG' };
    }
    return { value: (value / 1000).toLocaleString(undefined, { maximumFractionDigits: 1 }), unit: 'MT' };
}

/* ── Production Snapshot — aggregated straight from this farm's real
   collection records; no annual yield or harvest estimate is fabricated. */
const productionSnapshot = computed(() => {
    const list = props.collections;
    const kgList = list.filter((c) => (c.unit || 'kg') === 'kg');
    const totalKg = kgList.reduce((sum, c) => sum + Number(c.quantity || 0), 0);
    const scored = list.filter((c) => c.initial_quality_score !== null && c.initial_quality_score !== undefined);
    const avgScore = scored.length ? scored.reduce((sum, c) => sum + Number(c.initial_quality_score), 0) / scored.length : null;
    const dated = [...list].filter((c) => c.collection_date).sort((a, b) => new Date(b.collection_date) - new Date(a.collection_date));
    return {
        totalKg,
        count: list.length,
        avgScore,
        latestDate: dated[0]?.collection_date || null,
    };
});

/* ── Chronological Farm Activity — records are aggregated server-side from
   direct farm_id relationships, then paginated and sorted by event date. ── */
const activityEvents = ref([]);
const activityTotal = ref(0);
const activityPage = ref(1);
const activityNextCursor = ref(null);
const activityHasMore = ref(false);
const activityLoading = ref(false);
const activityError = ref('');
const activityTimezone = ref('UTC');

const activityGroups = computed(() => {
    const groups = new Map();
    activityEvents.value.forEach((event) => {
        const label = event.group_label || 'Date not recorded';
        if (!groups.has(label)) groups.set(label, []);
        groups.get(label).push(event);
    });
    return [...groups].map(([label, events]) => ({ label, events }));
});

async function loadFarmActivity(page = 1, cursor = null) {
    if (activityLoading.value) return;
    activityLoading.value = true;
    activityError.value = '';
    try {
        const response = await axios.get(route('farm.activity.index', props.farm.id), {
            params: { page, ...(cursor ? { cursor } : {}) },
            headers: { Accept: 'application/json' },
        });
        const incoming = response.data?.data || [];
        if (page === 1) {
            activityEvents.value = incoming;
        } else {
            const knownIds = new Set(activityEvents.value.map((event) => event.id));
            activityEvents.value = [...activityEvents.value, ...incoming.filter((event) => !knownIds.has(event.id))];
        }
        activityTotal.value = Number(response.data?.meta?.total || 0);
        activityPage.value = Number(response.data?.meta?.page || page);
        activityNextCursor.value = response.data?.meta?.next_cursor || null;
        activityHasMore.value = Boolean(response.data?.meta?.has_more);
        activityTimezone.value = response.data?.meta?.timezone || 'UTC';
    } catch {
        activityError.value = 'Farm activity could not be loaded.';
    } finally {
        activityLoading.value = false;
    }
}

function formatActivityDate(event) {
    return formatActivityTimestamp(event.event_date || event.recorded_at, event.date_precision);
}

function formatActivityTimestamp(value, precision = 'datetime') {
    if (!value) return 'Date not recorded';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Date not recorded';
    const options = precision === 'date'
        ? { day: '2-digit', month: 'short', year: 'numeric', timeZone: activityTimezone.value }
        : { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: activityTimezone.value };
    return new Intl.DateTimeFormat(undefined, options).format(date);
}

function activityIcon(type) {
    return ({ collection: Coffee, document: Document, practice: Grid, ownership: User })[type] || Calendar;
}

function activityTone(type) {
    return `fp-timeline__marker--${type || 'default'}`;
}
</script>

<template>
    <MainLayout :title="farmName">
        <Head :title="farmName" />

        <div class="fp-page">
            <!-- ── Hero ──────────────────────────────────────────────────── -->
            <div class="fp-hero">
                <div class="fp-hero__text">
                    <div class="fp-hero__title-row">
                        <h1 class="dp-display-md">{{ farmName }}</h1>
                        <span v-if="farm.farm_code" class="fp-code-pill fp-mono">{{ farm.farm_code }}</span>
                        <strong class="fp-status-pill" :class="`fp-status-pill--${farm.is_archived || farm.status !== 'active' ? 'muted' : 'green'}`">
                            <el-icon :size="11"><CircleCheckFilled /></el-icon> {{ farm.is_archived ? 'Archived' : farm.status === 'inactive' ? 'Inactive' : 'Active' }}
                        </strong>
                        <span v-if="hasCoordinates" class="fp-status-pill fp-status-pill--primary">
                            <el-icon :size="11"><LocationFilled /></el-icon> Geofence Locked
                        </span>
                    </div>
                    <p class="fp-subtitle">{{ subtitle }}</p>
                </div>
                <div v-if="canEdit" class="fp-hero__actions">
                    <button type="button" class="fp-btn fp-btn--outline" @click="openEditDialog">
                        <el-icon :size="15"><Edit /></el-icon> Edit Farm
                    </button>
                    <button type="button" class="fp-btn fp-btn--primary" @click="openCollectionDialog">
                        <el-icon :size="15"><Plus /></el-icon> Add Collection
                    </button>
                    <button type="button" class="fp-icon-btn fp-icon-btn--danger" title="Archive farm" @click="deleteDialogOpen = true">
                        <el-icon :size="15"><Delete /></el-icon>
                    </button>
                </div>
                <div v-else-if="canRestore" class="fp-hero__actions">
                    <button type="button" class="fp-btn fp-btn--primary" @click="router.patch(route('farm.restore', farm.id))">Restore Farm</button>
                </div>
            </div>

            <div class="fp-stack">
                <!-- ── Identity: real map + key facts (photo dropped — no
                     Farm column backs one; the map is the honest visual). -->
                <div class="fp-card fp-identity">
                    <div class="fp-identity__map">
                        <div class="fp-map-tile fp-map-tile--lg">
                            <template v-if="hasCoordinates && mapConfigured">
                                <div ref="mapEl" class="fp-map-canvas"></div>
                                <div v-if="!mapReady && !mapFailed" class="fp-map-empty">
                                    <span class="fp-muted">Loading map…</span>
                                </div>
                                <div v-if="mapFailed" class="fp-map-empty">
                                    <el-icon :size="20"><Warning /></el-icon>
                                    <span class="fp-muted">Map failed to load.</span>
                                </div>
                            </template>
                            <div v-else class="fp-map-empty">
                                <el-icon :size="20"><Location /></el-icon>
                                <span class="fp-muted fp-muted--center">
                                    {{ hasCoordinates ? 'Map unavailable — Google Maps is not configured.' : 'No coordinates set for this farm.' }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="fp-identity__facts">
                        <span class="fp-identity__eyebrow">Registered Origin Asset</span>
                        <div class="fp-identity__name">{{ farmName }}</div>
                        <div class="fp-grid-3 fp-identity__grid">
                            <div class="fp-stat-cell"><span><el-icon :size="12"><User /></el-icon> Farmer / Owner</span><strong>{{ ownerName || 'Not linked' }}</strong></div>
                            <div class="fp-stat-cell"><span><el-icon :size="12"><User /></el-icon> Registered By</span><strong>{{ farm.creator?.name || 'Not recorded' }}</strong></div>
                            <div class="fp-stat-cell"><span><el-icon :size="12"><Aim /></el-icon> GPS Centroid</span><strong class="fp-mono">{{ latitudeLabel }}, {{ longitudeLabel }}</strong></div>
                            <div class="fp-stat-cell">
                                <span><el-icon :size="12"><Grid /></el-icon> Total Area</span>
                                <strong>{{ farm.total_area !== null && farm.total_area !== undefined ? `${farm.total_area} ha` : '—' }}</strong>
                            </div>
                            <div class="fp-stat-cell"><span><el-icon :size="12"><Coffee /></el-icon> Primary Crop</span><strong>{{ farm.coffee_type || '—' }}</strong></div>
                            <div class="fp-stat-cell"><span><el-icon :size="12"><ChatDotRound /></el-icon> Phone</span><strong>{{ farm.tel || '—' }}</strong></div>
                            <div class="fp-stat-cell"><span><el-icon :size="12"><Promotion /></el-icon> Email</span><strong class="fp-truncate">{{ farm.email || '—' }}</strong></div>
                        </div>
                        <div class="fp-identity__banner">
                            <el-icon :size="16"><CircleCheckFilled /></el-icon>
                            <span>
                                <strong>{{ collections.length }}</strong> verified collection{{ collections.length === 1 ? '' : 's' }} on file for <span class="fp-mono">{{ farm.farm_code || farmName }}</span>.
                            </span>
                        </div>
                    </div>
                </div>

                <!-- ── Farm Collection Information ──────────────────────── -->
                <div class="fp-card fp-card--flush">
                    <div class="fp-card-head fp-card-head--padded fp-collection-head">
                        <div class="fp-collection-heading">
                            <h2 class="fp-card-title fp-collection-title"><el-icon><Coffee /></el-icon><span>Farm Collection Information</span></h2>
                            <p class="fp-card-desc fp-collection-desc">Recorded coffee intake for this farm.</p>
                        </div>
                        <div class="fp-card-head__actions fp-collection-actions">
                            <span class="fp-total-badge fp-mono">Total Intake: {{ fmtVolume(productionSnapshot.totalKg).value }} {{ fmtVolume(productionSnapshot.totalKg).unit }}</span>
                            <template v-if="canEdit">
                                <input ref="collectionFileInput" type="file" accept=".xlsx,.xls" class="d-none" @change="handleCollectionFileChange">
                                <button type="button" class="fp-btn fp-btn--outline" :disabled="importingCollections" @click="collectionFileInput?.click()">
                                    <el-icon :size="14"><UploadFilled /></el-icon> {{ importingCollections ? 'Importing…' : 'Import Excel' }}
                                </button>
                                <button type="button" class="fp-btn fp-btn--outline" @click="openCollectionDialog">
                                    <el-icon :size="14"><Plus /></el-icon> Add Collection
                                </button>
                            </template>
                        </div>
                    </div>

                    <div v-if="collectionImportResult && collectionImportResultVisible" class="fp-import-panel" :class="{ 'fp-import-panel--warn': collectionImportResult.errors.length }">
                        <div class="fp-import-panel__icon">
                            <el-icon :size="16"><WarningFilled v-if="collectionImportResult.errors.length" /><UploadFilled v-else /></el-icon>
                        </div>
                        <div class="fp-import-panel__body">
                            <div class="fp-import-panel__title">
                                {{ collectionImportResult.imported }} collection{{ collectionImportResult.imported === 1 ? '' : 's' }} imported
                                <span v-if="collectionImportResult.errors.length">, {{ collectionImportResult.errors.length }} row{{ collectionImportResult.errors.length === 1 ? '' : 's' }} skipped</span>
                            </div>
                            <ul v-if="collectionImportResult.errors.length" class="fp-import-panel__list">
                                <li v-for="err in collectionImportResult.errors" :key="err.row">Row {{ err.row }}: {{ err.errors.join(' ') }}</li>
                            </ul>
                        </div>
                        <button type="button" class="fp-import-panel__close" aria-label="Dismiss" @click="collectionImportResultVisible = false">
                            <el-icon :size="14"><Close /></el-icon>
                        </button>
                    </div>

                    <div v-if="collectionRows.length" class="table-responsive">
                        <table class="table align-middle mb-0 fp-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Date</th>
                                    <th>Coffee Type</th>
                                    <th>Variety</th>
                                    <th>Grade</th>
                                    <th class="text-end">Quantity</th>
                                    <th class="text-end">Payment</th>
                                    <th v-if="canEdit" class="text-end"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="c in collectionRows" :key="c.id" class="fp-table-row" @click="openViewCollectionDialog(c)">
                                    <td class="fp-mono fp-muted">{{ c.code }}</td>
                                    <td class="fp-mono fp-table-strong">{{ c.date }}</td>
                                    <td class="fp-muted">{{ c.coffeeType }}</td>
                                    <td class="fp-muted">{{ c.variety }}</td>
                                    <td class="fp-muted">{{ c.grade }}</td>
                                    <td class="text-end fp-table-strong">{{ c.qty }}</td>
                                    <td class="text-end">
                                        <span class="fp-status-pill" :class="`fp-status-pill--${c.tone}`">{{ c.paymentStatus }}</span>
                                    </td>
                                    <td v-if="canEdit" class="text-end fp-table-actions">
                                        <button type="button" class="fp-icon-btn" title="Edit collection" @click.stop="openEditCollectionDialog(c)">
                                            <el-icon :size="14"><Edit /></el-icon>
                                        </button>
                                        <button type="button" class="fp-icon-btn fp-icon-btn--danger" title="Delete collection" @click.stop="openDeleteCollectionDialog(c)">
                                            <el-icon :size="14"><Delete /></el-icon>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="fp-empty">
                        <el-icon :size="20"><Coffee /></el-icon>
                        <p>No collections recorded yet for this farm.</p>
                    </div>
                </div>

                <!-- ── Location & Geolocation + Producer & Governance + Agro-Ecological Metrics ── -->
                <div class="fp-trio">
                    <div class="fp-card">
                        <div class="fp-card-head">
                            <h2 class="fp-card-title"><el-icon><Location /></el-icon> Location &amp; Geolocation</h2>
                        </div>
                        <div class="fp-info-rows">
                            <div class="fp-info-row"><span class="fp-info-row__icon"><el-icon :size="14"><LocationFilled /></el-icon></span><span class="fp-info-row__label">Country</span><span class="fp-info-row__value">{{ farm.country || '—' }}</span></div>
                            <div class="fp-info-row"><span class="fp-info-row__icon"><el-icon :size="14"><Location /></el-icon></span><span class="fp-info-row__label">Region</span><span class="fp-info-row__value">{{ farm.region || '—' }}</span></div>
                            <div class="fp-info-row"><span class="fp-info-row__icon"><el-icon :size="14"><Location /></el-icon></span><span class="fp-info-row__label">District</span><span class="fp-info-row__value">{{ farm.district || '—' }}</span></div>
                            <div class="fp-info-row"><span class="fp-info-row__icon"><el-icon :size="14"><Location /></el-icon></span><span class="fp-info-row__label">Subcounty</span><span class="fp-info-row__value">{{ farm.subcounty || '—' }}</span></div>
                            <div class="fp-info-row"><span class="fp-info-row__icon"><el-icon :size="14"><Location /></el-icon></span><span class="fp-info-row__label">Parish</span><span class="fp-info-row__value">{{ farm.parish || '—' }}</span></div>
                            <div class="fp-info-row"><span class="fp-info-row__icon"><el-icon :size="14"><HomeFilled /></el-icon></span><span class="fp-info-row__label">Village</span><span class="fp-info-row__value">{{ farm.village || '—' }}</span></div>
                            <div class="fp-info-row"><span class="fp-info-row__icon"><el-icon :size="14"><Top /></el-icon></span><span class="fp-info-row__label">Elevation</span><span class="fp-info-row__value">{{ elevationLabel }}</span></div>
                        </div>
                        <div class="fp-loc-coords fp-mt">
                            <span class="fp-loc-coords__icon"><el-icon :size="14"><Aim /></el-icon></span>
                            <span class="fp-loc-coords__label">Coordinates</span>
                            <span class="fp-loc-coords__value fp-mono">{{ latitudeLabel }}, {{ longitudeLabel }}</span>
                        </div>
                    </div>

                    <div class="fp-card">
                        <div class="fp-card-head">
                            <h2 class="fp-card-title"><el-icon><User /></el-icon> Producer &amp; Governance</h2>
                        </div>
                        <template v-if="primaryOwner">
                            <div class="fp-owner">
                                <div class="fp-owner__avatar-wrap">
                                    <div class="fp-owner__avatar">
                                        {{ (primaryOwner.first_name?.[0] || '') + (primaryOwner.last_name?.[0] || '') || '?' }}
                                    </div>
                                </div>
                                <div class="fp-owner__body">
                                    <div class="fp-owner__name">{{ ownerName }}</div>
                                    <div v-if="primaryOwner.farmer_number" class="fp-owner__share">Farmer reference · {{ primaryOwner.farmer_number }}</div>
                                </div>
                            </div>
                            <div class="fp-owner__contacts">
                                <a v-if="primaryOwner.tel" :href="`tel:${primaryOwner.tel}`" class="fp-owner__contact fp-owner__contact--link">
                                    <span class="fp-owner__contact-icon"><el-icon :size="14"><ChatDotRound /></el-icon></span>
                                    <span>{{ primaryOwner.tel }}</span>
                                </a>
                                <a v-if="primaryOwner.email" :href="`mailto:${primaryOwner.email}`" class="fp-owner__contact fp-owner__contact--link">
                                    <span class="fp-owner__contact-icon"><el-icon :size="14"><Promotion /></el-icon></span>
                                    <span class="fp-truncate">{{ primaryOwner.email }}</span>
                                </a>
                            </div>
                        </template>
                        <div v-else class="fp-empty">
                            <el-icon :size="20"><User /></el-icon>
                            <p>No farmer is associated with this farm yet.</p>
                        </div>
                    </div>

                    <div class="fp-card">
                        <div class="fp-card-head">
                            <h2 class="fp-card-title"><el-icon><Grid /></el-icon> Agro-Ecological Metrics</h2>
                            <button v-if="canEdit" type="button" class="fp-chip-add-btn" @click="openAgroMetricsModal()">
                                <el-icon :size="12"><Plus /></el-icon> Add
                            </button>
                        </div>
                        <div class="fp-spec-tiles">
                            <div class="fp-spec-tile">
                                <span class="fp-spec-tile__label">Total Area</span>
                                <div class="fp-spec-tile__value">
                                    <template v-if="farm.total_area !== null && farm.total_area !== undefined">{{ farm.total_area }}<span class="fp-spec-tile__unit">ha</span></template>
                                    <template v-else>—</template>
                                </div>
                            </div>
                            <div class="fp-spec-tile">
                                <span class="fp-spec-tile__label">Coffee Area</span>
                                <div class="fp-spec-tile__value">
                                    <template v-if="farm.coffee_area !== null && farm.coffee_area !== undefined">{{ farm.coffee_area }}<span class="fp-spec-tile__unit">ha</span></template>
                                    <template v-else>—</template>
                                </div>
                            </div>
                        </div>
                        <div class="fp-info-rows">
                            <div class="fp-info-row">
                                <span class="fp-info-row__icon"><el-icon :size="14"><Grid /></el-icon></span>
                                <span class="fp-info-row__label">Soil Type</span>
                                <span class="fp-info-row__value">{{ farm.soil?.name || '—' }}</span>
                            </div>
                            <div class="fp-info-row">
                                <span class="fp-info-row__icon"><el-icon :size="14"><PartlyCloudy /></el-icon></span>
                                <span class="fp-info-row__label">Climate</span>
                                <span class="fp-info-row__value">{{ farm.climate_zone?.name || '—' }}</span>
                            </div>
                            <div class="fp-info-row"><span class="fp-info-row__icon"><el-icon :size="14"><Umbrella /></el-icon></span><span class="fp-info-row__label">Annual Rainfall</span><span class="fp-info-row__value">{{ farm.annual_rainfall_mm != null ? `${farm.annual_rainfall_mm} mm` : '—' }}</span></div>
                            <div class="fp-info-row"><span class="fp-info-row__icon"><el-icon :size="14"><Sunny /></el-icon></span><span class="fp-info-row__label">Temperature</span><span class="fp-info-row__value">{{ farm.minimum_temperature_c != null || farm.maximum_temperature_c != null ? `${farm.minimum_temperature_c ?? '—'} to ${farm.maximum_temperature_c ?? '—'} °C` : (farm.average_temperature_c != null ? `${farm.average_temperature_c} °C average` : '—') }}</span></div>
                            <div class="fp-info-row"><span class="fp-info-row__icon"><el-icon :size="14"><PartlyCloudy /></el-icon></span><span class="fp-info-row__label">Relative Humidity</span><span class="fp-info-row__value">{{ farm.relative_humidity_percent != null ? `${farm.relative_humidity_percent}%` : '—' }}</span></div>
                            <div v-if="farm.climate_reference_year || farm.climate_data_source" class="fp-info-row"><span class="fp-info-row__label">Climate Reference</span><span class="fp-info-row__value">{{ [farm.climate_reference_year, farm.climate_data_source].filter(Boolean).join(' · ') }}</span></div>
                            <div v-if="farm.climate_notes" class="fp-info-row"><span class="fp-info-row__label">Climate Notes</span><span class="fp-info-row__value">{{ farm.climate_notes }}</span></div>
                        </div>
                        <div v-if="hasClimateMetrics && canEdit" class="fp-metric-actions">
                            <el-tooltip content="Edit climate information" placement="top">
                                <button type="button" class="fp-icon-btn" aria-label="Edit climate information" @click="openAgroMetricsModal()"><el-icon><Edit /></el-icon></button>
                            </el-tooltip>
                            <el-tooltip content="Delete climate information" placement="top">
                                <button type="button" class="fp-icon-btn fp-icon-btn--danger" aria-label="Delete climate information" @click="climateDeleteDialogOpen = true"><el-icon><Delete /></el-icon></button>
                            </el-tooltip>
                        </div>
                        <div v-if="!hasAnyAgroMetrics" class="fp-soil-records__empty">
                            No climate or soil metrics have been recorded for this farm. Use Add to add the first record.
                        </div>
                        <div class="fp-metric-block fp-metric-block--inline">
                            <span class="fp-stat-cell__label">Soil Profiles</span>
                            <div v-if="soilProfiles.length" class="fp-soil-records">
                                <article v-for="profile in soilProfiles" :key="profile.id" class="fp-soil-record">
                                    <header class="fp-soil-record__head">
                                        <div class="fp-soil-record__identity">
                                            <span class="fp-soil-record__eyebrow">Soil texture</span>
                                            <h3 class="fp-soil-record__title">{{ soilProfileLabel(profile.item) }}</h3>
                                        </div>
                                        <div class="fp-soil-record__head-right">
                                            <span class="fp-soil-record__date">Recorded {{ formatDocDate(profile.created_at) }}</span>
                                            <div v-if="canEdit" class="fp-soil-record__actions">
                                                <button type="button" class="fp-soil-record__action" aria-label="Edit soil assessment" @click="openAgroMetricsModal(profile)"><el-icon :size="14"><Edit /></el-icon><span>Edit</span></button>
                                                <button type="button" class="fp-soil-record__action fp-soil-record__action--delete" aria-label="Remove soil profile entry" @click="requestDeleteSoilProfile(profile)"><el-icon :size="14"><Delete /></el-icon><span>Remove</span></button>
                                            </div>
                                        </div>
                                    </header>
                                    <dl class="fp-soil-record__measurements">
                                        <div v-if="profile.soil_ph != null" class="fp-soil-record__measurement"><dt>Soil pH</dt><dd>{{ profile.soil_ph }}</dd></div>
                                        <div v-if="profile.drainage" class="fp-soil-record__measurement"><dt>Drainage</dt><dd>{{ profile.drainage }}</dd></div>
                                        <div v-if="profile.fertility_classification" class="fp-soil-record__measurement"><dt>Fertility</dt><dd>{{ profile.fertility_classification }}</dd></div>
                                        <div v-if="profile.organic_matter_percentage != null" class="fp-soil-record__measurement"><dt>Organic matter</dt><dd>{{ profile.organic_matter_percentage }}%</dd></div>
                                    </dl>
                                    <div v-if="profile.data_source" class="fp-soil-record__source"><strong>Source:</strong> {{ profile.data_source }}</div>
                                    <p v-if="profile.description" class="fp-soil-record__notes"><strong>Notes:</strong> {{ profile.description }}</p>
                                    <p v-if="profile.soil_ph == null && !profile.drainage && !profile.fertility_classification && profile.organic_matter_percentage == null && !profile.data_source && !profile.description" class="fp-soil-record__empty">No measurements or notes were recorded for this assessment.</p>
                                </article>
                            </div>
                            <div v-else class="fp-soil-records__empty">
                                <span>No soil assessments have been recorded for this farm.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <section class="fp-card fp-crop-distribution-card">
                    <div class="fp-card-head">
                        <h2 class="fp-card-title"><el-icon><Grid /></el-icon> Crop Distribution</h2>
                        <button v-if="canEdit" type="button" class="fp-chip-add-btn" :disabled="hasUnallocatedCropRecords" :title="hasUnallocatedCropRecords ? 'Enter percentages for the existing crop varieties first' : 'Add a crop allocation'" @click="openCropDistributionModal()"><el-icon :size="12"><Plus /></el-icon> Add</button>
                    </div>
                    <div class="fp-crop-summary">
                        <div><span>Allocated</span><strong>{{ formatAllocation(cropDistributionSummary.allocated_percentage) }}%</strong></div>
                        <div><span>Remaining</span><strong>{{ cropDistributionSummary.unallocated_percentage != null ? `${formatAllocation(cropDistributionSummary.unallocated_percentage)}%` : 'Not determined' }}</strong></div>
                        <div><span>Total Farm Area</span><strong>{{ farm.total_area != null ? `${farm.total_area} ha` : '—' }}</strong></div>
                    </div>
                    <div v-if="cropDistributions.length" class="fp-crop-list">
                        <article v-for="distribution in cropDistributions" :key="distribution.id" class="fp-crop-row">
                            <div class="fp-crop-row__main">
                                <div class="fp-crop-row__identity">
                                    <strong>{{ distribution.crop?.name || distribution.crop_name || (distribution.crop_variety ? 'Coffee' : '—') }}</strong>
                                    <span v-if="distribution.crop_variety?.name">{{ distribution.crop_variety.name }}</span>
                                    <span v-else>Variety not recorded</span>
                                </div>
                                <div class="fp-crop-row__allocation">
                                    <div class="fp-crop-row__share">
                                        <span>{{ distribution.percentage_occupied != null ? `${formatAllocation(distribution.percentage_occupied)}%` : 'Percentage not recorded' }}</span>
                                        <span v-if="cropAreaHectares(distribution) !== null">{{ cropAreaHectares(distribution) }} ha</span>
                                    </div>
                                    <div class="fp-crop-progress" role="progressbar" :aria-valuenow="distribution.percentage_occupied ?? 0" aria-valuemin="0" aria-valuemax="100">
                                        <span :style="{ width: `${Math.min(100, Math.max(0, Number(distribution.percentage_occupied) || 0))}%` }"></span>
                                    </div>
                                </div>
                                <p v-if="distribution.notes" class="fp-crop-row__notes">{{ distribution.notes }}</p>
                            </div>
                            <div class="fp-crop-row__actions">
                                <el-tooltip content="View details" placement="top"><button type="button" class="fp-icon-btn" aria-label="View crop distribution" @click="viewCropDistribution(distribution)"><el-icon><InfoFilled /></el-icon></button></el-tooltip>
                                <el-tooltip v-if="canEdit" content="Edit allocation" placement="top"><button type="button" class="fp-icon-btn" aria-label="Edit crop distribution" @click="openCropDistributionModal(distribution)"><el-icon><Edit /></el-icon></button></el-tooltip>
                                <el-tooltip v-if="canEdit" content="Delete allocation" placement="top"><button type="button" class="fp-icon-btn fp-icon-btn--danger" aria-label="Delete crop distribution" @click="requestDeleteCropDistribution(distribution)"><el-icon><Delete /></el-icon></button></el-tooltip>
                            </div>
                        </article>
                    </div>
                    <div v-else class="fp-crop-empty">No crop varieties have been recorded for this farm. Add the first allocation to get started.</div>
                    <p v-if="hasUnallocatedCropRecords" class="fp-crop-warning">Enter a percentage for every existing variety before adding another crop allocation. This keeps the remaining area accurate.</p>
                </section>

                <!-- ── Production Snapshot + Sustainability Metrics + Active Certifications ── -->
                <div class="fp-trio">
                    <div class="fp-card">
                        <div class="fp-card-head">
                            <h2 class="fp-card-title"><el-icon><Coffee /></el-icon> Production Snapshot</h2>
                        </div>
                        <div class="fp-spec-tiles">
                            <div class="fp-spec-tile">
                                <span class="fp-spec-tile__label">Total Intake</span>
                                <div class="fp-spec-tile__value">{{ fmtVolume(productionSnapshot.totalKg).value }}<span class="fp-spec-tile__unit">{{ fmtVolume(productionSnapshot.totalKg).unit }}</span></div>
                            </div>
                            <div class="fp-spec-tile">
                                <span class="fp-spec-tile__label">Collections</span>
                                <div class="fp-spec-tile__value">{{ productionSnapshot.count }}</div>
                            </div>
                        </div>
                        <div class="fp-info-rows">
                            <div class="fp-info-row">
                                <span class="fp-info-row__icon"><el-icon :size="14"><Medal /></el-icon></span>
                                <span class="fp-info-row__label">Avg Quality</span>
                                <span class="fp-info-row__value">{{ productionSnapshot.avgScore !== null ? `${productionSnapshot.avgScore.toFixed(1)} / 100` : '—' }}</span>
                            </div>
                            <div class="fp-info-row">
                                <span class="fp-info-row__icon"><el-icon :size="14"><Calendar /></el-icon></span>
                                <span class="fp-info-row__label">Last Intake</span>
                                <span class="fp-info-row__value">{{ productionSnapshot.latestDate || '—' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="fp-card">
                        <div class="fp-card-head">
                            <h2 class="fp-card-title"><el-icon><CircleCheckFilled /></el-icon> Sustainability Metrics</h2>
                            <button v-if="canEdit" type="button" class="fp-chip-add-btn" @click="openMetricModal()"><el-icon :size="12"><Plus /></el-icon> Add</button>
                        </div>
                        <div class="fp-sustainability-categories">
                            <section v-for="category in populatedSustainabilityMetricCategories" :key="category.key" class="fp-sustainability-category">
                                <header class="fp-sustainability-category__head">
                                    <div class="fp-sustainability-category__title"><el-icon><component :is="category.icon" /></el-icon><h3>{{ category.label }}</h3></div>
                                </header>
                                <div class="fp-sustainability-metric-list">
                                    <article v-for="metric in metricsForCategory(category.key)" :key="metric.id" class="fp-sustainability-metric">
                                        <div class="fp-sustainability-metric__copy">
                                            <strong>{{ metric.metric_name }}</strong>
                                            <span>{{ metricValue(metric) }}</span>
                                            <small v-if="metric.observation_date">Observed {{ formatDocDate(metric.observation_date) }}</small>
                                        </div>
                                        <div class="fp-sustainability-metric__actions">
                                            <el-tooltip content="View details" placement="top"><button type="button" class="fp-icon-btn" aria-label="View metric details" @click="viewMetric(metric)"><el-icon><InfoFilled /></el-icon></button></el-tooltip>
                                            <el-tooltip v-if="canEdit" content="Edit metric" placement="top"><button type="button" class="fp-icon-btn" aria-label="Edit metric" @click="openMetricModal(category.key, metric)"><el-icon><Edit /></el-icon></button></el-tooltip>
                                            <el-tooltip v-if="canEdit" content="Delete metric" placement="top"><button type="button" class="fp-icon-btn fp-icon-btn--danger" aria-label="Delete metric" @click="requestDeleteMetric(metric)"><el-icon><Delete /></el-icon></button></el-tooltip>
                                        </div>
                                    </article>
                                </div>
                            </section>
                        </div>
                        <div class="fp-metric-footer">
                            <div class="fp-metric-block">
                                <div class="fp-metric-block__head">
                                    <span class="fp-stat-cell__label">Sustainability Practices</span>
                                    <button v-if="canEdit" type="button" class="fp-chip-add-btn" @click="practiceDialogOpen = true">
                                        <el-icon :size="12"><Plus /></el-icon> Add
                                    </button>
                                </div>
                                <div v-if="sustainabilityPractices.length" class="fp-chip-row">
                                    <span v-for="practice in sustainabilityPractices" :key="practice.id" class="fp-chip" :class="{ 'fp-chip--removable': canEdit }" :title="practice.description || ''">
                                        {{ practiceLabel(practice.practice) }}
                                        <button v-if="canEdit" type="button" class="fp-chip__remove" aria-label="Remove practice" @click="requestDeletePractice(practice)">
                                            <el-icon :size="10"><Delete /></el-icon>
                                        </button>
                                    </span>
                                </div>
                                <span v-else class="fp-muted">None recorded</span>
                            </div>
                        </div>
                    </div>

                    <div class="fp-card">
                        <div class="fp-card-head">
                            <h2 class="fp-card-title"><el-icon><Medal /></el-icon> Active Certifications</h2>
                            <button v-if="canEdit" type="button" class="fp-chip-add-btn" @click="openCertificationModal()"><el-icon :size="12"><Plus /></el-icon> Add</button>
                        </div>
                        <div v-if="certificationList.length" class="fp-cert-list">
                            <article v-for="cert in certificationList" :key="cert.id" class="fp-cert-item" :class="{ 'fp-cert-item--active': cert.status === 'active' }">
                                <div class="fp-cert-item__body">
                                    <div class="fp-cert-item__title"><div class="fp-cert-item__name">{{ cert.certification_name }}</div><span class="fp-cert-status" :class="`fp-cert-status--${certificationStatusTone(cert.status)}`">{{ cert.status }}</span></div>
                                    <div class="fp-cert-item__facts">
                                        <span v-if="cert.certificate_number">Certificate {{ cert.certificate_number }}</span>
                                        <span v-if="cert.issuing_body">{{ cert.issuing_body }}</span>
                                        <span v-if="cert.issue_date">Issued {{ formatDocDate(cert.issue_date) }}</span>
                                        <span>Expires {{ certificationDate(cert.expiry_date) }}</span>
                                    </div>
                                    <p v-if="cert.scope" class="fp-cert-item__scope">{{ cert.scope }}</p>
                                    <p v-if="cert.is_approaching_expiry" class="fp-cert-item__warning"><el-icon><WarningFilled /></el-icon> Expires in {{ cert.days_until_expiry }} {{ cert.days_until_expiry === 1 ? 'day' : 'days' }}</p>
                                    <p v-else-if="cert.status === 'active' && !cert.expiry_date" class="fp-cert-item__no-expiry">No expiry date recorded</p>
                                </div>
                                <div class="fp-cert-item__actions">
                                    <el-tooltip content="View details" placement="top"><button type="button" class="fp-icon-btn" aria-label="View certification details" @click="viewCertification(cert)"><el-icon><InfoFilled /></el-icon></button></el-tooltip>
                                    <el-tooltip v-if="cert.document_download_url" content="Download certificate" placement="top"><a class="fp-icon-btn" :href="cert.document_download_url" :aria-label="`Download ${cert.certification_name} document`"><el-icon><Download /></el-icon></a></el-tooltip>
                                    <el-tooltip v-if="canEdit" content="Edit certification" placement="top"><button type="button" class="fp-icon-btn" aria-label="Edit certification" @click="openCertificationModal(cert)"><el-icon><Edit /></el-icon></button></el-tooltip>
                                    <el-tooltip v-if="canEdit" content="Delete certification" placement="top"><button type="button" class="fp-icon-btn fp-icon-btn--danger" aria-label="Delete certification" @click="requestDeleteCertification(cert)"><el-icon><Delete /></el-icon></button></el-tooltip>
                                </div>
                            </article>
                        </div>
                        <div v-else class="fp-empty">
                            <el-icon :size="20"><Medal /></el-icon>
                            <p>No certifications recorded for this farm.</p>
                        </div>
                    </div>
                </div>

                <!-- ── Farm Weather ───────────────────────────────────────── -->
                <div class="fp-card">
                    <div class="fp-card-head">
                        <h2 class="fp-card-title">Farm Weather</h2>
                        <div class="fp-weather-heading-meta">
                            <span class="fp-weather-range">4-month view</span>
                            <el-icon :size="18" class="fp-card-head-icon"><Sunny /></el-icon>
                        </div>
                    </div>

                    <div class="fp-weather-location">
                        <span class="fp-weather-location__icon"><el-icon><Location /></el-icon></span>
                        <div class="fp-weather-location__copy">
                            <span class="fp-weather-location__label">Farm location</span>
                            <strong>{{ weatherDashboard.location || 'Location not recorded' }}</strong>
                        </div>
                        <span class="fp-weather-status"><span></span><el-icon aria-hidden="true"><InfoFilled /></el-icon> Verified weather unavailable</span>
                    </div>

                    <div class="fp-weather-overview">
                        <section class="fp-weather-current" aria-labelledby="farm-current-weather-title">
                            <div class="fp-weather-section-heading">
                                <span class="fp-weather-section-heading__icon fp-weather-section-heading__icon--current"><el-icon><Sunny /></el-icon></span>
                                <div>
                                    <h3 id="farm-current-weather-title">Current conditions</h3>
                                    <p>Current observation</p>
                                </div>
                            </div>
                            <div class="fp-weather-current__value">
                                <span class="fp-weather-current__condition">
                                    <span class="fp-weather-current__icon" :style="weatherIconStyle(currentWeather)"><el-icon><component :is="weatherIcon(currentWeather)" /></el-icon></span>
                                    {{ weatherCurrentAvailable ? (currentWeather.condition || 'Condition unavailable') : 'Unavailable' }}
                                </span>
                                <strong>{{ weatherValue(currentWeather.temperature_c, '°C') }}</strong>
                            </div>
                            <div class="fp-weather-current__updated"><el-icon aria-hidden="true"><Calendar /></el-icon> Last updated: {{ currentWeather.updated_at || 'Unavailable' }}</div>
                        </section>

                        <div class="fp-weather-notice" role="status">
                            <el-icon><InfoFilled /></el-icon>
                            <div>
                                <strong>Verified weather data is not connected</strong>
                                <p>The stored regional sample records have no provider or observation source, so they are not presented as live conditions or farm forecasts.</p>
                                <span>Data source: {{ weatherDashboard.source || 'No verified provider configured' }}</span>
                            </div>
                        </div>
                    </div>

                    <section class="fp-weather-forecast" aria-labelledby="farm-weather-forecast-title">
                        <div class="fp-weather-section-heading fp-weather-section-heading--row">
                            <div class="fp-weather-section-heading__copy">
                                <span class="fp-weather-section-heading__icon fp-weather-section-heading__icon--forecast"><el-icon aria-hidden="true"><Calendar /></el-icon></span>
                                <div>
                                <h3 id="farm-weather-forecast-title">Four calendar months</h3>
                                <p>Current month and the next three months · forecast values appear when verified data is available</p>
                                </div>
                            </div>
                            <span class="fp-weather-data-type">Forecast</span>
                        </div>
                        <div class="fp-weather-grid">
                            <article v-for="month in weatherMonths" :key="month.key" class="fp-weather-card">
                                <div class="fp-weather-card__head">
                                    <div class="fp-weather-card__date">
                                        <strong>{{ month.month }}</strong>
                                        <span>{{ month.year }}</span>
                                    </div>
                                <span class="fp-weather-card__unavailable" :style="weatherIconStyle(month)" :aria-label="`${month.month} forecast unavailable`"><el-icon><component :is="weatherIcon(month)" /></el-icon></span>
                                </div>
                                <div class="fp-weather-card__condition">{{ month.condition || 'Forecast unavailable' }}</div>
                                <div class="fp-weather-card__facts">
                                    <div><span><el-icon aria-hidden="true"><Sunny /></el-icon> Average</span><strong>{{ weatherValue(month.average_temperature_c, '°C') }}</strong></div>
                                    <div><span><el-icon aria-hidden="true"><Top /></el-icon> Min / max</span><strong>{{ weatherTemperatureRange(month) }}</strong></div>
                                    <div><span><el-icon aria-hidden="true"><Umbrella /></el-icon> Rainfall</span><strong>{{ weatherValue(month.rainfall_mm, ' mm') }}</strong></div>
                                    <div><span><el-icon aria-hidden="true"><Cloudy /></el-icon> Humidity</span><strong>{{ weatherValue(month.humidity_percentage, '%') }}</strong></div>
                                </div>
                                <p class="fp-weather-card__source">{{ month.source || 'No verified forecast source' }}</p>
                            </article>
                        </div>
                    </section>

                    <section class="fp-weather-trends" aria-labelledby="farm-weather-trends-title">
                        <div class="fp-weather-section-heading fp-weather-section-heading--row">
                            <div class="fp-weather-section-heading__copy">
                                <span class="fp-weather-section-heading__icon fp-weather-section-heading__icon--trends"><el-icon aria-hidden="true"><Grid /></el-icon></span>
                                <div>
                                <h3 id="farm-weather-trends-title">Weather trends</h3>
                                <p>Monthly trends use forecast data only; historical observations are kept separate.</p>
                                </div>
                            </div>
                        </div>
                        <div class="fp-weather-trend-grid">
                            <article class="fp-weather-trend-card">
                                <h4><el-icon aria-hidden="true"><Umbrella /></el-icon> Expected rainfall</h4>
                                <div v-if="hasRainfallTrend" class="fp-weather-chart"><Line :data="rainfallChartData" :options="weatherChartOptions" /></div>
                                <div v-else class="fp-weather-chart-empty"><el-icon><Umbrella /></el-icon><span>No verified rainfall forecast data available.</span></div>
                            </article>
                            <article class="fp-weather-trend-card">
                                <h4><el-icon aria-hidden="true"><Sunny /></el-icon> Average temperature</h4>
                                <div v-if="hasTemperatureTrend" class="fp-weather-chart"><Line :data="temperatureChartData" :options="weatherChartOptions" /></div>
                                <div v-else class="fp-weather-chart-empty"><el-icon><Sunny /></el-icon><span>No verified average-temperature forecast data available.</span></div>
                            </article>
                        </div>
                    </section>

                    <div class="fp-weather-history" role="status">
                        <div class="fp-weather-history__heading"><el-icon aria-hidden="true"><Calendar /></el-icon><span><strong>Historical observations</strong><small>Stored separately from forecasts.</small></span></div>
                        <p>{{ weatherDashboard.historical_observations?.length ? 'Historical observations are available.' : 'No historical weather observations recorded for this farm.' }}</p>
                    </div>
                </div>

                <!-- ── Chronological Farm Activity ───────────────────────── -->
                <div class="fp-card">
                    <div class="fp-card-head">
                        <h2 class="fp-card-title fp-card-title--lg"><el-icon><Calendar /></el-icon> Chronological Farm Activity</h2>
                        <span class="fp-status-pill fp-status-pill--green">
                            {{ activityLoading && activityTotal === 0 ? 'Loading activity…' : `${activityTotal} Recorded Event${activityTotal === 1 ? '' : 's'}` }}
                        </span>
                    </div>
                    <p class="fp-card-desc">Recorded collections, farm documents, agricultural practices and ownership records, ordered by event date.</p>
                    <div v-if="activityLoading && !activityEvents.length" class="fp-activity-state" role="status">
                        <span class="fp-activity-spinner" aria-hidden="true"></span> Loading farm activity…
                    </div>
                    <div v-else-if="activityError && !activityEvents.length" class="fp-activity-state fp-activity-state--error" role="alert">
                        <span>{{ activityError }}</span>
                        <button type="button" class="fp-btn fp-btn--secondary" @click="loadFarmActivity(1)">Retry</button>
                    </div>
                    <div v-else-if="activityGroups.length" class="fp-timeline">
                        <section v-for="group in activityGroups" :key="group.label" class="fp-timeline__group">
                            <h3 class="fp-timeline__group-title">{{ group.label }}</h3>
                            <div class="fp-timeline__items">
                                <article v-for="event in group.events" :key="event.id" class="fp-timeline__item">
                                    <span class="fp-timeline__marker" :class="activityTone(event.type)">
                                        <el-icon><component :is="activityIcon(event.type)" /></el-icon>
                                    </span>
                                    <div class="fp-timeline__body">
                                        <div class="fp-timeline__row">
                                            <div class="fp-timeline__title-wrap">
                                                <span class="fp-timeline__label">{{ event.title }}</span>
                                                <span class="fp-timeline__category">{{ event.category }}</span>
                                            </div>
                                            <span class="fp-timeline__date fp-mono">{{ event.date_label }} · {{ formatActivityDate(event) }}</span>
                                        </div>
                                        <p v-if="event.type === 'collection' && event.date_precision === 'date' && event.recorded_at" class="fp-timeline__recorded-date">
                                            Recorded on · {{ formatActivityTimestamp(event.recorded_at) }}
                                        </p>
                                        <p v-if="event.description" class="fp-timeline__detail">{{ event.description }}</p>
                                        <div v-if="event.reference || event.status" class="fp-timeline__meta">
                                            <span v-if="event.reference" class="fp-timeline__reference">{{ event.reference }}</span>
                                            <span v-if="event.status" class="fp-timeline__status">{{ event.status }}</span>
                                        </div>
                                        <Link v-if="event.source_route" :href="event.source_route" class="fp-timeline__link">Open collection</Link>
                                    </div>
                                </article>
                            </div>
                        </section>
                        <div v-if="activityError" class="fp-activity-more-error" role="alert">
                            <span>{{ activityError }}</span>
                            <button type="button" class="fp-btn fp-btn--secondary" @click="loadFarmActivity(activityPage + 1, activityNextCursor)">Retry</button>
                        </div>
                        <button v-if="activityHasMore" type="button" class="fp-btn fp-btn--secondary fp-activity-load-more" :disabled="activityLoading" @click="loadFarmActivity(activityPage + 1, activityNextCursor)">
                            {{ activityLoading ? 'Loading…' : 'Load more activity' }}
                        </button>
                    </div>
                    <div v-else-if="activityError" class="fp-activity-state fp-activity-state--error" role="alert">
                        <span>{{ activityError }}</span>
                        <button type="button" class="fp-btn fp-btn--secondary" @click="loadFarmActivity(1)">Retry</button>
                    </div>
                    <div v-else class="fp-empty">
                        <el-icon :size="20"><Calendar /></el-icon>
                        <p>Farm activity will appear here as collections, documents, practices and ownership relationships are recorded.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Edit Farm modal (creator only) ─────────────────────────── -->
        <el-dialog v-model="editDialogOpen" width="min(720px, calc(100vw - 2rem))" align-center destroy-on-close :close-on-click-modal="false" class="fp-modal">
            <template #header>
                <div class="fp-modal__head">
                    <div class="fp-modal__head-icon"><el-icon :size="18"><Edit /></el-icon></div>
                    <div class="fp-modal__head-text">
                        <div class="fp-modal__eyebrow">Farm Profile</div>
                        <div class="fp-modal__title">Edit Farm</div>
                    </div>
                </div>
            </template>

            <form id="edit-farm-form" class="fp-modal__body" @submit.prevent="submitEditFarm">
                <div class="fp-grid-2">
                    <div class="fp-field fp-field--span2">
                        <label class="fp-field__label">Farm Name <span class="fp-req">*</span></label>
                        <el-input v-model="editForm.name" class="fp-field-input" :class="{ 'fp-field-input--error': editForm.errors.name }" />
                        <InputError class="fp-field__error" :message="editForm.errors.name" />
                    </div>

                    <div class="fp-field">
                        <label class="fp-field__label">Coffee Type</label>
                        <el-input v-model="editForm.coffee_type" placeholder="e.g. Arabica" class="fp-field-input" />
                        <InputError class="fp-field__error" :message="editForm.errors.coffee_type" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Status</label>
                        <el-select v-model="editForm.status" class="fp-field-input w-100">
                            <el-option label="Active" value="active" />
                            <el-option label="Inactive" value="inactive" />
                        </el-select>
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Phone</label>
                        <el-input v-model="editForm.tel" placeholder="e.g. +256 700 000000" class="fp-field-input" :class="{ 'fp-field-input--error': editForm.errors.tel }" />
                        <InputError class="fp-field__error" :message="editForm.errors.tel" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Email</label>
                        <el-input v-model="editForm.email" placeholder="e.g. farm@example.com" class="fp-field-input" :class="{ 'fp-field-input--error': editForm.errors.email }" />
                        <InputError class="fp-field__error" :message="editForm.errors.email" />
                    </div>

                    <div class="fp-field">
                        <label class="fp-field__label">Country</label>
                        <el-input v-model="editForm.country" class="fp-field-input" />
                        <InputError class="fp-field__error" :message="editForm.errors.country" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Region</label>
                        <el-input v-model="editForm.region" class="fp-field-input" />
                        <InputError class="fp-field__error" :message="editForm.errors.region" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">District</label>
                        <el-input v-model="editForm.district" class="fp-field-input" />
                        <InputError class="fp-field__error" :message="editForm.errors.district" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">County</label>
                        <el-input v-model="editForm.county" class="fp-field-input" />
                        <InputError class="fp-field__error" :message="editForm.errors.county" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Sub-county</label>
                        <el-input v-model="editForm.subcounty" class="fp-field-input" />
                        <InputError class="fp-field__error" :message="editForm.errors.subcounty" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Parish</label>
                        <el-input v-model="editForm.parish" class="fp-field-input" />
                        <InputError class="fp-field__error" :message="editForm.errors.parish" />
                    </div>
                    <div class="fp-field fp-field--span2">
                        <label class="fp-field__label">Village</label>
                        <el-input v-model="editForm.village" class="fp-field-input" />
                        <InputError class="fp-field__error" :message="editForm.errors.village" />
                    </div>
                </div>

                <div class="fp-modal__section">
                    <div class="fp-modal__section-head">
                        <div class="fp-modal__section-title">Coordinates &amp; Size</div>
                        <button type="button" class="fp-btn fp-btn--outline" :disabled="geocoding" @click="locateFromAddress">
                            <el-icon :size="14"><Location /></el-icon> {{ geocoding ? 'Locating…' : 'Locate from address' }}
                        </button>
                    </div>
                    <span v-if="geocodeError" class="fp-field__error d-block mb-2">{{ geocodeError }}</span>

                    <div class="fp-grid-2">
                        <div class="fp-field">
                            <label class="fp-field__label">Latitude</label>
                            <el-input v-model="editForm.latitude" type="number" step="0.0000001" class="fp-field-input" :class="{ 'fp-field-input--error': editForm.errors.latitude }" />
                            <InputError class="fp-field__error" :message="editForm.errors.latitude" />
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">Longitude</label>
                            <el-input v-model="editForm.longitude" type="number" step="0.0000001" class="fp-field-input" :class="{ 'fp-field-input--error': editForm.errors.longitude }" />
                            <InputError class="fp-field__error" :message="editForm.errors.longitude" />
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">Elevation (m)</label>
                            <el-input v-model="editForm.elevation" type="number" step="0.01" class="fp-field-input" :class="{ 'fp-field-input--error': editForm.errors.elevation }" />
                            <InputError class="fp-field__error" :message="editForm.errors.elevation" />
                        </div>
                        <div class="fp-field">
                            <label class="fp-field__label">Total Area (ha)</label>
                            <el-input v-model="editForm.total_area" type="number" min="0" step="0.01" class="fp-field-input" :class="{ 'fp-field-input--error': editForm.errors.total_area }" />
                            <InputError class="fp-field__error" :message="editForm.errors.total_area" />
                        </div>
                        <div class="fp-field fp-field--span2">
                            <label class="fp-field__label">Coffee Area (ha)</label>
                            <el-input v-model="editForm.coffee_area" type="number" min="0" step="0.01" class="fp-field-input" :class="{ 'fp-field-input--error': editForm.errors.coffee_area }" />
                            <InputError class="fp-field__error" :message="editForm.errors.coffee_area" />
                        </div>
                    </div>
                </div>

            </form>

            <template #footer>
                <div class="fp-modal__footer">
                    <button type="submit" form="edit-farm-form" class="fp-btn fp-btn--primary" :disabled="editForm.processing">
                        {{ editForm.processing ? 'Saving…' : 'Save Changes' }}
                    </button>
                </div>
            </template>
        </el-dialog>

        <!-- ── Archive Farm modal ───────────────────────────────────────── -->
        <ConfirmDialog
            v-model="deleteDialogOpen"
            eyebrow="Farm Profile"
            title="Archive Farm"
            :message="`Archive ${farmName}? The farm and all collection and traceability history will remain available to administrators.`"
            confirm-text="Archive Farm"
            :auto-close="false"
            :loading="deletingFarm"
            @confirm="deleteFarm"
        />

        <!-- ── Add Collection modal ─────────────────────────────────────── -->
        <el-dialog v-model="collectionDialogOpen" width="min(600px, calc(100vw - 2rem))" align-center destroy-on-close :close-on-click-modal="false" class="fp-modal">
            <template #header>
                <div class="fp-modal__head">
                    <div class="fp-modal__head-icon"><el-icon :size="18"><Coffee /></el-icon></div>
                    <div class="fp-modal__head-text">
                        <div class="fp-modal__eyebrow">Farm Profile</div>
                        <div class="fp-modal__title">{{ collectionDialogTitle }}</div>
                    </div>
                </div>
            </template>

            <form id="collection-form" novalidate class="fp-modal__body" @submit.prevent="submitCollectionForm">
                <div class="fp-grid-2">
                    <div class="fp-field">
                        <label class="fp-field__label">Collection Date</label>
                        <el-date-picker v-model="collectionForm.collection_date" type="date" value-format="YYYY-MM-DD" placeholder="Select date" :disabled-date="disableFutureDates" class="fp-field-input w-100" :class="{ 'fp-field-input--error': collectionForm.errors.collection_date }" />
                        <InputError class="fp-field__error" :message="collectionForm.errors.collection_date" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Variety</label>
                        <el-select v-model="collectionForm.variety" placeholder="Select crop variety" clearable class="fp-field-input w-100" :class="{ 'fp-field-input--error': collectionForm.errors.variety }">
                            <el-option v-for="option in varietyOptions" :key="option" :label="option" :value="option" />
                        </el-select>
                        <InputError class="fp-field__error" :message="collectionForm.errors.variety" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Harvest Season</label>
                        <el-select v-model="collectionForm.harvest_season" placeholder="Select season" clearable class="fp-field-input w-100" :class="{ 'fp-field-input--error': collectionForm.errors.harvest_season }">
                            <el-option v-for="option in harvestSeasonOptions" :key="option" :label="option" :value="option" />
                        </el-select>
                        <InputError class="fp-field__error" :message="collectionForm.errors.harvest_season" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Quantity</label>
                        <el-input-number v-model="collectionForm.quantity" :min="0.01" :precision="2" class="fp-field-input w-100" :class="{ 'fp-field-input--error': collectionForm.errors.quantity }" />
                        <InputError class="fp-field__error" :message="collectionForm.errors.quantity" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Unit</label>
                        <el-select v-model="collectionForm.unit" placeholder="Select unit" class="fp-field-input w-100" :class="{ 'fp-field-input--error': collectionForm.errors.unit }">
                            <el-option v-for="option in collectionUnitOptions" :key="option" :label="option" :value="option" />
                        </el-select>
                        <InputError class="fp-field__error" :message="collectionForm.errors.unit" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Initial Moisture %</label>
                        <el-input-number v-model="collectionForm.initial_moisture" :min="0" :max="100" :precision="2" class="fp-field-input w-100" :class="{ 'fp-field-input--error': collectionForm.errors.initial_moisture }" />
                        <InputError class="fp-field__error" :message="collectionForm.errors.initial_moisture" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Initial Defects</label>
                        <el-input-number v-model="collectionForm.initial_defects" :min="0" :precision="2" class="fp-field-input w-100" :class="{ 'fp-field-input--error': collectionForm.errors.initial_defects }" />
                        <InputError class="fp-field__error" :message="collectionForm.errors.initial_defects" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Initial Grade</label>
                        <el-input v-model="collectionForm.initial_grade" placeholder="e.g. Grade A" class="fp-field-input" :class="{ 'fp-field-input--error': collectionForm.errors.initial_grade }" />
                        <InputError class="fp-field__error" :message="collectionForm.errors.initial_grade" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Initial Quality Score</label>
                        <el-input-number v-model="collectionForm.initial_quality_score" :min="0" :max="100" :precision="2" class="fp-field-input w-100" :class="{ 'fp-field-input--error': collectionForm.errors.initial_quality_score }" />
                        <InputError class="fp-field__error" :message="collectionForm.errors.initial_quality_score" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Collection Price</label>
                        <el-input-number v-model="collectionForm.collection_price" :min="0" :precision="2" class="fp-field-input w-100" :class="{ 'fp-field-input--error': collectionForm.errors.collection_price }" />
                        <InputError class="fp-field__error" :message="collectionForm.errors.collection_price" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Currency</label>
                        <el-input v-model="collectionForm.currency" placeholder="USD" maxlength="3" class="fp-field-input" :class="{ 'fp-field-input--error': collectionForm.errors.currency }" />
                        <InputError class="fp-field__error" :message="collectionForm.errors.currency" />
                    </div>
                    <div class="fp-field">
                        <label class="fp-field__label">Payment Status</label>
                        <el-select v-model="collectionForm.payment_status" placeholder="Select payment status" popper-class="fp-payment-status-popper" class="fp-field-input w-100" :class="{ 'fp-field-input--error': collectionForm.errors.payment_status }">
                            <el-option v-for="option in collectionPaymentStatusOptions" :key="option" :label="collectionPaymentStatusOption(option).label" :value="option">
                                <div class="fp-status-option">
                                    <span class="fp-status-option__dot" :class="`fp-status-option__dot--${collectionPaymentStatusOption(option).tone}`"></span>
                                    <span class="fp-status-option__copy">
                                        <strong>{{ collectionPaymentStatusOption(option).label }}</strong>
                                        <small>{{ collectionPaymentStatusOption(option).description }}</small>
                                    </span>
                                </div>
                            </el-option>
                        </el-select>
                        <InputError class="fp-field__error" :message="collectionForm.errors.payment_status" />
                    </div>
                    <div class="fp-field fp-field--span2">
                        <label class="fp-field__label">Reference</label>
                        <el-input v-model="collectionForm.reference" placeholder="Payment / lot reference" class="fp-field-input" :class="{ 'fp-field-input--error': collectionForm.errors.reference }" />
                        <InputError class="fp-field__error" :message="collectionForm.errors.reference" />
                    </div>
                    <div class="fp-field fp-field--span2">
                        <label class="fp-field__label">Notes</label>
                        <el-input v-model="collectionForm.notes" type="textarea" :rows="3" class="fp-field-input" :class="{ 'fp-field-input--error': collectionForm.errors.notes }" />
                        <InputError class="fp-field__error" :message="collectionForm.errors.notes" />
                    </div>
                </div>
            </form>

            <template #footer>
                <div class="fp-modal__footer">
                    <button type="submit" form="collection-form" class="fp-btn fp-btn--primary" :disabled="collectionForm.processing">
                        {{ collectionSubmitLabel }}
                    </button>
                </div>
            </template>
        </el-dialog>

        <!-- ── View Collection modal ────────────────────────────────────── -->
        <el-dialog v-model="viewCollectionDialogOpen" width="min(560px, calc(100vw - 2rem))" align-center class="fp-modal">
            <template #header>
                <div class="fp-modal__head">
                    <div class="fp-modal__head-icon"><el-icon :size="18"><Coffee /></el-icon></div>
                    <div class="fp-modal__head-text">
                        <div class="fp-modal__eyebrow">Farm Collections</div>
                        <div class="fp-modal__title">{{ collectionToView?.coffee_type || 'Collection' }} · {{ collectionToView?.collection_date || '—' }}</div>
                    </div>
                </div>
            </template>

            <div v-if="collectionToView" class="fp-modal__body">
                <div class="fp-collection-hero">
                    <div class="fp-collection-hero__qty">
                        <span class="fp-collection-hero__label"><el-icon :size="12"><Box /></el-icon> Quantity Collected</span>
                        <div class="fp-collection-hero__value">
                            {{ collectionToView.quantity !== null && collectionToView.quantity !== undefined ? Number(collectionToView.quantity).toLocaleString() : '—' }}
                            <span class="fp-collection-hero__unit">{{ collectionToView.unit || 'kg' }}</span>
                        </div>
                    </div>
                    <span class="fp-status-pill" :class="`fp-status-pill--${collectionToViewTone}`">{{ collectionToViewPaymentStatus }}</span>
                </div>

                <div class="fp-view-section">
                    <div class="fp-view-section__title"><el-icon :size="12"><InfoFilled /></el-icon> Collection Details</div>
                    <div class="fp-grid-2">
                        <div class="fp-stat-cell"><span><el-icon :size="12"><Coffee /></el-icon> Coffee Type</span><strong>{{ collectionToView.coffee_type || '—' }}</strong></div>
                        <div class="fp-stat-cell"><span><el-icon :size="12"><Grid /></el-icon> Variety</span><strong>{{ collectionToView.variety || '—' }}</strong></div>
                        <div class="fp-stat-cell"><span><el-icon :size="12"><Sunny /></el-icon> Harvest Season</span><strong>{{ collectionToView.harvest_season || '—' }}</strong></div>
                        <div class="fp-stat-cell"><span><el-icon :size="12"><Calendar /></el-icon> Collection Date</span><strong>{{ collectionToView.collection_date || '—' }}</strong></div>
                    </div>
                </div>

                <div class="fp-view-section">
                    <div class="fp-view-section__title"><el-icon :size="12"><CircleCheckFilled /></el-icon> Quality Assessment</div>
                    <div class="fp-grid-3">
                        <div class="fp-stat-cell"><span><el-icon :size="12"><Umbrella /></el-icon> Moisture</span><strong>{{ collectionToView.initial_moisture !== null && collectionToView.initial_moisture !== undefined ? `${collectionToView.initial_moisture}%` : '—' }}</strong></div>
                        <div class="fp-stat-cell"><span><el-icon :size="12"><Warning /></el-icon> Defects</span><strong>{{ collectionToView.initial_defects !== null && collectionToView.initial_defects !== undefined ? collectionToView.initial_defects : '—' }}</strong></div>
                        <div class="fp-stat-cell"><span><el-icon :size="12"><Medal /></el-icon> Grade</span><strong>{{ collectionToView.initial_grade || '—' }}</strong></div>
                        <div class="fp-stat-cell fp-field--span2"><span><el-icon :size="12"><CircleCheckFilled /></el-icon> Quality Score</span><strong>{{ collectionToView.initial_quality_score !== null && collectionToView.initial_quality_score !== undefined ? `${collectionToView.initial_quality_score} / 100` : '—' }}</strong></div>
                    </div>
                </div>

                <div class="fp-view-section">
                    <div class="fp-view-section__title"><el-icon :size="12"><Money /></el-icon> Payment</div>
                    <div class="fp-grid-2">
                        <div class="fp-stat-cell"><span><el-icon :size="12"><Money /></el-icon> Collection Price</span><strong>{{ collectionToView.collection_price !== null && collectionToView.collection_price !== undefined ? `${collectionToView.currency || 'USD'} ${Number(collectionToView.collection_price).toLocaleString()}` : '—' }}</strong></div>
                        <div class="fp-stat-cell"><span><el-icon :size="12"><Ticket /></el-icon> Reference</span><strong>{{ collectionToView.reference || '—' }}</strong></div>
                    </div>
                </div>

                <div v-if="collectionToView.notes" class="fp-view-section">
                    <div class="fp-view-section__title"><el-icon :size="12"><Memo /></el-icon> Notes</div>
                    <p class="fp-collection-notes">{{ collectionToView.notes }}</p>
                </div>

                <p class="fp-muted">Recorded {{ formatDocDate(collectionToView.created_at) }}</p>
            </div>

            <template #footer>
                <div class="fp-modal__footer">
                    <button type="button" class="fp-btn fp-btn--outline" @click="viewCollectionDialogOpen = false">Close</button>
                    <button v-if="canEdit" type="button" class="fp-btn fp-btn--danger" @click="openDeleteCollectionDialog(collectionToView)">
                        <el-icon :size="14"><Delete /></el-icon> Delete
                    </button>
                    <button v-if="canEdit" type="button" class="fp-btn fp-btn--primary" @click="editCollectionFromView">
                        <el-icon :size="14"><Edit /></el-icon> Edit
                    </button>
                </div>
            </template>
        </el-dialog>

        <!-- ── Delete Collection modal ──────────────────────────────────── -->
        <ConfirmDialog
            v-model="deleteCollectionDialogOpen"
            eyebrow="Farm Collections"
            title="Delete Collection"
            :message="collectionDeleteMessage"
            confirm-text="Delete Collection"
            :auto-close="false"
            :loading="deletingCollection"
            @confirm="deleteCollection"
        />

        <AddFarmSustainabilityPracticeModal
            v-if="canEdit"
            v-model="practiceDialogOpen"
            :farm-id="farm.id"
            :practice-options="sustainabilityPracticeOptions"
        />

        <FarmSustainabilityMetricModal
            v-if="canEdit"
            v-model="metricModalOpen"
            :farm-id="farm.id"
            :categories="sustainabilityMetricCategories"
            :category="metricModalCategory"
            :metric="metricBeingEdited"
        />

        <FarmCropDistributionModal
            v-if="canEdit"
            v-model="cropDistributionModalOpen"
            :farm-id="farm.id"
            :crop-options="cropOptions"
            :crop-variety-options="cropVarietyOptions"
            :distribution="cropDistributionBeingEdited"
        />

        <FarmCertificationModal
            v-if="canEdit"
            v-model="certificationModalOpen"
            :farm-id="farm.id"
            :certification-options="certificationOptions"
            :certification="certificationBeingEdited"
        />

        <el-dialog v-model="certificationDetailsOpen" width="min(560px, calc(100vw - 2rem))" align-center class="fp-modal">
            <template #header><div class="fp-modal__head"><div class="fp-modal__head-icon"><el-icon><Medal /></el-icon></div><div class="fp-modal__head-text"><div class="fp-modal__eyebrow">Farm Certification</div><div class="fp-modal__title">{{ certificationInDetails?.certification_name }}</div></div></div></template>
            <div v-if="certificationInDetails" class="fp-modal__body fp-cert-detail">
                <div class="fp-cert-detail__status"><span class="fp-cert-status" :class="`fp-cert-status--${certificationStatusTone(certificationInDetails.status)}`">{{ certificationInDetails.status }}</span><span v-if="certificationInDetails.is_approaching_expiry" class="fp-cert-item__warning">Expires in {{ certificationInDetails.days_until_expiry }} days</span></div>
                <div v-if="certificationInDetails.certification_type" class="fp-info-row"><span class="fp-info-row__label">Type</span><span class="fp-info-row__value">{{ certificationInDetails.certification_type }}</span></div>
                <div v-if="certificationInDetails.certificate_number" class="fp-info-row"><span class="fp-info-row__label">Certificate number</span><span class="fp-info-row__value">{{ certificationInDetails.certificate_number }}</span></div>
                <div v-if="certificationInDetails.issuing_body" class="fp-info-row"><span class="fp-info-row__label">Issuing body</span><span class="fp-info-row__value">{{ certificationInDetails.issuing_body }}</span></div>
                <div v-if="certificationInDetails.issue_date" class="fp-info-row"><span class="fp-info-row__label">Issue date</span><span class="fp-info-row__value">{{ formatDocDate(certificationInDetails.issue_date) }}</span></div>
                <div class="fp-info-row"><span class="fp-info-row__label">Expiry date</span><span class="fp-info-row__value">{{ certificationDate(certificationInDetails.expiry_date) }}</span></div>
                <div v-if="certificationInDetails.scope" class="fp-info-row"><span class="fp-info-row__label">Scope</span><span class="fp-info-row__value">{{ certificationInDetails.scope }}</span></div>
                <div v-if="certificationInDetails.notes" class="fp-info-row"><span class="fp-info-row__label">Notes</span><span class="fp-info-row__value">{{ certificationInDetails.notes }}</span></div>
                <div v-if="certificationInDetails.created_by?.name" class="fp-info-row"><span class="fp-info-row__label">Recorded by</span><span class="fp-info-row__value">{{ certificationInDetails.created_by.name }}</span></div>
                <div class="fp-info-row"><span class="fp-info-row__label">Supporting document</span><span class="fp-info-row__value">
                    <a v-if="certificationInDetails.document_download_url" :href="certificationInDetails.document_download_url">Download {{ certificationInDetails.document_name }}</a>
                    <span v-else>Not attached</span>
                </span></div>
            </div>
        </el-dialog>

        <el-dialog v-model="cropDistributionDetailsOpen" width="min(480px, calc(100vw - 2rem))" align-center class="fp-modal">
            <template #header><div class="fp-modal__head"><div class="fp-modal__head-icon"><el-icon><Grid /></el-icon></div><div class="fp-modal__head-text"><div class="fp-modal__eyebrow">Crop Distribution</div><div class="fp-modal__title">{{ cropDistributionInDetails?.crop_variety?.name || 'Crop details' }}</div></div></div></template>
            <div v-if="cropDistributionInDetails" class="fp-modal__body fp-crop-detail">
                <div class="fp-info-row"><span class="fp-info-row__label">Crop</span><span class="fp-info-row__value">{{ cropDistributionInDetails.crop?.name || cropDistributionInDetails.crop_name || (cropDistributionInDetails.crop_variety ? 'Coffee' : '—') }}</span></div>
                <div v-if="cropDistributionInDetails.crop_variety?.name" class="fp-info-row"><span class="fp-info-row__label">Crop variety</span><span class="fp-info-row__value">{{ cropDistributionInDetails.crop_variety.name }}</span></div>
                <div class="fp-info-row"><span class="fp-info-row__label">Farm area occupied</span><span class="fp-info-row__value">{{ cropDistributionInDetails.percentage_occupied != null ? `${formatAllocation(cropDistributionInDetails.percentage_occupied)}%` : 'Not recorded' }}</span></div>
                <div v-if="cropAreaHectares(cropDistributionInDetails) !== null" class="fp-info-row"><span class="fp-info-row__label">Equivalent area</span><span class="fp-info-row__value">{{ cropAreaHectares(cropDistributionInDetails) }} ha</span></div>
                <div v-if="cropDistributionInDetails.notes" class="fp-info-row"><span class="fp-info-row__label">Notes</span><span class="fp-info-row__value">{{ cropDistributionInDetails.notes }}</span></div>
            </div>
        </el-dialog>

        <el-dialog v-model="metricDetailsOpen" width="min(520px, calc(100vw - 2rem))" align-center class="fp-modal">
            <template #header><div class="fp-modal__head"><div class="fp-modal__head-icon"><el-icon><InfoFilled /></el-icon></div><div class="fp-modal__head-text"><div class="fp-modal__eyebrow">{{ metricInDetails ? metricCategoryLabel(metricInDetails.category) : 'Sustainability' }}</div><div class="fp-modal__title">{{ metricInDetails?.metric_name }}</div></div></div></template>
            <div v-if="metricInDetails" class="fp-modal__body fp-metric-detail">
                <p v-if="metricInDetails.description">{{ metricInDetails.description }}</p>
                <div v-if="metricInDetails.measured_value !== null && metricInDetails.measured_value !== undefined" class="fp-info-row"><span class="fp-info-row__label">Measured value</span><span class="fp-info-row__value">{{ metricValue(metricInDetails) }}</span></div>
                <div v-if="metricInDetails.observation_date" class="fp-info-row"><span class="fp-info-row__label">Observation date</span><span class="fp-info-row__value">{{ formatDocDate(metricInDetails.observation_date) }}</span></div>
                <div v-if="metricInDetails.assessment_method" class="fp-info-row"><span class="fp-info-row__label">Assessment method</span><span class="fp-info-row__value">{{ metricInDetails.assessment_method }}</span></div>
                <div v-if="metricInDetails.data_source" class="fp-info-row"><span class="fp-info-row__label">Data source</span><span class="fp-info-row__value">{{ metricInDetails.data_source }}</span></div>
                <div v-if="metricInDetails.notes" class="fp-info-row"><span class="fp-info-row__label">Notes</span><span class="fp-info-row__value">{{ metricInDetails.notes }}</span></div>
                <div v-if="metricInDetails.created_by?.name" class="fp-info-row"><span class="fp-info-row__label">Recorded by</span><span class="fp-info-row__value">{{ metricInDetails.created_by.name }}</span></div>
            </div>
        </el-dialog>

        <AgroEcologicalMetricsModal
            v-if="canEdit"
            v-model="agroMetricsDialogOpen"
            :farm="farm"
            :soil-type-options="soilTypeOptions"
            :climate-type-options="climaticZoneOptions"
            :soil-texture-options="soilProfileOptions"
            :soil-profile="soilProfileToEdit"
        />

        <ConfirmDialog
            v-model="deletePracticeDialogOpen"
            eyebrow="Farm Profile"
            title="Remove Practice"
            :message="deletePracticeMessage"
            confirm-text="Remove Practice"
            :auto-close="false"
            :loading="deletingPractice"
            @confirm="confirmDeletePractice"
        />

        <ConfirmDialog
            v-model="deleteSoilProfileDialogOpen"
            eyebrow="Farm Profile"
            title="Remove Soil Profile"
            :message="deleteSoilProfileMessage"
            confirm-text="Remove Soil Profile"
            :auto-close="false"
            :loading="deletingSoilProfile"
            @confirm="confirmDeleteSoilProfile"
        />
        <ConfirmDialog
            v-model="metricDeleteDialogOpen"
            eyebrow="Sustainability Metrics"
            title="Delete Metric"
            :message="metricPendingDeletion ? `Delete ${metricPendingDeletion.metric_name}? This sustainability record will be removed.` : ''"
            confirm-text="Delete Metric"
            :auto-close="false"
            :loading="deletingMetric"
            @confirm="confirmDeleteMetric"
        />
        <ConfirmDialog
            v-model="certificationDeleteOpen"
            eyebrow="Farm Certifications"
            title="Delete Certification"
            :message="certificationPendingDeletion ? `Delete ${certificationPendingDeletion.certification_name} and its attached certificate document?` : ''"
            confirm-text="Delete Certification"
            :auto-close="false"
            :loading="deletingCertification"
            @confirm="confirmDeleteCertification"
        />
        <ConfirmDialog
            v-model="cropDistributionDeleteOpen"
            eyebrow="Crop Distribution"
            title="Delete Crop Allocation"
            :message="cropDistributionPendingDeletion ? `Remove ${cropDistributionPendingDeletion.crop_variety?.name || 'this variety'} from the farm distribution?` : ''"
            confirm-text="Delete Allocation"
            :auto-close="false"
            :loading="deletingCropDistribution"
            @confirm="confirmDeleteCropDistribution"
        />
        <ConfirmDialog
            v-model="climateDeleteDialogOpen"
            eyebrow="Farm Profile"
            title="Delete Climate Metrics"
            message="Remove this farm's climate measurements and classification? Soil assessments will be preserved."
            confirm-text="Delete Climate Metrics"
            :auto-close="false"
            :loading="deletingClimateMetrics"
            @confirm="deleteClimateMetrics"
        />
    </MainLayout>
</template>

<style scoped>
.fp-page {
    display: flex;
    flex-direction: column;
    gap: 24px;
    font-family: var(--dp-font-sans);
}

/* ── Hero ────────────────────────────────────────────────────────────── */
.fp-hero { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 16px; }
.fp-hero__text { max-width: 720px; }
.fp-hero__text h1 { color: var(--dp-primary); }
.fp-hero__title-row { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; }
.fp-subtitle { font-size: 14px; line-height: 1.6; color: var(--dp-on-surface-variant); margin: 8px 0 0; }
.fp-hero__actions { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }

.fp-code-pill {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 6px;
    background: var(--dp-surface-container-high);
    color: var(--dp-on-surface-variant);
    font-size: 11.5px;
    font-weight: 700;
}

/* ── Identity card (map + key facts) ──────────────────────────────────── */
.fp-identity { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 24px; align-items: center; }
.fp-map-tile--lg { height: 100%; min-height: 260px; }
.fp-identity__facts { display: flex; flex-direction: column; gap: 10px; min-width: 0; }
.fp-identity__eyebrow { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--dp-outline); }
.fp-identity__name { font-size: 20px; font-weight: 800; color: var(--dp-on-surface); padding-bottom: 12px; border-bottom: 1px solid var(--dp-outline-variant); }
.fp-identity__grid { padding: 4px 0 4px; }
.fp-identity__banner {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 6px;
    padding: 11px 14px;
    border-radius: 8px;
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface-variant);
    font-size: var(--dp-content-font-size);
}
.fp-identity__banner .el-icon { color: var(--dp-primary); flex-shrink: 0; }
.fp-identity__banner strong { color: var(--dp-on-surface); }

/* ── Traceability Pipeline ─────────────────────────────────────────────── */
.fp-card-title--lg { font-size: 14px; text-transform: none; letter-spacing: 0; color: var(--dp-on-surface); }
.fp-card-title--lg .el-icon { color: var(--dp-primary); }
.fp-card-desc { font-size: var(--dp-content-font-size); color: var(--dp-on-surface-variant); margin: -8px 0 18px; }

/* ── Active certifications card ────────────────────────────────────────── */
.fp-cert-list { display: flex; flex-direction: column; gap: 10px; }
.fp-cert-item { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 12px 14px; border:1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-low); }
.fp-cert-item--active { border-color: color-mix(in srgb, #15803d 35%, var(--dp-outline-variant)); background: color-mix(in srgb, #15803d 4%, var(--dp-surface-container-low)); }
.fp-cert-item__body { display:grid; gap:7px; min-width: 0; flex:1; }
.fp-cert-item__title { display:flex; align-items:center; flex-wrap:wrap; gap:9px; }
.fp-cert-item__name { font-size: var(--dp-content-font-size); font-weight: 700; color: var(--dp-on-surface); }
.fp-cert-item__facts { display:flex; flex-wrap:wrap; gap:5px 14px; color:var(--dp-on-surface-variant); font-size:11px; }
.fp-cert-item__scope { margin:0; color:var(--dp-on-surface-variant); font-size:11px; line-height:1.45; white-space:pre-line; }
.fp-cert-item__warning { display:flex; align-items:center; gap:4px; margin:0; color:#b45309; font-size:11px; font-weight:650; }
.fp-cert-item__no-expiry { margin:0; color:var(--dp-outline); font-size:10.5px; }
.fp-cert-item__actions { display:flex; flex-shrink:0; align-items:center; gap:5px; }
.fp-cert-item__actions a.fp-icon-btn { text-decoration:none; }
.fp-cert-status { display:inline-flex; align-items:center; width:max-content; padding:3px 8px; border-radius:999px; font-size:10px; font-weight:750; text-transform:capitalize; }
.fp-cert-status--green { color:#166534; background:#dcfce7; }
.fp-cert-status--amber { color:#92400e; background:#fef3c7; }
.fp-cert-status--red { color:#991b1b; background:#fee2e2; }
.fp-cert-status--muted { color:#4b5563; background:#e5e7eb; }
.fp-cert-detail { display:grid; gap:8px; }
.fp-cert-detail__status { display:flex; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:6px; }
.fp-cert-detail a { color:var(--dp-primary); text-decoration:underline; overflow-wrap:anywhere; }
@media(max-width:640px) { .fp-cert-item { flex-direction:column; } .fp-cert-item__actions { width:100%; justify-content:flex-end; } }

/* ── Total-intake badge (Farm Collections card head) ──────────────────── */
.fp-total-badge {
    display: inline-flex;
    align-items: center;
    padding: 5px 12px;
    border-radius: 6px;
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface-variant);
    font-size: var(--dp-content-font-size);
    font-weight: 700;
}

/* ── Chronological activity timeline ──────────────────────────────────── */
.fp-timeline { display: flex; flex-direction: column; gap: 20px; }
.fp-timeline__group { min-width: 0; }
.fp-timeline__group-title { margin: 0 0 10px; color: var(--dp-on-surface-variant); font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
.fp-timeline__items { position: relative; display: flex; flex-direction: column; gap: 14px; }
.fp-timeline__items::before { content: ''; position: absolute; left: 15px; top: 28px; bottom: 28px; width: 2px; background: var(--dp-outline-variant); }
.fp-timeline__item { position: relative; display: flex; align-items: flex-start; gap: 12px; min-width: 0; }
.fp-timeline__marker { z-index: 1; flex: 0 0 32px; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border: 3px solid var(--dp-surface-container-lowest); border-radius: 50%; box-shadow: 0 0 0 1px var(--dp-outline-variant); }
.fp-timeline__marker--collection { background: #ecfdf5; color: #047857; }
.fp-timeline__marker--document { background: #eff6ff; color: #1d4ed8; }
.fp-timeline__marker--practice { background: #f0fdf4; color: #15803d; }
.fp-timeline__marker--default { background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); }
.fp-timeline__body { flex: 1; min-width: 0; }
.fp-timeline__row { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.fp-timeline__label { font-size: 13px; font-weight: 700; color: var(--dp-on-surface); }
.fp-timeline__date { font-size: 10.5px; color: var(--dp-outline); flex-shrink: 0; }
.fp-timeline__recorded-date { margin: 3px 0 0; color: var(--dp-outline); font-size: 10.5px; }
.fp-timeline__detail { font-size: 12px; color: var(--dp-on-surface-variant); margin: 3px 0 0; }
.fp-timeline__title-wrap { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.fp-timeline__category, .fp-timeline__status { padding: 2px 7px; border-radius: 999px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 700; }
.fp-timeline__meta { display: flex; gap: 7px; align-items: center; margin-top: 5px; flex-wrap: wrap; }
.fp-timeline__reference { color: var(--dp-outline); font-size: 10.5px; font-family: var(--dp-mono-font-family, monospace); overflow-wrap: anywhere; }
.fp-timeline__link { display: inline-block; margin-top: 6px; color: var(--dp-primary); font-size: 11px; font-weight: 700; text-decoration: none; }
.fp-timeline__link:hover { text-decoration: underline; }
.fp-activity-state { display: flex; justify-content: center; align-items: center; gap: 10px; min-height: 72px; color: var(--dp-on-surface-variant); font-size: 13px; }
.fp-activity-state--error, .fp-activity-more-error { justify-content: space-between; color: #b42318; }
.fp-activity-more-error { display: flex; align-items: center; gap: 12px; font-size: 12px; }
.fp-activity-spinner { width: 16px; height: 16px; border: 2px solid var(--dp-outline-variant); border-top-color: var(--dp-primary); border-radius: 50%; animation: fp-activity-spin .7s linear infinite; }
.fp-activity-load-more { align-self: center; margin-top: 4px; }
@keyframes fp-activity-spin { to { transform: rotate(360deg); } }
@media (max-width: 640px) {
    .fp-timeline__row { align-items: flex-start; flex-direction: column; gap: 4px; }
    .fp-timeline__date { white-space: normal; }
    .fp-activity-state--error, .fp-activity-more-error { align-items: flex-start; flex-direction: column; }
}

/* ── Buttons ─────────────────────────────────────────────────────────── */
.fp-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 36px;
    padding: 0 16px;
    border: 1px solid transparent;
    border-radius: 6px;
    font-size: var(--dp-content-font-size);
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: opacity 0.15s ease, background 0.15s ease;
}
.fp-btn--outline { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); border-color: var(--dp-outline-variant); }
.fp-btn--outline:hover { background: var(--dp-surface-container-low); }
.fp-btn--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.fp-btn--primary:hover:not(:disabled) { opacity: 0.88; }
.fp-btn--primary:disabled { opacity: 0.6; cursor: default; }
.fp-btn--danger { background: var(--dp-error); color: var(--dp-on-error); }
.fp-btn--danger:disabled { opacity: 0.6; cursor: default; }
.fp-btn--danger-outline { background: var(--dp-surface-container-lowest); color: var(--dp-error); border-color: var(--dp-outline-variant); }
.fp-btn--danger-outline:hover { background: var(--dp-error-container); border-color: var(--dp-error-container); }
.fp-btn--block { width: 100%; }
.fp-btn:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: 2px; }
.fp-mt { margin-top: 14px; }
.fp-metric-actions { display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-top: 12px; }

.fp-icon-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 6px;
    border: none;
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface-variant);
    cursor: pointer;
    text-decoration: none;
    transition: background 0.15s ease, color 0.15s ease;
}
.fp-icon-btn:hover { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.fp-icon-btn--danger:hover { background: var(--dp-error-container); color: var(--dp-error); }
.fp-icon-btn:focus-visible { outline: 2px solid var(--dp-primary); outline-offset: 2px; }

/* ── Layout ──────────────────────────────────────────────────────────── */
.fp-card {
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--dp-outline-variant);
    border-radius: var(--dp-card-radius);
    padding: 22px;
}
.fp-card-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--dp-on-surface-variant);
    margin: 0 0 16px;
}
.fp-card-title .el-icon { color: var(--dp-outline); font-size: 15px; }
.fp-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
.fp-card-head .fp-card-title { margin-bottom: 0; }

.fp-muted { color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.fp-muted--center { text-align: center; }

/* ── Page layout ───────────────────────────────────────────────────────── */
.fp-stack { display: flex; flex-direction: column; gap: 20px; }
.fp-pair { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; align-items: stretch; }
.fp-pair > .fp-card { height: 100%; display: flex; flex-direction: column; }
.fp-trio { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; align-items: stretch; }
.fp-trio > .fp-card { height: 100%; display: flex; flex-direction: column; }
.fp-card-head-icon { color: var(--dp-outline); flex-shrink: 0; }
.fp-card-head--padded { padding: 22px 22px 0; margin-bottom: 8px; }
.fp-card-head__actions { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
.fp-collection-head { align-items: flex-start; flex-wrap: wrap; }
.fp-collection-heading { flex: 1 1 280px; min-width: 0; }
.fp-collection-title { align-items: flex-start; gap: 8px; line-height: 1.35; }
.fp-collection-title .el-icon { flex: 0 0 auto; margin-top: 1px; }
.fp-collection-title span { min-width: 0; overflow-wrap: normal; word-break: normal; }
.fp-collection-desc { max-width: 100%; margin: 4px 0 0; line-height: 1.45; }
.fp-collection-actions { min-width: 0; flex: 0 1 auto; flex-wrap: wrap; justify-content: flex-end; }

.fp-import-panel { display: flex; align-items: flex-start; gap: 12px; margin: 0 22px 16px; padding: 14px 16px; border-radius: 10px; background: var(--dp-surface-container-low); }
.fp-import-panel--warn { background: #fffbeb; }
.fp-import-panel__icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: var(--dp-secondary-container);
    color: var(--dp-on-secondary-container);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.fp-import-panel--warn .fp-import-panel__icon { background: #fde68a; color: #92400e; }
.fp-import-panel__body { flex: 1; min-width: 0; }
.fp-import-panel__title { font-size: var(--dp-content-font-size); font-weight: 700; color: var(--dp-on-surface); }
.fp-import-panel__list { margin: 8px 0 0; padding-left: 18px; font-size: var(--dp-content-font-size); color: var(--dp-on-surface-variant); display: flex; flex-direction: column; gap: 3px; }
.fp-import-panel__close {
    width: 26px;
    height: 26px;
    border-radius: 6px;
    border: none;
    background: transparent;
    color: var(--dp-on-surface-variant);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
}
.fp-import-panel__close:hover { background: var(--dp-surface-container-low); }
.fp-mono { font-family: var(--dp-font-mono); }
.fp-truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block; max-width: 100%; }
.fp-stat-cell__label { display: block; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--dp-outline); margin-bottom: 6px; }

/* ── Crop distribution ───────────────────────────────────────────────── */
.fp-crop-summary { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin-bottom:16px; }
.fp-crop-summary > div { display:grid; gap:4px; padding:12px 14px; border-radius:7px; background:var(--dp-surface-container-low); }
.fp-crop-summary span { color:var(--dp-on-surface-variant); font-size:10px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; }
.fp-crop-summary strong { color:var(--dp-on-surface); font-size:16px; font-weight:750; }
.fp-crop-list { display:grid; gap:8px; }
.fp-crop-row { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:12px 14px; border:1px solid color-mix(in srgb,var(--dp-outline-variant) 55%,transparent); border-radius:7px; }
.fp-crop-row__main { display:grid; flex:1; min-width:0; gap:8px; }
.fp-crop-row__identity { display:flex; align-items:baseline; flex-wrap:wrap; gap:8px; }
.fp-crop-row__identity strong { color:var(--dp-on-surface); font-size:12px; }
.fp-crop-row__identity span { color:var(--dp-on-surface-variant); font-size:12px; }
.fp-crop-row__allocation { display:grid; gap:5px; max-width:540px; }
.fp-crop-row__share { display:flex; justify-content:space-between; gap:12px; color:var(--dp-on-surface-variant); font-size:10.5px; }
.fp-crop-progress { height:7px; overflow:hidden; border-radius:999px; background:var(--dp-surface-container-high); }
.fp-crop-progress > span { display:block; height:100%; border-radius:inherit; background:var(--dp-primary); transition:width .2s ease; }
.fp-crop-row__notes { margin:0; color:var(--dp-outline); font-size:11px; overflow-wrap:anywhere; }
.fp-crop-row__actions { display:flex; flex-shrink:0; align-items:center; gap:5px; }
.fp-crop-empty { padding:18px; border:1px dashed var(--dp-outline-variant); border-radius:7px; color:var(--dp-on-surface-variant); font-size:12px; }
.fp-crop-warning { margin:10px 0 0; color:var(--dp-on-surface-variant); font-size:11px; line-height:1.45; }
.fp-crop-detail { display:grid; gap:8px; }
.fp-crop-detail .fp-info-row { margin:0; }

/* ── Sustainability metrics ───────────────────────────────────────────── */
.fp-sustainability-categories { display:grid; gap:10px; margin:0 0 20px; }
.fp-sustainability-category { min-width:0; padding:12px; border:1px solid color-mix(in srgb, var(--dp-outline-variant) 45%, transparent); border-radius:8px; background:var(--dp-surface-container-lowest); }
.fp-sustainability-category__head { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:8px; }
.fp-sustainability-category__title { display:flex; align-items:center; gap:8px; min-width:0; color:var(--dp-on-surface-variant); }
.fp-sustainability-category__title h3 { margin:0; color:var(--dp-on-surface); font-size:12px; font-weight:700; }
.fp-sustainability-metric-list { display:grid; gap:6px; }
.fp-sustainability-metric { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:9px 10px; border-radius:6px; background:var(--dp-surface-container-low); }
.fp-sustainability-metric__copy { display:grid; gap:2px; min-width:0; }
.fp-sustainability-metric__copy strong { overflow-wrap:anywhere; color:var(--dp-on-surface); font-size:11.5px; }
.fp-sustainability-metric__copy span { color:var(--dp-on-surface-variant); font-size:11px; }
.fp-sustainability-metric__copy small { color:var(--dp-outline); font-size:10px; }
.fp-sustainability-metric__actions { display:flex; flex-shrink:0; align-items:center; gap:7px; }
.fp-sustainability-category__empty { padding:10px; border:1px dashed var(--dp-outline-variant); border-radius:6px; color:var(--dp-on-surface-variant); font-size:11px; }
.fp-metric-detail { display:grid; gap:8px; }
.fp-metric-detail > p { margin:0 0 4px; color:var(--dp-on-surface-variant); font-size:13px; line-height:1.55; }
.fp-metric-footer {
    margin-top: 18px;
    padding-top: 18px;
    border-top: 1px solid color-mix(in srgb, var(--dp-outline-variant) 25%, transparent);
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.fp-metric-block--inline {
    margin-top: 18px;
    padding-top: 18px;
    border-top: 1px solid color-mix(in srgb, var(--dp-outline-variant) 25%, transparent);
}
.fp-metric-block__head { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px; }
.fp-metric-block__head .fp-stat-cell__label { margin-bottom: 0; }
.fp-chip-add-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border: none;
    border-radius: 999px;
    background: var(--dp-surface-container-high);
    color: var(--dp-on-surface-variant);
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: background .15s ease, color .15s ease;
}
.fp-chip-add-btn:hover { background: var(--dp-primary); color: var(--dp-on-primary); }
.fp-chip-add-btn:disabled { opacity:.5; cursor:not-allowed; }
.fp-chip-row { display: flex; flex-wrap: wrap; gap: 6px; }
.fp-soil-records { display: grid; gap: 10px; }
.fp-soil-record {
    min-width: 0;
    padding: 14px 16px;
    border: 1px solid var(--dp-outline-variant);
    border-radius: 8px;
    background: var(--dp-surface);
}
.fp-soil-record__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
.fp-soil-record__identity { min-width: 0; }
.fp-soil-record__eyebrow { display: block; color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
.fp-soil-record__title { margin: 3px 0 0; color: var(--dp-on-surface); font-size: 14px; font-weight: 700; }
.fp-soil-record__head-right { display: flex; align-items: flex-end; flex-direction: column; gap: 8px; flex-shrink: 0; }
.fp-soil-record__date { color: var(--dp-on-surface-variant); font-size: 11px; }
.fp-soil-record__actions { display: flex; align-items: center; gap: 6px; }
.fp-soil-record__action { display: inline-flex; align-items: center; gap: 4px; padding: 4px 7px; border: 0; border-radius: 5px; background: transparent; color: var(--dp-on-surface-variant); font: inherit; font-size: 11px; cursor: pointer; }
.fp-soil-record__action:hover { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.fp-soil-record__action--delete:hover { background: color-mix(in srgb, var(--dp-error) 10%, transparent); color: var(--dp-error); }
.fp-soil-record__measurements { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin: 12px 0 0; }
.fp-soil-record__measurement { min-width: 0; padding: 8px 10px; border-radius: 6px; background: var(--dp-surface-container-low); }
.fp-soil-record__measurement dt { color: var(--dp-on-surface-variant); font-size: 10px; }
.fp-soil-record__measurement dd { margin: 3px 0 0; overflow-wrap: anywhere; color: var(--dp-on-surface); font-size: 12px; font-weight: 600; }
.fp-soil-record__source, .fp-soil-record__notes, .fp-soil-record__empty { margin: 10px 0 0; color: var(--dp-on-surface-variant); font-size: 11px; line-height: 1.5; overflow-wrap: anywhere; }
.fp-soil-record__source strong, .fp-soil-record__notes strong { color: var(--dp-on-surface); font-weight: 600; }
.fp-soil-records__empty { padding: 14px; border: 1px dashed var(--dp-outline-variant); border-radius: 8px; color: var(--dp-on-surface-variant); font-size: 12px; }
@media (max-width: 640px) {
    .fp-soil-record__head { flex-direction: column; gap: 8px; }
    .fp-soil-record__head-right { align-items: flex-start; width: 100%; }
    .fp-soil-record__measurements { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
.fp-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 11px;
    border-radius: 999px;
    background: var(--dp-surface-container-high);
    color: var(--dp-on-surface-variant);
    font-size: 11.5px;
    font-weight: 700;
}
.fp-chip--removable { padding-right: 6px; }
.fp-chip__remove {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 16px;
    height: 16px;
    border: none;
    border-radius: 50%;
    background: color-mix(in srgb, var(--dp-on-surface-variant) 15%, transparent);
    color: inherit;
    cursor: pointer;
    flex-shrink: 0;
    transition: background .15s ease, color .15s ease;
}
.fp-chip__remove:hover { background: var(--dp-error); color: var(--dp-on-error); }

/* ── Flush-padding table card (Farm Collections) ──────────────────────── */
.fp-card--flush { padding: 0; overflow: hidden; }
.fp-table thead th {
    background: var(--dp-surface-container-low);
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--dp-on-surface-variant);
    padding: 12px 22px;
    border-bottom-color: transparent;
    white-space: nowrap;
}
.fp-table tbody td { padding: 14px 22px; font-size: var(--dp-content-font-size); border-color: color-mix(in srgb, var(--dp-outline-variant) 25%, transparent); vertical-align: middle; }
.fp-table-row { cursor: pointer; transition: background 0.12s ease; }
.fp-table-row:hover { background: var(--dp-surface-container-low); }
.fp-table-row:last-child td { border-bottom: none; }
.fp-table-strong { font-weight: 700; color: var(--dp-on-surface); }

/* ── Farm owner card ─────────────────────────────────────────────────── */
.fp-owner { display: flex; align-items: center; gap: 14px; margin-bottom: 18px; }
.fp-owner__avatar-wrap { position: relative; flex-shrink: 0; }
.fp-owner__avatar {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--dp-primary), #3a3a3a);
    color: var(--dp-on-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    font-weight: 800;
}
.fp-owner__name { font-size: 15px; font-weight: 700; color: var(--dp-on-surface); margin-bottom: 5px; }
.fp-owner__share { font-size: var(--dp-content-font-size); font-weight: 600; color: var(--dp-on-surface-variant); }

.fp-owner__co-list {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid var(--dp-outline-variant);
}
.fp-owner__co-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 4px 6px;
    font-size: var(--dp-content-font-size);
    font-weight: 600;
    color: var(--dp-on-surface-variant);
}
.fp-owner__co-share { color: var(--dp-on-surface); }

.fp-owner__contacts { display: flex; flex-direction: column; gap: 4px; }
.fp-owner__contact {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 6px;
    border-radius: 9px;
    font-size: var(--dp-content-font-size);
    font-weight: 600;
    color: var(--dp-on-surface-variant);
    text-decoration: none;
    transition: background 0.12s ease;
}
.fp-owner__contact span:last-child { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.fp-owner__contact--link:hover { background: var(--dp-surface-container-low); color: var(--dp-on-surface); }
.fp-owner__contact-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: var(--dp-surface-container-low);
    color: var(--dp-outline);
    flex-shrink: 0;
}

.fp-info-rows { display: flex; flex-direction: column; gap: 4px; }
.fp-info-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 6px;
    border-radius: 9px;
    transition: background 0.12s ease;
}
.fp-info-row:hover { background: var(--dp-surface-container-low); }
.fp-info-row__icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: var(--dp-surface-container-low);
    color: var(--dp-outline);
    flex-shrink: 0;
}
.fp-info-row__label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--dp-outline); width: 86px; flex-shrink: 0; }
.fp-info-row__value { font-size: var(--dp-content-font-size); font-weight: 700; color: var(--dp-on-surface); min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; }

/* ── Location card ───────────────────────────────────────────────────── */
.fp-loc-coords {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 10px 12px;
    margin-bottom: 16px;
    border-radius: 10px;
    background: var(--dp-surface-container-low);
}
.fp-loc-coords__icon { display: inline-flex; color: var(--dp-outline); flex-shrink: 0; }
.fp-loc-coords__label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--dp-outline); }
.fp-loc-coords__value { font-size: var(--dp-content-font-size); font-weight: 700; color: var(--dp-on-surface); margin-left: auto; }

/* ── Technical specs card ────────────────────────────────────────────── */
.fp-spec-tiles { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
.fp-spec-tile { padding: 14px 16px; border-radius: 6px; background: var(--dp-surface-container-low); }
.fp-spec-tile__label { display: block; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--dp-outline); margin-bottom: 6px; }
.fp-spec-tile__value { font-size: 22px; font-weight: 800; color: var(--dp-on-surface); line-height: 1; }
.fp-spec-tile__unit { font-size: 12px; font-weight: 700; color: var(--dp-outline); margin-left: 3px; }

/* ── Status pill ─────────────────────────────────────────────────────── */
.fp-status-pill {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: capitalize;
    white-space: nowrap;
}
.fp-status-pill--green { background: var(--dp-secondary-container); color: var(--dp-on-secondary-container); }
.fp-status-pill--amber { background: #fef3c7; color: #92400e; }
.fp-status-pill--primary { background: var(--dp-primary-container); color: var(--dp-on-primary-container); }
.fp-status-pill--danger { background: var(--dp-error-container); color: var(--dp-on-error-container); }
.fp-status-pill--muted { background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }

/* ── Stat row / cells ────────────────────────────────────────────────── */
.fp-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; }
.fp-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px 16px; }
.fp-field--span2 { grid-column: span 2; }
.fp-stat-cell { display: flex; flex-direction: column; gap: 4px; }
.fp-stat-cell span { display: inline-flex; align-items: center; gap: 5px; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--dp-outline); }
.fp-stat-cell span .el-icon { color: var(--dp-primary); opacity: 0.6; flex-shrink: 0; }
.fp-stat-cell strong { font-size: var(--dp-content-font-size); font-weight: 700; color: var(--dp-on-surface); }

/* ── Map ─────────────────────────────────────────────────────────────── */
.fp-map-tile {
    position: relative;
    width: 100%;
    height: 220px;
    border-radius: 6px;
    overflow: hidden;
    background: var(--dp-surface-container-low);
}
.fp-map-canvas { width: 100%; height: 100%; }
.fp-map-empty {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 16px;
    color: var(--dp-outline);
}
.fp-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 30px 16px;
    text-align: center;
    color: var(--dp-outline);
}
.fp-empty p { font-size: var(--dp-content-font-size); color: var(--dp-on-surface-variant); margin: 0; }

/* ── Farm Weather dashboard ──────────────────────────────────────────── */
.fp-weather-heading-meta { display: flex; align-items: center; gap: 10px; }
.fp-weather-range, .fp-weather-data-type { padding: 4px 9px; border-radius: 999px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 700; white-space: nowrap; }
.fp-weather-location { display:flex; align-items:center; gap:12px; padding:12px 14px; border-radius:8px; background:var(--dp-surface-container-low); margin-bottom:16px; }
.fp-weather-location__icon { display:flex; align-items:center; justify-content:center; width:34px; height:34px; border-radius:50%; color:#1d4ed8; background:#dbeafe; flex-shrink:0; }
.fp-weather-location__copy { display:grid; gap:2px; min-width:0; flex:1; }
.fp-weather-location__label { color:var(--dp-outline); font-size:10px; font-weight:750; letter-spacing:.06em; text-transform:uppercase; }
.fp-weather-location__copy strong { color:var(--dp-on-surface); font-size:var(--dp-content-font-size); overflow-wrap:anywhere; }
.fp-weather-status { display:inline-flex; align-items:center; gap:6px; padding:5px 9px; border-radius:999px; color:#92400e; background:#fef3c7; font-size:10px; font-weight:700; white-space:nowrap; }
.fp-weather-status span { width:7px; height:7px; border-radius:50%; background:#d97706; }
.fp-weather-status .el-icon { font-size:12px; }
.fp-weather-overview { display:grid; grid-template-columns:minmax(220px,.8fr) minmax(0,1.2fr); gap:14px; margin-bottom:22px; }
.fp-weather-current, .fp-weather-notice, .fp-weather-trend-card { border:1px solid var(--dp-outline-variant); border-radius:8px; background:var(--dp-surface-container-lowest); padding:16px; min-width:0; }
.fp-weather-section-heading { display:flex; align-items:center; gap:10px; }
.fp-weather-section-heading--row { justify-content:space-between; margin-bottom:12px; }
.fp-weather-section-heading__copy { display:flex; align-items:center; gap:10px; min-width:0; }
.fp-weather-section-heading h3 { margin:0; color:var(--dp-on-surface); font-size:13px; font-weight:750; }
.fp-weather-section-heading p { margin:3px 0 0; color:var(--dp-on-surface-variant); font-size:11px; line-height:1.4; }
.fp-weather-section-heading__icon { display:flex; align-items:center; justify-content:center; width:34px; height:34px; border-radius:50%; flex-shrink:0; }
.fp-weather-section-heading__icon--current { background:#eff6ff; color:#2563eb; }
.fp-weather-section-heading__icon--forecast { background:#f1f5f9; color:#475569; }
.fp-weather-section-heading__icon--trends { background:#eef2ff; color:#4338ca; }
.fp-weather-current__value { display:flex; align-items:baseline; justify-content:space-between; gap:10px; padding:14px 0 8px; color:var(--dp-on-surface-variant); font-size:12px; }
.fp-weather-current__condition { display:inline-flex; align-items:center; gap:8px; min-width:0; }
.fp-weather-current__icon { display:flex; align-items:center; justify-content:center; width:30px; height:30px; border-radius:50%; flex-shrink:0; }
.fp-weather-current__value strong { color:var(--dp-on-surface); font-size:20px; font-variant-numeric:tabular-nums; }
.fp-weather-current__updated { display:flex; align-items:center; gap:5px; border-top:1px solid var(--dp-outline-variant); padding-top:9px; color:var(--dp-outline); font-size:10px; }
.fp-weather-notice { display:flex; align-items:flex-start; gap:11px; background:#fffbeb; border-color:#fde68a; color:#92400e; }
.fp-weather-notice > .el-icon { margin-top:2px; font-size:17px; flex-shrink:0; }
.fp-weather-notice strong { display:block; font-size:12px; }
.fp-weather-notice p { margin:5px 0 8px; color:#78350f; font-size:11px; line-height:1.5; }
.fp-weather-notice span { font-size:10px; font-weight:700; }
.fp-weather-forecast { margin-top:4px; }
.fp-weather-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; align-items:stretch; }
.fp-weather-card { display:flex; flex-direction:column; gap:11px; min-width:0; padding:14px; border:1px solid var(--dp-outline-variant); border-radius:8px; background:var(--dp-surface-container-low); }
.fp-weather-card__head { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.fp-weather-card__date { display:grid; gap:2px; }
.fp-weather-card__date strong { color:var(--dp-on-surface); font-size:14px; }
.fp-weather-card__date span { color:var(--dp-outline); font-size:10px; font-weight:700; }
.fp-weather-card__unavailable { display:flex; align-items:center; justify-content:center; width:34px; height:34px; border-radius:50%; flex-shrink:0; }
.fp-weather-card__condition { color:var(--dp-on-surface-variant); font-size:11px; font-weight:700; }
.fp-weather-card__facts { display:grid; gap:7px; }
.fp-weather-card__facts div { display:flex; align-items:flex-start; justify-content:space-between; gap:6px; font-size:10px; }
.fp-weather-card__facts span { color:var(--dp-outline); }
.fp-weather-card__facts span { display:inline-flex; align-items:center; gap:4px; }
.fp-weather-card__facts span .el-icon { font-size:12px; color:var(--dp-on-surface-variant); }
.fp-weather-card__facts strong { color:var(--dp-on-surface); font-weight:650; text-align:right; }
.fp-weather-card__source { margin:auto 0 0; padding-top:8px; border-top:1px solid var(--dp-outline-variant); color:var(--dp-outline); font-size:9px; line-height:1.35; }
.fp-weather-trends { margin-top:22px; }
.fp-weather-trend-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
.fp-weather-trend-card h4 { display:flex; align-items:center; gap:6px; margin:0 0 10px; color:var(--dp-on-surface); font-size:11px; font-weight:750; }
.fp-weather-trend-card h4 .el-icon { color:var(--dp-outline); font-size:13px; }
.fp-weather-chart { height:180px; }
.fp-weather-chart-empty { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; min-height:135px; padding:18px; border-radius:6px; background:var(--dp-surface-container-low); color:var(--dp-outline); text-align:center; font-size:10px; }
.fp-weather-chart-empty .el-icon { font-size:18px; }
.fp-weather-history { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:14px; padding:12px 14px; border:1px solid var(--dp-outline-variant); border-radius:8px; }
.fp-weather-history div { display:grid; gap:3px; }
.fp-weather-history .fp-weather-history__heading { display:flex; align-items:center; gap:9px; }
.fp-weather-history__heading > .el-icon { color:var(--dp-outline); font-size:15px; }
.fp-weather-history__heading span { display:grid; gap:3px; }
.fp-weather-history__heading small { color:var(--dp-on-surface-variant); font-size:10px; }
.fp-weather-history strong { color:var(--dp-on-surface); font-size:11px; }
.fp-weather-history span, .fp-weather-history p { margin:0; color:var(--dp-on-surface-variant); font-size:10px; }
.fp-weather-history p { text-align:right; }

.fp-table-actions { display: flex; align-items: center; justify-content: flex-end; gap: 6px; }

/* ── Reduced motion ──────────────────────────────────────────────────── */
@media (prefers-reduced-motion: reduce) {
    .fp-btn,
    .fp-icon-btn,
    .fp-table-row { transition: none; }
}

/* ── Responsive ──────────────────────────────────────────────────────── */
@media (max-width: 1200px) {
    .fp-trio { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 900px) {
    .fp-pair { grid-template-columns: 1fr; }
    .fp-trio { grid-template-columns: 1fr; }
    .fp-weather-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .fp-weather-overview { grid-template-columns:1fr; }
    .fp-identity { grid-template-columns: 1fr; }
    .fp-map-tile--lg { min-height: 200px; }
}

@media (max-width: 640px) {
    .fp-card { padding: 18px; }
    .fp-crop-summary { grid-template-columns:1fr; }
    .fp-crop-row { align-items:flex-start; }
    .fp-crop-row__allocation { width:100%; }
    .fp-crop-row__actions { gap:2px; }
    .fp-card-head--padded { padding: 18px 18px 0; }
    .fp-import-panel { margin: 0 18px 16px; }
    .fp-table thead th,
    .fp-table tbody td { padding: 12px 18px; }
    .fp-grid-2 { grid-template-columns: 1fr; }
    .fp-field--span2 { grid-column: span 1; }
    .fp-hero { align-items: flex-start; }
    .fp-hero__actions { width: 100%; }
    .fp-hero__actions .fp-btn { flex: 1; }
    .fp-weather-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .fp-weather-card { padding: 12px 10px; }
    .fp-weather-trend-grid { grid-template-columns:1fr; }
    .fp-weather-location { align-items:flex-start; flex-wrap:wrap; }
    .fp-weather-status { margin-left:46px; }
    .fp-weather-history { align-items:flex-start; flex-direction:column; }
    .fp-weather-history p { text-align:left; }
    .fp-identity__grid.fp-grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .fp-card-head__actions { flex-wrap: wrap; }
    .fp-collection-actions { justify-content: flex-start; }
}

/* ── Modals — el-dialog teleports to <body>, outside .dp-shell, so
   --dp-* custom properties don't cascade in; literal hex from the same
   palette is used here, matching this app's other teleported dialogs. */
</style>

<style>
/* Modals teleport to <body>, outside .dp-shell, so --dp-* custom
   properties don't cascade in — literal hex from the same UI.md palette
   is used here, matching this app's other teleported dialogs. */
.el-dialog.fp-modal { border-radius: 6px; padding: 0; overflow: hidden; font-family: var(--dp-font-sans); }
.el-dialog.fp-modal .el-dialog__header { padding: 0; margin: 0; }
.el-dialog.fp-modal .el-dialog__body { padding: 0; }
.el-dialog.fp-modal .el-dialog__footer { padding: 0; }

.fp-modal__head { display: flex; align-items: center; gap: 12px; padding: 20px 24px; background: #fff; border-bottom: 1px solid #E5E7EB; }
.fp-modal__head-icon { width: 36px; height: 36px; border-radius: 6px; background: #F1F2F3; color: #121516; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.fp-modal__head-text { flex: 1; min-width: 0; }
.fp-modal__eyebrow { font-size: 0.625rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #6F7677; margin-bottom: 1px; }
.fp-modal__title { font-size: 1.0625rem; font-weight: 700; color: #121516; letter-spacing: -0.01em; }

.fp-modal__body { padding: 22px 24px 6px; max-height: 70vh; overflow-y: auto; }
.fp-modal__section { margin-top: 20px; padding-top: 18px; border-top: 1px solid #E5E7EB; }
.fp-modal__section-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
.fp-modal__section-title { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #6F7677; }

.fp-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.fp-field__label { font-size: 0.8125rem; font-weight: 600; color: #121516; }
.fp-field__optional { color: #6F7677; font-weight: 400; }
.fp-req { color: #B91C1C; }
.fp-field__error { font-size: 0.75rem; font-weight: 500; color: #B91C1C; line-height: 1.4; }
.fp-status-option { display: flex; align-items: center; gap: 10px; padding: 4px 0; white-space: normal; }
.fp-status-option__dot { width: 9px; height: 9px; border-radius: 50%; flex: 0 0 auto; }
.fp-status-option__dot--pending { background: #D97706; }
.fp-status-option__dot--partial { background: #2563EB; }
.fp-status-option__dot--paid { background: #15803D; }
.fp-status-option__dot--cancelled { background: #6B7280; }
.fp-status-option__copy { display: flex; flex-direction: column; gap: 2px; }
.fp-status-option__copy strong { color: #121516; font-size: 12px; font-weight: 650; line-height: 1.3; }
.fp-status-option__copy small { color: #6F7677; font-size: 11px; line-height: 1.35; }
:global(.el-select-dropdown.fp-payment-status-popper .el-select-dropdown__item) { height: auto; min-height: 48px; line-height: normal; padding: 7px 12px; }
.fp-field-input { width: 100%; }
.fp-field-input--error :deep(.el-input__wrapper),
.fp-field-input--error :deep(.el-select__wrapper),
.fp-field-input--error.el-input .el-input__wrapper { box-shadow: 0 0 0 1.5px #B91C1C inset !important; }

/* ── View Collection modal ──────────────────────────────────────────────── */
.fp-view-section { margin-bottom: 18px; }
.fp-view-section:last-of-type { margin-bottom: 8px; }
.fp-view-section__title {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #6F7677;
    margin-bottom: 10px;
    padding-bottom: 8px;
    border-bottom: 1px solid #E5E7EB;
}
.fp-view-section__title .el-icon { color: #6F7677; }

.fp-collection-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 16px 18px;
    margin-bottom: 20px;
    border-radius: 6px;
    background: #F5F6F7;
}
.fp-collection-hero__label { display: inline-flex; align-items: center; gap: 5px; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #6F7677; margin-bottom: 4px; }
.fp-collection-hero__label .el-icon { color: #6F7677; }
.fp-collection-hero__value { font-size: 26px; font-weight: 800; color: #121516; line-height: 1; }
.fp-collection-hero__unit { font-size: 13px; font-weight: 700; color: #6F7677; margin-left: 4px; }
.fp-collection-notes { margin: 0; padding: 12px 14px; border-radius: 6px; background: #F5F6F7; font-size: var(--dp-content-font-size); line-height: 1.55; color: #4B5457; white-space: pre-wrap; }

.fp-modal__footer { display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; background: #F5F6F7; border-top: 1px solid #E5E7EB; }

@media (max-width: 640px) {
    .fp-grid-2,
    .fp-grid-3 { grid-template-columns: 1fr; }
    .fp-field--span2 { grid-column: span 1; }
    .fp-info-row { flex-wrap: wrap; }
    .fp-info-row__label { width: auto; }
    .fp-info-row__value { flex-basis: 100%; }
    .fp-sustainability-metric { align-items:flex-start; }
    .fp-sustainability-metric__actions { gap:4px; }
}
</style>
