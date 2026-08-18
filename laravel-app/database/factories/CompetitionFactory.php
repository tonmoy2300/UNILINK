<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Competition>
 */
class CompetitionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'organizer_id' => User::factory(),
            'date' => fake()->dateTimeBetween('+1 week', '+1 month'),
            'max_participants' => 10,
            'prize_pool' => '$100',
            'status' => 'open',
        ];
    }
}
