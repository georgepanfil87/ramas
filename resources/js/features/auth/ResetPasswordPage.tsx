import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm, useWatch } from 'react-hook-form';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router';
import { FormField } from '@/components/form/FormField';
import { PasswordInput, PasswordLengthMeter } from '@/components/form/PasswordInput';
import { applyServerErrors } from '@/components/form/serverErrors';
import { Notice } from '@/components/Notice';
import { Button } from '@/components/ui/button';
import { ro } from '@/strings/ro';
import { AuthScreen, AuthTitle } from './AuthScreen';
import { useResetPassword } from './queries';
import { PASSWORD_MIN, resetPasswordSchema, type ResetPasswordValues } from './schemas';

/**
 * A4 Resetare parolă · parola nouă. Opened from the email link /reset-password/{token}?email=…
 * Single password field (M1 step 5 decision: no confirmation field).
 */
export function ResetPasswordPage() {
    const { token } = useParams();
    const [params] = useSearchParams();
    const email = params.get('email');
    const navigate = useNavigate();
    const reset = useResetPassword();
    const [formError, setFormError] = useState<string | null>(null);

    const form = useForm<ResetPasswordValues>({
        resolver: zodResolver(resetPasswordSchema),
        defaultValues: { password: '' },
    });
    const { errors, isSubmitting } = form.formState;
    const password = useWatch({ control: form.control, name: 'password' });

    if (!token || !email) {
        return (
            <AuthScreen back={{ to: '/login', label: ro.common.backToLogin }}>
                <AuthTitle>{ro.auth.reset.title}</AuthTitle>
                <Notice tone="warning">{ro.auth.reset.invalidLink}</Notice>
                <Link to="/forgot-password" className="mt-4 font-semibold text-primary hover:text-primary-hover">
                    {ro.auth.reset.requestNew}
                </Link>
            </AuthScreen>
        );
    }

    const onSubmit = form.handleSubmit(async (values) => {
        setFormError(null);
        try {
            await reset.mutateAsync({ token, email, password: values.password });
            await navigate(`/login?reset=ok&email=${encodeURIComponent(email)}`, { replace: true });
        } catch (error) {
            // The server reports an invalid or expired token on `email`: show it as a form message.
            setFormError(applyServerErrors(error, form.setError, ['password']));
        }
    });

    return (
        <AuthScreen
            onSubmit={onSubmit}
            actions={
                <Button type="submit" disabled={isSubmitting} className="w-full">
                    {ro.auth.reset.submit}
                </Button>
            }
        >
            <AuthTitle subtitle={ro.auth.reset.forAccount(email)}>{ro.auth.reset.title}</AuthTitle>
            <div className="flex flex-col gap-4">
                {formError ? (
                    <Notice tone="danger">
                        {formError}{' '}
                        <Link to="/forgot-password" className="font-semibold underline underline-offset-2">
                            {ro.auth.reset.requestNew}
                        </Link>
                    </Notice>
                ) : null}
                <FormField id="password" label={ro.fields.newPassword} error={errors.password?.message}>
                    {(field) => (
                        <div className="flex flex-col gap-2">
                            <PasswordInput {...field} {...form.register('password')} autoComplete="new-password" />
                            <PasswordLengthMeter length={password.length} min={PASSWORD_MIN} />
                        </div>
                    )}
                </FormField>
            </div>
        </AuthScreen>
    );
}
