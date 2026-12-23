/** Props every page receives from HandleInertiaRequests::share(). */
export type Announcement = {
    text: string;
    href: string | null;
};

export type StoreProps = {
    name: string;
};

export type BagSummary = {
    count: number;
};
