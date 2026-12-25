<?php

namespace App\Mail;

use App\Enums\MailDelivery as MailDeliveryMode;
use App\Enums\MailDriver;
use App\Models\MailSetting;
use App\Settings\RuntimeSettingsCache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MailSettings
{
    public function __construct(private RuntimeSettingsCache $cache) {}

    /**
     * Get the stored platform mail settings, if the table is ready.
     */
    public function current(): ?MailSetting
    {
        $attributes = $this->cachedAttributes();

        if (is_array($attributes) && ! array_key_exists('ses_region', $attributes)) {
            $this->cache->forget(RuntimeSettingsCache::MAIL);
            $attributes = $this->cachedAttributes();
        }

        if (! is_array($attributes)) {
            return null;
        }

        return (new MailSetting)->newFromBuilder($attributes);
    }

    /**
     * Load cached mail setting attributes.
     *
     * @return array<string, mixed>|null
     */
    private function cachedAttributes(): ?array
    {
        return $this->cache->remember(
            RuntimeSettingsCache::MAIL,
            'mail_settings',
            function (): ?array {
                try {
                    if (! Schema::hasTable('mail_settings')) {
                        return null;
                    }
                } catch (Throwable) {
                    return null;
                }

                return MailSetting::query()->first()?->getAttributes();
            },
        );
    }

    /**
     * Get the settings shown in the platform mail form.
     *
     * @return array{
     *     mailer: string,
     *     delivery: string,
     *     from_address: string,
     *     from_name: string,
     *     smtp_host: string|null,
     *     smtp_port: int|null,
     *     smtp_username: string|null,
     *     smtp_scheme: string|null,
     *     smtp_password_configured: bool,
     *     postmark_token_configured: bool,
     *     postmark_message_stream: string|null,
     *     mailgun_domain: string|null,
     *     mailgun_region: string,
     *     mailgun_username: string|null,
     *     mailgun_secret_configured: bool,
     *     ses_key_configured: bool,
     *     ses_secret_configured: bool,
     *     ses_region: string
     * }
     */
    public function formState(): array
    {
        $settings = $this->current();

        return [
            'mailer' => $settings->mailer->value ?? (string) config('mail.default', MailDriver::Log->value),
            'delivery' => $settings->delivery->value ?? MailDeliveryMode::Queue->value,
            'from_address' => $settings->from_address ?? (string) config('mail.from.address'),
            'from_name' => $settings->from_name ?? (string) config('mail.from.name'),
            'smtp_host' => $settings->smtp_host ?? config('mail.mailers.smtp.host'),
            'smtp_port' => $settings->smtp_port ?? (int) config('mail.mailers.smtp.port'),
            'smtp_username' => $settings->smtp_username ?? config('mail.mailers.smtp.username'),
            'smtp_scheme' => $settings->smtp_scheme ?? config('mail.mailers.smtp.scheme'),
            'smtp_password_configured' => filled($settings?->smtp_password) || filled(config('mail.mailers.smtp.password')),
            'postmark_token_configured' => filled($settings?->postmark_token) || filled(config('services.postmark.key')),
            'postmark_message_stream' => $settings->postmark_message_stream ?? config('mail.mailers.postmark.message_stream_id'),
            'mailgun_domain' => $settings->mailgun_domain ?? config('services.mailgun.domain'),
            'mailgun_region' => $settings->mailgun_region ?? 'us',
            'mailgun_username' => $settings->mailgun_username ?? config('services.mailgun.username'),
            'mailgun_secret_configured' => filled($settings?->mailgun_secret) || filled(config('services.mailgun.secret')),
            'ses_key_configured' => filled($settings?->ses_key) || filled(config('services.ses.key')),
            'ses_secret_configured' => filled($settings?->ses_secret) || filled(config('services.ses.secret')),
            'ses_region' => $settings->ses_region ?? (string) config('services.ses.region', 'us-east-1'),
        ];
    }

    /**
     * Persist platform mail settings without overwriting blank secrets.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function save(array $attributes): MailSetting
    {
        $settings = $this->current() ?? new MailSetting;

        foreach (['smtp_password', 'postmark_token', 'mailgun_secret', 'ses_key', 'ses_secret'] as $secret) {
            if (! filled($attributes[$secret] ?? null)) {
                unset($attributes[$secret]);
            }
        }

        $settings->fill($attributes);
        $settings->save();

        return $settings->refresh();
    }
}
