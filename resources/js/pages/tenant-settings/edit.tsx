import { Form, Head, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { PageTabs } from '@/components/page-tabs';
import { autoForeground } from '@/components/theme/contrast';
import { ThemePreview } from '@/components/theme/theme-preview';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, store, verify } from '@/routes/domains';
import { edit, theme as updateTheme, update } from '@/routes/team-settings';
import { update as updateModules } from '@/routes/workspace-modules';
import type { StoredTheme, ThemePresetOption } from '@/types/theme';

type Option = {
    value: string;
    label: string;
};

type Domain = {
    id: number;
    hostname: string;
    type: string;
    verified: boolean;
    verificationHost: string;
    verificationValue: string;
};

type ModuleState = {
    key: string;
    name: string;
    description: string;
    allowedByCentral: boolean;
    enabled: boolean;
    locked: boolean;
};

type Props = {
    tab?: 'general' | 'appearance' | 'domains' | 'modules';
    settings: {
        timezone: string;
        locale: string;
    };
    timezones: string[];
    locales: Option[];
    domainsEnabled: boolean;
    domains: Domain[];
    modules?: ModuleState[];
    canManageModules?: boolean;
    theme: {
        mode: 'inherit' | 'custom';
        stored: StoredTheme | null;
        central: StoredTheme;
        allowOverride: boolean;
        canEdit: boolean;
    };
    presets: ThemePresetOption[];
};

