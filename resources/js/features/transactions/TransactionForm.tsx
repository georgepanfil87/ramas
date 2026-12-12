import { zodResolver } from '@hookform/resolvers/zod';
import { ArrowDown, ChevronRight, Tag } from 'lucide-react';
import { useEffect, useId, useMemo, useRef, useState, type ReactNode } from 'react';
import { Controller, useForm, useWatch, type UseFormSetError } from 'react-hook-form';
import { Link } from 'react-router';
import { z } from 'zod';
import { FieldError } from '@/components/form/FormField';
import { SelectRow } from '@/components/form/SelectRow';
import { applyServerErrors } from '@/components/form/serverErrors';
import { Notice } from '@/components/Notice';
import { RowCard } from '@/components/PageHeader';
import { Button } from '@/components/ui/button';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import type { User } from '@/features/auth/types';
import { useAccounts } from '@/features/accounts/queries';
import { CATEGORY_ICONS } from '@/features/categories/appearance';
import { useCategories } from '@/features/categories/queries';
import { ApiError } from '@/lib/api';
import { formatPickedDate, todayIn } from '@/lib/dates';
import { convertMinor, formatRate } from '@/lib/fx';
import { formatMinor, parseToMinor } from '@/lib/money';
import { cn } from '@/lib/utils';
import { ro } from '@/strings/ro';
import { defaultAccountId, rememberLastAccount } from './lastAccount';
import { useCreateTransaction, useFxRate, useUpdateTransaction } from './queries';
import type { AccountRef, CategoryRef, Transaction, TransactionInput, TransactionKind } from './types';

const t = ro.transactions.form;

/** Categories shown before "Toate" (mockup T2: 7 tiles + "Toate"). */
const VISIBLE_CATEGORIES = 7;

const schema = z
    .object({
        kind: z.enum(['expense', 'income', 'transfer']),
        amount: z.string(),
        accountId: z.string(),
        categoryId: z.string(),
        counterAccountId: z.string(),
        received: z.string(),
        date: z.string(),
        text: z.string().trim().max(255, ro.validation.nameTooLong),
        notes: z.string().trim().max(2000),
    })
    .superRefine((values, ctx) => {
        if (parseToMinor(values.amount) === null) {
            ctx.addIssue({ code: 'custom', path: ['amount'], message: t.invalidAmount });
        }
        if (values.accountId === '') {
            ctx.addIssue({ code: 'custom', path: ['accountId'], message: t.accountRequired });
        }
        if (values.kind !== 'transfer' && values.categoryId === '') {
            ctx.addIssue({ code: 'custom', path: ['categoryId'], message: t.categoryRequired });
        }
        if (values.kind === 'transfer') {
            if (values.counterAccountId === '') {
                ctx.addIssue({ code: 'custom', path: ['counterAccountId'], message: t.counterRequired });
            } else if (values.counterAccountId === values.accountId) {
                ctx.addIssue({ code: 'custom', path: ['counterAccountId'], message: t.sameAccount });
            }
        }
    });

type Values = z.infer<typeof schema>;

/** API field → form field, for the server's validation messages. */
const SERVER_FIELDS: Record<string, keyof Values> = {
    amount_minor: 'amount',
    account_id: 'accountId',
    category_id: 'categoryId',
    counter_account_id: 'counterAccountId',
    counter_amount_minor: 'received',
    occurred_on: 'date',
    merchant: 'text',
    description: 'text',
    notes: 'notes',
};

function setServerErrors(error: unknown, setError: UseFormSetError<Values>): string | null {
    if (error instanceof ApiError) {
        for (const [apiField, formField] of Object.entries(SERVER_FIELDS)) {
            const messages = error.errors[apiField];
            if (messages) {
                error.errors[formField] = messages;
                Reflect.deleteProperty(error.errors, apiField);
            }
        }
    }
    return applyServerErrors(error, setError, [
        'amount',
        'accountId',
        'categoryId',
        'counterAccountId',
        'received',
        'date',
        'text',
        'notes',
    ]);
}

const rowInput =
    'min-w-0 flex-1 bg-transparent text-right text-[16px] text-foreground outline-none placeholder:text-muted-foreground aria-invalid:text-danger';

