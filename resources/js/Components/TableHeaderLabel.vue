<script setup>
defineProps({
    icon: { type: String, required: true },
    label: { type: String, required: true },
});
</script>

<template>
    <span class="table-header-label">
        <i class="bi" :class="icon" aria-hidden="true"></i>
        <span>{{ label }}</span>
    </span>
</template>

<style scoped>
.table-header-label {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    color: inherit;
    font: 700 13px/1.3 var(--dp-font-sans, 'Manrope', system-ui, sans-serif);
}

.table-header-label > i {
    color: var(--dp-primary, #145c42);
    font-size: 15px;
    line-height: 1;
}
</style>
