<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarCheck2,
    CalendarDays,
    CheckCircle2,
    Clock,
    DoorOpen,
    Plus,
    QrCode,
    ScanLine,
    ShieldCheck,
    UsersRound,
} from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import RoomCard from '@/Components/RoomCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { formatDate, todayISO } from '@/lib/format';
import type { Booking, Room, SharedProps } from '@/types';

const props = defineProps<{
    profile: {
        name: string;
        email: string;
        nidn?: string | null;
        program?: string | null;
        office?: string | null;
        courses: Array<{ id: number; name: string }>;
    };
    rooms: Room[];
    classes: Array<{ id: number; name: string; code: string; program?: string | null; study_program_id: number; semester: number }>;
    courses: Array<{ id: number; study_program_id: number; code: string; name: string }>;
    upcoming: Booking[];
    history: Booking[];
    summary: { empty: number; scheduled: number; in_use: number };
    stats: { upcoming: number; check_in_ready: number; total_bookings: number };
    rules: { open_minutes: number; no_show_minutes: number };
}>();

const page = usePage<SharedProps>();
const bookingModal = ref(false);
const checkingIn = ref<number | null>(null);

const form = useForm({
    room_id: '' as number | string,
    class_id: '' as number | string,
    course_id: '' as number | string,
    booking_date: todayISO(),
    start_time: '08:00',
    end_time: '09:40',
    notes: '',
});

const filteredCourses = computed(() => {
    const classroom = props.classes.find((item) => item.id === Number(form.class_id));
    if (!classroom) return props.courses;
    return props.courses.filter((course) => course.study_program_id === classroom.study_program_id);
});

const checkInReady = computed(() => props.upcoming.filter((booking) => booking.can_check_in));
const nextCheckIn = computed(() => {
    const scheduled = props.upcoming
        .filter((booking) => booking.status === 'scheduled' && !booking.can_check_in)
        .sort((a, b) => `${a.date} ${a.start_time}`.localeCompare(`${b.date} ${b.start_time}`));

    return scheduled[0] ?? null;
});

function submit() {
    form.post('/lecturer/bookings', {
        preserveScroll: true,
        onSuccess: () => {
            bookingModal.value = false;
            form.reset('room_id', 'notes');
        },
    });
}

function checkIn(booking: Booking) {
    checkingIn.value = booking.id;
    router.post(`/lecturer/bookings/${booking.id}/check-in`, { room_id: booking.room.id }, {
        preserveScroll: true,
        onFinish: () => (checkingIn.value = null),
    });
}

function openBooking(room?: Room) {
    if (room) form.room_id = room.id;
    bookingModal.value = true;
}
</script>

