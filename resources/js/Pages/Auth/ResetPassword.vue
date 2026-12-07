<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, LoaderCircle, LockKeyhole } from '@lucide/vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const props = defineProps<{ token: string; email: string }>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Choose a new password" />
    <AuthLayout title="Choose a new password" subtitle="Set a strong password for your campus account.">
        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <label class="label" for="email">Campus e-mail</label>
                <input id="email" v-model="form.email" type="email" class="input" autocomplete="email" />
                <p v-if="form.errors.email" class="mt-1.5 text-xs font-medium text-rose-600">{{ form.errors.email }}</p>
            </div>
            <div>
                <label class="label" for="password">New password</label>
                <input id="password" v-model="form.password" type="password" class="input" autocomplete="new-password" />
                <p v-if="form.errors.password" class="mt-1.5 text-xs font-medium text-rose-600">{{ form.errors.password }}</p>
            </div>
            <div>
                <label class="label" for="password_confirmation">Confirm new password</label>
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" class="input" autocomplete="new-password" />
            </div>
            <button type="submit" class="btn-primary w-full py-3" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                <LockKeyhole v-else class="h-4 w-4" />
                Reset password
            </button>
        </form>

        <Link href="/login" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to sign in
        </Link>
    </AuthLayout>
</template>
