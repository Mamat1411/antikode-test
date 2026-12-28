import { Head, Link, setLayoutProps } from '@inertiajs/react';
import BackButton from '@/components/back-button';
import DeleteOutletDialog from '@/components/delete-outlet-dialog';
import Heading from '@/components/heading';
import RedemptionTable from '@/components/redemption-table';
import TablePagination from '@/components/table-pagination';
import { Button } from '@/components/ui/button';
import { show as showBrand } from '@/routes/brands';
import { edit, index, show } from '@/routes/outlets';
import type { OutletWithBrand, Paginated, Redemption } from '@/types';

type Props = {
    outlet: OutletWithBrand;
    redemptions: Paginated<Redemption>;
};

export default function OutletsShow({ outlet, redemptions }: Props) {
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
                <BackButton fallback={index.url()} />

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

                <section className="mt-4 flex flex-col gap-3">
                    <Heading variant="small" title="Redemptions" />
                    <RedemptionTable redemptions={redemptions.data} />
                    <TablePagination paginator={redemptions} replace />
                </section>
            </div>
        </>
    );
}
