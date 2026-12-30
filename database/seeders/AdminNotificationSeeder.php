<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminNotificationSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Admin notification demo data can only be seeded locally.');
        }

        $admins = User::query()->where('role', User::ROLE_ADMIN)->get();

        if ($admins->isEmpty()) {
            throw new RuntimeException('Create an admin account before seeding admin notifications.');
        }

        $faker = fake();
        $items = [
            [
                'key' => 'new-student',
                'title' => 'New student joined',
                'body' => $faker->name().' joined the SkillBridge community.',
                'url' => route('admin.users.index'),
                'icon' => 'fa-user-plus',
                'read' => false,
            ],
            [
                'key' => 'new-listing',
                'title' => 'New skill listing',
                'body' => $faker->name().' shared a new '.$faker->randomElement(['Python', 'Figma', 'Excel', 'English']).' listing.',
                'url' => route('admin.listings.index'),
                'icon' => 'fa-book-open',
                'read' => false,
            ],
            [
                'key' => 'new-report',
                'title' => 'Report awaiting review',
                'body' => $faker->name().' submitted a report that needs your attention.',
                'url' => route('admin.reports.index'),
                'icon' => 'fa-flag',
                'read' => true,
            ],
            [
                'key' => 'payment-review',
                'title' => 'Payment pending review',
                'body' => $faker->name().' submitted a payment for admin review.',
                'url' => route('admin.payments.index'),
                'icon' => 'fa-credit-card',
                'read' => false,
            ],
            [
                'key' => 'new-exchange',
                'title' => 'New exchange request',
                'body' => $faker->name().' requested a new skill exchange.',
                'url' => route('admin.exchanges.index'),
                'icon' => 'fa-right-left',
                'read' => true,
            ],
            [
                'key' => 'session-request',
                'title' => 'Session request received',
                'body' => 'A student requested a session for an active exchange.',
                'url' => route('admin.sessions.index'),
                'icon' => 'fa-calendar-check',
                'read' => false,
            ],
        ];

        foreach ($admins as $admin) {
            foreach ($items as $item) {
                $createdAt = now()->subMinutes($faker->numberBetween(60, 1440));
                $notification = $admin->notifications()->updateOrCreate(
                    ['type' => 'DemoAdminNotification:'.$item['key']],
                    [
                        'data' => [
                            'title' => $item['title'],
                            'body' => $item['body'],
                            'url' => $item['url'],
                            'icon' => $item['icon'],
                        ],
                        'read_at' => $item['read'] ? $createdAt->copy()->addMinutes(5) : null,
                    ],
                );

                $notification->forceFill([
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ])->save();
            }
        }
    }
}
