<?php

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\CertificateController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('api.health');

Route::get('/certificates/verify/{certificate_number}', [CertificateController::class, 'verify'])->middleware('throttle:30,1')->name('certificates.verify');
