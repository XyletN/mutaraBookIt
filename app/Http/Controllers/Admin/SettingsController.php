<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(SettingsService $settings): Response
    {
        return Inertia::render('Admin/Settings', [
            'settings' => [
                'branding' => [
                    'name' => $settings->campusName(),
                    'short_name' => $settings->campusShortName(),
                    'tagline' => $settings->campusTagline(),
                    'logo_url' => $settings->campusLogoUrl(),
                ],
                'content' => $settings->contentAll(),
                'email_domains' => [
                    'student' => implode(',', $settings->emailDomains('student')),
                    'lecturer' => implode(',', $settings->emailDomains('lecturer')),
                ],
                'rules' => [
                    'student_confirmation_threshold' => max(3, $settings->rule('student_confirmation_threshold')),
                    'student_deadline_minutes' => $settings->rule('student_deadline_minutes'),
                    'checkin_open_minutes' => $settings->rule('checkin_open_minutes'),
                    'no_show_minutes' => $settings->rule('no_show_minutes'),
                    'reminder_minutes' => $settings->rule('reminder_minutes'),
                    'iot_trust_minutes' => $settings->rule('iot_trust_minutes'),
                    'max_booking_hours' => $settings->rule('max_booking_hours'),
                    'open_hour' => $settings->rule('open_hour'),
                    'close_hour' => $settings->rule('close_hour'),
                ],
                'iot' => [
                    'enabled' => $settings->bool('iot.enabled', (bool) config('mutarobookit.iot.enabled')),
                ],
            ],
        ]);
    }

    public function update(Request $request, SettingsService $settings, AuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'campus_name' => ['required', 'string', 'max:150'],
            'campus_short_name' => ['nullable', 'string', 'max:50'],
            'campus_tagline' => ['required', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo' => ['boolean'],
            'home_hero_badge' => ['nullable', 'string', 'max:80'],
            'home_hero_subtitle' => ['nullable', 'string', 'max:500'],
            'home_how_eyebrow' => ['nullable', 'string', 'max:100'],
            'home_how_title' => ['nullable', 'string', 'max:150'],
            'home_how_lecturer' => ['nullable', 'string', 'max:500'],
            'home_how_student' => ['nullable', 'string', 'max:500'],
            'group_booking_title' => ['nullable', 'string', 'max:150'],
            'group_booking_steps' => ['nullable', 'string', 'max:2000'],
            'group_booking_note' => ['nullable', 'string', 'max:500'],
            'student_domains' => ['required', 'string', 'max:500'],
            'lecturer_domains' => ['required', 'string', 'max:500'],
            'student_confirmation_threshold' => ['required', 'integer', 'min:3', 'max:20'],
            'student_deadline_minutes' => ['required', 'integer', 'min:5', 'max:180'],
            'checkin_open_minutes' => ['required', 'integer', 'min:0', 'max:60'],
            'no_show_minutes' => ['required', 'integer', 'min:0', 'max:60'],
            'reminder_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'iot_trust_minutes' => ['required', 'integer', 'min:0', 'max:60'],
            'max_booking_hours' => ['required', 'integer', 'min:1', 'max:12'],
            'open_hour' => ['required', 'integer', 'min:0', 'max:23'],
            'close_hour' => ['required', 'integer', 'min:1', 'max:24', 'gt:open_hour'],
            'iot_enabled' => ['boolean'],
        ]);

        $studentDomains = $this->domains($validated['student_domains']);
        $lecturerDomains = $this->domains($validated['lecturer_domains']);

        if ($studentDomains === [] || $lecturerDomains === []) {
            return back()->withErrors([
                'student_domains' => 'Provide at least one valid e-mail domain for each role.',
            ]);
        }

        if ($request->boolean('remove_logo')) {
            $this->deleteLogo($settings);
            $settings->setMany(['campus.logo_path' => null]);
        }

        if ($request->hasFile('logo')) {
            $this->deleteLogo($settings);
            $settings->setMany([
                'campus.logo_path' => $request->file('logo')->store('branding', 'public'),
            ]);
        }

        $settings->setMany([
            'campus.name' => $validated['campus_name'],
            'campus.short_name' => $validated['campus_short_name'] ?? $settings->campusShortName(),
            'campus.tagline' => $validated['campus_tagline'],
            'content.home_hero_badge' => $validated['home_hero_badge'] ?? $settings->content('home_hero_badge'),
            'content.home_hero_subtitle' => $validated['home_hero_subtitle'] ?? $settings->content('home_hero_subtitle'),
            'content.home_how_eyebrow' => $validated['home_how_eyebrow'] ?? $settings->content('home_how_eyebrow'),
            'content.home_how_title' => $validated['home_how_title'] ?? $settings->content('home_how_title'),
            'content.home_how_lecturer' => $validated['home_how_lecturer'] ?? $settings->content('home_how_lecturer'),
            'content.home_how_student' => $validated['home_how_student'] ?? $settings->content('home_how_student'),
            'content.group_booking_title' => $validated['group_booking_title'] ?? $settings->content('group_booking_title'),
            'content.group_booking_steps' => $validated['group_booking_steps'] ?? $settings->content('group_booking_steps'),
            'content.group_booking_note' => $validated['group_booking_note'] ?? $settings->content('group_booking_note'),
            'email_domains.student' => implode(',', $studentDomains),
            'email_domains.lecturer' => implode(',', $lecturerDomains),
            'rules.student_confirmation_threshold' => $validated['student_confirmation_threshold'],
            'rules.student_deadline_minutes' => $validated['student_deadline_minutes'],
            'rules.checkin_open_minutes' => $validated['checkin_open_minutes'],
            'rules.no_show_minutes' => $validated['no_show_minutes'],
            'rules.reminder_minutes' => $validated['reminder_minutes'],
            'rules.iot_trust_minutes' => $validated['iot_trust_minutes'],
            'rules.max_booking_hours' => $validated['max_booking_hours'],
            'rules.open_hour' => $validated['open_hour'],
            'rules.close_hour' => $validated['close_hour'],
            'iot.enabled' => $request->boolean('iot_enabled'),
        ]);

        $audit->record('settings.updated', 'Branding, public copy and system settings updated.');

        return back()->with('success', 'Settings saved. New rules apply immediately.');
    }

    private function deleteLogo(SettingsService $settings): void
    {
        $path = $settings->campusLogoPath();

        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @return list<string>
     */
    private function domains(string $value): array
    {
        return array_values(array_filter(array_map(
            fn (string $domain): string => strtolower(ltrim(trim($domain), '@')),
            explode(',', $value)
        )));
    }
}
