import { Form, Head, router, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, index, update } from '@/routes/branches';
import {
    destroy as removeMember,
    store as assignMember,
} from '@/routes/branches/members';
import type { Branch, BranchMember } from '@/types';

type Props = {
    branch: Branch;
    members: BranchMember[];
    availableMembers: BranchMember[];
    canManageBranches: boolean;
};

export default function BranchShow({
    branch,
    members,
    availableMembers,
    canManageBranches,
}: Props) {
    const { currentTeam } = usePage().props;
    const teamSlug = currentTeam?.slug ?? '';

    return (
        <>
            <Head title={branch.name} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex items-center gap-2">
                    <Heading
                        title={branch.name}
                        description="Review branch details and assigned members"
                    />
                    {branch.isDefault ? (
                        <Badge variant="secondary">Default</Badge>
                    ) : null}
                </div>

                {canManageBranches ? (
                    <Form
                        {...update.form([teamSlug, branch.slug])}
                        className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Branch name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        defaultValue={branch.name}
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="flex gap-2">
                                    <Button disabled={processing}>Save</Button>
                                    {!branch.isDefault ? (
                                        <Button
                                            type="button"
                                            variant="destructive"
                                            onClick={() =>
                                                router.delete(
                                                    destroy([
                                                        teamSlug,
                                                        branch.slug,
                                                    ]),
                                                )
                                            }
                                        >
                                            Delete branch
                                        </Button>
                                    ) : null}
                                </div>
                            </>
                        )}
                    </Form>
                ) : null}

                <div className="space-y-3">
                    <Heading
                        variant="small"
                        title="Assigned members"
                        description="People who can access this branch"
                    />

                    {members.map((member) => (
                        <div
                            key={member.id}
                            className="flex items-center justify-between rounded-lg border p-4"
                        >
                            <div>
                                <div className="font-medium">{member.name}</div>
                                <div className="text-sm text-muted-foreground">
                                    {member.email}
                                </div>
                            </div>
                            {canManageBranches ? (
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    onClick={() =>
                                        router.delete(
                                            removeMember([
                                                teamSlug,
                                                branch.slug,
                                                member.id,
                                            ]),
                                        )
                                    }
                                >
                                    Remove
                                </Button>
                            ) : null}
                        </div>
                    ))}
                </div>

                {canManageBranches && availableMembers.length > 0 ? (
                    <Form
                        {...assignMember.form([teamSlug, branch.slug])}
                        className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="user_id">
                                        Assign a team member
                                    </Label>
                                    <select
                                        id="user_id"
                                        name="user_id"
                                        required
                                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                    >
                                        <option value="">
                                            Select a member
                                        </option>
                                        {availableMembers.map((member) => (
                                            <option
                                                key={member.id}
                                                value={member.id}
                                            >
                                                {member.name}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.user_id} />
                                </div>
                                <div>
                                    <Button disabled={processing}>
                                        Assign member
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                ) : null}
            </div>
        </>
    );
}

BranchShow.layout = () => ({
    breadcrumbs: [
        {
            title: 'Branches',
            href: index(),
        },
    ],
});
