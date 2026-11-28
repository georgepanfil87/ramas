import { cleanup, fireEvent, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { jsonResponse, renderRoute } from '@/test/renderWithProviders';
import { ResetPasswordPage } from './ResetPasswordPage';

const fetchMock = vi.fn<typeof fetch>();

beforeEach(() => {
    document.cookie = 'XSRF-TOKEN=test-token; path=/';
    fetchMock.mockReset();
    vi.stubGlobal('fetch', fetchMock);
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

describe('A4 new password', () => {
    it('explains an incomplete link (no email)', () => {
        renderRoute('/reset-password/:token', <ResetPasswordPage />, '/reset-password/abc');

        expect(screen.getByText('Linkul de resetare nu este complet. Cere unul nou.')).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Salvează parola' })).toBeNull();
    });

    it('sends token, email and the new password, then goes to login', async () => {
        fetchMock.mockResolvedValueOnce(jsonResponse(200, { message: 'Parola a fost schimbată.' }));
        renderRoute('/reset-password/:token', <ResetPasswordPage />, '/reset-password/tok-1?email=ana%40exemplu.ro');

        expect(screen.getByText('Pentru contul ana@exemplu.ro')).toBeTruthy();
        fireEvent.input(screen.getByLabelText('Parolă nouă'), { target: { value: 'parola-noua-lunga' } });
        fireEvent.click(screen.getByRole('button', { name: 'Salvează parola' }));

        await waitFor(() =>
            expect(screen.getByTestId('location').textContent).toBe('/login?reset=ok&email=ana%40exemplu.ro'),
        );
        expect(JSON.parse(String(fetchMock.mock.calls[0]?.[1]?.body))).toEqual({
            token: 'tok-1',
            email: 'ana@exemplu.ro',
            password: 'parola-noua-lunga',
        });
    });

    it('shows an expired or invalid token as a form message with a link to request a new one', async () => {
        fetchMock.mockResolvedValueOnce(
            jsonResponse(422, {
                message: 'Linkul de resetare nu este valid sau a expirat.',
                errors: { email: ['Linkul de resetare nu este valid sau a expirat.'] },
            }),
        );
        renderRoute('/reset-password/:token', <ResetPasswordPage />, '/reset-password/old?email=ana%40exemplu.ro');

        fireEvent.input(screen.getByLabelText('Parolă nouă'), { target: { value: 'parola-noua-lunga' } });
        fireEvent.click(screen.getByRole('button', { name: 'Salvează parola' }));

        expect(await screen.findByText(/Linkul de resetare nu este valid sau a expirat\./)).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Cere un link nou' }).getAttribute('href')).toBe('/forgot-password');
    });
});
