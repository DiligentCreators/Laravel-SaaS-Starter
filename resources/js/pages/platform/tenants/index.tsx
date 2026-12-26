import { Form, Head, Link, router } from '@inertiajs/react';
import { Building2, MoreHorizontal } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import {
    DataTable,
    DataTableCell,
    DataTableHead,
    DataTableHeaderCell,
    DataTableRow,
} from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { WorkspaceAvatar } from '@/components/workspace-avatar';
import { formatDate } from '@/lib/relative-time';
import { store as impersonate } from '@/routes/platform/impersonation';
import { create, index, show } from '@/routes/platform/tenants';

type ModulePill = {
    key: string;
    name: string;
};

type Tenant = {
    id: number;
    name: string;
    slug: string;
    status: string;
    statusLabel: string;
    isPersonal: boolean;
    plan: string | null;
    membersCount: number;
    ownerEmail: string | null;
    url: string;
    createdAt: string | null;
    modules: ModulePill[];
    impersonateUserId: number | null;
    logoUrl?: string | null;
};

type PaginatedTenants = {
    data: Tenant[];
    prev_page_url: string | null;
    next_page_url: string | null;
    total?: number;
};

type Option = {
    value: string;
    label: string;
};

type Props = {
    tenants: PaginatedTenants;
    filters: {
        q: string;
        status: string;
    };
    statuses: Option[];
};

