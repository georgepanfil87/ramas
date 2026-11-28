import * as React from 'react';
import { ArrowLeft } from 'lucide-react';
import { Link } from 'react-router';
import { cn } from '@/lib/utils';

/**
 * Frame for A1–A4. Mobile (390 px): full screen, 20 px side padding, the primary action at the bottom.
 * Desktop: the same column, centered, as a card (the mockup only draws the phone version).
 */
export function AuthScreen({
    children,
    actions,
    back,
    onSubmit,
    className,
}: {
    children: React.ReactNode;
    actions?: React.ReactNode;
    back?: { to: string; label: string };
    onSubmit?: (event: React.BaseSyntheticEvent) => unknown;
    className?: string;
}) {
    const columnClass = cn(
        'flex w-full max-w-[440px] flex-col px-5 pt-10 pb-8 md:min-h-[720px] md:rounded-xl md:border md:bg-card md:px-8',
        className,
    );
    const content = (
        <>
            {back ? (
                <Link
                    to={back.to}
                    className="mb-5 inline-flex items-center gap-1 self-start text-[13px] text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    {back.label}
                </Link>
            ) : null}
            <div className="flex flex-1 flex-col">{children}</div>
            {actions ? <div className="mt-8 flex flex-col gap-4">{actions}</div> : null}
        </>
    );

    return (
        <main className="flex min-h-dvh justify-center bg-background md:items-center md:px-6 md:py-12">
            {onSubmit ? (
                <form onSubmit={(event) => void onSubmit(event)} noValidate className={columnClass}>
                    {content}
                </form>
            ) : (
                <div className={columnClass}>{content}</div>
            )}
        </main>
    );
}

export function AuthTitle({ children, subtitle }: { children: React.ReactNode; subtitle?: React.ReactNode }) {
    return (
        <header className="mb-7 flex flex-col gap-2">
            <h1 className="text-2xl leading-[30px] font-semibold tracking-[-0.01em]">{children}</h1>
            {subtitle ? <p className="text-[14px] leading-5 text-muted-foreground">{subtitle}</p> : null}
        </header>
    );
}
