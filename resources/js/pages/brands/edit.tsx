import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import BrandNameField from '@/components/brand-name-field';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { edit, index, update } from '@/routes/brands';
import type { Brand } from '@/types';

export default function BrandsEdit({ brand }: { brand: Brand }) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Brands', href: index() },
            { title: brand.name, href: edit(brand.id) },
        ],
    });

    return (
        <>
            <Head title={`Edit ${brand.name}`} />

            <div className="px-4 py-6">
                <Heading title="Edit brand" />

                <Form
                    {...update.form(brand.id)}
                    className="flex max-w-xl flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <BrandNameField
                                defaultValue={brand.name}
                                error={errors.name}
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
