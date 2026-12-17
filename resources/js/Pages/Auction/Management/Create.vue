<script setup>
import { computed, onMounted } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { Box, Check, Clock, Coin, Files, User } from '@element-plus/icons-vue';

const props = defineProps({
    lots: { type: Array, default: () => [] },
    sellers: { type: Array, default: () => [] },
    buyers: { type: Array, default: () => [] },
    currencies: { type: Array, default: () => [] },
    sellingBases: { type: Array, default: () => [] },
});

const form = useForm({
    lot_id: '', seller_user_id: '', relationship: '', authorization_type: '', authorization_reference: '',
    authorization_expires_at: '', authorization_document: null, quantity: '', starting_price: '', reserve_price: '',
    bid_increment: '0.01', currency: 'USD', unit: 'kg', opens_at: '', closes_at: '', timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
    eligibility_type: 'verified_buyers', buyer_ids: [], extension_threshold_minutes: 0, extension_minutes: 0, max_extensions: 0,
    selling_basis: '', delivery_location: '', delivery_timeframe: '', logistics_conditions: '', inspection_requirements: '', payment_terms: '', notes: '',
});

const selectedLot = computed(() => props.lots.find((lot) => Number(lot.id) === Number(form.lot_id)) || null);

onMounted(() => {
    if (!props.currencies.includes(form.currency) && props.currencies.length) form.currency = props.currencies[0];
});

function onLotChange(value) {
    const lot = props.lots.find((item) => Number(item.id) === Number(value));
    if (!lot) return;
    if (!form.seller_user_id && lot.seller_id) form.seller_user_id = lot.seller_id;
    if (!form.quantity && lot.available_quantity) form.quantity = Math.min(1, lot.available_quantity);
}

function onDocumentChange(event) {
    form.authorization_document = event.target.files?.[0] || null;
}

function submit() {
    form.post(route('auction.manage.store'), { forceFormData: true });
}
</script>

