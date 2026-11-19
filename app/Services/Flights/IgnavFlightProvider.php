<?php

namespace App\Services\Flights;

use App\Contracts\FlightProviderInterface;
use App\Data\FlightOffer;
use App\Models\FlightSearch;
use App\Models\MonitoringRun;
use App\Services\Budget\ApiUsageLimiter;
use DateTimeImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class IgnavFlightProvider implements FlightProviderInterface
{
    private ?MonitoringRun $monitoringRun = null;

    public function __construct(private ApiUsageLimiter $limiter) {}

    public function setMonitoringRun(MonitoringRun $run): void
    {
        $this->monitoringRun = $run;
    }

    public function search(FlightSearch $search, string $origin): array
    {
        [$departure, $return] = $this->dates($search, $origin);
        $body = array_filter(['origin' => $origin, 'destination' => $search->destination_iata, 'departure_date' => $departure, 'return_date' => $return, 'adults' => $search->passengers, 'max_stops' => $search->max_stops, 'market' => 'BR'], fn ($v) => $v !== null);
        $data = $this->request($search->trip_type === 'round_trip' ? '/fares/round-trip' : '/fares/one-way', $body);

        return array_values(array_filter(array_map(fn ($item) => $this->offer($item, $data, $origin, $search->destination_iata), $data['itineraries'] ?? [])));
    }

    public function bookingLink(string $providerId): ?string
    {
        return null;
    }

    private function dates(FlightSearch $search, string $origin): array
    {
        if ($search->date_mode === 'exact_dates') {
            return [$search->departure_date->toDateString(), $search->return_date?->toDateString()];
        }

        $month = $search->departure_month->copy()->startOfMonth();
        $calendar = $this->request('/fares/cheapest-dates', array_filter([
            'origin' => $origin, 'destination' => $search->destination_iata,
            'departure_date_range' => ['start' => $month->toDateString(), 'end' => $month->copy()->endOfMonth()->toDateString()],
            'stay_days' => $search->trip_type === 'round_trip' ? $search->min_stay_days : null,
            'adults' => $search->passengers, 'max_stops' => $search->max_stops, 'market' => 'BR',
        ], fn ($v) => $v !== null));
        $dates = array_values(array_filter($calendar['dates'] ?? [], fn ($date) => isset($date['price']['amount']) && $date['price']['amount'] > 0));
        if ($dates === []) {
            throw new RuntimeException('Ignav não encontrou tarifas para o período solicitado.');
        }
        usort($dates, fn ($a, $b) => $a['price']['amount'] <=> $b['price']['amount']);

        return [$dates[0]['departure_date'], $dates[0]['return_date'] ?? null];
    }

    private function request(string $path, array $body): array
    {
        $usage = $this->limiter->reserve('ignav', $this->monitoringRun?->id, ltrim($path, '/'));
        try {
            $response = Http::baseUrl(config('flights.ignav.base_url'))->acceptJson()->withHeaders(['X-Api-Key' => config('flights.ignav.key')])->timeout(15)->retry(1, 300, fn ($e) => $e instanceof ConnectionException)->post($path, $body);
            if (in_array($response->status(), [401, 403], true)) {
                throw new RuntimeException('Ignav recusou a credencial.');
            }
            if ($response->status() === 429) {
                throw new RuntimeException('Ignav limitou as consultas.');
            }
            if ($response->serverError()) {
                throw new RuntimeException('Ignav indisponível.');
            }
            $data = $response->throw()->json();
            $this->limiter->consume($usage, $response->status());

            return $data;
        } catch (\Throwable $exception) {
            $this->limiter->fail($usage, isset($response) ? $response->status() : null);

            throw $exception;
        }
    }

    private function offer(array $item, array $data, string $origin, string $destination): ?FlightOffer
    {
        $segments = $item['outbound']['segments'] ?? [];
        $first = $segments[0] ?? null;
        $last = $segments[array_key_last($segments)] ?? null;
        $price = $item['price'] ?? [];
        if (! $first || ! $last || ! isset($item['ignav_id'], $price['amount'], $price['currency'], $first['departure_time_utc'])) {
            return null;
        }

        return new FlightOffer($item['ignav_id'], $data['origin'] ?? $origin, $data['destination'] ?? $destination, new DateTimeImmutable($first['departure_time_utc']), isset($last['arrival_time_utc']) ? new DateTimeImmutable($last['arrival_time_utc']) : null, (string) $price['amount'], $price['currency'], max(count($segments) - 1, 0), $item['outbound']['duration_minutes'] ?? null, array_merge($segments, $item['inbound']['segments'] ?? []), $item['bags'] ?? ['status' => 'unknown'], ($price['status'] ?? 'unverified') !== 'verified', ($price['status'] ?? null) === 'verified', null, isset($data['observed_at']) ? new DateTimeImmutable($data['observed_at']) : null);
    }
}
