import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { createMemoryRouter, Outlet, RouterProvider } from 'react-router';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { meQueryKey, useSession, type Session } from '@/features/auth/queries';
import type { User } from '@/features/auth/types';
import { jsonResponse } from '@/test/renderWithProviders';
import { SettingsPage, timeZoneOptions } from './SettingsPage';

const user: User = {
    id: '01jtest',
    name: 'Ana Popescu',
    email: 'ana@exemplu.ro',
    email_verified: true,
    base_currency: 'RON',
    salary_day: 1,
    cycle_mode: 'salary',
    include_carryover: true,
    timezone: 'Europe/Bucharest',
    onboarded_at: null,
};

/** Like the real protected layout: the page reads the user from the cached session. */
function SessionShell() {
    const session = useSession();
    return session.data?.status === 'authenticated' ? <Outlet context={session.data.user} /> : null;
}

const fetchMock = vi.fn<typeof fetch>();

function renderSettings() {
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false, staleTime: Infinity } } });
    const session: Session = { status: 'authenticated', user };
    queryClient.setQueryData(meQueryKey, session);
    const router = createMemoryRouter(
        [{ element: <SessionShell />, children: [{ path: '/settings', element: <SettingsPage /> }] }],
        {
            initialEntries: ['/settings'],
        },
    );
    render(
        <QueryClientProvider client={queryClient}>
            <RouterProvider router={router} />
        </QueryClientProvider>,
    );
    return queryClient;
}

function patchBodies(): unknown[] {
    return fetchMock.mock.calls
        .filter(([input, init]) => String(input).endsWith('/settings') && init?.method === 'PATCH')
        .map(([, init]) => JSON.parse(String(init?.body)) as unknown);
}

beforeEach(() => {
    document.cookie = 'XSRF-TOKEN=test-token; path=/';
    fetchMock.mockReset();
    vi.stubGlobal('fetch', fetchMock);
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

describe('S2 settings', () => {
    it('shows the current cycle settings', () => {
        renderSettings();

        expect((screen.getByLabelText('Ziua salariului') as HTMLSelectElement).value).toBe('1');
        expect((screen.getByLabelText('Tip ciclu') as HTMLSelectElement).value).toBe('salary');
        expect(
            screen.getByRole('switch', { name: 'Include ce a rămas din ciclul anterior' }).getAttribute('aria-checked'),
        ).toBe('true');
        expect((screen.getByLabelText('Fus orar') as HTMLSelectElement).value).toBe('Europe/Bucharest');
    });

    it('saves each change immediately, sending only that field', async () => {
        fetchMock.mockImplementation(async (_input, init) =>
            jsonResponse(200, { data: { ...user, ...(JSON.parse(String(init?.body)) as Partial<User>) } }),
        );
        renderSettings();

        fireEvent.change(screen.getByLabelText('Ziua salariului'), { target: { value: '10' } });
        await waitFor(() => expect(patchBodies()).toEqual([{ salary_day: 10 }]));
        expect((screen.getByLabelText('Ziua salariului') as HTMLSelectElement).value).toBe('10');

        fireEvent.click(screen.getByRole('switch', { name: 'Include ce a rămas din ciclul anterior' }));
        await waitFor(() => expect(patchBodies()).toEqual([{ salary_day: 10 }, { include_carryover: false }]));

        fireEvent.change(screen.getByLabelText('Tip ciclu'), { target: { value: 'calendar' } });
        await waitFor(() => expect((screen.getByLabelText('Tip ciclu') as HTMLSelectElement).value).toBe('calendar'));
        expect(patchBodies()).toContainEqual({ cycle_mode: 'calendar' });
    });

    it('rolls back and shows the server error when a value is refused', async () => {
        fetchMock.mockResolvedValue(
            jsonResponse(422, {
                message: 'Câmpul fus orar trebuie să fie un fus orar valid.',
                errors: { timezone: ['Câmpul fus orar trebuie să fie un fus orar valid.'] },
            }),
        );
        renderSettings();

        fireEvent.change(screen.getByLabelText('Fus orar'), { target: { value: 'Europe/London' } });

        expect(await screen.findByText('Câmpul fus orar trebuie să fie un fus orar valid.')).toBeTruthy();
        expect((screen.getByLabelText('Fus orar') as HTMLSelectElement).value).toBe('Europe/Bucharest');
    });
});

describe('timeZoneOptions', () => {
    it('always contains the current value', () => {
        expect(timeZoneOptions('Europe/Bucharest')).toContain('Europe/Bucharest');
        expect(timeZoneOptions('Zona/Veche')[0]).toBe('Zona/Veche');
    });

    it('offers only names the server accepts, not old browser aliases', () => {
        const zones = timeZoneOptions('Europe/Bucharest');
        expect(zones).toContain('Europe/Kyiv');
        expect(zones).toContain('Asia/Kolkata');
        expect(zones).not.toContain('Europe/Kiev');
        expect(zones).not.toContain('Asia/Calcutta');
    });
});
