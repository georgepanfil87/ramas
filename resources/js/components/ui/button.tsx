import * as React from 'react';
import { cva, type VariantProps } from 'class-variance-authority';
import { Slot } from 'radix-ui';
import { cn } from '@/lib/utils';

// shadcn/ui button, sized to docs/design/tokens.md: height 48, padding 20, radius 12, text 15/600.
const buttonVariants = cva(
    'inline-flex shrink-0 items-center justify-center gap-2 rounded-md text-[15px] font-semibold whitespace-nowrap transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*=size-])]:size-5',
    {
        variants: {
            variant: {
                default: 'bg-primary text-primary-foreground hover:bg-primary-hover',
                secondary: 'bg-muted text-foreground hover:bg-muted/80',
                outline: 'border border-outline-border bg-card text-primary hover:bg-muted',
                destructive: 'bg-danger text-white hover:bg-danger/90',
                ghost: 'text-foreground hover:bg-muted',
                link: 'h-auto px-0 text-primary underline-offset-4 hover:text-primary-hover hover:underline',
            },
            size: {
                default: 'h-12 px-5',
                sm: 'h-10 px-4',
                icon: 'size-11',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);

function Button({
    className,
    variant = 'default',
    size = 'default',
    asChild = false,
    ...props
}: React.ComponentProps<'button'> &
    VariantProps<typeof buttonVariants> & {
        asChild?: boolean;
    }) {
    const Comp = asChild ? Slot.Root : 'button';

    return (
        <Comp
            data-slot="button"
            data-variant={variant}
            data-size={size}
            className={cn(buttonVariants({ variant, size, className }))}
            {...props}
        />
    );
}

export { Button, buttonVariants };
