<?php

namespace App\Enums;

enum ThemeMode: string
{
    case Inherit = 'inherit';
    case Custom = 'custom';

    /**
     * Get the display label for the theme mode.
     */
    public function label(): string
    {
        return match ($this) {
            self::Inherit => 'Use Central Default',
            self::Custom => 'Custom Theme',
        };
    }
}
