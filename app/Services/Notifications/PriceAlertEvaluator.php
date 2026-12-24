<?php

namespace App\Services\Notifications;

use App\Models\FlightItinerary;
use App\Models\FlightPriceObservation;
use App\Models\FlightSearch;
use App\Models\FlightSearchResult;
use App\Models\PriceAlert;

final class PriceAlertEvaluator
{
    public function __construct(private TelegramNotifier $telegram) {}

    public function evaluate(FlightSearch $search, FlightItinerary $itinerary, FlightSearchResult $result, FlightPriceObservation $current): void
    {
        if ($current->total_price_brl === null || $search->notification_preference === 'silent' || $search->muted_until?->isFuture()) {
            return;
        }
        $previous = $result->observations()->whereKeyNot($current)->latest('fetched_at')->first();
        $types = [];
        if ($search->target_price_brl !== null && $current->total_price_brl <= $search->target_price_brl) {
            $types['target'] = $search->target_price_brl;
        }
        if ($previous?->total_price_brl !== null && $search->drop_threshold_pct !== null && (($previous->total_price_brl - $current->total_price_brl) / $previous->total_price_brl * 100) >= $search->drop_threshold_pct) {
            $historicalLow = $result->observations()->whereKeyNot($current)->min('total_price_brl');
            if ($historicalLow === null || $current->total_price_brl <= $historicalLow) {
                $types['drop'] = $search->drop_threshold_pct;
            }
        }
        $historicalLow = $result->observations()->whereKeyNot($current)->min('total_price_brl');
        if ($historicalLow !== null && $current->total_price_brl < $historicalLow) {
            $types['historical_low'] = $historicalLow;
        }
        $previousItinerary = FlightSearchResult::query()
            ->where('flight_search_id', $search->id)
            ->whereKeyNot($result)
            ->whereHas('observations', fn ($query) => $query->whereNotNull('total_price_brl'))
            ->with('itinerary')
            ->latest('last_seen_at')
            ->first();
        if ($previousItinerary?->itinerary && $this->itineraryChanged($previousItinerary->itinerary, $itinerary)) {
            $types['itinerary_change'] = null;
        }
        foreach ($types as $type => $threshold) {
            if (! in_array($search->notification_preference, ['all', $type], true)) {
                continue;
            }
            $window = intdiv(now()->timestamp, max(1, config('flights.cooldown_hours')) * 3600);
            $recentAverage = $result->observations()->where('fetched_at', '>=', now()->subDays(30))->avg('total_price_brl');
            $historicalLow = $result->observations()->min('total_price_brl');
            $daysUntil = $itinerary->departure_at ? max(0, now()->startOfDay()->diffInDays($itinerary->departure_at->startOfDay(), false)) : null;
            $alert = PriceAlert::firstOrCreate(['dedupe_key' => "{$search->id}:{$itinerary->id}:{$type}:{$window}"], ['flight_search_id' => $search->id, 'flight_itinerary_id' => $itinerary->id, 'observation_id' => $current->id, 'alert_type' => $type, 'previous_price_brl' => $previous?->total_price_brl, 'current_price_brl' => $current->total_price_brl, 'threshold_metadata' => ['threshold' => $threshold, 'historical_low' => $historicalLow, 'recent_average' => $recentAverage, 'days_until_departure' => $daysUntil], 'status' => 'pending']);
            if ($alert->wasRecentlyCreated) {
                $this->telegram->sendPriceAlert($alert, $itinerary);
            }
        }
    }

    private function itineraryChanged(FlightItinerary $previous, FlightItinerary $current): bool
    {
        return $previous->stops !== $current->stops
            || $previous->duration_minutes !== $current->duration_minutes
            || collect($previous->airline_codes)->sort()->values()->all() !== collect($current->airline_codes)->sort()->values()->all();
    }
}
