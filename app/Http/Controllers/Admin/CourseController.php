<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Academic/Courses', [
            'courses' => Course::query()
                ->with(['studyProgram:id,code,name', 'lecturers:id,name'])
                ->withCount('bookings')
                ->orderBy('name')
                ->get()
                ->map(fn (Course $course): array => [
                    'id' => $course->id,
                    'code' => $course->code,
                    'name' => $course->name,
                    'study_program_id' => $course->study_program_id,
                    'program' => $course->studyProgram?->name,
                    'credits' => $course->credits,
                    'semester' => $course->semester,
                    'description' => $course->description,
                    'is_active' => $course->is_active,
                    'bookings_count' => $course->bookings_count,
                    'lecturers' => $course->lecturers->map(fn (User $user): array => [
                        'id' => $user->id,
                        'name' => $user->name,
                    ]),
                    'lecturer_ids' => $course->lecturers->pluck('id'),
                ]),
            'programs' => StudyProgram::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'lecturers' => User::query()
                ->where('role', 'lecturer')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $validated = $this->validateCourse($request);
        $lecturerIds = $validated['lecturer_ids'] ?? [];
        unset($validated['lecturer_ids']);

        $course = Course::query()->create($validated);
        $course->lecturers()->sync($lecturerIds);

        $audit->record('course.created', "Course {$course->name} created.", $course);

        return back()->with('success', 'Course created.');
    }

    public function update(Request $request, Course $course, AuditService $audit): RedirectResponse
    {
        $validated = $this->validateCourse($request, $course);
        $lecturerIds = $validated['lecturer_ids'] ?? [];
        unset($validated['lecturer_ids']);

        $course->update($validated);
        $course->lecturers()->sync($lecturerIds);

        $audit->record('course.updated', "Course {$course->name} updated.", $course);

        return back()->with('success', 'Course updated.');
    }

    public function destroy(Course $course, AuditService $audit): RedirectResponse
    {
        if ($course->bookings()->exists()) {
            return back()->with('error', 'This course has booking history and cannot be deleted.');
        }

        $course->delete();
        $audit->record('course.deleted', "Course {$course->name} deleted.", $course);

        return back()->with('success', 'Course removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCourse(Request $request, ?Course $course = null): array
    {
        $validated = $request->validate([
            'study_program_id' => ['required', 'exists:study_programs,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('courses', 'code')->ignore($course?->id)],
            'name' => ['required', 'string', 'max:255'],
            'credits' => ['required', 'integer', 'min:1', 'max:12'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
            'lecturer_ids' => ['array'],
            'lecturer_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
