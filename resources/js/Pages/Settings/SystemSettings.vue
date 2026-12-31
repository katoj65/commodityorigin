<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import MainLayout from '@/Layouts/MainLayout.vue';
import ManagerDialog from '@/Components/Templates/ManagerDialog.vue';

const props = defineProps({
    catalogs: { type: Array, default: () => [] },
    currencies: { type: Array, default: () => [] },
    countries: { type: Array, default: () => [] },
    priceIndexes: { type: Array, default: () => [] },
    applicationDefaults: { type: Object, default: () => ({}) },
});

const defaultCurrency = ref(props.currencies.find((currency) => currency.is_active)?.code ?? 'USD');
const presetDialogOpen = ref(false);
const presetEditorVisible = ref(false);
const selectedPresetItem = ref(null);
const editingPreset = ref(null);
const presetForm = useForm({ name: '', slug: '', description: '', category: '', sort_order: 0, is_active: true, port: '', country: '', region: '', flavor_profile: '', ph_range: '', drainage: '', fertility: 'Medium', coffee_suitability: 'Medium' });
const currencyDialogOpen = ref(false);
const currencyEditorVisible = ref(false);
const editingCurrency = ref(null);
const currencyForm = useForm({ code: '', name: '', symbol: '', sort_order: 0, is_active: true });
const countryDialogOpen = ref(false);
const countryEditorVisible = ref(false);
const editingCountry = ref(null);
const countryForm = useForm({ name: '', iso2: '', iso3: '', phone_code: '', region: '', subregion: '', currency_code: '', currency_name: '', is_coffee_producer: false, coffee_production_bags: '' });
const priceDialogOpen = ref(false);
const priceEditorVisible = ref(false);
const editingPriceIndex = ref(null);
const priceForm = useForm({ item: '', current_price: '', percentage_fluctuation: '', status: 'active' });
const deleteDialogOpen = ref(false);
const pendingDelete = ref(null);
const metadataExtraFields = ['port', 'country', 'region', 'flavor_profile', 'ph_range', 'drainage', 'fertility', 'coffee_suitability'];

function showCrudSuccess(title, message) {
    ElNotification({
        title,
        message,
        type: 'success',
        duration: 3200,
        offset: 84,
    });
}

const sampleCurrencyOptions = [
    { code: 'USD', name: 'US Dollar', symbol: '$' },
    { code: 'UGX', name: 'Ugandan Shilling', symbol: 'USh' },
    { code: 'EUR', name: 'Euro', symbol: '€' },
];
const currencyOptions = computed(() => props.currencies.length
    ? props.currencies.filter((currency) => currency.is_active)
    : sampleCurrencyOptions);

const monthOptions = [
    { value: '2027-01', label: 'January 2027' },
    { value: '2026-12', label: 'December 2026' },
    { value: '2026-11', label: 'November 2026' },
];

const samplePrices = [
    { id: 1, type: 'Arabica', grade: 'Bugisu AA', origin: 'Mount Elgon', month: '2027-01', price: 5.28, currency: 'USD', unit: 'kg', change: 2.1 },
    { id: 2, type: 'Robusta', grade: 'Screen 18', origin: 'Central Uganda', month: '2027-01', price: 4.24, currency: 'USD', unit: 'kg', change: 1.4 },
    { id: 3, type: 'Arabica', grade: 'Rwenzori Natural', origin: 'Western Uganda', month: '2027-01', price: 5.42, currency: 'USD', unit: 'kg', change: 1.3 },
    { id: 4, type: 'Robusta', grade: 'Screen 15', origin: 'Eastern Uganda', month: '2027-01', price: 4.08, currency: 'USD', unit: 'kg', change: -0.6 },
    { id: 5, type: 'Arabica', grade: 'Bugisu AA', origin: 'Mount Elgon', month: '2026-12', price: 5.17, currency: 'USD', unit: 'kg', change: 1.8 },
    { id: 6, type: 'Robusta', grade: 'Screen 18', origin: 'Central Uganda', month: '2026-12', price: 4.18, currency: 'USD', unit: 'kg', change: 0.9 },
    { id: 7, type: 'Arabica', grade: 'Rwenzori Natural', origin: 'Western Uganda', month: '2026-12', price: 5.35, currency: 'USD', unit: 'kg', change: 1.5 },
    { id: 8, type: 'Robusta', grade: 'Screen 15', origin: 'Eastern Uganda', month: '2026-12', price: 4.10, currency: 'USD', unit: 'kg', change: -0.2 },
    { id: 9, type: 'Arabica', grade: 'Bugisu AA', origin: 'Mount Elgon', month: '2026-11', price: 5.08, currency: 'USD', unit: 'kg', change: 1.2 },
    { id: 10, type: 'Robusta', grade: 'Screen 18', origin: 'Central Uganda', month: '2026-11', price: 4.14, currency: 'USD', unit: 'kg', change: 0.7 },
    { id: 11, type: 'Arabica', grade: 'Rwenzori Natural', origin: 'Western Uganda', month: '2026-11', price: 5.27, currency: 'USD', unit: 'kg', change: 1.1 },
    { id: 12, type: 'Robusta', grade: 'Screen 15', origin: 'Eastern Uganda', month: '2026-11', price: 4.11, currency: 'USD', unit: 'kg', change: 0.1 },
];

const activeCurrency = computed(() => currencyOptions.value.find((currency) => currency.code === defaultCurrency.value));
function catalogCount(key) {
    return props.catalogs.find((catalog) => catalog.key === key)?.items.reduce((total, item) => total + item.active, 0) ?? 0;
}
const activeCurrencyCount = computed(() => props.currencies.length
    ? props.currencies.filter((currency) => currency.is_active).length
    : sampleCurrencyOptions.length);

const summaryCards = computed(() => [
    { label: 'Active currencies', value: activeCurrencyCount.value, detail: 'Settlement choices', icon: 'bi-currency-exchange' },
    { label: 'Coffee presets', value: catalogCount('coffee'), detail: 'Types, grades and origins', icon: 'bi-cup-hot' },
    { label: 'Trade presets', value: catalogCount('trade'), detail: 'Delivery and payment terms', icon: 'bi-file-earmark-text' },
    { label: 'Quality presets', value: catalogCount('quality'), detail: 'Quality and evidence lists', icon: 'bi-patch-check' },
    { label: 'Farm presets', value: catalogCount('farm'), detail: 'Origin and production records', icon: 'bi-tree' },
    { label: 'Price indexes', value: props.priceIndexes.length, detail: 'Configured reference entries', icon: 'bi-graph-up-arrow' },
]);

function openPresetManager(catalog, item) {
    selectedPresetItem.value = { group: catalog.key, groupLabel: catalog.label, key: item.key, label: item.label, fields: item.fields, records: item.values };
    editingPreset.value = null;
    presetForm.reset();
    presetForm.clearErrors();
    presetForm.is_active = true;
    presetForm.sort_order = item.values.length;
    presetForm.category = item.fields.includes('category') ? catalog.key : '';
    presetEditorVisible.value = false;
    presetDialogOpen.value = true;
}

