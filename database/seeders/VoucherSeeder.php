<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (Brand::all() as $brand) {
            Voucher::factory()->count(3)->withBrandPrefix($brand)->create();
        }
    }
}
