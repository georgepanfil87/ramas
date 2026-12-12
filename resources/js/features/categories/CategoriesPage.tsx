import { ChevronRight } from 'lucide-react';
import { Link, useSearchParams } from 'react-router';
import { ErrorState, PageHeader, RowCard, SectionLabel, SkeletonRows } from '@/components/PageHeader';
import { cn } from '@/lib/utils';
import { ro } from '@/strings/ro';
import { useArchiveCategory, useCategories, type CategoryKind } from './queries';

const KINDS: CategoryKind[] = ['income', 'expense'];

export function ColorDot({ color, muted = false }: { color: string; muted?: boolean }) {
    return (
        <span
            aria-hidden
            className={cn('size-3.5 shrink-0 rounded-full', muted && 'opacity-40')}
            style={{ backgroundColor: color }}
        />
    );
}

/** S4 Categorii: Venituri / Cheltuieli tabs, active list, archived list with "Restaurează". */
export function CategoriesPage() {
    const [params, setParams] = useSearchParams();
    const kind: CategoryKind = params.get('kind') === 'income' ? 'income' : 'expense';
    const categories = useCategories({ kind, withArchived: true });
    const archive = useArchiveCategory();

    const active = categories.data?.filter((c) => c.archived_at === null) ?? [];
    const archived = categories.data?.filter((c) => c.archived_at !== null) ?? [];

    return (
        <main className="mx-auto flex max-w-md flex-col px-5 pt-5 pb-8 lg:max-w-xl lg:pt-12">
            <PageHeader
                title={ro.categories.title}
                backTo="/more"
                action={
                    <Link
                        to={`/categories/new?kind=${kind}`}
                        className="text-[15px] font-semibold text-primary hover:text-primary-hover"
                    >
                        {ro.categories.add}
                    </Link>
                }
            />

            <div
                role="tablist"
                aria-label={ro.categories.title}
                className="mb-4 grid grid-cols-2 gap-1 rounded-md bg-muted p-1"
            >
                {KINDS.map((value) => (
                    <button
                        key={value}
                        type="button"
                        role="tab"
                        aria-selected={kind === value}
                        onClick={() => setParams({ kind: value }, { replace: true })}
                        className={cn(
                            'h-10 rounded-[10px] text-[14px] font-semibold transition-colors',
                            kind === value ? 'bg-card text-foreground shadow-sm' : 'text-muted-foreground',
                        )}
                    >
                        {ro.categories.tabs[value]}
                    </button>
                ))}
            </div>

            {categories.isPending ? <SkeletonRows rows={6} /> : null}
            {categories.isError ? (
                <ErrorState message={ro.categories.loadFailed} onRetry={() => void categories.refetch()} />
            ) : null}
            {categories.isSuccess && active.length === 0 ? (
                <p className="rounded-lg border border-border bg-card px-6 py-8 text-center text-[15px] text-muted-foreground">
                    {ro.categories.empty}
                </p>
            ) : null}

            {active.length > 0 ? (
                <RowCard>
                    {active.map((category) => (
                        <Link
                            key={category.id}
                            to={`/categories/${category.id}`}
                            className="flex min-h-[56px] items-center gap-3 px-4 hover:bg-muted/60"
                        >
                            <ColorDot color={category.color} />
                            <span className="min-w-0 flex-1 truncate text-[16px]">{category.name}</span>
                            <ChevronRight className="size-4 shrink-0 text-muted-foreground" aria-hidden />
                        </Link>
                    ))}
                </RowCard>
            ) : null}

            {archived.length > 0 ? (
                <>
                    <SectionLabel>{ro.categories.archivedSection}</SectionLabel>
                    <RowCard>
                        {archived.map((category) => (
                            <div key={category.id} className="flex min-h-[56px] items-center gap-3 px-4">
                                <ColorDot color={category.color} muted />
                                <Link
                                    to={`/categories/${category.id}`}
                                    className="min-w-0 flex-1 truncate text-[16px] text-muted-foreground"
                                >
                                    {category.name}
                                </Link>
                                <button
                                    type="button"
                                    disabled={archive.isPending}
                                    onClick={() => archive.mutate({ id: category.id, archived: false })}
                                    className="shrink-0 text-[15px] text-muted-foreground hover:text-foreground"
                                >
                                    {ro.categories.restore}
                                </button>
                            </div>
                        ))}
                    </RowCard>
                </>
            ) : null}
        </main>
    );
}
