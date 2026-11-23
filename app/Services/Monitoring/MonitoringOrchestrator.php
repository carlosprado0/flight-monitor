<?php

namespace App\Services\Monitoring;

use App\Contracts\FlightProviderInterface;
use App\Models\FlightItinerary;
use App\Models\FlightPriceObservation;
use App\Models\FlightSearch;
use App\Models\FlightSearchResult;
use App\Models\MonitoringRun;
use App\Services\Flights\BrazilianCurrencyConverter;
use App\Services\Flights\FakeFlightProvider;
use App\Services\Notifications\PriceAlertEvaluator;
use Illuminate\Support\Str;

final class MonitoringOrchestrator
{
    public function __construct(private PriceAlertEvaluator $alerts, private BrazilianCurrencyConverter $currency) {}

    public function run(MonitoringRun $run, FlightProviderInterface $provider): int
    {
        $saved = 0;
        FlightSearch::query()->with('origins')->where('is_active', true)->whereNull('archived_at')->each(function ($search) use ($run, $provider, &$saved) {
            foreach ($search->origins as $origin) {
                foreach ($provider->search($search, $origin->origin_iata) as $offer) {
                    $airlines = collect($offer->segments)->map(fn (array $segment) => strtoupper((string) ($segment['airline_code'] ?? $segment['carrier_code'] ?? $segment['carrier'] ?? $segment['airline'] ?? '')))->filter()->unique()->values()->all();
                    $itinerary = FlightItinerary::updateOrCreate(['provider' => $provider instanceof FakeFlightProvider ? 'fake' : 'ignav', 'fingerprint' => hash('sha256', $offer->origin.$offer->destination.$offer->departureAt->format(DATE_ATOM).$offer->providerId)], ['provider_itinerary_id' => $offer->providerId, 'trip_type' => $search->trip_type, 'origin_iata' => $offer->origin, 'destination_iata' => $offer->destination, 'departure_at' => $offer->departureAt, 'arrival_at' => $offer->arrivalAt, 'stops' => $offer->stops, 'duration_minutes' => $offer->durationMinutes, 'airline_codes' => $airlines, 'segments' => $offer->segments, 'baggage' => $offer->baggage, 'booking_url' => $offer->bookingUrl, 'last_seen_at' => now()]);
                    $result = FlightSearchResult::firstOrCreate(['flight_search_id' => $search->id, 'flight_itinerary_id' => $itinerary->id], ['last_seen_at' => now(), 'share_token' => (string) Str::uuid()]);
                    $result->update(['last_seen_at' => now()]);
                    $fx = $this->currency->convert($offer->currency, (float) $offer->price, $offer->observedAt);
                    $observation = FlightPriceObservation::create(['flight_search_result_id' => $result->id, 'monitoring_run_id' => $run->id, 'observed_at' => $offer->observedAt, 'fetched_at' => now(), 'total_price_original' => $offer->price, 'original_currency' => $offer->currency, 'total_price_brl' => $fx['price_brl'] ?? null, 'fx_rate' => $fx['rate'] ?? null, 'fx_source' => $fx['source'] ?? null, 'fx_observed_at' => $fx['observed_at'] ?? null, 'is_estimate' => $offer->estimate, 'is_confirmed' => $offer->confirmed, 'raw_metadata' => []]);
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
