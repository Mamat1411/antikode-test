import { Head, Link, setLayoutProps } from '@inertiajs/react';
import DeleteOutletDialog from '@/components/delete-outlet-dialog';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { show as showBrand } from '@/routes/brands';
import { edit, index, show } from '@/routes/outlets';
import type { OutletWithBrand } from '@/types';

export default function OutletsShow({ outlet }: { outlet: OutletWithBrand }) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Outlets', href: index() },
            { title: outlet.name, href: show(outlet.id) },
        ],
    });

    return (
        <>
            <Head title={outlet.name} />

            <div className="flex max-w-3xl flex-col gap-4 px-4 py-6">
                <div className="flex items-start justify-between gap-4">
                    <Heading title={outlet.name} description="Outlet detail" />

                    <div className="flex gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link href={edit(outlet.id)}>Edit</Link>
                        </Button>
                        <DeleteOutletDialog outlet={outlet} />
                    </div>
                </div>

                <dl className="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted-foreground">Brand</dt>
                        <dd>
                            <Link
                                href={showBrand(outlet.brand.id)}
                                className="underline underline-offset-4"
                            >
                                {outlet.brand.name}
                            </Link>
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Address</dt>
                        <dd>{outlet.address}</dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Latitude</dt>
                        <dd>{outlet.latitude ?? 'Not set'}</dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Longitude</dt>
                        <dd>{outlet.longitude ?? 'Not set'}</dd>
                    </div>
                </dl>
            </div>
        </>
    );
}
