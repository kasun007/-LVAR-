import { Link } from '@inertiajs/react';

type CampaignHeroProps = {
    image: { url: string; alt: string } | null;
    title: string;
    subtitle: string;
    links: { label: string; href: string }[];
};

/**
 * HOME-1 to HOME-3: a photograph filling the first screen, the headline as
 * real text over it, and two underlined links. The header sits over the top
 * of it, so it starts under the header.
 */
export function CampaignHero({
    image,
    title,
    subtitle,
    links,
}: CampaignHeroProps) {
    return (
        <section className="relative -mt-[60px] grid min-h-[calc(100svh-40px)] items-end overflow-hidden bg-charcoal text-on-dark md:-mt-header">
            {image && (
                <img
                    src={image.url}
                    alt={image.alt}
                    fetchPriority="high"
                    className="absolute inset-0 size-full object-cover"
                />
            )}
            {/* A soft shade keeps the words readable on any photograph. */}
            <div
                aria-hidden="true"
                className="absolute inset-0 bg-linear-to-t from-black/55 via-black/15 to-black/25"
            />
            <div className="relative grid justify-items-center gap-s4 px-s4 pt-40 pb-s7 text-center">
                <h1 className="font-serif text-campaign uppercase">{title}</h1>
                <p className="max-w-[46ch] text-body">{subtitle}</p>
                <div className="mt-s2 flex flex-wrap justify-center gap-x-s6 gap-y-s2">
                    {links.map((link) => (
                        <Link
                            key={link.label}
                            href={link.href}
                            className="inline-flex h-control-sm items-center bg-[linear-gradient(currentColor,currentColor)] bg-size-[100%_1px] bg-position-[50%_calc(100%-6px)] bg-no-repeat px-s2 text-caps text-on-dark uppercase transition-[background-size] duration-300 hover:bg-size-[calc(100%-28px)_1px] focus-visible:outline-on-dark"
                        >
                            {link.label}
                        </Link>
                    ))}
                </div>
            </div>
        </section>
    );
}
