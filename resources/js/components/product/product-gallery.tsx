import { ZoomIn } from 'lucide-react';
import { useRef, useState } from 'react';

import { ProductImage } from '@/components/product/product-image';
import { IconButton } from '@/components/ui/icon-button';
import { Modal } from '@/components/ui/modal';
import { cn } from '@/lib/utils';
import type { Image } from '@/types';

type ProductGalleryProps = {
    images: Image[];
    name: string;
};

/**
 * PDP-1, PDP-2: a large first picture and the rest beneath on desktop, a
 * swipeable row on phones. Any picture opens a zoomed view that works with a
 * mouse (click to enlarge, scroll to move), touch (swipe to move) and the
 * keyboard (Enter to enlarge, arrow keys to move).
 */
export function ProductGallery({ images, name }: ProductGalleryProps) {
    const [zoomed, setZoomed] = useState<Image | null>(null);
    const [current, setCurrent] = useState(0);
    const track = useRef<HTMLDivElement>(null);

    if (images.length === 0) {
        return <div className="aspect-4/5 bg-beige" />;
    }

    return (
        <>
            {/* Phones: one picture at a time, swiped sideways. */}
            <div className="-mx-s4 md:hidden">
                <div
                    ref={track}
                    onScroll={(event) => {
                        const { scrollLeft, clientWidth } = event.currentTarget;
                        setCurrent(Math.round(scrollLeft / clientWidth));
                    }}
                    className="flex snap-x snap-mandatory [scrollbar-width:none] overflow-x-auto"
                >
                    {images.map((image, index) => (
                        <button
                            key={image.id}
                            type="button"
                            onClick={() => setZoomed(image)}
                            aria-label={`Zoom picture ${index + 1} of ${images.length}`}
                            className="w-full shrink-0 snap-start"
                        >
                            <ProductImage
                                image={image}
                                sizes="100vw"
                                priority={index === 0}
                                className="aspect-4/5 w-full"
                            />
                        </button>
                    ))}
                </div>
                <div aria-hidden="true" className="flex gap-1.5 px-s4 pt-s3">
                    {images.map((image, index) => (
                        <i
                            key={image.id}
                            className={cn(
                                'h-0.5 flex-1',
                                index === current ? 'bg-black' : 'bg-hairline',
                            )}
                        />
                    ))}
                </div>
            </div>

            {/* Desktop: the first picture large, the rest two to a row. */}
            <div className="hidden grid-cols-2 gap-s3 md:grid">
                {images.map((image, index) => (
                    <div
                        key={image.id}
                        className={cn('relative', index === 0 && 'col-span-2')}
                    >
                        <button
                            type="button"
                            onClick={() => setZoomed(image)}
                            aria-label={`Zoom ${image.alt || name}`}
                            className="block w-full cursor-zoom-in"
                        >
                            <ProductImage
                                image={image}
                                priority={index === 0}
                                sizes={
                                    index === 0
                                        ? '(min-width: 1081px) 55vw, 60vw'
                                        : '(min-width: 1081px) 28vw, 30vw'
                                }
                                className={cn(
                                    'w-full',
                                    index === 0 ? 'aspect-4/5' : 'aspect-3/4',
                                )}
                            />
                        </button>
                        {index === 0 && (
                            <IconButton
                                icon={ZoomIn}
                                label="Zoom picture"
                                onClick={() => setZoomed(image)}
                                className="absolute right-s3 bottom-s3 bg-off-white"
                            />
                        )}
                    </div>
                ))}
            </div>

            <Modal
                open={zoomed !== null}
                onOpenChange={(open) => !open && setZoomed(null)}
                title={`${name}, zoomed`}
                showTitle={false}
                closeLabel="Close zoom"
                className="h-[calc(100svh-32px)] max-w-none p-0"
            >
                {zoomed && <ZoomView image={zoomed} />}
            </Modal>
        </>
    );
}

function ZoomView({ image }: { image: Image }) {
    const [enlarged, setEnlarged] = useState(false);

    return (
        <div
            // Focusable so the arrow keys scroll it.
            tabIndex={0}
            role="region"
            aria-label="Zoomed picture. Press Enter to enlarge, then use the arrow keys to move."
            onKeyDown={(event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    setEnlarged((value) => !value);
                }
            }}
            className="size-full overflow-auto"
        >
            <img
                src={image.url}
                alt={image.alt}
                width={image.width}
                height={image.height}
                onClick={() => setEnlarged((value) => !value)}
                className={cn(
                    'mx-auto max-w-none',
                    enlarged
                        ? 'w-[200%] cursor-zoom-out md:w-auto md:min-w-full'
                        : 'h-full w-auto cursor-zoom-in object-contain',
                )}
            />
        </div>
    );
}
