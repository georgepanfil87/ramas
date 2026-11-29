import { createBrowserRouter, Navigate, type RouteObject } from 'react-router';
import { ForgotPasswordPage } from '@/features/auth/ForgotPasswordPage';
import { LoginPage } from '@/features/auth/LoginPage';
import { RegisterPage } from '@/features/auth/RegisterPage';
import { ResetPasswordPage } from '@/features/auth/ResetPasswordPage';
import { VerifyEmailPage } from '@/features/auth/VerifyEmailPage';
import { MorePage } from '@/features/settings/MorePage';
import { SettingsPage } from '@/features/settings/SettingsPage';
import { ro } from '@/strings/ro';
import { AppLayout } from './AppLayout';
import { ComingSoonPage } from './ComingSoonPage';
import { GuestOnly, RequireVerifiedUser } from './guards';
import { comingSoonRoutes } from './navigation';

// URL paths are in English (M1 step 4/5 decision); the email links point to /login?verified=… and /reset-password/{token}.
export const routes: RouteObject[] = [
    {
        element: <GuestOnly />,
        children: [
            { path: '/login', element: <LoginPage /> },
            { path: '/register', element: <RegisterPage /> },
            { path: '/forgot-password', element: <ForgotPasswordPage /> },
            { path: '/reset-password/:token', element: <ResetPasswordPage /> },
        ],
    },
    // Reachable by guests (right after registering) and by logged-in, unverified users.
    { path: '/verify-email', element: <VerifyEmailPage /> },
    // Terms and privacy policy (linked from A2): not written yet.
    { path: '/legal/terms', element: <ComingSoonPage title={ro.legal.terms} backTo="/register" /> },
    { path: '/legal/privacy', element: <ComingSoonPage title={ro.legal.privacy} backTo="/register" /> },
    {
        element: <RequireVerifiedUser>{(user) => <AppLayout user={user} />}</RequireVerifiedUser>,
        children: [
            ...comingSoonRoutes.map(({ to, label }) => ({ path: to, element: <ComingSoonPage title={label} /> })),
            { path: '/more', element: <MorePage /> },
            { path: '/settings', element: <SettingsPage /> },
        ],
    },
    { path: '*', element: <Navigate to="/" replace /> },
];

export function createAppRouter() {
    return createBrowserRouter(routes);
}
