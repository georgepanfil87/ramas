// T2: "contul implicit = ultimul folosit" (M2 step 5). Remembered per user on this device; only the
// account's id is stored, never amounts or descriptions.

function key(userId: string): string {
    return `ramas.last-account.${userId}`;
}

export function readLastAccount(userId: string): string | null {
    try {
        return window.localStorage.getItem(key(userId));
    } catch {
        return null;
    }
}

export function rememberLastAccount(userId: string, accountId: string): void {
    try {
        window.localStorage.setItem(key(userId), accountId);
    } catch {
        // Private mode or storage full: the first active account is used next time.
    }
}

/** The last used account when it is still active, else the first active one. */
export function defaultAccountId(userId: string, activeIds: string[]): string {
    const last = readLastAccount(userId);
    return last !== null && activeIds.includes(last) ? last : (activeIds[0] ?? '');
}
