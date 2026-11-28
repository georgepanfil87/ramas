import { ro } from '@/strings/ro';
import { Logo } from './Logo';

// Placeholder shell for M1 step 1; the router and layout arrive in step 5.
export function App() {
    return (
        <main className="mx-auto flex min-h-dvh max-w-md flex-col justify-center gap-6 px-5 py-12">
            <Logo />
            <h1 className="text-2xl leading-[30px] font-semibold tracking-[-0.01em]">{ro.app.tagline}</h1>
            <div className="rounded-lg border bg-card p-4">
                <p className="text-[13px] leading-[18px] text-muted-foreground">{ro.scaffold.status}</p>
            </div>
        </main>
    );
}
