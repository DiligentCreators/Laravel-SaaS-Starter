import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, index, show } from '@/routes/platform/tenants';

type Tenant = {
    id: number;
    name: string;
    slug: string;
    status: string;
    statusLabel: string;
    isPersonal: boolean;
    plan: string | null;
    membersCount: number;
};

type Props = {
    tenants: Tenant[];
};

export default function PlatformTenantsIndex({ tenants }: Props) {
    return (
        <>
            <Head title="Tenants" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Tenants"
                        description="Review teams and their lifecycle status"
                    />
                    <Button asChild>
                        <Link href={create()}>Create tenant</Link>
                    </Button>
                </div>

                <div className="space-y-3">
                    {tenants.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No tenants have been created yet.
                        </p>
                    ) : (
                        tenants.map((tenant) => (
                            <div
                                key={tenant.id}
                                className="flex items-center justify-between rounded-lg border p-4"
                            >
                                <div>
                                    <div className="flex items-center gap-2">
                                        <span className="font-medium">
                                            {tenant.name}
                                        </span>
                                        <Badge variant="secondary">
                                            {tenant.statusLabel}
                                        </Badge>
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        {tenant.plan ?? 'No plan'} ·{' '}
                                        {tenant.membersCount}{' '}
                                        {tenant.membersCount === 1
                                            ? 'member'
                                            : 'members'}
                                    </div>
                                </div>
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={show(tenant.slug)}>View</Link>
                                </Button>
                            </div>
                        ))
                    )}
                </div>
            </div>
        </>
    );
}

PlatformTenantsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Tenants',
            href: index(),
        },
    ],
};
