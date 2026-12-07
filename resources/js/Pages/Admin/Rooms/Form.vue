<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, LoaderCircle, Save } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { Room } from '@/types';

const props = defineProps<{
    room: Room | null;
    types: Record<string, string>;
}>();

const isEdit = computed(() => Boolean(props.room));

const form = useForm({
    code: props.room?.code ?? '',
    name: props.room?.name ?? '',
    type: props.room?.type ?? 'classroom',
    building: props.room?.building ?? '',
    floor: props.room?.floor ?? '1',
    room_number: props.room?.room_number ?? '',
    capacity: props.room?.capacity ?? 30,
    description: props.room?.description ?? '',
    facilities: (props.room?.facilities ?? []).join(', '),
    is_active: props.room?.is_active ?? true,
    photo: null as File | null,
});

function onPhoto(event: Event) {
    const input = event.target as HTMLInputElement;
    form.photo = input.files?.[0] ?? null;
}

function submit() {
    const forceFormData = form.photo instanceof File;

    if (props.room) {
        form.transform((data) => ({ ...data, _method: 'put' }))
            .post(`/admin/rooms/${props.room.id}`, { forceFormData, preserveScroll: true });
        return;
    }

    form.post('/admin/rooms', { forceFormData, preserveScroll: true });
}
</script>

<template>
    <Head :title="isEdit ? 'Edit room' : 'Add room'" />
    <DashboardLayout title="Rooms">
        <Link href="/admin/rooms" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to rooms
        </Link>

        <div class="mt-4">
            <PageHeader
                eyebrow="Spaces"
                :title="isEdit ? 'Edit room' : 'Add a new room'"
                :subtitle="isEdit ? 'Update room details, capacity and facilities.' : 'New rooms automatically receive a secure, opaque QR token for check-in.'"
            />
        </div>

        <form class="mt-6 grid gap-5 xl:grid-cols-[1.5fr_1fr]" @submit.prevent="submit">
            <div class="space-y-5">
                <section class="card p-5">
                    <p class="text-sm font-bold text-ink-900">Room details</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Room name</label>
                            <input v-model="form.name" class="input" placeholder="e.g. Computer Laboratory 01" />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <label class="label">Room code</label>
                            <input v-model="form.code" class="input uppercase" placeholder="e.g. LAB-01" />
                            <p v-if="form.errors.code" class="mt-1 text-xs text-rose-600">{{ form.errors.code }}</p>
                        </div>
                        <div>
                            <label class="label">Type</label>
                            <select v-model="form.type" class="input">
                                <option v-for="(label, value) in types" :key="value" :value="value">{{ label }}</option>
                            </select>
                            <p v-if="form.errors.type" class="mt-1 text-xs text-rose-600">{{ form.errors.type }}</p>
                        </div>
                        <div>
                            <label class="label">Capacity</label>
                            <input v-model.number="form.capacity" type="number" min="1" max="2000" class="input" />
                            <p v-if="form.errors.capacity" class="mt-1 text-xs text-rose-600">{{ form.errors.capacity }}</p>
                        </div>
                        <div>
                            <label class="label">Building</label>
                            <input v-model="form.building" class="input" placeholder="e.g. Building A" />
                            <p v-if="form.errors.building" class="mt-1 text-xs text-rose-600">{{ form.errors.building }}</p>
                        </div>
                        <div>
                            <label class="label">Floor</label>
                            <input v-model="form.floor" class="input" placeholder="e.g. 1" />
                            <p v-if="form.errors.floor" class="mt-1 text-xs text-rose-600">{{ form.errors.floor }}</p>
                        </div>
                        <div>
                            <label class="label">Room number</label>
                            <input v-model="form.room_number" class="input" placeholder="e.g. A-101" />
                            <p v-if="form.errors.room_number" class="mt-1 text-xs text-rose-600">{{ form.errors.room_number }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">Description</label>
                            <textarea v-model="form.description" rows="3" class="input" placeholder="Short description of the space"></textarea>
                            <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">Facilities</label>
                            <input v-model="form.facilities" class="input" placeholder="Projector, Whiteboard, Air conditioning" />
                            <p class="mt-1 text-[11px] text-ink-400">Separate facilities with commas.</p>
                        </div>
                    </div>
                </section>
            </div>

            <div class="space-y-5">
                <section class="card p-5">
                    <p class="text-sm font-bold text-ink-900">Photo</p>
                    <div class="mt-3">
                        <img v-if="room?.photo_url" :src="room.photo_url" alt="" class="h-40 w-full rounded-xl object-cover ring-1 ring-slate-200" />
                        <div v-else class="grid h-40 place-items-center rounded-xl bg-slate-50 text-xs text-ink-400 ring-1 ring-slate-200">No photo uploaded</div>
                        <input type="file" accept="image/*" class="mt-3 block w-full text-xs text-ink-500 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700" @change="onPhoto" />
                        <p v-if="form.errors.photo" class="mt-1 text-xs text-rose-600">{{ form.errors.photo }}</p>
                    </div>
                </section>

                <section class="card p-5">
                    <label class="flex items-center justify-between gap-3">
                        <span>
                            <span class="block text-sm font-semibold text-ink-800">Room active</span>
                            <span class="block text-[11px] text-ink-500">Inactive rooms cannot be booked.</span>
                        </span>
                        <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                    </label>
                </section>

                <div v-if="isEdit && room" class="card p-5">
                    <p class="text-sm font-bold text-ink-900">Room QR</p>
                    <div class="mt-3 flex items-center gap-3">
                        <img :src="room.qr_image_url" alt="" class="h-20 w-20 rounded-lg ring-1 ring-slate-200" />
                        <div class="min-w-0">
                            <p class="text-[11px] text-ink-500">The QR token is permanent and cannot be guessed from the room ID.</p>
                            <Link :href="`/admin/rooms/${room.id}/qr`" class="mt-1 inline-block text-xs font-semibold text-brand-700 hover:underline">Open printable QR</Link>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <Link href="/admin/rooms" class="btn-secondary">Cancel</Link>
                    <button type="submit" class="btn-primary" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        <Save v-else class="h-4 w-4" />
                        {{ isEdit ? 'Save changes' : 'Create room' }}
                    </button>
                </div>
            </div>
        </form>
    </DashboardLayout>
</template>
