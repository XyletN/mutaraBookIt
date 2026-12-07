<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClassroomController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Academic/Classes', [
            'classes' => Classroom::query()
                ->with(['studyProgram:id,code,name', 'academicYear:id,name', 'homeroomLecturer:id,name'])
                ->withCount('students')
                ->orderBy('name')
                ->get()
                ->map(fn (Classroom $classroom): array => [
                    'id' => $classroom->id,
                    'name' => $classroom->name,
                    'code' => $classroom->code,
                    'study_program_id' => $classroom->study_program_id,
                    'program' => $classroom->studyProgram?->name,
                    'academic_year_id' => $classroom->academic_year_id,
                    'academic_year' => $classroom->academicYear?->name,
                    'semester' => $classroom->semester,
                    'cohort_year' => $classroom->cohort_year,
                    'capacity' => $classroom->capacity,
                    'homeroom_lecturer_id' => $classroom->homeroom_lecturer_id,
                    'homeroom_lecturer' => $classroom->homeroomLecturer?->name,
                    'students_count' => $classroom->students_count,
                    'is_active' => $classroom->is_active,
                ]),
            'programs' => StudyProgram::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'years' => AcademicYear::query()->orderByDesc('name')->get(['id', 'name', 'is_active']),
            'lecturers' => User::query()
                ->where('role', 'lecturer')
                ->where('is_active', true)
                ->with('lecturerProfile:id,user_id,academic_title')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->displayName()]),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $validated = $this->validateClass($request);
        $classroom = Classroom::query()->create($validated);
        $audit->record('class.created', "Class {$classroom->name} created.", $classroom);

        return back()->with('success', 'Class created.');
    }

    public function update(Request $request, Classroom $classroom, AuditService $audit): RedirectResponse
    {
        $classroom->update($this->validateClass($request, $classroom));
        $audit->record('class.updated', "Class {$classroom->name} updated.", $classroom);

        return back()->with('success', 'Class updated.');
    }

    public function destroy(Classroom $classroom, AuditService $audit): RedirectResponse
    {
        if ($classroom->students()->exists() || $classroom->bookings()->exists()) {
            return back()->with('error', 'This class has students or bookings and cannot be deleted.');
        }

        $classroom->delete();
        $audit->record('class.deleted', "Class {$classroom->name} deleted.", $classroom);

        return back()->with('success', 'Class removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateClass(Request $request, ?Classroom $classroom = null): array
    {
        $validated = $request->validate([
            'study_program_id' => ['required', 'exists:study_programs,id'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('classes', 'name')
                    ->where('study_program_id', $request->integer('study_program_id'))
                    ->ignore($classroom?->id),
            ],
            'code' => ['required', 'string', 'max:50', Rule::unique('classes', 'code')->ignore($classroom?->id)],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'cohort_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'homeroom_lecturer_id' => ['nullable', 'exists:users,id'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
