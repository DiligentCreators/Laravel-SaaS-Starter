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

        $light = is_array($workspace['light'] ?? null) ? $workspace['light'] : $workspace;
        $dark = is_array($workspace['dark'] ?? null) ? $workspace['dark'] : [];

        return [
            'preset' => is_string($workspace['preset'] ?? null) ? (string) $workspace['preset'] : $central['preset'],
            'light' => [
                'primary' => $this->parser->normalize($light['primary'] ?? null) ?? $central['light']['primary'],
                'accent' => $this->parser->normalize($light['accent'] ?? null) ?? $central['light']['accent'],
                'canvas' => $this->parser->normalize($light['canvas'] ?? null) ?? $central['light']['canvas'],
                'sidebar' => $this->parser->normalize($light['sidebar'] ?? null) ?? $central['light']['sidebar'],
            ],
            'dark' => [
                'primary' => $this->parser->normalize($dark['primary'] ?? null) ?? $central['dark']['primary'],
                'accent' => $this->parser->normalize($dark['accent'] ?? null) ?? $central['dark']['accent'],
                'canvas' => $this->parser->normalize($dark['canvas'] ?? null) ?? $central['dark']['canvas'],
                'sidebar' => $this->parser->normalize($dark['sidebar'] ?? null) ?? $central['dark']['sidebar'],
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
            'primary' => $this->lighten($light['primary'], 0.12),
            'accent' => $this->lighten($light['accent'], 0.12),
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
        $hover = $dark ? $this->lighten($primary, 0.12) : $this->darken($primary, 0.10);

        return [
            'primary' => $primary,
            'accent' => $mode['accent'],
            'canvas' => $mode['canvas'],
            'sidebar' => $mode['sidebar'],
            'primaryForeground' => $foreground['color'],
            'primaryHover' => $hover,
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
