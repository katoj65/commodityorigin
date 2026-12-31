<script setup>
import { computed, ref } from 'vue';
import { router, Link as InertiaLink } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import {
    Box, Calendar, Check, CircleCheck, Clock, CoffeeCup, Delete, Document,
    Download, EditPen, Files, InfoFilled, Link, Location, Plus, PriceTag, Shop,
    TopRight, Warning,
} from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';
import EditLotModal from '@/Components/Modals/EditLotModal.vue';
import AttachBatchModal from '@/Components/Modals/AttachBatchModal.vue';
import AddSustainabilityVerificationModal from '@/Components/Modals/AddSustainabilityVerificationModal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import PublishToMarketButton from '@/Components/Button/PublishToMarketButton.vue';

const props = defineProps({
    lot: { type: Object, default: () => ({}) },
    processOptions: { type: Array, default: () => [] },
    coffeeGradeOptions: { type: Array, default: () => [] },
    varietyOptions: { type: Array, default: () => [] },
    originOptions: { type: Array, default: () => [] },
    packagingTypeOptions: { type: Array, default: () => [] },
    currencyOptions: { type: Array, default: () => [] },
    currencyCountries: { type: Object, default: () => ({}) },
    flavorOptions: { type: Array, default: () => [] },
    bodyOptions: { type: Array, default: () => [] },
    acidityOptions: { type: Array, default: () => [] },
    aftertasteOptions: { type: Array, default: () => [] },
    aromaOptions: { type: Array, default: () => [] },
    deliveryMethodOptions: { type: Array, default: () => [] },
    incotermOptions: { type: Array, default: () => [] },
    paymentOptions: { type: Array, default: () => [] },
    deliveryTermsOptions: { type: Array, default: () => [] },
    sustainabilityVerificationOptions: { type: Array, default: () => [] },
});

