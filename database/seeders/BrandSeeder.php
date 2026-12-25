<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // seeding data from factory
        Brand::factory(10)->create();

        Brand::create([
            'name' => 'Kopi Senja',
        ]);

        Brand::create([
            'name' => 'Roti Pagi',
        ]);
    }
}
