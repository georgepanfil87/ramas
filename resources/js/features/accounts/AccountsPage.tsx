import { Link } from 'react-router';
import { ErrorState, PageHeader, RowCard, SectionLabel, SkeletonRows } from '@/components/PageHeader';
import { Button } from '@/components/ui/button';
import { ro } from '@/strings/ro';
import { formatRate } from '@/lib/fx';
import { useAccountsOverview, useArchiveAccount, type Account, type AccountsTotal } from './queries';

function AccountRow({ account }: { account: Account }) {
    return (
        <Link
            to={`/accounts/${account.id}`}
            className="flex min-h-[64px] items-center justify-between gap-4 px-4 py-3 hover:bg-muted/60"
        >
            <span className="min-w-0">
                <span className="block truncate text-[16px] leading-6">{account.name}</span>
                <span className="block text-[13px] leading-[18px] text-muted-foreground">
                    {ro.accounts.types[account.type]} · {account.currency}
                </span>
            </span>
            <span className="flex shrink-0 flex-col items-end">
                <span className="text-[15px] font-semibold tabular-nums">{account.balance.formatted}</span>
                {account.currency !== 'RON' ? (
                    <span className="text-[13px] leading-[18px] text-muted-foreground tabular-nums">
                        {account.balance_base ? `≈ ${account.balance_base.formatted}` : ro.accounts.noRate}
                    </span>
                ) : null}
            </span>
        </Link>
    );
}

/** "Total ≈ 12.839,05 lei · curs BNR 4,9750" (mockup S3). */
export function totalLine(total: AccountsTotal): string {
    const rates = total.rates
        .filter((r) => r.rate !== null)
        .map((r) => (total.rates.length > 1 ? `${r.currency} ${formatRate(r.rate ?? '')}` : formatRate(r.rate ?? '')));
    const pending = total.rates.some((r) => r.status === 'pending');
    return ro.accounts.total(total.amount.formatted, rates.join(', '), pending, !total.complete);
}

/** S3 Conturi — list. */
export function AccountsPage() {
    const overview = useAccountsOverview();
    const accounts = { ...overview, data: overview.data?.data };
    const archive = useArchiveAccount();

    const active = accounts.data?.filter((a) => a.archived_at === null) ?? [];
    const archived = accounts.data?.filter((a) => a.archived_at !== null) ?? [];

    return (
        <main className="mx-auto flex max-w-md flex-col px-5 pt-5 pb-8 lg:max-w-xl lg:pt-12">
            <PageHeader
                title={ro.accounts.title}
                backTo="/more"
                action={
                    <Link
                        to="/accounts/new"
                        className="text-[15px] font-semibold text-primary hover:text-primary-hover"
                    >
                        {ro.accounts.add}
                    </Link>
                }
            />

            {accounts.isPending ? <SkeletonRows /> : null}
            {accounts.isError ? (
                <ErrorState message={ro.accounts.loadFailed} onRetry={() => void accounts.refetch()} />
            ) : null}

            {accounts.isSuccess && active.length === 0 ? (
                <div className="flex flex-col items-center gap-4 rounded-lg border border-border bg-card px-6 py-10 text-center">
                    <p className="text-[15px] leading-[22px] text-muted-foreground">{ro.accounts.empty}</p>
                    <Button asChild>
                        <Link to="/accounts/new">{ro.accounts.emptyAction}</Link>
                    </Button>
                </div>
            ) : null}

            {active.length > 0 ? (
                <>
                    <RowCard>
                        {active.map((account) => (
                            <AccountRow key={account.id} account={account} />
                        ))}
                    </RowCard>
                    {overview.data ? (
                        <p className="mt-2 px-1 text-right text-[13px] leading-[18px] text-muted-foreground tabular-nums">
                            {totalLine(overview.data.meta.total)}
                        </p>
                    ) : null}
                </>
            ) : null}

            {archived.length > 0 ? (
                <>
                    <SectionLabel>{ro.accounts.archivedSection}</SectionLabel>
                    <RowCard>
                        {archived.map((account) => (
                            <div key={account.id} className="flex min-h-[56px] items-center justify-between gap-4 px-4">
                                <Link to={`/accounts/${account.id}`} className="min-w-0 truncate text-muted-foreground">
                                    {account.name}
                                </Link>
                                <button
                                    type="button"
                                    disabled={archive.isPending}
                                    onClick={() => archive.mutate({ id: account.id, archived: false })}
                                    className="shrink-0 text-[15px] text-muted-foreground hover:text-foreground"
                                >
                                    {ro.accounts.restore}
                                </button>
                            </div>
                        ))}
                    </RowCard>
                </>
            ) : null}
        </main>
    );
}
