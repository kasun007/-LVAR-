import { CampaignLink } from '@/components/home/campaign-link';

type CampaignHeroProps = {
    image: { url: string; alt: string } | null;
    eyebrow?: string;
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
    eyebrow,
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
                    className="absolute inset-0 size-full animate-fade object-cover object-[50%_30%]"
                />
            )}
            {/* A deep shade at the foot keeps the words readable on any photograph. */}
            <div
                aria-hidden="true"
                className="absolute inset-0 bg-linear-to-t from-black/80 via-black/45 via-50% to-black/30"
            />
            <div className="relative grid justify-items-center px-s4 pt-40 pb-s7 text-center md:pb-s8">
                {eyebrow && (
                    <p className="mb-s5 text-caps text-on-dark uppercase">
                        {eyebrow}
                    </p>
                )}
                <h1 className="max-w-[18ch] font-serif text-campaign uppercase md:max-w-none">
                    {title}
                </h1>
                <span
                    aria-hidden="true"
                    className="my-s4 block h-s5 w-px bg-on-dark/60"
                />
                <p className="max-w-[46ch] text-body text-on-dark">
                    {subtitle}
                </p>
                <div className="mt-s5 flex flex-wrap justify-center gap-x-s6 gap-y-s2">
                    {links.map((link) => (
                        <CampaignLink key={link.label} href={link.href}>
                            {link.label}
                        </CampaignLink>
                    ))}
                </div>
            </div>
        </section>
    );
}
