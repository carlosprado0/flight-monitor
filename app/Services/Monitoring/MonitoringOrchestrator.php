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
use App\Services\Notifications\PriceAlertEvaluator;
use App\Services\Notifications\TelegramNotifier;
use Illuminate\Support\Str;

final class MonitoringOrchestrator
{
    private array $metrics = ['offers_saved' => 0, 'failed_searches' => 0, 'skipped_by_limit' => 0];

    public function __construct(private PriceAlertEvaluator $alerts, private BrazilianCurrencyConverter $currency, private ApiUsageLimiter $limiter, private TelegramNotifier $telegram) {}

    public function metrics(): array
    {
        return $this->metrics;
    }

    public function run(MonitoringRun $run, FlightProviderInterface $provider): int
    {
        $this->metrics = ['offers_saved' => 0, 'failed_searches' => 0, 'skipped_by_limit' => 0];
        FlightSearch::query()->with('origins')->where('is_active', true)->whereNull('archived_at')->each(function (FlightSearch $search) use ($run, $provider) {
            try {
                foreach ($search->origins as $origin) {
                    if (! $provider instanceof FakeFlightProvider && $this->limiter->reachedSearchLimit($search)) {
                        $this->metrics['skipped_by_limit']++;

                        break;
                    }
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
                        $this->metrics['offers_saved']++;
                    }
                }
                if ($search->consecutive_failures > 0) {
                    $search->update(['consecutive_failures' => 0]);
                }
            } catch (\Throwable $exception) {
                if ($this->isGlobalProviderFailure($exception)) {
                    throw $exception;
                }
                if (str_contains($exception->getMessage(), 'Limite diário desta pesquisa')) {
                    $this->metrics['skipped_by_limit']++;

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

    private function isGlobalProviderFailure(\Throwable $exception): bool
    {
        return str_contains($exception->getMessage(), 'Teto diário Ignav')
            || str_contains($exception->getMessage(), 'Orçamento Ignav')
            || str_contains($exception->getMessage(), 'Consultas reais Ignav');
    }
}
