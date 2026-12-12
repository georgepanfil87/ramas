import { describe, expect, it } from 'vitest';
import { formatDayHeader, formatLongDate, formatPickedDate, formatShortDate, monthRange, todayIn } from './dates';

describe('todayIn', () => {
    it("is today in the user's time zone, not the browser's", () => {
        // 23:30 UTC on 14 January is already 01:30 on the 15th in Bucharest.
        const now = new Date('2027-01-14T23:30:00Z');
        expect(todayIn('Europe/Bucharest', now)).toBe('2027-01-15');
        expect(todayIn('America/New_York', now)).toBe('2027-01-14');
    });
});

describe('Romanian date labels (mockup T1/T3), without dots', () => {
    it('formats day headers, short and long dates', () => {
        expect(formatDayHeader('2027-01-13')).toBe('Mie, 13 ian');
        expect(formatShortDate('2027-01-15')).toBe('15 ian');
        expect(formatLongDate('2027-01-06')).toBe('Mie, 6 ian 2027');
    });

    it('names today and yesterday in the date row of T2', () => {
        const labels = { today: 'Azi', yesterday: 'Ieri' };
        expect(formatPickedDate('2027-01-14', '2027-01-14', labels)).toBe('Azi, 14 ian');
        expect(formatPickedDate('2027-01-13', '2027-01-14', labels)).toBe('Ieri, 13 ian');
        expect(formatPickedDate('2027-01-08', '2027-01-14', labels)).toBe('Vin, 8 ian');
        expect(formatPickedDate('2027-01-01', '2027-01-01', labels)).toBe('Azi, 1 ian');
        expect(formatPickedDate('2026-12-31', '2027-01-01', labels)).toBe('Ieri, 31 dec');
    });
});

describe('monthRange', () => {
    it('gives this month and the previous one', () => {
        expect(monthRange('2027-01-14')).toEqual({ from: '2027-01-01', to: '2027-01-31' });
        expect(monthRange('2027-01-14', -1)).toEqual({ from: '2026-12-01', to: '2026-12-31' });
        expect(monthRange('2028-03-31', -1)).toEqual({ from: '2028-02-01', to: '2028-02-29' });
    });
});
