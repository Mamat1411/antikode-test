<?php

use App\Models\Brand;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function outletPayload(Brand $brand, array $overrides = []): array
{
    return [
        'brand_id' => $brand->id,
        'name' => 'Senja Sudirman',
        'address' => 'Jl. Jend. Sudirman',
        'latitude' => '-6.2146',
        'longitude' => '106.8227',
        ...$overrides,
    ];
}

describe('access', function () {
    it('redirects guests to the login page', function () {
        $response = $this->get(route('outlets.index'));

        $response->assertRedirect(route('login'));
    });

    it('returns 403 to non-admins and changes nothing', function (string $method, string $route) {
        $outlet = Outlet::factory()->create(['name' => 'Senja Sudirman']);
        $this->actingAs(User::factory()->create());

        $response = $this->call($method, route($route, $outlet), outletPayload($outlet->brand, ['name' => 'Senja Kemang']));

        $response->assertForbidden();
        $this->assertDatabaseCount('outlets', 1);
        expect($outlet->fresh()->name)->toBe('Senja Sudirman');
    })->with([
        'list' => ['GET', 'outlets.index'],
        'create' => ['POST', 'outlets.store'],
        'update' => ['PUT', 'outlets.update'],
        'delete' => ['DELETE', 'outlets.destroy'],
    ]);
});

