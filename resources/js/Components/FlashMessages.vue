<script setup lang="ts">
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2, AlertTriangle, Info, X } from '@lucide/vue';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
const visible = ref(true);
const messages = ref<Array<{ type: 'success' | 'error' | 'status'; text: string }>>([]);

watch(
    () => page.props.flash,
    (flash) => {
        const next: Array<{ type: 'success' | 'error' | 'status'; text: string }> = [];

        if (flash?.success) next.push({ type: 'success', text: flash.success });
        if (flash?.error) next.push({ type: 'error', text: flash.error });
        if (flash?.status) next.push({ type: 'status', text: flash.status });

        messages.value = next;
        visible.value = next.length > 0;

        if (next.length > 0) {
            window.setTimeout(() => {
                visible.value = false;
            }, 7000);
        }
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <div
        v-if="visible && messages.length"
        class="pointer-events-none fixed inset-x-0 top-4 z-[80] flex justify-center px-4 sm:justify-end sm:px-6"
    >
        <div class="w-full max-w-md space-y-2">
            <div
                v-for="(message, index) in messages"
                :key="index"
                class="pointer-events-auto flex items-start gap-3 rounded-2xl border bg-white p-4 shadow-soft"
                :class="{
                    'border-emerald-200': message.type === 'success' || message.type === 'status',
                    'border-rose-200': message.type === 'error',
                }"
            >
                <CheckCircle2 v-if="message.type !== 'error'" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                <AlertTriangle v-else class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
                <div class="flex-1 text-sm font-medium leading-relaxed text-ink-800">
                    {{ message.text }}
                </div>
                <button
                    type="button"
                    class="rounded-lg p-1 text-ink-400 hover:bg-slate-100 hover:text-ink-700"
                    @click="visible = false"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>
        </div>
    </div>
</template>
