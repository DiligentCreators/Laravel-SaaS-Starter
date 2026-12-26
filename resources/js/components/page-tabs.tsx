import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export type PageTab = {
    id: string;
    label: string;
    href: string;
};

export function PageTabs({
    tabs,
    active,
}: {
    tabs: PageTab[];
    active: string;
}) {
    return (
        <div
            role="tablist"
            aria-label="Page sections"
            className="scrollbar-none flex gap-1 overflow-x-auto border-b"
        >
            {tabs.map((tab) => {
                const selected = tab.id === active;

                return (
                    <Link
                        key={tab.id}
                        href={tab.href}
                        role="tab"
                        aria-selected={selected}
                        tabIndex={selected ? 0 : -1}
                        className={cn(
                            'shrink-0 border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap',
                            selected
                                ? 'border-primary text-foreground'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {tab.label}
                    </Link>
                );
            })}
        </div>
    );
}