describe('index', function () {
    it('lists five outlets per page, newest first, with their brand name', function () {
        actingAsAdmin();
        $brand = Brand::factory()->create(['name' => 'Kopi Senja']);
        foreach (range(1, 6) as $day) {
            Outlet::factory()->for($brand)->create(['name' => "Outlet {$day}", 'created_at' => "2026-01-0{$day}"]);
        }

        $response = $this->get(route('outlets.index'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('outlets/index')
            ->has('outlets.data', 5)
            ->where('outlets.data.0.name', 'Outlet 6')
            ->where('outlets.data.0.brand.name', 'Kopi Senja')
            ->where('outlets.total', 6));
    });

    it('lists as many outlets as requested and keeps the choice in page links', function () {
        actingAsAdmin();
        Outlet::factory()->count(11)->recycle(Brand::factory()->create())->create();

        $response = $this->get(route('outlets.index', ['per_page' => 10]));

        $response->assertInertia(fn (Assert $page) => $page
            ->has('outlets.data', 10)
            ->where('perPage', 10)
            ->where('outlets.next_page_url', fn (string $url) => str_contains($url, 'per_page=10')));
    });

    it('falls back to five per page for a size that is not offered', function () {
        actingAsAdmin();
        Outlet::factory()->count(6)->recycle(Brand::factory()->create())->create();

        $response = $this->get(route('outlets.index', ['per_page' => 1000]));

        $response->assertInertia(fn (Assert $page) => $page
            ->has('outlets.data', 5)
            ->where('perPage', 5));
    });

    it('searches name and address regardless of case', function (string $search) {
        actingAsAdmin();
        Outlet::factory()->create(['name' => 'Senja Kemang', 'address' => 'Jl. Kemang Raya']);
        Outlet::factory()->create(['name' => 'Pagi Blok M', 'address' => 'Jl. Melawai']);

        $response = $this->get(route('outlets.index', ['search' => $search]));

        $response->assertInertia(fn (Assert $page) => $page
            ->has('outlets.data', 1)
            ->where('outlets.data.0.name', 'Senja Kemang')
            ->where('search', $search));
    })->with(['name' => 'SENJA', 'address' => 'kemang raya']);
});

describe('pages', function () {
    it('offers every brand by name on the form', function () {
        actingAsAdmin();
        foreach (['Roti Pagi', 'Kopi Senja', 'Teh Siang', 'Nasi Malam', 'Mie Sore', 'Bakso Subuh'] as $name) {
            Brand::factory()->create(['name' => $name]);
        }

        $response = $this->get(route('outlets.create'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('outlets/create')
            ->has('brands', 6)
            ->where('brands.0.name', 'Bakso Subuh'));
    });

    it('renders the outlet with its brand on its page', function (string $route, string $component) {
        actingAsAdmin();
        $outlet = Outlet::factory()->create(['latitude' => -6.2146, 'longitude' => 106.8227]);

        $response = $this->get(route($route, $outlet));

        $response->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('outlet.id', $outlet->id)
            ->where('outlet.brand.name', $outlet->brand->name)
            ->where('outlet.latitude', -6.2146)
            ->where('outlet.longitude', 106.8227));
    })->with([
        'show' => ['outlets.show', 'outlets/show'],
        'edit' => ['outlets.edit', 'outlets/edit'],
    ]);

    it('returns 404 for an unknown outlet', function () {
        actingAsAdmin();

        $response = $this->get(route('outlets.show', (string) Str::uuid()));

        $response->assertNotFound();
    });
});

describe('store', function () {
    it('creates an outlet and redirects to the list', function () {
        actingAsAdmin();
        $brand = Brand::factory()->create();

        $response = $this->post(route('outlets.store'), outletPayload($brand));

        $response->assertRedirect(route('outlets.index'))
            ->assertInertiaFlash('toast.message', 'Outlet created.');
        $this->assertDatabaseHas('outlets', ['brand_id' => $brand->id, 'name' => 'Senja Sudirman']);
    });

    it('creates an outlet without coordinates', function () {
        actingAsAdmin();
        $brand = Brand::factory()->create();

        $this->post(route('outlets.store'), outletPayload($brand, ['latitude' => '', 'longitude' => '']));

        $this->assertDatabaseHas('outlets', ['name' => 'Senja Sudirman', 'latitude' => null, 'longitude' => null]);
    });

    it('rejects invalid input', function (string $field, mixed $value) {
        actingAsAdmin();
        $brand = Brand::factory()->create();

        $response = $this->post(route('outlets.store'), outletPayload($brand, [$field => $value]));

        $response->assertSessionHasErrors($field);
        $this->assertDatabaseCount('outlets', 0);
    })->with([
        'no brand' => ['brand_id', ''],
        'brand that is not a uuid' => ['brand_id', 'abc'],
        'unknown brand' => ['brand_id', '00000000-0000-0000-0000-000000000000'],
        'no name' => ['name', ''],
        'name too long' => ['name', str_repeat('a', 101)],
        'no address' => ['address', ''],
        'address too long' => ['address', str_repeat('a', 256)],
        'latitude out of range' => ['latitude', '107.6098'],
        'longitude out of range' => ['longitude', '181'],
        'latitude with a comma' => ['latitude', '-6,5971'],
        'latitude missing' => ['latitude', ''],
        'longitude missing' => ['longitude', ''],
    ]);

    it('rejects a name already used by the same brand, regardless of case', function () {
        actingAsAdmin();
        $existing = Outlet::factory()->create(['name' => 'Senja Sudirman']);

        $response = $this->post(route('outlets.store'), outletPayload($existing->brand, ['name' => 'senja SUDIRMAN']));

        $response->assertSessionHasErrors(['name' => 'The name has already been taken.']);
        $this->assertDatabaseCount('outlets', 1);
    });

    it('accepts a name used by another brand', function () {
        actingAsAdmin();
        Outlet::factory()->create(['name' => 'Senja Sudirman']);
        $brand = Brand::factory()->create();

        $response = $this->post(route('outlets.store'), outletPayload($brand));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('outlets', 2);
    });
});

describe('update', function () {
    it('updates an outlet and redirects to the list', function () {
        actingAsAdmin();
        $outlet = Outlet::factory()->create();
        $brand = Brand::factory()->create();

        $response = $this->put(route('outlets.update', $outlet), outletPayload($brand));

        $response->assertRedirect(route('outlets.index'));
        expect($outlet->fresh())
            ->brand_id->toBe($brand->id)
            ->name->toBe('Senja Sudirman')
            ->latitude->toBe(-6.2146);
    });

    it('allows changing only the case of its own name', function () {
        actingAsAdmin();
        $outlet = Outlet::factory()->create(['name' => 'senja sudirman']);

        $response = $this->put(route('outlets.update', $outlet), outletPayload($outlet->brand));

        $response->assertSessionHasNoErrors();
        expect($outlet->fresh()->name)->toBe('Senja Sudirman');
    });

    it('rejects the name of another outlet of the same brand', function () {
        actingAsAdmin();
        $brand = Brand::factory()->create();
        Outlet::factory()->for($brand)->create(['name' => 'Senja Sudirman']);
        $outlet = Outlet::factory()->for($brand)->create(['name' => 'Senja Kemang']);

        $response = $this->put(route('outlets.update', $outlet), outletPayload($brand));

        $response->assertSessionHasErrors(['name' => 'The name has already been taken.']);
        expect($outlet->fresh()->name)->toBe('Senja Kemang');
    });
});

it('deletes an outlet, keeps its brand and redirects to the list', function () {
    actingAsAdmin();
    $outlet = Outlet::factory()->create();

    $response = $this->delete(route('outlets.destroy', $outlet));

    $response->assertRedirect(route('outlets.index'));
    $this->assertModelMissing($outlet);
    $this->assertDatabaseCount('brands', 1);
});
