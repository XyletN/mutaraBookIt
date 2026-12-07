<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { LoaderCircle, LogOut, MailCheck, RefreshCw, ShieldCheck } from '@lucide/vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import type { SharedProps } from '@/types';

defineProps<{ status?: string | null }>();

const page = usePage<SharedProps>();
const sending = ref(false);
const user = computed(() => page.props.auth.user);

function resend() {
    sending.value = true;
    router.post('/email/verification-notification', {}, { onFinish: () => (sending.value = false) });
}

function logout() {
    router.post('/logout');
}
</script>

<template>
    <Head title="Verify your e-mail" />
    <AuthLayout title="Verify your campus e-mail" subtitle="One last step before you can start reserving rooms.">
        <div class="rounded-2xl border border-brand-100 bg-brand-50/60 p-5">
            <div class="grid h-12 w-12 place-items-center rounded-xl bg-white text-brand-700 shadow-sm ring-1 ring-brand-100">
                <MailCheck class="h-6 w-6" />
            </div>
            <p class="mt-4 text-sm font-semibold text-ink-900">We sent a verification link to</p>
            <p class="mt-0.5 break-all text-sm font-medium text-brand-800">{{ user?.email }}</p>
            <p class="mt-3 text-xs leading-relaxed text-ink-500">
                Open the link in that message to activate your account. The link is valid for 60 minutes. If it does not arrive, check your spam folder or resend it below.
            </p>
        </div>

        <div v-if="status === 'verification-link-sent'" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            A fresh verification link has been sent.
        </div>

        <div class="mt-6 flex flex-col gap-2 sm:flex-row">
            <button type="button" class="btn-primary flex-1" :disabled="sending" @click="resend">
                <LoaderCircle v-if="sending" class="h-4 w-4 animate-spin" />
                <RefreshCw v-else class="h-4 w-4" />
                Resend verification e-mail
            </button>
            <button type="button" class="btn-secondary" @click="logout">
                <LogOut class="h-4 w-4" /> Sign out
            </button>
        </div>

        <p class="mt-6 flex items-start gap-2 text-[11px] leading-relaxed text-ink-400">
            <ShieldCheck class="mt-0.5 h-3.5 w-3.5 shrink-0" />
            For security, bookings and check-ins are only available after your campus e-mail is verified.
        </p>

        <Link href="/" class="mt-4 inline-block text-xs font-semibold text-ink-500 hover:text-brand-700">Back to room directory</Link>
    </AuthLayout>
</template>
