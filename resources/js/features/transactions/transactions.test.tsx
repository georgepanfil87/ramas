import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { createMemoryRouter, Outlet, RouterProvider, useLocation } from 'react-router';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { Account } from '@/features/accounts/queries';
import type { User } from '@/features/auth/types';
import type { Category } from '@/features/categories/queries';
import { jsonResponse } from '@/test/renderWithProviders';
import { altex, booking, salary, toSavings, transaction } from './fixtures';
import { TransactionDetailPage } from './TransactionDetailPage';
import { TransactionSheetProvider } from './TransactionSheet';
import { TransactionsPage } from './TransactionsPage';
import type { Transaction, TransactionsPage as Page } from './types';

const user: User = {
    id: '01juser',
    name: 'Andrei Popescu',
    email: 'andrei@exemplu.ro',
    email_verified: true,
    base_currency: 'RON',
    salary_day: 10,
    cycle_mode: 'salary',
    include_carryover: true,
    timezone: 'Europe/Bucharest',
    onboarded_at: null,
};

function account(id: string, name: string, currency: string): Account {
    return {
        id,
        name,
        type: 'current',
        currency,
        opening_balance: { amount_minor: 0, currency, formatted: '0,00' },
        balance: { amount_minor: 0, currency, formatted: '0,00' },
        balance_base: null,
        balance_fx: null,
        opening_date: '2026-10-01',
        archived_at: null,
        currency_locked: false,
        deletable: true,
    };
}

const accounts = [account('01jcard', 'Card salariu', 'RON'), account('01jrevolut', 'Revolut EUR', 'EUR')];

function category(id: string, name: string, kind: 'income' | 'expense' = 'expense'): Category {
    return { id, name, kind, icon: 'tag', color: '#5B8F63', archived_at: null, deletable: true };
}

const expenseCategories = [
    category('01jfood', 'Alimente'),
    category('01jrest', 'Restaurante și livrări'),
    category('01jtransport', 'Transport și combustibil'),
    category('01jhome', 'Locuință'),
    category('01jutil', 'Utilități'),
    category('01jsubs', 'Abonamente'),
    category('01jelec', 'Casă și electronice'),
    category('01jtravel', 'Călătorii'),
    category('01jother', 'Alte cheltuieli'),
];

function page(rows: Transaction[], extra: Partial<Page['meta']> = {}): Page {
    return {
        data: rows,
        meta: {
            current_page: 1,
            last_page: 1,
            per_page: 50,
            total: rows.length,
            summary: {
                confirmed_count: 0,
                planned_count: 0,
                spent: { amount_minor: 0, currency: 'RON', formatted: '0,00 lei' },
            },
            day_totals: [],
            ...extra,
        },
    };
}

const fetchMock = vi.fn<typeof fetch>();
let routes: Record<string, () => Response | Promise<Response>> = {};

function respond(url: string, init?: RequestInit): Response | Promise<Response> {
    const path = url.replace(/^.*\/api\/v1/, '');
    const method = init?.method ?? 'GET';
    const handler = routes[`${method} ${path.split('?')[0]}`];
    return handler ? handler() : jsonResponse(404, { message: 'Resursa nu a fost găsită.', errors: {} });
}

function Probe() {
    const location = useLocation();
    return <output data-testid="location">{location.pathname + location.search}</output>;
}

function Shell() {
    return (
        <TransactionSheetProvider user={user}>
            <Outlet context={user} />
            <Probe />
        </TransactionSheetProvider>
    );
}

function renderApp(path: string) {
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } });
    const router = createMemoryRouter(
        [
            {
                element: <Shell />,
                children: [
                    { path: '/transactions', element: <TransactionsPage /> },
                    { path: '/transactions/:id', element: <TransactionDetailPage /> },
                ],
            },
        ],
        { initialEntries: [path] },
    );
    return render(
        <QueryClientProvider client={queryClient}>
            <RouterProvider router={router} />
        </QueryClientProvider>,
    );
}

function sent(method: string): Record<string, unknown> {
    const call = fetchMock.mock.calls.find(([, init]) => init?.method === method);
    return JSON.parse(String(call?.[1]?.body)) as Record<string, unknown>;
}

