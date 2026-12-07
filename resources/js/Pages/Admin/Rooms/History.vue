<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, History } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { Paginated, Room } from '@/types';

defineProps<{
    room: Room;
    logs: Paginated<{
        id: number;
        status: string;
        previous_status?: string | null;
        source: string;
        booking?: string | null;
        device?: string | null;
        created_at?: string | null;
    }>;
}>();
</script>

<template>
    <Head :title="`Status history · ${room.name}`" />
    <DashboardLayout title="Room status history">
        <Link href="/admin/rooms" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to rooms
        </Link>

        <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-brand-600">Audit trail</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-ink-950">{{ room.name }} status history</h1>
                <p class="mt-1 text-sm text-ink-500">Every status transition with its source: system, check-in, administrator or IoT.</p>
            </div>
            <Link :href="`/admin/rooms/${room.id}`" class="btn-secondary">Room detail</Link>
        </div>

        <div class="mt-5">
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Previous</th>
                            <th>Source</th>
                            <th>Booking</th>
                            <th>Device</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <tr v-for="log in logs.data" :key="log.id">
                            <td class="text-xs text-ink-500">{{ log.created_at }}</td>
                            <td><StatusBadge :status="log.status" size="sm" /></td>
                            <td><StatusBadge v-if="log.previous_status" :status="log.previous_status" size="sm" /></td>
                            <td class="text-xs">{{ log.source }}</td>
                            <td class="text-xs">{{ log.booking || '—' }}</td>
                            <td class="text-xs">{{ log.device || '—' }}</td>
                        </tr>
                        <tr v-if="!logs.data.length">
                            <td colspan="6" class="px-4 py-8 text-center text-xs text-ink-500">No status transitions recorded yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-3"><Pagination :paginator="logs" /></div>
        </div>

        <div class="mt-4 flex items-start gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs leading-relaxed text-ink-500">
            <History class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
            Room status is independent from booking status. A room may be scheduled while the booking is pending check-in, and IoT occupancy is only trusted for a short window.
        </div>
    </DashboardLayout>
</template>
