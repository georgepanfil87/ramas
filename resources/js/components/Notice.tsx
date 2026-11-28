import * as React from 'react';
import { cn } from '@/lib/utils';

const tones = {
    info: 'bg-badge-auto text-badge-auto-foreground',
    success: 'bg-income-subtle text-income',
    warning: 'bg-warning-subtle text-warning-subtle-foreground',
    danger: 'border border-danger/30 bg-card text-danger',
} as const;

/** Inline message at the top of a form (success after an action, or an error not tied to a field). */
export function Notice({
    tone = 'info',
    children,
    className,
}: {
    tone?: keyof typeof tones;
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <div
            role={tone === 'danger' ? 'alert' : 'status'}
            className={cn('rounded-md px-4 py-3 text-[14px] leading-5', tones[tone], className)}
        >
            {children}
        </div>
    );
}
