import { Head, Link } from '@inertiajs/react';
import { Activity } from 'lucide-react';
import Heading from '@/components/heading';
import { EmptyState } from '@/components/empty-state';
import { PlatformKpiStrip } from '@/components/platform-kpi-strip';
import { Button } from '@/components/ui/button';
import { RelativeTime } from '@/components/relative-time';
import { eventLabel } from '@/lib/event-labels';
import { overview } from '@/routes/platform';
import { index as auditLogsIndex } from '@/routes/platform/audit-logs';
import { create, index as tenantsIndex } from '@/routes/platform/tenants';

type ActivityItem = {
    id: number;
    action: string;
    actionLabel?: string;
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
        installedModules?: number;
        disabledModules?: number;
        mailHealth?: number;
        mailSent?: number;
        mailFailed?: number;
        events24h?: number;
        lastEventAt?: string | null;
        lastEventAction?: string | null;
        lastEventLabel?: string | null;
    };
    enabledModules: string[];
    recentActivity: ActivityItem[];
    billing: unknown;
};

export default function PlatformOverview({
    stats,
    enabledModules,
    recentActivity,
}: Props) {
    return (
        <>
            <Head title="Overview" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Overview"
                        description="Platform health at a glance."
                    />
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={auditLogsIndex()}>View Audit Logs</Link>
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href={tenantsIndex()}>Workspaces</Link>
                        </Button>
                        <Button asChild>
                            <Link href={create()}>Create workspace</Link>
                        </Button>
                    </div>
                </div>

                <PlatformKpiStrip
                    kpis={{
                        tenants: stats.tenants,
                        activeTenants: stats.activeTenants,
                        suspendedTenants: stats.suspendedTenants,
                        enabledModules: stats.enabledModules,
                        installedModules:
                            stats.installedModules ?? stats.enabledModules,
                        disabledModules: stats.disabledModules,
                        mailHealth: stats.mailHealth ?? 100,
                        mailSent: stats.mailSent ?? 0,
                        mailFailed: stats.mailFailed ?? 0,
                        events24h: stats.events24h ?? 0,
                        lastEventAt: stats.lastEventAt,
                        lastEventLabel: stats.lastEventLabel,
                    }}
                />

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="space-y-3 rounded-xl border p-4">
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

                    <section className="space-y-3 rounded-xl border p-4">
                        <div className="flex items-center justify-between gap-2">
                            <Heading
                                variant="small"
                                title="Recent activity"
                                description="Latest Central and workspace events"
                            />
                            <Button variant="outline" size="sm" asChild>
                                <Link href={auditLogsIndex()}>View all</Link>
                            </Button>
                        </div>
                        {recentActivity.length === 0 ? (
                            <EmptyState
                                icon={Activity}
                                title="No activity yet"
                                description="Platform events will appear here as operators make changes."
                            />
                        ) : (
                            <ul className="divide-y">
                                {recentActivity.map((event) => (
                                    <li
                                        key={event.id}
                                        className="flex items-start justify-between gap-3 py-3"
                                    >
                                        <div>
                                            <div
                                                className="font-medium"
                                                title={event.action}
                                            >
                                                {eventLabel(
                                                    event.action,
                                                    event.actionLabel,
                                                )}
                                                <span className="sr-only">
                                                    {event.action}
                                                </span>
                                            </div>
                                            <div className="text-sm text-muted-foreground">
                                                {event.actor ?? 'System'}
                                                {event.tenant
                                                    ? ` · ${event.tenant}`
                                                    : ' · Central'}
                                            </div>
                                        </div>
                                        <RelativeTime
                                            className="shrink-0 text-sm text-muted-foreground"
                                            value={event.createdAt}
                                        />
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

PlatformOverview.layout = () => ({
    breadcrumbs: [
        {
            title: 'Overview',
            href: overview(),
        },
    ],
});
