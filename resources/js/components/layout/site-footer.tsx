import { Link } from '@inertiajs/react';

import { footerColumns } from '@/lib/navigation';

export function SiteFooter({ brand }: { brand: string }) {
    return (
        <footer className="bg-black text-on-dark">
            <div className="mx-auto grid max-w-container grid-cols-2 gap-s6 px-s4 py-s6 md:grid-cols-[2fr_1fr_1fr_1fr] md:px-s6 md:py-s7">
                <p className="col-span-2 font-serif text-display-lg md:col-span-1">
                    {brand}
                </p>
                {footerColumns.map((column) => (
                    <nav
                        key={column.heading}
                        aria-labelledby={`footer-${column.heading}`}
                    >
                        <h2
                            id={`footer-${column.heading}`}
                            className="pb-s3 text-small text-on-dark-muted"
                        >
                            {column.heading}
                        </h2>
                        <ul className="text-ui">
                            {column.links.map((link) => (
                                <li key={link.label} className="min-h-10">
                                    <Link
                                        href={link.href}
                                        className="inline-block link-draw py-s2 focus-visible:outline-on-dark"
                                    >
                                        {link.label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </nav>
                ))}
            </div>
        </footer>
    );
}
