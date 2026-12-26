import { Link, usePage } from '@inertiajs/react';
import { Menu } from 'lucide-react';
import { useState } from 'react';
import AppLogo from '@/components/app-logo';
import AppearanceToggleTab from '@/components/appearance-tabs';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { toUrl } from '@/lib/utils';
import {
    contact,
    dashboard,
    home,
    login,
    privacy,
    register,
    terms,
} from '@/routes';
import { overview as platformIndex } from '@/routes/platform';

type PublicLayoutProps = {
    children: React.ReactNode;
    compact?: boolean;
};

export default function PublicLayout({
    children,
    compact = false,
}: PublicLayoutProps) {
    const { auth, currentTeam, isPlatformAdmin, name, product } =
        usePage().props;
    const dashboardUrl = currentTeam
        ? dashboard(currentTeam.slug)
        : isPlatformAdmin
          ? platformIndex()
          : '/';
    const [menuOpen, setMenuOpen] = useState(false);
    const homeUrl = toUrl(home());
    const navItems = [
        { title: 'Home', href: home() },
        { title: 'Features', href: `${homeUrl}#features` },
        { title: 'Privacy', href: privacy() },
        { title: 'Terms', href: terms() },
        { title: 'Contact', href: contact() },
    ];

    return (
        <div
            data-shell="public"
            className="flex min-h-svh flex-col bg-background text-foreground"
        >
            <header className="sticky top-0 z-20 border-b bg-background/80 backdrop-blur">
                <div className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-4 px-4">
                    <Link
                        href={home()}
                        className="flex items-center gap-2 font-semibold"
                    >
                        <AppLogo />
                    </Link>

                    <nav
                        className={
                            compact
                                ? 'hidden'
                                : 'hidden items-center gap-5 text-sm md:flex'
                        }
                        aria-label="Public"
                    >
                        {navItems.map((item) => (
                            <Link
                                key={item.title}
                                href={item.href}
                                className="text-muted-foreground hover:text-foreground"
                            >
                                {item.title}
                            </Link>
                        ))}
                    </nav>

                    <div className="hidden items-center gap-2 md:flex">
                        <AppearanceToggleTab />
                        {auth.user ? (
                            <>
                                {isPlatformAdmin ? (
                                    <Button variant="outline" asChild>
                                        <Link href={platformIndex()}>
                                            Platform
                                        </Link>
                                    </Button>
                                ) : null}
                                <Button asChild>
                                    <Link href={dashboardUrl}>Dashboard</Link>
                                </Button>
                            </>
                        ) : (
                            <>
                                <Button variant="ghost" asChild>
                                    <Link href={login()}>Sign in</Link>
                                </Button>
                                <Button asChild>
                                    <Link href={register()}>Get started</Link>
                                </Button>
                            </>
                        )}
                    </div>

                    <Sheet open={menuOpen} onOpenChange={setMenuOpen}>
                        <SheetTrigger asChild>
                            <Button
                                variant="outline"
                                size="icon"
                                className="md:hidden"
                                aria-label="Open menu"
                            >
                                <Menu />
                            </Button>
                        </SheetTrigger>
                        <SheetContent side="right" className="w-80">
                            <SheetHeader>
                                <SheetTitle>{name}</SheetTitle>
                            </SheetHeader>
                            <nav
                                className="flex flex-col gap-3 px-4"
                                aria-label="Public mobile"
                            >
                                {navItems.map((item) => (
                                    <Link
                                        key={item.title}
                                        href={item.href}
                                        className="text-sm"
                                        onClick={() => setMenuOpen(false)}
                                    >
                                        {item.title}
                                    </Link>
                                ))}
                            </nav>
                            <div className="mt-4 flex flex-col gap-2 px-4">
                                <AppearanceToggleTab />
                                {auth.user ? (
                                    <>
                                        {isPlatformAdmin ? (
                                            <Button variant="outline" asChild>
                                                <Link
                                                    href={platformIndex()}
                                                    onClick={() =>
                                                        setMenuOpen(false)
                                                    }
                                                >
                                                    Platform
                                                </Link>
                                            </Button>
                                        ) : null}
                                        <Button asChild>
                                            <Link
                                                href={dashboardUrl}
                                                onClick={() =>
                                                    setMenuOpen(false)
                                                }
                                            >
                                                Dashboard
                                            </Link>
                                        </Button>
                                    </>
                                ) : (
                                    <>
                                        <Button variant="outline" asChild>
                                            <Link
                                                href={login()}
                                                onClick={() =>
                                                    setMenuOpen(false)
                                                }
                                            >
                                                Sign in
                                            </Link>
                                        </Button>
                                        <Button asChild>
                                            <Link
                                                href={register()}
                                                onClick={() =>
                                                    setMenuOpen(false)
                                                }
                                            >
                                                Get started
                                            </Link>
                                        </Button>
                                    </>
                                )}
                            </div>
                        </SheetContent>
                    </Sheet>
                </div>
            </header>

            <main
                className={`mx-auto flex w-full flex-1 flex-col px-4 py-10 ${compact ? 'max-w-3xl' : 'max-w-6xl'}`}
            >
                {children}
            </main>

            <footer className="border-t">
                <div className="mx-auto grid w-full max-w-6xl gap-8 px-4 py-12 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="space-y-2">
                        <AppLogo />
                        <p className="text-sm text-muted-foreground">
                            A multi-workspace SaaS starter with Central
                            administration, modules, and workspace settings.
                        </p>
                    </div>
                    <div className="space-y-2 text-sm">
                        <div className="font-medium">Product</div>
                        <Link
                            href={`${homeUrl}#features`}
                            className="block text-muted-foreground hover:text-foreground"
                        >
                            Features
                        </Link>
                        <Link
                            href={`${homeUrl}#how-it-works`}
                            className="block text-muted-foreground hover:text-foreground"
                        >
                            How it works
                        </Link>
                        <Link
                            href={contact()}
                            className="block text-muted-foreground hover:text-foreground"
                        >
                            Contact
                        </Link>
                    </div>
                    <div className="space-y-2 text-sm">
                        <div className="font-medium">Legal</div>
                        <Link
                            href={privacy()}
                            className="block text-muted-foreground hover:text-foreground"
                        >
                            Privacy
                        </Link>
                        <Link
                            href={terms()}
                            className="block text-muted-foreground hover:text-foreground"
                        >
                            Terms
                        </Link>
                    </div>
                    <div className="flex items-start justify-between gap-3 sm:col-span-2 lg:col-span-1 lg:flex-col">
                        <p className="text-sm text-muted-foreground">
                            © 2026 {name} · {product.vendor}
                        </p>
                        <AppearanceToggleTab />
                    </div>
                </div>
            </footer>
        </div>
    );
}
