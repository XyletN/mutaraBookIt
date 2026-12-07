<script setup lang="ts">
import { watch } from 'vue';
import { X } from '@lucide/vue';

const props = withDefaults(
    defineProps<{
        show: boolean;
        title?: string;
        description?: string;
        maxWidth?: 'sm' | 'md' | 'lg' | 'xl' | '2xl' | '3xl' | '4xl';
        closeable?: boolean;
    }>(),
    {
        title: undefined,
        description: undefined,
        maxWidth: 'lg',
        closeable: true,
    },
);

const emit = defineEmits<{ close: [] }>();

const widths: Record<string, string> = {
    sm: 'max-w-sm',
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-xl',
    '2xl': 'max-w-2xl',
    '3xl': 'max-w-3xl',
    '4xl': 'max-w-4xl',
};

watch(
    () => props.show,
    (show) => {
        document.body.classList.toggle('overflow-hidden', show);
    },
    { immediate: true },
);

function close() {
    if (props.closeable) {
        emit('close');
    }
}
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="show" class="fixed inset-0 z-[70]">
                <div class="absolute inset-0 bg-ink-950/45 backdrop-blur-sm" @click="close"></div>
                <div class="absolute inset-0 overflow-y-auto p-4 sm:p-6">
                    <div class="flex min-h-full items-center justify-center">
                        <div
                            class="w-full overflow-hidden rounded-2xl bg-white shadow-[0_35px_90px_-30px_rgba(8,23,34,0.55)]"
                            :class="widths[maxWidth]"
                            role="dialog"
                            aria-modal="true"
                        >
                            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
                                <div>
                                    <h2 v-if="title" class="text-base font-bold text-ink-950">{{ title }}</h2>
                                    <p v-if="description" class="mt-1 text-sm text-ink-500">{{ description }}</p>
                                </div>
                                <button
                                    v-if="closeable"
                                    type="button"
                                    class="rounded-lg p-1.5 text-ink-400 transition hover:bg-slate-100 hover:text-ink-700"
                                    @click="emit('close')"
                                >
                                    <X class="h-5 w-5" />
                                </button>
                            </div>
                            <div class="max-h-[75vh] overflow-y-auto scrollbar-thin px-5 py-5">
                                <slot />
                            </div>
                            <div v-if="$slots.footer" class="flex flex-wrap justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                                <slot name="footer" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
