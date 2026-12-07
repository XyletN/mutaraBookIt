<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Room extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPES = [
        'classroom' => 'Classroom',
        'laboratory' => 'Laboratory',
        'auditorium' => 'Auditorium',
        'meeting_room' => 'Meeting room',
        'studio' => 'Studio',
        'other' => 'Other',
    ];

    protected $fillable = [
        'code',
        'name',
        'type',
        'building',
        'floor',
        'room_number',
        'description',
        'capacity',
        'facilities',
        'photo_path',
        'qr_token',
        'is_active',
        'iot_occupied',
        'iot_last_seen_at',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'facilities' => 'array',
            'is_active' => 'boolean',
            'iot_occupied' => 'boolean',
            'iot_last_seen_at' => 'datetime',
            'archived_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Room $room): void {
            $room->qr_token ??= Str::random(48);
        });
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function bookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(RoomStatusLog::class);
    }

    public function iotDevices(): HasMany
    {
        return $this->hasMany(IotDevice::class);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function qrTargetUrl(): string
    {
        return route('rooms.scan', ['token' => $this->qr_token]);
    }

    public function qrImageUrl(): string
    {
        return route('rooms.qr', ['token' => $this->qr_token]);
    }

    public function locationLabel(): string
    {
        return "{$this->building}, Floor {$this->floor} · {$this->room_number}";
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereNull('archived_at');
    }
}
