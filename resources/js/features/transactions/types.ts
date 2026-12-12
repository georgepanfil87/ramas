import type { MoneyJson } from '@/lib/money';

export type TransactionKind = 'income' | 'expense' | 'transfer';
export type TransactionStatus = 'planned' | 'confirmed' | 'skipped';
export type TransactionSource = 'manual' | 'recurring' | 'installment' | 'csv_import' | 'receipt';

export interface AccountRef {
    id: string;
    name: string;
    currency: string;
    archived: boolean;
}

export interface CategoryRef {
    id: string;
    name: string;
    kind: 'income' | 'expense';
    icon: string;
    color: string;
    archived: boolean;
}

/** Mirrors app/Http/Resources/TransactionResource.php. */
export interface Transaction {
    id: string;
    kind: TransactionKind;
    status: TransactionStatus;
    source: TransactionSource;
    occurred_on: string;
    amount: MoneyJson;
    counter_amount: MoneyJson | null;
    amount_base: MoneyJson | null;
    fx: {
        rate: string | null;
        rate_date: string | null;
        source: 'bnr' | 'manual';
        status: 'ok' | 'pending';
        estimated: boolean;
    };
    account: AccountRef;
    counter_account: AccountRef | null;
    category: CategoryRef | null;
    description: string | null;
    merchant: string | null;
    notes: string | null;
    installment_number: number | null;
    created_at: string;
    updated_at: string;
}

export interface DayTotal {
    date: string;
    total: MoneyJson;
}

export interface TransactionsPage {
    data: Transaction[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        summary: { confirmed_count: number; planned_count: number; spent: MoneyJson };
        day_totals: DayTotal[];
    };
}

export interface TransactionFilters {
    from?: string;
    to?: string;
    account_id?: string;
    category_id?: string;
    kind?: TransactionKind;
    q?: string;
}

/** Body of POST /transactions (and PATCH, partially). Amounts are integer minor units. */
export interface TransactionInput {
    kind: TransactionKind;
    occurred_on: string;
    amount_minor: number;
    account_id: string;
    category_id?: string | null;
    counter_account_id?: string | null;
    counter_amount_minor?: number | null;
    description?: string | null;
    merchant?: string | null;
    notes?: string | null;
}

export interface FxRate {
    currency: string;
    date: string;
    rate: string | null;
    rate_date: string | null;
    source: 'bnr' | 'manual';
    status: 'ok' | 'pending';
    estimated: boolean;
}
