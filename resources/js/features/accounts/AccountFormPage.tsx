import { zodResolver } from '@hookform/resolvers/zod';
import { useId, useState, type ReactNode } from 'react';
import { Controller, useForm, type UseFormSetError } from 'react-hook-form';
import { useNavigate, useParams } from 'react-router';
import { z } from 'zod';
import { FieldError } from '@/components/form/FormField';
import { SelectRow } from '@/components/form/SelectRow';
import { applyServerErrors } from '@/components/form/serverErrors';
import { Notice } from '@/components/Notice';
import { ErrorState, PageHeader, RowCard, SectionLabel, SkeletonRows } from '@/components/PageHeader';
import { Button } from '@/components/ui/button';
import { ApiError } from '@/lib/api';
import { SUPPORTED_CURRENCIES } from '@/lib/currencies';
import { parseToMinor } from '@/lib/money';
import { ro } from '@/strings/ro';
import {
    ACCOUNT_TYPES,
    useAccount,
    useArchiveAccount,
    useCreateAccount,
    useDeleteAccount,
    useUpdateAccount,
    type Account,
    type AccountType,
} from './queries';

const schema = z.object({
    name: z.string().trim().min(1, ro.validation.required).max(100, ro.validation.nameTooLong),
    type: z.enum(['current', 'cash', 'savings', 'credit_card']),
    currency: z.string().refine((c) => SUPPORTED_CURRENCIES.includes(c)),
    // "Sold actual": zero allowed (M2/3); only used when creating.
    balance: z
        .string()
        .refine((value) => parseToMinor(value, { allowZero: true }) !== null, ro.accounts.invalidBalance),
});

type Values = z.infer<typeof schema>;

const typeOptions = ACCOUNT_TYPES.map((type) => ({ value: type, label: ro.accounts.types[type] }));
const currencyOptions = SUPPORTED_CURRENCIES.map((currency) => ({ value: currency, label: currency }));

/** The API reports the balance as `opening_balance_minor`; the form calls it `balance`. */
function setServerErrors(error: unknown, setError: UseFormSetError<Values>): string | null {
    if (error instanceof ApiError && error.errors.opening_balance_minor) {
        error.errors.balance = error.errors.opening_balance_minor;
        delete error.errors.opening_balance_minor;
    }
    return applyServerErrors(error, setError, ['name', 'type', 'currency', 'balance']);
}

function TextRow({
    label,
    error,
    children,
}: {
    label: string;
    error?: string;
    children: (props: { id: string; 'aria-invalid': boolean; 'aria-describedby'?: string }) => ReactNode;
}) {
    const id = useId();
    return (
        <div className="px-4 py-2">
            <div className="flex min-h-[44px] items-center justify-between gap-4">
                <label htmlFor={id} className="shrink-0 text-[16px] leading-6 text-muted-foreground">
                    {label}
                </label>
                {children({
                    id,
                    'aria-invalid': error !== undefined,
                    'aria-describedby': error ? `${id}-error` : undefined,
                })}
            </div>
            {error ? <FieldError id={`${id}-error`}>{error}</FieldError> : null}
        </div>
    );
}

const rowInput =
    'min-w-0 flex-1 bg-transparent text-right text-[16px] text-foreground outline-none placeholder:text-muted-foreground aria-invalid:text-danger';

