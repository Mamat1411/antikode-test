<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outlet extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /**
     * Get the brand that owns the Outlet
     *
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Get all of the vouchers for the Outlet
     */
    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    #[Scope()]
    protected function search(Builder $query, ?string $search): void
    {
        $query->when(filled($search), function () use ($query, $search) {
            $query
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('address', "%{$search}%");
        });
    }

    #[Scope()]
    protected function withDistanceFrom(Builder $query, float $latitude, float $longitude): void
    {
        $haversine = '6371 * 2 * asin(sqrt(
            power(sin(radians(latitude - ?) / 2), 2)
            + cos(radians(?)) * cos(radians(latitude))
            * power(sin(radians(longitude - ?) / 2), 2)
        ))';

        $query->selectRaw("{$haversine} as distance_km", [$latitude, $latitude, $longitude]);
    }

    public function hasRedemptions(): bool
    {
        return $this->vouchers()->exists();
    }
}
