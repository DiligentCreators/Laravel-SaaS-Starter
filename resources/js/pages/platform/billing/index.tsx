import { Form, Head } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { CopyBox } from '@/components/copy-box';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { ProductHiddenFields } from '@/components/product-hidden-fields';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, invoices, update } from '@/routes/platform/billing';
import { update as updateProduct } from '@/routes/platform/product';

type Mode = { value: string; label: string };
type ModuleOption = { key: string; name: string };

type Analytics = {
    subscriptions: {
        active: number;
        total: number;
        statuses: Record<string, number>;
    };
    invoices: {
        total: number;
        paid: number;
        open: number;
        overdue: number;
        revenue_minor: number;
        open_minor: number;
        overdue_minor: number;
    };
    topPlans: Array<{ name: string; slug: string; workspaces: number }>;
    topModules: Array<{ key: string; name: string; enabledWorkspaces: number }>;
};

type ProductFormSettings = ComponentProps<
    typeof ProductHiddenFields
>['settings'] & {
    stripe_key_configured?: boolean;
    stripe_secret_configured?: boolean;
    stripe_webhook_secret_configured?: boolean;
    cashier_currency?: string;
};

type PlanRow = {
    name: string;
    slug: string;
    stripePriceId: string | null;
    status: string;
};

type Props = {
    settings: {
        billing_mode: string;
        workspace_price_minor: number;
        workspace_price?: string;
        module_prices: Record<string, number>;
        module_prices_major?: Record<string, string>;
        billing_currency: string;
        stripe_key_configured?: boolean;
        stripe_secret_configured?: boolean;
        stripe_webhook_secret_configured?: boolean;
        cashier_currency?: string;
        stripe_mode?: string | null;
        stripe_connected?: boolean;
        webhook_url?: string;
    };
    modes: Mode[];
    modules: ModuleOption[];
    analytics?: Analytics | null;
    plans?: PlanRow[];
    embedded?: boolean;
    productSettings?: ProductFormSettings;
};

function majorPrice(
    major: string | undefined,
    minor: number | undefined,
): string {
    if (major) {
        return major;
    }

    return ((minor ?? 0) / 100).toFixed(2);
}

