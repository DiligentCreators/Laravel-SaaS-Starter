<?php

namespace App\Rules;

use App\Webhooks\SafeWebhookUrl as WebhookUrlGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class SafeWebhookUrl implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('Enter a valid HTTPS webhook URL.');

            return;
        }

        $reason = app(WebhookUrlGuard::class)->reason($value, false);

        if ($reason !== null) {
            $fail($reason);
        }
    }
}
