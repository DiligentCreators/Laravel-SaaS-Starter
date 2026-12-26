import { cn } from '@/lib/utils';

export function Switch({
    id,
    checked,
    onCheckedChange,
    disabled = false,
    name,
    indeterminate = false,
    'aria-label': ariaLabel,
}: {
    id?: string;
    checked: boolean;
    onCheckedChange: (checked: boolean) => void;
    disabled?: boolean;
    name?: string;
    indeterminate?: boolean;
    'aria-label'?: string;
}) {
    const on = checked && !indeterminate;

    return (
        <button
            id={id}
            type="button"
            role="switch"
            aria-checked={indeterminate ? 'mixed' : checked}
            aria-label={ariaLabel}
            disabled={disabled}
            name={name}
            onClick={() => onCheckedChange(indeterminate ? true : !checked)}
            className={cn(
                'inline-flex h-6 w-10 shrink-0 items-center rounded-full border transition-colors',
                on || indeterminate
                    ? 'border-primary bg-primary'
                    : 'border-input bg-muted',
                indeterminate ? 'bg-primary/70' : null,
                disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer',
            )}
        >
            <span
                className={cn(
                    'block size-5 rounded-full bg-white shadow-sm transition-transform',
                    indeterminate
                        ? 'translate-x-2'
                        : on
                          ? 'translate-x-4'
                          : 'translate-x-0.5',
                )}
            />
        </button>
    );
}