export default function PlatformBillingIndex({
    settings,
    modes,
    modules,
    plans = [],
    embedded = false,
    productSettings,
}: Props) {
    const currency = settings.billing_currency.toUpperCase();
    const connected =
        settings.stripe_connected ?? settings.stripe_secret_configured;

    return (
        <>
            {embedded ? null : <Head title="Billing" />}

            <div
                className={
                    embedded
                        ? 'flex flex-col gap-6'
                        : 'flex h-full flex-1 flex-col gap-6 p-4'
                }
            >
                {embedded ? null : (
                    <Heading
                        title="Billing"
                        description="Review Stripe status, webhook delivery, and workspace prices"
                    />
                )}

                <section className="flex flex-wrap items-center gap-3 rounded-xl border p-4">
                    <StatusBadge
                        status={
                            settings.stripe_mode === 'live'
                                ? 'active'
                                : settings.stripe_mode === 'test'
                                  ? 'pending'
                                  : 'disabled'
                        }
                        label={
                            settings.stripe_mode === 'live'
                                ? 'Live mode'
                                : settings.stripe_mode === 'test'
                                  ? 'Test mode'
                                  : 'Mode unknown'
                        }
                    />
                    <StatusBadge
                        status={connected ? 'enabled' : 'disabled'}
                        label={connected ? 'Connected' : 'Not configured'}
                    />
                </section>

                {settings.webhook_url ? (
                    <CopyBox
                        label="Stripe webhook endpoint"
                        value={settings.webhook_url}
                    />
                ) : null}

                {plans.length > 0 ? (
                    <section className="space-y-3 rounded-xl border p-4">
                        <Heading
                            variant="small"
                            title="Plans"
                            description="Stripe price IDs stored for each plan. This list is read-only."
                        />
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs tracking-wide text-muted-foreground uppercase">
                                        <th className="py-2 pr-3 font-medium">
                                            Plan
                                        </th>
                                        <th className="py-2 pr-3 font-medium">
                                            Price ID
                                        </th>
                                        <th className="py-2 font-medium">
                                            Status
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {plans.map((plan) => (
                                        <tr
                                            key={plan.slug}
                                            className="border-b last:border-b-0"
                                        >
                                            <td className="py-2 pr-3">
                                                {plan.name}
                                            </td>
                                            <td className="py-2 pr-3 font-mono text-xs">
                                                {plan.stripePriceId ?? '—'}
                                            </td>
                                            <td className="py-2">
                                                <StatusBadge
                                                    status={
                                                        plan.status ===
                                                        'configured'
                                                            ? 'enabled'
                                                            : 'pending'
                                                    }
                                                    label={
                                                        plan.status ===
                                                        'configured'
                                                            ? 'Configured'
                                                            : 'Unconfigured'
                                                    }
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                ) : null}

                {productSettings ? (
                    <Form
                        {...updateProduct.form()}
                        className="flex max-w-3xl flex-col gap-4 rounded-lg border p-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <ProductHiddenFields
                                    settings={productSettings}
                                    omit={['cashier_currency']}
                                />
                                <Heading
                                    variant="small"
                                    title="Stripe credentials"
                                    description="Leave a secret blank to keep the saved value"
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
                                            productSettings.stripe_key_configured
                                                ? 'Leave blank to keep the saved key'
                                                : 'pk_...'
                                        }
                                    />
                                    <InputError message={errors.stripe_key} />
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
                                            productSettings.stripe_secret_configured
                                                ? 'Leave blank to keep the saved secret'
                                                : 'sk_...'
                                        }
                                    />
                                    <InputError
                                        message={errors.stripe_secret}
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
                                            productSettings.stripe_webhook_secret_configured
                                                ? 'Leave blank to keep the saved secret'
                                                : 'whsec_...'
                                        }
                                    />
                                    <InputError
                                        message={errors.stripe_webhook_secret}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="cashier_currency">
                                        Cashier currency
                                    </Label>
                                    <Input
                                        id="cashier_currency"
                                        name="cashier_currency"
                                        defaultValue={
                                            productSettings.cashier_currency
                                        }
                                        required
                                    />
                                    <InputError
                                        message={errors.cashier_currency}
                                    />
                                </div>
                                <Button disabled={processing}>
                                    Save Stripe credentials
                                </Button>
                            </>
                        )}
                    </Form>
                ) : null}

                <Form
                    {...update.form()}
                    className="flex max-w-3xl flex-col gap-6 rounded-lg border p-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <input
                                type="hidden"
                                name="prices_in_major"
                                value="1"
                            />
                            <Heading
                                variant="small"
                                title="Billing settings"
                                description={`Prices are shown in ${currency}. Saved amounts stay in minor units.`}
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="billing_mode">
                                    Billing mode
                                </Label>
                                <select
                                    id="billing_mode"
                                    name="billing_mode"
                                    defaultValue={settings.billing_mode}
                                    className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                >
                                    {modes.map((mode) => (
                                        <option
                                            key={mode.value}
                                            value={mode.value}
                                        >
                                            {mode.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.billing_mode} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="workspace_price">
                                    Workspace price ({currency})
                                </Label>
                                <Input
                                    id="workspace_price"
                                    name="workspace_price"
                                    type="number"
                                    min={0}
                                    step="0.01"
                                    defaultValue={majorPrice(
                                        settings.workspace_price,
                                        settings.workspace_price_minor,
                                    )}
                                />
                                <InputError
                                    message={
                                        errors.workspace_price ??
                                        errors.workspace_price_minor
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="billing_currency">
                                    Currency
                                </Label>
                                <Input
                                    id="billing_currency"
                                    name="billing_currency"
                                    defaultValue={settings.billing_currency}
                                    maxLength={3}
                                />
                                <InputError message={errors.billing_currency} />
                            </div>
                            <div className="space-y-3">
                                {modules.map((module) => (
                                    <div
                                        key={module.key}
                                        className="grid gap-2"
                                    >
                                        <Label
                                            htmlFor={`module_prices_${module.key}`}
                                        >
                                            {module.name} price ({currency})
                                        </Label>
                                        <Input
                                            id={`module_prices_${module.key}`}
                                            name={`module_prices[${module.key}]`}
                                            type="number"
                                            min={0}
                                            step="0.01"
                                            defaultValue={majorPrice(
                                                settings.module_prices_major?.[
                                                    module.key
                                                ],
                                                settings.module_prices[
                                                    module.key
                                                ],
                                            )}
                                        />
                                    </div>
                                ))}
                            </div>
                            <Button disabled={processing}>
                                Save billing settings
                            </Button>
                        </>
                    )}
                </Form>

                <Form {...invoices.form()}>
                    {({ processing }) => (
                        <Button disabled={processing} variant="outline">
                            Generate workspace invoices
                        </Button>
                    )}
                </Form>
            </div>
        </>
    );
}

PlatformBillingIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Billing',
            href: index(),
        },
    ],
});
