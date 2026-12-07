<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, CalendarCheck2, QrCode, ShieldCheck, UsersRound } from '@lucide/vue';
import BrandLogo from '@/Components/BrandLogo.vue';
import FlashMessages from '@/Components/FlashMessages.vue';
import type { SharedProps } from '@/types';

defineProps<{
    title: string;
    subtitle?: string;
}>();

const page = usePage<SharedProps>();
const campusName = computed(() => page.props.app.campus_name);
</script>

<template>
    <div class="min-h-screen bg-white lg:grid lg:grid-cols-[1.05fr_1fr]">
        <FlashMessages />

        <div class="relative hidden overflow-hidden bg-ink-950 lg:flex lg:flex-col lg:justify-between">
            <div class="grid-pattern absolute inset-0 opacity-60"></div>
            <div class="absolute -left-24 top-1/3 h-80 w-80 rounded-full bg-brand-500/20 blur-3xl"></div>
            <div class="absolute -right-16 bottom-0 h-96 w-96 rounded-full bg-sky-500/10 blur-3xl"></div>

            <div class="relative z-10 p-10 xl:p-14">
                <BrandLogo inverted :campus-name="campusName" />
            </div>

            <div class="relative z-10 px-10 pb-10 xl:px-14 xl:pb-14">
                <p class="text-[11px] font-bold uppercase tracking-[0.24em] text-brand-300">One campus, one schedule</p>
                <h1 class="mt-4 max-w-xl text-balance text-4xl font-bold leading-[1.08] tracking-tight text-white xl:text-5xl">
                    Every room.<br />
                    Every class.<br />
                    <span class="text-brand-300">Perfectly in sync.</span>
                </h1>
                <p class="mt-5 max-w-md text-sm leading-relaxed text-white/55">
                    Reserve classrooms in seconds, confirm student group bookings automatically and see live room occupancy across the building.
                </p>

                <div class="mt-10 grid max-w-lg grid-cols-3 gap-3">
                    <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur">
                        <QrCode class="h-5 w-5 text-brand-300" />
                        <p class="mt-3 text-sm font-semibold text-white">Scan & go</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-white/45">Room QR check-in</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur">
                        <UsersRound class="h-5 w-5 text-brand-300" />
                        <p class="mt-3 text-sm font-semibold text-white">Group of 3</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-white/45">Auto confirmation</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur">
                        <CalendarCheck2 class="h-5 w-5 text-brand-300" />
                        <p class="mt-3 text-sm font-semibold text-white">Live status</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-white/45">Empty · Scheduled · In use</p>
                    </div>
                </div>
            </div>

            <div class="relative z-10 border-t border-white/10 px-10 py-5 xl:px-14">
                <p class="flex items-center gap-2 text-[11px] text-white/40">
                    <ShieldCheck class="h-3.5 w-3.5" />
                    Campus e-mail verification · Role-based access · Audited actions
                </p>
            </div>
        </div>

        <div class="flex min-h-screen flex-col">
            <div class="flex items-center justify-between px-5 py-5 sm:px-8 lg:justify-end">
                <div class="lg:hidden">
                    <BrandLogo :campus-name="campusName" />
                </div>
                <Link href="/" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 transition hover:text-brand-700">
                    <ArrowLeft class="h-4 w-4" /> Back to room directory
                </Link>
            </div>

            <div class="flex flex-1 items-center justify-center px-5 pb-12 sm:px-8">
                <div class="w-full max-w-md">
                    <h2 class="text-2xl font-bold tracking-tight text-ink-950 sm:text-3xl">{{ title }}</h2>
                    <p v-if="subtitle" class="mt-2 text-sm leading-relaxed text-ink-500">{{ subtitle }}</p>
                    <div class="mt-7">
                        <slot />
                    </div>
                </div>
            </div>

            <div class="px-5 pb-6 text-center text-[11px] text-ink-400 sm:px-8">
                © {{ new Date().getFullYear() }} {{ campusName }} · Powered by <span class="font-semibold text-ink-500">MutaraBookIt!</span>
            </div>
        </div>
    </div>
</template>
