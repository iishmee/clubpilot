<?php

use App\Http\Controllers\AnalyticsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F20: Club performance and event analytics.
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
});