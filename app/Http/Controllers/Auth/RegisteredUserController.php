<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Classroom;
use App\Models\LecturerProfile;
use App\Models\StudentProfile;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\AuditService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'studyPrograms' => StudyProgram::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'degree_level']),
            'classes' => Classroom::query()
                ->where('is_active', true)
                ->with('studyProgram:id,code,name')
                ->orderBy('name')
                ->get(['id', 'study_program_id', 'name', 'code', 'semester', 'cohort_year']),
            'emailDomains' => [
                'student' => app(SettingsService::class)->emailDomains('student'),
                'lecturer' => app(SettingsService::class)->emailDomains('lecturer'),
            ],
        ]);
    }

    public function store(RegisterRequest $request, AuditService $audit): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['role'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => true,
            ]);

            if ($user->role === UserRole::Lecturer) {
                LecturerProfile::query()->create([
                    'user_id' => $user->id,
                    'study_program_id' => $validated['study_program_id'],
                    'nidn' => $validated['identifier'] ?? null,
                    'academic_title' => $validated['academic_title'] ?? null,
                ]);
            } else {
                StudentProfile::query()->create([
                    'user_id' => $user->id,
                    'study_program_id' => $validated['study_program_id'],
                    'class_id' => $validated['class_id'],
                    'nim' => $validated['identifier'] ?? null,
                ]);
            }

            return $user;
        });

        $user->sendEmailVerificationNotification();

        Auth::login($user);
        $request->session()->regenerate();

        $audit->record('auth.registered', "New {$user->role->label()} account registered.", $user, [], $user);

        return redirect()->route('verification.notice')
            ->with('status', 'Account created. Please verify your campus e-mail address.');
    }
}
