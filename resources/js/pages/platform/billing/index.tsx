import { Form, Head } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { ProductHiddenFields } from '@/components/product-hidden-fields';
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

type Props = {
    settings: {
        billing_mode: string;
        workspace_price_minor: number;
        module_prices: Record<string, number>;
        billing_currency: string;
        stripe_key_configured?: boolean;
        stripe_secret_configured?: boolean;
        stripe_webhook_secret_configured?: boolean;
        cashier_currency?: string;
    };
    modes: Mode[];
    modules: ModuleOption[];
    analytics: Analytics;
    embedded?: boolean;
    productSettings?: ProductFormSettings;
};

function money(minor: number, currency: string): string {
    return `${(minor / 100).toFixed(2)} ${currency.toUpperCase()}`;
}

export default function PlatformBillingIndex({
    settings,
    modes,
    modules,
    analytics,
    embedded = false,
    productSettings,
}: Props) {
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
                        title="Billing and analytics"
                        description="Choose how workspaces are charged and review platform revenue"
                    />
                )}

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div className="rounded-lg border p-4">
                        <div className="text-sm text-muted-foreground">
                            Active subscriptions
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {analytics.subscriptions.active}
                        </div>
                    </div>
                    <div className="rounded-lg border p-4">
                        <div className="text-sm text-muted-foreground">
                            Paid invoices
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {analytics.invoices.paid}
                        </div>
                    </div>
                    <div className="rounded-lg border p-4">
                        <div className="text-sm text-muted-foreground">
                            Open invoices
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {analytics.invoices.open}
                        </div>
                    </div>
                    <div className="rounded-lg border p-4">
                        <div className="text-sm text-muted-foreground">
                            Revenue
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {money(
                                analytics.invoices.revenue_minor,
                                settings.billing_currency,
                            )}
                        </div>
                    </div>
                </div>

                <section className="grid gap-4 rounded-lg border p-4 lg:grid-cols-2">
                    <div>
                        <Heading
                            variant="small"
                            title="Subscription status"
                            description="Cashier subscription counts by status"
                        />
                        <ul className="mt-3 space-y-2 text-sm">
                            {Object.entries(analytics.subscriptions.statuses)
                                .length === 0 ? (
                                <li className="text-muted-foreground">
                                    No subscriptions recorded yet.
                                </li>
                            ) : (
                                Object.entries(
                                    analytics.subscriptions.statuses,
                                ).map(([status, count]) => (
                                    <li
                                        key={status}
                                        className="flex justify-between"
                                    >
                                        <span className="capitalize">
                                            {status}
                                        </span>
                                        <span>{count}</span>
                                    </li>
                                ))
                            )}
                        </ul>
                    </div>
                    <div>
                        <Heading
                            variant="small"
                            title="Invoice summary"
                            description="Local invoice totals in minor units"
                        />
                        <ul className="mt-3 space-y-2 text-sm">
                            <li className="flex justify-between">
                                <span>Total</span>
                                <span>{analytics.invoices.total}</span>
                            </li>
                            <li className="flex justify-between">
                                <span>Overdue</span>
                                <span>{analytics.invoices.overdue}</span>
                            </li>
                            <li className="flex justify-between">
                                <span>Open amount</span>
                                <span>
                                    {money(
                                        analytics.invoices.open_minor,
                                        settings.billing_currency,
                                    )}
                                </span>
                            </li>
                            <li className="flex justify-between">
                                <span>Overdue amount</span>
                                <span>
                                    {money(
                                        analytics.invoices.overdue_minor,
                                        settings.billing_currency,
                                    )}
                                </span>
                            </li>
                        </ul>
                    </div>
                </section>

                <section className="grid gap-4 rounded-lg border p-4 lg:grid-cols-2">
                    <div>
                        <Heading
                            variant="small"
                            title="Top plans"
                            description="Most-used products across active workspaces"
                        />
                        <ul className="mt-3 space-y-2 text-sm">
                            {analytics.topPlans.map((plan) => (
                                <li
                                    key={plan.slug}
                                    className="flex justify-between"
                                >
                                    <span>{plan.name}</span>
                                    <span>{plan.workspaces}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div>
                        <Heading
                            variant="small"
                            title="Top modules"
                            description="Most-enabled modules across tenant workspaces"
                        />
                        <ul className="mt-3 space-y-2 text-sm">
                            {analytics.topModules.map((module) => (
                                <li
                                    key={module.key}
                                    className="flex justify-between"
                                >
                                    <span>{module.name}</span>
                                    <span>{module.enabledWorkspaces}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>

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
                            <Heading
                                variant="small"
                                title="Billing settings"
                                description="Prices are stored as integer minor units"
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
                                <Label htmlFor="workspace_price_minor">
                                    Workspace price (minor units)
                                </Label>
                                <Input
                                    id="workspace_price_minor"
                                    name="workspace_price_minor"
                                    type="number"
                                    min={0}
                                    defaultValue={
                                        settings.workspace_price_minor
                                    }
                                />
                                <InputError
                                    message={errors.workspace_price_minor}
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
                                            {module.name} price (minor units)
                                        </Label>
                                        <Input
                                            id={`module_prices_${module.key}`}
                                            name={`module_prices[${module.key}]`}
                                            type="number"
                                            min={0}
                                            defaultValue={
                                                settings.module_prices[
                                                    module.key
                                                ] ?? 0
                                            }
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

PlatformBillingIndex.layout = {
    breadcrumbs: [
        {
            title: 'Billing',
            href: index(),
        },
    ],
};