function editPreset(record) {
    editingPreset.value = record;
    presetForm.clearErrors();
    presetForm.name = record.name ?? '';
    presetForm.slug = record.slug ?? '';
    presetForm.description = record.description ?? '';
    presetForm.category = record.category ?? selectedPresetItem.value.group;
    presetForm.sort_order = record.sort_order ?? 0;
    presetForm.is_active = Boolean(record.is_active);
    selectedPresetItem.value.fields.filter((field) => metadataExtraFields.includes(field)).forEach((field) => {
        presetForm[field] = record[field] ?? '';
    });
    presetEditorVisible.value = true;
}

function createPreset() {
    editingPreset.value = null;
    presetForm.reset();
    presetForm.clearErrors();
    presetForm.is_active = true;
    presetForm.sort_order = selectedPresetItem.value.records.length;
    presetForm.category = selectedPresetItem.value.fields.includes('category') ? selectedPresetItem.value.group : '';
    presetEditorVisible.value = true;
}

function savePreset() {
    if (!selectedPresetItem.value) return;
    const wasEditing = Boolean(editingPreset.value);
    const routeName = editingPreset.value ? 'system-settings.presets.update' : 'system-settings.presets.store';
    const routeParams = {
        group: selectedPresetItem.value.group,
        item: selectedPresetItem.value.key,
        ...(editingPreset.value ? { record: editingPreset.value.id } : {}),
    };
    const method = editingPreset.value ? 'patch' : 'post';

    presetForm[method](route(routeName, routeParams), {
        preserveScroll: true,
        onSuccess: () => {
            editingPreset.value = null;
            presetEditorVisible.value = false;
            showCrudSuccess(wasEditing ? 'Preset updated' : 'Preset added', wasEditing ? 'The reference value was updated successfully.' : 'The reference value was added successfully.');
        },
    });
}

function deactivatePreset(record) {
    pendingDelete.value = { type: 'preset', record, group: selectedPresetItem.value.group, item: selectedPresetItem.value.key };
    deleteDialogOpen.value = true;
}

function previewNames(item) {
    return item.values.filter((record) => record.is_active !== false).slice(0, 3).map((record) => record.name).join(' · ') || 'No values configured';
}

function presetFieldLabel(field) {
    return ({
        port: 'Port', country: 'Country', region: 'Region', flavor_profile: 'Flavor profile',
        ph_range: 'pH range', drainage: 'Drainage', fertility: 'Fertility', coffee_suitability: 'Coffee suitability',
    })[field] ?? field;
}

function openCurrencyManager() {
    editingCurrency.value = null;
    currencyForm.reset();
    currencyForm.clearErrors();
    currencyForm.is_active = true;
    currencyForm.sort_order = props.currencies.length;
    currencyEditorVisible.value = false;
    currencyDialogOpen.value = true;
}

function createCurrency() {
    editingCurrency.value = null;
    currencyForm.reset();
    currencyForm.clearErrors();
    currencyForm.is_active = true;
    currencyForm.sort_order = props.currencies.length;
    currencyEditorVisible.value = true;
}

function editCurrency(currency) {
    editingCurrency.value = currency;
    currencyForm.clearErrors();
    currencyForm.code = currency.code;
    currencyForm.name = currency.name;
    currencyForm.symbol = currency.symbol;
    currencyForm.sort_order = currency.sort_order ?? 0;
    currencyForm.is_active = Boolean(currency.is_active);
    currencyEditorVisible.value = true;
}

function saveCurrency() {
    const wasEditing = Boolean(editingCurrency.value);
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            currencyEditorVisible.value = false;
            editingCurrency.value = null;
            showCrudSuccess(wasEditing ? 'Currency updated' : 'Currency added', wasEditing ? 'Currency details were updated successfully.' : 'Currency was added successfully.');
        },
    };
    if (editingCurrency.value) {
        currencyForm.patch(route('currencies.update', { currency: editingCurrency.value.id }), options);
    } else {
        currencyForm.post(route('currencies.store'), options);
    }
}

function deleteCurrency(currency) {
    pendingDelete.value = { type: 'currency', record: currency };
    deleteDialogOpen.value = true;
}

function openCountryManager() {
    editingCountry.value = null;
    countryForm.reset();
    countryForm.clearErrors();
    countryForm.is_coffee_producer = false;
    countryEditorVisible.value = false;
    countryDialogOpen.value = true;
}

function createCountry() {
    editingCountry.value = null;
    countryForm.reset();
    countryForm.clearErrors();
    countryForm.is_coffee_producer = false;
    countryEditorVisible.value = true;
}

function editCountry(country) {
    editingCountry.value = country;
    countryForm.clearErrors();
    Object.keys(countryForm.data()).forEach((key) => { countryForm[key] = country[key] ?? (['is_coffee_producer'].includes(key) ? false : ''); });
    countryEditorVisible.value = true;
}

function saveCountry() {
    const wasEditing = Boolean(editingCountry.value);
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            countryEditorVisible.value = false;
            editingCountry.value = null;
            showCrudSuccess(wasEditing ? 'Country updated' : 'Country added', wasEditing ? 'Country details were updated successfully.' : 'Country was added successfully.');
        },
    };
    if (editingCountry.value) {
        countryForm.patch(route('country.update', { country: editingCountry.value.id }), options);
    } else {
        countryForm.post(route('country.store'), options);
    }
}

function deleteCountry(country) {
    pendingDelete.value = { type: 'country', record: country };
    deleteDialogOpen.value = true;
}

function openPriceManager() {
    editingPriceIndex.value = null;
    priceForm.reset();
    priceForm.clearErrors();
    priceForm.status = 'active';
    priceEditorVisible.value = false;
    priceDialogOpen.value = true;
}

function createPriceIndex() {
    editingPriceIndex.value = null;
    priceForm.reset();
    priceForm.clearErrors();
    priceForm.status = 'active';
    priceEditorVisible.value = true;
}

function editPriceIndex(index) {
    editingPriceIndex.value = index;
    priceForm.clearErrors();
    priceForm.item = index.item;
    priceForm.current_price = index.current_price;
    priceForm.percentage_fluctuation = index.percentage_fluctuation ?? '';
    priceForm.status = index.status ?? 'active';
    priceEditorVisible.value = true;
}

function savePriceIndex() {
    const wasEditing = Boolean(editingPriceIndex.value);
    priceForm.post(route('settings.price-indexes.store'), {
        preserveScroll: true,
        onSuccess: () => {
            priceEditorVisible.value = false;
            editingPriceIndex.value = null;
            showCrudSuccess(wasEditing ? 'Price index updated' : 'Price index added', 'The market price index was saved successfully.');
        },
    });
}

function deletePriceIndex(index) {
    pendingDelete.value = { type: 'price', record: index };
    deleteDialogOpen.value = true;
}

function deleteDescription() {
    if (pendingDelete.value?.type === 'preset') return `Deactivate “${pendingDelete.value.record.name}”? Existing coffee and trade records will keep their saved value.`;
    if (pendingDelete.value?.type === 'currency') return `Remove ${pendingDelete.value.record.code} from selectable currencies? Users who selected it will have no preferred currency.`;
    if (pendingDelete.value?.type === 'country') return `Remove ${pendingDelete.value.record.name} from the country directory? This may affect location selection and origin summaries.`;
    return `Remove the ${pendingDelete.value?.record.item ?? 'selected'} price index?`;
}

