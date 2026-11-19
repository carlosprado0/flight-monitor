<?php

namespace App\Http\Controllers;

use Inertia\Inertia;

final class SettingsController extends Controller
{
    public function __invoke()
    {
        return Inertia::render('Settings', ['provider' => config('flights.provider'), 'timezone' => config('flights.timezone'), 'realRequestsEnabled' => config('flights.ignav.enabled'), 'configured' => filled(config('flights.ignav.key'))]);
    }
}
