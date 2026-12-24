<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import EditBusinessProfileDialog from '@/Components/Modals/EditBusinessProfileDialog.vue';
import ChangePasswordModal from '@/Components/Modals/ChangePasswordModal.vue';
import SelectRoleModal from '@/Components/Modals/SelectRoleModal.vue';

const props = defineProps({
    sessions: { type: Array, default: () => [] },
    tradingRole: { type: String, default: '' },
    tradingRoles: { type: Array, default: () => [] },
    businessProfile: { type: Object, default: null },
    businessTypeOptions: { type: Array, default: () => [] },
    businessMembers: { type: Array, default: () => [] },
});

const roleDetails = computed(() => props.tradingRoles.find((role) => role.slug === props.tradingRole) ?? null);
const businessName = computed(() => props.businessProfile?.business_name || 'Business profile not completed');
const businessLocation = computed(() => [props.businessProfile?.city, props.businessProfile?.state, props.businessProfile?.country].filter(Boolean).join(', '));
const editProfileOpen = ref(false);
const changePasswordOpen = ref(false);
const tradingRoleOpen = ref(false);

function display(value) {
    return value || 'Not provided';
}

function formatDate(value) {
    if (!value) return 'Not provided';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Not provided' : date.toLocaleDateString(undefined, { year: 'numeric', month: 'long', day: 'numeric' });
}

function memberInitials(member) {
    return (member.name || [member.first_name, member.last_name].filter(Boolean).join(' '))
        .split(' ').filter(Boolean).slice(0, 2).map((part) => part[0]?.toUpperCase()).join('') || '—';
}

function sessionDeviceLabel(session) {
    return [session.agent?.browser, session.agent?.platform].filter(Boolean).join(' · ') || 'Device details unavailable';
}

