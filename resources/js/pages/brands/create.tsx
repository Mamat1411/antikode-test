import { Form, Head, Link } from '@inertiajs/react';
import BrandNameField from '@/components/brand-name-field';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { create, index, store } from '@/routes/brands';

export default function BrandsCreate() {
    return (
        <>
            <Head title="New brand" />

            <div className="px-4 py-6">
                <Heading title="New brand" />

                <Form
                    {...store.form()}
                    className="flex max-w-xl flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <BrandNameField error={errors.name} />

                            <div className="flex gap-2">
                                <Button disabled={processing}>
                                    {processing && <Spinner />}
                                    Create brand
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

BrandsCreate.layout = {
    breadcrumbs: [
        { title: 'Brands', href: index() },
        { title: 'New brand', href: create() },
    ],
};
