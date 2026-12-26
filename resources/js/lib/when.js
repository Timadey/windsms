// Sending hours are Lagos hours, so every time is shown in Lagos time.
const zone = { timeZone: 'Africa/Lagos' };
const dayNumber = (date) =>
    Math.floor((date.getTime() + 60 * 60 * 1000) / (24 * 60 * 60 * 1000));

export const daysFromToday = (value) => dayNumber(new Date(value)) - dayNumber(new Date());

export function formatTime(value) {
    return new Date(value).toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        ...zone,
    });
}

/** "24 Dec", with the year only when it is not this one. */
export function formatDay(value) {
    const date = new Date(value);
    const year = (d) => d.toLocaleDateString('en-GB', { year: 'numeric', ...zone });

    return date.toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        ...(year(date) === year(new Date()) ? {} : { year: 'numeric' }),
        ...zone,
    });
}

/** "Today, 9:02 AM", "Saturday, 9:00 AM" or "24 Dec". */
export function formatWhen(value) {
    if (!value) return '';

    const days = daysFromToday(value);
    const near = { '-1': 'Yesterday', 0: 'Today', 1: 'Tomorrow' }[days];

    if (near) return `${near}, ${formatTime(value)}`;
    if (days > 1 && days < 7) {
        const weekday = new Date(value).toLocaleDateString('en-GB', { weekday: 'long', ...zone });
        return `${weekday}, ${formatTime(value)}`;
    }

    return days > 0 ? `${formatDay(value)}, ${formatTime(value)}` : formatDay(value);
}

/** The heading a day belongs under in a history list. */
export function dayGroup(value) {
    const days = -daysFromToday(value);
    const weekday = (d) =>
        (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].indexOf(
            d.toLocaleDateString('en-GB', { weekday: 'short', ...zone }),
        ) + 7) % 7;
    const today = weekday(new Date());

    if (days <= 0) return 'Today';
    if (days === 1) return 'Yesterday';
    if (days <= today) return 'This week';
    if (days <= today + 7) return 'Last week';

    return new Date(value).toLocaleDateString('en-GB', { month: 'long', year: 'numeric', ...zone });
}
