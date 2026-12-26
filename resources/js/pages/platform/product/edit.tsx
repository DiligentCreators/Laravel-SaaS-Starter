import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { ProductHiddenFields } from '@/components/product-hidden-fields';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { BrandAssetField } from '@/components/brand-asset-field';
import { SettingSwitch } from '@/components/setting-switch';
import {
    destroy as destroyBranding,
    store as storeBranding,
} from '@/routes/platform/branding';
import { edit, update } from '@/routes/platform/product';
import { edit as webPushEdit } from '@/routes/platform/web-push';

type Option = {
    value: string;
    label: string;
};

type ModuleOption = {
    key: string;
    label: string;
    description: string;
    locked: boolean;
};

type Settings = {
    product_name: string;
    central_prefix: string;
    previous_central_prefixes: string[];
    identification: string;
    central_domain: string;
    domain_verification_prefix: string;
    modules: Record<string, boolean>;
    support_address: string | null;
    sms_driver: string;
    sms_from: string | null;
    google_client_id: string | null;
    google_client_secret_configured: boolean;
    google_redirect_uri: string | null;
    github_client_id: string | null;
    github_client_secret_configured: boolean;
    github_redirect_uri: string | null;
    stripe_key_configured: boolean;
    stripe_secret_configured: boolean;
    stripe_webhook_secret_configured: boolean;
    cashier_currency: string;
    reverb_app_id: string | null;
    reverb_app_key: string | null;
    reverb_app_secret_configured: boolean;
    reverb_host: string | null;
    reverb_port: number | null;
    reverb_scheme: string | null;
    demo_enabled: boolean;
    logo_light_url?: string | null;
    logo_dark_url?: string | null;
    favicon_url?: string | null;
};

type Props = {
    settings: Settings;
    modules: ModuleOption[];
    identifications: Option[];
    smsDrivers: Option[];
    embedded?: boolean;
    section?: 'all' | 'general' | 'routing';
};

