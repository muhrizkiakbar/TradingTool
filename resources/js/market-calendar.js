export default function marketCalendar(rows, initialDay) {
    return {
        rows, day: initialDay, currency: 'all', impact: 'all', search: '',
        matches(row) {
            return (this.day === 'all' || this.day === row.day)
                && (this.currency === 'all' || this.currency === row.currency)
                && (this.impact === 'all' || this.impact === row.impact)
                && row.text.includes(this.search.trim().toLocaleLowerCase('id'));
        },
        get visible() { return this.rows.filter(row => this.matches(row)); },
        get dayCounts() {
            return this.visible.reduce((counts, row) => {
                counts[row.day] = (counts[row.day] ?? 0) + 1;
                return counts;
            }, {});
        },
        get activeFilters() { return this.day !== 'all' || this.currency !== 'all' || this.impact !== 'all' || this.search !== ''; },
        reset() { this.day = this.currency = this.impact = 'all'; this.search = ''; },
    };
}
