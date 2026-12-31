<script setup>
import { computed, ref, onBeforeUnmount } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { ElNotification } from '@/utils/notification';
import { User, OfficeBuilding, Check, Loading, Picture, ShoppingCart, Shop } from '@element-plus/icons-vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    hasProfile: { type: Boolean, default: false },
    needsTradingRole: { type: Boolean, default: false },
    tradingRole: { type: String, default: null },
    tradingRoles: { type: Array, default: () => [] },
    businessTypeOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue', 'success']);

const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);
const roleSaved = ref(false);
const roleForm = useForm({ role: '' });
const selectedRoleName = computed(() => {
    const role = props.tradingRoles.find((item) => item.slug === (props.tradingRole || roleForm.role));
    return role?.name || 'your selected trading activity';
});
const showTradingSelection = computed(() => props.needsTradingRole && !roleSaved.value);

function chooseTradingRole(role) {
    roleForm.role = role;
    roleForm.clearErrors();
}

function continueToProfile() {
    roleForm.post(route('profile.role'), {
        preserveScroll: true,
        onSuccess: () => {
            roleSaved.value = true;
            if (props.hasProfile) closeDialog();
        },
    });
}

const initials = computed(() => {
    const name = authUser.value?.name ?? '';
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('') || '—';
});
const form = useForm({
    profile_type: 'personal',
    business_profile: {
        business_name: '',
        business_type: '',
        contact_email: authUser.value?.email ?? '',
        contact_phone: authUser.value?.telephone ?? '',
        address_line_1: '',
        address_line_2: '',
        city: '',
        state: '',
        country: 'Uganda',
        postal_code: '',
    },
    photo: null,
    date_of_birth: '',
    gender: '',
    bio: '',
    address_line_1: '',
    address_line_2: '',
    city: '',
    state: '',
    country: 'Uganda',
    postal_code: '',
});

// ── Photo upload ─────────────────────────────────────────────────────────
const fileInput = ref(null);
const photoPreview = ref(null);

function pickPhoto() {
    fileInput.value?.click();
}

function onPhotoSelected(event) {
    const file = event.target.files?.[0];
    if (!file) return;

    if (photoPreview.value) URL.revokeObjectURL(photoPreview.value);
    form.photo = file;
    photoPreview.value = URL.createObjectURL(file);
}

onBeforeUnmount(() => {
    if (photoPreview.value) URL.revokeObjectURL(photoPreview.value);
});

function closeDialog() {
    emit('update:modelValue', false);
}

function submit() {
    form.post(route('profile.store'), {
        preserveScroll: true,
        onSuccess: () => {
            ElNotification({
                title: 'Profile Created',
                message: 'Your profile has been saved successfully.',
                type: 'success',
                duration: 3200,
                offset: 84,
            });
            emit('success');
            closeDialog();
        },
    });
}

</script>

