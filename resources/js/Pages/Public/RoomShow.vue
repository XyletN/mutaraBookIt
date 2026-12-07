<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Building2,
    CalendarClock,
    CalendarDays,
    CheckCircle2,
    Clock,
    Copy,
    DoorOpen,
    Info,
    MapPin,
    QrCode,
    ScanLine,
    UsersRound,
    XCircle,
} from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import CopyButton from '@/Components/CopyButton.vue';
import { formatDate, relativeExpiry, todayISO } from '@/lib/format';
import type { Booking, BookingRequest, Room, SharedProps } from '@/types';

const props = defineProps<{
    room: Room;
    upcomingBookings: Array<{
        id: number;
        reference: string;
        date: string;
        date_label: string;
        start_time: string;
        end_time: string;
        course?: string | null;
        class?: string | null;
        program?: string | null;
        lecturer?: string | null;
        status: string;
        source: string;
    }>;
    myBookings: Booking[];
    eligibleCheckIns: Array<{ id: number; reference: string; start_time: string; end_time: string }>;
    myRequest: BookingRequest | null;
    bookingOptions: null | {
        classes: Array<{ id: number; name: string; code: string; program?: string | null; study_program_id: number }>;
        courses: Array<{ id: number; study_program_id: number; code: string; name: string }>;
    };
    studentOptions: null | {
        lecturers: Array<{ id: number; name: string; program?: string | null }>;
        courses: Array<{ id: number; study_program_id: number; code: string; name: string }>;
    };
    studentClass: null | { id: number | null; name?: string | null };
}>();

const page = usePage<SharedProps>();
const user = computed(() => page.props.auth.user);

const bookingModal = ref(false);
const requestModal = ref(false);
const checkInModal = ref(false);
const checkingIn = ref<number | null>(null);

const bookingForm = useForm({
    room_id: props.room.id,
    class_id: '' as number | string,
    course_id: '' as number | string,
    booking_date: todayISO(),
    start_time: '08:00',
    end_time: '09:40',
    notes: '',
});

const requestForm = useForm({
    room_id: props.room.id,
    lecturer_id: '' as number | string,
    course_id: '' as number | string,
    class_id: (props.studentClass?.id ?? '') as number | string,
    booking_date: todayISO(),
    start_time: '08:00',
    end_time: '09:40',
});

const bookingError = computed(() => (bookingForm.errors as Record<string, string | undefined>).booking);
const requestError = computed(() => (requestForm.errors as Record<string, string | undefined>).request);

const filteredCourses = computed(() => {
    if (!props.bookingOptions) return [];
    const classItem = props.bookingOptions.classes.find((item) => item.id === Number(bookingForm.class_id));
    if (!classItem) return props.bookingOptions.courses;
    return props.bookingOptions.courses.filter((course) => course.study_program_id === classItem.study_program_id);
});

function submitBooking() {
    bookingForm.post('/lecturer/bookings', {
        preserveScroll: true,
        onSuccess: () => {
            bookingModal.value = false;
            bookingForm.reset('notes');
        },
    });
}

function submitRequest() {
    requestForm.post('/student/booking-requests', {
        preserveScroll: true,
        onSuccess: () => {
            requestModal.value = false;
        },
    });
}

function checkIn(booking: { id: number }) {
    checkingIn.value = booking.id;
    router.post(`/lecturer/bookings/${booking.id}/check-in`, { room_id: props.room.id }, {
        preserveScroll: true,
        onFinish: () => (checkingIn.value = null),
    });
}

function openCheckIn() {
    checkInModal.value = true;
}

const statusCopy = computed(() => {
    if (props.room.unauthorised_occupancy) {
        return 'Sensor reports occupancy without a confirmed reservation.';
    }
    if (props.room.status === 'in_use') return 'This room is currently in use.';
    if (props.room.status === 'scheduled') return 'Reserved for a later class today.';
    return 'Available for reservation today.';
});

function copyQr() {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(props.room.qr_target_url ?? '');
    }
}
</script>

