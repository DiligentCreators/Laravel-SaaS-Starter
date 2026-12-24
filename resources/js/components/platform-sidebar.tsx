import { Link } from '@inertiajs/react';
import {
    Bell,
    Building2,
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
import { index as emailLogsIndex } from '@/routes/platform/email-logs';
import { edit as mailEdit } from '@/routes/platform/mail';
import { edit as productEdit } from '@/routes/platform/product';
import { edit as webPushEdit } from '@/routes/platform/web-push';
import { index as tenantsIndex } from '@/routes/platform/tenants';
import type { NavItem } from '@/types';

export function PlatformSidebar() {
    const mainNavItems: NavItem[] = [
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
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={tenantsIndex()} prefetch>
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
