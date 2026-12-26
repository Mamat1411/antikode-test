<?php

use App\Models\Brand;
use App\Models\Outlet;

function outletAt(float $latitude, float $longitude, string $name): Outlet
{
    return Outlet::factory()->create(compact('name', 'latitude', 'longitude'));
}

function nearestUrl(float $latitude, float $longitude): string
{
    return "/api/outlets/nearest?latitude={$latitude}&longitude={$longitude}";
}

it('returns the nearest outlet with its brand and distance to a guest', function () {
    $brand = Brand::factory()->create(['name' => 'Kopi Senja']);
    outletAt(-9.2, 106.8, 'Far');
    $near = Outlet::factory()->for($brand)->create([
        'name' => 'Near',
        'address' => 'Jl. Braga',
        'latitude' => -7.2,
        'longitude' => 106.8,
    ]);

    $response = $this->getJson(nearestUrl(-6.2, 106.8));

    // One degree of latitude is 111.19 km on a 6371 km sphere.
    $response->assertOk()->assertExactJson([
        'status' => 200,
        'message' => 'Success',
        'data' => [
            'id' => $near->id,
            'brand' => 'Kopi Senja',
            'name' => 'Near',
            'address' => 'Jl. Braga',
            'distance_km' => 111.19,
            'latitude' => -7.2,
            'longitude' => 106.8,
        ],
    ]);
});

it('picks the outlet that matches the given position', function (float $latitude, float $longitude, string $expected) {
    outletAt(-6.2146, 106.8227, 'Sudirman');
    outletAt(-6.9175, 107.6098, 'Bandung');

    $response = $this->getJson(nearestUrl($latitude, $longitude));

    $response->assertOk()->assertJsonPath('data.name', $expected);
})->with([
    'in Jakarta' => [-6.2000, 106.8000, 'Sudirman'],
    'in Bandung' => [-6.9000, 107.6000, 'Bandung'],
]);

it('measures distance on a sphere, not on raw degrees', function () {
    // At 60° north, 1.5° of longitude (83 km) is shorter than 1° of latitude (111 km).
    outletAt(61, 0, 'One degree north');
    outletAt(60, 1.5, 'One and a half degrees east');

    $response = $this->getJson(nearestUrl(60, 0));

    $response->assertOk()->assertJsonPath('data.name', 'One and a half degrees east');
});

it('skips outlets without coordinates', function () {
    Outlet::factory()->create(['latitude' => null, 'longitude' => null]);
    outletAt(-7.2, 106.8, 'Located');

    $response = $this->getJson(nearestUrl(-6.2, 106.8));

    $response->assertOk()->assertJsonPath('data.name', 'Located');
});

it('returns 404 when no outlet has coordinates', function () {
    Outlet::factory()->create(['latitude' => null, 'longitude' => null]);

    $response = $this->getJson(nearestUrl(-6.2, 106.8));

    $response->assertNotFound()->assertExactJson(['status' => 404, 'message' => 'Data Not Found']);
});

it('rejects invalid coordinates', function (string $query, array $invalid) {
    $response = $this->getJson("/api/outlets/nearest{$query}");

    $response->assertUnprocessable()
        ->assertJsonPath('message', 'Validation Failed')
        ->assertOnlyJsonValidationErrors($invalid);
})->with([
    'nothing sent' => ['', ['latitude', 'longitude']],
    'latitude missing' => ['?longitude=106.8', ['latitude']],
    'longitude missing' => ['?latitude=-6.2', ['longitude']],
    'not a number' => ['?latitude=abc&longitude=106.8', ['latitude']],
    'comma as decimal separator' => ['?latitude=-6,2&longitude=106.8', ['latitude']],
    'latitude out of range' => ['?latitude=-90.1&longitude=106.8', ['latitude']],
    'longitude out of range' => ['?latitude=-6.2&longitude=180.1', ['longitude']],
    'swapped' => ['?latitude=106.8&longitude=-6.2', ['latitude']],
]);
