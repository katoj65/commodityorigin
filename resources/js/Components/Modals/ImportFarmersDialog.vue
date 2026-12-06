<script setup>
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import { Close, Loading, UploadFilled, WarningFilled } from '@element-plus/icons-vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    importResult: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue', 'saved']);

const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const fileInput = ref(null);
const selectedFile = ref(null);
const fileError = ref('');
const maxFileSize = 5 * 1024 * 1024;

function handleFileChange(event) {
    const file = event.target.files?.[0] || null;
    fileError.value = '';

    if (file && !/\.xlsx?$/i.test(file.name)) {
        selectedFile.value = null;
        fileError.value = 'Choose an Excel workbook (.xlsx or .xls).';
        event.target.value = '';
        return;
    }

    if (file && file.size > maxFileSize) {
        selectedFile.value = null;
        fileError.value = 'The workbook must be 5 MB or smaller.';
        event.target.value = '';
        return;
    }

    selectedFile.value = file;
}

const contentReady = ref(false);

watch(() => props.modelValue, (open) => {
    if (!open) {
        contentReady.value = false;
        return;
    }

    selectedFile.value = null;
    fileError.value = '';
    if (fileInput.value) fileInput.value.value = '';
    resultVisible.value = false;
    contentReady.value = false;
});

function onDialogOpened() {
    contentReady.value = true;
}

const resultVisible = ref(false);
watch(() => props.importResult, (result) => {
    if (!result || !dialogVisible.value) return;
    resultVisible.value = true;
});

const importing = ref(false);

function submit() {
    if (!selectedFile.value) {
        fileError.value = 'Choose an Excel file (.xlsx or .xls) to import.';
        return;
    }

    importing.value = true;
    resultVisible.value = false;

    router.post(route('farmer.import'), { file: selectedFile.value }, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: (page) => {
            const result = page.props.importResult ?? props.importResult;
            const imported = result?.imported ?? 0;
            const skipped = result?.errors?.length ?? 0;
            resultVisible.value = true;
            ElNotification({
                title: imported > 0 ? 'Import Complete' : 'Import Failed',
                message: imported > 0
                    ? `${imported} farmer${imported === 1 ? '' : 's'} imported${skipped ? `, ${skipped} row(s) skipped.` : '.'}`
                    : 'No rows were imported. See the details below.',
                type: imported > 0 ? (skipped ? 'warning' : 'success') : 'error',
                duration: 4000,
                offset: 84,
            });
            if (imported > 0) emit('saved');

            if (skipped === 0 && imported > 0) {
                dialogVisible.value = false;
            }
        },
        onError: (errors) => {
            fileError.value = errors.file || 'Please check the file and try again.';
        },
        onFinish: () => {
            importing.value = false;
        },
    });
}

function closeDialog() {
    if (importing.value) return;
    dialogVisible.value = false;
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}
</script>

