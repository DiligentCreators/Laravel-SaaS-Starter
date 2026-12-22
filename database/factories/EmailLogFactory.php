<?php

namespace Database\Factories;

use App\Enums\EmailLogStatus;
use App\Models\EmailLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailLog>
 */
class EmailLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mailer' => 'log',
            'status' => EmailLogStatus::Sent,
            'from_address' => 'hello@example.com',
            'from_name' => 'DC SaaS Foundation',
            'to' => [
                ['address' => fake()->safeEmail(), 'name' => fake()->name()],
            ],
            'cc' => null,
            'bcc' => null,
            'reply_to' => null,
            'subject' => fake()->sentence(4),
            'html_body' => '<p>'.fake()->sentence().'</p>',
            'text_body' => fake()->sentence(),
            'message_id' => fake()->uuid(),
            'error' => null,
            'sent_at' => now(),
            'failed_at' => null,
        ];
    }
}
