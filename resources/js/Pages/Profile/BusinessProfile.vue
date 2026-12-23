<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import SelectRoleModal from '@/Components/Modals/SelectRoleModal.vue';

const props = defineProps({
    tradingRole: { type: String, default: '' },
    tradingRoles: { type: Array, default: () => [] },
});

const tradingRoleOpen = ref(false);
</script>

<template>
    <MainLayout title="Business Profile">
        <Head title="Business Profile" />
        <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-4 py-2">
            <div>
                <h1 class="text-xl font-bold text-[var(--dp-on-surface)]">Business Profile</h1>
                <p class="mt-1 text-sm text-[var(--dp-on-surface-variant)]">Manage your business identity and trading activity.</p>
            </div>
            <button type="button" class="rounded-md border border-[var(--dp-outline-variant)] px-4 py-2 text-sm font-semibold text-[var(--dp-on-surface)]" @click="tradingRoleOpen = true">
                Change trading activity
            </button>
        </div>
        <SelectRoleModal v-model="tradingRoleOpen" :roles="tradingRoles" :current-role="tradingRole" />
    </MainLayout>
</template>