export default function PlatformProductEdit({
    settings,
    modules,
    identifications,
    smsDrivers,
    embedded = false,
    section = 'all',
}: Props) {
    const { central, errors: pageErrors } = usePage().props;
    const appOrigin = central?.url ? new URL(central.url).origin : '';
    const [prefix, setPrefix] = useState(settings.central_prefix);
    const [identification, setIdentification] = useState(
        settings.identification,
    );
    const showGeneral = section === 'all' || section === 'general';
    const showRouting = section === 'all' || section === 'routing';
    const showModules = section === 'all';

    return (
        <>
            {embedded ? null : <Head title="Product settings" />}

            <div
                className={
                    embedded
                        ? 'flex flex-col gap-6'
                        : 'flex h-full flex-1 flex-col gap-6 p-4'
                }
            >
                {embedded ? null : (
                    <>
                        <Heading
                            title="Product settings"
                            description="Enable modules, set workspace URLs, and configure integrations from the UI without editing .env for every demo"
                        />

                        <p className="text-sm text-muted-foreground">
                            Mail is configured on the mail settings page.
                            Browser notifications are configured on the{' '}
                            <Link
                                href={webPushEdit()}
                                className="underline underline-offset-4"
                            >
                                Web Push settings
                            </Link>{' '}
                            page.
                        </p>
                    </>
                )}

                <Form
                    {...update.form()}
                    className="flex max-w-3xl flex-col gap-6"
                >
                    {({ errors: formErrors, processing }) => {
                        const errors = { ...pageErrors, ...formErrors };

                        return (
                            <>
                                {section !== 'all' ? (
                                    <ProductHiddenFields
                                        settings={settings}
                                        omit={
                                            section === 'general'
                                                ? [
                                                      'product_name',
                                                      'central_prefix',
                                                      'support_address',
                                                      'sms_driver',
                                                      'sms_from',
                                                      'google_client_id',
                                                      'google_redirect_uri',
                                                      'github_client_id',
                                                      'github_redirect_uri',
                                                      'reverb_app_id',
                                                      'reverb_app_key',
                                                      'reverb_host',
                                                      'reverb_port',
                                                      'reverb_scheme',
                                                      'demo_enabled',
                                                  ]
                                                : [
                                                      'identification',
                                                      'central_domain',
                                                      'domain_verification_prefix',
                                                  ]
                                        }
                                    />
                                ) : null}

                                {showGeneral ? (
                                    <section className="flex flex-col gap-4 rounded-lg border p-4">
                                        <Heading
                                            title="Identity"
                                            description="Product name and Central URL prefix"
                                        />
                                        <div className="grid gap-2">
                                            <Label htmlFor="product_name">
                                                Product name
                                            </Label>
                                            <Input
                                                id="product_name"
                                                name="product_name"
                                                defaultValue={
                                                    settings.product_name
                                                }
                                                required
                                            />
                                            <InputError
                                                message={errors.product_name}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="central_prefix">
                                                Central URL prefix
                                            </Label>
                                            <Input
                                                id="central_prefix"
                                                name="central_prefix"
                                                defaultValue={
                                                    settings.central_prefix
                                                }
                                                required
                                                minLength={3}
                                                maxLength={32}
                                                onChange={(event) =>
                                                    setPrefix(
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <InputError
                                                message={errors.central_prefix}
                                            />
                                            <p className="text-sm text-muted-foreground">
                                                Admin screens live at /{prefix}.
                                                Changing this requires typing
                                                the new prefix to confirm. Old
                                                prefixes keep redirecting.
                                            </p>
                                            <p className="rounded-md border bg-muted px-3 py-2 font-mono text-sm">
                                                {`${appOrigin}/${prefix || central?.prefix || ''}`}
                                            </p>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="confirm_prefix">
                                                Confirm new prefix
                                            </Label>
                                            <Input
                                                id="confirm_prefix"
                                                name="confirm_prefix"
                                                placeholder="Type the new prefix to confirm a change"
                                            />
                                            <InputError
                                                message={errors.confirm_prefix}
                                            />
                                        </div>
                                    </section>
                                ) : null}

                                {showRouting ? (
                                    <section className="flex flex-col gap-4 rounded-lg border p-4">
                                        <Heading
                                            title="Routing"
                                            description="Choose how workspaces are addressed and preview the resulting URL"
                                        />
                                        <input
                                            type="hidden"
                                            name="identification"
                                            value={identification}
                                        />
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            {identifications.map((option) => (
                                                <button
                                                    key={option.value}
                                                    type="button"
                                                    onClick={() =>
                                                        setIdentification(
                                                            option.value,
                                                        )
                                                    }
                                                    className={`rounded-lg border p-3 text-left ${
                                                        identification ===
                                                        option.value
                                                            ? 'border-primary'
                                                            : ''
                                                    }`}
                                                >
                                                    <div className="font-medium">
                                                        {option.label}
                                                    </div>
                                                    <div className="mt-1 text-sm text-muted-foreground">
                                                        {option.value === 'path'
                                                            ? '/{workspace}'
                                                            : option.value ===
                                                                'path_prefixed'
                                                              ? '/t/{workspace}'
                                                              : option.value ===
                                                                  'subdomain'
                                                                ? '{workspace}.{domain}'
                                                                : 'Custom domain'}
                                                    </div>
                                                </button>
                                            ))}
                                        </div>
                                        <InputError
                                            message={errors.identification}
                                        />
                                        <p className="text-sm text-muted-foreground">
                                            Path uses /slug, prefixed path uses
                                            /t/slug, and subdomain uses
                                            slug.central-domain. Subdomain mode
                                            resolves workspaces from the host
                                            even if the domains module is off.
                                        </p>
                                        {identification === 'subdomain' ? (
                                            <p className="text-sm text-muted-foreground">
                                                Point a wildcard DNS record for{' '}
                                                <span className="font-mono">
                                                    *.
                                                    {settings.central_domain}
                                                </span>{' '}
                                                at this application so each
                                                workspace subdomain can resolve.
                                            </p>
                                        ) : null}
                                        {identification !==
                                        settings.identification ? (
                                            <div className="grid gap-2">
                                                <Label htmlFor="confirm_routing">
                                                    Confirm routing change
                                                </Label>
                                                <Input
                                                    id="confirm_routing"
                                                    name="confirm_routing"
                                                    placeholder="Type SWITCH to confirm"
                                                />
                                                <InputError
                                                    message={
                                                        errors.confirm_routing
                                                    }
                                                />
                                            </div>
                                        ) : null}
                                        <div className="grid gap-2">
                                            <Label htmlFor="central_domain">
                                                Central domain
                                            </Label>
                                            <Input
                                                id="central_domain"
                                                name="central_domain"
                                                defaultValue={
                                                    settings.central_domain
                                                }
                                                required
                                            />
                                            <InputError
                                                message={errors.central_domain}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="domain_verification_prefix">
                                                Domain verification prefix
                                            </Label>
                                            <Input
                                                id="domain_verification_prefix"
                                                name="domain_verification_prefix"
                                                defaultValue={
                                                    settings.domain_verification_prefix
                                                }
                                                required
                                            />
                                            <InputError
                                                message={
                                                    errors.domain_verification_prefix
                                                }
                                            />
                                        </div>
                                        <p className="rounded-md border bg-muted px-3 py-2 font-mono text-sm">
                                            {identification === 'path_prefixed'
                                                ? '/t/acme/dashboard'
                                                : identification === 'subdomain'
                                                  ? `acme.${settings.central_domain}/dashboard`
                                                  : '/acme/dashboard'}
                                        </p>
                                    </section>
                                ) : null}

                                {showModules ? (
                                    <section className="flex flex-col gap-4 rounded-lg border p-4">
                                        <Heading
                                            title="Modules"
                                            description="Turn foundation and optional features on or off"
                                        />
                                        <div className="space-y-3">
                                            {modules.map((module) => (
                                                <SettingSwitch
                                                    key={module.key}
                                                    id={`module-${module.key}`}
                                                    name={`modules[${module.key}]`}
                                                    defaultChecked={
                                                        settings.modules[
                                                            module.key
                                                        ] ?? false
                                                    }
                                                    disabled={module.locked}
                                                    label={module.label}
                                                    description={
                                                        module.description
                                                    }
                                                />
                                            ))}
                                        </div>
                                        <InputError message={errors.modules} />
                                    </section>
                                ) : null}

                                {showGeneral ? (
                                    <>
                                        <section className="flex flex-col gap-4 rounded-lg border p-4">
                                            <Heading
                                                title="Support"
                                                description="Optional inbox for team support requests"
                                            />
                                            <div className="grid gap-2">
                                                <Label htmlFor="support_address">
                                                    Support email
                                                </Label>
                                                <Input
                                                    id="support_address"
                                                    name="support_address"
                                                    type="email"
                                                    defaultValue={
                                                        settings.support_address ??
                                                        ''
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.support_address
                                                    }
                                                />
                                            </div>
                                        </section>

                                        <section className="flex flex-col gap-4 rounded-lg border p-4">
                                            <Heading
                                                title="Social login"
                                                description="Google and GitHub credentials for Socialite"
                                            />
                                            <div className="grid gap-2">
                                                <Label htmlFor="google_client_id">
                                                    Google client ID
                                                </Label>
                                                <Input
                                                    id="google_client_id"
                                                    name="google_client_id"
                                                    defaultValue={
                                                        settings.google_client_id ??
                                                        ''
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.google_client_id
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="google_client_secret">
                                                    Google client secret
                                                </Label>
                                                <Input
                                                    id="google_client_secret"
                                                    name="google_client_secret"
                                                    type="password"
                                                    placeholder={
                                                        settings.google_client_secret_configured
                                                            ? 'Leave blank to keep the saved secret'
                                                            : 'Google client secret'
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.google_client_secret
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="google_redirect_uri">
                                                    Google redirect URI
                                                </Label>
                                                <Input
                                                    id="google_redirect_uri"
                                                    name="google_redirect_uri"
                                                    defaultValue={
                                                        settings.google_redirect_uri ??
                                                        ''
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.google_redirect_uri
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="github_client_id">
                                                    GitHub client ID
                                                </Label>
                                                <Input
                                                    id="github_client_id"
                                                    name="github_client_id"
                                                    defaultValue={
                                                        settings.github_client_id ??
                                                        ''
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.github_client_id
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="github_client_secret">
                                                    GitHub client secret
                                                </Label>
                                                <Input
                                                    id="github_client_secret"
                                                    name="github_client_secret"
                                                    type="password"
                                                    placeholder={
                                                        settings.github_client_secret_configured
                                                            ? 'Leave blank to keep the saved secret'
                                                            : 'GitHub client secret'
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.github_client_secret
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="github_redirect_uri">
                                                    GitHub redirect URI
                                                </Label>
                                                <Input
                                                    id="github_redirect_uri"
                                                    name="github_redirect_uri"
                                                    defaultValue={
                                                        settings.github_redirect_uri ??
                                                        ''
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.github_redirect_uri
                                                    }
                                                />
                                            </div>
                                        </section>

                                        <section className="flex flex-col gap-4 rounded-lg border p-4">
                                            <Heading
                                                title="SMS"
                                                description="Foundation SMS driver used by product code"
                                            />
                                            <div className="grid gap-2">
                                                <Label htmlFor="sms_driver">
                                                    SMS driver
                                                </Label>
                                                <select
                                                    id="sms_driver"
                                                    name="sms_driver"
                                                    defaultValue={
                                                        settings.sms_driver
                                                    }
                                                    className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                                >
                                                    {smsDrivers.map(
                                                        (option) => (
                                                            <option
                                                                key={
                                                                    option.value
                                                                }
                                                                value={
                                                                    option.value
                                                                }
                                                            >
                                                                {option.label}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                                <InputError
                                                    message={errors.sms_driver}
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="sms_from">
                                                    SMS from
                                                </Label>
                                                <Input
                                                    id="sms_from"
                                                    name="sms_from"
                                                    defaultValue={
                                                        settings.sms_from ?? ''
                                                    }
                                                />
                                                <InputError
                                                    message={errors.sms_from}
                                                />
                                            </div>
                                        </section>

                                        {section === 'all' ? (
                                            <section className="flex flex-col gap-4 rounded-lg border p-4">
                                                <Heading
                                                    title="Billing"
                                                    description="Stripe credentials used by Cashier"
                                                />
                                                <div className="grid gap-2">
                                                    <Label htmlFor="stripe_key">
                                                        Stripe publishable key
                                                    </Label>
                                                    <Input
                                                        id="stripe_key"
                                                        name="stripe_key"
                                                        type="password"
                                                        placeholder={
                                                            settings.stripe_key_configured
                                                                ? 'Leave blank to keep the saved key'
                                                                : 'pk_...'
                                                        }
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.stripe_key
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="stripe_secret">
                                                        Stripe secret key
                                                    </Label>
                                                    <Input
                                                        id="stripe_secret"
                                                        name="stripe_secret"
                                                        type="password"
                                                        placeholder={
                                                            settings.stripe_secret_configured
                                                                ? 'Leave blank to keep the saved secret'
                                                                : 'sk_...'
                                                        }
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.stripe_secret
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="stripe_webhook_secret">
                                                        Stripe webhook secret
                                                    </Label>
                                                    <Input
                                                        id="stripe_webhook_secret"
                                                        name="stripe_webhook_secret"
                                                        type="password"
                                                        placeholder={
                                                            settings.stripe_webhook_secret_configured
                                                                ? 'Leave blank to keep the saved secret'
                                                                : 'whsec_...'
                                                        }
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.stripe_webhook_secret
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="cashier_currency">
                                                        Currency
                                                    </Label>
                                                    <Input
                                                        id="cashier_currency"
                                                        name="cashier_currency"
                                                        defaultValue={
                                                            settings.cashier_currency
                                                        }
                                                        required
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.cashier_currency
                                                        }
                                                    />
                                                </div>
                                            </section>
                                        ) : null}

                                        <section className="flex flex-col gap-4 rounded-lg border p-4">
                                            <Heading
                                                title="Realtime"
                                                description="Reverb credentials used when the realtime module is enabled"
                                            />
                                            <div className="grid gap-2">
                                                <Label htmlFor="reverb_app_id">
                                                    Reverb app ID
                                                </Label>
                                                <Input
                                                    id="reverb_app_id"
                                                    name="reverb_app_id"
                                                    defaultValue={
                                                        settings.reverb_app_id ??
                                                        ''
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.reverb_app_id
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="reverb_app_key">
                                                    Reverb app key
                                                </Label>
                                                <Input
                                                    id="reverb_app_key"
                                                    name="reverb_app_key"
                                                    defaultValue={
                                                        settings.reverb_app_key ??
                                                        ''
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.reverb_app_key
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="reverb_app_secret">
                                                    Reverb app secret
                                                </Label>
                                                <Input
                                                    id="reverb_app_secret"
                                                    name="reverb_app_secret"
                                                    type="password"
                                                    placeholder={
                                                        settings.reverb_app_secret_configured
                                                            ? 'Leave blank to keep the saved secret'
                                                            : 'Reverb app secret'
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors.reverb_app_secret
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="reverb_host">
                                                    Reverb host
                                                </Label>
                                                <Input
                                                    id="reverb_host"
                                                    name="reverb_host"
                                                    defaultValue={
                                                        settings.reverb_host ??
                                                        ''
                                                    }
                                                />
                                                <InputError
                                                    message={errors.reverb_host}
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="reverb_port">
                                                    Reverb port
                                                </Label>
                                                <Input
                                                    id="reverb_port"
                                                    name="reverb_port"
                                                    type="number"
                                                    defaultValue={
                                                        settings.reverb_port ??
                                                        8080
                                                    }
                                                />
                                                <InputError
                                                    message={errors.reverb_port}
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="reverb_scheme">
                                                    Reverb scheme
                                                </Label>
                                                <select
                                                    id="reverb_scheme"
                                                    name="reverb_scheme"
                                                    defaultValue={
                                                        settings.reverb_scheme ??
                                                        'http'
                                                    }
                                                    className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                                >
                                                    <option value="http">
                                                        HTTP
                                                    </option>
                                                    <option value="https">
                                                        HTTPS
                                                    </option>
                                                </select>
                                                <InputError
                                                    message={
                                                        errors.reverb_scheme
                                                    }
                                                />
                                            </div>
                                        </section>

                                        <section className="flex flex-col gap-4 rounded-lg border p-4">
                                            <Heading
                                                title="Demo catalog"
                                                description="Controls whether demo:sync keeps the known demo users and workspaces"
                                            />
                                            <SettingSwitch
                                                id="demo_enabled"
                                                name="demo_enabled"
                                                defaultChecked={
                                                    settings.demo_enabled
                                                }
                                                label="Demo enabled"
                                                description="Keep this off on production. Use demo:sync after changing the flag."
                                            />
                                            <InputError
                                                message={errors.demo_enabled}
                                            />
                                        </section>
                                    </>
                                ) : null}

                                <div>
                                    <Button disabled={processing}>
                                        Save product settings
                                    </Button>
                                </div>
                            </>
                        );
                    }}
                </Form>

                {showGeneral ? (
                    <section className="flex max-w-3xl flex-col gap-3 rounded-lg border p-4">
                        <Heading
                            title="Logos and favicon"
                            description="PNG, JPG, WebP, or ICO. SVG files are not allowed."
                        />
                        <BrandAssetField
                            id="logo_light"
                            label="Light logo"
                            description="Shown on light backgrounds. PNG, JPG, WebP, or ICO up to 1 MB."
                            previewUrl={settings.logo_light_url}
                            upload={storeBranding.form({
                                asset: 'logo-light',
                            })}
                            remove={destroyBranding.form({
                                asset: 'logo-light',
                            })}
                        />
                        <BrandAssetField
                            id="logo_dark"
                            label="Dark logo"
                            description="Shown in dark mode. Falls back to the light logo when empty."
                            previewUrl={settings.logo_dark_url}
                            upload={storeBranding.form({
                                asset: 'logo-dark',
                            })}
                            remove={destroyBranding.form({
                                asset: 'logo-dark',
                            })}
                        />
                        <BrandAssetField
                            id="favicon"
                            label="Favicon"
                            description="Browser tab icon. PNG, JPG, WebP, or ICO up to 256 KB."
                            previewUrl={settings.favicon_url}
                            upload={storeBranding.form({
                                asset: 'favicon',
                            })}
                            remove={destroyBranding.form({
                                asset: 'favicon',
                            })}
                        />
                    </section>
                ) : null}
            </div>
        </>
    );
}

PlatformProductEdit.layout = () => ({
    breadcrumbs: [
        {
            title: 'Product settings',
            href: edit(),
        },
    ],
});