<template>
    <Head title="Lecturer dashboard" />
    <DashboardLayout title="Lecturer dashboard">
        <PageHeader
            eyebrow="Teaching workspace"
            :title="`Good day, ${profile.name}`"
            subtitle="Book classrooms directly, check in with the room QR and keep an eye on your classes and campus room availability."
        >
            <template #actions>
                <button type="button" class="btn-primary" @click="openBooking()">
                    <Plus class="h-4 w-4" /> New booking
                </button>
            </template>
        </PageHeader>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Upcoming classes" :value="stats.upcoming" :icon="CalendarCheck2" tone="brand" hint="Scheduled reservations" />
            <StatCard label="Check-in ready" :value="stats.check_in_ready" :icon="ScanLine" tone="amber" :hint="`Opens ${rules.open_minutes} min before`" />
            <StatCard label="Total bookings" :value="stats.total_bookings" :icon="CalendarDays" tone="slate" hint="All time" />
            <StatCard label="Rooms available" :value="summary.empty" :icon="DoorOpen" tone="emerald" :hint="`${summary.scheduled} scheduled today`" />
        </div>

        <div v-if="checkInReady.length" class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-amber-600 shadow-sm ring-1 ring-amber-200"><ScanLine class="h-4.5 w-4.5" /></span>
                    <div>
                        <p class="text-sm font-bold text-amber-900">Check-in is open</p>
                        <p class="text-xs text-amber-700">{{ checkInReady.length }} reservation{{ checkInReady.length === 1 ? '' : 's' }} waiting for your QR check-in. After {{ rules.no_show_minutes }} minutes the room is released automatically.</p>
                    </div>
                </div>
                <button type="button" class="btn-primary btn-sm" :disabled="checkingIn !== null" @click="checkIn(checkInReady[0])">
                    <CheckCircle2 class="h-3.5 w-3.5" /> Check in now
                </button>
            </div>
        </div>

        <div v-else-if="nextCheckIn" class="mt-5 rounded-2xl border border-slate-200 bg-white px-5 py-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-slate-50 text-ink-500 ring-1 ring-slate-200"><Clock class="h-4.5 w-4.5" /></span>
                    <div>
                        <p class="text-sm font-bold text-ink-900">No check-in open right now</p>
                        <p class="text-xs text-ink-500">
                            Your next check-in opens at <span class="font-semibold text-ink-800">{{ nextCheckIn.checkin_opens_at }}</span>
                            for {{ nextCheckIn.room.name }}. The Check in button unlocks automatically inside the window.
                        </p>
                    </div>
                </div>
                <Link :href="`/lecturer/bookings/${nextCheckIn.id}`" class="btn-secondary btn-sm">View booking</Link>
            </div>
        </div>

        <div class="mt-6 grid gap-5 xl:grid-cols-[1.55fr_1fr]">
            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <p class="text-sm font-bold text-ink-900">Upcoming reservations</p>
                        <p class="text-[11px] text-ink-500">Check-in opens {{ rules.open_minutes }} minutes before each class.</p>
                    </div>
                    <CalendarDays class="h-4 w-4 text-ink-400" />
                </div>
                <div v-if="upcoming.length" class="divide-y divide-slate-100">
                    <div v-for="booking in upcoming" :key="booking.id" class="px-5 py-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <div class="w-16 shrink-0 rounded-lg bg-slate-50 px-2 py-1.5 text-center ring-1 ring-slate-100">
                                <p class="text-[11px] font-bold text-ink-800">{{ booking.start_time }}</p>
                                <p class="text-[9px] text-ink-400">{{ booking.end_time }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink-900">{{ booking.course?.name || 'Reserved room' }}</p>
                                <p class="truncate text-[11px] text-ink-500">
                                    {{ formatDate(booking.date) }} · {{ booking.room.name }} · {{ booking.class?.name }}
                                </p>
                                <p class="truncate text-[11px] text-ink-400">
                                    {{ booking.room.building }} · {{ booking.room.location }}
                                    <template v-if="booking.student_count"> · {{ booking.student_count }} students</template>
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge :status="booking.status" size="sm" />
                                <button
                                    v-if="booking.status === 'scheduled'"
                                    type="button"
                                    class="btn-primary btn-sm"
                                    :class="{ 'cursor-not-allowed opacity-55': !booking.can_check_in }"
                                    :disabled="!booking.can_check_in || checkingIn === booking.id"
                                    :title="booking.can_check_in ? 'Check in now' : `Check-in opens at ${booking.checkin_opens_at}`"
                                    @click="checkIn(booking)"
                                >
                                    <ScanLine class="h-3.5 w-3.5" /> {{ booking.can_check_in ? 'Check in' : 'Check-in' }}
                                </button>
                                <Link :href="`/lecturer/bookings/${booking.id}`" class="btn-secondary btn-sm">Details</Link>
                            </div>
                        </div>
                        <p v-if="booking.status === 'scheduled'" class="mt-2 text-[10px] font-medium" :class="booking.can_check_in ? 'text-amber-700' : 'text-ink-400'">
                            <template v-if="booking.can_check_in">Check-in is open now · window {{ booking.checkin_opens_at }}–{{ booking.checkin_deadline }}.</template>
                            <template v-else>Check-in opens {{ booking.checkin_opens_at }} and closes {{ booking.checkin_deadline }}.</template>
                        </p>
                    </div>
                </div>
                <div v-else class="px-5 py-6">
                    <EmptyState :icon="CalendarCheck2" title="No upcoming reservations" description="Book a classroom for your next class; lecturer bookings are confirmed instantly.">
                        <button type="button" class="btn-primary btn-sm" @click="openBooking()"><Plus class="h-3.5 w-3.5" /> Book a room</button>
                    </EmptyState>
                </div>
            </section>

            <div class="space-y-5">
                <div class="rounded-2xl bg-gradient-to-br from-ink-950 via-ink-900 to-brand-950 p-5 text-white">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-brand-300">Your profile</p>
                    <p class="mt-2 text-lg font-bold">{{ profile.name }}</p>
                    <p class="text-xs text-white/50">{{ profile.email }}</p>
                    <div class="mt-4 grid grid-cols-2 gap-3 text-[11px]">
                        <div class="rounded-xl bg-white/[0.06] p-3">
                            <p class="text-white/40">NIDN</p>
                            <p class="mt-0.5 font-semibold">{{ profile.nidn || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white/[0.06] p-3">
                            <p class="text-white/40">Office</p>
                            <p class="mt-0.5 font-semibold">{{ profile.office || '—' }}</p>
                        </div>
                        <div class="col-span-2 rounded-xl bg-white/[0.06] p-3">
                            <p class="text-white/40">Study program</p>
                            <p class="mt-0.5 font-semibold">{{ profile.program || '—' }}</p>
                        </div>
                    </div>
                    <div v-if="profile.courses.length" class="mt-3 flex flex-wrap gap-1.5">
                        <span v-for="course in profile.courses" :key="course.id" class="rounded-md bg-white/10 px-2 py-1 text-[10px] font-medium text-white/70">{{ course.name }}</span>
                    </div>
                </div>

                <div class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><QrCode class="h-4 w-4 text-brand-600" /> Check-in & no-show policy</p>
                    <ul class="mt-3 space-y-2.5 text-xs leading-relaxed text-ink-500">
                        <li class="flex gap-2"><Clock class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Check-in opens {{ rules.open_minutes }} minutes before the start time.</li>
                        <li class="flex gap-2"><ShieldCheck class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Only the assigned lecturer may check in with the correct room QR.</li>
                        <li class="flex gap-2"><DoorOpen class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Missing the {{ rules.no_show_minutes }}-minute window expires the reservation and releases the room.</li>
                        <li class="flex gap-2"><UsersRound class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Cancelling notifies students and frees the room immediately.</li>
                    </ul>
                </div>
            </div>
        </div>

        <section class="mt-7">
            <div class="flex items-end justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-600">Campus spaces</p>
                    <h2 class="mt-0.5 text-lg font-bold tracking-tight text-ink-950">Book another room</h2>
                </div>
                <Link href="/" class="text-xs font-semibold text-brand-700 hover:underline">Full directory</Link>
            </div>
            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                <div v-for="room in rooms.slice(0, 8)" :key="room.id" class="relative">
                    <RoomCard :room="room" />
                    <button
                        type="button"
                        class="absolute bottom-3 right-3 rounded-lg bg-white/95 px-2.5 py-1.5 text-[10px] font-bold text-brand-700 shadow-sm ring-1 ring-slate-200 transition hover:bg-brand-600 hover:text-white"
                        @click.stop.prevent="openBooking(room)"
                    >
                        Book
                    </button>
                </div>
            </div>
        </section>

        <section v-if="history.length" class="mt-8 card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <p class="text-sm font-bold text-ink-900">Past reservations</p>
                    <p class="text-[11px] text-ink-500">Completed, cancelled and expired bookings.</p>
                </div>
                <CalendarDays class="h-4 w-4 text-ink-400" />
            </div>
            <div class="table-wrap border-0">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Room</th>
                            <th>Course</th>
                            <th>Class</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <tr v-for="booking in history.slice(0, 10)" :key="booking.id">
                            <td class="text-xs">{{ formatDate(booking.date) }}<span class="block text-[10px] text-ink-400">{{ booking.start_time }}–{{ booking.end_time }}</span></td>
                            <td class="text-xs font-semibold text-ink-800">{{ booking.room.name }}</td>
                            <td class="text-xs">{{ booking.course?.name || '—' }}</td>
                            <td class="text-xs">{{ booking.class?.name || '—' }}</td>
                            <td><StatusBadge :status="booking.status" size="sm" /></td>
                            <td><Link :href="`/lecturer/bookings/${booking.id}`" class="text-xs font-semibold text-brand-700 hover:underline">View</Link></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <Modal :show="bookingModal" title="Book a classroom" description="Direct lecturer reservation with instant confirmation." max-width="2xl" @close="bookingModal = false">
            <form id="lecturer-booking-form" class="space-y-4" @submit.prevent="submit">
                <div>
                    <label class="label">Room</label>
                    <select v-model="form.room_id" class="input">
                        <option value="" disabled>Select a room</option>
                        <option v-for="room in rooms" :key="room.id" :value="room.id">
                            {{ room.name }} · {{ room.building }} · {{ room.capacity }} seats
                        </option>
                    </select>
                    <p v-if="form.errors.room_id" class="mt-1 text-xs text-rose-600">{{ form.errors.room_id }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Class</label>
                        <select v-model="form.class_id" class="input" @change="form.course_id = ''">
                            <option value="" disabled>Select class</option>
                            <option v-for="item in classes" :key="item.id" :value="item.id">{{ item.name }} · {{ item.program }} ({{ item.code }})</option>
                        </select>
                        <p v-if="form.errors.class_id" class="mt-1 text-xs text-rose-600">{{ form.errors.class_id }}</p>
                    </div>
                    <div>
                        <label class="label">Course</label>
                        <select v-model="form.course_id" class="input">
                            <option value="" disabled>Select course</option>
                            <option v-for="course in filteredCourses" :key="course.id" :value="course.id">{{ course.code }} · {{ course.name }}</option>
                        </select>
                        <p v-if="form.errors.course_id" class="mt-1 text-xs text-rose-600">{{ form.errors.course_id }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="label">Date</label>
                        <input v-model="form.booking_date" type="date" class="input" :min="todayISO()" />
                        <p v-if="form.errors.booking_date" class="mt-1 text-xs text-rose-600">{{ form.errors.booking_date }}</p>
                    </div>
                    <div>
                        <label class="label">Start</label>
                        <input v-model="form.start_time" type="time" class="input" />
                        <p v-if="form.errors.start_time" class="mt-1 text-xs text-rose-600">{{ form.errors.start_time }}</p>
                    </div>
                    <div>
                        <label class="label">End</label>
                        <input v-model="form.end_time" type="time" class="input" />
                        <p v-if="form.errors.end_time" class="mt-1 text-xs text-rose-600">{{ form.errors.end_time }}</p>
                    </div>
                </div>

                <div>
                    <label class="label">Notes (optional)</label>
                    <textarea v-model="form.notes" rows="2" class="input" placeholder="Agenda, equipment or special arrangements"></textarea>
                </div>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="bookingModal = false">Cancel</button>
                <button type="submit" form="lecturer-booking-form" class="btn-primary" :disabled="form.processing">
                    {{ form.processing ? 'Reserving…' : 'Confirm booking' }}
                </button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
