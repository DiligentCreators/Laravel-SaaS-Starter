<?php

namespace App\Rules;

use App\Routing\ReservedSlugs;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidCentralPrefix implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('Enter a valid Central URL prefix.'));

            return;
        }

        $prefix = strtolower(trim($value));

        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $prefix) !== 1) {
            $fail(__('Use lowercase letters, numbers, and hyphens only.'));

            return;
        }

        if (strlen($prefix) < 3 || strlen($prefix) > 32) {
            $fail(__('The Central URL prefix must be between 3 and 32 characters.'));

            return;
        }

        $reserved = app(ReservedSlugs::class);

        if ($reserved->isReservedForCentral($prefix)) {
            $fail(__('This prefix is reserved.'));

            return;
        }

        if ($reserved->tenantSlugExists($prefix)) {
            $fail(__('A workspace already uses this slug.'));
        }
    }
}
