<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    Building2,
    Clock,
    Cpu,
    FileText,
    ImageUp,
    LoaderCircle,
    Mail,
    Save,
    ShieldCheck,
    Sparkles,
    TimerReset,
    Trash2,
    UsersRound,
} from '@lucide/vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';

const props = defineProps<{
    settings: {
        branding: {
            name: string;
            short_name: string;
            tagline: string;
            logo_url: string | null;
        };
        content: {
            home_hero_badge: string;
            home_hero_subtitle: string;
            home_how_eyebrow: string;
            home_how_title: string;
            home_how_lecturer: string;
            home_how_student: string;
            group_booking_title: string;
            group_booking_steps: string;
            group_booking_note: string;
        };
        email_domains: { student: string; lecturer: string };
        rules: {
            student_confirmation_threshold: number;
            student_deadline_minutes: number;
            checkin_open_minutes: number;
            no_show_minutes: number;
            reminder_minutes: number;
            iot_trust_minutes: number;
            max_booking_hours: number;
            open_hour: number;
            close_hour: number;
        };
        iot: { enabled: boolean };
    };
}>();

const form = useForm({
    _method: 'put',
    campus_name: props.settings.branding.name,
    campus_short_name: props.settings.branding.short_name,
    campus_tagline: props.settings.branding.tagline,
    logo: null as File | null,
    remove_logo: false,
    home_hero_badge: props.settings.content.home_hero_badge,
    home_hero_subtitle: props.settings.content.home_hero_subtitle,
    home_how_eyebrow: props.settings.content.home_how_eyebrow,
    home_how_title: props.settings.content.home_how_title,
    home_how_lecturer: props.settings.content.home_how_lecturer,
    home_how_student: props.settings.content.home_how_student,
    group_booking_title: props.settings.content.group_booking_title,
    group_booking_steps: props.settings.content.group_booking_steps,
    group_booking_note: props.settings.content.group_booking_note,
    student_domains: props.settings.email_domains.student,
    lecturer_domains: props.settings.email_domains.lecturer,
    student_confirmation_threshold: props.settings.rules.student_confirmation_threshold,
    student_deadline_minutes: props.settings.rules.student_deadline_minutes,
    checkin_open_minutes: props.settings.rules.checkin_open_minutes,
    no_show_minutes: props.settings.rules.no_show_minutes,
    reminder_minutes: props.settings.rules.reminder_minutes,
    iot_trust_minutes: props.settings.rules.iot_trust_minutes,
    max_booking_hours: props.settings.rules.max_booking_hours,
    open_hour: props.settings.rules.open_hour,
    close_hour: props.settings.rules.close_hour,
    iot_enabled: props.settings.iot.enabled,
});

const logoInput = ref<HTMLInputElement | null>(null);
const logoPreview = ref<string | null>(props.settings.branding.logo_url);

watch(
    () => props.settings.branding.logo_url,
    (value) => {
        if (!form.logo) {
            logoPreview.value = value;
        }
    },
);

function chooseLogo() {
    logoInput.value?.click();
}

function onLogoChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    form.logo = file;
    form.remove_logo = false;

    if (file) {
        logoPreview.value = URL.createObjectURL(file);
    }
}

function clearLogo() {
    form.logo = null;
    form.remove_logo = true;
    logoPreview.value = null;

    if (logoInput.value) {
        logoInput.value.value = '';
    }
}

function submit() {
    form.post('/admin/settings', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.logo = null;
            form.remove_logo = false;
        },
    });
}

const campusHours = computed(() => `${String(form.open_hour).padStart(2, '0')}:00 – ${String(form.close_hour).padStart(2, '0')}:00`);
</script>

