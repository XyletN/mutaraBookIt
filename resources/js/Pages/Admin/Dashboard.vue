<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Activity,
    Building2,
    CalendarDays,
    ClipboardList,
    Cpu,
    DoorOpen,
    GraduationCap,
    Radio,
    ScrollText,
    Settings,
    Sparkles,
    Users,
} from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { formatDate } from '@/lib/format';
import type { Booking, BookingRequest, Room } from '@/types';

defineProps<{
    stats: {
        total_rooms: number;
        empty_rooms: number;
        scheduled_rooms: number;
        in_use_rooms: number;
        lecturers: number;
        students: number;
        today_bookings: number;
        pending_requests: number;
        classes: number;
        courses: number;
        programs: number;
    };
    rooms: Room[];
    todayBookings: Booking[];
    pendingRequests: BookingRequest[];
    recentActivities: Array<{ id: number; action: string; description: string; user: string; created_at: string }>;
    today: string;
}>();

const quickLinks = [
    { label: 'Manage rooms', href: '/admin/rooms', icon: Building2 },
    { label: 'IoT devices', href: '/admin/devices', icon: Cpu },
    { label: 'Audit logs', href: '/admin/audit-logs', icon: ScrollText },
    { label: 'Settings', href: '/admin/settings', icon: Settings },
];
</script>

