<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, LoaderCircle, Save, Sparkles } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { todayISO } from '@/lib/format';

type EventForm = {
    id: number;
    event_name: string;
    description?: string | null;
    room_id?: number | null;
    class_id?: number | null;
    event_date: string;
    start_time: string;
    end_time: string;
    responsible_person: string;
    department?: string | null;
    status: string;
    booking_reference?: string | null;
};

const props = defineProps<{
    event: EventForm | null;
    rooms: Array<{ id: number; name: string; building: string; floor: string; capacity: number }>;
    classes: Array<{ id: number; name: string; study_program_id: number; studyProgram?: { code: string; name: string } | null }>;
}>();

const isEdit = computed(() => Boolean(props.event));

const form = useForm({
    event_name: props.event?.event_name ?? '',
    description: props.event?.description ?? '',
    room_id: (props.event?.room_id ?? '') as number | string,
    class_id: (props.event?.class_id ?? '') as number | string,
    event_date: props.event?.event_date ?? todayISO(),
    start_time: props.event?.start_time ?? '08:00',
    end_time: props.event?.end_time ?? '10:00',
    responsible_person: props.event?.responsible_person ?? '',
    department: props.event?.department ?? '',
});

function submit() {
    if (props.event) {
        form.put(`/admin/special-events/${props.event.id}`, { preserveScroll: true });
        return;
    }

    form.post('/admin/special-events', { preserveScroll: true });
}
</script>

<template>
    <Head :title="isEdit ? 'Edit special event' : 'New special event'" />
    <DashboardLayout title="Special events">
        <Link href="/admin/special-events" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to special events
        </Link>

        <div class="mt-4">
            <PageHeader
                eyebrow="Reservations"
                :title="isEdit ? 'Edit special event' : 'Schedule a special event'"
                :subtitle="isEdit ? 'Update the event details. Changes are reflected in the linked reservation.' : 'Each event creates a confirmed room booking that appears on the public schedule.'"
            />
        </div>

        <form class="mt-6 grid gap-5 xl:grid-cols-[1.5fr_1fr]" @submit.prevent="submit">
            <div class="space-y-5">
                <section class="card p-5">
                    <p class="text-sm font-bold text-ink-900">Event information</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="label">Event name</label>
                            <input v-model="form.event_name" class="input" placeholder="e.g. Campus technology seminar" />
                            <p v-if="form.errors.event_name" class="mt-1 text-xs text-rose-600">{{ form.errors.event_name }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">Description (optional)</label>
                            <textarea v-model="form.description" rows="3" class="input" placeholder="Agenda, audience and any special requirements"></textarea>
                            <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
                        </div>
                        <div>
                            <label class="label">Responsible person</label>
                            <input v-model="form.responsible_person" class="input" placeholder="Event coordinator" />
                            <p v-if="form.errors.responsible_person" class="mt-1 text-xs text-rose-600">{{ form.errors.responsible_person }}</p>
                        </div>
                        <div>
                            <label class="label">Department (optional)</label>
                            <input v-model="form.department" class="input" placeholder="e.g. Student affairs" />
                            <p v-if="form.errors.department" class="mt-1 text-xs text-rose-600">{{ form.errors.department }}</p>
                        </div>
                    </div>
                </section>

                <section class="card p-5">
                    <p class="text-sm font-bold text-ink-900">Schedule</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="label">Date</label>
                            <input v-model="form.event_date" type="date" class="input" :min="todayISO()" />
                            <p v-if="form.errors.event_date" class="mt-1 text-xs text-rose-600">{{ form.errors.event_date }}</p>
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
                </section>
            </div>

            <div class="space-y-5">
                <section class="card p-5">
                    <p class="text-sm font-bold text-ink-900">Room & class</p>
                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="label">Room</label>
                            <select v-model="form.room_id" class="input">
                                <option value="" disabled>Select a room</option>
                                <option v-for="room in rooms" :key="room.id" :value="room.id">{{ room.name }} · {{ room.building }} · {{ room.capacity }} seats</option>
                            </select>
                            <p v-if="form.errors.room_id" class="mt-1 text-xs text-rose-600">{{ form.errors.room_id }}</p>
                        </div>
                        <div>
                            <label class="label">Class (optional)</label>
                            <select v-model="form.class_id" class="input">
                                <option value="">Campus-wide event</option>
                                <option v-for="item in classes" :key="item.id" :value="item.id">{{ item.name }} · {{ item.studyProgram?.name }}</option>
                            </select>
                            <p v-if="form.errors.class_id" class="mt-1 text-xs text-rose-600">{{ form.errors.class_id }}</p>
                        </div>
                    </div>
                </section>

                <section class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><Sparkles class="h-4 w-4 text-brand-600" /> Reservation impact</p>
                    <p class="mt-2 text-xs leading-relaxed text-ink-500">
                        The event creates a confirmed institutional booking from the start to the end time. Conflicts with existing reservations are rejected, and the room is blocked for the event window.
                    </p>
                    <p v-if="event?.booking_reference" class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-[11px] text-ink-500 ring-1 ring-slate-100">
                        Linked booking: <span class="font-semibold text-ink-800">{{ event.booking_reference }}</span>
                    </p>
                </section>

                <div class="flex items-center justify-end gap-2">
                    <Link href="/admin/special-events" class="btn-secondary">Cancel</Link>
                    <button type="submit" class="btn-primary" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        <Save v-else class="h-4 w-4" />
                        {{ isEdit ? 'Save changes' : 'Schedule event' }}
                    </button>
                </div>
            </div>
        </form>
    </DashboardLayout>
</template>
