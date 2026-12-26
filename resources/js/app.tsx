import { createInertiaApp, router } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import PlatformLayout from '@/layouts/platform-layout';
import PublicLayout from '@/layouts/public-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { setUrlDefaults } from '@/wayfinder';
import { configureEcho } from '@laravel/echo-react';

configureEcho({
    broadcaster: 'reverb',
});

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

function syncUrlDefaults(props: {
    central?: { prefix?: string };
    currentTeam?: { slug?: string } | null;
}): void {
    setUrlDefaults({
        central_prefix: props.central?.prefix,
        current_team: props.currentTeam?.slug,
        team: props.currentTeam?.slug,
    });
}

function applyBrandTheme(theme?: { css?: string }): void {
    if (typeof document === 'undefined' || typeof theme?.css !== 'string') {
        return;
    }

    const tag = document.getElementById('brand-theme');

    if (tag) {
        tag.textContent = theme.css;
    }
}

function bootstrapUrlDefaultsFromDocument(): void {
    if (typeof document === 'undefined') {
        return;
    }

    const script = document.querySelector(
        'script[data-page][type="application/json"]',
    );
    const raw =
        script?.textContent ?? document.getElementById('app')?.dataset.page;

    if (!raw) {
        return;
    }

    try {
        const page = JSON.parse(raw) as {
            props?: {
                central?: { prefix?: string };
                currentTeam?: { slug?: string } | null;
            };
        };

        if (page.props) {
            syncUrlDefaults(page.props);
        }
    } catch {
        // withApp still sets defaults before the first client render.
    }
}

bootstrapUrlDefaultsFromDocument();

router.on('navigate', (event) => {
    syncUrlDefaults(event.detail.page.props);
    applyBrandTheme(
        event.detail.page.props.theme as { css?: string } | undefined,
    );
});

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
            case name === 'privacy':
            case name === 'terms':
            case name === 'contact':
                return PublicLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            case name.startsWith('platform/'):
                return PlatformLayout;
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app, { page }) {
        syncUrlDefaults(page.props);
        applyBrandTheme(page.props.theme as { css?: string } | undefined);

        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#DF163E',
    },
});

// This will set light / dark mode on load...
initializeTheme();
