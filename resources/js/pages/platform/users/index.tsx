import { Form, Head, Link } from '@inertiajs/react';
import { Users } from 'lucide-react';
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
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/relative-time';
import { index } from '@/routes/platform/users';

type UserRow = {
    id: number;
    name: string;
    email: string;
    isPlatformAdmin: boolean;
    workspacesCount: number;
    createdAt: string | null;
    status: string;
    statusLabel: string;
};

type Props = {
    users: {
        data: UserRow[];
        prev_page_url: string | null;
        next_page_url: string | null;
        total?: number;
    };
    filters: {
        q: string;
    };
};

export default function PlatformUsersIndex({ users, filters }: Props) {
    return (
        <>
            <Head title="Users" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Users"
                    description="Review every account on the platform. Passwords, two-factor secrets, and tokens stay hidden."
                />

                <Form
                    {...index.form()}
                    className="grid gap-4 rounded-lg border p-4 md:grid-cols-[minmax(0,1fr)_auto]"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="q">Search</Label>
                        <Input
                            id="q"
                            name="q"
                            defaultValue={filters.q}
                            placeholder="Name or email"
                        />
                    </div>
                    <div className="flex items-end">
                        <Button type="submit">Search</Button>
                    </div>
                </Form>

                {users.data.length === 0 ? (
                    <EmptyState
                        icon={Users}
                        title={
                            filters.q
                                ? 'No results for these filters'
                                : 'No users yet'
                        }
                        description={
                            filters.q
                                ? 'Try a different name or email.'
                                : 'Accounts will appear here after people register.'
                        }
                    />
                ) : (
                    <DataTable>
                        <DataTableHead>
                            <tr>
                                <DataTableHeaderCell>User</DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Access
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Workspaces
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Created
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Status
                                </DataTableHeaderCell>
                            </tr>
                        </DataTableHead>
                        <tbody>
                            {users.data.map((user) => (
                                <DataTableRow key={user.id}>
                                    <DataTableCell>
                                        <div className="flex items-center gap-3">
                                            <Avatar className="size-8">
                                                <AvatarFallback>
                                                    {user.name
                                                        .slice(0, 2)
                                                        .toUpperCase()}
                                                </AvatarFallback>
                                            </Avatar>
                                            <div>
                                                <div className="font-medium">
                                                    {user.name}
                                                </div>
                                                <div className="text-sm text-muted-foreground">
                                                    {user.email}
                                                </div>
                                            </div>
                                        </div>
                                    </DataTableCell>
                                    <DataTableCell>
                                        {user.isPlatformAdmin ? (
                                            <Badge variant="secondary">
                                                Platform admin
                                            </Badge>
                                        ) : (
                                            <span className="text-muted-foreground">
                                                Workspace user
                                            </span>
                                        )}
                                    </DataTableCell>
                                    <DataTableCell className="tabular-nums">
                                        {user.workspacesCount}
                                    </DataTableCell>
                                    <DataTableCell>
                                        {user.createdAt
                                            ? formatDate(user.createdAt)
                                            : '—'}
                                    </DataTableCell>
                                    <DataTableCell>
                                        <StatusBadge
                                            status={
                                                user.status === 'verified'
                                                    ? 'active'
                                                    : 'pending'
                                            }
                                            label={user.statusLabel}
                                        />
                                    </DataTableCell>
                                </DataTableRow>
                            ))}
                        </tbody>
                    </DataTable>
                )}

                <div className="flex items-center justify-between text-sm text-muted-foreground">
                    <span>
                        {users.total ?? users.data.length} user
                        {(users.total ?? users.data.length) === 1 ? '' : 's'}
                    </span>
                    <div className="flex gap-2">
                        {users.prev_page_url ? (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={users.prev_page_url}>Previous</Link>
                            </Button>
                        ) : null}
                        {users.next_page_url ? (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={users.next_page_url}>Next</Link>
                            </Button>
                        ) : null}
                    </div>
                </div>
            </div>
        </>
    );
}

PlatformUsersIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Users',
            href: index(),
        },
    ],
});
