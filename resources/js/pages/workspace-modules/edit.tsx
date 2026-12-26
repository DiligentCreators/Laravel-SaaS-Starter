import { Form, Head, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { SettingSwitch } from '@/components/setting-switch';
import { Button } from '@/components/ui/button';
import { moduleIcon } from '@/lib/module-icons';
import { edit, update } from '@/routes/workspace-modules';

type ModuleState = {
    key: string;
    name: string;
    description: string;
    allowedByCentral: boolean;
    enabled: boolean;
    locked: boolean;
};

type Props = {
    modules: ModuleState[];
    canManageModules: boolean;
};

export default function WorkspaceModulesEdit({
    modules,
    canManageModules,
}: Props) {
    const { currentTeam } = usePage().props;
    const teamSlug = currentTeam?.slug ?? '';

    return (
        <>
            <Head title="Workspace modules" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Workspace modules"
                    description="Enable or disable modules for this workspace. Central limits still apply."
                />

                <Form
                    {...update.form(teamSlug)}
                    className="space-y-4 rounded-xl border p-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 md:grid-cols-2">
                                {modules.map((module) => {
                                    const Icon = moduleIcon(module.key);

                                    return (
                                        <article
                                            key={module.key}
                                            className="rounded-xl border p-4"
                                        >
                                            <div className="mb-3 flex items-start gap-3">
                                                <div className="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                                    <Icon className="size-5" />
                                                </div>
                                                <div>
                                                    <h2 className="font-semibold">
                                                        {module.name}
                                                    </h2>
                                                    <p className="font-mono text-[11px] text-muted-foreground">
                                                        {module.key}
                                                    </p>
                                                </div>
                                            </div>
                                            <SettingSwitch
                                                id={`module-${module.key}`}
                                                name={`modules[${module.key}]`}
                                                defaultChecked={module.enabled}
                                                disabled={
                                                    !canManageModules ||
                                                    module.locked
                                                }
                                                label={module.name}
                                                description={`${module.description}${
                                                    module.locked
                                                        ? module.allowedByCentral
                                                            ? ' Locked on.'
                                                            : ' Disabled by Central.'
                                                        : ''
                                                }`}
                                            />
                                        </article>
                                    );
                                })}
                            </div>
                            <InputError message={errors.modules} />
                            {canManageModules ? (
                                <Button disabled={processing}>
                                    Save modules
                                </Button>
                            ) : null}
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

WorkspaceModulesEdit.layout = (props: {
    currentTeam?: { slug: string } | null;
}) => ({
    breadcrumbs: [
        {
            title: 'Workspace modules',
            href: props.currentTeam ? edit(props.currentTeam.slug) : '/',
        },
    ],
});
