<script setup lang="ts">
import { computed, reactive } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Building2,
    CalendarDays,
    CheckCircle2,
    Clock,
    DoorOpen,
    QrCode,
    Radio,
    Search,
    SlidersHorizontal,
    Sparkles,
    UsersRound,
} from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import RoomCard from '@/Components/RoomCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { formatDate } from '@/lib/format';
import type { Room, SharedProps } from '@/types';

const props = defineProps<{
    rooms: Room[];
    buildings: string[];
    filters: { search?: string; building?: string; status?: string; min_capacity?: string };
    summary: { empty: number; scheduled: number; in_use: number };
    totalRooms: number;
    todayBookings: Array<{
        id: number;
        reference: string;
        room: string;
        room_code: string;
        room_id: number;
        start_time: string;
        end_time: string;
        course?: string | null;
        class?: string | null;
        lecturer?: string | null;
        status: string;
    }>;
    today: string;
}>();

const page = usePage<SharedProps>();
const auth = computed(() => page.props.auth.user);
const content = computed(() => page.props.app.content);

const filters = reactive({
    search: props.filters.search ?? '',
    building: props.filters.building ?? '',
    status: props.filters.status ?? '',
    min_capacity: props.filters.min_capacity ?? '',
});

const statusTabs = computed(() => [
    { key: '', label: 'All spaces', count: props.totalRooms },
    { key: 'empty', label: 'Empty', count: props.summary.empty },
    { key: 'scheduled', label: 'Scheduled', count: props.summary.scheduled },
    { key: 'in_use', label: 'In use', count: props.summary.in_use },
]);

