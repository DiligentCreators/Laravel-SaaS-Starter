import { cn } from '@/lib/utils';
import type { Team } from '@/types';

export function WorkspaceAvatar({
    team,
    className,
}: {
    team?: Pick<Team, 'name' | 'accentColor' | 'logoUrl'> | null;
    className?: string;
}) {
    const initials = (team?.name ?? 'WS').slice(0, 2).toUpperCase();

    if (team?.logoUrl) {
        return (
            <img
                src={team.logoUrl}
                alt=""
                className={cn(
                    'size-8 shrink-0 rounded-md object-cover',
                    className,
                )}
            />
        );
    }

    return (
        <span
            className={cn(
                'flex size-8 shrink-0 items-center justify-center rounded-md text-[10px] font-semibold text-white',
                className,
            )}
            style={{ backgroundColor: team?.accentColor ?? '#DF163E' }}
        >
            {initials}
        </span>
    );
}
