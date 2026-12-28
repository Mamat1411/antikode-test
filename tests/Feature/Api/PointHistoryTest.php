<?php

use App\Models\Brand;
use App\Models\Outlet;
use App\Models\PointTransaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

it('lists bonuses and redemptions newest first, with the voucher code', function () {
    $brand = Brand::factory()->create(['name' => 'Kopi Senja']);
    $outlet = Outlet::factory()->for($brand)->create(['name' => 'Senja Braga']);
    Sanctum::actingAs($member = User::factory()->create(['points' => 400]));
    $this->travelTo(Carbon::parse('2026-12-27 09:00:00', 'Asia/Jakarta')->utc());
    PointTransaction::factory()->for($member)->create();
    $this->travelTo(Carbon::parse('2026-12-28 11:00:00', 'Asia/Jakarta')->utc());
    $voucher = Voucher::factory()->for($brand)->create([
        'code' => 'SENJA482',
        'claimed_by' => $member->id,
        'claimed_at' => now(),
        'outlet_id' => $outlet->id,
    ]);
    PointTransaction::factory()->redemption($voucher)->create();

    $response = $this->getJson('/api/points/history');

    $response->assertOk()
        ->assertJsonPath('message', 'Point History Retrieved')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data', [
            [
                'amount' => -100,
                'voucher' => [
                    'code' => 'SENJA482',
                    'brand' => 'Kopi Senja',
                    'outlet' => 'Senja Braga',
                    'claimed_at' => '2026-12-28T11:00:00+07:00',
                ],
                'created_at' => '2026-12-28T11:00:00+07:00',
            ],
            [
                'amount' => 500,
                'voucher' => null,
                'created_at' => '2026-12-27T09:00:00+07:00',
            ],
        ]);
});

it('never shows the history of another member', function () {
    PointTransaction::factory()->create();
    Sanctum::actingAs(User::factory()->create());

    $response = $this->getJson('/api/points/history');

    $response->assertOk()->assertJsonPath('data', []);
});

it('returns ten entries per page', function () {
    Sanctum::actingAs($member = User::factory()->create());
    PointTransaction::factory()->for($member)->count(11)->create();

    $first = $this->getJson('/api/points/history');
    $second = $this->getJson('/api/points/history?page=2');

    $first->assertJsonCount(10, 'data')->assertJsonPath('meta.total', 11);
    $second->assertJsonCount(1, 'data');
});

it('requires a token', function () {
    $response = $this->getJson('/api/points/history');

    $response->assertUnauthorized();
});
