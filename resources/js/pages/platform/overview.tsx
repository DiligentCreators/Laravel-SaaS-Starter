import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { overview } from '@/routes/platform';
import { index as auditLogsIndex } from '@/routes/platform/audit-logs';
import { create, index as tenantsIndex } from '@/routes/platform/tenants';

type Activity = {
    id: number;
    action: string;
    actor: string | null;
    tenant: string | null;
    createdAt: string | null;
};

type Props = {
    stats: {
        tenants: number;
        activeTenants: number;
        suspendedTenants: number;
        users: number;
        enabledModules: number;
    };
    enabledModules: string[];
    recentActivity: Activity[];
};

export default function PlatformOverview({
    stats,
    enabledModules,
    recentActivity,
}: Props) {
    const cards = [
        { label: 'Total tenants', value: stats.tenants },
        { label: 'Active tenants', value: stats.activeTenants },
        { label: 'Suspended tenants', value: stats.suspendedTenants },
        { label: 'Total users', value: stats.users },
        { label: 'Enabled modules', value: stats.enabledModules },
    ];

    return (
        <>
            <Head title="Overview" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Overview"
                        description="Central counts and the latest platform activity"
                    />
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={tenantsIndex()}>Tenants</Link>
                        </Button>
                        <Button asChild>
                            <Link href={create()}>Create tenant</Link>
                        </Button>
                    </div>
                </div>

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    {cards.map((card) => (
                        <div key={card.label} className="rounded-lg border p-4">
                            <div className="text-sm text-muted-foreground">
                                {card.label}
                            </div>
                            <div className="mt-2 text-2xl font-semibold">
                                {card.value}
                            </div>
                        </div>
                    ))}
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="space-y-3 rounded-lg border p-4">
                        <Heading
                            variant="small"
                            title="Enabled modules"
                            description="Modules currently turned on for this product"
                        />
                        {enabledModules.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No modules are enabled.
                            </p>
                        ) : (
                            <ul className="flex flex-wrap gap-2">
                                {enabledModules.map((module) => (
                                    <li
                                        key={module}
                                        className="rounded-md border px-2 py-1 text-sm capitalize"
                                    >
                                        {module}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="space-y-3 rounded-lg border p-4">
                        <div className="flex items-center justify-between gap-2">
                            <Heading
                                variant="small"
                                title="Recent activity"
                                description="Latest Central and tenant audit events"
                            />
                            <Button variant="outline" size="sm" asChild>
                                <Link href={auditLogsIndex()}>View all</Link>
                            </Button>
                        </div>
                        {recentActivity.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No platform activity has been recorded yet.
                            </p>
                        ) : (
                            <ul className="space-y-3">
                                {recentActivity.map((event) => (
                                    <li
                                        key={event.id}
                                        className="rounded-md border p-3"
                                    >
                                        <div className="font-medium">
                                            {event.action}
                                        </div>
                                        <div className="text-sm text-muted-foreground">
                                            {event.actor ?? 'System'}
                                            {event.tenant
                                                ? ` · ${event.tenant}`
                                                : ' · Central'}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}

PlatformOverview.layout = {
    breadcrumbs: [
        {
            title: 'Overview',
            href: overview(),
        },
    ],
};
