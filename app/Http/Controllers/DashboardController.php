<?php

namespace App\Http\Controllers;

use App\Models\ApiBudget;
use App\Models\FlightPriceObservation;
use App\Models\FlightSearch;
use App\Models\MonitoringRun;
use App\Models\PriceAlert;
use App\Models\ProviderApiUsage;
use App\Services\Budget\ApiUsageLimiter;
use App\Services\Monitoring\CollectionPlanner;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

final class DashboardController extends Controller
{
    public function __invoke(CollectionPlanner $planner, ApiUsageLimiter $limiter)
    {
        $userId = request()->user()->id;

        $hasUsageContext = Schema::hasColumns('provider_api_usages', ['flight_search_id', 'origin_iata']);
        $usageBySearch = $hasUsageContext ? ProviderApiUsage::query()
            ->with('search:id,name')
            ->whereDate('requested_at', today())
            ->whereHas('search', fn ($query) => $query->where('user_id', $userId))
            ->selectRaw('flight_search_id, origin_iata, sum(reserved_units) as requests')
            ->groupBy('flight_search_id', 'origin_iata')
            ->orderByDesc('requests')
            ->get() : collect();

        $usageByDay = $hasUsageContext ? ProviderApiUsage::query()
            ->whereDate('requested_at', '>=', today()->subDays(6))
            ->whereHas('search', fn ($query) => $query->where('user_id', $userId))
            ->selectRaw('date(requested_at) as day, sum(reserved_units) as requests')
            ->groupBy('day')
            ->orderBy('day')
            ->get() : collect();

        return Inertia::render('Dashboard', [
            'searches' => FlightSearch::where('user_id', $userId)->where('is_active', true)->count(),
            'lastRun' => MonitoringRun::where('status', 'completed')->latest('completed_at')->first(),
            'offers' => FlightPriceObservation::with('result.itinerary')
                ->whereHas('result.search', fn ($query) => $query->where('user_id', $userId))
                ->where('is_confirmed', true)
                ->whereNotNull('total_price_brl')
                ->orderBy('total_price_brl')
                ->limit(10)
                ->get(),
            'mostExpensiveOffers' => FlightPriceObservation::with('result.itinerary')
                ->whereHas('result.search', fn ($query) => $query->where('user_id', $userId))
                ->where('is_confirmed', true)
                ->whereNotNull('total_price_brl')
                ->orderByDesc('total_price_brl')
                ->limit(5)
                ->get(),
            'budget' => ApiBudget::latest('effective_date')->first(),
            'usageBySearch' => $usageBySearch,
            'usageByDay' => $usageByDay,
            'usageContextReady' => $hasUsageContext,
            'collectionPlan' => $planner->preview($limiter),
            'pausedSearches' => FlightSearch::where('user_id', $userId)->where('is_active', false)->whereNull('archived_at')->get(['id', 'name', 'consecutive_failures']),
            'alertsToday' => PriceAlert::whereHas('observation.result.search', fn ($query) => $query->where('user_id', $userId))->whereDate('created_at', today())->count(),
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
