import { Head, usePage } from '@inertiajs/react';

export default function Terms() {
    const { name } = usePage().props;

    return (
        <>
            <Head title="Terms of Service" />

            <article className="mx-auto w-full max-w-3xl space-y-6">
                <h1 className="text-3xl font-semibold tracking-tight">
                    Terms of Service
                </h1>
                <p className="text-muted-foreground">
                    These starter terms describe typical use of {name}. Replace
                    this copy with terms that match your product before launch.
                    This text is not legal advice.
                </p>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">The service</h2>
                    <p className="text-sm leading-6 text-muted-foreground">
                        {name} provides a multi-tenant application. You are
                        responsible for the content your team stores and for
                        keeping account credentials secure.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">Acceptable use</h2>
                    <p className="text-sm leading-6 text-muted-foreground">
                        Do not misuse the service, attempt to access another
                        tenant, or interfere with other customers. We may
                        suspend access when these terms are broken.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">Availability</h2>
                    <p className="text-sm leading-6 text-muted-foreground">
                        The foundation is provided as a starting point. Each
                        product team should define uptime, billing, and support
                        commitments for its own customers.
                    </p>
                </section>
            </article>
        </>
    );
}
