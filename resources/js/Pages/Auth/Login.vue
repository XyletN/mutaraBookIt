<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Eye, EyeOff, LoaderCircle, LogIn } from '@lucide/vue';
import { computed, ref } from 'vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import type { SharedProps } from '@/types';

defineProps<{ status?: string | null }>();

const page = usePage<SharedProps>();
const campusName = computed(() => page.props.app.campus_name);
const showPassword = ref(false);
const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Sign in" />
    <AuthLayout title="Welcome back" subtitle="Sign in with your campus account to reserve spaces, check in to rooms and follow your schedule.">
        <div v-if="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            {{ status }}
        </div>

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <label class="label" for="email">Campus e-mail</label>
                <input id="email" v-model="form.email" type="email" class="input" placeholder="name@campus.ac.id" autocomplete="username" autofocus />
                <p v-if="form.errors.email" class="mt-1.5 text-xs font-medium text-rose-600">{{ form.errors.email }}</p>
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label class="label" for="password">Password</label>
                    <Link href="/forgot-password" class="mb-1.5 text-[11px] font-semibold text-brand-700 hover:underline">Forgot password?</Link>
                </div>
                <div class="relative">
                    <input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        class="input pr-11"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                    />
                    <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-400 hover:text-ink-700" @click="showPassword = !showPassword">
                        <EyeOff v-if="showPassword" class="h-4.5 w-4.5" />
                        <Eye v-else class="h-4.5 w-4.5" />
                    </button>
                </div>
                <p v-if="form.errors.password" class="mt-1.5 text-xs font-medium text-rose-600">{{ form.errors.password }}</p>
            </div>

            <label class="flex items-center gap-2.5 text-sm text-ink-600">
                <input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                Keep me signed in on this device
            </label>

            <button type="submit" class="btn-primary w-full py-3" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                <LogIn v-else class="h-4 w-4" />
                Sign in
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-ink-500">
            New to {{ campusName }}?
            <Link href="/register" class="link">Create a campus account</Link>
        </p>
    </AuthLayout>
</template>
