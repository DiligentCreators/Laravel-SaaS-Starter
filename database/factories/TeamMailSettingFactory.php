<?php

namespace Database\Factories;

use App\Enums\MailDriver;
use App\Models\Team;
use App\Models\TeamMailSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMailSetting>
 */
class TeamMailSettingFactory extends Factory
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
            'use_platform_default' => true,
            'mailer' => MailDriver::Log,
            'from_address' => 'workspace@example.com',
            'from_name' => 'Workspace Mail',
        ];
    }

    /**
     * Indicate that the workspace uses a custom SMTP provider.
     */
    public function customSmtp(): static
    {
        return $this->state(fn (array $attributes) => [
            'use_platform_default' => false,
            'mailer' => MailDriver::Smtp,
            'smtp_host' => 'smtp.example.com',
            'smtp_port' => 587,
            'smtp_username' => 'workspace',
            'smtp_password' => 'workspace-smtp-secret',
            'smtp_scheme' => 'smtp',
        ]);
    }
}
