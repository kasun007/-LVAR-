import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useRef, useState } from 'react';

import { PageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Field, SelectField } from '@/components/ui/field';
import { IconButton } from '@/components/ui/icon-button';
import type { Option } from '@/types';

type ImageRow = {
    id: number;
    url: string;
    view: string;
    colourId: number | null;
    alt: string;
};
type StockRow = {
    colourId: number;
    colour: string;
    hex: string;
    variants: { id: number; size: string; stock: number; sku: string }[];
};

type Product = {
    id: number;
    name: string;
    slug: string;
    url: string;
    category_id: number;
    description: string;
    information: string;
    fabric: string;
    care: string;
    price_lkr: number;
    label: string;
    status: string;
    is_featured: boolean;
    collection_ids: number[];
    images: ImageRow[];
    stock: StockRow[];
};

type EditProps = {
    product: Product | null;
    categories: { id: number; name: string }[];
    collections: { id: number; name: string }[];
    colours: { id: number; name: string; hex: string }[];
    statuses: Option[];
    labels: Option[];
    sizes: string[];
    views: string[];
};

function TextArea({
    label,
    value,
    onChange,
    error,
    rows = 3,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
    rows?: number;
}) {
    return (
        <label className="grid gap-s2 text-small">
            {label}
            <textarea
                value={value}
                rows={rows}
                onChange={(event) => onChange(event.target.value)}
                aria-invalid={error ? true : undefined}
                className="border border-edge bg-off-white p-s4 text-body hover:border-black aria-invalid:border-danger"
            />
            {error && <span className="text-danger">{error}</span>}
        </label>
    );
}

