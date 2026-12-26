import { Head, usePage } from '@inertiajs/react';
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
import { RelativeTime } from '@/components/relative-time';
import { eventLabel } from '@/lib/event-labels';
import { index } from '@/routes/audit';

type AuditEntry = {
    id: number;
    action: string;
    actionLabel?: string;
    actor: string | null;
    target?: string | null;
    createdAt: string | null;
};

type Props = {
    logs: AuditEntry[];
};

export default function AuditIndex({ logs }: Props) {
    const { currentTeam } = usePage().props;

    return (
        <>
            <Head title="Audit log" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Audit log"
                    description="Review recent actions for the current workspace"
                />

                {logs.length === 0 ? (
                    <EmptyState
                        icon={ScrollText}
                        title="No audit events yet"
                        description="Workspace actions will appear here as members make changes."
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
                            {logs.map((log) => (
                                <DataTableRow key={log.id}>
                                    <DataTableCell className="whitespace-nowrap">
                                        <RelativeTime value={log.createdAt} />
                                    </DataTableCell>
                                    <DataTableCell>
                                        {log.actor ?? 'System'}
                                    </DataTableCell>
                                    <DataTableCell>
                                        <div
                                            className="font-medium"
                                            title={log.action}
                                        >
                                            {eventLabel(
                                                log.action,
                                                log.actionLabel,
                                            )}
                                            <span className="sr-only">
                                                {log.action}
                                            </span>
                                        </div>
                                    </DataTableCell>
                                    <DataTableCell>
                                        {log.target ??
                                            currentTeam?.name ??
                                            'Workspace'}
                                    </DataTableCell>
                                </DataTableRow>
                            ))}
                        </tbody>
                    </DataTable>
                )}
            </div>
        </>
    );
}

AuditIndex.layout = (props: { currentTeam?: { slug: string } | null }) => ({
    breadcrumbs: [
        {
            title: 'Audit log',
            href: props.currentTeam ? index(props.currentTeam.slug) : '/',
        },
    ],
});
