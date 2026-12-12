import { ArrowLeftRight, ChevronDown, List, Search } from 'lucide-react';
import { useEffect, useId, useMemo, useState, type ReactNode } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router';
import { ErrorState } from '@/components/PageHeader';
import { Button } from '@/components/ui/button';
import { useCurrentUser } from '@/app/AppLayout';
import { useAccounts } from '@/features/accounts/queries';
import { useCategories } from '@/features/categories/queries';
import { formatDayHeader, formatShortDate, monthRange, todayIn } from '@/lib/dates';
import { cn } from '@/lib/utils';
import { ro } from '@/strings/ro';
import { baseEquivalent, formatDayTotal, groupTransactions, rowAmount, transactionTitle } from './format';
import { useTransactions } from './queries';
import { amountClass, Badges, TransactionRow } from './TransactionRow';
import { useTransactionSheet } from './TransactionSheet';
import type { Transaction, TransactionFilters, TransactionKind } from './types';

const t = ro.transactions;

type Period = 'all' | 'this' | 'last' | 'custom';

/** Filters live in the URL, so "back" from T3 keeps them. */
function useFilters() {
    const [params, setParams] = useSearchParams();
    const user = useCurrentUser();
    const today = todayIn(user.timezone);

    const period = (
        ['this', 'last', 'custom'].includes(params.get('period') ?? '') ? params.get('period') : 'all'
    ) as Period;
    const range =
        period === 'this'
            ? monthRange(today)
            : period === 'last'
              ? monthRange(today, -1)
              : period === 'custom'
                ? { from: params.get('from') ?? '', to: params.get('to') ?? '' }
                : { from: '', to: '' };

    const filters: TransactionFilters = {
        from: range.from || undefined,
        to: range.to || undefined,
        account_id: params.get('account') ?? undefined,
        category_id: params.get('category') ?? undefined,
        kind: (params.get('kind') as TransactionKind | null) ?? undefined,
        q: params.get('q') ?? undefined,
    };

    const set = (changes: Record<string, string | null>) =>
        setParams(
            (current) => {
                const next = new URLSearchParams(current);
                for (const [key, value] of Object.entries(changes)) {
                    if (value === null || value === '') next.delete(key);
                    else next.set(key, value);
                }
                return next;
            },
            { replace: true },
        );

    const active = Object.entries(filters).some(([, value]) => value !== undefined && value !== '');

    return { filters, period, range, set, active, params };
}

/** A filter chip (mockup T1): a native <select> covering a pill, active when it has a value. */
function FilterChip<T extends string>({
    label,
    value,
    display,
    options,
    onChange,
}: {
    label: string;
    value: T;
    display: string;
    options: { value: T; label: string }[];
    onChange: (value: T) => void;
}) {
    const id = useId();
    const active = value !== '' && value !== 'all';
    return (
        <span
            className={cn(
                'relative inline-flex h-9 shrink-0 items-center gap-1 rounded-full border px-3 text-[14px] focus-within:ring-[3px] focus-within:ring-ring/50',
                active
                    ? 'border-transparent bg-badge-auto font-semibold text-primary'
                    : 'border-border bg-card text-foreground',
            )}
        >
            <label htmlFor={id} className="sr-only">
                {label}
            </label>
            <span aria-hidden className="max-w-[60vw] truncate">
                {display}
            </span>
            <ChevronDown aria-hidden className="size-4 shrink-0" />
            <select
                id={id}
                value={value}
                onChange={(event) => onChange(event.target.value as T)}
                className="absolute inset-0 cursor-pointer opacity-0"
            >
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </span>
    );
}

function SearchBox({ initial, onSearch }: { initial: string; onSearch: (text: string) => void }) {
    const [text, setText] = useState(initial);

    useEffect(() => {
        const timer = window.setTimeout(() => {
            if (text.trim() !== initial) onSearch(text.trim());
        }, 300);
        return () => window.clearTimeout(timer);
    }, [initial, onSearch, text]);

    return (
        <label className="flex h-11 min-w-0 flex-1 items-center gap-2 rounded-md border border-input bg-card px-3 focus-within:border-primary lg:h-12">
            <Search aria-hidden className="size-4 shrink-0 text-muted-foreground" />
            <span className="sr-only">{t.searchLabel}</span>
            <input
                type="search"
                value={text}
                maxLength={100}
                onChange={(event) => setText(event.target.value)}
                placeholder={t.searchPlaceholder}
                className="min-w-0 flex-1 bg-transparent text-[16px] outline-none placeholder:text-muted-foreground"
            />
        </label>
    );
}

