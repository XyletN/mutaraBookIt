<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, LoaderCircle, Save, ShieldCheck } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';

const props = defineProps<{
    user: null | {
        id: number;
        name: string;
        email: string;
        role: string;
        phone?: string | null;
        is_active: boolean;
        email_verified: boolean;
        study_program_id?: number | null;
        class_id?: number | null;
        identifier?: string | null;
        academic_title?: string | null;
        office?: string | null;
        photo_url?: string | null;
    };
    role: string;
    options: {
        programs: Array<{ id: number; code: string; name: string }>;
        classes: Array<{ id: number; study_program_id: number; name: string; code: string; studyProgram?: { code: string; name: string } }>;
    };
}>();

const isEdit = computed(() => Boolean(props.user));
const role = computed(() => props.user?.role ?? props.role);
const isStudent = computed(() => role.value === 'student');

const form = useForm({
    role: role.value,
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    phone: props.user?.phone ?? '',
    is_active: props.user?.is_active ?? true,
    email_verified: props.user?.email_verified ?? true,
    study_program_id: (props.user?.study_program_id ?? '') as number | string,
    class_id: (props.user?.class_id ?? '') as number | string,
    identifier: props.user?.identifier ?? '',
    academic_title: props.user?.academic_title ?? '',
    office: props.user?.office ?? '',
    password: '',
    password_confirmation: '',
    photo: null as File | null,
});

const classes = computed(() => {
    if (!form.study_program_id) return props.options.classes;
    return props.options.classes.filter((item) => item.study_program_id === Number(form.study_program_id));
});

function onPhoto(event: Event) {
    const input = event.target as HTMLInputElement;
    form.photo = input.files?.[0] ?? null;
}

function submit() {
    const forceFormData = form.photo instanceof File;

    if (props.user) {
        form.transform((data) => ({ ...data, _method: 'put' }))
            .post(`/admin/users/${props.user.id}`, { forceFormData, preserveScroll: true });
        return;
    }

    form.post('/admin/users', { forceFormData, preserveScroll: true });
}
</script>

