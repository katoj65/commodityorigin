<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import {
    Plus, Star, StarFilled, User, Message, Phone,
    OfficeBuilding, Location, Close, PhoneFilled, Check, CopyDocument,
} from '@element-plus/icons-vue';

const props = defineProps({
    contacts: { type: Array, default: () => [] },
});

const sortedContacts = computed(() => [...props.contacts].sort(
    (a, b) => Number(b.is_favorite) - Number(a.is_favorite) || String(a.name ?? '').localeCompare(String(b.name ?? '')),
));

function initials(name) {
    return (name || '').split(' ').filter(Boolean).slice(0, 2).map((p) => p[0]?.toUpperCase()).join('') || '?';
}

function formatDate(dateTimeStr) {
    if (!dateTimeStr) return '—';
    return new Date(dateTimeStr.replace(' ', 'T')).toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' });
}

/* Contact card popup modal */
const previewOpen = ref(false);
const activeContactId = ref(null);
const activeContact = computed(() => props.contacts.find((c) => c.id === activeContactId.value) || null);
const reachPromptMode = ref(null);
const copiedField = ref('');

function openPreview(contact, promptMode = null) {
    activeContactId.value = contact.id;
    reachPromptMode.value = promptMode;
    copiedField.value = '';
    previewOpen.value = true;
}

function triggerEmail(contact) {
    if (!contact?.email) return;
    window.location.href = `mailto:${contact.email}`;
}

function triggerCall(contact) {
    if (!contact?.phone) return;
    window.location.href = `tel:${contact.phone}`;
}

async function copyValue(value, label) {
    if (!value || !navigator?.clipboard) return;
    try {
        await navigator.clipboard.writeText(value);
        copiedField.value = label;
        setTimeout(() => { copiedField.value = ''; }, 1800);
    } catch {
        // Ignore clipboard errors in restricted contexts
    }
}

/* Favorite toggle */
function toggleFavorite(contact) {
    router.patch(route('contact.update', contact.id), {
        name: contact.name,
        email: contact.email,
        phone: contact.phone,
        company: contact.company,
        job_title: contact.job_title,
        address: contact.address,
        notes: contact.notes,
        is_favorite: !contact.is_favorite,
    }, { preserveScroll: true });
}

/* Create dialog */
const dialogOpen = ref(false);

const form = useForm({
    name: '',
    company: '',
    job_title: '',
    email: '',
    phone: '',
    address: '',
    notes: '',
    is_favorite: false,
});

