<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\MutaraBookItNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Throwable;

class NotificationService
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function send(
        ?User $user,
        string $title,
        string $message,
        string $category = 'info',
        ?string $url = null,
        array $meta = []
    ): void {
        if (! $user || ! $user->is_active) {
            return;
        }

        try {
            Notification::send($user, new MutaraBookItNotification(
                title: $title,
                message: $message,
                category: $category,
                url: $url,
                meta: $meta,
            ));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @param  iterable<User|null>  $users
     * @param  array<string, mixed>  $meta
     */
    public function sendMany(
        iterable $users,
        string $title,
        string $message,
        string $category = 'info',
        ?string $url = null,
        array $meta = []
    ): void {
        $recipients = Collection::make($users)
            ->filter()
            ->unique('id')
            ->values();

        foreach ($recipients as $user) {
            $this->send($user, $title, $message, $category, $url, $meta);
        }
    }
}
