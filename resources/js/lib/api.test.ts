import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { api, ApiError, NetworkError, setUnauthorizedHandler } from './api';

function json(status: number, body: unknown, headers: Record<string, string> = {}): Response {
    return new Response(status === 204 ? null : JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json', ...headers },
    });
}

function clearCookies(): void {
    for (const part of document.cookie.split(';')) {
        const name = part.split('=')[0]?.trim();
        if (name) {
            document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/`;
        }
    }
}

const fetchMock = vi.fn<typeof fetch>();

beforeEach(() => {
    clearCookies();
    fetchMock.mockReset();
    vi.stubGlobal('fetch', fetchMock);
    setUnauthorizedHandler(null);
});

afterEach(() => {
    vi.unstubAllGlobals();
});

function calledUrls(): string[] {
    return fetchMock.mock.calls.map(([input]) => String(input));
}

describe('api client', () => {
    it('fetches the CSRF cookie before the first state-changing request', async () => {
        fetchMock.mockImplementationOnce(async () => {
            document.cookie = 'XSRF-TOKEN=token%3D1; path=/';
            return json(204, null);
        });
        fetchMock.mockResolvedValueOnce(json(200, { ok: true }));

        await api.post('/auth/login', { email: 'a@b.ro' });

        expect(calledUrls()).toEqual(['/sanctum/csrf-cookie', '/api/v1/auth/login']);
        const init = fetchMock.mock.calls[1]?.[1];
        expect(new Headers(init?.headers).get('X-XSRF-TOKEN')).toBe('token=1');
        expect(init?.credentials).toBe('same-origin');
        expect(init?.body).toBe(JSON.stringify({ email: 'a@b.ro' }));
    });

    it('sends the origin as referrer, so Sanctum keeps the session on GET requests', async () => {
        fetchMock.mockResolvedValueOnce(json(200, { data: 1 }));

        await api.get('/accounts');

        expect(fetchMock.mock.calls[0]?.[1]?.referrerPolicy).toBe('origin');
    });

    it('does not fetch the CSRF cookie for GET requests', async () => {
        fetchMock.mockResolvedValueOnce(json(200, { data: 1 }));

        await expect(api.get('/auth/me')).resolves.toEqual({ data: 1 });
        expect(calledUrls()).toEqual(['/api/v1/auth/me']);
    });

    it('refreshes the CSRF cookie and retries exactly once on 419', async () => {
        document.cookie = 'XSRF-TOKEN=old; path=/';
        fetchMock
            .mockResolvedValueOnce(json(419, { message: 'Sesiunea a expirat.', errors: {} }))
            .mockResolvedValueOnce(json(204, null))
            .mockResolvedValueOnce(json(419, { message: 'Sesiunea a expirat.', errors: {} }));

        await expect(api.post('/auth/logout')).rejects.toMatchObject({ status: 419 });
        expect(calledUrls()).toEqual(['/api/v1/auth/logout', '/sanctum/csrf-cookie', '/api/v1/auth/logout']);
    });

    it('succeeds when the retry after 419 succeeds', async () => {
        document.cookie = 'XSRF-TOKEN=old; path=/';
        fetchMock
            .mockResolvedValueOnce(json(419, {}))
            .mockResolvedValueOnce(json(204, null))
            .mockResolvedValueOnce(json(204, null));

        await expect(api.post('/auth/logout')).resolves.toBeUndefined();
    });

    it('calls the unauthorized handler on 401', async () => {
        const handler = vi.fn();
        setUnauthorizedHandler(handler);
        fetchMock.mockResolvedValueOnce(json(401, { message: 'Trebuie să te autentifici.', errors: {} }));

        await expect(api.get('/auth/me')).rejects.toBeInstanceOf(ApiError);
        expect(handler).toHaveBeenCalledOnce();
    });

    it('lets a request opt out of the unauthorized handler', async () => {
        const handler = vi.fn();
        setUnauthorizedHandler(handler);
        fetchMock.mockResolvedValueOnce(json(401, {}));

        await expect(api.get('/auth/me', { skipUnauthorizedHandler: true })).rejects.toMatchObject({ status: 401 });
        expect(handler).not.toHaveBeenCalled();
    });

    it('exposes the uniform error body and Retry-After', async () => {
        document.cookie = 'XSRF-TOKEN=t; path=/';
        fetchMock.mockResolvedValueOnce(
            json(422, { message: 'Date invalide', errors: { email: ['Există deja un cont cu acest email.'] } }),
        );
        fetchMock.mockResolvedValueOnce(
            json(429, { message: 'Prea multe încercări.', errors: {} }, { 'Retry-After': '42' }),
        );

        const validation = await api.post('/auth/register', {}).catch((e: unknown) => e);
        expect(validation).toBeInstanceOf(ApiError);
        expect((validation as ApiError).errors).toEqual({ email: ['Există deja un cont cu acest email.'] });

        const throttled = await api.post('/auth/login', {}).catch((e: unknown) => e);
        expect((throttled as ApiError).status).toBe(429);
        expect((throttled as ApiError).retryAfter).toBe(42);
    });

    it('turns a failed connection into a NetworkError', async () => {
        fetchMock.mockRejectedValueOnce(new TypeError('Failed to fetch'));

        await expect(api.get('/auth/me')).rejects.toBeInstanceOf(NetworkError);
    });
});
