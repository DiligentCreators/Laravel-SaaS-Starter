import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { destroy, store } from '@/routes/push-subscriptions';

function urlBase64ToUint8Array(base64String: string): Uint8Array<ArrayBuffer> {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding)
        .replace(/-/g, '+')
        .replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(new ArrayBuffer(rawData.length));

    for (let index = 0; index < rawData.length; index += 1) {
        outputArray[index] = rawData.charCodeAt(index);
    }

    return outputArray;
}

export function WebPushOptIn() {
    const { webPush } = usePage().props;
    const [status, setStatus] = useState<string | null>(null);
    const [processing, setProcessing] = useState(false);
    const [browserSupportsPush, setBrowserSupportsPush] = useState<
        boolean | null
    >(null);

    useEffect(() => {
        setBrowserSupportsPush(
            'serviceWorker' in navigator && 'PushManager' in window,
        );
    }, []);

    if (!webPush.ready || webPush.publicKey === null) {
        return (
            <p className="text-sm text-muted-foreground">
                Web Push is disabled or not configured. Browser notifications
                stay off until a platform admin enables it.
            </p>
        );
    }

    if (browserSupportsPush === null) {
        return (
            <p className="text-sm text-muted-foreground">
                Checking this browser for Web Push support.
            </p>
        );
    }

    if (!browserSupportsPush) {
        return (
            <p className="text-sm text-muted-foreground">
                This browser does not support Web Push.
            </p>
        );
    }

    const publicKey = webPush.publicKey;

    async function subscribe(): Promise<void> {
        setProcessing(true);
        setStatus(null);

        try {
            const registration =
                await navigator.serviceWorker.register('/sw.js');
            const permission = await Notification.requestPermission();

            if (permission !== 'granted') {
                setStatus('Notification permission was not granted.');
                return;
            }

            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(publicKey),
            });
            const payload = subscription.toJSON();

            router.post(
                store.url(),
                {
                    endpoint: payload.endpoint,
                    keys: payload.keys,
                    contentEncoding: 'aes128gcm',
                },
                {
                    preserveScroll: true,
                    onSuccess: () =>
                        setStatus('This browser is subscribed to Web Push.'),
                    onError: () =>
                        setStatus('The subscription could not be saved.'),
                },
            );
        } catch {
            setStatus('Web Push could not be enabled in this browser.');
        } finally {
            setProcessing(false);
        }
    }

    async function unsubscribe(): Promise<void> {
        setProcessing(true);
        setStatus(null);

        try {
            const registration =
                await navigator.serviceWorker.getRegistration('/sw.js');
            const subscription =
                await registration?.pushManager.getSubscription();

            if (subscription === undefined || subscription === null) {
                setStatus('This browser is not subscribed.');
                return;
            }

            const endpoint = subscription.endpoint;
            await subscription.unsubscribe();

            router.delete(destroy.url(), {
                data: { endpoint },
                preserveScroll: true,
                onSuccess: () =>
                    setStatus('This browser is no longer subscribed.'),
                onError: () =>
                    setStatus('The subscription could not be removed.'),
            });
        } catch {
            setStatus('Web Push could not be disabled in this browser.');
        } finally {
            setProcessing(false);
        }
    }

    return (
        <div className="flex flex-col gap-3">
            <div className="flex flex-wrap gap-2">
                <Button
                    type="button"
                    onClick={() => void subscribe()}
                    disabled={processing}
                >
                    Enable browser notifications
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => void unsubscribe()}
                    disabled={processing}
                >
                    Disable browser notifications
                </Button>
            </div>
            {status !== null ? (
                <p className="text-sm text-muted-foreground">{status}</p>
            ) : null}
        </div>
    );
}
