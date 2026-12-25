import { Link, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Paginated } from '@/types';

type Props = {
    paginator: Paginated<unknown>;
    search: string;
    perPage: number;
    perPageOptions: number[];
    indexUrl: (query: Record<string, string | undefined>) => string;
};

function PageButton({ url, label }: { url: string | null; label: string }) {
    if (!url) {
        return (
            <Button variant="outline" size="sm" disabled>
                {label}
            </Button>
        );
    }

    return (
        <Button variant="outline" size="sm" asChild>
            <Link href={url} preserveScroll>
                {label}
            </Link>
        </Button>
    );
}

export default function TablePagination({
    paginator,
    search,
    perPage,
    perPageOptions,
    indexUrl,
}: Props) {
    function changePerPage(value: string) {
        // No `page` in the query, so the list starts over at page 1.
        router.get(
            indexUrl({ per_page: value, search: search || undefined }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-4">
            <p className="text-sm text-muted-foreground">
                Page {paginator.current_page} of {paginator.last_page} (
                {paginator.total} total)
            </p>
            <div className="flex items-center gap-2">
                <Label htmlFor="per-page">Rows per page</Label>
                <Select value={String(perPage)} onValueChange={changePerPage}>
                    <SelectTrigger id="per-page" size="sm">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent side="top">
                        <SelectGroup>
                            {perPageOptions.map((option) => (
                                <SelectItem key={option} value={String(option)}>
                                    {option}
                                </SelectItem>
                            ))}
                        </SelectGroup>
                    </SelectContent>
                </Select>
                <PageButton url={paginator.prev_page_url} label="Previous" />
                <PageButton url={paginator.next_page_url} label="Next" />
            </div>
        </div>
    );
}
