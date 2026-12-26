import { Head, router, usePage } from '@inertiajs/react';
import { ChevronDown, ChevronRight, Lock, Plus } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Switch } from '@/components/ui/switch';
import { moduleIcon } from '@/lib/module-icons';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { destroy, duplicate, index, store, update } from '@/routes/roles';
import { update as updatePermissions } from '@/routes/roles/permissions';

type PermissionItem = {
    key: string;
    label: string;
    resource: string;
    resourceLabel: string;
    action: 'view' | 'create' | 'edit' | 'delete' | 'custom';
    group: string;
    groupLabel: string;
    module: string | null;
    resourceDescription: string | null;
};

type ResourceGroup = {
    key: string;
    label: string;
    description: string | null;
    permissions: PermissionItem[];
};

type MatrixGroup = {
    key: string;
    label: string;
    module: string | null;
    resources: ResourceGroup[];
};

type RoleItem = {
    id: number;
    name: string;
    description: string | null;
    protected: boolean;
    owner: boolean;
    memberCount: number;
    permissions: string[];
};

type Props = {
    roles: RoleItem[];
    selectedRoleId: number | null;
    groups: MatrixGroup[];
    canManageRoles: boolean;
};

const ACTIONS = ['view', 'create', 'edit', 'delete'] as const;

function roleIdFromUrl(url: string): number | null {
    try {
        const value = new URL(url, 'http://localhost').searchParams.get('role');
        const parsed = value === null ? Number.NaN : Number(value);

        return Number.isFinite(parsed) && parsed > 0 ? parsed : null;
    } catch {
        return null;
    }
}

function sameRoleId(
    left: number | string | null | undefined,
    right: number | string | null | undefined,
): boolean {
    if (
        left === null ||
        left === undefined ||
        right === null ||
        right === undefined
    ) {
        return false;
    }

    return Number(left) === Number(right);
}

function toggleWithDependencies(
    current: string[],
    key: string,
    enabled: boolean,
    resourcePermissions: PermissionItem[],
): string[] {
    const next = new Set(current);
    const viewKey = resourcePermissions.find(
        (item) => item.action === 'view',
    )?.key;

    if (enabled) {
        next.add(key);
        if (viewKey && key !== viewKey) {
            next.add(viewKey);
        }
    } else {
        next.delete(key);
        if (key === viewKey) {
            resourcePermissions.forEach((item) => next.delete(item.key));
        }
    }

    return Array.from(next);
}

