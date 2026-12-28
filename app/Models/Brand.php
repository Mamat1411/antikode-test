<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * Get all of the outlets for the Brand
     */
    public function outlets(): HasMany
    {
        return $this->hasMany(Outlet::class);
    }

    /**
     * Get all of the vouchers for the Brand
     */
    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    #[Scope()]
    protected function search(Builder $query, ?string $search): void
    {
        $query->when(filled($search), function () use ($query, $search) {
            $query->whereLike('name', "%{$search}%");
        });
    }

    public function hasRedemptions(): bool
    {
        return $this->vouchers()->whereNotNull('claimed_by')->exists()
            || $this->outlets()->whereHas('vouchers')->exists();
    }
}
