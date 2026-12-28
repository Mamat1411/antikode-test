<?php

namespace App\Services;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class BrandService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private Brand $brand
    ) {}

    public function getAllBrands(int $perPage = 5, ?string $search = null): LengthAwarePaginator
    {
        return $this->brand->search($search)->latest()->paginate($perPage, [
            'id',
            'name',
            'created_at',
            'updated_at',
        ]);
    }

    public function getBrandOptions(): Collection
    {
        return $this->brand->orderBy('name')->get(['id', 'name']);
    }

    public function getBrandById(string $id): Brand
    {
        return $this->brand->findOrFail($id, [
            'id',
            'name',
            'created_at',
            'updated_at',
        ]);
    }

    public function addNewBrand(array $request): Brand
    {
        return $this->brand->create($request);
    }

    public function updateBrandById(string $id, array $request): Brand
    {
        $brand = $this->getBrandById($id);
        $brand->update($request);

        return $brand;
    }

    public function deleteBrandById(string $id): bool
    {
        $brand = $this->getBrandById($id);

        if ($brand->hasRedemptions()) {
            return false;
        }

        $brand->delete();

        return true;
    }
}
