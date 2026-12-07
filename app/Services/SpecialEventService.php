<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\SpecialEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SpecialEventService
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly RoomStatusService $roomStatus,
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $admin, array $data): SpecialEvent
    {
        return DB::transaction(function () use ($admin, $data): SpecialEvent {
            $booking = $this->bookings->createAdministrativeBooking($admin, [
                'room_id' => $data['room_id'],
                'class_id' => $data['class_id'] ?? null,
                'course_id' => null,
                'lecturer_id' => null,
                'booking_date' => $data['event_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'source' => BookingSource::SpecialEvent->value,
                'notes' => $data['event_name'],
            ]);

            $event = SpecialEvent::query()->create([
                'booking_id' => $booking->id,
                'event_name' => $data['event_name'],
                'description' => $data['description'] ?? null,
                'room_id' => $data['room_id'],
                'class_id' => $data['class_id'] ?? null,
                'created_by' => $admin->id,
                'event_date' => $data['event_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'responsible_person' => $data['responsible_person'],
                'department' => $data['department'] ?? null,
                'status' => 'scheduled',
            ]);

            $this->audit->record(
                'special_event.created',
                "Special event {$event->event_name} scheduled in {$booking->room->name}.",
                $event,
                ['booking_id' => $booking->id],
                $admin,
            );

            return $event->load(['booking.room', 'room', 'classroom']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $admin, SpecialEvent $event, array $data): SpecialEvent
    {
        return DB::transaction(function () use ($admin, $event, $data): SpecialEvent {
            $event = SpecialEvent::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $booking = $event->booking;

            if (! $booking) {
                throw ValidationException::withMessages([
                    'event' => 'This special event has no linked reservation.',
                ]);
            }

            if ($booking->status === BookingStatus::Completed || $booking->status === BookingStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'event' => 'Completed or cancelled events cannot be edited.',
                ]);
            }

            $this->bookings->assertNoConflict(
                $booking->room,
                $data['event_date'],
                $data['start_time'],
                $data['end_time'],
                $booking->id,
            );

            $booking->update([
                'room_id' => $data['room_id'],
                'class_id' => $data['class_id'] ?? null,
                'booking_date' => $data['event_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'notes' => $data['event_name'],
            ]);

            $event->update([
                'event_name' => $data['event_name'],
                'description' => $data['description'] ?? null,
                'room_id' => $data['room_id'],
                'class_id' => $data['class_id'] ?? null,
                'event_date' => $data['event_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'responsible_person' => $data['responsible_person'],
                'department' => $data['department'] ?? null,
            ]);

            $this->roomStatus->sync($booking->room, RoomStatusService::SOURCE_ADMIN, $booking);
            $this->audit->record('special_event.updated', "Special event {$event->event_name} updated.", $event, [], $admin);

            return $event->refresh()->load(['booking.room', 'room', 'classroom']);
        });
    }

    public function cancel(User $admin, SpecialEvent $event, string $reason): SpecialEvent
    {
        return DB::transaction(function () use ($admin, $event, $reason): SpecialEvent {
            $event = SpecialEvent::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($event->booking) {
                try {
                    $this->bookings->cancel($event->booking, $admin, $reason, true);
                } catch (ValidationException) {
                    // Already inactive; still close the event record.
                }
            }

            $event->update([
                'status' => 'cancelled',
            ]);

            $this->audit->record('special_event.cancelled', "Special event {$event->event_name} cancelled.", $event, ['reason' => $reason], $admin);

            return $event->refresh();
        });
    }
}
