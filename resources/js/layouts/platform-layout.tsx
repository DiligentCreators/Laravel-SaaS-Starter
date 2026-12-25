import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { PlatformSidebar } from '@/components/platform-sidebar';
import type { AppLayoutProps } from '@/types';

export default function PlatformLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    return (
        <div data-shell="central" className="min-h-svh">
            <div
                className="h-[3px] w-full bg-[var(--central-stripe)]"
                aria-hidden="true"
            />
            <AppShell variant="sidebar">
                <PlatformSidebar />
                <AppContent
                    variant="sidebar"
                    className="min-w-0 overflow-x-clip"
                >
                    <AppSidebarHeader breadcrumbs={breadcrumbs} />
                    {children}
                </AppContent>
            </AppShell>
        </div>
    );
}
