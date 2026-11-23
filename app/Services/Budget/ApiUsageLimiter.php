<?php

namespace App\Services\Budget;

use App\Models\ApiBudget;
use App\Models\FlightSearch;
use App\Models\ProviderApiUsage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ApiUsageLimiter
{
    public function reserve(string $provider = 'ignav', ?string $monitoringRunId = null, string $category = 'fare_search', ?FlightSearch $search = null, ?string $origin = null): ProviderApiUsage
    {
        if (! config('flights.ignav.enabled') || ! config('flights.ignav.key')) {
            throw new RuntimeException('Consultas reais Ignav estão desabilitadas.');
        }

        $limit = (int) config('flights.ignav.daily_limit');
        $remaining = (int) config('flights.ignav.remaining_free');
        if ($limit < 1 || $remaining < 1) {
            throw new RuntimeException('Orçamento Ignav não configurado ou esgotado.');
        }
        if ($search && $this->reachedSearchLimit($search)) {
            throw new RuntimeException('Limite diário desta pesquisa atingido.');
        }

        return DB::transaction(function () use ($provider, $limit, $remaining, $monitoringRunId, $category, $search, $origin) {
            $allowance = min($limit, $remaining);
            $budget = ApiBudget::query()->lockForUpdate()->firstOrCreate(['provider' => $provider, 'effective_date' => today()], ['configured_allowance' => $allowance]);
            $budget->update(['configured_allowance' => $allowance]);
            if ($budget->requests_reserved >= $allowance) {
                throw new RuntimeException('Teto diário Ignav atingido.');
            }
            $budget->increment('requests_reserved');

            return ProviderApiUsage::create([
                'provider' => $provider,
                'request_category' => $category,
                'requested_at' => now(),
                'success_status' => null,
                'billable_assumed' => true,
                'reserved_units' => 1,
                'units_reconciled' => 0,
                'monitoring_run_id' => $monitoringRunId,
                'flight_search_id' => $search?->id,
                'origin_iata' => $origin ? strtoupper($origin) : null,
            ]);
        });
    }

    public function reachedSearchLimit(FlightSearch $search): bool
    {
        if ($search->daily_request_limit === null) {
            return false;
        }

        return ProviderApiUsage::query()
            ->where('flight_search_id', $search->id)
            ->whereDate('requested_at', today())
            ->sum('reserved_units') >= $search->daily_request_limit;
    }

    public function availableToday(string $provider = 'ignav'): int
    {
        $allowance = min((int) config('flights.ignav.daily_limit'), (int) config('flights.ignav.remaining_free'));
        $reserved = (int) ApiBudget::query()->where(['provider' => $provider, 'effective_date' => today()])->value('requests_reserved');

        return max(0, $allowance - $reserved);
    }

    public function recordProviderConsumption(int $consumed, Carbon $date, string $provider = 'ignav'): void
    {
        if ($consumed < 0) {
            throw new RuntimeException('O consumo informado não pode ser negativo.');
        }

        $allowance = min((int) config('flights.ignav.daily_limit'), (int) config('flights.ignav.remaining_free'));
        ApiBudget::query()->updateOrCreate(['provider' => $provider, 'effective_date' => $date->toDateString()], [
            'configured_allowance' => $allowance,
            'provider_reported_consumed' => $consumed,
            'provider_reported_at' => now(),
        ]);
    }

    public function consume(ProviderApiUsage $usage, ?int $httpStatus = null): void
    {
        $usage->update([
            'success_status' => true,
            'provider_http_status' => $httpStatus,
            'units_reconciled' => 1,
        ]);
        ApiBudget::query()->where(['provider' => $usage->provider, 'effective_date' => today()])->increment('requests_consumed');
    }

    public function fail(ProviderApiUsage $usage, ?int $httpStatus = null): void
    {
        $usage->update([
            'success_status' => false,
            'provider_http_status' => $httpStatus,
            'units_reconciled' => 1,
        ]);
    }

    /**
     * Finaliza reservas que ficaram pendentes após um processo interrompido.
     *
     * Sem uma confirmação de estorno pelo provedor, a política é conservadora:
     * uma chamada iniciada é considerada potencialmente faturável. Isso impede
     * que uma queda de processo libere cota que possa ter sido consumida.
     */
    public function reconcileInterrupted(int $olderThanMinutes = 30): int
    {
        $cutoff = now()->subMinutes(max(1, $olderThanMinutes));

        return DB::transaction(function () use ($cutoff) {
            $usages = ProviderApiUsage::query()
                ->whereNull('success_status')
                ->where('requested_at', '<=', $cutoff)
                ->lockForUpdate()
                ->get();

            foreach ($usages as $usage) {
                $usage->update([
                    'success_status' => false,
                    'billable_assumed' => true,
                    'units_reconciled' => 1,
                ]);

                ApiBudget::query()
                    ->where('provider', $usage->provider)
                    ->where('effective_date', $usage->requested_at->toDateString())
                    ->increment('requests_consumed', $usage->reserved_units);
            }

            return $usages->count();
        });
    }
}
