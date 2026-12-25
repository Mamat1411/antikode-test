<?php

use App\Http\Controllers\BrandController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    // Brand Route
    Route::resource('brands', BrandController::class)->whereUuid('brand');
});

require __DIR__.'/settings.php';
