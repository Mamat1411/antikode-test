import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function BrandNameField({
    defaultValue,
    error,
}: {
    defaultValue?: string;
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="name">Name</Label>
            <Input
                id="name"
                name="name"
                defaultValue={defaultValue}
                placeholder="Brand name"
                maxLength={100}
                required
                autoFocus
                aria-invalid={Boolean(error)}
            />
            <InputError message={error} />
        </div>
    );
}
