<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\MutaraBookItNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_view_their_notifications(): void
    {
        $user = User::factory()->lecturer()->create();

        Notification::send($user, new MutaraBookItNotification(
            title: 'Booking confirmed',
            message: 'Your room is ready.',
            category: 'success',
            url: route('notifications.index'),
        ));

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk();

        $this->assertSame(1, $user->unreadNotifications()->count());
    }

    public function test_users_can_mark_a_notification_as_read(): void
    {
        $user = User::factory()->lecturer()->create();

        Notification::send($user, new MutaraBookItNotification('Title', 'Message'));

        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->refresh()->read_at);
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_users_can_mark_all_notifications_as_read(): void
    {
        $user = User::factory()->lecturer()->create();

        Notification::send($user, new MutaraBookItNotification('First', 'Message'));
        Notification::send($user, new MutaraBookItNotification('Second', 'Message'));

        $this->actingAs($user)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_opening_a_notification_marks_it_read_and_redirects(): void
    {
        $user = User::factory()->lecturer()->create();

        Notification::send($user, new MutaraBookItNotification(
            title: 'Booking confirmed',
            message: 'Message',
            url: route('lecturer.dashboard'),
        ));

        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->get(route('notifications.open', $notification->id))
            ->assertRedirect(route('lecturer.dashboard'));

        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_users_cannot_read_another_users_notification(): void
    {
        $owner = User::factory()->lecturer()->create();
        $stranger = User::factory()->lecturer()->create();

        Notification::send($owner, new MutaraBookItNotification('Title', 'Message'));

        $notification = $owner->notifications()->firstOrFail();

        $this->actingAs($stranger)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();
    }
}