<template>
    <el-dialog
        :model-value="modelValue"
        :width="showTradingSelection ? 'min(578px, calc(100vw - 2rem))' : 'min(646px, calc(100vw - 2rem))'"
        align-center
        :close-on-click-modal="false"
        :close-on-press-escape="false"
        :show-close="false"
        class="pt-modal"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <template #header>
            <div class="pt-head">
                <template v-if="showTradingSelection">
                    <h1 class="pt-head__title">How would you like to use Bean Origin?</h1>
                    <p class="pt-head__subtitle">Choose how you intend to participate in coffee trading. You can update your selection later.</p>
                </template>
                <template v-else>
                    <h1 class="pt-head__title">Create your profile</h1>
                    <p class="pt-head__subtitle">You selected {{ selectedRoleName }}. Add your details to continue.</p>
                    <el-tabs v-model="form.profile_type" class="pt-profile-tabs pt-profile-tabs--header" stretch>
                        <el-tab-pane name="personal"><template #label><span class="pt-tab-label"><el-icon><User /></el-icon>Personal</span></template></el-tab-pane>
                        <el-tab-pane name="business"><template #label><span class="pt-tab-label"><el-icon><OfficeBuilding /></el-icon>Business</span></template></el-tab-pane>
                    </el-tabs>
                </template>
            </div>
        </template>

        <div v-if="showTradingSelection" class="pt-role-step">
            <p class="pt-role-step__intro">Select one option to set up your Bean Origin workspace.</p>
            <div class="pt-role-grid">
                <button
                    v-for="role in tradingRoles"
                    :key="role.slug"
                    type="button"
                    class="pt-role-card"
                    :class="{ 'pt-role-card--selected': roleForm.role === role.slug }"
                    :aria-pressed="roleForm.role === role.slug"
                    @click="chooseTradingRole(role.slug)"
                >
                    <span class="pt-role-card__icon">
                        <el-icon :size="21"><component :is="role.slug === 'seller' ? Shop : (role.slug === 'buyer' ? ShoppingCart : OfficeBuilding)" /></el-icon>
                    </span>
                    <span class="pt-role-card__content">
                        <strong>{{ role.name }}</strong>
                        <span>{{ role.description }}</span>
                    </span>
                    <span class="pt-role-card__check"><el-icon v-if="roleForm.role === role.slug"><Check /></el-icon></span>
                </button>
            </div>
            <div v-if="roleForm.errors.role" class="pt-role-error">{{ roleForm.errors.role }}</div>
        </div>

        <template v-else>
            <div class="pt-profile-stage">
                <section class="pt-form-card">
                    <div class="pt-form-card__identity">
                        <div class="pt-avatar pt-form-card__avatar">
                            <img v-if="photoPreview" :src="photoPreview" alt="" class="pt-avatar__img" />
                            <span v-else>{{ initials }}</span>
                        </div>
                        <div class="pt-form-card__account-details">
                            <strong>{{ authUser?.name ?? 'Your profile' }}</strong>
                            <span>{{ authUser?.email ?? '' }}</span>
                        </div>
                        <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" hidden @change="onPhotoSelected" />
                        <button type="button" class="pt-btn-outline pt-photo-button" title="Upload a profile photo" @click="pickPhoto">
                            <el-icon :size="14"><Picture /></el-icon><span>{{ photoPreview ? 'Change photo' : 'Upload photo' }}</span>
                        </button>
                    </div>
                    <div class="pt-fields-content">
                        <div v-if="form.profile_type === 'personal'">
                            <div class="pt-pane-heading">
                                <div><h3>Personal details</h3><p>Details for your individual trading profile.</p></div>
                            </div>
                            <div class="pt-grid">
                                <div class="pt-field">
                                    <label class="pt-field__label">Date of birth</label>
                                    <el-date-picker v-model="form.date_of_birth" type="date" placeholder="Select date" value-format="YYYY-MM-DD" style="width: 100%" class="pt-input pt-date-picker" :class="{ 'pt-input--error': form.errors.date_of_birth }" />
                                    <span v-if="form.errors.date_of_birth" class="pt-field__error">{{ form.errors.date_of_birth }}</span>
                                </div>
                                <div class="pt-field">
                                    <label class="pt-field__label">Gender</label>
                                    <el-select v-model="form.gender" placeholder="Select gender" class="pt-input" :class="{ 'pt-input--error': form.errors.gender }">
                                        <el-option label="Male" value="male" /><el-option label="Female" value="female" /><el-option label="Prefer not to say" value="prefer_not_to_say" />
                                    </el-select>
                                    <span v-if="form.errors.gender" class="pt-field__error">{{ form.errors.gender }}</span>
                                </div>
                                <div class="pt-field pt-field--span2"><label class="pt-field__label">Address</label><el-input v-model="form.address_line_1" placeholder="Street, village, or plot" class="pt-input" :class="{ 'pt-input--error': form.errors.address_line_1 }" /><span v-if="form.errors.address_line_1" class="pt-field__error">{{ form.errors.address_line_1 }}</span></div>
                                <div class="pt-field"><label class="pt-field__label">City</label><el-input v-model="form.city" placeholder="Enter your city" class="pt-input" :class="{ 'pt-input--error': form.errors.city }" /><span v-if="form.errors.city" class="pt-field__error">{{ form.errors.city }}</span></div>
                                <div class="pt-field"><label class="pt-field__label">District / State</label><el-input v-model="form.state" placeholder="Enter your district or state" class="pt-input" :class="{ 'pt-input--error': form.errors.state }" /><span v-if="form.errors.state" class="pt-field__error">{{ form.errors.state }}</span></div>
                                <div class="pt-field"><label class="pt-field__label">Country</label><el-input v-model="form.country" placeholder="Enter your country" class="pt-input" :class="{ 'pt-input--error': form.errors.country }" /><span v-if="form.errors.country" class="pt-field__error">{{ form.errors.country }}</span></div>
                                <div class="pt-field"><label class="pt-field__label">Postal code <small>(optional)</small></label><el-input v-model="form.postal_code" placeholder="Enter postal code" class="pt-input" /></div>
                                <div class="pt-field pt-field--span2"><label class="pt-field__label">About you <small>(optional)</small></label><el-input v-model="form.bio" type="textarea" :rows="2" placeholder="A short introduction" class="pt-input" /></div>
                            </div>
                        </div>

                        <div v-else>
                            <div class="pt-pane-heading">
                                <div><h3>Business details</h3><p>Use the organisation's trading and contact information.</p></div>
                            </div>
                            <div class="pt-grid">
                                <div class="pt-field"><label class="pt-field__label">Business name</label><el-input v-model="form.business_profile.business_name" placeholder="Registered business or organisation" class="pt-input" :class="{ 'pt-input--error': form.errors['business_profile.business_name'] }" /><span v-if="form.errors['business_profile.business_name']" class="pt-field__error">{{ form.errors['business_profile.business_name'] }}</span></div>
                                <div class="pt-field"><label class="pt-field__label">Organisation type</label><el-select v-model="form.business_profile.business_type" placeholder="Select type" class="pt-input" :class="{ 'pt-input--error': form.errors['business_profile.business_type'] }"><el-option v-for="type in businessTypeOptions" :key="type" :label="type" :value="type" /></el-select><span v-if="form.errors['business_profile.business_type']" class="pt-field__error">{{ form.errors['business_profile.business_type'] }}</span></div>
                                <div class="pt-field"><label class="pt-field__label">Business email <small>(optional)</small></label><el-input v-model="form.business_profile.contact_email" type="email" placeholder="name@company.com" class="pt-input" :class="{ 'pt-input--error': form.errors['business_profile.contact_email'] }" /><span v-if="form.errors['business_profile.contact_email']" class="pt-field__error">{{ form.errors['business_profile.contact_email'] }}</span></div>
                                <div class="pt-field"><label class="pt-field__label">Business phone <small>(optional)</small></label><el-input v-model="form.business_profile.contact_phone" placeholder="Business phone number" class="pt-input" :class="{ 'pt-input--error': form.errors['business_profile.contact_phone'] }" /><span v-if="form.errors['business_profile.contact_phone']" class="pt-field__error">{{ form.errors['business_profile.contact_phone'] }}</span></div>
                                <div class="pt-field pt-field--span2"><label class="pt-field__label">Business address</label><el-input v-model="form.business_profile.address_line_1" placeholder="Street, village, or plot" class="pt-input" :class="{ 'pt-input--error': form.errors['business_profile.address_line_1'] }" /><span v-if="form.errors['business_profile.address_line_1']" class="pt-field__error">{{ form.errors['business_profile.address_line_1'] }}</span></div>
                                <div class="pt-field"><label class="pt-field__label">City</label><el-input v-model="form.business_profile.city" placeholder="Enter business city" class="pt-input" :class="{ 'pt-input--error': form.errors['business_profile.city'] }" /><span v-if="form.errors['business_profile.city']" class="pt-field__error">{{ form.errors['business_profile.city'] }}</span></div>
                                <div class="pt-field"><label class="pt-field__label">District / State</label><el-input v-model="form.business_profile.state" placeholder="Enter district or state" class="pt-input" :class="{ 'pt-input--error': form.errors['business_profile.state'] }" /><span v-if="form.errors['business_profile.state']" class="pt-field__error">{{ form.errors['business_profile.state'] }}</span></div>
                                <div class="pt-field"><label class="pt-field__label">Country</label><el-input v-model="form.business_profile.country" placeholder="Enter business country" class="pt-input" :class="{ 'pt-input--error': form.errors['business_profile.country'] }" /><span v-if="form.errors['business_profile.country']" class="pt-field__error">{{ form.errors['business_profile.country'] }}</span></div>
                                <div class="pt-field"><label class="pt-field__label">Postal code <small>(optional)</small></label><el-input v-model="form.business_profile.postal_code" placeholder="Enter postal code" class="pt-input" /></div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </template>

        <template #footer>
            <div v-if="showTradingSelection" class="pt-footer pt-footer--selection">
                <span class="pt-footer__selection-hint">Choose one trading activity to continue.</span>
                <button type="button" class="pt-btn-primary" :disabled="roleForm.processing || !roleForm.role" @click="continueToProfile">
                    <el-icon v-if="roleForm.processing" class="is-loading" :size="14"><Loading /></el-icon>
                    <span>{{ roleForm.processing ? 'Saving…' : (hasProfile ? 'Save selection' : 'Continue') }}</span>
                </button>
            </div>
            <div v-else class="pt-footer">
                <div class="pt-footer__status">
                    <template v-if="form.isDirty">
                        <span class="pt-footer__dot"></span>
                        <span>Unsaved changes</span>
                    </template>
                </div>
                <button type="button" class="pt-btn-primary" :disabled="form.processing" @click="submit">
                    <el-icon v-if="form.processing" class="is-loading" :size="14"><Loading /></el-icon>
                    <el-icon v-else :size="14"><Check /></el-icon>
                    <span>{{ form.processing ? 'Saving…' : 'Create Profile' }}</span>
                </button>
            </div>
        </template>
    </el-dialog>
