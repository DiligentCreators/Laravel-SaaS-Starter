import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    CreditCard,
    Files,
    GitBranch,
    LayoutGrid,
    LifeBuoy,
    Mail,
    ScrollText,
    Settings,
    Shield,
    Users,
} from 'lucide-react';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { TeamSwitcher } from '@/components/team-switcher';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePermissions } from '@/hooks/use-permissions';
import { dashboard } from '@/routes';
import { index as auditIndex } from '@/routes/audit';
import { show as billingShow } from '@/routes/billing';
import { index as emailLogsIndex } from '@/routes/email-logs';
import { index as branchesIndex } from '@/routes/branches';
import { index as filesIndex } from '@/routes/files';
import { index as notificationsIndex } from '@/routes/notifications';
import { index as rolesIndex } from '@/routes/roles';
import { index as supportIndex } from '@/routes/support';
import { show as teamShow } from '@/routes/team';
import { edit as teamSettingsEdit } from '@/routes/team-settings';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const page = usePage();
    const currentTeam = page.props.currentTeam;
    const dashboardUrl = currentTeam ? dashboard(currentTeam.slug) : '/';
    const { can } = usePermissions();
    const unreadNotifications = page.props.unreadNotifications ?? 0;
    const modules = page.props.product?.modules;
    const showSwitcher = page.props.navigation?.showWorkspaceSwitcher ?? true;

    const coreItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboardUrl,
            icon: LayoutGrid,
        },
    ];

    const moduleItems: NavItem[] = currentTeam
        ? [
              ...(modules?.notifications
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
              ...(modules?.branches && can('branches.view')
                  ? [
                        {
                            title: 'Branches',
                            href: branchesIndex(currentTeam.slug),
                            icon: GitBranch,
                        },
                    ]
                  : []),
              ...(modules?.files && can('files.view')
                  ? [
                        {
                            title: 'Files',
                            href: filesIndex(currentTeam.slug),
                            icon: Files,
                        },
                    ]
                  : []),
              ...(modules?.support && can('support.view')
                  ? [
                        {
                            title: 'Support',
                            href: supportIndex(currentTeam.slug),
                            icon: LifeBuoy,
                        },
                    ]
                  : []),
              ...(modules?.billing && can('billing.view')
                  ? [
                        {
                            title: 'Billing',
                            href: billingShow(currentTeam.slug),
                            icon: CreditCard,
                        },
                    ]
                  : []),
              ...(modules?.audit && can('audit.view')
                  ? [
                        {
                            title: 'Audit log',
                            href: auditIndex(currentTeam.slug),
                            icon: ScrollText,
                        },
                    ]
                  : []),
          ]
        : [];

    const workspaceItems: NavItem[] = currentTeam
        ? [
              {
                  title: 'Team & Staff',
                  href: teamShow(currentTeam.slug),
                  icon: Users,
              },
              ...(can('roles.view') || can('roles.manage')
                  ? [
                        {
                            title: 'Roles & Permissions',
                            href: rolesIndex(currentTeam.slug),
                            icon: Shield,
                        },
                    ]
                  : []),
              ...(can('settings.view') || can('settings.edit')
                  ? [
                        {
                            title: 'Workspace Settings',
                            href: teamSettingsEdit(currentTeam.slug),
                            icon: Settings,
                        },
                    ]
                  : []),
              ...(can('email-logs.view')
                  ? [
                        {
                            title: 'Workspace Email Logs',
                            href: emailLogsIndex(currentTeam.slug),
                            icon: Mail,
                        },
                    ]
                  : []),
          ]
        : [];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                {showSwitcher ? (
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <TeamSwitcher />
                        </SidebarMenuItem>
                    </SidebarMenu>
                ) : (
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <Link
                                href={dashboardUrl}
                                className="px-2 py-1 text-sm font-semibold"
                            >
                                {currentTeam?.name ?? 'Workspace'}
                            </Link>
                        </SidebarMenuItem>
                    </SidebarMenu>
                )}
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={coreItems} label="Core" />
                {moduleItems.length > 0 ? (
                    <NavMain items={moduleItems} label="Modules" />
                ) : null}
                {workspaceItems.length > 0 ? (
                    <NavMain items={workspaceItems} label="Workspace" />
                ) : null}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
