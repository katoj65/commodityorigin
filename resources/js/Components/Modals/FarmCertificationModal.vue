<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { Close, Medal } from '@element-plus/icons-vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    farmId: { type: [Number, String], required: true },
    certificationOptions: { type: Array, default: () => [] },
    certification: { type: Object, default: null },
});
const emit = defineEmits(['update:modelValue']);
const visible = computed({ get: () => props.modelValue, set: (value) => emit('update:modelValue', value) });

function initialForm() {
    return {
        certification_name: props.certification?.certification_name ?? '',
        certification_type: props.certification?.certification_type ?? '',
        certificate_number: props.certification?.certificate_number ?? '',
        issuing_body: props.certification?.issuing_body ?? '',
        issue_date: props.certification?.issue_date ?? '',
        expiry_date: props.certification?.expiry_date ?? '',
        status: props.certification?.recorded_status ?? 'pending',
        scope: props.certification?.scope ?? '',
        notes: props.certification?.notes ?? '',
        document: null,
    };
}

const form = useForm(initialForm());
const isEditing = computed(() => Boolean(props.certification));

watch(() => [props.modelValue, props.certification], ([open]) => {
    if (!open) return;
    form.transform((data) => data);
    form.defaults(initialForm());
    form.reset();
    form.clearErrors();
});

function close() {
    visible.value = false;
}

function onFileChange(event) {
    form.document = event.target.files?.[0] ?? null;
}

function submit() {
    const options = {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            close();
            ElNotification({ title: isEditing.value ? 'Certification Updated' : 'Certification Added', message: 'Certification details were saved.', type: 'success', duration: 3200, offset: 84 });
        },
        onError: () => ElNotification({ title: 'Could Not Save Certification', message: 'Review the highlighted fields and try again.', type: 'error', duration: 4000, offset: 84 }),
    };

    if (isEditing.value) {
        form.transform((data) => ({ ...data, _method: 'patch' })).post(route('farm.certifications.update', [props.farmId, props.certification.id]), options);
    } else {
        form.post(route('farm.certifications.store', props.farmId), options);
    }
}
</script>

<template>
    <el-dialog v-model="visible" width="min(700px, calc(100vw - 2rem))" align-center destroy-on-close :close-on-click-modal="false" :show-close="false" class="fcm-modal">
        <template #header>
            <div class="fcm-head">
                <div class="fcm-head__icon"><el-icon><Medal /></el-icon></div>
                <div class="fcm-head__copy"><div class="fcm-eyebrow">Farm Profile</div><div class="fcm-title">{{ isEditing ? 'Edit Certification' : 'Add Certification' }}</div></div>
                <button type="button" class="fcm-close" aria-label="Close" @click="close"><el-icon><Close /></el-icon></button>
            </div>
        </template>
        <form id="farm-certification-form" class="fcm-body" @submit.prevent="submit">
            <section class="fcm-section">
                <h3>Certification Details</h3>
                <div class="fcm-grid">
                    <label class="fcm-field fcm-field--span"><span>Certification Name <b>*</b></span>
                        <el-select v-model="form.certification_name" filterable allow-create default-first-option class="w-100" placeholder="Select or enter a certification">
                            <el-option v-for="option in certificationOptions" :key="option.id" :label="option.name" :value="option.name" />
                        </el-select>
                        <small v-if="form.errors.certification_name">{{ form.errors.certification_name }}</small>
                    </label>
                    <label class="fcm-field"><span>Certification Type</span><el-input v-model="form.certification_type" maxlength="100" placeholder="e.g. Organic, sustainability" /><small v-if="form.errors.certification_type">{{ form.errors.certification_type }}</small></label>
                    <label class="fcm-field"><span>Certificate Number</span><el-input v-model="form.certificate_number" maxlength="120" placeholder="Enter certificate reference" /><small v-if="form.errors.certificate_number">{{ form.errors.certificate_number }}</small></label>
                    <label class="fcm-field fcm-field--span"><span>Issuing Body</span><el-input v-model="form.issuing_body" maxlength="255" placeholder="Certification authority or organisation" /><small v-if="form.errors.issuing_body">{{ form.errors.issuing_body }}</small></label>
                    <label class="fcm-field fcm-field--span"><span>Scope</span><el-input v-model="form.scope" type="textarea" :rows="2" maxlength="5000" placeholder="What farms, products, or activities does it cover?" /><small v-if="form.errors.scope">{{ form.errors.scope }}</small></label>
                </div>
            </section>
            <section class="fcm-section">
                <h3>Validity</h3>
                <div class="fcm-grid">
                    <label class="fcm-field"><span>Issue Date</span><el-date-picker v-model="form.issue_date" type="date" value-format="YYYY-MM-DD" class="w-100" placeholder="Select date" /><small v-if="form.errors.issue_date">{{ form.errors.issue_date }}</small></label>
                    <label class="fcm-field"><span>Expiry Date <i>(optional)</i></span><el-date-picker v-model="form.expiry_date" type="date" value-format="YYYY-MM-DD" class="w-100" placeholder="No expiry date" clearable /><small v-if="form.errors.expiry_date">{{ form.errors.expiry_date }}</small></label>
                    <label class="fcm-field fcm-field--span"><span>Status <b>*</b></span>
                        <el-select v-model="form.status" class="w-100" placeholder="Select status">
                            <el-option label="Active" value="active" /><el-option label="Pending" value="pending" />
                            <el-option label="Suspended" value="suspended" /><el-option label="Expired" value="expired" /><el-option label="Revoked" value="revoked" />
                        </el-select>
                        <small v-if="form.errors.status">{{ form.errors.status }}</small>
                    </label>
                </div>
            </section>
            <section class="fcm-section">
                <h3>Supporting Document</h3>
                <label class="fcm-file"><span>{{ certification?.has_document ? 'Replace certificate document (optional)' : 'Certificate document (optional)' }}</span>
                    <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" @change="onFileChange">
                    <small>PDF or image, maximum 10 MB. Stored privately.</small>
                    <small v-if="form.errors.document" class="fcm-error">{{ form.errors.document }}</small>
                </label>
            </section>
            <label class="fcm-field"><span>Notes</span><el-input v-model="form.notes" type="textarea" :rows="2" maxlength="5000" placeholder="Optional administrative notes" /><small v-if="form.errors.notes">{{ form.errors.notes }}</small></label>
        </form>
        <template #footer><div class="fcm-footer"><button type="submit" form="farm-certification-form" class="fcm-submit" :disabled="form.processing">{{ form.processing ? 'Saving…' : (isEditing ? 'Save Changes' : 'Add Certification') }}</button></div></template>
    </el-dialog>
