<?php

namespace App\Enums;

enum BookingRequestStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Collecting participants',
            self::Confirmed => 'Confirmed',
            self::Expired => 'Expired',
            self::Cancelled => 'Cancelled',
        };
    }
}
