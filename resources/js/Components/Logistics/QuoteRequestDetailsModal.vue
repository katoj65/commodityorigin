<script setup>
import { computed } from 'vue';
import { Close } from '@element-plus/icons-vue';

/* ── Independent, reusable read-only details view for a single
   LogisticsQuoteRequest row (My Requests for Quote, on the Logistics
   page). Pure display — no form, no submission; the `request` prop is
   already the real, fully-loaded record (LogisticsQuoteRequestResource,
   with originRegion/exportPort/destinationPort/quotedBy eager loaded by
   LogisticsQuoteRequestService::forUser()). */
const props = defineProps({
    modelValue: { type: Boolean, default: false },
    request: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue']);

const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const statusMeta = (status) => ({
    pending: { tag: 'qrd-tag--neutral', icon: 'hourglass-split', label: 'Pending' },
    quoted: { tag: 'qrd-tag--secondary', icon: 'cash-coin', label: 'Quoted' },
    accepted: { tag: 'qrd-tag--fixed', icon: 'patch-check-fill', label: 'Accepted' },
    declined: { tag: 'qrd-tag--error', icon: 'x-circle-fill', label: 'Declined' },
}[status] ?? { tag: 'qrd-tag--neutral', icon: 'question-circle', label: status ?? 'Unknown' });

const transportMeta = (mode) => ({
    ocean: { icon: 'water', label: 'Ocean Freight (FCL / LCL)' },
    road: { icon: 'truck', label: 'Road Haulage' },
    rail: { icon: 'train-front', label: 'Rail Intermodal' },
    air: { icon: 'airplane', label: 'Air Cargo' },
}[mode] ?? { icon: 'truck', label: mode ?? '—' });

const fmtDate = (value) => (value ? new Date(value).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) : '—');
const fmtDateTime = (value) => (value ? new Date(value).toLocaleString(undefined, { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—');
const fmtWeight = (kg) => (kg != null ? `${(kg / 1000).toLocaleString(undefined, { maximumFractionDigits: 2 })} MT (${Number(kg).toLocaleString()} kg)` : '—');
const fmtAmount = (amount, currency) => (amount != null ? `${currency ?? 'USD'} ${Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}` : null);
</script>

<template>
    <el-dialog
        v-model="dialogVisible"
        width="min(600px, calc(100vw - 2rem))"
        align-center
        :close-on-click-modal="false"
        :show-close="false"
        class="qrd-modal"
    >
        <template #header>
            <div class="qrd-head">
                <div class="qrd-head__left">
                    <div class="qrd-head__icon"><span class="bi bi-receipt"></span></div>
                    <div class="qrd-head__text">
                        <div class="qrd-eyebrow">Logistics Desk · Quote Request</div>
                        <div class="qrd-title">{{ request?.reference ?? '—' }}</div>
                    </div>
                </div>
                <button type="button" class="qrd-close" aria-label="Close" @click="dialogVisible = false">
                    <el-icon :size="14"><Close /></el-icon>
                </button>
            </div>
        </template>

        <div v-if="request" class="qrd-body">
            <div class="qrd-status-row">
                <span class="qrd-tag" :class="statusMeta(request.status).tag">
                    <span class="bi" :class="`bi-${statusMeta(request.status).icon}`"></span>
                    {{ statusMeta(request.status).label }}
                </span>
                <span class="qrd-muted qrd-small"><span class="bi bi-clock-history"></span> Submitted {{ fmtDateTime(request.created_at) }}</span>
            </div>

            <div v-if="request.quoted_amount != null" class="qrd-quote-box">
                <div class="qrd-quote-box__icon"><span class="bi bi-cash-coin"></span></div>
                <div class="qrd-quote-box__text">
                    <span class="qrd-eyebrow-xs">Quoted Amount</span>
                    <div class="qrd-quote-value qrd-mono">{{ fmtAmount(request.quoted_amount, request.quoted_currency) }}</div>
                    <p class="qrd-muted qrd-small">
                        <span class="bi bi-person-circle"></span> Quoted {{ fmtDateTime(request.quoted_at) }}<span v-if="request.quoted_by"> by {{ request.quoted_by.name }}</span>
                    </p>
                </div>
            </div>

            <div class="qrd-grid">
                <div class="qrd-field">
                    <span class="qrd-field__icon"><span class="bi bi-geo-alt-fill"></span></span>
                    <span class="qrd-field__text">
                        <span class="qrd-label">Origin Region</span>
                        <span class="qrd-value">{{ request.origin_region ?? '—' }}</span>
                    </span>
                </div>
                <div class="qrd-field">
                    <span class="qrd-field__icon"><span class="bi bi-building"></span></span>
                    <span class="qrd-field__text">
                        <span class="qrd-label">Origin Detail</span>
                        <span class="qrd-value">{{ request.origin_detail ?? '—' }}</span>
                    </span>
                </div>
                <div class="qrd-field">
                    <span class="qrd-field__icon"><span class="bi bi-send-fill"></span></span>
                    <span class="qrd-field__text">
                        <span class="qrd-label">Export Gateway</span>
                        <span class="qrd-value">{{ request.export_port ? `${request.export_port.name} (${request.export_port.country})` : '—' }}</span>
                    </span>
                </div>
                <div class="qrd-field">
                    <span class="qrd-field__icon"><span class="bi bi-pin-map-fill"></span></span>
                    <span class="qrd-field__text">
                        <span class="qrd-label">Destination Port</span>
                        <span class="qrd-value">{{ request.destination_port ? `${request.destination_port.name} (${request.destination_port.country})` : '—' }}</span>
                    </span>
                </div>
                <div class="qrd-field qrd-field--span2">
                    <span class="qrd-field__icon"><span class="bi bi-box2-fill"></span></span>
                    <span class="qrd-field__text">
                        <span class="qrd-label">Coffee Cargo</span>
                        <span class="qrd-value">{{ request.cargo_description ?? '—' }}</span>
                    </span>
                </div>
                <div class="qrd-field">
                    <span class="qrd-field__icon"><span class="bi bi-distribute-vertical"></span></span>
                    <span class="qrd-field__text">
                        <span class="qrd-label">Net Weight</span>
                        <span class="qrd-value qrd-mono">{{ fmtWeight(request.net_weight_kg) }}</span>
                    </span>
                </div>
                <div class="qrd-field">
                    <span class="qrd-field__icon"><span class="bi bi-box-seam"></span></span>
                    <span class="qrd-field__text">
                        <span class="qrd-label">Packaging Format</span>
                        <span class="qrd-value">{{ request.packaging_format ?? '—' }}</span>
                    </span>
                </div>
                <div class="qrd-field">
                    <span class="qrd-field__icon"><span class="bi" :class="`bi-${transportMeta(request.transport_mode).icon}`"></span></span>
                    <span class="qrd-field__text">
                        <span class="qrd-label">Transport Mode</span>
                        <span class="qrd-value">{{ transportMeta(request.transport_mode).label }}</span>
                    </span>
                </div>
                <div class="qrd-field">
                    <span class="qrd-field__icon"><span class="bi bi-calendar-event"></span></span>
                    <span class="qrd-field__text">
                        <span class="qrd-label">Target Ship Date</span>
                        <span class="qrd-value">{{ fmtDate(request.target_ship_date) }}</span>
                    </span>
                </div>
            </div>

            <div v-if="request.notes" class="qrd-notes">
                <span class="qrd-field__icon"><span class="bi bi-chat-left-text"></span></span>
                <div class="qrd-field__text">
                    <span class="qrd-eyebrow-xs">Notes for the Logistics Desk</span>
                    <p class="qrd-muted qrd-small">{{ request.notes }}</p>
                </div>
            </div>
        </div>
    </el-dialog>
</template>

<style scoped>
.qrd-modal { border-radius: 16px; }
.qrd-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.qrd-head__left { display: flex; align-items: center; gap: 10px; min-width: 0; }
.qrd-head__icon { width: 36px; height: 36px; border-radius: 10px; background: var(--dp-primary, #1b6b51); color: var(--dp-on-primary, #fff); display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 16px; }
.qrd-head__text { flex: 1; min-width: 0; }
.qrd-eyebrow { font-size: 0.625rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--dp-on-surface-variant, #6b7280); margin-bottom: 2px; }
.qrd-title { font-size: 1.0625rem; font-weight: 800; color: var(--dp-on-surface, #111827); letter-spacing: -0.01em; font-family: var(--dp-font-mono); }
.qrd-close { width: 28px; height: 28px; border-radius: 8px; border: none; background: var(--dp-surface-container-high, #f3f4f6); color: var(--dp-on-surface-variant, #6b7280); display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; }
.qrd-close:hover { background: var(--dp-surface-container-highest, #e5e7eb); color: var(--dp-on-surface, #111827); }

.qrd-body { display: flex; flex-direction: column; gap: 16px; padding: 4px 4px 0; font-family: var(--dp-font-sans); }
.qrd-mono { font-family: var(--dp-font-mono); }
.qrd-muted { color: var(--dp-on-surface-variant, #6b7280); }
.qrd-small { font-size: 11.5px; display: inline-flex; align-items: center; gap: 4px; }
.qrd-eyebrow-xs { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--dp-on-surface-variant, #6b7280); margin-bottom: 4px; }

.qrd-status-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; padding-bottom: 14px; border-bottom: 1px solid var(--dp-outline-variant, #bec9c2); }
.qrd-tag { display: inline-flex; align-items: center; gap: 5px; padding: 4px 11px; border-radius: 999px; font-size: 10.5px; font-weight: 800; white-space: nowrap; background: var(--dp-surface-container-high, #f3f4f6); color: var(--dp-on-surface-variant, #6b7280); }
.qrd-tag .bi { font-size: 12px; }
.qrd-tag--fixed { background: var(--dp-primary-fixed, #a6f2d1); color: var(--dp-on-primary-fixed, #002116); }
.qrd-tag--secondary { background: var(--dp-secondary-fixed, #fedcbe); color: var(--dp-on-secondary-fixed, #291806); }
.qrd-tag--neutral { background: var(--dp-surface-container-high, #f3f4f6); color: var(--dp-on-surface, #111827); }
.qrd-tag--error { background: var(--dp-error, #ba1a1a); color: #fff; }

.qrd-quote-box { background: var(--dp-surface-container-low, #f2f4f6); border-radius: 10px; padding: 14px 16px; display: flex; align-items: flex-start; gap: 12px; border-left: 3px solid var(--dp-primary, #1b6b51); }
.qrd-quote-box__icon { width: 32px; height: 32px; border-radius: 9px; background: var(--dp-surface-container-lowest, #fff); color: var(--dp-primary, #1b6b51); display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 15px; }
.qrd-quote-box__text { flex: 1; min-width: 0; }
.qrd-quote-value { font-size: 1.25rem; font-weight: 800; color: var(--dp-primary, #1b6b51); margin: 2px 0 6px; }

.qrd-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px 16px; }
.qrd-field { display: flex; align-items: flex-start; gap: 10px; }
.qrd-field--span2 { grid-column: span 2; }
.qrd-field__icon { width: 28px; height: 28px; border-radius: 8px; background: var(--dp-surface-container-high, #f3f4f6); color: var(--dp-on-surface-variant, #6b7280); display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 13px; }
.qrd-field__text { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
.qrd-label { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant, #6b7280); }
.qrd-value { font-size: 13px; font-weight: 600; color: var(--dp-on-surface, #111827); }

.qrd-notes { background: var(--dp-surface-container-low, #f2f4f6); border-radius: 10px; padding: 12px 14px; display: flex; align-items: flex-start; gap: 10px; }
.qrd-notes p { margin: 4px 0 0; line-height: 1.5; }

@media (max-width: 480px) {
    .qrd-grid { grid-template-columns: 1fr; }
    .qrd-field--span2 { grid-column: span 1; }
}
</style>
