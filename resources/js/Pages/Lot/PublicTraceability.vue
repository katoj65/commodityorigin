<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Box, CoffeeCup, Location, Medal, Operation, Sunny } from '@element-plus/icons-vue';

const props = defineProps({ lot: { type: Object, required: true } });
const details = computed(() => [
    { label: 'Coffee type', value: props.lot.coffee_type, icon: CoffeeCup },
    { label: 'Variety', value: props.lot.variety, icon: Sunny },
    { label: 'Origin', value: [props.lot.region, props.lot.origin].filter(Boolean).join(', '), icon: Location },
    { label: 'Harvest', value: props.lot.harvest_year, icon: Sunny },
    { label: 'Processing', value: props.lot.processing_method, icon: Operation },
    { label: 'Grade', value: props.lot.grade, icon: Medal },
    { label: 'Screen size', value: props.lot.screen_size, icon: Box },
    { label: 'Moisture', value: props.lot.moisture !== null ? `${props.lot.moisture}%` : null, icon: Sunny },
    { label: 'Defects', value: props.lot.defects_percentage !== null ? `${props.lot.defects_percentage}%` : null, icon: Box },
    { label: 'Cup score', value: props.lot.cup_score, icon: Medal },
].filter((item) => item.value !== null && item.value !== undefined && item.value !== ''));
</script>

<template>
    <div class="public-traceability-shell">
        <Head title="Coffee Traceability" />
        <main class="public-traceability">
            <header class="public-traceability__header">
                <span><el-icon><Box /></el-icon> Coffee lot traceability</span>
                <h1>{{ lot.name || lot.reference }}</h1>
                <p>{{ lot.reference }}<template v-if="lot.origin"> · {{ lot.origin }}</template></p>
            </header>

            <section class="public-traceability__card" aria-labelledby="trace-details-title">
                <div class="public-traceability__section-heading">
                    <div class="public-traceability__icon"><el-icon><CoffeeCup /></el-icon></div>
                    <div><h2 id="trace-details-title">Coffee details</h2><p>Information recorded for this physical lot</p></div>
                </div>
                <dl class="public-traceability__grid">
                    <div v-for="detail in details" :key="detail.label" class="public-traceability__item">
                        <dt><el-icon><component :is="detail.icon" /></el-icon>{{ detail.label }}</dt>
                        <dd>{{ detail.value }}</dd>
                    </div>
                </dl>
                <div v-if="lot.sensory_notes?.length" class="public-traceability__notes">
                    <span>Sensory notes</span>
                    <p>{{ lot.sensory_notes.join(' · ') }}</p>
                </div>
                <p v-if="!details.length && !lot.sensory_notes?.length" class="public-traceability__empty">No public lot details have been recorded yet.</p>
            </section>

            <footer class="public-traceability__footer">Bean Origin · Public lot information</footer>
        </main>
    </div>
</template>

<style scoped>
.public-traceability-shell { min-height: 100vh; padding: 32px 20px; background: var(--dp-surface, #f7f8f6); }
.public-traceability { display: flex; flex-direction: column; gap: 16px; max-width: 980px; margin: 0 auto; color: var(--dp-on-surface); }
.public-traceability__header { padding: 8px 0 4px; }
.public-traceability__header > span { display: inline-flex; align-items: center; gap: 7px; color: var(--dp-primary); font-size: var(--dp-content-font-size); font-weight: 700; }
.public-traceability__header h1 { margin: 8px 0 4px; color: var(--dp-on-surface); font-size: var(--dp-title-font-size, 1.5rem); font-weight: 750; line-height: 1.25; }
.public-traceability__header p { margin: 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.public-traceability__card { padding: 16px; border: 1px solid var(--dp-outline-variant); border-radius: var(--dp-card-radius); background: var(--dp-surface-container-lowest); }
.public-traceability__section-heading { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
.public-traceability__icon { display: grid; place-items: center; width: 34px; height: 34px; border: 1px solid var(--dp-outline-variant); border-radius: 8px; background: var(--dp-surface-container); color: var(--dp-primary); }
.public-traceability__section-heading h2 { margin: 0; font-size: 1.05rem; }
.public-traceability__section-heading p { margin: 3px 0 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.public-traceability__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 20px; margin: 0; }
.public-traceability__item { display: flex; justify-content: space-between; align-items: center; gap: 14px; min-width: 0; padding: 11px 0; border-bottom: 1px solid var(--dp-outline-variant); }
.public-traceability__item dt { display: inline-flex; align-items: center; gap: 7px; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.public-traceability__item dt :deep(.el-icon) { color: var(--dp-primary); }
.public-traceability__item dd { margin: 0; color: var(--dp-on-surface); font-size: var(--dp-content-font-size); font-weight: 650; text-align: right; overflow-wrap: anywhere; }
.public-traceability__notes { padding-top: 14px; }
.public-traceability__notes span { color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); font-weight: 600; }
.public-traceability__notes p { margin: 5px 0 0; color: var(--dp-on-surface); font-size: var(--dp-content-font-size); }
.public-traceability__empty { margin: 0; color: var(--dp-on-surface-variant); }
.public-traceability__footer { padding: 4px 0 12px; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); text-align: center; }
@media (max-width: 600px) { .public-traceability-shell { padding: 18px 12px; } .public-traceability__grid { grid-template-columns: 1fr; } .public-traceability__item { align-items: flex-start; } }
</style>
