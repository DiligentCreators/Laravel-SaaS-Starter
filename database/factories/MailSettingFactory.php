<?php

namespace Database\Factories;

use App\Enums\MailDelivery;
use App\Enums\MailDriver;
use App\Models\MailSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MailSetting>
 */
class MailSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mailer' => MailDriver::Log,
            'delivery' => MailDelivery::Request,
            'from_address' => 'hello@example.com',
            'from_name' => 'DC SaaS Foundation',
            'smtp_host' => null,
            'smtp_port' => null,
            'smtp_username' => null,
            'smtp_password' => null,
            'smtp_scheme' => null,
            'postmark_token' => null,
            'postmark_message_stream' => null,
            'mailgun_domain' => null,
            'mailgun_region' => null,
            'mailgun_username' => null,
            'mailgun_secret' => null,
            'ses_key' => null,
            'ses_secret' => null,
            'ses_region' => null,
        ];
    }

    /**
     * Indicate that mail should be delivered through the queue.
     */
    public function queued(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery' => MailDelivery::Queue,
        ]);
    }

    /**
     * Indicate that Postmark is the active mailer.
     */
    public function postmark(): static
    {
        return $this->state(fn (array $attributes) => [
            'mailer' => MailDriver::Postmark,
            'postmark_token' => 'postmark-server-token',
            'postmark_message_stream' => 'outbound',
        ]);
    }

    /**
     * Indicate that Mailgun is the active mailer.
     */
    public function mailgun(): static
    {
        return $this->state(fn (array $attributes) => [
            'mailer' => MailDriver::Mailgun,
            'mailgun_domain' => 'mg.example.com',
            'mailgun_region' => 'us',
            'mailgun_username' => 'postmaster@mg.example.com',
            'mailgun_secret' => 'mailgun-smtp-password',
        ]);
    }

    /**
     * Indicate that Amazon SES is the active mailer.
     */
    public function ses(): static
    {
        return $this->state(fn (array $attributes) => [
            'mailer' => MailDriver::Ses,
            'ses_key' => 'AKIATESTACCESSKEY',
            'ses_secret' => 'ses-secret-access-key',
            'ses_region' => 'us-east-1',
        ]);
    }
}
