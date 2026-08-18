<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\LinkupRequest>
 */
class LinkupRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'category' => 'Hangout',
            'location' => fake()->city(),
            'starts_at' => fake()->dateTimeBetween('+1 day', '+1 week'),
            'status' => 'open',
        ];
    }
}
