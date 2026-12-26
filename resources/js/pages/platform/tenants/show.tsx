import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { CopyBox } from '@/components/copy-box';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { PageTabs } from '@/components/page-tabs';
import { SettingSwitch } from '@/components/setting-switch';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { RelativeTime } from '@/components/relative-time';
import { WorkspaceAvatar } from '@/components/workspace-avatar';
import { eventLabel } from '@/lib/event-labels';
import { formatDate } from '@/lib/relative-time';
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
    actionLabel?: string;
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
        url?: string;
        createdAt?: string | null;
        logoUrl?: string | null;
        membersCount?: number;
        enabledModulesCount?: number;
        owner?: { name: string; email: string } | null;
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
                    <div className="grid gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                        <section className="space-y-4 rounded-xl border p-5">
                            <div className="flex items-start gap-3">
                                <WorkspaceAvatar
                                    team={{
                                        name: tenant.name,
                                        logoUrl: tenant.logoUrl,
                                    }}
                                    className="size-12"
                                />
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h2 className="text-lg font-semibold">
                                            {tenant.name}
                                        </h2>
                                        <StatusBadge
                                            status={tenant.status}
                                            label={tenant.statusLabel}
                                        />
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        {plan?.name ?? 'No plan'} ·{' '}
                                        {tenant.timezone} · {tenant.locale}
                                    </p>
                                </div>
                            </div>
                            <dl className="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <dt className="text-xs tracking-wide text-muted-foreground uppercase">
                                        Owner
                                    </dt>
                                    <dd className="text-sm">
                                        {tenant.owner
                                            ? `${tenant.owner.name} · ${tenant.owner.email}`
                                            : 'No owner assigned'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs tracking-wide text-muted-foreground uppercase">
                                        Created
                                    </dt>
                                    <dd className="text-sm">
                                        {tenant.createdAt
                                            ? formatDate(tenant.createdAt)
                                            : '—'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs tracking-wide text-muted-foreground uppercase">
                                        Members
                                    </dt>
                                    <dd className="text-sm tabular-nums">
                                        {tenant.membersCount ?? members.length}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs tracking-wide text-muted-foreground uppercase">
                                        Enabled modules
                                    </dt>
                                    <dd className="text-sm tabular-nums">
                                        {tenant.enabledModulesCount ??
                                            modules.filter(
                                                (module) => module.enabled,
                                            ).length}
                                    </dd>
                                </div>
                            </dl>
                            {tenant.url ? (
                                <CopyBox
                                    label="Workspace URL"
                                    value={tenant.url}
                                />
                            ) : null}
                            <Form
                                {...status.form({ team: tenant.slug })}
                                className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="status">
                                                Status
                                            </Label>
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
                                            <InputError
                                                message={errors.status}
                                            />
                                        </div>
                                        <div>
                                            {selectedStatus === 'suspended' &&
                                            tenant.status !== 'suspended' ? (
                                                <Button
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() =>
                                                        setPendingStatus(
                                                            selectedStatus,
                                                        )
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
                        </section>
                        <section className="space-y-3 rounded-xl border p-5">
                            <Heading
                                variant="small"
                                title="Recent activity"
                                description="Latest events recorded for this workspace"
                            />
                            {activity.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No activity has been recorded for this
                                    workspace.
                                </p>
                            ) : (
                                activity.slice(0, 5).map((event) => (
                                    <div
                                        key={event.id}
                                        className="border-b py-2 last:border-b-0"
                                    >
                                        <div className="font-medium">
                                            {eventLabel(
                                                event.action,
                                                event.actionLabel,
                                            )}
                                        </div>
                                        <div className="text-sm text-muted-foreground">
                                            {event.actor ?? 'System'}
                                            {event.createdAt ? (
                                                <>
                                                    {' · '}
                                                    <RelativeTime
                                                        value={event.createdAt}
                                                    />
                                                </>
                                            ) : null}
                                        </div>
                                    </div>
                                ))
                            )}
                        </section>
                    </div>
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
                                    description="Turn a globally enabled module off for this workspace. Globally disabled modules stay locked off."
                                />
                                <div className="space-y-3">
                                    {modules.map((module) => (
                                        <SettingSwitch
                                            key={module.key}
                                            id={`module-${module.key}`}
                                            name={`modules[${module.key}]`}
                                            defaultChecked={module.enabled}
                                            disabled={module.locked}
                                            label={module.name}
                                            description={`${module.description}${
                                                module.locked
                                                    ? module.globallyEnabled
                                                        ? ' Locked on.'
                                                        : ' Globally disabled.'
                                                    : module.overridden
                                                      ? ' Disabled for this workspace.'
                                                      : ''
                                            }`}
                                        />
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
                                        {eventLabel(
                                            event.action,
                                            event.actionLabel,
                                        )}
                                    </div>
                                    <div className="font-mono text-xs text-muted-foreground">
                                        {event.action}
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        {event.actor ?? 'System'}
                                        {event.createdAt ? (
                                            <>
                                                {' · '}
                                                <RelativeTime
                                                    value={event.createdAt}
                                                />
                                            </>
                                        ) : null}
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

PlatformTenantShow.layout = (props: { tenant?: { slug: string } | null }) => ({
    breadcrumbs: [
        {
            title: 'Workspaces',
            href: index(),
        },
        {
            title: 'Workspace',
            href: props.tenant ? show({ team: props.tenant.slug }) : index(),
        },
    ],
});
