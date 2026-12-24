import { Head, Link, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { contact, dashboard, login, register } from '@/routes';

export default function Welcome() {
    const { auth, currentTeam, name } = usePage().props;
    const dashboardUrl = currentTeam ? dashboard(currentTeam.slug) : '/';

    return (
        <>
            <Head title="Welcome" />

            <section className="grid gap-10 lg:grid-cols-[1.2fr_0.8fr] lg:items-center">
                <div className="space-y-6">
                    <p className="text-sm font-medium text-muted-foreground">
                        Reusable SaaS foundation
                    </p>
                    <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                        {name} gives every product a tenant-ready starting
                        point.
                    </h1>
                    <p className="max-w-2xl text-base text-muted-foreground sm:text-lg">
                        Teams, billing, files, audit logs, and Central
                        administration are already wired. Turn modules on or
                        off, then add the product features that make this app
                        yours.
                    </p>
                    <div className="flex flex-wrap gap-3">
                        {auth.user ? (
                            <Button asChild>
                                <Link href={dashboardUrl}>Open dashboard</Link>
                            </Button>
                        ) : (
                            <>
                                <Button asChild>
                                    <Link href={register()}>
                                        Create account
                                    </Link>
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={login()}>Log in</Link>
                                </Button>
                            </>
                        )}
                        <Button variant="ghost" asChild>
                            <Link href={contact()}>Contact</Link>
                        </Button>
                    </div>
                </div>

                <div className="grid gap-4">
                    {[
                        {
                            title: 'Tenancy stays isolated',
                            body: 'Each team is a tenant. Shared infrastructure does not mean shared data.',
                        },
                        {
                            title: 'Configure from Central',
                            body: 'Mail, billing, modules, and push settings live in the platform UI, with environment values as fallback.',
                        },
                        {
                            title: 'Keep the starter kit intact',
                            body: 'Authentication, teams, and settings stay on the official Laravel React foundation.',
                        },
                    ].map((item) => (
                        <div
                            key={item.title}
                            className="rounded-lg border bg-card p-5"
                        >
                            <h2 className="font-medium">{item.title}</h2>
                            <p className="mt-2 text-sm text-muted-foreground">
                                {item.body}
                            </p>
                        </div>
                    ))}
                </div>
            </section>
        </>
    );
}