<template>
    <el-dialog
        v-model="dialogVisible"
        width="min(640px, calc(100vw - 2rem))"
        align-center
        :close-on-click-modal="false"
        :close-on-press-escape="!importing"
        :show-close="false"
        transition="ifd-dialog-fade"
        class="ifd-modal"
        @opened="onDialogOpened"
    >
        <template #header>
            <div class="ifd-modal__head">
                <div class="ifd-modal__head-icon">
                    <el-icon :size="18"><UploadFilled /></el-icon>
                </div>
                <div class="ifd-modal__head-text">
                    <div class="ifd-modal__eyebrow">Farmer Registry</div>
                    <div class="ifd-modal__title">Import Farmers</div>
                </div>
                <button type="button" class="ifd-modal__close" aria-label="Close import dialog" :disabled="importing" @click="closeDialog">
                    <el-icon :size="14"><Close /></el-icon>
                </button>
            </div>
        </template>

        <div class="ifd-modal__body">
            <div v-if="!contentReady" class="ifd-modal__loading">
                <el-icon class="is-loading" :size="22"><Loading /></el-icon>
                <span>Preparing import…</span>
            </div>

            <template v-else>
            <p class="ifd-intro">
                Upload an Excel workbook with one farmer per row. Use <code>first_name</code>, <code>last_name</code>, and <code>tel</code> as required column headers.
            </p>

            <div class="ifd-field">
                <label class="ifd-field__label" for="ifd-file-input">Excel File <small>.xlsx or .xls, up to 5 MB</small></label>
                <input
                    id="ifd-file-input"
                    ref="fileInput"
                    type="file"
                    accept=".xlsx,.xls"
                    class="ifd-file-input"
                    tabindex="-1"
                    aria-describedby="ifd-file-help"
                    @change="handleFileChange"
                >
                <button
                    type="button"
                    class="ifd-dropzone"
                    :class="{ 'ifd-dropzone--error': fileError, 'ifd-dropzone--selected': selectedFile }"
                    :disabled="importing"
                    aria-describedby="ifd-file-help"
                    @click="fileInput?.click()"
                >
                    <span class="ifd-dropzone__icon"><el-icon :size="18"><UploadFilled /></el-icon></span>
                    <span class="ifd-dropzone__copy">
                        <span class="ifd-dropzone__title">{{ selectedFile ? selectedFile.name : 'Choose an Excel workbook' }}</span>
                        <span class="ifd-dropzone__hint">{{ selectedFile ? formatFileSize(selectedFile.size) : 'Click to browse your files' }}</span>
                    </span>
                    <span class="ifd-dropzone__action">Browse</span>
                </button>
                <span id="ifd-file-help" class="ifd-field__help">One farmer per row. The first row must contain column names.</span>
                <span v-if="fileError" class="ifd-field__error">{{ fileError }}</span>
            </div>

            <div v-if="resultVisible && importResult" class="ifd-result" :class="{ 'ifd-result--warn': importResult.errors?.length }" role="status" aria-live="polite">
                <div class="ifd-result__icon">
                    <el-icon :size="16"><WarningFilled v-if="importResult.errors?.length" /><UploadFilled v-else /></el-icon>
                </div>
                <div class="ifd-result__body">
                    <div class="ifd-result__title">{{ importResult.imported }} farmer{{ importResult.imported === 1 ? '' : 's' }} imported
                        <span v-if="importResult.errors?.length">, {{ importResult.errors.length }} row{{ importResult.errors.length === 1 ? '' : 's' }} skipped</span>
                    </div>
                    <ul v-if="importResult.errors?.length" class="ifd-result__list">
                        <li v-for="(err, i) in importResult.errors" :key="i">Row {{ err.row }}: {{ err.message }}</li>
                    </ul>
                    <p v-else class="ifd-result__success">All rows imported successfully.</p>
                </div>
            </div>
            </template>
        </div>

        <template #footer>
            <div class="ifd-modal__footer">
                <button type="button" class="ifd-btn-outline" :disabled="importing" @click="closeDialog">Cancel</button>
                <button type="button" class="ifd-btn-primary" :disabled="importing || !selectedFile || !contentReady" @click="submit">
                    {{ importing ? 'Importing…' : 'Import Farmers' }}
                </button>
            </div>
        </template>
    </el-dialog>

</template>

<style>
/* The dialog is teleported to body, so its shell styles must be global. */
.el-dialog.ifd-modal {
    --el-dialog-padding-primary: 0;
    border-radius: 18px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0, 20, 15, 0.22);
    font-family: 'Manrope', system-ui, sans-serif;
}

.el-dialog.ifd-modal .el-dialog__header { padding: 0; margin: 0; }
.el-dialog.ifd-modal .el-dialog__body { padding: 0; }
.el-dialog.ifd-modal .el-dialog__footer { padding: 0; }

.ifd-dialog-fade-enter-active { animation: ifd-modal-fade-in .12s; }
.ifd-dialog-fade-enter-active .el-overlay-dialog { animation: ifd-dialog-fade-in .12s; }
.ifd-dialog-fade-leave-active { animation: ifd-modal-fade-out .12s; }
.ifd-dialog-fade-leave-active .el-overlay-dialog { animation: ifd-dialog-fade-out .12s; }

