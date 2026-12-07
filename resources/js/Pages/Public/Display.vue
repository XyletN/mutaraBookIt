<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, usePage, usePoll } from '@inertiajs/vue3';
import { Building2, Clock, UsersRound, WifiOff, XCircle } from '@lucide/vue';
import type { SharedProps } from '@/types';

type DisplayRoom = {
    id: number;
    name: string;
    code: string;
    building: string;
    floor: string;
    capacity: number;
    status: 'empty' | 'scheduled' | 'in_use';
    status_label: string;
    unauthorised_occupancy: boolean;
    current_booking: null | {
        course?: string | null;
        class?: string | null;
        lecturer?: string | null;
        start_time: string;
        end_time: string;
    };
    next_booking: null | {
        date: string;
        start_time: string;
        end_time: string;
    };
};

const props = defineProps<{
    rooms: DisplayRoom[];
    generatedAt: string;
}>();

usePoll(15000, { only: ['rooms', 'generatedAt'] });

const page = usePage<SharedProps>();
const campusName = computed(() => page.props.app.campus_name);
const campusTagline = computed(() => page.props.app.campus_tagline);

const now = ref(new Date());
let timer: number | undefined;

onMounted(() => {
    timer = window.setInterval(() => (now.value = new Date()), 1000);
});

onBeforeUnmount(() => {
    if (timer) window.clearInterval(timer);
});

const clock = computed(() =>
    now.value.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' }),
);

const dateLabel = computed(() =>
    now.value.toLocaleDateString('en-GB', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }),
);

const buildings = computed(() => {
    const map = new Map<string, DisplayRoom[]>();
    for (const room of props.rooms) {
        map.set(room.building, [...(map.get(room.building) ?? []), room]);
    }
    return Array.from(map.entries()).map(([building, rooms]) => ({ building, rooms }));
});

const summary = computed(() => ({
    empty: props.rooms.filter((room) => room.status === 'empty').length,
    scheduled: props.rooms.filter((room) => room.status === 'scheduled').length,
    in_use: props.rooms.filter((room) => room.status === 'in_use').length,
}));

const statusStyles: Record<string, string> = {
    empty: 'border-emerald-400/30 bg-emerald-500/10',
    scheduled: 'border-amber-400/30 bg-amber-500/10',
    in_use: 'border-rose-400/30 bg-rose-500/10',
};

const statusDots: Record<string, string> = {
    empty: 'bg-emerald-400',
    scheduled: 'bg-amber-400',
    in_use: 'bg-rose-400',
};
</script>

