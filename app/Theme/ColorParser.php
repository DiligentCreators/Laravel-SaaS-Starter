<?php

namespace App\Theme;

class ColorParser
{
    /**
     * Strict hex: #rgb or #rrggbb.
     */
    public const HEX_PATTERN = '/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/';

    /**
     * Strict oklch() with numeric L (0-1 or 0-100%), C, and H.
     */
    public const OKLCH_PATTERN = '/^oklch\(\s*([0-9]*\.?[0-9]+%?)\s+([0-9]*\.?[0-9]+)\s+([0-9]*\.?[0-9]+)\s*\)$/i';

    /**
     * Determine whether a value is a strict hex or oklch color.
     */
    public function isValid(mixed $value): bool
    {
        return is_string($value) && $this->normalize($value) !== null;
    }

    /**
     * Normalize a strict color to lowercase #rrggbb, or null when invalid.
     */
    public function normalize(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $color = trim($value);

        if (preg_match(self::HEX_PATTERN, $color) === 1) {
            return $this->expandHex(strtolower($color));
        }

        if (preg_match(self::OKLCH_PATTERN, $color, $matches) !== 1) {
            return null;
        }

        $lightness = $this->oklchLightness($matches[1]);
        $chroma = (float) $matches[2];
        $hue = (float) $matches[3];

        if ($lightness === null || $chroma < 0 || $chroma > 0.5 || $hue < 0 || $hue > 360) {
            return null;
        }

        return $this->oklchToHex($lightness, $chroma, $hue);
    }

    /**
     * Convert a normalized hex color to sRGB channels in 0-255.
     *
     * @return array{0: int, 1: int, 2: int}|null
     */
    public function rgb(string $hex): ?array
    {
        $normalized = $this->normalize($hex);

        if ($normalized === null) {
            return null;
        }

        return [
            (int) hexdec(substr($normalized, 1, 2)),
            (int) hexdec(substr($normalized, 3, 2)),
            (int) hexdec(substr($normalized, 5, 2)),
        ];
    }

    /**
     * Expand #rgb to #rrggbb.
     */
    private function expandHex(string $hex): string
    {
        if (strlen($hex) === 7) {
            return $hex;
        }

        return sprintf(
            '#%s%s%s%s%s%s',
            $hex[1],
            $hex[1],
            $hex[2],
            $hex[2],
            $hex[3],
            $hex[3],
        );
    }

    /**
     * Parse OKLCH lightness as a 0-1 value.
     */
    private function oklchLightness(string $value): ?float
    {
        if (str_ends_with($value, '%')) {
            $percent = (float) rtrim($value, '%');

            if ($percent < 0 || $percent > 100) {
                return null;
            }

            return $percent / 100;
        }

        $lightness = (float) $value;

        if ($lightness < 0 || $lightness > 1) {
            return null;
        }

        return $lightness;
    }

    /**
     * Convert OKLCH to a clipped sRGB hex color.
     */
    private function oklchToHex(float $lightness, float $chroma, float $hue): string
    {
        $hueRad = deg2rad($hue);
        $a = $chroma * cos($hueRad);
        $b = $chroma * sin($hueRad);

        $l_ = $lightness + 0.3963377774 * $a + 0.2158037573 * $b;
        $m_ = $lightness - 0.1055613458 * $a - 0.0638541728 * $b;
        $s_ = $lightness - 0.0894841775 * $a - 1.2914855480 * $b;

        $l = $l_ ** 3;
        $m = $m_ ** 3;
        $s = $s_ ** 3;

        $r = 4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s;
        $g = -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s;
        $blue = -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s;

        return sprintf(
            '#%02x%02x%02x',
            $this->channelToByte($r),
            $this->channelToByte($g),
            $this->channelToByte($blue),
        );
    }

    /**
     * Convert a linear sRGB channel to an 8-bit gamma-encoded byte.
     */
    private function channelToByte(float $channel): int
    {
        $encoded = $channel <= 0.0031308
            ? 12.92 * $channel
            : 1.055 * ($channel ** (1 / 2.4)) - 0.055;

        return (int) max(0, min(255, round($encoded * 255)));
    }
}
