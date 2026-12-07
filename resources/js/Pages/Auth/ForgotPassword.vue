<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, LoaderCircle, Mail } from '@lucide/vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineProps<{ status?: string | null }>();

const form = useForm({ email: '' });

function submit() {
    form.post('/forgot-password');
}
</script>

<template>
    <Head title="Reset password" />
    <AuthLayout title="Reset your password" subtitle="Enter your campus e-mail address and we will send a secure password reset link.">
        <div v-if="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            {{ status }}
        </div>

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <label class="label" for="email">Campus e-mail</label>
                <div class="relative">
                    <Mail class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                    <input id="email" v-model="form.email" type="email" class="input pl-10" placeholder="name@campus.ac.id" autocomplete="email" autofocus />
                </div>
                <p v-if="form.errors.email" class="mt-1.5 text-xs font-medium text-rose-600">{{ form.errors.email }}</p>
            </div>

            <button type="submit" class="btn-primary w-full py-3" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                <Mail v-else class="h-4 w-4" />
                Send reset link
            </button>
        </form>

        <Link href="/login" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to sign in
        </Link>
    </AuthLayout>
</template>
