<?php

namespace App\Http\Resources;

use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Voucher
 */
class VoucherResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'brand' => $this->brand->name,
            'outlet' => $this->outlet?->name,
            'claimed_at' => $this->claimed_at?->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