function confirmDelete() {
    if (!pendingDelete.value) return;
    const action = pendingDelete.value;
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            deleteDialogOpen.value = false;
            if (action.type === 'preset') { presetEditorVisible.value = false; editingPreset.value = null; }
            if (action.type === 'currency') { currencyEditorVisible.value = false; editingCurrency.value = null; }
            if (action.type === 'country') { countryEditorVisible.value = false; editingCountry.value = null; }
            if (action.type === 'price') { priceEditorVisible.value = false; editingPriceIndex.value = null; }
            pendingDelete.value = null;
            const messages = {
                preset: ['Preset deactivated', 'The preset was deactivated successfully.'],
                currency: ['Currency removed', 'The currency was removed successfully.'],
                country: ['Country removed', 'The country was removed successfully.'],
                price: ['Price index removed', 'The price index was removed successfully.'],
            };
            const [title, message] = messages[action.type];
            showCrudSuccess(title, message);
        },
    };

    if (action.type === 'preset') {
        router.delete(route('system-settings.presets.deactivate', { group: action.group, item: action.item, record: action.record.id }), options);
    } else if (action.type === 'currency') {
        router.delete(route('currencies.destroy', { currency: action.record.id }), options);
    } else if (action.type === 'country') {
        router.delete(route('country.destroy', { country: action.record.id }), options);
    } else {
        router.delete(route('settings.price-indexes.destroy', { priceIndex: action.record.id }), options);
    }
}

function formatPrice(row) {
    return `${row.currency} ${Number(row.price).toFixed(2)}`;
}

function formatChange(value) {
    return `${value > 0 ? '+' : ''}${Number(value).toFixed(1)}%`;
}
</script>

