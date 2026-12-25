import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import DeleteBrandDialog from '@/components/delete-brand-dialog';
import Heading from '@/components/heading';
import TablePagination from '@/components/table-pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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

export default function BrandsIndex({
    brands,
    search,
    perPage,
    perPageOptions,
}: Props) {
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

                <TablePagination
                    paginator={brands}
                    search={search}
                    perPage={perPage}
                    perPageOptions={perPageOptions}
                    indexUrl={(query) => index.url({ query })}
                />
            </div>
        </>
    );
}

BrandsIndex.layout = {
    breadcrumbs: [{ title: 'Brands', href: index() }],
};
