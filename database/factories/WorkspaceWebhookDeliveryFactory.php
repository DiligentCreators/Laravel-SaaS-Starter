<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\WorkspaceWebhook;
use App\Models\WorkspaceWebhookDelivery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkspaceWebhookDelivery>
 */
class WorkspaceWebhookDeliveryFactory extends Factory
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
            'workspace_webhook_id' => WorkspaceWebhook::factory(),
            'event' => 'webhook.test',
            'status' => 'delivered',
            'response_code' => 200,
            'duration_ms' => 120,
            'error' => null,
        ];
    }
}
