<?php

namespace App\Theme;

class ThemeTokens
{
    public function __construct(
        private ColorParser $parser,
        private Contrast $contrast,
        private ThemePresets $presets,
    ) {}

    /**
     * Normalize stored theme JSON into a complete token set.
     *
     * @param  array<string, mixed>|null  $theme
     * @return array{preset: string, light: array{primary: string, accent: string, canvas: string, sidebar: string}, dark: array{primary: string, accent: string, canvas: string, sidebar: string}}
     */
    public function normalize(?array $theme): array
    {
        $defaults = $this->presets->defaults();

        if ($theme === null) {
            return $defaults;
        }

        $preset = is_string($theme['preset'] ?? null) ? $theme['preset'] : $defaults['preset'];
        $light = $this->normalizeMode(is_array($theme['light'] ?? null) ? $theme['light'] : [], $defaults['light']);
        $darkInput = is_array($theme['dark'] ?? null) ? $theme['dark'] : [];
        $dark = $darkInput === []
            ? $this->deriveDark($light)
            : $this->normalizeMode($darkInput, $this->deriveDark($light));

        return [
            'preset' => $preset,
            'light' => $light,
            'dark' => $dark,
        ];
    }

    /**
     * Merge a workspace override over the Central theme.
     *
     * @param  array{preset: string, light: array{primary: string, accent: string, canvas: string, sidebar: string}, dark: array{primary: string, accent: string, canvas: string, sidebar: string}}  $central
     * @param  array<string, mixed>|null  $workspace
     * @return array{preset: string, light: array{primary: string, accent: string, canvas: string, sidebar: string}, dark: array{primary: string, accent: string, canvas: string, sidebar: string}}
     */
    public function merge(array $central, ?array $workspace): array
    {
        if ($workspace === null) {
            return $central;
        }

        $lightInput = is_array($workspace['light'] ?? null) ? $workspace['light'] : $workspace;
        $darkInput = is_array($workspace['dark'] ?? null) ? $workspace['dark'] : [];

        $light = [
            'primary' => $this->parser->normalize($lightInput['primary'] ?? null) ?? $central['light']['primary'],
            'accent' => $this->parser->normalize($lightInput['accent'] ?? null) ?? $central['light']['accent'],
            'canvas' => $this->parser->normalize($lightInput['canvas'] ?? null) ?? $central['light']['canvas'],
            'sidebar' => $this->parser->normalize($lightInput['sidebar'] ?? null) ?? $central['light']['sidebar'],
        ];
        $derivedDark = $this->deriveDark($light);

        return [
            'preset' => is_string($workspace['preset'] ?? null) ? (string) $workspace['preset'] : $central['preset'],
            'light' => $light,
            'dark' => [
                'primary' => $this->parser->normalize($darkInput['primary'] ?? null) ?? $derivedDark['primary'],
                'accent' => $this->parser->normalize($darkInput['accent'] ?? null) ?? $derivedDark['accent'],
                'canvas' => $this->parser->normalize($darkInput['canvas'] ?? null) ?? $central['dark']['canvas'],
                'sidebar' => $this->parser->normalize($darkInput['sidebar'] ?? null) ?? $central['dark']['sidebar'],
            ],
        ];
    }

    /**
     * Expand stored tokens into CSS-ready values, including auto foreground.
     *
     * @param  array{preset: string, light: array{primary: string, accent: string, canvas: string, sidebar: string}, dark: array{primary: string, accent: string, canvas: string, sidebar: string}}  $theme
     * @return array{preset: string, source?: string, light: array<string, mixed>, dark: array<string, mixed>}
     */
    public function resolve(array $theme): array
    {
        return [
            'preset' => $theme['preset'],
            'light' => $this->expand($theme['light'], false),
            'dark' => $this->expand($theme['dark'], true),
        ];
    }

    /**
     * Build a persistable theme payload from validated form input.
     *
     * @param  array<string, mixed>  $input
     * @return array{preset: string, light: array<string, string>, dark: array<string, string>|null}
     */
    public function fromInput(array $input, bool $fillDefaults = true): array
    {
        $defaults = $this->presets->defaults();
        $lightInput = [
            'primary' => $input['light_primary'] ?? $input['primary'] ?? null,
            'accent' => $input['light_accent'] ?? $input['accent'] ?? null,
            'canvas' => $input['light_canvas'] ?? $input['canvas'] ?? null,
            'sidebar' => $input['light_sidebar'] ?? $input['sidebar'] ?? null,
        ];
        $light = $fillDefaults
            ? $this->normalizeMode($lightInput, $defaults['light'])
            : $this->providedMode($lightInput);

        $darkInput = [
            'primary' => $input['dark_primary'] ?? null,
            'accent' => $input['dark_accent'] ?? null,
            'canvas' => $input['dark_canvas'] ?? null,
            'sidebar' => $input['dark_sidebar'] ?? null,
        ];
        $darkProvided = filled($darkInput['primary'])
            || filled($darkInput['accent'])
            || filled($darkInput['canvas'])
            || filled($darkInput['sidebar']);

        $completeLight = $fillDefaults ? $light : $this->normalizeMode($light, $defaults['light']);
        $darkFallback = $this->deriveDark($completeLight);

        return [
            'preset' => is_string($input['preset'] ?? null) ? $input['preset'] : $defaults['preset'],
            'light' => $light,
            'dark' => $darkProvided
                ? ($fillDefaults ? $this->normalizeMode($darkInput, $darkFallback) : $this->providedMode($darkInput))
                : null,
        ];
    }

