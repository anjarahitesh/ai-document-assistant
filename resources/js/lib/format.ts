const numberFormat = new Intl.NumberFormat('en-GB');
const dateTimeFormat = new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
});

/** 1 → "1 page", 1200 → "1,200 pages" */
export function formatCount(count: number, singular: string, plural = `${singular}s`) {
    return `${numberFormat.format(count)} ${count === 1 ? singular : plural}`;
}

export function formatDateTime(isoDateTime: string) {
    return dateTimeFormat.format(new Date(isoDateTime));
}
