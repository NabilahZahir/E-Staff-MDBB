<?php

namespace Database\Factories;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('this year', '+3 months');
        $end = (clone $start)->modify('+'.fake()->numberBetween(1, 3).' days');

        return [
            'user_id' => User::factory(),
            'leave_type' => fake()->randomElement(['Cuti Rehat', 'Cuti Sakit', 'Cuti Kecemasan']),
            'leave_type_id' => null,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'total_days' => fake()->numberBetween(1, 3),
            'reason' => fake()->sentence(),
            'status' => fake()->randomElement(['pending', 'approved', 'rejected']),
            'is_legacy' => false,
        ];
    }
}

