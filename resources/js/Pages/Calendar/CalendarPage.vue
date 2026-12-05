<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import CreateEventModal from '@/Components/Modals/CreateEventModal.vue';
import CreateTaskModal from '@/Components/Modals/CreateTaskModal.vue';
import {
    Plus, Delete, Check,
    ArrowLeft, ArrowRight,
} from '@element-plus/icons-vue';

const props = defineProps({
    events: { type: Array, default: () => [] },
    tasks: { type: Array, default: () => [] },
});

function todayStr() {
    return new Date().toISOString().slice(0, 10);
}

const activeDate = ref(new Date());
const selectedDay = ref(todayStr());
const calendarRef = ref(null);
const viewMode = ref('month');

function shortDate(dateStr) {
    return new Date(`${dateStr}T00:00:00`).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}

function fullDate(dateStr) {
    return new Date(`${dateStr}T00:00:00`).toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' });
}

const eventsByDay = computed(() => {
    const map = {};
    for (const e of props.events) {
        (map[e.event_date] ??= []).push(e);
    }
    return map;
});

function selectDay(day) {
    selectedDay.value = day;
}

function jumpToDay(day) {
    selectedDay.value = day;
    activeDate.value = new Date(`${day}T00:00:00`);
}

const sortedEvents = computed(() => [...props.events].sort((a, b) => a.event_date.localeCompare(b.event_date)));

/* Events falling within the currently active month for the Agenda view */
const activeMonthEvents = computed(() => {
    const year = activeDate.value.getFullYear();
    const month = String(activeDate.value.getMonth() + 1).padStart(2, '0');
    const prefix = `${year}-${month}`;
    return sortedEvents.value.filter((e) => e.event_date.startsWith(prefix));
});

/* Selected-day inspector */
const selectedDayEvents = computed(() => (eventsByDay.value[selectedDay.value] ?? []).sort((a, b) => a.title.localeCompare(b.title)));

function selectedDayLabel() {
    const date = new Date(`${selectedDay.value}T00:00:00`);
    return date.toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric' });
}

function eventTone(ev) {
    if (ev.status === 'completed') return 'green';
    return ev.event_date < todayStr() ? 'red' : 'neutral';
}

/* Upcoming events over the next 7 days */
const upcomingEvents = computed(() => {
    const today = todayStr();
    const weekOut = new Date(`${today}T00:00:00`);
    weekOut.setDate(weekOut.getDate() + 7);
    const weekOutStr = weekOut.toISOString().slice(0, 10);
    return sortedEvents.value
        .filter((e) => e.event_date >= today && e.event_date <= weekOutStr)
        .slice(0, 6);
});

const activeMonthLabel = computed(() => activeDate.value.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }));

/* Tasks sidebar widget */
const sortedTasks = computed(() => [...props.tasks].sort((a, b) => a.task_date.localeCompare(b.task_date)));

function taskTone(task) {
    if (task.status === 'completed') return 'green';
    return task.task_date < todayStr() ? 'red' : 'amber';
}

const completedTasksCount = computed(() => props.tasks.filter((t) => t.status === 'completed').length);

const tasksProgressPct = computed(() => (
    props.tasks.length ? Math.round((completedTasksCount.value / props.tasks.length) * 100) : 0
));

const togglingTaskId = ref(null);
function toggleTask(task) {
    togglingTaskId.value = task.id;
    router.patch(route('task.update', task.id), {
        title: task.title,
        description: task.description,
        task_date: task.task_date,
        status: task.status === 'completed' ? 'pending' : 'completed',
    }, {
        preserveScroll: true,
        onFinish: () => { togglingTaskId.value = null; },
    });
}

function relativeDayLabel(day) {
    const diff = Math.round((new Date(`${day}T00:00:00`) - new Date(`${todayStr()}T00:00:00`)) / 86400000);
    if (diff === 0) return 'Today';
    if (diff === 1) return 'Tomorrow';
    if (diff === -1) return 'Yesterday';
    return diff > 0 ? `In ${diff} days` : `${Math.abs(diff)} days ago`;
}

