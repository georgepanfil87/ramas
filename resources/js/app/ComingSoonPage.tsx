import { Hourglass } from 'lucide-react';
import { Link } from 'react-router';
import { ro } from '@/strings/ro';

/** Placeholder for navigation entries whose screen is not built yet. */
export function ComingSoonPage({ title, backTo }: { title: string; backTo?: string }) {
    return (
        <main className="mx-auto flex min-h-[70dvh] max-w-md flex-col px-5 pt-8 lg:max-w-3xl lg:px-12 lg:pt-12">
            <h1 className="text-2xl leading-[30px] font-semibold tracking-[-0.01em]">{title}</h1>
            <section className="mt-6 flex flex-col items-center rounded-lg border border-border bg-card px-6 py-12 text-center">
                <span className="mb-5 flex size-14 items-center justify-center rounded-full bg-muted text-muted-foreground">
                    <Hourglass className="size-6" strokeWidth={1.75} aria-hidden />
                </span>
                <h2 className="text-[17px] leading-6 font-semibold">{ro.comingSoon.title}</h2>
                <p className="mt-2 max-w-sm text-[14px] leading-5 text-muted-foreground">{ro.comingSoon.body}</p>
                {backTo ? (
                    <Link to={backTo} className="mt-6 text-[14px] font-semibold text-primary hover:text-primary-hover">
                        {ro.comingSoon.back}
                    </Link>
                ) : null}
            </section>
        </main>
    );
}
