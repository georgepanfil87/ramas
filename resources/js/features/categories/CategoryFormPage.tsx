import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { Controller, useForm } from 'react-hook-form';
import { useNavigate, useParams, useSearchParams } from 'react-router';
import { z } from 'zod';
import { FormField } from '@/components/form/FormField';
import { applyServerErrors } from '@/components/form/serverErrors';
import { Notice } from '@/components/Notice';
import { ErrorState, PageHeader, SectionLabel, SkeletonRows } from '@/components/PageHeader';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ApiError } from '@/lib/api';
import { cn } from '@/lib/utils';
import { ro } from '@/strings/ro';
import { CATEGORY_COLORS, CATEGORY_ICONS } from './appearance';
import {
    useArchiveCategory,
    useCategory,
    useCreateCategory,
    useDeleteCategory,
    useUpdateCategory,
    type Category,
    type CategoryKind,
} from './queries';

const schema = z.object({
    name: z.string().trim().min(1, ro.validation.required).max(60, ro.validation.nameTooLong),
    kind: z.enum(['income', 'expense']),
    icon: z.string().min(1),
    color: z.string().min(1),
});

type Values = z.infer<typeof schema>;

const ICON_NAMES = Object.keys(CATEGORY_ICONS);

function CategoryForm({ category, kind }: { category?: Category; kind: CategoryKind }) {
    const navigate = useNavigate();
    const create = useCreateCategory();
    const update = useUpdateCategory(category?.id ?? '');
    const archive = useArchiveCategory();
    const remove = useDeleteCategory();
    const [formError, setFormError] = useState<string | null>(null);
    const [confirmDelete, setConfirmDelete] = useState(false);

    const form = useForm<Values>({
        resolver: zodResolver(schema),
        defaultValues: {
            name: category?.name ?? '',
            kind: category?.kind ?? kind,
            icon: category?.icon ?? 'tag',
            color: category?.color ?? CATEGORY_COLORS[0] ?? '#5B8F63',
        },
    });
    const { errors, isSubmitting } = form.formState;
    const backTo = `/categories?kind=${category?.kind ?? kind}`;

    const onSubmit = form.handleSubmit(async (values) => {
        setFormError(null);
        try {
            if (category) {
                await update.mutateAsync({ name: values.name, icon: values.icon, color: values.color });
            } else {
                await create.mutateAsync(values);
            }
            await navigate(backTo);
        } catch (error) {
            setFormError(applyServerErrors(error, form.setError, ['name', 'kind', 'icon', 'color']));
        }
    });

    const onArchive = async () => {
        if (!category) return;
        await archive.mutateAsync({ id: category.id, archived: true });
        await navigate(backTo);
    };

    const onDelete = async () => {
        if (!category) return;
        try {
            await remove.mutateAsync(category.id);
            await navigate(backTo);
        } catch (error) {
            setFormError(error instanceof ApiError ? error.message : ro.common.genericError);
        }
    };

    return (
        <form onSubmit={(event) => void onSubmit(event)} noValidate className="flex flex-col gap-5">
            {formError ? <Notice tone="danger">{formError}</Notice> : null}

            <FormField id="category-name" label={ro.categories.fields.name} error={errors.name?.message}>
                {(field) => (
                    <Input
                        {...field}
                        {...form.register('name')}
                        placeholder={ro.categories.namePlaceholder}
                        autoComplete="off"
                    />
                )}
            </FormField>

            {category ? null : (
                <Controller
                    control={form.control}
                    name="kind"
                    render={({ field }) => (
                        <fieldset className="flex flex-col gap-1.5">
                            <legend className="mb-1.5 text-[13px] leading-[18px] font-medium">
                                {ro.categories.fields.kind}
                            </legend>
                            <div className="grid grid-cols-2 gap-1 rounded-md bg-muted p-1">
                                {(['income', 'expense'] as const).map((value) => (
                                    <button
                                        key={value}
                                        type="button"
                                        aria-pressed={field.value === value}
                                        onClick={() => field.onChange(value)}
                                        className={cn(
                                            'h-10 rounded-[10px] text-[14px] font-semibold',
                                            field.value === value
                                                ? 'bg-card text-foreground shadow-sm'
                                                : 'text-muted-foreground',
                                        )}
                                    >
                                        {ro.categories.tabs[value]}
                                    </button>
                                ))}
                            </div>
                        </fieldset>
                    )}
                />
            )}

            <Controller
                control={form.control}
                name="color"
                render={({ field }) => (
                    <fieldset>
                        <legend className="mb-2 text-[13px] leading-[18px] font-medium">
                            {ro.categories.fields.color}
                        </legend>
                        <div className="flex flex-wrap gap-2">
                            {CATEGORY_COLORS.map((color) => (
                                <button
                                    key={color}
                                    type="button"
                                    aria-label={ro.categories.chooseColor(color)}
                                    aria-pressed={field.value === color}
                                    onClick={() => field.onChange(color)}
                                    className={cn(
                                        'flex size-11 items-center justify-center rounded-full border-2',
                                        field.value === color ? 'border-foreground' : 'border-transparent',
                                    )}
                                >
                                    <span className="size-7 rounded-full" style={{ backgroundColor: color }} />
                                </button>
                            ))}
                        </div>
                    </fieldset>
                )}
            />

            <Controller
                control={form.control}
                name="icon"
                render={({ field }) => (
                    <fieldset>
                        <legend className="mb-2 text-[13px] leading-[18px] font-medium">
                            {ro.categories.fields.icon}
                        </legend>
                        <div className="grid grid-cols-6 gap-2">
                            {ICON_NAMES.map((name) => {
                                const Icon = CATEGORY_ICONS[name];
                                if (!Icon) return null;
                                return (
                                    <button
                                        key={name}
                                        type="button"
                                        aria-label={ro.categories.chooseIcon(name)}
                                        aria-pressed={field.value === name}
                                        onClick={() => field.onChange(name)}
                                        className={cn(
                                            'flex aspect-square items-center justify-center rounded-[10px] border',
                                            field.value === name
                                                ? 'border-primary bg-badge-auto text-primary'
                                                : 'border-transparent bg-muted text-muted-foreground',
                                        )}
                                    >
                                        <Icon className="size-5" aria-hidden />
                                    </button>
                                );
                            })}
                        </div>
                    </fieldset>
                )}
            />

            <Button type="submit" disabled={isSubmitting} className="w-full">
                {category ? ro.categories.save : ro.categories.create}
            </Button>

            {category ? (
                <div className="flex flex-col gap-3">
                    {category.archived_at === null ? (
                        <>
                            <Button
                                type="button"
                                variant="outline"
                                className="w-full border-border text-foreground"
                                disabled={archive.isPending}
                                onClick={() => void onArchive()}
                            >
                                {ro.categories.archive}
                            </Button>
                            <p className="text-center text-[13px] leading-[18px] text-muted-foreground">
                                {ro.categories.archiveHint}
                            </p>
                        </>
                    ) : null}
                    {category.deletable ? (
                        <div className="flex flex-col items-center gap-1">
                            <Button
                                type="button"
                                variant={confirmDelete ? 'destructive' : 'link'}
                                className={confirmDelete ? 'w-full' : 'text-danger'}
                                disabled={remove.isPending}
                                onClick={() => (confirmDelete ? void onDelete() : setConfirmDelete(true))}
                            >
                                {confirmDelete ? ro.categories.confirmDelete : ro.categories.delete}
                            </Button>
                            {confirmDelete ? (
                                <p className="text-[13px] text-muted-foreground">{ro.categories.deleteHint}</p>
                            ) : null}
                        </div>
                    ) : null}
                </div>
            ) : null}
        </form>
    );
}

