import { ArrowLeftRight, ArrowUp, Tag } from 'lucide-react';
import { Link } from 'react-router';
import { CATEGORY_ICONS } from '@/features/categories/appearance';
import { cn } from '@/lib/utils';
import { rowAmount, transactionBadges, transactionSubtitle, transactionTitle, type Badge } from './format';
import type { Transaction } from './types';

const badgeTones: Record<Badge['tone'], string> = {
    neutral: 'bg-badge-neutral text-badge-neutral-foreground',
    auto: 'bg-badge-auto text-badge-auto-foreground',
    warning: 'bg-warning-subtle text-warning-subtle-foreground',
};

export function Badges({ transaction }: { transaction: Transaction }) {
    return (
        <>
            {transactionBadges(transaction).map((badge) => (
                <span
                    key={badge.label}
                    className={cn(
                        'shrink-0 rounded-full px-2 py-0.5 text-[11px] leading-4 font-semibold',
                        badgeTones[badge.tone],
                    )}
                >
                    {badge.label}
                </span>
            ))}
        </>
    );
}

/** 36 × 36 icon: the category's for expenses, a green arrow for income, arrows for a transfer (mockup T1). */
export function TransactionIcon({ transaction, className }: { transaction: Transaction; className?: string }) {
    if (transaction.kind === 'income') {
        return (
            <span
                className={cn(
                    'flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-income-subtle text-income',
                    className,
                )}
            >
                <ArrowUp className="size-[18px]" aria-hidden />
            </span>
        );
    }
    const Icon =
        transaction.kind === 'transfer' ? ArrowLeftRight : (CATEGORY_ICONS[transaction.category?.icon ?? ''] ?? Tag);
    return (
        <span
            className={cn(
                'flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-muted text-foreground',
                className,
            )}
        >
            <Icon className="size-[18px]" strokeWidth={1.75} aria-hidden />
        </span>
    );
}

export const amountClass: Record<Transaction['kind'], string> = {
    income: 'text-income',
    expense: 'text-expense',
    transfer: 'text-muted-foreground',
};

/** A mobile row of T1: icon, title with badges, category · account, signed amount. */
export function TransactionRow({ transaction }: { transaction: Transaction }) {
    const planned = transaction.status === 'planned';

    return (
        <Link
            to={`/transactions/${transaction.id}`}
            className="flex min-h-[64px] items-center gap-3 px-1 py-2 hover:bg-muted/60 focus-visible:bg-muted/60"
        >
            <TransactionIcon transaction={transaction} />
            <span className="min-w-0 flex-1">
                <span className="flex min-w-0 items-center gap-1.5">
                    <span className={cn('truncate text-[16px] leading-6', planned && 'text-planned')}>
                        {transactionTitle(transaction)}
                    </span>
                    <Badges transaction={transaction} />
                </span>
                <span className="block truncate text-[13px] leading-[18px] text-muted-foreground">
                    {transactionSubtitle(transaction)}
                </span>
            </span>
            <span
                className={cn(
                    'shrink-0 text-[15px] font-semibold tabular-nums',
                    planned ? 'text-planned' : amountClass[transaction.kind],
                )}
            >
                {rowAmount(transaction, { withCurrency: false })}
            </span>
        </Link>
    );
}
