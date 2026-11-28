import * as React from 'react';
import { cn } from '@/lib/utils';

// shadcn/ui input, sized to docs/design/tokens.md: height 48, 1px `input` border, radius 12, text 16;
// focus: 1.5px `primary` border.
function Input({ className, type, ...props }: React.ComponentProps<'input'>) {
    return (
        <input
            type={type}
            data-slot="input"
            className={cn(
                'h-12 w-full min-w-0 rounded-md border border-input bg-card px-4 text-base text-foreground transition-[border-color,box-shadow] outline-none placeholder:text-muted-foreground disabled:cursor-not-allowed disabled:opacity-50',
                'focus-visible:border-primary focus-visible:shadow-[inset_0_0_0_0.5px_var(--primary)]',
                'aria-invalid:border-danger aria-invalid:focus-visible:shadow-[inset_0_0_0_0.5px_var(--danger)]',
                className,
            )}
            {...props}
        />
    );
}

export { Input };
