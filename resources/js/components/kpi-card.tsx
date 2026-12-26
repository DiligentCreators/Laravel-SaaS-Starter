import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function KpiCard({
    label,
    value,
    meta,
    icon: Icon,
    className,
}: {
    label: string;
    value: string | number;
    meta?: ReactNode;
    icon: LucideIcon;
    className?: string;
}) {
    return (
        <div className={cn('rounded-xl border bg-card p-5', className)}>
            <div className="flex items-start justify-between gap-3">
                <div className="text-sm text-muted-foreground">{label}</div>
                <Icon className="size-4 text-muted-foreground" aria-hidden />
            </div>
            <div className="mt-2 text-[28px] leading-8 font-semibold tabular-nums">
                {value}
            </div>
            {meta ? (
                <div className="mt-1 text-sm text-muted-foreground">{meta}</div>
            ) : null}
        </div>
    );
}
