import type { NavLink } from '@/lib/navigation';

/** The admin side bar (picture 08). */
export const adminLinks: NavLink[] = [
    { label: 'Overview', href: '/admin' },
    { label: 'Orders', href: '/admin/orders' },
    { label: 'Products', href: '/admin/products' },
    { label: 'Categories', href: '/admin/categories' },
    { label: 'Collections', href: '/admin/collections' },
    { label: 'Inventory', href: '/admin/inventory' },
    { label: 'Customers', href: '/admin/customers' },
    { label: 'Reports', href: '/admin/reports' },
    { label: 'Messages', href: '/admin/messages' },
    { label: 'Settings', href: '/admin/settings' },
];
