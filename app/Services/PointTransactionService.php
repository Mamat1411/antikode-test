<?php

namespace App\Services;

use App\Models\PointTransaction;
use App\Models\User;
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
}
