import { cleanup, fireEvent, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { jsonResponse, renderRoute } from '@/test/renderWithProviders';
import { CategoriesPage } from './CategoriesPage';
import { CategoryFormPage } from './CategoryFormPage';
import type { Category } from './queries';

const fetchMock = vi.fn<typeof fetch>();

const food: Category = {
    id: '01jfood',
    name: 'Alimente',
    kind: 'expense',
    icon: 'shopping-cart',
    color: '#5B8F63',
    archived_at: null,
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

describe('S4 list', () => {
    it('shows expenses by default and asks the API per tab, with archived ones apart', async () => {
        fetchMock.mockImplementation(async (input) =>
            String(input).includes('kind=income')
                ? jsonResponse(200, { data: [{ ...food, id: '01jsalary', name: 'Salariu', kind: 'income' }] })
                : jsonResponse(200, {
                      data: [food, { ...food, id: '01jgifts', name: 'Cadouri', archived_at: '2027-01-01T00:00:00Z' }],
                  }),
        );
        renderRoute('/categories', <CategoriesPage />);

        expect(await screen.findByText('Alimente')).toBeTruthy();
        expect(screen.getByRole('tab', { name: 'Cheltuieli' }).getAttribute('aria-selected')).toBe('true');
        expect(screen.getByText('Arhivate')).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Restaurează' })).toBeTruthy();

        fireEvent.click(screen.getByRole('tab', { name: 'Venituri' }));
        expect(await screen.findByText('Salariu')).toBeTruthy();
        expect(
            fetchMock.mock.calls.some(([input]) => String(input).endsWith('/categories?kind=income&with_archived=1')),
        ).toBe(true);
    });
});

describe('S4 form', () => {
    it('creates a category with the chosen icon and color', async () => {
        fetchMock.mockResolvedValueOnce(jsonResponse(201, { data: food }));
        renderRoute('/categories/new', <CategoryFormPage />, '/categories/new?kind=income');

        fireEvent.input(screen.getByLabelText('Nume'), { target: { value: 'Chirii' } });
        fireEvent.click(screen.getByRole('button', { name: 'Alege iconița key-round' }));
        fireEvent.click(screen.getByRole('button', { name: 'Alege culoarea #8A6A48' }));
        fireEvent.click(screen.getByRole('button', { name: 'Salvează categoria' }));

        await waitFor(() => expect(screen.getByTestId('location').textContent).toBe('/categories?kind=income'));
        const body = JSON.parse(String(fetchMock.mock.calls[0]?.[1]?.body)) as Record<string, unknown>;
        expect(body).toEqual({ name: 'Chirii', kind: 'income', icon: 'key-round', color: '#8A6A48' });
    });

    it('offers archive, not delete, for a used category, and never the kind', async () => {
        fetchMock.mockResolvedValueOnce(jsonResponse(200, { data: food }));
        renderRoute('/categories/:id', <CategoryFormPage />, '/categories/01jfood');

        expect(await screen.findByRole('button', { name: 'Arhivează categoria' })).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Șterge categoria' })).toBeNull();
        expect(screen.queryByRole('button', { name: 'Venituri' })).toBeNull();
    });
});
