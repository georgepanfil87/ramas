import { describe, expect, it } from 'vitest';
import { ro } from '@/strings/ro';

describe('ro strings', () => {
    it('uses the app name with diacritics', () => {
        expect(ro.app.name).toBe('Rămas');
    });
});