</template>

<style>
.el-dialog.fcm-modal { --el-dialog-padding-primary:0; padding:0; border-radius:8px; overflow:hidden; font-family:Inter,system-ui,sans-serif; }
.el-dialog.fcm-modal .el-dialog__header,.el-dialog.fcm-modal .el-dialog__body,.el-dialog.fcm-modal .el-dialog__footer { padding:0; margin:0; }
</style>
<style scoped>
.fcm-head { display:flex; align-items:center; gap:12px; padding:18px 22px; border-bottom:1px solid #e5e7eb; }
.fcm-head__icon { width:36px; height:36px; display:grid; place-items:center; border-radius:7px; background:#f1f2f3; color:#121516; }
.fcm-head__copy { flex:1; min-width:0; }
.fcm-eyebrow { color:#6f7677; font-size:10px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
.fcm-title { margin-top:2px; color:#121516; font-size:17px; font-weight:700; }
.fcm-close { width:30px; height:30px; border:0; border-radius:6px; background:#f1f2f3; color:#4b5457; cursor:pointer; }
.fcm-body { display:grid; gap:18px; max-height:70vh; overflow:auto; padding:20px 22px; }
.fcm-section { display:grid; gap:12px; }
.fcm-section h3 { margin:0; color:#30383a; font-size:12px; font-weight:750; text-transform:uppercase; letter-spacing:.04em; }
.fcm-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:13px; }
.fcm-field { display:flex; flex-direction:column; gap:6px; min-width:0; color:#30383a; font-size:12px; font-weight:600; }
.fcm-field--span { grid-column:1/-1; }
.fcm-field b,.fcm-error { color:#b42318; }
.fcm-field i { color:#747c7f; font-style:normal; font-weight:400; }
.fcm-field small,.fcm-file small { color:#b42318; font-size:11px; font-weight:500; }
.fcm-file { display:grid; gap:6px; padding:14px; border:1px dashed #c8cdcf; border-radius:7px; color:#30383a; font-size:12px; font-weight:600; }
.fcm-file input { max-width:100%; font:inherit; }
.fcm-file small { color:#747c7f; font-weight:400; }
.fcm-footer { display:flex; justify-content:flex-end; padding:14px 22px; border-top:1px solid #e5e7eb; background:#f8f9fa; }
.fcm-submit { min-height:36px; padding:0 16px; border:0; border-radius:6px; background:#111; color:#fff; font-size:12px; font-weight:700; cursor:pointer; }
.fcm-submit:disabled { opacity:.6; cursor:wait; }
@media(max-width:560px) { .fcm-grid { grid-template-columns:1fr; } .fcm-field--span { grid-column:auto; } .fcm-body { padding:16px; } }
</style>
