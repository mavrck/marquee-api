/** "feeds.arstechnica.com" from a full URL; the URL itself if it can't be parsed. */
export function hostOf(url: string): string {
    try {
        return new URL(url).host;
    } catch {
        return url;
    }
}

/** "3 hours ago", using the browser's language. */
export function timeAgo(iso: string, now: Date = new Date()): string {
    const seconds = Math.round((new Date(iso).getTime() - now.getTime()) / 1000);
    const units: Array<[Intl.RelativeTimeFormatUnit, number]> = [
        ['year', 31_536_000],
        ['month', 2_592_000],
        ['day', 86_400],
        ['hour', 3_600],
        ['minute', 60],
    ];
    const format = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });

    for (const [unit, size] of units) {
        if (Math.abs(seconds) >= size) {
            return format.format(Math.round(seconds / size), unit);
        }
    }

    return format.format(0, 'minute');
}

/** "Ars Technica, CBS News and 2 more" style summaries. */
export function listOf(names: string[], max = 3): string {
    const list = new Intl.ListFormat(undefined, { style: 'long', type: 'conjunction' });

    if (names.length <= max) {
        return list.format(names);
    }

    return list.format([...names.slice(0, max), `${names.length - max} more`]);
}

/** Seconds as a clock-style length: "0:30", "2:50", "1:02:30". */
export function clockDuration(totalSeconds: number): string {
    const seconds = Math.max(0, Math.round(totalSeconds));
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = String(seconds % 60).padStart(2, '0');

    return h > 0 ? `${h}:${String(m).padStart(2, '0')}:${s}` : `${m}:${s}`;
}

/** Seconds in words for screen readers and summaries: "2 minutes 50 seconds". */
export function spokenDuration(totalSeconds: number): string {
    const seconds = Math.max(0, Math.round(totalSeconds));
    const parts: string[] = [];
    const units: Array<[Intl.NumberFormatOptions['unit'], number]> = [
        ['hour', 3600],
        ['minute', 60],
        ['second', 1],
    ];
    let rest = seconds;

    for (const [unit, size] of units) {
        const value = Math.floor(rest / size);
        rest %= size;

        if (value > 0 || (unit === 'second' && parts.length === 0)) {
            parts.push(new Intl.NumberFormat(undefined, { style: 'unit', unit, unitDisplay: 'long' }).format(value));
        }
    }

    return parts.join(' ');
}
