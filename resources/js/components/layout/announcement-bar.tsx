import { Link } from '@inertiajs/react';

import type { Announcement } from '@/types';

/** One line above the header, set by an admin (NAV-6). */
export function AnnouncementBar({
    announcement,
}: {
    announcement: Announcement;
}) {
    return (
        <div className="bg-black px-s4 py-[11px] text-center text-caps text-on-dark uppercase">
            {announcement.href ? (
                <Link
                    href={announcement.href}
                    className="py-[11px] underline decoration-1 underline-offset-4 focus-visible:outline-on-dark"
                >
                    {announcement.text}
                </Link>
            ) : (
                <p>{announcement.text}</p>
            )}
        </div>
    );
}
