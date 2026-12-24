import { Form, Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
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

type Props = {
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
};

export default function PlatformTenantShow({
    tenant,
    plan,
    members,
    availableStatuses,
    modules,
}: Props) {
    return (
        <>
            <Head title={tenant.name} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title={tenant.name}
                    description="Manage tenant status and impersonate members when support requires it"
                />

                <div className="rounded-lg border p-4">
                    <div className="flex items-center gap-2">
                        <Badge variant="secondary">{tenant.statusLabel}</Badge>
                        <span className="text-sm text-muted-foreground">
                            {plan?.name ?? 'No plan'} · {tenant.timezone} ·{' '}
                            {tenant.locale}
                        </span>
                    </div>
                </div>

                <Form
                    {...status.form(tenant.slug)}
                    className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="status">Status</Label>
                                <select
                                    id="status"
                                    name="status"
                                    defaultValue={tenant.status}
                                    className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                >
                                    {availableStatuses.map((option) => (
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
                                <Button disabled={processing}>
                                    Update status
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <Form
                    {...tenantModules.form(tenant.slug)}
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
                                    message={errors[`modules.${module.key}`]}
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

                <div className="space-y-3">
                    {members.map((member) => (
                        <div
                            key={member.id}
                            className="flex items-center justify-between rounded-lg border p-4"
                        >
                            <div>
                                <div className="font-medium">{member.name}</div>
                                <div className="text-sm text-muted-foreground">
                                    {member.email} · {member.role}
                                </div>
                            </div>
                            {member.canImpersonate ? (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        router.post(
                                            impersonate.url([
                                                tenant.slug,
                                                member.id,
                                            ]),
                                        )
                                    }
                                >
                                    Impersonate
                                </Button>
                            ) : null}
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}

PlatformTenantShow.layout = {
    breadcrumbs: [
        {
            title: 'Tenants',
            href: index(),
        },
        {
            title: 'Tenant',
            href: show(),
        },
    ],
};
