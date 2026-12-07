<script setup lang="ts">
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        icon?: Component;
        hint?: string;
        tone?: 'brand' | 'emerald' | 'amber' | 'rose' | 'slate' | 'sky';
    }>(),
    {
        icon: undefined,
        hint: undefined,
        tone: 'brand',
    },
);

const tones: Record<string, string> = {
    brand: 'bg-brand-50 text-brand-700 ring-brand-100',
    emerald: 'bg-emerald-50 text-emerald-700 ring-emerald-100',
    amber: 'bg-amber-50 text-amber-700 ring-amber-100',
    rose: 'bg-rose-50 text-rose-700 ring-rose-100',
    slate: 'bg-slate-100 text-slate-600 ring-slate-200',
    sky: 'bg-sky-50 text-sky-700 ring-sky-100',
};
</script>

<template>
    <div class="card p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">{{ label }}</p>
                <p class="mt-2 text-3xl font-bold tracking-tight text-ink-950">{{ value }}</p>
                <p v-if="hint" class="mt-1 truncate text-xs text-ink-500">{{ hint }}</p>
            </div>
            <div v-if="icon" class="grid h-11 w-11 shrink-0 place-items-center rounded-xl ring-1" :class="tones[tone]">
                <component :is="icon" class="h-5 w-5" stroke-width="1.9" />
            </div>
        </div>
    </div>
</template>
