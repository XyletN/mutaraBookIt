<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isLecturer() && $booking->lecturer_id === $user->id) {
            return true;
        }

        return $user->isStudent() && $booking->students()->whereKey($user->id)->exists();
    }

    public function cancel(User $user, Booking $booking): bool
    {
        if (! $booking->canBeCancelled()) {
            return false;
        }

        return $user->isAdmin() || ($user->isLecturer() && $booking->lecturer_id === $user->id);
    }

    public function checkIn(User $user, Booking $booking): bool
    {
        return $user->isLecturer() && $booking->lecturer_id === $user->id;
    }
}
