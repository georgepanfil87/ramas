// API client for /api/v1 (Sanctum SPA cookie auth).
// - before the first state-changing request it fetches /sanctum/csrf-cookie;
// - 419 (CSRF token expired): refreshes the CSRF cookie and retries once;
// - 401: calls the registered "unauthorized" handler (the app sends the user to /login),
//   unless the request opts out (e.g. the `me` query that decides whether a user is logged in).

export type ApiErrors = Record<string, string[]>;

export class ApiError extends Error {
    readonly status: number;
    readonly errors: ApiErrors;
    readonly retryAfter: number | null;

    constructor(status: number, message: string, errors: ApiErrors = {}, retryAfter: number | null = null) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
        this.retryAfter = retryAfter;
    }
}

export class NetworkError extends Error {
    constructor() {
        super('network');
        this.name = 'NetworkError';
    }
}

type Method = 'GET' | 'POST' | 'PATCH' | 'PUT' | 'DELETE';

export interface RequestOptions {
    method?: Method;
    body?: unknown;
    /** Do not call the global 401 handler (the caller handles "not logged in" itself). */
    skipUnauthorizedHandler?: boolean;
}

const API_PREFIX = '/api/v1';

/**
 * The page sets <meta name="referrer" content="no-referrer"> (reset tokens live in the URL), but Sanctum
 * recognizes SPA requests by their Referer or Origin, and same-origin GETs send no Origin. API calls
 * therefore send the origin only ("http://host/", never the path or the token).
 */
const REFERRER_POLICY: ReferrerPolicy = 'origin';
const CSRF_PATH = '/sanctum/csrf-cookie';

let unauthorizedHandler: (() => void) | null = null;

export function setUnauthorizedHandler(handler: (() => void) | null): void {
    unauthorizedHandler = handler;
}

function readCookie(name: string): string | null {
    const prefix = `${name}=`;
    for (const part of document.cookie.split(';')) {
        const cookie = part.trim();
        if (cookie.startsWith(prefix)) {
            return decodeURIComponent(cookie.slice(prefix.length));
        }
    }
    return null;
}

export async function refreshCsrfCookie(): Promise<void> {
    const response = await fetch(CSRF_PATH, {
        credentials: 'same-origin',
        referrerPolicy: REFERRER_POLICY,
        headers: { Accept: 'application/json' },
    });
    if (!response.ok) {
        // Empty message: the UI falls back to its generic Romanian error.
        throw new ApiError(response.status, '');
    }
}

async function send(path: string, method: Method, body: unknown): Promise<Response> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };
    const token = readCookie('XSRF-TOKEN');
    if (token !== null) {
        headers['X-XSRF-TOKEN'] = token;
    }
    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    try {
        return await fetch(`${API_PREFIX}${path}`, {
            method,
            credentials: 'same-origin',
            referrerPolicy: REFERRER_POLICY,
            headers,
            body: body === undefined ? undefined : JSON.stringify(body),
        });
    } catch {
        throw new NetworkError();
    }
}

async function toApiError(response: Response): Promise<ApiError> {
    let message = '';
    let errors: ApiErrors = {};
    try {
        const data: unknown = await response.json();
        if (typeof data === 'object' && data !== null) {
            const record = data as { message?: unknown; errors?: unknown };
            if (typeof record.message === 'string') {
                message = record.message;
            }
            if (typeof record.errors === 'object' && record.errors !== null && !Array.isArray(record.errors)) {
                errors = record.errors as ApiErrors;
            }
        }
    } catch {
        // Non-JSON error body: keep the defaults.
    }
    const retryAfterHeader = response.headers.get('Retry-After');
    const retryAfter = retryAfterHeader === null ? null : Number.parseInt(retryAfterHeader, 10);

    return new ApiError(response.status, message, errors, Number.isNaN(retryAfter) ? null : retryAfter);
}

export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
    const method = options.method ?? 'GET';

    if (method !== 'GET' && readCookie('XSRF-TOKEN') === null) {
        await refreshCsrfCookie();
    }

    let response = await send(path, method, options.body);

    if (response.status === 419) {
        await refreshCsrfCookie();
        response = await send(path, method, options.body);
    }

    if (response.status === 401 && !options.skipUnauthorizedHandler) {
        unauthorizedHandler?.();
    }

    if (!response.ok) {
        throw await toApiError(response);
    }

    if (response.status === 204) {
        return undefined as T;
    }

    return (await response.json()) as T;
}

export const api = {
    get: <T>(path: string, options: Omit<RequestOptions, 'method' | 'body'> = {}) =>
        apiRequest<T>(path, { ...options, method: 'GET' }),
    post: <T>(path: string, body?: unknown, options: Omit<RequestOptions, 'method' | 'body'> = {}) =>
        apiRequest<T>(path, { ...options, method: 'POST', body }),
    patch: <T>(path: string, body?: unknown) => apiRequest<T>(path, { method: 'PATCH', body }),
    delete: <T>(path: string) => apiRequest<T>(path, { method: 'DELETE' }),
};
