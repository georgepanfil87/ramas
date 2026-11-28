import { Navigate, Outlet } from 'react-router';
import { Button } from '@/components/ui/button';
import { Logo } from '@/components/Logo';
import { useSession } from '@/features/auth/queries';
import type { User } from '@/features/auth/types';
import { ro } from '@/strings/ro';

function FullScreenLoading() {
    return (
        <main className="flex min-h-dvh items-center justify-center bg-background" aria-busy="true">
            <div className="flex flex-col items-center gap-4">
                <Logo className="animate-pulse" />
                <span className="sr-only">{ro.common.loading}</span>
            </div>
        </main>
    );
}

function FullScreenError({ onRetry }: { onRetry: () => void }) {
    return (
        <main className="flex min-h-dvh items-center justify-center bg-background px-5">
            <div className="flex max-w-sm flex-col items-center gap-5 text-center">
                <Logo />
                <p role="alert" className="text-[15px] leading-[22px] text-muted-foreground">
                    {ro.common.networkError}
                </p>
                <Button type="button" onClick={onRetry}>
                    {ro.common.retry}
                </Button>
            </div>
        </main>
    );
}

/** Protected area: verified users only. Guests go to /login, unverified users to /verify-email. */
export function RequireVerifiedUser({ children }: { children: (user: User) => React.ReactNode }) {
    const session = useSession();

    if (session.isPending) return <FullScreenLoading />;
    if (session.isError) return <FullScreenError onRetry={() => void session.refetch()} />;

    switch (session.data.status) {
        case 'guest':
            return <Navigate to="/login" replace />;
        case 'unverified':
            return <Navigate to="/verify-email" replace />;
        case 'authenticated':
            return <>{children(session.data.user)}</>;
    }
}

/** Login, register and password screens: a verified user is sent to the app. */
export function GuestOnly() {
    const session = useSession();

    if (session.isPending) return <FullScreenLoading />;
    if (session.data?.status === 'authenticated') return <Navigate to="/" replace />;

    return <Outlet />;
}
