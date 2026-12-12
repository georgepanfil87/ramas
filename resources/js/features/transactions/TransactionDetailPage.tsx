import { useState, type ReactNode } from 'react';
import { useNavigate, useParams } from 'react-router';
import { Notice } from '@/components/Notice';
import { ErrorState, PageHeader, RowCard, SkeletonRows } from '@/components/PageHeader';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { ApiError } from '@/lib/api';
import { formatDate, formatLongDate, formatShortDate } from '@/lib/dates';
import { formatRate } from '@/lib/fx';
import { cn } from '@/lib/utils';
import { ro } from '@/strings/ro';
import { rowAmount, transactionTitle } from './format';
import { useDeleteTransaction, useTransaction } from './queries';
import { amountClass, TransactionIcon } from './TransactionRow';
import { useTransactionSheet } from './TransactionSheet';
import type { Transaction } from './types';

const t = ro.transactions.detail;

/**
 * The line under the amount for a foreign-currency transaction (T3, criterion of M2 step 5):
 * "≈ 248,70 lei · curs BNR 4,9750 din 5 ian 2027". Null for RON.
 */
export function rateLine(transaction: Transaction): string | null {
    if (transaction.amount.currency === 'RON') return null;

    const { fx, amount_base: base } = transaction;
    if (base === null || fx.rate === null) return t.rateMissing;

    const equivalent = `≈ ${base.formatted}`;
    const rate = formatRate(fx.rate);
    const date = fx.rate_date ? formatDate(fx.rate_date) : '';

    if (fx.source === 'manual') return t.rateManual(equivalent, rate);
    if (fx.status === 'pending') return t.ratePending(equivalent, rate, date);
    if (fx.estimated) return t.rateEstimated(equivalent, rate, date);
    return t.rateBnr(equivalent, rate, date);
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex min-h-[52px] items-center justify-between gap-4 px-4 py-2">
            <dt className="shrink-0 text-[15px] text-muted-foreground">{label}</dt>
            <dd className="min-w-0 text-right text-[15px] break-words">{children}</dd>
        </div>
    );
}

function accountName(account: { name: string; archived: boolean }): string {
    return account.archived ? `${account.name} (${t.archived})` : account.name;
}

function Detail({ transaction }: { transaction: Transaction }) {
    const navigate = useNavigate();
    const sheet = useTransactionSheet();
    const remove = useDeleteTransaction();
    const [confirming, setConfirming] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const title = transactionTitle(transaction);
    const amount = rowAmount(transaction, { withCurrency: true });
    const line = rateLine(transaction);
    const isTransfer = transaction.kind === 'transfer';

    const onDelete = async () => {
        setError(null);
        try {
            await remove.mutateAsync(transaction.id);
            await navigate('/transactions');
        } catch (cause) {
            setConfirming(false);
            setError(cause instanceof ApiError ? cause.message : ro.common.genericError);
        }
    };

    return (
        <div className="flex flex-col gap-5">
            {error ? <Notice tone="danger">{error}</Notice> : null}

            <div className="flex flex-col items-center gap-2 pt-2 text-center">
                <TransactionIcon transaction={transaction} className="size-12 rounded-md" />
                <p className="text-[17px] font-semibold">{title}</p>
                <p
                    className={cn(
                        'text-[36px] leading-[44px] font-bold tracking-[-0.03em] tabular-nums',
                        transaction.status === 'planned' ? 'text-planned' : amountClass[transaction.kind],
                    )}
                >
                    {amount}
                </p>
                {line ? <p className="text-[13px] leading-[18px] text-muted-foreground">{line}</p> : null}
            </div>

            <RowCard>
                <dl className="divide-y divide-border">
                    <Row label={t.date}>{formatLongDate(transaction.occurred_on)}</Row>
                    {isTransfer ? (
                        <>
                            <Row label={t.from}>{accountName(transaction.account)}</Row>
                            <Row label={t.to}>
                                {transaction.counter_account ? accountName(transaction.counter_account) : ''}
                            </Row>
                            {transaction.counter_amount &&
                            transaction.counter_amount.currency !== transaction.amount.currency ? (
                                <Row label={t.received}>
                                    <span className="font-semibold tabular-nums">
                                        {transaction.counter_amount.formatted}
                                    </span>
                                </Row>
                            ) : null}
                        </>
                    ) : (
                        <>
                            <Row label={t.account}>{accountName(transaction.account)}</Row>
                            <Row label={t.category}>
                                {transaction.category
                                    ? transaction.category.archived
                                        ? `${transaction.category.name} (${t.archived})`
                                        : transaction.category.name
                                    : ''}
                            </Row>
                        </>
                    )}
                    {transaction.merchant ? <Row label={t.merchant}>{transaction.merchant}</Row> : null}
                    {transaction.description ? <Row label={t.description}>{transaction.description}</Row> : null}
                    {transaction.notes ? <Row label={t.notes}>{transaction.notes}</Row> : null}
                    <Row label={t.source}>{t.sources[transaction.source]}</Row>
                    <Row label={t.status}>{t.statuses[transaction.status]}</Row>
                </dl>
            </RowCard>

            <div className="grid grid-cols-2 gap-3">
                <Button
                    type="button"
                    variant="outline"
                    className="border-border text-danger"
                    disabled={remove.isPending}
                    onClick={() => setConfirming(true)}
                >
                    {t.delete}
                </Button>
                <Button type="button" onClick={() => sheet.openEdit(transaction)}>
                    {t.edit}
                </Button>
            </div>

            <Dialog open={confirming} onOpenChange={setConfirming}>
                <DialogContent
                    showCloseButton={false}
                    className="max-w-[calc(100%-2.5rem)] gap-3 rounded-lg bg-card p-5 sm:max-w-sm"
                >
                    <DialogTitle className="text-[17px] leading-6 font-semibold">{t.deleteTitle}</DialogTitle>
                    <DialogDescription className="text-[15px] leading-[22px] text-muted-foreground">
                        {t.deleteBody(
                            title,
                            amount,
                            formatShortDate(transaction.occurred_on),
                            transaction.account.name,
                        )}
                    </DialogDescription>
                    <div className="mt-2 grid grid-cols-2 gap-3">
                        <Button
                            type="button"
                            variant="outline"
                            className="border-border text-foreground"
                            onClick={() => setConfirming(false)}
                        >
                            {t.cancel}
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={remove.isPending}
                            onClick={() => void onDelete()}
                        >
                            {t.confirmDelete}
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    );
}

/** T3 Detaliu tranzacție (/transactions/:id). */
export function TransactionDetailPage() {
    const { id } = useParams();
    const transaction = useTransaction(id);

    return (
        <main className="mx-auto flex max-w-md flex-col px-5 pt-5 pb-8 lg:max-w-xl lg:pt-12">
            <PageHeader title={t.title} backTo="/transactions" />
            {transaction.isPending ? <SkeletonRows rows={5} /> : null}
            {transaction.isError ? (
                <ErrorState
                    message={
                        transaction.error instanceof ApiError && transaction.error.status === 404
                            ? t.notFound
                            : t.loadFailed
                    }
                    onRetry={() => void transaction.refetch()}
                />
            ) : null}
            {transaction.data ? <Detail transaction={transaction.data} /> : null}
        </main>
    );
}
