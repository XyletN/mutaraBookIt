<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\IotDeviceStatus;
use App\Models\Booking;
use App\Models\IotDevice;
use App\Models\Room;

class LifecycleService
{
    public function __construct(
        private readonly StudentBookingService $studentBookings,
        private readonly BookingService $bookings,
        private readonly RoomStatusService $roomStatus,
        private readonly NotificationService $notifications,
        private readonly SettingsService $settings,
    ) {}

    /**
     * Idempotent lifecycle pass. Safe to run as often as needed.
     *
     * @return array<string, int>
     */
    public function run(): array
    {
        $expiredRequests = $this->studentBookings->expireDueRequests();

        $expiredBookings = 0;
        $completedBookings = 0;
        $reminders = 0;

        Booking::query()
            ->where('status', BookingStatus::Scheduled->value)
            ->whereNotNull('checkin_expires_at')
            ->where('checkin_expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(50, function ($bookings) use (&$expiredBookings): void {
                foreach ($bookings as $booking) {
                    $this->bookings->expire($booking);
                    $expiredBookings++;
                }
            });

        Booking::query()
            ->where('status', BookingStatus::InUse->value)
            ->whereDate('booking_date', '<=', now()->toDateString())
            ->orderBy('id')
            ->chunkById(50, function ($bookings) use (&$completedBookings): void {
                foreach ($bookings as $booking) {
                    if ($booking->endAt()->isPast()) {
                        $this->bookings->complete($booking);
                        $completedBookings++;
                    }
                }
            });

        Booking::query()
            ->where('status', BookingStatus::Scheduled->value)
            ->where('checkin_expires_at', null)
            ->whereDate('booking_date', '<=', now()->toDateString())
            ->orderBy('id')
            ->chunkById(50, function ($bookings) use (&$completedBookings): void {
                foreach ($bookings as $booking) {
                    if ($booking->endAt()->isPast()) {
                        $this->bookings->complete($booking);
                        $completedBookings++;
                    }
                }
            });

        $reminderWindow = now()->addMinutes($this->settings->rule('reminder_minutes'));

        Booking::query()
            ->with(['room', 'lecturer', 'students', 'course'])
            ->where('status', BookingStatus::Scheduled->value)
            ->whereNull('reminder_sent_at')
            ->whereDate('booking_date', now()->toDateString())
            ->whereTime('start_time', '>', now()->format('H:i:s'))
            ->whereTime('start_time', '<=', $reminderWindow->format('H:i:s'))
            ->orderBy('id')
            ->chunkById(50, function ($bookings) use (&$reminders): void {
                foreach ($bookings as $booking) {
                    $booking->update(['reminder_sent_at' => now()]);
                    $this->notifications->sendMany(
                        collect([$booking->lecturer])->merge($booking->students),
                        'Reservation starts soon',
                        "{$booking->reference} starts at ".substr($booking->start_time, 0, 5)." in {$booking->room->name}.",
                        'info',
                        route('notifications.index'),
                        ['booking_id' => $booking->id],
                    );
                    $reminders++;
                }
            });

        Room::query()->active()->chunkById(100, function ($rooms): void {
            foreach ($rooms as $room) {
                $this->roomStatus->sync($room);
            }
        });

        $this->markStaleDevicesOffline();

        return [
            'expired_requests' => $expiredRequests,
            'expired_bookings' => $expiredBookings,
            'completed_bookings' => $completedBookings,
            'reminders' => $reminders,
        ];
    }

    private function markStaleDevicesOffline(): void
    {
        IotDevice::query()
            ->where('status', IotDeviceStatus::Online->value)
            ->where(function ($query): void {
                $query->whereNull('last_seen_at')
                    ->orWhere('last_seen_at', '<', now()->subMinutes(config('mutarobookit.iot.heartbeat_timeout_minutes', 5)));
            })
            ->update(['status' => IotDeviceStatus::Offline->value]);
    }
}
