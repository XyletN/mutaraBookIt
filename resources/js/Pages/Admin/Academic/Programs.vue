<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { BookOpen, GraduationCap, LoaderCircle, Pencil, Plus, Trash2, Users } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';

type Program = {
    id: number;
    code: string;
    name: string;
    degree_level: string;
    department?: string | null;
    description?: string | null;
    is_active: boolean;
    classes_count: number;
    courses_count: number;
    students_count: number;
    lecturers_count: number;
};

const props = defineProps<{ programs: Program[] }>();

const showModal = ref(false);
const editing = ref<Program | null>(null);

const form = useForm({
    code: '',
    name: '',
    degree_level: 'D3',
    department: '',
    description: '',
    is_active: true,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    showModal.value = true;
}

function openEdit(program: Program) {
    editing.value = program;
    form.clearErrors();
    form.code = program.code;
    form.name = program.name;
    form.degree_level = program.degree_level;
    form.department = program.department ?? '';
    form.description = program.description ?? '';
    form.is_active = program.is_active;
    showModal.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/admin/academic/programs/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (showModal.value = false),
        });
        return;
    }

    form.post('/admin/academic/programs', {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            form.reset();
        },
    });
}

function remove(program: Program) {
    if (window.confirm(`Delete the study program "${program.name}"?`)) {
        router.delete(`/admin/academic/programs/${program.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Study programs" />
    <DashboardLayout title="Study programs">
        <PageHeader
            eyebrow="Academic"
            title="Study programs"
            subtitle="Manage degree programs that group classes, courses, lecturers and students."
        >
            <template #actions>
                <button type="button" class="btn-primary" @click="openCreate"><Plus class="h-4 w-4" /> New program</button>
            </template>
        </PageHeader>

        <div v-if="programs.length" class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div v-for="program in programs" :key="program.id" class="card flex flex-col p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-ink-900">{{ program.name }}</p>
                        <p class="text-[11px] text-ink-500">{{ program.code }} · {{ program.degree_level }}</p>
                    </div>
                    <span class="badge" :class="program.is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200' : 'bg-slate-100 text-slate-500'">
                        {{ program.is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <p v-if="program.department" class="mt-2 text-[11px] text-ink-500">{{ program.department }}</p>
                <p v-if="program.description" class="mt-2 line-clamp-2 text-xs leading-relaxed text-ink-500">{{ program.description }}</p>

                <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-lg bg-slate-50 py-2 ring-1 ring-slate-100">
                        <p class="text-sm font-bold text-ink-900">{{ program.classes_count }}</p>
                        <p class="text-[9px] uppercase tracking-wide text-ink-400">Classes</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 py-2 ring-1 ring-slate-100">
                        <p class="text-sm font-bold text-ink-900">{{ program.courses_count }}</p>
                        <p class="text-[9px] uppercase tracking-wide text-ink-400">Courses</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 py-2 ring-1 ring-slate-100">
                        <p class="text-sm font-bold text-ink-900">{{ program.students_count }}</p>
                        <p class="text-[9px] uppercase tracking-wide text-ink-400">Students</p>
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                    <span class="inline-flex items-center gap-1.5 text-[11px] text-ink-400"><Users class="h-3.5 w-3.5" /> {{ program.lecturers_count }} lecturers</span>
                    <div class="flex items-center gap-2">
                        <button type="button" class="text-xs font-semibold text-brand-700 hover:underline" @click="openEdit(program)"><Pencil class="mr-0.5 inline h-3 w-3" />Edit</button>
                        <button type="button" class="text-xs font-semibold text-rose-600 hover:underline" @click="remove(program)"><Trash2 class="mr-0.5 inline h-3 w-3" />Delete</button>
                    </div>
                </div>
            </div>
        </div>

        <EmptyState v-else class="mt-6" :icon="BookOpen" title="No study programs yet" description="Create your first study program to start organising classes and courses.">
            <button type="button" class="btn-primary btn-sm" @click="openCreate"><Plus class="h-3.5 w-3.5" /> New program</button>
        </EmptyState>

        <Modal :show="showModal" :title="editing ? 'Edit study program' : 'New study program'" max-width="lg" @close="showModal = false">
            <form id="program-form" class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Code</label>
                        <input v-model="form.code" class="input uppercase" placeholder="e.g. TI" />
                        <p v-if="form.errors.code" class="mt-1 text-xs text-rose-600">{{ form.errors.code }}</p>
                    </div>
                    <div>
                        <label class="label">Degree level</label>
                        <select v-model="form.degree_level" class="input">
                            <option value="D3">D3</option>
                            <option value="D4">D4</option>
                            <option value="S1">S1</option>
                            <option value="S2">S2</option>
                        </select>
                        <p v-if="form.errors.degree_level" class="mt-1 text-xs text-rose-600">{{ form.errors.degree_level }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Name</label>
                        <input v-model="form.name" class="input" placeholder="e.g. Informatics Engineering" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Department</label>
                        <input v-model="form.department" class="input" placeholder="e.g. Computing" />
                        <p v-if="form.errors.department" class="mt-1 text-xs text-rose-600">{{ form.errors.department }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Description</label>
                        <textarea v-model="form.description" rows="3" class="input"></textarea>
                        <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs font-medium text-ink-700">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                    Program is active
                </label>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="showModal = false">Cancel</button>
                <button type="submit" form="program-form" class="btn-primary" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    <GraduationCap v-else class="h-4 w-4" />
                    {{ editing ? 'Save changes' : 'Create program' }}
                </button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
