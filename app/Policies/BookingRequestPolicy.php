<?php

namespace App\Policies;

use App\Enums\BookingRequestStatus;
use App\Models\BookingRequest;
use App\Models\User;

class BookingRequestPolicy
{
    public function view(User $user, BookingRequest $bookingRequest): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $bookingRequest->members()->where('student_id', $user->id)->exists();
    }

    public function withdraw(User $user, BookingRequest $bookingRequest): bool
    {
        return $bookingRequest->status === BookingRequestStatus::Pending
            && $bookingRequest->members()->where('student_id', $user->id)->exists();
    }
}
