import { Link, usePage } from '@inertiajs/react';
import { Menu } from 'lucide-react';
import { useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import AppearanceToggleTab from '@/components/appearance-tabs';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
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

const navItems = [
    { title: 'Home', href: home() },
    { title: 'Privacy', href: privacy() },
    { title: 'Terms', href: terms() },
    { title: 'Contact', href: contact() },
];

export default function PublicLayout({
    children,
    compact = false,
}: PublicLayoutProps) {
    const { auth, currentTeam, isPlatformAdmin, name, product } =
        usePage().props;
    const dashboardUrl = currentTeam ? dashboard(currentTeam.slug) : '/';
    const [menuOpen, setMenuOpen] = useState(false);

    return (
        <div
            data-shell="public"
            className="flex min-h-svh flex-col bg-background text-foreground"
        >
            <header className="border-b">
                <div className="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-3">
                    <Link
                        href={home()}
                        className="flex items-center gap-2 font-semibold"
                    >
                        <AppLogoIcon className="size-8 fill-current" />
                        <span>{name}</span>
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
                                    <Link href={login()}>Log in</Link>
                                </Button>
                                <Button asChild>
                                    <Link href={register()}>Register</Link>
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
                                                Log in
                                            </Link>
                                        </Button>
                                        <Button asChild>
                                            <Link
                                                href={register()}
                                                onClick={() =>
                                                    setMenuOpen(false)
                                                }
                                            >
                                                Register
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
                <div className="mx-auto flex w-full max-w-6xl flex-col gap-3 px-4 py-6 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        {name} · {product.vendor}
                    </p>
                    <div className="flex flex-wrap gap-4">
                        <Link
                            href={privacy()}
                            className="hover:text-foreground"
                        >
                            Privacy
                        </Link>
                        <Link href={terms()} className="hover:text-foreground">
                            Terms
                        </Link>
                        <Link
                            href={contact()}
                            className="hover:text-foreground"
                        >
                            Contact
                        </Link>
                    </div>
                </div>
            </footer>
        </div>
    );
}
