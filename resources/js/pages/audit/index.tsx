import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { index } from '@/routes/audit';

type AuditEntry = {
    id: number;
    action: string;
    actor: string | null;
    createdAt: string | null;
};

type Props = {
    logs: AuditEntry[];
};

export default function AuditIndex({ logs }: Props) {
    return (
        <>
            <Head title="Audit log" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Audit log"
                    description="Review recent actions for the current team"
                />

                <div className="space-y-3">
                    {logs.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No audit events have been recorded yet.
                        </p>
                    ) : (
                        logs.map((log) => (
                            <div
                                key={log.id}
                                className="flex items-center justify-between rounded-lg border p-4"
                            >
                                <div>
                                    <div className="font-medium">
                                        {log.action}
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        {log.actor ?? 'System'}
                                    </div>
                                </div>
                                <div className="text-sm text-muted-foreground">
                                    {log.createdAt
                                        ? new Date(
                                              log.createdAt,
                                          ).toLocaleString()
                                        : null}
                                </div>
                            </div>
                        ))
                    )}
                </div>
            </div>
        </>
    );
}

AuditIndex.layout = {
    breadcrumbs: [
        {
            title: 'Audit log',
            href: index(),
        },
    ],
};