/** ADM-1, ADM-2, ADM-4, ADM-5: edit a product, its images and its stock (picture 09). */
export default function ProductEdit({
    product,
    categories,
    collections,
    colours,
    statuses,
    labels,
    sizes,
    views,
}: EditProps) {
    const form = useForm({
        name: product?.name ?? '',
        category_id: String(product?.category_id ?? categories[0]?.id ?? ''),
        description: product?.description ?? '',
        information: product?.information ?? '',
        fabric: product?.fabric ?? '',
        care: product?.care ?? '',
        price_lkr: String(product?.price_lkr ?? ''),
        label: product?.label ?? '',
        status: product?.status ?? 'draft',
        is_featured: product?.is_featured ?? false,
        collection_ids: product?.collection_ids ?? [],
    });

    const save = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            price_lkr: Number(String(data.price_lkr).replace(/[,\s]/g, '')),
        }));

        if (product) {
            form.put(`/admin/products/${product.id}`, { preserveScroll: true });
        } else {
            form.post('/admin/products');
        }
    };

    return (
        <>
            <Head title={product ? product.name : 'Add product'} />
            <Link
                href="/admin/products"
                className="mb-s4 inline-block py-s2 text-small link-underline"
            >
                All products
            </Link>
            <PageHeader
                title={product ? product.name : 'Add product'}
                actions={
                    product && (
                        <Button asChild size="sm" variant="secondary">
                            <a
                                href={product.url}
                                target="_blank"
                                rel="noreferrer"
                            >
                                View in store
                            </a>
                        </Button>
                    )
                }
            />

            <form
                onSubmit={save}
                className="grid items-start gap-s7 lg:grid-cols-[minmax(0,1fr)_300px]"
            >
                <section className="grid gap-s5">
                    <h2 className="font-serif text-title-sm">Details</h2>
                    <Field
                        label="Product name"
                        value={form.data.name}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                        error={form.errors.name}
                    />
                    <TextArea
                        label="Description"
                        value={form.data.description}
                        onChange={(value) => form.setData('description', value)}
                        error={form.errors.description}
                    />
                    <TextArea
                        label="Product information"
                        value={form.data.information}
                        onChange={(value) => form.setData('information', value)}
                        error={form.errors.information}
                        rows={2}
                    />
                    <div className="grid gap-s4 md:grid-cols-2">
                        <Field
                            label="Fabric and material"
                            value={form.data.fabric}
                            onChange={(event) =>
                                form.setData('fabric', event.target.value)
                            }
                            error={form.errors.fabric}
                        />
                        <Field
                            label="Care"
                            value={form.data.care}
                            onChange={(event) =>
                                form.setData('care', event.target.value)
                            }
                            error={form.errors.care}
                        />
                    </div>
                </section>
                <aside className="grid gap-s5">
                    <SelectField
                        label="Visibility"
                        placeholder="Choose"
                        value={form.data.status}
                        options={statuses}
                        onChange={(event) =>
                            form.setData('status', event.target.value)
                        }
                        error={form.errors.status}
                    />
                    <Field
                        label="Price (LKR)"
                        inputMode="numeric"
                        value={form.data.price_lkr}
                        onChange={(event) =>
                            form.setData('price_lkr', event.target.value)
                        }
                        error={form.errors.price_lkr}
                        hint="Past orders keep the price that was paid."
                    />
                    <SelectField
                        label="Category"
                        placeholder="Choose a category"
                        value={form.data.category_id}
                        options={categories.map((category) => ({
                            value: category.id,
                            label: category.name,
                        }))}
                        onChange={(event) =>
                            form.setData('category_id', event.target.value)
                        }
                        error={form.errors.category_id}
                    />
                    <SelectField
                        label="Label"
                        placeholder="None"
                        value={form.data.label}
                        options={labels}
                        onChange={(event) =>
                            form.setData('label', event.target.value)
                        }
                    />
                    <fieldset className="grid gap-s1">
                        <legend className="pb-s2 text-small">
                            Collections
                        </legend>
                        {collections.map((collection) => (
                            <label
                                key={collection.id}
                                className="flex min-h-11 items-center gap-s3 text-small"
                            >
                                <input
                                    type="checkbox"
                                    className="size-[18px] accent-black"
                                    checked={form.data.collection_ids.includes(
                                        collection.id,
                                    )}
                                    onChange={(event) =>
                                        form.setData(
                                            'collection_ids',
                                            event.target.checked
                                                ? [
                                                      ...form.data
                                                          .collection_ids,
                                                      collection.id,
                                                  ]
                                                : form.data.collection_ids.filter(
                                                      (id) =>
                                                          id !== collection.id,
                                                  ),
                                        )
                                    }
                                />
                                {collection.name}
                            </label>
                        ))}
                    </fieldset>
                    <label className="flex min-h-11 items-center gap-s3 text-small">
                        <input
                            type="checkbox"
                            className="size-[18px] accent-black"
                            checked={form.data.is_featured}
                            onChange={(event) =>
                                form.setData(
                                    'is_featured',
                                    event.target.checked,
                                )
                            }
                        />
                        Feature first in the store
                    </label>
                    <Button type="submit" disabled={form.processing}>
                        {product ? 'Save changes' : 'Create product'}
                    </Button>
                </aside>
            </form>

            {product && (
                <>
                    <Images
                        product={product}
                        colours={product.stock.map((row) => ({
                            id: row.colourId,
                            name: row.colour,
                        }))}
                        views={views}
                    />
                    <Stock product={product} colours={colours} sizes={sizes} />
                    <section className="mt-s7 border-t border-hairline pt-s5">
                        <Button
                            size="sm"
                            variant="secondary"
                            onClick={() => {
                                // ADM-1: delete asks first.
                                if (
                                    window.confirm(
                                        `Delete ${product.name}? If it has been sold, it will be archived instead so past orders keep it.`,
                                    )
                                ) {
                                    router.delete(
                                        `/admin/products/${product.id}`,
                                    );
                                }
                            }}
                        >
                            Delete product
                        </Button>
                    </section>
                </>
            )}
        </>
    );
}

