<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Building2 } from '@lucide/vue';
import type { SharedProps } from '@/types';

const props = withDefaults(
    defineProps<{
        compact?: boolean;
        inverted?: boolean;
        showCampus?: boolean;
        campusName?: string;
        campusTagline?: string;
        logoUrl?: string | null;
    }>(),
    {
        compact: false,
        inverted: false,
        showCampus: true,
        campusName: undefined,
        campusTagline: undefined,
        logoUrl: undefined,
    },
);

const page = usePage<SharedProps>();

const name = computed(() => props.campusName ?? page.props.app.campus_name);
const tagline = computed(() => props.campusTagline ?? page.props.app.campus_tagline);
const logo = computed(() => (props.logoUrl === undefined ? page.props.app.logo_url : props.logoUrl));
</script>

<template>
    <Link href="/" class="group inline-flex items-center gap-3">
        <span
            v-if="logo"
            class="relative grid shrink-0 place-items-center overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200 transition group-hover:-translate-y-0.5"
            :class="compact ? 'h-9 w-9' : 'h-10 w-10'"
        >
            <img :src="logo" alt="" class="h-full w-full object-contain p-1" />
        </span>
        <span
            v-else
            class="relative grid shrink-0 place-items-center rounded-2xl bg-brand-600 text-white shadow-[0_8px_24px_-10px_rgba(13,122,111,0.9)] transition group-hover:-translate-y-0.5"
            :class="compact ? 'h-9 w-9' : 'h-10 w-10'"
        >
            <Building2 :class="compact ? 'h-4.5 w-4.5' : 'h-5 w-5'" stroke-width="2.2" />
            <span class="absolute -right-1 -top-1 h-2.5 w-2.5 rounded-full bg-amber-300 ring-2 ring-white"></span>
        </span>
        <span v-if="!compact" class="min-w-0 leading-tight">
            <span class="block truncate text-[17px] font-bold tracking-tight" :class="inverted ? 'text-white' : 'text-ink-950'">
                {{ name }}
            </span>
            <span
                v-if="showCampus && tagline"
                class="block truncate text-[10px] font-semibold uppercase tracking-[0.16em]"
                :class="inverted ? 'text-white/50' : 'text-ink-400'"
            >
                {{ tagline }}
            </span>
        </span>
    </Link>
</template>
