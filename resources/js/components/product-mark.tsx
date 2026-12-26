import { usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export function ProductMark({
    className,
    size = 'md',
}: {
    className?: string;
    size?: 'sm' | 'md' | 'lg';
}) {
    const name = usePage().props.name ?? 'App';
    const initial = name.trim().charAt(0).toUpperCase() || 'A';
    const sizeClass =
        size === 'sm'
            ? 'size-6 text-[11px]'
            : size === 'lg'
              ? 'size-9 text-sm'
              : 'size-8 text-xs';

    return (
        <span
            aria-hidden="true"
            className={cn(
                'inline-flex shrink-0 items-center justify-center rounded-md bg-zinc-900 font-semibold text-white dark:bg-zinc-100 dark:text-zinc-900',
                sizeClass,
                className,
            )}
        >
            {initial}
        </span>
    );
}
