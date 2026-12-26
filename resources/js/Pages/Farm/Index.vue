<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { ElMessage } from 'element-plus';
import { ArrowUp, CircleCheck, CircleClose, Clock, Close, Grid, Location, MapLocation, Search, TopRight, View } from '@element-plus/icons-vue';

const search = ref('');
const statusFilter = ref('all');
const statusFilters = [
    { label: 'All farms', value: 'all', icon: Grid },
    { label: 'Active', value: 'active', icon: CircleCheck },
    { label: 'In review', value: 'pending review', icon: Clock },
    { label: 'Inactive', value: 'inactive', icon: CircleClose },
];

const farms = [
    {
        id: 'FARM-UG-0241',
        name: 'Sipi Ridge Farm',
        farmer: 'Sarah Namutebi',
        district: 'Kapchorwa',
        subCounty: 'Sipi',
        coffee: 'Arabica',
        varieties: 'SL14, SL28',
        coffeeArea: '3.2 ha',
        totalArea: '4.8 ha',
        altitude: '2,050 m',
        status: 'Active',
    },
    {
        id: 'FARM-UG-0236',
        name: 'Kibinge Coffee Garden',
        farmer: 'Peter Ssemanda',
        district: 'Bukomansimbi',
        subCounty: 'Kibinge',
        coffee: 'Robusta',
        varieties: 'Nganda',
        coffeeArea: '2.4 ha',
        totalArea: '3.1 ha',
        altitude: '1,220 m',
        status: 'Active',
    },
    {
        id: 'FARM-UG-0218',
        name: 'Budadiri Hillside',
        farmer: 'Miriam Wekesa',
        district: 'Sironko',
        subCounty: 'Budadiri',
        coffee: 'Arabica',
        varieties: 'SL14',
        coffeeArea: '1.8 ha',
        totalArea: '2.6 ha',
        altitude: '1,840 m',
        status: 'Pending review',
    },
    {
        id: 'FARM-UG-0197',
        name: 'Mubende Central Farm',
        farmer: 'Joseph Kato',
        district: 'Mubende',
        subCounty: 'Kassanda',
        coffee: 'Robusta',
        varieties: 'Erecta, Nganda',
        coffeeArea: '5.5 ha',
        totalArea: '7.0 ha',
        altitude: '1,260 m',
        status: 'Active',
    },
    {
        id: 'FARM-UG-0179',
        name: 'Rwenzori View Plot',
        farmer: 'Grace Masika',
        district: 'Kasese',
        subCounty: 'Kyondo',
        coffee: 'Arabica',
        varieties: 'SL28, Nyasaland',
        coffeeArea: '2.1 ha',
        totalArea: '3.4 ha',
        altitude: '1,920 m',
        status: 'Active',
    },
    {
        id: 'FARM-UG-0154',
        name: 'Luwero Family Farm',
        farmer: 'Daniel Ssekyewa',
        district: 'Luwero',
        subCounty: 'Wobulenzi',
        coffee: 'Robusta',
        varieties: 'Nganda',
        coffeeArea: '1.6 ha',
        totalArea: '2.2 ha',
        altitude: '1,180 m',
        status: 'Inactive',
    },
];

const filteredFarms = computed(() => {
    const query = search.value.trim().toLowerCase();

    return farms.filter((farm) => {
        const matchesSearch = !query || [
            farm.name,
            farm.id,
            farm.farmer,
            farm.district,
            farm.subCounty,
            farm.coffee,
            farm.varieties,
        ].join(' ').toLowerCase().includes(query);
        const matchesStatus = statusFilter.value === 'all'
            || farm.status.toLowerCase() === statusFilter.value;

        return matchesSearch && matchesStatus;
    });
});

function showSampleNotice() {
    ElMessage.info('This is a sample farm record for page preview.');
}

function clearSearch() {
    search.value = '';
}
</script>

