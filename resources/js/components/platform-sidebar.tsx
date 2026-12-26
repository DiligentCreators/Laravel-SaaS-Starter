import { Link } from '@inertiajs/react';
import { Shield } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useShellNav } from '@/hooks/use-shell-nav';
import { overview } from '@/routes/platform';

export function PlatformSidebar() {
    const groups = useShellNav();

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={overview()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <div className="px-2 pb-1 group-data-[collapsible=icon]:px-0">
                    <span className="inline-flex items-center gap-1.5 rounded-md bg-[var(--central-badge-bg)] px-2 py-0.5 text-[11px] font-semibold tracking-[0.06em] text-[var(--central-badge-fg)] uppercase group-data-[collapsible=icon]:hidden">
                        <Shield className="size-3" />
                        Central Admin
                        <span className="size-1.5 rounded-full bg-[var(--central-badge-dot)]" />
                    </span>
                    <span
                        className="hidden size-8 items-center justify-center rounded-md bg-[var(--central-badge-bg)] text-[var(--central-badge-fg)] group-data-[collapsible=icon]:flex"
                        title="Central Admin"
                    >
                        <Shield className="size-4" />
                    </span>
                </div>
            </SidebarHeader>

            <SidebarContent>
                {groups.map((group) => (
                    <NavMain
                        key={group.label}
                        items={group.items}
                        label={group.label}
                    />
                ))}
            </SidebarContent>
        </Sidebar>
    );
}
