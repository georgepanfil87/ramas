import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { FormField } from '@/components/form/FormField';
import { applyServerErrors } from '@/components/form/serverErrors';
import { Notice } from '@/components/Notice';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ro } from '@/strings/ro';
import { AuthScreen, AuthTitle } from './AuthScreen';
import { useForgotPassword } from './queries';
import { emailSchema, type EmailValues } from './schemas';

/** A4 Resetare parolă · cererea. The answer is the same whether or not the account exists. */
export function ForgotPasswordPage() {
    const forgot = useForgotPassword();
    const [sent, setSent] = useState(false);
    const [formError, setFormError] = useState<string | null>(null);

    const form = useForm<EmailValues>({ resolver: zodResolver(emailSchema), defaultValues: { email: '' } });
    const { errors, isSubmitting } = form.formState;

    const onSubmit = form.handleSubmit(async (values) => {
        setFormError(null);
        try {
            await forgot.mutateAsync(values);
            setSent(true);
        } catch (error) {
            setFormError(applyServerErrors(error, form.setError, ['email']));
        }
    });

    return (
        <AuthScreen
            onSubmit={onSubmit}
            back={{ to: '/login', label: ro.common.backToLogin }}
            actions={
                <Button type="submit" disabled={isSubmitting} className="w-full">
                    {ro.auth.forgot.submit}
                </Button>
            }
        >
            <AuthTitle subtitle={ro.auth.forgot.subtitle}>{ro.auth.forgot.title}</AuthTitle>
            <div className="flex flex-col gap-4">
                {sent ? <Notice tone="success">{ro.auth.forgot.sent}</Notice> : null}
                {formError ? <Notice tone="danger">{formError}</Notice> : null}
                <FormField id="email" label={ro.fields.email} error={errors.email?.message}>
                    {(field) => (
                        <Input
                            {...field}
                            {...form.register('email')}
                            type="email"
                            autoComplete="email"
                            inputMode="email"
                            autoCapitalize="none"
                        />
                    )}
                </FormField>
            </div>
        </AuthScreen>
    );
}
