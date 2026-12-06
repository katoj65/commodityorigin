<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import { Close, Loading, User } from '@element-plus/icons-vue';
import { useFarmerDuplicateCheck } from '@/Composables/useFarmerDuplicateCheck';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    cooperatives: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue', 'saved']);

const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

/* ── Form — matches the farmers table exactly (farmer_number is
   generated server-side by FarmerService, so it isn't collected here). */
const form = useForm({
    first_name: '',
    middle_name: '',
    last_name: '',
    gender: '',
    date_of_birth: '',
    national_id: '',
    tel: '',
    email: '',
    country: 'Uganda',
    region: '',
    district: '',
    county: '',
    subcounty: '',
    parish: '',
    village: '',
    cooperative_id: '',
});

const {
    duplicateCandidates,
    duplicateCheckError,
    checkingDuplicates,
    confirmRegistration,
} = useFarmerDuplicateCheck(form);

const contentReady = ref(false);

function onDialogOpened() {
    form.reset();
    form.clearErrors();
    contentReady.value = true;
}

function closeDialog() {
    dialogVisible.value = false;
}

async function submit() {
    if (!(await confirmRegistration())) return;

    form.post(route('farmer.store'), {
        preserveScroll: true,
        onSuccess: () => {
            closeDialog();
            emit('saved');
            ElNotification({
                title: 'Farmer Registered',
                message: 'New farmer profile created successfully.',
                type: 'success',
                duration: 3200,
                offset: 84,
            });
        },
        onError: () => {
            ElNotification({
                title: 'Registration Failed',
                message: 'Please correct the highlighted fields and try again.',
                type: 'error',
                duration: 3200,
                offset: 84,
            });
        },
    });
}
</script>

