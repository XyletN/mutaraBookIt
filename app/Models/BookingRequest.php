<?php

namespace App\Models;

use App\Enums\BookingRequestStatus;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'match_key',
        'room_id',
        'lecturer_id',
        'class_id',
        'course_id',
        'booking_date',
        'start_time',
        'end_time',
        'status',
        'expires_at',
        'confirmed_booking_id',
        'created_by',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'status' => BookingRequestStatus::class,
            'expires_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmedBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'confirmed_booking_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(BookingMember::class)->orderBy('joined_at');
    }

    public function participantCount(): int
    {
        return $this->members()->count();
    }

    public function threshold(): int
    {
        return max(3, app(SettingsService::class)->rule('student_confirmation_threshold'));
    }

    public function isOpenForSubmissions(): bool
    {
        return $this->status === BookingRequestStatus::Pending
            && now()->lt($this->expires_at);
    }
}
