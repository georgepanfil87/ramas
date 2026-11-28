import { cleanup, fireEvent, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { jsonResponse, renderRoute } from '@/test/renderWithProviders';
import { forgetPendingEmail, readPendingEmail, rememberPendingEmail } from './pendingEmail';
import { VerifyEmailPage } from './VerifyEmailPage';

const fetchMock = vi.fn<typeof fetch>();

function respondToMe(status: 401 | 403) {
    fetchMock.mockImplementation(async (input) =>
        String(input).endsWith('/auth/me')
            ? jsonResponse(status, { message: '', errors: {} })
            : jsonResponse(204, null),
    );
}

beforeEach(() => {
    document.cookie = 'XSRF-TOKEN=test-token; path=/';
    forgetPendingEmail();
    fetchMock.mockReset();
    vi.stubGlobal('fetch', fetchMock);
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

describe('A3 verify email', () => {
    it('falls back to the email kept in the tab session after a reload', async () => {
        respondToMe(403);
        rememberPendingEmail('ana@exemplu.ro');

        renderRoute('/verify-email', <VerifyEmailPage />);

        expect(screen.getByText('ana@exemplu.ro')).toBeTruthy();
        expect(screen.getByRole('button', { name: /Retrimite emailul/ })).toBeTruthy();
    });

    it('offers logout to a logged-in, unverified user and clears the kept email', async () => {
        respondToMe(403);
        rememberPendingEmail('ana@exemplu.ro');
        renderRoute('/verify-email', <VerifyEmailPage />);

        fireEvent.click(await screen.findByRole('button', { name: 'Ieși din cont' }));

        await waitFor(() => expect(screen.getByTestId('location').textContent).toBe('/login'));
        expect(readPendingEmail()).toBeNull();
        expect(fetchMock.mock.calls.some(([input]) => String(input).endsWith('/auth/logout'))).toBe(true);
    });

    it('does not offer logout to a guest (right after registering)', async () => {
        respondToMe(401);
        renderRoute('/verify-email', <VerifyEmailPage />, '/verify-email?email=ana%40exemplu.ro');

        await waitFor(() => expect(fetchMock).toHaveBeenCalled());
        expect(screen.getByText('ana@exemplu.ro')).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Ieși din cont' })).toBeNull();
    });
});
