<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Activity,
    BookOpen,
    Building2,
    CalendarClock,
    CalendarDays,
    ClipboardList,
    Cpu,
    GraduationCap,
    LayoutDashboard,
    LogOut,
    Menu,
    Monitor,
    ScrollText,
    Settings,
    ShieldCheck,
    Sparkles,
    UserRound,
    Users,
    X,
} from '@lucide/vue';
import BrandLogo from '@/Components/BrandLogo.vue';
import FlashMessages from '@/Components/FlashMessages.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import { initials } from '@/lib/format';
import type { SharedProps } from '@/types';

defineProps<{ title?: string }>();

const page = usePage<SharedProps>();
const sidebarOpen = ref(false);
const user = computed(() => page.props.auth.user!);
const campusName = computed(() => page.props.app.campus_name);

type NavItem = { label: string; href: string; icon: unknown; exact?: boolean };
type NavGroup = { label: string; items: NavItem[] };

const navigation = computed<NavGroup[]>(() => {
    if (user.value.role === 'admin') {
        return [
            {
                label: 'Overview',
                items: [{ label: 'Dashboard', href: '/admin/dashboard', icon: LayoutDashboard }],
            },
            {
                label: 'Reservations',
                items: [
                    { label: 'Bookings', href: '/admin/bookings', icon: CalendarDays },
                    { label: 'Group requests', href: '/admin/requests', icon: ClipboardList },
                    { label: 'Special events', href: '/admin/special-events', icon: Sparkles },
                ],
            },
            {
                label: 'Spaces & IoT',
                items: [
                    { label: 'Rooms', href: '/admin/rooms', icon: Building2 },
                    { label: 'IoT devices', href: '/admin/devices', icon: Cpu },
                    { label: 'Live monitor', href: '/display', icon: Monitor },
                ],
            },
            {
                label: 'Academic',
                items: [
                    { label: 'Study programs', href: '/admin/academic/programs', icon: BookOpen },
                    { label: 'Classes', href: '/admin/academic/classes', icon: GraduationCap },
                    { label: 'Courses', href: '/admin/academic/courses', icon: BookOpen },
                    { label: 'Academic years', href: '/admin/academic/years', icon: CalendarClock },
                ],
            },
            {
                label: 'People',
                items: [
                    { label: 'Users', href: '/admin/users', icon: Users },
                    { label: 'Notifications', href: '/notifications', icon: Activity },
                ],
            },
            {
                label: 'System',
                items: [
                    { label: 'Audit logs', href: '/admin/audit-logs', icon: ScrollText },
                    { label: 'Settings', href: '/admin/settings', icon: Settings },
                ],
            },
        ];
    }

    if (user.value.role === 'lecturer') {
        return [
            {
                label: 'Teaching',
                items: [
                    { label: 'Dashboard', href: '/lecturer/dashboard', icon: LayoutDashboard },
                    { label: 'Notifications', href: '/notifications', icon: Activity },
                ],
            },
            {
                label: 'Campus spaces',
                items: [
                    { label: 'Room directory', href: '/', icon: Building2 },
                    { label: 'Schedule', href: '/schedule', icon: CalendarDays },
                    { label: 'Live monitor', href: '/display', icon: Monitor },
                ],
            },
            {
                label: 'Account',
                items: [
                    { label: 'Profile', href: '/profile', icon: UserRound },
                    { label: 'Help & policies', href: '/display', icon: ShieldCheck },
                ],
            },
        ];
    }

    return [
        {
            label: 'Student',
            items: [
                { label: 'Dashboard', href: '/student/dashboard', icon: LayoutDashboard },
                { label: 'Notifications', href: '/notifications', icon: Activity },
            ],
        },
        {
            label: 'Campus spaces',
            items: [
                { label: 'Room directory', href: '/', icon: Building2 },
                { label: 'Schedule', href: '/schedule', icon: CalendarDays },
                { label: 'Live monitor', href: '/display', icon: Monitor },
            ],
        },
        {
            label: 'Account',
            items: [
                { label: 'Profile', href: '/profile', icon: UserRound },
                { label: 'Group booking rules', href: '/display', icon: ShieldCheck },
            ],
        },
    ];
});

function isActive(item: NavItem): boolean {
    if (item.exact) {
        return page.url === item.href;
    }

    return page.url === item.href || page.url.startsWith(`${item.href}/`);
}

