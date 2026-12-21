<?php

namespace Database\Factories;

use App\Models\Exchange;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use App\Models\UserSkillListing;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExchangeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'listing_id' => SkillListing::factory(),
            'offered_skill_id' => Skill::factory(),
            'requester_id' => User::factory(),
            // The recipient is always the listing owner.
            'recipient_id' => fn (array $attributes) => SkillListing::findOrFail($attributes['listing_id'])->user_id,
            'message' => fake()->randomElement([
                'I would love to learn this skill and share what I know in return.',
                'Your listing matches what I am hoping to learn. Let us exchange skills!',
                'I can offer practical sessions in my skill in return for your guidance.',
            ]),
            'status' => Exchange::PENDING,
        ];
    }

    public function withRequesterOffer(): static
    {
        return $this->afterCreating(function (Exchange $exchange): void {
            $requester = $exchange->requester;
            if ($requester->role !== User::ROLE_STUDENT) {
                return;
            }

            $skill = $exchange->offeredSkill;
            $requester->listings()->firstOrCreate(
                ['skill_id' => $skill->id, 'listing_type' => UserSkillListing::TYPE_OFFER],
                [
                    'proficiency_level' => 'intermediate',
                    'title' => 'I can teach '.$skill->name,
                    'description' => 'Learn through practical examples and supportive peer feedback.',
                    'status' => UserSkillListing::STATUS_ACTIVE,
                    'day_of_week' => 1,
                    'start_time' => '18:00',
                    'end_time' => '20:00',
                    'timezone' => 'Asia/Amman',
                ],
            );
        });
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => Exchange::PENDING,
            'started_at' => null,
            'completed_at' => null,
        ]);
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'status' => Exchange::ACTIVE,
            'started_at' => now()->subDays(3),
            'completed_at' => null,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => Exchange::COMPLETED, 'started_at' => now()->subDays(20), 'completed_at' => now()->subDay()]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => Exchange::CANCELLED]);
    }
}
