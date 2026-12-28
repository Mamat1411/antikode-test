import { Head, Link, setLayoutProps } from '@inertiajs/react';
import BackButton from '@/components/back-button';
import DeleteBrandDialog from '@/components/delete-brand-dialog';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { edit, index, show } from '@/routes/brands';
import { show as showOutlet } from '@/routes/outlets';
import type { Brand, Outlet } from '@/types';

type Props = {
    brand: Brand;
    outlets: Outlet[];
};

export default function BrandsShow({ brand, outlets }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Brands', href: index() },
            { title: brand.name, href: show(brand.id) },
        ],
    });

    return (
        <>
            <Head title={brand.name} />

            <div className="flex max-w-3xl flex-col gap-4 px-4 py-6">
                <BackButton fallback={index.url()} />

                <div className="flex items-start justify-between gap-4">
                    <Heading title={brand.name} description="Brand detail" />

                    <div className="flex gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link href={edit(brand.id)}>Edit</Link>
                        </Button>
                        <DeleteBrandDialog brand={brand} />
                    </div>
                </div>

                <div className="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Outlet</TableHead>
                                <TableHead>Address</TableHead>
                                <TableHead className="text-center">
                                    Actions
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {outlets.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={3}
                                        className="text-center text-muted-foreground"
                                    >
                                        No outlets yet.
                                    </TableCell>
                                </TableRow>
                            )}
                            {outlets.map((outlet) => (
                                <TableRow key={outlet.id}>
                                    <TableCell className="font-medium whitespace-normal">
                                        {outlet.name}
                                    </TableCell>
                                    <TableCell className="whitespace-normal">
                                        {outlet.address}
                                    </TableCell>
                                    <TableCell className="text-center">
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            asChild
                                        >
                                            <Link href={showOutlet(outlet.id)}>
                                                View
                                            </Link>
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </>
    );
}
