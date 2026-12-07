<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CalendarDays, Pencil, Plus, Sparkles, Trash2, XCircle } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import EmptyState from '@/Components/EmptyState.vue';

type EventRow = {
    id: number;
    event_name: string;
    description?: string | null;
    event_date: string;
    date_label: string;
    start_time: string;
    end_time: string;
    responsible_person: string;
    department?: string | null;
    status: string;
    room?: string | null;
    room_id?: number | null;
    class?: string | null;
    class_id?: number | null;
    booking_reference?: string | null;
    booking_status?: string | null;
    can_edit: boolean;
};

defineProps<{ events: EventRow[] }>();

const cancelTarget = ref<EventRow | null>(null);
const cancelForm = useForm({ reason: '' });

function submitCancel() {
    if (!cancelTarget.value) return;

    cancelForm.post(`/admin/special-events/${cancelTarget.value.id}/cancel`, {
        preserveScroll: true,
        onSuccess: () => {
            cancelTarget.value = null;
            cancelForm.reset();
        },
    });
}

function remove(event: EventRow) {
    if (window.confirm(`Delete the special event "${event.event_name}"? This cannot be undone.`)) {
        router.delete(`/admin/special-events/${event.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Special events" />
    <DashboardLayout title="Special events">
        <PageHeader
            eyebrow="Reservations"
            title="Special events"
            subtitle="Schedule campus-wide events with an assigned room. Each event creates a confirmed booking so the room is locked and visible on the public schedule."
        >
            <template #actions>
                <Link href="/admin/special-events/create" class="btn-primary"><Plus class="h-4 w-4" /> New special event</Link>
            </template>
        </PageHeader>

        <div v-if="events.length" class="mt-6 space-y-3">
            <div v-for="event in events" :key="event.id" class="card overflow-hidden">
                <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-bold text-ink-900">{{ event.event_name }}</p>
                            <StatusBadge :status="event.status" size="sm" />
                            <span v-if="event.booking_reference" class="badge bg-slate-100 text-ink-600">{{ event.booking_reference }}</span>
                        </div>
                        <p v-if="event.description" class="mt-1 line-clamp-2 max-w-3xl text-xs leading-relaxed text-ink-500">{{ event.description }}</p>
                        <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-ink-500">
                            <span class="inline-flex items-center gap-1.5"><CalendarDays class="h-3.5 w-3.5" /> {{ event.date_label }} · {{ event.start_time }}–{{ event.end_time }}</span>
                            <span v-if="event.room" class="inline-flex items-center gap-1.5">{{ event.room }}</span>
                            <span v-if="event.class">Class: {{ event.class }}</span>
                            <span>By {{ event.responsible_person }}<template v-if="event.department"> · {{ event.department }}</template></span>
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <Link :href="`/admin/special-events/${event.id}/edit`" class="btn-secondary btn-sm" :class="{ 'pointer-events-none opacity-40': !event.can_edit }">
                            <Pencil class="h-3.5 w-3.5" /> Edit
                        </Link>
                        <button v-if="event.status !== 'cancelled'" type="button" class="btn-danger btn-sm" @click="cancelTarget = event">
                            <XCircle class="h-3.5 w-3.5" /> Cancel
                        </button>
                        <button type="button" class="btn-secondary btn-sm" @click="remove(event)"><Trash2 class="h-3.5 w-3.5" /> Delete</button>
                    </div>
                </div>
                <div v-if="!event.can_edit" class="border-t border-slate-100 bg-slate-50/60 px-5 py-2 text-[11px] text-ink-500">
                    This event is locked because its linked booking is no longer scheduled. Cancel or delete the event instead.
                </div>
            </div>
        </div>

        <EmptyState v-else class="mt-6" :icon="Sparkles" title="No special events yet" description="Create an event to reserve a room for a campus-wide activity such as a seminar, workshop or ceremony.">
            <Link href="/admin/special-events/create" class="btn-primary btn-sm"><Plus class="h-3.5 w-3.5" /> Create the first event</Link>
        </EmptyState>

        <Modal :show="Boolean(cancelTarget)" title="Cancel special event" :description="cancelTarget?.event_name" max-width="md" @close="cancelTarget = null">
            <form id="admin-cancel-event-form" class="space-y-4" @submit.prevent="submitCancel">
                <div>
                    <label class="label">Reason</label>
                    <textarea v-model="cancelForm.reason" rows="3" class="input" placeholder="Why is this event being cancelled?"></textarea>
                    <p v-if="cancelForm.errors.reason" class="mt-1 text-xs text-rose-600">{{ cancelForm.errors.reason }}</p>
                </div>
                <p class="flex items-start gap-2 text-[11px] leading-relaxed text-ink-500">
                    <XCircle class="mt-0.5 h-3.5 w-3.5 shrink-0 text-rose-500" />
                    The linked reservation is cancelled and the room becomes available immediately.
                </p>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="cancelTarget = null">Keep event</button>
                <button type="submit" form="admin-cancel-event-form" class="btn-danger" :disabled="cancelForm.processing">Cancel event</button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
