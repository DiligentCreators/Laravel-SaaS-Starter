import { useState } from 'react';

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
    const [surface, setSurface] = useState<'tenant' | 'public'>('tenant');

    return (
        <div className="space-y-3">
            <div className="flex justify-end gap-1">
                <button
                    type="button"
                    onClick={() => setSurface('tenant')}
                    className={`rounded-md px-2 py-1 text-xs ${
                        surface === 'tenant'
                            ? 'bg-muted font-medium'
                            : 'text-muted-foreground'
                    }`}
                >
                    Workspace
                </button>
                <button
                    type="button"
                    onClick={() => setSurface('public')}
                    className={`rounded-md px-2 py-1 text-xs ${
                        surface === 'public'
                            ? 'bg-muted font-medium'
                            : 'text-muted-foreground'
                    }`}
                >
                    Public
                </button>
            </div>
            <div
                className="overflow-hidden rounded-lg border"
                style={{ backgroundColor: canvas }}
            >
                {surface === 'tenant' ? (
                    <div className="flex min-h-56">
                        <div
                            className="w-20 space-y-2 p-3"
                            style={{ backgroundColor: sidebar }}
                        >
                            <div
                                className="h-2 rounded"
                                style={{ backgroundColor: primary }}
                            />
                            <div className="h-2 rounded bg-black/10" />
                            <div className="h-2 rounded bg-black/10" />
                            <div className="h-2 rounded bg-black/10" />
                        </div>
                        <div className="flex flex-1 flex-col gap-3 p-3">
                            <div className="grid grid-cols-2 gap-2">
                                <div className="rounded-md border bg-white/80 p-2">
                                    <div className="h-1.5 w-10 rounded bg-black/10" />
                                    <div className="mt-2 text-sm font-semibold">
                                        24
                                    </div>
                                </div>
                                <div className="rounded-md border bg-white/80 p-2">
                                    <div className="h-1.5 w-10 rounded bg-black/10" />
                                    <div className="mt-2 text-sm font-semibold">
                                        18
                                    </div>
                                </div>
                            </div>
                            <div className="flex h-16 items-end gap-1 rounded-md border bg-white/70 px-2 py-2">
                                {[40, 70, 45, 85, 55, 75, 50].map(
                                    (height, index) => (
                                        <span
                                            key={index}
                                            className="flex-1 rounded-sm"
                                            style={{
                                                height: `${height}%`,
                                                backgroundColor:
                                                    index % 2 === 0
                                                        ? primary
                                                        : accent,
                                            }}
                                        />
                                    ),
                                )}
                            </div>
                            <div className="flex items-center justify-between gap-2">
                                <span
                                    className="h-6 w-16 rounded"
                                    style={{ backgroundColor: primary }}
                                    aria-hidden
                                />
                                <span
                                    className="h-6 w-12 rounded border"
                                    style={{ borderColor: accent }}
                                    aria-hidden
                                />
                                <span
                                    className="rounded-full px-2 py-0.5 text-[10px] font-medium"
                                    style={{
                                        backgroundColor: `${primary}22`,
                                        color: primary,
                                    }}
                                >
                                    Active
                                </span>
                            </div>
                        </div>
                    </div>
                ) : (
                    <div className="space-y-3 p-4">
                        <div className="flex items-center justify-between">
                            <div
                                className="h-3 w-20 rounded"
                                style={{ backgroundColor: primary }}
                            />
                            <span
                                className="rounded px-2 py-1 text-[10px] font-medium"
                                style={{
                                    backgroundColor: primary,
                                    color: foreground,
                                }}
                            >
                                Get started
                            </span>
                        </div>
                        <div className="h-3 w-3/4 rounded bg-black/10" />
                        <div className="h-3 w-1/2 rounded bg-black/10" />
                        <div
                            className="h-16 rounded-md"
                            style={{ backgroundColor: `${accent}33` }}
                        />
                    </div>
                )}
            </div>
        </div>
    );
}
