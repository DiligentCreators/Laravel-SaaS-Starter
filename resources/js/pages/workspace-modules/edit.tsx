import { Form, Head, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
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
                            {modules.map((module) => (
                                <label
                                    key={module.key}
                                    className="flex items-start gap-3 rounded-lg border p-3"
                                >
                                    <input
                                        type="checkbox"
                                        name={`modules[${module.key}]`}
                                        value="1"
                                        defaultChecked={module.enabled}
                                        disabled={
                                            !canManageModules || module.locked
                                        }
                                        className="mt-1"
                                    />
                                    <span>
                                        <span className="font-medium">
                                            {module.name}
                                        </span>
                                        <span className="block text-sm text-muted-foreground">
                                            {module.description}
                                            {module.locked
                                                ? module.allowedByCentral
                                                    ? ' Locked on.'
                                                    : ' Disabled by Central.'
                                                : ''}
                                        </span>
                                    </span>
                                </label>
                            ))}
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
