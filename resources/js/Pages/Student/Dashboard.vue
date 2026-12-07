<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarCheck2,
    CalendarDays,
    CheckCircle2,
    Clock,
    DoorOpen,
    GraduationCap,
    Plus,
    TimerReset,
    UsersRound,
    XCircle,
} from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import RoomCard from '@/Components/RoomCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { formatDate, relativeExpiry, todayISO } from '@/lib/format';
import type { Booking, BookingRequest, Room, SharedProps } from '@/types';

const props = defineProps<{
    profile: {
        name: string;
        email: string;
        nim?: string | null;
        program?: string | null;
        classroom?: string | null;
        class_id?: number | null;
        enrollment_year?: number | null;
    };
    rooms: Room[];
    lecturers: Array<{ id: number; name: string; program?: string | null }>;
    courses: Array<{ id: number; study_program_id: number; code: string; name: string }>;
    myRequests: BookingRequest[];
    upcomingBookings: Booking[];
    history: Booking[];
    summary: { empty: number; scheduled: number; in_use: number };
    stats: { active_requests: number; confirmed_requests: number; upcoming_bookings: number };
    rules: { threshold: number; deadline_minutes: number };
}>();

const page = usePage<SharedProps>();
const content = computed(() => page.props.app.content);
const requestModal = ref(false);

function applyPlaceholders(value: string): string {
    return value
        .replace(/\{\{class\}\}/g, props.profile.classroom || 'your class')
        .replace(/\{\{threshold\}\}/g, String(props.rules.threshold))
        .replace(/\{\{deadline\}\}/g, String(props.rules.deadline_minutes));
}

const bookingSteps = computed(() =>
    content.value.group_booking_steps
        .split('\n')
        .map((step) => step.trim())
        .filter(Boolean)
        .map(applyPlaceholders),
);

const bookingNote = computed(() => applyPlaceholders(content.value.group_booking_note));

const form = useForm({
    room_id: '' as number | string,
    lecturer_id: '' as number | string,
    course_id: '' as number | string,
    class_id: (props.profile.class_id ?? '') as number | string,
    booking_date: todayISO(),
    start_time: '08:00',
    end_time: '09:40',
});

const activeRequests = computed(() => props.myRequests.filter((request) => ['pending', 'confirmed'].includes(request.status)));
const pastRequests = computed(() => props.myRequests.filter((request) => !['pending', 'confirmed'].includes(request.status)));
const requestError = computed(() => (form.errors as Record<string, string | undefined>).request);

function submit() {
    form.post('/student/booking-requests', {
        preserveScroll: true,
        onSuccess: () => {
            requestModal.value = false;
            form.reset('room_id', 'lecturer_id', 'course_id');
        },
    });
}

function openRequest(room?: Room) {
    if (room) {
        form.room_id = room.id;
    }
    requestModal.value = true;
}

const hasClass = computed(() => Boolean(props.profile.class_id));
</script>

