<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ChevronDown,
    LayoutDashboard,
    LogIn,
    LogOut,
    Menu,
    Monitor,
    UserPlus,
    X,
} from '@lucide/vue';
import BrandLogo from '@/Components/BrandLogo.vue';
import FlashMessages from '@/Components/FlashMessages.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import { initials } from '@/lib/format';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
const mobileOpen = ref(false);
const userMenu = ref(false);

const user = computed(() => page.props.auth.user);
const campusName = computed(() => page.props.app.campus_name);

const navLinks = [
    { label: 'Rooms', href: '/' },
    { label: 'Schedule', href: '/schedule' },
    { label: 'Live display', href: '/display' },
];
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <FlashMessages />

        <div class="hidden bg-ink-950 px-4 py-1.5 text-white sm:block">
            <div class="mx-auto flex max-w-7xl items-center justify-between text-[10px] font-medium uppercase tracking-[0.16em] text-white/55">
                <span>{{ campusName }} · Smart classroom operations</span>
                <span class="flex items-center gap-4">
                    <Link href="/display" class="transition hover:text-white">Live room monitor</Link>
                    <span class="h-1 w-1 rounded-full bg-brand-400"></span>
                    <span>Book · Scan · Check in</span>
                </span>
            </div>
        </div>

        <header class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/85 backdrop-blur-xl">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
                <BrandLogo :campus-name="campusName" />

                <nav class="hidden items-center gap-1 md:flex">
                    <Link
                        v-for="link in navLinks"
                        :key="link.href"
                        :href="link.href"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-ink-600 transition hover:bg-slate-100 hover:text-ink-900"
                        :class="{ 'bg-slate-100 text-ink-950': page.url === link.href }"
                    >
                        {{ link.label }}
                    </Link>
                </nav>

                <div class="hidden items-center gap-2 md:flex">
                    <template v-if="user">
                        <NotificationBell />
                        <div class="relative">
                            <button
                                type="button"
                                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-2 py-1.5 text-left transition hover:border-brand-200 hover:bg-brand-50/30"
                                @click="userMenu = !userMenu"
                            >
                                <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-600 text-xs font-bold text-white">
                                    {{ initials(user.display_name) }}
                                </span>
                                <span class="hidden max-w-28 lg:block">
                                    <span class="block truncate text-xs font-semibold text-ink-900">{{ user.name }}</span>
                                    <span class="block text-[10px] uppercase tracking-wide text-ink-400">{{ user.role_label }}</span>
                                </span>
                                <ChevronDown class="h-4 w-4 text-ink-400" />
                            </button>
                            <div v-if="userMenu" class="fixed inset-0 z-40" @click="userMenu = false"></div>
                            <Transition
                                enter-active-class="transition duration-150 ease-out"
                                enter-from-class="translate-y-1 opacity-0"
                                enter-to-class="translate-y-0 opacity-100"
                            >
                                <div v-if="userMenu" class="absolute right-0 z-50 mt-2 w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white py-1 shadow-soft">
                                    <div class="border-b border-slate-100 px-4 py-3">
                                        <p class="truncate text-sm font-semibold text-ink-900">{{ user.display_name }}</p>
                                        <p class="truncate text-xs text-ink-500">{{ user.email }}</p>
                                    </div>
                                    <Link href="/dashboard" class="flex items-center gap-2 px-4 py-2.5 text-sm text-ink-700 hover:bg-slate-50" @click="userMenu = false">
                                        <LayoutDashboard class="h-4 w-4" /> Dashboard
                                    </Link>
                                    <Link href="/profile" class="flex items-center gap-2 px-4 py-2.5 text-sm text-ink-700 hover:bg-slate-50" @click="userMenu = false">
                                        <UserPlus class="h-4 w-4" /> Profile settings
                                    </Link>
                                    <Link href="/display" class="flex items-center gap-2 px-4 py-2.5 text-sm text-ink-700 hover:bg-slate-50" @click="userMenu = false">
                                        <Monitor class="h-4 w-4" /> Live display
                                    </Link>
                                    <Link href="/logout" method="post" as="button" class="flex w-full items-center gap-2 border-t border-slate-100 px-4 py-2.5 text-left text-sm text-rose-600 hover:bg-rose-50" @click="userMenu = false">
                                        <LogOut class="h-4 w-4" /> Sign out
                                    </Link>
                                </div>
                            </Transition>
                        </div>
                    </template>
                    <template v-else>
                        <Link href="/login" class="btn-ghost"><LogIn class="h-4 w-4" /> Sign in</Link>
                        <Link href="/register" class="btn-primary"><UserPlus class="h-4 w-4" /> Create account</Link>
                    </template>
                </div>

                <div class="flex items-center gap-1 md:hidden">
                    <NotificationBell v-if="user" />
                    <button type="button" class="rounded-xl p-2 text-ink-600 hover:bg-slate-100" @click="mobileOpen = !mobileOpen">
                        <Menu v-if="!mobileOpen" class="h-6 w-6" />
                        <X v-else class="h-6 w-6" />
                    </button>
                </div>
            </div>

            <div v-if="mobileOpen" class="border-t border-slate-100 bg-white px-4 pb-5 pt-3 md:hidden">
                <nav class="space-y-1">
                    <Link href="/" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-ink-700 hover:bg-slate-50" @click="mobileOpen = false">
                        <LayoutDashboard class="h-5 w-5 text-ink-400" /> Rooms
                    </Link>
                    <Link href="/schedule" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-ink-700 hover:bg-slate-50" @click="mobileOpen = false">
                        <CalendarDays class="h-5 w-5 text-ink-400" /> Schedule
                    </Link>
                    <Link href="/display" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-ink-700 hover:bg-slate-50" @click="mobileOpen = false">
                        <Monitor class="h-5 w-5 text-ink-400" /> Live display
                    </Link>
                </nav>
                <div class="mt-4 border-t border-slate-100 pt-4">
                    <div v-if="user" class="space-y-1">
                        <Link href="/dashboard" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-ink-700 hover:bg-slate-50" @click="mobileOpen = false">
                            <LayoutDashboard class="h-5 w-5 text-ink-400" /> My dashboard
                        </Link>
                        <Link href="/profile" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-ink-700 hover:bg-slate-50" @click="mobileOpen = false">
                            <UserPlus class="h-5 w-5 text-ink-400" /> Profile
                        </Link>
                        <Link href="/logout" method="post" as="button" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-rose-600 hover:bg-rose-50" @click="mobileOpen = false">
                            <LogOut class="h-5 w-5" /> Sign out
                        </Link>
                    </div>
                    <div v-else class="grid grid-cols-2 gap-2">
                        <Link href="/login" class="btn-secondary" @click="mobileOpen = false">Sign in</Link>
                        <Link href="/register" class="btn-primary" @click="mobileOpen = false">Register</Link>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="mt-16 border-t border-slate-200 bg-white">
            <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <BrandLogo :campus-name="campusName" />
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-ink-500">
                        A unified reservation and monitoring platform for classrooms, laboratories and learning spaces across the campus.
                    </p>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-ink-400">Explore</p>
                    <div class="mt-3 space-y-2 text-sm text-ink-600">
                        <Link href="/" class="block hover:text-brand-700">Room directory</Link>
                        <Link href="/schedule" class="block hover:text-brand-700">Daily schedule</Link>
                        <Link href="/display" class="block hover:text-brand-700">First-floor monitor</Link>
                    </div>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-ink-400">Access</p>
                    <div class="mt-3 space-y-2 text-sm text-ink-600">
                        <Link v-if="!user" href="/login" class="block hover:text-brand-700">Sign in</Link>
                        <Link v-if="!user" href="/register" class="block hover:text-brand-700">Create an account</Link>
                        <Link v-if="user" href="/dashboard" class="block hover:text-brand-700">My dashboard</Link>
                        <Link v-if="user" href="/notifications" class="block hover:text-brand-700">Notifications</Link>
                    </div>
                </div>
            </div>
            <div class="border-t border-slate-100 px-4 py-4">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 text-xs text-ink-400 sm:flex-row sm:items-center sm:justify-between">
                    <p>© {{ new Date().getFullYear() }} {{ campusName }}</p>
                    <p>Powered by <span class="font-semibold text-ink-500">MutaraBookIt!</span></p>
                </div>
            </div>
        </footer>
    </div>
</template>
