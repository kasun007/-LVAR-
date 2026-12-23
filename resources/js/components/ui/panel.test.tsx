import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { describe, expect, it } from 'vite-plus/test';

import { Panel } from '@/components/ui/panel';

function Harness() {
    const [open, setOpen] = useState(false);

    return (
        <>
            <button type="button" onClick={() => setOpen(true)}>
                Open
            </button>
            <Panel
                open={open}
                onOpenChange={setOpen}
                side="right"
                title="Your bag"
                closeLabel="Close bag"
            >
                <a href="/clothing">Inside link</a>
            </Panel>
        </>
    );
}

describe('Panel', () => {
    it('opens as a named dialog', async () => {
        const user = userEvent.setup();
        render(<Harness />);

        await user.click(screen.getByRole('button', { name: 'Open' }));

        expect(screen.getByRole('dialog', { name: 'Your bag' })).toBeInTheDocument();
    });

    it('keeps focus inside while open', async () => {
        const user = userEvent.setup();
        render(<Harness />);
        await user.click(screen.getByRole('button', { name: 'Open' }));

        await user.tab();
        await user.tab();
        await user.tab();

        expect(screen.getByRole('dialog')).toContainElement(
            document.activeElement as HTMLElement,
        );
    });

    it('closes with Escape and returns focus to the opener', async () => {
        const user = userEvent.setup();
        render(<Harness />);
        const opener = screen.getByRole('button', { name: 'Open' });
        await user.click(opener);

        await user.keyboard('{Escape}');

        expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
        // Radix hands focus back on the next tick.
        await waitFor(() => expect(opener).toHaveFocus());
    });
});
