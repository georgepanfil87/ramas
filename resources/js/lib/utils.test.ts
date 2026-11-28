import { describe, expect, it } from 'vitest';
import { cn } from './utils';

describe('cn', () => {
    it('joins classes and drops falsy values', () => {
        expect(cn('a', false, undefined, 'b')).toBe('a b');
    });

    it('lets later Tailwind classes win', () => {
        expect(cn('px-2 text-foreground', 'px-4')).toBe('text-foreground px-4');
    });
});
