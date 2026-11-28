// The email waiting for verification, kept for the current tab only (sessionStorage), so A3 can still
// offer "Retrimite emailul" after a reload: GET /auth/me answers 403 without data for unverified users.
// Cleared when the account is verified or the user logs out.
const KEY = 'ramas.pending-verification-email';

export function rememberPendingEmail(email: string): void {
    try {
        window.sessionStorage.setItem(KEY, email);
    } catch {
        // Storage unavailable (private mode, quota): A3 falls back to ?email=.
    }
}

export function readPendingEmail(): string | null {
    try {
        return window.sessionStorage.getItem(KEY);
    } catch {
        return null;
    }
}

export function forgetPendingEmail(): void {
    try {
        window.sessionStorage.removeItem(KEY);
    } catch {
        // Nothing to clean up.
    }
}
