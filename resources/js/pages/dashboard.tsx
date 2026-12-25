import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { show as teamShow } from '@/routes/team';
import { edit as teamSettingsEdit } from '@/routes/team-settings';
import type { DashboardInvitation } from '@/types';

type Props = {
    pendingInvitations?: DashboardInvitation[];
    stats?: {
        members: number;
        pendingInvitations: number;
        enabledModules: number;
    };
    enabledModules?: Array<{
        key: string;
        name: string;
        description: string;
    }>;
};

export default function Dashboard({
    pendingInvitations = [],
    stats = { members: 0, pendingInvitations: 0, enabledModules: 0 },
    enabledModules = [],
}: Props) {
    const { currentTeam } = usePage().props;
    const [showInvitations, setShowInvitations] = useState(
        pendingInvitations.length > 0,
    );

    const cards = [
        { label: 'Members', value: stats.members },
        { label: 'Pending invitations', value: stats.pendingInvitations },
        { label: 'Enabled modules', value: stats.enabledModules },
    ];

    return (
        <>
            <Head title="Dashboard" />
            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title={currentTeam?.name ?? 'Dashboard'}
                        description="Workspace overview and the modules available to you"
                    />
                    <div className="flex flex-wrap gap-2">
                        {currentTeam ? (
                            <>
                                <Button variant="outline" asChild>
                                    <Link href={teamShow(currentTeam.slug)}>
                                        Team & Staff
                                    </Link>
                                </Button>
                                <Button asChild>
                                    <Link
                                        href={teamSettingsEdit(
                                            currentTeam.slug,
                                        )}
                                    >
                                        Workspace Settings
                                    </Link>
                                </Button>
                            </>
                        ) : null}
                    </div>
                </div>

                <div className="grid gap-3 sm:grid-cols-3">
                    {cards.map((card) => (
                        <div
                            key={card.label}
                            className="rounded-lg border bg-card p-4"
                        >
                            <div className="text-sm text-muted-foreground">
                                {card.label}
                            </div>
                            <div className="mt-2 text-2xl font-semibold">
                                {card.value}
                            </div>
                        </div>
                    ))}
                </div>

                <section className="space-y-3 rounded-lg border p-4">
                    <Heading
                        variant="small"
                        title="Enabled modules"
                        description="Only modules turned on for this workspace appear here"
                    />
                    {enabledModules.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No modules are enabled for this workspace.
                        </p>
                    ) : (
                        <ul className="grid gap-3 sm:grid-cols-2">
                            {enabledModules.map((module) => (
                                <li
                                    key={module.key}
                                    className="rounded-md border p-3"
                                >
                                    <div className="font-medium">
                                        {module.name}
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        {module.description}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}

Dashboard.layout = (props: { currentTeam?: { slug: string } | null }) => ({
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: props.currentTeam ? dashboard(props.currentTeam.slug) : '/',
        },
    ],
});
