import { usePage } from '@inertiajs/react';
import { Shield } from 'lucide-react';
import { cn } from '@/lib/utils';

export function ScopeBadge({
    scope,
    className,
}: {
    scope: string;
    className?: string;
}) {
    const central = usePage().props.shell === 'central';

    return (
        <span
            className={cn(
                'inline-flex h-[22px] items-center gap-1 rounded-full border border-border bg-transparent px-2 text-xs font-medium text-foreground',
                className,
            )}
        >
            {central ? <Shield className="size-3" /> : null}
            Scope: {scope}
        </span>
    );
}
