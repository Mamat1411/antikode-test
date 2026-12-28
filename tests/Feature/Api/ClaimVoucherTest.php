<?php

use App\Models\Brand;
use App\Models\Outlet;
use App\Models\PointTransaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

function jakartaTime(string $time): Carbon
{
    return Carbon::parse("2026-12-28 {$time}", 'Asia/Jakarta')->utc();
}

function claimAt(Outlet $outlet): array
{
    return ['outlet_id' => $outlet->id];
}

function memberWithPoints(int $points = 500): User
{
    return User::factory()->create(['points' => $points]);
}

beforeEach(function () {
    $this->travelTo(jakartaTime('11:00:00'));
});

it('gives the member a voucher of the brand that owns the outlet', function () {
    $brand = Brand::factory()->create(['name' => 'Kopi Senja']);
    $outlet = Outlet::factory()->for($brand)->create(['name' => 'Senja Braga']);
    $otherBrandVoucher = Voucher::factory()->create();
    $voucher = Voucher::factory()->for($brand)->create(['code' => 'SENJA482']);
    Sanctum::actingAs($member = memberWithPoints());

    $response = $this->postJson('/api/vouchers/claim', claimAt($outlet));

    $response->assertOk()->assertExactJson([
        'status' => 200,
        'message' => 'Voucher Successfully Claimed',
        'data' => [
            'code' => 'SENJA482',
            'brand' => 'Kopi Senja',
            'outlet' => 'Senja Braga',
            'claimed_at' => '2026-12-28T11:00:00+07:00',
        ],
    ]);
    expect($voucher->refresh())
        ->claimed_by->toBe($member->id)
        ->outlet_id->toBe($outlet->id)
        ->and($otherBrandVoucher->refresh()->claimed_by)->toBeNull();
});

it('takes 100 points from the claiming member only and records why', function () {
    $brand = Brand::factory()->create();
    $outlet = Outlet::factory()->for($brand)->create();
    $voucher = Voucher::factory()->for($brand)->create();
    $bystander = memberWithPoints();
    Sanctum::actingAs($member = memberWithPoints());

    $this->postJson('/api/vouchers/claim', claimAt($outlet))->assertOk();

    expect($member->refresh()->points)->toBe(400)
        ->and($bystander->refresh()->points)->toBe(500);
    $this->assertDatabaseCount('point_transactions', 1);
    $this->assertDatabaseHas('point_transactions', ['user_id' => $member->id, 'voucher_id' => $voucher->id, 'amount' => -100]);
});

it('needs at least 100 points', function (int $points, int $status, int $left) {
    $brand = Brand::factory()->create();
    $outlet = Outlet::factory()->for($brand)->create();
    $voucher = Voucher::factory()->for($brand)->create();
    Sanctum::actingAs($member = memberWithPoints($points));

    $response = $this->postJson('/api/vouchers/claim', claimAt($outlet));

    $response->assertStatus($status);
    expect($member->refresh()->points)->toBe($left)
        ->and($voucher->refresh()->claimed_by !== null)->toBe($status === 200);
    $this->assertDatabaseCount('point_transactions', $status === 200 ? 1 : 0);
})->with([
    'one point short' => [99, 422, 99],
    'exactly enough' => [100, 200, 0],
]);

it('keeps the points and the voucher when the history cannot be written', function () {
    $brand = Brand::factory()->create();
    $outlet = Outlet::factory()->for($brand)->create();
    $voucher = Voucher::factory()->for($brand)->create();
    Sanctum::actingAs($member = memberWithPoints());
    PointTransaction::creating(fn () => throw new RuntimeException('history unavailable'));

    $response = $this->postJson('/api/vouchers/claim', claimAt($outlet));

    $response->assertServerError();
    expect($member->refresh()->points)->toBe(500)
        ->and($voucher->refresh()->claimed_by)->toBeNull();
});

it('lets a member claim again until the brand is sold out', function () {
    $brand = Brand::factory()->create();
    $outlet = Outlet::factory()->for($brand)->create();
    Voucher::factory()->for($brand)->count(3)->create();
    Sanctum::actingAs($member = memberWithPoints());

    $codes = collect(range(1, 3))->map(fn () => $this->postJson('/api/vouchers/claim', claimAt($outlet))
        ->assertOk()
        ->json('data.code'));
    $soldOut = $this->postJson('/api/vouchers/claim', claimAt($outlet));

    expect($codes->unique())->toHaveCount(3)
        ->and($member->vouchers()->count())->toBe(3)
        ->and($member->refresh()->points)->toBe(200);
    $soldOut->assertConflict()->assertExactJson(['status' => 409, 'message' => 'Voucher sold out']);
});

it('never hands over a voucher that another member claimed', function () {
    $brand = Brand::factory()->create();
    $outlet = Outlet::factory()->for($brand)->create();
    $owner = User::factory()->create();
    $claimed = Voucher::factory()->for($brand)->create([
        'claimed_by' => $owner->id,
        'claimed_at' => now(),
        'outlet_id' => $outlet->id,
    ]);
    Sanctum::actingAs(memberWithPoints());

    $response = $this->postJson('/api/vouchers/claim', claimAt($outlet));

    $response->assertConflict();
    expect($claimed->refresh()->claimed_by)->toBe($owner->id);
});

it('opens at 10:00 and closes at 12:00 Jakarta time', function (string $time, int $status) {
    $brand = Brand::factory()->create();
    $outlet = Outlet::factory()->for($brand)->create();
    $voucher = Voucher::factory()->for($brand)->create();
    Sanctum::actingAs(memberWithPoints());
    $this->travelTo(jakartaTime($time));

    $response = $this->postJson('/api/vouchers/claim', claimAt($outlet));

    $response->assertStatus($status);
    expect($voucher->refresh()->claimed_by !== null)->toBe($status === 200);
})->with([
    'one second before opening' => ['09:59:59', 403],
    'at opening' => ['10:00:00', 200],
    'last second' => ['11:59:59', 200],
    'at closing' => ['12:00:00', 403],
]);

it('requires a token', function () {
    $outlet = Outlet::factory()->create();

    $response = $this->postJson('/api/vouchers/claim', claimAt($outlet));

    $response->assertUnauthorized();
});

it('forbids an admin from claiming', function () {
    $brand = Brand::factory()->create();
    $outlet = Outlet::factory()->for($brand)->create();
    $voucher = Voucher::factory()->for($brand)->create();
    Sanctum::actingAs(User::factory()->admin()->create());

    $response = $this->postJson('/api/vouchers/claim', claimAt($outlet));

    $response->assertForbidden();
    expect($voucher->refresh()->claimed_by)->toBeNull();
});

it('rejects a missing or malformed outlet id', function (array $payload) {
    Sanctum::actingAs(memberWithPoints());

    $response = $this->postJson('/api/vouchers/claim', $payload);

    $response->assertUnprocessable()->assertOnlyJsonValidationErrors(['outlet_id']);
})->with([
    'nothing sent' => [[]],
    'not a uuid' => [['outlet_id' => 'Senja Braga']],
]);

it('returns 404 for an outlet that does not exist', function () {
    Sanctum::actingAs(memberWithPoints());

    $response = $this->postJson('/api/vouchers/claim', ['outlet_id' => fake()->uuid()]);

    $response->assertNotFound();
});

it('limits a member to ten claim requests per minute', function () {
    Sanctum::actingAs(memberWithPoints());
    foreach (range(1, 10) as $attempt) {
        $this->postJson('/api/vouchers/claim')->assertUnprocessable();
    }

    $response = $this->postJson('/api/vouchers/claim');

    $response->assertTooManyRequests();
});