<template>
    <MainLayout title="Farms">
        <Head title="Farms" />

        <div class="farm-directory">
            <header class="farm-directory__header">
                <div class="farm-directory__heading">
                    <h1 class="farm-directory__title">Farm directory</h1>
                    <p class="farm-directory__subtitle">Explore coffee farms, their origins, and the people who grow them.</p>
                </div>
                <div class="farm-directory__header-meta">
                    <span class="farm-directory__origin-mark"><el-icon><MapLocation /></el-icon></span>
                    <span><strong>Uganda origins</strong><small>Illustrative directory</small></span>
                    <span class="farm-directory__sample-tag">DEMO DATA</span>
                </div>
            </header>

            <section class="farm-search" aria-label="Search and filter farms">
                <div class="farm-search__topline">
                    <div>
                        <h2>Find a farm</h2>
                        <p>Search by name, farmer, location, or coffee variety.</p>
                    </div>
                    <div class="farm-search__count"><strong>{{ filteredFarms.length }}</strong><span>of {{ farms.length }} farms</span></div>
                </div>

                <div class="farm-search__controls">
                    <div class="farm-search__input-wrap" role="search">
                        <el-icon class="farm-search__icon"><Search /></el-icon>
                        <input v-model="search" type="search" aria-label="Search farms" placeholder="Search by farm, farmer, district, or coffee type" autocomplete="off">
                        <button v-if="search" type="button" class="farm-search__clear" aria-label="Clear search" @click="clearSearch">
                            <el-icon><Close /></el-icon>
                        </button>
                    </div>

                    <div class="farm-search__filters" role="group" aria-label="Filter by farm status">
                        <button
                            v-for="filter in statusFilters"
                            :key="filter.value"
                            type="button"
                            class="farm-search__filter"
                            :class="{ 'farm-search__filter--active': statusFilter === filter.value }"
                            :aria-pressed="statusFilter === filter.value"
                            @click="statusFilter = filter.value"
                        >
                            <el-icon><component :is="filter.icon" /></el-icon>
                            {{ filter.label }}
                        </button>
                    </div>
                </div>
            </section>

            <div v-if="filteredFarms.length" class="farm-directory__grid">
                <article v-for="farm in filteredFarms" :key="farm.id" class="farm-card">
                    <div class="farm-card__header">
                        <span class="farm-card__avatar">{{ farm.name.slice(0, 1) }}</span>
                        <div class="farm-card__identity">
                            <span class="farm-card__code">{{ farm.id }}</span>
                            <h3 class="farm-card__name">{{ farm.name }}</h3>
                            <p class="farm-card__farmer">{{ farm.farmer }}</p>
                        </div>
                        <span class="farm-card__status" :class="`farm-card__status--${farm.status === 'Active' ? 'active' : farm.status === 'Inactive' ? 'inactive' : 'pending'}`">
                            <span class="farm-card__status-dot" />{{ farm.status }}
                        </span>
                    </div>

                    <div class="farm-card__location">
                        <el-icon><Location /></el-icon>
                        <span>{{ farm.subCounty }}, {{ farm.district }}</span>
                        <el-icon class="farm-card__direction"><TopRight /></el-icon>
                    </div>

                    <div class="farm-card__details">
                        <div class="farm-card__detail">
                            <span class="farm-card__detail-label">Coffee type</span>
                            <strong><span class="farm-card__coffee-dot" />{{ farm.coffee }}</strong>
                        </div>
                        <div class="farm-card__detail">
                            <span class="farm-card__detail-label">Varieties</span>
                            <strong>{{ farm.varieties }}</strong>
                        </div>
                        <div class="farm-card__detail">
                            <span class="farm-card__detail-label">Coffee area</span>
                            <strong>{{ farm.coffeeArea }}</strong>
                        </div>
                        <div class="farm-card__detail">
                            <span class="farm-card__detail-label">Total area</span>
                            <strong>{{ farm.totalArea }}</strong>
                        </div>
                    </div>

                    <footer class="farm-card__footer">
                        <span class="farm-card__altitude"><el-icon><ArrowUp /></el-icon>{{ farm.altitude }} elevation</span>
                        <button type="button" class="farm-card__view" @click="showSampleNotice">
                            View record
                            <el-icon><View /></el-icon>
                        </button>
                    </footer>
                </article>
            </div>

            <div v-else class="farm-directory__empty">
                <el-icon><Search /></el-icon>
                <strong>No farms found</strong>
                <span>Try a different search or status filter.</span>
            </div>
        </div>
    </MainLayout>
