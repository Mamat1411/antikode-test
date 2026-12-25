<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    #[Scope()]
    protected function search(Builder $query, ?string $search): void
    {
        $query->when(filled($search), function () use ($query, $search) {
            $query->whereLike('name', "%{$search}%");
        });
    }
}
