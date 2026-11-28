import { cleanup, fireEvent, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { jsonResponse, renderRoute } from '@/test/renderWithProviders';
import { LoginPage } from './LoginPage';
import { RegisterPage } from './RegisterPage';
import { formatCountdown } from './VerifyEmailPage';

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

function type(label: string, value: string) {
    fireEvent.input(screen.getByLabelText(label), { target: { value } });
}

describe('A2 register form', () => {
    function fillValidForm() {
        type('Nume', 'Ana Popescu');
        type('Email', 'Ana@Exemplu.ro');
        type('Parolă', 'o-parola-lunga');
        fireEvent.click(screen.getByRole('checkbox'));
    }

    it('shows the server validation errors under the matching fields, in Romanian', async () => {
        fetchMock.mockResolvedValueOnce(
            jsonResponse(422, {
                message: 'Există deja un cont cu acest email. (și încă o eroare)',
                errors: {
                    email: ['Există deja un cont cu acest email.'],
                    password: ['Această parolă a apărut într-o scurgere de date publică. Alege altă parolă.'],
                },
            }),
        );
        renderRoute('/register', <RegisterPage />);

        fillValidForm();
        fireEvent.click(screen.getByRole('button', { name: 'Creează contul' }));

        expect(await screen.findByText('Există deja un cont cu acest email.')).toBeTruthy();
        expect(screen.getByLabelText('Email').getAttribute('aria-invalid')).toBe('true');
        expect(screen.getByLabelText('Email').getAttribute('aria-describedby')).toBe('email-error');
        expect(document.getElementById('email-error')?.textContent).toBe('Există deja un cont cu acest email.');
        expect(document.getElementById('password-error')?.textContent).toBe(
            'Această parolă a apărut într-o scurgere de date publică. Alege altă parolă.',
        );
    });

    it('validates on the client before calling the server', async () => {
        renderRoute('/register', <RegisterPage />);

        type('Parolă', 'scurta');
        fireEvent.click(screen.getByRole('button', { name: 'Creează contul' }));

        expect(await screen.findByText('Parola trebuie să aibă cel puțin 10 caractere.')).toBeTruthy();
        expect(screen.getByText('Trebuie să accepți Termenii și Politica de confidențialitate.')).toBeTruthy();
        expect(fetchMock).not.toHaveBeenCalled();
    });

    it('shows progress towards the 10-character minimum', () => {
        renderRoute('/register', <RegisterPage />);

        type('Parolă', 'abcdefg');
        expect(screen.getByText('încă 3 caractere până la minimum 10')).toBeTruthy();

        type('Parolă', 'abcdefghij');
        expect(screen.getByText('minim 10 caractere ✓')).toBeTruthy();
    });

    it('sends terms=true and goes to the verify screen with the normalized email', async () => {
        fetchMock.mockResolvedValueOnce(jsonResponse(201, { message: 'Contul a fost creat.' }));
        renderRoute('/register', <RegisterPage />);

        fillValidForm();
        fireEvent.click(screen.getByRole('button', { name: 'Creează contul' }));

        await waitFor(() =>
            expect(screen.getByTestId('location').textContent).toBe('/verify-email?email=ana%40exemplu.ro'),
        );
        const body = JSON.parse(String(fetchMock.mock.calls[0]?.[1]?.body)) as Record<string, unknown>;
        expect(body).toMatchObject({ name: 'Ana Popescu', email: 'Ana@Exemplu.ro', terms: true });
    });
});

describe('A1 login form', () => {
    it('shows the server error under the email field', async () => {
        fetchMock.mockResolvedValueOnce(
            jsonResponse(422, {
                message: 'Emailul sau parola nu sunt corecte.',
                errors: { email: ['Emailul sau parola nu sunt corecte.'] },
            }),
        );
        renderRoute('/login', <LoginPage />);

        type('Email', 'ana@exemplu.ro');
        type('Parolă', 'gresita');
        fireEvent.click(screen.getByRole('button', { name: 'Intră în cont' }));

        expect(await screen.findByText('Emailul sau parola nu sunt corecte.')).toBeTruthy();
        expect(document.getElementById('email-error')).not.toBeNull();
    });

    it('sends an unverified user to the verify screen', async () => {
        fetchMock.mockResolvedValueOnce(
            jsonResponse(200, { data: { id: '01j', name: 'Ana', email: 'ana@exemplu.ro', email_verified: false } }),
        );
        renderRoute('/login', <LoginPage />);

        type('Email', 'ana@exemplu.ro');
        type('Parolă', 'o-parola-lunga');
        fireEvent.click(screen.getByRole('button', { name: 'Intră în cont' }));

        await waitFor(() =>
            expect(screen.getByTestId('location').textContent).toBe('/verify-email?email=ana%40exemplu.ro'),
        );
    });

    it('explains the result of the verification link', () => {
        renderRoute('/login', <LoginPage />, '/login?verified=expired');

        expect(screen.getByText('Linkul de confirmare a expirat. Autentifică-te și îți trimitem altul.')).toBeTruthy();
    });
});

describe('A3 countdown', () => {
    it('formats seconds as m:ss', () => {
        expect(formatCountdown(42)).toBe('0:42');
        expect(formatCountdown(60)).toBe('1:00');
        expect(formatCountdown(5)).toBe('0:05');
    });
});
