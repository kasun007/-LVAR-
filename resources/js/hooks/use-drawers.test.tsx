import { act, renderHook } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it } from 'vite-plus/test';

import { DrawerProvider, useDrawers } from '@/hooks/use-drawers';

const wrapper = ({ children }: { children: ReactNode }) => (
    <DrawerProvider>{children}</DrawerProvider>
);

describe('useDrawers', () => {
    it('opens one drawer at a time', () => {
        const { result } = renderHook(() => useDrawers(), { wrapper });

        act(() => result.current.show('search'));
        act(() => result.current.show('bag'));

        expect(result.current.open).toBe('bag');
    });

    it('ignores a close from a drawer that is not open', () => {
        const { result } = renderHook(() => useDrawers(), { wrapper });
        act(() => result.current.show('bag'));

        act(() => result.current.setOpen('menu', false));

        expect(result.current.open).toBe('bag');
    });

    it('closes the open drawer', () => {
        const { result } = renderHook(() => useDrawers(), { wrapper });
        act(() => result.current.show('menu'));

        act(() => result.current.close());

        expect(result.current.open).toBeNull();
    });

    it('refuses to work outside the provider', () => {
        expect(() => renderHook(() => useDrawers())).toThrow(/DrawerProvider/);
    });
});
