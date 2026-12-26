<script setup>
import axios from 'axios';
import { computed, reactive, ref, watch } from 'vue';

const emit = defineEmits(['submitted', 'cancel']);
const props = defineProps({
    context: { type: Object, required: true },
    conversationId: { type: [Number, String], required: true },
    offerId: { type: [Number, String], default: null },
});
const dialogOpen = ref(true);
const submitting = ref(false);
const errors = ref({});
const availableQuantityLabel = computed(() => {
    const value = props.context.available_quantity;
    const available = Number(value);

    return value !== null && value !== undefined && value !== '' && Number.isFinite(available)
        ? `${available.toLocaleString()} ${props.context.unit || 'kg'} available`
        : 'Availability not recorded';
});
const minimumOrderLabel = computed(() => {
    const value = props.context.minimum_order_quantity;
    const minimum = Number(value);

    return value !== null && value !== undefined && value !== '' && Number.isFinite(minimum)
        ? `Minimum ${minimum.toLocaleString()} ${props.context.unit || 'kg'}`
        : '';
});
const askingPriceLabel = computed(() => {
    const value = props.context.price;
    const price = Number(value);

    if (value === null || value === undefined || value === '' || !Number.isFinite(price)) return '';

    const formattedPrice = price.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    return `${props.context.currency ? `${props.context.currency} ` : ''}${formattedPrice} / ${props.context.unit || 'kg'}`;
});
const deliveryTermsLabel = computed(() => [props.context.incoterm, props.context.delivery_location].filter(Boolean).join(' · '));
const form = reactive({
    submission_token: globalThis.crypto?.randomUUID?.() || `${Date.now()}-${Math.random().toString(16).slice(2)}`,
    conversation_id: props.conversationId,
    quantity: '',
    unit: props.context.unit || 'kg',
    proposed_price: props.context.price ? Number(props.context.price).toFixed(2) : '',
    currency: props.context.currency || '',
    incoterm: props.context.incoterm || '',
    destination: props.context.delivery_location || '',
    preferred_delivery_date: '',
    notes: '',
});

watch(dialogOpen, (open) => {
    if (!open) emit('cancel');
});

