<?php

namespace App\Models;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Services\SettingsService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference',
        'room_id',
        'lecturer_id',
        'class_id',
        'course_id',
        'requested_by',
        'source',
        'booking_date',
        'start_time',
        'end_time',
        'status',
        'checked_in_at',
        'checked_in_by',
        'checked_out_at',
        'completed_at',
        'cancelled_at',
        'cancellation_reason',
        'checkin_expires_at',
        'reminder_sent_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'status' => BookingStatus::class,
            'source' => BookingSource::class,
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'checkin_expires_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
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

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'booking_student', 'booking_id', 'student_id')
            ->withTimestamps();
    }

    public function specialEvent(): HasOne
    {
        return $this->hasOne(SpecialEvent::class);
    }

    public function bookingRequest(): HasOne
    {
        return $this->hasOne(BookingRequest::class, 'confirmed_booking_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(RoomStatusLog::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            BookingStatus::Scheduled->value,
            BookingStatus::InUse->value,
            BookingStatus::PendingConfirmation->value,
        ]);
    }

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->whereIn('status', [
            BookingStatus::Scheduled->value,
            BookingStatus::InUse->value,
        ]);
    }

    public function startAt(): Carbon
    {
        return Carbon::parse($this->booking_date->format('Y-m-d').' '.$this->start_time);
    }

    public function endAt(): Carbon
    {
        return Carbon::parse($this->booking_date->format('Y-m-d').' '.$this->end_time);
    }

    public function checkinOpensAt(): Carbon
    {
        return $this->startAt()->subMinutes(app(SettingsService::class)->rule('checkin_open_minutes'));
    }

    public function checkinDeadline(): Carbon
    {
        return $this->startAt()->addMinutes(app(SettingsService::class)->rule('no_show_minutes'));
    }

    public function isWithinCheckinWindow(): bool
    {
        $now = now();

        return $now->greaterThanOrEqualTo($this->checkinOpensAt())
            && $now->lessThanOrEqualTo($this->checkinDeadline());
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [
            BookingStatus::Scheduled,
            BookingStatus::PendingConfirmation,
        ], true) && $this->endAt()->isFuture();
    }

    public function isActiveNow(): bool
    {
        if ($this->status !== BookingStatus::InUse) {
            return false;
        }

        return now()->between($this->startAt()->subMinutes(30), $this->endAt()->addMinutes(30));
    }
}
