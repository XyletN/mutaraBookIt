<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarClock, LoaderCircle, Pencil, Plus, Trash2 } from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';

type Year = {
    id: number;
    name: string;
    start_date?: string | null;
    end_date?: string | null;
    is_active: boolean;
    classes_count: number;
};

defineProps<{ years: Year[] }>();

const showModal = ref(false);
const editing = ref<Year | null>(null);

const form = useForm({
    name: '',
    start_date: '',
    end_date: '',
    is_active: false,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
}

function openEdit(year: Year) {
    editing.value = year;
    form.clearErrors();
    form.name = year.name;
    form.start_date = year.start_date ?? '';
    form.end_date = year.end_date ?? '';
    form.is_active = year.is_active;
    showModal.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/admin/academic/years/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (showModal.value = false),
        });
        return;
    }

    form.post('/admin/academic/years', {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            form.reset();
        },
    });
}

function remove(year: Year) {
    if (window.confirm(`Delete academic year "${year.name}"?`)) {
        router.delete(`/admin/academic/years/${year.id}`, { preserveScroll: true });
    }
}

function range(year: Year): string {
    if (!year.start_date && !year.end_date) return 'No date range';
    return `${year.start_date ?? '—'} → ${year.end_date ?? '—'}`;
}
</script>

<template>
    <Head title="Academic years" />
    <DashboardLayout title="Academic years">
        <PageHeader
            eyebrow="Academic"
            title="Academic years"
            subtitle="Define the active academic year used by classes. Only one year is active at a time."
        >
            <template #actions>
                <button type="button" class="btn-primary" @click="openCreate"><Plus class="h-4 w-4" /> New academic year</button>
            </template>
        </PageHeader>

        <div v-if="years.length" class="mt-6 space-y-3">
            <div v-for="year in years" :key="year.id" class="card flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><CalendarClock class="h-5 w-5" /></span>
                    <div>
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-bold text-ink-900">{{ year.name }}</p>
                            <span v-if="year.is_active" class="badge bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200">Active</span>
                        </div>
                        <p class="text-[11px] text-ink-500">{{ range(year) }} · {{ year.classes_count }} classes</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" class="btn-secondary btn-sm" @click="openEdit(year)"><Pencil class="h-3.5 w-3.5" /> Edit</button>
                    <button type="button" class="btn-secondary btn-sm text-rose-600" @click="remove(year)"><Trash2 class="h-3.5 w-3.5" /> Delete</button>
                </div>
            </div>
        </div>

        <EmptyState v-else class="mt-6" :icon="CalendarClock" title="No academic years yet" description="Create an academic year before creating classes.">
            <button type="button" class="btn-primary btn-sm" @click="openCreate"><Plus class="h-3.5 w-3.5" /> New academic year</button>
        </EmptyState>

        <Modal :show="showModal" :title="editing ? 'Edit academic year' : 'New academic year'" max-width="lg" @close="showModal = false">
            <form id="year-form" class="space-y-4" @submit.prevent="submit">
                <div>
                    <label class="label">Name</label>
                    <input v-model="form.name" class="input" placeholder="e.g. 2026/2027" />
                    <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Start date</label>
                        <input v-model="form.start_date" type="date" class="input" />
                        <p v-if="form.errors.start_date" class="mt-1 text-xs text-rose-600">{{ form.errors.start_date }}</p>
                    </div>
                    <div>
                        <label class="label">End date</label>
                        <input v-model="form.end_date" type="date" class="input" />
                        <p v-if="form.errors.end_date" class="mt-1 text-xs text-rose-600">{{ form.errors.end_date }}</p>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs font-medium text-ink-700">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                    Set as the active academic year
                </label>
                <p class="text-[11px] text-ink-400">Activating this year deactivates the others.</p>
            </form>
            <template #footer>
                <button type="button" class="btn-secondary" @click="showModal = false">Cancel</button>
                <button type="submit" form="year-form" class="btn-primary" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ editing ? 'Save changes' : 'Create year' }}
                </button>
            </template>
        </Modal>
    </DashboardLayout>
</template>
