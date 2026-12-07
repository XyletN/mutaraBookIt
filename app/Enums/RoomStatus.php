<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Empty = 'empty';
    case Scheduled = 'scheduled';
    case InUse = 'in_use';

    public function label(): string
    {
        return match ($this) {
            self::Empty => 'Empty',
            self::Scheduled => 'Scheduled',
            self::InUse => 'In use',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Empty => 'emerald',
            self::Scheduled => 'amber',
            self::InUse => 'rose',
        };
    }
}
