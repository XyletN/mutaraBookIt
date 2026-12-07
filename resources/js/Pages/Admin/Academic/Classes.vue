<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { GraduationCap, LoaderCircle, Pencil, Plus, Trash2, UsersRound } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';

type Classroom = {
    id: number;
    name: string;
    code: string;
    study_program_id: number;
    program?: string | null;
    academic_year_id?: number | null;
    academic_year?: string | null;
    semester: number;
    cohort_year?: number | null;
    capacity?: number | null;
    homeroom_lecturer_id?: number | null;
    homeroom_lecturer?: string | null;
    students_count: number;
    is_active: boolean;
};

const props = defineProps<{
    classes: Classroom[];
    programs: Array<{ id: number; code: string; name: string }>;
    years: Array<{ id: number; name: string; is_active: boolean }>;
    lecturers: Array<{ id: number; name: string }>;
}>();

const showModal = ref(false);
const editing = ref<Classroom | null>(null);

const form = useForm({
    study_program_id: '' as number | string,
    academic_year_id: '' as number | string,
    name: '',
    code: '',
    semester: 1,
    cohort_year: new Date().getFullYear(),
    capacity: 30,
    homeroom_lecturer_id: '' as number | string,
    is_active: true,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.semester = 1;
    form.cohort_year = new Date().getFullYear();
    form.capacity = 30;
    form.is_active = true;
    showModal.value = true;
}

function openEdit(classroom: Classroom) {
    editing.value = classroom;
    form.clearErrors();
    form.study_program_id = classroom.study_program_id;
    form.academic_year_id = classroom.academic_year_id ?? '';
    form.name = classroom.name;
    form.code = classroom.code;
    form.semester = classroom.semester;
    form.cohort_year = classroom.cohort_year ?? new Date().getFullYear();
    form.capacity = classroom.capacity ?? 30;
    form.homeroom_lecturer_id = classroom.homeroom_lecturer_id ?? '';
    form.is_active = classroom.is_active;
    showModal.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/admin/academic/classes/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (showModal.value = false),
        });
        return;
    }

    form.post('/admin/academic/classes', {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            form.reset();
        },
    });
}

function remove(classroom: Classroom) {
    if (window.confirm(`Delete the class "${classroom.name}"?`)) {
        router.delete(`/admin/academic/classes/${classroom.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Classes" />
    <DashboardLayout title="Classes">
        <PageHeader
            eyebrow="Academic"
            title="Classes"
            subtitle="Student cohorts used for group booking. Students must share a class to create a group request together."
        >
            <template #actions>
                <button type="button" class="btn-primary" @click="openCreate"><Plus class="h-4 w-4" /> New class</button>
            </template>
        </PageHeader>

        <div v-if="classes.length" class="mt-6">
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Program</th>
                            <th>Academic year</th>
                            <th>Semester</th>
                            <th>Cohort</th>
                            <th>Students</th>
                            <th>Homeroom</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <tr v-for="classroom in classes" :key="classroom.id">
                            <td class="text-xs font-semibold text-ink-800">{{ classroom.name }}<span class="block text-[10px] font-normal text-ink-400">{{ classroom.code }}</span></td>
                            <td class="text-xs">{{ classroom.program || '—' }}</td>
                            <td class="text-xs">{{ classroom.academic_year || '—' }}</td>
                            <td class="text-xs">{{ classroom.semester }}</td>
                            <td class="text-xs">{{ classroom.cohort_year || '—' }}</td>
                            <td class="text-xs">{{ classroom.students_count }} / {{ classroom.capacity || '—' }}</td>
                            <td class="text-xs">{{ classroom.homeroom_lecturer || '—' }}</td>
                            <td>
                                <span class="badge" :class="classroom.is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200' : 'bg-slate-100 text-slate-500'">
                                    {{ classroom.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" class="text-xs font-semibold text-brand-700 hover:underline" @click="openEdit(classroom)"><Pencil class="mr-0.5 inline h-3 w-3" />Edit</button>
                                    <button type="button" class="text-xs font-semibold text-rose-600 hover:underline" @click="remove(classroom)"><Trash2 class="mr-0.5 inline h-3 w-3" />Delete</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else class="mt-6" :icon="UsersRound" title="No classes yet" description="Create a class so students can be assigned and group bookings can be formed.">
            <button type="button" class="btn-primary btn-sm" @click="openCreate"><Plus class="h-3.5 w-3.5" /> New class</button>
        </EmptyState>

        <Modal :show="showModal" :title="editing ? 'Edit class' : 'New class'" max-width="2xl" @close="showModal = false">
            <form id="class-form" class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Study program</label>
                        <select v-model="form.study_program_id" class="input">
                            <option value="" disabled>Select program</option>
                            <option v-for="program in programs" :key="program.id" :value="program.id">{{ program.name }} ({{ program.code }})</option>
                        </select>
                        <p v-if="form.errors.study_program_id" class="mt-1 text-xs text-rose-600">{{ form.errors.study_program_id }}</p>
                    </div>
                    <div>
                        <label class="label">Academic year</label>
                        <select v-model="form.academic_year_id" class="input">
                            <option value="">Not set</option>
                            <option v-for="year in years" :key="year.id" :value="year.id">{{ year.name }}{{ year.is_active ? ' · active' : '' }}</option>
                        </select>
                        <p v-if="form.errors.academic_year_id" class="mt-1 text-xs text-rose-600">{{ form.errors.academic_year_id }}</p>
                    </div>
                    <div>
                        <label class="label">Class name</label>
                        <input v-model="form.name" class="input" placeholder="e.g. TI-1A" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="label">Code</label>
                        <input v-model="form.code" class="input uppercase" placeholder="e.g. TI1A-2026" />
                        <p v-if="form.errors.code" class="mt-1 text-xs text-rose-600">{{ form.errors.code }}</p>
                    </div>
                    <div>
                        <label class="label">Semester</label>
                        <input v-model.number="form.semester" type="number" min="1" max="14" class="input" />
                        <p v-if="form.errors.semester" class="mt-1 text-xs text-rose-600">{{ form.errors.semester }}</p>
                    </div>
                    <div>
                        <label class="label">Cohort year</label>
                        <input v-model.number="form.cohort_year" type="number" min="2000" max="2100" class="input" />
                        <p v-if="form.errors.cohort_year" class="mt-1 text-xs text-rose-600">{{ form.errors.cohort_year }}</p>
                    </div>
                    <div>
                        <label class="label">Capacity</label>
                        <input v-model.number="form.capacity" type="number" min="1" max="500" class="input" />
                        <p v-if="form.errors.capacity" class="mt-1 text-xs text-rose-600">{{ form.errors.capacity }}</p>
                    </div>
                    <div>
                        <label class="label">Homeroom lecturer</label>
                        <select v-model="form.homeroom_lecturer_id" class="input">
                            <option value="">Not assigned</option>
                            <option v-for="lecturer in lecturers" :key="lecturer.id" :value="lecturer.id">{{ lecturer.name }}</option>
                        </select>
                        <p v-if="form.errors.homeroom_lecturer_id" class="mt-1 text-xs text-rose-600">{{ form.errors.homeroom_lecturer_id }}</p>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs font-medium text-ink-700">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                    Class is active
                </label>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="showModal = false">Cancel</button>
                <button type="submit" form="class-form" class="btn-primary" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    <GraduationCap v-else class="h-4 w-4" />
                    {{ editing ? 'Save changes' : 'Create class' }}
                </button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
