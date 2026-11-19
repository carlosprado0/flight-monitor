<?php

namespace App\Http\Controllers;

use App\Models\ApiBudget;
use App\Models\FlightPriceObservation;
use App\Models\FlightSearch;
use App\Models\MonitoringRun;
use Inertia\Inertia;

final class DashboardController extends Controller
{
    public function __invoke()
    {
        $userId = request()->user()->id;

        return Inertia::render('Dashboard', [
            'searches' => FlightSearch::where('user_id', $userId)->where('is_active', true)->count(),
            'lastRun' => MonitoringRun::latest('started_at')->first(),
            'offers' => FlightPriceObservation::with('result.itinerary')
                ->whereHas('result.search', fn ($query) => $query->where('user_id', $userId))
                ->where('is_confirmed', true)
                ->whereNotNull('total_price_brl')
                ->orderBy('total_price_brl')
                ->limit(10)
                ->get(),
            'budget' => ApiBudget::latest('effective_date')->first(),
        ]);
    }

    public function monitoring()
    {
        return Inertia::render('Monitoring', [
            'runs' => MonitoringRun::latest('started_at')->paginate(20),
            'budget' => ApiBudget::latest('effective_date')->first(),
        ]);
    }
}