<template>
    <Head title="Student dashboard" />
    <DashboardLayout title="Student dashboard">
        <PageHeader
            eyebrow="Student workspace"
            :title="`Hello, ${profile.name.split(' ')[0]}`"
            subtitle="Start a group request with two classmates, follow your confirmation progress and keep track of your upcoming room reservations."
        >
            <template #actions>
                <button type="button" class="btn-primary" :disabled="!hasClass" @click="openRequest()">
                    <Plus class="h-4 w-4" /> New group request
                </button>
            </template>
        </PageHeader>

        <div v-if="!hasClass" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Your student profile is not linked to a class yet. Contact the administrator before creating group requests.
        </div>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Active requests" :value="stats.active_requests" :icon="TimerReset" tone="amber" hint="Waiting for classmates" />
            <StatCard label="Confirmed groups" :value="stats.confirmed_requests" :icon="CheckCircle2" tone="emerald" hint="Auto-confirmed" />
            <StatCard label="Upcoming bookings" :value="stats.upcoming_bookings" :icon="CalendarCheck2" tone="brand" hint="On your schedule" />
            <StatCard label="Rooms available now" :value="summary.empty" :icon="DoorOpen" tone="sky" :hint="`${summary.in_use} in use`" />
        </div>

        <div class="mt-6 grid gap-5 xl:grid-cols-[1.55fr_1fr]">
            <div class="space-y-5">
                <section class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <p class="text-sm font-bold text-ink-900">My group requests</p>
                            <p class="text-[11px] text-ink-500">Private progress · only your group can see participants.</p>
                        </div>
                        <span class="badge bg-brand-50 text-brand-700">{{ rules.threshold }} classmates needed</span>
                    </div>

                    <div v-if="activeRequests.length" class="divide-y divide-slate-100">
                        <div v-for="request in activeRequests" :key="request.id" class="px-5 py-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="truncate text-sm font-semibold text-ink-900">{{ request.room.name }}</p>
                                        <StatusBadge :status="request.status" size="sm" />
                                    </div>
                                    <p class="mt-0.5 truncate text-xs text-ink-500">
                                        {{ request.course.code }} · {{ request.course.name }} · {{ request.class.name }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-ink-400">
                                        {{ request.date_label }} · {{ request.start_time }}–{{ request.end_time }} · with {{ request.lecturer.name }}
                                    </p>
                                </div>
                                <Link :href="`/student/requests/${request.id}`" class="btn-secondary btn-sm">Open</Link>
                            </div>
                            <div class="mt-3">
                                <ProgressBar
                                    :value="request.participant_progress"
                                    :label="`${request.participant_count} of ${request.participant_target} participants`"
                                    :detail="request.is_open ? relativeExpiry(request.expires_at) : request.status_label"
                                    :tone="request.status === 'confirmed' ? 'brand' : 'amber'"
                                />
                            </div>
                        </div>
                    </div>
                    <div v-else class="px-5 py-6">
                        <EmptyState :icon="UsersRound" title="No active group requests" description="Pick a room and invite two classmates from your class to confirm it instantly.">
                            <button type="button" class="btn-primary btn-sm" :disabled="!hasClass" @click="openRequest()">
                                <Plus class="h-3.5 w-3.5" /> Start a request
                            </button>
                        </EmptyState>
                    </div>
                </section>

                <section class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <p class="text-sm font-bold text-ink-900">Upcoming reservations</p>
                            <p class="text-[11px] text-ink-500">Confirmed bookings your group secured.</p>
                        </div>
                        <CalendarDays class="h-4 w-4 text-ink-400" />
                    </div>
                    <div v-if="upcomingBookings.length" class="divide-y divide-slate-100">
                        <div v-for="booking in upcomingBookings" :key="booking.id" class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
                            <div class="w-16 shrink-0 rounded-lg bg-slate-50 px-2 py-1.5 text-center ring-1 ring-slate-100">
                                <p class="text-[11px] font-bold text-ink-800">{{ booking.start_time }}</p>
                                <p class="text-[9px] text-ink-400">{{ booking.end_time }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink-900">{{ booking.course?.name || 'Reserved room' }}</p>
                                <p class="truncate text-[11px] text-ink-500">{{ formatDate(booking.date) }} · {{ booking.room.name }} · {{ booking.class?.name }}</p>
                                <p class="truncate text-[11px] text-ink-400">Lecturer: {{ booking.lecturer?.name || '—' }}</p>
                            </div>
                            <StatusBadge :status="booking.status" size="sm" />
                        </div>
                    </div>
                    <div v-else class="px-5 py-6">
                        <EmptyState :icon="CalendarDays" title="Nothing booked yet" description="Once a group request is confirmed your reservation appears here." />
                    </div>
                </section>
            </div>

            <div class="space-y-5">
                <div class="rounded-2xl bg-gradient-to-br from-ink-950 via-ink-900 to-brand-950 p-5 text-white">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-brand-300">Your profile</p>
                    <p class="mt-2 text-lg font-bold">{{ profile.name }}</p>
                    <p class="text-xs text-white/50">{{ profile.email }}</p>
                    <div class="mt-4 grid grid-cols-2 gap-3 text-[11px]">
                        <div class="rounded-xl bg-white/[0.06] p-3">
                            <p class="text-white/40">NIM</p>
                            <p class="mt-0.5 font-semibold">{{ profile.nim || '—' }}</p>
                        </div>
                        <div class="rounded-xl bg-white/[0.06] p-3">
                            <p class="text-white/40">Class</p>
                            <p class="mt-0.5 font-semibold">{{ profile.classroom || '—' }}</p>
                        </div>
                        <div class="col-span-2 rounded-xl bg-white/[0.06] p-3">
                            <p class="text-white/40">Study program</p>
                            <p class="mt-0.5 font-semibold">{{ profile.program || '—' }}</p>
                        </div>
                    </div>
                </div>

                <div class="card p-5">
                    <p class="text-sm font-bold text-ink-900">{{ content.group_booking_title }}</p>
                    <ol class="mt-3 space-y-3 text-xs leading-relaxed text-ink-500">
                        <li v-for="(step, index) in bookingSteps" :key="index" class="flex gap-2.5">
                            <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-brand-50 text-[10px] font-bold text-brand-700">{{ index + 1 }}</span>
                            {{ step }}
                        </li>
                    </ol>
                    <div class="mt-4 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-[11px] leading-relaxed text-amber-800">
                        <Clock class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                        {{ bookingNote }}
                    </div>
                </div>
            </div>
        </div>

        <section class="mt-6">
            <div class="flex items-end justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-600">Explore rooms</p>
                    <h2 class="mt-0.5 text-lg font-bold tracking-tight text-ink-950">Available campus spaces</h2>
                </div>
                <Link href="/" class="text-xs font-semibold text-brand-700 hover:underline">View directory</Link>
            </div>
            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                <RoomCard v-for="room in rooms.slice(0, 8)" :key="room.id" :room="room" />
            </div>
        </section>

        <section v-if="pastRequests.length || history.length" class="mt-8 grid gap-5 lg:grid-cols-2">
            <div v-if="pastRequests.length" class="card overflow-hidden">
                <p class="border-b border-slate-100 px-5 py-4 text-sm font-bold text-ink-900">Closed group requests</p>
                <div class="divide-y divide-slate-100">
                    <div v-for="request in pastRequests.slice(0, 6)" :key="request.id" class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-ink-800">{{ request.room.name }} · {{ request.course.code }}</p>
                            <p class="text-[11px] text-ink-500">{{ request.date_label }} · {{ request.start_time }}–{{ request.end_time }}</p>
                        </div>
                        <StatusBadge :status="request.status" size="sm" />
                    </div>
                </div>
            </div>

            <div v-if="history.length" class="card overflow-hidden">
                <p class="border-b border-slate-100 px-5 py-4 text-sm font-bold text-ink-900">Booking history</p>
                <div class="divide-y divide-slate-100">
                    <div v-for="booking in history.slice(0, 6)" :key="booking.id" class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-ink-800">{{ booking.course?.name || booking.reference }}</p>
                            <p class="text-[11px] text-ink-500">{{ formatDate(booking.date) }} · {{ booking.room.name }}</p>
                        </div>
                        <StatusBadge :status="booking.status" size="sm" />
                    </div>
                </div>
            </div>
        </section>

        <Modal :show="requestModal" title="Start a group request" description="Two classmates must submit the same slot. The room confirms automatically at three participants." max-width="2xl" @close="requestModal = false">
            <form id="student-request-form" class="space-y-4" @submit.prevent="submit">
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
                        <label class="label">Lecturer</label>
                        <select v-model="form.lecturer_id" class="input">
                            <option value="" disabled>Select lecturer</option>
                            <option v-for="lecturer in lecturers" :key="lecturer.id" :value="lecturer.id">{{ lecturer.name }}</option>
                        </select>
                        <p v-if="form.errors.lecturer_id" class="mt-1 text-xs text-rose-600">{{ form.errors.lecturer_id }}</p>
                    </div>
                    <div>
                        <label class="label">Course</label>
                        <select v-model="form.course_id" class="input">
                            <option value="" disabled>Select course</option>
                            <option v-for="course in courses" :key="course.id" :value="course.id">{{ course.code }} · {{ course.name }}</option>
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

                <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-3 text-[11px] leading-relaxed text-ink-500">
                    <p class="font-semibold text-ink-700">Requesting as {{ profile.classroom || 'your class' }}</p>
                    <p class="mt-0.5">Only classmates can join. The slot stays private until it is confirmed or expires.</p>
                </div>

                <p v-if="requestError" class="text-xs font-medium text-rose-600">{{ requestError }}</p>
                <p v-if="form.errors.class_id" class="text-xs font-medium text-rose-600">{{ form.errors.class_id }}</p>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="requestModal = false">Cancel</button>
                <button type="submit" form="student-request-form" class="btn-primary" :disabled="form.processing || !hasClass">
                    {{ form.processing ? 'Submitting…' : 'Submit request' }}
                </button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
