<?php

namespace App\Theme;

class ThemeCss
{
    /**
     * Render a style tag body using only normalized hex tokens.
     *
     * @param  array{light: array<string, mixed>, dark: array<string, mixed>}  $theme
     */
    public function render(array $theme): string
    {
        return 'html:root{'.$this->declarations($theme['light']).'}html.dark{'.$this->declarations($theme['dark']).'}';
    }

    /**
     * Build CSS custom properties from expanded tokens.
     *
     * @param  array<string, mixed>  $mode
     */
    private function declarations(array $mode): string
    {
        $primary = $this->hex($mode['primary'] ?? null);
        $foreground = $this->hex($mode['primaryForeground'] ?? null);
        $hover = $this->hex($mode['primaryHover'] ?? null);
        $accent = $this->hex($mode['accent'] ?? null);
        $canvas = $this->hex($mode['canvas'] ?? null);
        $sidebar = $this->hex($mode['sidebar'] ?? null);
        $soft = $this->hex($mode['primarySoft'] ?? null);
        $softText = $this->hex($mode['primarySoftText'] ?? null);
        $text = $this->hex($mode['primaryText'] ?? null);
        $ring = $this->hex($mode['ring'] ?? $mode['primary'] ?? null);

        if ($primary === null || $foreground === null || $hover === null || $accent === null || $canvas === null || $sidebar === null) {
            return '';
        }

        $soft ??= $primary;
        $softText ??= $foreground;
        $text ??= $primary;
        $ring ??= $primary;

        return implode('', [
            '--brand-primary:'.$primary.';',
            '--brand-primary-hover:'.$hover.';',
            '--brand-primary-foreground:'.$foreground.';',
            '--brand-primary-soft:'.$soft.';',
            '--brand-primary-soft-text:'.$softText.';',
            '--brand-primary-text:'.$text.';',
            '--brand-accent:'.$accent.';',
            '--brand-ring:'.$ring.';',
            '--surface-canvas:'.$canvas.';',
            '--sidebar-bg:'.$sidebar.';',
            '--bg-canvas:'.$canvas.';',
            '--primary:'.$primary.';',
            '--primary-hover:'.$hover.';',
            '--primary-foreground:'.$foreground.';',
            '--primary-soft:'.$soft.';',
            '--primary-soft-text:'.$softText.';',
            '--primary-text:'.$text.';',
            '--ring:'.$ring.';',
            '--background:'.$canvas.';',
            '--sidebar:'.$sidebar.';',
            '--sidebar-primary:'.$primary.';',
            '--sidebar-primary-foreground:'.$foreground.';',
            '--sidebar-ring:'.$ring.';',
        ]);
    }

    /**
     * Accept only strict lowercase #rrggbb values.
     */
    private function hex(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^#[0-9a-f]{6}$/', $value) !== 1) {
            return null;
        }

        return $value;
    }
}