const lot = computed(() => props.lot ?? {});
const has = (value) => value !== null && value !== undefined && value !== '';
const display = (value) => has(value) ? value : null;
const titleCase = (value) => String(value ?? '').replace(/[_-]/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
const number = (value, digits = 2) => has(value) && Number.isFinite(Number(value))
    ? Number(value).toLocaleString(undefined, { maximumFractionDigits: digits })
    : null;
const date = (value) => {
    if (!has(value)) return null;
    const parsed = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(parsed.getTime()) ? null : parsed.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
};
const dateTime = (value) => {
    if (!has(value)) return null;
    const parsed = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(parsed.getTime()) ? null : parsed.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
};

const isPublished = computed(() => Boolean(lot.value.is_published));
const batches = computed(() => (lot.value.lot_batches ?? []).filter((link) => link.batch));
const collections = computed(() => lot.value.lot_batch_farm_collections ?? []);
const farms = computed(() => {
    const result = new Map();
    collections.value.forEach((link) => {
        const farm = link.farm_collection?.farm;
        if (farm?.id) result.set(farm.id, farm);
    });
    batches.value.forEach((link) => {
        (link.batch?.farm_collection_links ?? []).forEach((collectionLink) => {
            const farm = collectionLink.farm_collection?.farm;
            if (farm?.id) result.set(farm.id, farm);
        });
    });
    return [...result.values()];
});
const farmCollections = computed(() => {
    const result = new Map();
    collections.value.forEach((link) => {
        if (link.farm_collection?.id) result.set(link.farm_collection.id, link.farm_collection);
    });
    batches.value.forEach((link) => {
        (link.batch?.farm_collection_links ?? []).forEach((collectionLink) => {
            const collection = collectionLink.farm_collection;
            if (collection?.id) result.set(collection.id, collection);
        });
    });
    return [...result.values()];
});

const inventoryMetrics = computed(() => {
    const market = lot.value.market;
    return [
        { label: 'Physical lot quantity', value: number(lot.value.net_weight_kg) ?? '0', unit: 'kg', icon: Box },
        { label: 'Listing available', value: market ? number(market.available_quantity) ?? '0' : '0', unit: market?.unit ?? null, icon: CircleCheck },
        { label: 'Reserved on listing', value: market ? number(market.reserved_quantity) ?? '0' : '0', unit: market?.unit ?? null, icon: Link },
        { label: 'Linked batches', value: batches.value.length, unit: null, icon: Files },
    ];
});

const specificationGroups = computed(() => [
    {
        title: 'Coffee and origin',
        rows: [
            ['Coffee variety', lot.value.variety], ['Grade', lot.value.grade], ['Screen size', lot.value.screen],
            ['Processing method', lot.value.process], ['Harvest season', lot.value.year_of_harvest],
            ['Country of origin', lot.value.origin], ['Region', lot.value.region], ['Altitude', has(lot.value.altitude) ? `${lot.value.altitude} m` : null],
        ].filter(([, value]) => has(value)),
    },
    {
        title: 'Quality and packaging',
        rows: [
            ['Moisture', has(lot.value.moisture) ? `${lot.value.moisture}%` : null],
            ['Defects', has(lot.value.defects_percentage) ? `${lot.value.defects_percentage}%` : null],
            ['Cup score', lot.value.quality_score], ['Aroma', lot.value.aroma], ['Flavor', lot.value.flavor],
            ['Body', lot.value.body], ['Acidity', lot.value.acidity], ['Balance', lot.value.balance],
            ['Aftertaste', lot.value.aftertaste], ['Packaging', lot.value.packaging_type],
            ['Bag count', lot.value.quantity_bags], ['Bag weight', has(lot.value.bag_weight_kg) ? `${lot.value.bag_weight_kg} kg` : null],
        ].filter(([, value]) => has(value)),
    },
]);

const commercialRows = computed(() => {
    const market = lot.value.market;
    if (!market) return [];
    const metadata = market.metadata ?? {};
    const price = has(market.price_per_unit)
        ? [market.currency, number(market.price_per_unit), `per ${market.unit ?? 'unit'}`].filter(has).join(' ')
        : null;
    return [
        ['Listing reference', market.id ? `MKT-${market.id}` : null],
        ['Publication status', titleCase(market.status)],
        ['Publication date', date(market.created_at)],
        ['Offer validity', date(market.metadata?.offer_expires_at)],
        ['Published quantity', has(market.quantity) ? `${number(market.quantity)} ${market.unit ?? ''}`.trim() : null],
        ['Available quantity', has(market.available_quantity) ? `${number(market.available_quantity)} ${market.unit ?? ''}`.trim() : null],
        ['Reserved quantity', has(market.reserved_quantity) ? `${number(market.reserved_quantity)} ${market.unit ?? ''}`.trim() : null],
        ['Asking price', price], ['Pricing basis', market.pricing_type],
        ['Minimum order', has(market.minimum_order_quantity) ? `${number(market.minimum_order_quantity)} ${market.unit ?? ''}`.trim() : null],
        ['Delivery location', market.delivery_location], ['Delivery method', market.delivery_method],
        ['Incoterm', market.incoterm], ['Payment terms', market.payment_terms],
        ['Delivery terms', market.delivery_terms], ['Expected availability', date(market.available_from)],
    ].filter(([, value]) => has(value));
});

const qualityRows = computed(() => [
    ['Cup score', lot.value.quality_score], ['Moisture', has(lot.value.moisture) ? `${lot.value.moisture}%` : null],
    ['Defects', has(lot.value.defects_percentage) ? `${lot.value.defects_percentage}%` : null],
].filter(([, value]) => has(value)));
const flavors = computed(() => [
    ...(lot.value.flavors ?? []).map((flavor) => flavor.name),
    ...(!lot.value.flavors?.length ? [lot.value.aroma, lot.value.flavor, lot.value.body, lot.value.acidity, lot.value.aftertaste].filter(has) : []),
]);
const activities = computed(() => lot.value.activities ?? []);
const verifications = computed(() => lot.value.sustainability_verifications ?? []);
const totalBatchAllocation = computed(() => batches.value.reduce((sum, link) => sum + Number(link.allocation_kg || 0), 0));
const remainingLotKg = computed(() => Math.max(Number(lot.value.net_weight_kg || 0) - totalBatchAllocation.value, 0));

const editModalOpen = ref(false);
const deleteDialogOpen = ref(false);
const deleteLoading = ref(false);
const attachBatchModalOpen = ref(false);
const addVerificationModalOpen = ref(false);
const deleteVerificationDialogOpen = ref(false);
const deleteVerificationLoading = ref(false);
const verificationToDelete = ref(null);

function confirmDelete() {
    if (!lot.value.id) return;
    deleteLoading.value = true;
    router.delete(route('lot.destroy', lot.value.id), {
        onSuccess: () => ElNotification({ title: 'Lot Deleted', message: 'The lot was deleted successfully.', type: 'success' }),
        onError: () => ElNotification({ title: 'Delete Failed', message: 'This lot could not be deleted.', type: 'error' }),
        onFinish: () => { deleteLoading.value = false; deleteDialogOpen.value = false; },
    });
}

function requestDeleteVerification(item) {
    verificationToDelete.value = item;
    deleteVerificationDialogOpen.value = true;
}

function confirmDeleteVerification() {
    const item = verificationToDelete.value;
    if (!item || !lot.value.id) return;
    deleteVerificationLoading.value = true;
    router.delete(route('lot.sustainability-verifications.destroy', { lot: lot.value.id, sustainabilityVerification: item.id }), {
        preserveScroll: true,
        onSuccess: () => ElNotification({ title: 'Verification Removed', message: 'The verification was removed from this lot.', type: 'success' }),
        onError: () => ElNotification({ title: 'Remove Failed', message: 'This verification could not be removed.', type: 'error' }),
        onFinish: () => { deleteVerificationLoading.value = false; deleteVerificationDialogOpen.value = false; },
    });
}
</script>

<template>
    <MainLayout title="Lot Profile">
        <main class="lot-profile">
            <header class="lot-profile__hero">
                <div class="lot-profile__hero-main">
                    <div class="lot-profile__identity">
                        <span class="lot-profile__identity-icon"><el-icon><Box /></el-icon></span>
                        <div class="lot-profile__identity-content">
                            <span class="lot-profile__eyebrow">Physical coffee lot</span>
                            <div class="lot-profile__title-line">
                                <div>
                                    <h1>{{ lot.lot_number || `Lot #${lot.id}` }}</h1>
                                    <p>{{ lot.lot_name || [lot.variety, lot.grade].filter(has).join(' · ') || 'Lot profile' }}</p>
                                </div>
                                <el-tag v-if="has(lot.status)" effect="plain" round>{{ titleCase(lot.status) }}</el-tag>
                            </div>
                        </div>
                    </div>
                    <div class="lot-profile__meta">
                        <span v-if="has(lot.variety)"><el-icon><CoffeeCup /></el-icon>{{ lot.variety }}</span>
                        <span v-if="has(lot.grade)"><el-icon><CircleCheck /></el-icon>{{ lot.grade }}</span>
                        <span v-if="has(lot.origin) || has(lot.region)"><el-icon><Location /></el-icon>{{ [lot.region, lot.origin].filter(has).join(', ') }}</span>
                        <span v-if="date(lot.created_at)"><el-icon><Calendar /></el-icon>Registered {{ date(lot.created_at) }}</span>
                        <span v-if="lot.market"><el-icon><Shop /></el-icon>{{ titleCase(lot.market.status) }} listing</span>
                    </div>
                </div>
            </header>

            <section class="lot-profile__metrics" aria-label="Lot overview">
                <article v-for="metric in inventoryMetrics" :key="metric.label" class="lot-profile__metric">
                    <span class="lot-profile__metric-icon"><el-icon><component :is="metric.icon" /></el-icon></span>
                    <div><span class="lot-profile__label">{{ metric.label }}</span><strong>{{ metric.value }}<small v-if="metric.unit"> {{ metric.unit }}</small></strong></div>
                </article>
            </section>

            <nav class="lot-profile__detail-nav" aria-label="Lot profile sections">
                <div class="lot-profile__detail-links">
                    <a href="#lot-overview"><el-icon><Document /></el-icon>Overview &amp; specs</a>
                    <a href="#lot-origin"><el-icon><Location /></el-icon>Origin &amp; traceability</a>
                    <a href="#lot-commercial"><el-icon><PriceTag /></el-icon>Commercial</a>
                    <a href="#lot-verification"><el-icon><CircleCheck /></el-icon>Verification</a>
                    <a href="#lot-activity"><el-icon><Clock /></el-icon>Activity</a>
                </div>
                <div v-if="lot.can_manage || lot.can_delete || lot.can_publish" class="lot-profile__detail-actions" aria-label="Lot actions">
                    <PublishToMarketButton
                        v-if="lot.can_publish"
                        :lot="lot"
                        :currency-options="currencyOptions"
                        :currency-countries="currencyCountries"
                        :delivery-method-options="deliveryMethodOptions"
                        :incoterm-options="incotermOptions"
                        :payment-options="paymentOptions"
                        :delivery-terms-options="deliveryTermsOptions"
                    />
                    <button v-if="lot.can_edit" type="button" class="lot-profile__button lot-profile__button--secondary" :disabled="isPublished" @click="editModalOpen = true"><el-icon><EditPen /></el-icon>Edit lot</button>
                    <el-dropdown v-if="lot.can_delete" trigger="click">
                        <button type="button" class="lot-profile__button lot-profile__button--secondary">More</button>
                        <template #dropdown>
                            <el-dropdown-menu>
                                <el-dropdown-item :disabled="isPublished" @click="deleteDialogOpen = true"><el-icon><Delete /></el-icon>Delete lot</el-dropdown-item>
                            </el-dropdown-menu>
                        </template>
                    </el-dropdown>
                </div>
            </nav>

            <div class="lot-profile__workspace">
                <div class="lot-profile__primary-column">
                    <section id="lot-overview" class="lot-profile__card lot-profile__card--overview">
                        <div class="lot-profile__section-title">
                            <span class="lot-profile__section-icon"><el-icon><Document /></el-icon></span>
                            <div class="lot-profile__section-copy"><h2>Physical grading &amp; lab parameters</h2><p>Recorded product and quality attributes</p></div>
                        </div>
                        <div v-for="group in specificationGroups" :key="group.title" class="lot-profile__spec-group">
                            <h3><el-icon><component :is="group.title === 'Coffee and origin' ? Location : CircleCheck" /></el-icon>{{ group.title }}</h3>
                            <dl class="lot-profile__data-grid">
                                <div v-for="[label, value] in group.rows" :key="label"><dt>{{ label }}</dt><dd>{{ value }}</dd></div>
                            </dl>
                        </div>
                        <div v-if="!specificationGroups.some((group) => group.rows.length)" class="lot-profile__empty-state"><el-icon><Document /></el-icon><span>No specifications have been recorded.</span></div>
                        <div v-if="qualityRows.length || flavors.length" class="lot-profile__quality">
                            <div v-if="qualityRows.length" class="lot-profile__quality-values">
                                <div v-for="[label, value] in qualityRows" :key="label"><span>{{ label }}</span><strong>{{ value }}</strong></div>
                            </div>
                            <div v-if="flavors.length" class="lot-profile__chips"><span v-for="flavor in flavors" :key="flavor">{{ flavor }}</span></div>
                        </div>
                    </section>

                    <section id="lot-origin" class="lot-profile__card lot-profile__card--origin">
                        <div class="lot-profile__section-title">
                            <span class="lot-profile__section-icon"><el-icon><Location /></el-icon></span>
                            <div class="lot-profile__section-copy"><h2>Origin &amp; traceability chain</h2><p>Linked collection, farm, and batch records</p></div>
                            <InertiaLink :href="route('lot.traceability', lot.id)" class="lot-profile__inline-link">Full traceability <el-icon><TopRight /></el-icon></InertiaLink>
                        </div>
                        <div class="lot-profile__trace-facts">
                            <div><span class="lot-profile__label">Lot owner</span><strong>{{ lot.user?.name || 'Not recorded' }}</strong></div>
                            <div><span class="lot-profile__label">Origin</span><strong>{{ [lot.region, lot.origin].filter(has).join(', ') || 'Not recorded' }}</strong></div>
                            <div><span class="lot-profile__label">Linked farms</span><strong>{{ farms.length }}</strong></div>
                        </div>
                        <div class="lot-profile__trace-groups">
                            <div>
                                <h3 class="lot-profile__subheading"><el-icon><Box /></el-icon>Farm collections</h3>
                                <div v-if="farmCollections.length" class="lot-profile__related-list">
                                    <InertiaLink v-for="collection in farmCollections" :key="collection.id" :href="route('farm-collection.show', collection.id)" class="lot-profile__related-row">
                                        <span class="lot-profile__related-icon"><el-icon><Box /></el-icon></span>
                                        <span class="lot-profile__related-main"><strong>{{ collection.collection_code || `Collection #${collection.id}` }}</strong><small>{{ collection.farm?.name || 'Farm not recorded' }}<template v-if="collection.collection_date"> · {{ date(collection.collection_date) }}</template></small></span>
                                        <strong class="lot-profile__related-qty" v-if="has(collection.quantity)">{{ number(collection.quantity) }} {{ collection.unit }}</strong>
                                        <el-icon><TopRight /></el-icon>
                                    </InertiaLink>
                                </div>
                                <div v-else class="lot-profile__empty-state"><el-icon><Box /></el-icon><span>No farm collections are linked to this lot.</span></div>
                            </div>
                            <div>
                                <h3 class="lot-profile__subheading"><el-icon><Files /></el-icon>Milling batches</h3>
                                <div v-if="batches.length" class="lot-profile__related-list">
                                    <InertiaLink v-for="link in batches" :key="link.batch.id" :href="route('batch.show', link.batch.id)" class="lot-profile__related-row">
                                        <span class="lot-profile__related-icon"><el-icon><Files /></el-icon></span>
                                        <span class="lot-profile__related-main"><strong>{{ link.batch.batch_number }}</strong><small>{{ link.batch.processing_method || link.batch.drying_method || 'Processing details not recorded' }}</small></span>
                                        <strong class="lot-profile__related-qty" v-if="has(link.allocation_kg)">{{ number(link.allocation_kg) }} kg allocated</strong>
                                        <el-icon><TopRight /></el-icon>
                                    </InertiaLink>
                                </div>
                                <div v-else class="lot-profile__empty-state"><el-icon><Files /></el-icon><span>No milling batches are linked to this lot.</span></div>
                            </div>
                        </div>
                        <div v-if="lot.can_manage" class="lot-profile__card-actions">
                            <el-button size="small" :disabled="remainingLotKg <= 0" @click="attachBatchModalOpen = true"><el-icon><Plus /></el-icon>Attach batch</el-button>
                            <span v-if="has(lot.net_weight_kg)" class="lot-profile__muted">{{ number(remainingLotKg) }} kg unallocated by existing batch links</span>
                        </div>
                    </section>

                    <section id="lot-activity" class="lot-profile__card lot-profile__card--activity">
                        <div class="lot-profile__section-title">
                            <span class="lot-profile__section-icon"><el-icon><Clock /></el-icon></span>
                            <div class="lot-profile__section-copy"><h2>Lot activity</h2><p>Recorded lifecycle events</p></div>
                        </div>
                        <div v-if="activities.length" class="lot-profile__activity-list">
                            <article v-for="activity in activities" :key="activity.id" class="lot-profile__activity">
                                <span class="lot-profile__activity-dot"></span>
                                <div><strong>{{ titleCase(activity.event) }}</strong><p v-if="activity.description">{{ activity.description }}</p><small>{{ dateTime(activity.created_at) }}<template v-if="activity.recorded_by?.name"> · {{ activity.recorded_by.name }}</template></small></div>
                            </article>
                        </div>
                        <div v-else class="lot-profile__empty-state"><el-icon><Clock /></el-icon><span>No activity has been recorded for this lot.</span></div>
                    </section>
                </div>

                <aside class="lot-profile__side-column">
                    <section id="lot-commercial" class="lot-profile__card lot-profile__card--commercial">
                        <div class="lot-profile__section-title">
                            <span class="lot-profile__section-icon"><el-icon><PriceTag /></el-icon></span>
                            <div class="lot-profile__section-copy"><h2>Commercial listing</h2><p>Terms attached to this market listing</p></div>
                        </div>
                        <template v-if="lot.market">
                            <div class="lot-profile__listing-title"><strong>{{ lot.market.title }}</strong><el-tag effect="plain" size="small">{{ titleCase(lot.market.status) }}</el-tag></div>
                            <dl class="lot-profile__data-grid lot-profile__data-grid--single">
                                <div v-for="[label, value] in commercialRows" :key="label"><dt>{{ label }}</dt><dd>{{ value }}</dd></div>
                            </dl>
                            <InertiaLink v-if="lot.market.id" :href="route('inspection.listing', lot.market.id)" class="lot-profile__inline-link">Open listing inspection <el-icon><TopRight /></el-icon></InertiaLink>
                        </template>
                        <div v-else class="lot-profile__empty-state"><el-icon><Shop /></el-icon><span>This lot has no market listing.</span></div>
                        <div class="lot-profile__inventory-note"><el-icon><InfoFilled /></el-icon><span>Physical quantity is separate from published and available listing quantity.</span></div>
                    </section>

                    <section v-if="lot.market?.is_public && lot.qr_code && lot.public_traceability_url" id="lot-qr" class="lot-profile__card lot-profile__qr-card lot-profile__card--qr">
                        <div class="lot-profile__section-title">
                            <span class="lot-profile__section-icon"><el-icon><Box /></el-icon></span>
                            <div class="lot-profile__section-copy"><h2>Lot QR traceability</h2><p>Permanent identity for this physical lot</p></div>
                        </div>
                        <div class="lot-profile__qr-content">
                            <div class="lot-profile__qr-image" v-html="lot.qr_code"></div>
                            <div class="lot-profile__qr-copy"><span class="lot-profile__label">Lot reference</span><strong>{{ lot.lot_number }}</strong><p>This QR remains linked to the lot if its market listing changes.</p></div>
                        </div>
                        <div class="lot-profile__qr-actions">
                            <a :href="route('lot.qr.download', lot.id)" class="lot-profile__button"><el-icon><Download /></el-icon>Download QR</a>
                            <a :href="lot.public_traceability_url" target="_blank" rel="noopener noreferrer" class="lot-profile__button lot-profile__button--primary"><el-icon><TopRight /></el-icon>View traceability</a>
                        </div>
                    </section>

                    <section id="lot-verification" class="lot-profile__card lot-profile__card--verification">
                        <div class="lot-profile__section-title">
                            <span class="lot-profile__section-icon"><el-icon><CircleCheck /></el-icon></span>
                            <div class="lot-profile__section-copy"><h2>Verification &amp; certifications</h2><p>Evidence recorded against this lot</p></div>
                        </div>
                        <div v-if="verifications.length" class="lot-profile__verification-list">
                            <div v-for="item in verifications" :key="item.id" class="lot-profile__verification">
                                <span class="lot-profile__verification-icon"><el-icon><Check /></el-icon></span>
                                <div><strong>{{ item.item }}</strong><p>{{ item.description || 'No description recorded.' }}</p><small>{{ titleCase(item.status) }}<template v-if="date(item.updated_at)"> · Updated {{ date(item.updated_at) }}</template></small></div>
                                <el-button v-if="lot.can_manage" text type="danger" aria-label="Remove verification" @click="requestDeleteVerification(item)"><el-icon><Delete /></el-icon></el-button>
                            </div>
                        </div>
                        <div v-else class="lot-profile__empty-state"><el-icon><CircleCheck /></el-icon><span>No sustainability verifications have been recorded.</span></div>
                        <div v-if="lot.can_manage" class="lot-profile__card-actions"><el-button size="small" @click="addVerificationModalOpen = true"><el-icon><Plus /></el-icon>Add verification</el-button></div>
                    </section>

                    <section id="lot-storage" class="lot-profile__card lot-profile__card--storage">
                        <div class="lot-profile__section-title">
                            <span class="lot-profile__section-icon"><el-icon><Files /></el-icon></span>
                            <div class="lot-profile__section-copy"><h2>Storage &amp; attachments</h2><p>Available operational records</p></div>
                        </div>
                        <dl v-if="lot.storage_profile" class="lot-profile__data-grid lot-profile__data-grid--single">
                            <div v-if="has(lot.storage_profile.warehouse)"><dt>Warehouse</dt><dd>{{ lot.storage_profile.warehouse }}</dd></div>
                            <div v-if="has(lot.storage_profile.storage_location)"><dt>Storage location</dt><dd>{{ lot.storage_profile.storage_location }}</dd></div>
                            <div v-if="has(lot.storage_profile.storage_condition)"><dt>Storage condition</dt><dd>{{ lot.storage_profile.storage_condition }}</dd></div>
                        </dl>
                        <p v-if="lot.description" class="lot-profile__description">{{ lot.description }}</p>
                        <p v-else-if="lot.notes" class="lot-profile__description">{{ lot.notes }}</p>
                        <div class="lot-profile__empty-note"><el-icon><Warning /></el-icon><span>No lot document attachment records are available in this profile.</span></div>
                    </section>
                </aside>
            </div>
        </main>

        <EditLotModal
            v-model="editModalOpen" :lot="lot" :process-options="processOptions"
            :coffee-grade-options="coffeeGradeOptions" :variety-options="varietyOptions"
            :origin-options="originOptions" :packaging-type-options="packagingTypeOptions"
            :currency-options="currencyOptions" :currency-countries="currencyCountries"
            :flavor-options="flavorOptions" :body-options="bodyOptions"
            :acidity-options="acidityOptions" :aftertaste-options="aftertasteOptions"
            :aroma-options="aromaOptions"
        />
        <ConfirmDialog v-model="deleteDialogOpen" eyebrow="Lot profile" title="Delete this lot?" message="This lot and its associated records will be permanently removed. This cannot be undone." confirm-text="Delete lot" :loading="deleteLoading" :auto-close="false" @confirm="confirmDelete" />
        <AttachBatchModal v-model="attachBatchModalOpen" :lot-id="lot.id" :lot-weight-kg="Number(lot.net_weight_kg || 0)" :allocated-kg="totalBatchAllocation" />
        <AddSustainabilityVerificationModal v-model="addVerificationModalOpen" :lot-id="lot.id" :options="sustainabilityVerificationOptions" />
        <ConfirmDialog v-model="deleteVerificationDialogOpen" eyebrow="Lot profile" title="Remove this verification?" :message="`“${verificationToDelete?.item}” will be removed from this lot.`" confirm-text="Remove verification" :loading="deleteVerificationLoading" :auto-close="false" @confirm="confirmDeleteVerification" />
    </MainLayout>
</template>

<style scoped>
.lot-profile { display: flex; flex-direction: column; gap: 16px; min-width: 0; color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.lot-profile__hero { display: flex; justify-content: space-between; align-items: center; gap: 22px; min-width: 0; padding: 0 0 3px; border: 0; border-radius: 0; background: transparent; }
.lot-profile__hero-main { flex: 1; min-width: 0; }
.lot-profile__inline-link { color: var(--dp-primary); text-decoration: none; }
.lot-profile__identity { display: flex; align-items: center; gap: 12px; }
.lot-profile__identity-icon { display: grid; flex: 0 0 auto; place-items: center; width: 48px; height: 48px; border: 1px solid var(--dp-outline-variant); border-radius: 11px; background: var(--dp-surface-container); color: var(--dp-primary); font-size: 22px; }
.lot-profile__identity-content { min-width: 0; }
.lot-profile__eyebrow { display: block; margin-bottom: 3px; color: var(--dp-on-surface-variant); font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
.lot-profile__title-line { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; }
.lot-profile__title-line h1 { margin: 0; color: var(--dp-on-surface); font-size: var(--dp-title-font-size, 1.5rem); font-weight: 750; line-height: 1.25; }
.lot-profile__title-line p { margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.lot-profile__meta { display: flex; flex-wrap: wrap; gap: 14px; margin: 11px 0 0 60px; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.lot-profile__meta span, .lot-profile__inline-link { display: inline-flex; align-items: center; gap: 5px; }
.lot-profile__meta span { white-space: nowrap; }
.lot-profile__meta :deep(.el-icon) { color: var(--dp-primary); }
.lot-profile__button { min-height: 34px; display: inline-flex; align-items: center; justify-content: center; gap: 6px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); padding: 0 11px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); font: inherit; font-size: var(--dp-content-font-size); font-weight: 600; text-decoration: none; cursor: pointer; white-space: nowrap; }
.lot-profile__button:hover { background: var(--dp-surface-container); }
.lot-profile__button:disabled { opacity: .5; cursor: not-allowed; }
.lot-profile__metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
.lot-profile__metric { display: flex; gap: 10px; align-items: center; min-width: 0; padding: 13px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-lowest); }
.lot-profile__metric-icon, .lot-profile__related-icon, .lot-profile__verification-icon { display: grid; flex: 0 0 auto; place-items: center; width: 34px; height: 34px; border-radius: 8px; background: var(--dp-surface-container); color: var(--dp-primary); }
.lot-profile__metric strong { display: block; margin-top: 3px; color: var(--dp-on-surface); font-size: 1.12rem; line-height: 1.2; }
.lot-profile__metric small { color: var(--dp-on-surface-variant); font-size: .8rem; font-weight: 500; }
.lot-profile__label { display: block; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.lot-profile__detail-nav { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; min-width: 0; padding: 8px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container); }
.lot-profile__detail-links, .lot-profile__detail-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 7px; min-width: 0; }
.lot-profile__detail-actions { margin-left: auto; }
.lot-profile__detail-nav a { display: inline-flex; align-items: center; flex: 0 0 auto; gap: 7px; min-height: 34px; padding: 0 11px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); font-weight: 600; text-decoration: none; transition: background-color .15s ease, color .15s ease; }
.lot-profile__detail-nav a:hover { background: var(--dp-surface-container); color: var(--dp-on-surface); }
.lot-profile__detail-nav a :deep(.el-icon) { color: var(--dp-primary); }
.lot-profile__workspace { display: grid; grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr); grid-template-areas: "overview commercial" "origin activity" "verification storage" "qr qr"; align-items: stretch; gap: 16px; }
.lot-profile__primary-column, .lot-profile__side-column { display: contents; }
.lot-profile__card--overview { grid-area: overview; }
.lot-profile__card--commercial { grid-area: commercial; }
.lot-profile__card--origin { grid-area: origin; }
.lot-profile__card--activity { grid-area: activity; }
.lot-profile__card--verification { grid-area: verification; }
.lot-profile__card--storage { grid-area: storage; }
.lot-profile__card--qr { grid-area: qr; }
.lot-profile__card { display: flex; flex-direction: column; min-width: 0; padding: 17px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-lowest); scroll-margin-top: 90px; }
.lot-profile__section-title { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 15px; }
.lot-profile__section-icon { display: grid; flex: 0 0 auto; place-items: center; width: 34px; height: 34px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container); color: var(--dp-primary); }
.lot-profile__section-copy { flex: 1; min-width: 0; }
.lot-profile__section-title h2 { margin: 0; color: var(--dp-on-surface); font-size: 1.03rem; font-weight: 700; }
.lot-profile__section-title p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.lot-profile__spec-group + .lot-profile__spec-group { margin-top: 17px; padding-top: 14px; border-top: 1px solid var(--dp-outline-variant); }
.lot-profile__spec-group h3, .lot-profile__subheading { display: flex; align-items: center; gap: 6px; margin: 0 0 9px; color: var(--dp-on-surface); font-size: var(--dp-content-font-size); font-weight: 700; }
.lot-profile__spec-group h3 :deep(.el-icon), .lot-profile__subheading :deep(.el-icon) { color: var(--dp-primary); }
.lot-profile__data-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 18px; margin: 0; }
.lot-profile__data-grid > div { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.lot-profile__data-grid dt { color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.lot-profile__data-grid dd { margin: 0; text-align: right; color: var(--dp-on-surface); font-size: var(--dp-content-font-size); font-weight: 600; overflow-wrap: anywhere; }
.lot-profile__data-grid--single { grid-template-columns: 1fr; }
.lot-profile__quality { display: flex; flex-direction: column; gap: 12px; margin-top: 14px; }
.lot-profile__quality-values { display: flex; flex-wrap: wrap; gap: 8px; }
.lot-profile__quality-values div { display: flex; flex-direction: column; gap: 3px; min-width: 90px; padding: 9px 11px; border-radius: 8px; background: var(--dp-surface-container); }
.lot-profile__quality-values span { color: var(--dp-on-surface-variant); font-size: .75rem; }
.lot-profile__quality-values strong { color: var(--dp-on-surface); }
.lot-profile__chips { display: flex; flex-wrap: wrap; gap: 6px; }
.lot-profile__chips span { padding: 4px 8px; border: 1px solid var(--dp-outline-variant); border-radius: 999px; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.lot-profile__listing-title { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin: -3px 0 8px; color: var(--dp-on-surface); }
.lot-profile__inline-link { font-size: var(--dp-content-font-size); font-weight: 600; }
.lot-profile__inventory-note, .lot-profile__empty-note { display: flex; align-items: flex-start; gap: 8px; margin-top: auto; padding: 10px; border-radius: 8px; background: var(--dp-surface-container); color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.lot-profile__inventory-note :deep(.el-icon), .lot-profile__empty-note :deep(.el-icon) { flex: 0 0 auto; margin-top: 2px; color: var(--dp-primary); }
.lot-profile__qr-content { display: flex; align-items: center; gap: 14px; }
.lot-profile__qr-image { display: grid; flex: 0 0 112px; place-items: center; width: 112px; height: 112px; padding: 5px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: #fff; }
.lot-profile__qr-image :deep(svg) { display: block; width: 100%; height: 100%; }
.lot-profile__qr-copy { min-width: 0; }
.lot-profile__qr-copy strong { display: block; margin-top: 3px; color: var(--dp-on-surface); font-size: var(--dp-content-font-size); overflow-wrap: anywhere; }
.lot-profile__qr-copy p { margin: 7px 0 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); line-height: 1.45; }
.lot-profile__qr-actions { display: flex; flex-wrap: wrap; gap: 7px; margin-top: 13px; }
.lot-profile__button--primary { border-color: var(--dp-primary); background: var(--dp-primary); color: var(--dp-on-primary); }
.lot-profile__button--primary:hover { background: var(--dp-primary); color: var(--dp-on-primary); opacity: .92; }
.lot-profile__trace-facts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-bottom: 17px; padding: 11px; border-radius: 8px; background: var(--dp-surface-container); }
.lot-profile__trace-facts strong { display: block; margin-top: 3px; color: var(--dp-on-surface); font-size: var(--dp-content-font-size); overflow-wrap: anywhere; }
.lot-profile__subheading { margin-top: 14px; }
.lot-profile__empty-state { display: flex; align-items: center; gap: 9px; min-height: 48px; padding: 10px 12px; border: 1px dashed var(--dp-outline-variant); border-radius: 8px; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.lot-profile__empty-state :deep(.el-icon) { flex: 0 0 auto; color: var(--dp-primary); font-size: 16px; }
.lot-profile__related-list { display: flex; flex-direction: column; }
.lot-profile__related-row { display: flex; align-items: center; gap: 10px; min-width: 0; padding: 9px 0; border-bottom: 1px solid var(--dp-outline-variant); color: inherit; text-decoration: none; }
.lot-profile__related-row:hover .lot-profile__related-main strong { color: var(--dp-primary); }
.lot-profile__related-main { display: flex; flex: 1; flex-direction: column; min-width: 0; gap: 3px; }
.lot-profile__related-main strong { color: var(--dp-on-surface); font-size: var(--dp-content-font-size); }
.lot-profile__related-main small, .lot-profile__muted { color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.lot-profile__related-qty { color: var(--dp-on-surface); font-size: var(--dp-content-font-size); white-space: nowrap; }
.lot-profile__card-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; margin-top: auto; padding-top: 12px; }
.lot-profile__verification-list { display: flex; flex-direction: column; }
.lot-profile__verification { display: flex; align-items: flex-start; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.lot-profile__verification-icon { width: 28px; height: 28px; }
.lot-profile__verification > div { flex: 1; min-width: 0; }
.lot-profile__verification strong { color: var(--dp-on-surface); font-size: var(--dp-content-font-size); }
.lot-profile__verification p { margin: 3px 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.lot-profile__verification small { color: var(--dp-on-surface-variant); font-size: .75rem; }
.lot-profile__activity-list { display: flex; flex-direction: column; }
.lot-profile__activity { position: relative; display: flex; gap: 10px; padding: 0 0 15px; }
.lot-profile__activity:not(:last-child)::before { position: absolute; top: 9px; bottom: -2px; left: 4px; width: 1px; background: var(--dp-outline-variant); content: ''; }
.lot-profile__activity-dot { z-index: 1; flex: 0 0 auto; width: 9px; height: 9px; margin-top: 5px; border: 2px solid var(--dp-primary); border-radius: 50%; background: var(--dp-surface-container-lowest); }
.lot-profile__activity strong { color: var(--dp-on-surface); font-size: var(--dp-content-font-size); }
.lot-profile__activity p { margin: 3px 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.lot-profile__activity small { color: var(--dp-on-surface-variant); font-size: .75rem; }
.lot-profile__description { margin: 10px 0 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); line-height: 1.55; white-space: pre-line; }
@media (max-width: 1100px) { .lot-profile__hero { align-items: flex-start; flex-direction: column; gap: 14px; } }
@media (max-width: 1000px) { .lot-profile__workspace { grid-template-columns: minmax(0, 1fr); grid-template-areas: "overview" "commercial" "origin" "activity" "verification" "storage" "qr"; } }
@media (max-width: 760px) { .lot-profile__metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); } .lot-profile__trace-facts { grid-template-columns: 1fr; } }
@media (max-width: 480px) { .lot-profile__identity { align-items: flex-start; } .lot-profile__identity-icon { width: 40px; height: 40px; font-size: 19px; } .lot-profile__meta { margin-left: 0; gap: 8px 13px; } .lot-profile__detail-nav, .lot-profile__detail-links, .lot-profile__detail-actions { width: 100%; } .lot-profile__detail-actions { margin-left: 0; } .lot-profile__detail-actions > * { flex: 1 1 auto; } .lot-profile__metrics { gap: 7px; } .lot-profile__metric { padding: 10px; } .lot-profile__metric-icon { width: 30px; height: 30px; } .lot-profile__data-grid { grid-template-columns: 1fr; } .lot-profile__card { padding: 14px; } .lot-profile__related-qty { display: none; } .lot-profile__qr-content { align-items: flex-start; } .lot-profile__qr-image { flex-basis: 92px; width: 92px; height: 92px; } .lot-profile__qr-actions > * { flex: 1 1 100%; } }
</style>
