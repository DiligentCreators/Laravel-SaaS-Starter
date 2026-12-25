import { Link } from '@inertiajs/react';
import {
    Building2,
    LayoutDashboard,
    Mail,
    Puzzle,
    ScrollText,
    Settings,
    Shield,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { overview, settings as settingsIndex } from '@/routes/platform';
import { index as auditLogsIndex } from '@/routes/platform/audit-logs';
import { index as emailLogsIndex } from '@/routes/platform/email-logs';
import { index as modulesIndex } from '@/routes/platform/modules';
import { index as tenantsIndex } from '@/routes/platform/tenants';
import type { NavItem } from '@/types';

export function PlatformSidebar() {
    const platformItems: NavItem[] = [
        {
            title: 'Overview',
            href: overview(),
            icon: LayoutDashboard,
        },
        {
            title: 'Workspaces',
            href: tenantsIndex(),
            icon: Building2,
        },
        {
            title: 'Modules',
            href: modulesIndex(),
            icon: Puzzle,
        },
        {
            title: 'Platform Settings',
            href: settingsIndex(),
            icon: Settings,
        },
    ];

    const operationsItems: NavItem[] = [
        {
            title: 'Central Email Logs',
            href: emailLogsIndex(),
            icon: Mail,
        },
        {
            title: 'Audit Logs',
            href: auditLogsIndex(),
            icon: ScrollText,
        },
    ];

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
                    <span className="inline-flex items-center gap-1 rounded-full bg-[var(--central-accent-soft)] px-2 py-0.5 text-[11px] font-semibold tracking-[0.06em] text-[var(--central-accent-text)] uppercase group-data-[collapsible=icon]:hidden">
                        <Shield className="size-3" />
                        Central Admin
                    </span>
                </div>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={platformItems} label="Platform" />
                <NavMain items={operationsItems} label="Operations" />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
