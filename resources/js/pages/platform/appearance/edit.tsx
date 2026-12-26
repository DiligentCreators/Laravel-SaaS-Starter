import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { autoForeground } from '@/components/theme/contrast';
import { PresetSwatches } from '@/components/theme/preset-swatches';
import { ThemeColorRow } from '@/components/theme/theme-color-row';
import { ThemePreview } from '@/components/theme/theme-preview';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { edit, update } from '@/routes/platform/appearance';
import { settings } from '@/routes/platform';
import type { StoredTheme, ThemePresetOption } from '@/types/theme';

type Option = {
    value: string;
    label: string;
};

type Props = {
    settings: {
        preset: string;
        light: StoredTheme['light'];
        dark: StoredTheme['dark'];
        allow_workspace_theme_override: boolean;
    };
    presets: ThemePresetOption[];
    defaults: StoredTheme;
    cascade: {
        inherit: number;
        custom: number;
    };
    embedded?: boolean;
    contrast?: unknown;
    prefix?: string;
    identification?: string;
    identifications?: Option[];
};

export default function PlatformAppearanceEdit({
    settings: appearance,
    presets,
    defaults,
    cascade,
    embedded = false,
    prefix,
    identification,
    identifications = [],
}: Props) {
    const { central } = usePage().props;
    const [preset, setPreset] = useState(appearance.preset);
    const [mode, setMode] = useState<'light' | 'dark'>('light');
    const [light, setLight] = useState(appearance.light);
    const [dark, setDark] = useState(appearance.dark);
    const [allowOverride, setAllowOverride] = useState(
        appearance.allow_workspace_theme_override,
    );

    const tokens = mode === 'light' ? light : dark;
    const liveContrast = autoForeground(tokens.primary);
    const previewForeground = useMemo(
        () => liveContrast.color,
        [liveContrast.color],
    );
    const routingLabel =
        identifications.find((item) => item.value === identification)?.label ??
        identification ??
        'Path slug';
    const origin = central?.url ? new URL(central.url).origin : '';
    const prefixValue = prefix ?? central?.prefix ?? 'platform';

    const applyPreset = (value: string) => {
        const selected = presets.find((item) => item.value === value);

        if (!selected) {
            return;
        }

        setPreset(value);
        setLight(selected.light);
        setDark(selected.dark);
    };

    const reset = () => {
        setPreset(defaults.preset);
        setLight(defaults.light);
        setDark(defaults.dark);
        setAllowOverride(true);
        setMode('light');
    };

    return (
        <>
            {embedded ? null : <Head title="Appearance" />}

            <div
                className={
                    embedded
                        ? 'flex flex-col gap-6'
                        : 'flex h-full flex-1 flex-col gap-6 p-4'
                }
            >
                {embedded ? null : (
                    <Heading
                        title="Appearance"
                        description="Set the global theme that cascades to workspaces using the Central default"
                    />
                )}

                <Form
                    {...update.form()}
                    className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="flex flex-col gap-5 rounded-xl border p-5">
                                <div className="flex items-start justify-between gap-3">
                                    <Heading
                                        variant="small"
                                        title="Global theme"
                                        description="Applies to every workspace that inherits the Central default"
                                    />
                                    <div className="flex rounded-lg border p-0.5">
                                        <button
                                            type="button"
                                            onClick={() => setMode('light')}
                                            className={`rounded-md px-3 py-1 text-sm ${
                                                mode === 'light'
                                                    ? 'bg-muted font-medium'
                                                    : 'text-muted-foreground'
                                            }`}
                                        >
                                            Light
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setMode('dark')}
                                            className={`rounded-md px-3 py-1 text-sm ${
                                                mode === 'dark'
                                                    ? 'bg-muted font-medium'
                                                    : 'text-muted-foreground'
                                            }`}
                                        >
                                            Dark
                                        </button>
                                    </div>
                                </div>

                                <div className="space-y-2">
                                    <div className="text-sm font-medium">
                                        Presets
                                    </div>
                                    <PresetSwatches
                                        presets={presets}
                                        value={preset}
                                        onSelect={(option) =>
                                            applyPreset(option.value)
                                        }
                                    />
                                </div>
                                <input
                                    type="hidden"
                                    name="preset"
                                    value={preset}
                                />
                                <InputError message={errors.preset} />

                                {mode === 'light' ? (
                                    <div className="grid gap-3">
                                        <ThemeColorRow
                                            id="light_primary"
                                            name="light_primary"
                                            label="Primary"
                                            value={light.primary}
                                            onChange={(value) =>
                                                setLight((current) => ({
                                                    ...current,
                                                    primary: value,
                                                }))
                                            }
                                            error={errors.light_primary}
                                        />
                                        <ThemeColorRow
                                            id="light_accent"
                                            name="light_accent"
                                            label="Accent"
                                            value={light.accent}
                                            onChange={(value) =>
                                                setLight((current) => ({
                                                    ...current,
                                                    accent: value,
                                                }))
                                            }
                                            error={errors.light_accent}
                                        />
                                        <ThemeColorRow
                                            id="light_canvas"
                                            name="light_canvas"
                                            label="Canvas"
                                            value={light.canvas}
                                            onChange={(value) =>
                                                setLight((current) => ({
                                                    ...current,
                                                    canvas: value,
                                                }))
                                            }
                                            error={errors.light_canvas}
                                        />
                                        <ThemeColorRow
                                            id="light_sidebar"
                                            name="light_sidebar"
                                            label="Sidebar"
                                            value={light.sidebar}
                                            onChange={(value) =>
                                                setLight((current) => ({
                                                    ...current,
                                                    sidebar: value,
                                                }))
                                            }
                                            error={errors.light_sidebar}
                                        />
                                    </div>
                                ) : (
                                    <div className="grid gap-3">
                                        <ThemeColorRow
                                            id="dark_primary"
                                            name="dark_primary"
                                            label="Primary"
                                            value={dark.primary}
                                            onChange={(value) =>
                                                setDark((current) => ({
                                                    ...current,
                                                    primary: value,
                                                }))
                                            }
                                            error={errors.dark_primary}
                                        />
                                        <ThemeColorRow
                                            id="dark_accent"
                                            name="dark_accent"
                                            label="Accent"
                                            value={dark.accent}
                                            onChange={(value) =>
                                                setDark((current) => ({
                                                    ...current,
                                                    accent: value,
                                                }))
                                            }
                                            error={errors.dark_accent}
                                        />
                                        <ThemeColorRow
                                            id="dark_canvas"
                                            name="dark_canvas"
                                            label="Canvas"
                                            value={dark.canvas}
                                            onChange={(value) =>
                                                setDark((current) => ({
                                                    ...current,
                                                    canvas: value,
                                                }))
                                            }
                                            error={errors.dark_canvas}
                                        />
                                        <ThemeColorRow
                                            id="dark_sidebar"
                                            name="dark_sidebar"
                                            label="Sidebar"
                                            value={dark.sidebar}
                                            onChange={(value) =>
                                                setDark((current) => ({
                                                    ...current,
                                                    sidebar: value,
                                                }))
                                            }
                                            error={errors.dark_sidebar}
                                        />
                                    </div>
                                )}

                                {mode === 'light' ? (
                                    <>
                                        <input
                                            type="hidden"
                                            name="dark_primary"
                                            value={dark.primary}
                                        />
                                        <input
                                            type="hidden"
                                            name="dark_accent"
                                            value={dark.accent}
                                        />
                                        <input
                                            type="hidden"
                                            name="dark_canvas"
                                            value={dark.canvas}
                                        />
                                        <input
                                            type="hidden"
                                            name="dark_sidebar"
                                            value={dark.sidebar}
                                        />
                                    </>
                                ) : (
                                    <>
                                        <input
                                            type="hidden"
                                            name="light_primary"
                                            value={light.primary}
                                        />
                                        <input
                                            type="hidden"
                                            name="light_accent"
                                            value={light.accent}
                                        />
                                        <input
                                            type="hidden"
                                            name="light_canvas"
                                            value={light.canvas}
                                        />
                                        <input
                                            type="hidden"
                                            name="light_sidebar"
                                            value={light.sidebar}
                                        />
                                    </>
                                )}

                                <div className="flex items-center justify-between gap-3 rounded-lg border p-3">
                                    <div>
                                        <div className="text-sm font-medium">
                                            Allow workspaces to use their own
                                            theme
                                        </div>
                                        <p className="text-sm text-muted-foreground">
                                            {cascade.custom} workspace
                                            {cascade.custom === 1
                                                ? ''
                                                : 's'}{' '}
                                            currently use a custom theme.
                                        </p>
                                    </div>
                                    <Switch
                                        checked={allowOverride}
                                        onCheckedChange={setAllowOverride}
                                        aria-label="Allow workspaces to use their own theme"
                                    />
                                </div>
                                <input
                                    type="hidden"
                                    name="allow_workspace_theme_override"
                                    value={allowOverride ? '1' : '0'}
                                />

                                <div className="flex flex-wrap items-center gap-2 text-sm">
                                    <span>
                                        Contrast: white on Primary{' '}
                                        {liveContrast.ratio.toFixed(1)}:1
                                    </span>
                                    <span
                                        className={`rounded-full border px-2 py-0.5 text-xs font-medium ${
                                            liveContrast.passes
                                                ? 'border-success/30 bg-success/10 text-success'
                                                : 'border-danger/30 bg-danger/10 text-danger'
                                        }`}
                                    >
                                        {liveContrast.passes
                                            ? 'Pass AA'
                                            : 'Fail'}
                                    </span>
                                    <span className="font-mono text-muted-foreground">
                                        Auto foreground{' '}
                                        {liveContrast.color.toUpperCase()}
                                    </span>
                                    {liveContrast.adjusted ? (
                                        <span className="text-muted-foreground">
                                            Adjusted for readability
                                        </span>
                                    ) : null}
                                </div>

                                <div className="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={reset}
                                    >
                                        Reset to defaults
                                    </Button>
                                    <Button disabled={processing}>
                                        Save changes
                                    </Button>
                                </div>
                            </div>

                            <div className="space-y-4 rounded-xl border p-5">
                                <Heading
                                    variant="small"
                                    title="Live cascade preview"
                                    description="How inheriting workspaces will look"
                                />
                                <ThemePreview
                                    primary={liveContrast.background}
                                    accent={tokens.accent}
                                    canvas={tokens.canvas}
                                    sidebar={tokens.sidebar}
                                    foreground={previewForeground}
                                />
                                <div className="space-y-2 text-sm">
                                    <div className="flex items-center justify-between">
                                        <span className="flex items-center gap-2">
                                            <span className="size-2 rounded-full bg-primary" />
                                            {cascade.inherit} inherit Central
                                            default
                                        </span>
                                        <span className="tabular-nums">
                                            {cascade.inherit}
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span className="flex items-center gap-2">
                                            <span className="size-2 rounded-full bg-amber-500" />
                                            {cascade.custom} use a custom theme
                                        </span>
                                        <span className="tabular-nums">
                                            {cascade.custom}
                                        </span>
                                    </div>
                                    <p className="text-muted-foreground">
                                        Central Admin keeps a neutral identity
                                        chrome, so it is never confused with a
                                        workspace.
                                    </p>
                                </div>
                            </div>
                        </>
                    )}
                </Form>

                {embedded ? (
                    <div className="grid gap-4 lg:grid-cols-2">
                        <div className="rounded-xl border p-5">
                            <div className="flex items-start justify-between gap-3">
                                <Heading
                                    variant="small"
                                    title="Central URL Prefix"
                                    description="Where the Central Admin area lives."
                                />
                                <Link
                                    href={settings.url(undefined, {
                                        query: { tab: 'general' },
                                    })}
                                    className="text-sm font-medium text-primary"
                                >
                                    Edit in General
                                </Link>
                            </div>
                            <dl className="mt-4 grid gap-3 text-sm">
                                <div>
                                    <dt className="text-muted-foreground">
                                        Central URL prefix
                                    </dt>
                                    <dd className="font-mono">
                                        {origin}/{prefixValue}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground">
                                        Live preview
                                    </dt>
                                    <dd className="font-mono">
                                        {origin}/{prefixValue}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                        <div className="rounded-xl border p-5">
                            <div className="flex items-start justify-between gap-3">
                                <Heading
                                    variant="small"
                                    title="Workspace Routing Mode"
                                    description="How workspace URLs are formed."
                                />
                                <Link
                                    href={settings.url(undefined, {
                                        query: { tab: 'routing' },
                                    })}
                                    className="text-sm font-medium text-primary"
                                >
                                    Edit in Routing
                                </Link>
                            </div>
                            <p className="mt-4 text-sm font-medium">
                                {routingLabel}
                            </p>
                            <p className="mt-1 font-mono text-sm text-muted-foreground">
                                {identification === 'subdomain'
                                    ? `acme.${origin.replace(/^https?:\/\//, '')}`
                                    : identification === 'path_prefixed'
                                      ? `${origin}/t/acme`
                                      : `${origin}/acme`}
                            </p>
                        </div>
                    </div>
                ) : null}
            </div>
        </>
    );
}

PlatformAppearanceEdit.layout = () => ({
    breadcrumbs: [
        {
            title: 'Appearance',
            href: edit(),
        },
    ],
});
