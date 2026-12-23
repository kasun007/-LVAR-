import { describe, expect, it } from 'vite-plus/test';

import { isCurrent } from '@/lib/navigation';

describe('isCurrent', () => {
    it.each([
        ['/clothing', '/clothing', true],
        ['/clothing', '/clothing?sort=newest', true],
        ['/clothing', '/clothing?category=dresses', false],
        [
            '/clothing?category=dresses',
            '/clothing?category=dresses&sort=newest',
            true,
        ],
        ['/clothing?category=dresses', '/clothing?category=tops', false],
        ['/about', '/clothing', false],
    ])('link %s on page %s is current: %s', (href, page, expected) => {
        expect(isCurrent(href, page)).toBe(expected);
    });
});
