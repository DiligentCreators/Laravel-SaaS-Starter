import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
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
                    className="flex max-w-3xl flex-col gap-4"
                >
                    {({ processing }) => (
                        <>
                            <div className="grid gap-3">
                                {modules.map((module) => (
                                    <label
                                        key={module.key}
                                        className="flex items-start gap-3 rounded-lg border p-4"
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
                                        <span className="flex-1">
                                            <span className="flex flex-wrap items-center gap-2">
                                                <span className="font-medium">
                                                    {module.label}
                                                </span>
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
                                            </span>
                                            <span className="mt-1 block text-sm text-muted-foreground">
                                                {module.description}
                                            </span>
                                            <span className="mt-1 block font-mono text-xs text-muted-foreground">
                                                {module.key}
                                                {' · '}
                                                {
                                                    module.activeWorkspaces
                                                } of{' '}
                                                {module.workspaceCount}{' '}
                                                workspaces active
                                            </span>
                                        </span>
                                    </label>
                                ))}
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
        </>
    );
}

PlatformModulesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Modules',
            href: index(),
        },
    ],
};
