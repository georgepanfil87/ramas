import { describe, expect, it } from 'vitest';
import cases from '../../../tests/Fixtures/money-format-cases.json';
import { formatMinor, formatMoney, parseToMinor } from './money';

describe('parseToMinor', () => {
    it.each([
        ['1.234,56', 123456],
        ['1234,56', 123456],
        ['1234.56', 123456],
        ['1234', 123400],
        ['1 234,56', 123456],
        ['1.234', 123400], // dot + exactly 3 digits = thousands separator (M2/1 decision)
        ['12.345', 1234500],
        ['1.234.567,89', 123456789],
        ['0,5', 50],
        ['0,05', 5],
        ['0.01', 1],
        ['  49,99 ', 4999],
        ['007', 700],
        ['9.999.999.999.999,99', 999999999999999],
    ])('accepts %s → %i', (input, minor) => {
        expect(parseToMinor(input)).toBe(minor);
    });

    it.each([
        ['12,345', 'more than 2 decimals'],
        ['1.2345', 'more than 2 decimals with a dot'],
        ['1234,567', 'more than 2 decimals'],
        ['-5', 'negative'],
        ['+5', 'signed'],
        ['0', 'zero'],
        ['0,00', 'zero with decimals'],
        ['0.0', 'zero with a dot'],
        ['abc', 'text'],
        ['12a', 'text mixed with digits'],
        ['5 lei', 'unit in the input'],
        ['', 'empty'],
        ['   ', 'only spaces'],
        ['1,234.56', 'English notation'],
        ['12.34.56', 'misplaced dots'],
        ['1.23,45', 'thousands group of 2'],
        ['1,2,3', 'several commas'],
        ['1.234 567', 'mixed grouping separators'],
        ['10000000000000,00', 'too large'],
        ['1'.repeat(33), 'longer than any valid amount'],
    ])('rejects %s (%s)', (input) => {
        expect(parseToMinor(input)).toBeNull();
    });
});

describe('parseToMinor with allowZero (balances)', () => {
    it.each([
        ['0', 0],
        ['0,00', 0],
        ['212,40', 21240],
    ])('accepts %s → %i', (input, minor) => {
        expect(parseToMinor(input, { allowZero: true })).toBe(minor);
    });

    it.each(['-5', 'abc', '12,345', ''])('still rejects %s', (input) => {
        expect(parseToMinor(input, { allowZero: true })).toBeNull();
    });
});

describe('formatMoney', () => {
    it.each(cases)('$minor $currency → $formatted ($note)', ({ minor, currency, formatted }) => {
        expect(formatMoney(minor, currency)).toBe(formatted);
    });

    it('formats RON with "lei" and EUR with "€"', () => {
        expect(formatMoney(123456, 'RON')).toBe('1.234,56 lei');
        expect(formatMoney(4999, 'EUR')).toBe('49,99 €');
    });

    it('refuses non-integer amounts instead of rounding them, without the value in the message', () => {
        expect(() => formatMoney(12.5, 'RON')).toThrow(
            new RangeError('Amount must be a safe integer number of minor units.'),
        );
    });
});

describe('formatMinor', () => {
    it.each([
        [0, '0,00'],
        [5, '0,05'],
        [150000, '1.500,00'],
        [-24000, '-240,00'],
        [1234567890123456, '12.345.678.901.234,56'],
    ])('%i → %s', (minor, formatted) => {
        expect(formatMinor(minor)).toBe(formatted);
    });
});
