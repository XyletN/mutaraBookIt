<script setup lang="ts">
import { computed } from 'vue';
import { statusClasses, statusLabel } from '@/lib/format';

const props = withDefaults(
    defineProps<{
        status?: string | null;
        label?: string | null;
        dot?: boolean;
        size?: 'sm' | 'md';
    }>(),
    {
        status: '',
        label: null,
        dot: true,
        size: 'md',
    },
);

const classes = computed(() => statusClasses(props.status));
const text = computed(() => props.label ?? statusLabel(props.status));
</script>

<template>
    <span class="badge" :class="[classes, size === 'sm' ? 'px-2 py-0.5 text-[10px]' : '']">
        <span v-if="dot" class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
        {{ text }}
    </span>
</template>
