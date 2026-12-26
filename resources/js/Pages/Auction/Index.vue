<script setup>
import { Link } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { Trophy } from '@element-plus/icons-vue';

defineProps({
    auctions: { type: Object, default: () => ({ data: [], links: [], meta: {} }) },
});

function formatDate(value) {
    return value ? new Date(value).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' }) : '—';
}

function formatMoney(value, currency) {
    return value === null || value === undefined ? '—' : `${currency} ${Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}
</script>

<template>
    <MainLayout title="Coffee Auctions">
        <main class="auction-index">
            <header class="auction-heading">
                <div><span class="auction-eyebrow">Coffee Exchange</span><h1>Coffee auctions</h1><p>Review scheduled and live auctions, then bid on the physical coffee that fits your needs.</p></div>
            </header>

            <section class="auction-table-card">
                <div class="auction-table-head"><div><h2>Available auctions</h2><p>{{ auctions.meta?.total || 0 }} published auction{{ auctions.meta?.total === 1 ? '' : 's' }}</p></div></div>
                <div v-if="auctions.data?.length" class="auction-table-wrap">
                    <table class="auction-table">
                        <thead><tr><th>Auction / lot</th><th>Coffee</th><th>Quantity</th><th>Starting price</th><th>Highest bid</th><th>Seller</th><th>Schedule</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            <tr v-for="auction in auctions.data" :key="auction.id">
                                <td><strong>{{ auction.auction_reference }}</strong><small>{{ auction.lot?.lot_number || 'Lot reference unavailable' }}</small></td>
                                <td><strong>{{ auction.lot?.variety || auction.type || 'Coffee' }}</strong><small>{{ [auction.lot?.grade, auction.lot?.origin, auction.lot?.process].filter(Boolean).join(' · ') || 'Details not recorded' }}</small></td>
                                <td>{{ Number(auction.quantity).toLocaleString() }} {{ auction.unit }}</td>
                                <td>{{ formatMoney(auction.price_per_kg, auction.currency) }} / {{ auction.unit }}</td>
                                <td>{{ auction.highest_bid !== null ? `${formatMoney(auction.highest_bid, auction.currency)} / ${auction.unit}` : 'No bids' }}<small>{{ auction.valid_bid_count }} bid{{ auction.valid_bid_count === 1 ? '' : 's' }}</small></td>
                                <td>{{ auction.seller?.name || 'Seller unavailable' }}</td>
                                <td><span>Opens {{ formatDate(auction.opens_at) }}</span><small>Closes {{ formatDate(auction.closes_at) }}</small></td>
                                <td><el-tag size="small" effect="plain">{{ auction.status === 'closing' ? 'Closing' : auction.status }}</el-tag></td>
                                <td><Link :href="route('auction.show', auction.id)" class="auction-link">View auction</Link></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="auction-empty"><el-icon><Trophy /></el-icon><div><strong>No auctions available</strong><span>Published auctions will appear here when they are scheduled or open for bidding.</span></div></div>
                <nav v-if="auctions.links?.length > 3" class="auction-pagination" aria-label="Auction pages">
                    <Link v-for="link in auctions.links" :key="link.label" :href="link.url || '#'" class="auction-page-link" :class="{ 'is-current': link.active, 'is-disabled': !link.url }" v-html="link.label" />
                </nav>
            </section>
        </main>
    </MainLayout>
</template>

<style scoped>
.auction-index { display:flex; flex-direction:column; gap:16px; color:var(--dp-on-surface); font-family:var(--dp-font-sans); }
.auction-heading h1 { margin:3px 0 0; font-size:1.45rem; font-weight:750; }
.auction-heading p,.auction-table-head p { margin:4px 0 0; color:var(--dp-on-surface-variant); font-size:var(--dp-content-font-size); }
.auction-eyebrow { color:var(--dp-on-surface-variant); font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; }
.auction-table-card { overflow:hidden; border:1px solid var(--dp-outline-variant); border-radius:var(--dp-card-radius); background:var(--dp-surface-container-lowest); }
.auction-table-head { display:flex; justify-content:space-between; padding:14px 16px; border-bottom:1px solid var(--dp-outline-variant); }
.auction-table-head h2 { margin:0; font-size:1rem; font-weight:700; }
.auction-table-wrap { width:100%; overflow-x:auto; }
.auction-table { width:100%; border-collapse:collapse; font-size:var(--dp-content-font-size); }
.auction-table th,.auction-table td { padding:10px 12px; border-bottom:1px solid var(--dp-outline-variant); text-align:left; vertical-align:middle; }
.auction-table th { color:var(--dp-on-surface-variant); font-size:11px; font-weight:700; white-space:nowrap; background:var(--dp-surface-container-low); }
.auction-table td { color:var(--dp-on-surface); }
.auction-table td strong,.auction-table td small { display:block; }
.auction-table td strong { font-weight:650; }
.auction-table td small { margin-top:3px; color:var(--dp-on-surface-variant); font-size:11px; }
.auction-link { color:var(--dp-primary); font-weight:650; text-decoration:none; white-space:nowrap; }
.auction-link:hover { text-decoration:underline; }
.auction-empty { display:flex; align-items:center; gap:11px; padding:24px 16px; color:var(--dp-on-surface-variant); }
.auction-empty > .el-icon { color:var(--dp-primary); font-size:20px; }
.auction-empty div { display:flex; flex-direction:column; gap:3px; }
.auction-empty strong { color:var(--dp-on-surface); }
.auction-empty span { font-size:var(--dp-content-font-size); }
.auction-pagination { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:5px; padding:12px 16px; }
.auction-page-link { min-width:30px; padding:5px 8px; border:1px solid var(--dp-outline-variant); border-radius:6px; color:var(--dp-on-surface); font-size:12px; text-align:center; text-decoration:none; }
.auction-page-link.is-current { background:var(--dp-primary); border-color:var(--dp-primary); color:var(--dp-on-primary); }
.auction-page-link.is-disabled { opacity:.45; pointer-events:none; }
@media (max-width:800px) { .auction-table th:nth-child(5),.auction-table td:nth-child(5),.auction-table th:nth-child(6),.auction-table td:nth-child(6) { display:none; } }
</style>
