<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FlightDataController;
use App\Http\Controllers\FlightSearchController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::resource('searches', FlightSearchController::class)->parameters(['searches' => 'flightSearch']);
    Route::patch('/searches/{flightSearch}/toggle', [FlightSearchController::class, 'toggle'])->name('searches.toggle');
    Route::get('/flights', [FlightDataController::class, 'flights'])->name('flights');
    Route::get('/history', [FlightDataController::class, 'history'])->name('history');
    Route::get('/settings', SettingsController::class)->name('settings');
    Route::get('/monitoring', [DashboardController::class, 'monitoring'])->name('monitoring');
});
require __DIR__.'/auth.php';
