<?php

use App\Models\Brand;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

describe('access', function () {
    it('redirects guests to the login page', function () {
        $response = $this->get(route('brands.index'));

        $response->assertRedirect(route('login'));
    });

    it('returns 403 to non-admins and changes nothing', function (string $method, string $route) {
        $brand = Brand::factory()->create(['name' => 'Kopi Senja']);
        $this->actingAs(User::factory()->create());

        $response = $this->call($method, route($route, $brand), ['name' => 'Roti Pagi']);

        $response->assertForbidden();
        $this->assertDatabaseCount('brands', 1);
        expect($brand->fresh()->name)->toBe('Kopi Senja');
    })->with([
        'list' => ['GET', 'brands.index'],
        'create' => ['POST', 'brands.store'],
        'update' => ['PUT', 'brands.update'],
        'delete' => ['DELETE', 'brands.destroy'],
    ]);
});

describe('index', function () {
    it('lists five brands per page, newest first', function () {
        actingAsAdmin();
        foreach (range(1, 6) as $day) {
            Brand::factory()->create(['name' => "Brand {$day}", 'created_at' => "2026-01-0{$day}"]);
        }

        $response = $this->get(route('brands.index'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('brands/index')
            ->has('brands.data', 5)
            ->where('brands.data.0.name', 'Brand 6')
            ->where('brands.total', 6));
    });

    it('lists as many brands as requested and keeps the choice in page links', function () {
        actingAsAdmin();
        Brand::factory()->count(11)->create();

        $response = $this->get(route('brands.index', ['per_page' => 10]));

        $response->assertInertia(fn (Assert $page) => $page
            ->has('brands.data', 10)
            ->where('perPage', 10)
            ->where('brands.next_page_url', fn (string $url) => str_contains($url, 'per_page=10')));
    });

    it('falls back to five per page for a size that is not offered', function (string $perPage) {
        actingAsAdmin();
        Brand::factory()->count(6)->create();

        $response = $this->get(route('brands.index', ['per_page' => $perPage]));

        $response->assertInertia(fn (Assert $page) => $page
            ->has('brands.data', 5)
            ->where('perPage', 5));
    })->with(['1000', '0', '-1', 'abc']);

    it('filters brands by name regardless of case', function () {
        actingAsAdmin();
        Brand::factory()->create(['name' => 'Kopi Senja']);
        Brand::factory()->create(['name' => 'Roti Pagi']);

        $response = $this->get(route('brands.index', ['search' => 'kopi']));

        $response->assertInertia(fn (Assert $page) => $page
            ->has('brands.data', 1)
            ->where('brands.data.0.name', 'Kopi Senja')
            ->where('search', 'kopi'));
    });
});

describe('pages', function () {
    it('renders the create page', function () {
        actingAsAdmin();

        $response = $this->get(route('brands.create'));

        $response->assertInertia(fn (Assert $page) => $page->component('brands/create'));
    });

    it('renders the brand on its page', function (string $route, string $component) {
        actingAsAdmin();
        $brand = Brand::factory()->create();

        $response = $this->get(route($route, $brand));

        $response->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('brand.id', $brand->id)
            ->where('brand.name', $brand->name));
    })->with([
        'show' => ['brands.show', 'brands/show'],
        'edit' => ['brands.edit', 'brands/edit'],
    ]);

    it('lists only the outlets of the shown brand, by name', function () {
        actingAsAdmin();
        $brand = Brand::factory()->create();
        Outlet::factory()->for($brand)->create(['name' => 'Senja Sudirman']);
        Outlet::factory()->for($brand)->create(['name' => 'Senja Kemang']);
        Outlet::factory()->create();

        $response = $this->get(route('brands.show', $brand));

        $response->assertInertia(fn (Assert $page) => $page
            ->has('outlets', 2)
            ->where('outlets.0.name', 'Senja Kemang')
            ->where('outlets.1.name', 'Senja Sudirman'));
    });

    it('returns 404 for an unknown brand', function () {
        actingAsAdmin();

        $response = $this->get(route('brands.show', (string) Str::uuid()));

        $response->assertNotFound();
    });
});

describe('store', function () {
    it('creates a brand and redirects to the list', function () {
        actingAsAdmin();

        $response = $this->post(route('brands.store'), ['name' => 'Kopi Senja']);

        $response->assertRedirect(route('brands.index'))
            ->assertInertiaFlash('toast.message', 'Brand created.');
        $this->assertDatabaseHas('brands', ['name' => 'Kopi Senja']);
    });

    it('rejects an invalid name', function (string $name, string $message) {
        actingAsAdmin();

        $response = $this->post(route('brands.store'), ['name' => $name]);

        $response->assertSessionHasErrors(['name' => $message]);
        $this->assertDatabaseCount('brands', 0);
    })->with([
        'empty' => ['', 'The name field is required.'],
        'too long' => [str_repeat('a', 101), 'The name field must not be greater than 100 characters.'],
    ]);

    it('rejects a duplicate name regardless of case', function (string $name) {
        actingAsAdmin();
        Brand::factory()->create(['name' => 'Kopi Senja']);

        $response = $this->post(route('brands.store'), ['name' => $name]);

        $response->assertSessionHasErrors(['name' => 'The name has already been taken.']);
        $this->assertDatabaseCount('brands', 1);
    })->with(['Kopi Senja', 'kopi SENJA']);
});

describe('update', function () {
    it('renames a brand', function () {
        actingAsAdmin();
        $brand = Brand::factory()->create();

        $response = $this->put(route('brands.update', $brand), ['name' => 'Roti Pagi']);

        $response->assertRedirect(route('brands.index'));
        expect($brand->fresh()->name)->toBe('Roti Pagi');
    });

    it('accepts the current name of the same brand', function () {
        actingAsAdmin();
        $brand = Brand::factory()->create(['name' => 'Kopi Senja']);

        $response = $this->put(route('brands.update', $brand), ['name' => 'Kopi Senja']);

        $response->assertSessionHasNoErrors();
    });

    it('allows changing only the case of its own name', function () {
        actingAsAdmin();
        $brand = Brand::factory()->create(['name' => 'kopi senja']);

        $response = $this->put(route('brands.update', $brand), ['name' => 'Kopi Senja']);

        $response->assertSessionHasNoErrors();
        expect($brand->fresh()->name)->toBe('Kopi Senja');
    });

    it('rejects the name of another brand', function () {
        actingAsAdmin();
        Brand::factory()->create(['name' => 'Kopi Senja']);
        $brand = Brand::factory()->create(['name' => 'Roti Pagi']);

        $response = $this->put(route('brands.update', $brand), ['name' => 'Kopi Senja']);

        $response->assertSessionHasErrors(['name' => 'The name has already been taken.']);
        expect($brand->fresh()->name)->toBe('Roti Pagi');
    });
});

it('deletes a brand and redirects to the list', function () {
    actingAsAdmin();
    $brand = Brand::factory()->create();

    $response = $this->delete(route('brands.destroy', $brand));

    $response->assertRedirect(route('brands.index'));
    $this->assertModelMissing($brand);
});

it('deletes the outlets of a deleted brand', function () {
    actingAsAdmin();
    $outlet = Outlet::factory()->create();

    $this->delete(route('brands.destroy', $outlet->brand_id));

    $this->assertModelMissing($outlet);
});
