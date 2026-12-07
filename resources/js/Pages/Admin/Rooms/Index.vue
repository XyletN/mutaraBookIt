<script setup lang="ts">
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Archive, Building2, Plus, Printer, QrCode, Search, Undo2 } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import type { Paginated, Room } from '@/types';

const props = defineProps<{
    rooms: Paginated<Room & { archived: boolean; qr_image_url: string }>;
    filters: { search?: string; building?: string; status?: string };
    buildings: string[];
    summary: { empty: number; scheduled: number; in_use: number };
}>();

const state = reactive({
    search: props.filters.search ?? '',
    building: props.filters.building ?? '',
    status: props.filters.status ?? '',
});

function apply() {
    router.get('/admin/rooms', {
        search: state.search || undefined,
        building: state.building || undefined,
        status: state.status || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

function setStatus(status: string) {
    state.status = status;
    apply();
}

function archive(room: { id: number; name: string }) {
    if (window.confirm(`Archive ${room.name}? It will disappear from the public directory.`)) {
        router.post(`/admin/rooms/${room.id}/archive`, {}, { preserveScroll: true });
    }
}

function restore(room: { id: number; name: string }) {
    router.post(`/admin/rooms/${room.id}/restore`, {}, { preserveScroll: true });
}

function remove(room: { id: number; name: string }) {
    if (window.confirm(`Permanently delete ${room.name}? Rooms with booking history cannot be deleted.`)) {
        router.delete(`/admin/rooms/${room.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Room management" />
    <DashboardLayout title="Rooms">
        <PageHeader
            eyebrow="Spaces"
            title="Room management"
            subtitle="Create and maintain classrooms, laboratories and shared spaces. Every room receives a unique secure QR code."
        >
            <template #actions>
                <Link href="/display" class="btn-secondary"><Printer class="h-4 w-4" /> Live monitor</Link>
                <Link href="/admin/rooms/create" class="btn-primary"><Plus class="h-4 w-4" /> Add room</Link>
            </template>
        </PageHeader>

        <div class="mt-5 grid gap-3 sm:grid-cols-3">
            <div class="card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-400">Empty now</p>
                <p class="mt-1 text-2xl font-bold text-emerald-600">{{ summary.empty }}</p>
            </div>
            <div class="card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-400">Scheduled</p>
                <p class="mt-1 text-2xl font-bold text-amber-600">{{ summary.scheduled }}</p>
            </div>
            <div class="card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-400">In use</p>
                <p class="mt-1 text-2xl font-bold text-rose-600">{{ summary.in_use }}</p>
            </div>
        </div>

        <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                <input v-model="state.search" class="input h-10 pl-9" placeholder="Search room name, code or number…" @keyup.enter="apply" />
            </div>
            <select v-model="state.building" class="input h-10 py-2 sm:max-w-44" @change="apply">
                <option value="">All buildings</option>
                <option v-for="building in buildings" :key="building" :value="building">{{ building }}</option>
            </select>
            <select v-model="state.status" class="input h-10 py-2 sm:max-w-40" @change="apply">
                <option value="">Any status</option>
                <option value="empty">Empty</option>
                <option value="scheduled">Scheduled</option>
                <option value="in_use">In use</option>
            </select>
            <button type="button" class="btn-primary" @click="apply">Apply</button>
        </div>

        <div v-if="rooms.data.length" class="mt-4">
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Room</th>
                            <th>Type</th>
                            <th>Location</th>
                            <th>Capacity</th>
                            <th>Status</th>
                            <th>QR</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <tr v-for="room in rooms.data" :key="room.id" :class="room.archived ? 'opacity-60' : ''">
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-50 text-brand-700"><Building2 class="h-4 w-4" /></span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-ink-900">{{ room.name }}</p>
                                        <p class="text-[10px] text-ink-400">{{ room.code }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-xs">{{ room.type_label }}</td>
                            <td class="text-xs">{{ room.building }}<span class="block text-[10px] text-ink-400">Floor {{ room.floor }} · {{ room.room_number }}</span></td>
                            <td class="text-xs">{{ room.capacity }}</td>
                            <td>
                                <div class="flex flex-col gap-1">
                                    <StatusBadge :status="room.status" size="sm" />
                                    <span v-if="room.archived" class="badge bg-slate-100 text-ink-500" style="width: fit-content">Archived</span>
                                </div>
                            </td>
                            <td>
                                <a :href="room.qr_image_url" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-700 hover:underline"><QrCode class="h-3.5 w-3.5" /> QR</a>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <Link :href="`/admin/rooms/${room.id}`" class="text-xs font-semibold text-brand-700 hover:underline">View</Link>
                                    <Link v-if="!room.archived" :href="`/admin/rooms/${room.id}/edit`" class="text-xs font-semibold text-ink-600 hover:text-ink-900">Edit</Link>
                                    <Link :href="`/admin/rooms/${room.id}/qr`" class="text-xs font-semibold text-ink-600 hover:text-ink-900">Print</Link>
                                    <button v-if="!room.archived" type="button" class="text-xs font-semibold text-amber-600 hover:text-amber-700" @click="archive(room)"><Archive class="mr-0.5 inline h-3 w-3" />Archive</button>
                                    <button v-else type="button" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700" @click="restore(room)"><Undo2 class="mr-0.5 inline h-3 w-3" />Restore</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-3"><Pagination :paginator="rooms" /></div>
        </div>

        <EmptyState v-else class="mt-4" :icon="Building2" title="No rooms found" description="Create a room or adjust the filters to see existing spaces.">
            <Link href="/admin/rooms/create" class="btn-primary btn-sm"><Plus class="h-3.5 w-3.5" /> Add the first room</Link>
        </EmptyState>
    </DashboardLayout>
</template>