/** ADM-2: several images per product, ordered and marked front, back or detail. */
function Images({
    product,
    colours,
    views,
}: {
    product: Product;
    colours: { id: number; name: string }[];
    views: string[];
}) {
    const upload = useForm<{ images: File[]; view: string; colour_id: string }>(
        { images: [], view: 'front', colour_id: '' },
    );
    const input = useRef<HTMLInputElement>(null);
    const ids = product.images.map((image) => image.id);

    const move = (index: number, by: number) => {
        const next = [...ids];
        const [moved] = next.splice(index, 1);
        next.splice(index + by, 0, moved!);
        router.put(
            `/admin/products/${product.id}/images/order`,
            { ids: next },
            { preserveScroll: true },
        );
    };

    return (
        <section className="mt-s7 grid gap-s5">
            <h2 className="font-serif text-title-sm">Images</h2>
            <ul className="grid grid-cols-2 gap-s4 md:grid-cols-4">
                {product.images.map((image, index) => (
                    <li key={image.id} className="grid gap-s2">
                        <img
                            src={image.url}
                            alt={image.alt}
                            className="aspect-3/4 w-full bg-beige object-cover"
                        />
                        <div className="grid grid-cols-2 gap-s2">
                            <select
                                aria-label="View"
                                value={image.view}
                                onChange={(event) =>
                                    router.put(
                                        `/admin/products/${product.id}/images/${image.id}`,
                                        {
                                            view: event.target.value,
                                            colour_id: image.colourId,
                                            alt: image.alt,
                                        },
                                        { preserveScroll: true },
                                    )
                                }
                                className="h-control-sm border border-edge bg-off-white px-s2 text-small"
                            >
                                {views.map((view) => (
                                    <option key={view} value={view}>
                                        {view[0]!.toUpperCase() + view.slice(1)}
                                    </option>
                                ))}
                            </select>
                            <select
                                aria-label="Colour"
                                value={image.colourId ?? ''}
                                onChange={(event) =>
                                    router.put(
                                        `/admin/products/${product.id}/images/${image.id}`,
                                        {
                                            view: image.view,
                                            colour_id:
                                                event.target.value || null,
                                            alt: image.alt,
                                        },
                                        { preserveScroll: true },
                                    )
                                }
                                className="h-control-sm border border-edge bg-off-white px-s2 text-small"
                            >
                                <option value="">All colours</option>
                                {colours.map((colour) => (
                                    <option key={colour.id} value={colour.id}>
                                        {colour.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="flex justify-between">
                            <div className="flex">
                                <IconButton
                                    icon={ArrowUp}
                                    label="Move earlier"
                                    disabled={index === 0}
                                    onClick={() => move(index, -1)}
                                    className="disabled:text-hairline"
                                />
                                <IconButton
                                    icon={ArrowDown}
                                    label="Move later"
                                    disabled={index === ids.length - 1}
                                    onClick={() => move(index, 1)}
                                    className="disabled:text-hairline"
                                />
                            </div>
                            <IconButton
                                icon={Trash2}
                                label="Remove image"
                                onClick={() =>
                                    window.confirm('Remove this image?') &&
                                    router.delete(
                                        `/admin/products/${product.id}/images/${image.id}`,
                                        { preserveScroll: true },
                                    )
                                }
                            />
                        </div>
                    </li>
                ))}
                <li>
                    <button
                        type="button"
                        onClick={() => input.current?.click()}
                        className="grid aspect-3/4 w-full place-content-center justify-items-center gap-s2 border border-dashed border-edge text-small hover:border-black"
                    >
                        <Plus aria-hidden="true" className="size-5" />
                        Upload images
                    </button>
                </li>
            </ul>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    upload.post(`/admin/products/${product.id}/images`, {
                        preserveScroll: true,
                        forceFormData: true,
                        onSuccess: () => upload.reset('images'),
                    });
                }}
                className="grid items-end gap-s4 md:grid-cols-[2fr_1fr_1fr_auto]"
            >
                <label className="grid gap-s2 text-small">
                    Images (JPEG, PNG or WebP, up to 10 MB each)
                    <input
                        ref={input}
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        onChange={(event) =>
                            upload.setData(
                                'images',
                                Array.from(event.target.files ?? []),
                            )
                        }
                        className="text-small file:mr-s3 file:h-control-sm file:border file:border-edge file:bg-off-white file:px-s4"
                    />
                    {Object.entries(upload.errors).map(([key, message]) => (
                        <span key={key} className="text-danger">
                            {message}
                        </span>
                    ))}
                </label>
                <SelectField
                    label="Mark as"
                    placeholder="Choose"
                    value={upload.data.view}
                    options={views.map((view) => ({
                        value: view,
                        label: view[0]!.toUpperCase() + view.slice(1),
                    }))}
                    onChange={(event) =>
                        upload.setData('view', event.target.value)
                    }
                />
                <SelectField
                    label="Colour"
                    placeholder="All colours"
                    value={upload.data.colour_id}
                    options={colours.map((colour) => ({
                        value: colour.id,
                        label: colour.name,
                    }))}
                    onChange={(event) =>
                        upload.setData('colour_id', event.target.value)
                    }
                />
                <Button
                    type="submit"
                    variant="secondary"
                    disabled={
                        upload.processing || upload.data.images.length === 0
                    }
                >
                    {upload.processing ? 'Uploading…' : 'Upload'}
                </Button>
            </form>
        </section>
    );
}

/** ADM-4, ADM-6: each colour and size pair is its own stock item. */
function Stock({
    product,
    colours,
    sizes,
}: {
    product: Product;
    colours: { id: number; name: string; hex: string }[];
    sizes: string[];
}) {
    const initial = Object.fromEntries(
        product.stock.flatMap((row) =>
            row.variants.map((variant) => [variant.id, String(variant.stock)]),
        ),
    );
    const stock = useForm<{ stock: Record<string, string> }>({
        stock: initial,
    });
    const colour = useForm({
        colour_id: '',
        name: '',
        hex: '#1f1d1c',
        sizes: sizes.filter((size) => size !== 'One size'),
    });
    const [newColour, setNewColour] = useState(false);
    const allSizes = Array.from(
        new Set(
            product.stock.flatMap((row) =>
                row.variants.map((variant) => variant.size),
            ),
        ),
    );

    return (
        <section className="mt-s7 grid gap-s5">
            <h2 className="font-serif text-title-sm">
                Stock by colour and size
            </h2>
            {product.stock.length === 0 ? (
                <p className="text-small text-ink-muted">
                    Add a colour to start setting stock.
                </p>
            ) : (
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        stock.put(`/admin/products/${product.id}/stock`, {
                            preserveScroll: true,
                        });
                    }}
                    className="grid gap-s4"
                >
                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse text-small">
                            <caption className="sr-only">
                                Stock for each colour and size
                            </caption>
                            <thead>
                                <tr>
                                    <th
                                        scope="col"
                                        className="border-b border-hairline py-s3 pr-s2 text-left font-normal"
                                    >
                                        Colour
                                    </th>
                                    {allSizes.map((size) => (
                                        <th
                                            key={size}
                                            scope="col"
                                            className="border-b border-hairline py-s3 pr-s2 text-left font-normal"
                                        >
                                            {size}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {product.stock.map((row) => (
                                    <tr key={row.colourId}>
                                        <th
                                            scope="row"
                                            className="border-b border-hairline py-s2 pr-s2 text-left font-normal whitespace-nowrap"
                                        >
                                            <span
                                                aria-hidden="true"
                                                className="mr-s2 inline-block size-3.5 rounded-full align-[-2px] shadow-[inset_0_0_0_1px_var(--color-edge)]"
                                                style={{
                                                    backgroundColor: row.hex,
                                                }}
                                            />
                                            {row.colour}
                                        </th>
                                        {allSizes.map((size) => {
                                            const variant = row.variants.find(
                                                (item) => item.size === size,
                                            );

                                            return (
                                                <td
                                                    key={size}
                                                    className="border-b border-hairline py-s2 pr-s2"
                                                >
                                                    {variant ? (
                                                        <input
                                                            aria-label={`${row.colour}, size ${size}`}
                                                            inputMode="numeric"
                                                            value={
                                                                stock.data
                                                                    .stock[
                                                                    variant.id
                                                                ] ?? ''
                                                            }
                                                            onChange={(event) =>
                                                                stock.setData(
                                                                    'stock',
                                                                    {
                                                                        ...stock
                                                                            .data
                                                                            .stock,
                                                                        [variant.id]:
                                                                            event
                                                                                .target
                                                                                .value,
                                                                    },
                                                                )
                                                            }
                                                            className="h-control-sm w-full min-w-16 border border-edge bg-off-white text-center tabular-nums"
                                                        />
                                                    ) : (
                                                        <span className="text-ink-muted">
                                                            –
                                                        </span>
                                                    )}
                                                </td>
                                            );
                                        })}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {Object.keys(stock.errors).length > 0 && (
                        <p className="text-small text-danger">
                            Enter stock as a whole number of 0 or more.
                        </p>
                    )}
                    <Button
                        type="submit"
                        size="sm"
                        variant="secondary"
                        className="justify-self-start"
                        disabled={stock.processing}
                    >
                        Save stock
                    </Button>
                </form>
            )}

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    colour.transform((data) =>
                        newColour
                            ? { ...data, colour_id: '' }
                            : { ...data, name: '', hex: '' },
                    );
                    colour.post(`/admin/products/${product.id}/colours`, {
                        preserveScroll: true,
                        onSuccess: () => colour.reset(),
                    });
                }}
                className="grid gap-s4 bg-ivory p-s5"
            >
                <h3 className="text-ui">Add a colour</h3>
                <div className="flex gap-s5 text-small">
                    <label className="flex min-h-11 items-center gap-s2">
                        <input
                            type="radio"
                            checked={!newColour}
                            onChange={() => setNewColour(false)}
                            className="accent-black"
                        />
                        An existing colour
                    </label>
                    <label className="flex min-h-11 items-center gap-s2">
                        <input
                            type="radio"
                            checked={newColour}
                            onChange={() => setNewColour(true)}
                            className="accent-black"
                        />
                        A new colour
                    </label>
                </div>
                {newColour ? (
                    <div className="grid gap-s4 md:grid-cols-2">
                        <Field
                            label="Colour name"
                            value={colour.data.name}
                            onChange={(event) =>
                                colour.setData('name', event.target.value)
                            }
                            error={colour.errors.name}
                        />
                        <Field
                            label="Swatch"
                            type="color"
                            value={colour.data.hex}
                            onChange={(event) =>
                                colour.setData('hex', event.target.value)
                            }
                            error={colour.errors.hex}
                            className="[&_input]:p-s1"
                        />
                    </div>
                ) : (
                    <SelectField
                        label="Colour"
                        placeholder="Choose a colour"
                        value={colour.data.colour_id}
                        options={colours.map((item) => ({
                            value: item.id,
                            label: item.name,
                        }))}
                        onChange={(event) =>
                            colour.setData('colour_id', event.target.value)
                        }
                        error={colour.errors.colour_id}
                    />
                )}
                <fieldset>
                    <legend className="pb-s2 text-small">Sizes</legend>
                    <div className="flex flex-wrap gap-x-s5">
                        {sizes.map((size) => (
                            <label
                                key={size}
                                className="flex min-h-11 items-center gap-s2 text-small"
                            >
                                <input
                                    type="checkbox"
                                    className="size-[18px] accent-black"
                                    checked={colour.data.sizes.includes(size)}
                                    onChange={(event) =>
                                        colour.setData(
                                            'sizes',
                                            event.target.checked
                                                ? [...colour.data.sizes, size]
                                                : colour.data.sizes.filter(
                                                      (item) => item !== size,
                                                  ),
                                        )
                                    }
                                />
                                {size}
                            </label>
                        ))}
                    </div>
                    {colour.errors.sizes && (
                        <p className="text-small text-danger">
                            {colour.errors.sizes}
                        </p>
                    )}
                </fieldset>
                <Button
                    type="submit"
                    size="sm"
                    variant="secondary"
                    className="justify-self-start"
                    disabled={colour.processing}
                >
                    Add colour
                </Button>
            </form>
        </section>
    );
}