function AccountForm({ account }: { account?: Account }) {
    const navigate = useNavigate();
    const create = useCreateAccount();
    const update = useUpdateAccount(account?.id ?? '');
    const archive = useArchiveAccount();
    const remove = useDeleteAccount();
    const [formError, setFormError] = useState<string | null>(null);
    const [confirmDelete, setConfirmDelete] = useState(false);

    const form = useForm<Values>({
        resolver: zodResolver(schema),
        defaultValues: {
            name: account?.name ?? '',
            type: account?.type ?? 'current',
            currency: account?.currency ?? 'RON',
            balance: account ? '0' : '',
        },
    });
    const { errors, isSubmitting } = form.formState;

    const onSubmit = form.handleSubmit(async (values) => {
        setFormError(null);
        try {
            if (account) {
                await update.mutateAsync({
                    name: values.name,
                    type: values.type,
                    ...(account.currency_locked ? {} : { currency: values.currency }),
                });
            } else {
                await create.mutateAsync({
                    name: values.name,
                    type: values.type,
                    currency: values.currency,
                    opening_balance_minor: parseToMinor(values.balance, { allowZero: true }) ?? 0,
                });
            }
            await navigate('/accounts');
        } catch (error) {
            setFormError(setServerErrors(error, form.setError));
        }
    });

    const onArchive = async () => {
        if (!account) return;
        await archive.mutateAsync({ id: account.id, archived: true });
        await navigate('/accounts');
    };

    const onDelete = async () => {
        if (!account) return;
        try {
            await remove.mutateAsync(account.id);
            await navigate('/accounts');
        } catch (error) {
            setFormError(error instanceof ApiError ? error.message : ro.common.genericError);
        }
    };

    return (
        <form onSubmit={(event) => void onSubmit(event)} noValidate className="flex flex-col gap-4">
            {formError ? <Notice tone="danger">{formError}</Notice> : null}

            <RowCard>
                <TextRow label={ro.accounts.fields.name} error={errors.name?.message}>
                    {(field) => (
                        <input
                            {...field}
                            {...form.register('name')}
                            placeholder={ro.accounts.namePlaceholder}
                            autoComplete="off"
                            className={rowInput}
                        />
                    )}
                </TextRow>
                <Controller
                    control={form.control}
                    name="type"
                    render={({ field }) => (
                        <SelectRow<AccountType>
                            label={ro.accounts.fields.type}
                            value={field.value}
                            display={ro.accounts.types[field.value]}
                            options={typeOptions}
                            onChange={field.onChange}
                        />
                    )}
                />
                <Controller
                    control={form.control}
                    name="currency"
                    render={({ field }) => (
                        <SelectRow<string>
                            label={ro.accounts.fields.currency}
                            value={field.value}
                            display={
                                account?.currency_locked ? ro.accounts.currencyLocked(account.currency) : field.value
                            }
                            options={currencyOptions}
                            onChange={field.onChange}
                            disabled={account?.currency_locked === true}
                        />
                    )}
                />
                {account ? (
                    <div className="flex min-h-[56px] items-center justify-between gap-4 px-4">
                        <span className="text-[16px] leading-6 text-muted-foreground">
                            {ro.accounts.fields.balance}
                        </span>
                        <span className="text-[16px] font-semibold tabular-nums">
                            {account.opening_balance.formatted}
                        </span>
                    </div>
                ) : (
                    <TextRow label={ro.accounts.fields.balance} error={errors.balance?.message}>
                        {(field) => (
                            <input
                                {...field}
                                {...form.register('balance')}
                                inputMode="decimal"
                                placeholder="0,00"
                                autoComplete="off"
                                className={`${rowInput} font-semibold tabular-nums`}
                            />
                        )}
                    </TextRow>
                )}
            </RowCard>
            {account ? null : (
                <p className="px-1 text-[13px] leading-[18px] text-muted-foreground">{ro.accounts.balanceHint}</p>
            )}

            <Button type="submit" disabled={isSubmitting} className="w-full">
                {account ? ro.accounts.save : ro.accounts.create}
            </Button>

            {account ? (
                <div className="mt-2 flex flex-col gap-3">
                    {account.archived_at === null ? (
                        <>
                            <Button
                                type="button"
                                variant="outline"
                                className="w-full border-border text-foreground"
                                disabled={archive.isPending}
                                onClick={() => void onArchive()}
                            >
                                {ro.accounts.archive}
                            </Button>
                            <p className="text-center text-[13px] leading-[18px] text-muted-foreground">
                                {ro.accounts.archiveHint}
                            </p>
                        </>
                    ) : null}
                    {account.deletable ? (
                        <div className="flex flex-col items-center gap-1">
                            <Button
                                type="button"
                                variant={confirmDelete ? 'destructive' : 'link'}
                                className={confirmDelete ? 'w-full' : 'text-danger'}
                                disabled={remove.isPending}
                                onClick={() => (confirmDelete ? void onDelete() : setConfirmDelete(true))}
                            >
                                {confirmDelete ? ro.accounts.confirmDelete : ro.accounts.delete}
                            </Button>
                            {confirmDelete ? (
                                <p className="text-[13px] text-muted-foreground">{ro.accounts.deleteHint}</p>
                            ) : null}
                        </div>
                    ) : null}
                </div>
            ) : null}
        </form>
    );
}

/** S3 Conturi — the account form (new, or edit at /accounts/:id). */
export function AccountFormPage() {
    const { id } = useParams();
    const account = useAccount(id);

    return (
        <main className="mx-auto flex max-w-md flex-col px-5 pt-5 pb-8 lg:max-w-xl lg:pt-12">
            <PageHeader title={id ? ro.accounts.title : ro.accounts.newTitle} backTo="/accounts" />
            {id === undefined ? <AccountForm /> : null}
            {id !== undefined && account.isPending ? <SkeletonRows rows={4} /> : null}
            {id !== undefined && account.isError ? (
                <ErrorState
                    message={
                        account.error instanceof ApiError && account.error.status === 404
                            ? ro.accounts.notFound
                            : ro.accounts.loadFailed
                    }
                    onRetry={() => void account.refetch()}
                />
            ) : null}
            {account.data ? (
                <>
                    <SectionLabel>{ro.accounts.editSection(account.data.name)}</SectionLabel>
                    <AccountForm key={account.data.id} account={account.data} />
                </>
            ) : null}
        </main>
    );
}