<template>
    <Head title="System Settings" />
    <MainLayout title="System Settings">
        <div class="sys-settings-page">
            <header class="sys-hero">
                <div class="sys-hero__copy">
                    <p class="sys-eyebrow"><i class="bi bi-sliders2" aria-hidden="true"></i> Platform administration</p>
                    <h1>System Settings</h1>
                    <p class="sys-subtitle">Manage the reference data and defaults Bean Origin uses across coffee, trade, accounts and operations.</p>
                </div>
                <el-tag class="sys-preview-tag" effect="plain" round>
                    <i class="bi bi-database-check" aria-hidden="true"></i> Live presets · Sample prices marked
                </el-tag>
            </header>

            <nav class="sys-tabs" aria-label="System settings sections">
                <a class="sys-tab is-active" href="#platform-defaults"><i class="bi bi-sliders2" aria-hidden="true"></i> Platform defaults</a>
                <a class="sys-tab" href="#reference-data"><i class="bi bi-list-check" aria-hidden="true"></i> Preset data</a>
                <a class="sys-tab" href="#market-prices"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Market prices</a>
                <a class="sys-tab" href="#monthly-prices"><i class="bi bi-calendar3" aria-hidden="true"></i> Monthly coffee prices</a>
            </nav>

            <section class="sys-summary" aria-label="Settings overview">
                <article v-for="card in summaryCards" :key="card.label" class="sys-card sys-summary-card">
                    <div class="sys-summary-card__top">
                        <span>{{ card.label }}</span>
                        <span class="sys-icon"><i class="bi" :class="card.icon" aria-hidden="true"></i></span>
                    </div>
                    <strong>{{ card.value }}</strong>
                    <small>{{ card.detail }}</small>
                </article>
            </section>

            <section id="platform-defaults" class="sys-settings-grid" aria-label="Platform defaults and market prices">
                <article class="sys-card sys-panel">
                    <div class="sys-panel__head">
                        <div class="sys-heading">
                            <span class="sys-icon"><i class="bi bi-currency-exchange" aria-hidden="true"></i></span>
                            <div>
                            <h2>Settlement currencies</h2>
                                <p>Active currencies available to user profiles and trade records.</p>
                            </div>
                        </div>
                        <div class="sys-panel__links">
                            <el-button size="small" plain @click="openCurrencyManager"><i class="bi bi-currency-exchange" aria-hidden="true"></i> Manage currencies</el-button>
                            <el-button size="small" plain @click="openCountryManager"><i class="bi bi-globe2" aria-hidden="true"></i> Manage countries</el-button>
                        </div>
                    </div>

                    <div class="sys-field-grid">
                        <label class="sys-field">
                            <span>Preview price display</span>
                            <el-select v-model="defaultCurrency" aria-label="Preview currency for sample prices">
                                <el-option v-for="currency in currencyOptions" :key="currency.code" :label="`${currency.code} · ${currency.name}`" :value="currency.code" />
                            </el-select>
                        </label>
                        <div class="sys-field sys-field--display">
                            <span>Active currencies</span>
                            <strong>{{ activeCurrencyCount }} configured</strong>
                        </div>
                    </div>

                    <div class="sys-note">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <span>Currency records are live. This selector only changes the sample price display; no global default currency is currently stored.</span>
                    </div>
                </article>

                <article class="sys-card sys-panel">
                    <div class="sys-panel__head">
                        <div class="sys-heading">
                            <span class="sys-icon"><i class="bi bi-calendar-range" aria-hidden="true"></i></span>
                            <div>
                            <h2>Application defaults</h2>
                            <p>Runtime values currently read from the application's configuration.</p>
                            </div>
                        </div>
                        <el-tag type="info" effect="plain" round>Monthly</el-tag>
                    </div>

                    <div class="sys-rule-list">
                        <div><span>Application</span><strong>{{ applicationDefaults.name || 'Bean Origin' }}</strong></div>
                        <div><span>Timezone</span><strong>{{ applicationDefaults.timezone || 'Not configured' }}</strong></div>
                        <div><span>Language locale</span><strong>{{ applicationDefaults.locale || 'Not configured' }}</strong></div>
                    </div>
                </article>

                <article id="market-prices" class="sys-card sys-prices sys-price-index-card" aria-label="Current market price indexes">
                    <div class="sys-panel__head sys-prices__head">
                        <div class="sys-heading">
                            <span class="sys-icon sys-price-index-icon"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
                            <div>
                                <h2>Market price indexes</h2>
                                <p>Configured reference values used by the market workspace.</p>
                            </div>
                        </div>
                        <div class="sys-price-index-actions">
                            <el-tag size="small" effect="plain">{{ priceIndexes.length }} {{ priceIndexes.length === 1 ? 'index' : 'indexes' }}</el-tag>
                            <el-button size="small" plain @click="openPriceManager"><i class="bi bi-sliders2-vertical" aria-hidden="true"></i> Manage indexes</el-button>
                        </div>
                    </div>
                    <div class="sys-index-list">
                        <article v-for="index in priceIndexes.slice(0, 4)" :key="index.id" class="sys-index-item">
                            <span class="sys-index-item__icon"><i class="bi bi-graph-up" aria-hidden="true"></i></span>
                            <div class="sys-index-item__name">
                                <strong>{{ index.item }}</strong>
                                <small>
                                    {{ index.status || 'Status not set' }}
                                    <template v-if="index.percentage_fluctuation !== null && index.percentage_fluctuation !== undefined"> · {{ formatChange(index.percentage_fluctuation) }} from prior period</template>
                                    <template v-else> · No prior-period change recorded</template>
                                </small>
                            </div>
                            <div class="sys-index-item__value">
                                <small>Current index</small>
                                <strong>{{ Number(index.current_price).toFixed(2) }}</strong>
                            </div>
                        </article>
                        <div v-if="priceIndexes.length === 0" class="sys-empty">No price indexes configured.</div>
                        <div v-else-if="priceIndexes.length > 4" class="sys-index-more">Showing 4 of {{ priceIndexes.length }} configured indexes. Manage indexes to view the full list.</div>
                    </div>
                </article>
            </section>

            <section id="reference-data" class="sys-catalog-section" aria-label="System preset reference data">
                <div class="sys-section-title">
                    <div>
                        <h2>Preset reference data</h2>
                        <p>These existing lists supply selectable values throughout the system.</p>
                    </div>
                    <el-tag effect="plain" round><i class="bi bi-database" aria-hidden="true"></i> Database-backed</el-tag>
                </div>
                <div class="sys-catalog-grid">
                    <article v-for="catalog in catalogs" :key="catalog.key" class="sys-card sys-catalog-card">
                        <div class="sys-catalog-card__head">
                            <span class="sys-icon"><i class="bi" :class="catalog.icon" aria-hidden="true"></i></span>
                            <div>
                                <h3>{{ catalog.label }}</h3>
                                <p>{{ catalog.description }}</p>
                            </div>
                        </div>
                        <div class="sys-catalog-list">
                            <div v-for="item in catalog.items" :key="item.label" class="sys-catalog-item">
                                <div class="sys-catalog-item__main">
                                    <strong>{{ item.label }}</strong>
                                    <small>{{ previewNames(item) }}</small>
                                </div>
                                <div class="sys-catalog-item__actions">
                                    <el-tag size="small" effect="plain" :type="item.active ? 'success' : 'info'">{{ item.active }} active</el-tag>
                                    <el-button size="small" plain @click="openPresetManager(catalog, item)">
                                        <i class="bi bi-sliders2-vertical" aria-hidden="true"></i> Manage
                                    </el-button>
                                </div>
                            </div>
                        </div>
                    </article>

                    <section id="monthly-prices" class="sys-card sys-prices sys-monthly-prices" aria-label="Monthly coffee prices">
                        <div class="sys-panel__head sys-prices__head">
                            <div class="sys-heading">
                                <span class="sys-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                                <div>
                                    <h2>Monthly coffee prices</h2>
                                    <p>Sample benchmarks by coffee type and origin.</p>
                                </div>
                            </div>
                        </div>

                        <div class="sys-table-wrap">
                            <el-table :data="samplePrices" row-key="id" stripe class="sys-table" table-layout="fixed" style="width: 100%">
                                <el-table-column label="Coffee / origin" min-width="175">
                                    <template #default="{ row }">
                                        <strong class="sys-primary">{{ row.type }} · {{ row.grade }}</strong>
                                        <small class="sys-secondary">{{ row.origin }}</small>
                                    </template>
                                </el-table-column>
                                <el-table-column label="Month" width="105">
                                    <template #default="{ row }">{{ monthOptions.find((month) => month.value === row.month)?.label }}</template>
                                </el-table-column>
                                <el-table-column label="Reference / change" min-width="145" align="right">
                                    <template #default="{ row }">
                                        <strong class="sys-price">{{ formatPrice(row) }} / {{ row.unit }}</strong>
                                        <small class="sys-secondary" :class="row.change >= 0 ? 'is-up' : 'is-down'">{{ formatChange(row.change) }} monthly</small>
                                    </template>
                                </el-table-column>
                            </el-table>
                        </div>

                        <div class="sys-mobile-prices">
                            <article v-for="row in samplePrices" :key="row.id" class="sys-mobile-price">
                                <div class="sys-mobile-price__head">
                                    <div><strong>{{ row.type }} · {{ row.grade }}</strong><small>{{ row.origin }}</small></div>
                                    <span class="sys-change" :class="row.change >= 0 ? 'is-up' : 'is-down'">{{ formatChange(row.change) }}</span>
                                </div>
                                <div class="sys-mobile-price__details">
                                    <span>{{ monthOptions.find((month) => month.value === row.month)?.label }}</span>
                                    <strong>{{ formatPrice(row) }} / {{ row.unit }}</strong>
                                </div>
                            </article>
                            <div v-if="samplePrices.length === 0" class="sys-empty">No monthly coffee prices have been recorded.</div>
                        </div>

                        <div class="sys-table-foot">
                            <span>{{ samplePrices.length }} sample {{ samplePrices.length === 1 ? 'entry' : 'entries' }}</span>
                            <span>Preview values are illustrative.</span>
                        </div>
                    </section>
                </div>
            </section>

            <ManagerDialog
                v-model="presetDialogOpen"
                v-model:view="presetEditorVisible"
                :title="selectedPresetItem ? `Manage ${selectedPresetItem.label}` : 'Manage presets'"
                width="min(760px, calc(100vw - 28px))"
                :list-description="selectedPresetItem ? `${selectedPresetItem.groupLabel} · Existing values remain attached to saved records.` : ''"
                add-label="Add preset"
                :form-title="editingPreset ? 'Edit preset' : 'Add a preset'"
                form-description="Changes take effect in fields that use this reference list."
                @add="createPreset"
            >
                <template #list>
                    <div v-if="selectedPresetItem" class="sys-preset-list">
                        <el-table :data="selectedPresetItem.records" row-key="id" stripe table-layout="fixed" style="width: 100%">
                            <el-table-column label="Preset" min-width="200">
                                <template #default="{ row }">
                                    <strong class="sys-primary">{{ row.name }}</strong>
                                    <small class="sys-secondary">{{ row.slug || 'No code' }}</small>
                                </template>
                            </el-table-column>
                            <el-table-column label="Status" width="110">
                                <template #default="{ row }">
                                    <el-tag size="small" effect="plain" :type="row.is_active === false ? 'info' : 'success'">{{ row.is_active === false ? 'Inactive' : 'Active' }}</el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column label="Actions" width="174" align="right">
                                <template #default="{ row }">
                                    <el-button link type="primary" @click="editPreset(row)"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit</el-button>
                                    <el-button link type="danger" :disabled="row.is_active === false" @click="deactivatePreset(row)"><i class="bi bi-pause-circle" aria-hidden="true"></i></el-button>
                                </template>
                            </el-table-column>
                        </el-table>
                        <div v-if="selectedPresetItem.records.length === 0" class="sys-empty">No presets have been configured in this list.</div>
                    </div>
                </template>
                <template #form>
                    <form v-if="selectedPresetItem" class="sys-preset-form" @submit.prevent="savePreset">
                        <div class="sys-preset-form__grid">
                            <label class="sys-field"><span>Name</span><el-input v-model="presetForm.name" size="small" placeholder="Preset name" /><small v-if="presetForm.errors.name" class="sys-error">{{ presetForm.errors.name }}</small></label>
                            <label v-if="selectedPresetItem.fields.includes('slug')" class="sys-field"><span>Code</span><el-input v-model="presetForm.slug" size="small" :disabled="Boolean(editingPreset)" placeholder="Unique code, e.g. washed" /><small v-if="presetForm.errors.slug" class="sys-error">{{ presetForm.errors.slug }}</small></label>
                            <label v-if="selectedPresetItem.fields.includes('category')" class="sys-field"><span>Category</span><el-input v-model="presetForm.category" size="small" placeholder="Relationship category" /><small v-if="presetForm.errors.category" class="sys-error">{{ presetForm.errors.category }}</small></label>
                            <label v-if="selectedPresetItem.fields.includes('sort_order')" class="sys-field"><span>Display order</span><el-input-number v-model="presetForm.sort_order" size="small" :min="0" controls-position="right" /><small v-if="presetForm.errors.sort_order" class="sys-error">{{ presetForm.errors.sort_order }}</small></label>
                            <label v-if="editingPreset && selectedPresetItem.fields.includes('is_active')" class="sys-field"><span>Preset status</span><el-switch v-model="presetForm.is_active" size="small" active-text="Active" inactive-text="Inactive" /></label>
                            <label v-for="field in selectedPresetItem.fields.filter((field) => metadataExtraFields.includes(field) && !['fertility', 'coffee_suitability'].includes(field))" :key="field" class="sys-field"><span>{{ presetFieldLabel(field) }}</span><el-input v-model="presetForm[field]" size="small" :placeholder="presetFieldLabel(field)" /><small v-if="presetForm.errors[field]" class="sys-error">{{ presetForm.errors[field] }}</small></label>
                            <label v-for="field in selectedPresetItem.fields.filter((field) => ['fertility', 'coffee_suitability'].includes(field))" :key="field" class="sys-field"><span>{{ presetFieldLabel(field) }}</span><el-select v-model="presetForm[field]" size="small"><el-option v-for="option in ['High', 'Medium', 'Low']" :key="option" :label="option" :value="option" /></el-select><small v-if="presetForm.errors[field]" class="sys-error">{{ presetForm.errors[field] }}</small></label>
                            <label v-if="selectedPresetItem.fields.includes('description')" class="sys-field sys-preset-form__description"><span>Description</span><el-input v-model="presetForm.description" size="small" type="textarea" :rows="2" placeholder="Optional description" /><small v-if="presetForm.errors.description" class="sys-error">{{ presetForm.errors.description }}</small></label>
                        </div>
                        <div class="sys-preset-form__footer">
                            <span class="sys-preset-hint"><i class="bi bi-shield-check" aria-hidden="true"></i> Deactivation preserves existing records.</span>
                            <el-button native-type="submit" size="small" type="primary" :loading="presetForm.processing">{{ editingPreset ? 'Save changes' : 'Add preset' }}</el-button>
                        </div>
                    </form>
                </template>
            </ManagerDialog>

            <el-dialog v-model="currencyDialogOpen" title="Settlement currencies" width="min(700px, calc(100vw - 28px))" class="sys-preset-dialog" :destroy-on-close="false">
                <div class="sys-preset-dialog-content">
                    <div v-if="!currencyEditorVisible" class="sys-preset-dialog__toolbar">
                        <p>Manage active settlement currencies and their display order.</p>
                        <el-button size="small" type="primary" @click="createCurrency"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add currency</el-button>
                    </div>
                    <form v-if="currencyEditorVisible" class="sys-preset-form" @submit.prevent="saveCurrency">
                        <div class="sys-preset-form__head">
                            <div><h3>{{ editingCurrency ? 'Edit currency' : 'Add currency' }}</h3><p>Currency codes are fixed after creation to preserve user and trade references.</p></div>
                            <el-button text size="small" @click="currencyEditorVisible = false"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to list</el-button>
                        </div>
                        <div class="sys-preset-form__grid">
                            <label class="sys-field"><span>Currency code</span><el-input v-model="currencyForm.code" size="small" :disabled="Boolean(editingCurrency)" maxlength="3" placeholder="USD" @input="currencyForm.code = $event.toUpperCase()" /><small v-if="currencyForm.errors.code" class="sys-error">{{ currencyForm.errors.code }}</small></label>
                            <label class="sys-field"><span>Name</span><el-input v-model="currencyForm.name" size="small" placeholder="US Dollar" /><small v-if="currencyForm.errors.name" class="sys-error">{{ currencyForm.errors.name }}</small></label>
                            <label class="sys-field"><span>Symbol</span><el-input v-model="currencyForm.symbol" size="small" placeholder="$" /><small v-if="currencyForm.errors.symbol" class="sys-error">{{ currencyForm.errors.symbol }}</small></label>
                            <label class="sys-field"><span>Display order</span><el-input-number v-model="currencyForm.sort_order" size="small" :min="0" controls-position="right" /><small v-if="currencyForm.errors.sort_order" class="sys-error">{{ currencyForm.errors.sort_order }}</small></label>
                        </div>
                        <div class="sys-preset-form__footer">
                            <el-switch v-model="currencyForm.is_active" active-text="Active" inactive-text="Inactive" />
                            <el-button native-type="submit" size="small" type="primary" :loading="currencyForm.processing">{{ editingCurrency ? 'Save changes' : 'Add currency' }}</el-button>
                        </div>
                    </form>
                    <div v-else class="sys-preset-list">
                        <el-table :data="currencies" row-key="id" stripe table-layout="fixed" style="width: 100%">
                            <el-table-column label="Currency" min-width="220"><template #default="{ row }"><strong class="sys-primary">{{ row.code }} · {{ row.name }}</strong><small class="sys-secondary">Symbol {{ row.symbol }}</small></template></el-table-column>
                            <el-table-column label="Status" width="110"><template #default="{ row }"><el-tag size="small" effect="plain" :type="row.is_active ? 'success' : 'info'">{{ row.is_active ? 'Active' : 'Inactive' }}</el-tag></template></el-table-column>
                            <el-table-column label="Actions" width="150" align="right"><template #default="{ row }"><el-button link type="primary" @click="editCurrency(row)"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit</el-button><el-button link type="danger" aria-label="Remove currency" @click="deleteCurrency(row)"><i class="bi bi-trash3" aria-hidden="true"></i></el-button></template></el-table-column>
                        </el-table>
                    </div>
                </div>
            </el-dialog>

            <el-dialog v-model="countryDialogOpen" title="Countries" width="min(760px, calc(100vw - 28px))" class="sys-preset-dialog" :destroy-on-close="false">
                <div class="sys-preset-dialog-content">
                    <div v-if="!countryEditorVisible" class="sys-preset-dialog__toolbar">
                        <p>Country references used by addresses, origins and trading destinations.</p>
                        <el-button size="small" type="primary" @click="createCountry"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add country</el-button>
                    </div>
                    <form v-if="countryEditorVisible" class="sys-preset-form" @submit.prevent="saveCountry">
                        <div class="sys-preset-form__head"><div><h3>{{ editingCountry ? 'Edit country' : 'Add country' }}</h3><p>Country records support locations, origin summaries and trading destinations.</p></div><el-button text size="small" @click="countryEditorVisible = false"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to list</el-button></div>
                        <div class="sys-preset-form__grid">
                            <label class="sys-field sys-country-name"><span>Name</span><el-input v-model="countryForm.name" size="small" placeholder="Country name" /><small v-if="countryForm.errors.name" class="sys-error">{{ countryForm.errors.name }}</small></label>
                            <label class="sys-field"><span>Region</span><el-input v-model="countryForm.region" size="small" placeholder="Region" /><small v-if="countryForm.errors.region" class="sys-error">{{ countryForm.errors.region }}</small></label>
                            <label class="sys-field"><span>ISO 2 code</span><el-input v-model="countryForm.iso2" size="small" maxlength="2" placeholder="UG" @input="countryForm.iso2 = $event.toUpperCase()" /><small v-if="countryForm.errors.iso2" class="sys-error">{{ countryForm.errors.iso2 }}</small></label>
                            <label class="sys-field"><span>ISO 3 code</span><el-input v-model="countryForm.iso3" size="small" maxlength="3" placeholder="UGA" @input="countryForm.iso3 = $event.toUpperCase()" /><small v-if="countryForm.errors.iso3" class="sys-error">{{ countryForm.errors.iso3 }}</small></label>
                            <label class="sys-field"><span>Subregion</span><el-input v-model="countryForm.subregion" size="small" placeholder="Optional subregion" /><small v-if="countryForm.errors.subregion" class="sys-error">{{ countryForm.errors.subregion }}</small></label>
                            <label class="sys-field"><span>Phone code</span><el-input v-model="countryForm.phone_code" size="small" placeholder="+256" /><small v-if="countryForm.errors.phone_code" class="sys-error">{{ countryForm.errors.phone_code }}</small></label>
                            <label class="sys-field"><span>Currency code</span><el-input v-model="countryForm.currency_code" size="small" maxlength="3" placeholder="UGX" @input="countryForm.currency_code = $event.toUpperCase()" /><small v-if="countryForm.errors.currency_code" class="sys-error">{{ countryForm.errors.currency_code }}</small></label>
                            <label class="sys-field sys-country-currency-name"><span>Currency name</span><el-input v-model="countryForm.currency_name" size="small" placeholder="Ugandan Shilling" /><small v-if="countryForm.errors.currency_name" class="sys-error">{{ countryForm.errors.currency_name }}</small></label>
                            <label class="sys-field"><span>Annual coffee production (60kg bags)</span><el-input-number v-model="countryForm.coffee_production_bags" size="small" :min="0" controls-position="right" /><small v-if="countryForm.errors.coffee_production_bags" class="sys-error">{{ countryForm.errors.coffee_production_bags }}</small></label>
                            <label class="sys-field sys-country-toggle"><span>Coffee producer country</span><el-switch v-model="countryForm.is_coffee_producer" size="small" active-text="Yes" inactive-text="No" /></label>
                        </div>
                        <div class="sys-preset-form__footer"><span class="sys-preset-hint">Country codes are unique reference values.</span><el-button native-type="submit" size="small" type="primary" :loading="countryForm.processing">{{ editingCountry ? 'Save changes' : 'Add country' }}</el-button></div>
                    </form>
                    <div v-else class="sys-preset-list">
                        <el-table :data="countries" row-key="id" stripe table-layout="fixed" style="width: 100%">
                            <el-table-column label="Country" min-width="220"><template #default="{ row }"><strong class="sys-primary">{{ row.name }}</strong><small class="sys-secondary">{{ row.iso2 }} · {{ row.iso3 }} · {{ row.region || 'Region not recorded' }}</small></template></el-table-column>
                            <el-table-column label="Coffee production" width="150"><template #default="{ row }">{{ row.is_coffee_producer ? 'Producer' : '—' }}</template></el-table-column>
                            <el-table-column label="Actions" width="150" align="right"><template #default="{ row }"><el-button link type="primary" @click="editCountry(row)"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit</el-button><el-button link type="danger" aria-label="Remove country" @click="deleteCountry(row)"><i class="bi bi-trash3" aria-hidden="true"></i></el-button></template></el-table-column>
                        </el-table>
                        <div v-if="countries.length === 0" class="sys-empty">No countries configured.</div>
                    </div>
                </div>
            </el-dialog>

            <el-dialog v-model="priceDialogOpen" title="Market price indexes" width="min(700px, calc(100vw - 28px))" class="sys-preset-dialog" :destroy-on-close="false">
                <div class="sys-preset-dialog-content">
                    <div v-if="!priceEditorVisible" class="sys-preset-dialog__toolbar">
                        <p>Current index values are stored as entered without an assumed currency or unit.</p>
                        <el-button size="small" type="primary" @click="createPriceIndex"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add index</el-button>
                    </div>
                    <form v-if="priceEditorVisible" class="sys-preset-form" @submit.prevent="savePriceIndex">
                        <div class="sys-preset-form__head"><div><h3>{{ editingPriceIndex ? 'Edit price index' : 'Add price index' }}</h3><p>Index values are stored as entered; this form does not add a currency or unit.</p></div><el-button text size="small" @click="priceEditorVisible = false"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to list</el-button></div>
                        <div class="sys-preset-form__grid">
                            <label class="sys-field"><span>Reference name</span><el-input v-model="priceForm.item" size="small" :disabled="Boolean(editingPriceIndex)" placeholder="Uganda Arabica" /><small v-if="priceForm.errors.item" class="sys-error">{{ priceForm.errors.item }}</small></label>
                            <label class="sys-field"><span>Index value</span><el-input v-model="priceForm.current_price" size="small" inputmode="decimal" placeholder="0.00" /><small v-if="priceForm.errors.current_price" class="sys-error">{{ priceForm.errors.current_price }}</small></label>
                            <label class="sys-field"><span>Percentage change</span><el-input v-model="priceForm.percentage_fluctuation" size="small" inputmode="decimal" placeholder="Optional" /><small v-if="priceForm.errors.percentage_fluctuation" class="sys-error">{{ priceForm.errors.percentage_fluctuation }}</small></label>
                            <label class="sys-field"><span>Status</span><el-input v-model="priceForm.status" size="small" placeholder="active" /><small v-if="priceForm.errors.status" class="sys-error">{{ priceForm.errors.status }}</small></label>
                        </div>
                        <div class="sys-preset-form__footer"><span class="sys-preset-hint">No unit or currency is assumed for index values.</span><el-button native-type="submit" size="small" type="primary" :loading="priceForm.processing">{{ editingPriceIndex ? 'Save changes' : 'Add price index' }}</el-button></div>
                    </form>
                    <div v-else class="sys-preset-list">
                        <el-table :data="priceIndexes" row-key="id" stripe table-layout="fixed" style="width: 100%">
                            <el-table-column prop="item" label="Reference" min-width="190" />
                            <el-table-column label="Index value" width="130" align="right"><template #default="{ row }">{{ Number(row.current_price).toFixed(2) }}</template></el-table-column>
                            <el-table-column label="Actions" width="150" align="right"><template #default="{ row }"><el-button link type="primary" @click="editPriceIndex(row)"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit</el-button><el-button link type="danger" aria-label="Remove price index" @click="deletePriceIndex(row)"><i class="bi bi-trash3" aria-hidden="true"></i></el-button></template></el-table-column>
                        </el-table>
                    </div>
                </div>
            </el-dialog>

            <el-dialog v-model="deleteDialogOpen" title="Confirm change" width="min(430px, calc(100vw - 28px))" class="sys-confirm-dialog" :show-close="true">
                <div class="sys-confirm-content">
                    <span class="sys-confirm-icon"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span>
                    <p>{{ deleteDescription() }}</p>
                </div>
                <template #footer>
                    <el-button plain @click="deleteDialogOpen = false">Go back</el-button>
                    <el-button type="danger" @click="confirmDelete">{{ pendingDelete?.type === 'preset' ? 'Deactivate' : 'Remove' }}</el-button>
                </template>
            </el-dialog>
        </div>
    </MainLayout>
