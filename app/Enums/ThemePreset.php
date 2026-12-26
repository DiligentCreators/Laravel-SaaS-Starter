<?php

namespace App\Enums;

enum ThemePreset: string
{
    case DiligentRed = 'diligent-red';
    case Indigo = 'indigo';
    case Emerald = 'emerald';
    case Amber = 'amber';
    case Sky = 'sky';
    case Slate = 'slate';
    case Rose = 'rose';

    /**
     * Get the display label for the preset.
     */
    public function label(): string
    {
        return match ($this) {
            self::DiligentRed => 'Diligent Red',
            self::Indigo => 'Indigo',
            self::Emerald => 'Emerald',
            self::Amber => 'Amber',
            self::Sky => 'Sky',
            self::Slate => 'Slate',
            self::Rose => 'Rose',
        };
    }
}