@keyframes ifd-modal-fade-in { from { opacity: 0; } to { opacity: 1; } }
@keyframes ifd-modal-fade-out { from { opacity: 1; } to { opacity: 0; } }
@keyframes ifd-dialog-fade-in { from { transform: translateY(-8px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
@keyframes ifd-dialog-fade-out { from { transform: translateY(0); opacity: 1; } to { transform: translateY(-8px); opacity: 0; } }
</style>

<style scoped>
.ifd-modal__head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 24px;
    background: #fff;
    border-bottom: 1px solid #e5e7eb;
}

.ifd-modal__head-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #f1f2f3;
    color: #121516;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.ifd-modal__head-text { flex: 1; min-width: 0; }
.ifd-modal__eyebrow { font-size: 0.625rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #6f7677; margin-bottom: 1px; }
.ifd-modal__title { font-size: 1.0625rem; font-weight: 700; color: #121516; letter-spacing: -0.01em; }

.ifd-modal__close {
    width: 30px;
    height: 30px;
    border: 0;
    border-radius: 8px;
    background: #f1f2f3;
    color: #4b5457;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.12s ease, color 0.12s ease;
}
.ifd-modal__close:hover:not(:disabled) { background: #e5e7eb; color: #121516; }
.ifd-modal__close:disabled { opacity: 0.5; cursor: not-allowed; }

.ifd-modal__body { padding: 22px 24px 8px; max-height: 72vh; overflow-y: auto; }
.ifd-modal__loading { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; padding: 56px 24px; color: #6f7677; font-size: 13px; font-weight: 500; }
.ifd-modal__loading .is-loading { animation: ifd-spin 1s linear infinite; color: #271310; }
@keyframes ifd-spin { to { transform: rotate(360deg); } }

.ifd-intro { margin: 0 0 20px; color: #6f7677; font-size: 13px; line-height: 1.55; }
.ifd-intro code { color: #121516; background: #f1f2f3; border-radius: 4px; padding: 1px 4px; font-size: 0.92em; }
.ifd-field { display: flex; flex-direction: column; gap: 7px; min-width: 0; }
.ifd-field__label { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px; font-size: 12px; font-weight: 700; color: #121516; }
.ifd-field__label small { color: #6f7677; font-size: 11px; font-weight: 500; }
.ifd-field__help { color: #6f7677; font-size: 11px; line-height: 1.45; }
.ifd-field__error { color: #c62828; font-size: 12px; font-weight: 600; line-height: 1.4; }
.ifd-file-input { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; clip-path: inset(50%); border: 0; }

.ifd-dropzone {
    width: 100%;
    min-height: 76px;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border: 1px dashed #cbd5d1;
    border-radius: 10px;
    background: #fafcfb;
    color: #121516;
    text-align: left;
    cursor: pointer;
    transition: background 0.14s ease, border-color 0.14s ease;
}
.ifd-dropzone:hover:not(:disabled), .ifd-dropzone:focus-visible { background: #f1f7f3; border-color: #47785f; outline: none; }
.ifd-dropzone:disabled { opacity: 0.65; cursor: not-allowed; }
.ifd-dropzone--error { border-color: #c62828; background: #fffafa; }
.ifd-dropzone__icon { width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; border-radius: 9px; background: #e9f2ec; color: #315d45; }
.ifd-dropzone__copy { min-width: 0; display: flex; flex: 1; flex-direction: column; gap: 3px; }
.ifd-dropzone__title { overflow: hidden; color: #26332b; font-size: 13px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.ifd-dropzone__hint { color: #778179; font-size: 11px; }
.ifd-dropzone__action { border: 1px solid #d5ddd7; border-radius: 7px; background: #fff; padding: 7px 10px; color: #26332b; font-size: 11px; font-weight: 700; }

.ifd-result { display: flex; align-items: flex-start; gap: 11px; margin-top: 18px; padding: 13px 14px; border: 1px solid #cbe7d2; border-radius: 10px; background: #f3faf5; }
.ifd-result--warn { border-color: #f0d6a4; background: #fffaf0; }
.ifd-result__icon { width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; border-radius: 50%; background: #dff2e4; color: #287442; }
.ifd-result--warn .ifd-result__icon { background: #fff0cf; color: #9a5b08; }
.ifd-result__body { min-width: 0; }
.ifd-result__title { color: #1f3928; font-size: 12px; font-weight: 700; line-height: 1.45; }
.ifd-result--warn .ifd-result__title { color: #71480d; }
.ifd-result__list { display: flex; flex-direction: column; gap: 4px; margin: 7px 0 0; padding-left: 16px; color: #6f5a34; font-size: 11px; line-height: 1.45; }
.ifd-result__success { margin: 5px 0 0; color: #52705b; font-size: 11px; }

.ifd-modal__footer { display: flex; justify-content: flex-end; gap: 9px; padding: 16px 24px; border-top: 1px solid #e5e7eb; background: #f8f9f9; }
.ifd-btn-outline, .ifd-btn-primary { min-height: 38px; padding: 0 15px; border-radius: 8px; font-family: inherit; font-size: 12px; font-weight: 700; cursor: pointer; transition: background 0.14s ease, opacity 0.14s ease; }
.ifd-btn-outline { border: 1px solid #d9dfdb; background: #fff; color: #36423a; }
.ifd-btn-outline:hover:not(:disabled) { background: #f1f4f2; }
.ifd-btn-primary { border: 1px solid #214a32; background: #214a32; color: #fff; }
.ifd-btn-primary:hover:not(:disabled) { background: #183b27; }
.ifd-btn-primary:disabled, .ifd-btn-outline:disabled { opacity: 0.55; cursor: not-allowed; }

@media (max-width: 640px) {
    .ifd-modal__head { padding: 16px; }
    .ifd-modal__body { padding: 18px 16px 8px; }
    .ifd-modal__footer { padding: 12px 16px; }
}
</style>
