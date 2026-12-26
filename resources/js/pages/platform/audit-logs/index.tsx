import { Form, Head, Link } from '@inertiajs/react';
import { ScrollText } from 'lucide-react';
import {
    DataTable,
    DataTableCell,
    DataTableHead,
    DataTableHeaderCell,
    DataTableRow,
} from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RelativeTime } from '@/components/relative-time';
import { eventLabel } from '@/lib/event-labels';
import { index } from '@/routes/platform/audit-logs';

type TenantOption = {
    value: string;
    label: string;
};

type AuditLog = {
    id: number;
    action: string;
    actionLabel?: string;
    isImpersonation: boolean;
    actor: string | null;
    actorEmail: string | null;
    tenant: string | null;
    tenantSlug: string | null;
    target?: string | null;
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
                    description="Search Central and workspace events, including impersonation"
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
                                    {eventLabel(action)}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="tenant">Workspace</Label>
                        <select
                            id="tenant"
                            name="tenant"
                            defaultValue={filters.tenant}
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="">All workspaces</option>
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

                {logs.data.length === 0 ? (
                    <EmptyState
                        icon={ScrollText}
                        title="No audit events match these filters"
                        description="Adjust the search, action, workspace, or date range."
                    />
                ) : (
                    <DataTable>
                        <DataTableHead>
                            <tr>
                                <DataTableHeaderCell>Time</DataTableHeaderCell>
                                <DataTableHeaderCell>Actor</DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Action
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Target
                                </DataTableHeaderCell>
                            </tr>
                        </DataTableHead>
                        <tbody>
                            {logs.data.map((log) => (
                                <DataTableRow key={log.id}>
                                    <DataTableCell className="whitespace-nowrap">
                                        <RelativeTime value={log.createdAt} />
                                    </DataTableCell>
                                    <DataTableCell>
                                        <div>{log.actor ?? 'System'}</div>
                                        {log.actorEmail ? (
                                            <div className="text-xs text-muted-foreground">
                                                {log.actorEmail}
                                            </div>
                                        ) : null}
                                    </DataTableCell>
                                    <DataTableCell>
                                        <div
                                            className="flex flex-wrap items-center gap-2"
                                            title={log.action}
                                        >
                                            <span className="font-medium">
                                                {eventLabel(
                                                    log.action,
                                                    log.actionLabel,
                                                )}
                                            </span>
                                            {log.isImpersonation ? (
                                                <Badge>Impersonation</Badge>
                                            ) : null}
                                            <span className="sr-only">
                                                {log.action}
                                            </span>
                                        </div>
                                    </DataTableCell>
                                    <DataTableCell>
                                        {log.target ?? log.tenant ?? 'Central'}
                                    </DataTableCell>
                                </DataTableRow>
                            ))}
                        </tbody>
                    </DataTable>
                )}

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

PlatformAuditLogsIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Audit logs',
            href: index(),
        },
    ],
});
