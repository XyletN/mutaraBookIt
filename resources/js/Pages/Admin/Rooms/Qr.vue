<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from '@lucide/vue';
import { computed } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import CopyButton from '@/Components/CopyButton.vue';
import type { Room, SharedProps } from '@/types';

defineProps<{ room: Room }>();

const page = usePage<SharedProps>();
const campusName = computed(() => page.props.app.campus_name);
const campusTagline = computed(() => page.props.app.campus_tagline);

function print() {
    window.print();
}
</script>

<template>
    <Head :title="`QR · ${room.name}`" />
    <DashboardLayout title="Room QR">
        <div class="print:hidden">
            <Link href="/admin/rooms" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
                <ArrowLeft class="h-4 w-4" /> Back to rooms
            </Link>
        </div>

        <div class="mx-auto mt-5 max-w-xl">
            <div class="card overflow-hidden print:border-0 print:shadow-none">
                <div class="relative overflow-hidden bg-gradient-to-br from-ink-950 via-ink-900 to-brand-950 px-8 py-6 text-white print:bg-white print:text-ink-950">
                    <div class="grid-pattern absolute inset-0 opacity-40 print:hidden"></div>
                    <div class="relative flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-brand-300 print:text-brand-700">{{ campusName }} · {{ campusTagline }}</p>
                            <h1 class="mt-1 text-2xl font-bold tracking-tight">{{ room.name }}</h1>
                            <p class="mt-1 text-xs text-white/55 print:text-ink-500">{{ room.location }} · {{ room.code }}</p>
                        </div>
                        <span class="rounded-xl bg-white/10 px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-wide print:bg-slate-100 print:text-ink-600">{{ room.type_label }}</span>
                    </div>
                </div>

                <div class="flex flex-col items-center px-8 py-8">
                    <img :src="room.qr_image_url" :alt="`${room.name} check-in QR code`" class="h-64 w-64" />
                    <p class="mt-5 text-center text-lg font-bold text-ink-950">Scan to check in</p>
                    <p class="mt-1 max-w-sm text-center text-xs leading-relaxed text-ink-500">
                        Sign in with your campus account, scan this code at the door and confirm your class check-in. The code identifies this room only.
                    </p>
                    <p class="mt-4 break-all rounded-lg bg-slate-50 px-3 py-2 text-center font-mono text-[10px] text-ink-400 ring-1 ring-slate-100 print:bg-white">{{ room.qr_target_url }}</p>
                </div>

                <div class="flex items-center justify-between border-t border-slate-100 px-8 py-4 print:hidden">
                    <CopyButton :value="room.qr_target_url ?? ''" label="Copy link" />
                    <div class="flex items-center gap-2">
                        <a :href="room.qr_image_url" target="_blank" class="btn-secondary btn-sm">Open SVG</a>
                        <button type="button" class="btn-primary btn-sm" @click="print"><Printer class="h-3.5 w-3.5" /> Print</button>
                    </div>
                </div>
            </div>

            <p class="mt-4 text-center text-[11px] text-ink-400 print:hidden">
                Tip: print on A5 or A4 and mount beside the room door. The QR token stays valid until the room is deleted.
            </p>
        </div>
    </DashboardLayout>
</template>