function InputRow({ label, error, children }: { label: string; error?: string; children: (id: string) => ReactNode }) {
    const id = useId();
    return (
        <div className="px-4 py-2">
            <div className="flex min-h-[40px] items-center justify-between gap-4">
                <label htmlFor={id} className="shrink-0 text-[16px] leading-6 text-muted-foreground">
                    {label}
                </label>
                {children(id)}
            </div>
            {error ? <FieldError>{error}</FieldError> : null}
        </div>
    );
}

/** A row whose value is picked with the native date picker (covers the row, like SelectRow). */
function DateRow({
    label,
    value,
    display,
    onChange,
}: {
    label: string;
    value: string;
    display: string;
    onChange: (value: string) => void;
}) {
    const id = useId();
    return (
        <div className="relative flex min-h-[56px] items-center justify-between gap-4 px-4 focus-within:bg-muted/60">
            <label htmlFor={id} className="text-[16px] leading-6">
                {label}
            </label>
            <span className="flex items-center gap-1 text-[15px] text-muted-foreground" aria-hidden>
                {display}
                <ChevronRight className="size-4" />
            </span>
            <input
                id={id}
                type="date"
                value={value}
                required
                onChange={(event) => {
                    if (event.target.value !== '') onChange(event.target.value);
                }}
                className="absolute inset-0 cursor-pointer opacity-0"
            />
        </div>
    );
}

function CategoryGrid({
    categories,
    selected,
    onSelect,
    error,
}: {
    categories: CategoryRef[];
    selected: string;
    onSelect: (id: string) => void;
    error?: string;
}) {
    const [showAll, setShowAll] = useState(false);

    // The first tiles, plus the selected category if it is further down the list.
    const visible = useMemo(() => {
        if (showAll || categories.length <= VISIBLE_CATEGORIES + 1) return categories;
        const first = categories.slice(0, VISIBLE_CATEGORIES);
        const chosen = categories.find((c) => c.id === selected);
        return chosen && !first.includes(chosen) ? [...first.slice(0, VISIBLE_CATEGORIES - 1), chosen] : first;
    }, [categories, selected, showAll]);
    const hasMore = !showAll && categories.length > visible.length;

    if (categories.length === 0) {
        return <p className="px-1 text-[13px] text-muted-foreground">{t.noCategories}</p>;
    }

    return (
        <fieldset>
            <legend className="sr-only">{t.categories}</legend>
            <div className="grid grid-cols-4 gap-2">
                {visible.map((category) => {
                    const Icon = CATEGORY_ICONS[category.icon] ?? Tag;
                    const active = category.id === selected;
                    return (
                        <button
                            key={category.id}
                            type="button"
                            aria-pressed={active}
                            onClick={() => onSelect(category.id)}
                            className={cn(
                                'flex min-h-[72px] flex-col items-center justify-center gap-1 rounded-md border bg-card px-1 py-2 text-center text-[12px] leading-4',
                                active
                                    ? 'border-primary bg-badge-auto font-semibold text-primary'
                                    : 'border-border text-foreground',
                            )}
                        >
                            <Icon className="size-5" aria-hidden strokeWidth={1.75} />
                            <span className="line-clamp-2 break-words">{category.name}</span>
                        </button>
                    );
                })}
                {hasMore ? (
                    <button
                        type="button"
                        onClick={() => setShowAll(true)}
                        className="flex min-h-[72px] flex-col items-center justify-center gap-1 rounded-md border border-border bg-card text-[12px] text-foreground"
                    >
                        <span aria-hidden className="text-[18px] leading-5">
                            ⋯
                        </span>
                        {t.allCategories}
                    </button>
                ) : null}
            </div>
            {error ? <FieldError>{error}</FieldError> : null}
        </fieldset>
    );
}

function withExtra<T extends { id: string }>(list: T[], extra: T | null | undefined): T[] {
    return extra && !list.some((item) => item.id === extra.id) ? [...list, extra] : list;
}

/**
 * T2 (expense, income) and T4 (transfer): new or edit. The amount comes first; after typing it, an
 * expense takes two taps (category, Salvează), with today's date and the last used account.
 * The currency is the account's (docs/domeniu.md §2); a transfer between currencies prefills the
 * received amount with the BNR rates of its date (M2/5), and the user can change it.
 */
