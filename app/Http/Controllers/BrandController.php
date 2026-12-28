<?php

namespace App\Http\Controllers;

use App\Http\Requests\BrandRequest;
use App\Services\BrandService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BrandController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25, 50];

    public function __construct(
        private BrandService $brandService
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $perPage = $request->integer('per_page');

        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::PER_PAGE_OPTIONS[0];
        }

        return Inertia::render('brands/index', [
            'brands' => $this->brandService->getAllBrands($perPage, $search)->withQueryString(),
            'search' => $search,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('brands/create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(BrandRequest $request): RedirectResponse
    {
        $this->brandService->addNewBrand($request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Brand created.']);

        return to_route('brands.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): Response
    {
        $brand = $this->brandService->getBrandById($id);

        return Inertia::render('brands/show', [
            'brand' => $brand,
            'outlets' => $brand->outlets()->orderBy('name')->get(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id): Response
    {
        return Inertia::render('brands/edit', [
            'brand' => $this->brandService->getBrandById($id),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(BrandRequest $request, string $id): RedirectResponse
    {
        $this->brandService->updateBrandById($id, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Brand updated.']);

        return to_route('brands.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): RedirectResponse
    {
        if (! $this->brandService->deleteBrandById($id)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'This brand has redemptions and cannot be deleted.']);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Brand deleted.']);

        return to_route('brands.index');
    }
}
