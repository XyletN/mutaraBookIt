<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import type { Paginated } from '@/types';

defineProps<{ paginator: Paginated<unknown> }>();
</script>

<template>
    <div v-if="paginator.last_page > 1" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-ink-500">
            Showing <span class="font-semibold text-ink-800">{{ paginator.from ?? 0 }}</span>–<span class="font-semibold text-ink-800">{{ paginator.to ?? 0 }}</span>
            of <span class="font-semibold text-ink-800">{{ paginator.total }}</span>
        </p>
        <div class="flex items-center gap-1">
            <Link
                v-if="paginator.current_page > 1"
                :href="paginator.links[0].url ?? '#'"
                class="btn-secondary btn-sm"
                preserve-scroll
            >
                <ChevronLeft class="h-5 w-5" />
            </Link>
            <template v-for="(link, index) in paginator.links.slice(1, -1)" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="grid h-9 min-w-9 place-items-center rounded-lg px-2 text-sm font-semibold transition"
                    :class="link.active ? 'bg-brand-600 text-white' : 'text-ink-600 hover:bg-slate-100'"
                    v-html="link.label"
                />
                <span v-else class="px-2 text-sm text-ink-400">{{ link.label }}</span>
            </template>
            <Link
                v-if="paginator.current_page < paginator.last_page"
                :href="paginator.links[paginator.links.length - 1].url ?? '#'"
                class="btn-secondary btn-sm"
                preserve-scroll
            >
                <ChevronRight class="h-5 w-5" />
            </Link>
        </div>
    </div>
</template>
