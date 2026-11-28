import { describe, expect, it } from 'vitest';
import { loginSchema, registerSchema, resetPasswordSchema } from './schemas';

const valid = { name: 'Ana Popescu', email: 'ana@exemplu.ro', password: 'o-parola-lunga', terms: true };

function firstError(
    result: { success: boolean; error?: { issues: { path: PropertyKey[]; message: string }[] } },
    field: string,
) {
    return result.error?.issues.find((issue) => issue.path[0] === field)?.message;
}

describe('registerSchema', () => {
    it('accepts a complete form', () => {
        expect(registerSchema.safeParse(valid).success).toBe(true);
    });

    it('requires at least 10 characters for the password', () => {
        const result = registerSchema.safeParse({ ...valid, password: 'scurta123' });
        expect(firstError(result, 'password')).toBe('Parola trebuie să aibă cel puțin 10 caractere.');
    });

    it('rejects passwords longer than 72 bytes (diacritics count as 2)', () => {
        expect(registerSchema.safeParse({ ...valid, password: 'a'.repeat(72) }).success).toBe(true);
        const result = registerSchema.safeParse({ ...valid, password: 'ă'.repeat(37) });
        expect(firstError(result, 'password')).toBe('Parola este prea lungă.');
    });

    it('requires accepting the terms', () => {
        const result = registerSchema.safeParse({ ...valid, terms: false });
        expect(firstError(result, 'terms')).toBe('Trebuie să accepți Termenii și Politica de confidențialitate.');
    });

    it('validates the email address', () => {
        const result = registerSchema.safeParse({ ...valid, email: 'nu-e-email' });
        expect(firstError(result, 'email')).toBe('Scrie o adresă de email validă.');
    });
});

describe('loginSchema', () => {
    it('only requires a non-empty password (the server decides if it is right)', () => {
        expect(loginSchema.safeParse({ email: 'ana@exemplu.ro', password: 'x' }).success).toBe(true);
        expect(firstError(loginSchema.safeParse({ email: 'ana@exemplu.ro', password: '' }), 'password')).toBe(
            'Câmpul este obligatoriu.',
        );
    });
});

describe('resetPasswordSchema', () => {
    it('applies the same password rules as registration', () => {
        expect(resetPasswordSchema.safeParse({ password: 'o-parola-lunga' }).success).toBe(true);
        expect(resetPasswordSchema.safeParse({ password: 'scurta' }).success).toBe(false);
    });
});
