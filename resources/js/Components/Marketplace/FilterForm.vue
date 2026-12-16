<script setup>
import { Refresh, Search } from '@element-plus/icons-vue';

const props = defineProps({
    applyLabel: { type: String, default: 'Apply' },
    clearLabel: { type: String, default: 'Clear' },
    variant: { type: String, default: 'default' },
});

defineEmits(['submit', 'clear']);
</script>

<template>
    <form class="market-filter-form" :class="`market-filter-form--${props.variant}`" @submit.prevent="$emit('submit')">
        <slot />
        <el-button class="filter-form__apply" type="primary" native-type="submit">
            <el-icon><Search /></el-icon>{{ applyLabel }}
        </el-button>
        <el-button class="filter-form__clear" native-type="button" @click="$emit('clear')">
            <el-icon><Refresh /></el-icon>{{ clearLabel }}
        </el-button>
        <slot name="actions" />
    </form>
</template>

<style>
.market-filter-form { min-width: 0; }
.market-filter-form .filter-form__apply,
.market-filter-form .filter-form__clear { min-height: 36px; margin: 0; border-radius: var(--dp-card-radius); font-family: var(--dp-font-sans); font-size: 12px; font-weight: 650; }
.market-filter-form .filter-form__clear { border-color: var(--dp-outline-variant); color: var(--dp-on-surface); background: var(--dp-surface-container-lowest); }
.market-filter-form--table { display: grid; box-sizing: border-box; width: 100%; max-width: 100%; min-width: 0; grid-template-columns: minmax(0,1.5fr) minmax(120px,.85fr) minmax(130px,.9fr) minmax(100px,.7fr) repeat(3,max-content); align-items: end; gap: 8px; margin: 0; padding: 12px; border: 0; border-bottom: 1px solid var(--dp-outline-variant); border-radius: 0; background: var(--dp-surface-container-low); }
.market-filter-form--table > label { display: grid; min-width: 0; gap: 4px; color: var(--dp-on-surface-variant); font-size: 10px; font-weight: 650; }
.market-filter-form--table .el-input,.market-filter-form--table .el-select { width: 100%; min-width: 0; height: 36px !important; }
.market-filter-form--table .el-input__wrapper,.market-filter-form--table .el-select__wrapper { box-sizing: border-box !important; height: 36px !important; min-height: 36px !important; padding: 0 9px !important; border: 1px solid var(--dp-outline-variant) !important; border-radius: var(--dp-card-radius) !important; background: var(--dp-surface-container-lowest) !important; box-shadow: none !important; }
.market-filter-form--table .el-input__wrapper.is-focus,.market-filter-form--table .el-select__wrapper.is-focused { border-color: var(--dp-primary) !important; box-shadow: 0 0 0 1px var(--dp-primary) inset !important; }
.market-filter-form--table .el-input__inner,.market-filter-form--table .el-select__selected-item,.market-filter-form--table .el-select__placeholder { box-sizing: border-box; height: 34px !important; color: var(--dp-on-surface) !important; font-family: var(--dp-font-sans) !important; font-size: 12px !important; line-height: 34px !important; }
.market-filter-form--table .el-input__inner::placeholder,.market-filter-form--table .el-select__placeholder { color: var(--dp-on-surface-variant) !important; opacity: 1; }
.market-filter-form--table .el-input__prefix,.market-filter-form--table .el-input__suffix,.market-filter-form--table .el-select__caret { color: var(--dp-on-surface-variant) !important; }
.market-filter-form--table .filter-form__apply,.market-filter-form--table .filter-form__clear,.market-filter-form--table .offers-more-filters { box-sizing: border-box; width: auto; min-width: 80px; height: 36px; min-height: 36px; padding: 0 9px; border-radius: var(--dp-card-radius); font-family: var(--dp-font-sans); font-size: 12px; font-weight: 650; white-space: nowrap; }
.market-filter-form--table .filter-form__clear,.market-filter-form--table .offers-more-filters { border-color: var(--dp-outline-variant); color: var(--dp-on-surface); background: var(--dp-surface-container-lowest); }
.market-filter-form--table .offers-more-filters { color: var(--dp-primary); }
@media (max-width: 1160px) {
    .market-filter-form--table { grid-template-columns: repeat(4,minmax(0,1fr)); }
    .market-filter-form--table .market-filter-search { grid-column: span 2; }
    .market-filter-form--table .filter-form__apply,.market-filter-form--table .filter-form__clear,.market-filter-form--table .offers-more-filters { width: 100%; min-width: 0; }
}
@media (max-width: 760px) {
    .market-filter-form--table { grid-template-columns: repeat(2,minmax(0,1fr)); }
    .market-filter-form--table .market-filter-search { grid-column: 1 / -1; }
}
</style>
