<?php

use App\Http\Controllers\ExpenseController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F17: Expense and reimbursement management.
    Route::resource('expenses', ExpenseController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/expenses/{expense}/review', [ExpenseController::class, 'review'])->name('expenses.review');
    Route::post('/expenses/{expense}/reimburse', [ExpenseController::class, 'reimburse'])->name('expenses.reimburse');
});
Route::get('/expenses/{expense}/receipt', [ExpenseController::class, 'receipt'])->middleware('auth')->name('expenses.receipt');
