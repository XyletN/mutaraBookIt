<script setup lang="ts">
withDefaults(
    defineProps<{
        title: string;
        subtitle?: string;
        eyebrow?: string;
    }>(),
    {
        subtitle: undefined,
        eyebrow: undefined,
    },
);
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <p v-if="eyebrow" class="mb-1 text-[11px] font-bold uppercase tracking-[0.2em] text-brand-600">
                {{ eyebrow }}
            </p>
            <h1 class="text-2xl font-bold tracking-tight text-ink-950 sm:text-3xl">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1.5 max-w-3xl text-sm leading-relaxed text-ink-500">{{ subtitle }}</p>
        </div>
        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
