import { Link, router, usePage } from '@inertiajs/react';
import { Check, ChevronsUpDown, Plus, Shield } from 'lucide-react';
import CreateTeamModal from '@/components/create-team-modal';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { WorkspaceAvatar } from '@/components/workspace-avatar';
import { overview } from '@/routes/platform';
import { switchMethod } from '@/routes/teams';
import type { Team } from '@/types';

type TeamSwitcherProps = {
    inHeader?: boolean;
};

export function TeamSwitcher({ inHeader = false }: TeamSwitcherProps) {
    const page = usePage();
    const currentTeam = page.props.currentTeam;
    const teams = page.props.teams ?? [];
    const isPlatformAdmin = page.props.isPlatformAdmin ?? false;
    const impersonating = page.props.impersonating ?? false;

    const switchTeam = (team: Team) => {
        router.post(switchMethod.url(team.slug));
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    data-test="team-switcher-trigger"
                    className={
                        inHeader
                            ? 'h-8 gap-1 px-2'
                            : 'h-auto w-full justify-start px-2 py-1.5 has-[>svg]:px-2 data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground'
                    }
                >
                    <WorkspaceAvatar
                        team={currentTeam}
                        className={
                            inHeader
                                ? 'size-6'
                                : 'group-data-[collapsible=icon]:size-8'
                        }
                    />
                    <div
                        className={
                            inHeader
                                ? 'grid flex-1 text-left text-sm leading-tight'
                                : 'grid flex-1 text-left text-sm leading-tight group-data-[collapsible=icon]:hidden'
                        }
                    >
                        <span
                            className={
                                inHeader
                                    ? 'max-w-[120px] truncate font-medium'
                                    : 'truncate font-semibold'
                            }
                        >
                            {currentTeam?.name ?? 'Select workspace'}
                        </span>
                        <span className="truncate text-xs text-muted-foreground">
                            {currentTeam?.roleLabel ?? currentTeam?.role ?? ''}
                        </span>
                    </div>
                    <ChevronsUpDown
                        className={
                            inHeader
                                ? 'size-4 opacity-50'
                                : 'ml-auto group-data-[collapsible=icon]:hidden'
                        }
                    />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                className={
                    inHeader
                        ? 'w-56'
                        : 'w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg'
                }
                side="bottom"
                align="start"
                sideOffset={4}
            >
                <DropdownMenuLabel className="text-xs text-muted-foreground">
                    Workspaces
                </DropdownMenuLabel>
                {teams.map((team) => (
                    <DropdownMenuItem
                        key={team.id}
                        data-test="team-switcher-item"
                        className={
                            inHeader
                                ? 'cursor-pointer gap-2'
                                : 'cursor-pointer gap-2 p-2'
                        }
                        onSelect={() => switchTeam(team)}
                    >
                        <WorkspaceAvatar team={team} className="size-6" />
                        <span className="grid">
                            <span>{team.name}</span>
                            <span className="text-xs text-muted-foreground">
                                {team.roleLabel ?? team.role}
                            </span>
                        </span>
                        {currentTeam?.id === team.id && (
                            <Check
                                className={
                                    inHeader
                                        ? 'ml-auto size-4'
                                        : 'ml-auto h-4 w-4'
                                }
                            />
                        )}
                    </DropdownMenuItem>
                ))}
                {!impersonating ? (
                    <>
                        <DropdownMenuSeparator />
                        <CreateTeamModal>
                            <DropdownMenuItem
                                data-test="team-switcher-new-team"
                                className={
                                    inHeader
                                        ? 'cursor-pointer gap-2'
                                        : 'cursor-pointer gap-2 p-2'
                                }
                                onSelect={(event) => event.preventDefault()}
                            >
                                <Plus
                                    className={inHeader ? 'size-4' : 'h-4 w-4'}
                                />
                                <span className="text-muted-foreground">
                                    Create workspace
                                </span>
                            </DropdownMenuItem>
                        </CreateTeamModal>
                    </>
                ) : null}
                {isPlatformAdmin && !impersonating ? (
                    <>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild>
                            <Link href={overview()} className="gap-2">
                                <Shield className="size-4" />
                                Go to Central Admin
                            </Link>
                        </DropdownMenuItem>
                    </>
                ) : null}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
