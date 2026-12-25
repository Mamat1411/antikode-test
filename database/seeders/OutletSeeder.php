<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Outlet;
use Illuminate\Database\Seeder;

class OutletSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $senja = Brand::whereLike('name', '%senja%')->first(['id']);
        $pagi = Brand::whereLike('name', '%pagi%')->first(['id']);

        Outlet::factory(10)->recycle(Brand::all('id'))->create();

        Outlet::create([
            'name' => 'Senja Sudirman',
            'brand_id' => $senja->id,
            'address' => 'Jl. Jend. Sudirman',
            'latitude' => -6.2146,
            'longitude' => 106.8227,
        ]);

        Outlet::create([
            'name' => 'Senja Kemang',
            'brand_id' => $senja->id,
            'address' => 'Jl. Kemang Raya',
            'latitude' => -6.2607,
            'longitude' => 106.8137,
        ]);

        Outlet::create([
            'name' => 'Senja Bandung',
            'brand_id' => $senja->id,
            'address' => 'Jl. Braga',
            'latitude' => -6.9175,
            'longitude' => 107.6098,
        ]);

        Outlet::create([
            'name' => 'Senja Depok',
            'brand_id' => $senja->id,
            'address' => 'Jl. Margonda Raya',
            'latitude' => -6.3728,
            'longitude' => 106.8346,
        ]);

        Outlet::create([
            'name' => 'Pagi Blok M',
            'brand_id' => $pagi->id,
            'address' => 'Jl. Melawai',
            'latitude' => -6.2443,
            'longitude' => 106.7991,
        ]);

        Outlet::create([
            'name' => 'Pagi Tebet',
            'brand_id' => $pagi->id,
            'address' => 'Jl. Tebet Raya',
            'latitude' => null,
            'longitude' => null,
        ]);

        Outlet::create([
            'name' => 'Pagi Bogor',
            'brand_id' => $pagi->id,
            'address' => 'Jl. Pajajaran',
            'latitude' => -6.5971,
            'longitude' => 106.8060,
        ]);
    }
}
