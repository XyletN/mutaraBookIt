<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Bell, BellOff, CheckCheck, Circle } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { notificationTone } from '@/lib/format';
import type { Paginated } from '@/types';

type NotificationRow = {
    id: string;
    title: string;
    message: string;
    category: string;
    url?: string | null;
    read_at?: string | null;
    created_at: string;
    created_at_full: string;
};

defineProps<{
    notifications: Paginated<NotificationRow>;
    unread: number;
}>();

function markRead(id: string) {
    router.post(`/notifications/${id}/read`, {}, { preserveScroll: true });
}

function openNotification(notification: NotificationRow) {
    router.get(`/notifications/${notification.id}/open`);
}

function markAllRead() {
    router.post('/notifications/read-all', {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Notifications" />
    <DashboardLayout title="Notifications">
        <PageHeader
            eyebrow="Account"
            title="Notifications"
            :subtitle="unread ? `${unread} unread notification${unread === 1 ? '' : 's'}` : 'You are all caught up.'"
        >
            <template #actions>
                <button v-if="unread" type="button" class="btn-secondary" @click="markAllRead"><CheckCheck class="h-4 w-4" /> Mark all read</button>
            </template>
        </PageHeader>

        <div class="mt-6">
            <div v-if="notifications.data.length" class="card divide-y divide-slate-100 overflow-hidden">
                <div
                    v-for="notification in notifications.data"
                    :key="notification.id"
                    class="flex gap-3 px-5 py-4 transition"
                    :class="notification.read_at ? 'bg-white' : 'bg-brand-50/30'"
                >
                    <span class="mt-0.5 grid h-9 w-9 shrink-0 place-items-center rounded-xl" :class="notificationTone(notification.category)">
                        <component :is="notification.read_at ? BellOff : Bell" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-semibold text-ink-900">{{ notification.title }}</p>
                            <span v-if="!notification.read_at" class="badge bg-brand-600 text-white">New</span>
                        </div>
                        <p class="mt-0.5 text-xs leading-relaxed text-ink-600">{{ notification.message }}</p>
                        <p class="mt-1 text-[10px] text-ink-400" :title="notification.created_at_full">{{ notification.created_at }}</p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-1.5">
                        <button v-if="notification.url" type="button" class="text-xs font-semibold text-brand-700 hover:underline" @click="openNotification(notification)">
                            Open
                        </button>
                        <button v-if="!notification.read_at" type="button" class="text-xs font-semibold text-ink-500 hover:text-ink-800" @click="markRead(notification.id)">
                            Mark read
                        </button>
                    </div>
                </div>
            </div>

            <EmptyState
                v-else
                :icon="Bell"
                title="No notifications"
                description="Updates about your bookings, check-in reminders and group requests appear here."
            />

            <div class="mt-3"><Pagination v-if="notifications.data.length" :paginator="notifications" /></div>
        </div>

        <p class="mt-5 flex items-center gap-2 text-[11px] text-ink-400">
            <Circle class="h-2 w-2 fill-current" /> Unread notifications also appear in the bell menu at the top of every page.
        </p>
    </DashboardLayout>
</template>
