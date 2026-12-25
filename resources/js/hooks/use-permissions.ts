import { usePage } from '@inertiajs/react';

export function usePermissions(): {
    permissions: string[];
    can: (permission: string) => boolean;
} {
    const permissions = usePage().props.auth?.permissions ?? [];

    return {
        permissions,
        can: (permission: string) => permissions.includes(permission),
    };
}
