import { ro } from '@/strings/ro';

// Logo: circle with a 3px stroke and one filled quarter, in primary, plus the "Rămas" wordmark (tokens.md).
export function Logo() {
    return (
        <span className="inline-flex items-center gap-2 text-primary">
            <svg width="28" height="28" viewBox="0 0 28 28" aria-hidden="true">
                <circle cx="14" cy="14" r="12.5" fill="none" stroke="currentColor" strokeWidth="3" />
                <path d="M14 14 V1.5 A12.5 12.5 0 0 1 26.5 14 Z" fill="currentColor" />
            </svg>
            <span className="text-[22px] leading-none font-bold text-foreground">{ro.app.name}</span>
        </span>
    );
}
