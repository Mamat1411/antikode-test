import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import Heading from '@/components/heading';
import OutletFields from '@/components/outlet-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { edit, index, update } from '@/routes/outlets';
import type { BrandOption, OutletWithBrand } from '@/types';

type Props = {
    outlet: OutletWithBrand;
    brands: BrandOption[];
};

export default function OutletsEdit({ outlet, brands }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Outlets', href: index() },
            { title: outlet.name, href: edit(outlet.id) },
        ],
    });

    return (
        <>
            <Head title={`Edit ${outlet.name}`} />

            <div className="px-4 py-6">
                <Heading title="Edit outlet" />

                <Form
                    {...update.form(outlet.id)}
                    className="flex max-w-xl flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <OutletFields
                                brands={brands}
                                outlet={outlet}
                                errors={errors}
                            />

                            <div className="flex gap-2">
                                <Button disabled={processing}>
                                    {processing && <Spinner />}
                                    Save changes
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link href={index()}>Cancel</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
