<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Building2,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    Clock,
    DoorOpen,
    MapPin,
    UsersRound,
} from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { formatDate } from '@/lib/format';

const props = defineProps<{
    bookings: Array<{
        id: number;
        reference: string;
        room: string;
        room_code: string;
        room_id: number;
        building: string;
        date: string;
        start_time: string;
        end_time: string;
        course?: string | null;
        class?: string | null;
        program?: string | null;
        lecturer?: string | null;
        status: string;
    }>;
    date: string;
    dateLabel: string;
    building: string;
    buildings: string[];
}>();

const selectedDate = ref(props.date);
const selectedBuilding = ref(props.building);

watch(
    () => props.date,
    (value) => (selectedDate.value = value),
);

function apply() {
    router.get('/schedule', {
        date: selectedDate.value,
        building: selectedBuilding.value || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

function shiftDay(days: number) {
    const date = new Date(`${selectedDate.value}T00:00:00`);
    date.setDate(date.getDate() + days);
    selectedDate.value = date.toISOString().slice(0, 10);
    apply();
}

const grouped = computed(() => {
    const map = new Map<string, typeof props.bookings>();

    for (const booking of props.bookings) {
        const key = `${booking.start_time}–${booking.end_time}`;
        map.set(key, [...(map.get(key) ?? []), booking]);
    }

    return Array.from(map.entries()).map(([slot, items]) => ({ slot, items }));
});

function isNow(booking: { status: string }) {
    return booking.status === 'in_use';
}
</script>

<template>
    <Head title="Room schedule" />
    <AppLayout>
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-brand-600">Campus schedule</p>
                        <h1 class="mt-1 text-3xl font-bold tracking-tight text-ink-950">Daily room timetable</h1>
                        <p class="mt-1.5 text-sm text-ink-500">Every confirmed reservation for {{ dateLabel }}{{ building ? ` in ${building}` : '' }}.</p>
                    </div>
                    <Link href="/display" class="btn-secondary"><DoorOpen class="h-4 w-4" /> Live room monitor</Link>
                </div>

                <div class="mt-6 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-3 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-2">
                        <button type="button" class="btn-secondary btn-sm" @click="shiftDay(-1)"><ChevronLeft class="h-4 w-4" /></button>
                        <input v-model="selectedDate" type="date" class="input h-9 max-w-44 py-1.5" @change="apply" />
                        <button type="button" class="btn-secondary btn-sm" @click="shiftDay(1)"><ChevronRight class="h-4 w-4" /></button>
                    </div>
                    <select v-model="selectedBuilding" class="input h-9 py-1.5 sm:max-w-56" @change="apply">
                        <option value="">All buildings</option>
                        <option v-for="item in buildings" :key="item" :value="item">{{ item }}</option>
                    </select>
                    <div class="flex-1"></div>
                    <p class="text-xs text-ink-500"><span class="font-semibold text-ink-800">{{ bookings.length }}</span> reservation{{ bookings.length === 1 ? '' : 's' }}</p>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <div v-if="grouped.length" class="space-y-5">
                <div v-for="group in grouped" :key="group.slot" class="grid gap-3 sm:grid-cols-[110px_1fr]">
                    <div class="flex items-start gap-2 sm:flex-col sm:gap-0">
                        <p class="text-sm font-bold text-ink-900">{{ group.slot.split('–')[0] }}</p>
                        <p class="text-[11px] text-ink-400">to {{ group.slot.split('–')[1] }}</p>
                    </div>
                    <div class="grid gap-2">
                        <Link
                            v-for="booking in group.items"
                            :key="booking.id"
                            :href="`/rooms/${booking.room_id}`"
                            class="card group flex flex-col gap-3 p-4 transition hover:border-brand-200 sm:flex-row sm:items-center"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-bold text-ink-900 group-hover:text-brand-700">{{ booking.course || 'Institutional event' }}</p>
                                    <StatusBadge :status="booking.status" size="sm" />
                                </div>
                                <p class="mt-1 truncate text-xs text-ink-500">
                                    {{ booking.class || 'Campus-wide' }}<template v-if="booking.lecturer"> · {{ booking.lecturer }}</template>
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-ink-500">
                                <span class="inline-flex items-center gap-1.5"><MapPin class="h-3.5 w-3.5" /> {{ booking.room }}</span>
                                <span class="inline-flex items-center gap-1.5"><Building2 class="h-3.5 w-3.5" /> {{ booking.building }}</span>
                                <span class="inline-flex items-center gap-1.5"><Clock class="h-3.5 w-3.5" /> {{ booking.start_time }}–{{ booking.end_time }}</span>
                            </div>
                        </Link>
                    </div>
                </div>
            </div>

            <EmptyState
                v-else
                :icon="CalendarDays"
                title="No reservations for this day"
                description="Nothing is scheduled for the selected day and building. Try another date or building."
            >
                <button type="button" class="btn-secondary" @click="selectedBuilding = ''; apply()">Show all buildings</button>
            </EmptyState>

            <div class="mt-6 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
                <p class="flex items-start gap-2 text-xs leading-relaxed text-ink-500">
                    <CalendarDays class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                    Pending student group requests are private and never shown on the public schedule.
                </p>
                <p class="flex items-start gap-2 text-xs leading-relaxed text-ink-500">
                    <UsersRound class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                    Only confirmed and in-use reservations appear here. Expired and cancelled slots are released.
                </p>
                <p class="flex items-start gap-2 text-xs leading-relaxed text-ink-500">
                    <Clock class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                    Times use {{ formatDate(date) }} of the selected day · campus timezone.
                </p>
            </div>
        </section>
    </AppLayout>
</template>