function openCreateDialog() {
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function saveContact() {
    form.clearErrors();
    if (!form.name.trim()) form.setError('name', 'Name is required.');
    if (form.errors.name) return;

    form.post(route('contact.store'), {
        preserveScroll: true,
        onSuccess: () => { dialogOpen.value = false; },
    });
}
</script>

<template>
    <MainLayout title="Contacts">
        <Head title="Contacts" />

        <div class="clp-page min-h-full bg-white text-[#0f172a] mt-3">

            <!-- 1. TOP BAR -->
            <header class="w-full bg-white border-b border-[#e2e8f0] py-4 px-6 sm:px-10 lg:px-16">
                <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <h1 class="text-xl font-bold tracking-tight text-[#10261f]">Contacts</h1>
                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-[#e2e8f0] text-xs font-mono font-semibold text-[#475569]">
                            {{ sortedContacts.length }}
                        </span>
                    </div>

                    <button
                        type="button"
                        class="px-4 py-2 rounded-lg bg-[#10261f] hover:bg-[#18382c] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer shrink-0"
                        @click="openCreateDialog"
                    >
                        <el-icon :size="14"><Plus /></el-icon>
                        <span>Create contact</span>
                    </button>
                </div>
            </header>

            <!-- 2. ONE-LINE CONTACTS LIST -->
            <div class="w-full mt-4 py-6 lg:py-8 px-6 sm:px-10 lg:px-16 bg-white">
                <div class="max-w-7xl mx-auto">
                    <div class="rounded-2xl bg-white border border-[#e2e8f0] overflow-hidden">
                        <div class="px-6 py-3 border-b border-[#e2e8f0] flex items-center justify-between text-[11px] font-semibold text-[#64748b]">
                            <span>Name</span>
                            <div class="flex items-center gap-8">
                                <span class="hidden sm:inline">Email</span>
                                <span class="hidden md:inline">Phone number</span>
                                <span class="w-20 text-right">Reach</span>
                            </div>
                        </div>

                        <div v-if="sortedContacts.length" class="divide-y divide-[#f1f5f9]">
                            <div
                                v-for="c in sortedContacts"
                                :key="c.id"
                                class="h-14 px-6 bg-white hover:bg-[#f8fafc] transition flex items-center justify-between gap-4 cursor-pointer"
                                @click="openPreview(c)"
                            >
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div class="w-8 h-8 rounded-full bg-white border border-[#e2e8f0] text-[#10261f] flex items-center justify-center text-[11px] font-bold shrink-0">
                                        {{ initials(c.name) }}
                                    </div>

                                    <span class="text-sm font-semibold text-[#10261f] truncate">
                                        {{ c.name }}
                                    </span>

                                    <span v-if="c.company" class="hidden lg:inline text-xs text-[#64748b] truncate">
                                        · {{ c.company }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-4 shrink-0" @click.stop>
                                    <button
                                        v-if="c.email"
                                        type="button"
                                        title="Prompt email contact"
                                        class="hidden sm:inline-block max-w-[190px] truncate text-xs text-[#475569] hover:text-[#10261f] hover:underline cursor-pointer"
                                        @click="openPreview(c, 'email')"
                                    >
                                        {{ c.email }}
                                    </button>

                                    <button
                                        v-if="c.phone"
                                        type="button"
                                        title="Prompt phone contact"
                                        class="hidden md:inline-block text-xs font-mono text-[#475569] hover:text-[#10261f] hover:underline cursor-pointer whitespace-nowrap"
                                        @click="openPreview(c, 'phone')"
                                    >
                                        {{ c.phone }}
                                    </button>

                                    <div class="flex items-center gap-1">
                                        <button
                                            v-if="c.email"
                                            type="button"
                                            title="Email contact"
                                            class="w-7 h-7 rounded-full hover:bg-[#f1f5f9] text-[#475569] hover:text-[#10261f] inline-flex items-center justify-center transition cursor-pointer"
                                            @click="openPreview(c, 'email')"
                                        >
                                            <el-icon :size="14"><Message /></el-icon>
                                        </button>

                                        <button
                                            v-if="c.phone"
                                            type="button"
                                            title="Call contact"
                                            class="w-7 h-7 rounded-full hover:bg-[#f1f5f9] text-[#475569] hover:text-[#10261f] inline-flex items-center justify-center transition cursor-pointer"
                                            @click="openPreview(c, 'phone')"
                                        >
                                            <el-icon :size="14"><Phone /></el-icon>
                                        </button>

                                        <button
                                            type="button"
                                            title="Favorite"
                                            class="w-7 h-7 rounded-full hover:bg-[#f1f5f9] inline-flex items-center justify-center transition cursor-pointer"
                                            :class="c.is_favorite ? 'text-[#d97706]' : 'text-[#94a3b8] hover:text-[#475569]'"
                                            @click="toggleFavorite(c)"
                                        >
                                            <el-icon :size="14"><component :is="c.is_favorite ? StarFilled : Star" /></el-icon>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="py-16 px-6 text-center">
                            <div class="w-10 h-10 rounded-full bg-white border border-[#e2e8f0] text-[#64748b] inline-flex items-center justify-center mx-auto mb-2.5">
                                <el-icon :size="18"><User /></el-icon>
                            </div>
                            <p class="text-xs font-medium text-[#64748b]">No contacts yet.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modern Contact Card Popup -->
        <el-dialog
            v-model="previewOpen"
            width="440px"
            destroy-on-close
            align-center
            :show-close="false"
            class="cp-card-modal"
        >
            <div v-if="activeContact" class="bg-white p-6 flex flex-col gap-5">
                <!-- Card Top Controls -->
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#64748b]">
                        <el-icon :size="14"><User /></el-icon>
                        <span>Contact Card</span>
                    </span>

                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            title="Favorite contact"
                            class="w-8 h-8 rounded-full hover:bg-[#f8fafc] inline-flex items-center justify-center transition cursor-pointer"
                            :class="activeContact.is_favorite ? 'text-[#d97706]' : 'text-[#64748b] hover:text-[#10261f]'"
                            @click="toggleFavorite(activeContact)"
                        >
                            <el-icon :size="16"><component :is="activeContact.is_favorite ? StarFilled : Star" /></el-icon>
                        </button>

                        <button
                            type="button"
                            aria-label="Close card"
                            class="w-8 h-8 rounded-full hover:bg-[#f8fafc] text-[#64748b] hover:text-[#10261f] inline-flex items-center justify-center transition cursor-pointer"
                            @click="previewOpen = false"
                        >
                            <el-icon :size="15"><Close /></el-icon>
                        </button>
                    </div>
                </div>

                <!-- Identity Block -->
                <div class="flex flex-col items-center text-center pt-1">
                    <div class="w-16 h-16 rounded-full bg-[#f8fafc] text-[#10261f] flex items-center justify-center text-xl font-extrabold shadow-[0_2px_8px_rgba(15,23,42,0.06)]">
                        {{ initials(activeContact.name) }}
                    </div>
                    <h2 class="mt-3 text-lg font-extrabold tracking-tight text-[#10261f]">
                        {{ activeContact.name }}
                    </h2>
                    <p v-if="activeContact.job_title || activeContact.company" class="mt-0.5 text-xs font-medium text-[#64748b]">
                        {{ [activeContact.job_title, activeContact.company].filter(Boolean).join(' · ') }}
                    </p>
                </div>

                <!-- Primary Email & Phone Prompt Triggers -->
                <div class="grid grid-cols-2 gap-3">
                    <button
                        type="button"
                        :disabled="!activeContact.email"
                        class="py-2.5 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center justify-center gap-2 transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                        :class="reachPromptMode === 'email'
                            ? 'bg-[#10261f] text-white shadow-[0_4px_12px_rgba(16,38,31,0.14)]'
                            : 'bg-[#f8fafc] hover:bg-[#f1f5f9] text-[#10261f]'"
                        @click="reachPromptMode = 'email'"
                    >
                        <el-icon :size="15"><Message /></el-icon>
                        <span>Email</span>
                    </button>

                    <button
                        type="button"
                        :disabled="!activeContact.phone"
                        class="py-2.5 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center justify-center gap-2 transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                        :class="reachPromptMode === 'phone'
                            ? 'bg-[#10261f] text-white shadow-[0_4px_12px_rgba(16,38,31,0.14)]'
                            : 'bg-[#f8fafc] hover:bg-[#f1f5f9] text-[#10261f]'"
                        @click="reachPromptMode = 'phone'"
                    >
                        <el-icon :size="15"><PhoneFilled /></el-icon>
                        <span>Call</span>
                    </button>
                </div>

                <!-- Interactive Email or Phone Prompt -->
                <div v-if="reachPromptMode" class="rounded-xl bg-[#f8fafc] p-4 flex flex-col gap-3">
                    <div class="flex items-center gap-2 text-xs text-[#334155]">
                        <el-icon :size="15" class="text-[#10261f] shrink-0">
                            <component :is="reachPromptMode === 'email' ? Message : PhoneFilled" />
                        </el-icon>
                        <span class="truncate">
                            {{ reachPromptMode === 'email' ? 'Email' : 'Call' }}
                            <strong class="text-[#10261f]">{{ activeContact.name }}</strong>:
                            <span class="font-mono font-semibold text-[#10261f]">
                                {{ reachPromptMode === 'email' ? activeContact.email : activeContact.phone }}
                            </span>
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            class="flex-1 py-2 px-3 rounded-lg bg-[#10261f] hover:bg-[#18382c] text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition cursor-pointer"
                            @click="reachPromptMode === 'email' ? triggerEmail(activeContact) : triggerCall(activeContact)"
                        >
                            <el-icon :size="14">
                                <component :is="reachPromptMode === 'email' ? Message : PhoneFilled" />
                            </el-icon>
                            <span>{{ reachPromptMode === 'email' ? 'Send Email' : 'Call Now' }}</span>
                        </button>

                        <button
                            type="button"
                            class="py-2 px-3 rounded-lg bg-white hover:bg-[#f1f5f9] text-[#10261f] text-xs font-semibold inline-flex items-center gap-1.5 shadow-[0_1px_2px_rgba(15,23,42,0.05)] transition cursor-pointer"
                            @click="copyValue(reachPromptMode === 'email' ? activeContact.email : activeContact.phone, reachPromptMode)"
                        >
                            <el-icon :size="14">
                                <component :is="copiedField === reachPromptMode ? Check : CopyDocument" />
                            </el-icon>
                            <span>{{ copiedField === reachPromptMode ? 'Copied' : 'Copy' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Clean Contact Fields (No Inner Borders) -->
                <div class="flex flex-col gap-3 pt-1 text-xs">
                    <div v-if="activeContact.email" class="flex items-center justify-between gap-3 py-1">
                        <span class="inline-flex items-center gap-2 text-[#64748b]">
                            <el-icon :size="15"><Message /></el-icon>
                            <span>Email</span>
                        </span>
                        <button
                            type="button"
                            class="font-semibold text-[#10261f] hover:underline truncate cursor-pointer"
                            @click="reachPromptMode = 'email'"
                        >
                            {{ activeContact.email }}
                        </button>
                    </div>

                    <div v-if="activeContact.phone" class="flex items-center justify-between gap-3 py-1">
                        <span class="inline-flex items-center gap-2 text-[#64748b]">
                            <el-icon :size="15"><Phone /></el-icon>
                            <span>Phone</span>
                        </span>
                        <button
                            type="button"
                            class="font-mono font-semibold text-[#10261f] hover:underline cursor-pointer"
                            @click="reachPromptMode = 'phone'"
                        >
                            {{ activeContact.phone }}
                        </button>
                    </div>

                    <div v-if="activeContact.company" class="flex items-center justify-between gap-3 py-1">
                        <span class="inline-flex items-center gap-2 text-[#64748b]">
                            <el-icon :size="15"><OfficeBuilding /></el-icon>
                            <span>Company</span>
                        </span>
                        <span class="font-semibold text-[#10261f] text-right truncate">{{ activeContact.company }}</span>
                    </div>

                    <div v-if="activeContact.address" class="flex items-center justify-between gap-3 py-1">
                        <span class="inline-flex items-center gap-2 text-[#64748b]">
                            <el-icon :size="15"><Location /></el-icon>
                            <span>Address</span>
                        </span>
                        <span class="font-semibold text-[#10261f] text-right truncate">{{ activeContact.address }}</span>
                    </div>

                    <div v-if="activeContact.notes" class="rounded-xl bg-[#f8fafc] p-3.5 text-[#475569] leading-relaxed">
                        {{ activeContact.notes }}
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-[#94a3b8] pt-1">
                        <span>Added {{ formatDate(activeContact.created_at) }}</span>
                        <span>Updated {{ formatDate(activeContact.updated_at) }}</span>
                    </div>
                </div>
            </div>
        </el-dialog>

        <!-- Create Contact Modal -->
        <el-dialog
            v-model="dialogOpen"
            width="480px"
            destroy-on-close
            align-center
            :show-close="false"
            class="cp-modal"
        >
            <template #header>
                <div class="cp-modal__head">
                    <div class="cp-modal__head-icon">
                        <el-icon :size="18"><User /></el-icon>
                    </div>
                    <div class="cp-modal__head-text">
                        <div class="cp-modal__eyebrow">Contacts</div>
                        <div class="cp-modal__title">Create contact</div>
                    </div>
                    <button type="button" class="cp-modal__close" aria-label="Close" @click="dialogOpen = false">
                        <el-icon :size="14"><Close /></el-icon>
                    </button>
                </div>
            </template>

            <div class="cp-modal__body">
                <div class="cp-field">
                    <label class="cp-field__label">Name</label>
                    <el-input v-model="form.name" placeholder="Full name" class="cp-input" :class="{ 'cp-input--error': form.errors.name }" />
                    <span v-if="form.errors.name" class="cp-field__error">{{ form.errors.name }}</span>
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label"><el-icon :size="12"><OfficeBuilding /></el-icon> Company</label>
                        <el-input v-model="form.company" placeholder="Company" class="cp-input" />
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label">Job title</label>
                        <el-input v-model="form.job_title" placeholder="Role or title" class="cp-input" />
                    </div>
                </div>

                <div class="cp-grid">
                    <div class="cp-field">
                        <label class="cp-field__label"><el-icon :size="12"><Message /></el-icon> Email</label>
                        <el-input v-model="form.email" placeholder="name@example.com" class="cp-input" :class="{ 'cp-input--error': form.errors.email }" />
                        <span v-if="form.errors.email" class="cp-field__error">{{ form.errors.email }}</span>
                    </div>
                    <div class="cp-field">
                        <label class="cp-field__label"><el-icon :size="12"><Phone /></el-icon> Phone</label>
                        <el-input v-model="form.phone" placeholder="+256 700 000 000" class="cp-input" :class="{ 'cp-input--error': form.errors.phone }" />
                        <span v-if="form.errors.phone" class="cp-field__error">{{ form.errors.phone }}</span>
                    </div>
                </div>

                <div class="cp-field">
                    <label class="cp-field__label"><el-icon :size="12"><Location /></el-icon> Address</label>
                    <el-input v-model="form.address" placeholder="City, country" class="cp-input" :class="{ 'cp-input--error': form.errors.address }" />
                    <span v-if="form.errors.address" class="cp-field__error">{{ form.errors.address }}</span>
                </div>

                <div class="cp-field">
                    <label class="cp-field__label">Notes</label>
                    <el-input v-model="form.notes" type="textarea" :rows="3" placeholder="Optional notes" class="cp-input" />
                </div>

                <div class="cp-field cp-field--switch">
                    <div class="cp-switch-row">
                        <div class="cp-switch-row__text">
                            <label class="cp-field__label"><el-icon :size="12"><Star /></el-icon> Favorite</label>
                            <span class="cp-field__hint">Pin to top of contacts list.</span>
                        </div>
                        <el-switch v-model="form.is_favorite" />
                    </div>
                </div>
            </div>

            <template #footer>
                <div class="cp-modal__footer">
                    <button type="button" class="cp-btn-outline" @click="dialogOpen = false">Cancel</button>
                    <button type="button" class="cp-btn-primary" :disabled="form.processing" @click="saveContact">
                        <el-icon v-if="!form.processing"><Plus /></el-icon>
                        <span>{{ form.processing ? 'Saving…' : 'Save' }}</span>
                    </button>
                </div>
            </template>
        </el-dialog>
    </MainLayout>
</template>

<style scoped>
/* Remove outer padding between MainLayout wrapper and page content */
:global(main:has(.clp-page)),
:global(.main-content:has(.clp-page)) {
    padding: 0 !important;
    background-color: #ffffff !important;
}

.cp-btn-primary {
    height: 36px;
    padding: 0 16px;
    background: #10261f;
    border: 1px solid transparent;
    color: #ffffff;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: opacity 120ms ease;
}
.cp-btn-primary:hover:not(:disabled) { opacity: 0.9; }
.cp-btn-primary:disabled { opacity: 0.5; cursor: default; }

.cp-btn-outline {
    height: 36px;
    padding: 0 16px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    color: #0f172a;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: background 120ms ease;
}
.cp-btn-outline:hover { background: #f8fafc; }

/* Contact Card Popup */
:deep(.el-dialog.cp-card-modal) {
    background: #ffffff;
    border: none;
    border-radius: 20px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 20px 44px rgba(15, 23, 42, 0.14);
}
:deep(.el-dialog.cp-card-modal .el-dialog__header),
:deep(.el-dialog.cp-card-modal .el-dialog__body),
:deep(.el-dialog.cp-card-modal .el-dialog__footer) {
    padding: 0;
    margin: 0;
}

/* Create Modal styles */
:deep(.el-dialog.cp-modal) {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.1);
}
:deep(.el-dialog.cp-modal .el-dialog__header),
:deep(.el-dialog.cp-modal .el-dialog__body),
:deep(.el-dialog.cp-modal .el-dialog__footer) {
    padding: 0;
    margin: 0;
}

.cp-modal__head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px 24px;
    border-bottom: 1px solid #e2e8f0;
}
.cp-modal__head-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    color: #10261f;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.cp-modal__head-text { flex: 1; min-width: 0; }
.cp-modal__eyebrow {
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b;
}
.cp-modal__title { font-size: 15px; font-weight: 700; color: #10261f; }
.cp-modal__close {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    border: 1px solid transparent;
    background: transparent;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.cp-modal__close:hover { background: #f8fafc; color: #10261f; }

.cp-modal__body {
    padding: 20px 24px;
    display: flex;
    flex-direction: column;
    gap: 14px;
    max-height: 66vh;
    overflow-y: auto;
}
.cp-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
@media (max-width: 639.98px) { .cp-grid { grid-template-columns: 1fr; } }

.cp-field { display: flex; flex-direction: column; }
.cp-field__label {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #10261f;
    margin-bottom: 6px;
}
.cp-field__hint { font-size: 12px; color: #64748b; }
.cp-field__error { font-size: 12px; font-weight: 500; color: #dc2626; margin-top: 4px; }
.cp-input--error :deep(.el-input__wrapper),
.cp-input--error :deep(.el-textarea__inner) {
    box-shadow: 0 0 0 1.5px #dc2626 inset !important;
}
.cp-input :deep(.el-input__wrapper),
.cp-input :deep(.el-textarea__inner) {
    border-radius: 8px;
    box-shadow: 0 0 0 1px #e2e8f0 inset;
}

.cp-field--switch { padding-top: 14px; border-top: 1px solid #f1f5f9; }
.cp-switch-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
.cp-switch-row__text { display: flex; flex-direction: column; gap: 3px; }
.cp-switch-row .cp-field__label { margin-bottom: 0; }

.cp-modal__footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 24px;
    background: #ffffff;
    border-top: 1px solid #e2e8f0;
}
</style>
