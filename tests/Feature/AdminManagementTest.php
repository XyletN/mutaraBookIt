<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Room;
use App\Models\Setting;
use App\Models\StudyProgram;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-06-01 09:00:00'));

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_create_a_room(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.rooms.store'), $this->roomPayload())
            ->assertRedirect(route('admin.rooms.index'))
            ->assertSessionHasNoErrors();

        $room = Room::query()->firstOrFail();

        $this->assertSame('LAB-NEW', $room->code);
        $this->assertSame('New Laboratory', $room->name);
        $this->assertNotEmpty($room->qr_token);
        $this->assertDatabaseHas('audit_logs', ['action' => 'room.created']);
    }

    public function test_room_creation_requires_core_fields(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.rooms.store'), [])
            ->assertSessionHasErrors(['code', 'name', 'type', 'building', 'floor', 'room_number', 'capacity']);

        $this->assertDatabaseCount('rooms', 0);
    }

    public function test_non_administrators_cannot_create_rooms(): void
    {
        $lecturer = User::factory()->lecturer()->create();

        $this->actingAs($lecturer)
            ->post(route('admin.rooms.store'), $this->roomPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('rooms', 0);
    }

    public function test_admin_can_update_settings(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.settings.update'), [
                'campus_name' => 'Lorem Ipsum',
                'campus_short_name' => 'Lorem',
                'campus_tagline' => 'Dolor Sit Amet',
                'home_hero_subtitle' => 'Find a room for your next class.',
                'group_booking_title' => 'How group booking works',
                'group_booking_steps' => "Pick a room.\nInvite two classmates.\nGet confirmed.",
                'student_domains' => 'student.campus.ac.id',
                'lecturer_domains' => 'campus.ac.id',
                'student_confirmation_threshold' => 3,
                'student_deadline_minutes' => 30,
                'checkin_open_minutes' => 15,
                'no_show_minutes' => 10,
                'reminder_minutes' => 30,
                'iot_trust_minutes' => 10,
                'max_booking_hours' => 6,
                'open_hour' => 6,
                'close_hour' => 22,
                'iot_enabled' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('settings', [
            'key' => 'campus.name',
            'value' => 'Lorem Ipsum',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'campus.tagline',
            'value' => 'Dolor Sit Amet',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'content.group_booking_title',
            'value' => 'How group booking works',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated']);
    }

    public function test_settings_validation_rejects_invalid_operating_hours(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.settings.update'), [
                'campus_name' => 'Lorem Ipsum',
                'campus_short_name' => 'Lorem',
                'campus_tagline' => 'Dolor Sit Amet',
                'student_domains' => 'student.campus.ac.id',
                'lecturer_domains' => 'campus.ac.id',
                'student_confirmation_threshold' => 3,
                'student_deadline_minutes' => 30,
                'checkin_open_minutes' => 15,
                'no_show_minutes' => 10,
                'reminder_minutes' => 30,
                'iot_trust_minutes' => 10,
                'max_booking_hours' => 6,
                'open_hour' => 22,
                'close_hour' => 6,
            ])
            ->assertSessionHasErrors('close_hour');
    }

    public function test_settings_page_exposes_editable_branding_and_copy(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings')
                ->where('settings.branding.name', config('mutarobookit.campus_name'))
                ->where('settings.email_domains.student', implode(',', config('mutarobookit.email_domains.student')))
                ->where('settings.email_domains.lecturer', implode(',', config('mutarobookit.email_domains.lecturer')))
                ->whereType('settings.content.group_booking_steps', 'string')
            );
    }

    public function test_admin_can_upload_a_school_logo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->post(route('admin.settings.update'), $this->settingsPayload([
                '_method' => 'put',
                'logo' => UploadedFile::fake()->image('school-logo.png', 240, 240),
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $path = Setting::query()->where('key', 'campus.logo_path')->value('value');

        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_non_administrators_cannot_update_settings(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->put(route('admin.settings.update'), [])
            ->assertForbidden();
    }

    public function test_admin_can_create_a_study_program(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.programs.store'), [
                'code' => 'TI',
                'name' => 'Informatics Engineering',
                'degree_level' => 'D4',
                'department' => 'Computing',
                'description' => 'Applied informatics.',
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('study_programs', ['code' => 'TI', 'name' => 'Informatics Engineering']);
    }

    public function test_registration_rejects_non_campus_email_domains(): void
    {
        $program = StudyProgram::factory()->create();
        $classroom = Classroom::factory()->create(['study_program_id' => $program->id]);

        $this->post('/register', [
            'name' => 'New Student',
            'email' => 'student@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'student',
            'study_program_id' => $program->id,
            'class_id' => $classroom->id,
            'terms' => true,
        ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'student@gmail.com']);
    }

    public function test_registration_accepts_official_student_email_domains(): void
    {
        $program = StudyProgram::factory()->create();
        $classroom = Classroom::factory()->create(['study_program_id' => $program->id]);

        $this->post('/register', [
            'name' => 'New Student',
            'email' => 'new.student@student.campus.ac.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'student',
            'study_program_id' => $program->id,
            'class_id' => $classroom->id,
            'identifier' => 'NIM2026001',
            'terms' => true,
        ])
            ->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'new.student@student.campus.ac.id')->firstOrFail();

        $this->assertTrue($user->isStudent());
        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $user->id,
            'class_id' => $classroom->id,
            'nim' => 'NIM2026001',
        ]);
        $this->assertAuthenticatedAs($user);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function settingsPayload(array $overrides = []): array
    {
        return array_merge([
            'campus_name' => 'Lorem Ipsum',
            'campus_short_name' => 'Lorem',
            'campus_tagline' => 'Dolor Sit Amet',
            'student_domains' => 'student.campus.ac.id',
            'lecturer_domains' => 'campus.ac.id',
            'student_confirmation_threshold' => 3,
            'student_deadline_minutes' => 30,
            'checkin_open_minutes' => 15,
            'no_show_minutes' => 10,
            'reminder_minutes' => 30,
            'iot_trust_minutes' => 10,
            'max_booking_hours' => 6,
            'open_hour' => 6,
            'close_hour' => 22,
            'iot_enabled' => true,
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function roomPayload(): array
    {
        return [
            'code' => 'lab-new',
            'name' => 'New Laboratory',
            'type' => 'laboratory',
            'building' => 'Building C',
            'floor' => '2',
            'room_number' => 'C-201',
            'capacity' => 40,
            'description' => 'Freshly equipped laboratory.',
            'facilities' => 'Projector, Whiteboard, Air conditioning',
            'is_active' => true,
        ];
    }
}
