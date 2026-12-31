<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    lotImportResult: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue']);
const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const fileInput = ref(null);
const selectedFile = ref(null);
const fileError = ref('');
const importing = ref(false);
const dragging = ref(false);
const resultVisible = ref(false);
const importResult = ref(null);
const resultPanel = ref(null);
const requiredColumns = [
    'process', 'grade', 'variety', 'origin', 'region', 'year_of_harvest',
    'moisture', 'screen', 'quantity_bags', 'bag_weight_kg',
];
const optionalColumns = 'lot_name, description, altitude, defects_percentage, packaging_type, price, currency, quality_score, notes, acidity, body, flavor, aroma, balance, aftertaste';
const skippedRows = computed(() => importResult.value?.errors?.length ?? 0);

watch(() => props.modelValue, (open) => {
    if (!open) return;
    selectedFile.value = null;
    fileError.value = '';
    resultVisible.value = false;
    importResult.value = null;
    dragging.value = false;
    if (fileInput.value) fileInput.value.value = '';
});

function openFilePicker() {
    if (!importing.value) fileInput.value?.click();
}

function validateFile(file) {
    if (!file) return false;
    const extension = file.name.split('.').pop()?.toLowerCase();
    if (!['csv', 'txt', 'xls', 'xlsx'].includes(extension)) {
        selectedFile.value = null;
        fileError.value = 'Choose a CSV, XLS, or XLSX spreadsheet.';
        return false;
    }
    if (file.size > 5 * 1024 * 1024) {
        selectedFile.value = null;
        fileError.value = 'The file is too large. Maximum file size is 5 MB.';
        return false;
    }

    selectedFile.value = file;
    fileError.value = '';
    resultVisible.value = false;
    return true;
}

function selectFile(event) {
    validateFile(event.target.files?.[0]);
    event.target.value = '';
}

function onDrop(event) {
    dragging.value = false;
    validateFile(event.dataTransfer?.files?.[0]);
}

function clearFile() {
    selectedFile.value = null;
    fileError.value = '';
    if (fileInput.value) fileInput.value.value = '';
}

function formatSize(bytes) {
    if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function submit() {
    if (!selectedFile.value) {
        fileError.value = 'Choose a spreadsheet before importing.';
        return;
    }

    importing.value = true;
    resultVisible.value = false;

    router.post(route('lot.import'), { file: selectedFile.value }, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: (page) => {
            const result = page.props.lotImportResult ?? props.lotImportResult;
            importResult.value = result ?? null;
            const imported = result?.imported ?? 0;
            const skipped = result?.errors?.length ?? 0;
            resultVisible.value = true;
            nextTick(() => resultPanel.value?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));
            const firstError = result?.errors?.[0];
            const firstErrorMessage = Array.isArray(firstError?.errors) ? firstError.errors[0] : null;
            ElNotification({
                title: imported > 0 ? 'Lot import complete' : 'No lots imported',
                message: imported > 0
                    ? `${imported} lot${imported === 1 ? '' : 's'} imported${skipped ? `; ${skipped} row(s) need attention.` : '.'}`
                    : firstError
                        ? `Row ${firstError.row}: ${firstErrorMessage || 'Check this row’s values.'}`
                        : 'The server did not return row details. Please try the import again.',
                type: imported > 0 ? (skipped ? 'warning' : 'success') : 'error',
                duration: 4500,
                offset: 84,
            });
            if (imported > 0 && skipped === 0) dialogVisible.value = false;
        },
        onError: (errors) => {
            fileError.value = errors.file || 'The file could not be imported. Check the file and try again.';
        },
        onFinish: () => {
            importing.value = false;
        },
    });
}
</script>

