<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Notification demo data can only be seeded locally.');
        }

        $user = User::query()->where('email', 'tala@gmail.com')->firstOrFail();
        $notifications = [
            [
                'key' => 'exchange-request',
                'title' => 'New exchange request',
                'body' => 'Maya Haddad wants to exchange skills for "Figma mentoring".',
                'url' => route('exchanges.requests'),
                'icon' => 'fa-right-left',
                'minutes_ago' => 12,
                'read' => false,
            ],
            [
                'key' => 'new-message',
                'title' => 'New message from Maya Haddad',
                'body' => 'Are you available this week to plan our next session?',
                'url' => route('messages.index'),
                'icon' => 'fa-comment',
                'minutes_ago' => 35,
                'read' => false,
            ],
            [
                'key' => 'exchange-accepted',
                'title' => 'Exchange request accepted',
                'body' => 'Maya Haddad accepted your request for "Figma mentoring".',
                'url' => route('exchanges.active'),
                'icon' => 'fa-circle-check',
                'minutes_ago' => 90,
                'read' => true,
            ],
            [
                'key' => 'session-request',
                'title' => 'New session request',
                'body' => 'A Figma mentoring session has been requested for this week.',
                'url' => route('sessions.index'),
                'icon' => 'fa-calendar-check',
                'minutes_ago' => 180,
                'read' => false,
            ],
            [
                'key' => 'exchange-completed',
                'title' => 'Exchange completed',
                'body' => 'Your Figma exchange is complete. Leave a review for your partner.',
                'url' => route('reviews.index'),
                'icon' => 'fa-circle-check',
                'minutes_ago' => 1440,
                'read' => true,
            ],
        ];

        foreach ($notifications as $item) {
            $createdAt = now()->subMinutes($item['minutes_ago']);
            $notification = $user->notifications()->updateOrCreate(
                [
                    'type' => 'DemoNotification:'.$item['key'],
                ],
                [
                    'data' => [
                        'title' => $item['title'],
                        'body' => $item['body'],
                        'url' => $item['url'],
                        'icon' => $item['icon'],
                    ],
                    'read_at' => $item['read'] ? $createdAt : null,
                ],
            );

            $notification->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
        }
    }
}
