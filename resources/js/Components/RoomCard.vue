<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    Building2,
    CalendarClock,
    DoorOpen,
    FlaskConical,
    Library,
    Mic2,
    Presentation,
    UsersRound,
    Video,
} from '@lucide/vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate, formatTime } from '@/lib/format';
import type { Room } from '@/types';

const props = withDefaults(defineProps<{ room: Room; compact?: boolean }>(), { compact: false });

const icons: Record<string, unknown> = {
    classroom: Presentation,
    laboratory: FlaskConical,
    auditorium: Mic2,
    meeting_room: Video,
    studio: Library,
    other: DoorOpen,
};

const roomIcon = computed(() => icons[props.room.type] ?? DoorOpen);
const isActive = computed(() => props.room.status === 'in_use');
</script>

<template>
    <Link
        :href="`/rooms/${room.id}`"
        class="group card relative flex flex-col overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-[0_24px_50px_-30px_rgba(8,35,29,0.45)]"
    >
        <div class="relative h-36 overflow-hidden bg-gradient-to-br from-ink-800 via-ink-900 to-brand-950">
            <img
                v-if="room.photo_url"
                :src="room.photo_url"
                :alt="room.name"
                class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]"
            />
            <div v-else class="grid-pattern flex h-full w-full items-center justify-center opacity-90">
                <div class="grid h-16 w-16 place-items-center rounded-2xl bg-white/10 text-white/90 ring-1 ring-white/15 backdrop-blur">
                    <component :is="roomIcon" class="h-8 w-8" stroke-width="1.5" />
                </div>
                <span class="absolute bottom-3 left-4 text-[10px] font-semibold uppercase tracking-[0.2em] text-white/45">
                    {{ room.type_label }}
                </span>
            </div>
            <div class="absolute inset-x-0 top-0 flex items-start justify-between p-3.5">
                <StatusBadge :status="room.status" :label="room.status_label" />
                <span
                    v-if="room.unauthorised_occupancy"
                    class="rounded-full bg-rose-500 px-2 py-1 text-[9px] font-bold uppercase tracking-wide text-white shadow"
                >
                    Unreserved
                </span>
            </div>
            <div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-ink-950/70 to-transparent"></div>
            <p class="absolute bottom-3 right-4 text-[11px] font-semibold text-white/90">{{ room.code }}</p>
        </div>

        <div class="flex flex-1 flex-col p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <h3 class="truncate text-[15px] font-bold tracking-tight text-ink-950 group-hover:text-brand-700">
                        {{ room.name }}
                    </h3>
                    <p class="mt-0.5 flex items-center gap-1 truncate text-xs text-ink-500">
                        <Building2 class="h-3.5 w-3.5 shrink-0" />
                        {{ room.building }} · Floor {{ room.floor }}
                    </p>
                </div>
                <ArrowUpRight class="h-4 w-4 shrink-0 text-ink-300 transition group-hover:text-brand-500" />
            </div>

            <div class="mt-3 flex items-center gap-3 text-xs text-ink-500">
                <span class="inline-flex items-center gap-1.5">
                    <UsersRound class="h-3.5 w-3.5" />
                    {{ room.capacity }} seats
                </span>
                <span v-if="room.facilities?.length" class="truncate">{{ room.facilities.slice(0, 2).join(' · ') }}</span>
            </div>

            <div
                v-if="room.current_booking || room.next_booking"
                class="mt-3 flex items-start gap-2 rounded-xl border border-slate-100 bg-slate-50/80 px-3 py-2.5"
            >
                <CalendarClock class="mt-0.5 h-3.5 w-3.5 shrink-0" :class="room.current_booking ? 'text-rose-500' : 'text-brand-600'" />
                <div class="min-w-0 text-[11px] leading-relaxed">
                    <p class="truncate font-semibold text-ink-800">
                        {{ room.current_booking ? 'In use now' : 'Next booking' }}
                        <span class="font-normal text-ink-500">
                            · {{ room.current_booking?.course || room.next_booking?.course || 'Reserved' }}
                        </span>
                    </p>
                    <p class="truncate text-ink-500">
                        <template v-if="room.current_booking">
                            {{ room.current_booking.start_time }}–{{ room.current_booking.end_time }}
                            <template v-if="room.current_booking.class"> · {{ room.current_booking.class }}</template>
                        </template>
                        <template v-else-if="room.next_booking">
                            {{ formatDate(room.next_booking.date) }} · {{ formatTime(room.next_booking.start_time) }}–{{ formatTime(room.next_booking.end_time) }}
                        </template>
                    </p>
                </div>
            </div>
            <div v-else class="mt-3 rounded-xl border border-dashed border-emerald-200 bg-emerald-50/50 px-3 py-2.5 text-[11px] font-medium text-emerald-700">
                Available for reservation
            </div>
        </div>
    </Link>
</template>
