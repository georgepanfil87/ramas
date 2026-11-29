import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useId, useMemo } from 'react';
import { Link } from 'react-router';
import { useCurrentUser } from '@/app/AppLayout';
import { Notice } from '@/components/Notice';
import { Switch } from '@/components/ui/switch';
import { ApiError, NetworkError } from '@/lib/api';
import { TIME_ZONES } from '@/lib/timezones';
import { ro } from '@/strings/ro';
import { useUpdateSettings, type SettingsPatch } from './queries';

const SALARY_DAYS = Array.from({ length: 31 }, (_, i) => i + 1);

/**
 * Time zones the server accepts (resources/js/lib/timezones.ts), always including the current value.
 * The browser list (Intl) is not used: it contains old aliases (e.g. Europe/Kiev) that the API refuses.
 */
export function timeZoneOptions(current: string): string[] {
    return TIME_ZONES.includes(current) ? [...TIME_ZONES] : [current, ...TIME_ZONES];
}

function errorMessage(error: unknown): string {
    if (error instanceof NetworkError) return ro.common.networkError;
    if (error instanceof ApiError) {
        const first = Object.values(error.errors)[0]?.[0];
        return first ?? (error.message || ro.settings.saveFailed);
    }
    return ro.settings.saveFailed;
}

/**
 * A settings row whose value is chosen from a native <select> (mobile-friendly); the select covers
 * the whole row, so the row looks like the mockup (label, value, chevron).
 */
function SelectRow<T extends string | number>({
    label,
    value,
    display,
    options,
    onChange,
}: {
    label: string;
    value: T;
    display: string;
    options: { value: T; label: string }[];
    onChange: (value: T) => void;
}) {
    const id = useId();

    return (
        <div className="relative flex min-h-[56px] items-center justify-between gap-4 px-4 focus-within:bg-muted/60">
            <label htmlFor={id} className="text-[16px] leading-6">
                {label}
            </label>
            <span className="flex min-w-0 items-center gap-1 text-[15px] text-muted-foreground" aria-hidden>
                <span className="truncate">{display}</span>
                <ChevronRight className="size-4 shrink-0" />
            </span>
            <select
                id={id}
                value={String(value)}
                onChange={(event) => {
                    const option = options.find((o) => String(o.value) === event.target.value);
                    if (option) onChange(option.value);
                }}
                className="absolute inset-0 cursor-pointer opacity-0"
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

/** S2 Setări — only the cycle fields in M1 (profile, password and theme come later). */
export function SettingsPage() {
    const user = useCurrentUser();
    const update = useUpdateSettings();
    const carryoverId = useId();
    const zones = useMemo(() => timeZoneOptions(user.timezone), [user.timezone]);

    const save = (patch: SettingsPatch) => update.mutate(patch);

    const cycleModes = [
        { value: 'salary' as const, label: ro.settings.cycleModes.salary },
        { value: 'calendar' as const, label: ro.settings.cycleModes.calendar },
    ];

    return (
        <main className="mx-auto flex max-w-md flex-col px-5 pt-5 pb-8 lg:max-w-xl lg:pt-12">
            <header className="mb-5 flex items-center gap-2">
                <Link
                    to="/more"
                    aria-label={ro.common.back}
                    className="-ml-2 flex size-11 items-center justify-center rounded-md text-foreground hover:bg-muted"
                >
                    <ChevronLeft className="size-6" aria-hidden />
                </Link>
                <h1 className="text-2xl leading-[30px] font-semibold tracking-[-0.01em]">{ro.settings.title}</h1>
            </header>

            {update.isError ? (
                <Notice tone="danger" className="mb-4">
                    {errorMessage(update.error)}
                </Notice>
            ) : null}
            <p className="sr-only" role="status" aria-live="polite">
                {update.isSuccess ? ro.settings.saved : ''}
            </p>

            <h2 className="mb-2 px-1 text-[11px] font-semibold tracking-[0.06em] text-muted-foreground uppercase">
                {ro.settings.cycleSection}
            </h2>
            <section className="overflow-hidden rounded-lg border border-border bg-card [&>*+*]:border-t [&>*+*]:border-border">
                <SelectRow
                    label={ro.settings.salaryDay}
                    value={user.salary_day}
                    display={String(user.salary_day)}
                    options={SALARY_DAYS.map((day) => ({ value: day, label: String(day) }))}
                    onChange={(salary_day) => save({ salary_day })}
                />
                <SelectRow
                    label={ro.settings.cycleMode}
                    value={user.cycle_mode}
                    display={ro.settings.cycleModes[user.cycle_mode]}
                    options={cycleModes}
                    onChange={(cycle_mode) => save({ cycle_mode })}
                />
                <div className="flex flex-col gap-2 px-4 py-3.5">
                    <div className="flex items-center justify-between gap-4">
                        <label htmlFor={carryoverId} className="text-[16px] leading-6">
                            {ro.settings.includeCarryover}
                        </label>
                        <Switch
                            id={carryoverId}
                            checked={user.include_carryover}
                            onCheckedChange={(include_carryover) => save({ include_carryover })}
                            aria-describedby={`${carryoverId}-hint`}
                        />
                    </div>
                    <p id={`${carryoverId}-hint`} className="text-[13px] leading-[18px] text-muted-foreground">
                        {ro.settings.includeCarryoverHint}
                    </p>
                </div>
                <SelectRow
                    label={ro.settings.timezone}
                    value={user.timezone}
                    display={user.timezone}
                    options={zones.map((zone) => ({ value: zone, label: zone }))}
                    onChange={(timezone) => save({ timezone })}
                />
            </section>
        </main>
    );
}
