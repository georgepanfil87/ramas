import * as React from 'react';
import { Eye, EyeOff } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { ro } from '@/strings/ro';

type PasswordInputProps = Omit<React.ComponentProps<'input'>, 'type'>;

/** Password input with a show/hide toggle (A1, A2, A4). */
export function PasswordInput({ className, ...props }: PasswordInputProps) {
    const [visible, setVisible] = React.useState(false);

    return (
        <div className="relative">
            <Input type={visible ? 'text' : 'password'} className={cn('pr-12', className)} {...props} />
            <button
                type="button"
                onClick={() => setVisible((v) => !v)}
                aria-label={visible ? ro.common.hidePassword : ro.common.showPassword}
                aria-pressed={visible}
                className="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-md text-muted-foreground outline-none hover:text-foreground focus-visible:text-primary"
            >
                {visible ? <EyeOff className="size-5" aria-hidden /> : <Eye className="size-5" aria-hidden />}
            </button>
        </div>
    );
}

/**
 * Progress towards the 10-character minimum (M1 step 5 decision: length only, no strength estimate).
 * Four segments, like the mockup; leaked passwords are caught by the server (Have I Been Pwned).
 */
export function PasswordLengthMeter({ length, min = 10 }: { length: number; min?: number }) {
    const met = length >= min;
    const filled = met ? 4 : Math.min(3, Math.floor((length / min) * 4));

    return (
        <div className="flex flex-col gap-1.5" aria-live="polite">
            <div className="grid grid-cols-4 gap-1" aria-hidden>
                {[0, 1, 2, 3].map((i) => (
                    <span
                        key={i}
                        className={cn(
                            'h-1 rounded-full',
                            i < filled ? (met ? 'bg-income' : 'bg-warning') : 'bg-border',
                        )}
                    />
                ))}
            </div>
            <p className={cn('text-[12px] leading-4', met ? 'font-medium text-income' : 'text-muted-foreground')}>
                {met ? ro.passwordMeter.met : ro.passwordMeter.remaining(min - length)}
            </p>
        </div>
    );
}
