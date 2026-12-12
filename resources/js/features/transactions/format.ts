// Display logic of the transaction screens (T1, T3), kept pure so it can be tested.
import { formatMinor } from '@/lib/money';
import { ro } from '@/strings/ro';
import type { DayTotal, Transaction } from './types';

const MINUS = '−';

export type AmountTone = 'income' | 'expense' | 'transfer';

/** Income in green with "+", expenses neutral with "−" (never red), transfers without a sign (prompt §2). */
export function amountTone(transaction: Transaction): AmountTone {
    return transaction.kind;
}

function signed(text: string, tone: AmountTone): string {
    if (tone === 'income') return `+${text}`;
    if (tone === 'expense') return `${MINUS}${text}`;
    return text;
}

/**
 * The amount as shown in a row. Mobile rows drop "lei" for RON ("−87,20"); foreign amounts keep their
 * symbol ("−49,99 €"). Desktop rows always show the currency.
 */
export function rowAmount(transaction: Transaction, { withCurrency }: { withCurrency: boolean }): string {
    const { amount } = transaction;
    const text = withCurrency || amount.currency !== 'RON' ? amount.formatted : formatMinor(amount.amount_minor);
    return signed(text, amountTone(transaction));
}

/** "≈ 248,70 lei" for a foreign-currency amount, null for RON or without a rate yet. */
export function baseEquivalent(transaction: Transaction): string | null {
    if (transaction.amount.currency === 'RON' || transaction.amount_base === null) return null;
    return `≈ ${transaction.amount_base.formatted}`;
}

/** The row title: merchant, else description, else the category; transfers name the destination. */
export function transactionTitle(transaction: Transaction): string {
    const text = transaction.merchant ?? transaction.description;
    if (text) return text;
    if (transaction.kind === 'transfer' && transaction.counter_account) {
        return ro.transactions.transferTo(transaction.counter_account.name);
    }
    return transaction.category?.name ?? ro.transactions.kinds[transaction.kind];
}

/** The second line: "Alimente · Card salariu", or "Card salariu → Economii" for a transfer. */
export function transactionSubtitle(transaction: Transaction): string {
    if (transaction.kind === 'transfer') {
        return ro.transactions.transferRoute(transaction.account.name, transaction.counter_account?.name ?? '');
    }
    return [transaction.category?.name, transaction.account.name].filter(Boolean).join(' · ');
}

export interface Badge {
    label: string;
    tone: 'neutral' | 'auto' | 'warning';
}

/** Small badges next to the title (T1): origin, foreign currency, a conversion still pending. */
export function transactionBadges(transaction: Transaction): Badge[] {
    const badges: Badge[] = [];
    if (transaction.source === 'receipt') badges.push({ label: ro.transactions.badges.receipt, tone: 'neutral' });
    if (transaction.source === 'csv_import') badges.push({ label: ro.transactions.badges.import, tone: 'neutral' });
    if (transaction.source === 'recurring') badges.push({ label: ro.transactions.badges.auto, tone: 'auto' });
    if (transaction.amount.currency !== 'RON') {
        badges.push({ label: currencySymbol(transaction.amount), tone: 'neutral' });
    }
    if (transaction.fx.status === 'pending') badges.push({ label: ro.transactions.badges.fxPending, tone: 'warning' });
    return badges;
}

/** "€" from "49,99 €" (the server's narrow symbol), or the ISO code. */
function currencySymbol(amount: { formatted: string; currency: string }): string {
    const symbol = amount.formatted.replace(/[\d.,\s\u2212-]/g, '');
    return symbol === '' ? amount.currency : symbol;
}

export type TransactionGroup =
    | { type: 'planned'; key: string; date: string; rows: Transaction[] }
    | { type: 'day'; key: string; date: string; rows: Transaction[]; total: DayTotal['total'] | null };

/**
 * T1 groups: planned transactions get their own "Urmează" group per day (no total), confirmed ones are
 * grouped per day with the day's total from the server (the whole day, even across pages).
 * The input is already ordered newest first.
 */
export function groupTransactions(rows: Transaction[], dayTotals: DayTotal[]): TransactionGroup[] {
    const totals = new Map(dayTotals.map((day) => [day.date, day.total]));
    const groups: TransactionGroup[] = [];

    for (const row of rows) {
        const type = row.status === 'planned' ? 'planned' : 'day';
        const key = `${type}-${row.occurred_on}`;
        const last = groups.at(-1);

        if (last?.key === key) {
            last.rows.push(row);
        } else if (type === 'planned') {
            groups.push({ type, key, date: row.occurred_on, rows: [row] });
        } else {
            groups.push({ type, key, date: row.occurred_on, rows: [row], total: totals.get(row.occurred_on) ?? null });
        }
    }

    return groups;
}

/** A day's net total: "+155,01", "−87,20" (no currency: it is always lei). */
export function formatDayTotal(total: DayTotal['total']): string {
    const minor = total.amount_minor;
    if (minor > 0) return `+${formatMinor(minor)}`;
    if (minor < 0) return `${MINUS}${formatMinor(-minor)}`;
    return formatMinor(0);
}
