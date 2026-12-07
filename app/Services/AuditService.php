<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class AuditService
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function record(
        string $action,
        string $description,
        ?Model $subject = null,
        array $meta = [],
        ?User $actor = null
    ): void {
        try {
            $request = app()->runningInConsole() ? null : request();

            AuditLog::query()->create([
                'user_id' => ($actor ?? auth()->user())?->id,
                'action' => $action,
                'description' => $description,
                'auditable_type' => $subject?->getMorphClass(),
                'auditable_id' => $subject?->getKey(),
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'meta' => $meta ?: null,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
