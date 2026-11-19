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
        if ($current->total_price_brl === null) {
            return;
        }
        $previous = $result->observations()->whereKeyNot($current)->latest('fetched_at')->first();
        $types = [];
        if ($search->target_price_brl !== null && $current->total_price_brl <= $search->target_price_brl) {
            $types['target'] = $search->target_price_brl;
        }
        if ($previous?->total_price_brl !== null && $search->drop_threshold_pct !== null && (($previous->total_price_brl - $current->total_price_brl) / $previous->total_price_brl * 100) >= $search->drop_threshold_pct) {
            $types['drop'] = $search->drop_threshold_pct;
        }
        foreach ($types as $type => $threshold) {
            $window = intdiv(now()->timestamp, max(1, config('flights.cooldown_hours')) * 3600);
            $alert = PriceAlert::firstOrCreate(['dedupe_key' => "{$search->id}:{$itinerary->id}:{$type}:{$window}"], ['flight_search_id' => $search->id, 'flight_itinerary_id' => $itinerary->id, 'observation_id' => $current->id, 'alert_type' => $type, 'previous_price_brl' => $previous?->total_price_brl, 'current_price_brl' => $current->total_price_brl, 'threshold_metadata' => ['threshold' => $threshold], 'status' => 'pending']);
            if ($alert->wasRecentlyCreated) {
                $this->telegram->sendPriceAlert($alert, $itinerary);
            }
        }
    }
}