export default function TeamSettingsEdit({
    tab = 'general',
    settings,
    timezones,
    locales,
    domainsEnabled,
    domains,
    modules = [],
    canManageModules = false,
    theme,
    presets,
}: Props) {
    const { currentTeam } = usePage().props;
    const teamSlug = currentTeam?.slug ?? '';
    const stored = theme.stored ?? theme.central;
    const [themeMode, setThemeMode] = useState(theme.mode);
    const [preset, setPreset] = useState(stored.preset ?? theme.central.preset);
    const [primary, setPrimary] = useState(
        stored.light?.primary ?? theme.central.light.primary,
    );
    const [accent, setAccent] = useState(
        stored.light?.accent || theme.central.light.accent,
    );
    const previewPrimary =
        themeMode === 'custom' ? primary : theme.central.light.primary;
    const previewAccent =
        themeMode === 'custom' ? accent : theme.central.light.accent;
    const contrast = useMemo(
        () => autoForeground(previewPrimary),
        [previewPrimary],
    );

    const resetTheme = () => {
        const stored = theme.stored ?? theme.central;
        setThemeMode(theme.mode);
        setPreset(stored.preset ?? theme.central.preset);
        setPrimary(stored.light?.primary ?? theme.central.light.primary);
        setAccent(stored.light?.accent || theme.central.light.accent);
    };

    return (
        <>
            <Head title="Workspace Settings" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Workspace Settings"
                    description="Timezone, branding, domains, and modules for this workspace"
                />

                <PageTabs
                    tabs={[
                        {
                            id: 'general',
                            label: 'General',
                            href: edit.url(teamSlug, {
                                query: { tab: 'general' },
                            }),
                        },
                        {
                            id: 'appearance',
                            label: 'Appearance & Branding',
                            href: edit.url(teamSlug, {
                                query: { tab: 'appearance' },
                            }),
                        },
                        ...(domainsEnabled
                            ? [
                                  {
                                      id: 'domains',
                                      label: 'Domains',
                                      href: edit.url(teamSlug, {
                                          query: { tab: 'domains' },
                                      }),
                                  },
                              ]
                            : []),
                        {
                            id: 'modules',
                            label: 'Modules',
                            href: edit.url(teamSlug, {
                                query: { tab: 'modules' },
                            }),
                        },
                    ]}
                    active={tab}
                />

                {tab === 'general' ? (
                    <Form
                        {...update.form(currentTeam?.slug)}
                        className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="timezone">Timezone</Label>
                                    <select
                                        id="timezone"
                                        name="timezone"
                                        defaultValue={settings.timezone}
                                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                    >
                                        {timezones.map((timezone) => (
                                            <option
                                                key={timezone}
                                                value={timezone}
                                            >
                                                {timezone}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.timezone} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="locale">Language</Label>
                                    <select
                                        id="locale"
                                        name="locale"
                                        defaultValue={settings.locale}
                                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                    >
                                        {locales.map((locale) => (
                                            <option
                                                key={locale.value}
                                                value={locale.value}
                                            >
                                                {locale.label}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.locale} />
                                </div>

                                <div>
                                    <Button disabled={processing}>
                                        Save settings
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                ) : null}

                {tab === 'appearance' ? (
                    <div className="flex max-w-xl flex-col gap-4 rounded-lg border p-4">
                        <Heading
                            title="Appearance & Branding"
                            description="Inherit the Central theme or set a custom workspace theme"
                        />

                        {!theme.allowOverride ? (
                            <p className="text-sm text-muted-foreground">
                                Your theme is managed by the platform. Custom
                                workspace colors are kept and restored if
                                Central turns overrides back on.
                            </p>
                        ) : !theme.canEdit ? (
                            <p className="text-sm text-muted-foreground">
                                You can view the workspace theme, but you do not
                                have permission to change it.
                            </p>
                        ) : (
                            <Form
                                {...updateTheme.form(teamSlug)}
                                className="flex flex-col gap-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-2 sm:grid-cols-2">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setThemeMode('inherit')
                                                }
                                                className={`rounded-lg border p-3 text-left ${
                                                    themeMode === 'inherit'
                                                        ? 'border-primary'
                                                        : ''
                                                }`}
                                            >
                                                <div className="font-medium">
                                                    Use Central Default
                                                </div>
                                                <div className="mt-1 flex items-center gap-2 text-sm text-muted-foreground">
                                                    <span
                                                        className="size-3 rounded-full"
                                                        style={{
                                                            backgroundColor:
                                                                theme.central
                                                                    .light
                                                                    .primary,
                                                        }}
                                                    />
                                                    {
                                                        theme.central.light
                                                            .primary
                                                    }
                                                </div>
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setThemeMode('custom')
                                                }
                                                className={`rounded-lg border p-3 text-left ${
                                                    themeMode === 'custom'
                                                        ? 'border-primary'
                                                        : ''
                                                }`}
                                            >
                                                <div className="font-medium">
                                                    Custom Theme
                                                </div>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    Only applies to this
                                                    workspace.
                                                </p>
                                            </button>
                                        </div>
                                        <input
                                            type="hidden"
                                            name="theme_mode"
                                            value={themeMode}
                                        />
                                        <InputError
                                            message={errors.theme_mode}
                                        />

                                        {themeMode === 'custom' && (
                                            <>
                                                <div className="flex flex-wrap gap-2">
                                                    {presets.map((option) => (
                                                        <button
                                                            key={option.value}
                                                            type="button"
                                                            onClick={() => {
                                                                setPreset(
                                                                    option.value,
                                                                );
                                                                setPrimary(
                                                                    option.primary,
                                                                );
                                                                setAccent(
                                                                    option.light
                                                                        .accent,
                                                                );
                                                            }}
                                                            className="rounded-md border px-2 py-1 text-sm"
                                                        >
                                                            {option.label}
                                                        </button>
                                                    ))}
                                                </div>
                                                <input
                                                    type="hidden"
                                                    name="preset"
                                                    value={preset}
                                                />
                                                <div className="grid gap-2">
                                                    <Label htmlFor="light_primary">
                                                        Primary
                                                    </Label>
                                                    <div className="flex items-center gap-2">
                                                        <input
                                                            aria-label="Primary swatch"
                                                            type="color"
                                                            value={
                                                                /^#[0-9a-fA-F]{6}$/.test(
                                                                    primary,
                                                                )
                                                                    ? primary
                                                                    : '#4f46e5'
                                                            }
                                                            onChange={(event) =>
                                                                setPrimary(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="h-9 w-10 cursor-pointer rounded border bg-transparent"
                                                        />
                                                        <Input
                                                            id="light_primary"
                                                            name="light_primary"
                                                            value={primary}
                                                            onChange={(event) =>
                                                                setPrimary(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="font-mono"
                                                        />
                                                    </div>
                                                    <InputError
                                                        message={
                                                            errors.light_primary
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="light_accent">
                                                        Accent (optional)
                                                    </Label>
                                                    <div className="flex items-center gap-2">
                                                        <input
                                                            aria-label="Accent swatch"
                                                            type="color"
                                                            value={
                                                                /^#[0-9a-fA-F]{6}$/.test(
                                                                    accent,
                                                                )
                                                                    ? accent
                                                                    : '#0ea5e9'
                                                            }
                                                            onChange={(event) =>
                                                                setAccent(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="h-9 w-10 cursor-pointer rounded border bg-transparent"
                                                        />
                                                        <Input
                                                            id="light_accent"
                                                            name="light_accent"
                                                            value={accent}
                                                            onChange={(event) =>
                                                                setAccent(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="font-mono"
                                                        />
                                                    </div>
                                                    <InputError
                                                        message={
                                                            errors.light_accent
                                                        }
                                                    />
                                                </div>
                                            </>
                                        )}

                                        <ThemePreview
                                            primary={contrast.background}
                                            accent={previewAccent}
                                            canvas={theme.central.light.canvas}
                                            sidebar={
                                                theme.central.light.sidebar
                                            }
                                            foreground={contrast.color}
                                        />
                                        <p className="text-sm">
                                            Contrast {contrast.ratio.toFixed(1)}
                                            :1{' '}
                                            {contrast.passes ? 'Pass' : 'Fail'}
                                            {contrast.adjusted
                                                ? ' · Adjusted for readability'
                                                : ''}
                                        </p>
                                        <div className="flex gap-2">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={resetTheme}
                                            >
                                                Reset
                                            </Button>
                                            <Button disabled={processing}>
                                                Save theme
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        )}
                    </div>
                ) : null}

                {tab === 'domains' && domainsEnabled ? (
                    <div className="flex max-w-xl flex-col gap-4 rounded-lg border p-4">
                        <Heading
                            title="Custom domains"
                            description="Add a hostname, publish the DNS TXT record, then verify ownership"
                        />

                        <Form
                            {...store.form(teamSlug)}
                            className="flex flex-col gap-4"
                            resetOnSuccess
                        >
                            {({ errors, processing }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="hostname">
                                            Hostname
                                        </Label>
                                        <Input
                                            id="hostname"
                                            name="hostname"
                                            placeholder="app.example.com"
                                            required
                                        />
                                        <InputError message={errors.hostname} />
                                    </div>
                                    <div>
                                        <Button disabled={processing}>
                                            Add domain
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>

                        <div className="space-y-3">
                            {domains.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No custom domains have been added yet.
                                </p>
                            ) : (
                                domains.map((domain) => (
                                    <div
                                        key={domain.id}
                                        className="space-y-2 rounded-lg border p-3"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <div>
                                                <p className="font-medium">
                                                    {domain.hostname}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {domain.verified
                                                        ? 'Verified'
                                                        : 'Pending verification'}
                                                </p>
                                            </div>
                                            <div className="flex gap-2">
                                                {!domain.verified && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            router.post(
                                                                verify.url([
                                                                    teamSlug,
                                                                    domain.id,
                                                                ]),
                                                            )
                                                        }
                                                    >
                                                        Verify
                                                    </Button>
                                                )}
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.delete(
                                                            destroy.url([
                                                                teamSlug,
                                                                domain.id,
                                                            ]),
                                                        )
                                                    }
                                                >
                                                    Remove
                                                </Button>
                                            </div>
                                        </div>
                                        {!domain.verified && (
                                            <p className="text-sm text-muted-foreground">
                                                Create a TXT record at{' '}
                                                {domain.verificationHost} with
                                                value {domain.verificationValue}
                                            </p>
                                        )}
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                ) : null}

                {tab === 'modules' ? (
                    <Form
                        {...updateModules.form(teamSlug)}
                        className="space-y-4 rounded-xl border p-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                {modules.map((module) => (
                                    <label
                                        key={module.key}
                                        className="flex items-start gap-3 rounded-lg border p-3"
                                    >
                                        <input
                                            type="checkbox"
                                            name={`modules[${module.key}]`}
                                            value="1"
                                            defaultChecked={module.enabled}
                                            disabled={
                                                !canManageModules ||
                                                module.locked
                                            }
                                            className="mt-1"
                                        />
                                        <span>
                                            <span className="font-medium">
                                                {module.name}
                                            </span>
                                            <span className="block text-sm text-muted-foreground">
                                                {module.description}
                                                {module.locked
                                                    ? module.allowedByCentral
                                                        ? ' Locked on.'
                                                        : ' Disabled by Central.'
                                                    : ''}
                                            </span>
                                        </span>
                                    </label>
                                ))}
                                <InputError message={errors.modules} />
                                {canManageModules ? (
                                    <Button disabled={processing}>
                                        Save modules
                                    </Button>
                                ) : null}
                            </>
                        )}
                    </Form>
                ) : null}
            </div>
        </>
    );
}

TeamSettingsEdit.layout = {
    breadcrumbs: [
        {
            title: 'Workspace Settings',
            href: edit(),
        },
    ],
};
