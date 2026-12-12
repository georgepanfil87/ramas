import { describe, expect, it } from 'vitest';
import { convertMinor, formatRate } from './fx';

/** Same cases as tests/Unit/Domain/Fx/TransactionConverterTest.php: the T4 preview equals what the server saves. */
describe('convertMinor', () => {
    it('converts lei to a foreign currency (mockup T4: 500,00 lei → 100,50 € at 4,9750)', () => {
        expect(convertMinor(50000, '1', '4.97500000')).toBe(10050);
    });

    it('converts a foreign currency to lei', () => {
        expect(convertMinor(4999, '4.97500000', '1')).toBe(24870);
    });

    it('converts between two foreign currencies through RON, rounding once', () => {
        expect(convertMinor(10000, '4.97800000', '4.36510000')).toBe(11404);
    });

    it('rounds half up', () => {
        expect(convertMinor(1, '1', '0.08')).toBe(13);
        expect(convertMinor(100000, '1', '4.97500000')).toBe(20101);
    });

    it('handles large amounts exactly', () => {
        expect(convertMinor(999_999_999_999_999, '4.97500000', '1')).toBe(4_974_999_999_999_995);
    });

    it('has no result without valid rates or amount', () => {
        expect(convertMinor(50000, '1', '0')).toBeNull();
        expect(convertMinor(50000, 'abc', '1')).toBeNull();
        expect(convertMinor(0, '1', '4.975')).toBeNull();
        expect(convertMinor(12.5, '1', '4.975')).toBeNull();
        // 0,01 lei → 0,002 € rounds to 0: no received amount.
        expect(convertMinor(1, '1', '4.97500000')).toBeNull();
    });
});

describe('formatRate', () => {
    it('shows at least 4 decimals with a comma, as BNR publishes', () => {
        expect(formatRate('4.97500000')).toBe('4,9750');
        expect(formatRate('0.01274000')).toBe('0,01274');
        expect(formatRate('5.00000000')).toBe('5,0000');
        expect(formatRate('1')).toBe('1,0000');
    });
});
