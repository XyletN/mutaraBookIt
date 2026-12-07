<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, GraduationCap, LoaderCircle, UserPlus, UsersRound } from '@lucide/vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const props = defineProps<{
    studyPrograms: Array<{ id: number; code: string; name: string; degree_level: string }>;
    classes: Array<{ id: number; study_program_id: number; name: string; code: string; semester: number; cohort_year: number; study_program?: { code: string; name: string } }>;
    emailDomains: { student: string[]; lecturer: string[] };
}>();

const showPassword = ref(false);

const form = useForm({
    role: 'student' as 'student' | 'lecturer',
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    study_program_id: '' as number | '',
    class_id: '' as number | '',
    identifier: '',
    academic_title: '',
    phone: '',
    terms: false,
});

const filteredClasses = computed(() => props.classes.filter((item) => item.study_program_id === Number(form.study_program_id)));
const domainHint = computed(() => (form.role === 'student' ? props.emailDomains.student : props.emailDomains.lecturer).join(', '));

function setRole(role: 'student' | 'lecturer') {
    form.role = role;
    form.class_id = '';
    form.identifier = '';
    form.academic_title = '';
}

function submit() {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Create account" />
    <AuthLayout title="Create your campus account" subtitle="Lecturers and students register with an official campus e-mail address. Your role determines how reservations work.">
        <div class="grid grid-cols-2 gap-2 rounded-2xl bg-slate-100 p-1.5">
            <button
                type="button"
                class="flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold transition"
                :class="form.role === 'student' ? 'bg-white text-brand-800 shadow-sm' : 'text-ink-500 hover:text-ink-800'"
                @click="setRole('student')"
            >
                <GraduationCap class="h-4 w-4" /> Student
            </button>
            <button
                type="button"
                class="flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold transition"
                :class="form.role === 'lecturer' ? 'bg-white text-brand-800 shadow-sm' : 'text-ink-500 hover:text-ink-800'"
                @click="setRole('lecturer')"
            >
                <UsersRound class="h-4 w-4" /> Lecturer
            </button>
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="name">Full name</label>
                    <input id="name" v-model="form.name" class="input" placeholder="Your full name" autocomplete="name" />
                    <p v-if="form.errors.name" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.name }}</p>
                </div>

                <div class="sm:col-span-2">
                    <label class="label" for="email">Official campus e-mail</label>
                    <input id="email" v-model="form.email" type="email" class="input" placeholder="name@campus.ac.id" autocomplete="email" />
                    <p class="mt-1 text-[11px] text-ink-400">Allowed: {{ domainHint }}</p>
                    <p v-if="form.errors.email" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="label" for="study_program">Study program</label>
                    <select id="study_program" v-model="form.study_program_id" class="input" @change="form.class_id = ''">
                        <option value="" disabled>Select program</option>
                        <option v-for="program in studyPrograms" :key="program.id" :value="program.id">
                            {{ program.name }} ({{ program.code }})
                        </option>
                    </select>
                    <p v-if="form.errors.study_program_id" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.study_program_id }}</p>
                </div>

                <div v-if="form.role === 'student'">
                    <label class="label" for="class_id">Class</label>
                    <select id="class_id" v-model="form.class_id" class="input" :disabled="!form.study_program_id">
                        <option value="" disabled>Select class</option>
                        <option v-for="item in filteredClasses" :key="item.id" :value="item.id">
                            {{ item.name }} · semester {{ item.semester }}
                        </option>
                    </select>
                    <p v-if="form.errors.class_id" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.class_id }}</p>
                </div>

                <div v-else>
                    <label class="label" for="academic_title">Academic title</label>
                    <input id="academic_title" v-model="form.academic_title" class="input" placeholder="e.g. Dr., M.Kom." />
                    <p v-if="form.errors.academic_title" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.academic_title }}</p>
                </div>

                <div>
                    <label class="label" for="identifier">{{ form.role === 'student' ? 'NIM (optional)' : 'NIDN (optional)' }}</label>
                    <input id="identifier" v-model="form.identifier" class="input" :placeholder="form.role === 'student' ? 'Student number' : 'Lecturer number'" />
                    <p v-if="form.errors.identifier" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.identifier }}</p>
                </div>

                <div>
                    <label class="label" for="phone">Phone (optional)</label>
                    <input id="phone" v-model="form.phone" class="input" placeholder="08xxxxxxxxxx" />
                    <p v-if="form.errors.phone" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.phone }}</p>
                </div>

                <div>
                    <label class="label" for="password">Password</label>
                    <div class="relative">
                        <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" class="input pr-10" placeholder="Min. 8 characters" autocomplete="new-password" />
                        <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-400" @click="showPassword = !showPassword">
                            <EyeOff v-if="showPassword" class="h-4 w-4" />
                            <Eye v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <p v-if="form.errors.password" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.password }}</p>
                </div>

                <div>
                    <label class="label" for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" v-model="form.password_confirmation" :type="showPassword ? 'text' : 'password'" class="input" placeholder="Repeat password" autocomplete="new-password" />
                </div>
            </div>

            <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50/60 p-3 text-xs leading-relaxed text-ink-600">
                <input v-model="form.terms" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                <span>
                    I agree to follow the campus room usage policy, arrive within the check-in window and cancel reservations I no longer need.
                </span>
            </label>
            <p v-if="form.errors.terms" class="text-xs font-medium text-rose-600">{{ form.errors.terms }}</p>

            <button type="submit" class="btn-primary w-full py-3" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                <UserPlus v-else class="h-4 w-4" />
                Create account
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-ink-500">
            Already registered?
            <Link href="/login" class="link">Sign in</Link>
        </p>
    </AuthLayout>
</template>
