import { cn } from '@/lib/utils';

export function ScopeBadge({
    scope,
    className,
}: {
    scope: string;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'inline-flex h-[22px] items-center rounded-full border px-2 text-xs font-medium',
                className,
            )}
        >
            Scope: {scope}
        </span>
    );
}
