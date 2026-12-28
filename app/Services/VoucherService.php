<?php

namespace App\Services;

use App\Models\Voucher;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class VoucherService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private Voucher $voucher,
        private OutletService $outletService,
        private PointTransactionService $pointTransactionService,
    ) {}

    public function claimVoucher(array $request): Voucher
    {
        $time = now('Asia/Jakarta')->format('H:i:s');

        abort_if($time < '10:00:00' || $time >= '12:00:00', 403, 'Promo is not running');

        return DB::transaction(function () use ($request): Voucher {
            $outlet = $this->outletService->getOutletById($request['outlet_id']);

            $voucher = $this->voucher
                ->where('brand_id', $outlet->brand_id)
                ->whereNull('claimed_by')
                ->lock('for update skip locked')
                ->first();

            abort_if($voucher === null, 409, 'Voucher sold out');

            $voucher->update([
                'claimed_at' => now(),
                'claimed_by' => auth()->id(),
                'outlet_id' => $outlet->id,
            ]);

            $this->pointTransactionService->deduct(auth()->user(), $voucher, 100);

            return $voucher->load(['brand:id,name', 'outlet:id,name']);
        });
    }

    public function getRedemptionsByOutlet(string $outletId, int $perPage = 10): LengthAwarePaginator
    {
        return $this->voucher
            ->where('outlet_id', $outletId)
            ->with('user:id,name,email')
            ->latest('claimed_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['id', 'code', 'claimed_by', 'claimed_at']);
    }
}
