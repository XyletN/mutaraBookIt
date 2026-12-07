<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Services\SettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:8'],
            'role' => ['required', Rule::in([UserRole::Lecturer->value, UserRole::Student->value])],
            'study_program_id' => ['required', 'exists:study_programs,id'],
            'class_id' => ['nullable', 'required_if:role,'.UserRole::Student->value, 'exists:classes,id'],
            'academic_title' => ['nullable', 'string', 'max:50'],
            'identifier' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'class_id.required_if' => 'Please select your class.',
            'terms.accepted' => 'You must accept the campus usage policy.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $role = $this->string('role')->toString();
                $domain = Str::lower(Str::after($this->string('email')->toString(), '@'));
                $allowed = app(SettingsService::class)->emailDomains($role);

                if (! in_array($domain, $allowed, true)) {
                    $validator->errors()->add(
                        'email',
                        'Use an official '.($role === UserRole::Student->value ? 'student' : 'lecturer')
                        .' campus e-mail address ('.implode(', ', $allowed).').'
                    );
                }

                if ($role === UserRole::Student->value && $this->filled('class_id')) {
                    $belongsToProgram = Classroom::query()
                        ->whereKey($this->integer('class_id'))
                        ->where('study_program_id', $this->integer('study_program_id'))
                        ->exists();

                    if (! $belongsToProgram) {
                        $validator->errors()->add('class_id', 'The selected class does not belong to that study program.');
                    }
                }
            },
        ];
    }
}
