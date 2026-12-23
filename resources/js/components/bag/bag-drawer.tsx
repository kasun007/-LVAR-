import { EmptyState } from '@/components/ui/empty-state';
import { Panel } from '@/components/ui/panel';
import products from '@/routes/products';

type BagDrawerProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    count: number;
};

/*
 * The bag slides in from the right (BAG-1) and fills the screen on phones.
 * Phase 0 draws the shell and the empty state; phase 5 adds the lines,
 * totals and checkout button.
 */
export function BagDrawer({ open, onOpenChange, count }: BagDrawerProps) {
    return (
        <Panel
            open={open}
            onOpenChange={onOpenChange}
            side="right"
            title={count > 0 ? `Your bag (${count})` : 'Your bag'}
            closeLabel="Close bag"
        >
            <div className="my-auto">
                <EmptyState
                    kind="bag"
                    action={{
                        label: 'Shop new arrivals',
                        href: products.newArrivals.url(),
                    }}
                    onNavigate={() => onOpenChange(false)}
                />
            </div>
        </Panel>
    );
}