beforeEach(() => {
    // "Today" is Thursday 14 January 2027 (docs/domeniu.md §9); only Date is faked, timers stay real.
    vi.useFakeTimers({ toFake: ['Date'] });
    vi.setSystemTime(new Date('2027-01-14T13:00:00Z'));
    document.cookie = 'XSRF-TOKEN=test-token; path=/';
    window.localStorage.clear();
    fetchMock.mockReset();
    fetchMock.mockImplementation((input, init) => Promise.resolve(respond(String(input), init)));
    vi.stubGlobal('fetch', fetchMock);
    routes = {
        'GET /accounts': () => jsonResponse(200, { data: accounts }),
        'GET /categories': () => jsonResponse(200, { data: expenseCategories }),
        'GET /transactions': () => jsonResponse(200, page([])),
    };
});

afterEach(() => {
    cleanup();
    vi.useRealTimers();
    vi.unstubAllGlobals();
});

describe('T1 Listă tranzacții', () => {
    it('shows the skeleton while loading', () => {
        routes['GET /transactions'] = () => new Promise<Response>(() => undefined);
        renderApp('/transactions');

        expect(screen.getByLabelText('Se încarcă lista…').getAttribute('aria-busy')).toBe('true');
    });

    it('shows the empty state, which opens T2', async () => {
        renderApp('/transactions');

        expect(await screen.findByText('Nicio tranzacție încă')).toBeTruthy();
        fireEvent.click(screen.getByRole('button', { name: 'Adaugă o tranzacție' }));
        expect(await screen.findByRole('dialog', { name: 'Adaugă tranzacție' })).toBeTruthy();
    });

    it('says when filters match nothing, without the empty state', async () => {
        renderApp('/transactions?kind=income');

        expect(await screen.findByText('Nicio tranzacție nu se potrivește căutării sau filtrelor.')).toBeTruthy();
        expect(screen.queryByText('Nicio tranzacție încă')).toBeNull();
    });

    it('groups rows: planned first ("Urmează"), then days with their totals', async () => {
        routes['GET /transactions'] = () =>
            jsonResponse(
                200,
                page([altex, transaction(), salary, toSavings, booking], {
                    day_totals: [
                        { date: '2027-01-09', total: { amount_minor: -23045, currency: 'RON', formatted: '' } },
                        { date: '2027-01-08', total: { amount_minor: 650000, currency: 'RON', formatted: '' } },
                    ],
                }),
            );
        renderApp('/transactions');

        const upcoming = (await screen.findByText('Urmează · 15 ian')).closest('section');
        expect(upcoming && within(upcoming).getByText('Altex')).toBeTruthy();

        // The day total in the header and the row's amount.
        const saturday = screen.getByText('Sâm, 9 ian').closest('section');
        expect(saturday && within(saturday).getAllByText('−230,45')).toHaveLength(2);

        const friday = screen.getByText('Vin, 8 ian').closest('section');
        expect(friday && within(friday).getAllByText('+6.500,00')).toHaveLength(2);
        expect(friday && within(friday).getByText('Transfer → Economii')).toBeTruthy();
    });

    it('sends the filters from the URL to the API', async () => {
        renderApp('/transactions?period=this&kind=expense&q=kauf');

        await waitFor(() => expect(fetchMock).toHaveBeenCalled());
        const listCall = fetchMock.mock.calls.map(([url]) => String(url)).find((url) => url.includes('/transactions?'));
        const params = new URL(listCall ?? '', 'http://localhost').searchParams;
        expect(params.get('from')).toBe('2027-01-01');
        expect(params.get('to')).toBe('2027-01-31');
        expect(params.get('kind')).toBe('expense');
        expect(params.get('q')).toBe('kauf');
    });
});

