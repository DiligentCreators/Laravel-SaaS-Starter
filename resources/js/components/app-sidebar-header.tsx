import { Link, usePage } from '@inertiajs/react';
import { Bell, Moon, Search, Sun } from 'lucide-react';
import { useEffect, useState, useSyncExternalStore } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { CommandPalette } from '@/components/command-palette';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { UserMenuContent } from '@/components/user-menu-content';
import { useAppearance } from '@/hooks/use-appearance';
import { useInitials } from '@/hooks/use-initials';
import { index as notificationsIndex } from '@/routes/notifications';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const page = usePage();
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const getInitials = useInitials();
    const [paletteOpen, setPaletteOpen] = useState(false);
    const shell = page.props.shell;
    const currentTeam = page.props.currentTeam;
    const user = page.props.auth.user;
    const unread = page.props.unreadNotifications ?? 0;
    const notificationsEnabled = page.props.moduleFlags?.notifications;
    const isMac = useSyncExternalStore(
        () => () => {},
        () => /Mac|iPhone|iPad/.test(navigator.platform),
        () => false,
    );

    const rootHref = breadcrumbs[0]?.href ?? '/';
    const root: BreadcrumbItemType = {
        title:
            shell === 'central'
                ? 'CENTRAL ADMIN'
                : (currentTeam?.name ?? 'Workspace'),
        href: rootHref,
    };

    const trail = [root, ...breadcrumbs].slice(0, 3);

    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            if (
                (event.metaKey || event.ctrlKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                setPaletteOpen(true);
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    return (
        <header className="sticky top-0 z-20 flex h-14 shrink-0 items-center justify-between gap-3 border-b bg-surface px-3 md:px-4">
            <div className="flex min-w-0 items-center gap-2">
                <SidebarTrigger className="lg:hidden" />
                <div className="hidden lg:block">
                    <SidebarTrigger />
                </div>
                <Breadcrumbs breadcrumbs={trail} />
            </div>

            <div className="flex items-center gap-1.5">
                <Button
                    type="button"
                    variant="outline"
                    className="hidden h-8 gap-2 px-2 text-muted-foreground sm:inline-flex"
                    onClick={() => setPaletteOpen(true)}
                >
                    <Search className="size-4" />
                    <span>Search</span>
                    <kbd className="rounded border bg-muted px-1.5 font-mono text-[10px]">
                        {isMac ? '⌘K' : 'Ctrl K'}
                    </kbd>
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="sm:hidden"
                    aria-label="Search pages"
                    onClick={() => setPaletteOpen(true)}
                >
                    <Search />
                </Button>

                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label="Toggle color theme"
                    onClick={() =>
                        updateAppearance(
                            resolvedAppearance === 'dark' ? 'light' : 'dark',
                        )
                    }
                >
                    {resolvedAppearance === 'dark' ? <Sun /> : <Moon />}
                </Button>

                {notificationsEnabled ? (
                    <Button variant="ghost" size="icon" asChild>
                        <Link
                            href={notificationsIndex()}
                            aria-label={
                                unread > 0
                                    ? `Notifications (${unread} unread)`
                                    : 'Notifications'
                            }
                        >
                            <Bell />
                            {unread > 0 ? (
                                <span className="absolute mt-[-14px] ml-3 size-2 rounded-full bg-primary" />
                            ) : null}
                        </Link>
                    </Button>
                ) : (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label="Notifications"
                            >
                                <Bell />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-56">
                            <DropdownMenuLabel>Notifications</DropdownMenuLabel>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem disabled>
                                There are no notifications.
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}

                {user ? (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                className="rounded-full"
                                aria-label="Account menu"
                            >
                                <Avatar className="size-8">
                                    <AvatarImage
                                        src={user.avatar}
                                        alt={user.name}
                                    />
                                    <AvatarFallback>
                                        {getInitials(user.name)}
                                    </AvatarFallback>
                                </Avatar>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="min-w-56">
                            <UserMenuContent user={user} />
                        </DropdownMenuContent>
                    </DropdownMenu>
                ) : null}
            </div>

            <CommandPalette open={paletteOpen} onOpenChange={setPaletteOpen} />
        </header>
    );
}
