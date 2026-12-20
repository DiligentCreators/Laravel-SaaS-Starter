<?php

namespace Database\Factories;

use App\Enums\TenantStatus;
use App\Models\Plan;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'is_personal' => false,
            'status' => TenantStatus::Active,
        ];
    }

    /**
     * Indicate that the team is suspended.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TenantStatus::Suspended,
        ]);
    }

    /**
     * Indicate that the team is deactivated.
     */
    public function deactivated(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TenantStatus::Deactivated,
        ]);
    }

    /**
     * Indicate that the team is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TenantStatus::Archived,
        ]);
    }

    /**
     * Indicate that the team is a personal team.
     */
    public function personal(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_personal' => true,
        ]);
    }

    /**
     * Indicate that the team has been deleted.
     */
    public function trashed(): static
    {
        return $this->state(fn (array $attributes) => [
            'deleted_at' => now(),
        ]);
    }

    /**
     * Configure the model factory.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Team $team): void {
            if ($team->plan_id !== null) {
                return;
            }

            $freePlan = Plan::query()->where('slug', 'free')->first();

            if ($freePlan !== null) {
                $team->forceFill(['plan_id' => $freePlan->id])->save();
            }
        });
    }
}
