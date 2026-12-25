import { Form, Head, Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import DeleteBrandDialog from '@/components/delete-brand-dialog';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { create, edit, index, show } from '@/routes/brands';
import type { Brand, Paginated } from '@/types';

type Props = {
    brands: Paginated<Brand>;
    search: string;
    perPage: number;
    perPageOptions: number[];
};

function PageButton({ url, label }: { url: string | null; label: string }) {
    if (!url) {
        return (
            <Button variant="outline" size="sm" disabled>
                {label}
            </Button>
        );
    }

    return (
        <Button variant="outline" size="sm" asChild>
            <Link href={url} preserveScroll>
                {label}
            </Link>
        </Button>
    );
}

export default function BrandsIndex({
    brands,
    search,
    perPage,
    perPageOptions,
}: Props) {
    function changePerPage(value: string) {
        // No `page` in the query, so the list starts over at page 1.
        router.get(
            index.url({
                query: { per_page: value, search: search || undefined },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    return (
        <>
            <Head title="Brands" />

            <div className="flex max-w-3xl flex-col gap-4 px-4 py-6">
                <div className="flex items-start justify-between gap-4">
                    <Heading title="Brands" description="Manage your brands" />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus data-icon="inline-start" />
                            New brand
                        </Link>
                    </Button>
                </div>

                <Form
                    {...index.form()}
                    key={search}
                    options={{ preserveState: true, replace: true }}
                    className="flex max-w-sm gap-2"
                >
                    <input type="hidden" name="per_page" value={perPage} />
                    <Input
                        type="search"
                        name="search"
                        defaultValue={search}
                        placeholder="Search brands"
                        aria-label="Search brands"
                    />
                    <Button type="submit" variant="secondary">
                        Search
                    </Button>
                </Form>

                <div className="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Name</TableHead>
                                <TableHead>Created</TableHead>
                                <TableHead className="text-center">
                                    Actions
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {brands.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={3}
                                        className="text-center text-muted-foreground"
                                    >
                                        {search
                                            ? `No brands match "${search}".`
                                            : 'No brands yet.'}
                                    </TableCell>
                                </TableRow>
                            )}
                            {brands.data.map((brand) => (
                                <TableRow key={brand.id}>
                                    <TableCell className="font-medium">
                                        {brand.name}
                                    </TableCell>
                                    <TableCell>
                                        {new Date(
                                            brand.created_at,
                                        ).toLocaleDateString('en-GB', {
                                            dateStyle: 'medium',
                                        })}
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex justify-evenly gap-2">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                asChild
                                            >
                                                <Link href={show(brand.id)}>
                                                    View
                                                </Link>
                                            </Button>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link href={edit(brand.id)}>
                                                    Edit
                                                </Link>
                                            </Button>
                                            <DeleteBrandDialog brand={brand} />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-4">
                    <p className="text-sm text-muted-foreground">
                        Page {brands.current_page} of {brands.last_page} (
                        {brands.total} total)
                    </p>
                    <div className="flex items-center gap-2">
                        <Label htmlFor="per-page">Rows per page</Label>
                        <Select
                            value={String(perPage)}
                            onValueChange={changePerPage}
                        >
                            <SelectTrigger id="per-page" size="sm">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent side="top">
                                <SelectGroup>
                                    {perPageOptions.map((option) => (
                                        <SelectItem
                                            key={option}
                                            value={String(option)}
                                        >
                                            {option}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <PageButton
                            url={brands.prev_page_url}
                            label="Previous"
                        />
                        <PageButton url={brands.next_page_url} label="Next" />
                    </div>
                </div>
            </div>
        </>
    );
}

BrandsIndex.layout = {
    breadcrumbs: [{ title: 'Brands', href: index() }],
};
