<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'description' => 'A SkillBridge category where students share practical knowledge and learn together.',
        ];
    }

    public function programming(): static
    {
        return $this->state(fn () => [
            'name' => 'Programming',
            'description' => 'Learn coding fundamentals, web development and software project skills.',
        ]);
    }

    public function design(): static
    {
        return $this->state(fn () => [
            'name' => 'UI/UX Design',
            'description' => 'Explore user research, interface design and prototyping.',
        ]);
    }

    public function marketing(): static
    {
        return $this->state(fn () => [
            'name' => 'Digital Marketing',
            'description' => 'Share skills in social media, search optimisation and copywriting.',
        ]);
    }

    public function dataAnalysis(): static
    {
        return $this->state(fn () => [
            'name' => 'Data Analysis',
            'description' => 'Turn data into useful insights with spreadsheets and dashboards.',
        ]);
    }

    public function languages(): static
    {
        return $this->state(fn () => [
            'name' => 'Languages',
            'description' => 'Practise speaking, reading and writing with other students.',
        ]);
    }

    public function videoEditing(): static
    {
        return $this->state(fn () => [
            'name' => 'Video Editing',
            'description' => 'Learn editing workflows, pacing and visual storytelling.',
        ]);
    }
}
