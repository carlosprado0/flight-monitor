<?php

namespace App\Services\Monitoring;

use App\Contracts\FlightProviderInterface;
use App\Models\FlightItinerary;
use App\Models\FlightPriceObservation;
use App\Models\FlightSearch;
use App\Models\FlightSearchResult;
use App\Models\MonitoringRun;
use App\Services\Budget\ApiUsageLimiter;
use App\Services\Flights\BrazilianCurrencyConverter;
use App\Services\Flights\FakeFlightProvider;
use App\Services\Flights\ItineraryFingerprint;
use App\Services\Notifications\PriceAlertEvaluator;
use App\Services\Notifications\TelegramNotifier;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class MonitoringOrchestrator
{
    private array $metrics = ['offers_saved' => 0, 'offers_within_target' => 0, 'offers_above_target' => 0, 'failed_searches' => 0, 'no_fares' => 0, 'skipped_by_limit' => 0, 'deferred_by_window_budget' => 0, 'stopped_by_daily_budget' => 0];

    public function __construct(private PriceAlertEvaluator $alerts, private BrazilianCurrencyConverter $currency, private ApiUsageLimiter $limiter, private TelegramNotifier $telegram, private FailureClassifier $failures, private CollectionPlanner $planner, private ItineraryFingerprint $fingerprints) {}

    public function metrics(): array
    {
        return $this->metrics;
    }

    public function run(MonitoringRun $run, FlightProviderInterface $provider): int
    {
        $this->metrics = ['offers_saved' => 0, 'offers_within_target' => 0, 'offers_above_target' => 0, 'failed_searches' => 0, 'no_fares' => 0, 'skipped_by_limit' => 0, 'deferred_by_window_budget' => 0, 'stopped_by_daily_budget' => 0];
        $allSearches = $this->planner->searches();
        $searches = $provider instanceof FakeFlightProvider ? $allSearches : $this->planner->searchesForCurrentWindow($this->limiter);
        $this->metrics['deferred_by_window_budget'] = max(0, $allSearches->count() - $searches->count());
        $searches->each(function (FlightSearch $search) use ($run, $provider) {
            $searchStartedAt = microtime(true);
            $originIata = null;
            try {
                foreach ($search->origins as $origin) {
                    $originIata = $origin->origin_iata;
                    $originStartedAt = microtime(true);
                    if (! $provider instanceof FakeFlightProvider && $this->limiter->reachedSearchLimit($search)) {
                        $this->metrics['skipped_by_limit']++;
                        Log::info('flight_monitor.origin.skipped', ['monitoring_run_id' => $run->id, 'flight_search_id' => $search->id, 'origin_iata' => $originIata, 'provider' => $provider instanceof FakeFlightProvider ? 'fake' : 'ignav', 'reason' => 'search_request_limit']);

                        break;
                    }
                    $savedForOrigin = 0;
                    foreach ($provider->search($search, $originIata) as $offer) {
                        $airlines = collect($offer->segments)->map(fn (array $segment) => strtoupper((string) ($segment['airline_code'] ?? $segment['carrier_code'] ?? $segment['carrier'] ?? $segment['airline'] ?? '')))->filter()->unique()->values()->all();
                        $returnDeparture = collect($offer->segments)->skip($offer->stops + 1)->first()['departure_time_utc'] ?? null;
                        $itinerary = FlightItinerary::updateOrCreate(['provider' => $provider instanceof FakeFlightProvider ? 'fake' : 'ignav', 'fingerprint' => $this->fingerprints->make($offer)], ['provider_itinerary_id' => $offer->providerId, 'trip_type' => $search->trip_type, 'origin_iata' => $offer->origin, 'destination_iata' => $offer->destination, 'departure_at' => $offer->departureAt, 'arrival_at' => $offer->arrivalAt, 'return_departure_at' => $returnDeparture, 'stops' => $offer->stops, 'duration_minutes' => $offer->durationMinutes, 'airline_codes' => $airlines, 'segments' => $offer->segments, 'baggage' => $offer->baggage, 'booking_url' => $offer->bookingUrl, 'last_seen_at' => now()]);
                        $result = FlightSearchResult::firstOrCreate(['flight_search_id' => $search->id, 'flight_itinerary_id' => $itinerary->id], ['last_seen_at' => now(), 'share_token' => (string) Str::uuid()]);
                        $result->update(['last_seen_at' => now()]);
                        $fx = $this->currency->convert($offer->currency, (float) $offer->price, $offer->observedAt);
                        $observation = FlightPriceObservation::create(['flight_search_result_id' => $result->id, 'monitoring_run_id' => $run->id, 'observed_at' => $offer->observedAt, 'fetched_at' => now(), 'total_price_original' => $offer->price, 'original_currency' => $offer->currency, 'total_price_brl' => $fx['price_brl'] ?? null, 'fx_rate' => $fx['rate'] ?? null, 'fx_source' => $fx['source'] ?? null, 'fx_observed_at' => $fx['observed_at'] ?? null, 'is_estimate' => $offer->estimate, 'is_confirmed' => $offer->confirmed, 'raw_metadata' => []]);
                        if (! $provider instanceof FakeFlightProvider) {
                            $this->alerts->evaluate($search, $itinerary, $result, $observation);
                        }
                        $this->metrics['offers_saved']++;
                        if (($fx['price_brl'] ?? null) !== null && $search->target_price_brl !== null) {
                            $this->metrics[$fx['price_brl'] <= $search->target_price_brl ? 'offers_within_target' : 'offers_above_target']++;
                        }
                        $savedForOrigin++;
                    }
                    Log::info('flight_monitor.origin.completed', ['monitoring_run_id' => $run->id, 'flight_search_id' => $search->id, 'origin_iata' => $originIata, 'provider' => $provider instanceof FakeFlightProvider ? 'fake' : 'ignav', 'offers_saved' => $savedForOrigin, 'duration_ms' => (int) ((microtime(true) - $originStartedAt) * 1000)]);
                }
                if ($search->consecutive_failures > 0) {
                    $search->update(['consecutive_failures' => 0]);
                }
                Log::info('flight_monitor.search.completed', ['monitoring_run_id' => $run->id, 'flight_search_id' => $search->id, 'provider' => $provider instanceof FakeFlightProvider ? 'fake' : 'ignav', 'duration_ms' => (int) ((microtime(true) - $searchStartedAt) * 1000)]);
            } catch (\Throwable $exception) {
                $failure = $this->failures->classify($exception);
                Log::warning('flight_monitor.search.failed', ['monitoring_run_id' => $run->id, 'flight_search_id' => $search->id, 'origin_iata' => $originIata, 'provider' => $provider instanceof FakeFlightProvider ? 'fake' : 'ignav', 'failure_code' => $failure['code'], 'duration_ms' => (int) ((microtime(true) - $searchStartedAt) * 1000), 'message' => str($exception->getMessage())->limit(300)]);
                if ($failure['code'] === 'daily_budget_exhausted') {
                    $this->metrics['stopped_by_daily_budget']++;
                    Log::info('flight_monitor.run.stopped_by_daily_budget', ['monitoring_run_id' => $run->id, 'flight_search_id' => $search->id, 'provider' => $provider instanceof FakeFlightProvider ? 'fake' : 'ignav']);

                    // Returning false tells the collection to stop this run cleanly.
                    return false;
                }
                if ($failure['global']) {
                    throw $exception;
                }
                if ($failure['code'] === 'search_request_limit') {
                    $this->metrics['skipped_by_limit']++;

                    return;
                }
                if ($failure['code'] === 'no_fares') {
                    $this->metrics['no_fares']++;
                    if ($search->consecutive_failures > 0) {
                        $search->update(['consecutive_failures' => 0]);
                    }

                    return;
                }
                $failures = $search->consecutive_failures + 1;
                $updates = ['consecutive_failures' => $failures];
                $threshold = max(1, (int) config('flights.failure_pause_threshold'));
                if ($failures >= $threshold) {
                    $updates['is_active'] = false;
                }
                $search->update($updates);
                $this->metrics['failed_searches']++;
                if (! $search->is_active && $failures >= $threshold) {
                    $this->telegram->sendSearchPaused($search, $exception->getMessage());
                }
            }
        });

        return $this->metrics['offers_saved'];
    }
}
