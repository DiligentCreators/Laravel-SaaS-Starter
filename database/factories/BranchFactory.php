<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city();

        return [
            'team_id' => Team::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'is_default' => false,
        ];
    }

    /**
     * Indicate that the branch is the team's default branch.
     */
    public function default(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Main',
            'slug' => 'main',
            'is_default' => true,
        ]);
    }
}