function Filters({ state }: { state: ReturnType<typeof useFilters> }) {
    const { period, range, set, params } = state;
    const accounts = useAccounts({ withArchived: true });
    const categories = useCategories({ withArchived: true });

    const accountId = params.get('account') ?? '';
    const categoryId = params.get('category') ?? '';
    const kind = params.get('kind') ?? '';

    const periodDisplay =
        period !== 'all' && range.from && range.to
            ? `${t.filters.period}: ${t.periodValue(formatShortDate(range.from), formatShortDate(range.to))}`
            : period === 'custom'
              ? `${t.filters.period}: ${t.filters.custom}`
              : t.filters.period;

    return (
        <>
            <div
                role="group"
                aria-label={t.filters.label}
                className="-mx-5 flex gap-2 overflow-x-auto px-5 pb-1 lg:mx-0 lg:px-0"
            >
                <FilterChip<Period>
                    label={t.filters.period}
                    value={period}
                    display={periodDisplay}
                    options={[
                        { value: 'all', label: t.filters.allPeriod },
                        { value: 'this', label: t.filters.thisMonth },
                        { value: 'last', label: t.filters.lastMonth },
                        { value: 'custom', label: t.filters.custom },
                    ]}
                    onChange={(value) => set({ period: value === 'all' ? null : value, from: null, to: null })}
                />
                <FilterChip<string>
                    label={t.filters.account}
                    value={accountId}
                    display={accounts.data?.find((a) => a.id === accountId)?.name ?? t.filters.account}
                    options={[
                        { value: '', label: t.filters.all },
                        ...(accounts.data ?? []).map((a) => ({ value: a.id, label: a.name })),
                    ]}
                    onChange={(value) => set({ account: value })}
                />
                <FilterChip<string>
                    label={t.filters.category}
                    value={categoryId}
                    display={categories.data?.find((c) => c.id === categoryId)?.name ?? t.filters.category}
                    options={[
                        { value: '', label: t.filters.all },
                        ...(categories.data ?? []).map((c) => ({ value: c.id, label: c.name })),
                    ]}
                    onChange={(value) => set({ category: value })}
                />
                <FilterChip<string>
                    label={t.filters.kind}
                    value={kind}
                    display={kind ? t.kindFilters[kind as TransactionKind] : t.filters.kind}
                    options={[
                        { value: '', label: t.filters.all },
                        ...(['expense', 'income', 'transfer'] as const).map((k) => ({
                            value: k,
                            label: t.kindFilters[k],
                        })),
                    ]}
                    onChange={(value) => set({ kind: value })}
                />
            </div>
            {period === 'custom' ? (
                <div className="flex gap-3">
                    {(['from', 'to'] as const).map((field) => (
                        <label key={field} className="flex flex-1 flex-col gap-1 text-[13px] text-muted-foreground">
                            {t.filters[field]}
                            <input
                                type="date"
                                value={params.get(field) ?? ''}
                                onChange={(event) => set({ [field]: event.target.value })}
                                className="h-11 rounded-md border border-input bg-card px-3 text-[16px] text-foreground"
                            />
                        </label>
                    ))}
                </div>
            ) : null}
        </>
    );
}

/** Loading (mockup "T1 · încărcare"): grey day labels and rows with icon squares. */
function ListSkeleton() {
    return (
        <div aria-busy="true" aria-label={ro.common.loadingList} className="flex flex-col gap-5">
            {[3, 2].map((rows, group) => (
                <div key={group} className="flex flex-col gap-3">
                    <span className="h-3 w-24 animate-pulse rounded bg-muted" />
                    {Array.from({ length: rows }, (_, i) => (
                        <div key={i} className="flex items-center gap-3">
                            <span className="size-9 animate-pulse rounded-[10px] bg-muted" />
                            <span className="flex flex-1 flex-col gap-2">
                                <span className="h-3.5 w-2/5 animate-pulse rounded bg-muted" />
                                <span className="h-3 w-1/4 animate-pulse rounded bg-muted" />
                            </span>
                            <span className="h-3.5 w-14 animate-pulse rounded bg-muted" />
                        </div>
                    ))}
                </div>
            ))}
        </div>
    );
}

