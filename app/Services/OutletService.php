<?php

namespace App\Services;

use App\Models\Outlet;
use Illuminate\Pagination\LengthAwarePaginator;

class OutletService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private Outlet $outlet
    ) {}

    public function getAllOutlets(int $perPage = 5, ?string $search = null): LengthAwarePaginator
    {
        return $this->outlet->with('brand:id,name')->search($search)->latest()->paginate($perPage, [
            'id',
            'brand_id',
            'name',
            'address',
            'latitude',
            'longitude',
            'created_at',
            'updated_at',
        ])->withQueryString();
    }

    public function getOutletById(string $id): Outlet
    {
        return $this->outlet->with('brand:id,name')->findOrFail($id, [
            'id',
            'brand_id',
            'name',
            'address',
            'latitude',
            'longitude',
            'created_at',
            'updated_at',
        ]);
    }

    public function addNewOutlet(array $request): Outlet
    {
        return $this->outlet->create($request);
    }

    public function updateOutletById(array $request, string $id): Outlet
    {
        $outlet = $this->getOutletById($id);
        $outlet->update($request);

        return $outlet;
    }

    public function deleteOutletById(string $id): bool
    {
        $outlet = $this->getOutletById($id);

        if ($outlet->hasRedemptions()) {
            return false;
        }

        $outlet->delete();

        return true;
    }

    public function findNearestOutlet(array $coordinates): Outlet
    {
        $outlet = $this->outlet
            ->select(['id', 'name', 'address', 'brand_id', 'latitude', 'longitude'])
            ->with('brand:id,name')
            ->withDistanceFrom($coordinates['latitude'], $coordinates['longitude'])
            ->orderBy('distance_km')
            ->whereNotNull(['latitude', 'longitude'])->firstOrFail();

        return $outlet;
    }
}
