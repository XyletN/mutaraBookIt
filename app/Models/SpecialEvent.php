<?php

namespace App\Models;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SpecialEvent extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'booking_id',
        'event_name',
        'description',
        'room_id',
        'class_id',
        'created_by',
        'event_date',
        'start_time',
        'end_time',
        'responsible_person',
        'department',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function buildBookingAttributes(): array
    {
        return [
            'room_id' => $this->room_id,
            'booking_date' => $this->event_date->format('Y-m-d'),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'source' => BookingSource::SpecialEvent->value,
            'status' => BookingStatus::Scheduled->value,
            'notes' => $this->event_name,
        ];
    }
}
