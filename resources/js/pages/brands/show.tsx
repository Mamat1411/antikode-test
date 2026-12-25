import { Head, Link, setLayoutProps } from '@inertiajs/react';
import DeleteBrandDialog from '@/components/delete-brand-dialog';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { edit, index, show } from '@/routes/brands';
import type { Brand } from '@/types';

export default function BrandsShow({ brand }: { brand: Brand }) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Brands', href: index() },
            { title: brand.name, href: show(brand.id) },
        ],
    });

    return (
        <>
            <Head title={brand.name} />

            <div className="flex max-w-3xl items-start justify-between gap-4 px-4 py-6">
                <Heading title={brand.name} description="Brand detail" />

                <div className="flex gap-2">
                    <Button variant="outline" size="sm" asChild>
                        <Link href={edit(brand.id)}>Edit</Link>
                    </Button>
                    <DeleteBrandDialog brand={brand} />
                </div>
            </div>
        </>
    );
}
