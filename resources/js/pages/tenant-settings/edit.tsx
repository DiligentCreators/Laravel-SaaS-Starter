import { Form, Head, router, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, store, verify } from '@/routes/domains';
import { edit, update } from '@/routes/team-settings';

type Option = {
    value: string;
    label: string;
};

type Domain = {
    id: number;
    hostname: string;
    type: string;
    verified: boolean;
    verificationHost: string;
    verificationValue: string;
};

type Props = {
    settings: {
        timezone: string;
        locale: string;
    };
    timezones: string[];
    locales: Option[];
    domainsEnabled: boolean;
    domains: Domain[];
};

export default function TeamSettingsEdit({
    settings,
    timezones,
    locales,
    domainsEnabled,
    domains,
}: Props) {
    const { currentTeam } = usePage().props;
    const teamSlug = currentTeam?.slug ?? '';

    return (
        <>
            <Head title="Team settings" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Team settings"
                    description="Set the timezone and language for this team"
                />

                <Form
                    {...update.form(currentTeam?.slug)}
                    className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="timezone">Timezone</Label>
                                <select
                                    id="timezone"
                                    name="timezone"
                                    defaultValue={settings.timezone}
                                    className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                >
                                    {timezones.map((timezone) => (
                                        <option key={timezone} value={timezone}>
                                            {timezone}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.timezone} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="locale">Language</Label>
                                <select
                                    id="locale"
                                    name="locale"
                                    defaultValue={settings.locale}
                                    className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                >
                                    {locales.map((locale) => (
                                        <option
                                            key={locale.value}
                                            value={locale.value}
                                        >
                                            {locale.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.locale} />
                            </div>

                            <div>
                                <Button disabled={processing}>
                                    Save settings
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                {domainsEnabled && (
                    <div className="flex max-w-xl flex-col gap-4 rounded-lg border p-4">
                        <Heading
                            title="Custom domains"
                            description="Add a hostname, publish the DNS TXT record, then verify ownership"
                        />

                        <Form
                            {...store.form(teamSlug)}
                            className="flex flex-col gap-4"
                            resetOnSuccess
                        >
                            {({ errors, processing }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="hostname">
                                            Hostname
                                        </Label>
                                        <Input
                                            id="hostname"
                                            name="hostname"
                                            placeholder="app.example.com"
                                            required
                                        />
                                        <InputError message={errors.hostname} />
                                    </div>
                                    <div>
                                        <Button disabled={processing}>
                                            Add domain
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>

                        <div className="space-y-3">
                            {domains.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No custom domains have been added yet.
                                </p>
                            ) : (
                                domains.map((domain) => (
                                    <div
                                        key={domain.id}
                                        className="space-y-2 rounded-lg border p-3"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <div>
                                                <p className="font-medium">
                                                    {domain.hostname}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {domain.verified
                                                        ? 'Verified'
                                                        : 'Pending verification'}
                                                </p>
                                            </div>
                                            <div className="flex gap-2">
                                                {!domain.verified && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            router.post(
                                                                verify.url([
                                                                    teamSlug,
                                                                    domain.id,
                                                                ]),
                                                            )
                                                        }
                                                    >
                                                        Verify
                                                    </Button>
                                                )}
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.delete(
                                                            destroy.url([
                                                                teamSlug,
                                                                domain.id,
                                                            ]),
                                                        )
                                                    }
                                                >
                                                    Remove
                                                </Button>
                                            </div>
                                        </div>
                                        {!domain.verified && (
                                            <p className="text-sm text-muted-foreground">
                                                Create a TXT record at{' '}
                                                {domain.verificationHost} with
                                                value {domain.verificationValue}
                                            </p>
                                        )}
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

TeamSettingsEdit.layout = {
    breadcrumbs: [
        {
            title: 'Team settings',
            href: edit(),
        },
    ],
};
