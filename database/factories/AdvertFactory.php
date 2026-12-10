<?php

namespace Database\Factories;

use App\Enums\AdvertStatus;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AdvertFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => 'Коллекционный набор №'.fake()->numberBetween(10, 99999),
            'body' => fake()->sentence(),
            'price' => fake()->numberBetween(10, 6000).'00.00',
            'views' => fake()->numberBetween(0, 5000),
            'status' => AdvertStatus::Moderation,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => AdvertStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }
}
