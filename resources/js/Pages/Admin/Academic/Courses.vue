<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { BookOpen, LoaderCircle, Pencil, Plus, Trash2 } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';

type Course = {
    id: number;
    code: string;
    name: string;
    study_program_id: number;
    program?: string | null;
    credits: number;
    semester?: number | null;
    description?: string | null;
    is_active: boolean;
    bookings_count: number;
    lecturers: Array<{ id: number; name: string }>;
    lecturer_ids: number[];
};

const props = defineProps<{
    courses: Course[];
    programs: Array<{ id: number; code: string; name: string }>;
    lecturers: Array<{ id: number; name: string }>;
}>();

const showModal = ref(false);
const editing = ref<Course | null>(null);

const form = useForm({
    study_program_id: '' as number | string,
    code: '',
    name: '',
    credits: 3,
    semester: 1,
    description: '',
    is_active: true,
    lecturer_ids: [] as number[],
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.credits = 3;
    form.semester = 1;
    form.is_active = true;
    form.lecturer_ids = [];
    showModal.value = true;
}

function openEdit(course: Course) {
    editing.value = course;
    form.clearErrors();
    form.study_program_id = course.study_program_id;
    form.code = course.code;
    form.name = course.name;
    form.credits = course.credits;
    form.semester = course.semester ?? 1;
    form.description = course.description ?? '';
    form.is_active = course.is_active;
    form.lecturer_ids = [...course.lecturer_ids];
    showModal.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/admin/academic/courses/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (showModal.value = false),
        });
        return;
    }

    form.post('/admin/academic/courses', {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            form.reset();
        },
    });
}

function remove(course: Course) {
    if (window.confirm(`Delete the course "${course.name}"?`)) {
        router.delete(`/admin/academic/courses/${course.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Courses" />
    <DashboardLayout title="Courses">
        <PageHeader
            eyebrow="Academic"
            title="Courses"
            subtitle="Courses are attached to reservations. Assign the lecturers who may book rooms for each course."
        >
            <template #actions>
                <button type="button" class="btn-primary" @click="openCreate"><Plus class="h-4 w-4" /> New course</button>
            </template>
        </PageHeader>

        <div v-if="courses.length" class="mt-6">
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Program</th>
                            <th>Credits</th>
                            <th>Semester</th>
                            <th>Lecturers</th>
                            <th>Bookings</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <tr v-for="course in courses" :key="course.id">
                            <td class="text-xs font-semibold text-ink-800">{{ course.name }}<span class="block text-[10px] font-normal text-ink-400">{{ course.code }}</span></td>
                            <td class="text-xs">{{ course.program || '—' }}</td>
                            <td class="text-xs">{{ course.credits }}</td>
                            <td class="text-xs">{{ course.semester || '—' }}</td>
                            <td class="text-xs">
                                <span v-if="course.lecturers.length">{{ course.lecturers.map((lecturer) => lecturer.name).join(', ') }}</span>
                                <span v-else class="text-ink-400">Unassigned</span>
                            </td>
                            <td class="text-xs">{{ course.bookings_count }}</td>
                            <td>
                                <span class="badge" :class="course.is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200' : 'bg-slate-100 text-slate-500'">
                                    {{ course.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" class="text-xs font-semibold text-brand-700 hover:underline" @click="openEdit(course)"><Pencil class="mr-0.5 inline h-3 w-3" />Edit</button>
                                    <button type="button" class="text-xs font-semibold text-rose-600 hover:underline" @click="remove(course)"><Trash2 class="mr-0.5 inline h-3 w-3" />Delete</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else class="mt-6" :icon="BookOpen" title="No courses yet" description="Create courses so lecturers can attach them to room reservations.">
            <button type="button" class="btn-primary btn-sm" @click="openCreate"><Plus class="h-3.5 w-3.5" /> New course</button>
        </EmptyState>

        <Modal :show="showModal" :title="editing ? 'Edit course' : 'New course'" max-width="2xl" @close="showModal = false">
            <form id="course-form" class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label">Study program</label>
                        <select v-model="form.study_program_id" class="input">
                            <option value="" disabled>Select program</option>
                            <option v-for="program in programs" :key="program.id" :value="program.id">{{ program.name }} ({{ program.code }})</option>
                        </select>
                        <p v-if="form.errors.study_program_id" class="mt-1 text-xs text-rose-600">{{ form.errors.study_program_id }}</p>
                    </div>
                    <div>
                        <label class="label">Code</label>
                        <input v-model="form.code" class="input uppercase" placeholder="e.g. IF101" />
                        <p v-if="form.errors.code" class="mt-1 text-xs text-rose-600">{{ form.errors.code }}</p>
                    </div>
                    <div>
                        <label class="label">Credits</label>
                        <input v-model.number="form.credits" type="number" min="1" max="12" class="input" />
                        <p v-if="form.errors.credits" class="mt-1 text-xs text-rose-600">{{ form.errors.credits }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Course name</label>
                        <input v-model="form.name" class="input" placeholder="e.g. Web Programming" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="label">Semester</label>
                        <input v-model.number="form.semester" type="number" min="1" max="14" class="input" />
                        <p v-if="form.errors.semester" class="mt-1 text-xs text-rose-600">{{ form.errors.semester }}</p>
                    </div>
                    <div>
                        <label class="label">Lecturers</label>
                        <select v-model="form.lecturer_ids" multiple class="input h-28">
                            <option v-for="lecturer in lecturers" :key="lecturer.id" :value="lecturer.id">{{ lecturer.name }}</option>
                        </select>
                        <p class="mt-1 text-[11px] text-ink-400">Hold Ctrl/Cmd to select multiple.</p>
                        <p v-if="form.errors.lecturer_ids" class="mt-1 text-xs text-rose-600">{{ form.errors.lecturer_ids }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Description</label>
                        <textarea v-model="form.description" rows="3" class="input"></textarea>
                        <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs font-medium text-ink-700">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                    Course is active
                </label>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="showModal = false">Cancel</button>
                <button type="submit" form="course-form" class="btn-primary" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    <BookOpen v-else class="h-4 w-4" />
                    {{ editing ? 'Save changes' : 'Create course' }}
                </button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
