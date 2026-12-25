import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import DeleteOutletDialog from '@/components/delete-outlet-dialog';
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
import { create, edit, index, show } from '@/routes/outlets';
import type { OutletWithBrand, Paginated } from '@/types';

type Props = {
    outlets: Paginated<OutletWithBrand>;
    search: string;
    perPage: number;
    perPageOptions: number[];
};

export default function OutletsIndex({
    outlets,
    search,
    perPage,
    perPageOptions,
}: Props) {
    return (
        <>
            <Head title="Outlets" />

            <div className="flex max-w-3xl flex-col gap-4 px-4 py-6">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Outlets"
                        description="Manage your outlets"
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus data-icon="inline-start" />
                            New outlet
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
                        placeholder="Search name or address"
                        aria-label="Search outlets"
                    />
                    <Button type="submit" variant="secondary">
                        Search
                    </Button>
                </Form>

                <div className="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Outlet</TableHead>
                                <TableHead>Brand</TableHead>
                                <TableHead className="text-center">
                                    Actions
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {outlets.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={3}
                                        className="text-center text-muted-foreground"
                                    >
                                        {search
                                            ? `No outlets match "${search}".`
                                            : 'No outlets yet.'}
                                    </TableCell>
                                </TableRow>
                            )}
                            {outlets.data.map((outlet) => (
                                <TableRow key={outlet.id}>
                                    <TableCell className="whitespace-normal">
                                        <p className="font-medium">
                                            {outlet.name}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {outlet.address}
                                        </p>
                                    </TableCell>
                                    <TableCell className="whitespace-normal">
                                        {outlet.brand.name}
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex justify-evenly gap-2">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                asChild
                                            >
                                                <Link href={show(outlet.id)}>
                                                    View
                                                </Link>
                                            </Button>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link href={edit(outlet.id)}>
                                                    Edit
                                                </Link>
                                            </Button>
                                            <DeleteOutletDialog
                                                outlet={outlet}
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <TablePagination
                    paginator={outlets}
                    search={search}
                    perPage={perPage}
                    perPageOptions={perPageOptions}
                    indexUrl={(query) => index.url({ query })}
                />
            </div>
        </>
    );
}

OutletsIndex.layout = {
    breadcrumbs: [{ title: 'Outlets', href: index() }],
};
