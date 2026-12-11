import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '@/lib/api';

export type CategoryKind = 'income' | 'expense';

/** Mirrors app/Http/Resources/CategoryResource.php. */
export interface Category {
    id: string;
    name: string;
    kind: CategoryKind;
    icon: string;
    color: string;
    archived_at: string | null;
    deletable: boolean;
}

export interface NewCategory {
    name: string;
    kind: CategoryKind;
    icon: string;
    color: string;
}

export type CategoryChanges = Partial<Pick<Category, 'name' | 'icon' | 'color'>>;

const categoriesKey = ['categories'] as const;

/** S4 lists archived categories too; selectors (T2) ask for active ones only. */
export function useCategories({ kind, withArchived = false }: { kind?: CategoryKind; withArchived?: boolean } = {}) {
    const params = new URLSearchParams();
    if (kind) params.set('kind', kind);
    if (withArchived) params.set('with_archived', '1');
    const query = params.toString();

    return useQuery({
        queryKey: [...categoriesKey, { kind, withArchived }],
        queryFn: async () => (await api.get<{ data: Category[] }>(`/categories${query ? `?${query}` : ''}`)).data,
    });
}

export function useCategory(id: string | undefined) {
    return useQuery({
        queryKey: [...categoriesKey, 'detail', id],
        queryFn: async () => (await api.get<{ data: Category }>(`/categories/${encodeURIComponent(id ?? '')}`)).data,
        enabled: id !== undefined,
    });
}

function useCategoryMutation<TVariables>(request: (variables: TVariables) => Promise<unknown>) {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: request,
        onSuccess: () => queryClient.invalidateQueries({ queryKey: categoriesKey }),
    });
}

export function useCreateCategory() {
    return useCategoryMutation(
        async (category: NewCategory) => (await api.post<{ data: Category }>('/categories', category)).data,
    );
}

export function useUpdateCategory(id: string) {
    return useCategoryMutation(
        async (changes: CategoryChanges) =>
            (await api.patch<{ data: Category }>(`/categories/${encodeURIComponent(id)}`, changes)).data,
    );
}

export function useArchiveCategory() {
    return useCategoryMutation(({ id, archived }: { id: string; archived: boolean }) =>
        api.post<{ data: Category }>(`/categories/${encodeURIComponent(id)}/${archived ? 'archive' : 'restore'}`),
    );
}

export function useDeleteCategory() {
    return useCategoryMutation((id: string) => api.delete<undefined>(`/categories/${encodeURIComponent(id)}`));
}
