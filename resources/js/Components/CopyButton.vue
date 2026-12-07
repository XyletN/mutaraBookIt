<script setup lang="ts">
import { ref } from 'vue';
import { Check, Copy } from '@lucide/vue';

const props = defineProps<{ value: string; label?: string }>();
const copied = ref(false);

async function copy() {
    try {
        await navigator.clipboard.writeText(props.value);
        copied.value = true;
        window.setTimeout(() => (copied.value = false), 2000);
    } catch {
        copied.value = false;
    }
}
</script>

<template>
    <button type="button" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 hover:underline" @click="copy">
        <component :is="copied ? Check : Copy" class="h-3.5 w-3.5" />
        {{ copied ? 'Copied' : label ?? 'Copy' }}
    </button>
</template>
