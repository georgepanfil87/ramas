import * as React from 'react';
import { Label } from '@/components/ui/label';

interface FormFieldProps {
    id: string;
    label: string;
    error?: string;
    children: (props: {
        id: string;
        'aria-invalid': boolean;
        'aria-describedby': string | undefined;
    }) => React.ReactNode;
}

/** Label + control + error message under the field (client or server validation). */
export function FormField({ id, label, error, children }: FormFieldProps) {
    const errorId = `${id}-error`;

    return (
        <div className="flex flex-col gap-1.5">
            <Label htmlFor={id}>{label}</Label>
            {children({ id, 'aria-invalid': error !== undefined, 'aria-describedby': error ? errorId : undefined })}
            {error ? <FieldError id={errorId}>{error}</FieldError> : null}
        </div>
    );
}

export function FieldError({ id, children }: { id?: string; children: React.ReactNode }) {
    return (
        <p id={id} role="alert" className="text-[13px] leading-[18px] text-danger">
            {children}
        </p>
    );
}
