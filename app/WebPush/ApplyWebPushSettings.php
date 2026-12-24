<?php

namespace App\WebPush;

class ApplyWebPushSettings
{
    public function __construct(private WebPushSettings $webPushSettings) {}

    /**
     * Apply stored Web Push settings to the runtime configuration.
     */
    public function apply(): void
    {
        config([
            'webpush.enabled' => $this->webPushSettings->isEnabled(),
            'webpush.vapid.public_key' => $this->webPushSettings->publicKey(),
            'webpush.vapid.private_key' => $this->webPushSettings->privateKey(),
            'webpush.vapid.subject' => $this->webPushSettings->subject(),
        ]);
    }
}
