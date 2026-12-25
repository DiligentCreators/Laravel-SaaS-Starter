import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { WebPushOptIn } from '@/components/web-push-opt-in';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, keys, test, update } from '@/routes/platform/web-push';

type Settings = {
    enabled: boolean;
    vapid_public_key: string | null;
    vapid_private_key_configured: boolean;
    vapid_subject: string | null;
};

type Props = {
    settings: Settings;
    embedded?: boolean;
};

export default function PlatformWebPushEdit({
    settings,
    embedded = false,
}: Props) {
    return (
        <>
            {embedded ? null : <Head title="Web Push settings" />}

            <div
                className={
                    embedded
                        ? 'flex flex-col gap-6'
                        : 'flex h-full flex-1 flex-col gap-6 p-4'
                }
            >
                {embedded ? null : (
                    <Heading
                        title="Web Push settings"
                        description="Enable browser notifications, store encrypted VAPID keys, and send a test push without editing .env"
                    />
                )}

                <Form
                    {...update.form()}
                    className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <section className="flex flex-col gap-4">
                                <Heading
                                    title="Delivery"
                                    description="Turn Web Push on only after VAPID keys and a subject are saved"
                                />
                                <label className="flex items-start gap-3 rounded-md border p-3">
                                    <input
                                        type="hidden"
                                        name="enabled"
                                        value="0"
                                    />
                                    <input
                                        id="enabled"
                                        type="checkbox"
                                        name="enabled"
                                        value="1"
                                        defaultChecked={settings.enabled}
                                        className="mt-1"
                                    />
                                    <span>
                                        <span className="font-medium">
                                            Enable Web Push
                                        </span>
                                        <span className="block text-sm text-muted-foreground">
                                            Disabled Web Push fails closed. The
                                            rest of the app keeps working.
                                        </span>
                                    </span>
                                </label>
                                <InputError message={errors.enabled} />
                            </section>

                            <section className="flex flex-col gap-4">
                                <Heading
                                    title="VAPID"
                                    description="The public key is shared with browsers. The private key stays write-only."
                                />
                                <div className="grid gap-2">
                                    <Label htmlFor="vapid_public_key">
                                        VAPID public key
                                    </Label>
                                    <Input
                                        id="vapid_public_key"
                                        name="vapid_public_key"
                                        defaultValue={
                                            settings.vapid_public_key ?? ''
                                        }
                                    />
                                    <InputError
                                        message={errors.vapid_public_key}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="vapid_private_key">
                                        VAPID private key
                                    </Label>
                                    <Input
                                        id="vapid_private_key"
                                        name="vapid_private_key"
                                        type="password"
                                        autoComplete="new-password"
                                        placeholder={
                                            settings.vapid_private_key_configured
                                                ? 'Leave blank to keep the saved private key'
                                                : 'VAPID private key'
                                        }
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        {settings.vapid_private_key_configured
                                            ? 'A private key is configured.'
                                            : 'No private key is configured.'}
                                    </p>
                                    <InputError
                                        message={errors.vapid_private_key}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="vapid_subject">
                                        VAPID subject
                                    </Label>
                                    <Input
                                        id="vapid_subject"
                                        name="vapid_subject"
                                        defaultValue={
                                            settings.vapid_subject ?? ''
                                        }
                                        placeholder="mailto:ops@example.com"
                                    />
                                    <InputError
                                        message={errors.vapid_subject}
                                    />
                                </div>
                            </section>

                            <div>
                                <Button disabled={processing}>
                                    Save Web Push settings
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <Form
                    {...keys.form()}
                    className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                >
                    {({ processing }) => (
                        <>
                            <Heading
                                title="Generate VAPID keys"
                                description="Creates a new key pair, stores the private key encrypted, and never writes .env"
                            />
                            <div>
                                <Button disabled={processing} variant="outline">
                                    Generate VAPID keys
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <div className="flex max-w-xl flex-col gap-4 rounded-lg border p-4">
                    <Heading
                        title="Browser subscription"
                        description="Subscribe this browser before sending a test notification"
                    />
                    <WebPushOptIn />
                </div>

                <Form
                    {...test.form()}
                    className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                >
                    {({ processing }) => (
                        <>
                            <Heading
                                title="Send a test push"
                                description="Sends a notification to the signed-in platform admin if this account has a subscription"
                            />
                            <div>
                                <Button disabled={processing} variant="outline">
                                    Send test push
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

PlatformWebPushEdit.layout = {
    breadcrumbs: [
        {
            title: 'Web Push settings',
            href: edit(),
        },
    ],
};
