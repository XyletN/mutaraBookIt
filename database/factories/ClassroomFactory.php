<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    protected $model = Classroom::class;

    public function definition(): array
    {
        return [
            'study_program_id' => StudyProgram::factory(),
            'academic_year_id' => null,
            'name' => fake()->unique()->bothify('?#'),
            'code' => fake()->unique()->bothify('CLS-###??'),
            'semester' => fake()->numberBetween(1, 8),
            'cohort_year' => (int) now()->format('Y'),
            'capacity' => 30,
            'is_active' => true,
        ];
    }
}
