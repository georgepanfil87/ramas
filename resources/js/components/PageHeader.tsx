import { ChevronLeft } from 'lucide-react';
import * as React from 'react';
import { Link } from 'react-router';
import { ro } from '@/strings/ro';

/** Screen title with a back arrow and an optional action on the right (S2, S3, S4 mockups). */
export function PageHeader({ title, backTo, action }: { title: string; backTo: string; action?: React.ReactNode }) {
    return (
        <header className="mb-5 flex items-center gap-2">
            <Link
                to={backTo}
                aria-label={ro.common.back}
                className="-ml-2 flex size-11 items-center justify-center rounded-md text-foreground hover:bg-muted"
            >
                <ChevronLeft className="size-6" aria-hidden />
            </Link>
            <h1 className="flex-1 text-2xl leading-[30px] font-semibold tracking-[-0.01em]">{title}</h1>
            {action}
        </header>
    );
}

export function SectionLabel({ children }: { children: React.ReactNode }) {
    return (
        <h2 className="mt-6 mb-2 px-1 text-[11px] font-semibold tracking-[0.06em] text-muted-foreground uppercase">
            {children}
        </h2>
    );
}

/** A bordered card with dividers between its rows (cards have no shadow, tokens.md). */
export function RowCard({ children }: { children: React.ReactNode }) {
    return (
        <section className="overflow-hidden rounded-lg border border-border bg-card [&>*+*]:border-t [&>*+*]:border-border">
            {children}
        </section>
    );
}

/** Loading state: grey rows shaped like the list (skeleton). */
export function SkeletonRows({ rows = 4 }: { rows?: number }) {
    return (
        <div aria-busy="true" aria-label={ro.common.loadingList}>
            <RowCard>
                {Array.from({ length: rows }, (_, i) => (
                    <div key={i} className="flex min-h-[64px] items-center justify-between gap-4 px-4">
                        <div className="flex flex-col gap-2">
                            <span className="h-3.5 w-32 animate-pulse rounded bg-muted" />
                            <span className="h-3 w-20 animate-pulse rounded bg-muted" />
                        </div>
                        <span className="h-3.5 w-16 animate-pulse rounded bg-muted" />
                    </div>
                ))}
            </RowCard>
        </div>
    );
}

export function ErrorState({ message, onRetry }: { message: string; onRetry: () => void }) {
    return (
        <div
            role="alert"
            className="flex flex-col items-center gap-4 rounded-lg border border-border bg-card px-6 py-10 text-center"
        >
            <p className="text-[15px] leading-[22px] text-muted-foreground">{message}</p>
            <button
                type="button"
                onClick={onRetry}
                className="text-[15px] font-semibold text-primary hover:text-primary-hover"
            >
                {ro.common.retry}
            </button>
        </div>
    );
}
