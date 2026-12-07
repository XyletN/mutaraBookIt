<script setup lang="ts">
import { reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ScrollText, Search } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import type { Paginated } from '@/types';

const props = defineProps<{
    logs: Paginated<{
        id: number;
        action: string;
        description: string;
        user: string;
        role?: string | null;
        ip_address?: string | null;
        created_at?: string | null;
        meta?: Record<string, unknown> | null;
    }>;
    filters: { search?: string; action?: string; date?: string };
    actions: string[];
}>();

const state = reactive({
    search: props.filters.search ?? '',
    action: props.filters.action ?? '',
    date: props.filters.date ?? '',
});

function apply() {
    router.get('/admin/audit-logs', {
        search: state.search || undefined,
        action: state.action || undefined,
        date: state.date || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

function tone(action: string): string {
    if (action.includes('deleted') || action.includes('cancelled')) return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200';
    if (action.includes('created') || action.includes('verified')) return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200';
    if (action.includes('updated') || action.includes('settings')) return 'bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-200';

    return 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200';
}
</script>

<template>
    <Head title="Audit logs" />
    <DashboardLayout title="Audit logs">
        <PageHeader
            eyebrow="System"
            title="Audit trail"
            subtitle="Every administrative action, booking decision and IoT event is recorded with the acting user, IP address and timestamp."
        />

        <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                <input v-model="state.search" class="input h-10 pl-9" placeholder="Search description or action…" @keyup.enter="apply" />
            </div>
            <select v-model="state.action" class="input h-10 py-2 sm:max-w-60" @change="apply">
                <option value="">All actions</option>
                <option v-for="action in actions" :key="action" :value="action">{{ action }}</option>
            </select>
            <input v-model="state.date" type="date" class="input h-10 py-2 sm:max-w-44" @change="apply" />
            <button type="button" class="btn-primary" @click="apply">Apply</button>
        </div>

        <div v-if="logs.data.length" class="mt-4">
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>User</th>
                            <th>IP address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <tr v-for="log in logs.data" :key="log.id">
                            <td class="whitespace-nowrap text-xs text-ink-500">{{ log.created_at || '—' }}</td>
                            <td><span class="badge font-mono text-[10px]" :class="tone(log.action)">{{ log.action }}</span></td>
                            <td class="text-xs text-ink-700">{{ log.description }}</td>
                            <td class="text-xs">{{ log.user }}<span v-if="log.role" class="block text-[10px] text-ink-400">{{ log.role }}</span></td>
                            <td class="text-xs text-ink-400">{{ log.ip_address || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-3"><Pagination :paginator="logs" /></div>
        </div>

        <EmptyState v-else class="mt-4" :icon="ScrollText" title="No audit events found" description="Adjust the filters or wait for actions to be recorded." />
    </DashboardLayout>
</template>
