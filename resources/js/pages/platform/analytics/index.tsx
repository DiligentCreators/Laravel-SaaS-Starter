import { Head } from '@inertiajs/react';
import { CreditCard, Layers, Receipt, Wallet } from 'lucide-react';
import Heading from '@/components/heading';
import { KpiCard } from '@/components/kpi-card';
import { analytics } from '@/routes/platform';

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

function money(minor: number, currency: string): string {
    return `${(minor / 100).toFixed(2)} ${currency.toUpperCase()}`;
}

export default function PlatformAnalyticsIndex({
    analytics: snapshot,
    currency,
}: {
    analytics: Analytics;
    currency: string;
}) {
    return (
        <>
            <Head title="Analytics" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Analytics"
                    description="Subscriptions, invoices, revenue, and the plans and modules workspaces use most."
                />

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <KpiCard
                        label="Active subscriptions"
                        value={snapshot.subscriptions.active}
                        meta={`${snapshot.subscriptions.total} total`}
                        icon={CreditCard}
                    />
                    <KpiCard
                        label="Paid invoices"
                        value={snapshot.invoices.paid}
                        meta={`${snapshot.invoices.total} invoices`}
                        icon={Receipt}
                    />
                    <KpiCard
                        label="Revenue"
                        value={money(snapshot.invoices.revenue_minor, currency)}
                        meta={`${snapshot.invoices.open} open · ${snapshot.invoices.overdue} overdue`}
                        icon={Wallet}
                    />
                    <KpiCard
                        label="Top module"
                        value={snapshot.topModules[0]?.name ?? '—'}
                        meta={
                            snapshot.topModules[0]
                                ? `${snapshot.topModules[0].enabledWorkspaces} workspaces`
                                : 'No module usage yet'
                        }
                        icon={Layers}
                    />
                </div>

                <section className="grid gap-4 rounded-xl border p-4 lg:grid-cols-2">
                    <div>
                        <Heading
                            variant="small"
                            title="Subscription status"
                            description="Cashier subscription counts by status"
                        />
                        <ul className="mt-3 space-y-2 text-sm">
                            {Object.entries(snapshot.subscriptions.statuses)
                                .length === 0 ? (
                                <li className="text-muted-foreground">
                                    No subscriptions recorded yet.
                                </li>
                            ) : (
                                Object.entries(
                                    snapshot.subscriptions.statuses,
                                ).map(([status, count]) => (
                                    <li
                                        key={status}
                                        className="flex justify-between"
                                    >
                                        <span className="capitalize">
                                            {status}
                                        </span>
                                        <span className="tabular-nums">
                                            {count}
                                        </span>
                                    </li>
                                ))
                            )}
                        </ul>
                    </div>
                    <div>
                        <Heading
                            variant="small"
                            title="Invoice summary"
                            description="Paid, open, and overdue invoice totals"
                        />
                        <ul className="mt-3 space-y-2 text-sm">
                            <li className="flex justify-between">
                                <span>Open amount</span>
                                <span>
                                    {money(
                                        snapshot.invoices.open_minor,
                                        currency,
                                    )}
                                </span>
                            </li>
                            <li className="flex justify-between">
                                <span>Overdue amount</span>
                                <span>
                                    {money(
                                        snapshot.invoices.overdue_minor,
                                        currency,
                                    )}
                                </span>
                            </li>
                        </ul>
                    </div>
                </section>

                <section className="grid gap-4 rounded-xl border p-4 lg:grid-cols-2">
                    <div>
                        <Heading
                            variant="small"
                            title="Top plans"
                            description="Most-used products across active workspaces"
                        />
                        <ul className="mt-3 space-y-2 text-sm">
                            {snapshot.topPlans.map((plan) => (
                                <li
                                    key={plan.slug}
                                    className="flex justify-between"
                                >
                                    <span>{plan.name}</span>
                                    <span className="tabular-nums">
                                        {plan.workspaces}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div>
                        <Heading
                            variant="small"
                            title="Top modules"
                            description="Most-enabled modules across workspaces"
                        />
                        <ul className="mt-3 space-y-2 text-sm">
                            {snapshot.topModules.map((module) => (
                                <li
                                    key={module.key}
                                    className="flex justify-between"
                                >
                                    <span>{module.name}</span>
                                    <span className="tabular-nums">
                                        {module.enabledWorkspaces}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>
            </div>
        </>
    );
}

PlatformAnalyticsIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Analytics',
            href: analytics(),
        },
    ],
});
