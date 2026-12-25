<?php

namespace App\Rules;

use App\Routing\ReservedSlugs;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidTenantSlug implements ValidationRule
{
    public function __construct(private ?int $ignoreTeamId = null) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        $slug = strtolower(trim($value));

        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            $fail(__('Use lowercase letters, numbers, and hyphens only.'));

            return;
        }

        $reserved = app(ReservedSlugs::class);

        if ($reserved->isReservedForTenant($slug)) {
            $fail(__('This slug is reserved and cannot be used.'));

            return;
        }

        if ($reserved->tenantSlugExists($slug, $this->ignoreTeamId)) {
            $fail(__('This slug is already taken.'));
        }
    }
}
