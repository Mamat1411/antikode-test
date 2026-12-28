<?php

namespace App\Services;

use App\Models\PointTransaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PointTransactionService
{
    public const REGISTRATION_BONUS = 500;

    /**
     * Create a new class instance.
     */
    public function __construct(
        private PointTransaction $pointTransaction
    ) {}

    public function getHistory(User $user, int $perPage = 10): LengthAwarePaginator
    {
        return $user->pointTransactions()
            ->with(['voucher.brand:id,name', 'voucher.outlet:id,name'])
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function topUp(User $user, int $amount): PointTransaction
    {
        return DB::transaction(function () use ($user, $amount): PointTransaction {
            $user->increment('points', $amount);

            return $this->pointTransaction->create([
                'user_id' => $user->id,
                'amount' => $amount,
            ]);
        });
    }

    public function deduct(User $user, Voucher $voucher, int $amount): PointTransaction
    {
        return DB::transaction(function () use ($user, $voucher, $amount) {
            $deducted = $user->query()->whereKey($user->id)->where('points', '>=', $amount)->decrement('points', $amount);

            abort_if($deducted === 0, 422, 'Insufficient points');

            return $this->pointTransaction->create([
                'user_id' => $user->id,
                'voucher_id' => $voucher->id,
                'amount' => -$amount,
            ]);
        });
    }
}
