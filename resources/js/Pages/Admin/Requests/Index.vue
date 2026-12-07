<script setup lang="ts">
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ClipboardList, Search } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { relativeExpiry } from '@/lib/format';
import type { BookingRequest, Paginated } from '@/types';

const props = defineProps<{
    requests: Paginated<BookingRequest>;
    filters: { status?: string; date?: string; room_id?: string };
    rooms: Array<{ id: number; name: string }>;
    statuses: Array<{ value: string; label: string }>;
}>();

const state = reactive({
    status: props.filters.status ?? '',
    date: props.filters.date ?? '',
    room_id: props.filters.room_id ?? '',
});

function apply() {
    router.get('/admin/requests', {
        status: state.status || undefined,
        date: state.date || undefined,
        room_id: state.room_id || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}
</script>

<template>
    <Head title="Group requests" />
    <DashboardLayout title="Group requests">
        <PageHeader
            eyebrow="Reservations"
            title="Student group requests"
            subtitle="Monitor three-student group requests. Pending requests never lock a room and are never shown publicly."
        />

        <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 lg:flex-row lg:items-center">
            <select v-model="state.status" class="input h-10 py-2 lg:max-w-52" @change="apply">
                <option value="">Any status</option>
                <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
            </select>
            <select v-model="state.room_id" class="input h-10 py-2 lg:max-w-56" @change="apply">
                <option value="">Any room</option>
                <option v-for="room in rooms" :key="room.id" :value="room.id">{{ room.name }}</option>
            </select>
            <input v-model="state.date" type="date" class="input h-10 py-2 lg:max-w-44" @change="apply" />
            <div class="flex-1"></div>
            <button type="button" class="btn-primary" @click="apply"><Search class="h-4 w-4" /> Apply filters</button>
        </div>

        <div v-if="requests.data.length" class="mt-4">
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Request</th>
                            <th>Room</th>
                            <th>Course / class</th>
                            <th>Date / time</th>
                            <th>Progress</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <tr v-for="request in requests.data" :key="request.id">
                            <td class="text-xs font-semibold text-ink-800">#{{ request.id }}<span class="block text-[10px] font-normal text-ink-400">{{ request.lecturer.name }}</span></td>
                            <td class="text-xs">{{ request.room.name }}<span class="block text-[10px] text-ink-400">{{ request.room.building }}</span></td>
                            <td class="text-xs">{{ request.course.code }} · {{ request.course.name }}<span class="block text-[10px] text-ink-400">{{ request.class.name }}</span></td>
                            <td class="text-xs">{{ request.date_label }}<span class="block text-[10px] text-ink-400">{{ request.start_time }}–{{ request.end_time }}</span></td>
                            <td>
                                <div class="w-28">
                                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-amber-500" :style="{ width: `${request.participant_progress}%` }"></div>
                                    </div>
                                    <p class="mt-1 text-[10px] text-ink-500">
                                        {{ request.participant_count }}/{{ request.participant_target }}
                                        <span v-if="request.is_open"> · {{ relativeExpiry(request.expires_at) }}</span>
                                    </p>
                                </div>
                            </td>
                            <td><StatusBadge :status="request.status" size="sm" /></td>
                            <td class="text-right">
                                <Link :href="`/admin/requests/${request.id}`" class="text-xs font-semibold text-brand-700 hover:underline">View</Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-3"><Pagination :paginator="requests" /></div>
        </div>

        <EmptyState v-else class="mt-4" :icon="ClipboardList" title="No group requests found" description="Students have not created any group requests matching these filters." />
    </DashboardLayout>
</template>
