import { usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import Heading from '@/components/heading';
import { PageTabs } from '@/components/page-tabs';
import { toUrl } from '@/lib/utils';
import { index as apiTokens } from '@/routes/api-tokens';
import { edit as editAppearance } from '@/routes/appearance';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { url, props } = usePage();
    const modules = props.product?.modules;
    const path = url.split('?')[0] ?? '';

    const tabs = [
        { id: 'profile', label: 'Profile', href: edit.url() },
        { id: 'security', label: 'Security', href: editSecurity.url() },
        ...(modules?.api !== false
            ? [{ id: 'api', label: 'API tokens', href: apiTokens.url() }]
            : []),
        { id: 'appearance', label: 'Appearance', href: editAppearance.url() },
    ];

    const active =
        tabs.find((tab) => {
            const href = toUrl(tab.href);
            const tabPath = href.startsWith('http')
                ? new URL(href).pathname
                : href.split('?')[0];

            return path === tabPath || path.startsWith(`${tabPath}/`);
        })?.id ?? 'profile';

    return (
        <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-6">
            <Heading
                title="Settings"
                description="Manage your profile and account settings"
            />
            <PageTabs tabs={tabs} active={active} />
            <section className="space-y-12">{children}</section>
        </div>
    );
}
