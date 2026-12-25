<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Outlet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Outlet>
 */
class OutletFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake('id_ID')->unique()->streetName(),
            'brand_id' => Brand::factory(),
            'address' => fake('id_ID')->streetAddress(),
            'latitude' => fake('id_ID')->latitude(),
            'longitude' => fake('id_ID')->longitude(),
        ];
    }
}
