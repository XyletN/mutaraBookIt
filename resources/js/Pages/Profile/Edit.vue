<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, KeyRound, LoaderCircle, Save, ShieldCheck, UserRound } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';

const props = defineProps<{
    profile: {
        name: string;
        email: string;
        phone?: string | null;
        role: 'admin' | 'lecturer' | 'student';
        role_label: string;
        nim?: string | null;
        nidn?: string | null;
        classroom?: string | null;
        program?: string | null;
        academic_title?: string | null;
        photo_url?: string | null;
    };
}>();

const profileForm = useForm({
    name: props.profile.name,
    phone: props.profile.phone ?? '',
    photo: null as File | null,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const dashboardUrl = computed(() => {
    if (props.profile.role === 'admin') return '/admin/dashboard';
    if (props.profile.role === 'lecturer') return '/lecturer/dashboard';
    return '/student/dashboard';
});

function onPhoto(event: Event) {
    const input = event.target as HTMLInputElement;
    profileForm.photo = input.files?.[0] ?? null;
}

function submitProfile() {
    const forceFormData = profileForm.photo instanceof File;

    profileForm.transform((data) => ({ ...data, _method: 'patch' }))
        .post('/profile', { forceFormData, preserveScroll: true, onSuccess: () => profileForm.reset('photo') });
}

function submitPassword() {
    passwordForm.put('/profile/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}
</script>

<template>
    <Head title="Profile" />
    <DashboardLayout title="Profile">
        <Link :href="dashboardUrl" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to dashboard
        </Link>

        <div class="mt-4">
            <PageHeader eyebrow="Account" title="Your profile" subtitle="Update your display name, contact details, photo and password." />
        </div>

        <div class="mt-6 grid gap-5 xl:grid-cols-[1.3fr_1fr]">
            <div class="space-y-5">
                <form class="card p-5" @submit.prevent="submitProfile">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><UserRound class="h-4 w-4 text-brand-600" /> Personal information</p>

                    <div class="mt-4 flex items-center gap-4">
                        <img v-if="profile.photo_url" :src="profile.photo_url" alt="" class="h-20 w-20 rounded-2xl object-cover ring-1 ring-slate-200" />
                        <span v-else class="grid h-20 w-20 place-items-center rounded-2xl bg-brand-50 text-xl font-bold text-brand-700 ring-1 ring-brand-100">
                            {{ profile.name.slice(0, 2).toUpperCase() }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <label class="label">Profile photo</label>
                            <input type="file" accept="image/*" class="block w-full text-xs text-ink-500 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700" @change="onPhoto" />
                            <p class="mt-1 text-[11px] text-ink-400">JPG or PNG, maximum 4 MB.</p>
                            <p v-if="profileForm.errors.photo" class="mt-1 text-xs text-rose-600">{{ profileForm.errors.photo }}</p>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="label">Full name</label>
                            <input v-model="profileForm.name" class="input" />
                            <p v-if="profileForm.errors.name" class="mt-1 text-xs text-rose-600">{{ profileForm.errors.name }}</p>
                        </div>
                        <div>
                            <label class="label">Campus e-mail</label>
                            <input :value="profile.email" class="input bg-slate-50 text-ink-500" disabled />
                            <p class="mt-1 text-[11px] text-ink-400">Contact an administrator to change your e-mail.</p>
                        </div>
                        <div>
                            <label class="label">Phone</label>
                            <input v-model="profileForm.phone" class="input" placeholder="08xxxxxxxxxx" />
                            <p v-if="profileForm.errors.phone" class="mt-1 text-xs text-rose-600">{{ profileForm.errors.phone }}</p>
                        </div>
                    </div>

                    <div class="mt-5 flex justify-end">
                        <button type="submit" class="btn-primary" :disabled="profileForm.processing">
                            <LoaderCircle v-if="profileForm.processing" class="h-4 w-4 animate-spin" />
                            <Save v-else class="h-4 w-4" />
                            Save profile
                        </button>
                    </div>
                </form>

                <form class="card p-5" @submit.prevent="submitPassword">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><KeyRound class="h-4 w-4 text-brand-600" /> Change password</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-3">
                            <label class="label">Current password</label>
                            <input v-model="passwordForm.current_password" type="password" autocomplete="current-password" class="input" />
                            <p v-if="passwordForm.errors.current_password" class="mt-1 text-xs text-rose-600">{{ passwordForm.errors.current_password }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">New password</label>
                            <input v-model="passwordForm.password" type="password" autocomplete="new-password" class="input" />
                            <p v-if="passwordForm.errors.password" class="mt-1 text-xs text-rose-600">{{ passwordForm.errors.password }}</p>
                        </div>
                        <div>
                            <label class="label">Confirm password</label>
                            <input v-model="passwordForm.password_confirmation" type="password" autocomplete="new-password" class="input" />
                        </div>
                    </div>
                    <div class="mt-5 flex justify-end">
                        <button type="submit" class="btn-primary" :disabled="passwordForm.processing">
                            <LoaderCircle v-if="passwordForm.processing" class="h-4 w-4 animate-spin" />
                            Update password
                        </button>
                    </div>
                </form>
            </div>

            <div class="space-y-5">
                <div class="rounded-2xl bg-gradient-to-br from-ink-950 via-ink-900 to-brand-950 p-5 text-white">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-brand-300">{{ profile.role_label }} account</p>
                    <p class="mt-2 text-lg font-bold">{{ profile.name }}</p>
                    <p class="text-xs text-white/50">{{ profile.email }}</p>
                    <div class="mt-4 space-y-2 text-[11px]">
                        <div v-if="profile.nim" class="flex items-center justify-between rounded-lg bg-white/[0.06] px-3 py-2">
                            <span class="text-white/45">NIM</span><span class="font-semibold">{{ profile.nim }}</span>
                        </div>
                        <div v-if="profile.nidn" class="flex items-center justify-between rounded-lg bg-white/[0.06] px-3 py-2">
                            <span class="text-white/45">NIDN</span><span class="font-semibold">{{ profile.nidn }}</span>
                        </div>
                        <div v-if="profile.academic_title" class="flex items-center justify-between rounded-lg bg-white/[0.06] px-3 py-2">
                            <span class="text-white/45">Title</span><span class="font-semibold">{{ profile.academic_title }}</span>
                        </div>
                        <div v-if="profile.program" class="flex items-center justify-between rounded-lg bg-white/[0.06] px-3 py-2">
                            <span class="text-white/45">Program</span><span class="text-right font-semibold">{{ profile.program }}</span>
                        </div>
                        <div v-if="profile.classroom" class="flex items-center justify-between rounded-lg bg-white/[0.06] px-3 py-2">
                            <span class="text-white/45">Class</span><span class="font-semibold">{{ profile.classroom }}</span>
                        </div>
                    </div>
                </div>

                <div class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><ShieldCheck class="h-4 w-4 text-brand-600" /> Account security</p>
                    <p class="mt-2 text-xs leading-relaxed text-ink-500">
                        Use a strong, unique password. Your role and academic identifiers are managed by campus administrators and cannot be changed here.
                    </p>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>
