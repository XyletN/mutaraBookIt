<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_protected_areas(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('lecturer.dashboard'))->assertRedirect(route('login'));
        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
    }

    public function test_students_cannot_access_administrator_or_lecturer_areas(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('lecturer.dashboard'))->assertForbidden();
    }

    public function test_lecturers_cannot_access_administrator_or_student_areas(): void
    {
        $lecturer = User::factory()->lecturer()->create();

        $this->actingAs($lecturer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($lecturer)->get(route('student.dashboard'))->assertForbidden();
    }

    public function test_administrators_can_access_the_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_lecturers_can_access_their_dashboard(): void
    {
        $lecturer = User::factory()->lecturer()->create();

        $this->actingAs($lecturer)->get(route('lecturer.dashboard'))->assertOk();
    }

    public function test_students_can_access_their_dashboard(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get(route('student.dashboard'))->assertOk();
    }

    public function test_inactive_accounts_are_logged_out(): void
    {
        $user = User::factory()->admin()->inactive()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_authenticated_users_are_redirected_from_guest_pages(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get(route('login'))->assertRedirect();
    }
}
