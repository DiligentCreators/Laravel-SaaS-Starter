import type { InertiaLinkProps } from '@inertiajs/react';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(url: NonNullable<InertiaLinkProps['href']>): string {
    return typeof url === 'string' ? url : url.url;
}

export function resolveHref(
    url: NonNullable<InertiaLinkProps['href']>,
    page: {
        shell?: string;
        central?: { prefix?: string };
        currentTeam?: { slug?: string } | null;
    },
): string {
    const href = toUrl(url);

    if (!href.includes('$this')) {
        return href;
    }

    const replacement =
        page.shell === 'tenant'
            ? page.currentTeam?.slug
            : (page.central?.prefix ?? page.currentTeam?.slug);

    return replacement ? href.replaceAll('$this', replacement) : href;
}