</template>

<style scoped>
.farm-directory {
    box-sizing: border-box;
    width: calc(100% + 64px);
    margin: -24px -32px;
    padding: 8px 32px 36px;
    display: flex;
    flex-direction: column;
    gap: 18px;
    color: var(--dp-on-surface);
    font-family: var(--dp-font-sans);
}

.farm-directory__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    padding: 4px 2px 2px;
}

.farm-directory__title {
    margin: 0;
    color: var(--dp-on-surface);
    font-size: clamp(25px, 2.2vw, 31px);
    font-weight: 780;
    letter-spacing: -.045em;
    line-height: 1.15;
}

.farm-directory__subtitle {
    margin: 7px 0 0;
    color: var(--dp-on-surface-variant);
    font-size: 14px;
    line-height: 1.5;
}

.farm-directory__header-meta {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border: 1px solid var(--dp-outline-variant);
    border-radius: var(--dp-card-radius);
    background: var(--dp-surface-container-lowest);
}

.farm-directory__origin-mark {
    display: grid;
    width: 34px;
    height: 34px;
    place-items: center;
    border-radius: 5px;
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
}

.farm-directory__origin-mark :deep(.el-icon) { font-size: 18px; }
.farm-directory__header-meta > span:nth-child(2) { display: flex; flex-direction: column; gap: 3px; }
.farm-directory__header-meta strong { color: var(--dp-on-surface); font-size: 12px; }
.farm-directory__header-meta small { color: var(--dp-on-surface-variant); font-size: 11px; }

.farm-directory__sample-tag {
    align-self: flex-start;
    margin-left: 5px;
    padding: 4px 6px;
    border: 1px solid var(--dp-outline-variant);
    border-radius: 4px;
    color: var(--dp-on-surface-variant);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .07em;
    white-space: nowrap;
}

.farm-search {
    padding: 17px 18px 14px;
    border: 1px solid var(--dp-outline-variant);
    border-radius: var(--dp-card-radius);
    background: var(--dp-surface-container-lowest);
}

.farm-search__topline {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 14px;
}

.farm-search__topline h2 {
    margin: 0;
    color: var(--dp-on-surface);
    font-size: 15px;
    font-weight: 750;
    letter-spacing: -.01em;
}

.farm-search__topline p {
    margin: 4px 0 0;
    color: var(--dp-on-surface-variant);
    font-size: 12px;
}

.farm-search__count {
    display: flex;
    align-items: baseline;
    gap: 5px;
    color: var(--dp-on-surface-variant);
    font-size: 12px;
    white-space: nowrap;
}

.farm-search__count strong {
    color: var(--dp-on-surface);
    font-family: var(--dp-font-mono);
    font-size: 14px;
}

.farm-search__controls {
    display: flex;
    align-items: center;
    gap: 14px;
}

.farm-search__input-wrap {
    box-sizing: border-box;
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    min-width: 200px;
    height: 42px;
    padding: 0 10px 0 13px;
    border: 1px solid var(--dp-outline-variant);
    border-radius: var(--dp-card-radius);
    background: var(--dp-surface-container-lowest);
    color: var(--dp-on-surface-variant);
    transition: border-color .16s ease, background .16s ease;
}

.farm-search__input-wrap:focus-within {
    border-color: var(--dp-primary);
    background: var(--dp-surface);
    outline: none;
}

.farm-search__input-wrap:focus-within .farm-search__icon { color: var(--dp-primary); }

.farm-search__icon { flex: 0 0 auto; font-size: 16px; }

