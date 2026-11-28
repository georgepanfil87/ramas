import { cn } from '@/lib/utils';
import { ro } from '@/strings/ro';

// Logo: circle with a 3px stroke and the top-right quarter filled, in primary, plus the "Rămas"
// wordmark in 700 (docs/design/tokens.md, checked against the A1 export).
const sizes = {
    md: { mark: 28, text: 'text-[22px]' },
    lg: { mark: 34, text: 'text-[26px]' },
} as const;

export function Logo({ size = 'md', className }: { size?: keyof typeof sizes; className?: string }) {
    const { mark, text } = sizes[size];

    return (
        <span className={cn('inline-flex items-center gap-2.5 text-primary', className)}>
            <svg width={mark} height={mark} viewBox="0 0 28 28" aria-hidden="true">
                <circle cx="14" cy="14" r="12.5" fill="none" stroke="currentColor" strokeWidth="3" />
                <path d="M14 14 V1.5 A12.5 12.5 0 0 1 26.5 14 Z" fill="currentColor" />
            </svg>
            <span className={cn(text, 'leading-none font-bold tracking-[-0.01em] text-foreground')}>{ro.app.name}</span>
        </span>
    );
}
