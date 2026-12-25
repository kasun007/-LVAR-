import { Head, router, useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp } from 'lucide-react';
import { useState } from 'react';

import { PageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { IconButton } from '@/components/ui/icon-button';

type Category = {
    id: number;
    name: string;
    slug: string;
    isVisible: boolean;
    products: number;
};

/** ADM-3: categories added, renamed, ordered and hidden. */
export default function Categories({ categories }: { categories: Category[] }) {
    const add = useForm({ name: '', is_visible: true });

    const move = (index: number, by: number) => {
        const ids = categories.map((category) => category.id);
        const [moved] = ids.splice(index, 1);
        ids.splice(index + by, 0, moved!);
        router.put(
            '/admin/categories/order',
            { ids },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Categories" />
            <PageHeader title="Categories" />
            <p className="mb-s5 max-w-[60ch] text-small text-ink-muted">
                Categories are the filters on Clothing, in this order. Hidden
                categories disappear from the store, but their products stay.
            </p>
            <ul className="mb-s7 border-t border-hairline">
                {categories.map((category, index) => (
                    <CategoryRow
                        key={category.id}
                        category={category}
                        first={index === 0}
                        last={index === categories.length - 1}
                        onMove={(by) => move(index, by)}
                    />
                ))}
            </ul>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    add.post('/admin/categories', {
                        preserveScroll: true,
                        onSuccess: () => add.reset(),
                    });
                }}
                className="grid max-w-[560px] items-end gap-s4 md:grid-cols-[1fr_auto]"
            >
                <Field
                    label="New category"
                    value={add.data.name}
                    onChange={(event) =>
                        add.setData('name', event.target.value)
                    }
                    error={add.errors.name}
                />
                <Button
                    type="submit"
                    variant="secondary"
                    disabled={add.processing}
                >
                    Add category
                </Button>
            </form>
        </>
    );
}

function CategoryRow({
    category,
    first,
    last,
    onMove,
}: {
    category: Category;
    first: boolean;
    last: boolean;
    onMove: (by: number) => void;
}) {
    const [name, setName] = useState(category.name);

    const save = (data: { name: string; is_visible: boolean }) =>
        router.put(`/admin/categories/${category.id}`, data, {
            preserveScroll: true,
        });

    return (
        <li className="grid grid-cols-[auto_1fr_auto] items-center gap-s4 border-b border-hairline py-s3 md:grid-cols-[auto_1fr_auto_auto]">
            <div className="flex">
                <IconButton
                    icon={ArrowUp}
                    label={`Move ${category.name} up`}
                    disabled={first}
                    onClick={() => onMove(-1)}
                    className="disabled:text-hairline"
                />
                <IconButton
                    icon={ArrowDown}
                    label={`Move ${category.name} down`}
                    disabled={last}
                    onClick={() => onMove(1)}
                    className="disabled:text-hairline"
                />
            </div>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    save({ name, is_visible: category.isVisible });
                }}
                className="flex items-center gap-s3"
            >
                <label className="sr-only" htmlFor={`category-${category.id}`}>
                    Name of {category.name}
                </label>
                <input
                    id={`category-${category.id}`}
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    className="h-control-sm min-w-0 flex-1 border border-transparent px-s3 text-ui hover:border-edge focus:border-edge"
                />
                {name !== category.name && (
                    <Button type="submit" size="sm" variant="secondary">
                        Rename
                    </Button>
                )}
            </form>
            <span className="hidden text-small text-ink-muted md:inline">
                {category.products} products · /{category.slug}
            </span>
            <label className="flex min-h-11 items-center gap-s2 text-small">
                <input
                    type="checkbox"
                    className="size-[18px] accent-black"
                    checked={category.isVisible}
                    onChange={(event) =>
                        save({
                            name: category.name,
                            is_visible: event.target.checked,
                        })
                    }
                />
                Visible
            </label>
        </li>
    );
}
