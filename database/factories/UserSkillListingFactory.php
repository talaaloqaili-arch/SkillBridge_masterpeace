<?php

namespace Database\Factories;

use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkillListing;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserSkillListingFactory extends Factory
{
    protected $model = UserSkillListing::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'skill_id' => Skill::factory(),
            'proficiency_level' => 'intermediate',
            'title' => fn (array $attributes) => ($attributes['listing_type'] ?? UserSkillListing::TYPE_OFFER) === UserSkillListing::TYPE_REQUEST
                ? 'Looking to learn '.Skill::findOrFail($attributes['skill_id'])->name
                : 'I can teach '.Skill::findOrFail($attributes['skill_id'])->name,
            'description' => fn (array $attributes) => ($attributes['listing_type'] ?? UserSkillListing::TYPE_OFFER) === UserSkillListing::TYPE_REQUEST
                ? 'Looking for a fellow student to practise this skill through a friendly exchange.'
                : 'Learn through practical examples, shared projects and supportive peer feedback.',
            'listing_type' => UserSkillListing::TYPE_OFFER,
            'status' => UserSkillListing::STATUS_ACTIVE,
            'day_of_week' => fake()->numberBetween(0, 6),
            'start_time' => '18:00',
            'end_time' => '20:00',
            'timezone' => 'Asia/Amman',
        ];
    }

    public function offering(): static
    {
        return $this->state(fn () => [
            'listing_type' => UserSkillListing::TYPE_OFFER,
            'proficiency_level' => fake()->randomElement(UserSkillListing::KNOWN_LEVELS),
        ]);
    }

    public function request(): static
    {
        return $this->state(fn () => [
            'listing_type' => UserSkillListing::TYPE_REQUEST,
            'proficiency_level' => UserSkillListing::LEARNING,
        ]);
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => UserSkillListing::STATUS_ACTIVE]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => UserSkillListing::STATUS_INACTIVE]);
    }
}
