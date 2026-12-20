import { Form, Head, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { edit, update } from '@/routes/team-settings';

type Option = {
    value: string;
    label: string;
};

type Props = {
    settings: {
        timezone: string;
        locale: string;
    };
    timezones: string[];
    locales: Option[];
};

export default function TeamSettingsEdit({
    settings,
    timezones,
    locales,
}: Props) {
    const { currentTeam } = usePage().props;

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
