<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_public_rooms(): void
    {
        $room = Room::factory()->create(['name' => 'Public Hall']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Public Hall');
    }

    public function test_room_detail_page_renders_for_active_room(): void
    {
        $room = Room::factory()->create();

        $this->get(route('rooms.show', $room))->assertOk();
    }

    public function test_archived_room_detail_page_is_not_found(): void
    {
        $room = Room::factory()->create(['archived_at' => now(), 'is_active' => false]);

        $this->get(route('rooms.show', $room))->assertNotFound();
    }

    public function test_schedule_and_display_pages_render(): void
    {
        Room::factory()->create();

        $this->get(route('schedule'))->assertOk();
        $this->get(route('display'))->assertOk();
    }

    public function test_scanning_a_room_qr_requires_authentication(): void
    {
        $room = Room::factory()->create();

        $this->get(route('rooms.scan', ['token' => $room->qr_token]))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_student_is_redirected_to_the_room_after_scanning(): void
    {
        $room = Room::factory()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('rooms.scan', ['token' => $room->qr_token]))
            ->assertRedirect(route('rooms.show', ['room' => $room, 'scan' => 1]));
    }

    public function test_room_qr_image_is_served_as_svg(): void
    {
        $room = Room::factory()->create();

        $this->get(route('rooms.qr', ['token' => $room->qr_token]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_room_status_api_returns_live_rooms(): void
    {
        $room = Room::factory()->create();

        $this->getJson('/api/rooms/status')
            ->assertOk()
            ->assertJsonPath('rooms.0.name', $room->name)
            ->assertJsonStructure([
                'generated_at',
                'summary' => ['occupied', 'scheduled', 'empty'],
                'rooms',
            ]);
    }
}
