import { usePage } from '@inertiajs/react';
import {
    Bell,
    Building2,
    CreditCard,
    Files,
    GitBranch,
    LayoutDashboard,
    LayoutGrid,
    LifeBuoy,
    Mail,
    Puzzle,
    ScrollText,
    Settings,
    Shield,
    Users,
    ChartColumn,
} from 'lucide-react';
import { usePermissions } from '@/hooks/use-permissions';
import { dashboard } from '@/routes';
import { index as auditIndex } from '@/routes/audit';
import { show as billingShow } from '@/routes/billing';
import { index as emailLogsIndex } from '@/routes/email-logs';
import { index as branchesIndex } from '@/routes/branches';
import { index as filesIndex } from '@/routes/files';
import { index as notificationsIndex } from '@/routes/notifications';
import {
    analytics,
    overview,
    settings as settingsIndex,
} from '@/routes/platform';
import { index as auditLogsIndex } from '@/routes/platform/audit-logs';
import { index as centralEmailLogsIndex } from '@/routes/platform/email-logs';
import { index as modulesIndex } from '@/routes/platform/modules';
import { index as tenantsIndex } from '@/routes/platform/tenants';
import { index as usersIndex } from '@/routes/platform/users';
import { index as rolesIndex } from '@/routes/roles';
import { index as supportIndex } from '@/routes/support';
import { show as teamShow } from '@/routes/team';
import { edit as teamSettingsEdit } from '@/routes/team-settings';
import type { NavItem } from '@/types';

export type ShellNavGroup = {
    label: string;
    items: NavItem[];
};

export function useShellNav(): ShellNavGroup[] {
    const page = usePage();
    const { can } = usePermissions();
    const currentTeam = page.props.currentTeam;
    const unreadNotifications = page.props.unreadNotifications ?? 0;
    const modules = page.props.moduleFlags;
    const shell = page.props.shell;

    if (shell === 'central') {
        return [
            {
                label: 'Platform',
                items: [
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
                    { title: 'Users', href: usersIndex(), icon: Users },
                    { title: 'Modules', href: modulesIndex(), icon: Puzzle },
                    {
                        title: 'Analytics',
                        href: analytics(),
                        icon: ChartColumn,
                    },
                    {
                        title: 'Platform Settings',
                        href: settingsIndex(),
                        icon: Settings,
                    },
                ],
            },
            {
                label: 'Operations',
                items: [
                    {
                        title: 'Central Email Logs',
                        href: centralEmailLogsIndex(),
                        icon: Mail,
                    },
                    {
                        title: 'Audit Logs',
                        href: auditLogsIndex(),
                        icon: ScrollText,
                    },
                ],
            },
        ];
    }

    const dashboardUrl = currentTeam ? dashboard(currentTeam.slug) : '/';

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

    return [
        {
            label: 'Core',
            items: [
                { title: 'Dashboard', href: dashboardUrl, icon: LayoutGrid },
            ],
        },
        ...(moduleItems.length > 0
            ? [{ label: 'Modules', items: moduleItems }]
            : []),
        ...(workspaceItems.length > 0
            ? [{ label: 'Workspace', items: workspaceItems }]
            : []),
    ];
}
