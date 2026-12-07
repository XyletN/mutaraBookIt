<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Cpu,
    KeyRound,
    LoaderCircle,
    Pencil,
    Plus,
    RefreshCw,
    Router,
    Trash2,
    Wifi,
    WifiOff,
} from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import CopyButton from '@/Components/CopyButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import type { SharedProps } from '@/types';

type Device = {
    id: number;
    name: string;
    device_uid: string;
    room_id: number;
    room?: string | null;
    status: string;
    firmware_version?: string | null;
    token_last_four?: string | null;
    last_seen_at?: string | null;
    last_occupancy_at?: string | null;
    is_active: boolean;
};

const props = defineProps<{
    devices: Device[];
    rooms: Array<{ id: number; name: string; building: string; floor: string }>;
    logs: Array<{
        id: number;
        device?: string | null;
        room?: string | null;
        type: string;
        occupied: boolean;
        recorded_at: string;
    }>;
}>();

const page = usePage<SharedProps>();
const flash = computed(() => page.props.flash);

const createModal = ref(false);
const editTarget = ref<Device | null>(null);

const createForm = useForm({
    name: '',
    room_id: '' as number | string,
    firmware_version: '',
    is_active: true,
});

const editForm = useForm({
    name: '',
    room_id: '' as number | string,
    firmware_version: '',
    is_active: true,
});

function openCreate() {
    createForm.reset();
    createForm.clearErrors();
    createModal.value = true;
}

function openEdit(device: Device) {
    editTarget.value = device;
    editForm.clearErrors();
    editForm.name = device.name;
    editForm.room_id = device.room_id;
    editForm.firmware_version = device.firmware_version ?? '';
    editForm.is_active = device.is_active;
}

function submitCreate() {
    createForm.post('/admin/devices', {
        preserveScroll: true,
        onSuccess: () => {
            createModal.value = false;
            createForm.reset();
        },
    });
}

