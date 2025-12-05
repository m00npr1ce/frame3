<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect('/dashboard'));

// Панели
Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index']);
Route::get('/dashboard/iss', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dash.iss');
Route::get('/dashboard/jwst', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dash.jwst');
Route::get('/dashboard/astro', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dash.astro');
Route::get('/telemetry', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dash.telemetry');
Route::get('/osdr',      [\App\Http\Controllers\OsdrController::class,      'index']);

// Прокси к rust_iss + API с rate-limit
Route::middleware('throttle:60,1')->group(function () {
Route::get('/api/iss/last',  [\App\Http\Controllers\ProxyController::class, 'last']);
Route::get('/api/iss/trend', [\App\Http\Controllers\ProxyController::class, 'trend']);
Route::get('/api/jwst/feed', [\App\Http\Controllers\DashboardController::class, 'jwstFeed']);
Route::get("/api/astro/events", [\App\Http\Controllers\AstroController::class, "events"]);
});
use App\Http\Controllers\AstroController;
Route::get('/page/{slug}', [\App\Http\Controllers\CmsController::class, 'page']);
