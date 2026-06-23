<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SessionCartController;
use App\Http\Controllers\FileUploadController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;

// Shopping Cart (session-based)
Route::post('/cart/add', [SessionCartController::class, 'addToCart']);
Route::get('/cart', [SessionCartController::class, 'viewCart']);
Route::delete('/cart', [SessionCartController::class, 'clearCart']);

// File Uploads (local storage)
Route::post('/files/upload', [FileUploadController::class, 'upload']);
Route::get('/files/{filename}', [FileUploadController::class, 'download']);
Route::get('/files', [FileUploadController::class, 'listFiles']);

// Dashboard (cached + session preferences)
Route::get('/dashboard', [DashboardController::class, 'index']);
Route::put('/dashboard/preferences', [DashboardController::class, 'updatePreferences']);

// Reports (local file generation)
Route::post('/reports/generate', [ReportController::class, 'generate']);
Route::get('/reports/download/{filename}', [ReportController::class, 'download']);
Route::get('/reports', [ReportController::class, 'listReports']);
