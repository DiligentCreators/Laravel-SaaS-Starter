import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { PageTabs } from '@/components/page-tabs';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { store as impersonate } from '@/routes/platform/impersonation';
import {
    index,
    modules as tenantModules,
    show,
    status,
} from '@/routes/platform/tenants';

type Member = {
    id: number;
    name: string;
    email: string;
    role: string;
    canImpersonate: boolean;
};

type StatusOption = {
    value: string;
    label: string;
};

type Activity = {
    id: number;
    action: string;
    actor: string | null;
    createdAt: string | null;
};

type Props = {
    tab?: 'overview' | 'modules' | 'members' | 'activity';
    tenant: {
        id: number;
        name: string;
        slug: string;
        status: string;
        statusLabel: string;
        isPersonal: boolean;
        timezone: string;
        locale: string;
    };
    plan: {
        name: string;
        slug: string;
    } | null;
    members: Member[];
    availableStatuses: StatusOption[];
    modules: {
        key: string;
        name: string;
        description: string;
        globallyEnabled: boolean;
        enabled: boolean;
        locked: boolean;
        overridden: boolean;
    }[];
    activity?: Activity[];
};

export default function PlatformTenantShow({
    tab = 'overview',
    tenant,
    plan,
    members,
    availableStatuses,
    modules,
    activity = [],
}: Props) {
    const [selectedStatus, setSelectedStatus] = useState(tenant.status);
    const [pendingStatus, setPendingStatus] = useState<string | null>(null);
    const [impersonateUserId, setImpersonateUserId] = useState<number | null>(
        null,
    );

    const tabs = [
        {
            id: 'overview',
            label: 'Overview',
            href: show.url(
                { team: tenant.slug },
                { query: { tab: 'overview' } },
            ),
        },
        {
            id: 'modules',
            label: 'Modules',
            href: show.url(
                { team: tenant.slug },
                { query: { tab: 'modules' } },
            ),
        },
        {
            id: 'members',
            label: 'Members',
            href: show.url(
                { team: tenant.slug },
                { query: { tab: 'members' } },
            ),
        },
        {
            id: 'activity',
            label: 'Activity',
            href: show.url(
                { team: tenant.slug },
                { query: { tab: 'activity' } },
            ),
        },
    ];

    return (
        <>
            <Head title={tenant.name} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title={tenant.name}
                    description="Manage workspace status, modules, members, and activity"
                />

                <div className="flex items-center gap-2">
                    <StatusBadge
                        status={tenant.status}
                        label={tenant.statusLabel}
                    />
                    <span className="text-sm text-muted-foreground">
                        {plan?.name ?? 'No plan'} · {tenant.timezone} ·{' '}
                        {tenant.locale}
                    </span>
                </div>

                <PageTabs tabs={tabs} active={tab} />

                {tab === 'overview' ? (
                    <Form
                        {...status.form({ team: tenant.slug })}
                        className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="status">Status</Label>
                                    <select
                                        id="status"
                                        name="status"
                                        value={selectedStatus}
                                        onChange={(event) =>
                                            setSelectedStatus(
                                                event.target.value,
                                            )
                                        }
                                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                    >
                                        <option value={tenant.status}>
                                            {tenant.statusLabel}
                                        </option>
                                        {availableStatuses
                                            .filter(
                                                (option) =>
                                                    option.value !==
                                                    tenant.status,
                                            )
                                            .map((option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ))}
                                    </select>
                                    <InputError message={errors.status} />
                                </div>
                                <div>
                                    {selectedStatus === 'suspended' &&
                                    tenant.status !== 'suspended' ? (
                                        <Button
                                            type="button"
                                            disabled={processing}
                                            onClick={() =>
                                                setPendingStatus(selectedStatus)
                                            }
                                        >
                                            Update status
                                        </Button>
                                    ) : (
                                        <Button disabled={processing}>
                                            Update status
                                        </Button>
                                    )}
                                </div>
                            </>
                        )}
                    </Form>
                ) : null}

                {tab === 'modules' ? (
                    <Form
                        {...tenantModules.form({ team: tenant.slug })}
                        className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <Heading
                                    title="Modules"
                                    description="Turn a globally enabled module off for this tenant. Globally disabled modules stay locked off."
                                />
                                <div className="space-y-3">
                                    {modules.map((module) => (
                                        <label
                                            key={module.key}
                                            className="flex items-start gap-3 rounded-md border p-3"
                                        >
                                            <input
                                                type="hidden"
                                                name={`modules[${module.key}]`}
                                                value="0"
                                                disabled={module.locked}
                                            />
                                            <input
                                                type="checkbox"
                                                name={`modules[${module.key}]`}
                                                value="1"
                                                defaultChecked={module.enabled}
                                                disabled={module.locked}
                                                className="mt-1"
                                            />
                                            <span>
                                                <span className="font-medium">
                                                    {module.name}
                                                </span>
                                                <span className="block text-sm text-muted-foreground">
                                                    {module.description}
                                                    {module.locked
                                                        ? module.globallyEnabled
                                                            ? ' Locked on.'
                                                            : ' Globally disabled.'
                                                        : module.overridden
                                                          ? ' Disabled for this tenant.'
                                                          : ''}
                                                </span>
                                            </span>
                                        </label>
                                    ))}
                                </div>
                                <InputError message={errors.modules} />
                                {modules.map((module) => (
                                    <InputError
                                        key={module.key}
                                        message={
                                            errors[`modules.${module.key}`]
                                        }
                                    />
                                ))}
                                <div>
                                    <Button disabled={processing}>
                                        Save module overrides
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                ) : null}

                {tab === 'members' ? (
                    <div className="space-y-3">
                        {members.map((member) => (
                            <div
                                key={member.id}
                                className="flex items-center justify-between rounded-lg border p-4"
                            >
                                <div>
                                    <div className="font-medium">
                                        {member.name}
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        {member.email} · {member.role}
                                    </div>
                                </div>
                                {member.canImpersonate ? (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setImpersonateUserId(member.id)
                                        }
                                    >
                                        Impersonate
                                    </Button>
                                ) : null}
                            </div>
                        ))}
                    </div>
                ) : null}

                {tab === 'activity' ? (
                    <div className="space-y-3">
                        {activity.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No activity has been recorded for this
                                workspace.
                            </p>
                        ) : (
                            activity.map((event) => (
                                <div
                                    key={event.id}
                                    className="rounded-lg border p-4"
                                >
                                    <div className="font-medium">
                                        {event.action}
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        {event.actor ?? 'System'}
                                        {event.createdAt
                                            ? ` · ${event.createdAt}`
                                            : ''}
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                ) : null}
            </div>

            <ConfirmDialog
                open={pendingStatus !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setPendingStatus(null);
                    }
                }}
                title="Suspend this workspace?"
                description="Members will lose access until the workspace is reactivated."
                confirmLabel="Suspend workspace"
                destructive
                onConfirm={() => {
                    if (pendingStatus) {
                        router.patch(status.url({ team: tenant.slug }), {
                            status: pendingStatus,
                        });
                    }
                }}
            />

            <ConfirmDialog
                open={impersonateUserId !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setImpersonateUserId(null);
                    }
                }}
                title="Impersonate this member?"
                description="You will act as this user until you stop impersonating."
                confirmLabel="Impersonate"
                onConfirm={() => {
                    if (impersonateUserId !== null) {
                        router.post(
                            impersonate.url({
                                team: tenant.slug,
                                user: impersonateUserId,
                            }),
                        );
                    }
                }}
            />
        </>
    );
}

PlatformTenantShow.layout = {
    breadcrumbs: [
        {
            title: 'Workspaces',
            href: index(),
        },
        {
            title: 'Workspace',
            href: show(),
        },
    ],
};
