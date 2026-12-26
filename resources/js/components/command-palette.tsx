import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import {
    useCallback,
    useEffect,
    useLayoutEffect,
    useMemo,
    useRef,
    useState,
} from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useShellNav } from '@/hooks/use-shell-nav';
import { cn, toUrl } from '@/lib/utils';

export function CommandPalette({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const groups = useShellNav();
    const items = useMemo(
        () =>
            groups.flatMap((group) =>
                group.items.map((item) => ({
                    ...item,
                    group: group.label,
                    href: toUrl(item.href),
                })),
            ),
        [groups],
    );
    const [query, setQuery] = useState('');
    const [active, setActive] = useState(0);

    const filtered = items.filter((item) =>
        `${item.group} ${item.title}`
            .toLowerCase()
            .includes(query.trim().toLowerCase()),
    );
    const filteredRef = useRef(filtered);
    const activeRef = useRef(active);
    const wasOpen = useRef(false);

    filteredRef.current = filtered;
    activeRef.current = active;

    useLayoutEffect(() => {
        if (open && !wasOpen.current) {
            setQuery('');
            setActive(0);
        }

        wasOpen.current = open;
    }, [open]);

    useEffect(() => {
        setActive(0);
    }, [query]);

    const go = useCallback(
        (href: string) => {
            onOpenChange(false);
            router.visit(href);
        },
        [onOpenChange],
    );

    useEffect(() => {
        if (!open) {
            return;
        }

        const onKeyDown = (event: KeyboardEvent) => {
            const matches = filteredRef.current;

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setActive((index) =>
                    matches.length === 0 ? 0 : (index + 1) % matches.length,
                );
            }

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                setActive((index) =>
                    matches.length === 0
                        ? 0
                        : (index - 1 + matches.length) % matches.length,
                );
            }

            if (event.key === 'Enter') {
                const item = matches[activeRef.current];

                if (item) {
                    event.preventDefault();
                    go(item.href);
                }
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [go, open]);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="gap-0 overflow-hidden p-0 sm:max-w-lg">
                <DialogHeader className="sr-only">
                    <DialogTitle>Search pages</DialogTitle>
                    <DialogDescription>
                        Jump to a page you can open in this workspace.
                    </DialogDescription>
                </DialogHeader>
                <div className="flex items-center gap-2 border-b px-3">
                    <Search className="size-4 text-muted-foreground" />
                    <Input
                        autoFocus
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder="Search pages..."
                        className="h-12 border-0 shadow-none focus-visible:ring-0"
                    />
                </div>
                <ul className="max-h-80 overflow-y-auto p-2" role="listbox">
                    {filtered.length === 0 ? (
                        <li className="px-3 py-6 text-center text-sm text-muted-foreground">
                            No matching pages.
                        </li>
                    ) : (
                        filtered.map((item, index) => (
                            <li key={`${item.group}-${item.title}`}>
                                <button
                                    type="button"
                                    role="option"
                                    aria-selected={index === active}
                                    className={cn(
                                        'flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-sm',
                                        index === active
                                            ? 'bg-primary-soft text-primary-soft-text'
                                            : 'hover:bg-muted',
                                    )}
                                    onMouseEnter={() => setActive(index)}
                                    onClick={() => go(item.href)}
                                >
                                    <span>{item.title}</span>
                                    <span className="text-xs text-muted-foreground">
                                        {item.group}
                                    </span>
                                </button>
                            </li>
                        ))
                    )}
                </ul>
            </DialogContent>
        </Dialog>
    );
}
