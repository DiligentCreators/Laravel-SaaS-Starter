import { Form, Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { autoForeground } from '@/components/theme/contrast';
import { ThemePreview } from '@/components/theme/theme-preview';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, update } from '@/routes/platform/appearance';
import type { StoredTheme, ThemePresetOption } from '@/types/theme';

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
};

function ColorField({
    id,
    name,
    label,
    value,
    onChange,
    error,
}: {
    id: string;
    name: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <div className="flex items-center gap-2">
                <input
                    aria-label={`${label} swatch`}
                    type="color"
                    value={/^#[0-9a-fA-F]{6}$/.test(value) ? value : '#4f46e5'}
                    onChange={(event) => onChange(event.target.value)}
                    className="h-9 w-10 cursor-pointer rounded border bg-transparent"
                />
                <Input
                    id={id}
                    name={name}
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    className="font-mono"
                />
            </div>
            <InputError message={error} />
        </div>
    );
}

export default function PlatformAppearanceEdit({
    settings,
    presets,
    defaults,
    cascade,
    embedded = false,
}: Props) {
    const [preset, setPreset] = useState(settings.preset);
    const [mode, setMode] = useState<'light' | 'dark'>('light');
    const [light, setLight] = useState(settings.light);
    const [dark, setDark] = useState(settings.dark);
    const [allowOverride, setAllowOverride] = useState(
        settings.allow_workspace_theme_override,
    );

    const tokens = mode === 'light' ? light : dark;
    const liveContrast = autoForeground(tokens.primary);
    const previewForeground = useMemo(
        () => liveContrast.color,
        [liveContrast.color],
    );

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
                    className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="flex flex-col gap-6 rounded-lg border p-4">
                                <Heading
                                    variant="small"
                                    title="Global theme"
                                    description="Applies to every workspace that inherits the Central default"
                                />

                                <div className="flex flex-wrap gap-2">
                                    {presets.map((option) => (
                                        <button
                                            key={option.value}
                                            type="button"
                                            onClick={() =>
                                                applyPreset(option.value)
                                            }
                                            className={`rounded-md border px-3 py-1 text-sm ${
                                                preset === option.value
                                                    ? 'border-primary'
                                                    : ''
                                            }`}
                                        >
                                            <span
                                                className="mr-2 inline-block size-2 rounded-full"
                                                style={{
                                                    backgroundColor:
                                                        option.primary,
                                                }}
                                            />
                                            {option.label}
                                        </button>
                                    ))}
                                </div>
                                <input
                                    type="hidden"
                                    name="preset"
                                    value={preset}
                                />
                                <InputError message={errors.preset} />

                                <div className="flex gap-2">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant={
                                            mode === 'light'
                                                ? 'default'
                                                : 'outline'
                                        }
                                        onClick={() => setMode('light')}
                                    >
                                        Light
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant={
                                            mode === 'dark'
                                                ? 'default'
                                                : 'outline'
                                        }
                                        onClick={() => setMode('dark')}
                                    >
                                        Dark
                                    </Button>
                                </div>

                                {mode === 'light' ? (
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <ColorField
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
                                        <ColorField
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
                                        <ColorField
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
                                        <ColorField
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
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <ColorField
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
                                        <ColorField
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
                                        <ColorField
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
                                        <ColorField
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

                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        name="allow_workspace_theme_override"
                                        value="1"
                                        checked={allowOverride}
                                        onChange={(event) =>
                                            setAllowOverride(
                                                event.target.checked,
                                            )
                                        }
                                    />
                                    Allow workspaces to use their own theme
                                </label>
                                {!allowOverride && (
                                    <input
                                        type="hidden"
                                        name="allow_workspace_theme_override"
                                        value="0"
                                    />
                                )}

                                <p className="text-sm">
                                    Contrast:{' '}
                                    {liveContrast.color === '#ffffff'
                                        ? 'white'
                                        : 'dark'}{' '}
                                    on primary {liveContrast.ratio.toFixed(1)}:1{' '}
                                    {liveContrast.passes ? 'Pass' : 'Fail'}
                                    {liveContrast.adjusted
                                        ? ' · Adjusted for readability'
                                        : ''}
                                </p>

                                <div className="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={reset}
                                    >
                                        Reset
                                    </Button>
                                    <Button disabled={processing}>
                                        Save changes
                                    </Button>
                                </div>
                            </div>

                            <div className="space-y-4 rounded-lg border p-4">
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
                                <p className="text-sm text-muted-foreground">
                                    {cascade.inherit} inherit Central default ·{' '}
                                    {cascade.custom} use a custom theme
                                </p>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

PlatformAppearanceEdit.layout = {
    breadcrumbs: [
        {
            title: 'Appearance',
            href: edit(),
        },
    ],
};
