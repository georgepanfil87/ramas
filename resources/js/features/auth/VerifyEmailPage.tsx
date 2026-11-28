import { Mail } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router';
import { Notice } from '@/components/Notice';
import { Button } from '@/components/ui/button';
import { ApiError, NetworkError } from '@/lib/api';
import { ro } from '@/strings/ro';
import { AuthScreen } from './AuthScreen';
import { readPendingEmail } from './pendingEmail';
import { useLogout, useResendVerification, useSession } from './queries';

/** The server allows one resend per minute; the email was just sent when this screen opens. */
export const RESEND_COOLDOWN_SECONDS = 60;

export function formatCountdown(seconds: number): string {
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;
    return `${m}:${String(s).padStart(2, '0')}`;
}

/**
 * A3 Verifică-ți emailul. The email comes from ?email= (set by A2, or by A1 for unverified accounts),
 * or from the tab session after a reload. A logged-in, unverified user can also log out here.
 */
export function VerifyEmailPage() {
    const [params] = useSearchParams();
    const navigate = useNavigate();
    const [email] = useState(() => params.get('email') ?? readPendingEmail());
    const session = useSession();
    const logout = useLogout();
    const resend = useResendVerification();
    const [secondsLeft, setSecondsLeft] = useState(RESEND_COOLDOWN_SECONDS);
    const [message, setMessage] = useState<{ tone: 'success' | 'danger'; text: string } | null>(null);

    useEffect(() => {
        if (secondsLeft <= 0) return;
        const timer = window.setTimeout(() => setSecondsLeft((s) => s - 1), 1000);
        return () => window.clearTimeout(timer);
    }, [secondsLeft]);

    const onResend = async () => {
        if (email === null) return;
        setMessage(null);
        try {
            await resend.mutateAsync({ email });
            setMessage({ tone: 'success', text: ro.auth.verify.resent });
            setSecondsLeft(RESEND_COOLDOWN_SECONDS);
        } catch (error) {
            if (error instanceof ApiError && error.status === 429) {
                setSecondsLeft(error.retryAfter ?? RESEND_COOLDOWN_SECONDS);
            } else {
                setMessage({
                    tone: 'danger',
                    text: error instanceof NetworkError ? ro.common.networkError : ro.common.genericError,
                });
            }
        }
    };

    const waiting = secondsLeft > 0;

    return (
        <AuthScreen
            actions={
                <>
                    {email !== null ? (
                        <Button
                            type="button"
                            variant="outline"
                            className="w-full text-muted-foreground"
                            disabled={waiting || resend.isPending}
                            onClick={() => void onResend()}
                        >
                            {waiting ? ro.auth.verify.resendIn(formatCountdown(secondsLeft)) : ro.auth.verify.resend}
                        </Button>
                    ) : null}
                    <Button
                        type="button"
                        variant="link"
                        className="self-center"
                        onClick={() => void navigate('/register')}
                    >
                        {ro.auth.verify.wrongAddress}
                    </Button>
                    {session.data?.status === 'unverified' ? (
                        <Button
                            type="button"
                            variant="link"
                            className="self-center text-muted-foreground"
                            disabled={logout.isPending}
                            onClick={() =>
                                logout.mutate(undefined, {
                                    onSuccess: () => void navigate('/login', { replace: true }),
                                })
                            }
                        >
                            {ro.auth.verify.logout}
                        </Button>
                    ) : null}
                </>
            }
        >
            <div className="flex flex-1 flex-col items-center justify-center text-center">
                <div className="mb-8 flex size-[108px] items-center justify-center rounded-full bg-badge-auto text-primary">
                    <Mail className="size-11" strokeWidth={1.75} aria-hidden />
                </div>
                <h1 className="mb-3 text-2xl leading-[30px] font-semibold tracking-[-0.01em]">
                    {ro.auth.verify.title}
                </h1>
                {email !== null ? (
                    <p className="text-[15px] leading-[22px] text-muted-foreground">
                        {ro.auth.verify.sentTo}
                        <br />
                        <strong className="font-semibold text-foreground">{email}</strong>
                    </p>
                ) : (
                    <p className="text-[15px] leading-[22px] text-muted-foreground">{ro.auth.verify.sentToUnknown}</p>
                )}
                <p className="mt-4 text-[13px] leading-[18px] text-muted-foreground">{ro.auth.verify.spam}</p>
                {logout.isError ? (
                    <Notice tone="danger" className="mt-6 w-full">
                        {ro.auth.verify.logoutFailed}
                    </Notice>
                ) : null}
                {message ? (
                    <Notice tone={message.tone} className="mt-6 w-full">
                        {message.text}
                    </Notice>
                ) : null}
                <Link to="/login" className="sr-only focus:not-sr-only focus:mt-4 focus:text-primary">
                    {ro.common.backToLogin}
                </Link>
            </div>
        </AuthScreen>
    );
}
