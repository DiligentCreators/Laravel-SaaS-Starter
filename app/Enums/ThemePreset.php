<?php

namespace App\Enums;

enum ThemePreset: string
{
    case Indigo = 'indigo';
    case Emerald = 'emerald';
    case Amber = 'amber';
    case Rose = 'rose';
    case Sky = 'sky';
    case Slate = 'slate';

    /**
     * Get the display label for the preset.
     */
    public function label(): string
    {
        return match ($this) {
            self::Indigo => 'Indigo',
            self::Emerald => 'Emerald',
            self::Amber => 'Amber',
            self::Rose => 'Rose',
            self::Sky => 'Sky',
            self::Slate => 'Slate',
        };
    }
}
