import { act, renderHook } from '@testing-library/react';
import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';

import { SEARCH_DELAY, useSearch } from '@/hooks/use-search';

describe('useSearch', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.stubGlobal(
            'fetch',
            vi.fn(() =>
                Promise.resolve(new Response(JSON.stringify({ products: [] }))),
            ),
        );
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it('CAT-9 waits 250ms after typing before asking', () => {
        renderHook(() => useSearch('linen'));

        act(() => {
            vi.advanceTimersByTime(SEARCH_DELAY - 1);
        });
        expect(fetch).not.toHaveBeenCalled();

        act(() => {
            vi.advanceTimersByTime(1);
        });
        expect(fetch).toHaveBeenCalledWith(
            '/search?q=linen',
            expect.anything(),
        );
    });

    it('CAT-9 asks only once for quick typing, and cancels the older request', () => {
        const { rerender } = renderHook(({ query }) => useSearch(query), {
            initialProps: { query: 'li' },
        });

        act(() => {
            vi.advanceTimersByTime(SEARCH_DELAY);
        });
        const first = vi.mocked(fetch).mock.calls[0]?.[1]
            ?.signal as AbortSignal;

        rerender({ query: 'lin' });
        rerender({ query: 'line' });
        act(() => {
            vi.advanceTimersByTime(SEARCH_DELAY);
        });

        expect(first.aborted).toBe(true);
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(fetch).toHaveBeenLastCalledWith(
            '/search?q=line',
            expect.anything(),
        );
    });

    it('does not search for a single letter', () => {
        renderHook(() => useSearch('l'));

        act(() => {
            vi.advanceTimersByTime(SEARCH_DELAY * 2);
        });

        expect(fetch).not.toHaveBeenCalled();
    });
});
