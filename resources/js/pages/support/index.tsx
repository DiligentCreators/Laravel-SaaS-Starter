import { Form, Head, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store } from '@/routes/support';

type SupportRequest = {
    id: number;
    subject: string;
    message: string;
    author: string;
    createdAt: string | null;
};

type Props = {
    requests: SupportRequest[];
};

export default function SupportIndex({ requests }: Props) {
    const { currentTeam } = usePage().props;
    const teamSlug = currentTeam?.slug ?? '';

    return (
        <>
            <Head title="Support" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Support"
                    description="Send a request to the product support team"
                />

                <Form
                    {...store.form(teamSlug)}
                    className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                    resetOnSuccess
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="subject">Subject</Label>
                                <Input
                                    id="subject"
                                    name="subject"
                                    required
                                    maxLength={120}
                                />
                                <InputError message={errors.subject} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="message">Message</Label>
                                <textarea
                                    id="message"
                                    name="message"
                                    required
                                    rows={5}
                                    className="min-h-28 rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                />
                                <InputError message={errors.message} />
                            </div>
                            <div>
                                <Button disabled={processing}>
                                    Send request
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <div className="space-y-3">
                    {requests.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No support requests have been sent yet.
                        </p>
                    ) : (
                        requests.map((supportRequest) => (
                            <div
                                key={supportRequest.id}
                                className="rounded-lg border p-4"
                            >
                                <p className="font-medium">
                                    {supportRequest.subject}
                                </p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {supportRequest.message}
                                </p>
                                <p className="mt-2 text-xs text-muted-foreground">
                                    {supportRequest.author}
                                </p>
                            </div>
                        ))
                    )}
                </div>
            </div>
        </>
    );
}

SupportIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Support',
            href: index(),
        },
    ],
});
