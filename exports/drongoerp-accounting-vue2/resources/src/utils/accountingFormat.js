export function formatAmount(amount) {
    return Number(amount || 0).toLocaleString('en-ET', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

export function formatShortDate(date) {
    if (!date) {
        return '-';
    }

    return String(date).split('T')[0];
}

export function formatDisplayDate(date) {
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