</template>

<style scoped>
.sys-settings-page { display: flex; flex-direction: column; gap: var(--dp-page-section-gap, 16px); min-width: 0; color: var(--dp-on-surface); }
.sys-hero { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.sys-hero__copy { min-width: 0; }
.sys-eyebrow { display: flex; align-items: center; gap: 7px; margin: 0 0 5px; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 750; letter-spacing: .06em; text-transform: uppercase; }
.sys-hero h1 { margin: 0; color: var(--dp-on-surface); font-size: 1.75rem; font-weight: 800; line-height: 1.2; letter-spacing: -.025em; }
.sys-subtitle { margin: 5px 0 0; color: var(--dp-on-surface-variant); font-size: .9375rem; line-height: 1.5; }
.sys-preview-tag { color: var(--dp-on-surface-variant); }
.sys-preview-tag i { margin-right: 4px; }
.sys-tabs { display: flex; align-items: center; gap: 5px; min-height: 46px; padding: 4px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--dp-surface-container-low); overflow-x: auto; }
.sys-tab { display: inline-flex; min-height: 36px; align-items: center; gap: 7px; padding: 7px 12px; border-radius: 7px; color: var(--dp-on-surface-variant); font-size: .8125rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
.sys-tab:hover { color: var(--dp-on-surface); background: var(--dp-surface-container-lowest); }
.sys-tab.is-active { color: var(--dp-on-primary); background: var(--dp-primary); }
.sys-summary { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; }
.sys-card { min-width: 0; border: 1px solid var(--card-border); border-radius: var(--radius-card, 10px); background: var(--dp-surface-container-lowest); }
.sys-summary-card { display: flex; min-height: 104px; flex-direction: column; justify-content: space-between; gap: 7px; padding: 12px 14px; }
.sys-summary-card__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; color: var(--dp-on-surface-variant); font-size: .78125rem; font-weight: 700; }
.sys-icon { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border-radius: 8px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 15px; }
.sys-summary-card > strong { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: 1.375rem; line-height: 1.1; font-weight: 800; }
.sys-summary-card > small { color: var(--dp-on-surface-variant); font-size: .71875rem; }
.sys-settings-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; scroll-margin-top: 88px; }
.sys-catalog-section { display: flex; flex-direction: column; gap: 12px; scroll-margin-top: 88px; }
.sys-section-title { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.sys-section-title h2 { margin: 0; color: var(--dp-on-surface); font-size: 1.125rem; font-weight: 780; line-height: 1.3; }
.sys-section-title p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.45; }
.sys-section-title :deep(.el-tag) { color: var(--dp-on-surface-variant); }
.sys-section-title :deep(.el-tag i) { margin-right: 5px; }
.sys-catalog-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.sys-catalog-card { display: flex; min-width: 0; flex-direction: column; gap: 10px; padding: 15px; }
.sys-catalog-card__head { display: flex; align-items: flex-start; gap: 10px; }
.sys-catalog-card__head h3 { margin: 1px 0 0; color: var(--dp-on-surface); font-size: .9375rem; font-weight: 760; line-height: 1.35; }
.sys-catalog-card__head p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.4; }
.sys-catalog-list { display: flex; flex-direction: column; }
.sys-catalog-item { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 0; border-top: 1px solid var(--dp-outline-variant); }
.sys-catalog-item__main { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.sys-catalog-item__main strong { color: var(--dp-on-surface); font-size: .78125rem; font-weight: 720; }
.sys-catalog-item__main small { overflow: hidden; color: var(--dp-on-surface-variant); font-size: .71875rem; line-height: 1.4; text-overflow: ellipsis; }
.sys-catalog-item__actions { display: flex; flex: 0 0 auto; align-items: center; gap: 7px; }
.sys-catalog-item__actions :deep(.el-tag) { flex: 0 0 auto; }
.sys-catalog-item__actions :deep(.el-button i) { margin-right: 4px; }
.sys-manage-link { display: inline-flex; align-items: center; gap: 5px; color: var(--dp-primary); font-size: .75rem; font-weight: 750; text-decoration: none; white-space: nowrap; }
.sys-manage-link:hover { text-decoration: underline; }
.sys-panel__links { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.sys-preset-dialog :deep(.el-dialog__body) { padding-top: 6px; }
.sys-preset-dialog-content { display: flex; flex-direction: column; gap: 12px; }
.sys-preset-dialog__toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 12px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-low); flex-wrap: wrap; }
.sys-preset-dialog__toolbar p { margin: 0; color: var(--dp-on-surface-variant); font-size: .78125rem; }
.sys-preset-list { max-height: min(58vh, 480px); overflow: auto; border: 1px solid var(--dp-outline-variant); border-radius: 8px; }
.sys-preset-form { display: flex; flex-direction: column; gap: 9px; padding: 12px; border: 1px solid var(--dp-outline-variant); border-radius: 9px; background: var(--dp-surface-container-lowest); }
.sys-preset-form__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.sys-preset-form__head h3 { margin: 0; color: var(--dp-on-surface); font-size: .875rem; font-weight: 760; }
.sys-preset-form__head p { margin: 2px 0 0; color: var(--dp-on-surface-variant); font-size: .71875rem; line-height: 1.35; }
.sys-preset-form__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; gap: 8px 10px; }
.sys-preset-form__grid .sys-field { gap: 4px; font-size: .71875rem; line-height: 1.3; }
.sys-preset-form__grid :deep(.el-input-number) { width: 100%; }
.sys-preset-form__grid :deep(.el-input__inner), .sys-preset-form__grid :deep(.el-select__selected-item) { font-size: .78125rem; }
.sys-preset-form__grid :deep(.el-input__wrapper), .sys-preset-form__grid :deep(.el-select__wrapper) { padding-left: 9px; padding-right: 9px; }
.sys-preset-form__grid :deep(.el-textarea__inner) { min-height: 52px !important; padding: 7px 9px; font-size: .78125rem; line-height: 1.4; resize: vertical; }
.sys-preset-form__description { grid-column: 1 / -1; }
.sys-country-name, .sys-country-currency-name { grid-column: span 2; }
.sys-country-toggle { justify-content: center; }
.sys-error { display: block; max-width: 100%; color: var(--dp-error); font-size: .6875rem; font-weight: 600; line-height: 1.35; overflow-wrap: anywhere; }
.sys-preset-form__footer { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); }
.sys-preset-hint { color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.35; }
.sys-preset-hint i { margin-right: 4px; color: var(--dp-primary); }
.sys-confirm-dialog :deep(.el-dialog) { border-radius: 12px; }
.sys-confirm-dialog :deep(.el-dialog__header) { margin-right: 0; padding: 16px 18px 12px; border-bottom: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface); font-weight: 760; }
.sys-confirm-dialog :deep(.el-dialog__body) { padding: 16px 18px; }
.sys-confirm-dialog :deep(.el-dialog__footer) { padding: 12px 18px 16px; border-top: 1px solid var(--dp-outline-variant); }
.sys-confirm-content { display: flex; align-items: flex-start; gap: 11px; }
.sys-confirm-icon { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border-radius: 9px; background: var(--dp-surface-container-low); color: var(--dp-error); }
.sys-confirm-content p { margin: 0; color: var(--dp-on-surface-variant); font-size: .875rem; line-height: 1.5; }
.sys-panel { display: flex; flex-direction: column; gap: 14px; padding: 15px; }
.sys-panel__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.sys-heading { display: flex; min-width: 0; align-items: flex-start; gap: 10px; }
.sys-heading h2 { margin: 0; color: var(--dp-on-surface); font-size: 1rem; font-weight: 760; line-height: 1.3; }
.sys-heading p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .78125rem; line-height: 1.45; }
.sys-state { padding: 4px 8px; border: 1px solid var(--card-border); border-radius: 999px; color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 700; text-transform: uppercase; }
.sys-field-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.sys-field { display: flex; min-width: 0; flex-direction: column; gap: 6px; color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 650; }
.sys-field :deep(.el-select) { width: 100%; }
.sys-field--display { justify-content: flex-end; }
.sys-field--display strong { display: flex; min-height: 32px; align-items: center; color: var(--dp-on-surface); font-size: .875rem; }
.sys-note { display: flex; align-items: flex-start; gap: 8px; padding: 9px 10px; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: .71875rem; line-height: 1.4; }
.sys-note i { flex: 0 0 auto; margin-top: 1px; color: var(--dp-primary); }
.sys-rule-list { display: flex; flex-direction: column; gap: 0; }
.sys-rule-list > div { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 0; border-top: 1px solid var(--dp-outline-variant); font-size: .78125rem; }
.sys-rule-list span { color: var(--dp-on-surface-variant); }
.sys-rule-list strong { color: var(--dp-on-surface); text-align: right; }
.sys-prices { overflow: hidden; scroll-margin-top: 88px; }
.sys-prices__head { align-items: center; padding: 15px; border-bottom: 1px solid var(--dp-outline-variant); }
.sys-filters { display: grid; grid-template-columns: 150px 160px minmax(150px, 1fr); gap: 8px; width: min(100%, 500px); }
.sys-filters :deep(.el-select) { width: 100%; }
.sys-table-wrap { width: 100%; overflow: hidden; }
.sys-index-table-wrap { width: 100%; overflow: hidden; }
.sys-index-mobile { display: none; }
.sys-price-index-card { grid-column: 1 / -1; padding: 0; }
.sys-price-index-card .sys-index-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 12px; padding: 12px 14px 14px; }
.sys-price-index-card .sys-prices__head { margin: 0; }
.sys-price-index-actions { display: flex; align-items: center; gap: 8px; }
.sys-price-index-icon { background: var(--dp-surface-container-low); }
.sys-index-item { display: grid; min-width: 0; grid-template-columns: 30px minmax(0, 1fr) auto; align-items: center; gap: 9px; padding: 10px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-lowest); }
.sys-index-item__icon { display: grid; width: 30px; height: 30px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); }
.sys-index-item__name, .sys-index-item__value { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.sys-index-item__name strong { overflow: hidden; color: var(--dp-on-surface); font-size: .8125rem; font-weight: 750; text-overflow: ellipsis; white-space: nowrap; }
.sys-index-item__name small, .sys-index-item__value small { color: var(--dp-on-surface-variant); font-size: .71875rem; line-height: 1.4; }
.sys-index-item__value { align-items: flex-end; }
.sys-index-item__value strong { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .875rem; font-weight: 760; white-space: nowrap; }
.sys-index-more { grid-column: 1 / -1; padding: 2px 2px 0; color: var(--dp-on-surface-variant); font-size: .71875rem; }
.sys-monthly-prices { min-width: 0; }
.sys-monthly-prices .sys-table-foot { align-items: flex-start; }
.sys-monthly-prices .sys-table-foot span:last-child { text-align: right; }
.sys-monthly-prices .sys-secondary.is-up { color: var(--dp-primary); }
.sys-monthly-prices .sys-secondary.is-down { color: var(--dp-error); }
.sys-table { width: 100%; }
.sys-table :deep(.el-table__header-wrapper th) { background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: .75rem; font-weight: 750; }
.sys-table :deep(.el-table__body-wrapper td) { color: var(--dp-on-surface); font-size: .8125rem; }
.sys-primary, .sys-secondary { display: block; }
.sys-primary { color: var(--dp-on-surface); font-weight: 750; }
.sys-secondary { margin-top: 2px; color: var(--dp-on-surface-variant); font-size: .71875rem; }
.sys-price { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-weight: 750; }
.sys-change { font-family: var(--dp-font-mono); font-size: .75rem; font-weight: 700; }
.sys-change.is-up { color: var(--dp-primary); }
.sys-change.is-down { color: var(--dp-error); }
.sys-table-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 14px; border-top: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface-variant); font-size: .71875rem; flex-wrap: wrap; }
.sys-mobile-prices { display: none; }
.sys-empty { padding: 18px 12px; color: var(--dp-on-surface-variant); text-align: center; font-size: .8125rem; }

