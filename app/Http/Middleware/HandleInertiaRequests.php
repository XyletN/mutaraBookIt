<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $settings = app(SettingsService::class);

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'display_name' => $user->displayName(),
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'is_active' => $user->is_active,
                    'email_verified' => $user->hasVerifiedEmail(),
                    'phone' => $user->phone,
                    'academic_title' => $user->academicTitle(),
                    'photo_url' => $user->studentProfile?->photo_path
                        ? asset('storage/'.$user->studentProfile->photo_path)
                        : ($user->lecturerProfile?->photo_path ? asset('storage/'.$user->lecturerProfile->photo_path) : null),
                    'classroom' => $user->studentProfile?->classroom?->name,
                    'study_program' => $user->studentProfile?->studyProgram?->name
                        ?? $user->lecturerProfile?->studyProgram?->name,
                    'identifier' => $user->studentProfile?->nim ?? $user->lecturerProfile?->nidn,
                ] : null,
                'unread_notifications' => $user?->unreadNotifications()->count() ?? 0,
                'notifications' => $user?->notifications()->latest()->limit(5)->get()->map(fn ($notification): array => [
                    'id' => $notification->id,
                    'data' => $notification->data,
                    'read_at' => $notification->read_at?->toIso8601String(),
                    'created_at' => $notification->created_at->diffForHumans(),
                ])->values()->all() ?? [],
                'dashboard_url' => $user ? route($user->role->value.'.dashboard') : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
                'iot_token' => fn () => $request->session()->get('iot_token'),
                'iot_device_uid' => fn () => $request->session()->get('iot_device_uid'),
            ],
            'app' => [
                'name' => $settings->campusName(),
                'campus_name' => $settings->campusName(),
                'campus_short_name' => $settings->campusShortName(),
                'campus_tagline' => $settings->campusTagline(),
                'logo_url' => $settings->campusLogoUrl(),
                'content' => $settings->contentAll(),
                'timezone' => config('mutarobookit.timezone'),
                'rules' => [
                    'student_threshold' => max(3, $settings->rule('student_confirmation_threshold')),
                    'student_deadline_minutes' => $settings->rule('student_deadline_minutes'),
                    'checkin_open_minutes' => $settings->rule('checkin_open_minutes'),
                    'no_show_minutes' => $settings->rule('no_show_minutes'),
                ],
            ],
        ]);
    }
}
