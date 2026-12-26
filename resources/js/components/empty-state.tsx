import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

export function EmptyState({
    icon: Icon,
    title,
    description,
    action,
}: {
    icon: LucideIcon;
    title: string;
    description: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center px-4 py-12 text-center">
            <div className="mb-4 flex size-14 items-center justify-center rounded-xl bg-muted">
                <Icon className="size-10 text-muted-foreground" aria-hidden />
            </div>
            <h3 className="text-base font-semibold">{title}</h3>
            <p className="mt-1 max-w-md text-sm text-muted-foreground">
                {description}
            </p>
            {action ? <div className="mt-4">{action}</div> : null}
        </div>
    );
}
