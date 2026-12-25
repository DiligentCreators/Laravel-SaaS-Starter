import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { ScopeBadge } from '@/components/scope-badge';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, show } from '@/routes/email-logs';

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
    teamSlug: string;
};

export default function EmailLogsIndex({
    logs,
    filters,
    statuses,
    mailers,
    teamSlug,
}: Props) {
    return (
        <>
            <Head title="Workspace Email Logs" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2">
                    <Heading
                        title="Workspace Email Logs"
                        description="Review mail sent for the current workspace"
                    />
                    <ScopeBadge scope={`${teamSlug} Only`} />
                </div>

                <Form
                    {...index.form(teamSlug)}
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

                <div className="space-y-3">
                    {logs.data.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No emails have been logged yet.
                        </p>
                    ) : (
                        logs.data.map((log) => (
                            <div
                                key={log.id}
                                className="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div>
                                    <div className="flex items-center gap-2">
                                        <span className="font-medium">
                                            {log.subject ?? 'No subject'}
                                        </span>
                                        <StatusBadge
                                            status={log.status}
                                            label={log.statusLabel}
                                        />
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        {log.to} · {log.mailer}
                                    </div>
                                </div>
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={show([teamSlug, log.id])}>
                                        View
                                    </Link>
                                </Button>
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

EmailLogsIndex.layout = (props: { teamSlug: string }) => ({
    breadcrumbs: [
        {
            title: 'Email logs',
            href: index(props.teamSlug),
        },
    ],
});