function applyFilters() {
    router.get(
        '/',
        {
            search: filters.search || undefined,
            building: filters.building || undefined,
            status: filters.status || undefined,
            min_capacity: filters.min_capacity || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function setStatus(status: string) {
    filters.status = status;
    applyFilters();
}
</script>

<template>
    <Head title="Smart campus spaces" />
    <AppLayout>
        <section class="relative overflow-hidden bg-ink-950 text-white">
            <div class="grid-pattern absolute inset-0 opacity-50"></div>
            <div class="absolute -right-24 -top-32 h-[28rem] w-[28rem] rounded-full bg-brand-500/25 blur-3xl"></div>
            <div class="absolute -bottom-40 left-1/3 h-96 w-96 rounded-full bg-sky-400/10 blur-3xl"></div>

            <div class="relative mx-auto max-w-7xl px-4 pb-14 pt-12 sm:px-6 sm:pb-20 sm:pt-16 lg:pt-20">
                <div class="grid gap-10 lg:grid-cols-[1.2fr_0.8fr] lg:items-end">
                    <div>
                        <div class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.05] px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.18em] text-brand-200 backdrop-blur">
                            <Radio class="h-3.5 w-3.5" /> {{ content.home_hero_badge }}
                        </div>
                        <h1 class="mt-5 max-w-3xl text-balance text-4xl font-bold leading-[1.04] tracking-tight sm:text-5xl lg:text-[3.65rem]">
                            The right room,<br class="hidden sm:block" />
                            <span class="text-brand-300">right when you need it.</span>
                        </h1>
                        <p class="mt-5 max-w-xl text-sm leading-relaxed text-white/60 sm:text-base">
                            {{ content.home_hero_subtitle }}
                        </p>

                        <form class="mt-7 max-w-2xl" @submit.prevent="applyFilters">
                            <div class="flex flex-col gap-2 rounded-2xl border border-white/10 bg-white/[0.07] p-2 backdrop-blur-xl sm:flex-row">
                                <div class="relative flex-1">
                                    <Search class="absolute left-3.5 top-1/2 h-4.5 w-4.5 -translate-y-1/2 text-white/45" />
                                    <input
                                        v-model="filters.search"
                                        type="search"
                                        class="w-full rounded-xl border-0 bg-white/95 py-3 pl-11 pr-4 text-sm text-ink-900 shadow-sm outline-none placeholder:text-ink-400 focus:ring-2 focus:ring-brand-400"
                                        placeholder="Search room, building or code…"
                                    />
                                </div>
                                <button type="submit" class="btn bg-brand-500 px-5 py-3 text-white hover:bg-brand-400">
                                    Find a room <ArrowRight class="h-4 w-4" />
                                </button>
                            </div>
                        </form>

                        <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-white/50">
                            <span class="inline-flex items-center gap-1.5"><CheckCircle2 class="h-4 w-4 text-brand-300" /> {{ summary.empty }} available now</span>
                            <span class="inline-flex items-center gap-1.5"><Clock class="h-4 w-4 text-amber-300" /> {{ summary.scheduled }} scheduled</span>
                            <span class="inline-flex items-center gap-1.5"><Radio class="h-4 w-4 text-rose-300" /> {{ summary.in_use }} in use</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-2xl border border-white/10 bg-white/[0.05] p-4 backdrop-blur">
                            <p class="text-3xl font-bold tracking-tight">{{ totalRooms }}</p>
                            <p class="mt-1 text-[11px] font-medium uppercase tracking-wide text-white/45">Spaces managed</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-white/[0.05] p-4 backdrop-blur">
                            <p class="text-3xl font-bold tracking-tight">{{ summary.empty }}</p>
                            <p class="mt-1 text-[11px] font-medium uppercase tracking-wide text-white/45">Ready to book</p>
                        </div>
                        <div class="col-span-2 rounded-2xl border border-brand-300/20 bg-brand-500/10 p-4 backdrop-blur">
                            <div class="flex items-center gap-2 text-xs font-semibold text-brand-200">
                                <CalendarDays class="h-4 w-4" /> {{ today }}
                            </div>
                            <p class="mt-2 text-sm leading-relaxed text-white/60">
                                {{ todayBookings.length }} confirmed reservation{{ todayBookings.length === 1 ? '' : 's' }} still on today's schedule.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-9 sm:px-6 lg:py-12">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-brand-600">Room directory</p>
                    <h2 class="mt-1 text-2xl font-bold tracking-tight text-ink-950">Explore campus spaces</h2>
                    <p class="mt-1 text-sm text-ink-500">Filter by availability, building and capacity. Status updates from confirmed bookings and trusted occupancy sensors.</p>
                </div>
                <div class="flex gap-2 overflow-x-auto scrollbar-thin">
                    <button
                        v-for="tab in statusTabs"
                        :key="tab.key"
                        type="button"
                        class="inline-flex shrink-0 items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold transition"
                        :class="filters.status === tab.key ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-ink-600 hover:border-brand-200'"
                        @click="setStatus(tab.key)"
                    >
                        {{ tab.label }}
                        <span class="rounded-full px-1.5 py-0.5 text-[10px]" :class="filters.status === tab.key ? 'bg-white/15' : 'bg-slate-100 text-ink-500'">{{ tab.count }}</span>
                    </button>
                </div>
            </div>

            <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3.5 sm:flex-row sm:items-center">
                <div class="flex items-center gap-2 text-xs font-semibold text-ink-500">
                    <SlidersHorizontal class="h-4 w-4" /> Filters
                </div>
                <select v-model="filters.building" class="input h-10 py-2 sm:max-w-52" @change="applyFilters">
                    <option value="">All buildings</option>
                    <option v-for="building in buildings" :key="building" :value="building">{{ building }}</option>
                </select>
                <select v-model="filters.min_capacity" class="input h-10 py-2 sm:max-w-52" @change="applyFilters">
                    <option value="">Any capacity</option>
                    <option value="20">20+ seats</option>
                    <option value="30">30+ seats</option>
                    <option value="50">50+ seats</option>
                    <option value="100">100+ seats</option>
                </select>
                <div class="flex-1"></div>
                <p class="text-xs text-ink-500"><span class="font-semibold text-ink-800">{{ rooms.length }}</span> space{{ rooms.length === 1 ? '' : 's' }} shown</p>
            </div>

            <div v-if="rooms.length" class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <RoomCard v-for="room in rooms" :key="room.id" :room="room" />
            </div>
            <EmptyState
                v-else
                class="mt-6"
                :icon="DoorOpen"
                title="No rooms match those filters"
                description="Try a different building, status or capacity."
            >
                <button type="button" class="btn-secondary" @click="filters.search = ''; filters.building = ''; filters.min_capacity = ''; setStatus('')">Clear filters</button>
            </EmptyState>
        </section>

        <section class="mx-auto max-w-7xl px-4 pb-4 sm:px-6">
            <div class="grid gap-4 lg:grid-cols-[1.1fr_0.9fr]">
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <p class="text-sm font-bold text-ink-900">Today's confirmed schedule</p>
                            <p class="text-[11px] text-ink-500">{{ today }}</p>
                        </div>
                        <Link href="/schedule" class="text-xs font-semibold text-brand-700 hover:underline">Full schedule</Link>
                    </div>
                    <div v-if="todayBookings.length" class="divide-y divide-slate-100">
                        <Link
                            v-for="booking in todayBookings"
                            :key="booking.id"
                            :href="`/rooms/${booking.room_id}`"
                            class="flex items-center gap-4 px-5 py-3.5 transition hover:bg-slate-50"
                        >
                            <div class="w-16 shrink-0 rounded-lg bg-slate-50 px-2 py-1.5 text-center ring-1 ring-slate-100">
                                <p class="text-[11px] font-bold text-ink-800">{{ booking.start_time }}</p>
                                <p class="text-[9px] text-ink-400">{{ booking.end_time }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink-900">{{ booking.course || 'Institutional event' }}</p>
                                <p class="truncate text-[11px] text-ink-500">{{ booking.room }} · {{ booking.class || 'Campus-wide' }}<span v-if="booking.lecturer"> · {{ booking.lecturer }}</span></p>
                            </div>
                            <StatusBadge :status="booking.status === 'in_use' ? 'in_use' : 'scheduled'" :label="booking.status === 'in_use' ? 'In use' : 'Scheduled'" size="sm" />
                        </Link>
                    </div>
                    <div v-else class="px-5 py-10 text-center text-sm text-ink-500">No remaining confirmed bookings today.</div>
                </div>

                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-ink-950 via-ink-900 to-brand-950 p-6 text-white">
                    <div class="grid-pattern absolute inset-0 opacity-40"></div>
                    <div class="relative">
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-brand-300">{{ content.home_how_eyebrow }}</p>
                        <h3 class="mt-2 text-xl font-bold tracking-tight">{{ content.home_how_title }}</h3>
                        <div class="mt-5 space-y-4">
                            <div class="flex gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white/10 ring-1 ring-white/10"><QrCode class="h-4.5 w-4.5 text-brand-300" /></span>
                                <div>
                                    <p class="text-sm font-semibold">Lecturers book directly</p>
                                    <p class="mt-0.5 text-[11px] leading-relaxed text-white/50">{{ content.home_how_lecturer }}</p>
                                </div>
                            </div>
                            <div class="flex gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white/10 ring-1 ring-white/10"><UsersRound class="h-4.5 w-4.5 text-brand-300" /></span>
                                <div>
                                    <p class="text-sm font-semibold">Students form a group of 3</p>
                                    <p class="mt-0.5 text-[11px] leading-relaxed text-white/50">{{ content.home_how_student }}</p>
                                </div>
                            </div>
                        </div>
                        <div v-if="!auth" class="mt-5 flex flex-wrap gap-2">
                            <Link href="/register" class="btn bg-brand-500 text-white hover:bg-brand-400">Create an account <ArrowRight class="h-4 w-4" /></Link>
                            <Link href="/login" class="btn border border-white/15 text-white hover:bg-white/10">Sign in</Link>
                        </div>
                        <Link v-else href="/dashboard" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-300 hover:text-brand-200">
                            Open my dashboard <ArrowRight class="h-4 w-4" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="card p-5">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-700"><Building2 class="h-5 w-5" /></span>
                    <p class="mt-4 text-sm font-bold text-ink-900">Every space, one directory</p>
                    <p class="mt-1 text-xs leading-relaxed text-ink-500">Classrooms, laboratories, studios and auditoriums with capacities, facilities and photos.</p>
                </div>
                <div class="card p-5">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-amber-50 text-amber-700"><Sparkles class="h-5 w-5" /></span>
                    <p class="mt-4 text-sm font-bold text-ink-900">Automatic group confirmation</p>
                    <p class="mt-1 text-xs leading-relaxed text-ink-500">No manual approvals. Three valid classmates confirm the booking instantly and send notifications.</p>
                </div>
                <div class="card p-5">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-rose-50 text-rose-700"><Radio class="h-5 w-5" /></span>
                    <p class="mt-4 text-sm font-bold text-ink-900">Live occupancy, not guesswork</p>
                    <p class="mt-1 text-xs leading-relaxed text-ink-500">Room statuses combine confirmed schedules, lecturer check-ins and trusted IoT occupancy reports.</p>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