/* Create or edit event dialog */
const eventDialogOpen = ref(false);
const editingEvent = ref(null);

function openCreateEventDialog(day = null) {
    if (typeof day === 'string') {
        selectedDay.value = day;
    }
    editingEvent.value = null;
    eventDialogOpen.value = true;
}

function openEditEventDialog(event) {
    editingEvent.value = event;
    eventDialogOpen.value = true;
}

/* Create task dialog */
const taskDialogOpen = ref(false);

function openCreateTaskDialog() {
    taskDialogOpen.value = true;
}

const confirmOpen = ref(false);
const pendingDelete = ref(null);

function deleteEvent(event) {
    pendingDelete.value = event;
    confirmOpen.value = true;
}

function confirmDeleteEvent() {
    if (!pendingDelete.value) return;
    router.delete(route('calendar.destroy', pendingDelete.value.id), { preserveScroll: true });
    pendingDelete.value = null;
}

const typeDotClass = (type) => ({
    task: 'bg-[#16a34a]',
    deadline: 'bg-[#dc2626]',
    harvest: 'bg-[#d97706]',
    market: 'bg-[#2563eb]',
}[type] ?? 'bg-[#64748b]');

const typeChipClass = (type) => ({
    task: 'bg-[#f0fdf4] text-[#15803d] border border-[#bbf7d0]',
    deadline: 'bg-[#fef2f2] text-[#b91c1c] border border-[#fecaca]',
    harvest: 'bg-[#fffbeb] text-[#b45309] border border-[#fde68a]',
    market: 'bg-[#eff6ff] text-[#1d4ed8] border border-[#bfdbfe]',
}[type] ?? 'bg-white text-[#334155] border border-[#e2e8f0]');

const typeLabel = (type) => {
    if (!type) return 'Event';
    const known = { task: 'Task', deadline: 'Deadline', harvest: 'Harvest', market: 'Market' };
    return known[type] ?? (type.charAt(0).toUpperCase() + type.slice(1));
};
</script>

