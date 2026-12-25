import { Form, Head, router } from '@inertiajs/react';
import { ChevronDown, Mail, UserPlus, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import CancelInvitationModal from '@/components/cancel-invitation-modal';
import DeleteTeamModal from '@/components/delete-team-modal';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import InviteMemberModal from '@/components/invite-member-modal';
import { PageTabs } from '@/components/page-tabs';
import RemoveMemberModal from '@/components/remove-member-modal';
import { StatusBadge } from '@/components/status-badge';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useInitials } from '@/hooks/use-initials';
import { show } from '@/routes/team';
import { update } from '@/routes/teams';
import { resend as resendInvitation } from '@/routes/teams/invitations';
import {
    reactivate as reactivateMember,
    suspend as suspendMember,
    update as updateMember,
} from '@/routes/teams/members';
import type {
    RoleOption,
    Team,
    TeamInvitation,
    TeamMember,
    TeamPermissions,
} from '@/types';

type Props = {
    tab: 'members' | 'invitations';
    team: Team;
    members: TeamMember[];
    invitations: TeamInvitation[];
    permissions: TeamPermissions;
    availableRoles: RoleOption[];
};

export default function TeamStaffIndex({
    tab,
    team,
    members,
    invitations,
    permissions,
    availableRoles,
}: Props) {
    const getInitials = useInitials();
    const [inviteDialogOpen, setInviteDialogOpen] = useState(false);
    const [deleteDialogOpen, setDeleteDialogOpen] = useState(false);
    const [removeMemberDialogOpen, setRemoveMemberDialogOpen] = useState(false);
    const [memberToRemove, setMemberToRemove] = useState<TeamMember | null>(
        null,
    );
    const [cancelInvitationDialogOpen, setCancelInvitationDialogOpen] =
        useState(false);
    const [invitationToCancel, setInvitationToCancel] =
        useState<TeamInvitation | null>(null);

    const pageTitle = useMemo(() => `Team & Staff · ${team.name}`, [team.name]);

    const tabs = [
        {
            id: 'members',
            label: 'Members',
            href: show.url(team.slug, { query: { tab: 'members' } }),
        },
        {
            id: 'invitations',
            label: 'Invitations',
            href: show.url(team.slug, { query: { tab: 'invitations' } }),
        },
    ];

    const updateMemberRole = (member: TeamMember, newRole: string) => {
        router.visit(updateMember([team.slug, member.id]), {
            data: { role: newRole },
            preserveScroll: true,
        });
    };

    const updateMemberStatus = (member: TeamMember) => {
        const route =
            member.status === 'suspended' ? reactivateMember : suspendMember;

        router.post(
            route.url([team.slug, member.id]),
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={pageTitle} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Team & Staff"
                        description="Manage members, invitations, and workspace membership"
                    />
                    {permissions.canCreateInvitation ? (
                        <Button
                            data-test="invite-member-button"
                            onClick={() => setInviteDialogOpen(true)}
                        >
                            <UserPlus /> Invite member
                        </Button>
                    ) : null}
                </div>

                <PageTabs tabs={tabs} active={tab} />

                {tab === 'members' ? (
                    <div className="space-y-8">
                        {permissions.canUpdateTeam ? (
                            <Form
                                {...update.form(team.slug)}
                                className="max-w-xl space-y-4 rounded-lg border p-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="name">
                                                Workspace name
                                            </Label>
                                            <Input
                                                id="name"
                                                name="name"
                                                data-test="team-name-input"
                                                defaultValue={team.name}
                                                required
                                            />
                                            <InputError message={errors.name} />
                                        </div>
                                        <Button
                                            type="submit"
                                            data-test="team-save-button"
                                            disabled={processing}
                                        >
                                            Save
                                        </Button>
                                    </>
                                )}
                            </Form>
                        ) : null}

                        <div className="space-y-3">
                            {members.map((member) => (
                                <div
                                    key={member.id}
                                    data-test="member-row"
                                    className="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="flex items-center gap-4">
                                        <Avatar className="h-10 w-10">
                                            {member.avatar ? (
                                                <AvatarImage
                                                    src={member.avatar}
                                                    alt={member.name}
                                                />
                                            ) : null}
                                            <AvatarFallback>
                                                {getInitials(member.name)}
                                            </AvatarFallback>
                                        </Avatar>
                                        <div>
                                            <div className="font-medium">
                                                {member.name}
                                            </div>
                                            <div className="text-sm text-muted-foreground">
                                                {member.email}
                                            </div>
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        {member.role !== 'owner' &&
                                        permissions.canUpdateMember ? (
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        data-test="member-role-trigger"
                                                    >
                                                        {member.role_label}
                                                        <ChevronDown className="ml-2 h-4 w-4 opacity-50" />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent>
                                                    {availableRoles.map(
                                                        (role) => (
                                                            <DropdownMenuItem
                                                                key={role.value}
                                                                data-test="member-role-option"
                                                                onSelect={() =>
                                                                    updateMemberRole(
                                                                        member,
                                                                        role.value,
                                                                    )
                                                                }
                                                            >
                                                                {role.label}
                                                            </DropdownMenuItem>
                                                        ),
                                                    )}
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        ) : (
                                            <Badge variant="secondary">
                                                {member.role_label}
                                            </Badge>
                                        )}

                                        <StatusBadge
                                            status={member.status}
                                            label={member.status_label}
                                        />

                                        {member.role !== 'owner' &&
                                        permissions.canUpdateMember ? (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    updateMemberStatus(member)
                                                }
                                            >
                                                {member.status === 'suspended'
                                                    ? 'Reactivate'
                                                    : 'Suspend'}
                                            </Button>
                                        ) : null}

                                        {member.role !== 'owner' &&
                                        permissions.canRemoveMember ? (
                                            <TooltipProvider>
                                                <Tooltip>
                                                    <TooltipTrigger asChild>
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            data-test="member-remove-button"
                                                            aria-label="Remove member"
                                                            onClick={() => {
                                                                setMemberToRemove(
                                                                    member,
                                                                );
                                                                setRemoveMemberDialogOpen(
                                                                    true,
                                                                );
                                                            }}
                                                        >
                                                            <X className="h-4 w-4" />
                                                        </Button>
                                                    </TooltipTrigger>
                                                    <TooltipContent>
                                                        <p>Remove member</p>
                                                    </TooltipContent>
                                                </Tooltip>
                                            </TooltipProvider>
                                        ) : null}
                                    </div>
                                </div>
                            ))}
                        </div>

                        {permissions.canDeleteTeam && !team.isPersonal ? (
                            <div className="space-y-4 rounded-lg border border-danger/30 bg-danger/10 p-4">
                                <Heading
                                    variant="small"
                                    title="Delete workspace"
                                    description="Permanently delete this workspace. This cannot be undone."
                                />
                                <Button
                                    variant="destructive"
                                    data-test="delete-team-button"
                                    onClick={() => setDeleteDialogOpen(true)}
                                >
                                    Delete workspace
                                </Button>
                            </div>
                        ) : null}
                    </div>
                ) : (
                    <div className="space-y-3">
                        {invitations.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No pending invitations.
                            </p>
                        ) : (
                            invitations.map((invitation) => (
                                <div
                                    key={invitation.code}
                                    data-test="invitation-row"
                                    className="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="flex items-center gap-4">
                                        <div className="flex h-10 w-10 items-center justify-center rounded-full bg-muted">
                                            <Mail className="h-5 w-5 text-muted-foreground" />
                                        </div>
                                        <div>
                                            <div className="font-medium">
                                                {invitation.email}
                                            </div>
                                            <div className="text-sm text-muted-foreground">
                                                {invitation.role_label}
                                            </div>
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {permissions.canCreateInvitation ? (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                data-test="invitation-resend-button"
                                                onClick={() =>
                                                    router.post(
                                                        resendInvitation.url([
                                                            team.slug,
                                                            invitation.code,
                                                        ]),
                                                        {},
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                Resend
                                            </Button>
                                        ) : null}
                                        {permissions.canCancelInvitation ? (
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                data-test="invitation-cancel-button"
                                                aria-label="Cancel invitation"
                                                onClick={() => {
                                                    setInvitationToCancel(
                                                        invitation,
                                                    );
                                                    setCancelInvitationDialogOpen(
                                                        true,
                                                    );
                                                }}
                                            >
                                                <X className="h-4 w-4" />
                                            </Button>
                                        ) : null}
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                )}
            </div>

            {permissions.canCreateInvitation ? (
                <InviteMemberModal
                    team={team}
                    availableRoles={availableRoles}
                    open={inviteDialogOpen}
                    onOpenChange={setInviteDialogOpen}
                />
            ) : null}

            <RemoveMemberModal
                team={team}
                member={memberToRemove}
                open={removeMemberDialogOpen}
                onOpenChange={setRemoveMemberDialogOpen}
            />

            <CancelInvitationModal
                team={team}
                invitation={invitationToCancel}
                open={cancelInvitationDialogOpen}
                onOpenChange={setCancelInvitationDialogOpen}
            />

            {permissions.canDeleteTeam && !team.isPersonal ? (
                <DeleteTeamModal
                    team={team}
                    open={deleteDialogOpen}
                    onOpenChange={setDeleteDialogOpen}
                />
            ) : null}
        </>
    );
}

TeamStaffIndex.layout = (props: { team: { name: string; slug: string } }) => ({
    breadcrumbs: [
        {
            title: 'Team & Staff',
            href: show(props.team.slug),
        },
    ],
});