describe('T2 Adaugă', () => {
    async function openSheet() {
        renderApp('/transactions');
        fireEvent.click(await screen.findByRole('button', { name: 'Adaugă o tranzacție' }));
        return screen.findByRole('dialog', { name: 'Adaugă tranzacție' });
    }

    it('saves an expense in 2 taps after the amount: category, Salvează (criterion: ≤ 4)', async () => {
        routes['POST /transactions'] = () => jsonResponse(201, { data: transaction() });
        const sheet = await openSheet();

        fireEvent.input(within(sheet).getByLabelText('Sumă'), { target: { value: '230,45' } });
        fireEvent.click(await within(sheet).findByRole('button', { name: 'Alimente' })); // tap 1
        fireEvent.click(within(sheet).getByRole('button', { name: 'Salvează' })); // tap 2

        await waitFor(() =>
            expect(sent('POST')).toEqual({
                kind: 'expense',
                occurred_on: '2027-01-14',
                amount_minor: 23045,
                account_id: '01jcard',
                category_id: '01jfood',
                counter_account_id: null,
                merchant: null,
                description: null,
                notes: null,
            }),
        );
        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
        expect(window.localStorage.getItem('ramas.last-account.01juser')).toBe('01jcard');
    });

    it('defaults to the last used account and shows its currency next to the amount', async () => {
        window.localStorage.setItem('ramas.last-account.01juser', '01jrevolut');
        const sheet = await openSheet();

        await waitFor(() => expect(within(sheet).getByText('EUR', { selector: 'span.rounded-full' })).toBeTruthy());
        expect((within(sheet).getByLabelText('Cont') as HTMLSelectElement).value).toBe('01jrevolut');
    });

    it('shows 7 categories and "Toate", then the whole list', async () => {
        const sheet = await openSheet();

        await within(sheet).findByRole('button', { name: 'Alimente' });
        expect(within(sheet).queryByRole('button', { name: 'Călătorii' })).toBeNull();
        fireEvent.click(within(sheet).getByRole('button', { name: /Toate/ }));
        expect(within(sheet).getByRole('button', { name: 'Călătorii' })).toBeTruthy();
    });

    it('checks the amount and the category before calling the server', async () => {
        const sheet = await openSheet();

        fireEvent.input(within(sheet).getByLabelText('Sumă'), { target: { value: '12,345' } });
        fireEvent.click(within(sheet).getByRole('button', { name: 'Salvează' }));

        expect(await within(sheet).findByText('Scrie suma, de exemplu 230,45.')).toBeTruthy();
        expect(within(sheet).getByText('Alege o categorie.')).toBeTruthy();
        expect(fetchMock.mock.calls.some(([, init]) => init?.method === 'POST')).toBe(false);
    });

    it('shows the server error under the field', async () => {
        routes['POST /transactions'] = () =>
            jsonResponse(422, {
                message: 'Categoria nu se potrivește cu tipul tranzacției.',
                errors: { category_id: ['Categoria nu se potrivește cu tipul tranzacției.'] },
            });
        const sheet = await openSheet();

        fireEvent.input(within(sheet).getByLabelText('Sumă'), { target: { value: '10' } });
        fireEvent.click(await within(sheet).findByRole('button', { name: 'Alimente' }));
        fireEvent.click(within(sheet).getByRole('button', { name: 'Salvează' }));

        expect(await within(sheet).findByText('Categoria nu se potrivește cu tipul tranzacției.')).toBeTruthy();
    });
});

