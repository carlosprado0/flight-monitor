<?php

namespace App\Services\Monitoring;

use App\Models\FlightPriceObservation;
use App\Models\FlightSearch;
use App\Services\Budget\ApiUsageLimiter;
use Illuminate\Support\Collection;

final class CollectionPlanner
{
    /** @return Collection<int, FlightSearch> */
    public function searches(): Collection
    {
        $searches = FlightSearch::query()->with('origins')->where('is_active', true)->whereNull('archived_at')->get();
        if ($searches->isEmpty()) {
            return $searches;
        }
        $prices = FlightPriceObservation::query()
            ->join('flight_search_results', 'flight_price_observations.flight_search_result_id', '=', 'flight_search_results.id')
            ->selectRaw('flight_search_results.flight_search_id, min(flight_price_observations.total_price_brl) as lowest_price_brl, max(flight_price_observations.fetched_at) as latest_fetched_at')
            ->whereIn('flight_search_results.flight_search_id', $searches->pluck('id'))
            ->where('flight_price_observations.fetched_at', '>=', now()->subDays(90))
            ->whereNotNull('flight_price_observations.total_price_brl')
            ->groupBy('flight_search_results.flight_search_id')
            ->get()
            ->keyBy('flight_search_id');

        return $searches->sortBy(fn (FlightSearch $search) => [
            ['priority' => 0, 'standard' => 1, 'economic' => 2][$search->collection_strategy] ?? 1,
            $this->targetDistance($search, $prices->get($search->id)?->lowest_price_brl),
            $this->travelDate($search),
            $prices->get($search->id)?->lowest_price_brl ?? PHP_FLOAT_MAX,
            $search->created_at,
        ])->values();
    }

    /** @return array{available:int,estimated:int,searches:array<int, array<string, mixed>>} */
    public function preview(ApiUsageLimiter $limiter): array
    {
        $searches = $this->searches();

        return [
            'available' => $limiter->availableToday(),
            'estimated' => $searches->sum(fn (FlightSearch $search) => $this->estimate($search)),
            'searches' => $searches->map(fn (FlightSearch $search, int $index) => [
                'id' => $search->id,
                'name' => $search->name,
                'strategy' => $search->collection_strategy,
                'origins' => $search->origins->pluck('origin_iata')->values(),
                'estimated_requests' => $this->estimate($search),
                'priority' => $index + 1,
            ])->all(),
        ];
    }

    public function estimate(FlightSearch $search): int
    {
        return max(1, $search->origins->count()) * ($search->date_mode === 'month' ? 2 : 1);
    }

    private function targetDistance(FlightSearch $search, mixed $lowest): float
    {
        if (! $search->target_price_brl || $lowest === null) {
            return PHP_FLOAT_MAX;
        }

        return max(0, ((float) $lowest - (float) $search->target_price_brl) / (float) $search->target_price_brl);
    }

    private function travelDate(FlightSearch $search): string
    {
        return ($search->departure_date ?? $search->departure_month ?? now()->addYears(10))->toDateString();
    }
}