function EmptyState() {
    const sheet = useTransactionSheet();
    return (
        <div className="flex flex-col items-center gap-3 px-4 pt-16 pb-8 text-center">
            <span className="mb-2 flex size-16 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <List className="size-7" aria-hidden />
            </span>
            <h2 className="text-[17px] leading-6 font-semibold">{t.empty.title}</h2>
            <p className="max-w-xs text-[15px] leading-[22px] text-muted-foreground">{t.empty.body}</p>
            <div className="mt-4 flex w-full max-w-xs flex-col gap-3">
                <Button type="button" onClick={sheet.openNew}>
                    {t.empty.add}
                </Button>
                <Button asChild variant="outline" className="border-border text-foreground">
                    <Link to="/import">{t.empty.import}</Link>
                </Button>
            </div>
        </div>
    );
}

function GroupLabel({ children, end }: { children: ReactNode; end?: ReactNode }) {
    return (
        <div className="flex items-center justify-between px-1 pt-5 pb-1 text-[11px] font-semibold tracking-[0.06em] text-muted-foreground uppercase">
            <span>{children}</span>
            {end ? <span className="tabular-nums">{end}</span> : null}
        </div>
    );
}

/** Mobile list: "Urmează" groups (dotted card) and days with their total. */
function MobileList({ rows, dayTotals }: { rows: Transaction[]; dayTotals: Parameters<typeof groupTransactions>[1] }) {
    const groups = useMemo(() => groupTransactions(rows, dayTotals), [rows, dayTotals]);

    return (
        <div className="lg:hidden">
            {groups.map((group) =>
                group.type === 'planned' ? (
                    <section key={group.key}>
                        <GroupLabel end={t.sections.planned}>{t.upcoming(formatShortDate(group.date))}</GroupLabel>
                        <div className="rounded-lg border border-dashed border-planned-border px-2">
                            {group.rows.map((row) => (
                                <TransactionRow key={row.id} transaction={row} />
                            ))}
                        </div>
                    </section>
                ) : (
                    <section key={group.key}>
                        <GroupLabel end={group.total ? formatDayTotal(group.total) : undefined}>
                            {formatDayHeader(group.date)}
                        </GroupLabel>
                        {group.rows.map((row) => (
                            <TransactionRow key={row.id} transaction={row} />
                        ))}
                    </section>
                ),
            )}
        </div>
    );
}

/** Desktop (mockup "T1 Listă tranzacții 🖥"): a table, planned first, then confirmed. */
function DesktopTable({ rows }: { rows: Transaction[] }) {
    const navigate = useNavigate();
    const planned = rows.filter((row) => row.status === 'planned');
    const others = rows.filter((row) => row.status !== 'planned');

    const section = (label: string, list: Transaction[]) =>
        list.length === 0 ? null : (
            <tbody>
                <tr>
                    <th
                        colSpan={5}
                        scope="colgroup"
                        className="bg-muted/50 px-6 py-3 text-left text-[11px] font-semibold tracking-[0.06em] text-muted-foreground uppercase"
                    >
                        {label}
                    </th>
                </tr>
                {list.map((row) => {
                    const isPlanned = row.status === 'planned';
                    const equivalent = baseEquivalent(row);
                    return (
                        <tr
                            key={row.id}
                            onClick={() => void navigate(`/transactions/${row.id}`)}
                            className={cn(
                                'cursor-pointer border-t hover:bg-muted/40',
                                isPlanned ? 'border-dashed border-planned-border text-planned' : 'border-border',
                            )}
                        >
                            <td className="px-6 py-3.5 whitespace-nowrap tabular-nums">
                                {formatShortDate(row.occurred_on)}
                            </td>
                            <td className="px-3 py-3.5">
                                <span className="flex items-center gap-2">
                                    <Link
                                        to={`/transactions/${row.id}`}
                                        onClick={(event) => event.stopPropagation()}
                                        className="truncate hover:underline"
                                    >
                                        {transactionTitle(row)}
                                    </Link>
                                    <Badges transaction={row} />
                                </span>
                            </td>
                            <td className="px-3 py-3.5">
                                {row.kind === 'transfer'
                                    ? (row.counter_account?.name ?? '')
                                    : (row.category?.name ?? '')}
                            </td>
                            <td className="px-3 py-3.5">{row.account.name}</td>
                            <td
                                className={cn(
                                    'px-6 py-3.5 text-right font-semibold whitespace-nowrap tabular-nums',
                                    isPlanned ? 'text-planned' : amountClass[row.kind],
                                )}
                            >
                                {rowAmount(row, { withCurrency: true })}
                                {row.kind === 'transfer' ? (
                                    <ArrowLeftRight aria-hidden className="ml-1 inline size-4 align-[-2px]" />
                                ) : null}
                                {equivalent ? (
                                    <span className="ml-1 font-normal text-muted-foreground">{equivalent}</span>
                                ) : null}
                            </td>
                        </tr>
                    );
                })}
            </tbody>
        );

    return (
        <div className="hidden overflow-hidden rounded-lg border border-border bg-card lg:block">
            <table className="w-full text-[15px]">
                <thead>
                    <tr className="text-left text-[12px] font-semibold tracking-[0.06em] text-muted-foreground uppercase">
                        <th scope="col" className="px-6 py-4" aria-sort="descending">
                            {t.columns.date} ↓
                        </th>
                        <th scope="col" className="px-3 py-4">
                            {t.columns.title}
                        </th>
                        <th scope="col" className="px-3 py-4">
                            {t.columns.category}
                        </th>
                        <th scope="col" className="px-3 py-4">
                            {t.columns.account}
                        </th>
                        <th scope="col" className="px-6 py-4 text-right">
                            {t.columns.amount}
                        </th>
                    </tr>
                </thead>
                {section(t.sections.planned, planned)}
                {section(t.sections.confirmed, others)}
            </table>
        </div>
    );
}

