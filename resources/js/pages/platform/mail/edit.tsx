import { Form, Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { MailerCards } from '@/components/mailer-cards';
import { SettingSwitch } from '@/components/setting-switch';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, override, test, update } from '@/routes/platform/mail';

type Option = {
    value: string;
    label: string;
};

type Settings = {
    mailer: string;
    delivery: string;
    from_address: string;
    from_name: string;
    smtp_host: string | null;
    smtp_port: number | null;
    smtp_username: string | null;
    smtp_scheme: string | null;
    smtp_password_configured: boolean;
    postmark_token_configured: boolean;
    postmark_message_stream: string | null;
    mailgun_domain: string | null;
    mailgun_region: string;
    mailgun_username: string | null;
    mailgun_secret_configured: boolean;
    ses_key_configured: boolean;
    ses_secret_configured: boolean;
    ses_region: string;
};

type Props = {
    settings: Settings;
    mailers: Option[];
    deliveries: Option[];
    allow_workspace_mail_override?: boolean;
    embedded?: boolean;
};

export default function PlatformMailEdit({
    settings,
    mailers,
    deliveries,
    allow_workspace_mail_override = false,
    embedded = false,
}: Props) {
    const { auth } = usePage().props;
    const [mailer, setMailer] = useState(settings.mailer);

    return (
        <>
            {embedded ? null : <Head title="Mail settings" />}

            <div
                className={
                    embedded
                        ? 'flex flex-col gap-6'
                        : 'flex h-full flex-1 flex-col gap-6 p-4'
                }
            >
                {embedded ? null : (
                    <Heading
                        title="Mail settings"
                        description="Choose Postmark, Mailgun, Amazon SES, SMTP, or log delivery, then decide whether mail is queued or sent on request"
                    />
                )}

                <Form
                    {...override.form()}
                    className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                >
                    {({ processing }) => (
                        <>
                            <Heading
                                title="Workspace mail override"
                                description="When this is off, every workspace keeps using the platform mail provider."
                            />
                            <SettingSwitch
                                id="allow_workspace_mail_override"
                                name="allow_workspace_mail_override"
                                defaultChecked={allow_workspace_mail_override}
                                label="Allow per-workspace mail providers"
                                description="Workspaces can choose a custom provider only while this is on."
                            />
                            <div>
                                <Button disabled={processing} variant="outline">
                                    Save override setting
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <Form
                    {...update.form()}
                    className="flex max-w-xl flex-col gap-6 rounded-lg border p-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <section className="flex flex-col gap-4">
                                <Heading
                                    title="Driver and delivery"
                                    description="Choose log, SMTP, Postmark, Mailgun, or Amazon SES, then queue or send on request"
                                />
                                <div className="grid gap-2">
                                    <Label>Mail provider</Label>
                                    <MailerCards
                                        value={mailer}
                                        onChange={setMailer}
                                        options={mailers}
                                    />
                                    <InputError message={errors.mailer} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="delivery">Delivery</Label>
                                    <select
                                        id="delivery"
                                        name="delivery"
                                        defaultValue={settings.delivery}
                                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                    >
                                        {deliveries.map((option) => (
                                            <option
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </option>
                                        ))}
                                    </select>
                                    <p className="text-sm text-muted-foreground">
                                        Queue sends mail in the background. On
                                        request sends mail during the current
                                        request.
                                    </p>
                                    <InputError message={errors.delivery} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="from_address">
                                        From address
                                    </Label>
                                    <Input
                                        id="from_address"
                                        name="from_address"
                                        type="email"
                                        defaultValue={settings.from_address}
                                        required
                                    />
                                    <InputError message={errors.from_address} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="from_name">From name</Label>
                                    <Input
                                        id="from_name"
                                        name="from_name"
                                        defaultValue={settings.from_name}
                                        required
                                    />
                                    <InputError message={errors.from_name} />
                                </div>
                            </section>

                            {mailer === 'smtp' && (
                                <section className="flex flex-col gap-4">
                                    <Heading
                                        title="SMTP"
                                        description="Host, port, and credentials for a custom SMTP server"
                                    />
                                    <div className="grid gap-2">
                                        <Label htmlFor="smtp_host">
                                            SMTP host
                                        </Label>
                                        <Input
                                            id="smtp_host"
                                            name="smtp_host"
                                            defaultValue={
                                                settings.smtp_host ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.smtp_host}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="smtp_port">
                                            SMTP port
                                        </Label>
                                        <Input
                                            id="smtp_port"
                                            name="smtp_port"
                                            type="number"
                                            defaultValue={
                                                settings.smtp_port ?? 587
                                            }
                                        />
                                        <InputError
                                            message={errors.smtp_port}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="smtp_username">
                                            SMTP username
                                        </Label>
                                        <Input
                                            id="smtp_username"
                                            name="smtp_username"
                                            defaultValue={
                                                settings.smtp_username ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.smtp_username}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="smtp_password">
                                            SMTP password
                                        </Label>
                                        <Input
                                            id="smtp_password"
                                            name="smtp_password"
                                            type="password"
                                            placeholder={
                                                settings.smtp_password_configured
                                                    ? 'Leave blank to keep the saved password'
                                                    : 'SMTP password'
                                            }
                                        />
                                        <InputError
                                            message={errors.smtp_password}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="smtp_scheme">
                                            SMTP scheme
                                        </Label>
                                        <select
                                            id="smtp_scheme"
                                            name="smtp_scheme"
                                            defaultValue={
                                                settings.smtp_scheme ?? 'smtp'
                                            }
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                        >
                                            <option value="smtp">SMTP</option>
                                            <option value="smtps">SMTPS</option>
                                        </select>
                                        <InputError
                                            message={errors.smtp_scheme}
                                        />
                                    </div>
                                </section>
                            )}

                            {mailer === 'postmark' && (
                                <section className="flex flex-col gap-4">
                                    <Heading
                                        title="Postmark"
                                        description="Server token and optional message stream"
                                    />
                                    <div className="grid gap-2">
                                        <Label htmlFor="postmark_token">
                                            Postmark server token
                                        </Label>
                                        <Input
                                            id="postmark_token"
                                            name="postmark_token"
                                            type="password"
                                            placeholder={
                                                settings.postmark_token_configured
                                                    ? 'Leave blank to keep the saved token'
                                                    : 'Postmark server token'
                                            }
                                        />
                                        <InputError
                                            message={errors.postmark_token}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="postmark_message_stream">
                                            Message stream
                                        </Label>
                                        <Input
                                            id="postmark_message_stream"
                                            name="postmark_message_stream"
                                            defaultValue={
                                                settings.postmark_message_stream ??
                                                ''
                                            }
                                            placeholder="outbound"
                                        />
                                        <InputError
                                            message={
                                                errors.postmark_message_stream
                                            }
                                        />
                                    </div>
                                </section>
                            )}

                            {mailer === 'ses' && (
                                <section className="flex flex-col gap-4">
                                    <Heading
                                        title="Amazon SES"
                                        description="Access key ID, secret access key, and region"
                                    />
                                    <div className="grid gap-2">
                                        <Label htmlFor="ses_key">
                                            Access key ID
                                        </Label>
                                        <Input
                                            id="ses_key"
                                            name="ses_key"
                                            type="password"
                                            placeholder={
                                                settings.ses_key_configured
                                                    ? 'Leave blank to keep the saved access key'
                                                    : 'Amazon SES access key ID'
                                            }
                                        />
                                        <InputError message={errors.ses_key} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="ses_secret">
                                            Secret access key
                                        </Label>
                                        <Input
                                            id="ses_secret"
                                            name="ses_secret"
                                            type="password"
                                            placeholder={
                                                settings.ses_secret_configured
                                                    ? 'Leave blank to keep the saved secret'
                                                    : 'Amazon SES secret access key'
                                            }
                                        />
                                        <InputError
                                            message={errors.ses_secret}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="ses_region">
                                            Region
                                        </Label>
                                        <Input
                                            id="ses_region"
                                            name="ses_region"
                                            defaultValue={settings.ses_region}
                                            placeholder="us-east-1"
                                        />
                                        <InputError
                                            message={errors.ses_region}
                                        />
                                    </div>
                                </section>
                            )}

                            {mailer === 'mailgun' && (
                                <section className="flex flex-col gap-4">
                                    <Heading
                                        title="Mailgun"
                                        description="Domain, region, SMTP username, and password"
                                    />
                                    <div className="grid gap-2">
                                        <Label htmlFor="mailgun_domain">
                                            Mailgun domain
                                        </Label>
                                        <Input
                                            id="mailgun_domain"
                                            name="mailgun_domain"
                                            defaultValue={
                                                settings.mailgun_domain ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.mailgun_domain}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="mailgun_region">
                                            Mailgun region
                                        </Label>
                                        <select
                                            id="mailgun_region"
                                            name="mailgun_region"
                                            defaultValue={
                                                settings.mailgun_region
                                            }
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                        >
                                            <option value="us">
                                                United States
                                            </option>
                                            <option value="eu">Europe</option>
                                        </select>
                                        <InputError
                                            message={errors.mailgun_region}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="mailgun_username">
                                            Mailgun SMTP username
                                        </Label>
                                        <Input
                                            id="mailgun_username"
                                            name="mailgun_username"
                                            defaultValue={
                                                settings.mailgun_username ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.mailgun_username}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="mailgun_secret">
                                            Mailgun SMTP password
                                        </Label>
                                        <Input
                                            id="mailgun_secret"
                                            name="mailgun_secret"
                                            type="password"
                                            placeholder={
                                                settings.mailgun_secret_configured
                                                    ? 'Leave blank to keep the saved password'
                                                    : 'Mailgun SMTP password'
                                            }
                                        />
                                        <InputError
                                            message={errors.mailgun_secret}
                                        />
                                    </div>
                                </section>
                            )}

                            <div>
                                <Button disabled={processing}>
                                    Save mail settings
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <Form
                    {...test.form()}
                    className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <Heading
                                title="Send a test email"
                                description="The test message uses the saved driver and is written to the email log"
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="recipient">Recipient</Label>
                                <Input
                                    id="recipient"
                                    name="recipient"
                                    type="email"
                                    defaultValue={auth.user?.email ?? ''}
                                    required
                                />
                                <InputError message={errors.recipient} />
                            </div>
                            <div>
                                <Button disabled={processing} variant="outline">
                                    Send test email
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

PlatformMailEdit.layout = () => ({
    breadcrumbs: [
        {
            title: 'Mail settings',
            href: edit(),
        },
    ],
});
