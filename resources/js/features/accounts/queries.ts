import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '@/lib/api';
import type { MoneyJson } from '@/lib/money';

export type AccountType = 'current' | 'cash' | 'savings' | 'credit_card';

export const ACCOUNT_TYPES: readonly AccountType[] = ['current', 'cash', 'savings', 'credit_card'];

/** Mirrors app/Http/Resources/AccountResource.php. */
export interface Account {
    id: string;
    name: string;
    type: AccountType;
    currency: string;
    opening_balance: MoneyJson;
    opening_date: string;
    /** Opening balance + confirmed flows after opening_date, in the account's currency (M2/6). */
    balance: MoneyJson;
    /** The balance in RON at the latest BNR rate; null while a foreign rate is missing. */
    balance_base: MoneyJson | null;
    balance_fx: { rate: string | null; rate_date: string | null; status: 'ok' | 'pending' } | null;
    archived_at: string | null;
    currency_locked: boolean;
    deletable: boolean;
}

export interface NewAccount {
    name: string;
    type: AccountType;
    currency: string;
    opening_balance_minor: number;
}

export type AccountChanges = Partial<Pick<Account, 'name' | 'type' | 'currency'>>;

const accountsKey = ['accounts'] as const;

/** S3 lists archived accounts too; selectors (T2) ask for active ones only. */
export function useAccounts({ withArchived = false }: { withArchived?: boolean } = {}) {
    return useQuery({
        queryKey: [...accountsKey, { withArchived }],
        queryFn: async () =>
            (await api.get<{ data: Account[] }>(`/accounts${withArchived ? '?with_archived=1' : ''}`)).data,
    });
}

export interface AccountsTotal {
    amount: MoneyJson;
    complete: boolean;
    rates: { currency: string; rate: string | null; rate_date: string | null; status: 'ok' | 'pending' }[];
}

/** S3: every account with its balance, plus the total of the active ones in RON. */
export function useAccountsOverview() {
    return useQuery({
        queryKey: [...accountsKey, 'overview'],
        queryFn: () => api.get<{ data: Account[]; meta: { total: AccountsTotal } }>('/accounts?with_archived=1'),
    });
}

export function useAccount(id: string | undefined) {
    return useQuery({
        queryKey: [...accountsKey, 'detail', id],
        queryFn: async () => (await api.get<{ data: Account }>(`/accounts/${encodeURIComponent(id ?? '')}`)).data,
        enabled: id !== undefined,
    });
}

function useAccountMutation<TVariables>(request: (variables: TVariables) => Promise<unknown>) {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: request,
        onSuccess: () => queryClient.invalidateQueries({ queryKey: accountsKey }),
    });
}

export function useCreateAccount() {
    return useAccountMutation(
        async (account: NewAccount) => (await api.post<{ data: Account }>('/accounts', account)).data,
    );
}

export function useUpdateAccount(id: string) {
    return useAccountMutation(
        async (changes: AccountChanges) =>
            (await api.patch<{ data: Account }>(`/accounts/${encodeURIComponent(id)}`, changes)).data,
    );
}

export function useArchiveAccount() {
    return useAccountMutation(({ id, archived }: { id: string; archived: boolean }) =>
        api.post<{ data: Account }>(`/accounts/${encodeURIComponent(id)}/${archived ? 'archive' : 'restore'}`),
    );
}

export function useDeleteAccount() {
    return useAccountMutation((id: string) => api.delete<undefined>(`/accounts/${encodeURIComponent(id)}`));
}
