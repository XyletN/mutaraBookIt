<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedSettings();
            $this->seedAdministrator();
        });

        $this->command?->info('MutaraBookIt! installed with placeholder settings.');
    }

    private function seedSettings(): void
    {
        $settings = app(SettingsService::class);

        $settings->setMany([
            'campus.name' => config('mutarobookit.campus_name'),
            'campus.short_name' => config('mutarobookit.campus_short_name'),
            'campus.tagline' => config('mutarobookit.campus_tagline'),
            'campus.logo_path' => null,
            'email_domains.student' => implode(',', config('mutarobookit.email_domains.student')),
            'email_domains.lecturer' => implode(',', config('mutarobookit.email_domains.lecturer')),
            'rules.student_confirmation_threshold' => (int) config('mutarobookit.rules.student_confirmation_threshold'),
            'rules.student_deadline_minutes' => (int) config('mutarobookit.rules.student_deadline_minutes'),
            'rules.checkin_open_minutes' => (int) config('mutarobookit.rules.checkin_open_minutes'),
            'rules.no_show_minutes' => (int) config('mutarobookit.rules.no_show_minutes'),
            'rules.reminder_minutes' => (int) config('mutarobookit.rules.reminder_minutes'),
            'rules.iot_trust_minutes' => (int) config('mutarobookit.rules.iot_trust_minutes'),
            'rules.max_booking_hours' => (int) config('mutarobookit.rules.max_booking_hours'),
            'rules.open_hour' => (int) config('mutarobookit.rules.open_hour'),
            'rules.close_hour' => (int) config('mutarobookit.rules.close_hour'),
            'iot.enabled' => (bool) config('mutarobookit.iot.enabled'),
        ]);

        foreach (config('mutarobookit.content', []) as $key => $value) {
            $settings->setMany(["content.{$key}" => $value]);
        }
    }

    private function seedAdministrator(): void
    {
        $email = trim((string) config('mutarobookit.admin.email'));
        $password = (string) config('mutarobookit.admin.password');

        if ($email === '' || $password === '') {
            $this->command?->warn('No administrator created. Set MUTARABOOKIT_ADMIN_EMAIL and MUTARABOOKIT_ADMIN_PASSWORD before seeding.');

            return;
        }

        $administrator = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => (string) config('mutarobookit.admin.name'),
                'password' => Hash::make($password),
                'role' => UserRole::Admin->value,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if ($administrator->wasRecentlyCreated) {
            $this->command?->info("Administrator created: {$email}");
        }
    }
}
