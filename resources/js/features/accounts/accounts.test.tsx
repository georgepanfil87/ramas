import { cleanup, fireEvent, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { jsonResponse, renderRoute } from '@/test/renderWithProviders';
import { AccountFormPage } from './AccountFormPage';
import { AccountsPage } from './AccountsPage';
import type { Account } from './queries';

const fetchMock = vi.fn<typeof fetch>();

const revolut: Account = {
    id: '01jrevolut',
    name: 'Revolut EUR',
    type: 'current',
    currency: 'EUR',
    opening_balance: { amount_minor: 21240, currency: 'EUR', formatted: '212,40 €' },
    opening_date: '2027-01-14',
    archived_at: null,
    currency_locked: true,
    deletable: false,
};

beforeEach(() => {
    document.cookie = 'XSRF-TOKEN=test-token; path=/';
    fetchMock.mockReset();
    vi.stubGlobal('fetch', fetchMock);
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

function sentBody(): Record<string, unknown> {
    const call = fetchMock.mock.calls.find(([, init]) => init?.method === 'POST' || init?.method === 'PATCH');
    return JSON.parse(String(call?.[1]?.body)) as Record<string, unknown>;
}

describe('S3 new account', () => {
    it('sends "Sold actual" as integer minor units', async () => {
        fetchMock.mockResolvedValueOnce(jsonResponse(201, { data: revolut }));
        renderRoute('/accounts/new', <AccountFormPage />);

        fireEvent.input(screen.getByLabelText('Nume'), { target: { value: 'Revolut EUR' } });
        fireEvent.change(screen.getByLabelText('Monedă'), { target: { value: 'EUR' } });
        fireEvent.input(screen.getByLabelText('Sold actual'), { target: { value: '212,40' } });
        fireEvent.click(screen.getByRole('button', { name: 'Salvează contul' }));

        await waitFor(() => expect(screen.getByTestId('location').textContent).toBe('/accounts'));
        expect(sentBody()).toEqual({
            name: 'Revolut EUR',
            type: 'current',
            currency: 'EUR',
            opening_balance_minor: 21240,
        });
    });

    it('accepts a zero balance', async () => {
        fetchMock.mockResolvedValueOnce(jsonResponse(201, { data: revolut }));
        renderRoute('/accounts/new', <AccountFormPage />);

        fireEvent.input(screen.getByLabelText('Nume'), { target: { value: 'Numerar' } });
        fireEvent.input(screen.getByLabelText('Sold actual'), { target: { value: '0' } });
        fireEvent.click(screen.getByRole('button', { name: 'Salvează contul' }));

        await waitFor(() => expect(sentBody()).toMatchObject({ opening_balance_minor: 0, currency: 'RON' }));
    });

    it('refuses an invalid balance before calling the server', async () => {
        renderRoute('/accounts/new', <AccountFormPage />);

        fireEvent.input(screen.getByLabelText('Nume'), { target: { value: 'Numerar' } });
        fireEvent.input(screen.getByLabelText('Sold actual'), { target: { value: '12,345' } });
        fireEvent.click(screen.getByRole('button', { name: 'Salvează contul' }));

        expect(await screen.findByText('Scrie soldul, de exemplu 1.234,56.')).toBeTruthy();
        expect(fetchMock).not.toHaveBeenCalled();
    });

    it('shows the server error under the balance field', async () => {
        fetchMock.mockResolvedValueOnce(
            jsonResponse(422, {
                message: 'Câmpul sold actual trebuie să fie cel puțin 0.',
                errors: { opening_balance_minor: ['Câmpul sold actual trebuie să fie cel puțin 0.'] },
            }),
        );
        renderRoute('/accounts/new', <AccountFormPage />);

        fireEvent.input(screen.getByLabelText('Nume'), { target: { value: 'Numerar' } });
        fireEvent.input(screen.getByLabelText('Sold actual'), { target: { value: '5' } });
        fireEvent.click(screen.getByRole('button', { name: 'Salvează contul' }));

        expect(await screen.findByText('Câmpul sold actual trebuie să fie cel puțin 0.')).toBeTruthy();
    });
});

describe('S3 edit account', () => {
    it('shows the locked currency and the balance read-only', async () => {
        fetchMock.mockResolvedValueOnce(jsonResponse(200, { data: revolut }));
        renderRoute('/accounts/:id', <AccountFormPage />, '/accounts/01jrevolut');

        expect(await screen.findByText('EUR · nu se mai poate schimba')).toBeTruthy();
        expect((screen.getByLabelText('Monedă') as HTMLSelectElement).disabled).toBe(true);
        // Testing Library normalizes the page text (U+00A0 → space), not the text searched for.
        expect(screen.getByText('212,40 €')).toBeTruthy();
        expect(screen.queryByLabelText('Sold actual')).toBeNull();
        expect(screen.getByRole('button', { name: 'Arhivează contul' })).toBeTruthy();
        // Used accounts are archived, never deleted.
        expect(screen.queryByRole('button', { name: 'Șterge contul' })).toBeNull();
    });
});

describe('S3 list', () => {
    it('lists active accounts and the archived ones apart, with the server-formatted balance', async () => {
        fetchMock.mockResolvedValueOnce(
            jsonResponse(200, {
                data: [
                    revolut,
                    { ...revolut, id: '01jold', name: 'Cont vechi', archived_at: '2027-01-10T10:00:00+00:00' },
                ],
            }),
        );
        renderRoute('/accounts', <AccountsPage />);

        expect(await screen.findByText('Revolut EUR')).toBeTruthy();
        expect(screen.getByText('Curent · EUR')).toBeTruthy();
        // Testing Library normalizes the page text (U+00A0 → space), not the text searched for.
        expect(screen.getByText('212,40 €')).toBeTruthy();
        expect(screen.getByText('Arhivate')).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Restaurează' })).toBeTruthy();
    });

    it('shows the empty state', async () => {
        fetchMock.mockResolvedValueOnce(jsonResponse(200, { data: [] }));
        renderRoute('/accounts', <AccountsPage />);

        expect(
            await screen.findByText('Nu ai încă niciun cont. Adaugă primul cont ca să-ți urmărești banii.'),
        ).toBeTruthy();
    });

    it('shows an error with retry', async () => {
        fetchMock.mockResolvedValue(jsonResponse(500, { message: 'x', errors: {} }));
        renderRoute('/accounts', <AccountsPage />);

        expect(await screen.findByText('Nu am putut încărca conturile.')).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Încearcă din nou' })).toBeTruthy();
    });
});
