<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    tabs: { type: Array, default: () => [] },
    actions: { type: Array, default: () => [] },
    active: { type: String, default: '' },
    label: { type: String, default: 'Page views' },
    actionsLabel: { type: String, default: 'Related actions' },
});
</script>

<template>
    <section class="page-tabs-navigation" :aria-label="label">
        <nav class="page-tabs-list" :aria-label="label">
            <Link
                v-for="tab in tabs"
                :key="tab.id"
                :href="tab.href"
                class="page-tab"
                :class="{ 'is-active': active === tab.id }"
                :aria-current="active === tab.id ? 'page' : undefined"
            >
                <el-icon v-if="tab.icon" class="page-tab__icon" aria-hidden="true"><component :is="tab.icon" /></el-icon>
                <span class="page-tab__label">{{ tab.label }}</span>
                <small v-if="tab.count !== undefined && tab.count !== null">{{ tab.count }}</small>
            </Link>
        </nav>

        <nav v-if="actions.length" class="page-tabs-actions" :aria-label="actionsLabel">
            <Link
                v-for="action in actions"
                :key="action.id"
                :href="action.href"
                class="page-tab-action"
                :class="{ 'is-primary': action.variant === 'primary' }"
            >
                <el-icon v-if="action.icon" aria-hidden="true"><component :is="action.icon" /></el-icon>
                <span>{{ action.label }}</span>
            </Link>
        </nav>
    </section>
</template>

<style scoped>
.page-tabs-navigation { display:flex; min-width:0; align-items:center; gap:8px; padding:4px; border:1px solid var(--dp-outline-variant); border-radius:8px; background:var(--dp-surface-container-low); }
.page-tabs-list { display:flex; flex:0 0 auto; min-width:0; gap:3px; overflow-x:auto; scrollbar-width:none; }
.page-tabs-list::-webkit-scrollbar { display:none; }
.page-tab { display:inline-flex; flex:0 0 auto; min-width:0; align-items:center; justify-content:center; gap:6px; padding:8px 10px; border:1px solid transparent; border-radius:6px; color:var(--dp-on-surface-variant); font-size:12px; font-weight:700; text-decoration:none; white-space:nowrap; transition:background-color .15s ease,border-color .15s ease,color .15s ease; }
.page-tab:hover:not(.is-active) { background:var(--dp-surface-container-lowest); color:var(--dp-on-surface); }
.page-tab:focus-visible,.page-tab-action:focus-visible { outline:2px solid var(--dp-primary); outline-offset:2px; }
.page-tab__icon { flex:0 0 auto; font-size:14px; }
.page-tab__label { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.page-tab small { min-width:22px; padding:3px 6px; border-radius:10px; color:var(--dp-on-surface-variant); background:var(--dp-surface-container); font-size:10px; font-variant-numeric:tabular-nums; line-height:1; text-align:center; }
.page-tab.is-active { border-color:var(--dp-outline-variant); color:var(--dp-primary); background:var(--dp-surface-container-lowest); }
.page-tab.is-active small { color:var(--dp-primary); background:var(--dp-surface-container-low); }
.page-tabs-actions { display:flex; min-width:0; align-items:center; justify-content:flex-end; gap:3px; margin-left:auto; padding-left:7px; border-left:1px solid var(--dp-outline-variant); }
.page-tab-action { display:inline-flex; min-height:32px; align-items:center; justify-content:center; gap:5px; padding:0 8px; border:1px solid transparent; border-radius:5px; color:var(--dp-on-surface-variant); font-size:12px; font-weight:650; text-decoration:none; white-space:nowrap; transition:background-color .15s ease,color .15s ease,border-color .15s ease; }
.page-tab-action:hover { border-color:var(--dp-outline-variant); color:var(--dp-on-surface); background:var(--dp-surface-container-lowest); }
.page-tab-action .el-icon { color:var(--dp-primary); font-size:13px; }
.page-tab-action.is-primary { min-height:32px; padding:0 9px; border-color:var(--dp-primary); color:var(--dp-on-primary); background:var(--dp-primary); font-size:11px; font-weight:700; }
.page-tab-action.is-primary:hover { border-color:var(--dp-primary); color:var(--dp-on-primary); filter:brightness(.94); }
.page-tab-action.is-primary .el-icon { color:inherit; }
@media (max-width:760px) {
    .page-tabs-navigation { align-items:stretch; flex-direction:column; gap:3px; }
    .page-tab { min-width:max-content; padding-right:9px; padding-left:9px; font-size:11px; }
    .page-tabs-actions { display:grid; grid-template-columns:repeat(auto-fit,minmax(90px,1fr)); justify-content:stretch; gap:4px; margin:0; padding:5px 0 0; border-top:1px solid var(--dp-outline-variant); border-left:0; }
    .page-tab-action { min-width:0; min-height:31px; font-size:10px; }
}
</style>
