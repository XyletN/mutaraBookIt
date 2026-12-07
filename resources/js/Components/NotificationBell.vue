<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck, ChevronRight } from '@lucide/vue';
import { notificationTone } from '@/lib/format';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
const open = ref(false);

const notifications = computed(() => page.props.auth.notifications ?? []);
const unread = computed(() => page.props.auth.unread_notifications ?? 0);

function markAll() {
    router.post('/notifications/read-all', {}, { preserveScroll: true, onSuccess: () => (open.value = false) });
}
</script>

<template>
    <div class="relative">
        <button
            type="button"
            class="relative rounded-xl p-2 text-ink-500 transition hover:bg-slate-100 hover:text-ink-800"
            aria-label="Notifications"
            @click="open = !open"
        >
            <Bell class="h-5 w-5" />
            <span
                v-if="unread > 0"
                class="absolute -right-0.5 -top-0.5 grid h-4.5 min-w-4.5 place-items-center rounded-full bg-rose-500 px-1 text-[9px] font-bold text-white ring-2 ring-white"
            >
                {{ unread > 9 ? '9+' : unread }}
            </span>
        </button>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="translate-y-1 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="open" class="fixed inset-0 z-[60]" @click="open = false"></div>
            <div
                v-if="open"
                class="absolute right-0 z-[61] mt-2 w-[calc(100vw-2rem)] max-w-sm overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-soft"
            >
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <div>
                        <p class="text-sm font-bold text-ink-900">Notifications</p>
                        <p class="text-[11px] text-ink-500">{{ unread }} unread</p>
                    </div>
                    <button v-if="unread" type="button" class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-700 hover:underline" @click="markAll">
                        <CheckCheck class="h-3.5 w-3.5" /> Mark all
                    </button>
                </div>
                <div class="max-h-80 overflow-y-auto scrollbar-thin">
                    <div v-if="notifications.length === 0" class="px-4 py-8 text-center text-sm text-ink-500">
                        No notifications yet.
                    </div>
                    <Link
                        v-for="notification in notifications"
                        :key="notification.id"
                        :href="`/notifications/${notification.id}/open`"
                        class="flex gap-3 border-b border-slate-50 px-4 py-3 transition last:border-0 hover:bg-slate-50"
                        @click="open = false"
                    >
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full" :class="notification.read_at ? 'bg-slate-200' : 'bg-brand-500'"></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-ink-900">{{ notification.data.title }}</p>
                            <p class="mt-0.5 line-clamp-2 text-[11px] leading-relaxed text-ink-500">{{ notification.data.message }}</p>
                            <p class="mt-1 text-[10px] text-ink-400">{{ notification.created_at }}</p>
                        </div>
                    </Link>
                </div>
                <Link href="/notifications" class="flex items-center justify-center gap-1 border-t border-slate-100 bg-slate-50/60 px-4 py-2.5 text-xs font-semibold text-brand-700 hover:bg-brand-50" @click="open = false">
                    View notification center <ChevronRight class="h-3.5 w-3.5" />
                </Link>
            </div>
        </Transition>
    </div>
</template>