<template>
    <el-dialog
        v-model="dialogVisible"
        width="min(660px, calc(100vw - 2rem))"
        destroy-on-close
        align-center
        :close-on-click-modal="false"
        :show-close="false"
        class="import-lots-modal"
    >
        <template #header>
            <div class="import-lots__header">
                <span class="import-lots__header-icon"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i></span>
                <div class="import-lots__header-copy">
                    <span class="import-lots__eyebrow">Lot inventory</span>
                    <h2>Import lots</h2>
                </div>
                <button type="button" class="import-lots__close" aria-label="Close dialog" :disabled="importing" @click="dialogVisible = false">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
        </template>

        <div class="import-lots">
            <p class="import-lots__intro">Upload a spreadsheet to add several lots at once. Each valid row is saved as a draft lot.</p>

            <input
                id="lot-import-file"
                ref="fileInput"
                class="import-lots__native-input"
                type="file"
                accept=".csv,.txt,.xls,.xlsx,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                :disabled="importing"
                @change="selectFile"
            >

            <button
                v-if="!selectedFile"
                type="button"
                class="import-lots__dropzone"
                :class="{ 'is-dragging': dragging, 'has-error': fileError }"
                :disabled="importing"
                @click="openFilePicker"
                @keydown.enter.prevent="openFilePicker"
                @keydown.space.prevent="openFilePicker"
                @dragover.prevent="dragging = true"
                @dragleave.prevent="dragging = false"
                @drop.prevent="onDrop"
            >
                <span class="import-lots__upload-icon"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i></span>
                <strong>Choose a spreadsheet or drop it here</strong>
                <span>CSV, XLS, or XLSX · Up to 5 MB</span>
            </button>

            <div v-else class="import-lots__selected-file">
                <span class="import-lots__selected-icon"><i class="bi bi-file-earmark-check" aria-hidden="true"></i></span>
                <span class="import-lots__selected-copy">
                    <strong>{{ selectedFile.name }}</strong>
                    <small>{{ formatSize(selectedFile.size) }} · Ready to import</small>
                </span>
                <button type="button" class="import-lots__remove" aria-label="Remove selected file" :disabled="importing" @click="clearFile">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <p v-if="fileError" class="import-lots__error" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ fileError }}</p>

            <section class="import-lots__requirements" aria-labelledby="lot-import-columns-title">
                <div class="import-lots__section-heading">
                    <span class="import-lots__section-icon"><i class="bi bi-list-check" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="lot-import-columns-title">Spreadsheet columns</h3>
                        <p>Use these exact column names in the first row.</p>
                    </div>
                </div>
                <div class="import-lots__columns">
                    <span v-for="column in requiredColumns" :key="column" class="import-lots__column">{{ column }}</span>
                </div>
                <details class="import-lots__optional">
                    <summary>Optional columns</summary>
                    <p>{{ optionalColumns }}</p>
                </details>
            </section>

            <section v-if="resultVisible && importResult" ref="resultPanel" class="import-lots__results" aria-live="polite">
                <div class="import-lots__result-summary">
                    <span class="import-lots__result-icon" :class="skippedRows ? 'has-skips' : 'is-success'">
                        <i class="bi" :class="skippedRows ? 'bi-exclamation-circle' : 'bi-check-lg'" aria-hidden="true"></i>
                    </span>
                    <div>
                        <strong>{{ importResult.imported }} {{ importResult.imported === 1 ? 'lot' : 'lots' }} imported</strong>
                        <small v-if="skippedRows">{{ skippedRows }} {{ skippedRows === 1 ? 'row needs' : 'rows need' }} attention.</small>
                        <small v-else>All valid rows were added to your lot list.</small>
                    </div>
                </div>
                <div v-if="skippedRows" class="import-lots__row-errors">
                    <div v-for="row in importResult.errors" :key="row.row" class="import-lots__row-error">
                        <span class="import-lots__row-number">Row {{ row.row }}</span>
                        <span>{{ row.errors.join(' · ') }}</span>
                    </div>
                </div>
            </section>
        </div>

        <template #footer>
            <div class="import-lots__footer">
                <el-button :disabled="importing" @click="dialogVisible = false">Cancel</el-button>
                <el-button type="primary" :loading="importing" :disabled="!selectedFile" @click="submit">
                    <i v-if="!importing" class="bi bi-upload" aria-hidden="true"></i>
                    {{ importing ? 'Importing lots…' : 'Import lots' }}
                </el-button>
            </div>
        </template>
    </el-dialog>
</template>

