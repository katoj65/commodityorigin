<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    options: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['update:modelValue']);
const form = useForm({
    submission_token: '',
    crop_type: '',
    quantity: '',
    unit: 'kg',
});
const coffeeTypes = computed(() => props.options.coffeeTypes || []);

function newSubmissionToken() {
    if (globalThis.crypto?.randomUUID) return globalThis.crypto.randomUUID();
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
        const value = Math.floor(Math.random() * 16);
        return (char === 'x' ? value : (value & 0x3) | 0x8).toString(16);
    });
}

watch(() => props.modelValue, (open) => {
    if (!open) return;
    form.reset();
    form.clearErrors();
    form.submission_token = newSubmissionToken();
    form.unit = 'kg';
});

function close() {
    emit('update:modelValue', false);
}

function submit() {
    form.post(route('buyer-requests.store'), {
        preserveScroll: true,
        onSuccess: () => {
            ElNotification({ title: 'Request published', message: 'Potential sellers with matching inventory may be notified.', type: 'success' });
            close();
        },
        onError: () => ElNotification({ title: 'Check your request', message: 'Correct the highlighted fields and try again.', type: 'error' }),
    });
}
</script>

<template>
    <el-dialog :model-value="modelValue" title="Buy Coffee" width="min(560px, calc(100vw - 24px))" :close-on-click-modal="false" destroy-on-close @close="close">
        <p class="br-intro">Choose the coffee type and quantity required. Potential sellers with matching inventory may be notified.</p>
        <div v-if="Object.keys(form.errors).length" class="br-errors" role="alert">{{ Object.values(form.errors)[0] }}</div>
        <form class="br-form" @submit.prevent="submit">
            <el-form-item label="Coffee type" required>
                <el-select v-model="form.crop_type" placeholder="Select coffee type" filterable>
                    <el-option v-for="item in coffeeTypes" :key="item" :label="item" :value="item" />
                </el-select>
                <small v-if="form.errors.crop_type" class="br-error">{{ form.errors.crop_type }}</small>
            </el-form-item>
            <el-form-item label="Quantity required" required>
                <div class="br-quantity">
                    <el-input v-model="form.quantity" type="number" min="0.001" step="any" placeholder="e.g. 20,000" />
                    <el-select v-model="form.unit">
                        <el-option label="kg" value="kg" />
                        <el-option label="MT" value="mt" />
                    </el-select>
                </div>
                <small v-if="form.errors.quantity || form.errors.unit" class="br-error">{{ form.errors.quantity || form.errors.unit }}</small>
            </el-form-item>
        </form>
        <template #footer>
            <div class="br-footer">
                <el-button type="primary" :loading="form.processing" :disabled="form.processing || coffeeTypes.length === 0" @click="submit">
                    {{ form.processing ? 'Publishing…' : 'Publish request' }}
                </el-button>
            </div>
        </template>
    </el-dialog>
</template>

<style scoped>
.br-intro{margin:0 0 18px;color:#647067;font-size:14px}
.br-form :deep(.el-form-item){display:block;margin-bottom:16px}
.br-form :deep(.el-form-item__label){display:block;line-height:1.5;font-weight:600;color:#25372e}
.br-form :deep(.el-select){width:100%}
.br-quantity{display:flex;width:100%;gap:8px}
.br-quantity :deep(.el-input){flex:1;min-width:0}
.br-quantity :deep(.el-select){width:105px;flex:none}
.br-error{display:block;color:#c2413b;margin-top:4px}
.br-footer{display:flex;justify-content:flex-end}
.br-errors{padding:9px 12px;border-radius:7px;background:#fff1ef;color:#ad3029;font-size:13px;margin-bottom:12px}
</style>
