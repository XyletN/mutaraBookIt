<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingConfirmation = 'pending_confirmation';
    case Scheduled = 'scheduled';
    case InUse = 'in_use';
    case Completed = 'completed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingConfirmation => 'Pending confirmation',
            self::Scheduled => 'Scheduled',
            self::InUse => 'In use',
            self::Completed => 'Completed',
            self::Expired => 'Expired',
            self::Cancelled => 'Cancelled',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Scheduled, self::InUse, self::PendingConfirmation], true);
    }
}
