// Synthetic transactions for the tests, from the canonical scenario (docs/domeniu.md §9).
import type { Transaction } from './types';

const card = { id: '01jcard', name: 'Card salariu', currency: 'RON', archived: false };
const revolut = { id: '01jrevolut', name: 'Revolut EUR', currency: 'EUR', archived: false };
const savings = { id: '01jsavings', name: 'Economii', currency: 'RON', archived: false };

const kaufland = { amount_minor: 23045, currency: 'RON', formatted: '230,45\u00A0lei' };

export function transaction(overrides: Partial<Transaction> = {}): Transaction {
    return {
        id: '01jkaufland',
        kind: 'expense',
        status: 'confirmed',
        source: 'manual',
        occurred_on: '2027-01-09',
        amount: kaufland,
        counter_amount: null,
        amount_base: kaufland,
        fx: { rate: '1.00000000', rate_date: '2027-01-09', source: 'bnr', status: 'ok', estimated: false },
        account: card,
        counter_account: null,
        category: {
            id: '01jfood',
            name: 'Alimente',
            kind: 'expense',
            icon: 'shopping-cart',
            color: '#5B8F63',
            archived: false,
        },
        description: null,
        merchant: 'Kaufland',
        notes: null,
        installment_number: null,
        created_at: '2027-01-09T10:00:00+02:00',
        updated_at: '2027-01-09T10:00:00+02:00',
        ...overrides,
    };
}

export const booking = transaction({
    id: '01jbooking',
    occurred_on: '2027-01-06',
    amount: { amount_minor: 4999, currency: 'EUR', formatted: '49,99 €' },
    amount_base: { amount_minor: 24870, currency: 'RON', formatted: '248,70 lei' },
    fx: { rate: '4.97500000', rate_date: '2027-01-05', source: 'bnr', status: 'ok', estimated: false },
    account: revolut,
    category: { id: '01jtravel', name: 'Călătorii', kind: 'expense', icon: 'plane', color: '#5B8F63', archived: false },
    merchant: 'Booking',
});

export const salary = transaction({
    id: '01jsalary',
    kind: 'income',
    occurred_on: '2027-01-08',
    amount: { amount_minor: 650000, currency: 'RON', formatted: '6.500,00 lei' },
    amount_base: { amount_minor: 650000, currency: 'RON', formatted: '6.500,00 lei' },
    category: {
        id: '01jsalarycat',
        name: 'Salariu',
        kind: 'income',
        icon: 'briefcase',
        color: '#5B8F63',
        archived: false,
    },
    merchant: null,
    description: 'Salariu',
});

export const toSavings = transaction({
    id: '01jtransfer',
    kind: 'transfer',
    occurred_on: '2027-01-08',
    amount: { amount_minor: 50000, currency: 'RON', formatted: '500,00 lei' },
    counter_amount: { amount_minor: 50000, currency: 'RON', formatted: '500,00 lei' },
    amount_base: { amount_minor: 50000, currency: 'RON', formatted: '500,00 lei' },
    counter_account: savings,
    category: null,
    merchant: null,
});

export const altex = transaction({
    id: '01jaltex',
    status: 'planned',
    occurred_on: '2027-01-15',
    amount: { amount_minor: 20000, currency: 'RON', formatted: '200,00 lei' },
    amount_base: { amount_minor: 20000, currency: 'RON', formatted: '200,00 lei' },
    merchant: 'Altex',
    fx: { rate: '1.00000000', rate_date: '2027-01-15', source: 'bnr', status: 'ok', estimated: false },
});

export const accounts = { card, revolut, savings };
