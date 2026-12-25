const NEAR_BLACK = '#18181b';
const NEAR_WHITE = '#ffffff';

function expandHex(value: string): string | null {
    const hex = value.trim();

    if (/^#[0-9a-fA-F]{6}$/.test(hex)) {
        return hex.toLowerCase();
    }

    if (/^#[0-9a-fA-F]{3}$/.test(hex)) {
        return `#${hex[1]}${hex[1]}${hex[2]}${hex[2]}${hex[3]}${hex[3]}`.toLowerCase();
    }

    return null;
}

function channel(value: number): number {
    const scaled = value / 255;

    return scaled <= 0.03928
        ? scaled / 12.92
        : ((scaled + 0.055) / 1.055) ** 2.4;
}

export function contrastRatio(foreground: string, background: string): number {
    const fg = expandHex(foreground);
    const bg = expandHex(background);

    if (!fg || !bg) {
        return 0;
    }

    const luminance = (hex: string): number => {
        const r = channel(parseInt(hex.slice(1, 3), 16));
        const g = channel(parseInt(hex.slice(3, 5), 16));
        const b = channel(parseInt(hex.slice(5, 7), 16));

        return 0.2126 * r + 0.7152 * g + 0.0722 * b;
    };

    const lighter = Math.max(luminance(fg), luminance(bg));
    const darker = Math.min(luminance(fg), luminance(bg));

    return Math.round(((lighter + 0.05) / (darker + 0.05)) * 100) / 100;
}

function adjustUntilReadable(background: string, foreground: string): string {
    const hex = expandHex(background);

    if (!hex) {
        return background;
    }

    const rgb = [
        parseInt(hex.slice(1, 3), 16),
        parseInt(hex.slice(3, 5), 16),
        parseInt(hex.slice(5, 7), 16),
    ];
    const towardDark = foreground === NEAR_WHITE;

    for (let step = 1; step <= 50; step++) {
        const factor = towardDark ? 1 - 0.02 * step : 1 + 0.02 * step;
        const adjusted = `#${rgb
            .map((channel) =>
                Math.max(0, Math.min(255, Math.round(channel * factor)))
                    .toString(16)
                    .padStart(2, '0'),
            )
            .join('')}`;

        if (contrastRatio(foreground, adjusted) >= 4.5) {
            return adjusted;
        }
    }

    return towardDark ? NEAR_BLACK : NEAR_WHITE;
}

export function autoForeground(background: string): {
    color: string;
    ratio: number;
    passes: boolean;
    adjusted: boolean;
    background: string;
} {
    const normalized = expandHex(background) ?? NEAR_BLACK;
    const white = contrastRatio(NEAR_WHITE, normalized);
    const black = contrastRatio(NEAR_BLACK, normalized);
    const color = white >= black ? NEAR_WHITE : NEAR_BLACK;
    let ratio = Math.max(white, black);
    let adjustedBackground = normalized;
    let adjusted = false;

    if (ratio < 4.5) {
        adjustedBackground = adjustUntilReadable(normalized, color);
        ratio = contrastRatio(color, adjustedBackground);
        adjusted = adjustedBackground !== normalized;
    }

    return {
        color,
        ratio,
        passes: ratio >= 4.5,
        adjusted,
        background: adjustedBackground,
    };
}

export function isThemeColor(value: string): boolean {
    return (
        /^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(value.trim()) ||
        /^oklch\(\s*([0-9]*\.?[0-9]+%?)\s+([0-9]*\.?[0-9]+)\s+([0-9]*\.?[0-9]+)\s*\)$/i.test(
            value.trim(),
        )
    );
}
