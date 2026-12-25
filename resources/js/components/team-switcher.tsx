import { Link, router, usePage } from '@inertiajs/react';
import { Check, ChevronsUpDown, Plus, Shield, Users } from 'lucide-react';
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
import { useIsMobile } from '@/hooks/use-mobile';
import { overview } from '@/routes/platform';
import { switchMethod } from '@/routes/teams';
import type { Team } from '@/types';

type TeamSwitcherProps = {
    inHeader?: boolean;
};

export function TeamSwitcher({ inHeader = false }: TeamSwitcherProps) {
    const page = usePage();
    const isMobile = useIsMobile();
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
                            : 'w-full justify-start px-2 has-[>svg]:px-2 data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground'
                    }
                >
                    <Users
                        className={
                            inHeader
                                ? 'hidden'
                                : 'hidden size-4 shrink-0 group-data-[collapsible=icon]:block'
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
                side={inHeader ? undefined : isMobile ? 'bottom' : 'right'}
                align={inHeader ? 'end' : 'start'}
                sideOffset={inHeader ? undefined : 4}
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
                        <span
                            className="flex size-6 items-center justify-center rounded-md text-[10px] font-semibold text-white"
                            style={{
                                backgroundColor: team.accentColor ?? '#4F46E5',
                            }}
                        >
                            {team.name.slice(0, 2).toUpperCase()}
                        </span>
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
