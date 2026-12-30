<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Database\Seeders\AdminNotificationSeeder;
use Database\Seeders\NotificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_repeatable_notifications_only_for_tala(): void
    {
        $tala = User::factory()->create(['email' => 'tala@gmail.com']);
        $otherUser = User::factory()->create(['email' => 'other@example.com']);

        $this->seed(NotificationSeeder::class);
        $this->seed(NotificationSeeder::class);

        $this->assertSame(5, Notification::query()->where('user_id', $tala->id)->count());
        $this->assertSame(0, Notification::query()->where('user_id', $otherUser->id)->count());
        $this->assertSame(3, $tala->fresh()->unreadNotifications()->count());
    }

    public function test_it_seeds_fake_notifications_for_admins_only_and_is_repeatable(): void
    {
        $admin = User::factory()->admin()->create();
        $secondAdmin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $this->seed(AdminNotificationSeeder::class);
        $this->seed(AdminNotificationSeeder::class);

        foreach ([$admin, $secondAdmin] as $adminUser) {
            $this->assertSame(
                6,
                $adminUser->notifications()->where('type', 'like', 'DemoAdminNotification:%')->count(),
            );
        }

        $this->assertSame(0, $student->notifications()->count());
        $this->actingAs($admin)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('New student joined')
            ->assertSee('Session request received');
    }
}
