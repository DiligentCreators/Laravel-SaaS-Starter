import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { CopyBox } from '@/components/copy-box';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { PageTabs } from '@/components/page-tabs';
import { autoForeground } from '@/components/theme/contrast';
import { PresetSwatches } from '@/components/theme/preset-swatches';
import { ThemeColorRow } from '@/components/theme/theme-color-row';
import { ThemePreview } from '@/components/theme/theme-preview';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, store, verify } from '@/routes/domains';
import { BrandAssetField } from '@/components/brand-asset-field';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { MailerCards } from '@/components/mailer-cards';
import { SettingSwitch } from '@/components/setting-switch';
import { WorkspaceAvatar } from '@/components/workspace-avatar';
import { moduleIcon } from '@/lib/module-icons';
import { edit, theme as updateTheme, update } from '@/routes/team-settings';
import {
    test as testMail,
    update as updateMail,
} from '@/routes/team-settings/mail';
import {
    destroy as destroyWebhook,
    rotate as rotateWebhook,
    store as storeWebhook,
    test as testWebhook,
    update as updateWebhook,
} from '@/routes/team-settings/webhooks';
import {
    destroy as destroyLogo,
    store as storeLogo,
} from '@/routes/team-settings/logo';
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
    tab?:
        | 'general'
        | 'appearance'
        | 'mail'
        | 'integrations'
        | 'domains'
        | 'modules';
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
    workspace?: {
        name: string;
        slug: string;
        url?: string;
        logoUrl?: string | null;
        canEditLogo?: boolean;
        canRename?: boolean;
    };
    mailOverrideAllowed?: boolean;
    mail?: {
        settings: {
            use_platform_default: boolean;
            mailer: string;
            from_address: string;
            from_name: string;
            smtp_host: string | null;
            smtp_port: number | null;
            smtp_username: string | null;
            smtp_scheme: string | null;
            smtp_password_configured: boolean;
            smtp_password_last_four: string | null;
            postmark_token_configured: boolean;
            postmark_token_last_four: string | null;
            postmark_message_stream: string | null;
            mailgun_domain: string | null;
            mailgun_region: string;
            mailgun_username: string | null;
            mailgun_secret_configured: boolean;
            mailgun_secret_last_four: string | null;
            ses_key_configured: boolean;
            ses_key_last_four: string | null;
            ses_secret_configured: boolean;
            ses_secret_last_four: string | null;
            ses_region: string;
            platform_mailer: string;
            platform_from_address: string;
            platform_from_name: string;
        };
        mailers: Option[];
        canEdit: boolean;
    };
    webhooks?: Array<{
        id: number;
        url: string;
        description: string | null;
        events: string[];
        isActive: boolean;
        secretLastFour: string;
        lastDeliveryStatus: string | null;
        lastDeliveryCode: number | null;
        lastDeliveryAt: string | null;
        deliveries: Array<{
            id: number;
            event: string;
            status: string;
            responseCode: number | null;
            durationMs: number | null;
            createdAt: string | null;
        }>;
    }>;
    webhookEvents?: Option[];
    revealedWebhookSecret?: string | null;
    canEditWebhooks?: boolean;
    presets: ThemePresetOption[];
    otherWorkspaces?: Array<{
        id: number;
        name: string;
        slug: string;
        themeSource: 'custom' | 'inherit';
        accentColor: string;
        logoUrl?: string | null;
    }>;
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
    workspace,
    presets,
    otherWorkspaces = [],
    mailOverrideAllowed = false,
    mail,
    webhooks = [],
    webhookEvents = [],
    revealedWebhookSecret,
    canEditWebhooks = false,
}: Props) {
    const { auth, currentTeam } = usePage().props;
    const [usePlatformDefault, setUsePlatformDefault] = useState(
        mail?.settings.use_platform_default ?? true,
    );
    const [mailer, setMailer] = useState(mail?.settings.mailer ?? 'log');
    const [editingWebhookId, setEditingWebhookId] = useState<number | null>(
        null,
    );
    const [deletingWebhookId, setDeletingWebhookId] = useState<number | null>(
        null,
    );
    const teamSlug = currentTeam?.slug ?? '';
    const stored = theme.stored ?? theme.central;
    const savedThemeMode = theme.mode === 'custom' ? 'custom' : 'inherit';
    const [themeMode, setThemeMode] = useState(savedThemeMode);
    const [preset, setPreset] = useState(stored.preset ?? theme.central.preset);
    const [primary, setPrimary] = useState(
        stored.light?.primary ?? theme.central.light.primary,
    );
    const [accent, setAccent] = useState(
        stored.light?.accent || theme.central.light.accent,
    );

    useEffect(() => {
        const nextStored = theme.stored ?? theme.central;
        setThemeMode(theme.mode === 'custom' ? 'custom' : 'inherit');
        setPreset(nextStored.preset ?? theme.central.preset);
        setPrimary(nextStored.light?.primary ?? theme.central.light.primary);
        setAccent(nextStored.light?.accent || theme.central.light.accent);
    }, [theme.mode, theme.stored, theme.central]);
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
        setThemeMode(theme.mode === 'custom' ? 'custom' : 'inherit');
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
                    description="Name, branding, mail, webhooks, domains, and modules for this workspace"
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
                        {
                            id: 'mail',
                            label: 'Workspace Mail',
                            href: edit.url(teamSlug, {
                                query: { tab: 'mail' },
                            }),
                        },
                        {
                            id: 'integrations',
                            label: 'Webhooks & Integrations',
                            href: edit.url(teamSlug, {
                                query: { tab: 'integrations' },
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
                                {workspace?.canRename ? (
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            Workspace name
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={workspace.name}
                                            required
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                ) : (
                                    <div className="grid gap-2">
                                        <Label>Workspace name</Label>
                                        <p className="text-sm">
                                            {workspace?.name}
                                        </p>
                                    </div>
                                )}
                                <div className="grid gap-2">
                                    <Label>Slug</Label>
                                    <p className="font-mono text-sm">
                                        {workspace?.slug}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        Contact a platform admin to change the
                                        slug.
                                    </p>
                                </div>
                                {workspace?.url ? (
                                    <CopyBox
                                        label="Workspace URL"
                                        value={workspace.url}
                                    />
                                ) : null}
                                <p className="text-sm text-muted-foreground">
                                    Update the workspace logo on the{' '}
                                    <Link
                                        href={edit.url(teamSlug, {
                                            query: { tab: 'appearance' },
                                        })}
                                        className="text-primary-text underline"
                                    >
                                        Appearance & Branding
                                    </Link>{' '}
                                    tab.
                                </p>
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
                    <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                        <div className="flex flex-col gap-4 rounded-xl border p-5">
                            <Heading
                                title="Workspace theme"
                                description="Choose how this workspace looks for its members."
                            />

                            {!theme.allowOverride ? (
                                <p className="text-sm text-muted-foreground">
                                    Your theme is managed by the platform.
                                    Custom workspace colors are kept and
                                    restored if Central turns overrides back on.
                                </p>
                            ) : !theme.canEdit ? (
                                <p className="text-sm text-muted-foreground">
                                    You can view the workspace theme, but you do
                                    not have permission to change it.
                                </p>
                            ) : (
                                <Form
                                    {...updateTheme.form(teamSlug)}
                                    className="flex flex-col gap-4"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <div className="text-sm font-medium">
                                                Theme source
                                            </div>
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
                                                                    theme
                                                                        .central
                                                                        .light
                                                                        .primary,
                                                            }}
                                                        />
                                                        {
                                                            theme.central.light
                                                                .primary
                                                        }
                                                    </div>
                                                    <p className="mt-1 text-sm text-muted-foreground">
                                                        Always follows the
                                                        platform theme.
                                                    </p>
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
                                                    <div className="text-sm font-medium">
                                                        Accent presets
                                                    </div>
                                                    <PresetSwatches
                                                        presets={presets}
                                                        value={preset}
                                                        onSelect={(option) => {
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
                                                    />
                                                    <input
                                                        type="hidden"
                                                        name="preset"
                                                        value={preset}
                                                    />
                                                    <ThemeColorRow
                                                        id="light_primary"
                                                        name="light_primary"
                                                        label="Primary"
                                                        value={primary}
                                                        onChange={setPrimary}
                                                        error={
                                                            errors.light_primary
                                                        }
                                                    />
                                                    <ThemeColorRow
                                                        id="light_accent"
                                                        name="light_accent"
                                                        label="Accent"
                                                        value={accent}
                                                        onChange={setAccent}
                                                        error={
                                                            errors.light_accent
                                                        }
                                                    />
                                                </>
                                            )}

                                            <div className="flex flex-wrap items-center gap-2 text-sm">
                                                <span>
                                                    Contrast:{' '}
                                                    {contrast.ratio.toFixed(1)}
                                                    :1
                                                </span>
                                                <span
                                                    className={`rounded-full border px-2 py-0.5 text-xs font-medium ${
                                                        contrast.passes
                                                            ? 'border-success/30 bg-success/10 text-success'
                                                            : 'border-danger/30 bg-danger/10 text-danger'
                                                    }`}
                                                >
                                                    {contrast.passes
                                                        ? 'Pass AA'
                                                        : 'Fail'}
                                                </span>
                                                <span className="font-mono text-muted-foreground">
                                                    Auto foreground{' '}
                                                    {contrast.color.toUpperCase()}
                                                </span>
                                            </div>
                                            <div className="flex gap-2">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={resetTheme}
                                                >
                                                    Reset
                                                </Button>
                                                <Button disabled={processing}>
                                                    Save changes
                                                </Button>
                                            </div>
                                        </>
                                    )}
                                </Form>
                            )}
                        </div>

                        <div className="flex flex-col gap-4">
                            <div className="rounded-xl border p-4">
                                <Heading
                                    variant="small"
                                    title="Live preview"
                                    description="Updates as you pick colours."
                                />
                                <div className="mt-3">
                                    <ThemePreview
                                        primary={contrast.background}
                                        accent={previewAccent}
                                        canvas={theme.central.light.canvas}
                                        sidebar={theme.central.light.sidebar}
                                        foreground={contrast.color}
                                    />
                                </div>
                                <p className="mt-3 text-sm text-muted-foreground">
                                    {themeMode === 'custom'
                                        ? 'Custom workspace theme'
                                        : 'Inherited from Central default theme'}
                                </p>
                            </div>

                            <div className="rounded-xl border p-4">
                                <Heading
                                    variant="small"
                                    title="Workspace logo"
                                    description="Shown in the switcher and sidebar."
                                />
                                <div className="mt-3 flex items-center gap-3">
                                    <WorkspaceAvatar
                                        team={{
                                            name:
                                                workspace?.name ??
                                                currentTeam?.name ??
                                                'Workspace',
                                            accentColor:
                                                currentTeam?.accentColor,
                                            logoUrl: workspace?.logoUrl,
                                        }}
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        This logo appears in the workspace
                                        switcher and sidebar.
                                    </p>
                                </div>
                                <div className="mt-3">
                                    <BrandAssetField
                                        id="workspace_logo"
                                        label="Workspace logo"
                                        description="PNG, JPG, WebP, or ICO up to 1 MB. SVG files are not allowed."
                                        previewUrl={workspace?.logoUrl}
                                        upload={storeLogo.form(teamSlug)}
                                        remove={destroyLogo.form(teamSlug)}
                                        disabled={!workspace?.canEditLogo}
                                    />
                                </div>
                            </div>

                            <div className="rounded-xl border p-4">
                                <Heading
                                    variant="small"
                                    title="Other workspaces"
                                    description="Each workspace keeps its own theme."
                                />
                                {otherWorkspaces.length === 0 ? (
                                    <p className="mt-3 text-sm text-muted-foreground">
                                        You do not belong to another workspace.
                                    </p>
                                ) : (
                                    <ul className="mt-3 space-y-3">
                                        {otherWorkspaces.map((item) => (
                                            <li
                                                key={item.id}
                                                className="flex items-center justify-between gap-3"
                                            >
                                                <div className="flex items-center gap-2">
                                                    <WorkspaceAvatar
                                                        team={{
                                                            name: item.name,
                                                            accentColor:
                                                                item.accentColor,
                                                            logoUrl:
                                                                item.logoUrl,
                                                        }}
                                                    />
                                                    <span className="text-sm font-medium">
                                                        {item.name}
                                                    </span>
                                                </div>
                                                <span className="text-xs text-muted-foreground">
                                                    {item.themeSource ===
                                                    'custom'
                                                        ? `Custom · ${item.accentColor}`
                                                        : 'Central default'}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>
                        </div>
                    </div>
                ) : null}

                {tab === 'mail' ? (
                    <div className="flex max-w-xl flex-col gap-4">
                        {!mailOverrideAllowed ? (
                            <p className="rounded-lg border p-4 text-sm text-muted-foreground">
                                This workspace uses the platform mail provider (
                                {mail?.settings.platform_mailer} ·{' '}
                                {mail?.settings.platform_from_name} &lt;
                                {mail?.settings.platform_from_address}
                                &gt;). A platform admin can allow custom
                                workspace mail later.
                            </p>
                        ) : !mail?.canEdit ? (
                            <p className="rounded-lg border p-4 text-sm text-muted-foreground">
                                You can view workspace mail, but you do not have
                                permission to change it.
                            </p>
                        ) : (
                            <Form
                                {...updateMail.form(teamSlug)}
                                className="flex flex-col gap-4 rounded-lg border p-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <label className="flex items-center gap-2 text-sm">
                                            <input
                                                type="hidden"
                                                name="use_platform_default"
                                                value={
                                                    usePlatformDefault
                                                        ? '1'
                                                        : '0'
                                                }
                                            />
                                            <input
                                                type="checkbox"
                                                checked={usePlatformDefault}
                                                onChange={(event) =>
                                                    setUsePlatformDefault(
                                                        event.target.checked,
                                                    )
                                                }
                                            />
                                            Use platform default mail
                                        </label>
                                        {!usePlatformDefault ? (
                                            <>
                                                <div className="grid gap-2">
                                                    <Label>Mail provider</Label>
                                                    <MailerCards
                                                        value={mailer}
                                                        onChange={setMailer}
                                                        options={mail.mailers}
                                                    />
                                                    <InputError
                                                        message={errors.mailer}
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="from_address">
                                                        From address
                                                    </Label>
                                                    <Input
                                                        id="from_address"
                                                        name="from_address"
                                                        type="email"
                                                        defaultValue={
                                                            mail.settings
                                                                .from_address
                                                        }
                                                        required
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.from_address
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="from_name">
                                                        From name
                                                    </Label>
                                                    <Input
                                                        id="from_name"
                                                        name="from_name"
                                                        defaultValue={
                                                            mail.settings
                                                                .from_name
                                                        }
                                                        required
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.from_name
                                                        }
                                                    />
                                                </div>
                                                {mailer === 'smtp' ? (
                                                    <>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="smtp_host">
                                                                SMTP host
                                                            </Label>
                                                            <Input
                                                                id="smtp_host"
                                                                name="smtp_host"
                                                                defaultValue={
                                                                    mail
                                                                        .settings
                                                                        .smtp_host ??
                                                                    ''
                                                                }
                                                            />
                                                            <InputError
                                                                message={
                                                                    errors.smtp_host
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="smtp_port">
                                                                SMTP port
                                                            </Label>
                                                            <Input
                                                                id="smtp_port"
                                                                name="smtp_port"
                                                                type="number"
                                                                defaultValue={
                                                                    mail
                                                                        .settings
                                                                        .smtp_port ??
                                                                    587
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="smtp_username">
                                                                SMTP username
                                                            </Label>
                                                            <Input
                                                                id="smtp_username"
                                                                name="smtp_username"
                                                                defaultValue={
                                                                    mail
                                                                        .settings
                                                                        .smtp_username ??
                                                                    ''
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="smtp_password">
                                                                SMTP password
                                                            </Label>
                                                            <Input
                                                                id="smtp_password"
                                                                name="smtp_password"
                                                                type="password"
                                                                placeholder={
                                                                    mail
                                                                        .settings
                                                                        .smtp_password_configured
                                                                        ? `Leave blank to keep •••• ${mail.settings.smtp_password_last_four ?? ''}`
                                                                        : 'SMTP password'
                                                                }
                                                            />
                                                        </div>
                                                    </>
                                                ) : null}
                                                {mailer === 'postmark' ? (
                                                    <div className="grid gap-2">
                                                        <Label htmlFor="postmark_token">
                                                            Postmark token
                                                        </Label>
                                                        <Input
                                                            id="postmark_token"
                                                            name="postmark_token"
                                                            type="password"
                                                            placeholder={
                                                                mail.settings
                                                                    .postmark_token_configured
                                                                    ? `Leave blank to keep •••• ${mail.settings.postmark_token_last_four ?? ''}`
                                                                    : 'Postmark server token'
                                                            }
                                                        />
                                                        <InputError
                                                            message={
                                                                errors.postmark_token
                                                            }
                                                        />
                                                    </div>
                                                ) : null}
                                                {mailer === 'mailgun' ? (
                                                    <>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="mailgun_domain">
                                                                Mailgun domain
                                                            </Label>
                                                            <Input
                                                                id="mailgun_domain"
                                                                name="mailgun_domain"
                                                                defaultValue={
                                                                    mail
                                                                        .settings
                                                                        .mailgun_domain ??
                                                                    ''
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="mailgun_region">
                                                                Mailgun region
                                                            </Label>
                                                            <select
                                                                id="mailgun_region"
                                                                name="mailgun_region"
                                                                defaultValue={
                                                                    mail
                                                                        .settings
                                                                        .mailgun_region
                                                                }
                                                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                                            >
                                                                <option value="us">
                                                                    United
                                                                    States
                                                                </option>
                                                                <option value="eu">
                                                                    Europe
                                                                </option>
                                                            </select>
                                                        </div>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="mailgun_username">
                                                                Mailgun username
                                                            </Label>
                                                            <Input
                                                                id="mailgun_username"
                                                                name="mailgun_username"
                                                                defaultValue={
                                                                    mail
                                                                        .settings
                                                                        .mailgun_username ??
                                                                    ''
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="mailgun_secret">
                                                                Mailgun password
                                                            </Label>
                                                            <Input
                                                                id="mailgun_secret"
                                                                name="mailgun_secret"
                                                                type="password"
                                                                placeholder={
                                                                    mail
                                                                        .settings
                                                                        .mailgun_secret_configured
                                                                        ? `Leave blank to keep •••• ${mail.settings.mailgun_secret_last_four ?? ''}`
                                                                        : 'Mailgun SMTP password'
                                                                }
                                                            />
                                                            <InputError
                                                                message={
                                                                    errors.mailgun_secret
                                                                }
                                                            />
                                                        </div>
                                                    </>
                                                ) : null}
                                                {mailer === 'ses' ? (
                                                    <>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="ses_key">
                                                                Access key ID
                                                            </Label>
                                                            <Input
                                                                id="ses_key"
                                                                name="ses_key"
                                                                type="password"
                                                                placeholder={
                                                                    mail
                                                                        .settings
                                                                        .ses_key_configured
                                                                        ? `Leave blank to keep •••• ${mail.settings.ses_key_last_four ?? ''}`
                                                                        : 'Amazon SES access key ID'
                                                                }
                                                            />
                                                            <InputError
                                                                message={
                                                                    errors.ses_key
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="ses_secret">
                                                                Secret access
                                                                key
                                                            </Label>
                                                            <Input
                                                                id="ses_secret"
                                                                name="ses_secret"
                                                                type="password"
                                                                placeholder={
                                                                    mail
                                                                        .settings
                                                                        .ses_secret_configured
                                                                        ? `Leave blank to keep •••• ${mail.settings.ses_secret_last_four ?? ''}`
                                                                        : 'Amazon SES secret access key'
                                                                }
                                                            />
                                                            <InputError
                                                                message={
                                                                    errors.ses_secret
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="ses_region">
                                                                Region
                                                            </Label>
                                                            <Input
                                                                id="ses_region"
                                                                name="ses_region"
                                                                defaultValue={
                                                                    mail
                                                                        .settings
                                                                        .ses_region
                                                                }
                                                            />
                                                        </div>
                                                    </>
                                                ) : null}
                                            </>
                                        ) : null}
                                        <InputError
                                            message={
                                                errors.use_platform_default
                                            }
                                        />
                                        <Button disabled={processing}>
                                            Save mail settings
                                        </Button>
                                    </>
                                )}
                            </Form>
                        )}

                        {mail?.canEdit ? (
                            <Form
                                {...testMail.form(teamSlug)}
                                className="flex flex-col gap-4 rounded-lg border p-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <Heading
                                            variant="small"
                                            title="Send a test email"
                                            description="Uses this workspace mail settings when a custom provider is active."
                                        />
                                        <div className="grid gap-2">
                                            <Label htmlFor="recipient">
                                                Recipient
                                            </Label>
                                            <Input
                                                id="recipient"
                                                name="recipient"
                                                type="email"
                                                defaultValue={
                                                    auth.user?.email ?? ''
                                                }
                                                required
                                            />
                                            <InputError
                                                message={errors.recipient}
                                            />
                                        </div>
                                        <Button
                                            disabled={processing}
                                            variant="outline"
                                        >
                                            Send test email
                                        </Button>
                                    </>
                                )}
                            </Form>
                        ) : null}
                    </div>
                ) : null}

                {tab === 'integrations' ? (
                    <div className="flex flex-col gap-4">
                        {revealedWebhookSecret ? (
                            <CopyBox
                                label="Signing secret (shown once)"
                                value={revealedWebhookSecret}
                            />
                        ) : null}

                        {canEditWebhooks ? (
                            <Form
                                {...storeWebhook.form(teamSlug)}
                                className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                                resetOnSuccess
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <Heading
                                            variant="small"
                                            title="Add endpoint"
                                            description="HTTPS URLs only. Local and private hosts are rejected."
                                        />
                                        <div className="grid gap-2">
                                            <Label htmlFor="webhook-url">
                                                URL
                                            </Label>
                                            <Input
                                                id="webhook-url"
                                                name="url"
                                                placeholder="https://example.com/hooks"
                                                required
                                            />
                                            <InputError message={errors.url} />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="webhook-description">
                                                Description
                                            </Label>
                                            <Input
                                                id="webhook-description"
                                                name="description"
                                            />
                                        </div>
                                        <fieldset className="grid gap-2">
                                            <legend className="text-sm font-medium">
                                                Events
                                            </legend>
                                            {webhookEvents.map((event) => (
                                                <label
                                                    key={event.value}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        name="events[]"
                                                        value={event.value}
                                                    />
                                                    {event.label}
                                                </label>
                                            ))}
                                            <InputError
                                                message={errors.events}
                                            />
                                        </fieldset>
                                        <Button disabled={processing}>
                                            Add endpoint
                                        </Button>
                                    </>
                                )}
                            </Form>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                You can view webhook endpoints, but you do not
                                have permission to change them.
                            </p>
                        )}

                        {webhooks.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No webhook endpoints have been added yet.
                            </p>
                        ) : (
                            webhooks.map((webhook) => (
                                <article
                                    key={webhook.id}
                                    className="space-y-3 rounded-xl border p-4"
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <p className="font-mono text-sm">
                                                {webhook.url}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {webhook.description ||
                                                    'No description'}{' '}
                                                · secret ••••
                                                {webhook.secretLastFour} ·{' '}
                                                {webhook.isActive
                                                    ? 'Active'
                                                    : 'Paused'}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                Last delivery:{' '}
                                                {webhook.lastDeliveryStatus ??
                                                    'None yet'}
                                                {webhook.lastDeliveryCode
                                                    ? ` (${webhook.lastDeliveryCode})`
                                                    : ''}
                                            </p>
                                        </div>
                                        {canEditWebhooks ? (
                                            <div className="flex flex-wrap gap-2">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setEditingWebhookId(
                                                            webhook.id,
                                                        )
                                                    }
                                                >
                                                    Edit
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.post(
                                                            testWebhook.url([
                                                                teamSlug,
                                                                webhook.id,
                                                            ]),
                                                        )
                                                    }
                                                >
                                                    Send test
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.post(
                                                            rotateWebhook.url([
                                                                teamSlug,
                                                                webhook.id,
                                                            ]),
                                                        )
                                                    }
                                                >
                                                    Rotate secret
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setDeletingWebhookId(
                                                            webhook.id,
                                                        )
                                                    }
                                                >
                                                    Delete
                                                </Button>
                                            </div>
                                        ) : null}
                                    </div>
                                    <p className="text-sm">
                                        Events: {webhook.events.join(', ')}
                                    </p>
                                    {webhook.deliveries.length > 0 ? (
                                        <ul className="space-y-1 text-sm text-muted-foreground">
                                            {webhook.deliveries
                                                .slice(0, 5)
                                                .map((delivery) => (
                                                    <li key={delivery.id}>
                                                        {delivery.event} ·{' '}
                                                        {delivery.status}
                                                        {delivery.responseCode
                                                            ? ` · ${delivery.responseCode}`
                                                            : ''}
                                                    </li>
                                                ))}
                                        </ul>
                                    ) : null}
                                    {editingWebhookId === webhook.id &&
                                    canEditWebhooks ? (
                                        <Form
                                            {...updateWebhook.form([
                                                teamSlug,
                                                webhook.id,
                                            ])}
                                            className="flex flex-col gap-3 rounded-lg border p-3"
                                        >
                                            {({ errors, processing }) => (
                                                <>
                                                    <Input
                                                        name="url"
                                                        defaultValue={
                                                            webhook.url
                                                        }
                                                        required
                                                    />
                                                    <InputError
                                                        message={errors.url}
                                                    />
                                                    <Input
                                                        name="description"
                                                        defaultValue={
                                                            webhook.description ??
                                                            ''
                                                        }
                                                    />
                                                    {webhookEvents.map(
                                                        (event) => (
                                                            <label
                                                                key={
                                                                    event.value
                                                                }
                                                                className="flex items-center gap-2 text-sm"
                                                            >
                                                                <input
                                                                    type="checkbox"
                                                                    name="events[]"
                                                                    value={
                                                                        event.value
                                                                    }
                                                                    defaultChecked={webhook.events.includes(
                                                                        event.value,
                                                                    )}
                                                                />
                                                                {event.label}
                                                            </label>
                                                        ),
                                                    )}
                                                    <label className="flex items-center gap-2 text-sm">
                                                        <input
                                                            type="hidden"
                                                            name="is_active"
                                                            value="0"
                                                        />
                                                        <input
                                                            type="checkbox"
                                                            name="is_active"
                                                            value="1"
                                                            defaultChecked={
                                                                webhook.isActive
                                                            }
                                                        />
                                                        Active
                                                    </label>
                                                    <div className="flex gap-2">
                                                        <Button
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            Save endpoint
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            onClick={() =>
                                                                setEditingWebhookId(
                                                                    null,
                                                                )
                                                            }
                                                        >
                                                            Cancel
                                                        </Button>
                                                    </div>
                                                </>
                                            )}
                                        </Form>
                                    ) : null}
                                </article>
                            ))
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
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-4 md:grid-cols-2">
                                    {modules.map((module) => {
                                        const Icon = moduleIcon(module.key);

                                        return (
                                            <article
                                                key={module.key}
                                                className="rounded-xl border p-4"
                                            >
                                                <div className="mb-3 flex items-start gap-3">
                                                    <div className="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                                        <Icon className="size-5" />
                                                    </div>
                                                    <div>
                                                        <h2 className="font-semibold">
                                                            {module.name}
                                                        </h2>
                                                        <p className="font-mono text-[11px] text-muted-foreground">
                                                            {module.key}
                                                        </p>
                                                    </div>
                                                </div>
                                                <SettingSwitch
                                                    id={`module-${module.key}`}
                                                    name={`modules[${module.key}]`}
                                                    defaultChecked={
                                                        module.enabled
                                                    }
                                                    disabled={
                                                        !canManageModules ||
                                                        module.locked
                                                    }
                                                    label={module.name}
                                                    description={`${module.description}${
                                                        module.locked
                                                            ? module.allowedByCentral
                                                                ? ' Locked on.'
                                                                : ' Disabled by Central.'
                                                            : ''
                                                    }`}
                                                />
                                            </article>
                                        );
                                    })}
                                </div>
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

            <ConfirmDialog
                open={deletingWebhookId !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setDeletingWebhookId(null);
                    }
                }}
                title="Delete webhook endpoint?"
                description="This workspace will stop sending events to that URL."
                confirmLabel="Delete endpoint"
                destructive
                onConfirm={() => {
                    if (deletingWebhookId === null) {
                        return;
                    }

                    router.delete(
                        destroyWebhook.url([teamSlug, deletingWebhookId]),
                    );
                    setDeletingWebhookId(null);
                }}
            />
        </>
    );
}

TeamSettingsEdit.layout = () => ({
    breadcrumbs: [
        {
            title: 'Workspace Settings',
            href: edit(),
        },
    ],
});
