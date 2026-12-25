import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BrandOption, Outlet } from '@/types';

type Props = {
    brands: BrandOption[];
    outlet?: Outlet;
    errors: Partial<Record<string, string>>;
};

export default function OutletFields({ brands, outlet, errors }: Props) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="brand_id">Brand</Label>
                <Select name="brand_id" defaultValue={outlet?.brand_id}>
                    <SelectTrigger
                        id="brand_id"
                        className="w-full"
                        aria-invalid={Boolean(errors.brand_id)}
                    >
                        <SelectValue placeholder="Select a brand" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectGroup>
                            {brands.map((brand) => (
                                <SelectItem key={brand.id} value={brand.id}>
                                    {brand.name}
                                </SelectItem>
                            ))}
                        </SelectGroup>
                    </SelectContent>
                </Select>
                <InputError message={errors.brand_id} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="name">Name</Label>
                <Input
                    id="name"
                    name="name"
                    defaultValue={outlet?.name}
                    placeholder="Outlet name"
                    maxLength={100}
                    required
                    aria-invalid={Boolean(errors.name)}
                />
                <InputError message={errors.name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="address">Address</Label>
                <Input
                    id="address"
                    name="address"
                    defaultValue={outlet?.address}
                    placeholder="Street address"
                    maxLength={255}
                    required
                    aria-invalid={Boolean(errors.address)}
                />
                <InputError message={errors.address} />
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div className="grid content-start gap-2">
                    <Label htmlFor="latitude">Latitude</Label>
                    <Input
                        id="latitude"
                        name="latitude"
                        type="number"
                        step="any"
                        min={-90}
                        max={90}
                        defaultValue={outlet?.latitude ?? ''}
                        placeholder="-6.2146"
                        aria-invalid={Boolean(errors.latitude)}
                    />
                    <InputError message={errors.latitude} />
                </div>
                <div className="grid content-start gap-2">
                    <Label htmlFor="longitude">Longitude</Label>
                    <Input
                        id="longitude"
                        name="longitude"
                        type="number"
                        step="any"
                        min={-180}
                        max={180}
                        defaultValue={outlet?.longitude ?? ''}
                        placeholder="106.8227"
                        aria-invalid={Boolean(errors.longitude)}
                    />
                    <InputError message={errors.longitude} />
                </div>
            </div>
        </>
    );
}
