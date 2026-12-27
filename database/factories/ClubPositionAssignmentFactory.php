<?php

namespace Database\Factories;

use App\Models\Club;
use App\Models\ClubPositionAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClubPositionAssignment>
 */
class ClubPositionAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'club_id' => Club::factory(),
            'user_id' => User::factory(),
            'position' => 'General Member',
            'assigned_at' => now(),
        ];
    }
}
