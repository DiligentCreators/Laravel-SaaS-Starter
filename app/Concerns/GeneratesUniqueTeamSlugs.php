<?php

namespace App\Concerns;

use App\Models\Team;
use App\Routing\ReservedSlugs;
use Illuminate\Support\Str;

trait GeneratesUniqueTeamSlugs
{
    /**
     * Generate a unique slug for the team.
     */
    protected static function generateUniqueTeamSlug(string $name, ?int $excludeId = null): string
    {
        $defaultSlug = Str::slug($name);
        $reserved = app(ReservedSlugs::class);

        if ($defaultSlug === '' || $reserved->isReservedForTenant($defaultSlug)) {
            $defaultSlug = ($defaultSlug === '' ? 'workspace' : $defaultSlug).'-workspace';
        }

        $query = static::withTrashed()
            ->where(function ($query) use ($defaultSlug) {
                $query->where('slug', $defaultSlug)
                    ->orWhere('slug', 'like', $defaultSlug.'-%');
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $existingSlugs = $query->pluck('slug');

        $maxSuffix = $existingSlugs
            ->map(function (string $slug) use ($defaultSlug): ?int {
                if ($slug === $defaultSlug) {
                    return 0;
                } elseif (preg_match('/^'.preg_quote($defaultSlug, '/').'-(\d+)$/', $slug, $matches)) {
                    return (int) $matches[1];
                }

                return null;
            })
            ->filter(fn (?int $suffix) => $suffix !== null)
            ->max() ?? 0;

        $suffix = $existingSlugs->isEmpty() ? 0 : $maxSuffix + 1;

        do {
            $candidate = $suffix === 0 ? $defaultSlug : $defaultSlug.'-'.$suffix;
            $suffix++;
        } while (
            $reserved->isReservedForTenant($candidate)
            || static::withTrashed()
                ->where('slug', $candidate)
                ->when($excludeId, fn ($query) => $query->where('id', '!=', $excludeId))
                ->exists()
        );

        return $candidate;
    }
}