<template>
    <Head title="Admin dashboard" />
    <DashboardLayout title="Administration">
        <PageHeader
            eyebrow="Campus operations"
            title="Administration overview"
            :subtitle="`Live room status, reservations and group activity across the campus · ${today}`"
        >
            <template #actions>
                <Link href="/admin/special-events/create" class="btn-secondary"><Sparkles class="h-4 w-4" /> Special event</Link>
                <Link href="/admin/rooms/create" class="btn-primary"><Building2 class="h-4 w-4" /> Add room</Link>
            </template>
        </PageHeader>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Rooms online" :value="stats.total_rooms" :icon="Building2" tone="brand" :hint="`${stats.empty_rooms} empty · ${stats.scheduled_rooms} scheduled`" />
            <StatCard label="In use now" :value="stats.in_use_rooms" :icon="Radio" tone="rose" hint="Live occupancy" />
            <StatCard label="Today's bookings" :value="stats.today_bookings" :icon="CalendarDays" tone="sky" hint="All sources" />
            <StatCard label="Pending requests" :value="stats.pending_requests" :icon="ClipboardList" tone="amber" hint="Student groups in progress" />
        </div>

        <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card flex items-center gap-3 p-4">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-700"><Users class="h-5 w-5" /></span>
                <div><p class="text-2xl font-bold tracking-tight text-ink-950">{{ stats.students }}</p><p class="text-[11px] uppercase tracking-wide text-ink-400">Students</p></div>
            </div>
            <div class="card flex items-center gap-3 p-4">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-sky-50 text-sky-700"><Users class="h-5 w-5" /></span>
                <div><p class="text-2xl font-bold tracking-tight text-ink-950">{{ stats.lecturers }}</p><p class="text-[11px] uppercase tracking-wide text-ink-400">Lecturers</p></div>
            </div>
            <div class="card flex items-center gap-3 p-4">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-amber-50 text-amber-700"><GraduationCap class="h-5 w-5" /></span>
                <div><p class="text-2xl font-bold tracking-tight text-ink-950">{{ stats.classes }}</p><p class="text-[11px] uppercase tracking-wide text-ink-400">Active classes</p></div>
            </div>
            <div class="card flex items-center gap-3 p-4">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-slate-100 text-slate-600"><Activity class="h-5 w-5" /></span>
                <div><p class="text-2xl font-bold tracking-tight text-ink-950">{{ stats.programs }}</p><p class="text-[11px] uppercase tracking-wide text-ink-400">Study programs</p></div>
            </div>
        </div>

        <div class="mt-6 grid gap-5 xl:grid-cols-[1.5fr_1fr]">
            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <p class="text-sm font-bold text-ink-900">Today's reservations</p>
                        <p class="text-[11px] text-ink-500">{{ todayBookings.length }} entries on the schedule</p>
                    </div>
                    <Link href="/admin/bookings" class="text-xs font-semibold text-brand-700 hover:underline">All bookings</Link>
                </div>
                <div v-if="todayBookings.length" class="divide-y divide-slate-100">
                    <Link
                        v-for="booking in todayBookings.slice(0, 8)"
                        :key="booking.id"
                        :href="`/admin/bookings/${booking.id}`"
                        class="flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50"
                    >
                        <div class="w-14 shrink-0 rounded-lg bg-slate-50 px-1.5 py-1 text-center ring-1 ring-slate-100">
                            <p class="text-[10px] font-bold text-ink-800">{{ booking.start_time }}</p>
                            <p class="text-[9px] text-ink-400">{{ booking.end_time }}</p>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-ink-900">{{ booking.course?.name || 'Institutional event' }}</p>
                            <p class="truncate text-[11px] text-ink-500">{{ booking.room.name }} · {{ booking.class?.name || booking.source_label }}<template v-if="booking.lecturer"> · {{ booking.lecturer.name }}</template></p>
                        </div>
                        <StatusBadge :status="booking.status" size="sm" />
                    </Link>
                </div>
                <div v-else class="px-5 py-6">
                    <EmptyState :icon="CalendarDays" title="No reservations today" description="Bookings will appear here as soon as lecturers and student groups reserve rooms." />
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <p class="text-sm font-bold text-ink-900">Room status</p>
                        <p class="text-[11px] text-ink-500">Derived from schedules, check-ins and sensors</p>
                    </div>
                    <Link href="/display" class="text-xs font-semibold text-brand-700 hover:underline">Live monitor</Link>
                </div>
                <div class="max-h-[420px] divide-y divide-slate-100 overflow-y-auto scrollbar-thin">
                    <Link
                        v-for="room in rooms"
                        :key="room.id"
                        :href="`/admin/rooms/${room.id}`"
                        class="flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50"
                    >
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-slate-50 text-ink-500"><DoorOpen class="h-4 w-4" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-ink-900">{{ room.name }}</p>
                            <p class="truncate text-[10px] text-ink-400">{{ room.building }} · Floor {{ room.floor }} · {{ room.capacity }} seats</p>
                        </div>
                        <StatusBadge :status="room.status" size="sm" />
                    </Link>
                </div>
            </section>
        </div>

        <div class="mt-5 grid gap-5 xl:grid-cols-[1.5fr_1fr]">
            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <p class="text-sm font-bold text-ink-900">Student group requests in progress</p>
                        <p class="text-[11px] text-ink-500">Pending requests are private and never lock rooms.</p>
                    </div>
                    <Link href="/admin/requests" class="text-xs font-semibold text-brand-700 hover:underline">All requests</Link>
                </div>
                <div v-if="pendingRequests.length" class="divide-y divide-slate-100">
                    <Link
                        v-for="request in pendingRequests"
                        :key="request.id"
                        :href="`/admin/requests/${request.id}`"
                        class="flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-ink-900">{{ request.room.name }} · {{ request.course.code }}</p>
                            <p class="truncate text-[11px] text-ink-500">{{ request.date_label }} · {{ request.start_time }}–{{ request.end_time }} · {{ request.class.name }}</p>
                        </div>
                        <div class="w-24">
                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-amber-500" :style="{ width: `${request.participant_progress}%` }"></div>
                            </div>
                            <p class="mt-1 text-right text-[10px] text-ink-500">{{ request.participant_count }}/{{ request.participant_target }}</p>
                        </div>
                    </Link>
                </div>
                <div v-else class="px-5 py-6">
                    <EmptyState :icon="ClipboardList" title="No pending requests" description="Students have not started any group requests that are waiting for participants." />
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <p class="text-sm font-bold text-ink-900">Recent activity</p>
                        <p class="text-[11px] text-ink-500">Audited actions across the system</p>
                    </div>
                    <Link href="/admin/audit-logs" class="text-xs font-semibold text-brand-700 hover:underline">Audit log</Link>
                </div>
                <div class="divide-y divide-slate-100">
                    <div v-for="activity in recentActivities" :key="activity.id" class="flex gap-3 px-5 py-3">
                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500"></span>
                        <div class="min-w-0">
                            <p class="line-clamp-2 text-xs text-ink-700">{{ activity.description }}</p>
                            <p class="mt-0.5 text-[10px] text-ink-400">{{ activity.user }} · {{ activity.created_at }}</p>
                        </div>
                    </div>
                    <div v-if="!recentActivities.length" class="px-5 py-6 text-center text-xs text-ink-500">No activity recorded yet.</div>
                </div>
            </section>
        </div>

        <section class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Link v-for="link in quickLinks" :key="link.href" :href="link.href" class="card flex items-center gap-3 p-4 transition hover:border-brand-200 hover:shadow-soft">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-700"><component :is="link.icon" class="h-5 w-5" /></span>
                <div>
                    <p class="text-sm font-semibold text-ink-900">{{ link.label }}</p>
                    <p class="text-[11px] text-ink-500">Open module</p>
                </div>
            </Link>
        </section>
    </DashboardLayout>
</template>
