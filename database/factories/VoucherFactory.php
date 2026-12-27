<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Voucher>
 */
class VoucherFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'code' => fake()->unique()->numerify('VOUCHER###'),
        ];
    }

    public function withBrandPrefix(Brand $brand): static
    {
        $prefix = Str::of($brand->name)
            ->remove(['(Persero)', 'Tbk'])
            ->trim()
            ->afterLast(' ')
            ->slug('')
            ->upper()
            ->limit(10, '');

        return $this->state(fn (): array => [
            'brand_id' => $brand->id,
            'code' => $prefix.fake()->unique()->numerify('###'),
        ]);
    }
}
