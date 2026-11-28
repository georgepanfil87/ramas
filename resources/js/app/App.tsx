import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { useEffect, useState } from 'react';
import { RouterProvider } from 'react-router';
import { meQueryKey, type Session } from '@/features/auth/queries';
import { ApiError, setUnauthorizedHandler } from '@/lib/api';
import { followSystemTheme } from '@/lib/theme';
import { createAppRouter } from './router';

export function createAppQueryClient() {
    return new QueryClient({
        defaultOptions: {
            queries: {
                // 4xx answers are final; retry only network and server errors, once.
                retry: (failureCount, error) => !(error instanceof ApiError && error.status < 500) && failureCount < 1,
                refetchOnWindowFocus: false,
            },
        },
    });
}

export function App() {
    const [queryClient] = useState(createAppQueryClient);
    const [router] = useState(createAppRouter);

    useEffect(() => followSystemTheme(), []);

    useEffect(() => {
        // Any 401 from the API means the session is gone: forget cached data and go to the login screen.
        setUnauthorizedHandler(() => {
            queryClient.clear();
            queryClient.setQueryData<Session>(meQueryKey, { status: 'guest' });
            void router.navigate('/login', { replace: true });
        });
        return () => setUnauthorizedHandler(null);
    }, [queryClient, router]);

    return (
        <QueryClientProvider client={queryClient}>
            <RouterProvider router={router} />
        </QueryClientProvider>
    );
}
