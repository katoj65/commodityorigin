<script setup>
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import { Close, UploadFilled, WarningFilled } from '@element-plus/icons-vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    importResult: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue']);

const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const fileInput = ref(null);
const selectedFile = ref(null);
const fileError = ref('');

function handleFileChange(event) {
    selectedFile.value = event.target.files?.[0] || null;
    fileError.value = '';
}

const contentReady = ref(false);

watch(() => props.modelValue, (open) => {
    if (!open) return;
    selectedFile.value = null;
    fileError.value = '';
    if (fileInput.value) fileInput.value.value = '';
    resultVisible.value = false;

    contentReady.value = false;
    requestAnimationFrame(() => requestAnimationFrame(() => {
        contentReady.value = true;
    }));
});

const resultVisible = ref(false);
watch(() => props.importResult, (result) => {
    if (!result || !dialogVisible.value) return;
    resultVisible.value = true;
});

const importing = ref(false);

async function submit() {
    if (!selectedFile.value) {
        fileError.value = 'Choose an Excel file (.xlsx or .xls) to import.';
        return;
    }

    importing.value = true;
    resultVisible.value = false;

    router.post(route('farmer.import'), { file: selectedFile.value }, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            const imported = props.importResult?.imported ?? 0;
            const skipped = props.importResult?.errors?.length ?? 0;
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
            if (skipped === 0 && imported > 0) {
                dialogVisible.value = false;
                emit('saved');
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
        width="min(560px, calc(100vw - 2rem))"
        destroy-on-close
        align-center
        :close-on-click-modal="false"
        :show-close="false"
        class="fp-modal"
    >
        <template #header>
            <div class="fp-modal__head">
                <div class="fp-modal__head-icon">
                    <el-icon :size="18"><UploadFilled /></el-icon>
                </div>
                <div class="fp-modal__head-text">
                    <div class="fp-modal__eyebrow">Bulk Farmer Import</div>
                    <div class="fp-modal__title">Upload Farmers</div>
                </div>
                <button type="button" class="fp-modal__close" aria-label="Close" @click="closeDialog">
                    <el-icon :size="14"><Close /></el-icon>
                </button>
            </div>
        </template>

        <div class="fp-modal__body">
            <div v-if="!contentReady" class="ifd-loading">
                <div class="ifd-loading__spinner"></div>
                <span>Preparing import…</span>
            </div>

            <template v-else>
            <p class="ifd-intro">Upload an Excel (.xlsx / .xls) file with one farmer per row. The first row is treated as a header.</p>

            <div class="ifd-field">
                <label class="ifd-field__label">Excel file</label>
                <input ref="fileInput" type="file" accept=".xlsx,.xls" class="ifd-file-input" @change="handleFileChange">
                <button type="button" class="ifd-dropzone" :class="{ 'ifd-dropzone--error': fileError }" @click="fileInput?.click()">
                    <el-icon :size="16"><UploadFilled /></el-icon>
                    <span v-if="!selectedFile" class="ifd-dropzone__text">Click to choose a file</span>
                    <span v-else class="ifd-dropzone__file-info">
                      <span class="ifd-dropzone__file-name">{{ selectedFile.name }}</span>
                      <span v-if="selectedFile.size" class="ifd-dropzone__file-size">{{ formatFileSize(selectedFile.size) }}</span>
                    </span>
                </button>
                <span v-if="fileError" class="ifd-field__error">{{ fileError }}</span>
            </div>

            <div v-if="resultVisible && importResult" class="ifd-result" :class="{ 'ifd-result--warn': importResult.errors.length }">
                <div class="ifd-result__icon">
                    <el-icon :size="16"><WarningFilled v-if="importResult.errors.length" /><UploadFilled v-else /></el-icon>
                </div>
                <div class="ifd-result__body">
                    <div class="ifd-result__title">
                        {{ importResult.imported }} farmer{{ importResult.imported === 1 ? '' : 's' }} imported
                    </div>
                    <ul v-if="importResult.errors.length" class="ifd-result__list">
                        <li v-for="(err, i) in importResult.errors" :key="i">Row {{ err.row }}: {{ err.message }}</li>
                    </ul>
                    <p v-else class="ifd-result__list" style="margin:0;padding-left:0;">All rows imported successfully.</p>
                </div>
            </div>
            </template>
        </div>

        <template #footer>
            <div class="fp-modal__footer">
                <button type="button" class="fp-modal__btn fp-modal__btn-outline" @click="closeDialog">Cancel</button>
                <button type="button" class="fp-modal__btn fp-modal__btn-primary" :disabled="importing || !selectedFile" @click="submit">
                    {{ importing ? 'Importing…' : 'Import Farmers' }}
                </button>
            </div>
        </template>
    </el-dialog>

</template>

<style>
/* fp-modal specific styles - matching system modals */
.fp-modal__head {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 20px 24px;
  background: #fff;
  border-bottom: 1px solid #E5E7EB;
}

.fp-modal__head-icon {
  width: 36px;
  height: 36px;
  border-radius: 6px;
  background: #F1F2F3;
  color: #121516;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.fp-modal__eyebrow {
  font-size: 0.625rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: #6F7677;
  margin-bottom: 1px;
}

.fp-modal__title {
  font-size: 1.0625rem;
  font-weight: 700;
  color: #121516;
  letter-spacing: -0.01em;
}

.fp-modal__body {
  padding: 20px 24px;
  display: flex;
  flex-direction: column;
  gap: 14px;
  max-height: 65vh;
  overflow-y: auto;
}

.fp-modal__footer {
  display: flex;
  justify-content: flex-end;
  padding: 16px 24px;
  background: #F5F6F7;
  border-top: 1px solid #E5E7EB;
}

.fp-modal__btn {
  font-size: 0.8125rem;
  font-weight: 700;
  padding: 9px 18px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
  transition: opacity 0.15s ease;
}

.fp-modal__btn-outline {
  background: #fff;
  border: 1px solid #e5e7eb;
  color: #111827;
  border-radius: 8px;
}

.fp-modal__btn-outline:hover { background: #f8fafc; }

.fp-modal__btn-primary {
  background: linear-gradient(135deg, #271310, #3e2723);
  border: 1px solid transparent;
  color: #fff;
  border-radius: 8px;
}

.fp-modal__btn-primary:hover { opacity: 0.9; }
.fp-modal__btn-primary:disabled { opacity: 0.6; cursor: default; }

@media (max-width: 640px) {
  .fp-modal__body { padding: 16px; }
  .fp-modal__footer { padding: 12px; }
}

/* Dropzone file info styles */
.ifd-dropzone__text {
  font-size: 0.8125rem;
  color: #6b7280;
}

.ifd-dropzone__file-info {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-left: 4px;
  font-size: 0.75rem;
  color: #6f7677;
}

.ifd-dropzone__file-name {
  color: #111827;
  font-weight: 500;
}

.ifd-dropzone__file-size {
  color: #9ca3af;
}
</style>