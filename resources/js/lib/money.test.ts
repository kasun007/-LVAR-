import { describe, expect, it } from 'vite-plus/test';

import fixture from '../../../tests/fixtures/money-format.json';
import { formatLKR } from '@/lib/money';

describe('formatLKR', () => {
    it.each(fixture.cases)(
        'formats $rupees exactly as the PHP Money class does',
        ({ rupees, formatted }) => {
            expect(formatLKR(rupees)).toBe(formatted);
        },
    );

    it.each([-1, 12.5, Number.NaN])('refuses %s', (rupees) => {
        expect(() => formatLKR(rupees)).toThrow(RangeError);
    });
});
