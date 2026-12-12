import { keepPreviousData, useInfiniteQuery, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '@/lib/api';
import type { FxRate, Transaction, TransactionFilters, TransactionInput, TransactionsPage } from './types';

export const PAGE_SIZE = 50;

const transactionsKey = ['transactions'] as const;

function query(filters: TransactionFilters, page: number): string {
    const params = new URLSearchParams({ page: String(page), per_page: String(PAGE_SIZE) });
    for (const [key, value] of Object.entries(filters)) {
        if (typeof value === 'string' && value.trim() !== '') params.set(key, value.trim());
    }
    return params.toString();
}

/** T1: newest first, one page of 50 at a time ("Încarcă mai multe"). */
export function useTransactions(filters: TransactionFilters) {
    return useInfiniteQuery({
        queryKey: [...transactionsKey, 'list', filters],
        queryFn: ({ pageParam }) => api.get<TransactionsPage>(`/transactions?${query(filters, pageParam)}`),
        initialPageParam: 1,
        getNextPageParam: (last) =>
            last.meta.current_page < last.meta.last_page ? last.meta.current_page + 1 : undefined,
        placeholderData: keepPreviousData,
    });
}

export function useTransaction(id: string | undefined) {
    return useQuery({
        queryKey: [...transactionsKey, 'detail', id],
        queryFn: async () =>
            (await api.get<{ data: Transaction }>(`/transactions/${encodeURIComponent(id ?? '')}`)).data,
        enabled: id !== undefined,
    });
}

/** The BNR rate a transaction of that currency and day would get (T4 preview). RON needs no request. */
export function useFxRate(currency: string | undefined, date: string, enabled: boolean) {
    return useQuery({
        queryKey: ['fx-rate', currency, date],
        queryFn: async () =>
            (
                await api.get<{ data: FxRate }>(
                    `/fx/rate?${new URLSearchParams({ currency: currency ?? '', date }).toString()}`,
                )
            ).data,
        enabled: enabled && currency !== undefined && currency !== 'RON',
        staleTime: 5 * 60 * 1000,
    });
}

/** Saving or deleting a transaction also changes the accounts (currency lock, deletable) and categories. */
function useTransactionMutation<TVariables, TResult>(request: (variables: TVariables) => Promise<TResult>) {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: request,
        onSuccess: async () => {
            await Promise.all([
                queryClient.invalidateQueries({ queryKey: transactionsKey }),
                queryClient.invalidateQueries({ queryKey: ['accounts'] }),
                queryClient.invalidateQueries({ queryKey: ['categories'] }),
            ]);
        },
    });
}

export function useCreateTransaction() {
    return useTransactionMutation(
        async (input: TransactionInput) => (await api.post<{ data: Transaction }>('/transactions', input)).data,
    );
}

export function useUpdateTransaction(id: string) {
    return useTransactionMutation(
        async (input: Partial<TransactionInput>) =>
            (await api.patch<{ data: Transaction }>(`/transactions/${encodeURIComponent(id)}`, input)).data,
    );
}

export function useDeleteTransaction() {
    return useTransactionMutation((id: string) => api.delete<undefined>(`/transactions/${encodeURIComponent(id)}`));
}