export default function PlatformTenantsIndex({
    tenants,
    filters,
    statuses,
}: Props) {
    const [impersonateTarget, setImpersonateTarget] = useState<{
        slug: string;
        userId: number;
    } | null>(null);
    const hasFilters = Boolean(filters.q || filters.status);

    return (
        <>
            <Head title="Workspaces" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Workspaces"
                        description="Review workspaces and their lifecycle status"
                    />
                    <Button asChild>
                        <Link href={create()}>Create workspace</Link>
                    </Button>
                </div>

                <Form
                    {...index.form()}
                    className="grid gap-4 rounded-lg border p-4 md:grid-cols-3"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="q">Search</Label>
                        <Input
                            id="q"
                            name="q"
                            defaultValue={filters.q}
                            placeholder="Name, slug, or owner email"
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="status">Status</Label>
                        <select
                            id="status"
                            name="status"
                            defaultValue={filters.status}
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="">All statuses</option>
                            {statuses.map((status) => (
                                <option key={status.value} value={status.value}>
                                    {status.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="flex items-end">
                        <Button type="submit">Filter</Button>
                    </div>
                </Form>

                {tenants.data.length === 0 ? (
                    <EmptyState
                        icon={Building2}
                        title={
                            hasFilters
                                ? 'No workspaces match these filters'
                                : 'No workspaces yet'
                        }
                        description={
                            hasFilters
                                ? 'Try a different search or status.'
                                : 'Create a workspace to start assigning owners and modules.'
                        }
                        action={
                            hasFilters ? undefined : (
                                <Button asChild>
                                    <Link href={create()}>
                                        Create workspace
                                    </Link>
                                </Button>
                            )
                        }
                    />
                ) : (
                    <DataTable>
                        <DataTableHead>
                            <tr>
                                <DataTableHeaderCell>
                                    Workspace
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>URL</DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Status
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Modules
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Members
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Created
                                </DataTableHeaderCell>
                                <DataTableHeaderCell className="w-12">
                                    <span className="sr-only">Actions</span>
                                </DataTableHeaderCell>
                            </tr>
                        </DataTableHead>
                        <tbody>
                            {tenants.data.map((tenant) => (
                                <DataTableRow key={tenant.id}>
                                    <DataTableCell>
                                        <div className="flex items-center gap-3">
                                            <WorkspaceAvatar
                                                team={{
                                                    name: tenant.name,
                                                    logoUrl: tenant.logoUrl,
                                                }}
                                            />
                                            <div className="min-w-0">
                                                <div className="truncate font-medium">
                                                    {tenant.name}
                                                </div>
                                                <div className="truncate text-xs text-muted-foreground">
                                                    {tenant.ownerEmail ??
                                                        'No owner'}
                                                    {tenant.plan
                                                        ? ` · ${tenant.plan}`
                                                        : ''}
                                                </div>
                                            </div>
                                        </div>
                                    </DataTableCell>
                                    <DataTableCell className="max-w-[240px] truncate font-mono text-xs">
                                        {tenant.url}
                                    </DataTableCell>
                                    <DataTableCell>
                                        <StatusBadge
                                            status={tenant.status}
                                            label={tenant.statusLabel}
                                        />
                                    </DataTableCell>
                                    <DataTableCell>
                                        <div className="flex max-w-[260px] flex-nowrap items-center gap-1 overflow-hidden">
                                            {tenant.modules.length === 0 ? (
                                                <span className="text-muted-foreground">
                                                    —
                                                </span>
                                            ) : (
                                                <>
                                                    {tenant.modules
                                                        .slice(0, 3)
                                                        .map((module) => (
                                                            <span
                                                                key={module.key}
                                                                className="shrink-0 rounded-full border px-2 py-0.5 text-xs"
                                                            >
                                                                {module.name}
                                                            </span>
                                                        ))}
                                                    {tenant.modules.length >
                                                    3 ? (
                                                        <span
                                                            className="shrink-0 text-xs text-muted-foreground"
                                                            title={tenant.modules
                                                                .map(
                                                                    (module) =>
                                                                        module.name,
                                                                )
                                                                .join(', ')}
                                                        >
                                                            +
                                                            {tenant.modules
                                                                .length - 3}
                                                        </span>
                                                    ) : null}
                                                </>
                                            )}
                                        </div>
                                    </DataTableCell>
                                    <DataTableCell className="tabular-nums">
                                        {tenant.membersCount}
                                    </DataTableCell>
                                    <DataTableCell
                                        title={tenant.createdAt ?? undefined}
                                    >
                                        {formatDate(tenant.createdAt)}
                                    </DataTableCell>
                                    <DataTableCell>
                                        <DropdownMenu>
                                            <DropdownMenuTrigger asChild>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Actions for ${tenant.name}`}
                                                >
                                                    <MoreHorizontal className="size-4" />
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent align="end">
                                                <DropdownMenuItem asChild>
                                                    <Link
                                                        href={show({
                                                            team: tenant.slug,
                                                        })}
                                                    >
                                                        View details
                                                    </Link>
                                                </DropdownMenuItem>
                                                {tenant.impersonateUserId ? (
                                                    <DropdownMenuItem
                                                        onClick={() =>
                                                            setImpersonateTarget(
                                                                {
                                                                    slug: tenant.slug,
                                                                    userId: tenant.impersonateUserId as number,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Impersonate owner
                                                    </DropdownMenuItem>
                                                ) : null}
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    </DataTableCell>
                                </DataTableRow>
                            ))}
                        </tbody>
                    </DataTable>
                )}

                <div className="flex gap-2">
                    {tenants.prev_page_url && (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={tenants.prev_page_url}>Previous</Link>
                        </Button>
                    )}
                    {tenants.next_page_url && (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={tenants.next_page_url}>Next</Link>
                        </Button>
                    )}
                </div>
            </div>

            <ConfirmDialog
                open={impersonateTarget !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setImpersonateTarget(null);
                    }
                }}
                title="Impersonate this member?"
                description="You will act as this user until you stop impersonating."
                confirmLabel="Impersonate"
                onConfirm={() => {
                    if (impersonateTarget !== null) {
                        router.post(
                            impersonate.url({
                                team: impersonateTarget.slug,
                                user: impersonateTarget.userId,
                            }),
                        );
                    }
                }}
            />
        </>
    );
}

PlatformTenantsIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Workspaces',
            href: index(),
        },
    ],
});
