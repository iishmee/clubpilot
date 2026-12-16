<?php

use App\Http\Controllers\AnnouncementController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F18: Club announcements and notifications.
    Route::get('/notifications', [AnnouncementController::class, 'notifications'])->name('notifications.index');
    Route::resource('announcements', AnnouncementController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy']);
});