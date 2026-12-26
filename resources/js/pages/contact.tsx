import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/contact';

export default function Contact() {
    return (
        <>
            <Head title="Contact" />

            <div className="mx-auto grid w-full max-w-3xl gap-8">
                <div className="space-y-2">
                    <h1 className="text-3xl font-semibold tracking-tight">
                        Contact
                    </h1>
                    <p className="text-muted-foreground">
                        Send a message to the product team. This public form is
                        separate from workspace support requests.
                    </p>
                </div>

                <Form
                    {...store.form()}
                    className="flex flex-col gap-4 rounded-lg border p-4 sm:p-6"
                    resetOnSuccess
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    maxLength={120}
                                    autoComplete="name"
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    required
                                    maxLength={255}
                                    autoComplete="email"
                                />
                                <InputError message={errors.email} />
                            </div>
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
                                    rows={6}
                                    maxLength={5000}
                                    className="min-h-32 rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                />
                                <InputError message={errors.message} />
                            </div>
                            <div>
                                <Button disabled={processing}>
                                    {processing ? 'Sending...' : 'Send message'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
