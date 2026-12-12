import { describe, expect, it } from 'vitest';
import { altex, booking, salary, toSavings, transaction } from './fixtures';
import {
    baseEquivalent,
    formatDayTotal,
    groupTransactions,
    rowAmount,
    transactionBadges,
    transactionSubtitle,
    transactionTitle,
} from './format';
import { rateLine } from './TransactionDetailPage';

const lei = (amount_minor: number) => ({ amount_minor, currency: 'RON', formatted: '' });

describe('amounts in rows (mockup T1)', () => {
    it('signs income with "+" and expenses with "−", transfers without a sign', () => {
        expect(rowAmount(salary, { withCurrency: false })).toBe('+6.500,00');
        expect(rowAmount(transaction(), { withCurrency: false })).toBe('−230,45');
        expect(rowAmount(toSavings, { withCurrency: false })).toBe('500,00');
    });

    it('drops "lei" on mobile but keeps foreign symbols, and shows the currency on desktop', () => {
        expect(rowAmount(booking, { withCurrency: false })).toBe('−49,99 €');
        expect(rowAmount(transaction(), { withCurrency: true })).toBe('−230,45 lei');
    });

    it('adds the RON equivalent only for foreign currencies', () => {
        expect(baseEquivalent(booking)).toBe('≈ 248,70 lei');
        expect(baseEquivalent(transaction())).toBeNull();
        expect(baseEquivalent({ ...booking, amount_base: null })).toBeNull();
    });
});

describe('titles, subtitles and badges', () => {
    it('uses the merchant, else the description, else the category; transfers name the destination', () => {
        expect(transactionTitle(transaction())).toBe('Kaufland');
        expect(transactionTitle(salary)).toBe('Salariu');
        expect(transactionTitle({ ...transaction(), merchant: null })).toBe('Alimente');
        expect(transactionTitle(toSavings)).toBe('Transfer → Economii');
    });

    it('shows category · account, or the route of a transfer', () => {
        expect(transactionSubtitle(transaction())).toBe('Alimente · Card salariu');
        expect(transactionSubtitle(toSavings)).toBe('Card salariu → Economii');
    });

    it('badges imports, receipts, foreign currency and pending conversions', () => {
        expect(transactionBadges(transaction())).toEqual([]);
        expect(transactionBadges({ ...transaction(), source: 'csv_import' }).map((b) => b.label)).toEqual(['import']);
        expect(transactionBadges({ ...transaction(), source: 'receipt' }).map((b) => b.label)).toEqual(['din bon']);
        expect(transactionBadges(booking).map((b) => b.label)).toEqual(['€']);
        expect(transactionBadges({ ...booking, fx: { ...booking.fx, status: 'pending' } }).map((b) => b.label)).toEqual(
            ['€', 'curs provizoriu'],
        );
    });
});

describe('groupTransactions', () => {
    it('puts planned rows in "Urmează" groups and confirmed ones per day, with the server\'s day totals', () => {
        const rows = [altex, transaction(), salary, toSavings, booking];
        const groups = groupTransactions(rows, [
            { date: '2027-01-09', total: lei(-23045) },
            { date: '2027-01-08', total: lei(650000) },
            { date: '2027-01-06', total: lei(-24870) },
        ]);

        expect(groups.map((g) => [g.type, g.date, g.rows.map((r) => r.id)])).toEqual([
            ['planned', '2027-01-15', ['01jaltex']],
            ['day', '2027-01-09', ['01jkaufland']],
            ['day', '2027-01-08', ['01jsalary', '01jtransfer']],
            ['day', '2027-01-06', ['01jbooking']],
        ]);
        expect(groups[2]?.type === 'day' ? groups[2].total?.amount_minor : undefined).toBe(650000);
    });

    it('formats day totals with their sign, in lei without the currency', () => {
        expect(formatDayTotal(lei(15501))).toBe('+155,01');
        expect(formatDayTotal(lei(-8720))).toBe('−87,20');
        expect(formatDayTotal(lei(0))).toBe('0,00');
    });
});

describe('T3 rate line (criterion: RON equivalent and the rate for a foreign currency)', () => {
    it('shows the equivalent and the BNR rate with its date', () => {
        expect(rateLine(booking)).toBe('≈ 248,70 lei · curs BNR 4,9750 din 5 ian 2027');
    });

    it('says when the rate is manual, estimated, pending or missing; nothing for RON', () => {
        expect(rateLine({ ...booking, fx: { ...booking.fx, source: 'manual', rate: '5.00000000' } })).toBe(
            '≈ 248,70 lei · curs introdus de tine 5,0000',
        );
        expect(rateLine({ ...booking, fx: { ...booking.fx, estimated: true } })).toBe(
            '≈ 248,70 lei · estimat cu cursul BNR 4,9750 din 5 ian 2027',
        );
        expect(rateLine({ ...booking, fx: { ...booking.fx, status: 'pending' } })).toBe(
            '≈ 248,70 lei · curs provizoriu 4,9750 din 5 ian 2027',
        );
        expect(rateLine({ ...booking, amount_base: null, fx: { ...booking.fx, rate: null, status: 'pending' } })).toBe(
            'Cursul BNR nu e încă disponibil. Echivalentul în lei apare automat.',
        );
        expect(rateLine(transaction())).toBeNull();
    });
});