<style scoped>
.import-lots-modal :deep(.el-dialog) { overflow: hidden; border: 1px solid var(--dp-outline-variant); border-radius: 14px; background: var(--dp-surface-container-lowest); }
.import-lots-modal :deep(.el-dialog__header) { margin: 0; padding: 0; border-bottom: 1px solid var(--dp-outline-variant); }
.import-lots-modal :deep(.el-dialog__body) { padding: 18px 20px; }
.import-lots-modal :deep(.el-dialog__footer) { padding: 12px 20px; border-top: 1px solid var(--dp-outline-variant); }
.import-lots__header { display: flex; min-height: 72px; align-items: center; gap: 12px; padding: 14px 20px; }
.import-lots__header-icon,.import-lots__section-icon { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border: 1px solid var(--dp-outline-variant); border-radius: 10px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 17px; }
.import-lots__header-copy { display: flex; flex: 1; flex-direction: column; gap: 2px; }
.import-lots__eyebrow { color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; }
.import-lots__header h2 { margin: 0; color: var(--dp-on-surface); font-size: 1.125rem; font-weight: 750; line-height: 1.3; }
.import-lots__close,.import-lots__remove { display: grid; width: 32px; height: 32px; place-items: center; border: 1px solid transparent; border-radius: 8px; background: transparent; color: var(--dp-on-surface-variant); cursor: pointer; }
.import-lots__close:hover,.import-lots__remove:hover { border-color: var(--dp-outline-variant); background: var(--dp-surface-container-low); color: var(--dp-on-surface); }
.import-lots__close:disabled,.import-lots__remove:disabled { cursor: not-allowed; opacity: .55; }
.import-lots { display: flex; flex-direction: column; gap: 14px; color: var(--dp-on-surface); }
.import-lots__intro { margin: 0; color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.5; }
.import-lots__native-input { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; clip-path: inset(50%); }
.import-lots__dropzone { display: flex; min-height: 150px; align-items: center; justify-content: center; flex-direction: column; gap: 7px; padding: 18px; border: 1px dashed var(--dp-outline); border-radius: 11px; background: var(--dp-surface-container-low); color: var(--dp-on-surface); cursor: pointer; transition: border-color .15s ease, background .15s ease; }
.import-lots__dropzone:hover,.import-lots__dropzone.is-dragging { border-color: var(--dp-primary); background: var(--dp-primary-container); }
.import-lots__dropzone.has-error { border-color: var(--dp-error); }
.import-lots__dropzone:disabled { cursor: not-allowed; opacity: .7; }
.import-lots__upload-icon { display: grid; width: 42px; height: 42px; margin-bottom: 2px; place-items: center; border: 1px solid var(--dp-outline-variant); border-radius: 12px; background: var(--dp-surface-container-lowest); color: var(--dp-primary); font-size: 19px; }
.import-lots__dropzone strong { font-size: .8125rem; font-weight: 700; }
.import-lots__dropzone > span:last-child { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.import-lots__selected-file { display: flex; min-width: 0; align-items: center; gap: 11px; padding: 11px 12px; border: 1px solid var(--dp-outline-variant); border-radius: 10px; background: var(--dp-surface-container-low); }
.import-lots__selected-icon { display: grid; width: 36px; height: 36px; flex: 0 0 36px; place-items: center; border-radius: 9px; background: var(--dp-surface-container-lowest); color: var(--dp-primary); font-size: 17px; }
.import-lots__selected-copy { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 3px; }
.import-lots__selected-copy strong { overflow: hidden; color: var(--dp-on-surface); font-size: .75rem; text-overflow: ellipsis; white-space: nowrap; }
.import-lots__selected-copy small { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.import-lots__error { display: flex; align-items: flex-start; gap: 7px; margin: -5px 0 0; color: var(--dp-error); font-size: .75rem; line-height: 1.4; }
.import-lots__error i { flex: none; margin-top: 2px; }
.import-lots__requirements { display: flex; flex-direction: column; gap: 10px; padding: 13px; border: 1px solid var(--dp-outline-variant); border-radius: 10px; background: var(--dp-surface-container-lowest); }
.import-lots__section-heading { display: flex; align-items: center; gap: 9px; }
.import-lots__section-icon { width: 32px; height: 32px; flex-basis: 32px; border-radius: 8px; font-size: 14px; }
.import-lots__section-heading h3 { margin: 0; color: var(--dp-on-surface); font-size: .75rem; font-weight: 750; }
.import-lots__section-heading p { margin: 2px 0 0; color: var(--dp-on-surface-variant); font-size: .6875rem; }
.import-lots__columns { display: flex; flex-wrap: wrap; gap: 5px; }
.import-lots__column { padding: 4px 7px; border: 1px solid var(--dp-outline-variant); border-radius: 5px; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-family: var(--dp-font-mono); font-size: .625rem; line-height: 1.3; }
.import-lots__optional { padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); }
.import-lots__optional summary { color: var(--dp-primary); font-size: .6875rem; font-weight: 700; cursor: pointer; }
.import-lots__optional p { margin: 7px 0 0; color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.5; overflow-wrap: anywhere; }
.import-lots__results { display: flex; flex-direction: column; gap: 9px; padding: 12px; border: 1px solid var(--dp-outline-variant); border-radius: 10px; background: var(--dp-surface-container-low); }
.import-lots__result-summary { display: flex; align-items: center; gap: 9px; }
.import-lots__result-icon { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border-radius: 50%; background: var(--dp-primary-container); color: var(--dp-on-primary-container); }
.import-lots__result-icon.has-skips { background: var(--dp-error-container); color: var(--dp-on-error-container); }
.import-lots__result-summary > div { display: flex; flex-direction: column; gap: 2px; }
.import-lots__result-summary strong { color: var(--dp-on-surface); font-size: .75rem; }
.import-lots__result-summary small { color: var(--dp-on-surface-variant); font-size: .6875rem; }
.import-lots__row-errors { display: flex; max-height: 150px; flex-direction: column; gap: 6px; overflow-y: auto; padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); }
.import-lots__row-error { display: flex; align-items: flex-start; gap: 8px; color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.4; }
.import-lots__row-number { flex: 0 0 auto; color: var(--dp-error); font-weight: 750; }
.import-lots__footer { display: flex; justify-content: flex-end; gap: 8px; }
.import-lots__footer :deep(.el-button) { margin: 0; }
.import-lots__footer :deep(.el-button--primary i) { margin-right: 5px; }
@media (max-width: 520px) {
    .import-lots-modal :deep(.el-dialog__body) { padding: 15px; }
    .import-lots__header { padding: 12px 15px; }
    .import-lots-modal :deep(.el-dialog__footer) { padding: 11px 15px; }
    .import-lots__footer :deep(.el-button) { flex: 1; }
}
</style>
