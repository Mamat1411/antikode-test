<?php

use App\Models\Outlet;
use App\Models\User;
use App\Models\Voucher;
use Inertia\Testing\AssertableInertia as Assert;

function redeemedVoucher(Outlet $outlet, User $member, string $code, string $claimedAt): Voucher
{
    return Voucher::factory()->for($outlet->brand)->create([
        'code' => $code,
        'claimed_by' => $member->id,
        'claimed_at' => $claimedAt,
        'outlet_id' => $outlet->id,
    ]);
}

beforeEach(function () {
    actingAsAdmin();
});

it('lists the redemptions of this outlet only, newest first', function () {
    $outlet = Outlet::factory()->create();
    $sameBrandOutlet = Outlet::factory()->for($outlet->brand)->create();
    $member = User::factory()->create(['name' => 'Member User', 'email' => 'member@example.com']);
    redeemedVoucher($outlet, $member, 'SENJA111', '2026-12-27 03:00:00');
    redeemedVoucher($outlet, $member, 'SENJA222', '2026-12-28 04:00:00');
    redeemedVoucher($sameBrandOutlet, $member, 'SENJA333', '2026-12-28 04:00:00');
    Voucher::factory()->for($outlet->brand)->create();

    $response = $this->get(route('outlets.show', $outlet));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('outlets/show')
        ->has('redemptions.data', 2)
        ->where('redemptions.data.0.code', 'SENJA222')
        ->where('redemptions.data.0.claimed_at', '2026-12-28T04:00:00.000000Z')
        ->where('redemptions.data.0.user', ['id' => $member->id, 'name' => 'Member User', 'email' => 'member@example.com'])
        ->where('redemptions.data.1.code', 'SENJA111'));
});

it('shows ten redemptions per page', function () {
    $outlet = Outlet::factory()->create();
    $member = User::factory()->create();
    foreach (range(1, 11) as $number) {
        redeemedVoucher($outlet, $member, "SENJA{$number}", now()->toDateTimeString());
    }

    $first = $this->get(route('outlets.show', $outlet));
    $second = $this->get(route('outlets.show', ['outlet' => $outlet, 'page' => 2]));

    $first->assertInertia(fn (Assert $page) => $page->has('redemptions.data', 10)->where('redemptions.total', 11));
    $second->assertInertia(fn (Assert $page) => $page->has('redemptions.data', 1));
});
