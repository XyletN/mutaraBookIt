<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'role', 'status']);
        $perPage = 15;

        $users = User::query()
            ->with(['studentProfile.classroom', 'studentProfile.studyProgram', 'lecturerProfile.studyProgram'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('studentProfile', fn ($q) => $q->where('nim', 'like', "%{$search}%"))
                        ->orWhereHas('lecturerProfile', fn ($q) => $q->where('nidn', 'like', "%{$search}%"));
                });
            })
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when(isset($filters['status']) && $filters['status'] !== '', function ($query) use ($filters): void {
                $query->where('is_active', $filters['status'] === 'active');
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'display_name' => $user->displayName(),
                'email' => $user->email,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'is_active' => $user->is_active,
                'email_verified' => $user->hasVerifiedEmail(),
                'identifier' => $user->studentProfile?->nim ?? $user->lecturerProfile?->nidn,
                'program' => $user->studentProfile?->studyProgram?->name ?? $user->lecturerProfile?->studyProgram?->name,
                'classroom' => $user->studentProfile?->classroom?->name,
                'last_login_at' => $user->last_login_at?->format('d M Y H:i'),
                'created_at' => $user->created_at->format('d M Y'),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => $filters,
            'counts' => [
                'all' => User::query()->count(),
                'lecturers' => User::query()->where('role', UserRole::Lecturer->value)->count(),
                'students' => User::query()->where('role', UserRole::Student->value)->count(),
                'inactive' => User::query()->where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $role = $request->string('role')->toString();
        $role = in_array($role, [UserRole::Lecturer->value, UserRole::Student->value], true)
            ? $role
            : UserRole::Student->value;

        return Inertia::render('Admin/Users/Form', [
            'user' => null,
            'role' => $role,
            'options' => $this->options(),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $validated = $this->validateUser($request);

        $user = DB::transaction(function () use ($request, $validated): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['role'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => $validated['is_active'],
                'email_verified_at' => $validated['email_verified'] ? now() : null,
            ]);

            $this->syncProfile($request, $user, $validated);

            return $user;
        });

        $audit->record('admin.user_created', "Created {$user->role->label()} account for {$user->name}.", $user);

        return redirect()->route('admin.users.index')
            ->with('success', 'User account created.');
    }

    public function edit(User $user): Response
    {
        $user->load(['studentProfile', 'lecturerProfile']);

        return Inertia::render('Admin/Users/Form', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'email_verified' => $user->hasVerifiedEmail(),
                'study_program_id' => $user->studentProfile?->study_program_id ?? $user->lecturerProfile?->study_program_id,
                'class_id' => $user->studentProfile?->class_id,
                'identifier' => $user->studentProfile?->nim ?? $user->lecturerProfile?->nidn,
                'academic_title' => $user->lecturerProfile?->academic_title,
                'office' => $user->lecturerProfile?->office,
                'photo_url' => $user->lecturerProfile?->photo_path
                    ? Storage::disk('public')->url($user->lecturerProfile->photo_path)
                    : null,
            ],
            'role' => $user->role->value,
            'options' => $this->options(),
        ]);
    }

    public function update(Request $request, User $user, AuditService $audit): RedirectResponse
    {
        $validated = $this->validateUser($request, $user);

        DB::transaction(function () use ($request, $user, $validated): void {
            $attributes = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => $validated['is_active'],
                'email_verified_at' => $validated['email_verified']
                    ? ($user->email_verified_at ?? now())
                    : null,
            ];

            if (! empty($validated['password'])) {
                $attributes['password'] = Hash::make($validated['password']);
            }

            $user->update($attributes);
            $this->syncProfile($request, $user, $validated, true);
        });

        $audit->record('admin.user_updated', "Updated account {$user->name}.", $user);

        return redirect()->route('admin.users.index')
            ->with('success', 'User account updated.');
    }

    public function toggle(User $user, AuditService $audit): RedirectResponse
    {
        abort_if($user->id === auth()->id(), 422, 'You cannot deactivate your own account.');

        $user->update(['is_active' => ! $user->is_active]);
        $audit->record(
            'admin.user_status_changed',
            ($user->is_active ? 'Activated' : 'Deactivated')." account {$user->name}.",
            $user,
        );

        return back()->with('success', 'Account status updated.');
    }

    public function destroy(User $user, AuditService $audit): RedirectResponse
    {
        abort_if($user->id === auth()->id(), 422, 'You cannot delete your own account.');

        $user->update(['is_active' => false]);
        $user->delete();

        $audit->record('admin.user_deleted', "Deleted account {$user->name}.", $user);

        return redirect()->route('admin.users.index')->with('success', 'User account removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUser(Request $request, ?User $user = null): array
    {
        $role = $user?->role->value ?? $request->string('role')->toString();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => $user ? ['nullable'] : ['required', Rule::in([UserRole::Lecturer->value, UserRole::Student->value])],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
            'email_verified' => ['boolean'],
            'study_program_id' => ['required', 'exists:study_programs,id'],
            'class_id' => ['nullable', 'required_if:role,'.UserRole::Student->value, 'exists:classes,id'],
            'identifier' => ['nullable', 'string', 'max:30'],
            'academic_title' => ['nullable', 'string', 'max:50'],
            'office' => ['nullable', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ];

        $validated = $request->validate($rules);
        $validated['role'] = $role;
        $validated['is_active'] = $request->boolean('is_active');
        $validated['email_verified'] = $request->boolean('email_verified');

        if ($validated['role'] === UserRole::Lecturer->value) {
            unset($validated['class_id']);
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncProfile(Request $request, User $user, array $validated, bool $updating = false): void
    {
        if ($user->role === UserRole::Lecturer) {
            $profile = $user->lecturerProfile()->firstOrNew();
            $profile->fill([
                'study_program_id' => $validated['study_program_id'],
                'nidn' => $validated['identifier'] ?? null,
                'academic_title' => $validated['academic_title'] ?? null,
                'office' => $validated['office'] ?? null,
            ]);

            if ($request->hasFile('photo')) {
                if ($profile->photo_path) {
                    Storage::disk('public')->delete($profile->photo_path);
                }
                $profile->photo_path = $request->file('photo')->store('photos/lecturers', 'public');
            }

            $profile->save();
        } else {
            $profile = $user->studentProfile()->firstOrNew();
            $profile->fill([
                'study_program_id' => $validated['study_program_id'],
                'class_id' => $validated['class_id'] ?? null,
                'nim' => $validated['identifier'] ?? null,
            ]);

            if ($request->hasFile('photo')) {
                if ($profile->photo_path) {
                    Storage::disk('public')->delete($profile->photo_path);
                }
                $profile->photo_path = $request->file('photo')->store('photos/students', 'public');
            }

            $profile->save();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'programs' => StudyProgram::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'classes' => Classroom::query()->where('is_active', true)->with('studyProgram:id,code,name')->orderBy('name')->get(['id', 'study_program_id', 'name', 'code']),
        ];
    }
}
