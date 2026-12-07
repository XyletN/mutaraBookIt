<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarDays,
    CheckCircle2,
    Clock,
    LockKeyhole,
    MapPin,
    UserRound,
    UsersRound,
    XCircle,
} from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import Modal from '@/Components/Modal.vue';
import { relativeExpiry } from '@/lib/format';
import type { BookingRequest } from '@/types';

const props = defineProps<{ bookingRequest: BookingRequest }>();

const cancelModal = ref(false);
const cancelForm = useForm({ reason: '' });

function submitCancel() {
    cancelForm.post(`/admin/requests/${props.bookingRequest.id}/cancel`, {
        preserveScroll: true,
        onSuccess: () => {
            cancelModal.value = false;
            cancelForm.reset();
        },
    });
}
</script>

<template>
    <Head :title="`Group request #${bookingRequest.id}`" />
    <DashboardLayout title="Group request">
        <Link href="/admin/requests" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to group requests
        </Link>

        <div class="mt-4 grid gap-5 xl:grid-cols-[1.5fr_1fr]">
            <div class="space-y-5">
                <div class="card overflow-hidden">
                    <div class="relative overflow-hidden bg-gradient-to-br from-ink-950 via-ink-900 to-brand-950 px-6 py-5 text-white">
                        <div class="grid-pattern absolute inset-0 opacity-40"></div>
                        <div class="relative flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-brand-300">Group request #{{ bookingRequest.id }} · private</p>
                                <h1 class="mt-1 text-2xl font-bold tracking-tight">{{ bookingRequest.room.name }}</h1>
                                <p class="mt-1 text-xs text-white/55">{{ bookingRequest.date_label }} · {{ bookingRequest.start_time }}–{{ bookingRequest.end_time }}</p>
                            </div>
                            <StatusBadge :status="bookingRequest.status" :label="bookingRequest.status_label" />
                        </div>
                    </div>

                    <div class="grid gap-4 px-5 py-5 sm:grid-cols-3">
                        <div class="rounded-xl border border-slate-200 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-ink-400">Course</p>
                            <p class="mt-1 text-sm font-semibold text-ink-900">{{ bookingRequest.course.code }}</p>
                            <p class="text-xs text-ink-500">{{ bookingRequest.course.name }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-ink-400">Class</p>
                            <p class="mt-1 text-sm font-semibold text-ink-900">{{ bookingRequest.class.name }}</p>
                            <p class="text-xs text-ink-500">{{ bookingRequest.class.program }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-ink-400">Lecturer</p>
                            <p class="mt-1 text-sm font-semibold text-ink-900">{{ bookingRequest.lecturer.name }}</p>
                            <p class="text-xs text-ink-500">Assigned teacher</p>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 px-5 py-5">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-bold text-ink-900">Confirmation progress</p>
                            <span v-if="bookingRequest.is_open" class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700"><Clock class="h-3.5 w-3.5" /> {{ relativeExpiry(bookingRequest.expires_at) }}</span>
                            <span v-else class="text-xs font-semibold text-ink-500">{{ bookingRequest.status_label }}</span>
                        </div>
                        <div class="mt-3">
                            <ProgressBar
                                :value="bookingRequest.participant_progress"
                                :label="`${bookingRequest.participant_count} of ${bookingRequest.participant_target} participants`"
                                :detail="`${Math.max(0, bookingRequest.participant_target - bookingRequest.participant_count)} more to confirm`"
                                :tone="bookingRequest.status === 'confirmed' ? 'brand' : 'amber'"
                            />
                        </div>
                    </div>

                    <div v-if="bookingRequest.failure_reason" class="border-t border-rose-100 bg-rose-50/60 px-5 py-4">
                        <p class="flex items-center gap-2 text-xs font-semibold text-rose-800"><XCircle class="h-4 w-4" /> Request closed</p>
                        <p class="mt-1 text-xs leading-relaxed text-rose-700">{{ bookingRequest.failure_reason }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                        <Link v-if="bookingRequest.confirmed_booking" :href="`/admin/bookings/${bookingRequest.confirmed_booking.id}`" class="btn-primary btn-sm">
                            <CheckCircle2 class="h-3.5 w-3.5" /> View confirmed booking
                        </Link>
                        <Link :href="`/admin/rooms/${bookingRequest.room.id}`" class="btn-secondary btn-sm"><MapPin class="h-3.5 w-3.5" /> Room detail</Link>
                        <button v-if="bookingRequest.is_open || bookingRequest.status === 'confirmed'" type="button" class="btn-danger btn-sm" @click="cancelModal = true">
                            <XCircle class="h-3.5 w-3.5" /> Cancel request
                        </button>
                    </div>
                </div>
            </div>

            <div class="space-y-5">
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <p class="text-sm font-bold text-ink-900">Participants</p>
                            <p class="text-[11px] text-ink-500">{{ bookingRequest.participant_count }} joined</p>
                        </div>
                        <UsersRound class="h-4 w-4 text-ink-400" />
                    </div>
                    <div v-if="bookingRequest.participants.length" class="divide-y divide-slate-100">
                        <div v-for="participant in bookingRequest.participants" :key="participant.id" class="flex items-center gap-3 px-5 py-3">
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-50 text-[10px] font-bold text-brand-700">
                                {{ participant.name.split(' ').map((part) => part[0]).slice(0, 2).join('') }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-ink-900">{{ participant.name }}</p>
                                <p class="text-[10px] text-ink-400">{{ participant.nim || 'Student' }} · joined {{ participant.joined_at }}</p>
                            </div>
                            <CheckCircle2 class="h-4 w-4 text-emerald-500" />
                        </div>
                    </div>
                    <div v-else class="px-5 py-6 text-center text-xs text-ink-500">No participants recorded.</div>
                </div>

                <div class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><LockKeyhole class="h-4 w-4 text-brand-600" /> Privacy rules</p>
                    <ul class="mt-3 space-y-2.5 text-xs leading-relaxed text-ink-500">
                        <li class="flex gap-2"><LockKeyhole class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Pending requests are never shown on the public schedule and do not lock the room.</li>
                        <li class="flex gap-2"><UserRound class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Only classmates from {{ bookingRequest.class.name }} can join.</li>
                        <li class="flex gap-2"><CalendarDays class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Requests confirm automatically once {{ bookingRequest.participant_target }} students join.</li>
                    </ul>
                </div>
            </div>
        </div>

        <Modal :show="cancelModal" title="Cancel group request" :description="`Request #${bookingRequest.id} · ${bookingRequest.room.name}`" max-width="md" @close="cancelModal = false">
            <form id="admin-cancel-request-form" class="space-y-4" @submit.prevent="submitCancel">
                <div>
                    <label class="label">Reason</label>
                    <textarea v-model="cancelForm.reason" rows="3" class="input" placeholder="Explain why this request is cancelled"></textarea>
                    <p v-if="cancelForm.errors.reason" class="mt-1 text-xs text-rose-600">{{ cancelForm.errors.reason }}</p>
                </div>
                <p class="flex items-start gap-2 text-[11px] leading-relaxed text-ink-500">
                    <XCircle class="mt-0.5 h-3.5 w-3.5 shrink-0 text-rose-500" />
                    All participants will be notified. If a booking was already confirmed it will be cancelled and the room released.
                </p>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="cancelModal = false">Keep request</button>
                <button type="submit" form="admin-cancel-request-form" class="btn-danger" :disabled="cancelForm.processing">Cancel request</button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
