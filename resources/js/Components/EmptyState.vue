<script setup lang="ts">
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        icon?: Component;
        title: string;
        description?: string;
    }>(),
    {
        icon: undefined,
        description: undefined,
    },
);
</script>

<template>
    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 px-6 py-12 text-center">
        <div v-if="icon" class="mb-4 grid h-12 w-12 place-items-center rounded-2xl bg-white text-brand-600 shadow-sm ring-1 ring-slate-200">
            <component :is="icon" class="h-6 w-6" />
        </div>
        <h3 class="text-base font-semibold text-ink-900">{{ title }}</h3>
        <p v-if="description" class="mt-1.5 max-w-sm text-sm leading-relaxed text-ink-500">{{ description }}</p>
        <div v-if="$slots.default" class="mt-5">
            <slot />
        </div>
    </div>
</template>
