import { Activity, Building2, Mail, Puzzle } from 'lucide-react';
import { KpiCard } from '@/components/kpi-card';
import { RelativeTime } from '@/components/relative-time';
import { formatCount } from '@/lib/relative-time';

export type PlatformKpis = {
    tenants: number;
    activeTenants: number;
    suspendedTenants: number;
    enabledModules: number;
    installedModules: number;
    disabledModules?: number;
    mailHealth: number;
    mailSent: number;
    mailFailed: number;
    events24h: number;
    lastEventAt?: string | null;
    lastEventLabel?: string | null;
};

export function PlatformKpiStrip({ kpis }: { kpis: PlatformKpis }) {
    const disabled =
        kpis.disabledModules ??
        Math.max(0, kpis.installedModules - kpis.enabledModules);
    const mailMeta = `${formatCount(kpis.mailSent)} sent · ${formatCount(kpis.mailFailed)} failed`;
    const eventsMeta = kpis.lastEventAt ? (
        <>
            Last: {kpis.lastEventLabel ?? 'event'} ·{' '}
            <RelativeTime value={kpis.lastEventAt} />
        </>
    ) : (
        'No events yet'
    );

    return (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <KpiCard
                label="Workspaces"
                value={kpis.tenants}
                meta={`${kpis.activeTenants} active · ${kpis.suspendedTenants} suspended`}
                icon={Building2}
            />
            <KpiCard
                label="Enabled Modules"
                value={`${kpis.enabledModules} / ${kpis.installedModules}`}
                meta={`${disabled} disabled`}
                icon={Puzzle}
            />
            <KpiCard
                label="Mail Delivery Health 24h"
                value={`${kpis.mailHealth}%`}
                meta={mailMeta}
                icon={Mail}
            />
            <KpiCard
                label="Platform Events 24h"
                value={kpis.events24h}
                meta={eventsMeta}
                icon={Activity}
            />
        </div>
    );
}