<template>
    <MainLayout title="Calendar">
        <Head title="Calendar" />

        <div class="clp-page min-h-full bg-white text-[#0f172a] mt-3">

            <!-- 1. GOOGLE-STYLE CALENDAR TOP BAR -->
            <header class="w-full bg-white border-b border-[#e2e8f0] py-4 px-6 sm:px-10 lg:px-16">
                <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 sm:gap-5">
                        <button
                            type="button"
                            class="px-3.5 py-1.5 rounded-lg bg-white border border-[#e2e8f0] hover:bg-[#f8fafc] text-[#10261f] text-xs font-bold transition cursor-pointer shrink-0"
                            @click="calendarRef?.selectDate('today'); selectedDay = todayStr()"
                        >
                            Today
                        </button>

                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                title="Previous month"
                                class="w-8 h-8 rounded-full inline-flex items-center justify-center text-[#475569] hover:bg-[#f1f5f9] hover:text-[#10261f] transition cursor-pointer"
                                @click="calendarRef?.selectDate('prev-month')"
                            >
                                <el-icon :size="14"><ArrowLeft /></el-icon>
                            </button>
                            <button
                                type="button"
                                title="Next month"
                                class="w-8 h-8 rounded-full inline-flex items-center justify-center text-[#475569] hover:bg-[#f1f5f9] hover:text-[#10261f] transition cursor-pointer"
                                @click="calendarRef?.selectDate('next-month')"
                            >
                                <el-icon :size="14"><ArrowRight /></el-icon>
                            </button>
                        </div>

                        <h1 class="text-lg sm:text-xl font-bold tracking-tight text-[#10261f] whitespace-nowrap">
                            {{ activeMonthLabel }}
                        </h1>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <!-- Month / Agenda Switcher -->
                        <div class="inline-flex items-center p-0.5 rounded-lg bg-white border border-[#e2e8f0]">
                            <button
                                type="button"
                                class="px-3 py-1 rounded-md text-xs font-semibold transition cursor-pointer whitespace-nowrap"
                                :class="viewMode === 'month' ? 'bg-[#10261f] text-white' : 'text-[#64748b] hover:text-[#10261f]'"
                                @click="viewMode = 'month'"
                            >
                                Month
                            </button>
                            <button
                                type="button"
                                class="px-3 py-1 rounded-md text-xs font-semibold transition cursor-pointer whitespace-nowrap"
                                :class="viewMode === 'agenda' ? 'bg-[#10261f] text-white' : 'text-[#64748b] hover:text-[#10261f]'"
                                @click="viewMode = 'agenda'"
                            >
                                Agenda
                            </button>
                        </div>

                        <button
                            type="button"
                            class="px-3.5 py-2 rounded-lg bg-[#10261f] hover:bg-[#18382c] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer whitespace-nowrap"
                            @click="openCreateEventDialog()"
                        >
                            <el-icon :size="13"><Plus /></el-icon>
                            <span>Create</span>
                        </button>
                    </div>
                </div>
            </header>

            <!-- 2. MAIN WORKSPACE: CALENDAR GRID + RIGHT SIDEBAR -->
            <div class="w-full mt-4 py-6 lg:py-8 px-6 sm:px-10 lg:px-16 bg-white">
                <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

                    <!-- Left: Monthly Calendar or Agenda View (8 cols) -->
                    <div class="lg:col-span-8">
                        <!-- Month Grid View -->
                        <div v-show="viewMode === 'month'" class="clp-main-card rounded-2xl bg-white border border-[#e2e8f0] overflow-hidden">
                            <el-calendar ref="calendarRef" v-model="activeDate">
                                <template #date-cell="{ data }">
                                    <div
                                        class="group clp-cell h-full min-h-[120px] p-2.5 flex flex-col justify-between transition-colors cursor-pointer"
                                        :class="{
                                            'bg-[#f8fafc] ring-1 ring-inset ring-[#10261f]/25': data.day === selectedDay,
                                            'opacity-40': data.type !== 'current-month',
                                            'hover:bg-[#f8fafc]/70': data.day !== selectedDay,
                                        }"
                                        @click="selectDay(data.day)"
                                    >
                                        <div class="flex items-center justify-between w-full">
                                            <span
                                                v-if="data.day === todayStr()"
                                                class="w-6 h-6 rounded-full bg-[#10261f] text-white text-xs font-bold inline-flex items-center justify-center"
                                            >
                                                {{ data.date.getDate() }}
                                            </span>
                                            <span
                                                v-else
                                                class="w-6 h-6 rounded-full text-xs font-medium inline-flex items-center justify-center"
                                                :class="data.day === selectedDay ? 'bg-[#e2e8f0]/70 text-[#10261f] font-bold' : 'text-[#334155]'"
                                            >
                                                {{ data.date.getDate() }}
                                            </span>

                                            <button
                                                type="button"
                                                title="Add event on this day"
                                                class="w-5 h-5 rounded-md border border-[#e2e8f0] bg-white text-[#64748b] hover:text-[#10261f] hover:border-[#cbd5e1] opacity-0 group-hover:opacity-100 inline-flex items-center justify-center transition cursor-pointer"
                                                @click.stop="openCreateEventDialog(data.day)"
                                            >
                                                <el-icon :size="10"><Plus /></el-icon>
                                            </button>
                                        </div>

                                        <div v-if="eventsByDay[data.day]?.length" class="flex flex-col gap-1 mt-2 w-full">
                                            <button
                                                v-for="ev in eventsByDay[data.day].slice(0, 2)"
                                                :key="ev.id"
                                                type="button"
                                                class="w-full px-2 py-1 rounded-md text-[11px] font-semibold text-left inline-flex items-center gap-1.5 transition hover:brightness-95 cursor-pointer"
                                                :class="typeChipClass(ev.type)"
                                                :title="ev.title"
                                                @click.stop="openEditEventDialog(ev)"
                                            >
                                                <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="typeDotClass(ev.type)"></span>
                                                <span class="truncate">{{ ev.title }}</span>
                                            </button>
                                            <span v-if="eventsByDay[data.day].length > 2" class="text-[10.5px] font-semibold text-[#64748b] px-1.5">
                                                +{{ eventsByDay[data.day].length - 2 }} more
                                            </span>
                                        </div>
                                    </div>
                                </template>
                            </el-calendar>
                        </div>

                        <!-- Agenda List View -->
                        <div v-if="viewMode === 'agenda'" class="rounded-2xl bg-white border border-[#e2e8f0] overflow-hidden">
                            <div class="px-6 py-4 border-b border-[#e2e8f0] flex items-center justify-between">
                                <h2 class="text-sm font-bold text-[#10261f]">{{ activeMonthLabel }} Agenda</h2>
                                <span class="text-xs font-mono text-[#64748b]">{{ activeMonthEvents.length }} events</span>
                            </div>

                            <div v-if="activeMonthEvents.length" class="divide-y divide-[#f1f5f9]">
                                <div
                                    v-for="ev in activeMonthEvents"
                                    :key="ev.id"
                                    class="px-6 py-3.5 bg-white hover:bg-[#f8fafc] transition flex items-center justify-between gap-4 cursor-pointer"
                                    @click="openEditEventDialog(ev)"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" :class="typeDotClass(ev.type)"></span>
                                        <div class="min-w-0">
                                            <div class="text-sm font-semibold text-[#10261f] truncate">{{ ev.title }}</div>
                                            <div v-if="ev.description" class="text-xs text-[#64748b] truncate mt-0.5">{{ ev.description }}</div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-3 shrink-0">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold" :class="typeChipClass(ev.type)">
                                            {{ typeLabel(ev.type) }}
                                        </span>
                                        <span class="text-xs font-mono text-[#475569] min-w-[92px] text-right">
                                            {{ fullDate(ev.event_date) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="py-14 px-6 text-center text-xs text-[#64748b]">
                                No events scheduled in {{ activeMonthLabel }}.
                            </div>
                        </div>
                    </div>

                    <!-- Right: Selected Day, Upcoming, and Tasks (4 cols) -->
                    <aside class="lg:col-span-4 flex flex-col gap-6">

                        <!-- Selected Day Inspector -->
                        <div class="rounded-2xl bg-white border border-[#e2e8f0] p-6">
                            <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#f1f5f9]">
                                <div>
                                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#64748b]">Selected Day</div>
                                    <h2 class="text-base font-bold text-[#10261f] mt-0.5">{{ selectedDayLabel() }}</h2>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-white border border-[#e2e8f0] text-[#334155] text-[11px] font-semibold whitespace-nowrap">
                                    {{ selectedDayEvents.length }}
                                </span>
                            </div>

                            <div v-if="selectedDayEvents.length" class="flex flex-col gap-2.5 my-4">
                                <div
                                    v-for="ev in selectedDayEvents"
                                    :key="ev.id"
                                    class="group p-3 rounded-xl bg-white border border-[#e2e8f0] hover:border-[#cbd5e1] transition cursor-pointer"
                                    @click="openEditEventDialog(ev)"
                                >
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full shrink-0" :class="typeDotClass(ev.type)"></span>
                                        <span class="flex-1 min-w-0 text-xs font-bold text-[#10261f] truncate">{{ ev.title }}</span>
                                        <button
                                            type="button"
                                            aria-label="Delete event"
                                            class="w-6 h-6 rounded-md inline-flex items-center justify-center text-[#64748b] opacity-0 group-hover:opacity-100 hover:bg-[#fef2f2] hover:text-[#dc2626] transition cursor-pointer"
                                            @click.stop="deleteEvent(ev)"
                                        >
                                            <el-icon :size="12"><Delete /></el-icon>
                                        </button>
                                    </div>
                                    <p v-if="ev.description" class="text-xs text-[#475569] mt-1.5 leading-relaxed">
                                        {{ ev.description }}
                                    </p>
                                    <div class="mt-2">
                                        <span
                                            class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-semibold"
                                            :class="{
                                                'bg-[#f0fdf4] text-[#15803d] border border-[#bbf7d0]': eventTone(ev) === 'green',
                                                'bg-[#fef2f2] text-[#b91c1c] border border-[#fecaca]': eventTone(ev) === 'red',
                                                'bg-white text-[#475569] border border-[#e2e8f0]': eventTone(ev) === 'neutral',
                                            }"
                                        >
                                            {{ ev.status === 'completed' ? 'Completed' : (eventTone(ev) === 'red' ? 'Overdue' : typeLabel(ev.type)) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <p v-else class="text-xs text-[#64748b] py-4">
                                No events on this day.
                            </p>

                            <button
                                type="button"
                                class="w-full py-2.5 px-4 rounded-xl bg-white border border-[#e2e8f0] hover:bg-[#f8fafc] text-[#10261f] text-xs font-bold inline-flex items-center justify-center gap-1.5 transition cursor-pointer"
                                @click="openCreateEventDialog()"
                            >
                                <el-icon :size="13"><Plus /></el-icon>
                                <span>Add Event ({{ shortDate(selectedDay) }})</span>
                            </button>
                        </div>

                        <!-- Upcoming This Week -->
                        <div class="rounded-2xl bg-white border border-[#e2e8f0] p-6">
                            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#f1f5f9]">
                                <h2 class="text-xs font-bold uppercase tracking-wider text-[#10261f]">Upcoming</h2>
                                <span class="text-[11px] font-mono text-[#64748b]">7 days</span>
                            </div>

                            <div v-if="upcomingEvents.length" class="divide-y divide-[#f1f5f9] mt-1">
                                <div
                                    v-for="ev in upcomingEvents"
                                    :key="ev.id"
                                    class="flex items-center justify-between gap-3 py-2.5 hover:bg-[#f8fafc] px-2 -mx-2 rounded-lg transition cursor-pointer"
                                    @click="jumpToDay(ev.event_date)"
                                >
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-2 h-2 rounded-full shrink-0" :class="typeDotClass(ev.type)"></span>
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-[#10261f] truncate">{{ ev.title }}</div>
                                            <div class="text-[11px] text-[#64748b]">{{ typeLabel(ev.type) }}</div>
                                        </div>
                                    </div>
                                    <span class="text-[11px] font-mono text-[#475569] shrink-0">
                                        {{ relativeDayLabel(ev.event_date) }}
                                    </span>
                                </div>
                            </div>
                            <p v-else class="text-xs text-[#64748b] pt-4">
                                Nothing scheduled this week.
                            </p>
                        </div>

                        <!-- Tasks Checklist -->
                        <div class="rounded-2xl bg-white border border-[#e2e8f0] p-6">
                            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#f1f5f9]">
                                <h2 class="text-xs font-bold uppercase tracking-wider text-[#10261f]">Tasks</h2>
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] font-mono text-[#64748b]">
                                        {{ completedTasksCount }}/{{ sortedTasks.length }}
                                    </span>
                                    <button
                                        type="button"
                                        title="Add task"
                                        class="w-6 h-6 rounded-lg bg-white border border-[#e2e8f0] hover:bg-[#10261f] hover:border-[#10261f] text-[#10261f] hover:text-white inline-flex items-center justify-center transition cursor-pointer"
                                        @click="openCreateTaskDialog"
                                    >
                                        <el-icon :size="12"><Plus /></el-icon>
                                    </button>
                                </div>
                            </div>

                            <!-- Completion Progress Bar -->
                            <div v-if="sortedTasks.length" class="w-full h-1.5 rounded-full bg-[#f1f5f9] overflow-hidden my-3.5">
                                <div
                                    class="h-full rounded-full bg-[#10261f] transition-all duration-300"
                                    :style="{ width: `${tasksProgressPct}%` }"
                                ></div>
                            </div>

                            <div v-if="sortedTasks.length" class="divide-y divide-[#f1f5f9]">
                                <div
                                    v-for="t in sortedTasks"
                                    :key="t.id"
                                    class="flex items-center gap-2.5 py-2.5 px-2 -mx-2 rounded-lg hover:bg-[#f8fafc] transition"
                                >
                                    <button
                                        type="button"
                                        :disabled="togglingTaskId === t.id"
                                        aria-label="Toggle task complete"
                                        class="w-5 h-5 rounded-full border inline-flex items-center justify-center shrink-0 transition cursor-pointer"
                                        :class="{
                                            'bg-[#10261f] border-[#10261f] text-white': taskTone(t) === 'green',
                                            'bg-[#fef2f2] border-[#fca5a5] text-[#dc2626]': taskTone(t) === 'red',
                                            'bg-white border-[#cbd5e1] text-[#64748b] hover:border-[#10261f]': taskTone(t) === 'amber',
                                        }"
                                        @click="toggleTask(t)"
                                    >
                                        <el-icon v-if="t.status === 'completed'" :size="11"><Check /></el-icon>
                                    </button>

                                    <div class="flex-1 min-w-0">
                                        <div
                                            class="text-xs font-bold truncate"
                                            :class="t.status === 'completed' ? 'line-through text-[#94a3b8] font-medium' : 'text-[#10261f]'"
                                        >
                                            {{ t.title }}
                                        </div>
                                        <div
                                            class="text-[11px] font-mono mt-0.5"
                                            :class="taskTone(t) === 'red' ? 'text-[#dc2626] font-semibold' : 'text-[#64748b]'"
                                        >
                                            {{ relativeDayLabel(t.task_date) }}
                                        </div>
                                    </div>

                                    <span v-if="taskTone(t) === 'red'" class="px-2 py-0.5 rounded-full bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] text-[10px] font-bold">
                                        Overdue
                                    </span>
                                </div>
                            </div>
                            <p v-else class="text-xs text-[#64748b] pt-4">
                                No tasks yet.
                            </p>

                            <Link
                                :href="route('task.index')"
                                class="block mt-3 pt-3 border-t border-[#f1f5f9] text-center text-xs font-bold text-[#10261f] hover:underline no-underline"
                            >
                                View All Tasks
                            </Link>
                        </div>

                    </aside>
                </div>
            </div>
        </div>

        <CreateEventModal
            v-model="eventDialogOpen"
            :event="editingEvent"
            :default-date="selectedDay"
        />

        <CreateTaskModal
            v-model="taskDialogOpen"
            :default-date="selectedDay"
        />

        <ConfirmDialog
            v-model="confirmOpen"
            title="Delete Event"
            :message="pendingDelete ? `Delete “${pendingDelete.title}”? This action cannot be undone.` : ''"
            confirm-text="Delete"
            @confirm="confirmDeleteEvent"
        />
    </MainLayout>
</template>

<style scoped>
/* Remove outer padding between MainLayout wrapper and page content */
:global(main:has(.clp-page)),
:global(.main-content:has(.clp-page)) {
    padding: 0 !important;
    background-color: #ffffff !important;
}

/* Hide Element Plus default header so the unified top bar controls navigation */
.clp-main-card :deep(.el-calendar__header) {
    display: none;
}

.clp-main-card :deep(.el-calendar) {
    --el-calendar-border: 1px solid #f1f5f9;
    background: #ffffff;
}

.clp-main-card :deep(.el-calendar__body) {
    padding: 0;
}

.clp-main-card :deep(.el-calendar-table) {
    border-collapse: collapse;
}

.clp-main-card :deep(.el-calendar-table .el-calendar-day) {
    height: auto;
    padding: 0;
}

.clp-main-card :deep(.el-calendar-table td) {
    border-color: #f1f5f9;
}

.clp-main-card :deep(.el-calendar-table thead tr) {
    background: #ffffff;
}

.clp-main-card :deep(.el-calendar-table th) {
    padding: 10px 8px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b;
    text-align: center;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    border-right: 1px solid #f1f5f9;
}

.clp-main-card :deep(.el-calendar-table th:last-child) {
    border-right: none;
}
</style>
