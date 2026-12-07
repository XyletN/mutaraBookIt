<?php

namespace Database\Factories;

use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StudyProgram>
 */
class StudyProgramFactory extends Factory
{
    protected $model = StudyProgram::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'code' => Str::upper(Str::substr(Str::slug($name, ''), 0, 8)).fake()->unique()->numberBetween(1, 999),
            'name' => Str::title($name),
            'degree_level' => 'D4',
            'department' => 'Applied Sciences',
            'is_active' => true,
        ];
    }
}
