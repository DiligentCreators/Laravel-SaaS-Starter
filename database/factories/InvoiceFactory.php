<?php

namespace Database\Factories;

use App\Enums\BillingMode;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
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
            'number' => 'INV-'.fake()->unique()->numerify('######'),
            'status' => InvoiceStatus::Open,
            'billing_mode' => BillingMode::PerWorkspace,
            'currency' => 'usd',
            'total_minor' => 2500,
            'due_at' => now()->addDays(14),
            'paid_at' => null,
        ];
    }

    /**
     * Indicate that the invoice is paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    /**
     * Indicate that the invoice is overdue.
     */
    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::Overdue,
            'due_at' => now()->subDay(),
        ]);
    }
}
