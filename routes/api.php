<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\PointTransactionController;
use App\Http\Controllers\VoucherController;
use App\Http\Resources\RegisterResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => '/auth',
], function () {

    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/register', [AuthController::class, 'register']);

    Route::group([
        'middleware' => 'auth:sanctum',
    ], function () {
        Route::get('/me', function (Request $request) {
            return ApiResponse::success(
                new RegisterResource($request->user())
            );
        });

        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::get('/outlets/nearest', [OutletController::class, 'findNearestOutlet']);

Route::post('/vouchers/claim', [VoucherController::class, 'claimVoucher'])->middleware(['auth:sanctum', 'throttle:10,1']);

Route::get('/points/history', [PointTransactionController::class, 'history'])->middleware('auth:sanctum');
