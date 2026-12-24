import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/platform/audit-logs';

type TenantOption = {
    value: string;
    label: string;
};

type AuditLog = {
    id: number;
    action: string;
    isImpersonation: boolean;
    actor: string | null;
    actorEmail: string | null;
    tenant: string | null;
    tenantSlug: string | null;
    properties: Record<string, unknown>;
    createdAt: string | null;
};

type PaginatedLogs = {
    data: AuditLog[];
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Props = {
    logs: PaginatedLogs;
    filters: {
        search: string;
        action: string;
        tenant: string;
        actor: string;
        from: string;
        to: string;
    };
    actions: string[];
    tenants: TenantOption[];
};

export default function PlatformAuditLogsIndex({
    logs,
    filters,
    actions,
    tenants,
}: Props) {
    return (
        <>
            <Head title="Audit logs" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Audit logs"
                    description="Search Central and tenant events, including impersonation"
                />

                <Form
                    {...index.form()}
                    className="grid gap-4 rounded-lg border p-4 md:grid-cols-3"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="search">Search</Label>
                        <Input
                            id="search"
                            name="search"
                            defaultValue={filters.search}
                            placeholder="Action or actor email"
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="action">Action</Label>
                        <select
                            id="action"
                            name="action"
                            defaultValue={filters.action}
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="">All actions</option>
                            {actions.map((action) => (
                                <option key={action} value={action}>
                                    {action}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="tenant">Tenant</Label>
                        <select
                            id="tenant"
                            name="tenant"
                            defaultValue={filters.tenant}
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="">All tenants</option>
                            <option value="central">Central only</option>
                            {tenants.map((tenant) => (
                                <option key={tenant.value} value={tenant.value}>
                                    {tenant.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="actor">Actor</Label>
                        <Input
                            id="actor"
                            name="actor"
                            defaultValue={filters.actor}
                            placeholder="Name or email"
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="from">From</Label>
                        <Input
                            id="from"
                            type="date"
                            name="from"
                            defaultValue={filters.from}
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="to">To</Label>
                        <Input
                            id="to"
                            type="date"
                            name="to"
                            defaultValue={filters.to}
                        />
                    </div>
                    <div className="flex items-end">
                        <Button type="submit">Filter</Button>
                    </div>
                </Form>

                <div className="space-y-3">
                    {logs.data.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No audit events match these filters.
                        </p>
                    ) : (
                        logs.data.map((log) => (
                            <div key={log.id} className="rounded-lg border p-4">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-medium">
                                        {log.action}
                                    </span>
                                    {log.isImpersonation ? (
                                        <Badge>Impersonation</Badge>
                                    ) : null}
                                    <Badge variant="secondary">
                                        {log.tenant ?? 'Central'}
                                    </Badge>
                                </div>
                                <div className="mt-1 text-sm text-muted-foreground">
                                    {log.actor ?? 'System'}
                                    {log.actorEmail
                                        ? ` · ${log.actorEmail}`
                                        : ''}
                                    {log.createdAt ? ` · ${log.createdAt}` : ''}
                                </div>
                            </div>
                        ))
                    )}
                </div>

                <div className="flex gap-2">
                    {logs.prev_page_url && (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={logs.prev_page_url}>Previous</Link>
                        </Button>
                    )}
                    {logs.next_page_url && (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={logs.next_page_url}>Next</Link>
                        </Button>
                    )}
                </div>
            </div>
        </>
    );
}

PlatformAuditLogsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Audit logs',
            href: index(),
        },
    ],
};
