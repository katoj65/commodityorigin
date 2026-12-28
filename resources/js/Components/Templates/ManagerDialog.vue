<script setup>
defineProps({
    modelValue: { type: Boolean, default: false },
    view: { type: [String, Boolean], default: 'list' },
    title: { type: String, default: 'Manage records' },
    width: { type: String, default: 'min(720px, calc(100vw - 28px))' },
    listDescription: { type: String, default: '' },
    addLabel: { type: String, default: 'Add record' },
    formTitle: { type: String, default: 'Add record' },
    formDescription: { type: String, default: '' },
    addDisabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'update:view', 'add']);

function setView(view) {
    emit('update:view', view);
}
</script>

<template>
    <el-dialog
        :model-value="modelValue"
        :title="title"
        :width="width"
        align-center
        :close-on-click-modal="false"
        :destroy-on-close="false"
        class="manager-dialog"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="manager-dialog__content">
            <template v-if="view === 'list' || view === false">
                <div class="manager-dialog__toolbar">
                    <p v-if="listDescription">{{ listDescription }}</p>
                    <el-button size="small" type="primary" :disabled="addDisabled" @click="emit('add')">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        {{ addLabel }}
                    </el-button>
                </div>
                <slot name="list" />
            </template>

            <template v-else>
                <div class="manager-dialog__form-head">
                    <div>
                        <h3>{{ formTitle }}</h3>
                        <p v-if="formDescription">{{ formDescription }}</p>
                    </div>
                    <el-button text size="small" @click="setView(false)">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        Back to list
                    </el-button>
                </div>
                <slot name="form" />
            </template>
        </div>
    </el-dialog>
</template>

<style>
.manager-dialog .el-dialog {
    max-width: calc(100vw - 28px);
    max-height: calc(100vh - 32px);
    max-height: calc(100dvh - 32px);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border-radius: 12px;
}

.manager-dialog .el-dialog__header {
    flex: 0 0 auto;
    margin-right: 0;
    padding: 16px 18px 12px;
    border-bottom: 1px solid var(--dp-outline-variant, #e1e4e7);
    color: var(--dp-on-surface, #202427);
    font-weight: 700;
}

.manager-dialog .el-dialog__body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    overscroll-behavior: contain;
    padding: 14px 18px 18px;
}

.manager-dialog__content {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.manager-dialog__toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 12px;
    border: 1px solid var(--dp-outline-variant, #e1e4e7);
    border-radius: 8px;
    background: var(--dp-surface-container-low, #f5f6f7);
}

.manager-dialog__toolbar p,
.manager-dialog__form-head p {
    margin: 0;
    color: var(--dp-on-surface-variant, #596166);
    font-size: 0.8125rem;
    line-height: 1.45;
}

.manager-dialog__form-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 2px 0 10px;
    border-bottom: 1px solid var(--dp-outline-variant, #e1e4e7);
}

.manager-dialog__form-head h3 {
    margin: 0 0 3px;
    color: var(--dp-on-surface, #202427);
    font-size: 1rem;
    font-weight: 700;
}

@media (max-width: 560px) {
    .manager-dialog .el-dialog__body {
        padding: 12px;
    }

    .manager-dialog__toolbar,
    .manager-dialog__form-head {
        align-items: stretch;
        flex-direction: column;
    }

    .manager-dialog__toolbar .el-button,
    .manager-dialog__form-head .el-button {
        align-self: flex-start;
    }
}
</style>
