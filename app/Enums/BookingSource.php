<?php

namespace App\Enums;

enum BookingSource: string
{
    case Lecturer = 'lecturer';
    case StudentRequest = 'student_request';
    case SpecialEvent = 'special_event';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Lecturer => 'Lecturer booking',
            self::StudentRequest => 'Student group booking',
            self::SpecialEvent => 'Special event',
            self::Admin => 'Administrative booking',
        };
    }
}