<template>
    <Head title="Settings" />
    <DashboardLayout title="Settings">
        <PageHeader
            eyebrow="System"
            title="System settings"
            subtitle="Manage the school identity, logo, public messaging, booking policy and IoT behaviour. Changes apply immediately."
        />

        <form class="mt-6 grid gap-5 xl:grid-cols-[1.5fr_1fr]" @submit.prevent="submit">
            <div class="space-y-5">
                <section class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><Building2 class="h-4 w-4 text-brand-600" /> School identity</p>
                    <p class="mt-0.5 text-xs text-ink-500">The school name is the primary brand. The tagline appears underneath it in the header and footer.</p>

                    <div class="mt-4 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-slate-50/60 p-4 sm:flex-row sm:items-center">
                        <div class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200">
                            <img v-if="logoPreview" :src="logoPreview" alt="School logo" class="h-full w-full object-contain p-2" />
                            <Building2 v-else class="h-8 w-8 text-brand-600" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-ink-800">School logo</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-ink-500">PNG, JPG or WebP up to 2 MB. A transparent square image works best.</p>
                            <div class="mt-2.5 flex flex-wrap gap-2">
                                <input ref="logoInput" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="onLogoChange" />
                                <button type="button" class="btn-secondary btn-sm" @click="chooseLogo">
                                    <ImageUp class="h-3.5 w-3.5" /> {{ logoPreview ? 'Replace logo' : 'Upload logo' }}
                                </button>
                                <button v-if="logoPreview" type="button" class="btn-ghost btn-sm text-rose-600" @click="clearLogo">
                                    <Trash2 class="h-3.5 w-3.5" /> Remove
                                </button>
                            </div>
                            <p v-if="form.errors.logo" class="mt-1.5 text-xs text-rose-600">{{ form.errors.logo }}</p>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">School name</label>
                            <input v-model="form.campus_name" class="input" placeholder="Lorem Ipsum" />
                            <p class="mt-1 text-[11px] text-ink-400">Shown as the main name in headers and page titles.</p>
                            <p v-if="form.errors.campus_name" class="mt-1 text-xs text-rose-600">{{ form.errors.campus_name }}</p>
                        </div>
                        <div>
                            <label class="label">Tagline</label>
                            <input v-model="form.campus_tagline" class="input" placeholder="Dolor Sit Amet" />
                            <p class="mt-1 text-[11px] text-ink-400">Shown under the school name.</p>
                            <p v-if="form.errors.campus_tagline" class="mt-1 text-xs text-rose-600">{{ form.errors.campus_tagline }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">Short label <span class="font-normal text-ink-400">(optional)</span></label>
                            <input v-model="form.campus_short_name" class="input" placeholder="Lorem" />
                            <p v-if="form.errors.campus_short_name" class="mt-1 text-xs text-rose-600">{{ form.errors.campus_short_name }}</p>
                        </div>
                    </div>
                </section>

                <section class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><Sparkles class="h-4 w-4 text-brand-600" /> Homepage copy</p>
                    <p class="mt-0.5 text-xs text-ink-500">Edit the description text shown on the public room directory.</p>
                    <div class="mt-4 space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label">Hero badge</label>
                                <input v-model="form.home_hero_badge" class="input" placeholder="Lorem ipsum dolor" />
                                <p v-if="form.errors.home_hero_badge" class="mt-1 text-xs text-rose-600">{{ form.errors.home_hero_badge }}</p>
                            </div>
                            <div>
                                <label class="label">How-it-works eyebrow</label>
                                <input v-model="form.home_how_eyebrow" class="input" placeholder="Lorem ipsum" />
                                <p v-if="form.errors.home_how_eyebrow" class="mt-1 text-xs text-rose-600">{{ form.errors.home_how_eyebrow }}</p>
                            </div>
                        </div>
                        <div>
                            <label class="label">Hero subtitle</label>
                            <textarea v-model="form.home_hero_subtitle" rows="2" class="input" placeholder="Lorem ipsum dolor sit amet, consectetur adipiscing elit."></textarea>
                            <p v-if="form.errors.home_hero_subtitle" class="mt-1 text-xs text-rose-600">{{ form.errors.home_hero_subtitle }}</p>
                        </div>
                        <div>
                            <label class="label">How-it-works heading</label>
                            <input v-model="form.home_how_title" class="input" placeholder="Lorem ipsum dolor sit amet" />
                            <p v-if="form.errors.home_how_title" class="mt-1 text-xs text-rose-600">{{ form.errors.home_how_title }}</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label">Lecturer card description</label>
                                <textarea v-model="form.home_how_lecturer" rows="3" class="input"></textarea>
                                <p v-if="form.errors.home_how_lecturer" class="mt-1 text-xs text-rose-600">{{ form.errors.home_how_lecturer }}</p>
                            </div>
                            <div>
                                <label class="label">Student card description</label>
                                <textarea v-model="form.home_how_student" rows="3" class="input"></textarea>
                                <p v-if="form.errors.home_how_student" class="mt-1 text-xs text-rose-600">{{ form.errors.home_how_student }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><FileText class="h-4 w-4 text-brand-600" /> Group booking guide</p>
                    <p class="mt-0.5 text-xs text-ink-500">This guide appears on every student dashboard. Placeholders are replaced automatically.</p>
                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="label">Guide title</label>
                            <input v-model="form.group_booking_title" class="input" placeholder="Lorem ipsum dolor sit amet" />
                            <p v-if="form.errors.group_booking_title" class="mt-1 text-xs text-rose-600">{{ form.errors.group_booking_title }}</p>
                        </div>
                        <div>
                            <label class="label">Steps <span class="font-normal text-ink-400">(one per line)</span></label>
                            <textarea v-model="form.group_booking_steps" rows="5" class="input font-mono text-[12px]"></textarea>
                            <p class="mt-1 text-[11px] text-ink-400">
                                Placeholders: <code class="rounded bg-slate-100 px-1">&#123;&#123;class&#125;&#125;</code>,
                                <code class="rounded bg-slate-100 px-1">&#123;&#123;threshold&#125;&#125;</code>,
                                <code class="rounded bg-slate-100 px-1">&#123;&#123;deadline&#125;&#125;</code>.
                            </p>
                            <p v-if="form.errors.group_booking_steps" class="mt-1 text-xs text-rose-600">{{ form.errors.group_booking_steps }}</p>
                        </div>
                        <div>
                            <label class="label">Closing note</label>
                            <textarea v-model="form.group_booking_note" rows="2" class="input"></textarea>
                            <p v-if="form.errors.group_booking_note" class="mt-1 text-xs text-rose-600">{{ form.errors.group_booking_note }}</p>
                        </div>
                    </div>
                </section>

                <section class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><Mail class="h-4 w-4 text-brand-600" /> Allowed e-mail domains</p>
                    <p class="mt-0.5 text-xs text-ink-500">Comma-separated domains. Registration and account creation are restricted to these domains.</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Student domains</label>
                            <input v-model="form.student_domains" class="input" placeholder="student.campus.ac.id" />
                            <p v-if="form.errors.student_domains" class="mt-1 text-xs text-rose-600">{{ form.errors.student_domains }}</p>
                        </div>
                        <div>
                            <label class="label">Lecturer domains</label>
                            <input v-model="form.lecturer_domains" class="input" placeholder="campus.ac.id" />
                            <p v-if="form.errors.lecturer_domains" class="mt-1 text-xs text-rose-600">{{ form.errors.lecturer_domains }}</p>
                        </div>
                    </div>
                </section>

                <section class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><UsersRound class="h-4 w-4 text-brand-600" /> Student group booking</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Confirmation threshold</label>
                            <input v-model.number="form.student_confirmation_threshold" type="number" min="3" max="20" class="input" />
                            <p class="mt-1 text-[11px] text-ink-400">Minimum 3 students per confirmed group request.</p>
                            <p v-if="form.errors.student_confirmation_threshold" class="mt-1 text-xs text-rose-600">{{ form.errors.student_confirmation_threshold }}</p>
                        </div>
                        <div>
                            <label class="label">Submission deadline (minutes)</label>
                            <input v-model.number="form.student_deadline_minutes" type="number" min="5" max="180" class="input" />
                            <p class="mt-1 text-[11px] text-ink-400">Requests close this many minutes before the class.</p>
                            <p v-if="form.errors.student_deadline_minutes" class="mt-1 text-xs text-rose-600">{{ form.errors.student_deadline_minutes }}</p>
                        </div>
                    </div>
                </section>

                <section class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><Clock class="h-4 w-4 text-brand-600" /> Attendance & operating hours</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Check-in opens before (minutes)</label>
                            <input v-model.number="form.checkin_open_minutes" type="number" min="0" max="60" class="input" />
                            <p v-if="form.errors.checkin_open_minutes" class="mt-1 text-xs text-rose-600">{{ form.errors.checkin_open_minutes }}</p>
                        </div>
                        <div>
                            <label class="label">No-show release (minutes)</label>
                            <input v-model.number="form.no_show_minutes" type="number" min="0" max="60" class="input" />
                            <p class="mt-1 text-[11px] text-ink-400">Room is released if not checked in by then.</p>
                            <p v-if="form.errors.no_show_minutes" class="mt-1 text-xs text-rose-600">{{ form.errors.no_show_minutes }}</p>
                        </div>
                        <div>
                            <label class="label">Reminder before class (minutes)</label>
                            <input v-model.number="form.reminder_minutes" type="number" min="0" max="180" class="input" />
                            <p v-if="form.errors.reminder_minutes" class="mt-1 text-xs text-rose-600">{{ form.errors.reminder_minutes }}</p>
                        </div>
                        <div>
                            <label class="label">Maximum booking length (hours)</label>
                            <input v-model.number="form.max_booking_hours" type="number" min="1" max="12" class="input" />
                            <p v-if="form.errors.max_booking_hours" class="mt-1 text-xs text-rose-600">{{ form.errors.max_booking_hours }}</p>
                        </div>
                        <div>
                            <label class="label">Campus opens (hour)</label>
                            <input v-model.number="form.open_hour" type="number" min="0" max="23" class="input" />
                            <p v-if="form.errors.open_hour" class="mt-1 text-xs text-rose-600">{{ form.errors.open_hour }}</p>
                        </div>
                        <div>
                            <label class="label">Campus closes (hour)</label>
                            <input v-model.number="form.close_hour" type="number" min="1" max="24" class="input" />
                            <p v-if="form.errors.close_hour" class="mt-1 text-xs text-rose-600">{{ form.errors.close_hour }}</p>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-2 rounded-xl bg-slate-50 px-3.5 py-2.5 text-[11px] text-ink-500 ring-1 ring-slate-100">
                        <TimerReset class="h-4 w-4 shrink-0 text-brand-600" /> Bookings run within {{ campusHours }} campus time.
                    </div>
                </section>

                <section class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><Cpu class="h-4 w-4 text-brand-600" /> IoT sensors</p>
                    <label class="mt-3 flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-3">
                        <span>
                            <span class="block text-sm font-semibold text-ink-800">Enable IoT occupancy</span>
                            <span class="block text-[11px] text-ink-500">Allow trusted devices to influence live room status.</span>
                        </span>
                        <input v-model="form.iot_enabled" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                    </label>
                    <div class="mt-3">
                        <label class="label">Ignore reports older than (minutes)</label>
                        <input v-model.number="form.iot_trust_minutes" type="number" min="0" max="60" class="input max-w-48" />
                        <p class="mt-1 text-[11px] text-ink-400">Stale sensor readings are discarded after this window.</p>
                        <p v-if="form.errors.iot_trust_minutes" class="mt-1 text-xs text-rose-600">{{ form.errors.iot_trust_minutes }}</p>
                    </div>
                </section>
            </div>

            <div class="space-y-5">
                <section class="card overflow-hidden">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <p class="text-sm font-bold text-ink-900">Brand preview</p>
                        <p class="text-[11px] text-ink-500">How the school identity appears in the header.</p>
                    </div>
                    <div class="p-5">
                        <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4">
                            <span class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-2xl bg-brand-600 text-white">
                                <img v-if="logoPreview" :src="logoPreview" alt="" class="h-full w-full bg-white object-contain p-1" />
                                <Building2 v-else class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-base font-bold tracking-tight text-ink-950">{{ form.campus_name || 'School name' }}</p>
                                <p class="truncate text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-400">{{ form.campus_tagline || 'Tagline' }}</p>
                            </div>
                        </div>
                        <div class="mt-4 rounded-xl bg-slate-50 px-3.5 py-3 text-[11px] leading-relaxed text-ink-500 ring-1 ring-slate-100">
                            The product mark <span class="font-semibold text-ink-700">MutaraBookIt!</span> is shown only in the site footer, keeping the school brand primary.
                        </div>
                    </div>
                </section>

                <section class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink-900"><ShieldCheck class="h-4 w-4 text-brand-600" /> How rules are applied</p>
                    <ul class="mt-3 space-y-3 text-xs leading-relaxed text-ink-500">
                        <li class="flex gap-2"><UsersRound class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Student requests confirm automatically at the threshold and stay private until then.</li>
                        <li class="flex gap-2"><Clock class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Check-in and no-show windows are evaluated by the scheduler every minute.</li>
                        <li class="flex gap-2"><Cpu class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> IoT occupancy is only trusted for the configured staleness window.</li>
                        <li class="flex gap-2"><Mail class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" /> Changing domains does not affect existing accounts, only new registrations.</li>
                    </ul>
                </section>

                <div class="card p-5">
                    <p class="text-xs leading-relaxed text-ink-500">
                        Settings are stored in the database and cached. Every change is recorded in the audit log with your account.
                    </p>
                    <button type="submit" class="btn-primary mt-4 w-full" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        <Save v-else class="h-4 w-4" />
                        Save settings
                    </button>
                </div>
            </div>
        </form>
    </DashboardLayout>
</template>
