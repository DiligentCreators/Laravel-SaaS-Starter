import { Link } from '@inertiajs/react';
import {
    Bell,
    Building2,
    LayoutDashboard,
    Mail,
    ScrollText,
    SlidersHorizontal,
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
import { overview } from '@/routes/platform';
import { index as auditLogsIndex } from '@/routes/platform/audit-logs';
import { index as emailLogsIndex } from '@/routes/platform/email-logs';
import { edit as mailEdit } from '@/routes/platform/mail';
import { edit as productEdit } from '@/routes/platform/product';
import { edit as webPushEdit } from '@/routes/platform/web-push';
import { index as tenantsIndex } from '@/routes/platform/tenants';
import type { NavItem } from '@/types';

export function PlatformSidebar() {
    const mainNavItems: NavItem[] = [
        {
            title: 'Overview',
            href: overview(),
            icon: LayoutDashboard,
        },
        {
            title: 'Tenants',
            href: tenantsIndex(),
            icon: Building2,
        },
        {
            title: 'Product settings',
            href: productEdit(),
            icon: SlidersHorizontal,
        },
        {
            title: 'Mail settings',
            href: mailEdit(),
            icon: Mail,
        },
        {
            title: 'Web Push',
            href: webPushEdit(),
            icon: Bell,
        },
        {
            title: 'Email logs',
            href: emailLogsIndex(),
            icon: ScrollText,
        },
        {
            title: 'Audit logs',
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
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
