import { router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';

/** Returns to the previous page, or to `fallback` when there is none. */
export default function BackButton({ fallback }: { fallback: string }) {
    function goBack() {
        if (window.history.length > 1) {
            window.history.back();
        } else {
            router.visit(fallback);
        }
    }

    return (
        <Button
            variant="ghost"
            size="sm"
            className="self-start"
            onClick={goBack}
        >
            <ArrowLeft data-icon="inline-start" />
            Back
        </Button>
    );
}
