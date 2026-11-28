import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api, ApiError } from '@/lib/api';
import type { EmailValues, LoginValues, RegisterValues } from './schemas';
import { forgetPendingEmail, rememberPendingEmail } from './pendingEmail';
import type { MessageResponse, User } from './types';

export const meQueryKey = ['auth', 'me'] as const;

export type Session = { status: 'authenticated'; user: User } | { status: 'unverified' } | { status: 'guest' };

/**
 * Who is logged in. GET /auth/me answers 200 (verified user), 403 (logged in, email not verified)
 * or 401 (guest); 401 here is an answer, not an error, so the global 401 handler is skipped.
 */
export function useSession() {
    return useQuery({
        queryKey: meQueryKey,
        queryFn: async (): Promise<Session> => {
            try {
                const { data } = await api.get<{ data: User }>('/auth/me', { skipUnauthorizedHandler: true });
                forgetPendingEmail();
                return { status: 'authenticated', user: data };
            } catch (error) {
                if (error instanceof ApiError && error.status === 401) {
                    return { status: 'guest' };
                }
                if (error instanceof ApiError && error.status === 403) {
                    return { status: 'unverified' };
                }
                throw error;
            }
        },
        staleTime: 5 * 60 * 1000,
        retry: false,
    });
}

export function useLogin() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: (values: LoginValues) =>
            api.post<{ data: User }>('/auth/login', values, { skipUnauthorizedHandler: true }),
        onSuccess: ({ data }) => {
            if (data.email_verified) {
                forgetPendingEmail();
            } else {
                rememberPendingEmail(data.email);
            }
            queryClient.setQueryData<Session>(
                meQueryKey,
                data.email_verified ? { status: 'authenticated', user: data } : { status: 'unverified' },
            );
        },
    });
}

export function useRegister() {
    return useMutation({
        mutationFn: (values: RegisterValues) => api.post<MessageResponse>('/auth/register', values),
        onSuccess: (_data, values) => rememberPendingEmail(values.email.trim().toLowerCase()),
    });
}

export function useResendVerification() {
    return useMutation({
        mutationFn: (values: EmailValues) => api.post<MessageResponse>('/auth/email/resend', values),
    });
}

export function useForgotPassword() {
    return useMutation({
        mutationFn: (values: EmailValues) => api.post<MessageResponse>('/auth/password/forgot', values),
    });
}

export function useResetPassword() {
    return useMutation({
        mutationFn: (values: { token: string; email: string; password: string }) =>
            api.post<MessageResponse>('/auth/password/reset', values),
    });
}

export function useLogout() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: () => api.post<undefined>('/auth/logout', undefined, { skipUnauthorizedHandler: true }),
        // Only a confirmed logout clears the local state: if the request fails the session is still valid.
        onSuccess: () => {
            forgetPendingEmail();
            queryClient.clear();
            queryClient.setQueryData<Session>(meQueryKey, { status: 'guest' });
        },
    });
}
