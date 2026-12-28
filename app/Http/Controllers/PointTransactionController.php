<?php

namespace App\Http\Controllers;

use App\Http\Resources\PointTransactionResource;
use App\Http\Responses\ApiResponse;
use App\Services\PointTransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PointTransactionController extends Controller
{
    public function __construct(
        private PointTransactionService $pointTransactionService
    ) {}

    public function history(Request $request): JsonResponse
    {
        $history = $this->pointTransactionService->getHistory($request->user());

        return ApiResponse::paginated(PointTransactionResource::collection($history), 'Point History Retrieved');
    }
}
