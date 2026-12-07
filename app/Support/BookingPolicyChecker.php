<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

/**
 * Small helper that delegates to policies without throwing authorization
 * exceptions when we only need a boolean for the UI.
 */
class BookingPolicyChecker
{
    public function canCancel(User $user, Booking $booking): bool
    {
        if (! $booking->canBeCancelled()) {
            return false;
        }

        return $user->isAdmin() || ($user->isLecturer() && $booking->lecturer_id === $user->id);
    }

    public function canCheckIn(User $user, Booking $booking): bool
    {
        return $user->isLecturer()
            && $booking->lecturer_id === $user->id
            && $booking->status === BookingStatus::Scheduled
            && $booking->isWithinCheckinWindow();
    }
}
