import { Check, Ellipsis, House, List, Plus, type LucideIcon } from 'lucide-react';
import { ro } from '@/strings/ro';

export interface NavItem {
    to: string;
    label: string;
}

export interface MobileNavItem extends NavItem {
    icon: LucideIcon;
    primary?: boolean;
}

/** Mobile bottom bar: 5 destinations, "Adaugă" in the middle (docs/design/tokens.md, mockup S1/D). */
export const mobileNav: MobileNavItem[] = [
    { to: '/', label: ro.nav.home, icon: House },
    { to: '/transactions', label: ro.nav.transactions, icon: List },
    { to: '/add', label: ro.nav.add, icon: Plus, primary: true },
    { to: '/inbox', label: ro.nav.inbox, icon: Check },
    { to: '/more', label: ro.nav.more, icon: Ellipsis },
];

/** Desktop sidebar (mockup D1 desktop): the "Adaugă" button sits above the list. */
export const desktopNav: NavItem[] = [
    { to: '/', label: ro.nav.home },
    { to: '/transactions', label: ro.nav.transactions },
    { to: '/inbox', label: ro.nav.inbox },
    { to: '/debts', label: ro.nav.debts },
    { to: '/forecast', label: ro.nav.forecast },
    { to: '/reports', label: ro.nav.reports },
    { to: '/import', label: ro.nav.import },
    { to: '/recurring', label: ro.nav.recurring },
];

/** S1 Meniul Mai mult, grouped as in the mockup. Logout is rendered separately. */
export const moreMenu: NavItem[][] = [
    [
        { to: '/recurring', label: ro.more.recurring },
        { to: '/debts', label: ro.more.debts },
        { to: '/forecast', label: ro.more.forecast },
        { to: '/reports', label: ro.more.reports },
        { to: '/import', label: ro.more.import },
    ],
    [
        { to: '/accounts', label: ro.more.accounts },
        { to: '/categories', label: ro.more.categories },
        { to: '/rules', label: ro.more.rules },
    ],
    [
        { to: '/settings', label: ro.more.settings },
        { to: '/privacy', label: ro.more.privacy },
    ],
];

/** Routes inside the protected layout that have no screen yet: they render "În curând". */
export const comingSoonRoutes: NavItem[] = [
    { to: '/', label: ro.nav.home },
    { to: '/transactions', label: ro.nav.transactions },
    { to: '/add', label: ro.nav.add },
    { to: '/inbox', label: ro.nav.inbox },
    { to: '/debts', label: ro.nav.debts },
    { to: '/forecast', label: ro.nav.forecast },
    { to: '/reports', label: ro.nav.reports },
    { to: '/import', label: ro.more.import },
    { to: '/recurring', label: ro.nav.recurring },
    { to: '/accounts', label: ro.more.accounts },
    { to: '/categories', label: ro.more.categories },
    { to: '/rules', label: ro.more.rules },
    { to: '/settings', label: ro.more.settings },
    { to: '/privacy', label: ro.more.privacy },
];
