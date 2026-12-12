// Exchange-rate helpers for the UI (docs/domeniu.md §2). Rates arrive as decimal strings ("4.97500000");
// all arithmetic is on BigInt, never on binary fractions.

const RATE_SCALE = 8;

/** "4.97500000" → 497500000n (the rate × 10^8). Null for anything else. */
function scaledRate(rate: string): bigint | null {
    const match = /^(\d+)(?:\.(\d{1,8}))?$/.exec(rate.trim());
    if (!match) return null;
    const scaled = BigInt((match[1] ?? '0') + (match[2] ?? '').padEnd(RATE_SCALE, '0'));
    return scaled > 0n ? scaled : null;
}

/**
 * The received amount of a transfer between currencies, as the server computes it by default (M2/4):
 * amount × fromRate / toRate (rates for 1 unit, in lei), rounded half up once. Null without both rates.
 */
export function convertMinor(amountMinor: number, fromRate: string, toRate: string): number | null {
    const from = scaledRate(fromRate);
    const to = scaledRate(toRate);
    if (from === null || to === null || !Number.isSafeInteger(amountMinor) || amountMinor <= 0) return null;

    const numerator = BigInt(amountMinor) * from;
    // Half up for positive values: floor((2n + d) / 2d).
    const result = (2n * numerator + to) / (2n * to);
    // 0 is not a valid received amount (amounts are positive, §1): the user types it instead.
    return result > 0n && result <= BigInt(Number.MAX_SAFE_INTEGER) ? Number(result) : null;
}

/** "4.97500000" → "4,9750" (at least 4 decimals, as BNR publishes them); "1" → "1,0000". */
export function formatRate(rate: string): string {
    const [integer = '0', fraction = ''] = rate.split('.');
    const trimmed = fraction.replace(/0+$/, '').padEnd(4, '0');
    return `${integer},${trimmed}`;
}
