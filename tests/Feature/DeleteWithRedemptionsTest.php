<?php

use App\Models\Brand;
use App\Models\Outlet;
use App\Models\User;
use App\Models\Voucher;

function redemptionAt(Outlet $outlet, ?Brand $brand = null): Voucher
{
    return Voucher::factory()->for($brand ?? $outlet->brand)->create([
        'claimed_by' => User::factory()->create()->id,
        'claimed_at' => now(),
        'outlet_id' => $outlet->id,
    ]);
}

beforeEach(function () {
    actingAsAdmin();
});

it('refuses to delete an outlet that has a redemption', function () {
    $outlet = Outlet::factory()->create();
    redemptionAt($outlet);

    $response = $this->from(route('outlets.show', $outlet))->delete(route('outlets.destroy', $outlet));

    $response->assertRedirect(route('outlets.show', $outlet))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'This outlet has redemptions and cannot be deleted.']);
    $this->assertModelExists($outlet);
});

it('refuses to delete a brand that has a redemption', function (Closure $arrange) {
    [$brand, $outlet, $voucher] = $arrange();

    $response = $this->from(route('brands.index'))->delete(route('brands.destroy', $brand));

    $response->assertRedirect(route('brands.index'))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'This brand has redemptions and cannot be deleted.']);
    $this->assertModelExists($brand);
    $this->assertModelExists($outlet);
    $this->assertModelExists($voucher);
})->with([
    'at its own outlet' => [function () {
        $outlet = Outlet::factory()->create();

        return [$outlet->brand, $outlet, redemptionAt($outlet)];
    }],
    'its outlet later moved to another brand' => [function () {
        $brand = Brand::factory()->create();
        $moved = Outlet::factory()->create();

        return [$brand, $moved, redemptionAt($moved, $brand)];
    }],
    'holds an outlet that redeemed for its previous brand' => [function () {
        $outlet = Outlet::factory()->create();

        return [$outlet->brand, $outlet, redemptionAt($outlet, Brand::factory()->create())];
    }],
]);

it('still deletes a brand whose vouchers are all unclaimed', function () {
    $outlet = Outlet::factory()->create();
    $voucher = Voucher::factory()->for($outlet->brand)->create();

    $response = $this->delete(route('brands.destroy', $outlet->brand));

    $response->assertRedirect(route('brands.index'));
    $this->assertModelMissing($outlet->brand);
    $this->assertModelMissing($voucher);
});
