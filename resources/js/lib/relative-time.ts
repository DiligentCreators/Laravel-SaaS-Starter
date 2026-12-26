const DISPLAY_LOCALE = 'en-US';
const DISPLAY_TIME_ZONE = 'UTC';

const dateFormatter = new Intl.DateTimeFormat(DISPLAY_LOCALE, {
    timeZone: DISPLAY_TIME_ZONE,
    year: 'numeric',
    month: 'short',
    day: 'numeric',
});

const dateTimeFormatter = new Intl.DateTimeFormat(DISPLAY_LOCALE, {
    timeZone: DISPLAY_TIME_ZONE,
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    timeZoneName: 'short',
});

const relativeFormatter = new Intl.RelativeTimeFormat(DISPLAY_LOCALE, {
    numeric: 'auto',
});

const countFormatter = new Intl.NumberFormat(DISPLAY_LOCALE);

function parseDate(value: string): Date | null {
    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return null;
    }

    return date;
}

export function formatCount(value: number): string {
    return countFormatter.format(value);
}

export function formatRelativeTime(
    value: string | null | undefined,
    now: number = Date.now(),
): string {
    if (!value) {
        return '';
    }

    const date = parseDate(value);

    if (!date) {
        return value;
    }

    const deltaSeconds = Math.round((date.getTime() - now) / 1000);
    const abs = Math.abs(deltaSeconds);

    if (abs < 60) {
        return relativeFormatter.format(deltaSeconds, 'second');
    }

    const minutes = Math.round(deltaSeconds / 60);

    if (Math.abs(minutes) < 60) {
        return relativeFormatter.format(minutes, 'minute');
    }

    const hours = Math.round(deltaSeconds / 3600);

    if (Math.abs(hours) < 24) {
        return relativeFormatter.format(hours, 'hour');
    }

    const days = Math.round(deltaSeconds / 86400);

    if (Math.abs(days) < 30) {
        return relativeFormatter.format(days, 'day');
    }

    return dateFormatter.format(date);
}

export function formatAbsoluteTime(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    const date = parseDate(value);

    if (!date) {
        return value;
    }

    return dateTimeFormatter.format(date);
}

export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    const date = parseDate(value);

    if (!date) {
        return value;
    }

    return dateFormatter.format(date);
}
