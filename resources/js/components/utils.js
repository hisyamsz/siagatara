export function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

export function magnitudeColor(magnitude) {
    if (magnitude >= 5.5) {
        return '#C93524';
    }
    if (magnitude >= 4.5) {
        return '#A8620B';
    }

    return '#1B6B46';
}
