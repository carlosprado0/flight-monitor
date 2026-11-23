<?php

namespace App\Services\Monitoring;

use App\Models\FlightPriceDailySummary;
use App\Models\FlightPriceObservation;

final class PriceHistoryRetention
{
    public function consolidate(int $days): int
    {
        $cutoff = now()->subDays(max(1, $days))->startOfDay();
        $observations = FlightPriceObservation::query()
            ->where('fetched_at', '<', $cutoff)
            ->whereNotNull('total_price_brl')
            ->whereDoesntHave('alerts')
            ->get()
            ->groupBy(fn (FlightPriceObservation $observation) => $observation->flight_search_result_id.'|'.$observation->fetched_at->toDateString());

        foreach ($observations as $group) {
            $first = $group->first();
            FlightPriceDailySummary::updateOrCreate([
                'flight_search_result_id' => $first->flight_search_result_id,
                'observed_on' => $first->fetched_at->toDateString(),
            ], [
                'lowest_price_brl' => $group->min('total_price_brl'),
                'highest_price_brl' => $group->max('total_price_brl'),
                'average_price_brl' => round((float) $group->avg('total_price_brl'), 2),
                'observations_count' => $group->count(),
            ]);
            FlightPriceObservation::whereKey($group->pluck('id'))->delete();
        }

        return $observations->sum(fn ($group) => $group->count());
    }
}
