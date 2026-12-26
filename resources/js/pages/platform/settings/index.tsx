import { Head } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import Heading from '@/components/heading';
import { PageTabs } from '@/components/page-tabs';
import {
    PlatformKpiStrip,
    type PlatformKpis,
} from '@/components/platform-kpi-strip';
import PlatformAppearanceEdit from '@/pages/platform/appearance/edit';
import PlatformBillingIndex from '@/pages/platform/billing/index';
import PlatformMailEdit from '@/pages/platform/mail/edit';
import PlatformProductEdit from '@/pages/platform/product/edit';
import PlatformWebPushEdit from '@/pages/platform/web-push/edit';
import { settings } from '@/routes/platform';
import type { StoredTheme, ThemePresetOption } from '@/types/theme';

type TabId = 'general' | 'appearance' | 'routing' | 'mail' | 'billing' | 'push';

type Props = {
    tab: TabId;
    kpis?: PlatformKpis;
    product: ComponentProps<typeof PlatformProductEdit>;
    appearance: {
        settings: {
            preset: string;
            light: StoredTheme['light'];
            dark: StoredTheme['dark'];
            allow_workspace_theme_override: boolean;
        };
        presets: ThemePresetOption[];
        defaults: StoredTheme;
        cascade: {
            inherit: number;
            custom: number;
        };
        contrast?: {
            light: unknown;
            dark: unknown;
        };
    };
    mail: ComponentProps<typeof PlatformMailEdit>;
    billing: ComponentProps<typeof PlatformBillingIndex>;
    push: ComponentProps<typeof PlatformWebPushEdit>;
};

const TABS: { id: TabId; label: string }[] = [
    { id: 'general', label: 'General' },
    { id: 'appearance', label: 'Appearance' },
    { id: 'routing', label: 'Routing' },
    { id: 'mail', label: 'Mail' },
    { id: 'billing', label: 'Billing' },
    { id: 'push', label: 'Web Push' },
];

export default function PlatformSettingsIndex({
    tab,
    kpis,
    product,
    appearance,
    mail,
    billing,
    push,
}: Props) {
    const tabs = TABS.map((item) => ({
        id: item.id,
        label: item.label,
        href: settings.url(undefined, { query: { tab: item.id } }),
    }));

    return (
        <>
            <Head title="Platform Settings" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Platform Settings"
                    description="Configure platform-wide defaults for every workspace."
                />

                {kpis ? <PlatformKpiStrip kpis={kpis} /> : null}

                <PageTabs tabs={tabs} active={tab} />

                {tab === 'general' ? (
                    <PlatformProductEdit
                        {...product}
                        embedded
                        section="general"
                    />
                ) : null}
                {tab === 'routing' ? (
                    <PlatformProductEdit
                        {...product}
                        embedded
                        section="routing"
                    />
                ) : null}
                {tab === 'appearance' ? (
                    <PlatformAppearanceEdit
                        {...appearance}
                        embedded
                        prefix={product.settings.central_prefix}
                        identification={product.settings.identification}
                        identifications={product.identifications}
                    />
                ) : null}
                {tab === 'mail' ? (
                    <PlatformMailEdit {...mail} embedded />
                ) : null}
                {tab === 'billing' ? (
                    <PlatformBillingIndex
                        {...billing}
                        embedded
                        productSettings={product.settings}
                    />
                ) : null}
                {tab === 'push' ? (
                    <PlatformWebPushEdit {...push} embedded />
                ) : null}
            </div>
        </>
    );
}

PlatformSettingsIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Platform Settings',
            href: settings(),
        },
    ],
});
