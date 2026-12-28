<?php

namespace App\Http\Controllers;

use App\Http\Requests\VoucherRequest;
use App\Http\Resources\VoucherResource;
use App\Http\Responses\ApiResponse;
use App\Services\VoucherService;
use Illuminate\Http\JsonResponse;

class VoucherController extends Controller
{
    public function __construct(
        private VoucherService $voucherService
    ) {}

    public function claimVoucher(VoucherRequest $request): JsonResponse
    {
        $validatedData = $request->validated();

        return ApiResponse::success(
            new VoucherResource($this->voucherService->claimVoucher($validatedData)),
            'Voucher Successfully Claimed'
        );
    }
}