export default function RolesIndex({
    roles,
    selectedRoleId,
    groups,
    canManageRoles,
}: Props) {
    const page = usePage();
    const { currentTeam } = page.props;
    const teamSlug = currentTeam?.slug ?? '';
    const urlRoleId = roleIdFromUrl(page.url);
    const [activeRoleId, setActiveRoleId] = useState<number | null>(
        urlRoleId ?? selectedRoleId,
    );
    const selected =
        roles.find((role) =>
            sameRoleId(role.id, activeRoleId ?? urlRoleId ?? selectedRoleId),
        ) ?? roles[0];
    const [draft, setDraft] = useState<string[]>(selected?.permissions ?? []);
    const [showKeys, setShowKeys] = useState(false);
    const [collapsed, setCollapsed] = useState<Record<string, boolean>>({});
    const [filter, setFilter] = useState('');
    const [createOpen, setCreateOpen] = useState(false);
    const [renameOpen, setRenameOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [name, setName] = useState('');
    const [description, setDescription] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const savingRef = useRef(false);

    useEffect(() => {
        setActiveRoleId(urlRoleId ?? selectedRoleId);
    }, [selectedRoleId, urlRoleId]);

    useEffect(() => {
        setDraft(selected?.permissions ?? []);
    }, [selected?.id, selected?.permissions]);

    useEffect(() => {
        try {
            setCollapsed(
                JSON.parse(
                    window.localStorage.getItem('dc-permission-modules') ??
                        '{}',
                ) as Record<string, boolean>,
            );
        } catch {
            setCollapsed({});
        }
    }, []);

    const dirty = useMemo(() => {
        if (!selected || selected.owner) {
            return false;
        }

        const original = [...selected.permissions].sort().join('|');
        const current = [...draft].sort().join('|');

        return original !== current;
    }, [draft, selected]);

    const changeCount = useMemo(() => {
        if (!selected || selected.owner) {
            return 0;
        }

        const original = new Set(selected.permissions);
        const current = new Set(draft);
        let count = 0;

        original.forEach((key) => {
            if (!current.has(key)) {
                count += 1;
            }
        });
        current.forEach((key) => {
            if (!original.has(key)) {
                count += 1;
            }
        });

        return count;
    }, [draft, selected]);

    useEffect(() => {
        if (!dirty) {
            return;
        }

        const off = router.on('before', () => {
            if (savingRef.current) {
                return true;
            }

            return window.confirm(
                'You have unsaved permission changes. Leave without saving?',
            );
        });

        return () => off();
    }, [dirty]);

    const visibleGroups = groups
        .map((group) => ({
            ...group,
            resources: group.resources.filter((resource) => {
                const haystack =
                    `${group.label} ${resource.label} ${resource.permissions.map((item) => item.label).join(' ')}`.toLowerCase();

                return haystack.includes(filter.toLowerCase());
            }),
        }))
        .filter((group) => group.resources.length > 0);

    const visibleKeys = groups.flatMap((group) =>
        group.resources.flatMap((resource) =>
            resource.permissions.map((item) => item.key),
        ),
    );
    const grantedCount = selected?.owner
        ? visibleKeys.length
        : draft.filter((key) => visibleKeys.includes(key)).length;
    const totalCount = visibleKeys.length;

    function selectRole(id: number) {
        setActiveRoleId(id);
        setDraft(
            roles.find((role) => sameRoleId(role.id, id))?.permissions ?? [],
        );

        router.get(
            index.url(teamSlug, { query: { role: id } }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    function savePermissions() {
        if (!selected) {
            return;
        }

        savingRef.current = true;

        router.put(
            updatePermissions.url({
                current_team: teamSlug,
                role: selected.id,
            }),
            { permissions: draft },
            {
                preserveScroll: true,
                onFinish: () => {
                    savingRef.current = false;
                },
            },
        );
    }

    return (
        <>
            <Head title="Roles & Permissions" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 pb-24">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Roles & Permissions"
                        description="Choose a role and set what it can do in each module."
                    />
                    {canManageRoles ? (
                        <Button
                            onClick={() => {
                                setName('');
                                setDescription('');
                                setCreateOpen(true);
                            }}
                        >
                            <Plus className="size-4" />
                            New role
                        </Button>
                    ) : null}
                </div>

                <div className="grid gap-4 lg:grid-cols-[240px_minmax(0,1fr)]">
                    <aside className="rounded-xl border bg-card p-3">
                        <p className="mb-2 px-2 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                            Roles
                        </p>
                        <div className="scrollbar-none flex gap-2 overflow-x-auto lg:flex-col">
                            {roles.map((role) => (
                                <button
                                    key={role.id}
                                    type="button"
                                    onClick={() => selectRole(role.id)}
                                    className={cn(
                                        'flex min-h-11 min-w-40 items-center justify-between rounded-lg px-3 py-2 text-left text-sm lg:min-w-0',
                                        sameRoleId(selected?.id, role.id)
                                            ? 'bg-primary/10 text-foreground'
                                            : 'hover:bg-muted',
                                    )}
                                >
                                    <span>
                                        <span className="block font-medium">
                                            {role.name}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {role.memberCount}{' '}
                                            {role.memberCount === 1
                                                ? 'member'
                                                : 'members'}
                                        </span>
                                    </span>
                                    {role.protected ? (
                                        <Lock className="size-3.5 text-muted-foreground" />
                                    ) : null}
                                </button>
                            ))}
                        </div>
                    </aside>

                    {selected ? (
                        <section className="space-y-4">
                            <div className="flex flex-col gap-3 rounded-xl border bg-card p-4 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <div className="flex items-center gap-2">
                                        <h2 className="text-lg font-semibold">
                                            {selected.name}
                                        </h2>
                                        {selected.protected ? (
                                            <Badge variant="outline">
                                                Protected role
                                            </Badge>
                                        ) : (
                                            <Badge variant="secondary">
                                                Custom role
                                            </Badge>
                                        )}
                                    </div>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {selected.description ||
                                            'Set what this role can do in the workspace.'}
                                    </p>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {grantedCount} of {totalCount} granted
                                    </p>
                                    {selected.owner ? (
                                        <p className="mt-2 text-sm">
                                            The Owner role always has full
                                            access.
                                        </p>
                                    ) : null}
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={showKeys}
                                            onCheckedChange={(value) =>
                                                setShowKeys(value === true)
                                            }
                                            aria-label="Show permission keys"
                                        />
                                        Show permission keys
                                    </label>
                                    {canManageRoles ? (
                                        <>
                                            <Button
                                                variant="outline"
                                                onClick={() =>
                                                    router.post(
                                                        duplicate.url({
                                                            current_team:
                                                                teamSlug,
                                                            role: selected.id,
                                                        }),
                                                    )
                                                }
                                            >
                                                Duplicate
                                            </Button>
                                            {!selected.protected ? (
                                                <DropdownMenu>
                                                    <DropdownMenuTrigger
                                                        asChild
                                                    >
                                                        <Button variant="outline">
                                                            More
                                                        </Button>
                                                    </DropdownMenuTrigger>
                                                    <DropdownMenuContent align="end">
                                                        <DropdownMenuItem
                                                            onClick={() => {
                                                                setName(
                                                                    selected.name,
                                                                );
                                                                setDescription(
                                                                    selected.description ??
                                                                        '',
                                                                );
                                                                setRenameOpen(
                                                                    true,
                                                                );
                                                            }}
                                                        >
                                                            Rename
                                                        </DropdownMenuItem>
                                                        <DropdownMenuItem
                                                            onClick={() =>
                                                                setDeleteOpen(
                                                                    true,
                                                                )
                                                            }
                                                            className="text-destructive"
                                                        >
                                                            Delete
                                                        </DropdownMenuItem>
                                                    </DropdownMenuContent>
                                                </DropdownMenu>
                                            ) : null}
                                        </>
                                    ) : null}
                                </div>
                            </div>

                            <Input
                                value={filter}
                                onChange={(event) =>
                                    setFilter(event.target.value)
                                }
                                placeholder="Filter permissions"
                                aria-label="Filter permissions"
                            />

                            {visibleGroups.map((group) => {
                                const groupKeys = group.resources.flatMap(
                                    (resource) =>
                                        resource.permissions.map(
                                            (item) => item.key,
                                        ),
                                );
                                const grantedInGroup = groupKeys.filter((key) =>
                                    selected.owner ? true : draft.includes(key),
                                ).length;
                                const allOn =
                                    groupKeys.length > 0 &&
                                    grantedInGroup === groupKeys.length;
                                const partial = grantedInGroup > 0 && !allOn;
                                const expanded = collapsed[group.key] !== true;
                                const Icon = moduleIcon(
                                    group.module ?? group.key,
                                );

                                return (
                                    <div
                                        key={group.key}
                                        className="overflow-hidden rounded-xl border bg-card"
                                    >
                                        <div className="flex items-center justify-between gap-3 border-b px-4 py-3">
                                            <button
                                                type="button"
                                                className="flex min-w-0 items-center gap-3 text-left"
                                                onClick={() => {
                                                    setCollapsed((current) => {
                                                        const next = {
                                                            ...current,
                                                            [group.key]:
                                                                expanded,
                                                        };
                                                        window.localStorage.setItem(
                                                            'dc-permission-modules',
                                                            JSON.stringify(
                                                                next,
                                                            ),
                                                        );

                                                        return next;
                                                    });
                                                }}
                                                aria-expanded={expanded}
                                            >
                                                {expanded ? (
                                                    <ChevronDown className="size-4 shrink-0" />
                                                ) : (
                                                    <ChevronRight className="size-4 shrink-0" />
                                                )}
                                                <span className="flex size-8 items-center justify-center rounded-md bg-primary/10 text-primary">
                                                    <Icon className="size-4" />
                                                </span>
                                                <span>
                                                    <h3 className="font-semibold">
                                                        {group.label}
                                                    </h3>
                                                    {showKeys &&
                                                    group.module ? (
                                                        <p className="font-mono text-xs text-muted-foreground">
                                                            {group.module}
                                                        </p>
                                                    ) : null}
                                                </span>
                                            </button>
                                            {canManageRoles &&
                                            !selected.owner ? (
                                                <label className="flex items-center gap-2 text-sm">
                                                    Select all
                                                    <Switch
                                                        checked={allOn}
                                                        indeterminate={partial}
                                                        onCheckedChange={(
                                                            value,
                                                        ) => {
                                                            setDraft(
                                                                (current) => {
                                                                    const next =
                                                                        new Set(
                                                                            current,
                                                                        );
                                                                    groupKeys.forEach(
                                                                        (
                                                                            key,
                                                                        ) => {
                                                                            if (
                                                                                value
                                                                            ) {
                                                                                next.add(
                                                                                    key,
                                                                                );
                                                                            } else {
                                                                                next.delete(
                                                                                    key,
                                                                                );
                                                                            }
                                                                        },
                                                                    );

                                                                    return Array.from(
                                                                        next,
                                                                    );
                                                                },
                                                            );
                                                        }}
                                                        aria-label={`Select all ${group.label} permissions`}
                                                    />
                                                </label>
                                            ) : null}
                                        </div>

                                        {expanded ? (
                                            <>
                                                <div
                                                    className={cn(
                                                        'hidden gap-2 border-b px-4 py-2 text-xs font-medium tracking-wide text-muted-foreground uppercase md:grid',
                                                        showKeys
                                                            ? 'grid-cols-[minmax(0,1.4fr)_repeat(4,minmax(8.5rem,1fr))]'
                                                            : 'grid-cols-[minmax(0,1fr)_repeat(4,88px)]',
                                                    )}
                                                >
                                                    <span>Resource</span>
                                                    <span className="text-center">
                                                        View
                                                    </span>
                                                    <span className="text-center">
                                                        Create
                                                    </span>
                                                    <span className="text-center">
                                                        Edit
                                                    </span>
                                                    <span className="text-center">
                                                        Delete
                                                    </span>
                                                </div>

                                                {group.resources.map(
                                                    (resource) => {
                                                        const custom =
                                                            resource.permissions.filter(
                                                                (item) =>
                                                                    item.action ===
                                                                    'custom',
                                                            );

                                                        return (
                                                            <div
                                                                key={
                                                                    resource.key
                                                                }
                                                                className="border-b px-4 py-3 last:border-b-0"
                                                            >
                                                                <div
                                                                    className={cn(
                                                                        'grid gap-3 md:items-start',
                                                                        showKeys
                                                                            ? 'md:grid-cols-[minmax(0,1.4fr)_repeat(4,minmax(8.5rem,1fr))]'
                                                                            : 'md:grid-cols-[minmax(0,1fr)_repeat(4,88px)] md:items-center',
                                                                    )}
                                                                >
                                                                    <div>
                                                                        <p className="font-medium">
                                                                            {
                                                                                resource.label
                                                                            }
                                                                        </p>
                                                                        {resource.description ? (
                                                                            <p className="text-sm text-muted-foreground">
                                                                                {
                                                                                    resource.description
                                                                                }
                                                                            </p>
                                                                        ) : null}
                                                                        {showKeys ? (
                                                                            <p className="font-mono text-[11px] text-muted-foreground">
                                                                                {
                                                                                    resource.key
                                                                                }
                                                                            </p>
                                                                        ) : null}
                                                                    </div>
                                                                    {ACTIONS.map(
                                                                        (
                                                                            action,
                                                                        ) => {
                                                                            const permission =
                                                                                resource.permissions.find(
                                                                                    (
                                                                                        item,
                                                                                    ) =>
                                                                                        item.action ===
                                                                                        action,
                                                                                );

                                                                            if (
                                                                                !permission
                                                                            ) {
                                                                                return (
                                                                                    <div
                                                                                        key={
                                                                                            action
                                                                                        }
                                                                                        className="hidden text-center text-muted-foreground md:block"
                                                                                    >
                                                                                        —
                                                                                    </div>
                                                                                );
                                                                            }

                                                                            const checked =
                                                                                selected.owner ||
                                                                                draft.includes(
                                                                                    permission.key,
                                                                                );

                                                                            return (
                                                                                <label
                                                                                    key={
                                                                                        permission.key
                                                                                    }
                                                                                    className="flex min-w-0 flex-col items-start gap-1 md:items-center"
                                                                                >
                                                                                    <span className="flex items-center gap-2 md:justify-center">
                                                                                        <Checkbox
                                                                                            checked={
                                                                                                checked
                                                                                            }
                                                                                            disabled={
                                                                                                !canManageRoles ||
                                                                                                selected.owner
                                                                                            }
                                                                                            onCheckedChange={(
                                                                                                value,
                                                                                            ) =>
                                                                                                setDraft(
                                                                                                    (
                                                                                                        current,
                                                                                                    ) =>
                                                                                                        toggleWithDependencies(
                                                                                                            current,
                                                                                                            permission.key,
                                                                                                            value ===
                                                                                                                true,
                                                                                                            resource.permissions,
                                                                                                        ),
                                                                                                )
                                                                                            }
                                                                                            aria-label={
                                                                                                permission.label
                                                                                            }
                                                                                            className="size-5"
                                                                                        />
                                                                                        <span className="text-sm md:hidden">
                                                                                            {
                                                                                                permission.label
                                                                                            }
                                                                                        </span>
                                                                                    </span>
                                                                                    {showKeys ? (
                                                                                        <span className="max-w-full font-mono text-[11px] leading-tight break-all text-muted-foreground md:text-center">
                                                                                            {
                                                                                                permission.key
                                                                                            }
                                                                                        </span>
                                                                                    ) : null}
                                                                                </label>
                                                                            );
                                                                        },
                                                                    )}
                                                                </div>
                                                                {custom.length >
                                                                0 ? (
                                                                    <div className="mt-3 flex flex-wrap gap-2">
                                                                        {custom.map(
                                                                            (
                                                                                permission,
                                                                            ) => {
                                                                                const checked =
                                                                                    selected.owner ||
                                                                                    draft.includes(
                                                                                        permission.key,
                                                                                    );

                                                                                return (
                                                                                    <button
                                                                                        key={
                                                                                            permission.key
                                                                                        }
                                                                                        type="button"
                                                                                        disabled={
                                                                                            !canManageRoles ||
                                                                                            selected.owner
                                                                                        }
                                                                                        onClick={() =>
                                                                                            setDraft(
                                                                                                (
                                                                                                    current,
                                                                                                ) =>
                                                                                                    toggleWithDependencies(
                                                                                                        current,
                                                                                                        permission.key,
                                                                                                        !checked,
                                                                                                        resource.permissions,
                                                                                                    ),
                                                                                            )
                                                                                        }
                                                                                        className={cn(
                                                                                            'rounded-full border px-3 py-1 text-xs',
                                                                                            checked
                                                                                                ? 'border-primary bg-primary/10'
                                                                                                : 'text-muted-foreground',
                                                                                        )}
                                                                                        aria-pressed={
                                                                                            checked
                                                                                        }
                                                                                        aria-label={
                                                                                            permission.label
                                                                                        }
                                                                                    >
                                                                                        {
                                                                                            permission.label
                                                                                        }
                                                                                        {showKeys ? (
                                                                                            <span className="ml-1 font-mono">
                                                                                                {
                                                                                                    permission.key
                                                                                                }
                                                                                            </span>
                                                                                        ) : null}
                                                                                    </button>
                                                                                );
                                                                            },
                                                                        )}
                                                                    </div>
                                                                ) : null}
                                                            </div>
                                                        );
                                                    },
                                                )}
                                            </>
                                        ) : null}
                                    </div>
                                );
                            })}
                        </section>
                    ) : null}
                </div>
            </div>

            {dirty ? (
                <div className="fixed right-0 bottom-0 left-0 z-20 border-t bg-background/95 p-4 shadow-lg md:left-[var(--sidebar-width,0px)]">
                    <div className="mx-auto flex max-w-5xl items-center justify-between gap-3">
                        <p className="text-sm">
                            You have unsaved permission changes · {changeCount}{' '}
                            {changeCount === 1 ? 'change' : 'changes'} in{' '}
                            {selected?.name}
                        </p>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                onClick={() =>
                                    setDraft(selected?.permissions ?? [])
                                }
                            >
                                Discard
                            </Button>
                            <Button onClick={savePermissions}>
                                Save changes
                            </Button>
                        </div>
                    </div>
                </div>
            ) : null}

            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>New role</DialogTitle>
                        <DialogDescription>
                            Create a custom role for this workspace.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-3">
                        <div className="grid gap-2">
                            <Label htmlFor="role-name">Name</Label>
                            <Input
                                id="role-name"
                                value={name}
                                onChange={(event) =>
                                    setName(event.target.value)
                                }
                            />
                            <InputError message={errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="role-description">
                                Description
                            </Label>
                            <Input
                                id="role-description"
                                value={description}
                                onChange={(event) =>
                                    setDescription(event.target.value)
                                }
                            />
                        </div>
                    </div>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setCreateOpen(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            onClick={() =>
                                router.post(
                                    store.url(teamSlug),
                                    { name, description },
                                    {
                                        onError: (formErrors) =>
                                            setErrors(formErrors),
                                        onSuccess: () => setCreateOpen(false),
                                    },
                                )
                            }
                        >
                            Create role
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog open={renameOpen} onOpenChange={setRenameOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Rename role</DialogTitle>
                    </DialogHeader>
                    <div className="grid gap-3">
                        <div className="grid gap-2">
                            <Label htmlFor="rename-role">Name</Label>
                            <Input
                                id="rename-role"
                                value={name}
                                onChange={(event) =>
                                    setName(event.target.value)
                                }
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="rename-description">
                                Description
                            </Label>
                            <Input
                                id="rename-description"
                                value={description}
                                onChange={(event) =>
                                    setDescription(event.target.value)
                                }
                            />
                        </div>
                    </div>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setRenameOpen(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            onClick={() => {
                                if (!selected) {
                                    return;
                                }

                                router.patch(
                                    update.url({
                                        current_team: teamSlug,
                                        role: selected.id,
                                    }),
                                    { name, description },
                                    { onSuccess: () => setRenameOpen(false) },
                                );
                            }}
                        >
                            Save
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Delete {selected?.name}?</DialogTitle>
                        <DialogDescription>
                            {selected && selected.memberCount > 0
                                ? `This role is assigned to ${selected.memberCount} members.`
                                : 'This role will be removed from the workspace.'}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setDeleteOpen(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            disabled={!selected || selected.memberCount > 0}
                            onClick={() => {
                                if (!selected) {
                                    return;
                                }

                                router.delete(
                                    destroy.url({
                                        current_team: teamSlug,
                                        role: selected.id,
                                    }),
                                    { onSuccess: () => setDeleteOpen(false) },
                                );
                            }}
                        >
                            Delete role
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

RolesIndex.layout = (props: { currentTeam?: { slug: string } | null }) => ({
    breadcrumbs: [
        {
            title: 'Roles & Permissions',
            href: props.currentTeam ? index(props.currentTeam.slug) : '/',
        },
    ],
});