async function submit() {
    if (submitting.value) return;

    submitting.value = true;
    errors.value = {};

    try {
        const targetOfferId = props.offerId || props.context.offer_id;
        const { data } = await axios.post(route('offers.proposals.store', targetOfferId), {
            ...form,
            proposed_price: form.proposed_price || null,
            preferred_delivery_date: form.preferred_delivery_date || null,
        }, { headers: { Accept: 'application/json' } });

        emit('submitted', data.proposal);
    } catch (requestError) {
        if (requestError.response?.status === 422 && requestError.response?.data?.errors) {
            errors.value = requestError.response.data.errors;
        } else {
            errors.value = { form: [requestError.response?.data?.message || 'Your proposal could not be submitted. Please try again.'] };
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <el-dialog
        v-model="dialogOpen"
        width="min(540px, calc(100vw - 28px))"
        align-center
        :close-on-click-modal="false"
        :close-on-press-escape="!submitting"
        :show-close="false"
        class="proposal-modal"
    >
        <template #header>
            <div class="proposal-modal__header">
                <span class="proposal-modal__icon"><i class="bi bi-cup-hot" aria-hidden="true" /></span>
                <div class="proposal-modal__title-wrap">
                    <span class="proposal-modal__eyebrow">{{ context.label }}</span>
                    <h2 class="proposal-modal__product-title">{{ context.title || 'Coffee offer' }}</h2>
                    <div class="proposal-modal__product-meta">
                        <span class="proposal-modal__origin"><i class="bi bi-geo-alt" aria-hidden="true" />{{ context.origin || 'Origin not recorded' }}</span>
                        <span class="proposal-modal__availability"><i class="bi bi-box-seam" aria-hidden="true" />{{ availableQuantityLabel }}</span>
                        <span v-if="minimumOrderLabel" class="proposal-modal__term"><i class="bi bi-bag-check" aria-hidden="true" />{{ minimumOrderLabel }}</span>
                        <span v-if="askingPriceLabel" class="proposal-modal__term"><i class="bi bi-tag" aria-hidden="true" />{{ askingPriceLabel }}</span>
                        <span v-if="deliveryTermsLabel" class="proposal-modal__term"><i class="bi bi-truck" aria-hidden="true" />{{ deliveryTermsLabel }}</span>
                    </div>
                </div>
                <button type="button" class="proposal-modal__close" aria-label="Close proposal form" :disabled="submitting" @click="dialogOpen = false">
                    <i class="bi bi-x-lg" aria-hidden="true" />
                </button>
            </div>
        </template>

        <form class="proposal-form" @submit.prevent="submit">
            <small v-if="errors.offer || errors.conversation_id || errors.submission_token" class="proposal-form__error">{{ errors.offer?.[0] || errors.conversation_id?.[0] || errors.submission_token?.[0] }}</small>
            <small v-if="errors.form" class="proposal-form__error">{{ errors.form[0] }}</small>

            <div class="proposal-form__grid">
                <label class="proposal-form__field">
                    <span>Quantity ({{ form.unit }})</span>
                    <el-input v-model="form.quantity" type="number" min="0.01" :max="context.available_quantity || undefined" :step="0.01" placeholder="Enter quantity" />
                    <small class="proposal-form__feedback" :class="{ 'proposal-form__error': errors.quantity }">{{ errors.quantity?.[0] || `Minimum ${Number(context.minimum_order_quantity || 0).toLocaleString()} ${form.unit} · ${Number(context.available_quantity || 0).toLocaleString()} available` }}</small>
                </label>

                <label class="proposal-form__field">
                    <span>Proposed price</span>
                    <el-input v-model="form.proposed_price" type="number" min="0.01" :step="0.01" placeholder="Enter proposed price" />
                    <small class="proposal-form__feedback" :class="{ 'proposal-form__error': errors.proposed_price }">{{ errors.proposed_price?.[0] || '' }}</small>
                </label>

                <label class="proposal-form__field">
                    <span>Currency</span>
                    <el-input v-model="form.currency" :disabled="!form.proposed_price" />
                    <small class="proposal-form__feedback" :class="{ 'proposal-form__error': errors.currency }">{{ errors.currency?.[0] || '' }}</small>
                </label>

                <label class="proposal-form__field">
                    <span>Delivery destination</span>
                    <el-input v-model="form.destination" placeholder="Port, city or destination" />
                    <small class="proposal-form__feedback" :class="{ 'proposal-form__error': errors.destination }">{{ errors.destination?.[0] || '' }}</small>
                </label>

                <label class="proposal-form__field proposal-form__field--wide">
                    <span>Preferred delivery date</span>
                    <el-date-picker v-model="form.preferred_delivery_date" type="date" value-format="YYYY-MM-DD" placeholder="Select date" />
                    <small class="proposal-form__feedback" :class="{ 'proposal-form__error': errors.preferred_delivery_date }">{{ errors.preferred_delivery_date?.[0] || '' }}</small>
                </label>

                <label class="proposal-form__field proposal-form__field--wide">
                    <span>Notes</span>
                    <el-input v-model="form.notes" type="textarea" :rows="2" maxlength="3000" placeholder="Add requirements or terms" />
                    <small class="proposal-form__feedback" :class="{ 'proposal-form__error': errors.notes }">{{ errors.notes?.[0] || '' }}</small>
                </label>
            </div>

            <footer class="proposal-form__footer">
                <button type="submit" class="proposal-form__submit" :disabled="submitting">{{ submitting ? 'Submitting…' : 'Send proposal' }}</button>
            </footer>
        </form>
    </el-dialog>
</template>

<style>
.proposal-modal__header { display: flex; align-items: flex-start; gap: 12px; padding: 17px 20px; border-bottom: 1px solid var(--dp-outline-variant, #d8ddda); }
.proposal-modal__icon { display: grid; width: 36px; height: 36px; flex: none; place-items: center; color: var(--dp-on-surface, #202522); background: var(--dp-surface-container-low, #f2f4f2); border-radius: 7px; }
.proposal-modal__title-wrap { min-width: 0; flex: 1; }
.proposal-modal__eyebrow { color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
.proposal-modal__product-title { margin: 3px 0 5px; color: var(--dp-on-surface, #202522); font-size: 14px; font-weight: 650; line-height: 1.35; overflow-wrap: anywhere; }
.proposal-modal__product-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 5px 10px; }
.proposal-modal__origin, .proposal-modal__availability, .proposal-modal__term { display: inline-flex; align-items: center; gap: 4px; color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; font-weight: 550; line-height: 1.35; }
.proposal-modal__origin i { color: var(--dp-primary, #07533e); }
.proposal-modal__availability { padding: 3px 7px; color: var(--dp-primary, #07533e); background: var(--dp-surface-container-low, #f2f4f2); border-radius: 4px; }
.proposal-modal__term i { color: var(--dp-on-surface-variant, #5c665f); }
.proposal-modal__close { display: grid; width: 30px; height: 30px; flex: none; place-items: center; color: var(--dp-on-surface-variant, #5c665f); background: var(--dp-surface-container-low, #f2f4f2); border: 0; border-radius: 6px; cursor: pointer; }
.proposal-modal__close:hover:not(:disabled) { color: var(--dp-on-surface, #202522); background: var(--dp-surface-container-high, #e8ebe8); }
.proposal-modal__close:disabled { opacity: .6; cursor: wait; }
.proposal-form { display: grid; gap: 10px; padding: 16px 20px 18px; }
.proposal-form__context { display: grid; gap: 2px; padding: 9px 11px; background: var(--dp-surface-container-low, #f5f6f5); border: 1px solid var(--dp-outline-variant, #d8ddda); border-radius: 6px; }
.proposal-form__context span { color: var(--dp-on-surface, #202522); font-size: 13px; font-weight: 700; }
.proposal-form__context strong, .proposal-form__context small { color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; font-weight: 500; line-height: 1.4; }
.proposal-form__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 12px; }
.proposal-form__field { display: grid; min-width: 0; grid-template-rows: auto auto minmax(22px, auto); align-content: start; gap: 3px; }
.proposal-form__field--wide { grid-column: 1 / -1; }
.proposal-form__field > span { display: flex; align-items: baseline; justify-content: space-between; gap: 6px; color: var(--dp-on-surface, #202522); font-size: 12px; font-weight: 650; }
.proposal-form__field em { color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; font-style: normal; font-weight: 500; }
.proposal-form__feedback, .proposal-form__hint { color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; line-height: 1.35; }
.proposal-form__feedback { display: block; min-height: 22px; margin: 0; overflow-wrap: anywhere; white-space: normal; }
.proposal-form__error { color: var(--dp-error, #b3261e) !important; }
.proposal-form__hint { margin: -3px 0 0; }
.proposal-form__footer { display: flex; justify-content: flex-end; gap: 8px; padding-top: 12px; border-top: 1px solid var(--dp-outline-variant, #d8ddda); }
.proposal-form__footer button { padding: 8px 12px; border: 1px solid var(--dp-outline-variant, #d8ddda); border-radius: 6px; font: inherit; font-size: 12px; font-weight: 700; cursor: pointer; }
.proposal-form__cancel { color: var(--dp-on-surface, #202522); background: var(--dp-surface-container-low, #f2f4f2); }
.proposal-form__submit { color: var(--dp-on-primary, #fff); background: var(--dp-primary, #07533e); border-color: var(--dp-primary, #07533e) !important; }
.proposal-form__footer button:disabled { opacity: .65; cursor: wait; }
.proposal-form .el-input, .proposal-form .el-date-editor { width: 100%; min-width: 0; }
.proposal-form .el-input__wrapper, .proposal-form .el-date-editor .el-input__wrapper { box-sizing: border-box; min-height: 36px; padding: 0 9px; border-radius: 5px; }
.proposal-form .el-input__inner { box-sizing: border-box; height: 34px; font-size: 13px; }
.proposal-form .el-input__wrapper.is-focus, .proposal-form .el-date-editor .el-input__wrapper.is-focus { box-shadow: 0 0 0 1px var(--dp-primary, #07533e) inset !important; }
.proposal-form .el-textarea__inner { min-height: 56px !important; padding: 8px 9px; font-size: 13px; line-height: 1.4; resize: vertical; }

/* Element Plus teleports dialogs to body, so its shell styles are global. */
.el-dialog.proposal-modal { --el-dialog-padding-primary: 0; padding: 0; overflow: hidden; color: var(--dp-on-surface, #202522); background: var(--dp-surface-container-lowest, #fff); border: 1px solid var(--dp-outline-variant, #d8ddda); border-radius: 8px; box-shadow: 0 20px 50px rgb(0 0 0 / 18%); font-family: var(--dp-font-sans, Inter, system-ui, sans-serif); }
.el-dialog.proposal-modal .el-dialog__header, .el-dialog.proposal-modal .el-dialog__body, .el-dialog.proposal-modal .el-dialog__footer { margin: 0; padding: 0; }

@media (max-width: 600px) {
    .proposal-modal__header { padding: 15px; }
    .proposal-form { gap: 11px; padding: 14px 15px 15px; }
    .proposal-form__grid { grid-template-columns: 1fr; gap: 8px; }
    .proposal-form__field--wide { grid-column: auto; }
}
</style>
