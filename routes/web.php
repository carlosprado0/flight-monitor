<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FlightDataController;
use App\Http\Controllers\FlightSearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SystemHealthController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::get('/health', SystemHealthController::class)->name('health');
Route::post('/telegram/webhook', TelegramWebhookController::class)->name('telegram.webhook');
Route::get('/shared/flights/{token}', [FlightDataController::class, 'shared'])->whereUuid('token')->name('flights.shared');
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/searches/{flightSearch}/archive', [FlightSearchController::class, 'archive'])->middleware('throttle:30,1')->name('searches.archive');
    Route::patch('/searches/bulk', [FlightSearchController::class, 'bulk'])->middleware('throttle:10,1')->name('searches.bulk');
    Route::patch('/searches/{flightSearch}/toggle', [FlightSearchController::class, 'toggle'])->middleware('throttle:30,1')->name('searches.toggle');
    Route::patch('/searches/{flightSearch}/restore', [FlightSearchController::class, 'restore'])->middleware('throttle:30,1')->name('searches.restore');
    Route::resource('searches', FlightSearchController::class)->parameters(['searches' => 'flightSearch'])->middleware('throttle:30,1');
    Route::get('/flights', [FlightDataController::class, 'flights'])->name('flights');
    Route::post('/flights/{result}/share', [FlightDataController::class, 'share'])->middleware('throttle:15,1')->name('flights.share');
    Route::delete('/flights/{result}/share', [FlightDataController::class, 'revokeShare'])->middleware('throttle:15,1')->name('flights.share.revoke');
    Route::post('/flights/{result}/booking-links', [FlightDataController::class, 'bookingLinks'])->middleware('throttle:10,1')->name('flights.booking-links');
    Route::get('/flights/{result}', [FlightDataController::class, 'show'])->name('flights.show');
    Route::get('/settings', SettingsController::class)->name('settings');
    Route::post('/settings/telegram-test', [SettingsController::class, 'testTelegram'])->middleware('throttle:3,1')->name('settings.telegram-test');
    Route::get('/monitoring', [DashboardController::class, 'monitoring'])->name('monitoring');
});
require __DIR__.'/auth.php';
