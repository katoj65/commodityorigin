<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import EditProfileDialog from '@/Components/Modals/EditProfileDialog.vue';
import ChangePasswordModal from '@/Components/Modals/ChangePasswordModal.vue';
import SelectRoleModal from '@/Components/Modals/SelectRoleModal.vue';

const props = defineProps({
    sessions: { type: Array, default: () => [] },
    tradingRole: { type: String, default: '' },
    tradingRoles: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});
const profile = computed(() => user.value.profile ?? {});
const fullName = computed(() => user.value.name || 'Name not set');
const initials = computed(() => fullName.value.split(' ').filter(Boolean).slice(0, 2).map((part) => part[0]?.toUpperCase()).join('') || '—');
// The uploaded photo is stored on UserProfile. User's Jetstream accessor
// always supplies a default avatar URL, so prefer the saved profile URL.
const profilePhoto = computed(() => profile.value.profile_photo_url || user.value.profile_photo_url || null);
const roleDetails = computed(() => props.tradingRoles.find((role) => role.slug === props.tradingRole) ?? null);
const emailVerified = computed(() => Boolean(user.value.email_verified_at));
const twoFactorEnabled = computed(() => Boolean(user.value.two_factor_enabled));
const location = computed(() => [profile.value.city, profile.value.state, profile.value.country].filter(Boolean).join(', '));
const address = computed(() => [profile.value.address_line_1, profile.value.address_line_2, profile.value.city, profile.value.state, profile.value.country, profile.value.postal_code].filter(Boolean).join(', '));
const latestSession = computed(() => props.sessions[0] ?? null);
const profilePhotoAlt = computed(() => `${fullName.value} profile photo`);

const editProfileOpen = ref(false);
const changePasswordOpen = ref(false);
const tradingRoleOpen = ref(false);

function formatDate(value, options = { year: 'numeric', month: 'long', day: 'numeric' }) {
    if (!value) return 'Not provided';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Not provided' : date.toLocaleDateString(undefined, options);
}

function display(value) {
    return value || 'Not provided';
}

function sessionDeviceLabel(session) {
    return [session.agent?.browser, session.agent?.platform].filter(Boolean).join(' · ') || 'Device details unavailable';
}