export function TransactionForm({
    user,
    transaction,
    onSaved,
}: {
    user: User;
    transaction?: Transaction;
    onSaved: (saved: Transaction) => void;
}) {
    const today = todayIn(user.timezone);
    const accounts = useAccounts();
    const create = useCreateTransaction();
    const update = useUpdateTransaction(transaction?.id ?? '');
    const [formError, setFormError] = useState<string | null>(null);

    const accountOptions: AccountRef[] = useMemo(
        () =>
            withExtra(
                withExtra(
                    (accounts.data ?? []).map((a) => ({
                        id: a.id,
                        name: a.name,
                        currency: a.currency,
                        archived: false,
                    })),
                    transaction?.account,
                ),
                transaction?.counter_account,
            ),
        [accounts.data, transaction],
    );

    const form = useForm<Values>({
        resolver: zodResolver(schema),
        defaultValues: {
            kind: transaction?.kind ?? 'expense',
            amount: transaction ? formatMinor(transaction.amount.amount_minor) : '',
            accountId: transaction?.account.id ?? '',
            categoryId: transaction?.category?.id ?? '',
            counterAccountId: transaction?.counter_account?.id ?? '',
            received: transaction?.counter_amount ? formatMinor(transaction.counter_amount.amount_minor) : '',
            date: transaction?.occurred_on ?? today,
            text: (transaction?.kind === 'income' ? transaction.description : transaction?.merchant) ?? '',
            notes: transaction?.notes ?? '',
        },
    });
    const { errors, isSubmitting } = form.formState;
    const [kind, amount, accountId, counterAccountId, date] = useWatch({
        control: form.control,
        name: ['kind', 'amount', 'accountId', 'counterAccountId', 'date'],
    });

    // Default account once the accounts are loaded: the last used one, else the first active one.
    useEffect(() => {
        if (transaction || form.getValues('accountId') !== '' || !accounts.data) return;
        form.setValue(
            'accountId',
            defaultAccountId(
                user.id,
                accounts.data.map((a) => a.id),
            ),
        );
    }, [accounts.data, form, transaction, user.id]);

    const categories = useCategories({ kind: kind === 'income' ? 'income' : 'expense' });
    const categoryOptions: CategoryRef[] = useMemo(
        () =>
            withExtra(
                (categories.data ?? []).map((c) => ({ ...c, archived: false })),
                transaction?.category && transaction.category.kind === kind ? transaction.category : null,
            ),
        [categories.data, kind, transaction],
    );

    const account = accountOptions.find((a) => a.id === accountId);
    const counter = accountOptions.find((a) => a.id === counterAccountId);
    const crossCurrency =
        kind === 'transfer' && account !== undefined && counter !== undefined && account.currency !== counter.currency;

    // Received amount of a transfer between currencies: BNR preview until the user types their own.
    const fromRate = useFxRate(account?.currency, date, crossCurrency);
    const toRate = useFxRate(counter?.currency, date, crossCurrency);
    const amountMinor = parseToMinor(amount);
    const rateOf = (currency: string | undefined, quote: typeof fromRate) =>
        currency === 'RON' ? '1' : quote.data?.status === 'ok' ? quote.data.rate : null;
    const fromValue = rateOf(account?.currency, fromRate);
    const toValue = rateOf(counter?.currency, toRate);
    const preview =
        crossCurrency && amountMinor !== null && fromValue && toValue
            ? convertMinor(amountMinor, fromValue, toValue)
            : null;
    const previewQuote = counter?.currency === 'RON' ? fromRate.data : toRate.data;

    const [receivedTyped, setReceivedTyped] = useState(transaction?.counter_amount != null && crossCurrency);
    const inputs = `${amount}|${date}|${accountId}|${counterAccountId}`;
    const lastInputs = useRef(inputs);
    useEffect(() => {
        // A typed received amount no longer matches once what was sent changes.
        if (lastInputs.current !== inputs) {
            lastInputs.current = inputs;
            setReceivedTyped(false);
        }
    }, [inputs]);
    useEffect(() => {
        if (crossCurrency && !receivedTyped) {
            form.setValue('received', preview === null ? '' : formatMinor(preview));
        }
    }, [crossCurrency, form, preview, receivedTyped]);

    const onSubmit = form.handleSubmit(async (values) => {
        setFormError(null);
        const isTransfer = values.kind === 'transfer';
        const received = parseToMinor(values.received);
        if (crossCurrency && receivedTyped && received === null) {
            form.setError('received', { type: 'client', message: t.invalidReceived }, { shouldFocus: true });
            return;
        }
        if (crossCurrency && !receivedTyped && preview === null && received === null) {
            form.setError('received', { type: 'client', message: t.receivedUnavailable }, { shouldFocus: true });
            return;
        }

        const text = values.text.trim() === '' ? null : values.text.trim();
        const input: TransactionInput = {
            kind: values.kind,
            occurred_on: values.date,
            amount_minor: parseToMinor(values.amount) ?? 0,
            account_id: values.accountId,
            category_id: isTransfer ? null : values.categoryId,
            counter_account_id: isTransfer ? values.counterAccountId : null,
            // Only a typed amount is sent: otherwise the server converts with the same BNR rates.
            ...(crossCurrency && receivedTyped && received !== null ? { counter_amount_minor: received } : {}),
            merchant: values.kind === 'expense' ? text : (transaction?.merchant ?? null),
            description: values.kind === 'income' ? text : (transaction?.description ?? null),
            notes: values.notes.trim() === '' ? null : values.notes.trim(),
        };

        try {
            const saved = transaction ? await update.mutateAsync(input) : await create.mutateAsync(input);
            rememberLastAccount(user.id, values.accountId);
            onSaved(saved);
        } catch (error) {
            setFormError(setServerErrors(error, form.setError));
        }
    });

    if (accounts.isSuccess && accountOptions.length === 0) {
        return (
            <div className="flex flex-col items-center gap-4 px-2 py-6 text-center">
                <p className="text-[15px] text-muted-foreground">{t.noAccounts}</p>
                <Button asChild>
                    <Link to="/accounts/new">{t.addAccount}</Link>
                </Button>
            </div>
        );
    }

    const accountChoices = accountOptions.map((a) => ({ value: a.id, label: a.name }));
    const pickedDate = formatPickedDate(date, today, { today: t.today, yesterday: ro.transactions.form.yesterday });

    return (
        <form onSubmit={(event) => void onSubmit(event)} noValidate className="flex flex-col gap-4">
            <Tabs
                value={kind}
                onValueChange={(value) => {
                    form.setValue('kind', value as TransactionKind);
                    form.setValue('categoryId', '');
                    form.clearErrors();
                }}
            >
                <TabsList aria-label={t.kindLabel} className="h-11 w-full rounded-md bg-muted p-1">
                    {(['expense', 'income', 'transfer'] as const).map((value) => (
                        <TabsTrigger
                            key={value}
                            value={value}
                            disabled={transaction !== undefined && transaction.kind !== value}
                            className="h-9 rounded-sm text-[15px] font-semibold data-[state=active]:bg-card data-[state=active]:shadow-sm"
                        >
                            {ro.transactions.kinds[value]}
                        </TabsTrigger>
                    ))}
                </TabsList>
            </Tabs>

            {formError ? <Notice tone="danger">{formError}</Notice> : null}
            {accounts.isError || categories.isError ? <Notice tone="danger">{t.loadFailed}</Notice> : null}

            <div className="flex flex-col items-center gap-1">
                <div className="flex items-center justify-center gap-2">
                    <input
                        {...form.register('amount')}
                        aria-label={t.amount}
                        aria-invalid={errors.amount !== undefined}
                        inputMode="decimal"
                        autoComplete="off"
                        placeholder="0,00"
                        autoFocus={transaction === undefined}
                        className="w-[7ch] min-w-0 flex-1 bg-transparent text-right text-[36px] leading-[44px] font-bold tabular-nums outline-none placeholder:text-muted-foreground/60 aria-invalid:text-danger"
                    />
                    {account ? (
                        <span className="rounded-full bg-muted px-3 py-1 text-[13px] font-semibold text-muted-foreground">
                            {account.currency === 'RON' ? 'lei' : account.currency}
                        </span>
                    ) : null}
                </div>
                {errors.amount?.message ? <FieldError>{errors.amount.message}</FieldError> : null}
            </div>

            {kind !== 'transfer' ? (
                <Controller
                    control={form.control}
                    name="categoryId"
                    render={({ field }) => (
                        <CategoryGrid
                            key={kind}
                            categories={categoryOptions}
                            selected={field.value}
                            onSelect={field.onChange}
                            error={errors.categoryId?.message}
                        />
                    )}
                />
            ) : null}

            <RowCard>
                <Controller
                    control={form.control}
                    name="accountId"
                    render={({ field }) => (
                        <SelectRow<string>
                            label={kind === 'transfer' ? t.from : t.account}
                            value={field.value}
                            display={account?.name ?? ''}
                            options={accountChoices}
                            onChange={field.onChange}
                        />
                    )}
                />
                {kind === 'transfer' ? (
                    <>
                        <div className="flex justify-center py-1 text-muted-foreground" aria-hidden>
                            <ArrowDown className="size-4" />
                        </div>
                        <Controller
                            control={form.control}
                            name="counterAccountId"
                            render={({ field }) => (
                                <SelectRow<string>
                                    label={t.to}
                                    value={field.value}
                                    display={counter?.name ?? ''}
                                    options={[{ value: '', label: '—' }, ...accountChoices]}
                                    onChange={field.onChange}
                                />
                            )}
                        />
                    </>
                ) : null}
                <Controller
                    control={form.control}
                    name="date"
                    render={({ field }) => (
                        <DateRow label={t.date} value={field.value} display={pickedDate} onChange={field.onChange} />
                    )}
                />
                {kind !== 'transfer' ? (
                    <InputRow label={kind === 'income' ? t.description : t.merchant} error={errors.text?.message}>
                        {(id) => (
                            <input
                                id={id}
                                {...form.register('text')}
                                autoComplete="off"
                                placeholder={t.optional}
                                className={rowInput}
                            />
                        )}
                    </InputRow>
                ) : null}
                {kind !== 'transfer' ? (
                    <InputRow label={t.notes} error={errors.notes?.message}>
                        {(id) => (
                            <input
                                id={id}
                                {...form.register('notes')}
                                autoComplete="off"
                                placeholder={t.optional}
                                className={rowInput}
                            />
                        )}
                    </InputRow>
                ) : null}
            </RowCard>
            {errors.accountId?.message ? <FieldError>{errors.accountId.message}</FieldError> : null}
            {errors.counterAccountId?.message ? <FieldError>{errors.counterAccountId.message}</FieldError> : null}
            {errors.date?.message ? <FieldError>{errors.date.message}</FieldError> : null}

            {crossCurrency ? (
                <>
                    <RowCard>
                        <InputRow label={t.received} error={errors.received?.message}>
                            {(id) => (
                                <span className="flex min-w-0 flex-1 items-center justify-end gap-2">
                                    <input
                                        id={id}
                                        {...form.register('received', { onChange: () => setReceivedTyped(true) })}
                                        inputMode="decimal"
                                        autoComplete="off"
                                        placeholder="0,00"
                                        aria-invalid={errors.received !== undefined}
                                        className={`${rowInput} font-semibold tabular-nums`}
                                    />
                                    <span className="text-[15px] text-muted-foreground">
                                        {counter.currency === 'RON' ? 'lei' : counter.currency}
                                    </span>
                                </span>
                            )}
                        </InputRow>
                    </RowCard>
                    <p className="px-1 text-[13px] leading-[18px] text-muted-foreground">
                        {receivedTyped
                            ? t.crossCurrencyBody
                            : preview !== null && previewQuote?.rate
                              ? previewQuote.estimated
                                  ? t.receivedEstimated(formatRate(previewQuote.rate))
                                  : t.receivedRate(formatRate(previewQuote.rate))
                              : fromRate.isFetching || toRate.isFetching
                                ? ro.common.loading
                                : t.receivedUnavailable}
                    </p>
                </>
            ) : null}

            <Button type="submit" disabled={isSubmitting} className="w-full">
                {kind === 'transfer' ? t.saveTransfer : t.save}
            </Button>
        </form>
    );
}
