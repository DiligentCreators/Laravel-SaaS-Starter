import { Head, Link, usePage } from '@inertiajs/react';
import { Building2, Layers, Mail, Palette, Shield } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { contact, dashboard, login, register } from '@/routes';
import { overview as platformIndex } from '@/routes/platform';

const features = [
    {
        title: 'Multi-workspace tenancy',
        body: 'Each workspace keeps its own members, modules, and data. Path, prefixed path, subdomain, and custom domain routing stay available.',
        icon: Building2,
    },
    {
        title: 'Modular features',
        body: 'Turn billing, files, audit, support, and the rest of the catalog on or off from Central, then enable them per workspace.',
        icon: Layers,
    },
    {
        title: 'Visual roles and permissions',
        body: 'Owners and admins grant View, Create, Edit, and Delete access with human labels. Protected roles stay locked.',
        icon: Shield,
    },
    {
        title: 'Mail with logs',
        body: 'Configure the platform mail provider, send a test message, and review Central and workspace email logs separately.',
        icon: Mail,
    },
    {
        title: 'Cascading themes and branding',
        body: 'Set the global theme, logos, and favicon in Central. Workspaces can inherit that look or upload their own branding.',
        icon: Palette,
    },
];

const steps = [
    {
        title: 'Create a workspace',
        body: 'Register, open a workspace, and invite the people who should work in it.',
    },
    {
        title: 'Choose modules and access',
        body: 'Enable the features that workspace needs, then set roles so each person sees the right screens.',
    },
    {
        title: 'Configure from Central',
        body: 'Platform admins manage workspaces, mail, billing, themes, and branding without joining a workspace.',
    },
];

export default function Welcome() {
    const { auth, currentTeam, isPlatformAdmin, name } = usePage().props;
    const dashboardUrl = currentTeam
        ? dashboard(currentTeam.slug)
        : isPlatformAdmin
          ? platformIndex()
          : '/';

    return (
        <>
            <Head title="Welcome" />

            <section className="grid gap-10 lg:grid-cols-[1.15fr_0.85fr] lg:items-center">
                <div className="space-y-6">
                    <p className="text-sm font-medium text-primary">
                        Multi-workspace SaaS starter
                    </p>
                    <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                        Launch {name} with workspaces, modules, and Central
                        administration already in place.
                    </h1>
                    <p className="max-w-2xl text-base text-muted-foreground sm:text-lg">
                        Give every customer a workspace, turn product features
                        on from a catalog, and keep platform operations separate
                        from day-to-day workspace work.
                    </p>
                    <div className="flex flex-wrap gap-3">
                        {auth.user ? (
                            <Button asChild>
                                <Link href={dashboardUrl}>Open dashboard</Link>
                            </Button>
                        ) : (
                            <>
                                <Button asChild>
                                    <Link href={register()}>Get started</Link>
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={login()}>Sign in</Link>
                                </Button>
                            </>
                        )}
                        <Button variant="ghost" asChild>
                            <Link href={contact()}>Contact</Link>
                        </Button>
                    </div>
                </div>

                <div className="rounded-xl border bg-card p-5">
                    <div className="mb-4 flex items-center justify-between text-sm">
                        <span className="font-medium">Workspace preview</span>
                        <span className="rounded-full bg-primary-soft px-2 py-0.5 text-xs font-medium text-primary-soft-text">
                            Active
                        </span>
                    </div>
                    <div className="grid gap-3 sm:grid-cols-2">
                        {['Members', 'Modules', 'Emails', 'Invites'].map(
                            (label) => (
                                <div
                                    key={label}
                                    className="rounded-lg border bg-background p-3"
                                >
                                    <div className="text-xs text-muted-foreground">
                                        {label}
                                    </div>
                                    <div className="mt-2 text-2xl font-semibold tabular-nums">
                                        12
                                    </div>
                                </div>
                            ),
                        )}
                    </div>
                    <p className="mt-4 text-sm text-muted-foreground">
                        Central stays on its own prefix. Workspace owners manage
                        team, roles, mail, and branding from workspace settings.
                    </p>
                </div>
            </section>

            <section id="features" className="mt-16 space-y-6">
                <div className="max-w-2xl space-y-2">
                    <h2 className="text-2xl font-semibold tracking-tight">
                        Built for a real SaaS product
                    </h2>
                    <p className="text-muted-foreground">
                        The foundation includes the screens a platform team
                        needs on day one. Add your own modules without replacing
                        tenancy, permissions, or mail isolation.
                    </p>
                </div>
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {features.map((feature) => (
                        <article
                            key={feature.title}
                            className="rounded-xl border bg-card p-5"
                        >
                            <feature.icon className="size-5 text-primary" />
                            <h3 className="mt-3 font-medium">
                                {feature.title}
                            </h3>
                            <p className="mt-2 text-sm text-muted-foreground">
                                {feature.body}
                            </p>
                        </article>
                    ))}
                </div>
            </section>

            <section id="how-it-works" className="mt-16 space-y-6">
                <h2 className="text-2xl font-semibold tracking-tight">
                    How it works
                </h2>
                <ol className="grid gap-4 md:grid-cols-3">
                    {steps.map((step, index) => (
                        <li
                            key={step.title}
                            className="rounded-xl border bg-card p-5"
                        >
                            <div className="text-sm font-medium text-primary">
                                Step {index + 1}
                            </div>
                            <h3 className="mt-2 font-medium">{step.title}</h3>
                            <p className="mt-2 text-sm text-muted-foreground">
                                {step.body}
                            </p>
                        </li>
                    ))}
                </ol>
            </section>

            <section className="mt-16 rounded-xl border bg-card px-6 py-10 text-center">
                <h2 className="text-2xl font-semibold tracking-tight">
                    Ready to open a workspace?
                </h2>
                <p className="mx-auto mt-2 max-w-xl text-muted-foreground">
                    Create an account, invite your team, and keep platform
                    settings in Central.
                </p>
                <div className="mt-6 flex flex-wrap justify-center gap-3">
                    {auth.user ? (
                        <Button asChild>
                            <Link href={dashboardUrl}>Open dashboard</Link>
                        </Button>
                    ) : (
                        <Button asChild>
                            <Link href={register()}>Get started</Link>
                        </Button>
                    )}
                    <Button variant="outline" asChild>
                        <Link href={contact()}>Talk to us</Link>
                    </Button>
                </div>
            </section>
        </>
    );
}
