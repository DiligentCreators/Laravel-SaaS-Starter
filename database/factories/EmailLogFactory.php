<?php

namespace Database\Factories;

use App\Enums\EmailLogOrigin;
use App\Enums\EmailLogStatus;
use App\Models\EmailLog;
use App\Models\Team;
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
            'team_id' => null,
            'origin' => EmailLogOrigin::Central,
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

    /**
     * Stamp the log as Central mail.
     */
    public function central(): static
    {
        return $this->state(fn (array $attributes): array => [
            'origin' => EmailLogOrigin::Central,
            'team_id' => null,
        ]);
    }

    /**
     * Stamp the log as mail belonging to the given tenant.
     */
    public function tenant(Team $team): static
    {
        return $this->state(fn (array $attributes): array => [
            'origin' => EmailLogOrigin::Tenant,
            'team_id' => $team->id,
        ]);
    }
}