    /**
     * Normalize one mode, falling back to defaults for missing keys.
     *
     * @param  array<string, mixed>  $mode
     * @param  array{primary: string, accent: string, canvas: string, sidebar: string}  $fallback
     * @return array{primary: string, accent: string, canvas: string, sidebar: string}
     */
    private function normalizeMode(array $mode, array $fallback): array
    {
        return [
            'primary' => $this->parser->normalize($mode['primary'] ?? null) ?? $fallback['primary'],
            'accent' => $this->parser->normalize($mode['accent'] ?? null) ?? $fallback['accent'],
            'canvas' => $this->parser->normalize($mode['canvas'] ?? null) ?? $fallback['canvas'],
            'sidebar' => $this->parser->normalize($mode['sidebar'] ?? null) ?? $fallback['sidebar'],
        ];
    }

    /**
     * Derive dark-mode tokens from light values.
     *
     * @param  array{primary: string, accent: string, canvas: string, sidebar: string}  $light
     * @return array{primary: string, accent: string, canvas: string, sidebar: string}
     */
    private function deriveDark(array $light): array
    {
        return [
            'primary' => $light['primary'],
            'accent' => $light['accent'],
            'canvas' => '#09090b',
            'sidebar' => '#18181b',
        ];
    }

    /**
     * Expand a mode into derived CSS tokens and contrast metadata.
     *
     * @param  array{primary: string, accent: string, canvas: string, sidebar: string}  $mode
     * @return array<string, mixed>
     */
    private function expand(array $mode, bool $dark): array
    {
        $foreground = $this->contrast->foregroundFor($mode['primary']);
        $primary = $foreground['background'];
        $isBrandRed = strtolower($primary) === '#df163e';
        $hover = $isBrandRed || ! $dark
            ? ($isBrandRed ? '#c11235' : $this->darken($primary, 0.10))
            : $this->darken($primary, 0.10);
        $soft = $isBrandRed
            ? ($dark ? '#3a1920' : '#fcecf0')
            : $this->mix($primary, $dark ? 24 : 255, $dark ? 0.22 : 0.92);
        $softText = $isBrandRed
            ? ($dark ? '#fda4af' : '#b91032')
            : ($dark ? $this->lighten($primary, 0.35) : $this->darken($primary, 0.18));
        $text = $isBrandRed
            ? ($dark ? '#fb7185' : '#df163e')
            : ($dark ? $this->lighten($primary, 0.28) : $primary);
        $ring = $isBrandRed && $dark ? '#fb7185' : $primary;

        return [
            'primary' => $primary,
            'accent' => $mode['accent'],
            'canvas' => $mode['canvas'],
            'sidebar' => $mode['sidebar'],
            'primaryForeground' => $foreground['color'],
            'primaryHover' => $hover,
            'primarySoft' => $soft,
            'primarySoftText' => $softText,
            'primaryText' => $text,
            'ring' => $ring,
            'contrast' => [
                'ratio' => $foreground['ratio'],
                'passes' => $foreground['passes'],
                'foreground' => $foreground['color'],
                'adjusted' => $foreground['adjusted'] || $primary !== $mode['primary'],
            ],
        ];
    }

    /**
     * Keep only colors that were actually provided.
     *
     * @param  array<string, mixed>  $mode
     * @return array<string, string>
     */
    private function providedMode(array $mode): array
    {
        $provided = [];

        foreach (['primary', 'accent', 'canvas', 'sidebar'] as $key) {
            $normalized = $this->parser->normalize($mode[$key] ?? null);

            if ($normalized !== null) {
                $provided[$key] = $normalized;
            }
        }

        return $provided;
    }

    /**
     * Mix a color toward black.
     */
    private function darken(string $hex, float $amount): string
    {
        return $this->mix($hex, 0, $amount);
    }

    /**
     * Mix a color toward white.
     */
    private function lighten(string $hex, float $amount): string
    {
        return $this->mix($hex, 255, $amount);
    }

    /**
     * Mix RGB channels toward a target channel value.
     */
    private function mix(string $hex, int $target, float $amount): string
    {
        $rgb = $this->parser->rgb($hex) ?? [0, 0, 0];

        return sprintf(
            '#%02x%02x%02x',
            (int) round($rgb[0] + (($target - $rgb[0]) * $amount)),
            (int) round($rgb[1] + (($target - $rgb[1]) * $amount)),
            (int) round($rgb[2] + (($target - $rgb[2]) * $amount)),
        );
    }
}
