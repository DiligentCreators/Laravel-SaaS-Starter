<?php

namespace App\Theme;

use App\Enums\ThemePreset;

class ThemePresets
{
    /**
     * Default Central theme used when nothing is stored.
     *
     * @return array{preset: string, light: array{primary: string, accent: string, canvas: string, sidebar: string}, dark: array{primary: string, accent: string, canvas: string, sidebar: string}}
     */
    public function defaults(): array
    {
        return $this->for(ThemePreset::DiligentRed);
    }

    /**
     * Get a complete preset with light and dark tokens.
     *
     * @return array{preset: string, light: array{primary: string, accent: string, canvas: string, sidebar: string}, dark: array{primary: string, accent: string, canvas: string, sidebar: string}}
     */
    public function for(ThemePreset $preset): array
    {
        return match ($preset) {
            ThemePreset::DiligentRed => $this->tokens('diligent-red', '#df163e', '#0ea5e9', '#df163e', '#38bdf8'),
            ThemePreset::Indigo => $this->tokens('indigo', '#4f46e5', '#0ea5e9', '#6366f1', '#38bdf8'),
            ThemePreset::Emerald => $this->tokens('emerald', '#059669', '#0ea5e9', '#10b981', '#38bdf8'),
            ThemePreset::Amber => $this->tokens('amber', '#d97706', '#0ea5e9', '#f59e0b', '#38bdf8'),
            ThemePreset::Sky => $this->tokens('sky', '#0284c7', '#0ea5e9', '#38bdf8', '#7dd3fc'),
            ThemePreset::Slate => $this->tokens('slate', '#334155', '#0ea5e9', '#94a3b8', '#38bdf8'),
            ThemePreset::Rose => $this->tokens('rose', '#e11d48', '#0ea5e9', '#fb7185', '#38bdf8'),
        };
    }

    /**
     * Options for the appearance forms.
     *
     * @return list<array{value: string, label: string, primary: string, light: array{primary: string, accent: string, canvas: string, sidebar: string}, dark: array{primary: string, accent: string, canvas: string, sidebar: string}}>
     */
    public function options(): array
    {
        return array_map(function (ThemePreset $preset): array {
            $tokens = $this->for($preset);

            return [
                'value' => $preset->value,
                'label' => $preset->label(),
                'primary' => $tokens['light']['primary'],
                'light' => $tokens['light'],
                'dark' => $tokens['dark'],
            ];
        }, [
            ThemePreset::DiligentRed,
            ThemePreset::Indigo,
            ThemePreset::Emerald,
            ThemePreset::Amber,
            ThemePreset::Sky,
            ThemePreset::Slate,
        ]);
    }

    /**
     * Build a preset token payload.
     *
     * @return array{preset: string, light: array{primary: string, accent: string, canvas: string, sidebar: string}, dark: array{primary: string, accent: string, canvas: string, sidebar: string}}
     */
    private function tokens(string $preset, string $primary, string $accent, string $darkPrimary, string $darkAccent): array
    {
        return [
            'preset' => $preset,
            'light' => [
                'primary' => $primary,
                'accent' => $accent,
                'canvas' => '#fafafa',
                'sidebar' => '#f4f4f5',
            ],
            'dark' => [
                'primary' => $darkPrimary,
                'accent' => $darkAccent,
                'canvas' => '#09090b',
                'sidebar' => '#18181b',
            ],
        ];
    }
}
