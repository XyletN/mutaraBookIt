<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudyProgram;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudyProgramController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Academic/Programs', [
            'programs' => StudyProgram::query()
                ->withCount(['classrooms', 'courses', 'studentProfiles', 'lecturerProfiles'])
                ->orderBy('name')
                ->get()
                ->map(fn (StudyProgram $program): array => [
                    'id' => $program->id,
                    'code' => $program->code,
                    'name' => $program->name,
                    'degree_level' => $program->degree_level,
                    'department' => $program->department,
                    'description' => $program->description,
                    'is_active' => $program->is_active,
                    'classes_count' => $program->classrooms_count,
                    'courses_count' => $program->courses_count,
                    'students_count' => $program->student_profiles_count,
                    'lecturers_count' => $program->lecturer_profiles_count,
                ]),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $validated = $this->validateProgram($request);
        $program = StudyProgram::query()->create($validated);
        $audit->record('program.created', "Study program {$program->name} created.", $program);

        return back()->with('success', 'Study program created.');
    }

    public function update(Request $request, StudyProgram $program, AuditService $audit): RedirectResponse
    {
        $program->update($this->validateProgram($request, $program));
        $audit->record('program.updated', "Study program {$program->name} updated.", $program);

        return back()->with('success', 'Study program updated.');
    }

    public function destroy(StudyProgram $program, AuditService $audit): RedirectResponse
    {
        if ($program->classrooms()->exists() || $program->courses()->exists() || $program->studentProfiles()->exists()) {
            return back()->with('error', 'This program is in use. Deactivate it instead of deleting.');
        }

        $program->delete();
        $audit->record('program.deleted', "Study program {$program->name} deleted.", $program);

        return back()->with('success', 'Study program removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProgram(Request $request, ?StudyProgram $program = null): array
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('study_programs', 'code')->ignore($program?->id)],
            'name' => ['required', 'string', 'max:255'],
            'degree_level' => ['required', 'string', 'max:10'],
            'department' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
