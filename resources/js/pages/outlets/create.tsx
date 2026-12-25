import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import OutletFields from '@/components/outlet-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { create, index, store } from '@/routes/outlets';
import type { BrandOption } from '@/types';

export default function OutletsCreate({ brands }: { brands: BrandOption[] }) {
    return (
        <>
            <Head title="New outlet" />

            <div className="px-4 py-6">
                <Heading title="New outlet" />

                <Form
                    {...store.form()}
                    className="flex max-w-xl flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <OutletFields brands={brands} errors={errors} />

                            <div className="flex gap-2">
                                <Button disabled={processing}>
                                    {processing && <Spinner />}
                                    Create outlet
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

OutletsCreate.layout = {
    breadcrumbs: [
        { title: 'Outlets', href: index() },
        { title: 'New outlet', href: create() },
    ],
};
