import { ChevronRight } from 'lucide-react';
import { Link, useNavigate } from 'react-router';
import { useCurrentUser } from '@/app/AppLayout';
import { moreMenu } from '@/app/navigation';
import { UserAvatar } from '@/app/UserAvatar';
import { Notice } from '@/components/Notice';
import { useLogout } from '@/features/auth/queries';
import { ro } from '@/strings/ro';

/**
 * S1 Meniul Mai mult. All entries from the mockup; those without a screen open "În curând".
 * The counters next to some entries (recurring, debts) come with their modules.
 */
export function MorePage() {
    const user = useCurrentUser();
    const navigate = useNavigate();
    const logout = useLogout();

    const onLogout = () => {
        logout.mutate(undefined, {
            onSuccess: () => void navigate('/login', { replace: true }),
        });
    };

    return (
        <main className="mx-auto flex max-w-md flex-col gap-3 px-5 pt-6 pb-8 lg:max-w-xl lg:pt-12">
            <h1 className="sr-only">{ro.more.title}</h1>
            <section className="flex items-center gap-3 px-1 pb-2">
                <UserAvatar name={user.name} />
                <div className="min-w-0">
                    <p className="truncate text-[17px] leading-6 font-semibold">{user.name}</p>
                    <p className="truncate text-[13px] leading-[18px] text-muted-foreground">{user.email}</p>
                </div>
            </section>

            {moreMenu.map((group, index) => (
                <ul key={index} className="overflow-hidden rounded-lg border border-border bg-card">
                    {group.map((item) => (
                        <li key={item.to} className="border-b border-border last:border-b-0">
                            <Link
                                to={item.to}
                                className="flex min-h-[52px] items-center justify-between px-4 text-[15px] hover:bg-muted/60"
                            >
                                {item.label}
                                <ChevronRight className="size-4 text-muted-foreground" aria-hidden />
                            </Link>
                        </li>
                    ))}
                    {index === moreMenu.length - 1 ? (
                        <li>
                            <button
                                type="button"
                                onClick={onLogout}
                                disabled={logout.isPending}
                                className="flex min-h-[52px] w-full items-center px-4 text-left text-[15px] font-medium text-danger hover:bg-muted/60 disabled:opacity-50"
                            >
                                {ro.more.logout}
                            </button>
                        </li>
                    ) : null}
                </ul>
            ))}
            {logout.isError ? <Notice tone="danger">{ro.more.logoutFailed}</Notice> : null}
        </main>
    );
}
