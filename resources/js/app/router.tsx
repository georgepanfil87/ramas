import { createBrowserRouter, Navigate, type RouteObject } from 'react-router';
import { AccountFormPage } from '@/features/accounts/AccountFormPage';
import { AccountsPage } from '@/features/accounts/AccountsPage';
import { ForgotPasswordPage } from '@/features/auth/ForgotPasswordPage';
import { CategoriesPage } from '@/features/categories/CategoriesPage';
import { CategoryFormPage } from '@/features/categories/CategoryFormPage';
import { LoginPage } from '@/features/auth/LoginPage';
import { RegisterPage } from '@/features/auth/RegisterPage';
import { ResetPasswordPage } from '@/features/auth/ResetPasswordPage';
import { VerifyEmailPage } from '@/features/auth/VerifyEmailPage';
import { MorePage } from '@/features/settings/MorePage';
import { SettingsPage } from '@/features/settings/SettingsPage';
import { AddTransactionRoute } from '@/features/transactions/AddTransactionRoute';
import { TransactionDetailPage } from '@/features/transactions/TransactionDetailPage';
import { TransactionsPage } from '@/features/transactions/TransactionsPage';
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
            { path: '/transactions', element: <TransactionsPage /> },
            { path: '/transactions/:id', element: <TransactionDetailPage /> },
            { path: '/add', element: <AddTransactionRoute /> },
            { path: '/more', element: <MorePage /> },
            { path: '/settings', element: <SettingsPage /> },
            { path: '/accounts', element: <AccountsPage /> },
            { path: '/accounts/new', element: <AccountFormPage /> },
            { path: '/accounts/:id', element: <AccountFormPage /> },
            { path: '/categories', element: <CategoriesPage /> },
            { path: '/categories/new', element: <CategoryFormPage /> },
            { path: '/categories/:id', element: <CategoryFormPage /> },
        ],
    },
    { path: '*', element: <Navigate to="/" replace /> },
];

export function createAppRouter() {
    return createBrowserRouter(routes);
}
