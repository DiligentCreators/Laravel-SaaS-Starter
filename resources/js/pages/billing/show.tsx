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

type Props = {
    plan: PlanSummary | null;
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

export default function BillingShow({
    plan,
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

BillingShow.layout = {
    breadcrumbs: [
        {
            title: 'Billing',
            href: billingShow(),
        },
    ],
};
