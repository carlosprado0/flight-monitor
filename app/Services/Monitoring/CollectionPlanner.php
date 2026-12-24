<?php

namespace App\Services\Monitoring;

use App\Models\FlightPriceObservation;
use App\Models\FlightSearch;
use App\Models\ProviderApiUsage;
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
            (int) ($search->priority_rank ?: 3),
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
        $window = $this->windowPlan($limiter);

        return [
            'available' => $limiter->availableToday(),
            'estimated' => $searches->sum(fn (FlightSearch $search) => $this->estimate($search)),
            'current_window' => $window,
            'windows' => $this->windows($limiter->availableToday()),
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

    /** @return Collection<int, FlightSearch> */
    public function searchesForCurrentWindow(ApiUsageLimiter $limiter): Collection
    {
        $currentHour = (int) now(config('flights.timezone'))->format('G');
        $ordered = $this->searches()->filter(fn (FlightSearch $search) => empty($search->collection_hours) || in_array($currentHour, $search->collection_hours, true))->values();
        $plan = $this->windowPlan($limiter);
        if ($plan['allowance'] < 1) {
            return collect();
        }
        $usedToday = ProviderApiUsage::query()
            ->whereDate('requested_at', today())
            ->whereIn('flight_search_id', $ordered->pluck('id'))
            ->selectRaw('flight_search_id, sum(reserved_units) as requests')
            ->groupBy('flight_search_id')
            ->pluck('requests', 'flight_search_id');
        $ordered = $ordered->sortBy(fn (FlightSearch $search) => [(int) ($usedToday[$search->id] ?? 0), (int) ($search->priority_rank ?: 3), $search->created_at])->values();
        $reserved = 0;

        $selected = $ordered->filter(function (FlightSearch $search) use (&$reserved, $plan): bool {
            $estimate = $this->estimate($search);
            if ($reserved + $estimate > $plan['allowance']) {
                return false;
            }
            $reserved += $estimate;

            return true;
        })->values();

        // A pesquisa mensal custa duas chamadas. Quando a divisão justa deixa
        // apenas uma chamada para a janela, executar nenhuma consulta o dia
        // inteiro seria pior do que usar a menor unidade de trabalho possível.
        if ($selected->isEmpty() && $ordered->isNotEmpty()) {
            $first = $ordered->first();
            if ($this->estimate($first) <= $limiter->availableToday()) {
                return collect([$first]);
            }
        }

        return $selected;
    }

    /** @return array{allowance:int, remaining_windows:int, slot:string} */
    public function windowPlan(ApiUsageLimiter $limiter): array
    {
        $now = now(config('flights.timezone'));
        $hours = $this->hours();
        $slotHour = $hours->filter(fn (int $hour) => $hour <= $now->hour)->last() ?? $hours->first();
        $remaining = max(1, $hours->filter(fn (int $hour) => $hour >= $slotHour)->count());
        $available = $limiter->availableToday();

        return [
            'allowance' => min($available, (int) ceil($available / $remaining)),
            'remaining_windows' => $remaining,
            'slot' => str_pad((string) $slotHour, 2, '0', STR_PAD_LEFT).':00',
        ];
    }

    /** @return array<int, array{slot:string, allowance:int, is_current:bool}> */
    private function windows(int $available): array
    {
        $now = now(config('flights.timezone'));
        $hours = $this->hours();
        $currentHour = $hours->filter(fn (int $hour) => $hour <= $now->hour)->last() ?? $hours->first();
        $future = $hours->filter(fn (int $hour) => $hour >= $currentHour)->values();
        if ($future->isEmpty()) {
            $future = collect([$hours->first()]);
        }
        $remaining = $available;

        return $future->map(function (int $hour, int $index) use (&$remaining, $future): array {
            $slotsLeft = max(1, $future->count() - $index);
            $allowance = min($remaining, (int) ceil($remaining / $slotsLeft));
            $remaining -= $allowance;

            return ['slot' => str_pad((string) $hour, 2, '0', STR_PAD_LEFT).':00', 'allowance' => $allowance, 'is_current' => $index === 0];
        })->all();
    }

    /** @return Collection<int, int> */
    private function hours(): Collection
    {
        return collect(config('flights.monitor_hours', [0, 6, 12, 18]))->map(fn ($hour) => (int) $hour)->sort()->values();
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