function scrollToSection(id) {
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>

<template>
    <Head title="Business Profile" />
    <MainLayout title="Business Profile">
        <div class="business-profile-page">
            <section class="bp-identity" aria-label="Business overview">
                <div class="bp-identity__row">
                    <div class="bp-identity__main">
                        <div class="bp-logo">
                            <img v-if="businessProfile?.logo_url" :src="businessProfile.logo_url" :alt="`${businessName} logo`">
                            <i v-else class="bi bi-buildings" aria-hidden="true"></i>
                        </div>
                        <div class="bp-identity__copy">
                            <div class="bp-identity__title-row">
                                <i class="bi bi-buildings bp-identity__business-icon" aria-hidden="true"></i>
                                <h2>{{ businessName }}</h2>
                                <el-tag v-if="businessProfile?.business_type" size="small" effect="plain">{{ businessProfile.business_type }}</el-tag>
                            </div>
                            <p>{{ businessProfile?.description || 'Add a short description to introduce your business to its team and trading partners.' }}</p>
                            <div class="bp-meta">
                                <span v-if="businessLocation"><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ businessLocation }}</span>
                                <span v-if="businessProfile?.registration_number"><i class="bi bi-card-text" aria-hidden="true"></i>{{ businessProfile.registration_number }}</span>
                                <span v-if="businessProfile?.website"><i class="bi bi-globe2" aria-hidden="true"></i>{{ businessProfile.website }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="bp-trading">
                        <span class="bp-label"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Trading activity</span>
                        <strong>{{ roleDetails?.name || 'Not selected' }}</strong>
                        <small>{{ roleDetails?.description || 'Choose how this account participates in coffee trading.' }}</small>
                    </div>
                </div>
                <nav class="bp-tabs" aria-label="Business profile sections">
                <div class="bp-tabs__links">
                    <button type="button" class="is-active" @click="scrollToSection('business-details')"><i class="bi bi-card-list" aria-hidden="true"></i> Business details</button>
                    <button type="button" @click="scrollToSection('business-team')"><i class="bi bi-people" aria-hidden="true"></i> Business team</button>
                    <button type="button" @click="scrollToSection('business-access')"><i class="bi bi-shield-lock" aria-hidden="true"></i> Account access</button>
                </div>
                <div class="bp-tabs__actions">
                    <el-button size="small" plain @click="tradingRoleOpen = true"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Trading activity</el-button>
                    <el-button size="small" type="primary" @click="editProfileOpen = true"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit business</el-button>
                </div>
                </nav>
            </section>

            <div class="bp-grid">
                <section id="business-details" class="bp-card">
                    <div class="bp-card__heading">
                        <div class="bp-section-title"><span><i class="bi bi-card-list" aria-hidden="true"></i></span><div><h2>Business details</h2><p>Saved identity and contact information.</p></div></div>
                    </div>
                    <dl class="bp-details">
                        <div><dt>Business name</dt><dd>{{ display(businessProfile?.business_name) }}</dd></div>
                        <div><dt>Business type</dt><dd>{{ display(businessProfile?.business_type) }}</dd></div>
                        <div><dt>Industry</dt><dd>{{ display(businessProfile?.industry) }}</dd></div>
                        <div><dt>Registration number</dt><dd>{{ display(businessProfile?.registration_number) }}</dd></div>
                        <div><dt>Tax ID</dt><dd>{{ display(businessProfile?.tax_id) }}</dd></div>
                        <div><dt>Year established</dt><dd>{{ display(businessProfile?.year_established) }}</dd></div>
                        <div><dt>Contact email</dt><dd>{{ display(businessProfile?.contact_email) }}</dd></div>
                        <div><dt>Contact phone</dt><dd>{{ display(businessProfile?.contact_phone) }}</dd></div>
                        <div class="bp-details__wide"><dt>Business address</dt><dd>{{ [businessProfile?.address_line_1, businessProfile?.address_line_2, businessLocation, businessProfile?.postal_code].filter(Boolean).join(', ') || 'Not provided' }}</dd></div>
                    </dl>
                    <div class="bp-updated">Profile last updated {{ formatDate(businessProfile?.updated_at) }}</div>
                </section>

                <section id="business-team" class="bp-card">
                    <div class="bp-card__heading">
                        <div class="bp-section-title"><span><i class="bi bi-people" aria-hidden="true"></i></span><div><h2>Business team</h2><p>Members currently associated with this business.</p></div></div>
                        <el-tag size="small" effect="plain">{{ businessMembers.length }} {{ businessMembers.length === 1 ? 'member' : 'members' }}</el-tag>
                    </div>
                    <div v-if="businessMembers.length" class="bp-member-list">
                        <div v-for="member in businessMembers" :key="member.id" class="bp-member-row">
                            <img v-if="member.photo_url" :src="member.photo_url" :alt="`${member.name || 'Member'} profile photo`" class="bp-member-avatar">
                            <span v-else class="bp-member-avatar bp-member-avatar--initials">{{ memberInitials(member) }}</span>
                            <div class="bp-member-row__copy">
                                <strong>{{ member.name || [member.first_name, member.last_name].filter(Boolean).join(' ') || 'Name not provided' }}</strong>
                                <small>{{ member.position || member.designation || member.email || 'Role not recorded' }}</small>
                            </div>
                            <el-tag size="small" effect="plain" :type="String(member.status).toLowerCase() === 'active' ? 'success' : 'info'">{{ member.status || 'Status not recorded' }}</el-tag>
                        </div>
                    </div>
                    <div v-else class="bp-empty"><i class="bi bi-info-circle" aria-hidden="true"></i> No team members have been recorded for this business.</div>
                    <Link :href="route('business.members.index')" class="bp-manage-link">Manage business members <i class="bi bi-arrow-right" aria-hidden="true"></i></Link>
                </section>

                <section id="business-access" class="bp-card bp-security">
                    <div class="bp-card__heading">
                        <div class="bp-section-title"><span><i class="bi bi-shield-lock" aria-hidden="true"></i></span><div><h2>Account access</h2><p>Sign-in information for the account owner.</p></div></div>
                        <Link :href="route('settings.index')" class="bp-manage-link">Settings <i class="bi bi-arrow-up-right" aria-hidden="true"></i></Link>
                    </div>
                    <div class="bp-access-row"><i class="bi bi-laptop" aria-hidden="true"></i><span><strong>{{ sessions.length }} active {{ sessions.length === 1 ? 'session' : 'sessions' }}</strong><small>{{ sessions[0] ? `${sessionDeviceLabel(sessions[0])} · ${sessions[0].last_active || 'recently'}` : 'Session details unavailable' }}</small></span></div>
                    <el-button size="small" plain @click="changePasswordOpen = true"><i class="bi bi-key" aria-hidden="true"></i> Change password</el-button>
                </section>
            </div>
        </div>

        <EditBusinessProfileDialog v-model="editProfileOpen" :business="businessProfile || {}" :business-type-options="businessTypeOptions" />
        <ChangePasswordModal v-model="changePasswordOpen" />
        <SelectRoleModal v-model="tradingRoleOpen" :roles="tradingRoles" :current-role="tradingRole" />
    </MainLayout>
</template>

<style scoped>
.business-profile-page { display: flex; min-width: 0; flex-direction: column; gap: var(--dp-page-section-gap, 16px); color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.bp-identity, .bp-card { min-width: 0; border: 1px solid var(--dp-outline-variant); border-radius: 10px; background: var(--dp-surface-container-lowest); }
.bp-identity { min-width: 0; padding: 16px 16px 0; }
.bp-identity__row { display: flex; align-items: center; justify-content: space-between; gap: 18px; }
.bp-identity__main { display: flex; min-width: 0; align-items: center; gap: 13px; }
.bp-logo { display: grid; width: 58px; height: 58px; flex: 0 0 58px; place-items: center; overflow: hidden; border: 1px solid var(--dp-outline-variant); border-radius: 9px; background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: 1.2rem; }
.bp-logo img { width: 100%; height: 100%; object-fit: cover; }
.bp-identity__copy { min-width: 0; }
.bp-identity__title-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.bp-identity__title-row h2 { margin: 0; color: var(--dp-on-surface); font-size: 1.125rem; font-weight: 780; }
.bp-identity__business-icon { color: var(--dp-primary); font-size: 1rem; }
.bp-identity__copy > p { max-width: 660px; margin: 4px 0 0; color: var(--dp-on-surface-variant); font-size: .8125rem; line-height: 1.45; }
.bp-meta { display: flex; gap: 8px 14px; margin-top: 8px; flex-wrap: wrap; }
.bp-meta span { display: inline-flex; align-items: center; gap: 5px; color: var(--dp-on-surface-variant); font-size: .71875rem; }
.bp-meta i { color: var(--dp-primary); }
.bp-trading { display: flex; width: min(315px, 34%); flex: 0 0 auto; flex-direction: column; gap: 4px; padding: 11px 13px; border-left: 2px solid var(--dp-primary); border-radius: 0 8px 8px 0; background: var(--dp-surface-container-low); }
.bp-label { display: inline-flex; align-items: center; gap: 5px; color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 750; text-transform: uppercase; }
.bp-label i { color: var(--dp-primary); }
.bp-trading strong { color: var(--dp-on-surface); font-size: .875rem; }
.bp-trading small { color: var(--dp-on-surface-variant); font-size: .71875rem; line-height: 1.4; }
.bp-tabs { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; margin-top: 14px; padding: 9px 0 10px; border-top: 1px solid var(--dp-outline-variant); }
.bp-tabs__links, .bp-tabs__actions { display: flex; min-width: 0; align-items: center; gap: 4px; }
.bp-tabs__links { overflow-x: auto; }
.bp-tabs__actions { flex: 0 0 auto; gap: 6px; padding-left: 8px; border-left: 1px solid var(--dp-outline-variant); }
.bp-tabs__links button { display: inline-flex; min-height: 34px; align-items: center; gap: 6px; padding: 7px 11px; border: 0; border-radius: 6px; background: transparent; color: var(--dp-on-surface-variant); font: 650 .75rem var(--dp-font-sans); white-space: nowrap; cursor: pointer; }
.bp-tabs__links button:hover { background: var(--dp-surface-container-lowest); color: var(--dp-on-surface); }
.bp-tabs__links button.is-active { background: var(--dp-primary); color: var(--dp-on-primary); }
.bp-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: stretch; gap: var(--dp-card-gap, 12px); }
.bp-card { display: flex; min-width: 0; height: 100%; flex-direction: column; gap: 13px; padding: var(--dp-card-content-padding, 16px); scroll-margin-top: 88px; }
.bp-card__heading { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.bp-section-title { display: flex; min-width: 0; align-items: center; gap: 9px; }
.bp-section-title > span { display: grid; width: 32px; height: 32px; flex: 0 0 32px; place-items: center; border-radius: 8px; background: var(--dp-surface-container-low); color: var(--dp-primary); }
.bp-section-title h2 { margin: 0; color: var(--dp-on-surface); font-size: .9375rem; font-weight: 760; }
.bp-section-title p { margin: 2px 0 0; color: var(--dp-on-surface-variant); font-size: .71875rem; line-height: 1.4; }
.bp-details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 14px; margin: 0; }
.bp-details > div { min-width: 0; padding: 9px 0; border-top: 1px solid var(--dp-outline-variant); }
.bp-details__wide { grid-column: 1 / -1; }
.bp-details dt { margin-bottom: 3px; color: var(--dp-on-surface-variant); font-size: .6875rem; font-weight: 700; }
.bp-details dd { margin: 0; color: var(--dp-on-surface); font-size: .78125rem; font-weight: 650; line-height: 1.4; overflow-wrap: anywhere; }
.bp-updated { padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); color: var(--dp-on-surface-variant); font-size: .6875rem; }
.bp-member-list { display: flex; flex-direction: column; }
.bp-member-row { display: flex; min-width: 0; align-items: center; gap: 9px; padding: 9px 0; border-top: 1px solid var(--dp-outline-variant); }
.bp-member-avatar { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; overflow: hidden; border-radius: 8px; object-fit: cover; }
.bp-member-avatar--initials { background: var(--dp-surface-container-low); color: var(--dp-primary); font-size: .6875rem; font-weight: 750; }
.bp-member-row__copy { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 3px; }
.bp-member-row__copy strong { color: var(--dp-on-surface); font-size: .78125rem; }
.bp-member-row__copy small { overflow: hidden; color: var(--dp-on-surface-variant); font-size: .6875rem; text-overflow: ellipsis; white-space: nowrap; }
.bp-manage-link { display: inline-flex; align-items: center; gap: 6px; color: var(--dp-primary); font-size: .75rem; font-weight: 700; text-decoration: none; }
.bp-manage-link:hover { text-decoration: underline; }
.bp-empty { display: flex; align-items: center; gap: 8px; padding: 11px; border-radius: 7px; background: var(--dp-surface-container-low); color: var(--dp-on-surface-variant); font-size: .75rem; }
.bp-empty i { color: var(--dp-primary); }
.bp-security { grid-column: 1 / -1; }
.bp-access-row { display: flex; align-items: center; gap: 10px; padding: 11px; border-radius: 8px; background: var(--dp-surface-container-low); }
.bp-access-row > i { color: var(--dp-primary); }
.bp-access-row span { display: flex; flex-direction: column; gap: 3px; }
.bp-access-row strong { color: var(--dp-on-surface); font-size: .78125rem; }
.bp-access-row small { color: var(--dp-on-surface-variant); font-size: .6875rem; }
@media (max-width: 900px) { .bp-identity__row { align-items: stretch; flex-direction: column; } .bp-trading { width: 100%; } }
@media (max-width: 720px) { .bp-grid { grid-template-columns: 1fr; } .bp-security { grid-column: auto; } .bp-tabs { align-items: stretch; flex-direction: column; } .bp-tabs__links { width: 100%; } .bp-tabs__actions { justify-content: flex-end; padding: 6px 0 0; border-top: 1px solid var(--dp-outline-variant); border-left: 0; } }
@media (max-width: 520px) { .bp-tabs__actions :deep(.el-button) { flex: 1; } .bp-details { grid-template-columns: 1fr; } .bp-details__wide { grid-column: auto; } .bp-member-row { align-items: flex-start; } }
</style>
