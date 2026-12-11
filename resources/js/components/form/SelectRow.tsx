import { ChevronRight } from 'lucide-react';
import { useId } from 'react';

/**
 * A settings-style row whose value is chosen from a native <select> (mobile-friendly): the select covers
 * the whole row, so it looks like the mockups (label, value, chevron). Used by S2 and S3.
 */
export function SelectRow<T extends string | number>({
    label,
    value,
    display,
    options,
    onChange,
    disabled = false,
}: {
    label: string;
    value: T;
    display: string;
    options: { value: T; label: string }[];
    onChange: (value: T) => void;
    disabled?: boolean;
}) {
    const id = useId();

    return (
        <div className="relative flex min-h-[56px] items-center justify-between gap-4 px-4 focus-within:bg-muted/60">
            <label htmlFor={id} className="text-[16px] leading-6">
                {label}
            </label>
            <span className="flex min-w-0 items-center gap-1 text-[15px] text-muted-foreground" aria-hidden>
                <span className="truncate">{display}</span>
                {disabled ? null : <ChevronRight className="size-4 shrink-0" />}
            </span>
            <select
                id={id}
                value={String(value)}
                disabled={disabled}
                onChange={(event) => {
                    const option = options.find((o) => String(o.value) === event.target.value);
                    if (option) onChange(option.value);
                }}
                className="absolute inset-0 cursor-pointer opacity-0 disabled:cursor-default"
            >
                {options.map((option) => (
                    <option key={String(option.value)} value={String(option.value)}>
                        {option.label}
                    </option>
                ))}
            </select>
        </div>
    );
}
