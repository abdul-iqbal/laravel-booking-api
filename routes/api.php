<?php

use App\Http\Controllers\BookingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['api.key', 'throttle:60,1'])->group(function (): void {
    Route::apiResource('bookings', BookingController::class)
        ->only(['index', 'store', 'show', 'update']);
});