<template>
    <Head :title="isEdit ? 'Edit user' : 'Create user'" />
    <DashboardLayout title="Users">
        <Link href="/admin/users" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-brand-700">
            <ArrowLeft class="h-4 w-4" /> Back to users
        </Link>

        <div class="mt-4">
            <PageHeader
                eyebrow="People"
                :title="isEdit ? 'Edit account' : 'Create a new account'"
                :subtitle="isEdit ? 'Update account details, academic profile and access status.' : 'Administrators create lecturer and student accounts with verified campus e-mails.'"
            />
        </div>

        <form class="mt-6 grid gap-5 xl:grid-cols-[1.5fr_1fr]" @submit.prevent="submit">
            <div class="space-y-5">
                <section class="card p-5">
                    <p class="text-sm font-bold text-ink-900">Account information</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="label">Full name</label>
                            <input v-model="form.name" class="input" placeholder="Full legal name" />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">Campus e-mail</label>
                            <input v-model="form.email" type="email" class="input" placeholder="name@campus.ac.id" />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                        </div>
                        <div>
                            <label class="label">Phone</label>
                            <input v-model="form.phone" class="input" placeholder="08xxxxxxxxxx" />
                            <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600">{{ form.errors.phone }}</p>
                        </div>
                        <div>
                            <label class="label">{{ isStudent ? 'NIM' : 'NIDN' }}</label>
                            <input v-model="form.identifier" class="input" :placeholder="isStudent ? 'Student number' : 'Lecturer number'" />
                            <p v-if="form.errors.identifier" class="mt-1 text-xs text-rose-600">{{ form.errors.identifier }}</p>
                        </div>
                    </div>
                </section>

                <section class="card p-5">
                    <p class="text-sm font-bold text-ink-900">Academic profile</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Study program</label>
                            <select v-model="form.study_program_id" class="input" @change="form.class_id = ''">
                                <option value="" disabled>Select program</option>
                                <option v-for="program in options.programs" :key="program.id" :value="program.id">{{ program.name }} ({{ program.code }})</option>
                            </select>
                            <p v-if="form.errors.study_program_id" class="mt-1 text-xs text-rose-600">{{ form.errors.study_program_id }}</p>
                        </div>
                        <div v-if="isStudent">
                            <label class="label">Class</label>
                            <select v-model="form.class_id" class="input">
                                <option value="" disabled>Select class</option>
                                <option v-for="item in classes" :key="item.id" :value="item.id">{{ item.name }} ({{ item.code }})</option>
                            </select>
                            <p v-if="form.errors.class_id" class="mt-1 text-xs text-rose-600">{{ form.errors.class_id }}</p>
                        </div>
                        <template v-else>
                            <div>
                                <label class="label">Academic title</label>
                                <input v-model="form.academic_title" class="input" placeholder="e.g. Dr., M.Kom." />
                                <p v-if="form.errors.academic_title" class="mt-1 text-xs text-rose-600">{{ form.errors.academic_title }}</p>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label">Office</label>
                                <input v-model="form.office" class="input" placeholder="Building and room" />
                                <p v-if="form.errors.office" class="mt-1 text-xs text-rose-600">{{ form.errors.office }}</p>
                            </div>
                        </template>
                    </div>
                </section>

                <section class="card p-5">
                    <p class="text-sm font-bold text-ink-900">{{ isEdit ? 'Change password' : 'Temporary password' }}</p>
                    <p class="mt-0.5 text-xs text-ink-500">{{ isEdit ? 'Leave blank to keep the current password.' : 'The user can change this after signing in.' }}</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Password</label>
                            <input v-model="form.password" type="password" class="input" autocomplete="new-password" />
                            <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                        </div>
                        <div>
                            <label class="label">Confirm password</label>
                            <input v-model="form.password_confirmation" type="password" class="input" autocomplete="new-password" />
                        </div>
                    </div>
                </section>
            </div>

            <div class="space-y-5">
                <section class="card p-5">
                    <p class="text-sm font-bold text-ink-900">Role</p>
                    <div class="mt-3 flex items-center gap-2 rounded-xl border border-brand-100 bg-brand-50/60 px-3.5 py-3">
                        <ShieldCheck class="h-5 w-5 text-brand-700" />
                        <div>
                            <p class="text-sm font-semibold text-brand-900">{{ role === 'lecturer' ? 'Lecturer' : 'Student' }}</p>
                            <p class="text-[11px] text-brand-700/70">{{ role === 'lecturer' ? 'Direct room booking and QR check-in' : 'Three-student group requests' }}</p>
                        </div>
                    </div>
                    <p class="mt-2 text-[11px] leading-relaxed text-ink-400">Roles are fixed after creation to keep audit trails and reservations consistent.</p>
                </section>

                <section class="card p-5">
                    <p class="text-sm font-bold text-ink-900">Access</p>
                    <div class="mt-3 space-y-3">
                        <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-3">
                            <span>
                                <span class="block text-sm font-semibold text-ink-800">Account active</span>
                                <span class="block text-[11px] text-ink-500">Inactive accounts cannot sign in.</span>
                            </span>
                            <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                        </label>
                        <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-3">
                            <span>
                                <span class="block text-sm font-semibold text-ink-800">E-mail verified</span>
                                <span class="block text-[11px] text-ink-500">Allow immediate booking access.</span>
                            </span>
                            <input v-model="form.email_verified" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                        </label>
                    </div>
                </section>

                <section class="card p-5">
                    <p class="text-sm font-bold text-ink-900">Photo</p>
                    <div class="mt-3 flex items-center gap-3">
                        <img v-if="user?.photo_url" :src="user.photo_url" alt="" class="h-14 w-14 rounded-xl object-cover ring-1 ring-slate-200" />
                        <span v-else class="grid h-14 w-14 place-items-center rounded-xl bg-slate-100 text-ink-400">{{ form.name.slice(0, 1) || '?' }}</span>
                        <input type="file" accept="image/*" class="block w-full text-xs text-ink-500 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700" @change="onPhoto" />
                    </div>
                    <p v-if="form.errors.photo" class="mt-1 text-xs text-rose-600">{{ form.errors.photo }}</p>
                </section>

                <div class="flex items-center justify-end gap-2">
                    <Link href="/admin/users" class="btn-secondary">Cancel</Link>
                    <button type="submit" class="btn-primary" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        <Save v-else class="h-4 w-4" />
                        {{ isEdit ? 'Save changes' : 'Create account' }}
                    </button>
                </div>
            </div>
        </form>
    </DashboardLayout>
</template>
