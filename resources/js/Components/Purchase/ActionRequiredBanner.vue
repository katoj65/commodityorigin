<script setup>
/* Reusable "payment action needed" banner for a purchase/contract —
   extracted out of Purchase/PurchasePage.vue so other pages (Order
   detail, Purchase dossier, etc.) can show the same alert without
   duplicating the markup. Renders nothing when `action` is null/undefined,
   so a page only shows this when there's genuinely something to act on. */
defineProps({
    action: { type: Object, default: null },
    // action shape: { contractId, amount, currency, containerNumber, vesselName, port, description }
});

defineEmits(['review-documents', 'make-payment']);
</script>

<template>
    <div v-if="action" class="arb-banner">
        <div class="arb-banner__main">
            <div class="arb-banner__icon"><span class="material-symbols-outlined">warning</span></div>
            <div>
                <div class="arb-banner__head">
                    <span class="arb-banner__label">Action Required</span>
                    <span class="arb-banner__text">Payment Tranche Due for Contract <strong>{{ action.contractId }}</strong></span>
                    <span class="arb-banner__amount">{{ action.amount }} {{ action.currency }}</span>
                </div>
                <p class="arb-banner__desc">
                    <slot name="description">
                        Tranche is due upon Bill of Lading verification for container <span class="arb-mono">{{ action.containerNumber }}</span>.
                        Vessel <strong>{{ action.vesselName }}</strong> berthed at {{ action.port }} — customs clearance verification in progress.
                    </slot>
                </p>
            </div>
        </div>
        <div class="arb-banner__actions">
            <button type="button" class="arb-btn arb-btn--ghost" @click="$emit('review-documents')">Review Documents</button>
            <button type="button" class="arb-btn arb-btn--primary" @click="$emit('make-payment')">Make Escrow Payment</button>
        </div>
    </div>
</template>

<style scoped>
.arb-banner { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 20px; border-radius: var(--dp-card-radius); background: var(--dp-error-container); font-family: var(--dp-font-sans); }
.arb-banner .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; line-height: 1; }
.arb-banner__main { display: flex; align-items: flex-start; gap: 14px; }
.arb-banner__icon { width: 32px; height: 32px; border-radius: 8px; background: color-mix(in srgb, var(--dp-error) 15%, transparent); flex-shrink: 0; display: flex; align-items: center; justify-content: center; }
.arb-banner__icon .material-symbols-outlined { color: var(--dp-error); font-size: 20px; }
.arb-banner__head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.arb-banner__label { font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-on-error-container); }
.arb-banner__text { font-size: .75rem; font-weight: 600; color: var(--dp-on-surface); }
.arb-banner__text strong { color: var(--dp-primary); font-weight: 800; }
.arb-banner__amount { padding: 2px 8px; border-radius: 5px; font-size: .6875rem; font-weight: 700; background: color-mix(in srgb, var(--dp-error) 20%, transparent); color: var(--dp-on-error-container); }
.arb-banner__desc { font-size: .75rem; color: var(--dp-on-surface-variant); margin: 4px 0 0; }
.arb-banner__desc strong { color: var(--dp-on-surface); }
.arb-mono { font-family: var(--dp-font-mono); }
.arb-banner__actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }

.arb-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 32px; padding: 0 12px; border-radius: 8px; font-size: .75rem; font-weight: 700; font-family: inherit; border: none; cursor: pointer; transition: opacity .15s ease, background .15s ease; white-space: nowrap; }
.arb-btn--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.arb-btn--primary:hover { background: var(--dp-primary-container); }
.arb-btn--ghost { background: var(--dp-surface-container-low); color: var(--dp-on-surface); }
.arb-btn--ghost:hover { background: var(--dp-surface-container-high); }
</style>
