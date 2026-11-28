import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { Controller, useForm, useWatch } from 'react-hook-form';
import { Link, useNavigate } from 'react-router';
import { FieldError, FormField } from '@/components/form/FormField';
import { PasswordInput, PasswordLengthMeter } from '@/components/form/PasswordInput';
import { applyServerErrors } from '@/components/form/serverErrors';
import { Notice } from '@/components/Notice';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { ro } from '@/strings/ro';
import { AuthScreen, AuthTitle } from './AuthScreen';
import { useRegister } from './queries';
import { PASSWORD_MIN, registerSchema, type RegisterValues } from './schemas';

/** A2 Cont nou. */
export function RegisterPage() {
    const navigate = useNavigate();
    const register = useRegister();
    const [formError, setFormError] = useState<string | null>(null);

    const form = useForm<RegisterValues>({
        resolver: zodResolver(registerSchema),
        defaultValues: { name: '', email: '', password: '', terms: false },
    });
    const { errors, isSubmitting } = form.formState;
    const password = useWatch({ control: form.control, name: 'password' });

    const onSubmit = form.handleSubmit(async (values) => {
        setFormError(null);
        try {
            await register.mutateAsync(values);
            await navigate(`/verify-email?email=${encodeURIComponent(values.email.trim().toLowerCase())}`, {
                replace: true,
            });
        } catch (error) {
            setFormError(applyServerErrors(error, form.setError, ['name', 'email', 'password', 'terms']));
        }
    });

    return (
        <AuthScreen
            onSubmit={onSubmit}
            back={{ to: '/login', label: ro.common.back }}
            actions={
                <Button type="submit" disabled={isSubmitting} className="w-full">
                    {ro.auth.register.submit}
                </Button>
            }
        >
            <AuthTitle subtitle={ro.auth.register.subtitle}>{ro.auth.register.title}</AuthTitle>

            <div className="flex flex-col gap-4">
                {formError ? <Notice tone="danger">{formError}</Notice> : null}

                <FormField id="name" label={ro.fields.name} error={errors.name?.message}>
                    {(field) => <Input {...field} {...form.register('name')} autoComplete="name" />}
                </FormField>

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
                        <div className="flex flex-col gap-2">
                            <PasswordInput {...field} {...form.register('password')} autoComplete="new-password" />
                            <PasswordLengthMeter length={password.length} min={PASSWORD_MIN} />
                        </div>
                    )}
                </FormField>

                <div className="flex flex-col gap-1.5">
                    <div className="flex items-start gap-3">
                        <Controller
                            control={form.control}
                            name="terms"
                            render={({ field }) => (
                                <Checkbox
                                    id="terms"
                                    checked={field.value}
                                    onCheckedChange={(checked) => field.onChange(checked === true)}
                                    onBlur={field.onBlur}
                                    ref={field.ref}
                                    aria-invalid={errors.terms !== undefined}
                                    aria-describedby={errors.terms ? 'terms-error' : undefined}
                                    className="mt-0.5"
                                />
                            )}
                        />
                        <label htmlFor="terms" className="text-[14px] leading-5 text-foreground">
                            {ro.auth.register.termsPrefix}
                            <Link
                                to="/legal/terms"
                                target="_blank"
                                className="text-primary underline underline-offset-2"
                            >
                                {ro.auth.register.terms}
                            </Link>
                            {ro.auth.register.termsJoin}
                            <Link
                                to="/legal/privacy"
                                target="_blank"
                                className="text-primary underline underline-offset-2"
                            >
                                {ro.auth.register.privacy}
                            </Link>
                            {ro.auth.register.termsSuffix}
                        </label>
                    </div>
                    {errors.terms?.message ? <FieldError id="terms-error">{errors.terms.message}</FieldError> : null}
                </div>
            </div>
        </AuthScreen>
    );
}