</template>

<style>
/* Unscoped on purpose — see EditMarketListingDialog.vue / OfferModal.vue for
   why the dialog shell rules live outside <style scoped>. */
.el-dialog.pt-modal {
    --el-dialog-padding-primary: 0;
    background: #fff;
    border-radius: var(--dp-card-radius, 18px);
    padding: 0;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(18, 21, 22, 0.18);
}
.el-dialog.pt-modal .el-dialog__header { padding: 0; margin: 0; }
.el-dialog.pt-modal .el-dialog__body { padding: 0; }
.el-dialog.pt-modal .el-dialog__footer { padding: 0; }
</style>

<style scoped>
.pt-head { padding: 20px 28px; background: #fff; border-bottom: 1px solid var(--dp-outline-variant); }
.pt-head__title { margin: 0; font-size: 1.25rem; font-weight: 800; color: var(--dp-on-surface); letter-spacing: -0.01em; }
.pt-head__subtitle { margin: 2px 0 0; font-size: 0.75rem; color: var(--dp-on-surface-variant); }

.pt-role-step { padding: 20px 22px 22px; background: #fff; }
.pt-role-step__intro { margin: 0 0 12px; color: var(--dp-on-surface-variant); font-size: .8125rem; }
.pt-role-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
.pt-role-card { min-height: 132px; padding: 13px 12px; display: grid; grid-template-columns: 34px minmax(0, 1fr) 18px; align-items: start; gap: 9px; border: 1px solid var(--dp-outline-variant); border-radius: 10px; background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); text-align: left; cursor: pointer; transition: border-color .15s ease, background .15s ease, box-shadow .15s ease, color .15s ease; }
.pt-role-card:hover { border-color: var(--dp-outline); background: var(--dp-surface-container-high); }
.pt-role-card--selected,
.pt-role-card--selected:hover { border-color: #111; box-shadow: 0 0 0 1px #111 inset; background: #111; color: #fff; }
.pt-role-card__icon { width: 34px; height: 34px; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; color: var(--dp-primary); background: var(--dp-surface-container-high); flex-shrink: 0; }
.pt-role-card__content { min-width: 0; display: flex; flex-direction: column; gap: 6px; }
.pt-role-card__content strong { font-size: .875rem; line-height: 1.3; color: var(--dp-on-surface); }
.pt-role-card__content span { color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.45; }
.pt-role-card__check { width: 18px; height: 18px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--dp-outline); border-radius: 50%; color: var(--dp-on-primary); }
.pt-role-card--selected .pt-role-card__icon { color: #fff; background: #2d2d2d; }
.pt-role-card--selected .pt-role-card__content strong,
.pt-role-card--selected .pt-role-card__content span,
.pt-role-card--selected .pt-role-card__check { color: #fff; }
.pt-role-card--selected .pt-role-card__check { border-color: rgba(255, 255, 255, .8); background: transparent; }
.pt-role-error { margin-top: 10px; color: var(--dp-error); font-size: .8rem; font-weight: 600; }
.pt-optional { margin-left: 6px; color: var(--dp-on-surface-variant); font-size: .7rem; font-weight: 600; }

.pt-profile-stage { max-height: min(590px, 66vh); overflow-y: auto; padding: 18px 24px 22px; background: #fff; }
.pt-form-card { padding: 18px 20px 20px; background: #fff; }
.pt-form-card__identity { display: flex; align-items: center; gap: 12px; min-height: 50px; margin-bottom: 18px; padding-bottom: 14px; }
.pt-form-card__avatar { width: 42px; height: 42px; font-size: .9375rem; }
.pt-form-card__account-details { display: flex; flex: 1; min-width: 0; flex-direction: column; gap: 3px; }
.pt-form-card__account-details strong, .pt-form-card__account-details span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pt-form-card__account-details strong { color: var(--dp-on-surface); font-size: .8125rem; }
.pt-form-card__account-details span { color: var(--dp-on-surface-variant); font-size: .75rem; }
.pt-profile-tabs { --el-color-primary: var(--dp-primary); }
.pt-profile-tabs :deep(.el-tabs__header) { margin: 0 0 21px; padding: 4px; border: 0; border-radius: 11px; background: #f1f3f0; }
.pt-profile-tabs :deep(.el-tabs__nav-wrap) { overflow: visible; }
.pt-profile-tabs :deep(.el-tabs__nav-wrap::after),
.pt-profile-tabs :deep(.el-tabs__active-bar) { display: none; }
.pt-profile-tabs :deep(.el-tabs__nav) { width: 100%; border: 0 !important; }
.pt-profile-tabs :deep(.el-tabs__item) { height: 43px; border: 0 !important; border-radius: 8px; color: var(--dp-on-surface-variant); font-family: var(--dp-font-sans); font-size: .875rem; font-weight: 700; transition: background .15s ease, color .15s ease, box-shadow .15s ease; }
.pt-profile-tabs :deep(.el-tabs__item:hover) { color: var(--dp-on-surface); }
.pt-profile-tabs :deep(.el-tabs__item.is-active) { background: #fff; color: var(--dp-on-surface); box-shadow: 0 1px 3px rgba(20, 24, 22, .12); }
.pt-profile-tabs--header { margin-top: 14px; }
.pt-profile-tabs--header :deep(.el-tabs__header) { margin: 0; }
.pt-profile-tabs--header :deep(.el-tabs__content) { display: none; }
.pt-tab-label { display: inline-flex; align-items: center; gap: 7px; }
.pt-fields-content { min-height: 240px; }
.pt-pane-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 0 0 20px; }
.pt-pane-heading h3 { margin: 0; color: var(--dp-on-surface); font-size: .9375rem; font-weight: 800; }
.pt-pane-heading p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.45; }

.pt-card { padding: 20px 22px; border-radius: var(--dp-card-radius, 14px); background: var(--dp-surface-container-lowest); box-shadow: 0 1px 3px rgba(25, 28, 30, 0.05); }
.pt-card--tinted { background: var(--dp-surface-container-high); box-shadow: none; }
.pt-card__head { margin-bottom: 16px; }
.pt-card__title { margin: 0; font-size: 0.9375rem; font-weight: 800; color: var(--dp-on-surface); }
.pt-card__desc { margin: 2px 0 0; font-size: 0.75rem; color: var(--dp-on-surface-variant); }

.pt-overview { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.pt-overview__identity { display: flex; align-items: center; gap: 14px; min-width: 0; }
.pt-avatar { width: 64px; height: 64px; border-radius: 999px; background: var(--dp-primary); color: var(--dp-on-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.25rem; flex-shrink: 0; overflow: hidden; }
.pt-avatar__img { width: 100%; height: 100%; object-fit: cover; }
.pt-overview__text { min-width: 0; }
.pt-overview__name-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.pt-overview__name { font-size: 1rem; font-weight: 800; color: var(--dp-on-surface); }
.pt-overview__email { font-size: 0.8125rem; color: var(--dp-on-surface-variant); margin-top: 1px; }
.pt-overview__hint { font-size: 0.6875rem; color: var(--dp-on-surface-variant); margin-top: 3px; }
.pt-overview__actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }

.pt-pill { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: 0.6875rem; font-weight: 700; background: var(--dp-primary-container); color: var(--dp-on-primary-container); }

.pt-section-label { font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--dp-on-surface-variant); margin-bottom: 10px; }

.pt-type-card { padding: 0 0 18px; margin-bottom: 18px; border-bottom: 1px solid var(--dp-outline-variant); display: flex; flex-direction: column; gap: 10px; }
.pt-business-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 14px; margin: 0 0 18px; padding: 0 0 18px; border-bottom: 1px solid var(--dp-outline-variant); }
.pt-type-card__desc { margin: 0; font-size: 0.8125rem; color: var(--dp-on-surface-variant); line-height: 1.5; }

.pt-segmented { display: flex; padding: 3px; background: var(--dp-surface-container-low); border-radius: 10px; }
.pt-segmented__opt { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 12px; border: none; border-radius: 8px; background: transparent; color: var(--dp-on-surface-variant); cursor: pointer; font-size: 0.8125rem; font-weight: 700; font-family: var(--dp-font-sans); transition: background 0.15s ease, color 0.15s ease; }
.pt-segmented__opt:hover { color: var(--dp-on-surface); }
.pt-segmented__opt--active { background: var(--dp-primary); color: var(--dp-on-primary); }
.pt-segmented__opt--active:hover { color: var(--dp-on-primary); }

.pt-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; gap: 17px 18px; }
.pt-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.pt-field--span2 { grid-column: span 2; }
.pt-field__label { font-size: 0.875rem; font-weight: 700; color: var(--dp-on-surface); }
.pt-field__label small { font-weight: 500; color: var(--dp-on-surface-variant); text-transform: none; }
.pt-field__error { font-size: 0.8125rem; font-weight: 600; color: var(--dp-error); }

.pt-input { width: 100%; }
.pt-input.el-date-editor,
.pt-date-picker.el-date-editor { width: 100% !important; }
.pt-input :deep(.el-input__wrapper),
.pt-input :deep(.el-select__wrapper),
.pt-input :deep(.el-textarea__inner) { border-radius: 8px; box-shadow: 0 0 0 1px var(--dp-outline-variant) inset; background: transparent; }
.pt-input :deep(.el-input__wrapper:hover),
.pt-input :deep(.el-select__wrapper:hover),
.pt-input :deep(.el-textarea__inner:hover) { box-shadow: 0 0 0 1px var(--dp-outline) inset; }
.pt-input :deep(.el-input__wrapper.is-focus),
.pt-input :deep(.el-select__wrapper.is-focused),
.pt-input :deep(.el-textarea__inner:focus) { box-shadow: 0 0 0 1.5px var(--dp-primary) inset; }
.pt-input :deep(.el-input__inner),
.pt-input :deep(.el-select__selected-item),
.pt-input :deep(.el-textarea__inner) { color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.pt-input--error :deep(.el-input__wrapper),
.pt-input--error :deep(.el-select__wrapper),
.pt-input--error :deep(.el-textarea__inner) { box-shadow: 0 0 0 1.5px var(--dp-error) inset; }

.pt-footer { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 16px 24px; background: #fff; border-top: 1px solid var(--dp-outline-variant); }
.pt-footer--selection { justify-content: space-between; }
.pt-footer__selection-hint { color: var(--dp-on-surface-variant); font-size: .8125rem; }
.pt-footer__status { display: flex; align-items: center; gap: 8px; font-size: 0.75rem; font-weight: 600; color: #b45309; }
.pt-footer__dot { width: 7px; height: 7px; border-radius: 999px; background: #f59e0b; }

.pt-btn-primary { display: inline-flex; align-items: center; gap: 6px; background: var(--dp-primary); border: 1px solid transparent; color: var(--dp-on-primary); border-radius: 8px; font-size: 0.8125rem; font-weight: 700; padding: 9px 18px; cursor: pointer; transition: opacity 0.15s ease; font-family: var(--dp-font-sans); }
.pt-btn-primary:hover { opacity: 0.9; }
.pt-btn-primary:disabled { opacity: 0.6; cursor: default; }
.pt-btn-primary--sm { padding: 7px 14px; font-size: 0.75rem; }
.pt-btn-primary .is-loading { animation: pt-spin 1s linear infinite; }
@keyframes pt-spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }

.pt-btn-outline { display: inline-flex; align-items: center; gap: 6px; background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface); border-radius: 8px; font-size: 0.75rem; font-weight: 700; padding: 7px 14px; cursor: pointer; transition: background 0.15s ease; font-family: var(--dp-font-sans); }
.pt-btn-outline:hover { background: var(--dp-surface-container-high); }

@media (max-width: 720px) {
    .pt-role-grid { grid-template-columns: 1fr; }
    .pt-role-card { min-height: 0; grid-template-columns: 34px minmax(0, 1fr) 20px; align-items: center; }
    .pt-role-card__content { flex: 1; }
    .pt-role-card__check { margin: 0; }
    .pt-role-step { padding: 18px; max-height: 68vh; overflow-y: auto; }
    .pt-profile-stage { max-height: 65vh; padding: 14px 20px 18px; }
}

@media (max-width: 640px) {
    .pt-head { padding: 17px 20px; }
    .pt-head__title { font-size: 1.0625rem; }
    .pt-head__subtitle { line-height: 1.45; }
    .pt-form-card { padding: 14px; }
    .pt-form-card__identity { flex-wrap: wrap; }
    .pt-form-card__identity .pt-photo-button { margin-left: auto; }
    .pt-business-fields { grid-template-columns: 1fr; }
    .pt-grid { grid-template-columns: 1fr; }
    .pt-field--span2 { grid-column: span 1; }
    .pt-pane-heading { align-items: flex-start; }
}
</style>
