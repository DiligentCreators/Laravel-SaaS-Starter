import { Form, Head } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import Heading from '@/components/heading';
import { SettingSwitch } from '@/components/setting-switch';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { moduleIcon } from '@/lib/module-icons';
import { index, update } from '@/routes/platform/modules';

type ModuleCard = {
    key: string;
    label: string;
    description: string;
    locked: boolean;
    enabled: boolean;
    activeWorkspaces: number;
    workspaceCount: number;
};

type Props = {
    modules: ModuleCard[];
    settings: {
        modules: Record<string, boolean>;
    };
};

export default function PlatformModulesIndex({ modules }: Props) {
    const formRef = useRef<HTMLFormElement | null>(null);
    const allowDisableRef = useRef(false);
    const [confirmOpen, setConfirmOpen] = useState(false);

    return (
        <>
            <Head title="Modules" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Modules"
                    description="Turn foundation and optional features on or off for every workspace"
                />

                <Form
                    {...update.form()}
                    className="flex flex-col gap-4"
                    onSubmit={(event) => {
                        formRef.current = event.currentTarget;

                        if (allowDisableRef.current) {
                            allowDisableRef.current = false;

                            return;
                        }

                        const form = event.currentTarget;
                        const disabling = modules.filter((module) => {
                            if (!module.enabled || module.locked) {
                                return false;
                            }

                            const field = form.elements.namedItem(
                                `modules[${module.key}]`,
                            );

                            return (
                                field instanceof HTMLInputElement &&
                                field.value !== '1'
                            );
                        });

                        if (disabling.length > 0) {
                            event.preventDefault();
                            setConfirmOpen(true);
                        }
                    }}
                >
                    {({ processing }) => (
                        <>
                            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                {modules.map((module) => {
                                    const Icon = moduleIcon(module.key);

                                    return (
                                        <article
                                            key={module.key}
                                            className="flex flex-col gap-3 rounded-xl border p-4"
                                        >
                                            <div className="flex items-start gap-3">
                                                <div className="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                                    <Icon className="size-5" />
                                                </div>
                                                <div className="min-w-0 flex-1">
                                                    <h2 className="font-semibold">
                                                        {module.label}
                                                    </h2>
                                                    <p className="font-mono text-[11px] text-muted-foreground">
                                                        {module.key}
                                                    </p>
                                                </div>
                                                <StatusBadge
                                                    status={
                                                        module.enabled
                                                            ? 'enabled'
                                                            : 'disabled'
                                                    }
                                                    label={
                                                        module.enabled
                                                            ? 'Enabled'
                                                            : 'Disabled'
                                                    }
                                                />
                                            </div>
                                            <p className="text-sm text-muted-foreground">
                                                {module.description}
                                            </p>
                                            <p className="text-sm">
                                                Enabled in{' '}
                                                {module.activeWorkspaces}{' '}
                                                {module.activeWorkspaces === 1
                                                    ? 'workspace'
                                                    : 'workspaces'}
                                            </p>
                                            <SettingSwitch
                                                id={`module-${module.key}`}
                                                name={`modules[${module.key}]`}
                                                defaultChecked={module.enabled}
                                                disabled={module.locked}
                                                label="Globally enabled"
                                                description={
                                                    module.locked
                                                        ? 'This module stays on.'
                                                        : 'Turn this module on or off for every workspace.'
                                                }
                                            />
                                        </article>
                                    );
                                })}
                            </div>
                            <div>
                                <Button disabled={processing}>
                                    Save modules
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <ConfirmDialog
                open={confirmOpen}
                onOpenChange={setConfirmOpen}
                title="Disable modules globally?"
                description="Disabled modules stay stored and can be turned back on later. Existing workspace data is kept."
                confirmLabel="Disable modules"
                destructive
                onConfirm={() => {
                    allowDisableRef.current = true;
                    formRef.current?.requestSubmit();
                }}
            />
        </>
    );
}

PlatformModulesIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Modules',
            href: index(),
        },
    ],
});
