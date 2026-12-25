import { Head, useForm } from '@inertiajs/react';

import { PageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';

type Image = { url: string | null; alt: string };

/** NAV-6 and HOME-1: the announcement bar and the home page pictures. */
export default function Settings({
    announcement,
    images,
}: {
    announcement: { text: string; href: string; visible: boolean };
    images: Record<'home_hero' | 'home_story', Image>;
}) {
    const bar = useForm(announcement);

    return (
        <>
            <Head title="Settings" />
            <PageHeader title="Settings" />
            <section className="mb-s7 grid max-w-[640px] gap-s4">
                <h2 className="font-serif text-title-sm">Announcement bar</h2>
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        bar.put('/admin/settings/announcement', {
                            preserveScroll: true,
                        });
                    }}
                    className="grid gap-s4"
                >
                    <Field
                        label="Text"
                        value={bar.data.text}
                        onChange={(event) =>
                            bar.setData('text', event.target.value)
                        }
                        error={bar.errors.text}
                        hint="One short line, such as Discover the new collection."
                    />
                    <Field
                        label="Link"
                        optional
                        value={bar.data.href}
                        onChange={(event) =>
                            bar.setData('href', event.target.value)
                        }
                        error={bar.errors.href}
                        placeholder="/collections"
                    />
                    <label className="flex min-h-11 items-center gap-s3 text-small">
                        <input
                            type="checkbox"
                            className="size-[18px] accent-black"
                            checked={bar.data.visible}
                            onChange={(event) =>
                                bar.setData('visible', event.target.checked)
                            }
                        />
                        Show the announcement bar
                    </label>
                    <Button
                        type="submit"
                        variant="secondary"
                        className="justify-self-start"
                        disabled={bar.processing}
                    >
                        Save announcement
                    </Button>
                </form>
            </section>
            <div className="grid gap-s7 lg:grid-cols-2">
                <HomeImage
                    keyName="home_hero"
                    title="Home campaign picture"
                    hint="Full screen, behind the headline. Wide, and at least 2400px across."
                    image={images.home_hero}
                />
                <HomeImage
                    keyName="home_story"
                    title="Brand story picture"
                    hint="Square, beside the brand story."
                    image={images.home_story}
                />
            </div>
        </>
    );
}

function HomeImage({
    keyName,
    title,
    hint,
    image,
}: {
    keyName: string;
    title: string;
    hint: string;
    image: Image;
}) {
    const form = useForm<{ key: string; image: File | null; alt: string }>({
        key: keyName,
        image: null,
        alt: image.alt,
    });

    return (
        <section className="grid content-start gap-s4">
            <h2 className="font-serif text-title-sm">{title}</h2>
            {image.url ? (
                <img
                    src={image.url}
                    alt={image.alt}
                    className="aspect-[3/2] w-full object-cover"
                />
            ) : (
                <span className="aspect-[3/2] bg-sand" />
            )}
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post('/admin/settings/home-image', {
                        forceFormData: true,
                        preserveScroll: true,
                        onSuccess: () => form.reset('image'),
                    });
                }}
                className="grid gap-s4"
            >
                <label className="grid gap-s2 text-small">
                    New picture (JPEG, PNG or WebP, up to 10 MB)
                    <input
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        onChange={(event) =>
                            form.setData(
                                'image',
                                event.target.files?.[0] ?? null,
                            )
                        }
                        className="file:mr-s3 file:h-control-sm file:border file:border-edge file:bg-off-white file:px-s4"
                    />
                    <span className="text-ink-muted">{hint}</span>
                    {form.errors.image && (
                        <span className="text-danger">{form.errors.image}</span>
                    )}
                </label>
                <Field
                    label="Describe the picture"
                    value={form.data.alt}
                    onChange={(event) =>
                        form.setData('alt', event.target.value)
                    }
                    error={form.errors.alt}
                    hint="Read out to people who cannot see it."
                />
                <Button
                    type="submit"
                    variant="secondary"
                    className="justify-self-start"
                    disabled={form.processing}
                >
                    Save picture
                </Button>
            </form>
        </section>
    );
}
