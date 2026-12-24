import { Head, usePage } from '@inertiajs/react';

export default function Privacy() {
    const { name, product } = usePage().props;

    return (
        <>
            <Head title="Privacy Policy" />

            <article className="mx-auto w-full max-w-3xl space-y-6">
                <h1 className="text-3xl font-semibold tracking-tight">
                    Privacy Policy
                </h1>
                <p className="text-muted-foreground">
                    This starter policy describes how {name} handles information
                    in a typical installation. Replace this copy before you
                    launch a public product.
                </p>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">What we collect</h2>
                    <p className="text-sm leading-6 text-muted-foreground">
                        Account details such as name and email, tenant records
                        created by your team, and messages sent through the
                        contact form. Payment data is handled by the configured
                        billing provider.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">How we use it</h2>
                    <p className="text-sm leading-6 text-muted-foreground">
                        We use this information to operate the service, support
                        tenants, and respond to contact requests. We do not sell
                        personal data.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">Contact</h2>
                    <p className="text-sm leading-6 text-muted-foreground">
                        Questions about this placeholder policy can be sent
                        through the contact page. {product.vendor} maintains
                        this foundation; each product team should publish its
                        own policy.
                    </p>
                </section>
            </article>
        </>
    );
}
