import { cn } from '@/lib/utils';

const tones: Record<string, string> = {
    active: 'border-success/30 bg-success/10 text-success',
    enabled: 'border-success/30 bg-success/10 text-success',
    sent: 'border-success/30 bg-success/10 text-success',
    suspended: 'border-danger/30 bg-danger/10 text-danger',
    failed: 'border-danger/30 bg-danger/10 text-danger',
    pending: 'border-warning/30 bg-warning/10 text-warning',
    invited: 'border-warning/30 bg-warning/10 text-warning',
    disabled: 'border-border bg-muted text-muted-foreground',
    deactivated: 'border-border bg-muted text-muted-foreground',
    archived: 'border-border bg-muted text-muted-foreground',
};

export function StatusBadge({
    status,
    label,
}: {
    status: string;
    label?: string;
}) {
    const key = status.toLowerCase();

    return (
        <span
            className={cn(
                'inline-flex h-[22px] items-center gap-1.5 rounded-full border px-2 text-xs font-medium',
                tones[key] ?? 'border-border bg-muted text-foreground',
            )}
        >
            <span className="size-1.5 rounded-full bg-current" />
            {label ?? status}
        </span>
    );
}