function submitEdit() {
    if (!editTarget.value) return;

    editForm.put(`/admin/devices/${editTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => (editTarget.value = null),
    });
}

function regenerate(device: Device) {
    if (window.confirm(`Generate a new token for ${device.name}? The old token stops working immediately.`)) {
        router.post(`/admin/devices/${device.id}/regenerate`, {}, { preserveScroll: true });
    }
}

function remove(device: Device) {
    if (window.confirm(`Remove ${device.name}? Its token will be revoked.`)) {
        router.delete(`/admin/devices/${device.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="IoT devices" />
    <DashboardLayout title="IoT devices">
        <PageHeader
            eyebrow="Spaces & IoT"
            title="IoT occupancy devices"
            subtitle="Register ESP32 sensor devices, issue API tokens and monitor occupancy reports. Devices combine with schedules and check-ins to drive live room status."
        >
            <template #actions>
                <button type="button" class="btn-primary" @click="openCreate"><Plus class="h-4 w-4" /> Register device</button>
            </template>
        </PageHeader>

        <div v-if="flash.iot_token" class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
            <p class="flex items-center gap-2 text-sm font-bold text-emerald-900"><KeyRound class="h-4 w-4" /> Copy this device token now</p>
            <p class="mt-1 text-xs text-emerald-700">The secret is only shown once. Store it in the ESP32 firmware configuration over a secure channel.</p>
            <div class="mt-3 grid gap-2 text-xs sm:grid-cols-[auto_1fr] sm:items-center">
                <span class="font-semibold text-emerald-800">Device UID</span>
                <span class="flex items-center gap-3 rounded-lg bg-white px-3 py-2 font-mono text-[11px] text-ink-700 ring-1 ring-emerald-200">
                    {{ flash.iot_device_uid }} <CopyButton :value="flash.iot_device_uid ?? ''" label="Copy UID" />
                </span>
                <span class="font-semibold text-emerald-800">API token</span>
                <span class="flex items-center gap-3 rounded-lg bg-white px-3 py-2 font-mono text-[11px] text-ink-700 ring-1 ring-emerald-200">
                    <span class="min-w-0 truncate">{{ flash.iot_token }}</span> <CopyButton :value="flash.iot_token" label="Copy token" />
                </span>
            </div>
        </div>

        <div class="mt-6 grid gap-5 xl:grid-cols-[1.4fr_1fr]">
            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <p class="text-sm font-bold text-ink-900">Registered devices</p>
                        <p class="text-[11px] text-ink-500">{{ devices.length }} device{{ devices.length === 1 ? '' : 's' }}</p>
                    </div>
                    <Cpu class="h-4 w-4 text-ink-400" />
                </div>

                <div v-if="devices.length" class="divide-y divide-slate-100">
                    <div v-for="device in devices" :key="device.id" class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="truncate text-sm font-semibold text-ink-900">{{ device.name }}</p>
                                <StatusBadge :status="device.status" size="sm" />
                                <span v-if="!device.is_active" class="badge bg-slate-100 text-ink-500">Disabled</span>
                            </div>
                            <p class="mt-0.5 text-[11px] text-ink-500">
                                {{ device.room || 'No room' }}
                                <template v-if="device.firmware_version"> · firmware {{ device.firmware_version }}</template>
                                <template v-if="device.token_last_four"> · token ••••{{ device.token_last_four }}</template>
                            </p>
                            <p class="text-[10px] text-ink-400">
                                UID {{ device.device_uid }} · last seen {{ device.last_seen_at || 'never' }}
                                <template v-if="device.last_occupancy_at"> · occupancy {{ device.last_occupancy_at }}</template>
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <button type="button" class="btn-secondary btn-sm" @click="openEdit(device)"><Pencil class="h-3.5 w-3.5" /> Edit</button>
                            <button type="button" class="btn-secondary btn-sm" @click="regenerate(device)"><RefreshCw class="h-3.5 w-3.5" /> Token</button>
                            <button type="button" class="btn-secondary btn-sm text-rose-600" @click="remove(device)"><Trash2 class="h-3.5 w-3.5" /></button>
                        </div>
                    </div>
                </div>
                <div v-else class="px-5 py-6">
                    <EmptyState :icon="Cpu" title="No devices registered" description="Register your first ESP32 sensor to start reporting room occupancy.">
                        <button type="button" class="btn-primary btn-sm" @click="openCreate"><Plus class="h-3.5 w-3.5" /> Register device</button>
                    </EmptyState>
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <p class="text-sm font-bold text-ink-900">Recent reports</p>
                        <p class="text-[11px] text-ink-500">Latest occupancy telemetry</p>
                    </div>
                    <Router class="h-4 w-4 text-ink-400" />
                </div>
                <div v-if="logs.length" class="max-h-[560px] divide-y divide-slate-100 overflow-y-auto scrollbar-thin">
                    <div v-for="log in logs" :key="log.id" class="flex items-center gap-3 px-5 py-3">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg" :class="log.occupied ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600'">
                            <component :is="log.occupied ? Wifi : WifiOff" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-ink-900">{{ log.device || 'Unknown device' }} · {{ log.occupied ? 'Occupied' : 'Clear' }}</p>
                            <p class="truncate text-[10px] text-ink-400">{{ log.room || 'No room' }} · {{ log.type }} · {{ log.recorded_at }}</p>
                        </div>
                    </div>
                </div>
                <div v-else class="px-5 py-6 text-center text-xs text-ink-500">No occupancy reports received yet.</div>
            </section>
        </div>

        <Modal :show="createModal" title="Register IoT device" description="A unique device UID and API token are generated automatically." max-width="lg" @close="createModal = false">
            <form id="create-device-form" class="space-y-4" @submit.prevent="submitCreate">
                <div>
                    <label class="label">Device name</label>
                    <input v-model="createForm.name" class="input" placeholder="e.g. Lab 1 occupancy sensor" />
                    <p v-if="createForm.errors.name" class="mt-1 text-xs text-rose-600">{{ createForm.errors.name }}</p>
                </div>
                <div>
                    <label class="label">Room</label>
                    <select v-model="createForm.room_id" class="input">
                        <option value="" disabled>Select a room</option>
                        <option v-for="room in rooms" :key="room.id" :value="room.id">{{ room.name }} · {{ room.building }}</option>
                    </select>
                    <p v-if="createForm.errors.room_id" class="mt-1 text-xs text-rose-600">{{ createForm.errors.room_id }}</p>
                </div>
                <div>
                    <label class="label">Firmware version (optional)</label>
                    <input v-model="createForm.firmware_version" class="input" placeholder="e.g. 1.0.0" />
                    <p v-if="createForm.errors.firmware_version" class="mt-1 text-xs text-rose-600">{{ createForm.errors.firmware_version }}</p>
                </div>
                <label class="flex items-center gap-2 text-xs font-medium text-ink-700">
                    <input v-model="createForm.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                    Activate immediately
                </label>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="createModal = false">Cancel</button>
                <button type="submit" form="create-device-form" class="btn-primary" :disabled="createForm.processing">
                    <LoaderCircle v-if="createForm.processing" class="h-4 w-4 animate-spin" />
                    <Plus v-else class="h-4 w-4" />
                    Register device
                </button>
            </template>
        </Modal>

        <Modal :show="Boolean(editTarget)" title="Edit device" :description="editTarget?.device_uid" max-width="lg" @close="editTarget = null">
            <form id="edit-device-form" class="space-y-4" @submit.prevent="submitEdit">
                <div>
                    <label class="label">Device name</label>
                    <input v-model="editForm.name" class="input" />
                    <p v-if="editForm.errors.name" class="mt-1 text-xs text-rose-600">{{ editForm.errors.name }}</p>
                </div>
                <div>
                    <label class="label">Room</label>
                    <select v-model="editForm.room_id" class="input">
                        <option value="" disabled>Select a room</option>
                        <option v-for="room in rooms" :key="room.id" :value="room.id">{{ room.name }} · {{ room.building }}</option>
                    </select>
                    <p v-if="editForm.errors.room_id" class="mt-1 text-xs text-rose-600">{{ editForm.errors.room_id }}</p>
                </div>
                <div>
                    <label class="label">Firmware version</label>
                    <input v-model="editForm.firmware_version" class="input" />
                    <p v-if="editForm.errors.firmware_version" class="mt-1 text-xs text-rose-600">{{ editForm.errors.firmware_version }}</p>
                </div>
                <label class="flex items-center gap-2 text-xs font-medium text-ink-700">
                    <input v-model="editForm.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                    Device active
                </label>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="editTarget = null">Cancel</button>
                <button type="submit" form="edit-device-form" class="btn-primary" :disabled="editForm.processing">Save changes</button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
