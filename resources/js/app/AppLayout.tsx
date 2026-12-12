import { NavLink, Outlet, useOutletContext } from 'react-router';
import { Logo } from '@/components/Logo';
import { Button } from '@/components/ui/button';
import type { User } from '@/features/auth/types';
import { TransactionSheetProvider, useTransactionSheet } from '@/features/transactions/TransactionSheet';
import { cn } from '@/lib/utils';
import { ro } from '@/strings/ro';
import { desktopNav, mobileNav } from './navigation';
import { UserAvatar } from './UserAvatar';

/**
 * Protected layout. Mobile: bottom bar (68 px, 5 destinations). Desktop (≥ 1024 px): 248 px sidebar,
 * as in the D1 desktop mockup; the user block at the bottom opens S1 (settings, logout).
 */
export function AppLayout({ user }: { user: User }) {
    return (
        <TransactionSheetProvider user={user}>
            <Layout user={user} />
        </TransactionSheetProvider>
    );
}

function Layout({ user }: { user: User }) {
    const sheet = useTransactionSheet();

    return (
        <div className="min-h-dvh bg-background lg:grid lg:grid-cols-[248px_1fr]">
            <aside className="sticky top-0 hidden h-dvh flex-col border-r border-border bg-card/40 px-4 pt-7 pb-5 lg:flex">
                <Logo className="mb-7 px-2" />
                <Button type="button" className="mb-5 w-full" onClick={sheet.openNew}>
                    {ro.nav.addLong}
                </Button>
                <nav aria-label={ro.nav.main} className="flex flex-col gap-1">
                    {desktopNav.map((item) => (
                        <NavLink
                            key={item.to}
                            to={item.to}
                            end={item.to === '/'}
                            className={({ isActive }) =>
                                cn(
                                    'flex h-11 items-center rounded-md px-3 text-[15px] transition-colors',
                                    isActive
                                        ? 'bg-badge-auto font-semibold text-primary'
                                        : 'text-foreground hover:bg-muted',
                                )
                            }
                        >
                            {item.label}
                        </NavLink>
                    ))}
                </nav>
                <NavLink
                    to="/more"
                    aria-label={ro.nav.account}
                    className={({ isActive }) =>
                        cn(
                            'mt-auto flex items-center gap-3 rounded-md px-2 py-2 transition-colors hover:bg-muted',
                            isActive && 'bg-muted',
                        )
                    }
                >
                    <UserAvatar name={user.name} />
                    <span className="min-w-0">
                        <span className="block truncate text-[14px] font-semibold">{user.name}</span>
                        <span className="block truncate text-[13px] text-muted-foreground">{user.email}</span>
                    </span>
                </NavLink>
            </aside>

            <div className="min-w-0 pb-[calc(68px+env(safe-area-inset-bottom))] lg:pb-0">
                <Outlet context={user satisfies User} />
            </div>

            <nav
                aria-label={ro.nav.main}
                className="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-card pb-[env(safe-area-inset-bottom)] lg:hidden"
            >
                <ul className="mx-auto flex h-[68px] max-w-md items-center justify-around px-2">
                    {mobileNav.map(({ to, label, icon: Icon, primary }) => (
                        <li key={to} className="flex flex-1 justify-center">
                            {primary ? (
                                <button
                                    type="button"
                                    aria-label={label}
                                    onClick={sheet.openNew}
                                    className="flex size-[52px] items-center justify-center rounded-lg bg-primary text-primary-foreground shadow-sm hover:bg-primary-hover"
                                >
                                    <Icon className="size-6" aria-hidden />
                                </button>
                            ) : (
                                <NavLink
                                    to={to}
                                    end={to === '/'}
                                    className={({ isActive }) =>
                                        cn(
                                            'flex min-h-11 min-w-14 flex-col items-center justify-center gap-1 text-[11px] leading-none',
                                            isActive ? 'font-semibold text-primary' : 'text-muted-foreground',
                                        )
                                    }
                                >
                                    <Icon className="size-[22px]" strokeWidth={1.75} aria-hidden />
                                    {label}
                                </NavLink>
                            )}
                        </li>
                    ))}
                </ul>
            </nav>
        </div>
    );
}

/** The signed-in, verified user, for pages inside the protected layout. */
export function useCurrentUser(): User {
    return useOutletContext<User>();
}
