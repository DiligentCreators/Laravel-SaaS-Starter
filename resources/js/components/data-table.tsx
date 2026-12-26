import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function DataTable({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <div className={cn('overflow-x-auto rounded-xl border', className)}>
            <table className="w-full min-w-[720px] text-sm">{children}</table>
        </div>
    );
}

export function DataTableHead({ children }: { children: ReactNode }) {
    return (
        <thead className="bg-muted/70 text-left text-xs font-medium tracking-wide text-muted-foreground uppercase">
            {children}
        </thead>
    );
}

export function DataTableHeaderCell({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <th className={cn('px-4 py-3 font-medium', className)}>{children}</th>
    );
}

export function DataTableRow({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <tr className={cn('h-12 border-t hover:bg-muted/40', className)}>
            {children}
        </tr>
    );
}

export function DataTableCell({
    children,
    className,
    title,
}: {
    children: ReactNode;
    className?: string;
    title?: string;
}) {
    return (
        <td title={title} className={cn('px-4 py-2 align-middle', className)}>
            {children}
        </td>
    );
}
