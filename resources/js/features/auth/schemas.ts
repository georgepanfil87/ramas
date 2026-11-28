import { z } from 'zod';
import { ro } from '@/strings/ro';

// Client-side checks mirror the server rules (app/Http/Requests/Auth/*). The server stays the source of truth.
export const PASSWORD_MIN = 10;
export const PASSWORD_MAX_BYTES = 72;

const email = z
    .string()
    .trim()
    .min(1, ro.validation.required)
    .pipe(z.email(ro.validation.email).max(255, ro.validation.email));

const newPassword = z
    .string()
    .min(PASSWORD_MIN, ro.validation.passwordMin)
    .refine((value) => new TextEncoder().encode(value).length <= PASSWORD_MAX_BYTES, ro.validation.passwordTooLong);

export const loginSchema = z.object({
    email,
    password: z.string().min(1, ro.validation.required),
});

export const registerSchema = z.object({
    name: z.string().trim().min(1, ro.validation.required).max(255, ro.validation.nameTooLong),
    email,
    password: newPassword,
    terms: z.boolean().refine((accepted) => accepted, ro.validation.terms),
});

export const emailSchema = z.object({ email });

export const resetPasswordSchema = z.object({ password: newPassword });

export type LoginValues = z.infer<typeof loginSchema>;
export type RegisterValues = z.infer<typeof registerSchema>;
export type EmailValues = z.infer<typeof emailSchema>;
export type ResetPasswordValues = z.infer<typeof resetPasswordSchema>;
