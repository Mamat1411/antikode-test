<?php

namespace App\Http\Resources;

use App\Models\Outlet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Outlet
 *
 * @property float $distance_km
 */
class LocationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'brand' => $this->brand->name,
            'name' => $this->name,
            'address' => $this->address,
            'distance_km' => round($this->distance_km, 2),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