function logout() {
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-screen bg-[#f5f7f7]">
        <FlashMessages />

        <aside class="fixed inset-y-0 left-0 z-50 hidden w-[264px] flex-col border-r border-slate-200 bg-white lg:flex">
            <div class="flex h-[72px] shrink-0 items-center border-b border-slate-100 px-5">
                <BrandLogo :campus-name="campusName" />
            </div>

            <div class="mx-4 mt-4 rounded-xl bg-gradient-to-br from-ink-950 to-brand-950 p-3.5 text-white">
                <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-white/45">Signed in as</p>
                <div class="mt-2 flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-lg bg-white/10 text-xs font-bold ring-1 ring-white/15">
                        {{ initials(user.display_name) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-semibold">{{ user.name }}</p>
                        <p class="text-[10px] text-white/55">{{ user.role_label }}</p>
                    </div>
                </div>
            </div>

            <nav class="mt-4 flex-1 space-y-5 overflow-y-auto scrollbar-thin px-3 pb-6">
                <div v-for="group in navigation" :key="group.label">
                    <p class="mb-2 px-2.5 text-[9px] font-bold uppercase tracking-[0.2em] text-ink-400">{{ group.label }}</p>
                    <div class="space-y-0.5">
                        <Link
                            v-for="item in group.items"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-[13px] font-medium transition"
                            :class="isActive(item)
                                ? 'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100'
                                : 'text-ink-600 hover:bg-slate-50 hover:text-ink-900'"
                        >
                            <component :is="item.icon" class="h-4 w-4 shrink-0" :class="isActive(item) ? 'text-brand-600' : 'text-ink-400'" />
                            {{ item.label }}
                        </Link>
                    </div>
                </div>
            </nav>

            <div class="border-t border-slate-100 p-3">
                <button type="button" class="flex w-full items-center gap-2.5 rounded-xl px-2.5 py-2 text-[13px] font-medium text-rose-600 transition hover:bg-rose-50" @click="logout">
                    <LogOut class="h-4 w-4" /> Sign out
                </button>
            </div>
        </aside>

        <div v-if="sidebarOpen" class="fixed inset-0 z-40 bg-ink-950/40 backdrop-blur-sm lg:hidden" @click="sidebarOpen = false"></div>
        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-[280px] flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:hidden"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-[72px] shrink-0 items-center justify-between border-b border-slate-100 px-5">
                <BrandLogo :campus-name="campusName" />
                <button type="button" class="rounded-lg p-1.5 text-ink-500 hover:bg-slate-100" @click="sidebarOpen = false">
                    <X class="h-5 w-5" />
                </button>
            </div>
            <div class="mx-4 mt-4 rounded-xl bg-gradient-to-br from-ink-950 to-brand-950 p-3.5 text-white">
                <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-white/45">Signed in as</p>
                <p class="mt-1 truncate text-sm font-semibold">{{ user.display_name }}</p>
                <p class="text-[11px] text-white/55">{{ user.role_label }}</p>
            </div>
            <nav class="mt-4 flex-1 space-y-5 overflow-y-auto px-3 pb-6">
                <div v-for="group in navigation" :key="group.label">
                    <p class="mb-2 px-2.5 text-[9px] font-bold uppercase tracking-[0.2em] text-ink-400">{{ group.label }}</p>
                    <div class="space-y-0.5">
                        <Link
                            v-for="item in group.items"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-[13px] font-medium"
                            :class="isActive(item) ? 'bg-brand-50 text-brand-800' : 'text-ink-600 hover:bg-slate-50'"
                            @click="sidebarOpen = false"
                        >
                            <component :is="item.icon" class="h-4 w-4" />
                            {{ item.label }}
                        </Link>
                    </div>
                </div>
            </nav>
            <div class="border-t border-slate-100 p-3">
                <button type="button" class="flex w-full items-center gap-2.5 rounded-xl px-2.5 py-2 text-[13px] font-medium text-rose-600 hover:bg-rose-50" @click="logout">
                    <LogOut class="h-4 w-4" /> Sign out
                </button>
            </div>
        </aside>

        <div class="lg:pl-[264px]">
            <header class="sticky top-0 z-30 flex h-[64px] items-center justify-between gap-3 border-b border-slate-200/80 bg-white/85 px-4 backdrop-blur-xl sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" class="rounded-lg p-2 text-ink-600 hover:bg-slate-100 lg:hidden" @click="sidebarOpen = true">
                        <Menu class="h-5 w-5" />
                    </button>
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink-400">{{ user.role_label }} workspace</p>
                        <p class="truncate text-sm font-semibold text-ink-900">{{ title ?? campusName }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5">
                    <Link href="/" class="hidden rounded-lg px-2.5 py-1.5 text-xs font-semibold text-ink-500 transition hover:bg-slate-100 hover:text-ink-800 sm:block">
                        Public site
                    </Link>
                    <NotificationBell />
                    <Link href="/profile" class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white py-1 pl-1 pr-2.5 transition hover:border-brand-200">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-brand-600 text-[10px] font-bold text-white">
                            {{ initials(user.display_name) }}
                        </span>
                        <span class="hidden text-xs font-semibold text-ink-800 sm:block">{{ user.name.split(' ')[0] }}</span>
                    </Link>
                </div>
            </header>

            <main class="mx-auto w-full max-w-[1400px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <slot />
            </main>

            <footer class="border-t border-slate-200/70 px-4 py-4 sm:px-6 lg:px-8">
                <div class="mx-auto flex max-w-[1400px] flex-col gap-1 text-[11px] text-ink-400 sm:flex-row sm:items-center sm:justify-between">
                    <p>© {{ new Date().getFullYear() }} {{ campusName }}</p>
                    <p>Powered by <span class="font-semibold text-ink-500">MutaraBookIt!</span></p>
                </div>
            </footer>
        </div>
    </div>
</template>
