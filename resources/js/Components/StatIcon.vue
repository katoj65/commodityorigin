<script setup>
import { computed } from 'vue';

const props = defineProps({
    icon: { type: String, required: true },
});

const iconClass = computed(() => props.icon.startsWith('bi-') ? props.icon : `bi-${props.icon}`);
</script>

<template>
    <span class="bean-stat-icon" aria-hidden="true">
        <i class="bi" :class="iconClass"></i>
    </span>
</template>

<style scoped>
.bean-stat-icon {
    display: grid;
    width: 28px;
    height: 28px;
    flex: 0 0 28px;
    place-items: center;
    border: 1px solid var(--card-border);
    border-radius: 7px;
    background: var(--dp-secondary-container);
    color: var(--dp-primary);
    font-size: 15px;
}
</style>
