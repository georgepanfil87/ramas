import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from 'react';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import type { User } from '@/features/auth/types';
import { ro } from '@/strings/ro';
import { TransactionForm } from './TransactionForm';
import type { Transaction } from './types';

interface SheetControls {
    /** T2: a new transaction (from ＋, "+ Adaugă", or the empty state of T1). */
    openNew: () => void;
    /** T3 → Editează: the same form, filled in. */
    openEdit: (transaction: Transaction) => void;
}

const SheetContext = createContext<SheetControls | null>(null);

export function useTransactionSheet(): SheetControls {
    const controls = useContext(SheetContext);
    if (controls === null) {
        throw new Error('useTransactionSheet must be used inside TransactionSheetProvider.');
    }
    return controls;
}

/**
 * The add / edit bottom sheet (T2, T4), available on every protected screen. On desktop it is the same
 * sheet, centred and narrower.
 */
export function TransactionSheetProvider({ user, children }: { user: User; children: ReactNode }) {
    const [state, setState] = useState<{ open: boolean; transaction?: Transaction; key: number }>({
        open: false,
        key: 0,
    });

    const openNew = useCallback(() => setState((s) => ({ open: true, key: s.key + 1 })), []);
    const openEdit = useCallback(
        (transaction: Transaction) => setState((s) => ({ open: true, transaction, key: s.key + 1 })),
        [],
    );
    const controls = useMemo(() => ({ openNew, openEdit }), [openNew, openEdit]);
    const close = () => setState((s) => ({ ...s, open: false }));

    return (
        <SheetContext.Provider value={controls}>
            {children}
            <Sheet open={state.open} onOpenChange={(open) => (open ? undefined : close())}>
                <SheetContent
                    side="bottom"
                    aria-describedby={undefined}
                    className="mx-auto max-h-[92dvh] w-full max-w-md gap-0 overflow-y-auto rounded-t-xl border-border bg-background px-5 pt-3 pb-[calc(20px+env(safe-area-inset-bottom))] shadow-[0_-8px_24px_rgba(31,29,26,0.08)]"
                >
                    <div aria-hidden className="mx-auto mb-4 h-1 w-10 rounded-full bg-input" />
                    <SheetTitle className="sr-only">
                        {state.transaction ? ro.transactions.form.titleEdit : ro.transactions.form.titleNew}
                    </SheetTitle>
                    {state.open ? (
                        <TransactionForm key={state.key} user={user} transaction={state.transaction} onSaved={close} />
                    ) : null}
                </SheetContent>
            </Sheet>
        </SheetContext.Provider>
    );
}
