<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user()->load(['studentProfile.classroom', 'lecturerProfile.studyProgram']);

        return Inertia::render('Profile/Edit', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'nim' => $user->studentProfile?->nim,
                'nidn' => $user->lecturerProfile?->nidn,
                'classroom' => $user->studentProfile?->classroom?->name,
                'program' => $user->studentProfile?->studyProgram?->name ?? $user->lecturerProfile?->studyProgram?->name,
                'academic_title' => $user->lecturerProfile?->academic_title,
                'photo_url' => $user->studentProfile?->photo_path
                    ? Storage::disk('public')->url($user->studentProfile->photo_path)
                    : ($user->lecturerProfile?->photo_path ? Storage::disk('public')->url($user->lecturerProfile->photo_path) : null),
            ],
        ]);
    }

    public function update(Request $request, AuditService $audit): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
        ]);

        if ($request->hasFile('photo')) {
            $profile = $user->studentProfile ?? $user->lecturerProfile;

            if ($profile) {
                if ($profile->photo_path) {
                    Storage::disk('public')->delete($profile->photo_path);
                }

                $profile->update([
                    'photo_path' => $request->file('photo')->store(
                        $user->isStudent() ? 'photos/students' : 'photos/lecturers',
                        'public'
                    ),
                ]);
            }
        }

        $audit->record('profile.updated', "{$user->name} updated their profile.", $user, [], $user);

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password changed.');
    }
}
