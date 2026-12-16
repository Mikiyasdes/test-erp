export function formatAmount(amount: string | number): string {
    return Number(amount || 0).toLocaleString('en-ET', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

export function formatShortDate(date: string | null | undefined): string {
    if (!date) {
        return '-';
    }

    const isoDate = date.split('T')[0];
    return isoDate;
}

export function formatDisplayDate(date: string | null | undefined): string {
    if (!date) {
        return '-';
    }

    return new Date(date).toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        timeZone: 'UTC',
    });
}