.farm-search__input-wrap input {
    width: 100%;
    min-width: 0;
    height: 100%;
    border: 0;
    outline: 0;
    background: transparent;
    color: var(--dp-on-surface);
    font: inherit;
    font-size: 13px;
    line-height: 1.4;
}

.farm-search__input-wrap input[type="search"]:focus,
.farm-search__input-wrap input[type="search"]:focus-visible {
    border-color: transparent !important;
    outline: none !important;
    box-shadow: none !important;
    --tw-ring-color: transparent !important;
    --tw-ring-shadow: 0 0 #0000 !important;
    --tw-ring-offset-shadow: 0 0 #0000 !important;
}

.farm-search__input-wrap input::placeholder {
    color: var(--dp-on-surface-variant);
    opacity: .78;
}

.farm-search__input-wrap input::-webkit-search-cancel-button { display: none; }

.farm-search__clear {
    display: grid;
    flex: 0 0 auto;
    width: 24px;
    height: 24px;
    place-items: center;
    border: 0;
    border-radius: 4px;
    background: transparent;
    color: var(--dp-on-surface-variant);
    cursor: pointer;
}

.farm-search__clear:hover { background: var(--dp-surface-container-low); color: var(--dp-on-surface); }

.farm-search__filters {
    display: flex;
    align-items: center;
    gap: 5px;
    flex: 0 0 auto;
}

.farm-search__filter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 36px;
    padding: 0 11px;
    gap: 7px;
    border: 1px solid transparent;
    border-radius: 5px;
    background: transparent;
    color: var(--dp-on-surface-variant);
    cursor: pointer;
    font: inherit;
    font-size: 11px;
    font-weight: 650;
    transition: background .16s ease, color .16s ease, border-color .16s ease;
}

.farm-search__filter:hover {
    border-color: var(--dp-outline-variant);
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface);
}

.farm-search__filter :deep(.el-icon) { font-size: 13px; }

.farm-search__filter--active,
.farm-search__filter--active:hover {
    border-color: var(--dp-primary);
    background: var(--dp-primary);
    color: var(--dp-on-primary);
}

.farm-directory__grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.farm-card {
    position: relative;
    min-width: 0;
    padding: 16px;
    overflow: hidden;
    border: 1px solid var(--dp-outline-variant);
    border-radius: var(--dp-card-radius);
    background: var(--dp-surface-container-lowest);
    transition: border-color .16s ease, background .16s ease;
}

.farm-card:hover {
    border-color: var(--dp-outline);
    background: var(--dp-surface);
}

.farm-card__header {
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

.farm-card__avatar {
    display: grid;
    flex: 0 0 auto;
    width: 38px;
    height: 38px;
    place-items: center;
    border: 1px solid var(--dp-outline-variant);
    border-radius: 5px;
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface);
    font-size: 16px;
    font-weight: 800;
    letter-spacing: -.04em;
}

.farm-card__identity { flex: 1; min-width: 0; }

.farm-card__code {
    display: block;
    margin-bottom: 4px;
    color: var(--dp-on-surface-variant);
    font-family: var(--dp-font-mono);
    font-size: 10px;
    letter-spacing: .015em;
}

