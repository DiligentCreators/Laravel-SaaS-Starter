<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceLine>
 */
class InvoiceLineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'type' => 'workspace',
            'module_key' => null,
            'description' => 'Workspace subscription',
            'quantity' => 1,
            'unit_amount_minor' => 2500,
            'amount_minor' => 2500,
        ];
    }
}
