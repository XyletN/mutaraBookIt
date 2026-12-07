<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicYearController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Academic/Years', [
            'years' => AcademicYear::query()
                ->withCount('classrooms')
                ->orderByDesc('name')
                ->get()
                ->map(fn (AcademicYear $year): array => [
                    'id' => $year->id,
                    'name' => $year->name,
                    'start_date' => $year->start_date?->format('Y-m-d'),
                    'end_date' => $year->end_date?->format('Y-m-d'),
                    'is_active' => $year->is_active,
                    'classes_count' => $year->classrooms_count,
                ]),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $validated = $this->validateYear($request);

        if ($validated['is_active']) {
            AcademicYear::query()->update(['is_active' => false]);
        }

        $year = AcademicYear::query()->create($validated);
        $audit->record('academic_year.created', "Academic year {$year->name} created.", $year);

        return back()->with('success', 'Academic year created.');
    }

    public function update(Request $request, AcademicYear $academicYear, AuditService $audit): RedirectResponse
    {
        $validated = $this->validateYear($request, $academicYear);

        if ($validated['is_active']) {
            AcademicYear::query()->whereKeyNot($academicYear->id)->update(['is_active' => false]);
        }

        $academicYear->update($validated);
        $audit->record('academic_year.updated', "Academic year {$academicYear->name} updated.", $academicYear);

        return back()->with('success', 'Academic year updated.');
    }

    public function destroy(AcademicYear $academicYear, AuditService $audit): RedirectResponse
    {
        if ($academicYear->classrooms()->exists()) {
            return back()->with('error', 'This academic year is linked to classes.');
        }

        $academicYear->delete();
        $audit->record('academic_year.deleted', "Academic year {$academicYear->name} deleted.", $academicYear);

        return back()->with('success', 'Academic year removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateYear(Request $request, ?AcademicYear $year = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('academic_years', 'name')->ignore($year?->id)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
