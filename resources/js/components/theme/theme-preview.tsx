type ThemePreviewProps = {
    primary: string;
    accent: string;
    canvas: string;
    sidebar: string;
    foreground: string;
};

export function ThemePreview({
    primary,
    accent,
    canvas,
    sidebar,
    foreground,
}: ThemePreviewProps) {
    return (
        <div
            className="overflow-hidden rounded-lg border"
            style={{ backgroundColor: canvas }}
        >
            <div className="flex min-h-48">
                <div
                    className="w-24 space-y-2 p-3"
                    style={{ backgroundColor: sidebar }}
                >
                    <div
                        className="h-2 rounded"
                        style={{ backgroundColor: primary }}
                    />
                    <div className="h-2 rounded bg-black/10" />
                    <div className="h-2 rounded bg-black/10" />
                </div>
                <div className="flex flex-1 flex-col gap-3 p-3">
                    <div className="h-8 rounded border bg-white/80" />
                    <div className="flex gap-2">
                        <span
                            className="rounded px-3 py-1 text-xs font-medium"
                            style={{
                                backgroundColor: primary,
                                color: foreground,
                            }}
                        >
                            Save changes
                        </span>
                        <span
                            className="rounded border px-3 py-1 text-xs"
                            style={{ borderColor: accent, color: accent }}
                        >
                            Cancel
                        </span>
                    </div>
                    <div
                        className="h-10 rounded"
                        style={{ backgroundColor: `${accent}33` }}
                    />
                </div>
            </div>
        </div>
    );
}