@media (max-width: 960px) {
    .sys-summary { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .sys-settings-grid { grid-template-columns: 1fr; }
    .sys-catalog-grid { grid-template-columns: 1fr; }
}
@media (max-width: 720px) {
    .sys-prices__head { align-items: stretch; }
    .sys-price-index-card .sys-index-list { grid-template-columns: 1fr; }
    .sys-price-index-actions { justify-content: space-between; }
    .sys-filters { width: 100%; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .sys-filters :deep(.el-select:first-child) { grid-column: 1 / -1; }
    .sys-table-wrap { display: none; }
    .sys-index-table-wrap { display: none; }
    .sys-index-mobile { display: grid; gap: 8px; padding: 10px; }
    .sys-mobile-prices { display: grid; gap: 8px; padding: 10px; }
    .sys-mobile-price { display: flex; flex-direction: column; gap: 10px; padding: 11px; border: 1px solid var(--card-border); border-radius: 8px; }
    .sys-mobile-price__head, .sys-mobile-price__details { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .sys-mobile-price__head > div { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
    .sys-mobile-price__head strong { color: var(--dp-on-surface); font-size: .8125rem; }
    .sys-mobile-price__head small, .sys-mobile-price__details span { color: var(--dp-on-surface-variant); font-size: .71875rem; }
    .sys-mobile-price__details { padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); }
    .sys-mobile-price__details strong { color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .8125rem; }
}
@media (max-width: 520px) {
    .sys-hero h1 { font-size: 1.5rem; }
    .sys-summary { gap: 8px; }
    .sys-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .sys-summary-card { min-height: 98px; padding: 10px; }
    .sys-summary-card__top { font-size: .71875rem; }
    .sys-field-grid { grid-template-columns: 1fr; }
    .sys-preset-form__grid { grid-template-columns: 1fr; }
    .sys-preset-form__description { grid-column: auto; }
    .sys-country-name, .sys-country-currency-name { grid-column: auto; }
    .sys-preset-form__footer { align-items: flex-start; flex-direction: column; }
    .sys-catalog-item { align-items: flex-start; }
    .sys-catalog-item__actions { flex-direction: column; align-items: flex-end; }
    .sys-filters { grid-template-columns: 1fr; }
    .sys-filters :deep(.el-select:first-child) { grid-column: auto; }
}
</style>
