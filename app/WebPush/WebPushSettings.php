<?php

namespace App\WebPush;

use App\Models\WebPushSetting;
use App\Settings\RuntimeSettingsCache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class WebPushSettings
{
    public function __construct(
        private RuntimeSettingsCache $cache,
        private VapidKeyGenerator $vapidKeyGenerator,
    ) {}

    /**
     * Get the stored Web Push settings, if the table is ready.
     */
    public function current(): ?WebPushSetting
    {
        $attributes = $this->cache->remember(
            RuntimeSettingsCache::WEB_PUSH,
            'web_push_settings',
            function (): ?array {
                try {
                    if (! Schema::hasTable('web_push_settings')) {
                        return null;
                    }
                } catch (Throwable) {
                    return null;
                }

                return WebPushSetting::query()->first()?->getAttributes();
            },
        );

        if (! is_array($attributes)) {
            return null;
        }

        return (new WebPushSetting)->newFromBuilder($attributes);
    }

    /**
     * Get the settings shown in the platform Web Push form.
     *
     * @return array{
     *     enabled: bool,
     *     vapid_public_key: string|null,
     *     vapid_private_key_configured: bool,
     *     vapid_subject: string|null
     * }
     */
    public function formState(): array
    {
        $settings = $this->current();

        return [
            'enabled' => $settings === null ? false : $settings->enabled,
            'vapid_public_key' => $settings?->vapid_public_key ?: $this->fallbackPublicKey(),
            'vapid_private_key_configured' => filled($settings?->vapid_private_key) || filled($this->fallbackPrivateKey()),
            'vapid_subject' => $settings?->vapid_subject ?: $this->fallbackSubject(),
        ];
    }

    /**
     * Values that may be shared with the browser.
     *
     * @return array{enabled: bool, publicKey: string|null, ready: bool}
     */
    public function browserState(): array
    {
        return [
            'enabled' => $this->isEnabled(),
            'publicKey' => $this->isReady() ? $this->publicKey() : null,
            'ready' => $this->isReady(),
        ];
    }

    /**
     * Persist Web Push settings without overwriting a blank private key.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function save(array $attributes): WebPushSetting
    {
        $settings = $this->current() ?? new WebPushSetting;

        if (! filled($attributes['vapid_private_key'] ?? null)) {
            unset($attributes['vapid_private_key']);
        }

        $settings->fill($attributes);
        $settings->save();

        return $settings->refresh();
    }

    /**
     * Generate and store a new VAPID key pair.
     */
    public function generateKeys(): WebPushSetting
    {
        $keys = $this->vapidKeyGenerator->generate();
        $settings = $this->current() ?? new WebPushSetting;

        $settings->fill([
            'vapid_public_key' => $keys['publicKey'],
            'vapid_private_key' => $keys['privateKey'],
            'vapid_subject' => $settings->vapid_subject ?: $this->fallbackSubject() ?: $this->defaultSubject(),
        ]);
        $settings->save();

        return $settings->refresh();
    }

    /**
     * Determine whether Web Push is turned on.
     */
    public function isEnabled(): bool
    {
        $settings = $this->current();

        return $settings !== null && $settings->enabled;
    }

    /**
     * Determine whether Web Push can send and accept subscriptions.
     */
    public function isReady(): bool
    {
        return $this->isEnabled()
            && filled($this->publicKey())
            && filled($this->privateKey())
            && filled($this->subject());
    }

    public function publicKey(): ?string
    {
        $settings = $this->current();

        return filled($settings?->vapid_public_key) ? $settings->vapid_public_key : $this->fallbackPublicKey();
    }

    public function privateKey(): ?string
    {
        $settings = $this->current();

        return filled($settings?->vapid_private_key) ? $settings->vapid_private_key : $this->fallbackPrivateKey();
    }

    public function subject(): ?string
    {
        $settings = $this->current();

        return filled($settings?->vapid_subject) ? $settings->vapid_subject : $this->fallbackSubject();
    }

    private function fallbackPublicKey(): ?string
    {
        $value = config('webpush.fallback.public_key');

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function fallbackPrivateKey(): ?string
    {
        $value = config('webpush.fallback.private_key');

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function fallbackSubject(): ?string
    {
        $value = config('webpush.fallback.subject');

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function defaultSubject(): string
    {
        $from = config('mail.from.address');

        if (is_string($from) && $from !== '') {
            return 'mailto:'.$from;
        }

        return (string) config('app.url');
    }
}
