// Calendar dates (no time) as 'YYYY-MM-DD' strings, as the API sends them (CLAUDE.md §4).
// "Today" is today in the user's time zone (users.timezone), never the browser's.
import { addMonths, endOfMonth, format, parseISO, startOfMonth, subDays } from 'date-fns';
import { ro as roLocale } from 'date-fns/locale';

/** 'YYYY-MM-DD' of today in `timeZone` (en-CA formats dates as ISO). */
export function todayIn(timeZone: string, now: Date = new Date()): string {
    return new Intl.DateTimeFormat('en-CA', { timeZone, year: 'numeric', month: '2-digit', day: '2-digit' }).format(
        now,
    );
}

/** date-fns' Romanian short names carry a dot ("ian.", "mie."); the mockups write them without. */
function short(date: string, pattern: string): string {
    return format(parseISO(date), pattern, { locale: roLocale }).replace(/\./g, '');
}

function capitalize(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}

/** '2027-01-13' → 'Mie, 13 ian' (T1 day headers are shown in capitals by CSS). */
export function formatDayHeader(date: string): string {
    return capitalize(short(date, 'EEE, d MMM'));
}

/** '2027-01-13' → '13 ian' (T1 desktop, T3). */
export function formatShortDate(date: string): string {
    return short(date, 'd MMM');
}

/** '2027-01-06' → 'Mie, 6 ian 2027' (T3). */
export function formatLongDate(date: string): string {
    return capitalize(short(date, 'EEE, d MMM yyyy'));
}

/** '2027-01-06' → '6 ian 2027'. */
export function formatDate(date: string): string {
    return short(date, 'd MMM yyyy');
}

/** T2/T4 date row: 'Azi, 14 ian', 'Ieri, 13 ian', or 'Vin, 8 ian'. */
export function formatPickedDate(date: string, today: string, labels: { today: string; yesterday: string }): string {
    const yesterday = format(subDays(parseISO(today), 1), 'yyyy-MM-dd');
    if (date === today) return `${labels.today}, ${formatShortDate(date)}`;
    if (date === yesterday) return `${labels.yesterday}, ${formatShortDate(date)}`;
    return formatDayHeader(date);
}

/** First and last day of the month of `date`, shifted by `offset` months. */
export function monthRange(date: string, offset = 0): { from: string; to: string } {
    const month = addMonths(parseISO(date), offset);
    return {
        from: format(startOfMonth(month), 'yyyy-MM-dd'),
        to: format(endOfMonth(month), 'yyyy-MM-dd'),
    };
}
