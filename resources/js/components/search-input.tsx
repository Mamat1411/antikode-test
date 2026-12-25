import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { Input } from '@/components/ui/input';

const DEBOUNCE_MS = 300;

type Props = {
    search: string;
    perPage: number;
    indexUrl: (query: Record<string, string | number | undefined>) => string;
    placeholder: string;
    label: string;
};

export default function SearchInput({
    search,
    perPage,
    indexUrl,
    placeholder,
    label,
}: Props) {
    const timer = useRef<number>(undefined);

    // A search still waiting must not pull the user back after they leave.
    useEffect(() => () => window.clearTimeout(timer.current), []);

    function searchAfterTyping(value: string) {
        window.clearTimeout(timer.current);
        timer.current = window.setTimeout(() => {
            // No `page` in the query, so results start at page 1.
            router.get(
                indexUrl({ search: value || undefined, per_page: perPage }),
                {},
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, DEBOUNCE_MS);
    }

    return (
        <Input
            type="search"
            defaultValue={search}
            onChange={(event) => searchAfterTyping(event.target.value)}
            placeholder={placeholder}
            aria-label={label}
            className="max-w-sm"
        />
    );
}
