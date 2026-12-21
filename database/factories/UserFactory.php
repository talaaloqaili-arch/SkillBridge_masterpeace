<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('Password123'),
            'bio' => fake()->randomElement([
                'Student exchanging practical skills and learning from the community.',
                'Curious learner who enjoys helping peers grow through shared projects.',
                'I can teach what I know and am always ready to learn something new.',
                'Building new skills one friendly study session at a time.',
            ]),
            'email_verified_at' => now(),
            'role' => User::ROLE_STUDENT,
            'is_active' => true,
        ];
    }

    public function student(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_STUDENT, 'is_active' => true]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_ADMIN]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
