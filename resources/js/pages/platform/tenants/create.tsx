import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index, store } from '@/routes/platform/tenants';

export default function PlatformTenantsCreate() {
    const [ownerMode, setOwnerMode] = useState<'new' | 'existing'>('new');

    return (
        <>
            <Head title="Create workspace" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Create workspace"
                    description="Create a workspace and assign an owner without joining that workspace yourself"
                />

                <Form
                    {...store.form()}
                    className="flex max-w-xl flex-col gap-6 rounded-lg border p-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Workspace name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    data-test="tenant-name-input"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="slug">Slug</Label>
                                <Input
                                    id="slug"
                                    name="slug"
                                    placeholder="Generated from the name if left blank"
                                    data-test="tenant-slug-input"
                                />
                                <InputError message={errors.slug} />
                            </div>

                            <fieldset className="grid gap-3">
                                <legend className="text-sm font-medium">
                                    Owner
                                </legend>
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="radio"
                                        name="owner_mode"
                                        value="new"
                                        checked={ownerMode === 'new'}
                                        onChange={() => setOwnerMode('new')}
                                    />
                                    Create a new owner
                                </label>
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="radio"
                                        name="owner_mode"
                                        value="existing"
                                        checked={ownerMode === 'existing'}
                                        onChange={() =>
                                            setOwnerMode('existing')
                                        }
                                    />
                                    Link an existing user
                                </label>
                                <InputError message={errors.owner_mode} />
                            </fieldset>

                            {ownerMode === 'new' ? (
                                <div className="grid gap-2">
                                    <Label htmlFor="owner_name">
                                        Owner name
                                    </Label>
                                    <Input
                                        id="owner_name"
                                        name="owner_name"
                                        required
                                        data-test="owner-name-input"
                                    />
                                    <InputError message={errors.owner_name} />
                                </div>
                            ) : null}

                            <div className="grid gap-2">
                                <Label htmlFor="owner_email">Owner email</Label>
                                <Input
                                    id="owner_email"
                                    type="email"
                                    name="owner_email"
                                    required
                                    data-test="owner-email-input"
                                />
                                <InputError message={errors.owner_email} />
                            </div>

                            {ownerMode === 'new' ? (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="owner_password">
                                            Owner password
                                        </Label>
                                        <Input
                                            id="owner_password"
                                            type="password"
                                            name="owner_password"
                                            required
                                            autoComplete="new-password"
                                            data-test="owner-password-input"
                                        />
                                        <InputError
                                            message={errors.owner_password}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="owner_password_confirmation">
                                            Confirm owner password
                                        </Label>
                                        <Input
                                            id="owner_password_confirmation"
                                            type="password"
                                            name="owner_password_confirmation"
                                            required
                                            autoComplete="new-password"
                                        />
                                    </div>
                                </>
                            ) : null}

                            <label className="flex items-start gap-3 rounded-md border p-3">
                                <input
                                    type="hidden"
                                    name="send_welcome"
                                    value="0"
                                />
                                <input
                                    id="send_welcome"
                                    type="checkbox"
                                    name="send_welcome"
                                    value="1"
                                    className="mt-1"
                                />
                                <span>
                                    <span className="font-medium">
                                        Send a welcome email
                                    </span>
                                    <span className="mt-1 block text-sm text-muted-foreground">
                                        The email never includes a password. New
                                        owners can sign in or use password
                                        reset.
                                    </span>
                                </span>
                            </label>

                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    data-test="create-tenant-button"
                                >
                                    Create workspace
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Cancel</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

PlatformTenantsCreate.layout = () => ({
    breadcrumbs: [
        {
            title: 'Workspaces',
            href: index(),
        },
        {
            title: 'Create workspace',
            href: create(),
        },
    ],
});
