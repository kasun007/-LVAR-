import { act, renderHook } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { useProductFilters } from '@/hooks/use-product-filters';

const { visit } = vi.hoisted(() => ({ visit: vi.fn() }));

vi.mock('@inertiajs/react', () => ({ router: { get: visit } }));

const filters = {
    category: 'dresses',
    sort: 'price-low-high',
    page: 1,
    defaultSort: 'featured',
};

describe('useProductFilters', () => {
    beforeEach(() => visit.mockClear());

    it('CAT-6 puts the category in the address and keeps the sort', () => {
        const { result } = renderHook(() =>
            useProductFilters(filters, '/clothing'),
        );

        act(() => result.current.setCategory('tops'));

        expect(visit).toHaveBeenCalledWith(
            '/clothing',
            { category: 'tops', sort: 'price-low-high' },
            expect.anything(),
        );
    });

    it('CAT-7 changes the sort and keeps the category', () => {
        const { result } = renderHook(() =>
            useProductFilters(filters, '/clothing'),
        );

        act(() => result.current.setSort('newest'));

        expect(visit).toHaveBeenCalledWith(
            '/clothing',
            { category: 'dresses', sort: 'newest' },
            expect.anything(),
        );
    });

    it('leaves the default sort out of the address', () => {
        const { result } = renderHook(() =>
            useProductFilters(filters, '/clothing'),
        );

        act(() => result.current.setSort('featured'));

        expect(visit).toHaveBeenCalledWith(
            '/clothing',
            { category: 'dresses' },
            expect.anything(),
        );
    });

    it('clears the category for All products', () => {
        const { result } = renderHook(() =>
            useProductFilters(filters, '/clothing'),
        );

        act(() => result.current.setCategory(null));

        expect(visit).toHaveBeenCalledWith(
            '/clothing',
            { sort: 'price-low-high' },
            expect.anything(),
        );
    });

    it('asks for the next page, keeping everything and the scroll position', () => {
        const { result } = renderHook(() =>
            useProductFilters(filters, '/clothing'),
        );

        act(() => result.current.showMore());

        expect(visit).toHaveBeenCalledWith(
            '/clothing',
            { category: 'dresses', sort: 'price-low-high', page: 2 },
            expect.objectContaining({ preserveScroll: true }),
        );
    });
});
