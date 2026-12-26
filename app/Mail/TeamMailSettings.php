<?php

namespace App\Mail;

use App\Enums\MailDriver;
use App\Models\Team;
use App\Models\TeamMailSetting;
use App\Product\ProductSettings;

class TeamMailSettings
{
    public function __construct(
        private ProductSettings $productSettings,
        private MailSettings $platformMail,
    ) {}

    /**
     * Determine whether Central currently allows per-workspace mail providers.
     */
    public function overridesAllowed(): bool
    {
        $settings = $this->productSettings->current();

        if ($settings === null) {
            return false;
        }

        return $settings->allow_workspace_mail_override;
    }

    /**
     * Get the stored mail settings for a workspace.
     */
    public function current(Team $team): ?TeamMailSetting
    {
        return TeamMailSetting::query()
            ->withoutTenantScope()
            ->where('team_id', $team->id)
            ->first();
    }

    /**
     * Get the settings shown on the workspace mail tab.
     *
     * @return array<string, mixed>
     */
    public function formState(Team $team): array
    {
        $settings = $this->current($team);
        $platform = $this->platformMail->formState();

        if ($settings === null) {
            return [
                'use_platform_default' => true,
                'mailer' => MailDriver::Log->value,
                'from_address' => '',
                'from_name' => '',
                'smtp_host' => null,
                'smtp_port' => null,
                'smtp_username' => null,
                'smtp_scheme' => 'smtp',
                'smtp_password_configured' => false,
                'smtp_password_last_four' => null,
                'postmark_token_configured' => false,
                'postmark_token_last_four' => null,
                'postmark_message_stream' => null,
                'mailgun_domain' => null,
                'mailgun_region' => 'us',
                'mailgun_username' => null,
                'mailgun_secret_configured' => false,
                'mailgun_secret_last_four' => null,
                'ses_key_configured' => false,
                'ses_key_last_four' => null,
                'ses_secret_configured' => false,
                'ses_secret_last_four' => null,
                'ses_region' => 'us-east-1',
                'platform_mailer' => $platform['mailer'],
                'platform_from_address' => $platform['from_address'],
                'platform_from_name' => $platform['from_name'],
            ];
        }

        return [
            'use_platform_default' => $settings->use_platform_default,
            'mailer' => $settings->mailer instanceof MailDriver
                ? $settings->mailer->value
                : MailDriver::Log->value,
            'from_address' => $settings->from_address ?? '',
            'from_name' => $settings->from_name ?? '',
            'smtp_host' => $settings->smtp_host,
            'smtp_port' => $settings->smtp_port,
            'smtp_username' => $settings->smtp_username,
            'smtp_scheme' => $settings->smtp_scheme ?? 'smtp',
            'smtp_password_configured' => filled($settings->smtp_password),
            'smtp_password_last_four' => $this->lastFour($settings->smtp_password),
            'postmark_token_configured' => filled($settings->postmark_token),
            'postmark_token_last_four' => $this->lastFour($settings->postmark_token),
            'postmark_message_stream' => $settings->postmark_message_stream,
            'mailgun_domain' => $settings->mailgun_domain,
            'mailgun_region' => $settings->mailgun_region ?? 'us',
            'mailgun_username' => $settings->mailgun_username,
            'mailgun_secret_configured' => filled($settings->mailgun_secret),
            'mailgun_secret_last_four' => $this->lastFour($settings->mailgun_secret),
            'ses_key_configured' => filled($settings->ses_key),
            'ses_key_last_four' => $this->lastFour($settings->ses_key),
            'ses_secret_configured' => filled($settings->ses_secret),
            'ses_secret_last_four' => $this->lastFour($settings->ses_secret),
            'ses_region' => $settings->ses_region ?? 'us-east-1',
            'platform_mailer' => $platform['mailer'],
            'platform_from_address' => $platform['from_address'],
            'platform_from_name' => $platform['from_name'],
        ];
    }

    /**
     * Persist workspace mail settings without overwriting blank secrets.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function save(Team $team, array $attributes): TeamMailSetting
    {
        $settings = $this->current($team) ?? new TeamMailSetting(['team_id' => $team->id]);
        $hostChanged = $settings->exists
            && filled($settings->smtp_host)
            && strcasecmp((string) $settings->smtp_host, (string) ($attributes['smtp_host'] ?? '')) !== 0;

        foreach (['smtp_password', 'postmark_token', 'mailgun_secret', 'ses_key', 'ses_secret'] as $secret) {
            if (! filled($attributes[$secret] ?? null)) {
                unset($attributes[$secret]);
            }
        }

        if ($hostChanged && ! filled($attributes['smtp_password'] ?? null)) {
            $attributes['smtp_password'] = null;
        }

        $settings->fill($attributes);
        $settings->team_id = $team->id;
        $settings->save();

        return $settings->refresh();
    }

    /**
     * Return at most the last four characters of a stored secret.
     */
    private function lastFour(?string $secret): ?string
    {
        if (! filled($secret)) {
            return null;
        }

        return substr($secret, -4);
    }
}
