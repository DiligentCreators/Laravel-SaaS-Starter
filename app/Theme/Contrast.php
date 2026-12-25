<?php

namespace App\Theme;

class Contrast
{
    public const NEAR_BLACK = '#18181b';

    public const NEAR_WHITE = '#ffffff';

    public const TEXT_TARGET = 4.5;

    public function __construct(private ColorParser $parser) {}

    /**
     * Compute the WCAG contrast ratio between two colors.
     */
    public function ratio(string $foreground, string $background): float
    {
        $lighter = max($this->luminance($foreground), $this->luminance($background));
        $darker = min($this->luminance($foreground), $this->luminance($background));

        return round(($lighter + 0.05) / ($darker + 0.05), 2);
    }

    /**
     * Choose near-white or near-black with the better contrast against a color.
     *
     * @return array{color: string, ratio: float, passes: bool, adjusted: bool, background: string}
     */
    public function foregroundFor(string $background): array
    {
        $normalized = $this->parser->normalize($background) ?? self::NEAR_BLACK;
        $whiteRatio = $this->ratio(self::NEAR_WHITE, $normalized);
        $blackRatio = $this->ratio(self::NEAR_BLACK, $normalized);
        $foreground = $whiteRatio >= $blackRatio ? self::NEAR_WHITE : self::NEAR_BLACK;
        $ratio = max($whiteRatio, $blackRatio);
        $adjustedBackground = $normalized;
        $adjusted = false;

        if ($ratio < self::TEXT_TARGET) {
            $adjustedBackground = $this->adjustUntilReadable($normalized, $foreground);
            $ratio = $this->ratio($foreground, $adjustedBackground);
            $adjusted = $adjustedBackground !== $normalized;
        }

        return [
            'color' => $foreground,
            'ratio' => $ratio,
            'passes' => $ratio >= self::TEXT_TARGET,
            'adjusted' => $adjusted,
            'background' => $adjustedBackground,
        ];
    }

    /**
     * Relative luminance of a color using the WCAG sRGB formula.
     */
    public function luminance(string $color): float
    {
        $rgb = $this->parser->rgb($color) ?? [0, 0, 0];

        $channels = array_map(function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.03928
                ? $value / 12.92
                : (($value + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return (0.2126 * $channels[0]) + (0.7152 * $channels[1]) + (0.0722 * $channels[2]);
    }

    /**
     * Darken or lighten a color in 2% steps until the foreground reaches 4.5:1.
     */
    private function adjustUntilReadable(string $background, string $foreground): string
    {
        $rgb = $this->parser->rgb($background) ?? [0, 0, 0];
        $towardDark = $foreground === self::NEAR_WHITE;

        for ($step = 1; $step <= 50; $step++) {
            $factor = $towardDark ? (1 - (0.02 * $step)) : (1 + (0.02 * $step));
            $adjusted = sprintf(
                '#%02x%02x%02x',
                (int) max(0, min(255, round($rgb[0] * $factor))),
                (int) max(0, min(255, round($rgb[1] * $factor))),
                (int) max(0, min(255, round($rgb[2] * $factor))),
            );

            if ($this->ratio($foreground, $adjusted) >= self::TEXT_TARGET) {
                return $adjusted;
            }
        }

        return $towardDark ? self::NEAR_BLACK : self::NEAR_WHITE;
    }
}