.farm-card__name {
    overflow: hidden;
    margin: 0;
    color: var(--dp-on-surface);
    font-size: 16px;
    font-weight: 750;
    letter-spacing: -.025em;
    line-height: 1.35;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.farm-card__farmer {
    overflow: hidden;
    margin: 3px 0 0;
    color: var(--dp-on-surface-variant);
    font-size: 12px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.farm-card__status {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    flex: 0 0 auto;
    margin-top: 1px;
    padding: 4px 7px;
    border: 1px solid var(--dp-outline-variant);
    border-radius: 4px;
    color: var(--dp-on-surface-variant);
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.farm-card__status-dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: var(--dp-on-surface-variant);
}

.farm-card__status--active { border-color: var(--dp-secondary-fixed); background: var(--dp-secondary-container); color: var(--dp-on-secondary-container); }
.farm-card__status--active .farm-card__status-dot { background: var(--dp-secondary); }
.farm-card__status--pending { border-color: var(--warning-amber); background: color-mix(in srgb, var(--warning-amber) 10%, white); color: var(--dp-on-surface); }
.farm-card__status--pending .farm-card__status-dot { background: var(--warning-amber); }
.farm-card__status--inactive { background: var(--dp-surface-container-low); }
.farm-card__status--inactive .farm-card__status-dot { background: var(--dp-outline); }

.farm-card__location {
    display: flex;
    align-items: center;
    gap: 6px;
    min-width: 0;
    margin-top: 13px;
    padding: 8px 9px;
    border-radius: 4px;
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface-variant);
    font-size: 12px;
}

.farm-card__location > span:nth-child(2) { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.farm-card__direction { margin-left: auto; font-size: 13px; }
.farm-card__location :deep(.el-icon) { flex: 0 0 auto; }

.farm-card__details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 11px 14px;
    padding: 13px 1px 12px;
    border-bottom: 1px solid var(--dp-outline-variant);
}

.farm-card__detail { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
.farm-card__detail-label { color: var(--dp-on-surface-variant); font-size: 11px; letter-spacing: .025em; }

.farm-card__detail strong {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    overflow: hidden;
    color: var(--dp-on-surface);
    font-size: 12px;
    font-weight: 700;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.farm-card__coffee-dot { width: 6px; height: 6px; flex: 0 0 auto; border-radius: 50%; background: var(--dp-secondary); }

.farm-card__footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-top: 10px;
}

.farm-card__altitude {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: var(--dp-on-surface-variant);
    font-size: 11px;
}

.farm-card__altitude :deep(.el-icon) { font-size: 13px; }

.farm-card__view {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 7px;
    border: 1px solid transparent;
    border-radius: 4px;
    background: transparent;
    color: var(--dp-on-surface);
    cursor: pointer;
    font: inherit;
    font-size: 11px;
    font-weight: 700;
}

.farm-card__view:hover { border-color: var(--dp-outline-variant); background: var(--dp-surface-container-low); }
.farm-card__view :deep(.el-icon) { font-size: 12px; }

.farm-directory__empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 52px 16px;
    border: 1px dashed var(--dp-outline-variant);
    border-radius: var(--dp-card-radius);
    background: var(--dp-surface-container-lowest);
    color: var(--dp-on-surface-variant);
    font-size: 12px;
}

.farm-directory__empty :deep(.el-icon) { font-size: 21px; }
.farm-directory__empty strong { color: var(--dp-on-surface); font-size: 14px; }

@media (max-width: 1279.98px) {
    .farm-directory { width: calc(100% + 24px); margin: -16px -12px; padding: 8px 12px 24px; }
}

@media (max-width: 1023.98px) {
    .farm-directory__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .farm-search__controls { align-items: flex-start; flex-direction: column; }
    .farm-search__input-wrap { width: 100%; }
}

@media (max-width: 767.98px) {
    .farm-directory { width: calc(100% + 16px); margin: -12px -8px; padding: 8px 8px 20px; gap: 14px; }
    .farm-directory__header { align-items: flex-start; flex-direction: column; gap: 12px; }
    .farm-directory__header-meta { align-self: stretch; }
    .farm-directory__sample-tag { margin-left: auto; }
    .farm-search { padding: 14px 12px 12px; }
    .farm-search__filters { width: 100%; overflow-x: auto; padding-bottom: 2px; }
    .farm-search__filter { flex: 0 0 auto; }
    .farm-directory__grid { grid-template-columns: 1fr; gap: 9px; }
}

@media (max-width: 479.98px) {
    .farm-directory { width: calc(100% + 12px); margin: -10px -6px; padding: 6px 6px 16px; }
    .farm-directory__title { font-size: 24px; }
    .farm-search__topline { align-items: flex-start; }
    .farm-search__count { padding-top: 2px; }
}
</style>
