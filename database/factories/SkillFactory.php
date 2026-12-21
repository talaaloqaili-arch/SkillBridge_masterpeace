<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class SkillFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'description' => 'A practical skill students can teach, practise and exchange on SkillBridge.',
        ];
    }

    public function python(): static
    {
        return $this->state(fn () => [
            'name' => 'Python',
            'description' => 'Build programming fundamentals and small automation projects with Python.',
        ]);
    }

    public function figma(): static
    {
        return $this->state(fn () => [
            'name' => 'Figma',
            'description' => 'Practise wireframes, components and interactive prototypes.',
        ]);
    }

    public function excel(): static
    {
        return $this->state(fn () => [
            'name' => 'Excel',
            'description' => 'Learn formulas, pivot tables and clear data visualisation.',
        ]);
    }

    public function englishConversation(): static
    {
        return $this->state(fn () => [
            'name' => 'English Conversation',
            'description' => 'Practise everyday spoken English in a supportive setting.',
        ]);
    }

    public function premierePro(): static
    {
        return $this->state(fn () => [
            'name' => 'Premiere Pro',
            'description' => 'Learn video editing, pacing and basic colour correction.',
        ]);
    }
}
