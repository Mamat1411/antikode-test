import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Redemption } from '@/types';

const redeemedAt = new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Jakarta',
});

export default function RedemptionTable({
    redemptions,
}: {
    redemptions: Redemption[];
}) {
    return (
        <div className="rounded-lg border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Code</TableHead>
                        <TableHead>Member</TableHead>
                        <TableHead>Redeemed at (WIB)</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {redemptions.length === 0 && (
                        <TableRow>
                            <TableCell
                                colSpan={3}
                                className="text-center text-muted-foreground"
                            >
                                No redemptions yet.
                            </TableCell>
                        </TableRow>
                    )}
                    {redemptions.map((redemption) => (
                        <TableRow key={redemption.id}>
                            <TableCell className="font-medium">
                                {redemption.code}
                            </TableCell>
                            <TableCell className="whitespace-normal">
                                <p>{redemption.user.name}</p>
                                <p className="text-muted-foreground">
                                    {redemption.user.email}
                                </p>
                            </TableCell>
                            <TableCell>
                                {redeemedAt.format(
                                    new Date(redemption.claimed_at),
                                )}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}
