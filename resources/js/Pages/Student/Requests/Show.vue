<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarDays,
    CheckCircle2,
    Clock,
    LockKeyhole,
    MapPin,
    ShieldCheck,
    UserRound,
    UsersRound,
    XCircle,
} from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import { relativeExpiry } from '@/lib/format';
import type { BookingRequest } from '@/types';

const props = defineProps<{ bookingRequest: BookingRequest }>();

const countdown = ref(relativeExpiry(props.bookingRequest.expires_at));
let timer: number | undefined;

onMounted(() => {
    timer = window.setInterval(() => {
        countdown.value = relativeExpiry(props.bookingRequest.expires_at);
    }, 30000);
});

onBeforeUnmount(() => {
    if (timer) window.clearInterval(timer);
});

function withdraw() {
    if (!window.confirm('Withdraw from this group request? The remaining participants will be notified.')) {
        return;
    }

    router.post(`/student/requests/${props.bookingRequest.id}/withdraw`);
}

const steps = [
    { key: 'pending', label: 'Collecting classmates' },
    { key: 'confirmed', label: 'Confirmed automatically' },
    { key: 'closed', label: 'Class completed' },
];

function stepState(key: string): 'done' | 'current' | 'upcoming' {
    const status = props.bookingRequest.status;

    if (key === 'pending') return status === 'pending' ? 'current' : 'done';
    if (key === 'confirmed') {
        if (status === 'confirmed') return 'current';
        if (['expired', 'cancelled'].includes(status)) return 'upcoming';
        return 'upcoming';
    }
    return 'upcoming';
}
</script>

<template>
    <Head :title="`Group request · ${bookingRequest.room.name}`" />
    <DashboardLayout title="Group request">
        <Link href="/student/dashboard" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to dashboard
        </Link>

        <div class="mt-4 grid gap-5 xl:grid-cols-[1.5fr_1fr]">
            <div class="space-y-5">
                <div class="card overflow-hidden">
                    <div class="relative overflow-hidden bg-gradient-to-br from-ink-950 via-ink-900 to-brand-950 px-6 py-5 text-white">
                        <div class="grid-pattern absolute inset-0 opacity-40"></div>
                        <div class="relative flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-brand-300">Group request · private</p>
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
                            <p class="text-xs text-ink-500">Will check in at class time</p>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 px-5 py-5">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-bold text-ink-900">Confirmation progress</p>
                            <span v-if="bookingRequest.is_open" class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700"><Clock class="h-3.5 w-3.5" /> {{ countdown }}</span>
                            <span v-else class="text-xs font-semibold text-ink-500">{{ bookingRequest.status_label }}</span>
                        </div>
                        <div class="mt-3">
                            <ProgressBar
                                :value="bookingRequest.participant_progress"
                                :label="`${bookingRequest.participant_count} of ${bookingRequest.participant_target} participants`"
                                :detail="`${bookingRequest.participant_target - bookingRequest.participant_count} more to confirm`"
                                :tone="bookingRequest.status === 'confirmed' ? 'brand' : 'amber'"
                            />
                        </div>

                        <div class="mt-5 grid gap-3 sm:grid-cols-3">
                            <div
                                v-for="(step, index) in steps"
                                :key="step.key"
                                class="rounded-xl border px-3 py-3 text-center"
                                :class="{
                                    'border-brand-200 bg-brand-50/60': stepState(step.key) === 'done',
                                    'border-amber-200 bg-amber-50/60': stepState(step.key) === 'current',
                                    'border-slate-200 bg-slate-50/60': stepState(step.key) === 'upcoming',
                                }"
                            >
                                <span class="mx-auto grid h-7 w-7 place-items-center rounded-full bg-white text-[11px] font-bold shadow-sm ring-1 ring-slate-200">
                                    {{ index + 1 }}
                                </span>
                                <p class="mt-1.5 text-[11px] font-semibold leading-tight text-ink-700">{{ step.label }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-if="bookingRequest.status === 'pending' && bookingRequest.viewer_is_participant"
                                type="button"
                                class="btn-danger btn-sm"
                                @click="withdraw"
                            >
                                <XCircle class="h-3.5 w-3.5" /> Withdraw from group
                            </button>
                            <Link
                                v-if="bookingRequest.confirmed_booking"
                                :href="`/rooms/${bookingRequest.room.id}`"
                                class="btn-primary btn-sm"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" /> View confirmed room
                            </Link>
                            <Link href="/" class="btn-secondary btn-sm">Browse other rooms</Link>
                        </div>
                        <p v-if="bookingRequest.status === 'pending'" class="mt-2 text-[11px] text-ink-500">
                            Pending requests do not reserve the room. If another booking takes the slot first, the request is cancelled automatically.
                        </p>
                    </div>
                </div>

                <div v-if="bookingRequest.failure_reason" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4">
                    <p class="flex items-center gap-2 text-sm font-semibold text-rose-800"><XCircle class="h-4 w-4" /> Request closed</p>
                    <p class="mt-1 text-xs leading-relaxed text-rose-700">{{ bookingRequest.failure_reason }}</p>
                </div>
            </div>

            <div class="space-y-5">
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <p class="text-sm font-bold text-ink-900">Participants</p>
                            <p class="text-[11px] text-ink-500">Only your group can see this list.</p>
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
                    <div v-else class="px-5 py-6 text-center text-xs text-ink-500">Participants are hidden until you join.</div>

                    <div v-if="bookingRequest.status === 'pending' && bookingRequest.viewer_is_participant" class="border-t border-slate-100 px-5 py-4">
                        <p class="text-[11px] leading-relaxed text-ink-500">
                            Invite classmates in {{ bookingRequest.class.name }} to submit the same room, course, lecturer and time. The request confirms when {{ bookingRequest.participant_target }} students have joined.
                        </p>
                    </div>
                </div>

                <div class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><ShieldCheck class="h-4 w-4 text-brand-600" /> Privacy & rules</p>
                    <ul class="mt-3 space-y-2.5 text-xs leading-relaxed text-ink-500">
                        <li class="flex gap-2"><LockKeyhole class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Pending requests are private and do not lock the room.</li>
                        <li class="flex gap-2"><UserRound class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Only students in {{ bookingRequest.class.name }} may join this request.</li>
                        <li class="flex gap-2"><Clock class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Requests expire automatically if the group does not reach three participants before the deadline.</li>
                        <li class="flex gap-2"><MapPin class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> The assigned lecturer must scan the room QR within the check-in window.</li>
                    </ul>
                </div>

                <div class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><CalendarDays class="h-4 w-4 text-brand-600" /> Request details</p>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-3"><dt class="text-ink-500">Request ID</dt><dd class="font-semibold text-ink-800">#{{ bookingRequest.id }}</dd></div>
                        <div class="flex items-center justify-between gap-3"><dt class="text-ink-500">Submitted</dt><dd class="font-semibold text-ink-800">{{ bookingRequest.date_label }}</dd></div>
                        <div class="flex items-center justify-between gap-3"><dt class="text-ink-500">Deadline</dt><dd class="font-semibold text-ink-800">{{ new Date(bookingRequest.expires_at).toLocaleString('en-GB', { dateStyle: 'medium', timeStyle: 'short' }) }}</dd></div>
                        <div class="flex items-center justify-between gap-3"><dt class="text-ink-500">Room</dt><dd class="font-semibold text-ink-800">{{ bookingRequest.room.location }}</dd></div>
                        <div class="flex items-center justify-between gap-3"><dt class="text-ink-500">Status</dt><dd><StatusBadge :status="bookingRequest.status" size="sm" /></dd></div>
                    </dl>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>
