import { Head, Link, usePage } from '@inertiajs/react';
import { Mail, Puzzle, UserPlus, Users } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { EmptyState } from '@/components/empty-state';
import { KpiCard } from '@/components/kpi-card';
import InviteMemberModal from '@/components/invite-member-modal';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/hooks/use-initials';
import { dashboard } from '@/routes';
import { show as teamShow } from '@/routes/team';
import { edit as teamSettingsEdit } from '@/routes/team-settings';
import type { DashboardInvitation, RoleOption } from '@/types';

type TeamMemberPreview = {
    id: number;
    name: string;
    email: string;
    role: string;
    roleLabel: string;
};

type Props = {
    pendingInvitations?: DashboardInvitation[];
    firstName?: string;
    canInvite?: boolean;
    stats?: {
        members: number | null;
        pendingInvitations: number | null;
        enabledModules: number;
        emailsSent: number | null;
        emailsFailed: number | null;
    };
    enabledModules?: Array<{
        key: string;
        name: string;
        description: string;
        url?: string | null;
    }>;
    teamMembers?: TeamMemberPreview[];
    availableRoles?: RoleOption[];
};

export default function Dashboard({
    pendingInvitations = [],
    firstName,
    canInvite = false,
    stats = {
        members: 0,
        pendingInvitations: 0,
        enabledModules: 0,
        emailsSent: null,
        emailsFailed: null,
    },
    enabledModules = [],
    teamMembers = [],
    availableRoles = [
        { value: 'admin', label: 'Admin' },
        { value: 'member', label: 'Member' },
    ],
}: Props) {
    const { currentTeam, auth } = usePage().props;
    const getInitials = useInitials();
    const [showInvitations, setShowInvitations] = useState(
        pendingInvitations.length > 0,
    );
    const [inviteOpen, setInviteOpen] = useState(false);
    const welcomeName = firstName || auth.user?.name?.split(' ')[0] || 'there';

    const cards = [
        stats.members !== null
            ? {
                  label: 'Members',
                  value: stats.members,
                  meta:
                      stats.pendingInvitations !== null
                          ? `${stats.pendingInvitations} pending invites`
                          : undefined,
                  icon: Users,
              }
            : null,
        {
            label: 'Enabled modules',
            value: stats.enabledModules,
            icon: Puzzle,
        },
        stats.emailsSent !== null
            ? {
                  label: 'Emails sent (7 days)',
                  value: stats.emailsSent,
                  meta:
                      stats.emailsFailed !== null
                          ? `${stats.emailsFailed} failed`
                          : undefined,
                  icon: Mail,
              }
            : null,
        stats.pendingInvitations !== null
            ? {
                  label: 'Pending invitations',
                  value: stats.pendingInvitations,
                  icon: UserPlus,
              }
            : null,
    ].filter((card) => card !== null);

    return (
        <>
            <Head title="Dashboard" />
            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />
            {currentTeam && canInvite ? (
                <InviteMemberModal
                    team={currentTeam}
                    availableRoles={availableRoles}
                    open={inviteOpen}
                    onOpenChange={setInviteOpen}
                />
            ) : null}
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Dashboard"
                        description={`Welcome back, ${welcomeName}.`}
                    />
                    <div className="flex flex-wrap gap-2">
                        {currentTeam ? (
                            <>
                                {canInvite ? (
                                    <Button onClick={() => setInviteOpen(true)}>
                                        Invite member
                                    </Button>
                                ) : null}
                                <Button variant="outline" asChild>
                                    <Link href={teamShow(currentTeam.slug)}>
                                        Team & Staff
                                    </Link>
                                </Button>
                                <Button variant="outline" asChild>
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

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {cards.map((card) => (
                        <KpiCard
                            key={card.label}
                            label={card.label}
                            value={card.value}
                            meta={card.meta}
                            icon={card.icon}
                        />
                    ))}
                </div>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <section className="space-y-3 rounded-xl border p-4">
                        <Heading
                            variant="small"
                            title="Enabled modules"
                            description="Only modules turned on for this workspace appear here"
                        />
                        {enabledModules.length === 0 ? (
                            <EmptyState
                                icon={Puzzle}
                                title="No modules enabled yet"
                                description="Your platform admin can enable modules for this workspace."
                            />
                        ) : (
                            <ul className="grid gap-3 sm:grid-cols-2">
                                {enabledModules.map((module) => (
                                    <li
                                        key={module.key}
                                        className="rounded-lg border p-3"
                                    >
                                        <div className="font-medium">
                                            {module.name}
                                        </div>
                                        <p className="text-sm text-muted-foreground">
                                            {module.description}
                                        </p>
                                        {module.url ? (
                                            <Link
                                                href={module.url}
                                                className="mt-2 inline-block text-sm font-medium text-primary"
                                            >
                                                Open
                                            </Link>
                                        ) : null}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    {teamMembers.length > 0 && currentTeam ? (
                        <section className="space-y-3 rounded-xl border p-4">
                            <div className="flex items-center justify-between gap-2">
                                <Heading
                                    variant="small"
                                    title="Team"
                                    description="People in this workspace"
                                />
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={teamShow(currentTeam.slug)}>
                                        Manage team
                                    </Link>
                                </Button>
                            </div>
                            <ul className="space-y-3">
                                {teamMembers.map((member) => (
                                    <li
                                        key={member.id}
                                        className="flex items-center gap-3"
                                    >
                                        <Avatar className="size-8">
                                            <AvatarFallback>
                                                {getInitials(member.name)}
                                            </AvatarFallback>
                                        </Avatar>
                                        <div className="min-w-0">
                                            <div className="truncate text-sm font-medium">
                                                {member.name}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {member.roleLabel}
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    ) : null}
                </div>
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
