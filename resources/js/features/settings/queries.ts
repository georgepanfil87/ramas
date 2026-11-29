import { useMutation, useQueryClient } from '@tanstack/react-query';
import { meQueryKey, type Session } from '@/features/auth/queries';
import type { User } from '@/features/auth/types';
import { api } from '@/lib/api';

export type SettingsPatch = Partial<Pick<User, 'salary_day' | 'cycle_mode' | 'include_carryover' | 'timezone'>>;

/**
 * PATCH /api/v1/settings. Optimistic: the new value shows immediately and is rolled back if the
 * server refuses it. The confirmed user from the server replaces the cached one.
 */
export function useUpdateSettings() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: (patch: SettingsPatch) => api.patch<{ data: User }>('/settings', patch),
        onMutate: async (patch) => {
            await queryClient.cancelQueries({ queryKey: meQueryKey });
            const previous = queryClient.getQueryData<Session>(meQueryKey);
            if (previous?.status === 'authenticated') {
                const optimistic: Session = { status: 'authenticated', user: { ...previous.user, ...patch } };
                queryClient.setQueryData(meQueryKey, optimistic);
            }
            return { previous };
        },
        onError: (_error, _patch, context) => {
            if (context?.previous) {
                queryClient.setQueryData(meQueryKey, context.previous);
            }
        },
        onSuccess: ({ data }) => {
            const confirmed: Session = { status: 'authenticated', user: data };
            queryClient.setQueryData(meQueryKey, confirmed);
        },
    });
}
