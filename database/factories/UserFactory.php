<?php

namespace Database\Factories;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '7701'.fake()->unique()->numerify('#######'),
            'email' => fake()->unique()->safeEmail(),
            'password' => self::$password ??= Hash::make('Geek#2026'),
            'role' => Role::User,
        ];
    }

    public function moderator(): static
    {
        return $this->state(fn () => ['role' => Role::Moderator]);
    }
}
