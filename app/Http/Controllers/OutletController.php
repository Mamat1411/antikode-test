<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationRequest;
use App\Http\Requests\OutletRequest;
use App\Http\Resources\LocationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Outlet;
use App\Services\BrandService;
use App\Services\OutletService;
use App\Services\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OutletController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25, 50];

    public function __construct(
        private OutletService $outletService,
        private BrandService $brandService,
        private VoucherService $voucherService,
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

        return Inertia::render('outlets/index', [
            'outlets' => $this->outletService->getAllOutlets($perPage, $search),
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
        return Inertia::render('outlets/create', [
            'brands' => $this->brandService->getBrandOptions(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(OutletRequest $request): RedirectResponse
    {
        $this->outletService->addNewOutlet($request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Outlet created.']);

        return to_route('outlets.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Outlet $outlet): Response
    {
        return Inertia::render('outlets/show', [
            'outlet' => $this->outletService->getOutletById($outlet->id),
            'redemptions' => $this->voucherService->getRedemptionsByOutlet($outlet->id),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Outlet $outlet): Response
    {
        return Inertia::render('outlets/edit', [
            'outlet' => $this->outletService->getOutletById($outlet->id),
            'brands' => $this->brandService->getBrandOptions(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(OutletRequest $request, Outlet $outlet): RedirectResponse
    {
        $this->outletService->updateOutletById($request->validated(), $outlet->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Outlet updated.']);

        return to_route('outlets.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Outlet $outlet): RedirectResponse
    {
        if (! $this->outletService->deleteOutletById($outlet->id)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'This outlet has redemptions and cannot be deleted.']);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Outlet deleted.']);

        return to_route('outlets.index');
    }

    public function findNearestOutlet(LocationRequest $locationRequest): JsonResponse
    {
        $outlet = $this->outletService->findNearestOutlet($locationRequest->validated());

        return ApiResponse::success(
            new LocationResource($outlet),
        );
    }
}
