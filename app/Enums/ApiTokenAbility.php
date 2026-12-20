<?php

namespace App\Enums;

enum ApiTokenAbility: string
{
    case UserRead = 'user:read';
    case TeamsRead = 'teams:read';
    case EntitlementsRead = 'entitlements:read';

    /**
     * Get the display label for the ability.
     */
    public function label(): string
    {
        return match ($this) {
            self::UserRead => 'Read profile',
            self::TeamsRead => 'Read teams',
            self::EntitlementsRead => 'Read entitlements',
        };
    }

    /**
     * Get every ability value.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
