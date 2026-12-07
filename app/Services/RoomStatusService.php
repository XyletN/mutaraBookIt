<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomStatusLog;
use Illuminate\Support\Collection;

class RoomStatusService
{
    public const SOURCE_SYSTEM = 'system';

    public const SOURCE_IOT = 'iot';

    public const SOURCE_CHECKIN = 'checkin';

    public const SOURCE_ADMIN = 'admin';

    /**
     * Determine the public room status independently from the booking status.
     */
    public function status(Room $room): RoomStatus
    {
        $now = now();

        $checkedIn = Booking::query()
            ->where('room_id', $room->id)
            ->where('status', BookingStatus::InUse->value)
            ->whereDate('booking_date', $now->toDateString())
            ->whereTime('start_time', '<=', $now->copy()->addMinutes(30)->format('H:i:s'))
            ->whereTime('end_time', '>=', $now->copy()->subMinutes(30)->format('H:i:s'))
            ->exists();

        if ($checkedIn) {
            return RoomStatus::InUse;
        }

        $iotTrusted = $room->iot_occupied
            && $room->iot_last_seen_at
            && $room->iot_last_seen_at->greaterThanOrEqualTo(
                $now->copy()->subMinutes(app(SettingsService::class)->rule('iot_trust_minutes'))
            );

        if ($iotTrusted) {
            return RoomStatus::InUse;
        }

        $hasConfirmedBookingToday = Booking::query()
            ->where('room_id', $room->id)
            ->whereDate('booking_date', $now->toDateString())
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->whereTime('end_time', '>=', $now->format('H:i:s'))
            ->exists();

        return $hasConfirmedBookingToday ? RoomStatus::Scheduled : RoomStatus::Empty;
    }

    public function currentBooking(Room $room): ?Booking
    {
        $now = now();

        return Booking::query()
            ->with(['lecturer', 'classroom.studyProgram', 'course', 'students'])
            ->where('room_id', $room->id)
            ->whereDate('booking_date', $now->toDateString())
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->whereTime('start_time', '<=', $now->format('H:i:s'))
            ->whereTime('end_time', '>=', $now->format('H:i:s'))
            ->orderBy('start_time')
            ->first();
    }

    public function nextBooking(Room $room): ?Booking
    {
        $now = now();

        return Booking::query()
            ->with(['lecturer', 'classroom.studyProgram', 'course'])
            ->where('room_id', $room->id)
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->where(function ($query) use ($now): void {
                $query->whereDate('booking_date', '>', $now->toDateString())
                    ->orWhere(function ($query) use ($now): void {
                        $query->whereDate('booking_date', $now->toDateString())
                            ->whereTime('start_time', '>', $now->format('H:i:s'));
                    });
            })
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->first();
    }

    public function isUnauthorisedOccupancy(Room $room): bool
    {
        if (! $room->iot_occupied || ! $room->iot_last_seen_at) {
            return false;
        }

        $trusted = $room->iot_last_seen_at->greaterThanOrEqualTo(
            now()->subMinutes(app(SettingsService::class)->rule('iot_trust_minutes'))
        );

        if (! $trusted) {
            return false;
        }

        return ! Booking::query()
            ->where('room_id', $room->id)
            ->whereDate('booking_date', now()->toDateString())
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->whereTime('start_time', '<=', now()->format('H:i:s'))
            ->whereTime('end_time', '>=', now()->format('H:i:s'))
            ->exists();
    }

    public function sync(Room $room, string $source = self::SOURCE_SYSTEM, ?Booking $booking = null): RoomStatus
    {
        $status = $this->status($room);
        $last = RoomStatusLog::query()
            ->where('room_id', $room->id)
            ->latest('id')
            ->first();

        $previous = $last?->status;

        if ($previous !== $status->value) {
            RoomStatusLog::query()->create([
                'room_id' => $room->id,
                'booking_id' => $booking?->id,
                'status' => $status->value,
                'previous_status' => $previous,
                'source' => $source,
                'created_at' => now(),
            ]);
        }

        return $status;
    }

    /**
     * @return array<string, string>
     */
    public function summary(): array
    {
        $counts = [
            RoomStatus::Empty->value => 0,
            RoomStatus::Scheduled->value => 0,
            RoomStatus::InUse->value => 0,
        ];

        Room::query()->active()->get()->each(function (Room $room) use (&$counts): void {
            $status = $this->status($room);
            $counts[$status->value]++;
        });

        return $counts;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function displayRooms(): Collection
    {
        return Room::query()
            ->active()
            ->with(['iotDevices'])
            ->orderBy('building')
            ->orderBy('floor')
            ->orderBy('name')
            ->get()
            ->map(function (Room $room): array {
                $status = $this->status($room);
                $current = $this->currentBooking($room);

                return [
                    'id' => $room->id,
                    'name' => $room->name,
                    'code' => $room->code,
                    'building' => $room->building,
                    'floor' => $room->floor,
                    'capacity' => $room->capacity,
                    'status' => $status->value,
                    'status_label' => $status->label(),
                    'unauthorised_occupancy' => $this->isUnauthorisedOccupancy($room),
                    'current_booking' => $current ? [
                        'course' => $current->course?->name,
                        'class' => $current->classroom?->name,
                        'lecturer' => $current->lecturer?->displayName(),
                        'start_time' => substr($current->start_time, 0, 5),
                        'end_time' => substr($current->end_time, 0, 5),
                    ] : null,
                    'next_booking' => ($next = $this->nextBooking($room)) ? [
                        'date' => $next->booking_date->format('Y-m-d'),
                        'start_time' => substr($next->start_time, 0, 5),
                        'end_time' => substr($next->end_time, 0, 5),
                    ] : null,
                ];
            });
    }
}
