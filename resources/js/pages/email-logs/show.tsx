import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { index } from '@/routes/email-logs';

type Address = {
    address: string;
    name: string | null;
};

type Props = {
    teamSlug: string;
    log: {
        id: number;
        mailer: string;
        status: string;
        statusLabel: string;
        fromAddress: string | null;
        fromName: string | null;
        to: Address[];
        cc: Address[];
        bcc: Address[];
        replyTo: Address[];
        subject: string | null;
        htmlBody: string | null;
        textBody: string | null;
        messageId: string | null;
        error: string | null;
        createdAt: string | null;
        sentAt: string | null;
        failedAt: string | null;
    };
};

function formatAddresses(addresses: Address[]): string {
    if (addresses.length === 0) {
        return 'None';
    }

    return addresses
        .map((address) =>
            address.name
                ? `${address.name} <${address.address}>`
                : address.address,
        )
        .join(', ');
}

export default function EmailLogShow({ log }: Props) {
    return (
        <>
            <Head title={log.subject ?? 'Email log'} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title={log.subject ?? 'Email log'}
                    description="Review the stored copy of this outgoing email"
                />

                <div className="space-y-3 rounded-lg border p-4">
                    <div className="flex items-center gap-2">
                        <Badge variant="secondary">{log.statusLabel}</Badge>
                        <span className="text-sm text-muted-foreground">
                            {log.mailer}
                        </span>
                    </div>
                    <p className="text-sm">
                        From:{' '}
                        {log.fromName
                            ? `${log.fromName} <${log.fromAddress}>`
                            : (log.fromAddress ?? 'Unknown')}
                    </p>
                    <p className="text-sm">To: {formatAddresses(log.to)}</p>
                    <p className="text-sm">Cc: {formatAddresses(log.cc)}</p>
                    <p className="text-sm">Bcc: {formatAddresses(log.bcc)}</p>
                    <p className="text-sm">
                        Reply-To: {formatAddresses(log.replyTo)}
                    </p>
                    {log.messageId && (
                        <p className="text-sm">Message ID: {log.messageId}</p>
                    )}
                    {log.error && (
                        <p className="text-sm text-destructive">{log.error}</p>
                    )}
                </div>

                <div className="space-y-2 rounded-lg border p-4">
                    <h2 className="font-medium">Text body</h2>
                    <pre className="overflow-x-auto text-sm whitespace-pre-wrap text-muted-foreground">
                        {log.textBody ?? 'No text body was stored.'}
                    </pre>
                </div>

                <div className="space-y-2 rounded-lg border p-4">
                    <h2 className="font-medium">HTML body</h2>
                    <pre className="overflow-x-auto text-sm whitespace-pre-wrap text-muted-foreground">
                        {log.htmlBody ?? 'No HTML body was stored.'}
                    </pre>
                </div>
            </div>
        </>
    );
}

EmailLogShow.layout = (props: { teamSlug: string }) => ({
    breadcrumbs: [
        {
            title: 'Email logs',
            href: index(props.teamSlug),
        },
        {
            title: 'Email',
            href: index(props.teamSlug),
        },
    ],
});
