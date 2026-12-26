import { Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { show as billingShow } from '@/routes/billing';
import { checkout } from '@/routes/billing';

type PlanSummary = {
    name: string;
    slug: string;
    isFree: boolean;
    checkoutAvailable?: boolean;
};

type InvoiceLine = {
    type: string;
    description: string;
    amountMinor: number;
};

type Invoice = {
    id: number;
    number: string;
    status: string;
    statusLabel: string;
    billingMode: string;
    currency: string;
    totalMinor: number;
    dueAt: string | null;
    paidAt: string | null;
    lines: InvoiceLine[];
};

type Props = {
    plan: PlanSummary | null;
    billingMode: string;
    preview: {
        mode: string;
        currency: string;
        total_minor: number;
        lines: Array<{
            type: string;
            description: string;
            amount_minor: number;
        }>;
    };
    subscription: {
        status: string;
        price: string | null;
        onTrial: boolean;
        active: boolean;
    } | null;
    invoices: Invoice[];
    usage: {
        seats: number;
        seatLimit: number | null;
        branches: number;
        branchLimit: number | null;
    };
    plans: PlanSummary[];
    stripeConfigured: boolean;
};

function formatLimit(used: number, limit: number | null): string {
    return limit === null ? `${used} / Unlimited` : `${used} / ${limit}`;
}

function money(minor: number, currency: string): string {
    return `${(minor / 100).toFixed(2)} ${currency.toUpperCase()}`;
}

export default function BillingShow({
    plan,
    billingMode,
    preview,
    subscription,
    invoices,
    usage,
    plans,
    stripeConfigured,
}: Props) {
    return (
        <>
            <Head title="Billing" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Billing"
                    description="Review the current plan and usage for this team"
                />

                <div className="rounded-lg border p-4">
                    <div className="flex items-center gap-2">
                        <span className="font-medium">
                            {plan?.name ?? 'No plan assigned'}
                        </span>
                        {plan?.isFree ? (
                            <Badge variant="secondary">Free</Badge>
                        ) : null}
                    </div>
                    <p className="mt-2 text-sm text-muted-foreground">
                        Seats {formatLimit(usage.seats, usage.seatLimit)}
                    </p>
                    <p className="text-sm text-muted-foreground">
                        Branches{' '}
                        {formatLimit(usage.branches, usage.branchLimit)}
                    </p>
                    <p className="mt-2 text-sm text-muted-foreground">
                        Billing mode: {billingMode.replaceAll('_', ' ')}
                    </p>
                    <p className="text-sm text-muted-foreground">
                        Current charge preview:{' '}
                        {money(preview.total_minor, preview.currency)}
                    </p>
                </div>

                <div className="rounded-lg border p-4">
                    <div className="font-medium">Subscription</div>
                    {subscription ? (
                        <p className="mt-2 text-sm text-muted-foreground">
                            Status {subscription.status}
                            {subscription.active ? ' · Active' : ''}
                            {subscription.onTrial ? ' · Trial' : ''}
                        </p>
                    ) : (
                        <p className="mt-2 text-sm text-muted-foreground">
                            No Stripe subscription is active for this workspace.
                        </p>
                    )}
                </div>

                <div className="space-y-3 rounded-lg border p-4">
                    <div className="font-medium">Invoices</div>
                    {invoices.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No invoices have been generated yet.
                        </p>
                    ) : (
                        invoices.map((invoice) => (
                            <div
                                key={invoice.id}
                                className="rounded-md border p-3"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <span className="font-medium">
                                        {invoice.number}
                                    </span>
                                    <Badge variant="secondary">
                                        {invoice.statusLabel}
                                    </Badge>
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {money(
                                        invoice.totalMinor,
                                        invoice.currency,
                                    )}{' '}
                                    · {invoice.billingMode.replaceAll('_', ' ')}
                                </p>
                            </div>
                        ))
                    )}
                </div>

                <div className="space-y-3">
                    {plans.map((availablePlan) => (
                        <div
                            key={availablePlan.slug}
                            className="flex items-center justify-between rounded-lg border p-4"
                        >
                            <div>
                                <div className="font-medium">
                                    {availablePlan.name}
                                </div>
                                <div className="text-sm text-muted-foreground">
                                    {availablePlan.isFree
                                        ? 'Included with every team'
                                        : stripeConfigured
                                          ? 'Paid through Stripe'
                                          : 'Stripe is not configured'}
                                </div>
                            </div>
                            {availablePlan.checkoutAvailable ? (
                                <Button
                                    onClick={() =>
                                        router.post(checkout.url(), {
                                            plan: availablePlan.slug,
                                        })
                                    }
                                >
                                    Upgrade
                                </Button>
                            ) : null}
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}

BillingShow.layout = () => ({
    breadcrumbs: [
        {
            title: 'Billing',
            href: billingShow(),
        },
    ],
});
