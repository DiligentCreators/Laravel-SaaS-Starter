import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    BookOpen,
    Building2,
    CreditCard,
    Files,
    FolderGit2,
    GitBranch,
    LayoutGrid,
    ScrollText,
    Settings,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { TeamSwitcher } from '@/components/team-switcher';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as auditIndex } from '@/routes/audit';
import { show as billingShow } from '@/routes/billing';
import { index as branchesIndex } from '@/routes/branches';
import { index as filesIndex } from '@/routes/files';
import { index as notificationsIndex } from '@/routes/notifications';
import { index as platformTenantsIndex } from '@/routes/platform/tenants';
import { edit as teamSettingsEdit } from '@/routes/team-settings';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const page = usePage();
    const currentTeam = page.props.currentTeam;
    const dashboardUrl = currentTeam ? dashboard(currentTeam.slug) : '/';
    const isOwner = currentTeam?.role === 'owner';
    const unreadNotifications = page.props.unreadNotifications ?? 0;
    const isPlatformAdmin = page.props.isPlatformAdmin ?? false;

    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboardUrl,
            icon: LayoutGrid,
        },
        {
            title:
                unreadNotifications > 0
                    ? `Notifications (${unreadNotifications})`
                    : 'Notifications',
            href: notificationsIndex(),
            icon: Bell,
        },
        ...(isPlatformAdmin
            ? [
                  {
                      title: 'Platform',
                      href: platformTenantsIndex(),
                      icon: Building2,
                  },
              ]
            : []),
        ...(currentTeam
            ? [
                  {
                      title: 'Branches',
                      href: branchesIndex(currentTeam.slug),
                      icon: GitBranch,
                  },
                  {
                      title: 'Files',
                      href: filesIndex(currentTeam.slug),
                      icon: Files,
                  },
                  ...(isOwner
                      ? [
                            {
                                title: 'Billing',
                                href: billingShow(currentTeam.slug),
                                icon: CreditCard,
                            },
                            {
                                title: 'Audit log',
                                href: auditIndex(currentTeam.slug),
                                icon: ScrollText,
                            },
                            {
                                title: 'Team settings',
                                href: teamSettingsEdit(currentTeam.slug),
                                icon: Settings,
                            },
                        ]
                      : []),
              ]
            : []),
    ];

    const footerNavItems: NavItem[] = [
        {
            title: 'Repository',
            href: 'https://github.com/DiligentCreators/Laravel-SaaS-Starter',
            icon: FolderGit2,
        },
        {
            title: 'Documentation',
            href: 'https://laravel.com/docs/starter-kits#react',
            icon: BookOpen,
        },
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboardUrl} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <TeamSwitcher />
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
