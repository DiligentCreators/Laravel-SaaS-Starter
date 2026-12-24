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
    LifeBuoy,
    Mail,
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
import { index as emailLogsIndex } from '@/routes/email-logs';
import { index as branchesIndex } from '@/routes/branches';
import { index as filesIndex } from '@/routes/files';
import { index as notificationsIndex } from '@/routes/notifications';
import { index as platformTenantsIndex } from '@/routes/platform/tenants';
import { index as supportIndex } from '@/routes/support';
import { edit as teamSettingsEdit } from '@/routes/team-settings';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const page = usePage();
    const currentTeam = page.props.currentTeam;
    const dashboardUrl = currentTeam ? dashboard(currentTeam.slug) : '/';
    const isOwner = currentTeam?.role === 'owner';
    const canViewEmailLogs =
        currentTeam?.role === 'owner' || currentTeam?.role === 'admin';
    const unreadNotifications = page.props.unreadNotifications ?? 0;
    const isPlatformAdmin = page.props.isPlatformAdmin ?? false;
    const modules = page.props.product?.modules;

    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboardUrl,
            icon: LayoutGrid,
        },
        ...(modules?.notifications !== false
            ? [
                  {
                      title:
                          unreadNotifications > 0
                              ? `Notifications (${unreadNotifications})`
                              : 'Notifications',
                      href: notificationsIndex(),
                      icon: Bell,
                  },
              ]
            : []),
        ...(isPlatformAdmin && modules?.platform !== false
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
                  ...(modules?.branches !== false
                      ? [
                            {
                                title: 'Branches',
                                href: branchesIndex(currentTeam.slug),
                                icon: GitBranch,
                            },
                        ]
                      : []),
                  ...(modules?.files !== false
                      ? [
                            {
                                title: 'Files',
                                href: filesIndex(currentTeam.slug),
                                icon: Files,
                            },
                        ]
                      : []),
                  ...(modules?.support
                      ? [
                            {
                                title: 'Support',
                                href: supportIndex(currentTeam.slug),
                                icon: LifeBuoy,
                            },
                        ]
                      : []),
                  ...(canViewEmailLogs
                      ? [
                            {
                                title: 'Email logs',
                                href: emailLogsIndex(currentTeam.slug),
                                icon: Mail,
                            },
                        ]
                      : []),
                  ...(isOwner
                      ? [
                            ...(modules?.billing !== false
                                ? [
                                      {
                                          title: 'Billing',
                                          href: billingShow(currentTeam.slug),
                                          icon: CreditCard,
                                      },
                                  ]
                                : []),
                            ...(modules?.audit !== false
                                ? [
                                      {
                                          title: 'Audit log',
                                          href: auditIndex(currentTeam.slug),
                                          icon: ScrollText,
                                      },
                                  ]
                                : []),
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