<template>
    <Head :title="room.name" />
    <AppLayout>
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:py-8">
                <Link href="/" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
                    <ArrowLeft class="h-4 w-4" /> Room directory
                </Link>

                <div class="mt-5 grid gap-6 lg:grid-cols-[1.5fr_1fr] lg:items-start">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge :status="room.status" :label="room.status_label" />
                            <span class="badge bg-slate-100 text-ink-600">{{ room.type_label }}</span>
                            <span v-if="room.unauthorised_occupancy" class="badge bg-rose-50 text-rose-700">
                                <XCircle class="h-3 w-3" /> Unreserved occupancy
                            </span>
                        </div>

                        <h1 class="mt-3 text-3xl font-bold tracking-tight text-ink-950 sm:text-4xl">{{ room.name }}</h1>
                        <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-500">
                            <span class="inline-flex items-center gap-1.5"><MapPin class="h-4 w-4" /> {{ room.location }}</span>
                            <span class="inline-flex items-center gap-1.5"><UsersRound class="h-4 w-4" /> {{ room.capacity }} seats</span>
                            <span class="inline-flex items-center gap-1.5"><Building2 class="h-4 w-4" /> {{ room.code }}</span>
                        </p>
                        <p class="mt-3 max-w-2xl text-sm leading-relaxed text-ink-600">
                            {{ room.description || statusCopy }}
                        </p>

                        <div v-if="room.facilities?.length" class="mt-5 flex flex-wrap gap-2">
                            <span
                                v-for="facility in room.facilities"
                                :key="facility"
                                class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-ink-600"
                            >
                                {{ facility }}
                            </span>
                        </div>
                    </div>

                    <div class="card overflow-hidden">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <div>
                                <p class="text-sm font-bold text-ink-900">Reserve this space</p>
                                <p class="text-[11px] text-ink-500">{{ statusCopy }}</p>
                            </div>
                            <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700"><CalendarClock class="h-5 w-5" /></span>
                        </div>

                        <div class="space-y-3 px-5 py-4">
                            <template v-if="user?.role === 'lecturer'">
                                <button type="button" class="btn-primary w-full" :disabled="!room.is_active" @click="bookingModal = true">
                                    <CalendarDays class="h-4 w-4" /> Book this room
                                </button>
                                <button
                                    v-if="eligibleCheckIns.length"
                                    type="button"
                                    class="btn-secondary w-full"
                                    @click="openCheckIn"
                                >
                                    <ScanLine class="h-4 w-4" /> Check in to my class
                                </button>
                                <p class="text-center text-[11px] text-ink-400">Direct confirmation · QR check-in opens 15 minutes before class.</p>
                            </template>

                            <template v-else-if="user?.role === 'student'">
                                <Link
                                    v-if="myRequest"
                                    :href="`/student/requests/${myRequest.id}`"
                                    class="btn-primary w-full"
                                >
                                    <UsersRound class="h-4 w-4" /> View my group progress
                                </Link>
                                <button v-else type="button" class="btn-primary w-full" @click="requestModal = true">
                                    <UsersRound class="h-4 w-4" /> Start a group request
                                </button>
                                <p class="text-center text-[11px] text-ink-400">
                                    Student bookings need 3 classmates from {{ studentClass?.name || 'your class' }}.
                                </p>
                            </template>

                            <template v-else>
                                <Link href="/login" class="btn-primary w-full">Sign in to reserve</Link>
                                <Link href="/register" class="btn-secondary w-full">Create a campus account</Link>
                                <p class="text-center text-[11px] text-ink-400">Campus accounts only. Students need three classmates to confirm.</p>
                            </template>
                        </div>

                        <div class="border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                            <div class="flex items-center gap-3">
                                <img :src="room.qr_image_url" :alt="`${room.name} QR code`" class="h-16 w-16 rounded-lg border border-white bg-white p-1 shadow-sm" />
                                <div class="min-w-0 flex-1">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-400">Room QR check-in</p>
                                    <p class="truncate text-xs text-ink-600">{{ room.qr_target_url }}</p>
                                    <div class="mt-1 flex items-center gap-3">
                                        <CopyButton :value="room.qr_target_url ?? ''" label="Copy link" />
                                        <a :href="room.qr_image_url" target="_blank" class="text-xs font-semibold text-brand-700 hover:underline">Open QR</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <p class="text-sm font-bold text-ink-900">Upcoming schedule</p>
                            <p class="text-[11px] text-ink-500">Confirmed reservations only. Pending group requests never appear publicly.</p>
                        </div>
                        <Link href="/schedule" class="text-xs font-semibold text-brand-700 hover:underline">Full schedule</Link>
                    </div>

                    <div v-if="upcomingBookings.length" class="divide-y divide-slate-100">
                        <div
                            v-for="booking in upcomingBookings"
                            :key="booking.id"
                            class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center"
                        >
                            <div class="flex w-full items-center gap-3 sm:w-44">
                                <div class="w-16 shrink-0 rounded-lg bg-slate-50 px-2 py-1.5 text-center ring-1 ring-slate-100">
                                    <p class="text-[11px] font-bold text-ink-800">{{ booking.start_time }}</p>
                                    <p class="text-[9px] text-ink-400">{{ booking.end_time }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink-800">{{ formatDate(booking.date) }}</p>
                                    <p class="truncate text-[10px] text-ink-400">{{ booking.reference }}</p>
                                </div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink-900">{{ booking.course || 'Institutional event' }}</p>
                                <p class="truncate text-[11px] text-ink-500">
                                    {{ booking.class || 'Campus-wide' }}<template v-if="booking.lecturer"> · {{ booking.lecturer }}</template>
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="badge bg-slate-100 text-ink-500">{{ booking.source.replaceAll('_', ' ') }}</span>
                                <StatusBadge :status="booking.status" size="sm" />
                            </div>
                        </div>
                    </div>

                    <div v-else class="px-5 py-12 text-center">
                        <CalendarDays class="mx-auto h-8 w-8 text-ink-300" />
                        <p class="mt-3 text-sm font-semibold text-ink-800">No upcoming reservations</p>
                        <p class="mt-1 text-xs text-ink-500">This room is free for the next available slot.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div v-if="myRequest" class="card p-5">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-bold text-ink-900">Your group request</p>
                            <StatusBadge :status="myRequest.status" size="sm" />
                        </div>
                        <p class="mt-1 text-[11px] text-ink-500">
                            {{ myRequest.date_label }} · {{ myRequest.start_time }}–{{ myRequest.end_time }}
                        </p>
                        <div class="mt-4">
                            <ProgressBar
                                :value="myRequest.participant_progress"
                                :label="`${myRequest.participant_count} of ${myRequest.participant_target} participants`"
                                :detail="relativeExpiry(myRequest.expires_at)"
                                :tone="myRequest.participant_count >= myRequest.participant_target ? 'brand' : 'amber'"
                            />
                        </div>
                        <Link :href="`/student/requests/${myRequest.id}`" class="btn-secondary mt-4 w-full">Open request</Link>
                    </div>

                    <div v-if="myBookings.length" class="card overflow-hidden">
                        <p class="border-b border-slate-100 px-5 py-4 text-sm font-bold text-ink-900">My reservations here</p>
                        <div class="divide-y divide-slate-100">
                            <div v-for="booking in myBookings" :key="booking.id" class="px-5 py-3">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-semibold text-ink-800">{{ formatDate(booking.date) }} · {{ booking.start_time }}–{{ booking.end_time }}</p>
                                    <StatusBadge :status="booking.status" size="sm" />
                                </div>
                                <p class="mt-0.5 text-[11px] text-ink-500">{{ booking.course?.name || booking.reference }}</p>
                                <div class="mt-2 flex items-center gap-2">
                                    <Link :href="`/lecturer/bookings/${booking.id}`" class="btn-secondary btn-sm">Details</Link>
                                    <button
                                        v-if="booking.can_check_in"
                                        type="button"
                                        class="btn-primary btn-sm"
                                        :disabled="checkingIn === booking.id"
                                        @click="checkIn(booking)"
                                    >
                                        <ScanLine class="h-3.5 w-3.5" /> Check in
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><Info class="h-4 w-4 text-brand-600" /> Reservation rules</p>
                        <ul class="mt-3 space-y-2 text-xs leading-relaxed text-ink-500">
                            <li class="flex gap-2"><Clock class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Check-in opens 15 minutes before the class and closes 10 minutes after the start time.</li>
                            <li class="flex gap-2"><DoorOpen class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Rooms without a check-in are released automatically and marked as a no-show.</li>
                            <li class="flex gap-2"><QrCode class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Scan the physical room QR or use the check-in button in your booking.</li>
                            <li class="flex gap-2"><UsersRound class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Student requests stay private until three classmates confirm.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <Modal :show="bookingModal" title="Book this room" description="Direct reservation for lecturers. Confirmation is instant." max-width="2xl" @close="bookingModal = false">
            <form id="booking-form" class="space-y-4" @submit.prevent="submitBooking">
                <div>
                    <label class="label">Class</label>
                    <select v-model="bookingForm.class_id" class="input" @change="bookingForm.course_id = ''">
                        <option value="" disabled>Select class</option>
                        <option v-for="item in bookingOptions?.classes ?? []" :key="item.id" :value="item.id">
                            {{ item.name }} · {{ item.program }} ({{ item.code }})
                        </option>
                    </select>
                    <p v-if="bookingForm.errors.class_id" class="mt-1 text-xs text-rose-600">{{ bookingForm.errors.class_id }}</p>
                </div>
                <div>
                    <label class="label">Course</label>
                    <select v-model="bookingForm.course_id" class="input">
                        <option value="" disabled>Select course</option>
                        <option v-for="course in filteredCourses" :key="course.id" :value="course.id">{{ course.code }} · {{ course.name }}</option>
                    </select>
                    <p v-if="bookingForm.errors.course_id" class="mt-1 text-xs text-rose-600">{{ bookingForm.errors.course_id }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="label">Date</label>
                        <input v-model="bookingForm.booking_date" type="date" class="input" :min="todayISO()" />
                        <p v-if="bookingForm.errors.booking_date" class="mt-1 text-xs text-rose-600">{{ bookingForm.errors.booking_date }}</p>
                    </div>
                    <div>
                        <label class="label">Start</label>
                        <input v-model="bookingForm.start_time" type="time" class="input" />
                        <p v-if="bookingForm.errors.start_time" class="mt-1 text-xs text-rose-600">{{ bookingForm.errors.start_time }}</p>
                    </div>
                    <div>
                        <label class="label">End</label>
                        <input v-model="bookingForm.end_time" type="time" class="input" />
                        <p v-if="bookingForm.errors.end_time" class="mt-1 text-xs text-rose-600">{{ bookingForm.errors.end_time }}</p>
                    </div>
                </div>
                <div>
                    <label class="label">Notes (optional)</label>
                    <textarea v-model="bookingForm.notes" rows="3" class="input" placeholder="Anything the room operator should know?"></textarea>
                </div>
                <p v-if="bookingError" class="text-xs text-rose-600">{{ bookingError }}</p>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="bookingModal = false">Cancel</button>
                <button type="submit" form="booking-form" class="btn-primary" :disabled="bookingForm.processing">
                    {{ bookingForm.processing ? 'Reserving…' : 'Confirm reservation' }}
                </button>
            </template>
        </Modal>

        <Modal :show="checkInModal" title="Check in" description="Confirm that you are present in the room." max-width="md" @close="checkInModal = false">
            <div class="space-y-3">
                <div v-for="booking in eligibleCheckIns" :key="booking.id" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3">
                    <div>
                        <p class="text-sm font-semibold text-ink-900">{{ booking.reference }}</p>
                        <p class="text-xs text-ink-500">{{ room.name }} · {{ booking.start_time }}–{{ booking.end_time }}</p>
                    </div>
                    <button type="button" class="btn-primary btn-sm" :disabled="checkingIn === booking.id" @click="checkIn(booking)">
                        <CheckCircle2 class="h-3.5 w-3.5" /> Check in
                    </button>
                </div>
                <p v-if="!eligibleCheckIns.length" class="text-sm text-ink-500">No bookings are currently inside the check-in window.</p>
            </div>
        </Modal>
    </AppLayout>
</template>
