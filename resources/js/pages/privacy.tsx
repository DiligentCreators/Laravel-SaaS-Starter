import { Head, usePage } from '@inertiajs/react';

export default function Privacy() {
    const { name } = usePage().props;

    return (
        <>
            <Head title="Privacy Policy" />

            <article className="mx-auto w-full max-w-3xl space-y-6">
                <h1 className="text-3xl font-semibold tracking-tight">
                    Privacy Policy
                </h1>
                <p className="text-sm text-muted-foreground">
                    Last updated 26 December 2026
                </p>
                <p className="leading-7 text-muted-foreground">
                    This policy explains how {name} handles personal information
                    when you visit the public site, create an account, or use a
                    workspace. If you operate this product for your own
                    customers, publish a policy that matches your legal entity
                    and hosting setup.
                </p>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">
                        Information we collect
                    </h2>
                    <p className="leading-7 text-muted-foreground">
                        We collect account details such as name and email,
                        workspace membership and role information, content your
                        team stores in the product, messages sent through the
                        contact form, and technical logs needed to keep the
                        service secure. Payment card data is handled by the
                        configured billing provider and is not stored in this
                        application.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">
                        How we use information
                    </h2>
                    <p className="leading-7 text-muted-foreground">
                        We use this information to operate accounts and
                        workspaces, send service email, provide support, prevent
                        abuse, and meet legal obligations. We do not sell
                        personal data.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">Sharing</h2>
                    <p className="leading-7 text-muted-foreground">
                        We share information with infrastructure providers that
                        host the application, deliver email, or process
                        payments, and only as needed to run the service.
                        Workspace members can see content that their role allows
                        inside that workspace.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">
                        Retention and security
                    </h2>
                    <p className="leading-7 text-muted-foreground">
                        We keep account and workspace records while the service
                        is in use and for a reasonable period afterward for
                        backups, billing, and dispute handling. Access is
                        limited by authentication, workspace membership, and
                        platform admin controls.
                    </p>
                </section>
                <section className="space-y-2">
                    <h2 className="text-lg font-medium">Your choices</h2>
                    <p className="leading-7 text-muted-foreground">
                        You can update profile details from account settings.
                        Workspace owners can manage members. To ask about
                        access, correction, or deletion, contact the product
                        team through the contact page.
                    </p>
                </section>
            </article>
        </>
    );
}
