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
        $body = array_filter(['origin' => $origin, 'destination' => $search->destination_iata, 'departure_date' => $departure, 'return_date' => $return, 'adults' => $search->passengers, 'max_stops' => $search->max_stops, 'airlines_include' => $search->preferred_airline ? [strtoupper($search->preferred_airline)] : null, 'market' => 'BR'], fn ($v) => $v !== null);
        $data = $this->request($search->trip_type === 'round_trip' ? '/fares/round-trip' : '/fares/one-way', $body, $search, $origin);

        return array_values(array_filter(array_map(fn ($item) => $this->offer($item, $data, $origin, $search->destination_iata), $data['itineraries'] ?? [])));
    }

    public function bookingLink(string $providerId): ?string
    {
        return null;
    }

    /** @return list<array{provider_name:string,provider_type:?string,fare_name:?string,specificity:?string,legs:array,url:string,price_amount:mixed,price_currency:?string}> */
    public function bookingOptions(string $providerId): array
    {
        $data = $this->request('/fares/booking-links', ['ignav_id' => $providerId]);
        $options = [];
        foreach ($data['booking_options'] ?? [] as $option) {
            foreach ($option['links'] ?? [] as $link) {
                $url = $this->bookingUrl($link['url'] ?? null);
                if ($url === null) {
                    continue;
                }
                $price = $link['price'] ?? [];
                $options[] = [
                    'provider_name' => (string) ($link['provider_name'] ?? 'Fornecedor'),
                    'provider_type' => isset($link['provider_type']) ? (string) $link['provider_type'] : null,
                    'fare_name' => isset($link['fare_name']) ? (string) $link['fare_name'] : null,
                    'specificity' => isset($link['specificity']) ? (string) $link['specificity'] : null,
                    'legs' => array_values($option['legs'] ?? $option['leg_indexes'] ?? []),
                    'url' => $url,
                    'price_amount' => $price['amount'] ?? null,
                    'price_currency' => isset($price['currency']) ? (string) $price['currency'] : null,
                ];
            }
        }

        return $options;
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
        ], fn ($v) => $v !== null), $search, $origin);
        $dates = array_values(array_filter($calendar['dates'] ?? [], fn ($date) => isset($date['price']['amount']) && $date['price']['amount'] > 0));
        if ($dates === []) {
            throw new RuntimeException('Ignav não encontrou tarifas para o período solicitado.');
        }
        usort($dates, fn ($a, $b) => $a['price']['amount'] <=> $b['price']['amount']);

        return [$dates[0]['departure_date'], $dates[0]['return_date'] ?? null];
    }

    private function request(string $path, array $body, ?FlightSearch $search = null, ?string $origin = null): array
    {
        $usage = $this->limiter->reserve('ignav', $this->monitoringRun?->id, ltrim($path, '/'), $search, $origin);
        try {
            $response = Http::baseUrl(config('flights.ignav.base_url'))->acceptJson()->withHeaders(['X-Api-Key' => config('flights.ignav.key')])->connectTimeout(10)->timeout((int) config('flights.ignav.timeout_seconds'))->retry(2, 1000, fn ($e) => $e instanceof ConnectionException)->post($path, $body);
            if (in_array($response->status(), [401, 403], true)) {
                throw new RuntimeException('Ignav recusou a credencial.');
            }
            if ($response->status() === 429) {
                throw new RuntimeException('Ignav limitou as consultas.');
            }
            if ($response->status() === 404) {
                throw new RuntimeException('Ignav não disponibilizou links para este voo.');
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

        return new FlightOffer($item['ignav_id'], $data['origin'] ?? $origin, $data['destination'] ?? $destination, new DateTimeImmutable($first['departure_time_utc']), isset($last['arrival_time_utc']) ? new DateTimeImmutable($last['arrival_time_utc']) : null, (string) $price['amount'], $price['currency'], max(count($segments) - 1, 0), $item['outbound']['duration_minutes'] ?? null, array_merge($segments, $item['inbound']['segments'] ?? []), $item['bags'] ?? ['status' => 'unknown'], ($price['status'] ?? 'unverified') !== 'verified', ($price['status'] ?? null) === 'verified', $item['booking_url'] ?? $item['booking_link'] ?? null, isset($data['observed_at']) ? new DateTimeImmutable($data['observed_at']) : null);
    }

    private function bookingUrl(mixed $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }
        $url = preg_match('#^https?://#i', $url) ? $url : "https://{$url}";

        return filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) ? $url : null;
    }
}
