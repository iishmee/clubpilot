<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\ImprovementActionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F18: Club announcements and notifications.
    Route::get('/notifications', [AnnouncementController::class, 'notifications'])->name('notifications.index');
    Route::resource('announcements', AnnouncementController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy']);

    // F16: Event budget management.
    Route::resource('budgets', BudgetController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy']);
    Route::post('/budgets/{budget}/items', [BudgetController::class, 'addItem'])
        ->name('budgets.items.store');

    // F19: Event feedback and evaluation, with improvement actions.
    Route::resource('feedback', FeedbackController::class)
        ->only(['index', 'create', 'store', 'show']);
    Route::resource('improvement-actions', ImprovementActionController::class);
});
Route::middleware('auth')->group(function () {
    Route::post('/budgets/{budget}/submit', [BudgetController::class, 'submit'])->name('budgets.submit');
    Route::post('/budgets/{budget}/review', [BudgetController::class, 'review'])->name('budgets.review');
});

Route::middleware('auth')->group(function () {
    Route::put('/budgets/{budget}/items/{item}', [BudgetController::class, 'updateItem'])->name('budgets.items.update');
    Route::delete('/budgets/{budget}/items/{item}', [BudgetController::class, 'removeItem'])->name('budgets.items.destroy');
});
