<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarDays,
    CheckCircle2,
    Clock,
    MapPin,
    QrCode,
    ScanLine,
    ShieldCheck,
    UsersRound,
    XCircle,
} from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import { formatDate } from '@/lib/format';
import type { Booking } from '@/types';

const props = defineProps<{ booking: Booking }>();

const cancelModal = ref(false);

const checkInForm = useForm({
    room_id: props.booking.room.id,
    qr_token: '',
});

const cancelForm = useForm({ reason: '' });

const checkInError = computed(() => (checkInForm.errors as Record<string, string | undefined>).booking);
const cancelError = computed(() => (cancelForm.errors as Record<string, string | undefined>).booking);

function submitCheckIn() {
    checkInForm.post(`/lecturer/bookings/${props.booking.id}/check-in`, {
        preserveScroll: true,
        onSuccess: () => checkInForm.reset('qr_token'),
    });
}

function submitCancel() {
    cancelForm.post(`/lecturer/bookings/${props.booking.id}/cancel`, {
        preserveScroll: true,
        onSuccess: () => {
            cancelModal.value = false;
            cancelForm.reset();
        },
    });
}

const isScheduled = computed(() => props.booking.status === 'scheduled');
const canCheckIn = computed(() => props.booking.can_check_in && isScheduled.value);
</script>

