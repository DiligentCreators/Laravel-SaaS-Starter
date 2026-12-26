import { Form, Head, Link, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, show, store } from '@/routes/branches';
import type { Branch } from '@/types';

type Props = {
    branches: Branch[];
    canManageBranches: boolean;
};

export default function BranchesIndex({ branches, canManageBranches }: Props) {
    const { currentTeam } = usePage().props;

    return (
        <>
            <Head title="Branches" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Branches"
                    description="Manage the branches for the current team"
                />

                {canManageBranches ? (
                    <Form
                        {...store.form(currentTeam?.slug)}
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
                                        placeholder="Downtown"
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div>
                                    <Button disabled={processing}>
                                        Create branch
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                ) : null}

                <div className="space-y-3">
                    {branches.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No branches are available for your account.
                        </p>
                    ) : (
                        branches.map((branch) => (
                            <div
                                key={branch.id}
                                className="flex items-center justify-between rounded-lg border p-4"
                            >
                                <div className="flex items-center gap-2">
                                    <span className="font-medium">
                                        {branch.name}
                                    </span>
                                    {branch.isDefault ? (
                                        <Badge variant="secondary">
                                            Default
                                        </Badge>
                                    ) : null}
                                </div>
                                <Button variant="outline" size="sm" asChild>
                                    <Link
                                        href={show([
                                            currentTeam?.slug ?? '',
                                            branch.slug,
                                        ])}
                                    >
                                        View
                                    </Link>
                                </Button>
                            </div>
                        ))
                    )}
                </div>
            </div>
        </>
    );
}

BranchesIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Branches',
            href: index(),
        },
    ],
});
