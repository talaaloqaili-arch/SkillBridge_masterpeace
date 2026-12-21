<?php

namespace Database\Seeders;

use App\Models\Exchange;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use App\Models\UserSkillListing;
use Illuminate\Database\Seeder;

class ExchangePagesSeeder extends Seeder
{
    private const PEERS = [
        ['Rana Demo 01', 'exchange-peer-01@skillbridge.test'],
        ['Yousef Demo 02', 'exchange-peer-02@skillbridge.test'],
        ['Nour Demo 03', 'exchange-peer-03@skillbridge.test'],
        ['Adam Demo 04', 'exchange-peer-04@skillbridge.test'],
        ['Laila Demo 05', 'exchange-peer-05@skillbridge.test'],
        ['Kareem Demo 06', 'exchange-peer-06@skillbridge.test'],
        ['Hala Demo 07', 'exchange-peer-07@skillbridge.test'],
        ['Zaid Demo 08', 'exchange-peer-08@skillbridge.test'],
        ['Mira Demo 09', 'exchange-peer-09@skillbridge.test'],
        ['Tariq Demo 10', 'exchange-peer-10@skillbridge.test'],
    ];

    public function run(): void
    {
        $maya = User::query()->where('email', 'maya@skillbridge.test')->firstOrFail();
        $skills = Skill::query()->orderBy('id')->limit(count(self::PEERS) * 2)->get();
        $python = Skill::query()->where('name', 'Python')->firstOrFail();

        if ($skills->count() < count(self::PEERS) * 2) {
            throw new \RuntimeException('Exchange page demo seeding requires at least 20 skills.');
        }

        $mayaListing = SkillListing::query()->updateOrCreate(
            ['user_id' => $maya->id, 'title' => 'Exchange demo: Python coaching'],
            [
                'skill_id' => $python->id,
                'proficiency_level' => 'advanced',
                'description' => 'A demo listing for incoming exchange requests.',
                'listing_type' => UserSkillListing::TYPE_OFFER,
                'status' => UserSkillListing::STATUS_ACTIVE,
                'day_of_week' => 1,
                'start_time' => '18:00',
                'end_time' => '20:00',
                'timezone' => 'Asia/Amman',
            ],
        );

        $peers = [];
        foreach (self::PEERS as $index => [$name, $email]) {
            $peer = User::query()->firstOrNew(['email' => $email]);
            $peer->fill([
                'name' => $name,
                'password' => UserSeeder::PASSWORD,
                'bio' => 'Demo student for exchange requests and active exchanges.',
                'email_verified_at' => now(),
            ]);
            $peer->role = User::ROLE_STUDENT;
            $peer->is_active = true;
            $peer->save();

            $requestSkill = $skills[$index];
            $activeSkill = $skills[$index + count(self::PEERS)];
            $requestListing = SkillListing::query()->updateOrCreate(
                ['user_id' => $peer->id, 'title' => 'Exchange demo request: '.$requestSkill->name],
                [
                    'skill_id' => $requestSkill->id,
                    'proficiency_level' => 'advanced',
                    'description' => 'A demo listing for an outgoing exchange request.',
                    'listing_type' => UserSkillListing::TYPE_OFFER,
                    'status' => UserSkillListing::STATUS_ACTIVE,
                    'day_of_week' => $index % 7,
                    'start_time' => '18:00',
                    'end_time' => '20:00',
                    'timezone' => 'Asia/Amman',
                ],
            );
            $activeListing = SkillListing::query()->updateOrCreate(
                ['user_id' => $peer->id, 'title' => 'Exchange demo active: '.$activeSkill->name],
                [
                    'skill_id' => $activeSkill->id,
                    'proficiency_level' => 'advanced',
                    'description' => 'A demo listing for an active skill exchange.',
                    'listing_type' => UserSkillListing::TYPE_OFFER,
                    'status' => UserSkillListing::STATUS_ACTIVE,
                    'day_of_week' => ($index + 1) % 7,
                    'start_time' => '18:00',
                    'end_time' => '20:00',
                    'timezone' => 'Asia/Amman',
                ],
            );

            $peers[] = [
                'user' => $peer,
                'requestSkill' => $requestSkill,
                'requestListing' => $requestListing,
                'activeSkill' => $activeSkill,
                'activeListing' => $activeListing,
            ];
        }

        $peerIds = array_map(fn (array $peer) => $peer['user']->id, $peers);
        $peerListingIds = array_map(
            fn (array $peer) => $peer['requestListing']->id,
            $peers,
        );
        $peerActiveListingIds = array_map(
            fn (array $peer) => $peer['activeListing']->id,
            $peers,
        );

        Exchange::query()
            ->where('recipient_id', $maya->id)
            ->where('listing_id', $mayaListing->id)
            ->whereIn('requester_id', $peerIds)
            ->delete();

        Exchange::query()
            ->where('requester_id', $maya->id)
            ->whereIn('recipient_id', $peerIds)
            ->whereIn('listing_id', $peerListingIds)
            ->where('status', Exchange::PENDING)
            ->delete();

        Exchange::query()
            ->where('requester_id', $maya->id)
            ->whereIn('recipient_id', $peerIds)
            ->whereIn('listing_id', $peerActiveListingIds)
            ->where('status', Exchange::ACTIVE)
            ->delete();

        foreach ($peers as $index => $peer) {
            Exchange::factory()->pending()->create([
                'listing_id' => $mayaListing->id,
                'requester_id' => $peer['user']->id,
                'recipient_id' => $maya->id,
                'offered_skill_id' => $peer['requestSkill']->id,
                'message' => 'I would like to learn Python in exchange for '.$peer['requestSkill']->name.'.',
                'created_at' => now()->subMinutes($index),
            ]);

            Exchange::factory()->pending()->create([
                'listing_id' => $peer['requestListing']->id,
                'requester_id' => $maya->id,
                'recipient_id' => $peer['user']->id,
                'offered_skill_id' => $python->id,
                'message' => 'I would like to learn '.$peer['requestSkill']->name.' in exchange for Python.',
                'created_at' => now()->subMinutes($index),
            ]);

            Exchange::factory()->active()->create([
                'listing_id' => $peer['activeListing']->id,
                'requester_id' => $maya->id,
                'recipient_id' => $peer['user']->id,
                'offered_skill_id' => $python->id,
                'message' => 'Active demo exchange: Python for '.$peer['activeSkill']->name.'.',
                'started_at' => now()->subDays($index + 1),
            ]);
        }
    }
}
