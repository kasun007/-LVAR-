export const MAIN_CONTENT_ID = 'content';

/** The first focusable element on every page (DESIGN section 10). */
export function SkipLink() {
    return (
        <a
            href={`#${MAIN_CONTENT_ID}`}
            className="sr-only z-50 bg-black px-s4 py-s3 text-ui text-on-dark focus:not-sr-only focus:fixed focus:top-s2 focus:left-s2"
        >
            Skip to content
        </a>
    );
}