function scrollToSection(id) {
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>

<template>
    <Head title="My Profile" />
    <MainLayout title="My Profile">
        <div class="profile-page">
            <section class="profile-identity" aria-label="Account overview">
                <div class="profile-identity__row">
                    <div class="profile-identity__main">
                        <div class="profile-avatar">
                            <img v-if="profilePhoto" :src="profilePhoto" :alt="profilePhotoAlt">
                            <span v-else>{{ initials }}</span>
                        </div>
                        <div class="profile-identity__copy">
                            <div class="profile-identity__title-row">
                                <h2>{{ fullName }}</h2>
                                <el-tag size="small" effect="plain" :type="emailVerified ? 'success' : 'info'">
                                    <i class="bi" :class="emailVerified ? 'bi-patch-check' : 'bi-envelope'" aria-hidden="true"></i>
                                    {{ emailVerified ? 'Email verified' : 'Email unverified' }}
                                </el-tag>
                            </div>
                            <p v-if="profile.bio?.trim()">{{ profile.bio }}</p>
                            <div class="profile-identity__meta">
                                <span><i class="bi bi-envelope" aria-hidden="true"></i>{{ display(user.email) }}</span>
                                <span><i class="bi bi-telephone" aria-hidden="true"></i>{{ display(user.telephone) }}</span>
                                <span v-if="location"><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ location }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="profile-identity__aside">
                        <span class="profile-label"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Trading activity</span>
                        <strong>{{ roleDetails?.name || 'Not selected' }}</strong>
                        <small>{{ roleDetails?.description || 'Choose how you participate in coffee trading.' }}</small>
                    </div>
                </div>
                <nav class="profile-tabs" aria-label="Profile sections">
                <div class="profile-tabs__links">
                    <button type="button" class="is-active" @click="scrollToSection('profile-details')"><i class="bi bi-person-lines-fill" aria-hidden="true"></i> Profile details</button>
                    <button type="button" @click="scrollToSection('profile-security')"><i class="bi bi-shield-lock" aria-hidden="true"></i> Security</button>
                    <button type="button" @click="scrollToSection('profile-sessions')"><i class="bi bi-laptop" aria-hidden="true"></i> Sessions</button>
                </div>
                <div class="profile-tabs__actions">
                    <el-button size="small" plain @click="tradingRoleOpen = true"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Trading activity</el-button>
                    <el-button size="small" type="primary" @click="editProfileOpen = true"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit profile</el-button>
                </div>
                </nav>
            </section>

            <div class="profile-content-grid">
                <section id="profile-details" class="profile-card">
                    <div class="profile-card__heading">
                        <div class="profile-card__title">
                            <span class="profile-section-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                            <div><h2>Personal details</h2><p>Information saved to your Bean Origin account.</p></div>
                        </div>
                    </div>
                    <dl class="profile-detail-grid">
                        <div><dt>First name</dt><dd>{{ display(user.first_name) }}</dd></div>
                        <div><dt>Last name</dt><dd>{{ display(user.last_name) }}</dd></div>
                        <div><dt>Email address</dt><dd>{{ display(user.email) }}</dd></div>
                        <div><dt>Telephone</dt><dd>{{ display(user.telephone) }}</dd></div>
                        <div><dt>Date of birth</dt><dd>{{ formatDate(profile.date_of_birth) }}</dd></div>
                        <div><dt>Gender</dt><dd>{{ profile.gender ? profile.gender.replaceAll('_', ' ') : 'Not provided' }}</dd></div>
                        <div class="profile-detail-grid__wide"><dt>Address</dt><dd>{{ address || 'Not provided' }}</dd></div>
                        <div><dt>Member since</dt><dd>{{ formatDate(user.created_at) }}</dd></div>
                        <div><dt>Account type</dt><dd>{{ user.profile_type ? user.profile_type.charAt(0).toUpperCase() + user.profile_type.slice(1) : 'Not set' }}</dd></div>
                    </dl>
                </section>

                <section id="profile-security" class="profile-card">
                    <div class="profile-card__heading">
                        <div class="profile-card__title">
                            <span class="profile-section-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
                            <div><h2>Account security</h2><p>Review your sign-in protections.</p></div>
                        </div>
                        <Link :href="route('settings.index')" class="profile-text-link">Account settings <i class="bi bi-arrow-up-right" aria-hidden="true"></i></Link>
                    </div>
                    <div class="profile-status-list">
                        <div class="profile-status-row">
                            <span class="profile-status-row__icon"><i class="bi bi-envelope-check" aria-hidden="true"></i></span>
                            <div><strong>Email verification</strong><small>{{ display(user.email) }}</small></div>
                            <el-tag size="small" effect="plain" :type="emailVerified ? 'success' : 'info'">{{ emailVerified ? 'Verified' : 'Not verified' }}</el-tag>
                        </div>
                        <div class="profile-status-row">
                            <span class="profile-status-row__icon"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
                            <div><strong>Two-factor authentication</strong><small>{{ twoFactorEnabled ? 'An additional sign-in check is enabled.' : 'An additional sign-in check is not enabled.' }}</small></div>
                            <el-tag size="small" effect="plain" :type="twoFactorEnabled ? 'success' : 'info'">{{ twoFactorEnabled ? 'Enabled' : 'Off' }}</el-tag>
                        </div>
                    </div>
                    <div class="profile-card__footer">
                        <span>Use a unique password and keep your sign-in details private.</span>
                        <el-button size="small" plain @click="changePasswordOpen = true"><i class="bi bi-key" aria-hidden="true"></i> Change password</el-button>
                    </div>
                </section>

                <section id="profile-sessions" class="profile-card profile-sessions">
                    <div class="profile-card__heading">
                        <div class="profile-card__title">
                            <span class="profile-section-icon"><i class="bi bi-laptop" aria-hidden="true"></i></span>
                            <div><h2>Active sessions</h2><p>Devices currently signed in to your account.</p></div>
                        </div>
                        <el-tag size="small" effect="plain">{{ sessions.length }} {{ sessions.length === 1 ? 'session' : 'sessions' }}</el-tag>
                    </div>
                    <div v-if="sessions.length" class="profile-session-list">
                        <div v-for="(session, index) in sessions" :key="`${session.last_active}-${index}`" class="profile-session-row">
                            <span class="profile-session-row__icon"><i class="bi bi-display" aria-hidden="true"></i></span>
                            <div class="profile-session-row__copy">
                                <strong>{{ sessionDeviceLabel(session) }}</strong>
                                <small>{{ session.ip_address || 'IP unavailable' }} · Active {{ session.last_active || 'recently' }}</small>
                            </div>
                            <el-tag v-if="session.is_current_device" size="small" effect="plain" type="success">This device</el-tag>
                        </div>
                    </div>
                    <div v-else class="profile-empty"><i class="bi bi-info-circle" aria-hidden="true"></i> Session details are unavailable with the current session configuration.</div>
                    <p v-if="latestSession" class="profile-session-note">If you do not recognize a session, change your password and review account settings.</p>
                </section>
            </div>
        </div>

        <EditProfileDialog v-model="editProfileOpen" :user="user" :profile="profile" />
        <ChangePasswordModal v-model="changePasswordOpen" />
        <SelectRoleModal v-model="tradingRoleOpen" :roles="tradingRoles" :current-role="tradingRole" />
    </MainLayout>
