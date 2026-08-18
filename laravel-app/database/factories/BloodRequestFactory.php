<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\BloodRequest>
 */
class BloodRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requester_id' => User::factory(),
            'blood_group' => fake()->randomElement(['A+', 'B+', 'O+', 'AB+', 'O-']),
            'reason' => fake()->sentence(),
            'urgency' => 'Normal',
            'status' => 'open',
        ];
    }
}