<template>
    <MainLayout title="Create auction">
        <main class="auction-create">
            <header class="auction-create__header"><div><h1>Set an auction</h1><p>Select an existing lot, record seller authorization and set the bidding terms.</p></div></header>

            <form class="auction-create__form" @submit.prevent="submit">
                <section class="auction-card">
                    <div class="auction-section-title"><span class="auction-icon"><el-icon><Box /></el-icon></span><div><h2>1. Select physical coffee</h2><p>Choose a lot in active inventory. Auction stock will be reserved from its listing when published.</p></div></div>
                    <label class="auction-field">Physical lot
                        <el-select v-model="form.lot_id" filterable placeholder="Select a lot" @change="onLotChange">
                            <el-option v-for="lot in lots" :key="lot.id" :disabled="lot.market_count > 1 || lot.ownership_conflict || (lot.market_unit && lot.market_unit.toLowerCase() !== 'kg')" :label="`${lot.reference} · ${lot.type || 'Coffee'} · ${lot.grade || 'Grade not recorded'}${lot.market_count > 1 ? ' · listing relationship needs review' : ''}${lot.ownership_conflict ? ' · ownership records conflict' : ''}${lot.market_unit && lot.market_unit.toLowerCase() !== 'kg' ? ' · convert listing to kg first' : ''}`" :value="lot.id" />
                        </el-select>
                        <small v-if="form.errors.lot_id" class="auction-error">{{ form.errors.lot_id }}</small>
                    </label>
                    <div v-if="selectedLot" class="auction-lot-summary">
                        <div v-if="selectedLot.market_count > 1" class="auction-lot-warning"><span>Listing relationship needs review</span><strong>This physical lot has {{ selectedLot.market_count }} market listings. Resolve the stock relationship before creating an auction.</strong></div>
                        <div v-if="selectedLot.ownership_conflict" class="auction-lot-warning"><span>Ownership records conflict</span><strong>The physical lot and inventory identify different owners. Resolve the ownership record before creating an auction.</strong></div>
                        <div v-if="selectedLot.market_unit && selectedLot.market_unit.toLowerCase() !== 'kg'" class="auction-lot-warning"><span>Quantity unit needs normalization</span><strong>The linked listing uses {{ selectedLot.market_unit }}. Convert it to kilograms before creating an auction.</strong></div>
                        <div><span>Lot</span><strong>{{ selectedLot.reference }}{{ selectedLot.name ? ` · ${selectedLot.name}` : '' }}</strong></div>
                        <div><span>Coffee / grade</span><strong>{{ [selectedLot.type, selectedLot.grade].filter(Boolean).join(' · ') || 'Not recorded' }}</strong></div>
                        <div><span>Origin / process</span><strong>{{ [selectedLot.origin, selectedLot.process].filter(Boolean).join(' · ') || 'Not recorded' }}</strong></div>
                        <div><span>Inventory</span><strong>{{ Number(selectedLot.available_quantity).toLocaleString() }} kg available · {{ Number(selectedLot.reserved_quantity).toLocaleString() }} kg reserved</strong></div>
                        <div><span>Physical lot quantity</span><strong>{{ Number(selectedLot.quantity).toLocaleString() }} kg</strong></div>
                        <div><span>Owner</span><strong>{{ selectedLot.owner_name || 'Not established' }}</strong></div>
                        <div><span>Quality</span><strong>{{ [selectedLot.quality_score != null ? `Cup ${selectedLot.quality_score}` : null, selectedLot.moisture != null ? `${selectedLot.moisture}% moisture` : null, selectedLot.screen ? `Screen ${selectedLot.screen}` : null, selectedLot.defects_percentage != null ? `${selectedLot.defects_percentage}% defects` : null].filter(Boolean).join(' · ') || 'Not recorded' }}</strong></div>
                        <div><span>Traceability</span><strong>{{ [...(selectedLot.farms || []), ...(selectedLot.farmers || []), ...(selectedLot.cooperatives || [])].join(' · ') || 'No linked farm collection records' }}</strong></div>
                        <div><span>Linked batches</span><strong>{{ selectedLot.batches?.join(' · ') || 'No linked batch records' }}</strong></div>
                    </div>
                    <div v-else-if="!lots.length" class="auction-empty">No eligible physical lots in active inventory are available for auction setup.</div>
                </section>

                <section class="auction-card">
                    <div class="auction-section-title"><span class="auction-icon"><el-icon><User /></el-icon></span><div><h2>2. Ownership and seller authorization</h2><p>An administrator must verify the ownership and seller relationship before publication.</p></div></div>
                    <div class="auction-fields-grid">
                        <label class="auction-field">Authorized seller<el-select v-model="form.seller_user_id" filterable placeholder="Select seller"><el-option v-for="seller in sellers" :key="seller.id" :label="seller.name" :value="seller.id" /></el-select><small v-if="form.errors.seller_user_id" class="auction-error">{{ form.errors.seller_user_id }}</small></label>
                        <label class="auction-field">Relationship to owner<el-input v-model="form.relationship" placeholder="For example: lot owner, cooperative representative"/><small v-if="form.errors.relationship" class="auction-error">{{ form.errors.relationship }}</small></label>
                        <label class="auction-field">Authorization type<el-input v-model="form.authorization_type" placeholder="For example: owner authority, agency mandate"/><small v-if="form.errors.authorization_type" class="auction-error">{{ form.errors.authorization_type }}</small></label>
                        <label class="auction-field">Authorization reference<el-input v-model="form.authorization_reference" placeholder="Document or mandate reference"/><small v-if="form.errors.authorization_reference" class="auction-error">{{ form.errors.authorization_reference }}</small></label>
                        <label class="auction-field">Authorization expiry<el-date-picker v-model="form.authorization_expires_at" type="date" value-format="YYYY-MM-DD" placeholder="No expiry recorded"/><small v-if="form.errors.authorization_expires_at" class="auction-error">{{ form.errors.authorization_expires_at }}</small></label>
                        <label class="auction-field">Supporting document<input class="auction-file" type="file" accept=".pdf,.jpg,.jpeg,.png" @change="onDocumentChange"/><small v-if="form.errors.authorization_document" class="auction-error">{{ form.errors.authorization_document }}</small></label>
                    </div>
                </section>

                <section class="auction-card">
                    <div class="auction-section-title"><span class="auction-icon"><el-icon><Coin /></el-icon></span><div><h2>3. Quantity and pricing</h2><p>All bids apply to the full auction quantity and use one currency and unit.</p></div></div>
                    <div class="auction-fields-grid">
                        <label class="auction-field">Auction quantity (kg)<el-input v-model="form.quantity" type="number" min="0.01" step="0.01"/><small v-if="form.errors.quantity" class="auction-error">{{ form.errors.quantity }}</small></label>
                        <label class="auction-field">Starting price per kg<el-input v-model="form.starting_price" type="number" min="0.01" step="0.01"/><small v-if="form.errors.starting_price" class="auction-error">{{ form.errors.starting_price }}</small></label>
                        <label class="auction-field">Reserve price (private)<el-input v-model="form.reserve_price" type="number" min="0.01" step="0.0001"/><small v-if="form.errors.reserve_price" class="auction-error">{{ form.errors.reserve_price }}</small></label>
                        <label class="auction-field">Minimum bid increment<el-input v-model="form.bid_increment" type="number" min="0.01" step="0.01"/><small v-if="form.errors.bid_increment" class="auction-error">{{ form.errors.bid_increment }}</small></label>
                        <label class="auction-field">Currency<el-select v-model="form.currency"><el-option v-for="currency in currencies" :key="currency" :label="currency" :value="currency"/></el-select><small v-if="form.errors.currency" class="auction-error">{{ form.errors.currency }}</small></label>
                    </div>
                </section>

                <section class="auction-card">
                    <div class="auction-section-title"><span class="auction-icon"><el-icon><Clock /></el-icon></span><div><h2>4. Schedule and buyer access</h2><p>Choose when bidding opens and closes, and which verified buyers can participate.</p></div></div>
                    <div class="auction-fields-grid">
                        <label class="auction-field">Opens at<el-date-picker v-model="form.opens_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" placeholder="Select opening time"/><small v-if="form.errors.opens_at" class="auction-error">{{ form.errors.opens_at }}</small></label>
                        <label class="auction-field">Closes at<el-date-picker v-model="form.closes_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" placeholder="Select closing time"/><small v-if="form.errors.closes_at" class="auction-error">{{ form.errors.closes_at }}</small></label>
                        <label class="auction-field">Auction timezone<el-input v-model="form.timezone" placeholder="Africa/Kampala"/><small v-if="form.errors.timezone" class="auction-error">{{ form.errors.timezone }}</small></label>
                        <label class="auction-field">Buyer eligibility<el-select v-model="form.eligibility_type"><el-option label="All verified buyer accounts" value="verified_buyers"/><el-option label="Selected buyers" value="selected_buyers"/><el-option label="Invitation only" value="invitation_only"/></el-select><small v-if="form.errors.eligibility_type" class="auction-error">{{ form.errors.eligibility_type }}</small></label>
                        <label v-if="form.eligibility_type !== 'verified_buyers'" class="auction-field auction-field--wide">Select eligible buyers<el-select v-model="form.buyer_ids" multiple filterable placeholder="Choose verified buyer accounts"><el-option v-for="buyer in buyers" :key="buyer.id" :label="`${buyer.name} · ${buyer.email}`" :value="buyer.id"/></el-select><small v-if="form.errors.buyer_ids" class="auction-error">{{ form.errors.buyer_ids }}</small></label>
                    </div>
                    <div class="auction-extension"><strong>Closing extension (optional)</strong><div class="auction-fields-grid"><label class="auction-field">Extend when bid is within (minutes)<el-input v-model="form.extension_threshold_minutes" type="number" min="0" max="1440"/></label><label class="auction-field">Extension length (minutes)<el-input v-model="form.extension_minutes" type="number" min="0" max="1440"/><small v-if="form.errors.extension_minutes" class="auction-error">{{ form.errors.extension_minutes }}</small></label><label class="auction-field">Maximum extensions<el-input v-model="form.max_extensions" type="number" min="0" max="100"/></label></div></div>
                </section>

                <section class="auction-card">
                    <div class="auction-section-title"><span class="auction-icon"><el-icon><Files /></el-icon></span><div><h2>5. Delivery and review</h2><p>Record the terms that bidders will see before they place a bid.</p></div></div>
                    <div class="auction-fields-grid">
                        <label class="auction-field">Selling basis<el-select v-model="form.selling_basis" placeholder="Select basis"><el-option v-for="basis in sellingBases" :key="basis" :label="basis" :value="basis"/></el-select><small v-if="form.errors.selling_basis" class="auction-error">{{ form.errors.selling_basis }}</small></label>
                        <label class="auction-field">Delivery location<el-input v-model="form.delivery_location"/><small v-if="form.errors.delivery_location" class="auction-error">{{ form.errors.delivery_location }}</small></label>
                        <label class="auction-field">Delivery timeframe<el-input v-model="form.delivery_timeframe" placeholder="As agreed"/><small v-if="form.errors.delivery_timeframe" class="auction-error">{{ form.errors.delivery_timeframe }}</small></label>
                        <label class="auction-field auction-field--wide">Logistics conditions<el-input v-model="form.logistics_conditions" type="textarea" :rows="2"/><small v-if="form.errors.logistics_conditions" class="auction-error">{{ form.errors.logistics_conditions }}</small></label>
                        <label class="auction-field auction-field--wide">Inspection requirements<el-input v-model="form.inspection_requirements" type="textarea" :rows="2"/><small v-if="form.errors.inspection_requirements" class="auction-error">{{ form.errors.inspection_requirements }}</small></label>
                        <label class="auction-field auction-field--wide">Payment terms<el-input v-model="form.payment_terms" type="textarea" :rows="2"/><small v-if="form.errors.payment_terms" class="auction-error">{{ form.errors.payment_terms }}</small></label>
                        <label class="auction-field auction-field--wide">Additional notes<el-input v-model="form.notes" type="textarea" :rows="2"/><small v-if="form.errors.notes" class="auction-error">{{ form.errors.notes }}</small></label>
                    </div>
                    <div class="auction-review-note"><el-icon><Check /></el-icon><span>Saving creates a pending-verification auction. It will not be visible to buyers or reserve inventory until an administrator verifies authorization and publishes it.</span></div>
                </section>

                <footer class="auction-create__footer"><Link :href="route('auction.index')" class="auction-cancel">Cancel</Link><el-button type="primary" native-type="submit" :loading="form.processing">Save for verification</el-button></footer>
            </form>
        </main>
    </MainLayout>
