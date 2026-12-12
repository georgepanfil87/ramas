// Money on the frontend (docs/domeniu.md §1). Amounts are integer minor units (`number`, always an integer,
// safe up to Number.MAX_SAFE_INTEGER); there is no fractional arithmetic anywhere in this module.
//
// Prefer the server's `formatted` string; use these helpers for amounts typed by the user or computed locally.

/** The API shape of a sum (docs/domeniu.md §1). */
export interface MoneyJson {
    amount_minor: number;
    currency: string;
    formatted: string;
}

/** Largest amount accepted from input: 9.999.999.999.999,99 (13 integer + 2 decimal digits, far below 2^53). */
const MAX_INTEGER_DIGITS = 13;

/** Longer input cannot be a valid amount (13 digits + separators + decimals); refused before any regex. */
const MAX_INPUT_LENGTH = 32;

/**
 * Parses an amount typed in Romanian or plain notation into minor units (docs/domeniu.md §1, M2/1 decisions).
 *
 * Accepted: `1234,56`, `1.234,56`, `1 234,56`, `1234.56`, `1234`, `1.234` (= 1.234,00: a dot followed by
 * exactly 3 digits is a thousands separator), `12.345`, `0,50`.
 * `allowZero`: accept 0 (balances); amounts of transactions never are (default).
 * Rejected (null): more than 2 decimals (`12,345`, `1.2345`), negative or signed values, zero, text,
 * mixed or misplaced separators (`1,234.56`, `12.34.56`), empty input.
 */
export function parseToMinor(input: string, options: { allowZero?: boolean } = {}): number | null {
    const s = input.trim();
    if (s === '' || s.length > MAX_INPUT_LENGTH || !/^[\d., ]+$/.test(s)) {
        return null;
    }

    const commaIndex = s.indexOf(',');
    let integerPart: string;
    let fractionPart = '';

    if (commaIndex !== -1) {
        // Comma = decimal separator; "." or space may group thousands in the integer part.
        if (s.indexOf(',', commaIndex + 1) !== -1) return null;
        integerPart = s.slice(0, commaIndex);
        fractionPart = s.slice(commaIndex + 1);
        if (!/^\d{1,2}$/.test(fractionPart)) return null;
        if (!isIntegerWithGrouping(integerPart, /[. ]/)) return null;
    } else if (/\.\d{1,2}$/.test(s) && s.split('.').length === 2) {
        // A single dot followed by 1–2 digits = decimal point (1234.56). No grouping allowed then.
        [integerPart, fractionPart] = s.split('.') as [string, string];
        if (!/^\d+$/.test(integerPart)) return null;
    } else {
        // No decimals: dots or spaces can only be thousands separators (1.234, 12.345, 1 234 567).
        integerPart = s;
        if (!isIntegerWithGrouping(integerPart, /[. ]/)) return null;
    }

    const digits = integerPart.replace(/[. ]/g, '').replace(/^0+(?=\d)/, '');
    if (digits.length > MAX_INTEGER_DIGITS) {
        return null;
    }

    const minor = Number(digits) * 100 + Number(fractionPart.padEnd(2, '0'));
    // Transaction amounts are never zero (§1); a balance may be (`allowZero`, M2/3 "Sold actual").
    if (!Number.isSafeInteger(minor) || minor < 0) return null;
    return minor > 0 || options.allowZero === true ? minor : null;
}

/** "1234", "1.234", "1 234 567": digits, optionally grouped by 3 with one kind of separator. */
function isIntegerWithGrouping(value: string, separators: RegExp): boolean {
    if (/^\d+$/.test(value)) return true;
    const separator = value.match(separators)?.[0];
    if (separator === undefined) return false;
    const groups = value.split(separator);
    return (
        groups.length > 1 &&
        /^\d{1,3}$/.test(groups[0] ?? '') &&
        groups.slice(1).every((group) => /^\d{3}$/.test(group))
    );
}

/** 123456 → "1234.56", -4999 → "-49.99": an exact decimal string for Intl (no division). */
function toDecimalString(minor: number): string {
    if (!Number.isSafeInteger(minor)) {
        // No value in the message: amounts must not reach error reports or logs (CLAUDE.md §6).
        throw new RangeError('Amount must be a safe integer number of minor units.');
    }
    const digits = String(Math.abs(minor)).padStart(3, '0');
    return `${minor < 0 ? '-' : ''}${digits.slice(0, -2)}.${digits.slice(-2)}`;
}

const numberFormat = new Intl.NumberFormat('ro-RO', {
    useGrouping: 'always',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

const currencyFormats = new Map<string, Intl.NumberFormat>();

function currencyFormat(currency: string): Intl.NumberFormat {
    let format = currencyFormats.get(currency);
    if (format === undefined) {
        format = new Intl.NumberFormat('ro-RO', {
            style: 'currency',
            currency,
            currencyDisplay: 'narrowSymbol',
            useGrouping: 'always',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
        currencyFormats.set(currency, format);
    }
    return format;
}

/** 123456 → "1.234,56" (no currency; the component adds it). */
export function formatMinor(minor: number): string {
    return numberFormat.format(toDecimalString(minor) as Intl.StringNumericLiteral);
}

/**
 * 123456 RON → "1.234,56 lei", 4999 EUR → "49,99 €" (narrow symbol; ISO code where there is none, e.g. CHF).
 * Same output as the server's `formatted` (app/Domain/Money/MoneyFormatter.php).
 */
export function formatMoney(minor: number, currency: string): string {
    return currencyFormat(currency).format(toDecimalString(minor) as Intl.StringNumericLiteral);
}