/** S4 — the category form (new at /categories/new?kind=…, edit at /categories/:id). */
export function CategoryFormPage() {
    const { id } = useParams();
    const [params] = useSearchParams();
    const kind: CategoryKind = params.get('kind') === 'income' ? 'income' : 'expense';
    const category = useCategory(id);

    return (
        <main className="mx-auto flex max-w-md flex-col px-5 pt-5 pb-8 lg:max-w-xl lg:pt-12">
            <PageHeader
                title={id ? ro.categories.editTitle : ro.categories.newTitle}
                backTo={`/categories?kind=${category.data?.kind ?? kind}`}
            />
            {id === undefined ? <CategoryForm kind={kind} /> : null}
            {id !== undefined && category.isPending ? <SkeletonRows rows={3} /> : null}
            {id !== undefined && category.isError ? (
                <ErrorState
                    message={
                        category.error instanceof ApiError && category.error.status === 404
                            ? ro.categories.notFound
                            : ro.categories.loadFailed
                    }
                    onRetry={() => void category.refetch()}
                />
            ) : null}
            {category.data ? (
                <>
                    <SectionLabel>{ro.categories.tabs[category.data.kind]}</SectionLabel>
                    <CategoryForm key={category.data.id} category={category.data} kind={category.data.kind} />
                </>
            ) : null}
        </main>
    );
}