<template>
    <el-dialog
        v-model="dialogVisible"
        width="min(720px, calc(100vw - 2rem))"
        align-center
        :close-on-click-modal="false"
        :show-close="false"
        transition="dialog-fade-fast"
        class="rfd-modal"
        @opened="onDialogOpened"
    >
        <template #header>
            <div class="rfd-modal__head">
                <div class="rfd-modal__head-icon">
                    <el-icon :size="18"><User /></el-icon>
                </div>
                <div class="rfd-modal__head-text">
                    <div class="rfd-modal__eyebrow">Farmer Registration</div>
                    <div class="rfd-modal__title">Register New Farmer</div>
                </div>
                <button type="button" class="rfd-modal__close" aria-label="Close" @click="closeDialog">
                    <el-icon :size="14"><Close /></el-icon>
                </button>
            </div>
        </template>

        <div class="rfd-modal__body">
            <div v-if="!contentReady" class="rfd-modal__loading">
                <el-icon class="is-loading" :size="22"><Loading /></el-icon>
                <span>Preparing form…</span>
            </div>
            <template v-else>
            <div v-if="duplicateCandidates.length" class="rfd-duplicate-warning" role="alert">
                <strong>Possible existing farmer records</strong>
                <p>Review these matches before registering another record:</p>
                <ul>
                    <li v-for="candidate in duplicateCandidates" :key="candidate.id">
                        {{ candidate.full_name }} · {{ candidate.farmer_number }} · {{ candidate.district }}
                        <span>Matched by {{ candidate.match_reasons.join(', ') }}</span>
                        <a :href="route('farmer.show', candidate.id)">Open profile</a>
                    </li>
                </ul>
            </div>
            <p v-else-if="duplicateCheckError" class="rfd-duplicate-error" role="status">{{ duplicateCheckError }}</p>
            <p v-else-if="checkingDuplicates" class="rfd-duplicate-checking" role="status">Checking for possible matches…</p>

            <div class="rfd-grid">
                <div class="rfd-field">
                    <label class="rfd-field__label">First Name <span class="rfd-req">*</span></label>
                    <el-input v-model="form.first_name" placeholder="e.g. Joshua" class="rfd-input" :class="{ 'rfd-input--error': form.errors.first_name }" />
                    <span v-if="form.errors.first_name" class="rfd-field__error">{{ form.errors.first_name }}</span>
                </div>
                <div class="rfd-field">
                    <label class="rfd-field__label">Last Name <span class="rfd-req">*</span></label>
                    <el-input v-model="form.last_name" placeholder="e.g. Kato" class="rfd-input" :class="{ 'rfd-input--error': form.errors.last_name }" />
                    <span v-if="form.errors.last_name" class="rfd-field__error">{{ form.errors.last_name }}</span>
                </div>
                <div class="rfd-field">
                    <label class="rfd-field__label">Middle Name</label>
                    <el-input v-model="form.middle_name" placeholder="e.g. Wasswa" class="rfd-input" :class="{ 'rfd-input--error': form.errors.middle_name }" />
                    <span v-if="form.errors.middle_name" class="rfd-field__error">{{ form.errors.middle_name }}</span>
                </div>
                <div class="rfd-field">
                    <label class="rfd-field__label">Gender</label>
                    <el-select v-model="form.gender" clearable placeholder="Select gender" class="rfd-input" :class="{ 'rfd-input--error': form.errors.gender }">
                        <el-option label="Male" value="male" />
                        <el-option label="Female" value="female" />
                        <el-option label="Other" value="other" />
                    </el-select>
                    <span v-if="form.errors.gender" class="rfd-field__error">{{ form.errors.gender }}</span>
                </div>
                <div class="rfd-field">
                    <label class="rfd-field__label">Date of Birth</label>
                    <el-date-picker v-model="form.date_of_birth" type="date" value-format="YYYY-MM-DD" placeholder="Select date" class="rfd-input" :class="{ 'rfd-input--error': form.errors.date_of_birth }" style="width: 100%" />
                    <span v-if="form.errors.date_of_birth" class="rfd-field__error">{{ form.errors.date_of_birth }}</span>
                </div>
                <div class="rfd-field">
                    <label class="rfd-field__label">National ID</label>
                    <el-input v-model="form.national_id" placeholder="e.g. CM12345678AB9C" class="rfd-input" :class="{ 'rfd-input--error': form.errors.national_id }" />
                    <span v-if="form.errors.national_id" class="rfd-field__error">{{ form.errors.national_id }}</span>
                </div>
                <div class="rfd-field">
                    <label class="rfd-field__label">Telephone <span class="rfd-req">*</span></label>
                    <el-input v-model="form.tel" type="tel" placeholder="+256 752 567 534" class="rfd-input" :class="{ 'rfd-input--error': form.errors.tel }" />
                    <span v-if="form.errors.tel" class="rfd-field__error">{{ form.errors.tel }}</span>
                </div>
                <div class="rfd-field">
                    <label class="rfd-field__label">Email Address</label>
                    <el-input v-model="form.email" type="email" placeholder="farmer@example.com" class="rfd-input" :class="{ 'rfd-input--error': form.errors.email }" />
                    <span v-if="form.errors.email" class="rfd-field__error">{{ form.errors.email }}</span>
                </div>
            </div>

            <div class="rfd-section">
                <div class="rfd-section__title">Location</div>
                <div class="rfd-grid">
                    <div class="rfd-field">
                        <label class="rfd-field__label">Country</label>
                        <el-input v-model="form.country" placeholder="e.g. Uganda" class="rfd-input" :class="{ 'rfd-input--error': form.errors.country }" />
                        <span v-if="form.errors.country" class="rfd-field__error">{{ form.errors.country }}</span>
                    </div>
                    <div class="rfd-field">
                        <label class="rfd-field__label">Region</label>
                        <el-input v-model="form.region" placeholder="e.g. Eastern" class="rfd-input" :class="{ 'rfd-input--error': form.errors.region }" />
                        <span v-if="form.errors.region" class="rfd-field__error">{{ form.errors.region }}</span>
                    </div>
                    <div class="rfd-field">
                        <label class="rfd-field__label">District <span class="rfd-req">*</span></label>
                        <el-input v-model="form.district" placeholder="e.g. Mbale" class="rfd-input" :class="{ 'rfd-input--error': form.errors.district }" />
                        <span v-if="form.errors.district" class="rfd-field__error">{{ form.errors.district }}</span>
                    </div>
                    <div class="rfd-field">
                        <label class="rfd-field__label">County</label>
                        <el-input v-model="form.county" placeholder="e.g. Bungokho" class="rfd-input" :class="{ 'rfd-input--error': form.errors.county }" />
                        <span v-if="form.errors.county" class="rfd-field__error">{{ form.errors.county }}</span>
                    </div>
                    <div class="rfd-field">
                        <label class="rfd-field__label">Sub-county</label>
                        <el-input v-model="form.subcounty" placeholder="e.g. Bungokho" class="rfd-input" :class="{ 'rfd-input--error': form.errors.subcounty }" />
                        <span v-if="form.errors.subcounty" class="rfd-field__error">{{ form.errors.subcounty }}</span>
                    </div>
                    <div class="rfd-field">
                        <label class="rfd-field__label">Parish</label>
                        <el-input v-model="form.parish" placeholder="e.g. Bumwoni" class="rfd-input" :class="{ 'rfd-input--error': form.errors.parish }" />
                        <span v-if="form.errors.parish" class="rfd-field__error">{{ form.errors.parish }}</span>
                    </div>
                    <div class="rfd-field rfd-field--span2">
                        <label class="rfd-field__label">Village</label>
                        <el-input v-model="form.village" placeholder="e.g. Busamaga" class="rfd-input" :class="{ 'rfd-input--error': form.errors.village }" />
                        <span v-if="form.errors.village" class="rfd-field__error">{{ form.errors.village }}</span>
                    </div>
                </div>
            </div>

            <div class="rfd-section">
                <div class="rfd-section__title">Cooperative</div>
                <div class="rfd-field">
                    <el-select v-model="form.cooperative_id" clearable filterable placeholder="Assign cooperative (optional)" class="rfd-input" :class="{ 'rfd-input--error': form.errors.cooperative_id }">
                        <el-option v-for="c in cooperatives" :key="c.id" :label="c.name" :value="c.id" />
                    </el-select>
                    <span v-if="form.errors.cooperative_id" class="rfd-field__error">{{ form.errors.cooperative_id }}</span>
                </div>
            </div>
            </template>
        </div>

        <template #footer>
            <div class="rfd-modal__footer">
                <button type="button" class="rfd-btn-outline" @click="closeDialog">Cancel</button>
                <button type="button" class="rfd-btn-primary" :disabled="form.processing || !contentReady" @click="submit">
                    {{ form.processing ? 'Registering…' : 'Register Farmer' }}
                </button>
            </div>
        </template>
    </el-dialog>
