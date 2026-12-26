<script setup>
import { Head } from '@inertiajs/vue3';
import { ArrowRight, Box, Refresh } from '@element-plus/icons-vue';
import MainLayout from '@/Layouts/MainLayout.vue';

defineProps({ trades: { type: Array, default: () => [] } });
function fmt(value) { return Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 2 }); }
</script>

<template>
    <MainLayout title="Coffee Exchange Trades">
        <Head title="My Coffee Exchange trades" />
        <main class="ce-trades">
            <header class="ce-trades__head">
                <div><span class="ce-eyebrow"><el-icon><Refresh /></el-icon> Coffee Exchange</span><h1 class="dp-display-md">My trades</h1><p class="dp-body-md">Signed listing enquiries, reserved quantities, inspections, and deliveries.</p></div>
                <a class="ce-return" :href="route('exchange.index')">Browse listings <el-icon><ArrowRight /></el-icon></a>
            </header>
            <section v-if="trades.length" class="ce-trades__list">
                <article v-for="trade in trades" :key="trade.id" class="ce-trade-card">
                    <div class="ce-trade-card__icon"><el-icon><Box /></el-icon></div>
                    <div class="ce-trade-card__main">
                        <div class="ce-trade-card__top"><strong>{{ trade.listing || trade.lot_code || trade.order_number }}</strong><span class="ce-trade-card__status">{{ trade.status.replaceAll('_', ' ') }}</span></div>
                        <p>{{ trade.order_number }} <span v-if="trade.lot_code">· {{ trade.lot_code }}</span></p>
                        <div class="ce-trade-card__meta"><span>{{ fmt(trade.quantity) }} {{ trade.unit }}</span><span>{{ trade.currency }} {{ fmt(trade.total_amount) }}</span><span>{{ new Date(trade.created_at).toLocaleDateString() }}</span></div>
                    </div>
                    <a class="ce-open" :href="route('exchange.trades.show', trade.id)">Open trade <el-icon><ArrowRight /></el-icon></a>
                </article>
            </section>
            <section v-else class="ce-trades__empty"><el-icon><Box /></el-icon><h2 class="dp-headline-md">No signed trades yet</h2><p class="dp-body-md">Listing enquiries become trades after both parties sign the purchase agreement.</p><a :href="route('exchange.index')">Explore available coffee</a></section>
        </main>
    </MainLayout>
</template>

<style scoped>
.ce-trades { max-width:1180px; margin:0 auto; padding:24px; color:var(--dp-on-surface); }
.ce-trades__head { display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:20px; }
.ce-trades__head h1 { margin:8px 0 4px; }
.ce-trades__head p { margin:0; color:var(--dp-on-surface-variant); }
.ce-eyebrow { display:flex; align-items:center; gap:6px; color:var(--dp-primary); font-size:.75rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em; }
.ce-return,.ce-open { display:inline-flex; align-items:center; gap:7px; color:var(--dp-primary); text-decoration:none; font-size:.8125rem; font-weight:700; }
.ce-trades__list { display:grid; gap:10px; }
.ce-trade-card { display:grid; grid-template-columns:42px minmax(0,1fr) auto; align-items:center; gap:14px; padding:16px; border:1px solid var(--dp-outline-variant); border-radius:11px; background:var(--dp-surface-container-lowest); }
.ce-trade-card__icon { width:40px; height:40px; display:grid; place-items:center; border-radius:9px; background:var(--dp-primary-fixed); color:var(--dp-primary); }
.ce-trade-card__top { display:flex; align-items:center; gap:10px; }
.ce-trade-card__top strong { font-size:.9rem; }
.ce-trade-card__status { padding:4px 8px; border:1px solid var(--dp-outline-variant); border-radius:999px; color:var(--dp-primary); font-size:.6875rem; font-weight:700; text-transform:capitalize; }
.ce-trade-card p { margin:4px 0 8px; color:var(--dp-on-surface-variant); font-size:.75rem; }
.ce-trade-card__meta { display:flex; flex-wrap:wrap; gap:14px; color:var(--dp-on-surface-variant); font-size:.75rem; }
.ce-trades__empty { display:grid; justify-items:center; gap:9px; padding:44px 20px; border:1px solid var(--dp-outline-variant); border-radius:12px; text-align:center; }
.ce-trades__empty>.el-icon { color:var(--dp-primary); font-size:25px; }
.ce-trades__empty h2,.ce-trades__empty p { margin:0; }
.ce-trades__empty p { color:var(--dp-on-surface-variant); }
.ce-trades__empty a { margin-top:4px; color:var(--dp-primary); font-weight:700; }
@media(max-width:680px) { .ce-trades { padding:16px 12px 28px; } .ce-trades__head { align-items:flex-start; flex-direction:column; } .ce-trade-card { grid-template-columns:36px minmax(0,1fr); } .ce-trade-card__icon { width:34px; height:34px; } .ce-open { grid-column:2; } .ce-trade-card__top { align-items:flex-start; flex-direction:column; gap:6px; } }
</style>
