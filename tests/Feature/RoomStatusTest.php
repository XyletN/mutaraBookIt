<?php

namespace Tests\Feature;

use App\Enums\BookingRequestStatus;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Room;
use App\Models\RoomStatusLog;
use App\Models\User;
use App\Services\RoomStatusService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomStatusTest extends TestCase
{
    use RefreshDatabase;

    private Room $room;

    private RoomStatusService $status;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-06-02 08:00:00'));

        $this->room = Room::factory()->create();
        $this->status = app(RoomStatusService::class);
    }

    public function test_room_is_empty_when_no_booking_exists(): void
    {
        $this->assertSame('empty', $this->status->status($this->room)->value);
    }

    public function test_confirmed_booking_today_marks_the_room_as_scheduled(): void
    {
        $this->booking([
            'start_time' => '10:00',
            'end_time' => '11:40',
            'status' => BookingStatus::Scheduled->value,
        ]);

        $this->assertSame('scheduled', $this->status->status($this->room)->value);
    }

    public function test_checked_in_booking_marks_the_room_as_in_use(): void
    {
        $this->booking([
            'start_time' => '07:30',
            'end_time' => '09:00',
            'status' => BookingStatus::InUse->value,
            'checked_in_at' => now(),
        ]);

        $this->assertSame('in_use', $this->status->status($this->room)->value);
    }

    public function test_iot_occupancy_is_trusted_only_while_fresh(): void
    {
        $this->room->update([
            'iot_occupied' => true,
            'iot_last_seen_at' => now(),
        ]);

        $this->assertSame('in_use', $this->status->status($this->room)->value);

        $this->travelTo(Carbon::parse('2026-06-02 08:25:00'));

        $this->assertSame('empty', $this->status->status($this->room)->value);
    }

    public function test_pending_booking_requests_never_change_room_status(): void
    {
        BookingRequest::factory()->create([
            'room_id' => $this->room->id,
            'booking_date' => '2026-06-02',
            'start_time' => '10:00',
            'end_time' => '11:40',
            'status' => BookingRequestStatus::Pending->value,
            'expires_at' => now()->addDay(),
        ]);

        $this->assertSame('empty', $this->status->status($this->room)->value);
    }

    public function test_cancelled_booking_does_not_keep_the_room_scheduled(): void
    {
        $this->booking([
            'start_time' => '10:00',
            'end_time' => '11:40',
            'status' => BookingStatus::Cancelled->value,
            'cancelled_at' => now(),
        ]);

        $this->assertSame('empty', $this->status->status($this->room)->value);
    }

    public function test_status_changes_are_written_to_the_log(): void
    {
        $this->status->sync($this->room);

        $this->assertDatabaseHas('room_status_logs', [
            'room_id' => $this->room->id,
            'status' => 'empty',
            'source' => RoomStatusService::SOURCE_SYSTEM,
        ]);

        $this->booking([
            'start_time' => '10:00',
            'end_time' => '11:40',
            'status' => BookingStatus::Scheduled->value,
        ]);

        $this->status->sync($this->room);

        $this->assertSame(2, RoomStatusLog::query()->where('room_id', $this->room->id)->count());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function booking(array $attributes): Booking
    {
        return Booking::factory()->create(array_merge([
            'room_id' => $this->room->id,
            'lecturer_id' => User::factory()->lecturer()->create()->id,
            'booking_date' => '2026-06-02',
            'checkin_expires_at' => Carbon::parse('2026-06-02 10:10:00'),
        ], $attributes));
    }
}