/** T1 Listă tranzacții: search, filters, list grouped by day (mobile) or table (desktop). */
export function TransactionsPage() {
    const state = useFilters();
    const sheet = useTransactionSheet();
    const list = useTransactions(state.filters);

    const pages = useMemo(() => list.data?.pages ?? [], [list.data]);
    const rows = pages.flatMap((page) => page.data);
    const dayTotals = useMemo(() => pages.flatMap((page) => page.meta.day_totals), [pages]);
    const summary = pages[0]?.meta.summary;

    return (
        <main className="mx-auto flex max-w-md flex-col gap-3 px-5 pt-5 pb-8 lg:max-w-none lg:px-12 lg:pt-10">
            <header className="flex items-center justify-between gap-3">
                <h1 className="text-2xl leading-[30px] font-semibold tracking-[-0.01em] lg:text-[32px] lg:leading-10">
                    {t.title}
                </h1>
                <div className="hidden gap-3 lg:flex">
                    <Button asChild variant="outline" className="border-border text-foreground">
                        <Link to="/import">{t.importCsv}</Link>
                    </Button>
                    <Button type="button" onClick={sheet.openNew}>
                        {t.add}
                    </Button>
                </div>
            </header>

            <div className="flex flex-col gap-3 lg:flex-row lg:items-center">
                <SearchBox
                    key={state.params.get('q') ?? ''}
                    initial={state.params.get('q') ?? ''}
                    onSearch={(text) => state.set({ q: text })}
                />
                <Filters state={state} />
                {summary ? (
                    <p className="hidden text-[14px] text-muted-foreground lg:block">
                        {t.summary(
                            summary.confirmed_count,
                            summary.planned_count,
                            summary.spent.amount_minor > 0 ? `−${summary.spent.formatted}` : summary.spent.formatted,
                        )}
                    </p>
                ) : null}
            </div>

            {list.isPending ? <ListSkeleton /> : null}
            {list.isError ? <ErrorState message={t.loadFailed} onRetry={() => void list.refetch()} /> : null}

            {list.isSuccess && rows.length === 0 ? (
                state.active ? (
                    <p className="px-1 pt-10 text-center text-[15px] text-muted-foreground">{t.noResults}</p>
                ) : (
                    <EmptyState />
                )
            ) : null}

            {rows.length > 0 ? (
                <div className={cn(list.isPlaceholderData && 'opacity-60 transition-opacity')}>
                    <MobileList rows={rows} dayTotals={dayTotals} />
                    <DesktopTable rows={rows} />
                </div>
            ) : null}

            {list.hasNextPage ? (
                <Button
                    type="button"
                    variant="outline"
                    className="self-center border-border text-foreground"
                    disabled={list.isFetchingNextPage}
                    onClick={() => void list.fetchNextPage()}
                >
                    {list.isFetchingNextPage ? ro.common.loading : t.loadMore}
                </Button>
            ) : null}
        </main>
    );
}
