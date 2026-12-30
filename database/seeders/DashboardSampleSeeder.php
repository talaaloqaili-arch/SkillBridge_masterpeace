<?php

namespace Database\Seeders;

use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DashboardSampleSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $maya = User::where('email', 'maya@skillbridge.test')->first();
        $leo = User::where('email', 'leo@skillbridge.test')->first();
        $sara = User::where('email', 'sara@skillbridge.test')->first();
        $noah = User::where('email', 'noah@skillbridge.test')->first();
        $omar = User::where('email', 'omar@skillbridge.test')->first();
        $dana = User::where('email', 'dana@skillbridge.test')->first();
        $skills = Skill::pluck('id', 'name');

        if (! $maya || ! $leo || ! $sara || ! $noah || ! $omar || ! $dana) {
            return;
        }

        DB::transaction(function () use ($maya, $leo, $sara, $noah, $omar, $dana, $skills) {
            $mayaPython = SkillListing::query()
                ->where('user_id', $maya->id)
                ->where('title', 'Python essentials — from first lines to a small project')
                ->first();

            if (! $mayaPython) {
                return;
            }

            $active = Exchange::updateOrCreate([
                'listing_id' => $mayaPython->id,
                'requester_id' => $dana->id,
                'recipient_id' => $maya->id,
                'offered_skill_id' => $skills['PHP'],
            ], [
                'message' => 'Hi Maya! I would like to learn Python while building a small Laravel project. I can help you with PHP and Laravel in return.',
                'status' => Exchange::ACTIVE,
                'started_at' => now()->subDay(),
            ]);

            ExchangeSession::query()
                ->where('exchange_id', $active->id)
                ->where('notes', 'Meeting method: Online')
                ->delete();

            ExchangeSession::updateOrCreate([
                'exchange_id' => $active->id,
                'notes' => 'Meeting method: Online · Python kickoff',
            ], [
                'skill_id' => $skills['Python'],
                'scheduled_at' => now()->addDays(3)->setTime(18, 0),
                'duration_minutes' => 75,
                'status' => ExchangeSession::ACCEPTED,
                'teacher_id' => $maya->id,
                'learner_id' => $dana->id,
                'requested_by_id' => $dana->id,
                'meeting_link' => 'https://meet.google.com/skillbridge-python',
            ]);

            ExchangeSession::updateOrCreate([
                'exchange_id' => $active->id,
                'notes' => 'Meeting method: In-person. Location: SkillBridge Community Lounge',
            ], [
                'skill_id' => $skills['Python'],
                'scheduled_at' => now()->addDays(8)->setTime(17, 30),
                'duration_minutes' => 60,
                'status' => ExchangeSession::ACCEPTED,
                'teacher_id' => $maya->id,
                'learner_id' => $dana->id,
                'requested_by_id' => $dana->id,
                'meeting_link' => null,
            ]);

            ExchangeSession::updateOrCreate([
                'exchange_id' => $active->id,
                'notes' => 'Meeting method: Online · Laravel coding',
            ], [
                'skill_id' => $skills['PHP'],
                'scheduled_at' => now()->addDays(11)->setTime(19, 0),
                'duration_minutes' => 60,
                'status' => ExchangeSession::ACCEPTED,
                'teacher_id' => $dana->id,
                'learner_id' => $maya->id,
                'requested_by_id' => $maya->id,
                'meeting_link' => 'https://meet.google.com/skillbridge-laravel',
            ]);

            $pendingRequests = [
                [
                    'requester' => $leo,
                    'offeredSkill' => 'Figma',
                    'message' => 'Hi Maya! I would love to learn Python for small design automations. I can help you with Figma in return.',
                ],
                [
                    'requester' => $noah,
                    'offeredSkill' => 'Excel',
                    'message' => 'Hi Maya! I am learning Python for data analysis. I can teach Excel formulas and dashboards in return.',
                ],
                [
                    'requester' => $sara,
                    'offeredSkill' => 'Social Media Marketing',
                    'message' => 'Hi Maya! I want to automate campaign reports with Python. I can share social media campaign strategies.',
                ],
                [
                    'requester' => $omar,
                    'offeredSkill' => 'Premiere Pro',
                    'message' => 'Hi Maya! I would like to build a Python side project. I can help you edit your project videos in Premiere Pro.',
                ],
            ];

            foreach ($pendingRequests as $pending) {
                Exchange::updateOrCreate([
                    'listing_id' => $mayaPython->id,
                    'requester_id' => $pending['requester']->id,
                    'recipient_id' => $maya->id,
                    'offered_skill_id' => $skills[$pending['offeredSkill']],
                ], [
                    'message' => $pending['message'],
                    'status' => Exchange::PENDING,
                    'started_at' => null,
                    'completed_at' => null,
                ]);
            }
        });
    }
}
