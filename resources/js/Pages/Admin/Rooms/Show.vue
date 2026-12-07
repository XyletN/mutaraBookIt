<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Building2,
    Cpu,
    DoorOpen,
    History,
    Pencil,
    QrCode,
    UsersRound,
} from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate } from '@/lib/format';
import type { Booking, Room } from '@/types';

defineProps<{
    room: Room;
    upcomingBookings: Booking[];
    devices: Array<{ id: number; name: string; device_uid: string; status: string; last_seen_at?: string | null }>;
    logs: Array<{ id: number; status: string; previous_status?: string | null; source: string; created_at?: string | null }>;
}>();
</script>

<template>
    <Head :title="room.name" />
    <DashboardLayout title="Room detail">
        <Link href="/admin/rooms" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to rooms
        </Link>

        <div class="mt-4">
            <PageHeader :eyebrow="`${room.code} · ${room.type_label}`" :title="room.name" :subtitle="room.description || room.location">
                <template #actions>
                    <Link :href="`/admin/rooms/${room.id}/history`" class="btn-secondary"><History class="h-4 w-4" /> Status history</Link>
                    <Link :href="`/admin/rooms/${room.id}/qr`" class="btn-secondary"><QrCode class="h-4 w-4" /> QR code</Link>
                    <Link :href="`/admin/rooms/${room.id}/edit`" class="btn-primary"><Pencil class="h-4 w-4" /> Edit room</Link>
                </template>
            </PageHeader>
        </div>

        <div class="mt-6 grid gap-5 xl:grid-cols-[1.5fr_1fr]">
            <div class="space-y-5">
                <section class="card overflow-hidden">
                    <div class="relative h-52 overflow-hidden bg-gradient-to-br from-ink-800 to-brand-950">
                        <img v-if="room.photo_url" :src="room.photo_url" :alt="room.name" class="h-full w-full object-cover" />
                        <div v-else class="grid-pattern grid h-full place-items-center">
                            <Building2 class="h-12 w-12 text-white/40" />
                        </div>
                        <div class="absolute inset-x-0 top-0 flex items-start justify-between p-4">
                            <StatusBadge :status="room.status" :label="room.status_label" />
                            <span v-if="room.unauthorised_occupancy" class="badge bg-rose-500 text-white">Unreserved occupancy</span>
                        </div>
                    </div>
                    <div class="grid gap-4 p-5 sm:grid-cols-3">
                        <div>
                            <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wide text-ink-400"><Building2 class="h-3.5 w-3.5" /> Location</p>
                            <p class="mt-1 text-sm font-semibold text-ink-900">{{ room.location }}</p>
                        </div>
                        <div>
                            <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wide text-ink-400"><UsersRound class="h-3.5 w-3.5" /> Capacity</p>
                            <p class="mt-1 text-sm font-semibold text-ink-900">{{ room.capacity }} seats</p>
                        </div>
                        <div>
                            <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wide text-ink-400"><DoorOpen class="h-3.5 w-3.5" /> IoT state</p>
                            <p class="mt-1 text-sm font-semibold text-ink-900">{{ room.iot_occupied ? 'Occupied' : 'Clear' }}</p>
                            <p class="text-[11px] text-ink-400">{{ room.iot_last_seen_at ? new Date(room.iot_last_seen_at).toLocaleString('en-GB') : 'No sensor report' }}</p>
                        </div>
                    </div>
                    <div v-if="room.facilities?.length" class="flex flex-wrap gap-2 border-t border-slate-100 px-5 py-4">
                        <span v-for="facility in room.facilities" :key="facility" class="rounded-lg bg-slate-50 px-2.5 py-1 text-xs font-medium text-ink-600 ring-1 ring-slate-100">{{ facility }}</span>
                    </div>
                </section>

                <section class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <p class="text-sm font-bold text-ink-900">Upcoming reservations</p>
                            <p class="text-[11px] text-ink-500">Confirmed and in-use bookings for this room.</p>
                        </div>
                        <Link href="/admin/bookings" class="text-xs font-semibold text-brand-700 hover:underline">All bookings</Link>
                    </div>
                    <div v-if="upcomingBookings.length" class="divide-y divide-slate-100">
                        <Link v-for="booking in upcomingBookings" :key="booking.id" :href="`/admin/bookings/${booking.id}`" class="flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50">
                            <div class="w-14 shrink-0 rounded-lg bg-slate-50 px-1.5 py-1 text-center ring-1 ring-slate-100">
                                <p class="text-[10px] font-bold text-ink-800">{{ booking.start_time }}</p>
                                <p class="text-[9px] text-ink-400">{{ booking.end_time }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-ink-900">{{ booking.course?.name || 'Institutional event' }}</p>
                                <p class="truncate text-[11px] text-ink-500">{{ formatDate(booking.date) }} · {{ booking.class?.name || booking.source_label }}<template v-if="booking.lecturer"> · {{ booking.lecturer.name }}</template></p>
                            </div>
                            <StatusBadge :status="booking.status" size="sm" />
                        </Link>
                    </div>
                    <div v-else class="px-5 py-6 text-center text-xs text-ink-500">No upcoming reservations for this room.</div>
                </section>
            </div>

            <div class="space-y-5">
                <section class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><QrCode class="h-4 w-4 text-brand-600" /> Room QR check-in</p>
                    <div class="mt-3 flex items-center gap-4">
                        <img :src="room.qr_image_url" :alt="`${room.name} QR`" class="h-28 w-28 rounded-xl ring-1 ring-slate-200" />
                        <div class="min-w-0">
                            <p class="text-[11px] leading-relaxed text-ink-500">Lecturers scan this QR to confirm they are in the room. The token is opaque and unique to this room.</p>
                            <Link :href="`/admin/rooms/${room.id}/qr`" class="mt-2 inline-block text-xs font-semibold text-brand-700 hover:underline">Open printable QR</Link>
                        </div>
                    </div>
                </section>

                <section class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <p class="text-sm font-bold text-ink-900">IoT devices</p>
                        <Link href="/admin/devices" class="text-xs font-semibold text-brand-700 hover:underline">Manage</Link>
                    </div>
                    <div v-if="devices.length" class="divide-y divide-slate-100">
                        <div v-for="device in devices" :key="device.id" class="flex items-center gap-3 px-5 py-3">
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-slate-50 text-ink-500"><Cpu class="h-4 w-4" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-ink-900">{{ device.name }}</p>
                                <p class="text-[10px] text-ink-400">{{ device.device_uid }} · {{ device.last_seen_at || 'never seen' }}</p>
                            </div>
                            <StatusBadge :status="device.status" size="sm" />
                        </div>
                    </div>
                    <div v-else class="px-5 py-5 text-center text-xs text-ink-500">No sensor registered for this room yet.</div>
                </section>

                <section class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <p class="text-sm font-bold text-ink-900">Recent status changes</p>
                        <Link :href="`/admin/rooms/${room.id}/history`" class="text-xs font-semibold text-brand-700 hover:underline">Full history</Link>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <div v-for="log in logs" :key="log.id" class="flex items-center justify-between gap-3 px-5 py-2.5">
                            <div class="flex items-center gap-2">
                                <StatusBadge :status="log.status" size="sm" />
                                <span v-if="log.previous_status" class="text-[10px] text-ink-400">from {{ log.previous_status }}</span>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] text-ink-500">{{ log.source }}</p>
                                <p class="text-[10px] text-ink-400">{{ log.created_at }}</p>
                            </div>
                        </div>
                        <div v-if="!logs.length" class="px-5 py-5 text-center text-xs text-ink-500">No status changes recorded.</div>
                    </div>
                </section>
            </div>
        </div>
    </DashboardLayout>
</template>