</template>

<style>
/* Unscoped on purpose: <el-dialog> teleports its root to <body>, outside
   this component's own template output, so it never carries this SFC's
   scope attribute — a scoped (or :deep()) selector can never reach it.
   Class names are specific enough to avoid collisions. */
.el-dialog.rfd-modal {
    --el-dialog-padding-primary: 0;
    border-radius: 18px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0, 20, 15, 0.22);
    font-family: 'Manrope', system-ui, sans-serif;
}

.el-dialog.rfd-modal .el-dialog__header {
    padding: 0;
    margin: 0;
}

.el-dialog.rfd-modal .el-dialog__body {
    padding: 0;
}

.el-dialog.rfd-modal .el-dialog__footer {
    padding: 0;
}

.dialog-fade-fast-enter-active { animation: rfd-modal-fade-in .12s; }
.dialog-fade-fast-enter-active .el-overlay-dialog { animation: rfd-dialog-fade-in .12s; }
.dialog-fade-fast-leave-active { animation: rfd-modal-fade-out .12s; }
.dialog-fade-fast-leave-active .el-overlay-dialog { animation: rfd-dialog-fade-out .12s; }

@keyframes rfd-modal-fade-in { from { opacity: 0; } to { opacity: 1; } }
@keyframes rfd-modal-fade-out { from { opacity: 1; } to { opacity: 0; } }
@keyframes rfd-dialog-fade-in { from { transform: translateY(-8px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
@keyframes rfd-dialog-fade-out { from { transform: translateY(0); opacity: 1; } to { transform: translateY(-8px); opacity: 0; } }

.rfd-modal__head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 24px;
    background: #fff;
    border-bottom: 1px solid #f3f4f6;
}

.rfd-modal__head-icon {
    width: 38px;
    height: 38px;
    border-radius: 11px;
    background: rgba(39, 19, 16, 0.08);
    color: #271310;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.rfd-modal__head-text {
    flex: 1;
}

.rfd-modal__eyebrow {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #6b7280;
    margin: 0 0 2px;
}

.rfd-modal__title {
    font-size: 1.0625rem;
    font-weight: 800;
    color: #111827;
    letter-spacing: -0.01em;
    margin: 0;
}

.rfd-modal__close {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    border: none;
    background: #f3f4f6;
    color: #6b7280;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.12s;
}

.rfd-modal__close:hover { background: #e5e7eb; color: #111827; }

.rfd-modal__body {
    padding: 22px 24px 6px;
    max-height: 70vh;
    overflow-y: auto;
}

.rfd-modal__loading {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 48px 0;
    color: #6b7280;
    font-size: .8125rem;
    font-weight: 600;
}

.rfd-modal__loading .is-loading { animation: rfd-spin 1s linear infinite; color: #271310; }
@keyframes rfd-spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }

.rfd-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.rfd-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
}

.rfd-field--span2 { grid-column: span 2; }

.rfd-field__label {
    font-size: 0.875rem;
    font-weight: 700;
    color: #111827;
}

.rfd-req { color: #dc2626; }

.rfd-field__error {
    font-size: 0.75rem;
    font-weight: 600;
    color: #dc2626;
    line-height: 1.4;
}

.rfd-input { width: 100%; }

.rfd-input--error :deep(.el-input__wrapper),
.rfd-input--error :deep(.el-select__wrapper) {
    box-shadow: 0 0 0 1.5px #dc2626 inset !important;
}

.rfd-section {
    margin-top: 20px;
    padding-top: 18px;
    border-top: 1px solid #f3f4f6;
}

.rfd-section__title {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #6b7280;
    margin-bottom: 12px;
}

.rfd-modal__footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 16px 24px;
    background: #f9fafb;
    border-top: 1px solid #f3f4f6;
}

.rfd-duplicate-warning {
    margin-bottom: 16px;
    padding: 12px 14px;
    border: 1px solid #f2cc7d;
    border-radius: 8px;
    background: #fff8e8;
    color: #713f12;
    font-size: 0.8125rem;
}
.rfd-duplicate-warning p { margin: 4px 0 6px; }
.rfd-duplicate-warning ul { margin: 0; padding-left: 18px; }
.rfd-duplicate-warning li + li { margin-top: 5px; }
.rfd-duplicate-warning li span { display: block; color: #8a5a15; font-size: 0.75rem; }
.rfd-duplicate-error,
.rfd-duplicate-checking { margin: 0 0 12px; color: #6b7280; font-size: 0.75rem; }

.rfd-btn-primary {
    background: linear-gradient(135deg, #271310, #3e2723);
    border: 1px solid transparent;
    color: #fff;
    border-radius: 8px;
    font-size: 0.8125rem;
    font-weight: 700;
    padding: 9px 18px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: opacity 0.15s ease;
}

.rfd-btn-primary:hover { opacity: 0.9; }
.rfd-btn-primary:disabled { opacity: 0.6; cursor: default; }

.rfd-btn-outline {
    background: #fff;
    border: 1px solid #e5e7eb;
    color: #111827;
    border-radius: 8px;
    font-size: 0.8125rem;
    font-weight: 700;
    padding: 9px 18px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    cursor: pointer;
    transition: background 0.15s ease;
}

.rfd-btn-outline:hover { background: #f8fafc; }

@media (max-width: 640px) {
    .rfd-grid { grid-template-columns: 1fr; }
    .rfd-field--span2 { grid-column: span 1; }
}
</style>
