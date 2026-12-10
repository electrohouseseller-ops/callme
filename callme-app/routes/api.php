<?php

use App\Http\Controllers\Api\OrderApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:orders-api')->group(function () {
    Route::post('/orders', [OrderApiController::class, 'store'])->name('api.orders.store');
});
