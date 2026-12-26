<?php

namespace App\Mail;

class EmailBodyRedactor
{
    /**
     * Redact authentication tokens, signed URLs, and similar secrets from stored bodies.
     */
    public function redact(?string $body): ?string
    {
        if ($body === null || $body === '') {
            return $body;
        }

        $redacted = preg_replace(
            '#https?://[^\s"\'<>]+#i',
            '[redacted-url]',
            $body,
        ) ?? $body;

        $redacted = preg_replace(
            '#/(?:reset-password|email/verify)/[^\s"\'<>]+#i',
            '/[redacted-path]',
            $redacted,
        ) ?? $redacted;

        $redacted = preg_replace(
            '/\b(?:token|signature|expires|hash)=([^&\s"\'<>]+)/i',
            '[redacted-secret]',
            $redacted,
        ) ?? $redacted;

        return $redacted;
    }
}