<template>
    <Head title="Live room monitor" />
    <div class="min-h-screen bg-ink-950 text-white">
        <div class="grid-pattern fixed inset-0 opacity-40"></div>
        <div class="relative mx-auto max-w-[1800px] px-4 py-5 sm:px-6 lg:px-8">
            <header class="flex flex-col gap-4 border-b border-white/10 pb-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="relative grid h-11 w-11 place-items-center rounded-2xl bg-brand-500 text-white shadow-lg">
                        <Building2 class="h-5 w-5" />
                        <span class="absolute -right-1 -top-1 h-2.5 w-2.5 animate-pulse rounded-full bg-emerald-400 ring-2 ring-ink-950"></span>
                    </span>
                    <div>
                        <p class="text-lg font-bold tracking-tight">{{ campusName }} · Live monitor</p>
                        <p class="text-[11px] uppercase tracking-[0.18em] text-white/40">{{ campusTagline }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <div class="flex items-center gap-3 text-xs font-semibold">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-emerald-300 ring-1 ring-inset ring-emerald-400/20"><span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> {{ summary.empty }} empty</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/10 px-2.5 py-1 text-amber-300 ring-1 ring-inset ring-amber-400/20"><span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span> {{ summary.scheduled }} scheduled</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-500/10 px-2.5 py-1 text-rose-300 ring-1 ring-inset ring-rose-400/20"><span class="h-1.5 w-1.5 rounded-full bg-rose-400"></span> {{ summary.in_use }} in use</span>
                    </div>
                    <div class="text-right">
                        <p class="font-mono text-3xl font-bold tabular-nums tracking-tight">{{ clock }}</p>
                        <p class="text-[11px] text-white/45">{{ dateLabel }}</p>
                    </div>
                </div>
            </header>

            <main class="mt-5 space-y-6">
                <section v-for="group in buildings" :key="group.building">
                    <div class="mb-2.5 flex items-center gap-2">
                        <Building2 class="h-4 w-4 text-white/40" />
                        <h2 class="text-xs font-bold uppercase tracking-[0.2em] text-white/50">{{ group.building }}</h2>
                        <span class="h-px flex-1 bg-white/10"></span>
                        <span class="text-[10px] text-white/35">{{ group.rooms.length }} rooms</span>
                    </div>

                    <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                        <div
                            v-for="room in group.rooms"
                            :key="room.id"
                            class="relative overflow-hidden rounded-2xl border p-4 backdrop-blur-sm transition"
                            :class="statusStyles[room.status]"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-base font-bold tracking-tight">{{ room.name }}</p>
                                    <p class="mt-0.5 text-[10px] uppercase tracking-wide text-white/40">{{ room.code }} · Floor {{ room.floor }}</p>
                                </div>
                                <span class="flex shrink-0 items-center gap-1.5 rounded-full bg-black/20 px-2 py-1 text-[9px] font-bold uppercase tracking-wide">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="statusDots[room.status]"></span>
                                    {{ room.status_label }}
                                </span>
                            </div>

                            <div v-if="room.unauthorised_occupancy" class="mt-2 flex items-center gap-1.5 rounded-lg bg-rose-500/15 px-2 py-1 text-[10px] font-semibold text-rose-200">
                                <XCircle class="h-3 w-3" /> Occupied without reservation
                            </div>

                            <div v-if="room.current_booking" class="mt-3 border-t border-white/10 pt-2.5">
                                <p class="truncate text-xs font-semibold text-white/85">{{ room.current_booking.course || 'Institutional event' }}</p>
                                <p class="mt-0.5 truncate text-[10px] text-white/45">
                                    {{ room.current_booking.class || 'Campus-wide' }}
                                    <template v-if="room.current_booking.lecturer"> · {{ room.current_booking.lecturer }}</template>
                                </p>
                                <p class="mt-1 inline-flex items-center gap-1 text-[10px] text-white/55">
                                    <Clock class="h-3 w-3" /> {{ room.current_booking.start_time }}–{{ room.current_booking.end_time }}
                                </p>
                            </div>
                            <div v-else-if="room.next_booking" class="mt-3 border-t border-white/10 pt-2.5">
                                <p class="text-[10px] uppercase tracking-wide text-white/35">Next reservation</p>
                                <p class="mt-0.5 inline-flex items-center gap-1 text-[10px] text-white/60">
                                    <Clock class="h-3 w-3" /> {{ room.next_booking.start_time }}–{{ room.next_booking.end_time }}
                                </p>
                            </div>
                            <div v-else class="mt-3 flex items-center justify-between border-t border-white/10 pt-2.5 text-[10px] text-white/45">
                                <span class="inline-flex items-center gap-1"><UsersRound class="h-3 w-3" /> {{ room.capacity }} seats</span>
                                <span>Available</span>
                            </div>
                        </div>
                    </div>
                </section>

                <div v-if="!buildings.length" class="flex min-h-[50vh] flex-col items-center justify-center text-center">
                    <WifiOff class="h-10 w-10 text-white/30" />
                    <p class="mt-3 text-sm font-semibold text-white/70">No active rooms to display</p>
                    <p class="mt-1 text-xs text-white/40">Rooms appear here once they are activated by an administrator.</p>
                </div>
            </main>

            <footer class="mt-8 flex flex-col gap-1 border-t border-white/10 py-4 text-[10px] text-white/30 sm:flex-row sm:items-center sm:justify-between">
                <p>Updates every 15 seconds · Generated {{ new Date(generatedAt).toLocaleTimeString('en-GB') }}</p>
                <p>Room status combines confirmed schedules, lecturer check-ins and trusted IoT occupancy sensors.</p>
                <p class="sm:text-right">Powered by <span class="font-semibold text-white/50">MutaraBookIt!</span></p>
            </footer>
        </div>
    </div>
</template>
