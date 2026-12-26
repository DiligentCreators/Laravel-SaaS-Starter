import { Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { WebPushOptIn } from '@/components/web-push-opt-in';
import { index, read } from '@/routes/notifications';

type AppNotification = {
    id: string;
    message: string;
    readAt: string | null;
    createdAt: string | null;
};

type Props = {
    notifications: AppNotification[];
};

export default function NotificationsIndex({ notifications }: Props) {
    return (
        <>
            <Head title="Notifications" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Notifications"
                    description="Review updates for your account"
                />

                <div className="rounded-lg border p-4">
                    <Heading
                        title="Browser notifications"
                        description="Opt in to Web Push for this browser. Nothing is requested when Web Push is disabled."
                    />
                    <div className="mt-4">
                        <WebPushOptIn />
                    </div>
                </div>

                <div className="space-y-3">
                    {notifications.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            You have no notifications yet.
                        </p>
                    ) : (
                        notifications.map((notification) => (
                            <div
                                key={notification.id}
                                className="flex items-center justify-between rounded-lg border p-4"
                            >
                                <div className="flex items-center gap-2">
                                    <span>{notification.message}</span>
                                    {notification.readAt === null ? (
                                        <Badge variant="secondary">
                                            Unread
                                        </Badge>
                                    ) : null}
                                </div>
                                {notification.readAt === null ? (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.post(
                                                read.url(notification.id),
                                            )
                                        }
                                    >
                                        Mark as read
                                    </Button>
                                ) : null}
                            </div>
                        ))
                    )}
                </div>
            </div>
        </>
    );
}

NotificationsIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Notifications',
            href: index(),
        },
    ],
});
