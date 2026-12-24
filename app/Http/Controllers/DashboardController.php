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

        $withinTarget = fn ($query) => $query->whereHas('result.search', fn ($searches) => $searches->where(fn ($target) => $target
            ->whereNull('target_price_brl')
            ->orWhereColumn('flight_price_observations.total_price_brl', '<=', 'flight_searches.target_price_brl')));

        $offers = FlightPriceObservation::with(['result.itinerary', 'result.search:id,name,target_price_brl'])
            ->whereHas('result.search', fn ($query) => $query->where('user_id', $userId))
            ->whereRaw('flight_price_observations.id = (select latest.id from flight_price_observations as latest where latest.flight_search_result_id = flight_price_observations.flight_search_result_id order by latest.fetched_at desc, latest.id desc limit 1)')
            ->where($withinTarget)
            ->where('is_confirmed', true)
            ->whereNotNull('total_price_brl')
            ->orderBy('total_price_brl')
            ->limit(10)
            ->get();
        $recentPrices = FlightPriceObservation::query()
            ->selectRaw('distinct on (flight_search_result_id, date(fetched_at)) flight_search_result_id, date(fetched_at) as day, total_price_brl')
            ->whereIn('flight_search_result_id', $offers->pluck('flight_search_result_id'))
            ->where('fetched_at', '>=', now()->subDays(7))
            ->whereNotNull('total_price_brl')
            ->where('is_confirmed', true)
            ->orderBy('flight_search_result_id')->orderByRaw('date(fetched_at)')->orderByDesc('fetched_at')->orderByDesc('id')
            ->get()->groupBy('flight_search_result_id');
        $offers->each(fn ($offer) => $offer->setAttribute('recent_prices', $recentPrices->get($offer->flight_search_result_id, collect())->values()));

        $lastRun = MonitoringRun::where('status', 'completed')->latest('completed_at')->first();
        $lastRun?->setAttribute('reserved_requests', ProviderApiUsage::where('monitoring_run_id', $lastRun->id)->sum('reserved_units'));
        $expectedAfter = now()->subHours(max(2, (int) config('flights.monitor_stale_after_hours')));

        return Inertia::render('Dashboard', [
            'searches' => FlightSearch::where('user_id', $userId)->where('is_active', true)->count(),
            'lastRun' => $lastRun,
            'monitoringStale' => $lastRun === null || $lastRun->completed_at?->lt($expectedAfter),
            'offers' => $offers,
            'collectionPlan' => $planner->preview($limiter),
            'pausedSearches' => FlightSearch::where('user_id', $userId)->where('is_active', false)->where('consecutive_failures', '>', 0)->whereNull('archived_at')->get(['id', 'name', 'consecutive_failures']),
            'alertsToday' => PriceAlert::whereHas('observation.result.search', fn ($query) => $query->where('user_id', $userId))->whereDate('created_at', today())->count(),
        ]);
    }

    public function monitoring(CollectionPlanner $planner, ApiUsageLimiter $limiter)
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

        return Inertia::render('Monitoring', [
            'runs' => MonitoringRun::latest('started_at')->paginate(20),
            'budget' => ApiBudget::latest('effective_date')->first(),
            'usageBySearch' => $usageBySearch,
            'usageByDay' => $usageByDay,
            'usageContextReady' => $hasUsageContext,
            'collectionPlan' => $planner->preview($limiter),
            'staleAfterHours' => max(2, (int) config('flights.monitor_stale_after_hours')),
        ]);
    }
}
