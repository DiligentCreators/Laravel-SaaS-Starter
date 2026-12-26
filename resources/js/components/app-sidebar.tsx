import { Link, usePage } from '@inertiajs/react';
import { NavMain } from '@/components/nav-main';
import { TeamSwitcher } from '@/components/team-switcher';
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useShellNav } from '@/hooks/use-shell-nav';
import { dashboard } from '@/routes';

export function AppSidebar() {
    const page = usePage();
    const currentTeam = page.props.currentTeam;
    const dashboardUrl = currentTeam ? dashboard(currentTeam.slug) : '/';
    const showSwitcher = page.props.navigation?.showWorkspaceSwitcher ?? true;
    const groups = useShellNav();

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
