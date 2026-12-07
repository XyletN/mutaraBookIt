<script setup lang="ts">
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Search, ShieldCheck, UserCheck, UserX, Users } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import type { Paginated } from '@/types';

const props = defineProps<{
    users: Paginated<{
        id: number;
        name: string;
        display_name: string;
        email: string;
        role: string;
        role_label: string;
        is_active: boolean;
        email_verified: boolean;
        identifier?: string | null;
        program?: string | null;
        classroom?: string | null;
        last_login_at?: string | null;
        created_at: string;
    }>;
    filters: { search?: string; role?: string; status?: string };
    counts: { all: number; lecturers: number; students: number; inactive: number };
}>();

const state = reactive({
    search: props.filters.search ?? '',
    role: props.filters.role ?? '',
    status: props.filters.status ?? '',
});

function apply() {
    router.get('/admin/users', {
        search: state.search || undefined,
        role: state.role || undefined,
        status: state.status || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

function setRole(role: string) {
    state.role = role;
    apply();
}

function toggle(user: { id: number; is_active: boolean }) {
    router.post(`/admin/users/${user.id}/toggle`, {}, { preserveScroll: true });
}

function remove(user: { id: number; name: string }) {
    if (window.confirm(`Delete the account for ${user.name}? This cannot be undone.`)) {
        router.delete(`/admin/users/${user.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="User management" />
    <DashboardLayout title="Users">
        <PageHeader
            eyebrow="People"
            title="User management"
            subtitle="Manage administrator, lecturer and student accounts. Only administrators can create lecturer accounts."
        >
            <template #actions>
                <Link href="/admin/users/create?role=student" class="btn-secondary">Add student</Link>
                <Link href="/admin/users/create?role=lecturer" class="btn-primary"><Plus class="h-4 w-4" /> Add lecturer</Link>
            </template>
        </PageHeader>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <button type="button" class="card p-4 text-left transition hover:border-brand-200" @click="setRole('')">
                <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-ink-400"><Users class="h-3.5 w-3.5" /> All accounts</p>
                <p class="mt-1.5 text-2xl font-bold text-ink-950">{{ counts.all }}</p>
            </button>
            <button type="button" class="card p-4 text-left transition hover:border-brand-200" @click="setRole('lecturer')">
                <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-ink-400"><ShieldCheck class="h-3.5 w-3.5" /> Lecturers</p>
                <p class="mt-1.5 text-2xl font-bold text-ink-950">{{ counts.lecturers }}</p>
            </button>
            <button type="button" class="card p-4 text-left transition hover:border-brand-200" @click="setRole('student')">
                <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-ink-400"><UserCheck class="h-3.5 w-3.5" /> Students</p>
                <p class="mt-1.5 text-2xl font-bold text-ink-950">{{ counts.students }}</p>
            </button>
            <div class="card p-4">
                <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-ink-400"><UserX class="h-3.5 w-3.5" /> Inactive</p>
                <p class="mt-1.5 text-2xl font-bold text-ink-950">{{ counts.inactive }}</p>
            </div>
        </div>

        <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                <input v-model="state.search" class="input h-10 pl-9" placeholder="Search name, e-mail, NIM or NIDN…" @keyup.enter="apply" />
            </div>
            <select v-model="state.role" class="input h-10 py-2 sm:max-w-44" @change="apply">
                <option value="">All roles</option>
                <option value="admin">Administrators</option>
                <option value="lecturer">Lecturers</option>
                <option value="student">Students</option>
            </select>
            <select v-model="state.status" class="input h-10 py-2 sm:max-w-44" @change="apply">
                <option value="">Any status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <button type="button" class="btn-primary" @click="apply">Apply</button>
        </div>

        <div v-if="users.data.length" class="mt-4">
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Program / class</th>
                            <th>Identifier</th>
                            <th>Status</th>
                            <th>Last login</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <tr v-for="user in users.data" :key="user.id">
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-50 text-[10px] font-bold text-brand-700">
                                        {{ user.display_name.split(' ').map((part) => part[0]).slice(0, 2).join('') }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-ink-900">{{ user.display_name }}</p>
                                        <p class="truncate text-[10px] text-ink-400">{{ user.email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-slate-100 text-ink-600">{{ user.role_label }}</span></td>
                            <td class="text-xs">
                                {{ user.program || '—' }}
                                <span v-if="user.classroom" class="block text-[10px] text-ink-400">{{ user.classroom }}</span>
                            </td>
                            <td class="text-xs text-ink-600">{{ user.identifier || '—' }}</td>
                            <td>
                                <div class="flex flex-col gap-1">
                                    <StatusBadge :status="user.is_active ? 'online' : 'offline'" :label="user.is_active ? 'Active' : 'Inactive'" size="sm" />
                                    <span v-if="!user.email_verified" class="text-[10px] font-medium text-amber-600">Unverified</span>
                                </div>
                            </td>
                            <td class="text-[11px] text-ink-500">{{ user.last_login_at || 'Never' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <Link :href="`/admin/users/${user.id}/edit`" class="text-xs font-semibold text-brand-700 hover:underline">Edit</Link>
                                    <button type="button" class="text-xs font-semibold text-ink-500 hover:text-ink-800" @click="toggle(user)">
                                        {{ user.is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                    <button type="button" class="text-xs font-semibold text-rose-600 hover:text-rose-700" @click="remove(user)">Delete</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-3"><Pagination :paginator="users" /></div>
        </div>

        <EmptyState v-else class="mt-4" :icon="Users" title="No accounts match" description="Try a different search term, role or status filter.">
            <Link href="/admin/users/create?role=student" class="btn-primary btn-sm">Create an account</Link>
        </EmptyState>
    </DashboardLayout>
</template>
