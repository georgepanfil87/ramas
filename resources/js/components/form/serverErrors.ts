import type { FieldValues, Path, UseFormSetError } from 'react-hook-form';
import { ApiError, NetworkError } from '@/lib/api';
import { ro } from '@/strings/ro';

/**
 * Puts the server's validation messages (already in Romanian) under the matching fields.
 * Returns a message for the form banner when the error is not tied to a known field.
 */
export function applyServerErrors<T extends FieldValues>(
    error: unknown,
    setError: UseFormSetError<T>,
    fields: readonly Path<T>[],
): string | null {
    if (error instanceof NetworkError) {
        return ro.common.networkError;
    }

    if (!(error instanceof ApiError)) {
        return ro.common.genericError;
    }

    if (error.status === 422) {
        let unmatched = false;
        for (const [field, messages] of Object.entries(error.errors)) {
            const message = messages[0];
            if (message === undefined) continue;
            if ((fields as readonly string[]).includes(field)) {
                setError(field as Path<T>, { type: 'server', message }, { shouldFocus: true });
            } else {
                unmatched = true;
            }
        }
        return unmatched ? error.message : null;
    }

    return error.message || ro.common.genericError;
}
