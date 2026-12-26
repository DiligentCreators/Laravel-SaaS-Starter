import { useEffect, useState } from 'react';
import { formatAbsoluteTime, formatRelativeTime } from '@/lib/relative-time';

export function RelativeTime({
    value,
    className,
}: {
    value: string | null | undefined;
    className?: string;
}) {
    const absolute = formatAbsoluteTime(value);
    const [label, setLabel] = useState(absolute);

    useEffect(() => {
        if (!value) {
            setLabel('');

            return;
        }

        const update = () => {
            setLabel(formatRelativeTime(value) || absolute);
        };

        update();

        const timer = window.setInterval(update, 60_000);

        return () => window.clearInterval(timer);
    }, [absolute, value]);

    if (!value) {
        return null;
    }

    return (
        <time className={className} dateTime={value} title={absolute}>
            {label}
        </time>
    );
}
