<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CalendarDays, Search, XCircle } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { formatDate } from '@/lib/format';
import type { Booking, Paginated } from '@/types';

const props = defineProps<{
    bookings: Paginated<Booking>;
    filters: { search?: string; status?: string; source?: string; date?: string; room_id?: string };
    rooms: Array<{ id: number; name: string; building: string }>;
    statuses: Array<{ value: string; label: string }>;
    sources: Array<{ value: string; label: string }>;
}>();

const state = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    source: props.filters.source ?? '',
    date: props.filters.date ?? '',
    room_id: props.filters.room_id ?? '',
});

const cancelTarget = ref<Booking | null>(null);
const cancelForm = useForm({ reason: '' });
const cancelError = computed(() => (cancelForm.errors as Record<string, string | undefined>).booking);

function apply() {
    router.get('/admin/bookings', {
        search: state.search || undefined,
        status: state.status || undefined,
        source: state.source || undefined,
        date: state.date || undefined,
        room_id: state.room_id || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

function openCancel(booking: Booking) {
    cancelTarget.value = booking;
    cancelForm.reset();
}

function submitCancel() {
    if (!cancelTarget.value) return;

    cancelForm.post(`/admin/bookings/${cancelTarget.value.id}/cancel`, {
        preserveScroll: true,
        onSuccess: () => {
            cancelTarget.value = null;
            cancelForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Bookings" />
    <DashboardLayout title="Bookings">
        <PageHeader
            eyebrow="Reservations"
            title="All bookings"
            subtitle="Search every lecturer, student-group, administrative and special-event reservation. Administrators can cancel with a recorded reason."
        />

        <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                <input v-model="state.search" class="input h-10 pl-9" placeholder="Reference, lecturer or room…" @keyup.enter="apply" />
            </div>
            <select v-model="state.status" class="input h-10 py-2 lg:max-w-40" @change="apply">
                <option value="">Any status</option>
                <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
            </select>
            <select v-model="state.source" class="input h-10 py-2 lg:max-w-44" @change="apply">
                <option value="">Any source</option>
                <option v-for="source in sources" :key="source.value" :value="source.value">{{ source.label }}</option>
            </select>
            <select v-model="state.room_id" class="input h-10 py-2 lg:max-w-44" @change="apply">
                <option value="">Any room</option>
                <option v-for="room in rooms" :key="room.id" :value="room.id">{{ room.name }}</option>
            </select>
            <input v-model="state.date" type="date" class="input h-10 py-2 lg:max-w-40" @change="apply" />
            <button type="button" class="btn-primary" @click="apply">Apply</button>
        </div>

        <div v-if="bookings.data.length" class="mt-4">
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Date / time</th>
                            <th>Room</th>
                            <th>Course / class</th>
                            <th>Lecturer</th>
                            <th>Source</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <tr v-for="booking in bookings.data" :key="booking.id">
                            <td class="text-xs font-semibold text-ink-800">{{ booking.reference }}</td>
                            <td class="text-xs">{{ booking.date_label }}<span class="block text-[10px] text-ink-400">{{ booking.start_time }}–{{ booking.end_time }}</span></td>
                            <td class="text-xs">{{ booking.room.name }}<span class="block text-[10px] text-ink-400">{{ booking.room.building }}</span></td>
                            <td class="text-xs">{{ booking.course?.name || '—' }}<span class="block text-[10px] text-ink-400">{{ booking.class?.name || 'Campus-wide' }}</span></td>
                            <td class="text-xs">{{ booking.lecturer?.name || '—' }}</td>
                            <td class="text-xs"><span class="badge bg-slate-100 text-ink-600">{{ booking.source_label }}</span></td>
                            <td><StatusBadge :status="booking.status" size="sm" /></td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <Link :href="`/admin/bookings/${booking.id}`" class="text-xs font-semibold text-brand-700 hover:underline">View</Link>
                                    <button v-if="booking.can_cancel" type="button" class="text-xs font-semibold text-rose-600 hover:text-rose-700" @click="openCancel(booking)">Cancel</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-3"><Pagination :paginator="bookings" /></div>
        </div>

        <EmptyState v-else class="mt-4" :icon="CalendarDays" title="No bookings match" description="Adjust the filters or wait for lecturers and student groups to reserve rooms." />

        <Modal :show="Boolean(cancelTarget)" title="Cancel reservation" :description="cancelTarget ? `${cancelTarget.reference} · ${cancelTarget.room.name}` : ''" max-width="md" @close="cancelTarget = null">
            <form id="admin-cancel-booking" class="space-y-4" @submit.prevent="submitCancel">
                <div>
                    <label class="label">Reason</label>
                    <textarea v-model="cancelForm.reason" rows="3" class="input" placeholder="Explain why the reservation is being cancelled"></textarea>
                    <p v-if="cancelForm.errors.reason" class="mt-1 text-xs text-rose-600">{{ cancelForm.errors.reason }}</p>
                </div>
                <p class="flex items-start gap-2 text-[11px] leading-relaxed text-ink-500">
                    <XCircle class="mt-0.5 h-3.5 w-3.5 shrink-0 text-rose-500" />
                    The lecturer and attached students will be notified. The room becomes available immediately.
                </p>
                <p v-if="cancelError" class="text-xs text-rose-600">{{ cancelError }}</p>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="cancelTarget = null">Keep booking</button>
                <button type="submit" form="admin-cancel-booking" class="btn-danger" :disabled="cancelForm.processing">Cancel reservation</button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
