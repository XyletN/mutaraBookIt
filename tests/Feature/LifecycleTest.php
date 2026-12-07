<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\IotDevice;
use App\Models\Room;
use App\Models\User;
use App\Notifications\MutaraBookItNotification;
use App\Services\LifecycleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LifecycleTest extends TestCase
{
    use RefreshDatabase;

    private Room $room;

    private User $lecturer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-06-02 10:00:00'));

        $this->room = Room::factory()->create();
        $this->lecturer = User::factory()->lecturer()->create();
    }

    public function test_scheduled_bookings_past_the_no_show_deadline_expire(): void
    {
        Notification::fake();

        $booking = $this->booking([
            'start_time' => '09:00',
            'end_time' => '10:30',
            'status' => BookingStatus::Scheduled->value,
            'checkin_expires_at' => Carbon::parse('2026-06-02 09:10:00'),
        ]);

        app(LifecycleService::class)->run();

        $booking->refresh();

        $this->assertSame(BookingStatus::Expired, $booking->status);
        $this->assertNotNull($booking->cancelled_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.expired']);
        Notification::assertSentTo($this->lecturer, MutaraBookItNotification::class);
    }

    public function test_checked_in_bookings_are_completed_after_their_end_time(): void
    {
        Notification::fake();

        $booking = $this->booking([
            'start_time' => '08:00',
            'end_time' => '09:30',
            'status' => BookingStatus::InUse->value,
            'checked_in_at' => Carbon::parse('2026-06-02 08:00:00'),
        ]);

        app(LifecycleService::class)->run();

        $booking->refresh();

        $this->assertSame(BookingStatus::Completed, $booking->status);
        $this->assertNotNull($booking->completed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.completed']);
    }

    public function test_reminders_are_sent_once_before_the_booking_starts(): void
    {
        Notification::fake();

        $booking = $this->booking([
            'start_time' => '10:20',
            'end_time' => '11:40',
            'status' => BookingStatus::Scheduled->value,
            'checkin_expires_at' => Carbon::parse('2026-06-02 10:30:00'),
        ]);

        app(LifecycleService::class)->run();

        $booking->refresh();

        $this->assertNotNull($booking->reminder_sent_at);
        $this->assertSame(BookingStatus::Scheduled, $booking->status);
        Notification::assertSentTo($this->lecturer, MutaraBookItNotification::class);

        Notification::fake();
        app(LifecycleService::class)->run();

        Notification::assertNothingSent();
    }

    public function test_stale_devices_are_marked_offline(): void
    {
        $device = IotDevice::factory()->create([
            'room_id' => $this->room->id,
            'status' => 'online',
            'last_seen_at' => Carbon::parse('2026-06-02 09:30:00'),
        ]);

        app(LifecycleService::class)->run();

        $this->assertSame('offline', $device->refresh()->status);
    }

    public function test_lifecycle_is_idempotent(): void
    {
        $booking = $this->booking([
            'start_time' => '09:00',
            'end_time' => '10:30',
            'status' => BookingStatus::Scheduled->value,
            'checkin_expires_at' => Carbon::parse('2026-06-02 09:10:00'),
        ]);

        $first = app(LifecycleService::class)->run();
        $second = app(LifecycleService::class)->run();

        $this->assertSame(1, $first['expired_bookings']);
        $this->assertSame(0, $second['expired_bookings']);
        $this->assertSame(BookingStatus::Expired, $booking->refresh()->status);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function booking(array $attributes): Booking
    {
        return Booking::factory()->create(array_merge([
            'room_id' => $this->room->id,
            'lecturer_id' => $this->lecturer->id,
            'requested_by' => $this->lecturer->id,
            'booking_date' => '2026-06-02',
        ], $attributes));
    }
}
