<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\WorkspaceWebhook;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WorkspaceWebhook>
 */
class WorkspaceWebhookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $secret = 'whsec_'.Str::lower(Str::random(40));

        return [
            'team_id' => Team::factory(),
            'url' => 'https://example.com/hooks',
            'description' => 'Workspace events',
            'events' => ['team.settings.updated'],
            'signing_secret' => $secret,
            'secret_last_four' => substr($secret, -4),
            'is_active' => true,
        ];
    }
}
