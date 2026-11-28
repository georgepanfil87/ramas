import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link, useNavigate, useSearchParams } from 'react-router';
import { FormField } from '@/components/form/FormField';
import { PasswordInput } from '@/components/form/PasswordInput';
import { applyServerErrors } from '@/components/form/serverErrors';
import { Logo } from '@/components/Logo';
import { Notice } from '@/components/Notice';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ro } from '@/strings/ro';
import { AuthScreen } from './AuthScreen';
import { useLogin } from './queries';
import { loginSchema, type LoginValues } from './schemas';

const verifiedNotices = {
    ok: { tone: 'success', text: ro.auth.login.verified.ok },
    expired: { tone: 'warning', text: ro.auth.login.verified.expired },
    invalid: { tone: 'warning', text: ro.auth.login.verified.invalid },
} as const;

/** A1 Bun venit / Autentificare. */
export function LoginPage() {
    const navigate = useNavigate();
    const [params] = useSearchParams();
    const login = useLogin();
    const [formError, setFormError] = useState<string | null>(null);

    const form = useForm<LoginValues>({
        resolver: zodResolver(loginSchema),
        defaultValues: { email: params.get('email') ?? '', password: '' },
    });
    const { errors, isSubmitting } = form.formState;

    const verified = params.get('verified');
    const notice =
        verified !== null && verified in verifiedNotices
            ? verifiedNotices[verified as keyof typeof verifiedNotices]
            : params.get('reset') === 'ok'
              ? { tone: 'success' as const, text: ro.auth.login.passwordReset }
              : null;

    const onSubmit = form.handleSubmit(async (values) => {
        setFormError(null);
        try {
            const { data } = await login.mutateAsync(values);
            if (data.email_verified) {
                await navigate('/', { replace: true });
            } else {
                await navigate(`/verify-email?email=${encodeURIComponent(data.email)}`, { replace: true });
            }
        } catch (error) {
            setFormError(applyServerErrors(error, form.setError, ['email', 'password']));
        }
    });

    return (
        <AuthScreen
            onSubmit={onSubmit}
            actions={
                <>
                    <Button type="submit" disabled={isSubmitting} className="w-full">
                        {ro.auth.login.submit}
                    </Button>
                    <p className="text-center text-[14px] text-muted-foreground">
                        {ro.auth.login.noAccount}{' '}
                        <Link to="/register" className="font-semibold text-primary hover:text-primary-hover">
                            {ro.auth.login.createOne}
                        </Link>
                    </p>
                </>
            }
        >
            <Logo size="lg" className="mt-2 mb-10" />
            <h1 className="mb-3 text-[28px] leading-[34px] font-bold tracking-[-0.02em]">{ro.auth.login.tagline}</h1>
            <p className="mb-8 text-[15px] leading-[22px] text-muted-foreground">{ro.auth.login.subtitle}</p>

            <div className="flex flex-col gap-4">
                {notice ? <Notice tone={notice.tone}>{notice.text}</Notice> : null}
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

                <FormField id="password" label={ro.fields.password} error={errors.password?.message}>
                    {(field) => (
                        <PasswordInput {...field} {...form.register('password')} autoComplete="current-password" />
                    )}
                </FormField>

                <Link
                    to="/forgot-password"
                    className="self-end text-[14px] font-medium text-primary hover:text-primary-hover"
                >
                    {ro.auth.login.forgot}
                </Link>
            </div>
        </AuthScreen>
    );
}
