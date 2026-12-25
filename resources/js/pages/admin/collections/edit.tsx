import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp, X } from 'lucide-react';

import { PageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Field, SelectField } from '@/components/ui/field';
import { IconButton } from '@/components/ui/icon-button';

type CollectionForm = {
    id: number;
    name: string;
    story: string | null;
    heroUrl: string | null;
    isVisible: boolean;
    productIds: number[];
};

/** A collection's name, story, header picture and products in order (PAGE-2). */
export default function CollectionEdit({
    collection,
    products,
}: {
    collection: CollectionForm | null;
    products: { id: number; name: string }[];
}) {
    const form = useForm<{
        name: string;
        story: string;
        is_visible: boolean;
        product_ids: number[];
        hero: File | null;
    }>({
        name: collection?.name ?? '',
        story: collection?.story ?? '',
        is_visible: collection?.isVisible ?? true,
        product_ids: collection?.productIds ?? [],
        hero: null,
    });
    const name = (id: number) =>
        products.find((product) => product.id === id)?.name ?? `Product ${id}`;

    const move = (index: number, by: number) => {
        const ids = [...form.data.product_ids];
        const [moved] = ids.splice(index, 1);
        ids.splice(index + by, 0, moved!);
        form.setData('product_ids', ids);
    };

    return (
        <>
            <Head title={collection ? collection.name : 'Add collection'} />
            <Link
                href="/admin/collections"
                className="mb-s4 inline-block py-s2 text-small link-underline"
            >
                All collections
            </Link>
            <PageHeader
                title={collection ? collection.name : 'Add collection'}
            />
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(
                        collection
                            ? `/admin/collections/${collection.id}`
                            : '/admin/collections',
                        { forceFormData: true, preserveScroll: true },
                    );
                }}
                className="grid max-w-[760px] gap-s5"
            >
                <Field
                    label="Name"
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                    error={form.errors.name}
                />
                <label className="grid gap-s2 text-small">
                    Story
                    <textarea
                        rows={3}
                        value={form.data.story}
                        onChange={(event) =>
                            form.setData('story', event.target.value)
                        }
                        className="border border-edge bg-off-white p-s4 text-body"
                    />
                </label>
                <div className="grid gap-s3">
                    {collection?.heroUrl && (
                        <img
                            src={collection.heroUrl}
                            alt=""
                            className="aspect-[2/1] w-full max-w-[480px] object-cover"
                        />
                    )}
                    <label className="grid gap-s2 text-small">
                        Header picture (JPEG, wide, up to 10 MB)
                        <input
                            type="file"
                            accept="image/jpeg"
                            onChange={(event) =>
                                form.setData(
                                    'hero',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            className="file:mr-s3 file:h-control-sm file:border file:border-edge file:bg-off-white file:px-s4"
                        />
                        {form.errors.hero && (
                            <span className="text-danger">
                                {form.errors.hero}
                            </span>
                        )}
                    </label>
                </div>
                <label className="flex min-h-11 items-center gap-s3 text-small">
                    <input
                        type="checkbox"
                        className="size-[18px] accent-black"
                        checked={form.data.is_visible}
                        onChange={(event) =>
                            form.setData('is_visible', event.target.checked)
                        }
                    />
                    Visible in the store
                </label>

                <section className="grid gap-s3">
                    <h2 className="font-serif text-title-sm">
                        Products, in order
                    </h2>
                    <ol className="border-t border-hairline">
                        {form.data.product_ids.map((id, index) => (
                            <li
                                key={id}
                                className="flex items-center justify-between border-b border-hairline py-s1 text-small"
                            >
                                <span>{name(id)}</span>
                                <span className="flex">
                                    <IconButton
                                        icon={ArrowUp}
                                        label="Move up"
                                        disabled={index === 0}
                                        onClick={() => move(index, -1)}
                                        className="disabled:text-hairline"
                                    />
                                    <IconButton
                                        icon={ArrowDown}
                                        label="Move down"
                                        disabled={
                                            index ===
                                            form.data.product_ids.length - 1
                                        }
                                        onClick={() => move(index, 1)}
                                        className="disabled:text-hairline"
                                    />
                                    <IconButton
                                        icon={X}
                                        label={`Remove ${name(id)}`}
                                        onClick={() =>
                                            form.setData(
                                                'product_ids',
                                                form.data.product_ids.filter(
                                                    (item) => item !== id,
                                                ),
                                            )
                                        }
                                    />
                                </span>
                            </li>
                        ))}
                    </ol>
                    <SelectField
                        label="Add a product"
                        placeholder="Choose a product"
                        value=""
                        options={products
                            .filter(
                                (product) =>
                                    !form.data.product_ids.includes(product.id),
                            )
                            .map((product) => ({
                                value: product.id,
                                label: product.name,
                            }))}
                        onChange={(event) =>
                            event.target.value &&
                            form.setData('product_ids', [
                                ...form.data.product_ids,
                                Number(event.target.value),
                            ])
                        }
                    />
                </section>
                <Button
                    type="submit"
                    className="justify-self-start"
                    disabled={form.processing}
                >
                    {collection ? 'Save collection' : 'Create collection'}
                </Button>
            </form>
        </>
    );
}