</template>

<style scoped>
.profile-page { display: flex; min-width: 0; flex-direction: column; gap: var(--dp-page-section-gap, 16px); color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.profile-identity, .profile-card { min-width: 0; border: 1px solid var(--dp-outline-variant); border-radius: 10px; background: var(--dp-surface-container-lowest); }
.profile-identity { min-width: 0; padding: 16px 16px 0; }
.profile-identity__row { display: flex; align-items: center; justify-content: space-between; gap: 20px; }
.profile-identity__main { display: flex; min-width: 0; align-items: center; gap: 14px; }
.profile-avatar { display: grid; width: 64px; height: 64px; flex: 0 0 64px; place-items: center; overflow: hidden; border: 1px solid var(--dp-outline-variant); border-radius: 10px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 1.25rem; font-weight: 800; }
.profile-avatar img { width: 100%; height: 100%; object-fit: cover; }
.profile-identity__copy { min-width: 0; }
.profile-identity__title-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.profile-identity__title-row h2 { margin: 0; color: var(--dp-on-surface); font-size: 1.125rem; font-weight: 780; line-height: 1.3; }
.profile-identity__title-row .bi { margin-right: 4px; }
.profile-identity__copy > p { margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.4; }
.profile-identity__meta { display: flex; align-items: center; gap: 8px 16px; margin-top: 9px; flex-wrap: wrap; }
.profile-identity__meta span { display: inline-flex; min-width: 0; align-items: center; gap: 6px; color: var(--dp-on-surface-variant); font-size: .75rem; overflow-wrap: anywhere; }
.profile-identity__meta i { color: var(--dp-primary); }
.profile-identity__aside { display: flex; width: min(320px, 34%); flex: 0 0 auto; flex-direction: column; gap: 4px; padding: 12px 14px; border-left: 2px solid var(--dp-primary); border-radius: 0 8px 8px 0; background: var(--dp-surface-container-low); }
.profile-label { display: inline-flex; align-items: center; gap: 5px; color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 750; letter-spacing: .04em; text-transform: uppercase; }
.profile-label i { color: var(--dp-primary); }
.profile-identity__aside strong { color: var(--dp-on-surface); font-size: .875rem; }
.profile-identity__aside small { color: var(--dp-on-surface-variant); font-size: .71875rem; line-height: 1.4; }
.profile-tabs { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; margin-top: 14px; padding: 9px 0 10px; border-top: 1px solid var(--dp-outline-variant); }
.profile-tabs__links, .profile-tabs__actions { display: flex; min-width: 0; align-items: center; gap: 4px; }
.profile-tabs__links { overflow-x: auto; }
.profile-tabs__actions { flex: 0 0 auto; gap: 6px; padding-left: 8px; border-left: 1px solid var(--dp-outline-variant); }
.profile-tabs__links button { display: inline-flex; min-height: 34px; align-items: center; gap: 6px; padding: 7px 11px; border: 0; border-radius: 6px; background: transparent; color: var(--dp-on-surface-variant); font: 650 .75rem var(--dp-font-sans); white-space: nowrap; cursor: pointer; }
.profile-tabs__links button:hover { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.profile-tabs__links button.is-active { background: var(--dp-primary); color: var(--dp-on-primary); }
.profile-content-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: stretch; gap: var(--dp-card-gap, 12px); }
.profile-card { display: flex; min-width: 0; height: 100%; flex-direction: column; gap: 14px; padding: var(--dp-card-content-padding, 16px); scroll-margin-top: 88px; }
.profile-sessions { grid-column: 1 / -1; }
.profile-card__heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.profile-card__title { display: flex; min-width: 0; align-items: center; gap: 9px; }
.profile-section-icon { display: grid; width: 32px; height: 32px; flex: 0 0 32px; place-items: center; border-radius: 8px; background: var(--dp-surface-container-low); color: var(--dp-primary); }
.profile-card__title h2 { margin: 0; color: var(--dp-on-surface); font-size: .9375rem; font-weight: 760; line-height: 1.3; }
.profile-card__title p { margin: 2px 0 0; color: var(--dp-on-surface-variant); font-size: .71875rem; line-height: 1.4; }
.profile-detail-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 16px; margin: 0; }
.profile-detail-grid > div { min-width: 0; padding: 10px 0; border-top: 1px solid var(--dp-outline-variant); }
.profile-detail-grid__wide { grid-column: 1 / -1; }
.profile-detail-grid dt { margin-bottom: 4px; color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 700; }
.profile-detail-grid dd { margin: 0; color: var(--dp-on-surface); font-size: .8125rem; font-weight: 650; line-height: 1.4; overflow-wrap: anywhere; }
.profile-text-link { color: var(--dp-primary); font-size: .75rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
.profile-text-link:hover { text-decoration: underline; }
.profile-status-list, .profile-session-list { display: flex; flex-direction: column; }
.profile-session-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px; }
.profile-status-row, .profile-session-row { display: flex; min-width: 0; align-items: center; gap: 10px; padding: 10px 0; border-top: 1px solid var(--dp-outline-variant); }
.profile-status-row__icon, .profile-session-row__icon { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-primary); }
.profile-status-row > div, .profile-session-row__copy { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 3px; }
.profile-status-row strong, .profile-session-row strong { color: var(--dp-on-surface); font-size: .78125rem; font-weight: 700; }
.profile-status-row small, .profile-session-row small { color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.35; overflow-wrap: anywhere; }
.profile-card__footer { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding-top: 10px; border-top: 1px solid var(--dp-outline-variant); }
.profile-card__footer > span, .profile-session-note { margin: 0; color: var(--dp-on-surface-variant); font-size: .6875rem; line-height: 1.4; }
.profile-session-note { padding-top: 10px; border-top: 1px solid var(--dp-outline-variant); }
.profile-empty { display: flex; align-items: center; gap: 8px; padding: 11px 12px; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: .75rem; line-height: 1.4; }
.profile-empty i { color: var(--dp-primary); }
@media (max-width: 900px) {
    .profile-identity__row { align-items: stretch; flex-direction: column; }
    .profile-identity__aside { width: 100%; }
}
@media (max-width: 720px) {
    .profile-content-grid { grid-template-columns: 1fr; }
    .profile-sessions { grid-column: auto; }
    .profile-session-list { grid-template-columns: 1fr; }
    .profile-tabs { align-items: stretch; flex-direction: column; }
    .profile-tabs__links { width: 100%; }
    .profile-tabs__actions { justify-content: flex-end; padding: 6px 0 0; border-top: 1px solid var(--dp-outline-variant); border-left: 0; }
    .profile-card__footer { align-items: flex-start; flex-direction: column; }
}
@media (max-width: 520px) {
    .profile-tabs__actions :deep(.el-button) { flex: 1; }
    .profile-identity__main { align-items: flex-start; }
    .profile-avatar { width: 50px; height: 50px; flex-basis: 50px; font-size: 1rem; }
    .profile-detail-grid { grid-template-columns: 1fr; }
    .profile-detail-grid__wide { grid-column: auto; }
    .profile-status-row, .profile-session-row { align-items: flex-start; }
}
</style>
