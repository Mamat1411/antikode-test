<?php

use App\Models\Brand;
use Database\Seeders\BrandSeeder;
use Database\Seeders\OutletSeeder;

it('seeds the outlets from the CSV under their brand with clean coordinates', function (
    string $brand,
    string $outlet,
    ?float $latitude,
    ?float $longitude,
) {
    $this->seed([BrandSeeder::class, OutletSeeder::class]);

    $this->assertDatabaseHas('outlets', [
        'brand_id' => Brand::where('name', $brand)->sole()->id,
        'name' => $outlet,
        'latitude' => $latitude,
        'longitude' => $longitude,
    ]);
})->with([
    'mixed-case brand in the CSV' => ['Kopi Senja', 'Senja Depok', -6.3728, 106.8346],
    'swapped coordinates' => ['Kopi Senja', 'Senja Bandung', -6.9175, 107.6098],
    'no coordinates' => ['Roti Pagi', 'Pagi Tebet', null, null],
    'comma decimals' => ['Roti Pagi', 'Pagi Bogor', -6.5971, 106.8060],
]);
