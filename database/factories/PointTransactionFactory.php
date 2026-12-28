<?php

namespace Database\Factories;

use App\Models\PointTransaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PointTransaction>
 */
class PointTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'voucher_id' => null,
            'amount' => 500,
        ];
    }

    public function redemption(Voucher $voucher): static
    {
        return $this->state(function () use ($voucher): array {
            return [
                'user_id' => $voucher->claimed_by,
                'voucher_id' => $voucher->id,
                'amount' => -100,
            ];
        });
    }
}
