import { usePage } from '@inertiajs/react';
import { ProductMark } from '@/components/product-mark';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

export default function AppLogo({
    showName = true,
    className,
    markClassName,
}: {
    showName?: boolean;
    className?: string;
    markClassName?: string;
}) {
    const { name, app } = usePage().props;
    const { resolvedAppearance } = useAppearance();
    const logoUrl =
        resolvedAppearance === 'dark'
            ? (app?.logoDarkUrl ?? app?.logoUrl)
            : app?.logoUrl;

    return (
        <span className={cn('flex min-w-0 items-center gap-2', className)}>
            {logoUrl ? (
                <img
                    src={logoUrl}
                    alt=""
                    className={cn(
                        'size-8 shrink-0 rounded-md object-contain',
                        markClassName,
                    )}
                />
            ) : (
                <ProductMark className={markClassName} />
            )}
            {showName ? (
                <span className="truncate text-sm font-semibold">{name}</span>
            ) : null}
        </span>
    );
}
