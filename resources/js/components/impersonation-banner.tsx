import { router, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { destroy } from '@/routes/impersonation';

export function ImpersonationBanner() {
    const { impersonating, auth } = usePage().props;

    if (!impersonating) {
        return null;
    }

    return (
        <div className="flex items-center justify-between gap-3 border-b bg-amber-50 px-4 py-2 text-sm text-amber-950 dark:bg-amber-950 dark:text-amber-50">
            <span>
                You are impersonating {auth.user.name}. Platform access is
                paused until you stop.
            </span>
            <Button
                size="sm"
                variant="outline"
                onClick={() => router.delete(destroy.url())}
            >
                Stop impersonating
            </Button>
        </div>
    );
}
