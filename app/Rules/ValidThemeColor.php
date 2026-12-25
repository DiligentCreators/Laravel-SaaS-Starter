<?php

namespace App\Rules;

use App\Theme\ColorParser;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidThemeColor implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! app(ColorParser::class)->isValid($value)) {
            $fail(__('Enter a color as #rgb, #rrggbb, or oklch().'));
        }
    }
}
