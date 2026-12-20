<?php

namespace Database\Factories;

use App\Enums\TenantDomainType;
use App\Models\Team;
use App\Models\TenantDomain;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TenantDomain>
 */
class TenantDomainFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'hostname' => fake()->unique()->domainName(),
            'type' => TenantDomainType::Custom,
            'verification_token' => Str::random(40),
            'verified_at' => null,
        ];
    }

    /**
     * Indicate that the domain has been verified.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'verified_at' => now(),
        ]);
    }
}
