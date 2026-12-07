<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_clear_their_notifications_without_deleting_another_users_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $notificationId = (string) Str::uuid();
        $otherNotificationId = (string) Str::uuid();
        $user->notifications()->create([
            'id' => $notificationId,
            'type' => 'test',
            'data' => ['kind' => 'generic', 'message' => 'Private notification'],
        ]);
        $otherUser->notifications()->create([
            'id' => $otherNotificationId,
            'type' => 'test',
            'data' => ['kind' => 'generic', 'message' => 'Another user notification'],
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('الرئيسية')
            ->assertDontSee(__('ui.back_to_feed'))
            ->assertSee(__('ui.clear_notifications'))
            ->assertSee('onsubmit="return confirm(', false);

        $this->actingAs($user)
            ->delete(route('notifications.destroy'))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', __('ui.notifications_cleared'));

        $this->assertDatabaseMissing('notifications', ['id' => $notificationId]);
        $this->assertDatabaseHas('notifications', ['id' => $otherNotificationId]);
    }

    public function test_guest_is_redirected_to_login_when_clearing_notifications(): void
    {
        $this->delete(route('notifications.destroy'))
            ->assertRedirect(route('login'));
    }
}
