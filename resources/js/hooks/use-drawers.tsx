import {
    createContext,
    useCallback,
    useContext,
    useMemo,
    useState,
} from 'react';
import type { ReactNode } from 'react';

/*
 * The one piece of shared client state the design allows (DESIGN section 3):
 * which overlay is open. Only one can be open at a time.
 */
export type Drawer = 'bag' | 'search' | 'menu';

type DrawerState = {
    open: Drawer | null;
    show: (drawer: Drawer) => void;
    close: () => void;
    setOpen: (drawer: Drawer, isOpen: boolean) => void;
};

const DrawerContext = createContext<DrawerState | null>(null);

export function DrawerProvider({ children }: { children: ReactNode }) {
    const [open, setCurrent] = useState<Drawer | null>(null);

    const show = useCallback((drawer: Drawer) => setCurrent(drawer), []);
    const close = useCallback(() => setCurrent(null), []);
    const setOpen = useCallback(
        (drawer: Drawer, isOpen: boolean) =>
            setCurrent((current) => {
                if (isOpen) {
                    return drawer;
                }

                return current === drawer ? null : current;
            }),
        [],
    );

    const value = useMemo(
        () => ({ open, show, close, setOpen }),
        [open, show, close, setOpen],
    );

    return (
        <DrawerContext.Provider value={value}>
            {children}
        </DrawerContext.Provider>
    );
}

export function useDrawers(): DrawerState {
    const context = useContext(DrawerContext);

    if (context === null) {
        throw new Error('useDrawers must be used inside <DrawerProvider>.');
    }

    return context;
}