describe('T4 Transfer', () => {
    async function openTransfer() {
        renderApp('/transactions');
        fireEvent.click(await screen.findByRole('button', { name: 'Adaugă o tranzacție' }));
        const sheet = await screen.findByRole('dialog', { name: 'Adaugă tranzacție' });
        fireEvent.mouseDown(within(sheet).getByRole('tab', { name: 'Transfer' }));
        fireEvent.click(within(sheet).getByRole('tab', { name: 'Transfer' }));
        await within(sheet).findByRole('button', { name: 'Salvează transferul' });
        return sheet;
    }

    it('prefills the received amount with the BNR rate between currencies (500,00 lei → 100,50 €)', async () => {
        routes['GET /fx/rate'] = () =>
            jsonResponse(200, {
                data: {
                    currency: 'EUR',
                    date: '2027-01-14',
                    rate: '4.97500000',
                    rate_date: '2027-01-14',
                    source: 'bnr',
                    status: 'ok',
                    estimated: false,
                },
            });
        routes['POST /transactions'] = () => jsonResponse(201, { data: toSavings });
        const sheet = await openTransfer();

        fireEvent.input(within(sheet).getByLabelText('Sumă'), { target: { value: '500' } });
        await waitFor(() => expect((within(sheet).getByLabelText('Din') as HTMLSelectElement).value).toBe('01jcard'));
        fireEvent.change(within(sheet).getByLabelText('În'), { target: { value: '01jrevolut' } });

        await waitFor(() =>
            expect((within(sheet).getByLabelText('Primești') as HTMLInputElement).value).toBe('100,50'),
        );
        expect(within(sheet).getByText('Calculat cu cursul BNR 4,9750. Poți modifica suma.')).toBeTruthy();

        fireEvent.click(within(sheet).getByRole('button', { name: 'Salvează transferul' }));
        // Untouched: the server converts with the same rates.
        await waitFor(() =>
            expect(sent('POST')).toMatchObject({
                kind: 'transfer',
                amount_minor: 50000,
                account_id: '01jcard',
                counter_account_id: '01jrevolut',
                category_id: null,
            }),
        );
        expect(sent('POST')).not.toHaveProperty('counter_amount_minor');
    });

    it('sends a received amount typed by the user', async () => {
        routes['GET /fx/rate'] = () =>
            jsonResponse(200, {
                data: {
                    currency: 'EUR',
                    date: '2027-01-14',
                    rate: '4.97500000',
                    rate_date: '2027-01-14',
                    source: 'bnr',
                    status: 'ok',
                    estimated: false,
                },
            });
        routes['POST /transactions'] = () => jsonResponse(201, { data: toSavings });
        const sheet = await openTransfer();

        fireEvent.input(within(sheet).getByLabelText('Sumă'), { target: { value: '500' } });
        fireEvent.change(within(sheet).getByLabelText('În'), { target: { value: '01jrevolut' } });
        await waitFor(() =>
            expect((within(sheet).getByLabelText('Primești') as HTMLInputElement).value).toBe('100,50'),
        );
        fireEvent.input(within(sheet).getByLabelText('Primești'), { target: { value: '100' } });
        fireEvent.click(within(sheet).getByRole('button', { name: 'Salvează transferul' }));

        await waitFor(() => expect(sent('POST')).toMatchObject({ counter_amount_minor: 10000 }));
    });

    it('refuses the same account twice', async () => {
        const sheet = await openTransfer();

        fireEvent.input(within(sheet).getByLabelText('Sumă'), { target: { value: '500' } });
        await waitFor(() => expect((within(sheet).getByLabelText('Din') as HTMLSelectElement).value).toBe('01jcard'));
        fireEvent.change(within(sheet).getByLabelText('În'), { target: { value: '01jcard' } });
        fireEvent.click(within(sheet).getByRole('button', { name: 'Salvează transferul' }));

        expect(await within(sheet).findByText('Alege două conturi diferite.')).toBeTruthy();
    });
});

describe('T3 Detaliu', () => {
    it('shows the RON equivalent and the rate of a foreign-currency transaction', async () => {
        routes['GET /transactions/01jbooking'] = () => jsonResponse(200, { data: booking });
        renderApp('/transactions/01jbooking');

        expect(await screen.findByText('−49,99 €')).toBeTruthy();
        expect(screen.getByText('≈ 248,70 lei · curs BNR 4,9750 din 5 ian 2027')).toBeTruthy();
        expect(screen.getByText('Mie, 6 ian 2027')).toBeTruthy();
        expect(screen.getByText('Revolut EUR')).toBeTruthy();
    });

    it('deletes after confirmation and goes back to the list', async () => {
        routes['GET /transactions/01jbooking'] = () => jsonResponse(200, { data: booking });
        routes['DELETE /transactions/01jbooking'] = () => jsonResponse(204, null);
        renderApp('/transactions/01jbooking');

        fireEvent.click(await screen.findByRole('button', { name: 'Șterge' }));
        const dialog = await screen.findByRole('dialog', { name: 'Ștergi tranzacția?' });
        expect(
            within(dialog).getByText(
                'Booking, −49,99 € din 6 ian. Soldul contului Revolut EUR se recalculează. Nu poți anula.',
            ),
        ).toBeTruthy();
        fireEvent.click(within(dialog).getByRole('button', { name: 'Șterge' }));

        await waitFor(() => expect(screen.getByTestId('location').textContent).toBe('/transactions'));
        expect(fetchMock.mock.calls.some(([, init]) => init?.method === 'DELETE')).toBe(true);
    });

    it('opens the edit form, which cannot change the kind', async () => {
        routes['GET /transactions/01jbooking'] = () => jsonResponse(200, { data: booking });
        renderApp('/transactions/01jbooking');

        fireEvent.click(await screen.findByRole('button', { name: 'Editează' }));
        const sheet = await screen.findByRole('dialog', { name: 'Editează tranzacția' });
        expect((within(sheet).getByLabelText('Sumă') as HTMLInputElement).value).toBe('49,99');
        expect(within(sheet).getByRole('tab', { name: 'Venit' }).hasAttribute('disabled')).toBe(true);
    });

    it('says when the transaction does not exist', async () => {
        renderApp('/transactions/01jmissing');

        expect(await screen.findByText('Tranzacția nu există sau nu mai e disponibilă.')).toBeTruthy();
    });
});