<template>
    <Head :title="`Booking ${booking.reference}`" />
    <DashboardLayout title="Booking details">
        <Link href="/lecturer/dashboard" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to dashboard
        </Link>

        <div class="mt-4 grid gap-5 xl:grid-cols-[1.5fr_1fr]">
            <div class="space-y-5">
                <div class="card overflow-hidden">
                    <div class="relative overflow-hidden bg-gradient-to-br from-ink-950 via-ink-900 to-brand-950 px-6 py-5 text-white">
                        <div class="grid-pattern absolute inset-0 opacity-40"></div>
                        <div class="relative flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-brand-300">{{ booking.reference }}</p>
                                <h1 class="mt-1 text-2xl font-bold tracking-tight">{{ booking.course?.name || 'Room reservation' }}</h1>
                                <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-white/55">
                                    <span>{{ booking.date_label }}</span>
                                    <span>{{ booking.start_time }}–{{ booking.end_time }}</span>
                                    <span>{{ booking.room.name }}</span>
                                </p>
                            </div>
                            <StatusBadge :status="booking.status" :label="booking.status_label" />
                        </div>
                    </div>

                    <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 p-4">
                            <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wide text-ink-400"><MapPin class="h-3.5 w-3.5" /> Room</p>
                            <p class="mt-1.5 text-sm font-bold text-ink-900">{{ booking.room.name }}</p>
                            <p class="text-xs text-ink-500">{{ booking.room.location }}</p>
                            <p class="mt-1 text-[11px] text-ink-400">Capacity {{ booking.room.capacity }} · {{ booking.room.type_label }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-4">
                            <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wide text-ink-400"><UsersRound class="h-3.5 w-3.5" /> Class</p>
                            <p class="mt-1.5 text-sm font-bold text-ink-900">{{ booking.class?.name || 'Institutional booking' }}</p>
                            <p class="text-xs text-ink-500">{{ booking.class?.program || booking.source_label }}</p>
                            <p class="mt-1 text-[11px] text-ink-400">{{ booking.student_count }} student{{ booking.student_count === 1 ? '' : 's' }} attached</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-4">
                            <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wide text-ink-400"><Clock class="h-3.5 w-3.5" /> Check-in window</p>
                            <p class="mt-1.5 text-sm font-bold text-ink-900">{{ booking.checkin_opens_at }} – {{ booking.checkin_deadline }}</p>
                            <p class="text-xs" :class="booking.checkin_open ? 'text-emerald-600' : 'text-ink-500'">
                                {{ booking.checkin_open ? 'Check-in is open now' : 'Outside the check-in window' }}
                            </p>
                            <p v-if="booking.checked_in_at" class="mt-1 text-[11px] text-ink-400">Checked in at {{ booking.checked_in_at }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-4">
                            <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wide text-ink-400"><CalendarDays class="h-3.5 w-3.5" /> Source</p>
                            <p class="mt-1.5 text-sm font-bold text-ink-900">{{ booking.source_label }}</p>
                            <p class="text-xs text-ink-500">{{ formatDate(booking.date, true) }}</p>
                            <p v-if="booking.notes" class="mt-1 text-[11px] text-ink-400">{{ booking.notes }}</p>
                        </div>
                    </div>

                    <div v-if="booking.cancellation_reason" class="border-t border-rose-100 bg-rose-50/60 px-5 py-4">
                        <p class="flex items-center gap-2 text-xs font-semibold text-rose-800"><XCircle class="h-4 w-4" /> Cancellation reason</p>
                        <p class="mt-1 text-xs text-rose-700">{{ booking.cancellation_reason }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                        <button
                            v-if="isScheduled"
                            type="button"
                            class="btn-primary btn-sm"
                            :class="{ 'cursor-not-allowed opacity-55': !canCheckIn }"
                            :disabled="!canCheckIn || checkInForm.processing"
                            :title="canCheckIn ? 'Check in now' : `Check-in opens at ${booking.checkin_opens_at}`"
                            @click="submitCheckIn"
                        >
                            <ScanLine class="h-3.5 w-3.5" /> {{ canCheckIn ? 'Check in now' : 'Check-in locked' }}
                        </button>
                        <button v-if="booking.can_cancel" type="button" class="btn-danger btn-sm" @click="cancelModal = true">
                            <XCircle class="h-3.5 w-3.5" /> Cancel booking
                        </button>
                        <Link :href="`/rooms/${booking.room.id}`" class="btn-secondary btn-sm">View room</Link>
                    </div>
                </div>

                <div v-if="isScheduled" class="card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><QrCode class="h-4 w-4 text-brand-600" /> QR check-in</p>
                        <span class="badge" :class="canCheckIn ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-ink-500'">
                            {{ canCheckIn ? 'Window open' : 'Window closed' }}
                        </span>
                    </div>
                    <p v-if="canCheckIn" class="mt-1 text-xs leading-relaxed text-ink-500">
                        Scan the physical QR at the door with your phone and confirm the check-in, or paste the room token below. The room token is the opaque value encoded in the room QR.
                    </p>
                    <p v-else class="mt-1 text-xs leading-relaxed text-ink-500">
                        Check-in opens at <span class="font-semibold text-ink-800">{{ booking.checkin_opens_at }}</span> and closes at
                        <span class="font-semibold text-ink-800">{{ booking.checkin_deadline }}</span>. The button unlocks automatically inside that window.
                    </p>
                    <form class="mt-3 flex flex-col gap-2 sm:flex-row" @submit.prevent="submitCheckIn">
                        <input v-model="checkInForm.qr_token" class="input flex-1" :disabled="!canCheckIn" placeholder="Paste room QR token (optional)" />
                        <button type="submit" class="btn-primary" :disabled="!canCheckIn || checkInForm.processing">
                            <CheckCircle2 class="h-4 w-4" /> Verify & check in
                        </button>
                    </form>
                    <p v-if="checkInForm.errors.qr_token" class="mt-1.5 text-xs text-rose-600">{{ checkInForm.errors.qr_token }}</p>
                    <p v-if="checkInError" class="mt-1.5 text-xs text-rose-600">{{ checkInError }}</p>
                    <p class="mt-2 text-[11px] text-ink-400">Checking in without a token is allowed while you are signed in as the assigned lecturer inside the check-in window.</p>
                </div>
            </div>

            <div class="space-y-5">
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <p class="text-sm font-bold text-ink-900">Students</p>
                            <p class="text-[11px] text-ink-500">{{ booking.student_count }} attached to this booking</p>
                        </div>
                        <UsersRound class="h-4 w-4 text-ink-400" />
                    </div>
                    <div v-if="booking.students.length" class="divide-y divide-slate-100">
                        <div v-for="student in booking.students" :key="student.id" class="flex items-center gap-3 px-5 py-3">
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-50 text-[10px] font-bold text-brand-700">
                                {{ student.name.split(' ').map((part) => part[0]).slice(0, 2).join('') }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-ink-900">{{ student.name }}</p>
                                <p class="text-[10px] text-ink-400">{{ student.nim || 'Student' }}</p>
                            </div>
                        </div>
                    </div>
                    <div v-else class="px-5 py-6 text-center text-xs text-ink-500">No individual students are attached to this reservation.</div>
                </div>

                <div class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><ShieldCheck class="h-4 w-4 text-brand-600" /> Reservation timeline</p>
                    <div class="mt-4 space-y-4">
                        <div class="flex gap-3">
                            <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700"><CalendarDays class="h-3.5 w-3.5" /></span>
                            <div>
                                <p class="text-xs font-semibold text-ink-800">Reserved</p>
                                <p class="text-[11px] text-ink-500">{{ booking.date_label }} · {{ booking.start_time }}–{{ booking.end_time }}</p>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-full" :class="booking.checked_in_at ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-ink-400'"><ScanLine class="h-3.5 w-3.5" /></span>
                            <div>
                                <p class="text-xs font-semibold text-ink-800">Check-in</p>
                                <p class="text-[11px] text-ink-500">{{ booking.checked_in_at ? `Completed at ${booking.checked_in_at}` : `Expected ${booking.checkin_opens_at}–${booking.checkin_deadline}` }}</p>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-full" :class="booking.status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-ink-400'"><CheckCircle2 class="h-3.5 w-3.5" /></span>
                            <div>
                                <p class="text-xs font-semibold text-ink-800">Completion</p>
                                <p class="text-[11px] text-ink-500">{{ booking.status === 'completed' ? 'Class completed' : 'Automatically recorded after the class' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="cancelModal" title="Cancel this reservation" description="Students and the assigned lecturer will be notified. This cannot be undone." max-width="md" @close="cancelModal = false">
            <form id="cancel-booking-form" class="space-y-4" @submit.prevent="submitCancel">
                <div>
                    <label class="label">Reason</label>
                    <textarea v-model="cancelForm.reason" rows="3" class="input" placeholder="Explain why this class is cancelled"></textarea>
                    <p v-if="cancelForm.errors.reason" class="mt-1 text-xs text-rose-600">{{ cancelForm.errors.reason }}</p>
                </div>
                <p v-if="cancelError" class="text-xs text-rose-600">{{ cancelError }}</p>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="cancelModal = false">Keep booking</button>
                <button type="submit" form="cancel-booking-form" class="btn-danger" :disabled="cancelForm.processing">Cancel reservation</button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
