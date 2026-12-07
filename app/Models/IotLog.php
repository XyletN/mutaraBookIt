<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IotLog extends Model
{
    protected $fillable = [
        'iot_device_id',
        'room_id',
        'type',
        'occupied',
        'payload',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'occupied' => 'boolean',
            'payload' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(IotDevice::class, 'iot_device_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
