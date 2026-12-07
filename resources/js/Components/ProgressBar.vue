<script setup lang="ts">
withDefaults(
    defineProps<{
        value: number;
        label?: string;
        detail?: string;
        tone?: 'brand' | 'amber' | 'rose';
    }>(),
    {
        label: undefined,
        detail: undefined,
        tone: 'brand',
    },
);

const tones = {
    brand: 'bg-brand-500',
    amber: 'bg-amber-500',
    rose: 'bg-rose-500',
};
</script>

<template>
    <div>
        <div v-if="label || detail" class="mb-1.5 flex items-center justify-between gap-3 text-[11px]">
            <span class="font-semibold text-ink-700">{{ label }}</span>
            <span class="text-ink-500">{{ detail }}</span>
        </div>
        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full transition-all duration-500" :class="tones[tone]" :style="{ width: `${Math.min(100, Math.max(0, value))}%` }"></div>
        </div>
    </div>
</template>
