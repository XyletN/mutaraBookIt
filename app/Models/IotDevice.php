<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class IotDevice extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'room_id',
        'name',
        'device_uid',
        'token_hash',
        'token_last_four',
        'status',
        'firmware_version',
        'last_seen_at',
        'last_occupancy_at',
        'is_active',
        'meta',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'last_occupancy_at' => 'datetime',
            'is_active' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(IotLog::class);
    }

    public static function generateCredentials(): array
    {
        $plain = Str::random(48);

        return [
            'device_uid' => 'esp32-'.Str::lower(Str::random(10)),
            'token' => $plain,
            'token_hash' => Hash::make($plain),
            'token_last_four' => substr($plain, -4),
        ];
    }

    public function verifyToken(string $token): bool
    {
        return Hash::check($token, $this->token_hash);
    }

    public function clearRoomOccupancy(): void
    {
        if ($this->room_id) {
            Room::query()->whereKey($this->room_id)->update([
                'iot_occupied' => false,
                'iot_last_seen_at' => now(),
            ]);
        }
    }
}
