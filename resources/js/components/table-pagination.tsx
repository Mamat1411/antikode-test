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

type RowsPerPage = {
    search: string;
    perPage: number;
    perPageOptions: number[];
    indexUrl: (query: Record<string, string | undefined>) => string;
};

/** Without the rows-per-page props only the page summary and buttons show. */
type Props = {
    paginator: Paginated<unknown>;
    /** Page changes overwrite the history entry, so "back" leaves the page. */
    replace?: boolean;
} & (RowsPerPage | Partial<Record<keyof RowsPerPage, never>>);

function PageButton({
    url,
    label,
    replace,
}: {
    url: string | null;
    label: string;
    replace?: boolean;
}) {
    if (!url) {
        return (
            <Button variant="outline" size="sm" disabled>
                {label}
            </Button>
        );
    }

    return (
        <Button variant="outline" size="sm" asChild>
            <Link href={url} preserveScroll replace={replace}>
                {label}
            </Link>
        </Button>
    );
}

function RowsPerPageSelect({
    search,
    perPage,
    perPageOptions,
    indexUrl,
}: RowsPerPage) {
    function changePerPage(value: string) {
        // No `page` in the query, so the list starts over at page 1.
        router.get(
            indexUrl({ per_page: value, search: search || undefined }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    return (
        <>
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
        </>
    );
}

export default function TablePagination(props: Props) {
    const { paginator } = props;

    return (
        <div className="flex flex-wrap items-center justify-between gap-4">
            <p className="text-sm text-muted-foreground">
                Page {paginator.current_page} of {paginator.last_page} (
                {paginator.total} total)
            </p>
            <div className="flex items-center gap-2">
                {props.indexUrl && <RowsPerPageSelect {...props} />}
                <PageButton
                    url={paginator.prev_page_url}
                    label="Previous"
                    replace={props.replace}
                />
                <PageButton
                    url={paginator.next_page_url}
                    label="Next"
                    replace={props.replace}
                />
            </div>
        </div>
    );
}
