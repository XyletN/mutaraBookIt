<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarDays,
    CheckCircle2,
    Clock,
    DoorOpen,
    MapPin,
    QrCode,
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
const cancelForm = useForm({ reason: '' });
const cancelError = computed(() => (cancelForm.errors as Record<string, string | undefined>).booking);

function submitCancel() {
    cancelForm.post(`/admin/bookings/${props.booking.id}/cancel`, {
        preserveScroll: true,
        onSuccess: () => {
            cancelModal.value = false;
            cancelForm.reset();
        },
    });
}
</script>

<template>
    <Head :title="`Booking ${booking.reference}`" />
    <DashboardLayout title="Booking detail">
        <Link href="/admin/bookings" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to bookings
        </Link>

        <div class="mt-4 grid gap-5 xl:grid-cols-[1.5fr_1fr]">
            <div class="space-y-5">
                <div class="card overflow-hidden">
                    <div class="relative overflow-hidden bg-gradient-to-br from-ink-950 via-ink-900 to-brand-950 px-6 py-5 text-white">
                        <div class="grid-pattern absolute inset-0 opacity-40"></div>
                        <div class="relative flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-brand-300">{{ booking.reference }} · {{ booking.source_label }}</p>
                                <h1 class="mt-1 text-2xl font-bold tracking-tight">{{ booking.course?.name || 'Institutional reservation' }}</h1>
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
                            <p class="mt-1 text-[11px] text-ink-400">{{ booking.room.capacity }} seats · {{ booking.room.type_label }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-4">
                            <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wide text-ink-400"><UsersRound class="h-3.5 w-3.5" /> Class</p>
                            <p class="mt-1.5 text-sm font-bold text-ink-900">{{ booking.class?.name || 'Campus-wide' }}</p>
                            <p class="text-xs text-ink-500">{{ booking.class?.program || '—' }}</p>
                            <p class="mt-1 text-[11px] text-ink-400">{{ booking.student_count }} students attached</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-4">
                            <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wide text-ink-400"><Clock class="h-3.5 w-3.5" /> Check-in window</p>
                            <p class="mt-1.5 text-sm font-bold text-ink-900">{{ booking.checkin_opens_at }} – {{ booking.checkin_deadline }}</p>
                            <p class="text-xs" :class="booking.checked_in_at ? 'text-emerald-600' : 'text-ink-500'">
                                {{ booking.checked_in_at ? `Checked in at ${booking.checked_in_at}` : 'Not checked in yet' }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-4">
                            <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wide text-ink-400"><CalendarDays class="h-3.5 w-3.5" /> Lecturer</p>
                            <p class="mt-1.5 text-sm font-bold text-ink-900">{{ booking.lecturer?.name || 'Not assigned' }}</p>
                            <p class="text-xs text-ink-500">{{ booking.lecturer?.email || '—' }}</p>
                            <p class="mt-1 text-[11px] text-ink-400">{{ formatDate(booking.date, true) }}</p>
                        </div>
                    </div>

                    <div v-if="booking.notes" class="border-t border-slate-100 px-5 py-4">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-ink-400">Notes</p>
                        <p class="mt-1 text-xs leading-relaxed text-ink-600">{{ booking.notes }}</p>
                    </div>

                    <div v-if="booking.cancellation_reason" class="border-t border-rose-100 bg-rose-50/60 px-5 py-4">
                        <p class="flex items-center gap-2 text-xs font-semibold text-rose-800"><XCircle class="h-4 w-4" /> Cancelled</p>
                        <p class="mt-1 text-xs text-rose-700">{{ booking.cancellation_reason }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                        <Link :href="`/admin/rooms/${booking.room.id}`" class="btn-secondary btn-sm"><DoorOpen class="h-3.5 w-3.5" /> Room detail</Link>
                        <Link :href="`/admin/rooms/${booking.room.id}/history`" class="btn-secondary btn-sm"><Clock class="h-3.5 w-3.5" /> Status history</Link>
                        <button v-if="booking.can_cancel" type="button" class="btn-danger btn-sm" @click="cancelModal = true">
                            <XCircle class="h-3.5 w-3.5" /> Cancel reservation
                        </button>
                    </div>
                </div>
            </div>

            <div class="space-y-5">
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <p class="text-sm font-bold text-ink-900">Students</p>
                            <p class="text-[11px] text-ink-500">{{ booking.student_count }} attached</p>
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
                    <div v-else class="px-5 py-6 text-center text-xs text-ink-500">No individual students attached.</div>
                </div>

                <div class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><QrCode class="h-4 w-4 text-brand-600" /> QR check-in</p>
                    <p class="mt-2 text-xs leading-relaxed text-ink-500">
                        The assigned lecturer must scan the physical room QR at the door within the check-in window. If the window is missed, the reservation expires automatically and the room is released.
                    </p>
                    <div class="mt-3 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                        <img :src="booking.room.qr_image_url" alt="" class="h-14 w-14 rounded-lg ring-1 ring-slate-200" />
                        <div class="min-w-0 text-[11px] text-ink-500">
                            <p class="font-semibold text-ink-700">{{ booking.room.code }}</p>
                            <p class="truncate">{{ booking.room.location }}</p>
                        </div>
                    </div>
                </div>

                <div class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><CheckCircle2 class="h-4 w-4 text-brand-600" /> Timeline</p>
                    <div class="mt-3 space-y-3 text-xs">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500"></span>
                            <div><p class="font-semibold text-ink-800">Reserved</p><p class="text-[11px] text-ink-500">{{ booking.date_label }} · {{ booking.start_time }}–{{ booking.end_time }}</p></div>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full" :class="booking.checked_in_at ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                            <div><p class="font-semibold text-ink-800">Check-in</p><p class="text-[11px] text-ink-500">{{ booking.checked_in_at ? `Completed at ${booking.checked_in_at}` : `Expected ${booking.checkin_opens_at}–${booking.checkin_deadline}` }}</p></div>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full" :class="booking.status === 'completed' ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                            <div><p class="font-semibold text-ink-800">Completion</p><p class="text-[11px] text-ink-500">{{ booking.status === 'completed' ? 'Class completed' : 'Recorded automatically after the class' }}</p></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="cancelModal" title="Cancel reservation" :description="`${booking.reference} · ${booking.room.name}`" max-width="md" @close="cancelModal = false">
            <form id="admin-cancel-booking-form" class="space-y-4" @submit.prevent="submitCancel">
                <div>
                    <label class="label">Reason</label>
                    <textarea v-model="cancelForm.reason" rows="3" class="input" placeholder="Explain why this reservation is cancelled"></textarea>
                    <p v-if="cancelForm.errors.reason" class="mt-1 text-xs text-rose-600">{{ cancelForm.errors.reason }}</p>
                </div>
                <p class="flex items-start gap-2 text-[11px] leading-relaxed text-ink-500">
                    <XCircle class="mt-0.5 h-3.5 w-3.5 shrink-0 text-rose-500" />
                    The lecturer and all attached students will be notified. The room becomes available immediately.
                </p>
                <p v-if="cancelError" class="text-xs text-rose-600">{{ cancelError }}</p>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="cancelModal = false">Keep booking</button>
                <button type="submit" form="admin-cancel-booking-form" class="btn-danger" :disabled="cancelForm.processing">Cancel reservation</button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