</template>

<style scoped>
.auction-create { display:flex; flex-direction:column; gap:14px; margin-top:-24px; color:var(--dp-on-surface); font-family:var(--dp-font-sans); }
.auction-create__header h1 { margin:5px 0 0; font-size:1.45rem; font-weight:750; }
.auction-create__header p { margin:4px 0 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.auction-back { color:var(--dp-primary); font-size:var(--dp-content-font-size); font-weight:600; text-decoration:none; }
.auction-create__form { display:flex; flex-direction:column; gap:12px; }
.auction-card { padding:16px; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.auction-section-title { display:flex; align-items:center; gap:9px; margin-bottom:12px; }
.auction-icon { display:grid; flex:none; place-items:center; width:30px; height:30px; border-radius:7px; background:var(--dp-surface-container); color:var(--dp-primary); }
.auction-section-title h2 { margin:0; font-size:1rem; font-weight:700; }
.auction-section-title p { margin:2px 0 0; color:var(--dp-on-surface-variant); font-size:12px; }
.auction-field { display:flex; flex-direction:column; gap:5px; font-size:var(--dp-content-font-size); font-weight:600; }
.auction-field :deep(.el-select),.auction-field :deep(.el-date-editor) { width:100%; }
.auction-fields-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
.auction-field--wide { grid-column:1/-1; }
.auction-lot-summary { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; margin-top:12px; }
.auction-lot-summary > div { display:flex; flex-direction:column; gap:3px; padding:9px; border-radius:7px; background:var(--dp-surface-container-low); }
.auction-lot-summary > .auction-lot-warning { grid-column:1/-1; border:1px solid var(--dp-error); background:var(--dp-surface-container-lowest); color:var(--dp-error); }
.auction-lot-summary span { color:var(--dp-on-surface-variant); font-size:11px; }
.auction-lot-summary strong { font-size:var(--dp-content-font-size); overflow-wrap:anywhere; }
.auction-file { padding:8px; border:1px solid var(--dp-outline-variant); border-radius:6px; background:var(--dp-surface-container-lowest); font:inherit; }
.auction-error { color:var(--dp-error); font-size:12px; font-weight:400; }
.auction-extension { margin-top:14px; padding-top:12px; border-top:1px solid var(--dp-outline-variant); }
.auction-extension > strong { display:block; margin-bottom:9px; font-size:var(--dp-content-font-size); }
.auction-review-note { display:flex; align-items:flex-start; gap:8px; margin-top:12px; padding:10px; border-radius:7px; background:var(--dp-surface-container-low); color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.auction-review-note .el-icon { flex:none; margin-top:2px; color:var(--dp-primary); }
.auction-create__footer { display:flex; justify-content:flex-end; align-items:center; gap:12px; }
.auction-cancel { color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); text-decoration:none; }
.auction-empty { padding:10px; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
@media (max-width:720px) { .auction-create { margin-top:-8px; } .auction-lot-summary { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media (max-width:520px) { .auction-fields-grid,.auction-lot-summary { grid-template-columns:minmax(0,1fr); } .auction-field--wide { grid-column:auto; } }
</style>
