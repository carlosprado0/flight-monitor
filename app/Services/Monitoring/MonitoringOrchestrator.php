<?php

namespace App\Services\Monitoring;

use App\Contracts\FlightProviderInterface;
use App\Models\FlightItinerary;
use App\Models\FlightPriceObservation;
use App\Models\FlightSearch;
use App\Models\FlightSearchResult;
use App\Models\MonitoringRun;
use App\Services\Flights\FakeFlightProvider;
use App\Services\Notifications\PriceAlertEvaluator;

final class MonitoringOrchestrator
{
    public function __construct(private PriceAlertEvaluator $alerts) {}

    public function run(MonitoringRun $run, FlightProviderInterface $provider): int
    {
        $saved = 0;
        FlightSearch::query()->with('origins')->where('is_active', true)->whereNull('archived_at')->each(function ($search) use ($run, $provider, &$saved) {
            foreach ($search->origins as $origin) {
                foreach ($provider->search($search, $origin->origin_iata) as $offer) {
                    $itinerary = FlightItinerary::updateOrCreate(['provider' => $provider instanceof FakeFlightProvider ? 'fake' : 'ignav', 'fingerprint' => hash('sha256', $offer->origin.$offer->destination.$offer->departureAt->format(DATE_ATOM).$offer->providerId)], ['provider_itinerary_id' => $offer->providerId, 'trip_type' => $search->trip_type, 'origin_iata' => $offer->origin, 'destination_iata' => $offer->destination, 'departure_at' => $offer->departureAt, 'arrival_at' => $offer->arrivalAt, 'stops' => $offer->stops, 'duration_minutes' => $offer->durationMinutes, 'segments' => $offer->segments, 'baggage' => $offer->baggage, 'booking_url' => $offer->bookingUrl, 'last_seen_at' => now()]);
                    $result = FlightSearchResult::firstOrCreate(['flight_search_id' => $search->id, 'flight_itinerary_id' => $itinerary->id], ['last_seen_at' => now()]);
                    $result->update(['last_seen_at' => now()]);
                    $observation = FlightPriceObservation::create(['flight_search_result_id' => $result->id, 'monitoring_run_id' => $run->id, 'observed_at' => $offer->observedAt, 'fetched_at' => now(), 'total_price_original' => $offer->price, 'original_currency' => $offer->currency, 'total_price_brl' => $offer->currency === 'BRL' ? $offer->price : null, 'fx_rate' => $offer->currency === 'BRL' ? 1 : null, 'fx_source' => $offer->currency === 'BRL' ? 'provider' : null, 'fx_observed_at' => $offer->currency === 'BRL' ? now() : null, 'is_estimate' => $offer->estimate, 'is_confirmed' => $offer->confirmed, 'raw_metadata' => []]);
                    if (! $provider instanceof FakeFlightProvider) {
                        $this->alerts->evaluate($search, $itinerary, $result, $observation);
                    }
                    $saved++;
                }
            }
        });

        return $saved;
    }
}
