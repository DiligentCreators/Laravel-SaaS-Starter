import { Form, Head, Link } from '@inertiajs/react';
import { Mail } from 'lucide-react';
import {
    DataTable,
    DataTableCell,
    DataTableHead,
    DataTableHeaderCell,
    DataTableRow,
} from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import { ScopeBadge } from '@/components/scope-badge';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatAbsoluteTime } from '@/lib/relative-time';
import { index, show } from '@/routes/platform/email-logs';

type Option = {
    value: string;
    label: string;
};

type EmailLog = {
    id: number;
    mailer: string;
    status: string;
    statusLabel: string;
    fromAddress: string | null;
    to: string;
    subject: string | null;
    createdAt: string | null;
    sentAt?: string | null;
};

type PaginatedLogs = {
    data: EmailLog[];
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Props = {
    logs: PaginatedLogs;
    filters: {
        status: string;
        mailer: string;
        search: string;
    };
    statuses: Option[];
    mailers: Option[];
};

export default function PlatformEmailLogsIndex({
    logs,
    filters,
    statuses,
    mailers,
}: Props) {
    return (
        <>
            <Head title="Central Email Logs" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2">
                    <Heading
                        title="Central Email Logs"
                        description="Review mail sent from the Central platform only"
                    />
                    <ScopeBadge scope="Central Platform Only" />
                </div>

                <Form
                    {...index.form()}
                    className="grid gap-4 rounded-lg border p-4 md:grid-cols-4"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="search">Search</Label>
                        <Input
                            id="search"
                            name="search"
                            defaultValue={filters.search}
                            placeholder="Recipient or subject"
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
                    <div className="grid gap-2">
                        <Label htmlFor="mailer">Driver</Label>
                        <select
                            id="mailer"
                            name="mailer"
                            defaultValue={filters.mailer}
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="">All drivers</option>
                            {mailers.map((mailer) => (
                                <option key={mailer.value} value={mailer.value}>
                                    {mailer.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="flex items-end">
                        <Button type="submit">Filter</Button>
                    </div>
                </Form>

                {logs.data.length === 0 ? (
                    <EmptyState
                        icon={Mail}
                        title="No emails logged yet"
                        description="Central mail will appear here after the platform sends a message."
                    />
                ) : (
                    <DataTable>
                        <DataTableHead>
                            <tr>
                                <DataTableHeaderCell>
                                    Status
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Recipient
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Subject
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Provider
                                </DataTableHeaderCell>
                                <DataTableHeaderCell>
                                    Sent at
                                </DataTableHeaderCell>
                                <DataTableHeaderCell className="w-20">
                                    <span className="sr-only">View</span>
                                </DataTableHeaderCell>
                            </tr>
                        </DataTableHead>
                        <tbody>
                            {logs.data.map((log) => {
                                const sentAt = log.sentAt ?? log.createdAt;

                                return (
                                    <DataTableRow key={log.id}>
                                        <DataTableCell>
                                            <StatusBadge
                                                status={log.status}
                                                label={log.statusLabel}
                                            />
                                        </DataTableCell>
                                        <DataTableCell>{log.to}</DataTableCell>
                                        <DataTableCell className="max-w-[280px] truncate">
                                            {log.subject ?? 'No subject'}
                                        </DataTableCell>
                                        <DataTableCell className="font-mono text-xs">
                                            {log.mailer}
                                        </DataTableCell>
                                        <DataTableCell
                                            title={sentAt ?? undefined}
                                        >
                                            {formatAbsoluteTime(sentAt)}
                                        </DataTableCell>
                                        <DataTableCell>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={show({
                                                        emailLog: log.id,
                                                    })}
                                                >
                                                    View
                                                </Link>
                                            </Button>
                                        </DataTableCell>
                                    </DataTableRow>
                                );
                            })}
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

PlatformEmailLogsIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Email logs',
            href: index(),
        },
    ],
});
