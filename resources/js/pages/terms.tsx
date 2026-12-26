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
                <p className="text-sm text-muted-foreground">
                    Last updated 26 December 2026
                </p>
                <p className="leading-7 text-muted-foreground">
                    These terms describe typical use of {name}. They are a
                    starting point for a SaaS product. If you launch this
                    application for customers, replace them with terms that
                    match your company, pricing, and jurisdiction. This text is
                    not legal advice.
                </p>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">The service</h2>
                    <p className="leading-7 text-muted-foreground">
                        {name} provides a multi-workspace application. You are
                        responsible for the content your team stores, for the
                        people you invite, and for keeping account credentials
                        secure.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">
                        Accounts and workspaces
                    </h2>
                    <p className="leading-7 text-muted-foreground">
                        You must provide accurate account information. Workspace
                        owners control membership and roles for their workspace.
                        Platform administrators operate Central and do not
                        receive workspace membership unless they also join that
                        workspace.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">Acceptable use</h2>
                    <p className="leading-7 text-muted-foreground">
                        Do not misuse the service, attempt to access another
                        workspace, probe the platform without authorization, or
                        interfere with other customers. We may suspend access
                        when these terms are broken.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">Billing</h2>
                    <p className="leading-7 text-muted-foreground">
                        Paid plans, if offered, are billed through the
                        configured payment provider. Fees, taxes, and renewal
                        terms are shown at checkout or in workspace billing.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">Availability</h2>
                    <p className="leading-7 text-muted-foreground">
                        We aim to keep the service available, but we do not
                        promise uninterrupted access. Features may change as the
                        product evolves. Each operator should define uptime and
                        support commitments for its own customers.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">Contact</h2>
                    <p className="leading-7 text-muted-foreground">
                        Questions about these terms can be sent through the
                        contact page.
                    </p>
                </section>
            </article>
        </>
    );
}
